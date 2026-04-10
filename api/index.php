<?php
/**
 * AquaIOT — API Central
 * Subir em: /api/index.php
 * Todas as chamadas: /api/?action=XXX
 */
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// CORS — lista exata de origens permitidas
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed_origins = [
    'https://aquaiot.com.br',
    'https://www.aquaiot.com.br',
];
if (in_array($origin, $allowed_origins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── SESSION ────────────────────────────────────────────────────────────────
session_name('aqsid');
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Gera CSRF token na sessão (uma vez por sessão)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function json_out(array $d, int $c = 200): void { http_response_code($c); echo json_encode($d); exit; }

function session_cliente(): array {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    $data = ['id' => $_SESSION['aq_id'], 'nome' => $_SESSION['aq_nome'], 'admin' => $_SESSION['aq_admin'], 'vendedor' => (bool)($_SESSION['aq_vendedor'] ?? false), 'demo' => (bool)($_SESSION['aq_demo'] ?? false)];
    session_write_close(); // libera o lock para permitir requisições paralelas
    return $data;
}

// Bloqueia ações de escrita para conta demo
function require_not_demo(): void {
    if (!empty($_SESSION['aq_demo'])) json_out(['error' => 'Ação não disponível na conta de demonstração.'], 403);
}

function require_admin(): void {
    $u = session_cliente();
    if (!$u['admin']) json_out(['error' => 'Acesso negado'], 403);
}

// Cache por request: ["{user_id}:{codigo}" => {perfil_id, slug, acoes[]}]
$_perm_cache = [];

// Cache por request: [codigo => feature_slug[]]
$_plano_cache = [];

// Busca dados do perfil do usuário em um sistema (com cache por request).
// Retorna ['perfil_id' => int, 'slug' => string, 'acoes' => string[]] ou null.
function _perm_lookup(array $user, int $codigo): ?array {
    global $_perm_cache;
    if ($user['admin']) return null; // admin não usa cache — passa direto
    $key = $user['id'] . ':' . $codigo;
    if (isset($_perm_cache[$key])) return $_perm_cache[$key];

    $pdo = db();
    $st = $pdo->prepare(
        'SELECT p.perfil_id, pf.slug, pf.nome
         FROM aq_permissoes p
         JOIN aq_perfis pf ON pf.id = p.perfil_id
         WHERE p.cliente_id = ? AND p.sistema_codigo = ?
         LIMIT 1'
    );
    $st->execute([$user['id'], $codigo]);
    $row = $st->fetch();
    if (!$row) { $_perm_cache[$key] = null; return null; }

    $ast = $pdo->prepare('SELECT acao FROM aq_perfis_acoes WHERE perfil_id = ?');
    $ast->execute([$row['perfil_id']]);
    $acoes = $ast->fetchAll(PDO::FETCH_COLUMN);

    $_perm_cache[$key] = ['perfil_id' => $row['perfil_id'], 'slug' => $row['slug'], 'nome' => $row['nome'], 'acoes' => $acoes];
    return $_perm_cache[$key];
}

// Verifica se o usuário tem acesso ao sistema e se a action está permitida no perfil.
// $acao vazio = só verifica acesso ao sistema (qualquer perfil). Admin sempre passa.
// Retorna o slug do perfil ('admin' para admins).
function require_perm(array $user, int $codigo, string $acao = ''): string {
    if ($user['admin']) return 'admin';
    $perm = _perm_lookup($user, $codigo);
    if (!$perm) json_out(['error' => 'Acesso negado'], 403);
    if ($acao !== '' && !in_array($acao, $perm['acoes'], true)) {
        json_out(['error' => 'Seu perfil não tem acesso a esta funcionalidade'], 403);
    }
    return $perm['slug'];
}

// Retorna o slug do perfil do usuário em um sistema sem bloquear (null se não tiver acesso).
function get_papel(array $user, int $codigo): ?string {
    if ($user['admin']) return 'admin';
    $perm = _perm_lookup($user, $codigo);
    return $perm ? $perm['slug'] : null;
}

// Retorna as ações permitidas para o usuário em um sistema ([] se não tiver acesso).
function get_acoes(array $user, int $codigo): array {
    if ($user['admin']) return ['*']; // admin tem tudo
    $perm = _perm_lookup($user, $codigo);
    return $perm ? $perm['acoes'] : [];
}

// Retorna a lista de features habilitadas para um sistema (via plano do condomínio).
// Admin sempre recebe ['*']. Sistema sem condomínio → plano "nivel" (mínimo).
function plano_features(int $codigo): array {
    global $_plano_cache;
    if (!empty($_SESSION['aq_admin'])) return ['*'];
    if (isset($_plano_cache[$codigo])) return $_plano_cache[$codigo];

    $pdo = db();
    $st  = $pdo->prepare(
        'SELECT pf.feature_slug
         FROM aq_condominio_sistemas cs
         JOIN aq_condominios c ON c.id = cs.condominio_id
         JOIN aq_planos_features pf ON pf.plano_id = c.plano_id
         WHERE cs.sistema_codigo = ?'
    );
    $st->execute([$codigo]);
    $features = $st->fetchAll(PDO::FETCH_COLUMN);

    if (!$features) {
        // Sistema sem condomínio ou sem plano → fallback ao plano "nivel"
        $st2 = $pdo->prepare(
            'SELECT pf.feature_slug FROM aq_planos p
             JOIN aq_planos_features pf ON pf.plano_id = p.id
             WHERE p.slug = ?'
        );
        $st2->execute(['nivel']);
        $features = $st2->fetchAll(PDO::FETCH_COLUMN) ?: ['status', 'nivel', 'alertas'];
    }

    $_plano_cache[$codigo] = $features;
    return $features;
}

// Retorna slug e nome do plano do sistema (para meus_sistemas).
function plano_info(int $codigo): array {
    $pdo = db();
    $st  = $pdo->prepare(
        'SELECT p.slug, p.nome, p.cor
         FROM aq_condominio_sistemas cs
         JOIN aq_condominios c ON c.id = cs.condominio_id
         JOIN aq_planos p ON p.id = c.plano_id
         WHERE cs.sistema_codigo = ?
         LIMIT 1'
    );
    $st->execute([$codigo]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: ['slug' => 'nivel', 'nome' => 'Nível', 'cor' => '#6b8fad'];
}

// Verifica se o plano do sistema permite a feature. Admin sempre passa.
function require_plano(int $codigo, string $feature): void {
    if (!empty($_SESSION['aq_admin'])) return;
    $features = plano_features($codigo);
    if (in_array('*', $features, true) || in_array($feature, $features, true)) return;
    json_out(['error' => 'Recurso não disponível no plano atual. Entre em contato com a AquaIOT para fazer upgrade.', 'upgrade' => true, 'feature' => $feature], 403);
}

// ── IP REAL (suporte a Cloudflare, proxies reversos) ───────────────────────
function get_real_ip(): string {
    // CF-Connecting-IP: IP real enviado pelo Cloudflare (mais confiável em infra CF)
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    // X-Real-IP: enviado por Nginx reverse proxy
    if (!empty($_SERVER['HTTP_X_REAL_IP']) && filter_var($_SERVER['HTTP_X_REAL_IP'], FILTER_VALIDATE_IP)) {
        return $_SERVER['HTTP_X_REAL_IP'];
    }
    // X-Forwarded-For: usa apenas o primeiro IP (cliente original) — ignora proxies intermediários
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) return $first;
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// ── RATE LIMITING ──────────────────────────────────────────────────────────
function rl_check(string $key, int $max, int $window_sec, string $ip = ''): void {
    $pdo = db();
    $ck  = 'rl_' . $key;
    $now = time();

    $stmt = $pdo->prepare('SELECT token, expira_em FROM aq_config WHERE chave = ? LIMIT 1');
    $stmt->execute([$ck]);
    $row = $stmt->fetch();

    if ($row && strtotime($row['expira_em']) > $now) {
        $data = json_decode($row['token'], true) ?? ['n' => 0];
        if ($data['n'] >= $max) {
            $wait = strtotime($row['expira_em']) - $now;
            header('Retry-After: ' . $wait);
            json_out(['error' => 'Muitas tentativas. Aguarde ' . ceil($wait / 60) . ' minuto(s) e tente novamente.'], 429);
        }
        $data['n']++;
        $pdo->prepare('UPDATE aq_config SET token = ? WHERE chave = ?')
            ->execute([json_encode($data), $ck]);
    } else {
        $expira = date('Y-m-d H:i:s', $now + $window_sec);
        $payload = ['n' => 1, 'ip' => $ip, 'desde' => date('Y-m-d H:i:s', $now)];
        $pdo->prepare('INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token), expira_em=VALUES(expira_em)')
            ->execute([$ck, json_encode($payload), $expira]);
    }
}

function rl_clear(string $key): void {
    db()->prepare('DELETE FROM aq_config WHERE chave = ?')->execute(['rl_' . $key]);
}

// ── INPUT ──────────────────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';
// Parâmetros GET (exceto 'action') + body JSON; body sobrescreve GET em caso de conflito
$_get_params = $_GET; unset($_get_params['action']);
$input = array_merge($_get_params, json_decode(file_get_contents('php://input'), true) ?? []);

// ── CSRF — valida em todos os POSTs exceto endpoints públicos ─────────────
// esqueci_senha/redefinir_senha: endpoints públicos com segurança própria
// (rate limit por IP + token de 256-bit para reset)
$_csrf_public = ['login', 'esqueci_senha', 'redefinir_senha', 'orc_aprovacao_get', 'orc_aprovacao_confirmar'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($action, $_csrf_public, true)) {
    $csrf_header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$csrf_header || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_header)) {
        json_out(['error' => 'Token de segurança inválido. Recarregue a página.'], 403);
    }
}

// ── ROUTER ────────────────────────────────────────────────────────────────────
$action_file = match(true) {
    in_array($action, ['login','logout','me','meus_sistemas','cliente_trocar_senha',
                       'esqueci_senha','verificar_token_reset','redefinir_senha'])                                                       => 'auth',
    in_array($action, ['status','dashboard','consumo','consumo_mcx','eventos','sistema_config','nivel','demo','io_config_get','alertas_get','autonomia_get']) => 'client',
    in_array($action, ['nivel_historico','nivel_historico_cache_clear','consumo_volume','nivel_historico_mcx'])                        => 'historico',
    in_array($action, ['fatura_upload','fatura_listar','fatura_download','resumo_mensal_computar','fatura_analisar','resumo_mensal_listar','ia_consumo_analisar']) => 'faturas',
    in_array($action, ['admin_clientes','admin_criar_cliente','admin_editar_cliente','admin_excluir_cliente','buscar_cep'])                          => 'admin_clientes',
    in_array($action, ['admin_sistemas_monitron','admin_locais','admin_permissoes','admin_salvar_permissoes','admin_sistema_alterar','admin_local_alterar','admin_status_all','admin_sistema_status','monitron_status','admin_perfis_listar','admin_perfil_salvar','admin_perfil_excluir','admin_scores_get','admin_sync_hardware','mcx_dispositivo_get','mcx_dispositivo_save','admin_sistema_alias_save','admin_sistema_ativo_save']) => 'admin_sistemas',
    in_array($action, ['admin_config_get','admin_config_update','admin_zerar_bomba','admin_calibracao_update','admin_manutencao_get','admin_manutencao_configurar','admin_backup_salvar','admin_backup_listar','admin_backup_restaurar','admin_backup_excluir','admin_io_config_save','admin_alertas_get','admin_alertas_save','admin_alertas_historico']) => 'admin_config',
    in_array($action, ['push_subscribe','push_unsubscribe','push_status','push_test'])                                                 => 'push',
    in_array($action, ['fin_dashboard','fin_cobrancas_listar','fin_gerar_mes','fin_registrar_pagamento','fin_cancelar','fin_reabrir','fin_atualizar_atraso','fin_atualizar_vencimento','fin_historico_condominio','fin_custos_listar','fin_custo_salvar','fin_custo_pagar','fin_custo_excluir','fin_servicos_listar','fin_servico_salvar','fin_servico_pagar','fin_servico_excluir','fin_condominios_listar','fin_sistemas_listar','fin_lucratividade','fin_servicos_abertos']) => 'financeiro',
    in_array($action, ['admin_manutencoes_listar','admin_manutencao_salvar','admin_manutencao_excluir',
                       'admin_manutencao_foto_download',
                       'admin_fornecedores_listar','admin_fornecedor_salvar','admin_fornecedor_excluir',
                       'admin_hidro_manual_listar','admin_hidro_manual_salvar','admin_hidro_manual_excluir',
                       'admin_historico_csv','admin_consolidado_csv',
                       'admin_calendario_vencimentos',
                       'admin_reajuste_preview','admin_reajuste_aplicar',
                       'admin_manut_tipos_listar','admin_manut_tipo_salvar','admin_manut_tipo_excluir',
                       'admin_manut_contratos_listar','admin_manut_contrato_salvar',
                       'admin_manut_contrato_excluir','admin_manut_contrato_executar'])                                                  => 'manutencoes',
    in_array($action, ['chamado_listar','chamado_get','chamado_abrir','chamado_responder',
                       'chamado_status','chamado_fechar','chamado_stats',
                       'chamado_alerta_visualizar'])                                                                                     => 'chamados',
    in_array($action, ['admin_rl_list','admin_rl_unblock','admin_rl_unblock_all'])                                                     => 'admin_seguranca',
    in_array($action, ['admin_auditoria'])                                                                                             => 'admin_auditoria',
    in_array($action, ['admin_condominios_overview','admin_ficha_get','admin_cond_listar','admin_cond_get','admin_cond_salvar','admin_cond_excluir','admin_cond_sistemas_salvar','admin_cond_contrato_download','admin_cond_igpm','admin_cond_stats','admin_planos_listar','admin_plano_salvar','admin_plano_excluir','admin_resp_listar','admin_resp_salvar','admin_resp_excluir','admin_bomba_listar','admin_bomba_salvar','admin_bomba_excluir','admin_bomba_foto_download','admin_cond_relatorio','admin_bomba_qr']) => 'admin_contratos',
    in_array($action, ['rede_wan','rede_historico','rede_status','rede_sistemas_listar','rede_dispositivos_listar','rede_dispositivo_salvar','rede_dispositivo_excluir','rede_dispositivo_testar','rede_backup_criar','rede_backup_listar','rede_backup_excluir','rede_backup_ver','rede_backup_restaurar']) => 'rede',
    in_array($action, ['orc_produtos_listar','orc_produto_salvar','orc_produto_excluir',
                       'orc_servicos_listar','orc_servico_salvar','orc_servico_excluir',
                       'orc_kits_listar','orc_kit_salvar','orc_kit_excluir',
                       'orc_orcamentos_listar','orc_orcamento_get','orc_orcamento_salvar',
                       'orc_orcamento_excluir','orc_orcamento_enviar','orc_orcamento_status',
                       'orc_itens_salvar','orc_comissoes_listar','orc_comissao_pagar',
                       'orc_metas_listar','orc_meta_salvar','orc_meta_excluir',
                       'orc_dashboard','orc_condominios_listar','orc_vendedores_listar',
                       'orc_aprovacao_get','orc_aprovacao_confirmar',
                       'orc_export_csv','orc_converter_lead',
                       'orc_condicoes_pag_get','orc_condicoes_pag_save'])                     => 'orcamento',
    default                                                                                                                            => null,
};

if ($action_file) {
    require __DIR__ . '/actions/' . $action_file . '.php';
}

json_out(['error' => 'Ação desconhecida'], 404);
