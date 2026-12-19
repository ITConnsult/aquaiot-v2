<?php
/**
 * AquaIOT — API Central
 * Subir em: /api/index.php
 * Todas as chamadas: /api/?action=XXX
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/AdminPainelAcl.php';
require_once __DIR__ . '/../lib/ApiObservability.php';
require_once dirname(__DIR__, 2) . '/includes/request_real_ip.php';
aquaiot_api_obs_begin();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// CORS — lista exata de origens permitidas por ambiente
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed_origins = [
    'https://aquaiot.com.br',
    'https://www.aquaiot.com.br',
    'https://hmlg.aquaiot.com.br',
];
if (APP_ENV === 'development') {
    $allowed_origins = array_merge($allowed_origins, [
        'http://localhost:8081',
        'http://127.0.0.1:8081',
        'http://localhost:19006',
    ]);
}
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

function json_out(array $d, int $c = 200): void {
    http_response_code($c);
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Falha ao serializar resposta JSON'], JSON_UNESCAPED_UNICODE);
    } else {
        echo $json;
    }
    exit;
}

function session_cliente(): array {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    $data = ['id' => $_SESSION['aq_id'], 'nome' => $_SESSION['aq_nome'], 'admin' => $_SESSION['aq_admin'], 'vendedor' => (bool)($_SESSION['aq_vendedor'] ?? false), 'demo' => (bool)($_SESSION['aq_demo'] ?? false)];
    session_write_close(); // libera o lock para permitir requisições paralelas
    return $data;
}

/** Códigos de sistema liberados na sessão demo (preenchido em meus_sistemas). */
function aquaiot_demo_codigo_permitido(int $codigo): bool {
    if ($codigo <= 0 || empty($_SESSION['aq_demo'])) {
        return false;
    }
    if (!defined('AQUAIOT_DEMO_SISTEMA_CODIGO') || $codigo !== AQUAIOT_DEMO_SISTEMA_CODIGO) {
        return false;
    }
    $list = $_SESSION['aq_demo_codigos'] ?? null;

    return is_array($list) && in_array($codigo, array_map('intval', $list), true);
}

/** Ações somente leitura / visualização para conta demo@demo.com */
function aquaiot_demo_acoes_leitura(): array {
    return [
        'status', 'dashboard', 'consumo', 'eventos', 'nivel', 'alertas_get',
        'io_config_get', 'autonomia_get', 'push_subscribe',
    ];
}

// Bloqueia ações de escrita para conta demo
function require_not_demo(): void {
    if (!empty($_SESSION['aq_demo'])) json_out(['error' => 'Ação não disponível na conta de demonstração.'], 403);
}

function require_admin(): void {
    $u = session_cliente();
    if (!$u['admin']) json_out(['error' => 'Acesso negado'], 403);
}

