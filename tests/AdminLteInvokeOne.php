#!/usr/bin/env php
<?php
/**
 * Invoca uma action admin (GET/POST) num processo isolado — uso interno do AdminLteTabsSmoke.
 * argv[1] = JSON {method, action, params}
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || empty($argv[1])) {
    fwrite(STDERR, "Uso: php AdminLteInvokeOne.php '{\"method\":\"GET\",\"action\":\"admin_clientes\",\"params\":{}}'\n");
    exit(2);
}

$root = dirname(__DIR__);
$req = json_decode($argv[1], true);
if (!is_array($req)) {
    fwrite(STDERR, "JSON inválido\n");
    exit(2);
}

$method = strtoupper((string) ($req['method'] ?? 'GET'));
$action = (string) ($req['action'] ?? '');
$params = is_array($req['params'] ?? null) ? $req['params'] : [];

require_once $root . '/config.php';
require_once $root . '/lib/AdminPainelAcl.php';

$map = require $root . '/api/action_map.php';
$actionBase = explode('&', $action, 2)[0];
$actionFile = $map[$actionBase] ?? null;
if ($actionFile === null) {
    echo json_encode(['code' => 404, 'body' => ['error' => 'Ação desconhecida: ' . $actionBase]], JSON_UNESCAPED_UNICODE);
    exit(0);
}

$_SERVER['REQUEST_METHOD'] = $method;
$_GET = array_merge(['action' => $actionBase], $params);
foreach (explode('&', $action) as $i => $chunk) {
    if ($i === 0) {
        continue;
    }
    if (str_contains($chunk, '=')) {
        [$k, $v] = explode('=', $chunk, 2);
        $_GET[$k] = $v;
    }
}
$input = array_merge($_GET, $params);
unset($input['action']);
$action = $actionBase;
$_SESSION = ['aq_id' => 2, 'aq_admin' => 1, 'aq_admin_tabs' => ['*'], 'csrf_token' => 'qa-smoke'];
$_perm_cache = [];
$_plano_cache = [];

function json_out(array $d, int $c = 200): void
{
    throw new RuntimeException('JSON_OUT:' . $c . ':' . json_encode($d, JSON_UNESCAPED_UNICODE));
}
function session_cliente(): array
{
    return ['id' => 2, 'nome' => 'QA Smoke', 'admin' => 1, 'vendedor' => false, 'demo' => false];
}
function require_admin(): void {}
function require_admin_painel_full(): void {}
function require_not_demo(): void {}
function get_real_ip(): string { return '127.0.0.1'; }
function rl_check(string $key, int $max, int $window_sec, string $ip = ''): void {}
function rl_clear(string $key): void {}
function get_papel(array $user, int $codigo): ?string { return 'admin'; }
function get_acoes(array $user, int $codigo): array { return ['*']; }
function plano_features(int $codigo): array { return ['*']; }
function plano_info(int $codigo): array { return ['slug' => 'nivel', 'nome' => 'Nivel', 'cor' => '#000']; }
function require_plano(int $codigo, string $feature): void {}
function cliente_tem_acesso_sistema_rede(int $clienteId, int $sistemaCodigo): bool { return true; }
function aquaiot_demo_codigo_permitido(int $codigo): bool { return false; }
function cliente_eh_dono_rede_sistema(int $clienteId, int $codigo): bool { return false; }
function aquaiot_acoes_padrao_dono_rede(): array { return []; }

try {
    require $root . '/api/actions/' . $actionFile . '.php';
    $out = ['code' => 500, 'body' => ['error' => 'Action não devolveu JSON']];
} catch (RuntimeException $e) {
    if (!str_starts_with($e->getMessage(), 'JSON_OUT:')) {
        $out = ['code' => 500, 'body' => ['error' => $e->getMessage()]];
    } else {
        $payload = substr($e->getMessage(), 9);
        $sep = strpos($payload, ':');
        $code = (int) substr($payload, 0, $sep);
        $body = json_decode(substr($payload, $sep + 1), true);
        $out = ['code' => $code, 'body' => is_array($body) ? $body : ['raw' => substr($payload, $sep + 1)]];
    }
} catch (Throwable $e) {
    $out = ['code' => 500, 'body' => ['error' => $e->getMessage()]];
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
