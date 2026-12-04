<?php

declare(strict_types=1);

/**
 * AquaIOT Partner API v1 — M2M (API Key), sem sessão/CSRF.
 *
 * Base: /aquaiot-v2/api/v1/
 * Auth: Authorization: Bearer aq_live_… | X-API-Key
 *
 * Spec: deploy/pendente/API-PARCEIROS-EQUIPAMENTOS.md
 */
require_once dirname(__DIR__, 2) . '/config.php';

$enabled = strtolower(trim((string) ($_ENV['PARTNER_API_ENABLED'] ?? '1')));
if (in_array($enabled, ['0', 'false', 'off', 'no'], true)) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode(['error' => ['code' => 'DISABLED', 'message' => 'Partner API desactivada']]);
    exit;
}

require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerHttp.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerAuth.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerScope.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerRateLimit.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerApiLog.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerTelemetry.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerWebhook.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerCors.php';

header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    PartnerCors::applyForOptions();
    http_response_code(204);
    exit;
}

$t0 = microtime(true);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$path = partner_v1_path();
$inputBody = partner_v1_json_body();

$auth = null;
$parceiro = null;
$apiKey = null;
$sistemaCodigo = null;
$acao = null;
$httpOut = 200;
$erroCodigo = null;

try {
    if (!in_array($method, ['GET', 'POST', 'PATCH', 'DELETE'], true)) {
        PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método não suportado', 405);
    }

    $auth = PartnerAuth::authenticateFromRequest();
    $parceiro = $auth['parceiro'];
    $apiKey = $auth['api_key'];
    PartnerCors::applyForPartner($parceiro, (string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

    // /me
    if ($path === '/me' || $path === '/') {
        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
        }
        PartnerRateLimit::check($parceiro, $apiKey);
        $acao = 'me';
        $payload = [
            'parceiro' => [
                'id'       => $parceiro['id'],
                'slug'     => $parceiro['slug'],
                'nome'     => $parceiro['nome'],
                'ambiente' => $parceiro['ambiente'],
            ],
            'api_key' => [
                'id'       => $apiKey['id'],
                'nome'     => $apiKey['nome'],
                'ambiente' => $apiKey['ambiente'],
                'prefix'   => $apiKey['key_prefix'],
            ],
            'acoes'   => PartnerScope::allowedActions($parceiro),
            'limits'  => [
                'rate_limit_rpm_key'     => $apiKey['rate_limit_rpm'] ?? (int) ($_ENV['PARTNER_DEFAULT_RATE_RPM'] ?? 120),
                'rate_limit_rpm_partner' => $parceiro['rate_limit_rpm'],
            ],
            'webhook_events' => PartnerWebhook::EVENTS,
        ];
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok($payload);
    }

    // /webhooks
    if ($path === '/webhooks' || preg_match('#^/webhooks/(\d+)$#', $path, $whm)) {
        PartnerScope::assertAction($parceiro, 'webhooks_manage');
        PartnerRateLimit::check($parceiro, $apiKey);
        $wid = isset($whm[1]) ? (int) $whm[1] : 0;

        if ($path === '/webhooks' && $method === 'GET') {
            $acao = 'webhooks_list';
            $list = PartnerWebhook::listForPartner((int) $parceiro['id'], true);
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['webhooks' => $list, 'events' => PartnerWebhook::EVENTS]);
        }

        if ($path === '/webhooks' && $method === 'POST') {
            $acao = 'webhooks_create';
            $url = trim((string) ($inputBody['url'] ?? ''));
            $eventos = $inputBody['eventos'] ?? $inputBody['events'] ?? [];
            if (!is_array($eventos)) {
                $eventos = [];
            }
            try {
                $created = PartnerWebhook::create((int) $parceiro['id'], $url, $eventos);
            } catch (InvalidArgumentException $e) {
                PartnerHttp::error('VALIDATION', $e->getMessage(), 400);
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 201, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok([
                'webhook' => [
                    'id'      => $created['id'],
                    'url'     => $created['url'],
                    'eventos' => $created['eventos'],
                ],
                'secret' => $created['secret'],
                'aviso'  => 'Guarde o secret agora — não será mostrado novamente.',
            ], 201);
        }

        if ($wid > 0 && $method === 'DELETE') {
            $acao = 'webhooks_delete';
            $ok = PartnerWebhook::delete((int) $parceiro['id'], $wid);
            if (!$ok) {
                PartnerHttp::error('NOT_FOUND', 'Webhook não encontrado', 404);
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['deleted' => true, 'id' => $wid]);
        }

        PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método/rota de webhook inválidos', 405);
    }

    // /systems
    if ($path === '/systems') {
        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
        }
        PartnerRateLimit::check($parceiro, $apiKey);
        $acao = 'systems';
        $sandboxKey = ($apiKey['ambiente'] ?? '') === 'sandbox';
        $systems = PartnerScope::listSystems($parceiro, $sandboxKey);
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok(['systems' => $systems]);
    }

    // /systems/{codigo}[/...]
    if (preg_match('#^/systems/(\d+)(/([a-z0-9_-]+))?$#', $path, $m)) {
        $sistemaCodigo = (int) $m[1];
        $sub = $m[3] ?? '';
        PartnerScope::assertSystemAccess($parceiro, $apiKey, $sistemaCodigo);
        PartnerRateLimit::check($parceiro, $apiKey, $sistemaCodigo);

        if ($sub === '') {
            if ($method !== 'GET') {
                PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
            }
            $acao = 'systems_meta';
            $systems = PartnerScope::listSystems($parceiro, ($apiKey['ambiente'] ?? '') === 'sandbox');
            $one = null;
            foreach ($systems as $s) {
                if ((int) $s['codigo'] === $sistemaCodigo) {
                    $one = $s;
                    break;
                }
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, $sistemaCodigo, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['system' => $one]);
        }

        // F2 escrita: PATCH /systems/{codigo}/config
        if ($sub === 'config' && $method === 'PATCH') {
            $acao = 'sistema_config_patch';
            PartnerScope::assertAction($parceiro, $acao);
            $result = PartnerTelemetry::configPatch($sistemaCodigo, $inputBody, $parceiro);
            $httpOut = $result['http'];
            PartnerApiLog::write(
                (int) $parceiro['id'],
                (int) $apiKey['id'],
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                $httpOut,
                (int) round((microtime(true) - $t0) * 1000),
                $result['ok'] ? null : 'VALIDATION'
            );
            if (!$result['ok']) {
                PartnerHttp::error('VALIDATION', (string) ($result['data']['error'] ?? 'PATCH inválido'), $httpOut, $result['data']);
            }
            PartnerHttp::ok(array_merge(['sistema_codigo' => $sistemaCodigo], $result['data']));
        }

        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método não suportado nesta rota', 405);
        }

        $map = [
            'status'     => 'status',
            'dashboard'  => 'dashboard',
            'nivel'      => 'nivel',
            'consumo'    => 'consumo',
            'eventos'    => 'eventos',
            'alertas'    => 'alertas_get',
            'autonomia'  => 'autonomia_get',
            'config'     => 'sistema_config',
            'io-config'  => 'io_config_get',
        ];
        if (!isset($map[$sub])) {
            PartnerHttp::error('NOT_FOUND', 'Endpoint desconhecido', 404);
        }
        $acao = $map[$sub];
        PartnerScope::assertAction($parceiro, $acao);

        $result = match ($sub) {
            'status'    => PartnerTelemetry::status($sistemaCodigo),
            'dashboard' => PartnerTelemetry::dashboard($sistemaCodigo),
            'nivel'     => PartnerTelemetry::nivel($sistemaCodigo),
            'consumo'   => PartnerTelemetry::consumo($sistemaCodigo, (string) ($_GET['tipo'] ?? 'sup')),
            'eventos'   => PartnerTelemetry::eventos($sistemaCodigo),
            'alertas'   => PartnerTelemetry::alertas($sistemaCodigo),
            'autonomia' => PartnerTelemetry::autonomia($sistemaCodigo),
            'config'    => PartnerTelemetry::configGet($sistemaCodigo),
            'io-config' => PartnerTelemetry::ioConfigGet($sistemaCodigo),
            default     => ['ok' => false, 'http' => 404, 'data' => ['error' => 'N/A']],
        };

        $httpOut = $result['http'];
        if (!$result['ok']) {
            $erroCodigo = 'UPSTREAM';
            PartnerApiLog::write(
                (int) $parceiro['id'],
                (int) $apiKey['id'],
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                $httpOut,
                (int) round((microtime(true) - $t0) * 1000),
                $erroCodigo
            );
            PartnerHttp::error('UPSTREAM_ERROR', (string) ($result['data']['error'] ?? 'Falha upstream'), $httpOut);
        }
        PartnerApiLog::write(
            (int) $parceiro['id'],
            (int) $apiKey['id'],
            $method,
            $path,
            $sistemaCodigo,
            $acao,
            200,
            (int) round((microtime(true) - $t0) * 1000)
        );
        PartnerHttp::ok(array_merge(['sistema_codigo' => $sistemaCodigo], $result['data']));
    }

    PartnerHttp::error('NOT_FOUND', 'Rota não encontrada: ' . $path, 404);
} catch (Throwable $e) {
    if (!str_starts_with($e->getMessage(), 'PartnerHttp:')) {
        error_log('[Partner API v1] ' . $e->getMessage());
        if ($parceiro) {
            PartnerApiLog::write(
                (int) $parceiro['id'],
                $apiKey ? (int) $apiKey['id'] : null,
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                500,
                (int) round((microtime(true) - $t0) * 1000),
                'INTERNAL'
            );
        }
        PartnerHttp::error('INTERNAL', 'Erro interno', 500);
    }
}

