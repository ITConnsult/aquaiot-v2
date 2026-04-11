<?php
/**
 * Latência e erros da API central (api/index.php).
 * Regista em error_log linhas JSON para agregadores (5xx e pedidos lentos).
 */
declare(strict_types=1);

/**
 * Inicia cronómetro, X-Request-Id e shutdown handler (chamar no início de api/index.php).
 */
function aquaiot_api_obs_begin(): void
{
    $GLOBALS['_aquaiot_api_obs'] = [
        'rid'    => bin2hex(random_bytes(8)),
        't0'     => microtime(true),
        'action' => '',
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
    ];
    header('X-Request-Id: ' . $GLOBALS['_aquaiot_api_obs']['rid']);

    register_shutdown_function(static function (): void {
        $ctx = $GLOBALS['_aquaiot_api_obs'] ?? null;
        if (!is_array($ctx)) {
            return;
        }
        $code = http_response_code();
        if ($code === false || $code < 100) {
            $code = 200;
        }
        $ms = (int) round((microtime(true) - (float) $ctx['t0']) * 1000);
        $slowMs = (int) ($_ENV['API_SLOW_REQUEST_MS'] ?? 5000);
        if ($code < 500 && $ms < $slowMs) {
            return;
        }
        $line = json_encode([
            'ts'       => gmdate('c'),
            'channel'  => 'aquaiot_api',
            'level'    => $code >= 500 ? 'error' : 'warning',
            'request_id' => $ctx['rid'],
            'action'   => $ctx['action'] !== '' ? $ctx['action'] : null,
            'method'   => $ctx['method'],
            'status'   => $code,
            'latency_ms' => $ms,
        ], JSON_UNESCAPED_UNICODE);
        error_log($line);
    });
}

function aquaiot_api_obs_set_action(string $action): void
{
    if (isset($GLOBALS['_aquaiot_api_obs']) && is_array($GLOBALS['_aquaiot_api_obs'])) {
        $GLOBALS['_aquaiot_api_obs']['action'] = $action;
    }
}
