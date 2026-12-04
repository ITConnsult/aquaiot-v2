<?php
declare(strict_types=1);

/**
 * Cliente HTTP base para API Monitron.
 *
 * @return array{ok:bool,code:int,data:array<string,mixed>}
 */
/**
 * Homologação lendo os equipamentos reais (.env MONITRON_SOMENTE_LEITURA=1): só consultas passam.
 * Comandos (configuração, alterações, manutenção) são bloqueados antes de sair do servidor.
 */
function aquaiot_monitron_somente_leitura(): bool
{
    return in_array(strtolower(trim((string) ($_ENV['MONITRON_SOMENTE_LEITURA'] ?? ''))), ['1', 'true', 'on', 'sim'], true);
}

function aquaiot_monitron_chamada_de_leitura(string $method, string $path): bool
{
    $method = strtoupper($method);
    $rota   = (string) (parse_url($path, PHP_URL_PATH) ?? $path);
    if ($method === 'GET') {
        return true;
    }
    // POSTs que só consultam (autenticação e leituras de nível).
    return $method === 'POST' && in_array($rota, ['/autenticar', '/nivel', '/nivel/historico-status'], true);
}

function aquaiot_monitron_request(string $method, string $path, array $body = [], string $token = '', int $retry = 1): array
{
    if (aquaiot_monitron_somente_leitura() && !aquaiot_monitron_chamada_de_leitura($method, $path)) {
        error_log('[AquaIOT] Monitron somente leitura: bloqueado ' . strtoupper($method) . ' ' . $path);

        return ['ok' => false, 'code' => 403, 'data' => [
            'error'   => 'HOMOLOGACAO_SOMENTE_LEITURA',
            'message' => 'Homologação: comandos aos equipamentos reais estão desativados (somente leitura).',
        ]];
    }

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

/** Token ainda válido segundo expira_em local (não confundir com aceite na API). */
function aquaiot_monitron_token_still_valid(?array $row): bool
{
    return $row
        && !empty($row['token'])
        && strtotime((string) $row['expira_em']) > time();
}

/** Resposta indica token rejeitado pela Monitron (mesmo que expira_em local ainda pareça válido). */
function aquaiot_monitron_token_expired_response(array $r): bool
{
    if (($r['code'] ?? 0) === 401) {
        return true;
    }
    $err = strtoupper((string) ($r['data']['error'] ?? ''));

    return $err === 'TOKEN_EXPIRED' || $err === 'UNAUTHORIZED';
}

function aquaiot_monitron_invalidate_token(PDO $pdo): void
{
    $pdo->exec("UPDATE aq_config SET expira_em = '1970-01-01 00:00:00' WHERE chave = 'monitron_token'");
}

function aquaiot_monitron_store_token(PDO $pdo, string $token, array $authData): string
{
    $expiraTs = !empty($authData['expira_em']) ? strtotime((string) $authData['expira_em']) : time() + 25 * 86400;
    $expira   = date('Y-m-d H:i:s', (int) $expiraTs);
    $pdo->prepare("
        INSERT INTO aq_config (chave, token, expira_em)
        VALUES ('monitron_token', ?, ?)
        ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
    ")->execute([$token, $expira]);

    return $token;
}

function aquaiot_monitron_refresh_token(PDO $pdo, ?array $row = null): string
{
    $r = aquaiot_monitron_request('POST', '/autenticar', ['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]);
    if (!$r['ok'] || empty($r['data']['token'])) {
        if (aquaiot_monitron_token_still_valid($row)) {
            return (string) $row['token'];
        }

        return '';
    }

    return aquaiot_monitron_store_token($pdo, (string) $r['data']['token'], $r['data']);
}

/**
 * Chamada autenticada com retry automático se a Monitron rejeitar o token (401).
 *
 * @return array{ok:bool,code:int,data:array<string,mixed>}
 */
function aquaiot_monitron_call(PDO $pdo, string $method, string $path, array $body = []): array
{
    $token = aquaiot_monitron_token_http($pdo);
    $r     = aquaiot_monitron_request($method, $path, $body, $token);
    if (!aquaiot_monitron_token_expired_response($r)) {
        return $r;
    }

    aquaiot_monitron_invalidate_token($pdo);
    $token = aquaiot_monitron_token_http($pdo);
    if ($token === '') {
        return $r;
    }

    return aquaiot_monitron_request($method, $path, $body, $token);
}

/**
 * Token Monitron para contexto HTTP (mantém comportamento legado com die em falha crítica).
 */
function aquaiot_monitron_token_http(PDO $pdo): string
{
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (aquaiot_monitron_token_still_valid($row)) {
        return (string) $row['token'];
    }

    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 10)")->fetchColumn();
    if (!$locked) {
        if (aquaiot_monitron_token_still_valid($row)) {
            return (string) $row['token'];
        }
        http_response_code(503);
        die(json_encode(['error' => 'Falha ao obter token Monitron (lock timeout)']));
    }

    try {
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (aquaiot_monitron_token_still_valid($row)) {
            return (string) $row['token'];
        }

        $token = aquaiot_monitron_refresh_token($pdo, $row);
        if ($token === '') {
            http_response_code(503);
            die(json_encode(['error' => 'Falha ao conectar à API Monitron']));
        }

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
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (aquaiot_monitron_token_still_valid($row)) {
        return (string) $row['token'];
    }

    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 8)")->fetchColumn();
    if (!$locked) {
        return aquaiot_monitron_token_still_valid($row) ? (string) $row['token'] : '';
    }

    try {
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (aquaiot_monitron_token_still_valid($row)) {
            return (string) $row['token'];
        }

        return aquaiot_monitron_refresh_token($pdo, $row);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('monitron_token_refresh')");
    }
}
