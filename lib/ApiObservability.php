<?php
/**
 * Latência e erros da API central (api/index.php).
 * Regista em error_log linhas JSON para agregadores (5xx, pedidos muito lentos e amostra por action).
 */
declare(strict_types=1);

/**
 * Decide se uma linha de observabilidade deve ser escrita (útil em testes e no shutdown).
 *
 * @return array{should_log: bool, reason: string|null, level: string}
 */
function aquaiot_api_obs_evaluate(
    int $httpCode,
    int $latencyMs,
    int $slowRequestMs,
    int $actionSlowMs,
    int $sampleDivisor,
    int $sampleRollInclusive,
): array {
    if ($httpCode >= 500) {
        return ['should_log' => true, 'reason' => 'http_5xx', 'level' => 'error'];
    }
    if ($latencyMs >= $slowRequestMs) {
        return ['should_log' => true, 'reason' => 'latency_ge_total_ms', 'level' => 'warning'];
    }
    if (
        $actionSlowMs > 0
        && $sampleDivisor > 0
        && $httpCode < 500
        && $latencyMs >= $actionSlowMs
    ) {
        $d = max(1, $sampleDivisor);
        $r = min(max(1, $sampleRollInclusive), $d);
        if ($r === 1) {
            return ['should_log' => true, 'reason' => 'latency_action_sampled', 'level' => 'info'];
        }

        return ['should_log' => false, 'reason' => null, 'level' => 'info'];
    }

    return ['should_log' => false, 'reason' => null, 'level' => 'info'];
}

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
        $actionSlow = (int) ($_ENV['API_ACTION_SLOW_MS'] ?? 2000);
        $sampleDiv = (int) ($_ENV['API_SLOW_ACTION_SAMPLE_DIVISOR'] ?? 20);

        $roll = 0;
        if (
            $code < 500
            && $ms < $slowMs
            && $actionSlow > 0
            && $sampleDiv > 0
            && $ms >= $actionSlow
        ) {
            try {
                $roll = random_int(1, max(1, $sampleDiv));
            } catch (Throwable) {
                return;
            }
        } else {
            $roll = 1;
        }

        $ev = aquaiot_api_obs_evaluate($code, $ms, $slowMs, $actionSlow, $sampleDiv, $roll);
        if (!$ev['should_log']) {
            return;
        }

        $payload = [
            'ts'           => gmdate('c'),
            'channel'      => 'aquaiot_api',
            'level'        => $ev['level'],
            'obs_reason'   => $ev['reason'],
            'request_id'   => $ctx['rid'],
            'action'       => $ctx['action'] !== '' ? $ctx['action'] : null,
            'method'       => $ctx['method'],
            'status'       => $code,
            'latency_ms'   => $ms,
        ];
        error_log(json_encode($payload, JSON_UNESCAPED_UNICODE));
    });
}

function aquaiot_api_obs_set_action(string $action): void
{
    if (isset($GLOBALS['_aquaiot_api_obs']) && is_array($GLOBALS['_aquaiot_api_obs'])) {
        $GLOBALS['_aquaiot_api_obs']['action'] = $action;
    }
}
