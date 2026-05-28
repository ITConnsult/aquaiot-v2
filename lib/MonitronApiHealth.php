<?php
/**
 * Probe da API Monitron (GET /sistema/lista), persistência em aq_config e opcionalmente alertas por e-mail.
 * Usado pelo card da Visão Geral (admin) e pelo cron CLI.
 */
declare(strict_types=1);

/**
 * @param array{force?: bool, min_cache_sec?: int, notify?: bool} $options
 * @return array{
 *   response: array<string, mixed>,
 *   transitioned_to_down: bool,
 *   transitioned_to_up: bool,
 *   emails_sent: int
 * }
 */
function aquaiot_monitron_api_health_run(PDO $pdo, array $options = []): array
{
    $force    = !empty($options['force']);
    $minSec   = (int) ($options['min_cache_sec'] ?? 15);
    $notify   = !empty($options['notify']);
    $chProbe  = 'monitron_api_health_probe';
    $chOut    = 'monitron_api_outages';
    $now      = time();

    $stProbe = $pdo->prepare('SELECT token, expira_em FROM aq_config WHERE chave = ? LIMIT 1');
    $stProbe->execute([$chProbe]);
    $rowProbe = $stProbe->fetch(PDO::FETCH_ASSOC);
    $probeData = ($rowProbe && $rowProbe['token'] !== '') ? (json_decode($rowProbe['token'], true) ?: []) : [];
    if (!is_array($probeData)) {
        $probeData = [];
    }

    $stOut = $pdo->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
    $stOut->execute([$chOut]);
    $outages = json_decode((string) ($stOut->fetchColumn() ?: ''), true);
    if (!is_array($outages)) {
        $outages = [];
    }

    $cached = false;
    if (!$force) {
        $lastTs = !empty($probeData['last_checked_at']) ? strtotime((string) $probeData['last_checked_at']) : 0;
        if ($lastTs && ($now - $lastTs) < $minSec) {
            $cached = true;
        }
    }

    $transitionedDown = false;
    $transitionedUp   = false;
    $emailsSent       = 0;
    $closedDurationSec = null;

    if (!$cached) {
        $prevOk = array_key_exists('api_ok', $probeData) ? (bool) $probeData['api_ok'] : true;

        $t0    = microtime(true);
        $token = monitron_token();
        $r     = monitron('GET', '/sistema/lista', [], $token, 1);
        $latency = (int) round((microtime(true) - $t0) * 1000);
        $code    = (int) ($r['code'] ?? 0);
        $apiOk   = !empty($r['ok']);

        $summary = '';
        if (!$apiOk) {
            $d = $r['data'] ?? [];
            $err = '';
            if (is_array($d) && isset($d['error'])) {
                $err = is_string($d['error']) ? $d['error'] : json_encode($d['error'], JSON_UNESCAPED_UNICODE);
            }
            $errCut = function_exists('mb_substr') ? mb_substr($err, 0, 180) : substr($err, 0, 180);
            $summary = 'HTTP ' . $code . ($err !== '' ? ': ' . $errCut : '');
        }

        if (!$apiOk && $prevOk) {
            $transitionedDown = true;
            array_unshift($outages, [
                'down_at' => gmdate('c'),
                'up_at'   => null,
                'summary' => $summary !== '' ? $summary : 'API sem resposta válida',
            ]);
        }
        if ($apiOk && !$prevOk) {
            $transitionedUp = true;
            foreach ($outages as $i => $o) {
                if (empty($o['up_at'])) {
                    $downTs = !empty($o['down_at']) ? strtotime((string) $o['down_at']) : false;
                    $outages[$i]['up_at']        = gmdate('c');
                    $outages[$i]['duration_sec'] = $downTs ? max(0, $now - $downTs) : null;
                    $closedDurationSec           = $outages[$i]['duration_sec'];
                    break;
                }
            }
            $outages = array_values($outages);
        }

        $outages = array_slice($outages, 0, 40);

        $probeData = [
            'last_checked_at' => gmdate('Y-m-d H:i:s'),
            'api_ok'          => $apiOk,
            'latency_ms'      => $latency,
            'http_code'       => $code,
            'error_summary'   => $apiOk ? null : ($summary !== '' ? $summary : null),
            'host'            => (string) (parse_url(MONITRON_BASE, PHP_URL_HOST) ?: ''),
        ];

        $exp = gmdate('Y-m-d H:i:s', $now + 86400 * 400);
        $ins = $pdo->prepare(
            'INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)'
        );
        $ins->execute([$chProbe, json_encode($probeData, JSON_UNESCAPED_UNICODE), $exp]);
        $ins->execute([$chOut, json_encode($outages, JSON_UNESCAPED_UNICODE), $exp]);

        if ($notify && ($transitionedDown || $transitionedUp)) {
            $emailsSent = aquaiot_monitron_health_send_admin_emails(
                $pdo,
                $transitionedDown,
                $transitionedUp,
                $probeData,
                $closedDurationSec
            );
        }
    }

    $apiOkFinal = (bool) ($probeData['api_ok'] ?? false);
    $status     = $apiOkFinal ? 'online' : 'down';
    $open       = null;
    foreach ($outages as $o) {
        if (empty($o['up_at'])) {
            $open = $o;
            break;
        }
    }

    $response = [
        'ok'              => true,
        'status'          => $status,
        'cached'          => $cached,
        'last_checked_at' => $probeData['last_checked_at'] ?? null,
        'latency_ms'      => $probeData['latency_ms'] ?? null,
        'http_code'       => $probeData['http_code'] ?? null,
        'error_summary'   => $probeData['error_summary'] ?? null,
        'host'            => $probeData['host'] ?? null,
        'outages'         => $outages,
        'open_incident'   => $open,
    ];

    return [
        'response'             => $response,
        'transitioned_to_down' => $transitionedDown,
        'transitioned_to_up'   => $transitionedUp,
        'emails_sent'          => $emailsSent,
    ];
}