/** Bloqueia colaboradores com painel limitado (ex.: só WhatsApp). */
function require_admin_painel_full(): void {
    require_admin();
    $tabs = $_SESSION['aq_admin_tabs'] ?? null;
    if (is_array($tabs) && !aquaiot_admin_painel_tabs_is_full($tabs)) {
        json_out(['error' => 'Apenas administradores com acesso total podem usar esta função.'], 403);
    }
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

/** Ações liberadas para dono do MikroTik vinculado ao sistema (sem aq_permissoes). */
function aquaiot_acoes_padrao_dono_rede(): array {
    return [
        'status', 'dashboard', 'consumo', 'eventos', 'nivel', 'push_subscribe', 'alertas_get',
        'sistema_config', 'io_config_get', 'autonomia_get',
    ];
}

/** Dono do equipamento de rede vinculado a este sistema (sem exigir linha em aq_permissoes). */
function cliente_eh_dono_rede_sistema(int $clienteId, int $sistemaCodigo): bool {
    if ($sistemaCodigo <= 0 || $clienteId <= 0) {
        return false;
    }
    $pdo = db();
    if (!aquaiot_rede_dispositivo_tem_coluna_cliente_id($pdo)) {
        return false;
    }
    $st = $pdo->prepare('
        SELECT 1 FROM rede_dispositivos_sistemas rds
        INNER JOIN rede_dispositivos rd ON rd.id = rds.dispositivo_id AND rd.ativo = 1
        WHERE rds.sistema_codigo = ? AND rd.cliente_id = ?
        LIMIT 1
    ');
    $st->execute([$sistemaCodigo, $clienteId]);

    return (bool) $st->fetchColumn();
}

// Verifica se o usuário tem acesso ao sistema e se a action está permitida no perfil.
// $acao vazio = só verifica acesso ao sistema (qualquer perfil). Admin sempre passa.
// Retorna o slug do perfil ('admin' para admins).
function require_perm(array $user, int $codigo, string $acao = ''): string {
    if ($user['admin']) {
        return 'admin';
    }
    if (!empty($user['demo']) && aquaiot_demo_codigo_permitido($codigo)) {
        if ($acao !== '' && !in_array($acao, aquaiot_demo_acoes_leitura(), true)) {
            json_out(['error' => 'Indisponível na conta de demonstração.'], 403);
        }

        return 'demo';
    }
    $perm = _perm_lookup($user, $codigo);
    if ($perm) {
        if ($acao !== '' && !in_array($acao, $perm['acoes'], true)) {
            json_out(['error' => 'Seu perfil não tem acesso a esta funcionalidade'], 403);
        }

        return $perm['slug'];
    }
    if (cliente_eh_dono_rede_sistema((int) $user['id'], $codigo)) {
        if ($acao !== '' && !in_array($acao, aquaiot_acoes_padrao_dono_rede(), true)) {
            json_out(['error' => 'Seu perfil não tem acesso a esta funcionalidade'], 403);
        }

        return 'rede';
    }
    json_out(['error' => 'Acesso negado'], 403);
}

// Retorna o slug do perfil do usuário em um sistema sem bloquear (null se não tiver acesso).
function get_papel(array $user, int $codigo): ?string {
    if ($user['admin']) {
        return 'admin';
    }
    if (!empty($user['demo']) && aquaiot_demo_codigo_permitido($codigo)) {
        return 'demo';
    }
    $perm = _perm_lookup($user, $codigo);
    if ($perm) {
        return $perm['slug'];
    }
    if (cliente_eh_dono_rede_sistema((int) $user['id'], $codigo)) {
        return 'rede';
    }

    return null;
}

// Retorna as ações permitidas para o usuário em um sistema ([] se não tiver acesso).
function get_acoes(array $user, int $codigo): array {
    if ($user['admin']) {
        return ['*']; // admin tem tudo
    }
    if (!empty($user['demo']) && aquaiot_demo_codigo_permitido($codigo)) {
        return aquaiot_demo_acoes_leitura();
    }
    $perm = _perm_lookup($user, $codigo);
    if ($perm) {
        return $perm['acoes'];
    }
    if (cliente_eh_dono_rede_sistema((int) $user['id'], $codigo)) {
        return aquaiot_acoes_padrao_dono_rede();
    }

    return [];
}

/**
 * Permissão explícita OU dono do MikroTik vinculado ao sistema (push, rede_wan, etc.).
 */
function cliente_tem_acesso_sistema_rede(int $clienteId, int $sistemaCodigo): bool {
    if ($sistemaCodigo <= 0 || $clienteId <= 0) {
        return false;
    }
    $pdo = db();
    $st = $pdo->prepare('SELECT 1 FROM aq_permissoes WHERE cliente_id = ? AND sistema_codigo = ? LIMIT 1');
    $st->execute([$clienteId, $sistemaCodigo]);
    if ($st->fetchColumn()) {
        return true;
    }

    return cliente_eh_dono_rede_sistema($clienteId, $sistemaCodigo);
}

// Retorna a lista de features habilitadas para um sistema (via plano do condomínio).
// Admin sempre recebe ['*']. Sistema sem condomínio → plano "nivel" (mínimo).
function plano_features(int $codigo): array {
    global $_plano_cache;
    if (!empty($_SESSION['aq_admin'])) return ['*'];
    if (!empty($_SESSION['aq_demo']) && aquaiot_demo_codigo_permitido($codigo)) {
        return ['*'];
    }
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
        $features = $st2->fetchAll(PDO::FETCH_COLUMN)
            ?: ['status', 'nivel', 'alertas', 'push', 'consumo', 'eventos', 'historico'];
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
    if (!empty($_SESSION['aq_admin'])) {
        return;
    }
    $features = plano_features($codigo);
    if (in_array('*', $features, true) || in_array($feature, $features, true)) return;
    json_out(['error' => 'Recurso não disponível no plano atual. Entre em contato com a AquaIOT para fazer upgrade.', 'upgrade' => true, 'feature' => $feature], 403);
}

// ── IP REAL (suporte a Cloudflare, proxies reversos) ───────────────────────
function get_real_ip(): string {
    return aquaiot_request_real_ip();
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
aquaiot_api_obs_set_action($action);
// Parâmetros GET (exceto 'action') + body JSON; body sobrescreve GET em caso de conflito
$_get_params = $_GET; unset($_get_params['action']);
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true);
if (!is_array($jsonBody)) {
    $jsonBody = [];
}
// multipart/form-data preenche $_POST; JSON continua a poder sobrescrever chaves homónimas
$input = array_merge($_get_params, $_POST, $jsonBody);

// Cliente desativado no portal sai na hora (confere a cada 60 s, não a cada requisição).
if (!empty($_SESSION['aq_id']) && empty($_SESSION['aq_demo']) && (int) ($_SESSION['aq_ativo_conferido_em'] ?? 0) < time() - 60) {
    try {
        $stAtivo = db()->prepare('SELECT ativo FROM aq_clientes WHERE id = ?');
        $stAtivo->execute([(int) $_SESSION['aq_id']]);
        $aindaAtivo = $stAtivo->fetchColumn();
        if ($aindaAtivo === false || !(int) $aindaAtivo) {
            audit_log(['id' => (int) $_SESSION['aq_id'], 'nome' => (string) ($_SESSION['aq_nome'] ?? '')], 'sessao_encerrada', 'cliente', (string) (int) $_SESSION['aq_id'], '', ['motivo' => $aindaAtivo === false ? 'conta excluída' : 'conta desativada']);
            $_SESSION = [];
            session_destroy();
            json_out(['error' => 'Sua conta foi desativada. Fale com a AquaIOT.'], 401);
        }
        $_SESSION['aq_ativo_conferido_em'] = time();
    } catch (Throwable $e) {
        error_log('[sessao] conferência de conta ativa falhou: ' . $e->getMessage());
    }
}

// ── CSRF — valida em todos os POSTs exceto endpoints públicos ─────────────
// esqueci_senha/redefinir_senha: endpoints públicos com segurança própria
// (rate limit por IP + token de 256-bit para reset)
$_csrf_public = ['login', 'login_2fa', 'conta_passkey_opcoes', 'conta_passkey_login', 'esqueci_senha', 'redefinir_senha', 'orc_aprovacao_get', 'orc_aprovacao_confirmar', 'prop_aprovacao_get', 'prop_aprovar', 'prop_registrar_pdf', 'wa_zapi_webhook', 'ig_oauth_callback', 'parceiro_portal_login', 'parceiro_portal_logout'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($action, $_csrf_public, true)) {
    $csrf_header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$csrf_header || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_header)) {
        json_out(['error' => 'Token de segurança inválido. Recarregue a página.'], 403);
    }
}

