#!/usr/bin/env php
<?php
/**
 * Smoke / contrato mínimo da API (E1.2) — sem PHPUnit.
 *
 * Uso:
 *   AQ_SMOKE_BASE_URL="https://hmlg…/public/aquaiot-v2" php tests/ApiContractSmoke.php
 *
 * Opcional (sessão + CSRF + ações):
 *   AQ_SMOKE_EMAIL=… AQ_SMOKE_PASSWORD=… AQ_SMOKE_SISTEMA=123
 *   AQ_SMOKE_ADMIN_EMAIL=… AQ_SMOKE_ADMIN_PASSWORD=…
 *
 * Saída: mensagens em STDOUT; código 0 = sucesso, 1 = falha, 2 = skip parcial (só health OK).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Executar apenas em CLI.\n");
    exit(1);
}

/**
 * @return array{code:int, body:mixed, raw:string}
 */
function aq_http(string $method, string $url, ?string $cookiePath, array $extraHeaders = [], ?string $jsonBody = null): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('curl_init falhou');
    }
    $headers = $extraHeaders;
    if ($jsonBody !== null && $method === 'POST') {
        $headers[] = 'Content-Type: application/json';
    }
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    if ($cookiePath !== null) {
        $opts[CURLOPT_COOKIEJAR]  = $cookiePath;
        $opts[CURLOPT_COOKIEFILE] = $cookiePath;
    }
    curl_setopt_array($ch, $opts);
    if ($method === 'GET') {
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    } elseif ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($jsonBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
        }
    } else {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($jsonBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
        }
    }
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        return ['code' => 0, 'body' => null, 'raw' => $err ?: ''];
    }
    $decoded = json_decode($raw, true);
    return ['code' => $code, 'body' => is_array($decoded) ? $decoded : null, 'raw' => $raw];
}

function aq_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: {$msg}\n");
    exit(1);
}

function aq_ok(string $msg): void
{
    fwrite(STDOUT, "OK  — {$msg}\n");
}

$base = rtrim((string) (getenv('AQ_SMOKE_BASE_URL') ?: getenv('AQ_TEST_BASE_URL') ?: ''), '/');
if ($base === '') {
    fwrite(STDERR, "Defina AQ_SMOKE_BASE_URL (ex.: https://hmlg…/public/aquaiot-v2)\n");
    exit(1);
}

$healthUrl = $base . '/api/health.php';
$healthSecret = trim((string) (getenv('AQ_SMOKE_HEALTHCHECK_SECRET') ?: ''));
if ($healthSecret !== '') {
    $healthUrl .= '?secret=' . rawurlencode($healthSecret);
}
$r         = aq_http('GET', $healthUrl, null);
if ($r['code'] !== 200) {
    aq_fail("health.php HTTP {$r['code']}");
}
$st = $r['body']['status'] ?? '';
if ($st !== 'ok') {
    aq_fail("health.php status != ok (recebido: " . json_encode($r['body'], JSON_UNESCAPED_UNICODE) . ')');
}
aq_ok('GET api/health.php (DB)');

$email    = (string) (getenv('AQ_SMOKE_EMAIL') ?: '');
$password = (string) (getenv('AQ_SMOKE_PASSWORD') ?: '');
$sistema  = (int) (getenv('AQ_SMOKE_SISTEMA') ?: 0);

if ($email === '' || $password === '') {
    fwrite(STDOUT, "SKIP — login / me / CSRF / admin (defina AQ_SMOKE_EMAIL e AQ_SMOKE_PASSWORD)\n");
    exit(0);
}

$cookie = tempnam(sys_get_temp_dir(), 'aqsmoke_');
if ($cookie === false) {
    aq_fail('tempnam para cookies');
}

$api = $base . '/api/?action=';
$loginBody = json_encode(['email' => $email, 'senha' => $password], JSON_UNESCAPED_UNICODE);
$r           = aq_http('POST', $api . 'login', $cookie, [], $loginBody);
if ($r['code'] !== 200 || empty($r['body']['ok'])) {
    aq_fail('login: ' . ($r['raw'] !== '' ? $r['raw'] : 'resposta vazia'));
}
$csrf = (string) ($r['body']['csrf'] ?? '');
if ($csrf === '') {
    aq_fail('login sem csrf na resposta');
}
aq_ok('POST login');

$r = aq_http('GET', $api . 'me', $cookie);
if ($r['code'] !== 200 || empty($r['body']['logged'])) {
    aq_fail('me após login');
}
aq_ok('GET me');

$r = aq_http('GET', $api . 'admin_clientes', $cookie);
if (!in_array($r['code'], [401, 403], true)) {
    aq_fail('GET admin_clientes com conta cliente deveria ser 401/403; recebido HTTP ' . $r['code']);
}
aq_ok('GET admin_clientes bloqueado para cliente');

if ($sistema > 0) {
    $r = aq_http('GET', $api . 'alertas_get&sistema=' . $sistema, $cookie);
    if ($r['code'] !== 200 || empty($r['body']['ok'])) {
        aq_fail('alertas_get (verificar AQ_SMOKE_SISTEMA e permissões): ' . $r['raw']);
    }
    aq_ok("GET alertas_get&sistema={$sistema} (cliente)");
} else {
    fwrite(STDOUT, "SKIP — alertas_get (defina AQ_SMOKE_SISTEMA=código numérico)\n");
}

$r = aq_http('POST', $api . 'logout', $cookie, [], '{}');
if ($r['code'] !== 403) {
    aq_fail('POST logout sem CSRF deveria falhar com 403; recebido HTTP ' . $r['code']);
}
aq_ok('POST logout sem CSRF bloqueado');

$r = aq_http('POST', $api . 'logout', $cookie, ['X-CSRF-Token: ' . $csrf], '{}');
if ($r['code'] !== 200 || empty($r['body']['ok'])) {
    aq_fail('POST logout com CSRF: ' . $r['raw']);
}
aq_ok('POST logout (CSRF)');

$r = aq_http('GET', $api . 'me', $cookie);
if ($r['code'] !== 200 || ($r['body']['logged'] ?? true) !== false) {
    aq_fail('me após logout devia logged=false');
}
aq_ok('GET me após logout');

$admE = (string) (getenv('AQ_SMOKE_ADMIN_EMAIL') ?: '');
$admP = (string) (getenv('AQ_SMOKE_ADMIN_PASSWORD') ?: '');
if ($admE !== '' && $admP !== '') {
    $cookieAdm = tempnam(sys_get_temp_dir(), 'aqsmokeadm_');
    if ($cookieAdm === false) {
        aq_fail('tempnam admin');
    }
    $r = aq_http('POST', $api . 'login', $cookieAdm, [], json_encode(['email' => $admE, 'senha' => $admP], JSON_UNESCAPED_UNICODE));
    if ($r['code'] !== 200 || empty($r['body']['ok']) || empty($r['body']['admin'])) {
        aq_fail('login admin (email deve ser conta com admin=1)');
    }
    $csrfAdm = (string) ($r['body']['csrf'] ?? '');
    $r       = aq_http('GET', $api . 'admin_clientes', $cookieAdm);
    if ($r['code'] !== 200 || !isset($r['body']['clientes'])) {
        aq_fail('GET admin_clientes: ' . $r['raw']);
    }
    aq_ok('GET admin_clientes (admin)');
    aq_http('POST', $api . 'logout', $cookieAdm, ['X-CSRF-Token: ' . $csrfAdm], '{}');
    @unlink($cookieAdm);
}

@unlink($cookie);
fwrite(STDOUT, "Done.\n");
exit(0);
