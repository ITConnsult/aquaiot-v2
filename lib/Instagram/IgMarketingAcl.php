<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/AdminPainelAcl.php';

/** Todas as actions do módulo Instagram (painel admin). */
function ig_marketing_action_names(): array
{
    return [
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
        'ig_claude_ia_status',
    ];
}

function ig_marketing_admin_perfil_column_exists(?PDO $pdo = null): bool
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
              AND COLUMN_NAME = 'admin_perfil_id'
        ")->fetchColumn();
        $v = $n >= 1;
    } catch (Throwable $e) {
    }

    return $v;
}

/** @return list<string> */
function ig_marketing_admin_perfil_acoes(int $clienteId, ?PDO $pdo = null): array
{
    static $cache = [];
    if ($clienteId <= 0) {
        return [];
    }
    if (isset($cache[$clienteId])) {
        return $cache[$clienteId];
    }
    $pdo = $pdo ?? db();
    if (!ig_marketing_admin_perfil_column_exists($pdo)) {
        $cache[$clienteId] = [];

        return [];
    }
    try {
        $st = $pdo->prepare('
            SELECT apa.acao
            FROM aq_clientes c
            INNER JOIN aq_admin_perfil_acoes apa ON apa.perfil_id = c.admin_perfil_id
            WHERE c.id = ? AND c.admin = 1 AND c.admin_perfil_id IS NOT NULL
        ');
        $st->execute([$clienteId]);
        $cache[$clienteId] = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Throwable $e) {
        $cache[$clienteId] = [];
    }

    return $cache[$clienteId];
}

function ig_marketing_session_has_access(?string $action = null): bool
{
    if (empty($_SESSION['aq_admin']) || empty($_SESSION['aq_id'])) {
        return false;
    }
    $tabs = $_SESSION['aq_admin_tabs'] ?? ['*'];
    if (!is_array($tabs)) {
        $tabs = ['*'];
    }
    if (aquaiot_admin_painel_tabs_is_full($tabs)) {
        return true;
    }
    if (in_array('instagram', $tabs, true)) {
        return true;
    }
    $perfilAcoes = ig_marketing_admin_perfil_acoes((int) $_SESSION['aq_id']);
    if ($perfilAcoes === []) {
        return false;
    }
    if ($action === null || $action === '') {
        return count(array_intersect($perfilAcoes, ig_marketing_action_names())) > 0;
    }

    return in_array($action, $perfilAcoes, true);
}

/**
 * Exige administrador com acesso ao módulo Instagram.
 *
 * @return array{id:int,nome:string,admin:bool}
 */
function require_ig_marketing(?string $action = null): array
{
    if (empty($_SESSION['aq_id'])) {
        json_out(['error' => 'Não autenticado'], 401);
    }
    if (empty($_SESSION['aq_admin'])) {
        json_out(['error' => 'Acesso negado — apenas administradores'], 403);
    }
    if (!ig_marketing_session_has_access($action)) {
        json_out(['error' => 'Sem permissão para o módulo Instagram. Peça acesso ao super administrador.'], 403);
    }
    $u = [
        'id'    => (int) $_SESSION['aq_id'],
        'nome'  => (string) ($_SESSION['aq_nome'] ?? ''),
        'admin' => true,
    ];
    session_write_close();

    return $u;
}

/** OAuth callback é público (redirect Meta); validação por state na sessão. */
function require_ig_marketing_oauth_callback(): void
{
    if (empty($_SESSION['aq_id']) || empty($_SESSION['aq_admin'])) {
        json_out(['error' => 'Sessão expirada. Volte ao painel e tente conectar novamente.'], 401);
    }
    if (!ig_marketing_session_has_access('ig_oauth_callback')) {
        json_out(['error' => 'Sem permissão para conectar Instagram'], 403);
    }
}