// 2FA obrigatório para administradores (ADMIN_2FA_OBRIGATORIO): sem 2FA ativo, só o Perfil.
require_once __DIR__ . '/../lib/TwoFactor.php';
if (!in_array($action, TwoFactor::ACOES_SEM_2FA, true) && TwoFactor::pendenteNaSessao()) {
    json_out(['error' => 'Ative a verificação em duas etapas no seu Perfil para usar o painel.', 'precisa_2fa' => true], 403);
}

// Painel admin limitado (ex.: só WhatsApp) — sessões antigas sem chave = acesso total
if (!empty($_SESSION['aq_admin']) && !array_key_exists('aq_admin_tabs', $_SESSION)) {
    $_SESSION['aq_admin_tabs'] = ['*'];
}
if (
    !empty($_SESSION['aq_id'])
    && !empty($_SESSION['aq_admin'])
    && is_array($_SESSION['aq_admin_tabs'] ?? null)
    && !aquaiot_admin_painel_tabs_is_full($_SESSION['aq_admin_tabs'])
) {
    if (!aquaiot_admin_action_allowed_for_limited_painel($action)) {
        json_out(['error' => 'Acesso restrito a esta área do painel.'], 403);
    }
}

// ── ROUTER ─ action → ficheiro em actions/{ficheiro}.php (ver api/action_map.php) ─
/** @var array<string, string> $API_ACTION_TO_FILE */
$API_ACTION_TO_FILE = require __DIR__ . '/action_map.php';
$action_file = $API_ACTION_TO_FILE[$action] ?? null;

// Fase D: defesa em profundidade — todo o módulo exige sessão admin antes de carregar o ficheiro.
// (Ficheiros mistos cliente+admin, ex. chamados/rede/orcamento/historico, ficam de fora.)
$API_ADMIN_ONLY_FILES = [
    'admin_clientes', 'admin_sistemas', 'admin_config', 'admin_contratos',
    'admin_seguranca', 'admin_auditoria', 'manutencoes', 'financeiro',
    'admin_parceiros', 'fin_empresa',
];
if ($action_file !== null && in_array($action_file, $API_ADMIN_ONLY_FILES, true)) {
    require_admin();
}

if ($action_file) {
    require __DIR__ . '/actions/' . $action_file . '.php';
}

json_out(['error' => 'Ação desconhecida'], 404);
