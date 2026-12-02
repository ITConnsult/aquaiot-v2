<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/AdminPainelAcl.php';
require_once dirname(__DIR__) . '/Instagram/IgMarketingAcl.php';

/** Todas as actions do módulo Blog (painel admin). */
function blog_marketing_action_names(): array
{
    return [
        'blog_post_listar',
        'blog_post_get',
        'blog_post_salvar',
        'blog_post_gerar_sugestoes',
        'blog_post_escolher_sugestao',
        'blog_post_preview',
        'blog_post_aprovar',
        'blog_post_rejeitar',
        'blog_post_publicar_agora',
        'blog_post_excluir',
        'blog_post_capa',
    ];
}

function blog_marketing_admin_perfil_acoes(int $clienteId, ?PDO $pdo = null): array
{
    static $cache = [];
    if ($clienteId <= 0) {
        return [];
    }
    if (isset($cache[$clienteId])) {
        return $cache[$clienteId];
    }
    $pdo = $pdo ?? db();
    if (! ig_marketing_admin_perfil_column_exists($pdo)) {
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
        $all = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $cache[$clienteId] = array_values(array_intersect($all, blog_marketing_action_names()));
    } catch (Throwable $e) {
        $cache[$clienteId] = [];
    }

    return $cache[$clienteId];
}

function blog_marketing_session_has_access(?string $action = null): bool
{
    if (empty($_SESSION['aq_admin']) || empty($_SESSION['aq_id'])) {
        return false;
    }
    $tabs = $_SESSION['aq_admin_tabs'] ?? ['*'];
    if (! is_array($tabs)) {
        $tabs = ['*'];
    }
    if (aquaiot_admin_painel_tabs_is_full($tabs)) {
        return true;
    }
    if (in_array('blog', $tabs, true)) {
        return true;
    }
    $perfilAcoes = blog_marketing_admin_perfil_acoes((int) $_SESSION['aq_id']);
    if ($perfilAcoes === []) {
        return false;
    }
    if ($action === null || $action === '') {
        return count($perfilAcoes) > 0;
    }

    return in_array($action, $perfilAcoes, true);
}

/**
 * @return array{id:int,nome:string,admin:bool}
 */
function require_blog_marketing(?string $action = null): array
{
    if (empty($_SESSION['aq_id'])) {
        json_out(['error' => 'Não autenticado'], 401);
    }
    if (empty($_SESSION['aq_admin'])) {
        json_out(['error' => 'Acesso negado — apenas administradores'], 403);
    }
    if (! blog_marketing_session_has_access($action)) {
        json_out(['error' => 'Sem permissão para o módulo Blog. Peça acesso ao super administrador.'], 403);
    }
    $u = [
        'id'    => (int) $_SESSION['aq_id'],
        'nome'  => (string) ($_SESSION['aq_nome'] ?? ''),
        'admin' => true,
    ];
    session_write_close();

    return $u;
}
