<?php

declare(strict_types=1);

/**
 * ACL do painel admin: colaboradores com admin=1 podem ter acesso limitado a abas (ex.: só WhatsApp).
 * Coluna opcional `aq_clientes.admin_painel_tabs` (JSON array de strings, ex.: ["whatsapp"]).
 * NULL ou [] ou ["*"] = acesso total (comportamento legado).
 */
function aquaiot_admin_painel_tabs_column_exists(?PDO $pdo = null): bool
{
    static $v = null;
    if ($v !== null) {
        return $v;
    }
    $v = false;
    $pdo = $pdo ?? db();
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_clientes'
              AND COLUMN_NAME = 'admin_painel_tabs'
        ")->fetchColumn();
        $v = $n >= 1;
    } catch (Throwable $e) {
    }

    return $v;
}

/**
 * @return list<string>
 */
function aquaiot_admin_painel_tabs_normalize(mixed $raw, bool $isAdmin): array
{
    if (!$isAdmin) {
        return [];
    }
    if ($raw === null || $raw === '') {
        return ['*'];
    }
    if (!is_string($raw)) {
        return ['*'];
    }
    $t = trim($raw);
    if ($t === '' || $t === 'null') {
        return ['*'];
    }
    $dec = json_decode($t, true);
    if (!is_array($dec) || $dec === []) {
        return ['*'];
    }
    $out = [];
    foreach ($dec as $x) {
        if (!is_string($x)) {
            continue;
        }
        $s = strtolower(trim($x));
        if ($s === '*' || $s === 'all') {
            return ['*'];
        }
        if (preg_match('/^[a-z0-9_]{1,32}$/', $s) === 1) {
            $out[$s] = true;
        }
    }
    $list = array_keys($out);
    if ($list === []) {
        return ['*'];
    }

    return array_values(array_unique($list));
}

function aquaiot_admin_painel_tabs_is_full(array $tabs): bool
{
    return $tabs === [] || in_array('*', $tabs, true);
}

/** Ações permitidas para colaborador com painel limitado (não inclui *). */
function aquaiot_admin_painel_tabs_allowed_actions_limited(): array
{
    return [
        'me',
        'logout',
        'buscar_cep',
        'admin_clientes',
        'wa_inbox_threads',
        'wa_inbox_messages',
        'wa_inbox_send',
        'wa_inbox_send_media',
        'wa_inbox_conversation_update',
        'wa_inbox_stats',
        'wa_inbox_regras_get',
        'wa_inbox_regras_save',
        'wa_inbox_contato_cliente',
        'wa_inbox_contato_link',
        'wa_inbox_contato_criar_cliente',
        'wa_inbox_contato_unlink',
        'wa_inbox_conversation_vinculo',
        'ig_conta_status',
        'ig_oauth_start',
        'ig_oauth_callback',
        'ig_post_listar',
        'ig_post_get',
        'ig_post_salvar',
        'ig_post_upload_imagem',
        'ig_ia_imagem_prompt',
        'ig_ia_imagem_gerar',
        'ig_ia_imagem_usar',
        'ig_ia_video_prompt',
        'ig_ia_video_gerar',
        'ig_ia_video_status',
        'ig_ia_video_usar',
        'ig_autopilot_get',
        'ig_autopilot_salvar',
        'ig_autopilot_preparar_agora',
        'ig_acervo_listar',
        'ig_acervo_upload',
        'ig_acervo_salvar',
        'ig_acervo_remover',
        'ig_acervo_post',
        'ig_post_gerar_sugestoes',
        'ig_post_escolher_sugestao',
        'ig_post_preview',
        'ig_post_aprovar',
        'ig_post_rejeitar',
        'ig_post_agendar',
        'ig_post_publicar_agora',
        'ig_post_cancelar',
        'ig_post_retry',
    ];
}

function aquaiot_admin_action_allowed_for_limited_painel(string $action): bool
{
    if ($action === '') {
        return false;
    }
    if (str_starts_with($action, 'wa_inbox_')) {
        return true;
    }
    if (str_starts_with($action, 'ig_')) {
        return true;
    }

    return in_array($action, aquaiot_admin_painel_tabs_allowed_actions_limited(), true);
}

/**
 * @param list<string> $tabs
 */
function aquaiot_admin_painel_tabs_can_use_tab(array $tabs, string $tabId): bool
{
    if (aquaiot_admin_painel_tabs_is_full($tabs)) {
        return true;
    }

    return in_array(strtolower($tabId), $tabs, true);
}

/** JSON para gravar em admin_painel_tabs; null = painel completo */
function aquaiot_admin_painel_modo_to_db(?string $modo, int $admin): ?string
{
    if ($admin !== 1) {
        return null;
    }
    $m = strtolower(trim((string) $modo));
    if ($m === 'whatsapp' || $m === 'whatsapp_only') {
        return json_encode(['whatsapp'], JSON_UNESCAPED_UNICODE);
    }
    if ($m === 'instagram' || $m === 'instagram_only' || $m === 'marketing_instagram') {
        return json_encode(['instagram'], JSON_UNESCAPED_UNICODE);
    }
    if ($m === 'blog' || $m === 'blog_only' || $m === 'marketing_blog') {
        return json_encode(['blog'], JSON_UNESCAPED_UNICODE);
    }

    return null;
}