/**
 * Extrai path relativo a /api/v1
 */
function partner_v1_path(): string
{
    // Override: ?__path=/me ou ?route=/systems/431/status
    // Nginx try_files pode passar route=$uri completo: /aquaiot-v2/api/v1/me
    if (!empty($_GET['__path'])) {
        return partner_v1_normalize_path((string) $_GET['__path']);
    }
    if (!empty($_GET['route'])) {
        return partner_v1_normalize_path((string) $_GET['route']);
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $uri = parse_url($uri, PHP_URL_PATH) ?: '/';

    return partner_v1_normalize_path($uri);
}

/** Normaliza URI absoluta ou relativa para path da API (/me, /systems/431, …). */
function partner_v1_normalize_path(string $p): string
{
    $p = trim($p);
    if ($p === '') {
        return '/';
    }
    if ($p[0] !== '/') {
        $p = '/' . $p;
    }
    // Strip prefixos comuns do vhost / rewrite Nginx
    if (preg_match('#^(?:/aquaiot-v2)?/api/v1(/.*)?$#', $p, $m)) {
        $p = $m[1] ?? '/';
        if ($p === '' || $p === null) {
            $p = '/';
        }
    }
    // index.php não é rota
    if ($p === '/index.php' || str_starts_with($p, '/index.php/')) {
        $p = substr($p, strlen('/index.php')) ?: '/';
    }
    if ($p === '' || $p[0] !== '/') {
        $p = '/' . ltrim($p, '/');
    }

    return $p === '' ? '/' : $p;
}

/** @return array<string,mixed> */
function partner_v1_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $dec = json_decode($raw, true);

    return is_array($dec) ? $dec : [];
}
