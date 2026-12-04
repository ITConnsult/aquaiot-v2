<?php
declare(strict_types=1);

require_once __DIR__ . '/ClaudeBillingStatus.php';

/**
 * POST https://api.anthropic.com/v1/messages com retries (0, 2, 5 s).
 *
 * @param array<string,mixed> $payload
 * @param list<string>        $headers
 * @return array{code:int, err:string, raw:string}
 */
function aquaiot_anthropic_post_messages(array $payload, array $headers, int $timeoutSec, string $logLabel): array
{
    $resp = '';
    $code = 0;
    $err  = '';
    $delays = [0, 2, 5];
    for ($attempt = 0; $attempt < 3; $attempt++) {
        if ($delays[$attempt] > 0) {
            sleep($delays[$attempt]);
        }
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($err === '' && $code === 200) {
            $rawStr = is_string($resp) ? $resp : '';
            if ($rawStr !== '') {
                aquaiot_claude_record_usage_from_response($rawStr, $logLabel);
            }

            return ['code' => $code, 'err' => $err, 'raw' => $rawStr];
        }
        error_log('[AquaIOT] ' . $logLabel . ' tentativa ' . ($attempt + 1) . ' falhou: HTTP ' . $code . ' ' . $err);
    }

    return ['code' => $code, 'err' => $err, 'raw' => is_string($resp) ? $resp : ''];
}
