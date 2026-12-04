<?php

declare(strict_types=1);

/**
 * Webhooks outbound parceiros (F2).
 * Assinatura: X-AquaIOT-Signature: sha256=<hmac_sha256(body, signing_secret)>
 */
class PartnerWebhook
{
    public const EVENTS = [
        'alert.disparado',
        'alert.resolvido',
        'system.offline',
        'system.online',
        'nivel.critico',
    ];

    public const MAX_ATTEMPTS = 3;

    /** Garante coluna signing_secret (HMAC) se a migração F1 não a tinha. */
    public static function ensureSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $n = (int) db()->query("
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'aq_parceiro_webhooks'
                  AND COLUMN_NAME = 'signing_secret'
            ")->fetchColumn();
            if ($n < 1) {
                db()->exec("
                    ALTER TABLE aq_parceiro_webhooks
                      ADD COLUMN signing_secret VARCHAR(128) NULL
                      COMMENT 'HMAC secret (plaintext; mostrado 1x na criação)'
                      AFTER secret_hash
                ");
            }
        } catch (Throwable $e) {
            error_log('[PartnerWebhook] ensureSchema: ' . $e->getMessage());
        }
    }

    public static function generateSecret(): string
    {
        return 'whsec_' . bin2hex(random_bytes(24));
    }

    /** @param list<string> $eventos */
    public static function normalizeEvents(array $eventos): array
    {
        $out = [];
        foreach ($eventos as $e) {
            $e = strtolower(trim((string) $e));
            if (in_array($e, self::EVENTS, true)) {
                $out[$e] = true;
            }
        }

        return array_keys($out);
    }

    /**
     * @param list<string> $eventos
     * @return array{id:int,url:string,eventos:list<string>,secret:string}
     */
    public static function create(int $parceiroId, string $url, array $eventos, ?string $secretPlain = null): array
    {
        self::ensureSchema();
        $url = trim($url);
        if (!preg_match('#^https://#i', $url)) {
            throw new InvalidArgumentException('URL do webhook deve ser HTTPS');
        }
        if (strlen($url) > 512) {
            throw new InvalidArgumentException('URL demasiado longa');
        }
        $eventos = self::normalizeEvents($eventos);
        if ($eventos === []) {
            throw new InvalidArgumentException('Indique pelo menos um evento válido');
        }
        $secret = $secretPlain !== null && $secretPlain !== '' ? $secretPlain : self::generateSecret();
        if (strlen($secret) < 16 || strlen($secret) > 128) {
            throw new InvalidArgumentException('Secret inválido (16–128 chars)');
        }
        $hash = hash('sha256', $secret);
        db()->prepare("
            INSERT INTO aq_parceiro_webhooks (parceiro_id, url, secret_hash, signing_secret, eventos_json, ativo)
            VALUES (?,?,?,?,?,1)
        ")->execute([
            $parceiroId,
            $url,
            $hash,
            $secret,
            json_encode($eventos, JSON_UNESCAPED_UNICODE),
        ]);
        $id = (int) db()->lastInsertId();

