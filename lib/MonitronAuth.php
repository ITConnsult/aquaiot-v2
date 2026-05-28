<?php
declare(strict_types=1);

/**
 * Cliente HTTP base para API Monitron.
 *
 * @return array{ok:bool,code:int,data:array<string,mixed>}
 */
function aquaiot_monitron_request(string $method, string $path, array $body = [], string $token = '', int $retry = 1): array
{
    $url     = MONITRON_BASE . $path;
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, $opts);
    if ($body !== []) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    // Primeira conexão ao servidor Monitron pode falhar (SYN drop server-side).
    // Retry automático quando curl retorna código 0.
    if ($code === 0 && $retry > 0) {
        return aquaiot_monitron_request($method, $path, $body, $token, $retry - 1);
    }

    if ($err !== '') {
        return ['ok' => false, 'code' => 0, 'data' => ['error' => $err]];
    }

    return ['ok' => $code < 400, 'code' => $code, 'data' => json_decode((string) $resp, true) ?? []];
}

/**
 * Token Monitron para contexto HTTP (mantém comportamento legado com die em falha crítica).
 */
function aquaiot_monitron_token_http(PDO $pdo): string
{
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
    if ($row && strtotime((string) $row['expira_em']) > time()) {
        return (string) $row['token'];
    }

    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 10)")->fetchColumn();
    if (!$locked) {
        if ($row) {
            return (string) $row['token'];
        }
        http_response_code(503);
        die(json_encode(['error' => 'Falha ao obter token Monitron (lock timeout)']));
    }

    try {
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
        if ($row && strtotime((string) $row['expira_em']) > time()) {
            return (string) $row['token'];
        }

        $r = aquaiot_monitron_request('POST', '/autenticar', ['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]);
        if (!$r['ok'] || empty($r['data']['token'])) {
            if ($row && !empty($row['token'])) {
                return (string) $row['token'];
            }
            http_response_code(503);
            die(json_encode(['error' => 'Falha ao conectar à API Monitron']));
        }

        $token  = (string) $r['data']['token'];
        $expiraTs = !empty($r['data']['expira_em']) ? strtotime((string) $r['data']['expira_em']) : time() + 25 * 86400;
        $expira   = date('Y-m-d H:i:s', (int) $expiraTs);

        $pdo->prepare("
            INSERT INTO aq_config (chave, token, expira_em)
            VALUES ('monitron_token', ?, ?)
            ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
        ")->execute([$token, $expira]);

        return $token;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('monitron_token_refresh')");
    }
}

/**
 * Token Monitron para CLI/cron (sem die em falha, retorna vazio quando necessário).
 */
function aquaiot_monitron_token_cli(PDO $pdo): string
{
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
    if ($row && strtotime((string) $row['expira_em']) > time() && !empty($row['token'])) {
        return (string) $row['token'];
    }

    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 8)")->fetchColumn();
    if (!$locked) {
        return ($row && !empty($row['token'])) ? (string) $row['token'] : '';
    }

    try {
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
        if ($row && strtotime((string) $row['expira_em']) > time() && !empty($row['token'])) {
            return (string) $row['token'];
        }

        $r = aquaiot_monitron_request('POST', '/autenticar', ['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]);
        if (!$r['ok'] || empty($r['data']['token'])) {
            return ($row && !empty($row['token'])) ? (string) $row['token'] : '';
        }

        $token    = (string) $r['data']['token'];
        $expiraTs = !empty($r['data']['expira_em']) ? strtotime((string) $r['data']['expira_em']) : time() + 25 * 86400;
        $expira   = date('Y-m-d H:i:s', (int) $expiraTs);

        $pdo->prepare("
            INSERT INTO aq_config (chave, token, expira_em)
            VALUES ('monitron_token', ?, ?)
            ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
        ")->execute([$token, $expira]);

        return $token;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('monitron_token_refresh')");
    }
}
