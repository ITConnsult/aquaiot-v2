<?php
/**
 * AquaIOT — Inbox WhatsApp (Z-API) MVP
 * Endpoints:
 * - wa_inbox_threads (admin)
 * - wa_inbox_messages (admin)
 * - wa_inbox_send (admin)
 * - wa_inbox_send_media (admin, multipart: JPEG/PNG/WebP/PDF)
 * - wa_inbox_conversation_update (admin)
 * - wa_inbox_conversation_vinculo (admin: condominio_id + sistema_codigo na conversa)
 * - wa_inbox_regras_get / wa_inbox_regras_save (admin — horário, auto-respostas, snippets)
 * - wa_zapi_webhook (public)
 */

require_once __DIR__ . '/../../lib/WhatsApp/WhatsAppProviderFactory.php';

function wa_inbox_require_admin(): array
{
    if (empty($_SESSION['aq_id'])) {
        json_out(['error' => 'Não autenticado'], 401);
    }
    if (empty($_SESSION['aq_admin'])) {
        json_out(['error' => 'Acesso negado'], 403);
    }
    $u = [
        'id'   => (int)($_SESSION['aq_id'] ?? 0),
        'nome' => (string)($_SESSION['aq_nome'] ?? ''),
    ];
    session_write_close();

    return $u;
}

function wa_inbox_normalize_phone(string $raw): string
{
    $d = preg_replace('/\D+/', '', $raw) ?? '';
    // Z-API pode mandar "5511999999999@c.us"
    if (str_contains($raw, '@')) {
        $left = explode('@', $raw, 2)[0];
        $d = preg_replace('/\D+/', '', $left) ?? $d;
    }

    return $d;
}

function wa_inbox_payload_roots(array $payload): array
{
    $roots = [$payload];
    foreach (['data', 'payload', 'value', 'message'] as $k) {
        if (isset($payload[$k]) && is_array($payload[$k])) {
            $roots[] = $payload[$k];
        }
    }

    return $roots;
}

function wa_inbox_first_string_from_assoc(array $assoc, array $keys): string
{
    foreach ($keys as $k) {
        foreach ($assoc as $ak => $v) {
            if (strcasecmp((string)$ak, (string)$k) !== 0) {
                continue;
            }
            if (is_string($v)) {
                $t = trim($v);
                if ($t !== '') {
                    return $t;
                }
            }
        }
    }

    return '';
}

function wa_inbox_pick_text_from_root(array $p): string
{
    if (isset($p['text']) && is_string($p['text'])) {
        $t = trim($p['text']);
        if ($t !== '') {
            return $t;
        }
        $nested = json_decode($p['text'], true);
        if (is_array($nested)) {
            $inner = wa_inbox_first_string_from_assoc($nested, ['message', 'body', 'caption', 'text', 'content']);
            if ($inner !== '') {
                return $inner;
            }
        }
    }
    if (isset($p['text']) && is_array($p['text'])) {
        $t = wa_inbox_first_string_from_assoc($p['text'], ['message', 'body', 'caption', 'title', 'text', 'content']);
        if ($t !== '') {
            return $t;
        }
    }
    foreach (['message', 'body', 'content', 'messageText', 'chat'] as $k) {
        $v = $p[$k] ?? null;
        if (is_string($v)) {
            $t = trim($v);
            if ($t !== '') {
                return $t;
            }
        }
    }
    if (isset($p['message']) && is_array($p['message'])) {
        $m = $p['message'];
        $nested = [
            $m['conversation'] ?? null,
            $m['extendedTextMessage']['text'] ?? null,
            $m['imageMessage']['caption'] ?? null,
            $m['videoMessage']['caption'] ?? null,
            $m['documentMessage']['caption'] ?? null,
            $m['buttonsResponseMessage']['selectedDisplayText'] ?? null,
            $m['listResponseMessage']['title'] ?? null,
        ];
        foreach ($nested as $v) {
            if (is_string($v)) {
                $t = trim($v);
                if ($t !== '') {
                    return $t;
                }
            }
        }
    }
    foreach (['image', 'video', 'document', 'audio', 'sticker'] as $mediaKey) {
        if (!empty($p[$mediaKey]) && is_array($p[$mediaKey])) {
            $cap = $p[$mediaKey]['caption'] ?? null;
            if (is_string($cap)) {
                $t = trim($cap);
                if ($t !== '') {
                    return $t;
                }
            }
        }
    }

    return '';
}

function wa_inbox_pick_text(array $payload): string
{
    foreach (wa_inbox_payload_roots($payload) as $root) {
        $t = wa_inbox_pick_text_from_root($root);
        if ($t !== '') {
            return $t;
        }
    }

    return '';
}

function wa_inbox_pick_phone(array $payload): string
{
    $cands = [
        $payload['phone'] ?? null,
        $payload['from'] ?? null,
        $payload['chatId'] ?? null,
        $payload['senderPhone'] ?? null,
        $payload['sender']['phone'] ?? null,
        $payload['data']['phone'] ?? null,
        $payload['data']['from'] ?? null,
        $payload['data']['chatId'] ?? null,
    ];
    foreach ($cands as $c) {
        if (!is_string($c) || trim($c) === '') {
            continue;
        }
        $n = wa_inbox_normalize_phone($c);
        if ($n !== '') {
            return $n;
        }
    }

    return '';
}

function wa_inbox_pick_external_id(array $payload): ?string
{
    $cands = [
        $payload['messageId'] ?? null,
        $payload['id'] ?? null,
        $payload['zaapId'] ?? null,
        $payload['data']['messageId'] ?? null,
        $payload['data']['id'] ?? null,
        $payload['data']['zaapId'] ?? null,
    ];
    foreach ($cands as $c) {
        if (is_string($c) && trim($c) !== '') {
            return trim($c);
        }
        if (is_int($c)) {
            return (string)$c;
        }
    }
    if (!empty($payload['ids']) && is_array($payload['ids'])) {
        foreach ($payload['ids'] as $c) {
            if (is_string($c) && trim($c) !== '') {
                return trim($c);
            }
            if (is_int($c)) {
                return (string)$c;
            }
        }
    }

    return null;
}

