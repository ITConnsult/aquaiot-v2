<?php
/**
 * Cliente mínimo Asaas API v3 (PIX / boleto).
 * Requer ASAAS_API_KEY e ASAAS_API_URL em config.php (.env).
 */

declare(strict_types=1);

/**
 * @return array{ok:bool,code:int,data:array}
 */
function asaas_request(string $method, string $path, ?array $body = null): array {
    if (ASAAS_API_KEY === '') {
        return ['ok' => false, 'code' => 0, 'data' => ['errors' => [['description' => 'ASAAS_API_KEY não configurada']]]];
    }
    $url     = ASAAS_API_URL . $path;
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'access_token: ' . ASAAS_API_KEY,
    ];
    $opts = [
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_CUSTOMREQUEST   => strtoupper($method),
        CURLOPT_HTTPHEADER      => $headers,
        CURLOPT_CONNECTTIMEOUT  => 8,
        CURLOPT_TIMEOUT         => 45,
        CURLOPT_SSL_VERIFYPEER  => true,
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, $opts);
    if ($body !== null && $body !== []) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    $resp = curl_exec($ch);
    $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err   = curl_error($ch);
    curl_close($ch);
    if ($err !== '') {
        return ['ok' => false, 'code' => 0, 'data' => ['errors' => [['description' => $err]]]];
    }
    $data = json_decode((string)$resp, true) ?? [];
    return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => $data];
}

function asaas_first_error(array $data): string {
    $e = $data['errors'][0]['description'] ?? $data['message'] ?? null;
    if (is_string($e) && $e !== '') {
        return $e;
    }
    return 'Erro na API Asaas';
}
