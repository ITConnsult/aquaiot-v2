<?php
/**
 * AquaIOT — API Central
 * Subir em: /api/index.php
 * Todas as chamadas: /api/?action=XXX
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/ApiObservability.php';
aquaiot_api_obs_begin();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// CORS — lista exata de origens permitidas
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed_origins = [
    'https://aquaiot.com.br',
    'https://www.aquaiot.com.br',
    'https://hmlg.aquaiot.com.br',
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
aquaiot_api_obs_set_action($action);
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

// ── ROUTER ─ action → ficheiro em actions/{ficheiro}.php (ver api/action_map.php) ─
/** @var array<string, string> $API_ACTION_TO_FILE */
$API_ACTION_TO_FILE = require __DIR__ . '/action_map.php';
$action_file = $API_ACTION_TO_FILE[$action] ?? null;

// Fase D: defesa em profundidade — todo o módulo exige sessão admin antes de carregar o ficheiro.
// (Ficheiros mistos cliente+admin, ex. chamados/rede/orcamento/historico, ficam de fora.)
$API_ADMIN_ONLY_FILES = [
    'admin_clientes', 'admin_sistemas', 'admin_config', 'admin_contratos',
    'admin_seguranca', 'admin_auditoria', 'manutencoes', 'financeiro',
];
if ($action_file !== null && in_array($action_file, $API_ADMIN_ONLY_FILES, true)) {
    require_admin();
}

if ($action_file) {
    require __DIR__ . '/actions/' . $action_file . '.php';
}

json_out(['error' => 'Ação desconhecida'], 404);