/** event_external_id (log), dedupe_key (único por evento, inclusive status SENT→READ). */
function wa_inbox_zapi_dedupe_pair(array $payload): array
{
    $t = (string)($payload['type'] ?? '');
    if ($t === 'MessageStatusCallback') {
        $sig = sha1(json_encode([
            't' => $t,
            'ids' => wa_inbox_collect_status_message_ids($payload),
            'status' => $payload['status'] ?? null,
            'momment' => $payload['momment'] ?? $payload['moment'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        return [wa_inbox_pick_status_message_id($payload), 'zapi:MessageStatusCallback:' . $sig];
    }
    if ($t === 'DeliveryCallback') {
        $sig = sha1(json_encode([
            't' => $t,
            'ids' => wa_inbox_collect_status_message_ids($payload),
            'momment' => $payload['momment'] ?? $payload['moment'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        return [wa_inbox_pick_status_message_id($payload), 'zapi:DeliveryCallback:' . $sig];
    }
    $eventId = wa_inbox_pick_external_id($payload);
    if ($eventId !== null) {
        return [$eventId, 'zapi:' . $eventId];
    }

    return [null, 'zapi:sha1:' . sha1(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')];
}

function wa_inbox_pick_sender_name(array $payload): ?string
{
    $cands = [
        $payload['senderName'] ?? null,
        $payload['sender']['name'] ?? null,
        $payload['pushName'] ?? null,
        $payload['data']['senderName'] ?? null,
    ];
    foreach ($cands as $c) {
        if (is_string($c) && trim($c) !== '') {
            return mb_substr(trim($c), 0, 160);
        }
    }

    return null;
}

function wa_inbox_truncate_media_url(?string $u): ?string
{
    if ($u === null || $u === '') {
        return null;
    }

    return mb_strlen($u) <= 255 ? $u : mb_substr($u, 0, 252) . '...';
}

function wa_inbox_pick_inbound_media_url(array $payload): ?string
{
    $urlLike = static function (mixed $v): ?string {
        if (!is_string($v)) {
            return null;
        }
        $t = trim($v);
        if ($t === '' || strlen($t) < 12) {
            return null;
        }
        if (stripos($t, 'http://') !== 0 && stripos($t, 'https://') !== 0) {
            return null;
        }

        return $t;
    };

    $roots = array_merge([$payload], wa_inbox_payload_roots($payload));
    foreach ($roots as $root) {
        if (!is_array($root)) {
            continue;
        }
        foreach (['image', 'photo', 'video', 'document', 'audio', 'sticker'] as $mk) {
            if (empty($root[$mk]) || !is_array($root[$mk])) {
                continue;
            }
            $block = $root[$mk];
            foreach (['imageUrl', 'url', 'link', 'videoUrl', 'documentUrl', 'audioUrl', 'stickerUrl', 'mimetypeUrl'] as $fk) {
                $u = $urlLike($block[$fk] ?? null);
                if ($u !== null) {
                    return $u;
                }
            }
        }
    }

    return null;
}

function wa_inbox_pick_inbound_media_kind(array $payload): ?string
{
    $roots = array_merge([$payload], wa_inbox_payload_roots($payload));
    foreach ($roots as $root) {
        if (!is_array($root)) {
            continue;
        }
        foreach (['image', 'photo'] as $k) {
            if (!empty($root[$k]) && is_array($root[$k])) {
                return 'image';
            }
        }
        foreach (['video'] as $k) {
            if (!empty($root[$k]) && is_array($root[$k])) {
                return 'video';
            }
        }
        foreach (['document'] as $k) {
            if (!empty($root[$k]) && is_array($root[$k])) {
                return 'document';
            }
        }
        foreach (['audio'] as $k) {
            if (!empty($root[$k]) && is_array($root[$k])) {
                return 'audio';
            }
        }
    }

    return null;
}

function wa_inbox_inbound_label_for_media(?string $kind): string
{
    return match ($kind) {
        'image' => '📷 Imagem',
        'video' => '🎬 Vídeo',
        'document' => '📎 Documento',
        'audio' => '🎤 Áudio',
        default => '📎 Mídia',
    };
}

function wa_inbox_push_message_id(array &$bucket, mixed $c): void
{
    if (is_string($c) && trim($c) !== '') {
        $bucket[trim($c)] = true;
    } elseif (is_int($c)) {
        $bucket[(string)$c] = true;
    }
}

/** IDs de mensagem para lifecycle (Z-API: messageId, zaapId, MessageStatusCallback.ids[]). */
function wa_inbox_collect_status_message_ids(array $payload): array
{
    $bucket = [];
    $cands = [
        $payload['messageId'] ?? null,
        $payload['msgId'] ?? null,
        $payload['message_id'] ?? null,
        $payload['idMessage'] ?? null,
        $payload['zaapId'] ?? null,
        $payload['id'] ?? null,
        $payload['data']['messageId'] ?? null,
        $payload['data']['msgId'] ?? null,
        $payload['data']['message_id'] ?? null,
        $payload['data']['idMessage'] ?? null,
        $payload['data']['zaapId'] ?? null,
        $payload['message']['id'] ?? null,
        $payload['data']['message']['id'] ?? null,
    ];
    foreach ($cands as $c) {
        wa_inbox_push_message_id($bucket, $c);
    }
    if (!empty($payload['ids']) && is_array($payload['ids'])) {
        foreach ($payload['ids'] as $c) {
            wa_inbox_push_message_id($bucket, $c);
        }
    }
    if (!empty($payload['data']['ids']) && is_array($payload['data']['ids'])) {
        foreach ($payload['data']['ids'] as $c) {
            wa_inbox_push_message_id($bucket, $c);
        }
    }

    return array_keys($bucket);
}

function wa_inbox_pick_status_message_id(array $payload): ?string
{
    $all = wa_inbox_collect_status_message_ids($payload);

    return $all[0] ?? null;
}

function wa_inbox_normalize_lifecycle_status(mixed $raw): ?string
{
    if ($raw === null || $raw === '') {
        return null;
    }
    if (is_int($raw) || (is_string($raw) && ctype_digit($raw))) {
        $ack = (int)$raw;
        return match ($ack) {
            3, 4 => 'read',
            2 => 'delivered',
            1, 0 => 'sent',
            default => null,
        };
    }
    if (!is_string($raw)) {
        return null;
    }
    $u = strtoupper(trim($raw));
    if (in_array($u, ['SENT', 'SERVER_ACK', 'DELIVERY_ACK'], true)) {
        return 'sent';
    }
    if (in_array($u, ['RECEIVED', 'DELIVERED', 'DELIVERY'], true)) {
        return 'delivered';
    }
    if (in_array($u, ['READ', 'READ_BY_ME', 'PLAYED', 'PLAY'], true)) {
        return 'read';
    }
    if (in_array($u, ['PENDING', 'QUEUED'], true)) {
        return 'queued';
    }
    if (in_array($u, ['FAILED', 'ERROR'], true)) {
        return 'failed';
    }
    $v = strtolower(trim($raw));
    if ($v === '') {
        return null;
    }
    if (str_contains($v, 'fail') || str_contains($v, 'erro') || str_contains($v, 'reject')) {
        return 'failed';
    }
    if (str_contains($v, 'read') || str_contains($v, 'seen') || str_contains($v, 'visual') || str_contains($v, 'play')) {
        return 'read';
    }
    if (str_contains($v, 'deliver') || str_contains($v, 'receiv')) {
        return 'delivered';
    }
    if (str_contains($v, 'sent') || str_contains($v, 'ack') || str_contains($v, 'queue')) {
        return 'sent';
    }

    return null;
}

/** @return list<array{message_id:string,status:string,raw:mixed}> */
function wa_inbox_pick_lifecycle_updates(array $payload): array
{
    $ids = wa_inbox_collect_status_message_ids($payload);
    if ($ids === []) {
        return [];
    }
    $statusRaw = $payload['messageStatus'] ?? $payload['status'] ?? $payload['ack']
        ?? $payload['data']['messageStatus'] ?? $payload['data']['status'] ?? $payload['data']['ack']
        ?? null;
    $status = wa_inbox_normalize_lifecycle_status($statusRaw);
    if ($status === null) {
        return [];
    }
    $out = [];
    foreach ($ids as $id) {
        $out[] = ['message_id' => $id, 'status' => $status, 'raw' => $statusRaw];
    }

    return $out;
}

function wa_inbox_status_rank(string $status): int
{
    return match ($status) {
        'queued' => 0,
        'received', 'sent' => 1,
        'delivered' => 2,
        'read' => 3,
        default => 0,
    };
}

function wa_inbox_merge_status(string $oldStatus, string $newStatus): string
{
    if ($newStatus === 'failed') {
        return 'failed';
    }
    if ($oldStatus === 'failed') {
        return $oldStatus;
    }
    return wa_inbox_status_rank($newStatus) >= wa_inbox_status_rank($oldStatus) ? $newStatus : $oldStatus;
}

function wa_inbox_apply_lifecycle_update(PDO $pdo, string $messageId, string $newStatus, array $payload): array
{
    $st = $pdo->prepare("
        SELECT id, status
        FROM wa_mensagens
        WHERE external_id = ? AND direcao = 'out'
        ORDER BY id DESC
        LIMIT 1
    ");
    $st->execute([$messageId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['updated' => false, 'final_status' => null];
    }
    $oldStatus = (string)($row['status'] ?? 'sent');
    $final = wa_inbox_merge_status($oldStatus, $newStatus);
    $pdo->prepare("
        UPDATE wa_mensagens
        SET
            status = ?,
            erro = CASE WHEN ? = 'failed' THEN COALESCE(erro, 'provider_status_failed') ELSE NULL END,
            payload_json = ?,
            enviada_em = COALESCE(enviada_em, NOW())
        WHERE id = ?
    ")->execute([
        $final,
        $final,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        (int)$row['id'],
    ]);

    return ['updated' => true, 'final_status' => $final];
}

function wa_inbox_upsert_contact_and_conversation(PDO $pdo, string $phone, ?string $senderName, string $preview): array
{
    $pdo->prepare("
        INSERT INTO wa_contatos (telefone_e164, nome_exibicao, origem, ultima_interacao_em)
        VALUES (?, ?, 'whatsapp', NOW())
        ON DUPLICATE KEY UPDATE
            nome_exibicao = COALESCE(NULLIF(VALUES(nome_exibicao), ''), nome_exibicao),
            ultima_interacao_em = NOW()
    ")->execute([$phone, $senderName]);

    $st = $pdo->prepare("SELECT id FROM wa_contatos WHERE telefone_e164 = ? LIMIT 1");
    $st->execute([$phone]);
    $contactId = (int)($st->fetchColumn() ?: 0);
    if ($contactId <= 0) {
        throw new RuntimeException('Falha ao resolver contacto.');
    }

    $pdo->prepare("
        INSERT INTO wa_conversas (contato_id, canal, status, ultima_msg_em, ultima_msg_preview, nao_lidas)
        VALUES (?, 'whatsapp', 'nova', NOW(), ?, 1)
        ON DUPLICATE KEY UPDATE
            ultima_msg_em = NOW(),
            ultima_msg_preview = VALUES(ultima_msg_preview),
            nao_lidas = nao_lidas + 1,
            status = CASE
                WHEN status IN ('resolvida', 'arquivada') THEN 'nova'
                ELSE status
            END
    ")->execute([$contactId, mb_substr($preview, 0, 255)]);

    $st2 = $pdo->prepare("SELECT id FROM wa_conversas WHERE contato_id = ? AND canal = 'whatsapp' LIMIT 1");
    $st2->execute([$contactId]);
    $conversationId = (int)($st2->fetchColumn() ?: 0);
    if ($conversationId <= 0) {
        throw new RuntimeException('Falha ao resolver conversa.');
    }

    return [$contactId, $conversationId];
}

function wa_inbox_smart_order_sql(): string
{
    // Prioridade operacional da fila:
    // 1) Não lidas
    // 2) Novas
    // 3) Em andamento
    // 4) Aguardando cliente
    // 5) Sem responsável
    // 6) Mais recente
    return "ORDER BY
        (cv.nao_lidas > 0) DESC,
        CASE cv.status
            WHEN 'nova' THEN 1
            WHEN 'em_andamento' THEN 2
            WHEN 'aguardando_cliente' THEN 3
            WHEN 'resolvida' THEN 4
            WHEN 'arquivada' THEN 5
            ELSE 9
        END ASC,
        (cv.owner_cliente_id IS NULL) DESC,
        cv.ultima_msg_em DESC,
        cv.id DESC";
}

function wa_inbox_aq_clientes_has_whatsapp_cols(PDO $pdo): bool
{
    static $v = null;
    if ($v !== null) {
        return $v;
    }
    $v = false;
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_clientes'
              AND COLUMN_NAME IN ('alertas_whatsapp','telefone_whatsapp')
        ")->fetchColumn();
        $v = $n >= 2;
    } catch (Throwable $e) {
    }

    return $v;
}

/** @return array{0:int,1:?string} */
function wa_inbox_normalizar_whatsapp_alerta(?string $raw): array
{
    $d = preg_replace('/\D+/', '', (string) $raw);
    if ($d === '' || strlen($d) < 10 || strlen($d) > 24) {
        return [0, null];
    }

    return [1, $d];
}

function wa_inbox_wa_conversas_has_condominio_id(PDO $pdo): bool
{
    static $v = null;
    if ($v !== null) {
        return $v;
    }
    $v = false;
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wa_conversas'
              AND COLUMN_NAME = 'condominio_id'
        ")->fetchColumn();
        $v = $n >= 1;
    } catch (Throwable $e) {
    }

    return $v;
}

/** @return ?array{conversa_id:int,contato_id:int,telefone_e164:string,nome_exibicao:?string,cliente_id:?int,sistema_codigo:?int,condominio_id:?int} */
function wa_inbox_resolve_conversa_contato(PDO $pdo, int $conversationId): ?array
{
    $hasCond = wa_inbox_wa_conversas_has_condominio_id($pdo);
    $sql = '
        SELECT cv.id AS conversa_id, ct.id AS contato_id, ct.telefone_e164, ct.nome_exibicao, ct.cliente_id, ct.sistema_codigo'
        . ($hasCond ? ', cv.condominio_id' : ', NULL AS condominio_id') . '
        FROM wa_conversas cv
        INNER JOIN wa_contatos ct ON ct.id = cv.contato_id
        WHERE cv.id = ?
        LIMIT 1
    ';
    $st = $pdo->prepare($sql);
    $st->execute([$conversationId]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        return null;
    }

    return [
        'conversa_id' => (int)$r['conversa_id'],
        'contato_id' => (int)$r['contato_id'],
        'telefone_e164' => (string)$r['telefone_e164'],
        'nome_exibicao' => $r['nome_exibicao'] !== null ? (string)$r['nome_exibicao'] : null,
        'cliente_id' => isset($r['cliente_id']) && $r['cliente_id'] !== null ? (int)$r['cliente_id'] : null,
        'sistema_codigo' => isset($r['sistema_codigo']) && $r['sistema_codigo'] !== null ? (int)$r['sistema_codigo'] : null,
        'condominio_id' => isset($r['condominio_id']) && $r['condominio_id'] !== null ? (int)$r['condominio_id'] : null,
    ];
}

const WA_INBOX_REGRAS_CONFIG_CHAVE = 'wa_inbox_regras_v1';

/** @return array<string,mixed> */
function wa_inbox_regras_default(): array
{
    return [
        'horario_enabled' => false,
        'timezone' => 'America/Sao_Paulo',
        'weekdays_only' => true,
        'hora_inicio' => '09:00',
        'hora_fim' => '18:00',
        'outside_message' => 'Olá! Recebemos sua mensagem fora do horário de atendimento. Retornaremos assim que possível.',
        'outside_cooldown_min' => 360,
        'welcome_enabled' => false,
        'welcome_message' => 'Olá! Obrigado pelo contato — a equipa AquaIOT já foi notificada.',
        'snippets' => [],
    ];
}

/** @return list<string> */
function wa_inbox_regras_timezones_allowlist(): array
{
    return ['America/Sao_Paulo', 'America/Fortaleza', 'America/Manaus', 'America/Belem', 'America/Campo_Grande', 'UTC'];
}

/** @param mixed $v */
function wa_inbox_regras_normalize_hhmm(mixed $v, string $fallback): string
{
    $s = trim((string)$v);
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)) {
        return $fallback;
    }
    $h = max(0, min(23, (int)$m[1]));
    $min = max(0, min(59, (int)$m[2]));

    return sprintf('%02d:%02d', $h, $min);
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function wa_inbox_regras_normalize(array $row): array
{
    $d = wa_inbox_regras_default();
    $tz = trim((string)($row['timezone'] ?? $d['timezone']));
    if (!in_array($tz, wa_inbox_regras_timezones_allowlist(), true)) {
        $tz = $d['timezone'];
    }
    $d['horario_enabled'] = !empty($row['horario_enabled']);
    $d['timezone'] = $tz;
    $d['weekdays_only'] = array_key_exists('weekdays_only', $row) ? (bool)$row['weekdays_only'] : true;
    $d['hora_inicio'] = wa_inbox_regras_normalize_hhmm($row['hora_inicio'] ?? null, '09:00');
    $d['hora_fim'] = wa_inbox_regras_normalize_hhmm($row['hora_fim'] ?? null, '18:00');
    if ($d['hora_inicio'] >= $d['hora_fim']) {
        $d['hora_fim'] = '18:00';
        if ($d['hora_inicio'] >= $d['hora_fim']) {
            $d['hora_inicio'] = '09:00';
        }
    }
    $d['outside_message'] = mb_substr(trim((string)($row['outside_message'] ?? $d['outside_message'])), 0, 4000);
    $d['outside_cooldown_min'] = max(5, min(10080, (int)($row['outside_cooldown_min'] ?? $d['outside_cooldown_min'])));
    $d['welcome_enabled'] = !empty($row['welcome_enabled']);
    $d['welcome_message'] = mb_substr(trim((string)($row['welcome_message'] ?? $d['welcome_message'])), 0, 4000);
    $sn = $row['snippets'] ?? [];
    $outSn = [];
    if (is_array($sn)) {
        foreach ($sn as $it) {
            if (!is_array($it)) {
                continue;
            }
            $key = strtolower(trim((string)($it['key'] ?? '')));
            $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? '';
            if ($key === '' || strlen($key) > 32) {
                continue;
            }
            if (str_starts_with($key, 'sn_')) {
                continue;
            }
            $label = mb_substr(trim((string)($it['label'] ?? $key)), 0, 80);
            $text = mb_substr(trim((string)($it['text'] ?? '')), 0, 2000);
            if ($text === '') {
                continue;
            }
            $outSn[] = ['key' => $key, 'label' => ($label !== '' ? $label : $key), 'text' => $text];
            if (count($outSn) >= 16) {
                break;
            }
        }
    }
    $d['snippets'] = $outSn;

    return $d;
}

/** @return array<string,mixed> */
function wa_inbox_regras_load(PDO $pdo): array
{
    $st = $pdo->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
    $st->execute([WA_INBOX_REGRAS_CONFIG_CHAVE]);
    $raw = $st->fetchColumn();
    if (!$raw) {
        return wa_inbox_regras_default();
    }
    $j = json_decode((string)$raw, true);

    return wa_inbox_regras_normalize(is_array($j) ? $j : []);
}

/** @param array<string,mixed> $regras */
function wa_inbox_regras_persist(PDO $pdo, array $regras): void
{
    $json = json_encode($regras, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $exp = '2099-12-31 23:59:59';
    $pdo->prepare('INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)')
        ->execute([WA_INBOX_REGRAS_CONFIG_CHAVE, $json, $exp]);
}

/** @return array<string,mixed> */
function wa_inbox_conversa_meta_get(PDO $pdo, int $conversaId): array
{
    $st = $pdo->prepare('SELECT meta_json FROM wa_conversas WHERE id = ? LIMIT 1');
    $st->execute([$conversaId]);
    $raw = $st->fetchColumn();
    if (!$raw) {
        return [];
    }
    $j = json_decode((string)$raw, true);

    return is_array($j) ? $j : [];
}

/** @param array<string,mixed> $patch */
function wa_inbox_conversa_meta_patch(PDO $pdo, int $conversaId, array $patch): void
{
    $cur = wa_inbox_conversa_meta_get($pdo, $conversaId);
    foreach ($patch as $k => $v) {
        $cur[$k] = $v;
    }
    $pdo->prepare('UPDATE wa_conversas SET meta_json = ?, atualizado_em = NOW() WHERE id = ?')
        ->execute([json_encode($cur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $conversaId]);
}

/** Dentro do horário comercial (aberto ao cliente) — se false, está fora do horário. */
function wa_inbox_business_hours_open(array $r): bool
{
    if (empty($r['horario_enabled'])) {
        return true;
    }
    $tzName = $r['timezone'] ?? 'America/Sao_Paulo';
    try {
        $tz = new DateTimeZone($tzName);
        $dt = new DateTimeImmutable('now', $tz);
    } catch (Throwable $e) {
        return true;
    }
    $dow = (int)$dt->format('N');
    if (!empty($r['weekdays_only']) && ($dow >= 6)) {
        return false;
    }
    $hi = $dt->format('H:i');
    $start = $r['hora_inicio'] ?? '09:00';
    $end = $r['hora_fim'] ?? '18:00';

    return ($hi >= $start && $hi < $end);
}

/**
 * @return array{ok:bool,http_code:?int,error:?string,message_id:?string}
 */
function wa_inbox_auto_send_text(PDO $pdo, int $conversationId, string $phoneE164, string $bodyPlain, string $ruleKind): array
{
    $bodyTrim = mb_substr(trim($bodyPlain), 0, 4000);
    if ($bodyTrim === '') {
        return ['ok' => false, 'http_code' => null, 'error' => 'empty_body', 'message_id' => null];
    }
    $provider = WhatsAppProviderFactory::fromPdo($pdo);
    if ($provider->getName() === 'none') {
        return ['ok' => false, 'http_code' => null, 'error' => 'provider_none', 'message_id' => null];
    }
    $whatsappText = '[AquaIOT] ' . $bodyTrim;
    if (mb_strlen($whatsappText) > 4090) {
        $whatsappText = mb_substr($whatsappText, 0, 4090);
    }
    $sendResult = $provider->sendTextBroadcast([$phoneE164], $whatsappText);
    $res = $sendResult[0] ?? ['ok' => false, 'http_code' => null, 'error' => 'send_failed', 'message_id' => null];
    $ok = !empty($res['ok']);
    $msgId = isset($res['message_id']) && $res['message_id'] !== null ? (string)$res['message_id'] : null;
    $err = isset($res['error']) && $res['error'] !== null ? mb_substr((string)$res['error'], 0, 255) : null;
    $pdo->prepare("
        INSERT INTO wa_mensagens
            (conversa_id, external_id, direcao, origem, corpo, status, erro, payload_json, enviada_em)
        VALUES (?, ?, 'out', 'auto', ?, ?, ?, ?, NOW())
    ")->execute([
        $conversationId,
        $msgId,
        $bodyTrim,
        $ok ? 'sent' : 'failed',
        $err,
        json_encode([
            'provider' => $provider->getName(),
            'result' => $res,
            'auto_rule' => $ruleKind,
            'whatsapp_texto_cliente' => $whatsappText,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $pdo->prepare('
        UPDATE wa_conversas
        SET ultima_msg_em = NOW(), ultima_msg_preview = ?, atualizado_em = NOW()
        WHERE id = ?
    ')->execute([mb_substr($bodyTrim, 0, 255), $conversationId]);

    return [
        'ok' => $ok,
        'http_code' => isset($res['http_code']) ? (int)$res['http_code'] : null,
        'error' => $ok ? null : $err,
        'message_id' => $msgId,
    ];
}

function wa_inbox_apply_automatic_rules(PDO $pdo, int $conversationId, string $phoneE164, array $rules): void
{
    if (empty($rules['horario_enabled']) && empty($rules['welcome_enabled'])) {
        return;
    }
    $meta = wa_inbox_conversa_meta_get($pdo, $conversationId);
    $now = time();

    $stc = $pdo->prepare("SELECT COUNT(*) FROM wa_mensagens WHERE conversa_id = ? AND direcao = 'in'");
    $stc->execute([$conversationId]);
    $inCount = (int)$stc->fetchColumn();

    if (!empty($rules['welcome_enabled']) && $inCount === 1) {
        $welcome = trim((string)($rules['welcome_message'] ?? ''));
        if ($welcome !== '' && empty($meta['auto_welcome_sent'])) {
            wa_inbox_auto_send_text($pdo, $conversationId, $phoneE164, $welcome, 'welcome');
            wa_inbox_conversa_meta_patch($pdo, $conversationId, ['auto_welcome_sent' => $now]);

            return;
        }
    }

    if (empty($rules['horario_enabled'])) {
        return;
    }
    if (wa_inbox_business_hours_open($rules)) {
        return;
    }
    $msg = trim((string)($rules['outside_message'] ?? ''));
    if ($msg === '') {
        return;
    }
    $coolMin = max(5, min(10080, (int)($rules['outside_cooldown_min'] ?? 360)));
    $last = isset($meta['auto_ooo_last']) ? (int)$meta['auto_ooo_last'] : 0;
    if ($last > 0 && ($now - $last) < $coolMin * 60) {
        return;
    }
    wa_inbox_auto_send_text($pdo, $conversationId, $phoneE164, $msg, 'outside_hours');
    wa_inbox_conversa_meta_patch($pdo, $conversationId, ['auto_ooo_last' => $now]);
}

if ($action === 'wa_inbox_threads') {
    wa_inbox_require_admin();
    $pdo = db();

    $status = trim((string)($input['status'] ?? ''));
    $ownerId = isset($input['owner_cliente_id']) ? (int)$input['owner_cliente_id'] : 0;
    $onlyUnread = !empty($input['only_unread']) ? 1 : 0;
    $q = trim((string)($input['q'] ?? ''));
    $limit = max(1, min(200, (int)($input['limit'] ?? 50)));
    $offset = max(0, (int)($input['offset'] ?? 0));

    $where = [];
    $params = [];
    if ($status !== '') {
        $where[] = 'cv.status = ?';
        $params[] = $status;
    }
    if ($ownerId > 0) {
        $where[] = 'cv.owner_cliente_id = ?';
        $params[] = $ownerId;
    }
    if ($onlyUnread === 1) {
        $where[] = 'cv.nao_lidas > 0';
    }
    if ($q !== '') {
        $where[] = '(ct.telefone_e164 LIKE ? OR ct.nome_exibicao LIKE ? OR cv.assunto LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $hasCondoCol = wa_inbox_wa_conversas_has_condominio_id($pdo);
    $extraSel = $hasCondoCol
        ? ', ct.sistema_codigo, cv.condominio_id, co.nome AS condominio_nome'
        : ', ct.sistema_codigo';
    $extraJoin = $hasCondoCol ? ' LEFT JOIN aq_condominios co ON co.id = cv.condominio_id' : '';

    $sql = "
        SELECT
            cv.id,
            cv.status,
            cv.owner_cliente_id,
            cv.assunto,
            cv.ultima_msg_em,
            cv.ultima_msg_preview,
            cv.nao_lidas,
            ct.id AS contato_id,
            ct.telefone_e164,
            ct.nome_exibicao,
            ct.cliente_id,
            cl.nome AS cliente_nome
            {$extraSel}
        FROM wa_conversas cv
        INNER JOIN wa_contatos ct ON ct.id = cv.contato_id
        LEFT JOIN aq_clientes cl ON cl.id = ct.cliente_id
        {$extraJoin}
        {$sqlWhere}
        " . wa_inbox_smart_order_sql() . "
        LIMIT {$limit} OFFSET {$offset}
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $threads = $st->fetchAll(PDO::FETCH_ASSOC);

    json_out(['threads' => $threads]);
}

if ($action === 'wa_inbox_stats') {
    wa_inbox_require_admin();
    $pdo = db();

    $row = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'nova' THEN 1 ELSE 0 END) AS novas,
            SUM(CASE WHEN status IN ('nova','em_andamento','aguardando_cliente') THEN 1 ELSE 0 END) AS abertas,
            SUM(CASE WHEN status = 'aguardando_cliente' THEN 1 ELSE 0 END) AS aguardando_cliente,
            SUM(CASE WHEN status = 'resolvida' THEN 1 ELSE 0 END) AS resolvidas,
            SUM(CASE WHEN status = 'arquivada' THEN 1 ELSE 0 END) AS arquivadas,
            SUM(nao_lidas) AS nao_lidas
        FROM wa_conversas
    ")->fetch(PDO::FETCH_ASSOC) ?: [];

    $avg = $pdo->query("
        SELECT AVG(TIMESTAMPDIFF(SECOND, i.first_in, o.first_out)) / 3600 AS avg_h
        FROM (
            SELECT conversa_id, MIN(criada_em) AS first_in
            FROM wa_mensagens
            WHERE direcao = 'in'
            GROUP BY conversa_id
        ) i
        INNER JOIN (
            SELECT conversa_id, MIN(criada_em) AS first_out
            FROM wa_mensagens
            WHERE direcao = 'out'
            GROUP BY conversa_id
        ) o ON o.conversa_id = i.conversa_id AND o.first_out >= i.first_in
    ")->fetch(PDO::FETCH_ASSOC) ?: [];

    json_out([
        'total' => (int)($row['total'] ?? 0),
        'novas' => (int)($row['novas'] ?? 0),
        'abertas' => (int)($row['abertas'] ?? 0),
        'aguardando_cliente' => (int)($row['aguardando_cliente'] ?? 0),
        'resolvidas' => (int)($row['resolvidas'] ?? 0),
        'arquivadas' => (int)($row['arquivadas'] ?? 0),
        'nao_lidas' => (int)($row['nao_lidas'] ?? 0),
        'avg_first_response_h' => isset($avg['avg_h']) && $avg['avg_h'] !== null ? round((float)$avg['avg_h'], 2) : null,
    ]);
}

if ($action === 'wa_inbox_regras_get') {
    wa_inbox_require_admin();
    $pdo = db();
    $regras = wa_inbox_regras_load($pdo);
    json_out([
        'regras' => $regras,
        'timezones' => wa_inbox_regras_timezones_allowlist(),
        'horario_aberto_agora' => wa_inbox_business_hours_open($regras),
    ]);
}

if ($action === 'wa_inbox_regras_save') {
    $admin = wa_inbox_require_admin();
    $pdo = db();
    rl_check('wa_inbox_regras_save_' . (string)($admin['id'] ?? 0), 20, 3600, get_real_ip());
    $regras = wa_inbox_regras_normalize(is_array($input['regras'] ?? null) ? $input['regras'] : []);
    wa_inbox_regras_persist($pdo, $regras);
    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_regras_save',
        'aq_config',
        WA_INBOX_REGRAS_CONFIG_CHAVE,
        'Regras automáticas Inbox',
        ['horario_enabled' => !empty($regras['horario_enabled']), 'welcome_enabled' => !empty($regras['welcome_enabled']), 'snippets' => count($regras['snippets'] ?? [])]
    );
    json_out(['ok' => true, 'regras' => $regras, 'horario_aberto_agora' => wa_inbox_business_hours_open($regras)]);
}

if ($action === 'wa_inbox_contato_cliente') {
    wa_inbox_require_admin();
    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $base = wa_inbox_resolve_conversa_contato($pdo, $conversationId);
    if ($base === null) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $cliente = null;
    $cid = $base['cliente_id'];
    if ($cid !== null && $cid > 0) {
        $waCols = wa_inbox_aq_clientes_has_whatsapp_cols($pdo);
        $sql = 'SELECT id, nome, email, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, ativo, admin, vendedor, criado_em, ultimo_login';
        if ($waCols) {
            $sql .= ', alertas_whatsapp, telefone_whatsapp';
        }
        $sql .= ' FROM aq_clientes WHERE id = ? LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute([$cid]);
        $cliente = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $condominios = [];
    $sistemas = [];
    if ($cid !== null && $cid > 0) {
        try {
            $stc = $pdo->prepare("
                SELECT DISTINCT c.id, c.nome
                FROM aq_permissoes p
                INNER JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = p.sistema_codigo
                INNER JOIN aq_condominios c ON c.id = cs.condominio_id
                WHERE p.cliente_id = ?
                ORDER BY c.nome
            ");
            $stc->execute([$cid]);
            $condominios = $stc->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $condominios = [];
        }
        try {
            $sts = $pdo->prepare("
                SELECT cs.sistema_codigo, cs.condominio_id,
                       COALESCE(cs.alias, p.local_nome, CONCAT('#', cs.sistema_codigo)) AS label
                FROM aq_condominio_sistemas cs
                INNER JOIN aq_permissoes p ON p.sistema_codigo = cs.sistema_codigo AND p.cliente_id = ?
                ORDER BY label
            ");
            $sts->execute([$cid]);
            $sistemas = $sts->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $sistemas = [];
        }
    }

    json_out([
        'vinculo_ctx_disponivel' => wa_inbox_wa_conversas_has_condominio_id($pdo),
        'conversa' => [
            'id' => (int)$conversationId,
            'condominio_id' => $base['condominio_id'],
        ],
        'contato' => [
            'id' => $base['contato_id'],
            'telefone_e164' => $base['telefone_e164'],
            'nome_exibicao' => $base['nome_exibicao'],
            'cliente_id' => $base['cliente_id'],
            'sistema_codigo' => $base['sistema_codigo'],
        ],
        'cliente' => $cliente,
        'condominios' => $condominios,
        'sistemas' => $sistemas,
    ]);
}

if ($action === 'wa_inbox_contato_link') {
    $admin = wa_inbox_require_admin();
    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    $clienteId = (int)($input['cliente_id'] ?? 0);
    if ($conversationId <= 0 || $clienteId <= 0) {
        json_out(['error' => 'conversation_id e cliente_id são obrigatórios'], 422);
    }
    $base = wa_inbox_resolve_conversa_contato($pdo, $conversationId);
    if ($base === null) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $chk = $pdo->prepare('SELECT id FROM aq_clientes WHERE id = ? LIMIT 1');
    $chk->execute([$clienteId]);
    if (!$chk->fetchColumn()) {
        json_out(['error' => 'Cliente não encontrado'], 404);
    }
    $pdo->prepare('UPDATE wa_contatos SET cliente_id = ? WHERE id = ?')->execute([$clienteId, $base['contato_id']]);
    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_contato_link',
        'wa_contatos',
        (string)$base['contato_id'],
        'Vínculo WhatsApp → cliente',
        ['cliente_id' => $clienteId, 'conversa_id' => $conversationId]
    );
    json_out(['ok' => true, 'cliente_id' => $clienteId]);
}

if ($action === 'wa_inbox_contato_unlink') {
    $admin = wa_inbox_require_admin();
    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $base = wa_inbox_resolve_conversa_contato($pdo, $conversationId);
    if ($base === null) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $pdo->prepare('UPDATE wa_contatos SET cliente_id = NULL, sistema_codigo = NULL WHERE id = ?')->execute([$base['contato_id']]);
    if (wa_inbox_wa_conversas_has_condominio_id($pdo)) {
        $pdo->prepare('UPDATE wa_conversas SET condominio_id = NULL WHERE id = ?')->execute([$conversationId]);
    }
    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_contato_unlink',
        'wa_contatos',
        (string)$base['contato_id'],
        'Desvínculo WhatsApp → cliente',
        ['conversa_id' => $conversationId]
    );
    json_out(['ok' => true]);
}

if ($action === 'wa_inbox_contato_criar_cliente') {
    $admin = wa_inbox_require_admin();
    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $base = wa_inbox_resolve_conversa_contato($pdo, $conversationId);
    if ($base === null) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    if (!empty($base['cliente_id'])) {
        json_out(['error' => 'Este contacto já está vinculado a um cliente. Desvincule ou edite no painel.'], 422);
    }

    $nome        = trim((string)($input['nome'] ?? ''));
    $email       = strtolower(trim((string)($input['email'] ?? '')));
    $senha       = (string)($input['senha'] ?? '');
    $telefone    = trim((string)($input['telefone'] ?? ''));
    $cep         = preg_replace('/\D/', '', (string)($input['cep'] ?? ''));
    $logradouro  = trim((string)($input['logradouro'] ?? ''));
    $numero      = trim((string)($input['numero'] ?? ''));
    $complemento = trim((string)($input['complemento'] ?? ''));
    $bairro      = trim((string)($input['bairro'] ?? ''));
    $cidade      = trim((string)($input['cidade'] ?? ''));
    $estado      = strtoupper(trim((string)($input['estado'] ?? '')));

    if ($nome === '' || $email === '' || $senha === '' || $telefone === '' || $cep === '' || $logradouro === '' || $numero === '' || $bairro === '' || $cidade === '' || $estado === '') {
        json_out(['error' => 'Todos os campos obrigatórios devem ser preenchidos'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['error' => 'Email inválido'], 400);
    }
    if (strlen($senha) < 8) {
        json_out(['error' => 'Senha deve ter ao menos 8 caracteres'], 400);
    }

    $waCols = wa_inbox_aq_clientes_has_whatsapp_cols($pdo);
    [$wOpt, $wTel] = wa_inbox_normalizar_whatsapp_alerta(is_string($input['telefone_whatsapp'] ?? null) ? $input['telefone_whatsapp'] : '');

    try {
        $pdo->beginTransaction();
        if ($waCols) {
            $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor, alertas_whatsapp, telefone_whatsapp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $nome,
                $email,
                password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]),
                $telefone,
                $cep,
                $logradouro,
                $numero,
                $complemento !== '' ? $complemento : null,
                $bairro,
                $cidade,
                $estado,
                0,
                0,
                $wOpt,
                $wTel,
            ]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $nome,
                $email,
                password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]),
                $telefone,
                $cep,
                $logradouro,
                $numero,
                $complemento !== '' ? $complemento : null,
                $bairro,
                $cidade,
                $estado,
                0,
                0,
            ]);
        }
        $newId = (int)$pdo->lastInsertId();
        $pdo->prepare("
            UPDATE wa_contatos
            SET cliente_id = ?, nome_exibicao = COALESCE(NULLIF(TRIM(?), ''), nome_exibicao)
            WHERE id = ?
        ")->execute([$newId, $nome, $base['contato_id']]);
        // Conta AquaIoT (login único no Hidro): sem ela o cliente não entraria. Falhou → desfaz tudo.
        require_once __DIR__ . '/../../lib/ContaAquaIot.php';
        $conta = ContaAquaIot::provisionar($pdo, $newId);
        if (!$conta['ok']) {
            $pdo->rollBack();
            json_out(['error' => 'Cliente não criado: ' . $conta['erro']], 502);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'duplicate')) {
            json_out(['error' => 'Este email já está cadastrado'], 409);
        }
        json_out(['error' => 'Erro ao criar cliente'], 500);
    }

    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_contato_criar_cliente',
        'aq_clientes',
        (string)$newId,
        $nome,
        ['conversa_id' => $conversationId, 'contato_id' => $base['contato_id']]
    );
    json_out(['ok' => true, 'id' => $newId, 'cliente_id' => $newId, 'message' => 'Cliente criado.' . ContaAquaIot::avisoSenha($conta)]);
}

if ($action === 'wa_inbox_conversation_vinculo') {
    $admin = wa_inbox_require_admin();
    $pdo = db();
    if (!wa_inbox_wa_conversas_has_condominio_id($pdo)) {
        json_out(['error' => 'Coluna wa_conversas.condominio_id ausente. Execute deploy/sql/wa-inbox-conversa-vinculo.sql'], 503);
    }
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $condoRaw = $input['condominio_id'] ?? null;
    $sisRaw = $input['sistema_codigo'] ?? null;
    $condominioId = ($condoRaw === null || $condoRaw === '') ? null : (int)$condoRaw;
    if ($condominioId !== null && $condominioId <= 0) {
        $condominioId = null;
    }
    $sistemaCodigo = ($sisRaw === null || $sisRaw === '') ? null : (int)$sisRaw;
    if ($sistemaCodigo !== null && $sistemaCodigo <= 0) {
        $sistemaCodigo = null;
    }

    $base = wa_inbox_resolve_conversa_contato($pdo, $conversationId);
    if ($base === null) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $clienteId = (int)($base['cliente_id'] ?? 0);
    if ($clienteId <= 0 && ($condominioId !== null || $sistemaCodigo !== null)) {
        json_out(['error' => 'Vincule primeiro um cliente ao contacto para associar condomínio ou sistema'], 422);
    }

    if ($condominioId === null && $sistemaCodigo === null) {
        $pdo->prepare('UPDATE wa_conversas SET condominio_id = NULL WHERE id = ?')->execute([$conversationId]);
        $pdo->prepare('UPDATE wa_contatos SET sistema_codigo = NULL WHERE id = ?')->execute([$base['contato_id']]);
        audit_log(
            ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
            'wa_inbox_conversation_vinculo',
            'wa_conversas',
            (string)$conversationId,
            'Limpar vínculo operação (condomínio/sistema)',
            ['contato_id' => $base['contato_id']]
        );
        json_out(['ok' => true, 'condominio_id' => null, 'sistema_codigo' => null]);
    }

    if ($condominioId !== null) {
        $chk = $pdo->prepare("
            SELECT 1
            FROM aq_permissoes p
            INNER JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = p.sistema_codigo
            WHERE p.cliente_id = ? AND cs.condominio_id = ?
            LIMIT 1
        ");
        $chk->execute([$clienteId, $condominioId]);
        if (!$chk->fetchColumn()) {
            json_out(['error' => 'Condomínio inválido ou sem permissão para este cliente'], 422);
        }
    }

    if ($sistemaCodigo !== null) {
        $q = "
            SELECT cs.condominio_id
            FROM aq_condominio_sistemas cs
            INNER JOIN aq_permissoes p ON p.sistema_codigo = cs.sistema_codigo AND p.cliente_id = ?
            WHERE cs.sistema_codigo = ?
        ";
        $params = [$clienteId, $sistemaCodigo];
        if ($condominioId !== null) {
            $q .= ' AND cs.condominio_id = ?';
            $params[] = $condominioId;
        }
        $q .= ' LIMIT 1';
        $st = $pdo->prepare($q);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            json_out(['error' => 'Sistema inválido ou incompatível com o condomínio selecionado'], 422);
        }
        $resolvedCondo = (int)$row['condominio_id'];
        $finalCondo = $condominioId !== null ? $condominioId : $resolvedCondo;
        if ($condominioId !== null && $resolvedCondo !== $condominioId) {
            json_out(['error' => 'Sistema não pertence ao condomínio selecionado'], 422);
        }
        $pdo->prepare('UPDATE wa_conversas SET condominio_id = ? WHERE id = ?')->execute([$finalCondo, $conversationId]);
        $pdo->prepare('UPDATE wa_contatos SET sistema_codigo = ? WHERE id = ?')->execute([$sistemaCodigo, $base['contato_id']]);
        audit_log(
            ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
            'wa_inbox_conversation_vinculo',
            'wa_conversas',
            (string)$conversationId,
            'Vínculo operação (condomínio/sistema)',
            ['condominio_id' => $finalCondo, 'sistema_codigo' => $sistemaCodigo, 'contato_id' => $base['contato_id']]
        );
        json_out(['ok' => true, 'condominio_id' => $finalCondo, 'sistema_codigo' => $sistemaCodigo]);
    }

    $pdo->prepare('UPDATE wa_conversas SET condominio_id = ? WHERE id = ?')->execute([$condominioId, $conversationId]);
    $sisAtual = isset($base['sistema_codigo']) && $base['sistema_codigo'] !== null ? (int)$base['sistema_codigo'] : 0;
    if ($sisAtual > 0 && $condominioId !== null) {
        $chk2 = $pdo->prepare('SELECT 1 FROM aq_condominio_sistemas WHERE sistema_codigo = ? AND condominio_id = ? LIMIT 1');
        $chk2->execute([$sisAtual, $condominioId]);
        if (!$chk2->fetchColumn()) {
            $pdo->prepare('UPDATE wa_contatos SET sistema_codigo = NULL WHERE id = ?')->execute([$base['contato_id']]);
        }
    }
    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_conversation_vinculo',
        'wa_conversas',
        (string)$conversationId,
        'Vínculo condomínio na conversa',
        ['condominio_id' => $condominioId, 'contato_id' => $base['contato_id']]
    );
    $after = wa_inbox_resolve_conversa_contato($pdo, $conversationId) ?: $base;
    json_out(['ok' => true, 'condominio_id' => $after['condominio_id'], 'sistema_codigo' => $after['sistema_codigo']]);
}

if ($action === 'wa_inbox_messages') {
    wa_inbox_require_admin();
    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $limit = max(1, min(500, (int)($input['limit'] ?? 100)));
    $st = $pdo->prepare("
        SELECT id, external_id, direcao, origem, corpo, media_url, status, erro, enviada_em, criada_em, payload_json
        FROM wa_mensagens
        WHERE conversa_id = ?
        ORDER BY id DESC
        LIMIT {$limit}
    ");
    $st->execute([$conversationId]);
    $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
    foreach ($rows as &$row) {
        $row['autor_nome'] = null;
        if (($row['direcao'] ?? '') === 'out' && !empty($row['payload_json'])) {
            $pj = json_decode((string)$row['payload_json'], true);
            if (is_array($pj)) {
                $n = trim((string)($pj['by_admin_nome'] ?? ''));
                if ($n !== '') {
                    $row['autor_nome'] = $n;
                } elseif (!empty($pj['by_admin_id'])) {
                    $row['autor_nome'] = 'Operador #' . (int)$pj['by_admin_id'];
                }
                $ar = $pj['auto_rule'] ?? null;
                if ($row['autor_nome'] === null && is_string($ar) && $ar !== '') {
                    if ($ar === 'welcome') {
                        $row['autor_nome'] = 'Automático · boas-vindas';
                    } elseif ($ar === 'outside_hours') {
                        $row['autor_nome'] = 'Automático · fora de horas';
                    } else {
                        $row['autor_nome'] = 'Automático';
                    }
                }
            }
        }
        unset($row['payload_json']);
    }
    unset($row);

    // Ao abrir a thread, zera não lidas.
    $pdo->prepare("UPDATE wa_conversas SET nao_lidas = 0 WHERE id = ?")->execute([$conversationId]);

    json_out(['messages' => $rows]);
}

if ($action === 'wa_inbox_conversation_update') {
    $admin = wa_inbox_require_admin();
    $pdo = db();

    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }
    $allowed = ['nova', 'em_andamento', 'aguardando_cliente', 'resolvida', 'arquivada'];
    $status = trim((string)($input['status'] ?? ''));
    $owner = isset($input['owner_cliente_id']) ? (int)$input['owner_cliente_id'] : null;
    $assunto = isset($input['assunto']) ? trim((string)$input['assunto']) : null;

    $parts = [];
    $params = [];
    if ($status !== '') {
        if (!in_array($status, $allowed, true)) {
            json_out(['error' => 'status inválido'], 422);
        }
        $parts[] = 'status = ?';
        $params[] = $status;
    }
    if ($owner !== null) {
        $parts[] = 'owner_cliente_id = ?';
        $params[] = $owner > 0 ? $owner : null;
    }
    if ($assunto !== null) {
        $parts[] = 'assunto = ?';
        $params[] = $assunto !== '' ? mb_substr($assunto, 0, 190) : null;
    }
    if ($parts === []) {
        json_out(['error' => 'Nada para atualizar'], 422);
    }
    $parts[] = 'atualizado_em = NOW()';
    $params[] = $conversationId;

    $oldSt = $pdo->prepare('SELECT status, owner_cliente_id, assunto FROM wa_conversas WHERE id = ? LIMIT 1');
    $oldSt->execute([$conversationId]);
    $before = $oldSt->fetch(PDO::FETCH_ASSOC) ?: null;

    $pdo->prepare('UPDATE wa_conversas SET ' . implode(', ', $parts) . ' WHERE id = ?')->execute($params);

    $newSt = $pdo->prepare('SELECT status, owner_cliente_id, assunto FROM wa_conversas WHERE id = ? LIMIT 1');
    $newSt->execute([$conversationId]);
    $after = $newSt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($before !== null && $after !== null) {
        audit_log(
            ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
            'wa_inbox_conversation_update',
            'wa_conversas',
            (string)$conversationId,
            'Conversa WhatsApp',
            ['before' => $before, 'after' => $after]
        );
    }
    json_out(['ok' => true]);
}

if ($action === 'wa_inbox_send_media') {
    $admin = wa_inbox_require_admin();
    rl_check('wa_inbox_send_media_' . (string)$admin['id'], 30, 3600, get_real_ip());
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(['error' => 'Método inválido'], 405);
    }

    $pdo = db();
    $conversationId = (int)($input['conversation_id'] ?? 0);
    if ($conversationId <= 0) {
        json_out(['error' => 'conversation_id obrigatório'], 422);
    }

    $f = $_FILES['file'] ?? null;
    if (!is_array($f) || (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_out(['error' => 'Envie um ficheiro (JPEG, PNG, WebP ou PDF).'], 422);
    }
    $tmp = (string)($f['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        json_out(['error' => 'Upload inválido'], 400);
    }

    $size = (int)($f['size'] ?? 0);
    $origName = (string)($f['name'] ?? 'ficheiro');
    $captionUser = trim((string)($input['caption'] ?? ''));

    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($tmp);
    if (!is_string($mime) || $mime === '') {
        json_out(['error' => 'Não foi possível validar o tipo do ficheiro'], 415);
    }

    $allowed = [
        'image/jpeg' => ['max' => 5 * 1024 * 1024, 'kind' => 'image', 'label' => '📷 Imagem'],
        'image/png' => ['max' => 5 * 1024 * 1024, 'kind' => 'image', 'label' => '📷 Imagem'],
        'image/webp' => ['max' => 5 * 1024 * 1024, 'kind' => 'image', 'label' => '📷 Imagem'],
        'application/pdf' => ['max' => 12 * 1024 * 1024, 'kind' => 'document', 'label' => '📎 PDF'],
    ];
    if (!isset($allowed[$mime])) {
        json_out(['error' => 'Tipo não permitido. Use JPEG, PNG, WebP ou PDF.'], 415);
    }
    if ($size <= 0 || $size > $allowed[$mime]['max']) {
        json_out(['error' => 'Ficheiro demasiado grande ou vazio para este tipo'], 413);
    }

    $bin = file_get_contents($tmp);
    if ($bin === false || $bin === '') {
        json_out(['error' => 'Leitura do ficheiro falhou'], 500);
    }

    $provider = WhatsAppProviderFactory::fromPdo($pdo);
    if ($provider->getName() === 'none') {
        json_out(['error' => 'WhatsApp provider desativado. Configure WHATSAPP_PROVIDER=zapi.'], 422);
    }

    $st = $pdo->prepare("
        SELECT cv.id, ct.telefone_e164
        FROM wa_conversas cv
        INNER JOIN wa_contatos ct ON ct.id = cv.contato_id
        WHERE cv.id = ?
        LIMIT 1
    ");
    $st->execute([$conversationId]);
    $conv = $st->fetch(PDO::FETCH_ASSOC);
    if (!$conv) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $phone = (string)$conv['telefone_e164'];
    if ($phone === '') {
        json_out(['error' => 'Contato sem telefone válido'], 422);
    }

    $opNome = trim((string)$admin['nome']);
    if ($opNome === '') {
        $opNome = 'Operador #' . (int)$admin['id'];
    }
    $safeNome = preg_replace('/[*_`]/u', '', str_replace(["\r", "\n"], ' ', $opNome)) ?? $opNome;
    $captionWa = 'AquaIOT · ' . $safeNome;
    if ($captionUser !== '') {
        $captionWa .= "\n\n" . $captionUser;
    }
    $captionWa = mb_substr($captionWa, 0, 1024);

    $dataUri = 'data:' . $mime . ';base64,' . base64_encode($bin);

    $safeFile = basename(str_replace('\\', '/', $origName));
    $safeFile = preg_replace('/[^\p{L}\p{N}\.\-\_ ]/u', '', $safeFile) ?? 'ficheiro';
    $safeFile = mb_substr(trim($safeFile) !== '' ? trim($safeFile) : 'ficheiro', 0, 160);

    if ($allowed[$mime]['kind'] === 'image') {
        $r = $provider->sendImageTo($phone, $dataUri, $captionWa);
    } else {
        $base = pathinfo($safeFile, PATHINFO_FILENAME);
        if ($base === '' || $base === '.') {
            $base = 'documento';
        }
        $r = $provider->sendDocumentTo($phone, $dataUri, $base . '.pdf', 'pdf', $captionWa);
    }

    $ok = !empty($r['ok']);
    $msgStatus = $ok ? 'sent' : 'failed';
    $msgId = isset($r['message_id']) && $r['message_id'] !== null ? (string)$r['message_id'] : null;
    $err = isset($r['error']) && $r['error'] !== null ? mb_substr((string)$r['error'], 0, 255) : null;

    $label = $allowed[$mime]['label'];
    if ($allowed[$mime]['kind'] === 'image') {
        $corpoDb = $captionUser !== '' ? ($label . "\n" . $captionUser) : $label;
    } else {
        $corpoDb = $captionUser !== '' ? ($label . ' · ' . $safeFile . "\n" . $captionUser) : ($label . ' · ' . $safeFile);
    }

    $pdo->prepare("
        INSERT INTO wa_mensagens
            (conversa_id, external_id, direcao, origem, corpo, media_url, status, erro, payload_json, enviada_em)
        VALUES (?, ?, 'out', 'agente', ?, NULL, ?, ?, ?, NOW())
    ")->execute([
        $conversationId,
        $msgId,
        mb_substr($corpoDb, 0, 10000),
        $msgStatus,
        $err,
        json_encode([
            'provider' => $provider->getName(),
            'result' => $r,
            'by_admin_id' => $admin['id'],
            'by_admin_nome' => $opNome,
            'outbound' => [
                'mime' => $mime,
                'bytes' => $size,
                'orig_filename' => $safeFile,
                'kind' => $allowed[$mime]['kind'],
            ],
        ], JSON_UNESCAPED_UNICODE),
    ]);

    $preview = mb_substr(preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' ', $corpoDb)), 0, 255);
    $pdo->prepare("
        UPDATE wa_conversas
        SET
            status = CASE WHEN status = 'nova' THEN 'em_andamento' ELSE status END,
            owner_cliente_id = COALESCE(owner_cliente_id, ?),
            ultima_msg_em = NOW(),
            ultima_msg_preview = ?,
            atualizado_em = NOW()
        WHERE id = ?
    ")->execute([
        $admin['id'],
        $preview,
        $conversationId,
    ]);

    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_send_media',
        'wa_conversas',
        (string)$conversationId,
        'Mídia enviada WhatsApp',
        [
            'ok' => $ok,
            'provider' => $provider->getName(),
            'mime' => $mime,
            'bytes' => $size,
            'orig_filename' => $safeFile,
            'http_code' => $r['http_code'] ?? null,
            'message_id' => $msgId,
            'error' => $ok ? null : ($r['error'] ?? 'send_failed'),
        ]
    );

    json_out([
        'ok' => $ok,
        'provider' => $provider->getName(),
        'http_code' => $r['http_code'] ?? null,
        'error' => $ok ? null : ($r['error'] ?? 'send_failed'),
        'message_id' => $msgId,
    ], $ok ? 200 : 502);
}

if ($action === 'wa_inbox_send') {
    $admin = wa_inbox_require_admin();
    $pdo = db();

    $conversationId = (int)($input['conversation_id'] ?? 0);
    $body = trim((string)($input['message'] ?? $input['body'] ?? ''));
    if ($conversationId <= 0 || $body === '') {
        json_out(['error' => 'conversation_id e message são obrigatórios'], 422);
    }

    $st = $pdo->prepare("
        SELECT cv.id, ct.telefone_e164
        FROM wa_conversas cv
        INNER JOIN wa_contatos ct ON ct.id = cv.contato_id
        WHERE cv.id = ?
        LIMIT 1
    ");
    $st->execute([$conversationId]);
    $conv = $st->fetch(PDO::FETCH_ASSOC);
    if (!$conv) {
        json_out(['error' => 'Conversa não encontrada'], 404);
    }
    $phone = (string)$conv['telefone_e164'];
    if ($phone === '') {
        json_out(['error' => 'Contato sem telefone válido'], 422);
    }

    $provider = WhatsAppProviderFactory::fromPdo($pdo);
    if ($provider->getName() === 'none') {
        json_out(['error' => 'WhatsApp provider desativado. Configure WHATSAPP_PROVIDER=zapi.'], 422);
    }

    $opNome = trim((string)$admin['nome']);
    if ($opNome === '') {
        $opNome = 'Operador #' . (int)$admin['id'];
    }
    // O WhatsApp só mostra o número da instância; o cliente não vê o nome do operador da inbox.
    // Enviamos assinatura no próprio texto (o painel continua a mostrar só o corpo digitado em `corpo`).
    $safeNome = preg_replace('/[*_`]/u', '', str_replace(["\r", "\n"], ' ', $opNome)) ?? $opNome;
    $bodyWhatsapp = 'AquaIOT · ' . $safeNome . "\n\n" . $body;
    if (mb_strlen($bodyWhatsapp) > 4090) {
        $bodyWhatsapp = mb_substr($bodyWhatsapp, 0, 4090);
    }

    $sendResult = $provider->sendTextBroadcast([$phone], $bodyWhatsapp);
    $r = $sendResult[0] ?? ['ok' => false, 'http_code' => null, 'error' => 'send_failed', 'message_id' => null];
    $ok = !empty($r['ok']);
    $msgStatus = $ok ? 'sent' : 'failed';
    $msgId = isset($r['message_id']) && $r['message_id'] !== null ? (string)$r['message_id'] : null;
    $err = isset($r['error']) && $r['error'] !== null ? mb_substr((string)$r['error'], 0, 255) : null;

    $pdo->prepare("
        INSERT INTO wa_mensagens
            (conversa_id, external_id, direcao, origem, corpo, status, erro, payload_json, enviada_em)
        VALUES (?, ?, 'out', 'agente', ?, ?, ?, ?, NOW())
    ")->execute([
        $conversationId,
        $msgId,
        mb_substr($body, 0, 10000),
        $msgStatus,
        $err,
        json_encode([
            'provider' => $provider->getName(),
            'result' => $r,
            'by_admin_id' => $admin['id'],
            'by_admin_nome' => $opNome,
            'whatsapp_texto_cliente' => $bodyWhatsapp,
        ], JSON_UNESCAPED_UNICODE),
    ]);

    $pdo->prepare("
        UPDATE wa_conversas
        SET
            status = CASE WHEN status = 'nova' THEN 'em_andamento' ELSE status END,
            owner_cliente_id = COALESCE(owner_cliente_id, ?),
            ultima_msg_em = NOW(),
            ultima_msg_preview = ?,
            atualizado_em = NOW()
        WHERE id = ?
    ")->execute([
        $admin['id'],
        mb_substr($body, 0, 255),
        $conversationId,
    ]);

    audit_log(
        ['id' => $admin['id'], 'nome' => $admin['nome'], 'admin' => true],
        'wa_inbox_send',
        'wa_conversas',
        (string)$conversationId,
        'Mensagem enviada WhatsApp',
        [
            'ok' => $ok,
            'provider' => $provider->getName(),
            'http_code' => $r['http_code'] ?? null,
            'message_id' => $msgId,
            'body_preview' => mb_substr($bodyWhatsapp, 0, 180),
            'error' => $ok ? null : ($r['error'] ?? 'send_failed'),
        ]
    );

    json_out([
        'ok' => $ok,
        'provider' => $provider->getName(),
        'http_code' => $r['http_code'] ?? null,
        'error' => $ok ? null : ($r['error'] ?? 'send_failed'),
        'message_id' => $msgId,
    ], $ok ? 200 : 502);
}

if ($action === 'wa_zapi_webhook') {
    $pdo = db();

    // Segurança opcional do webhook
    $cfgSecret = trim((string)(defined('ZAPI_WEBHOOK_SECRET') ? ZAPI_WEBHOOK_SECRET : ''));
    if ($cfgSecret !== '') {
        $provided = (string)($input['secret'] ?? ($_SERVER['HTTP_X_ZAPI_SECRET'] ?? ''));
        if (!hash_equals($cfgSecret, $provided)) {
            json_out(['error' => 'Webhook secret inválido'], 403);
        }
    }

    // Body JSON já foi lido em api/index.php (php://input não pode ser relido).
    $payload = is_array($input) ? $input : [];
    unset($payload['action'], $payload['secret']);
    if ($payload === []) {
        json_out(['error' => 'Payload inválido'], 422);
    }

    [$eventId, $dedupe] = wa_inbox_zapi_dedupe_pair($payload);

    try {
        $pdo->prepare("
            INSERT INTO wa_webhook_eventos (provider, event_external_id, dedupe_key, payload_json, processado_ok)
            VALUES ('zapi', ?, ?, ?, 0)
        ")->execute([
            $eventId,
            $dedupe,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    } catch (Throwable $e) {
        // Duplicado: idempotente
        if (str_contains(strtolower($e->getMessage()), 'duplicate')) {
            json_out(['ok' => true, 'deduped' => true]);
        }
        throw $e;
    }

    $eventType = (string)($payload['type'] ?? '');
    $isReceivedCb = strcasecmp($eventType, 'ReceivedCallback') === 0
        || strcasecmp($eventType, 'ReceivedCallBack') === 0;
    $skipNoise = ['ConnectedCallback', 'DisconnectedCallback', 'PresenceChatCallback', 'ChatPresenceCallback'];
    if (in_array($eventType, $skipNoise, true)) {
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = 'skip_event_type' WHERE dedupe_key = ?")->execute([$dedupe]);
        json_out(['ok' => true, 'skipped' => $eventType]);
    }

    if ($eventType === 'DeliveryCallback') {
        $ids = wa_inbox_collect_status_message_ids($payload);
        $any = false;
        foreach ($ids as $mid) {
            $r = wa_inbox_apply_lifecycle_update($pdo, $mid, 'delivered', $payload);
            if ($r['updated']) {
                $any = true;
            }
        }
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = ? WHERE dedupe_key = ?")->execute([
            $any ? null : 'status_msg_not_found',
            $dedupe,
        ]);
        json_out(['ok' => true, 'type' => 'delivery', 'ids' => $ids, 'updated_any' => $any]);
    }

    if ($eventType === 'MessageStatusCallback') {
        $updates = wa_inbox_pick_lifecycle_updates($payload);
        if ($updates === []) {
            $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = 'message_status_incomplete' WHERE dedupe_key = ?")->execute([$dedupe]);
            json_out(['ok' => true, 'skipped' => 'message_status_incomplete']);
        }
        $any = false;
        foreach ($updates as $u) {
            $r = wa_inbox_apply_lifecycle_update($pdo, $u['message_id'], $u['status'], $payload);
            if ($r['updated']) {
                $any = true;
            }
        }
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = ? WHERE dedupe_key = ?")->execute([
            $any ? null : 'status_msg_not_found',
            $dedupe,
        ]);
        json_out(['ok' => true, 'type' => 'message_status', 'updated_any' => $any, 'count' => count($updates)]);
    }

    if ($isReceivedCb && !empty($payload['fromMe'])) {
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = 'skip_from_me' WHERE dedupe_key = ?")->execute([$dedupe]);
        json_out(['ok' => true, 'skipped' => 'from_me']);
    }

    $phone = wa_inbox_pick_phone($payload);
    $textBody = trim(wa_inbox_pick_text($payload));
    $senderName = wa_inbox_pick_sender_name($payload);
    $mediaKind = wa_inbox_pick_inbound_media_kind($payload);
    $mediaUrl = wa_inbox_truncate_media_url(wa_inbox_pick_inbound_media_url($payload));

    if ($phone === '') {
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = 'skip_no_phone' WHERE dedupe_key = ?")->execute([$dedupe]);
        json_out(['ok' => true, 'skipped' => 'no_phone']);
    }
    if ($textBody !== '') {
        $body = $textBody;
    } elseif ($mediaKind !== null) {
        $body = wa_inbox_inbound_label_for_media($mediaKind);
    } else {
        $body = '[mensagem sem texto]';
    }

    try {
        [, $conversationId] = wa_inbox_upsert_contact_and_conversation($pdo, $phone, $senderName, $body);
        $pdo->prepare("
            INSERT INTO wa_mensagens
                (conversa_id, external_id, direcao, origem, corpo, media_url, status, payload_json, enviada_em)
            VALUES (?, ?, 'in', 'zapi', ?, ?, 'received', ?, NOW())
            ON DUPLICATE KEY UPDATE
                payload_json = VALUES(payload_json),
                media_url = COALESCE(VALUES(media_url), media_url),
                corpo = VALUES(corpo)
        ")->execute([
            $conversationId,
            $eventId,
            mb_substr($body, 0, 10000),
            $mediaUrl,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        try {
            $regras = wa_inbox_regras_load($pdo);
            wa_inbox_apply_automatic_rules($pdo, $conversationId, $phone, $regras);
        } catch (Throwable $e) {
            // Não invalidar o webhook por falha em regras automáticas
        }
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 1, erro = NULL WHERE dedupe_key = ?")->execute([$dedupe]);
        json_out(['ok' => true, 'conversation_id' => $conversationId]);
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE wa_webhook_eventos SET processado_ok = 0, erro = ? WHERE dedupe_key = ?")
            ->execute([mb_substr($e->getMessage(), 0, 255), $dedupe]);
        json_out(['error' => 'Falha ao processar webhook'], 500);
    }
}
