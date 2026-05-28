#!/usr/bin/env php
<?php
/**
 * Teste mínimo WhatsApp (Z-API) — só CLI.
 *
 * Envia uma mensagem de teste aos mesmos destinatários que o cron de alertas usa para admins
 * (clientes admin=1, ativos, com telefone_whatsapp + alertas_whatsapp).
 * Não altera níveis, Monitron nem aq_alertas_disparados.
 *
 * Uso:
 *   php /caminho/aquaiot-v2/whatsapp_teste_cli.php
 *   php /caminho/aquaiot-v2/whatsapp_teste_cli.php --status   # GET na Z-API: /me (dados da instância) e, se preciso, /status
 *
 * Requer .env: WHATSAPP_PROVIDER=zapi e credenciais Z-API; na BD, colunas WhatsApp em aq_clientes.
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/WhatsApp/WhatsAppConfig.php';
require_once __DIR__ . '/lib/WhatsApp/WhatsAppAlertService.php';

$log = static function (string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

$pdo = db();
$cfg = WhatsAppConfig::resolve($pdo);
$log('provider=' . ($cfg['provider'] ?? '?') . ' zapi_credenciais=' . (WhatsAppConfig::zapiCredenciaisOk($cfg) ? 'ok' : 'incompletas'));

if (($argv[1] ?? '') === '--status') {
    if (!WhatsAppConfig::zapiCredenciaisOk($cfg)) {
        $log('Z-API: preencha ZAPI_INSTANCE_ID e ZAPI_INSTANCE_TOKEN no .env (ou aq_config).');
        exit(1);
    }

    $rawEnvZ = rtrim((string)(defined('ZAPI_BASE_URL') ? ZAPI_BASE_URL : ''), '/');
    $pe      = parse_url($rawEnvZ);
    if (!empty($pe['path']) && $pe['path'] !== '/') {
        $log('Nota: ZAPI_BASE_URL no .env tinha caminho após o host; o código usa só ' . ($cfg['zapi_base_url'] ?? '') . ' para falar com a Z-API (paths tipo /v1 aí quebram o /instances/...).');
    }

    $primaryBase = rtrim((string)($cfg['zapi_base_url'] ?? ''), '/');

    $id  = (string)($cfg['zapi_instance_id'] ?? '');
    $tok = (string)($cfg['zapi_instance_token'] ?? '');
    $ct  = trim((string)($cfg['zapi_client_token'] ?? ''));
    if ($ct === '') {
        $log('Aviso: ZAPI_CLIENT_TOKEN está vazio — na maioria das contas Z-API este valor é obrigatório (header Client-Token em /me, /send-text, etc.).');
    }

    $headers = ['Accept: application/json'];
    if ($ct !== '') {
        $headers[] = 'Client-Token: ' . $ct;
    }

    $zapiGet = function (string $base, string $suffix, array $headers) use ($id, $tok): array {
        $url = sprintf(
            '%s/instances/%s/token/%s%s',
            rtrim($base, '/'),
            rawurlencode($id),
            rawurlencode($tok),
            $suffix
        );
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        return [$code, $resp === false ? null : (string)$resp, $cerr, $suffix];
    };

    $isJakartaNoRoute = static function (?string $body): bool {
        return $body !== null && stripos($body, 'Unable to find matching target resource method') !== false;
    };
    $looksLikeInstancePayload = static function (?string $body): bool {
        if ($body === null || $body === '') {
            return false;
        }
        if ($isJakartaNoRoute($body)) {
            return false;
        }
        $j = json_decode($body, true);
        if (!is_array($j)) {
            return false;
        }
        if (isset($j['type']) && is_string($j['type']) && str_contains($j['type'], 'Exception')) {
            return false;
        }
        if (($j['error'] ?? null) === 'Instance not found') {
            return true;
        }

        return isset($j['id'], $j['token']) || array_key_exists('connected', $j) || isset($j['paymentStatus'])
            || array_key_exists('smartphoneConnected', $j);
    };

    $bases = array_values(array_unique(array_filter([$primaryBase, 'https://api.z-api.io'])));
    $paths = ['/me', '/status'];

    foreach ($bases as $base) {
        foreach ($paths as $suffix) {
            [$code, $resp, $cerr, $suf] = $zapiGet($base, $suffix, $headers);
            $oneLine = preg_replace('/\s+/', ' ', (string)$resp);
            $lastLine = 'GET ' . $base . '/instances/***/token/***' . $suf . ' → http=' . $code . ($cerr !== '' ? (' curl=' . $cerr) : '');
            $log($lastLine);
            $log('corpo: ' . ($resp === null ? '(falhou curl)' : mb_substr($oneLine, 0, 800)));

            if ($resp !== null) {
                $ej = json_decode($resp, true);
                $em = is_array($ej) ? strtolower((string)($ej['error'] ?? '')) : '';
                if ($em !== '' && (str_contains($em, 'client-token') || str_contains($em, 'client token'))) {
                    $log('A Z-API recusou: falta ou rejeição do Client-Token da CONTA.');
                    $log('  Painel Z-API → Segurança (ou definições de API) → copie o "Client-Token" / token de segurança da conta.');
                    $log('  No servidor: ZAPI_CLIENT_TOKEN=... no .env (ou em aq_config chave zapi_client_token). Não confundir com ZAPI_INSTANCE_TOKEN.');
                    exit(5);
                }
            }

            if ($resp !== null && $isJakartaNoRoute($resp)) {
                $log('(Este host não expõe este path; a tentar outra combinação base/path.)');
                continue;
            }
            if ($resp !== null && $looksLikeInstancePayload($resp)) {
                $j = json_decode($resp, true);
                if (is_array($j) && ($j['error'] ?? '') === 'Instance not found') {
                    $log('A API respondeu: instância não encontrada — confirme ZAPI_INSTANCE_ID e ZAPI_INSTANCE_TOKEN no painel Z-API.');
                    exit(4);
                }
                exit(0);
            }
        }
    }

    $log('Não foi possível obter /me nem /status com resposta reconhecida. Confirme ZAPI_BASE_URL (normalmente https://api.z-api.io sem path) e credenciais.');
    exit(3);
}

$adminIds = $pdo->query('SELECT id FROM aq_clientes WHERE admin = 1 AND ativo = 1')
    ->fetchAll(PDO::FETCH_COLUMN);
$adminIds = array_values(array_map('intval', $adminIds));

if ($adminIds === []) {
    $log('Nenhum admin ativo. Abortando.');
    exit(1);
}

$phones = WhatsAppAlertService::telefonesOptIn($pdo, $adminIds);
$n      = count($phones);
$log('admins ativos (ids): ' . count($adminIds) . ' | com opt-in WhatsApp: ' . $n);
if ($n === 0) {
    $log('Nenhum telefone opt-in entre admins. Preencha telefone_whatsapp e alertas_whatsapp no registo do admin.');
    exit(1);
}

$firstDigits = preg_replace('/\D+/', '', (string)($phones[0] ?? '')) ?? '';
$log('1.º destino: ' . strlen($firstDigits) . ' dígitos (ex. BR móvel com DDI costuma 13: 55 + DDD + 9 + 8 dígitos).');

$titulo = '🧪 AquaIOT — teste WhatsApp';
$corpo  = 'Mensagem de teste (whatsapp_teste_cli.php). Se recebeu, Z-API e opt-in estão corretos. ' . date('c');
$texto  = trim($titulo) !== '' ? ($titulo . "\n\n" . $corpo) : $corpo;

$mask = static function (string $digits): string {
    $d = preg_replace('/\D+/', '', $digits) ?? '';
    $len = strlen($d);

    return $len <= 4 ? '****' : (str_repeat('*', max(0, $len - 4)) . substr($d, -4));
};

$res = WhatsAppAlertService::enviarTexto($pdo, $phones, $texto, ['tipo_alerta' => 'teste_cli']);
$anyNotFound = false;
foreach ($res['results'] ?? [] as $row) {
    $log(sprintf(
        '  dest=%s ok=%s http=%s id=%s err=%s',
        $mask((string)($row['phone'] ?? '')),
        !empty($row['ok']) ? 'sim' : 'não',
        isset($row['http_code']) ? (string)$row['http_code'] : '-',
        isset($row['message_id']) && $row['message_id'] !== null && $row['message_id'] !== ''
            ? (string)$row['message_id']
            : '-',
        isset($row['error']) && $row['error'] !== null && $row['error'] !== ''
            ? (string)$row['error']
            : '-'
    ));
    $e = (string)($row['error'] ?? '');
    if ($e !== '' && stripos($e, 'NOT_FOUND') !== false) {
        $anyNotFound = true;
    }
}

$okN = (int)($res['ok'] ?? 0);
$failN = (int)($res['falhas'] ?? 0);
$log(sprintf('resumo: ok=%d falhas=%d skipped=%s', $okN, $failN, !empty($res['skipped']) ? 'sim' : 'não'));
if ($failN > 0) {
    if ($anyNotFound) {
        $log('NOT_FOUND: a Z-API não encontrou a instância no URL **ou** o destino no WhatsApp.');
        $log('  1) Painel Z-API → instância → "Dados da instância": copie de novo InstanceId + Token para ZAPI_INSTANCE_ID / ZAPI_INSTANCE_TOKEN (sem espaços).');
        $log('  2) Confirme ZAPI_CLIENT_TOKEN se o painel pedir "Client-Token" de segurança da conta.');
        $log('  3) Rode: php whatsapp_teste_cli.php --status → se aqui também falhar, o problema é ID/token/Client-Token; se /status OK, corrija o número (BR: teste 9 após o DDD, só dígitos, WhatsApp ativo nesse número).');
    } else {
        $log('Dicas: token/instance na Z-API; instância ligada ao WhatsApp; Client-Token no .env se a conta exigir; número só dígitos com DDI (ex. 5511...).');
    }
    exit(2);
}

$log('Se a API marcou sucesso mas o WhatsApp não mostrou: confira no painel Z-API (envios / fila); confirme que o número em aq_clientes tem DDI + DDD + 9 dígitos (Brasil: teste com e sem o 9 após o DDD); o chip tem de ter WhatsApp ativo no mesmo número.');