        return [
            'id'      => $id,
            'url'     => $url,
            'eventos' => $eventos,
            'secret'  => $secret,
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function listForPartner(int $parceiroId, bool $includeSecret = false): array
    {
        self::ensureSchema();
        $st = db()->prepare('SELECT * FROM aq_parceiro_webhooks WHERE parceiro_id = ? ORDER BY id DESC');
        $st->execute([$parceiroId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $r) {
            $ev = json_decode((string) ($r['eventos_json'] ?? '[]'), true);
            if (!is_array($ev)) {
                $ev = [];
            }
            $item = [
                'id'         => (int) $r['id'],
                'url'        => (string) $r['url'],
                'eventos'    => array_values($ev),
                'ativo'      => (int) $r['ativo'],
                'criado_em'  => $r['criado_em'],
                'atualizado_em' => $r['atualizado_em'] ?? null,
            ];
            if ($includeSecret && !empty($r['signing_secret'])) {
                $item['secret_prefix'] = substr((string) $r['signing_secret'], 0, 10) . '…';
            }
            $out[] = $item;
        }

        return $out;
    }

    public static function deactivate(int $parceiroId, int $webhookId): bool
    {
        $st = db()->prepare('UPDATE aq_parceiro_webhooks SET ativo = 0 WHERE id = ? AND parceiro_id = ?');
        $st->execute([$webhookId, $parceiroId]);

        return $st->rowCount() > 0;
    }

    public static function delete(int $parceiroId, int $webhookId): bool
    {
        $st = db()->prepare('DELETE FROM aq_parceiro_webhooks WHERE id = ? AND parceiro_id = ?');
        $st->execute([$webhookId, $parceiroId]);

        return $st->rowCount() > 0;
    }

    /**
     * Dispara evento para webhooks que subscrevem.
     * Se $sistemaCodigo > 0, só parceiros com esse equipamento vinculado.
     * Se $onlyParceiroId > 0, restringe a esse parceiro.
     *
     * @param array<string,mixed> $data
     */
    public static function dispatch(string $evento, int $sistemaCodigo, array $data = [], int $onlyParceiroId = 0): void
    {
        try {
            self::ensureSchema();
            if (!in_array($evento, self::EVENTS, true)) {
                return;
            }
            $pdo = db();
            $sql = "
                SELECT w.*
                FROM aq_parceiro_webhooks w
                INNER JOIN aq_parceiros p ON p.id = w.parceiro_id AND p.ativo = 1
            ";
            $params = [];
            if ($sistemaCodigo > 0) {
                $sql .= "
                    INNER JOIN aq_parceiro_sistemas ps
                      ON ps.parceiro_id = w.parceiro_id
                     AND ps.sistema_codigo = ?
                     AND ps.ativo = 1
                     AND ps.revogado_em IS NULL
                ";
                $params[] = $sistemaCodigo;
            }
            $sql .= ' WHERE w.ativo = 1';
            if ($onlyParceiroId > 0) {
                $sql .= ' AND w.parceiro_id = ?';
                $params[] = $onlyParceiroId;
            }
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $hooks = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($hooks as $hook) {
                $ev = json_decode((string) ($hook['eventos_json'] ?? '[]'), true);
                if (!is_array($ev) || !in_array($evento, $ev, true)) {
                    continue;
                }
                $secret = (string) ($hook['signing_secret'] ?? '');
                if ($secret === '') {
                    continue;
                }
                $payload = [
                    'event'          => $evento,
                    'occurred_at'    => gmdate('c'),
                    'sistema_codigo' => $sistemaCodigo > 0 ? $sistemaCodigo : null,
                    'data'           => $data,
                ];
                self::deliver((int) $hook['id'], (int) $hook['parceiro_id'], $evento, $payload, $secret, (string) $hook['url'], 1);
            }
        } catch (Throwable $e) {
            error_log('[PartnerWebhook] dispatch: ' . $e->getMessage());
        }
    }

    /**
     * Após registo de alerta AquaIOT — mapeia tipo → eventos parceiro.
     */
    public static function onAlertaDisparado(int $sistemaCodigo, string $tipo, float $valor, int $notificados = 0): void
    {
        $data = [
            'tipo'        => $tipo,
            'valor'       => $valor,
            'notificados' => $notificados,
        ];
        self::dispatch('alert.disparado', $sistemaCodigo, $data);

        if ($tipo === 'wan_offline' || str_contains($tipo, 'offline')) {
            self::dispatch('system.offline', $sistemaCodigo, $data);
        }
        if (str_contains($tipo, 'online') || $tipo === 'wan_online') {
            self::dispatch('system.online', $sistemaCodigo, $data);
        }
        if (str_contains($tipo, 'critico') || str_contains($tipo, 'ultrapassagem') || $tipo === 'nivel_critico') {
            self::dispatch('nivel.critico', $sistemaCodigo, $data);
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function deliver(
        int $webhookId,
        int $parceiroId,
        string $evento,
        array $payload,
        string $secret,
        string $url,
        int $tentativa
    ): bool {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($body === false) {
            $body = '{}';
        }
        $sig = 'sha256=' . hash_hmac('sha256', $body, $secret);

        $httpStatus = null;
        $respBody = null;
        $ok = false;
        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'User-Agent: AquaIOT-PartnerWebhook/1.0',
                        'X-AquaIOT-Signature: ' . $sig,
                        'X-AquaIOT-Event: ' . $evento,
                        'X-AquaIOT-Delivery-Attempt: ' . $tentativa,
                    ],
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ]);
                $respBody = (string) curl_exec($ch);
                $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                curl_close($ch);
                if ($err !== '' && $httpStatus === 0) {
                    $respBody = $err;
                }
                $ok = $httpStatus >= 200 && $httpStatus < 300;
            } else {
                $ctx = stream_context_create([
                    'http' => [
                        'method'  => 'POST',
                        'header'  => "Content-Type: application/json\r\nX-AquaIOT-Signature: {$sig}\r\nX-AquaIOT-Event: {$evento}\r\n",
                        'content' => $body,
                        'timeout' => 8,
                        'ignore_errors' => true,
                    ],
                ]);
                $respBody = (string) @file_get_contents($url, false, $ctx);
                if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                    $httpStatus = (int) $m[1];
                    $ok = $httpStatus >= 200 && $httpStatus < 300;
                }
            }
        } catch (Throwable $e) {
            $respBody = $e->getMessage();
            $ok = false;
        }

        $proxima = null;
        if (!$ok && $tentativa < self::MAX_ATTEMPTS) {
            $proxima = date('Y-m-d H:i:s', time() + (int) (60 * (2 ** ($tentativa - 1))));
        }

        try {
            db()->prepare("
                INSERT INTO aq_parceiro_webhook_entregas
                  (webhook_id, parceiro_id, evento, payload_json, http_status, resposta_corpo, tentativa, sucesso, proxima_tentativa_em)
                VALUES (?,?,?,?,?,?,?,?,?)
            ")->execute([
                $webhookId,
                $parceiroId,
                $evento,
                $body,
                $httpStatus,
                $respBody !== null ? mb_substr($respBody, 0, 2000) : null,
                $tentativa,
                $ok ? 1 : 0,
                $proxima,
            ]);
        } catch (Throwable $e) {
            error_log('[PartnerWebhook] log entrega: ' . $e->getMessage());
        }

        return $ok;
    }

    /** Reprocessa entregas falhadas com proxima_tentativa_em <= NOW(). */
    public static function processRetries(int $limit = 40): int
    {
        self::ensureSchema();
        $limit = max(1, min(100, $limit));
        $st = db()->query("
            SELECT e.*, w.url, w.signing_secret, w.ativo AS wh_ativo
            FROM aq_parceiro_webhook_entregas e
            INNER JOIN aq_parceiro_webhooks w ON w.id = e.webhook_id
            WHERE e.sucesso = 0
              AND e.proxima_tentativa_em IS NOT NULL
              AND e.proxima_tentativa_em <= NOW()
              AND e.tentativa < " . self::MAX_ATTEMPTS . "
            ORDER BY e.proxima_tentativa_em ASC
            LIMIT {$limit}
        ");
        $rows = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $n = 0;
        foreach ($rows as $row) {
            if (!(int) ($row['wh_ativo'] ?? 0)) {
                continue;
            }
            $secret = (string) ($row['signing_secret'] ?? '');
            if ($secret === '') {
                continue;
            }
            // Evita reprocessar o mesmo registo: limpa proxima antes
            db()->prepare('UPDATE aq_parceiro_webhook_entregas SET proxima_tentativa_em = NULL WHERE id = ?')
                ->execute([(int) $row['id']]);
            $payload = json_decode((string) $row['payload_json'], true);
            if (!is_array($payload)) {
                $payload = ['event' => $row['evento'], 'raw' => $row['payload_json']];
            }
            self::deliver(
                (int) $row['webhook_id'],
                (int) $row['parceiro_id'],
                (string) $row['evento'],
                $payload,
                $secret,
                (string) $row['url'],
                (int) $row['tentativa'] + 1
            );
            $n++;
        }

        return $n;
    }
}