/** Converte instante gravado em UTC ("Y-m-d H:i:s") para texto em Brasília (UTC−3). */
function aquaiot_monitron_lastcheck_brt(?string $utcYmdHis): string
{
    if ($utcYmdHis === null || $utcYmdHis === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable(trim($utcYmdHis), new DateTimeZone('UTC'));

        return $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i:s');
    } catch (Throwable $e) {
        return $utcYmdHis;
    }
}

function aquaiot_monitron_health_send_admin_emails(
    PDO $pdo,
    bool $down,
    bool $up,
    array $probeData,
    ?int $closedDurationSec
): int {
    if (!function_exists('sendMail')) {
        return 0;
    }
    $rows = $pdo->query(
        "SELECT DISTINCT nome, email FROM aq_clientes
         WHERE admin = 1 AND ativo = 1 AND email IS NOT NULL AND TRIM(email) <> ''"
    )->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return 0;
    }

    $host = htmlspecialchars((string) ($probeData['host'] ?? 'Monitron'), ENT_QUOTES, 'UTF-8');
    $sent = 0;

    if ($down) {
        $sub = '[AquaIOT] API Monitron indisponível';
        $lat = isset($probeData['latency_ms']) ? (int) $probeData['latency_ms'] : 0;
        $code = isset($probeData['http_code']) ? (int) $probeData['http_code'] : 0;
        $err  = htmlspecialchars((string) ($probeData['error_summary'] ?? ''), ENT_QUOTES, 'UTF-8');
        $body = '<p>A API Monitron (<strong>' . $host . '</strong>) deixou de responder com sucesso.</p>'
            . '<ul><li>HTTP: <code>' . $code . '</code></li>'
            . '<li>Latência: <code>' . $lat . ' ms</code></li>'
            . ($err !== '' ? '<li>Detalhe: ' . $err . '</li>' : '')
            . '<li>Verificação (Brasília, UTC−3): <code>' . htmlspecialchars(aquaiot_monitron_lastcheck_brt((string) ($probeData['last_checked_at'] ?? '')), ENT_QUOTES, 'UTF-8') . '</code></li></ul>'
            . '<p>Consulte o card <strong>API Monitron</strong> na Visão Geral do painel admin.</p>';
        foreach ($rows as $row) {
            if (sendMail((string) $row['email'], $sub, $body)) {
                $sent++;
            }
        }
        return $sent;
    }

    if ($up) {
        $dur = '';
        if ($closedDurationSec !== null) {
            $sec = max(0, $closedDurationSec);
            $dur = $sec < 60 ? '< 1 min' : ($sec < 3600 ? (string) round($sec / 60, 1) . ' min' : (string) round($sec / 3600, 1) . ' h');
        }
        $sub  = '[AquaIOT] API Monitron restabelecida';
        $body = '<p>A API Monitron (<strong>' . $host . '</strong>) voltou a responder com sucesso.</p>'
            . ($dur !== '' ? '<p>Duração aproximada da última queda: <strong>' . htmlspecialchars($dur, ENT_QUOTES, 'UTF-8') . '</strong>.</p>' : '')
            . '<p>Verificação (Brasília, UTC−3): <code>' . htmlspecialchars(aquaiot_monitron_lastcheck_brt((string) ($probeData['last_checked_at'] ?? '')), ENT_QUOTES, 'UTF-8') . '</code></p>';
        foreach ($rows as $row) {
            if (sendMail((string) $row['email'], $sub, $body)) {
                $sent++;
            }
        }
        return $sent;
    }

    return 0;
}
