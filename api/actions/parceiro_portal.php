<?php

declare(strict_types=1);

/**
 * Portal parceiro (F3) — actions parceiro_portal_*.
 */
require_once __DIR__ . '/../../lib/Partner/PartnerPortalAuth.php';
require_once __DIR__ . '/../../lib/Partner/PartnerScope.php';
require_once __DIR__ . '/../../lib/Partner/PartnerWebhook.php';
require_once __DIR__ . '/../../lib/Partner/PartnerBranding.php';

if ($action === 'parceiro_portal_branding_public') {
    $slug = (string) ($_GET['slug'] ?? $input['slug'] ?? '');
    $b = PartnerBranding::resolveBySlug($slug);
    if (!$b) {
        json_out(['ok' => true, 'branding' => null]);
    }
    json_out(['ok' => true, 'branding' => $b]);
}

if ($action === 'parceiro_portal_login') {
    $email = (string) ($input['email'] ?? '');
    $senha = (string) ($input['senha'] ?? $input['password'] ?? '');
    try {
        $auth = PartnerPortalAuth::login($email, $senha);
        json_out([
            'ok'       => true,
            'usuario'  => $auth['usuario'],
            'parceiro' => $auth['parceiro'],
            'csrf'     => $_SESSION['csrf_token'] ?? null,
        ]);
    } catch (InvalidArgumentException $e) {
        json_out(['error' => $e->getMessage()], 401);
    }
}

if ($action === 'parceiro_portal_logout') {
    PartnerPortalAuth::logout();
    json_out(['ok' => true]);
}

if ($action === 'parceiro_portal_me') {
    $auth = PartnerPortalAuth::requireUser();
    $pid = (int) $auth['parceiro']['id'];
    $st = db()->prepare('SELECT COUNT(*) FROM aq_parceiro_sistemas WHERE parceiro_id=? AND ativo=1 AND revogado_em IS NULL');
    $st->execute([$pid]);
    $nSys = (int) $st->fetchColumn();
    $st = db()->prepare('SELECT COUNT(*) FROM aq_parceiro_api_keys WHERE parceiro_id=? AND revogado_em IS NULL');
    $st->execute([$pid]);
    $nKeys = (int) $st->fetchColumn();
    $st = db()->prepare('SELECT COUNT(*) FROM aq_parceiro_api_log WHERE parceiro_id=? AND criado_em >= DATE_SUB(NOW(), INTERVAL 24 HOUR)');
    $st->execute([$pid]);
    $nReq = (int) $st->fetchColumn();
    json_out([
        'ok'       => true,
        'usuario'  => $auth['usuario'],
        'parceiro' => $auth['parceiro'],
        'csrf'     => $_SESSION['csrf_token'] ?? null,
        'branding' => PartnerBranding::resolveForParceiroId($pid),
        'resumo'   => [
            'sistemas' => $nSys,
            'api_keys' => $nKeys,
            'req_24h'  => $nReq,
            'acoes'    => PartnerScope::allowedActions($auth['parceiro']),
        ],
    ]);
}

if ($action === 'parceiro_portal_systems') {
    $auth = PartnerPortalAuth::requireUser();
    $sandbox = ($auth['parceiro']['ambiente'] ?? '') === 'sandbox';
    json_out([
        'ok'      => true,
        'systems' => PartnerScope::listSystems($auth['parceiro'], $sandbox),
    ]);
}

if ($action === 'parceiro_portal_api_keys') {
    $auth = PartnerPortalAuth::requireUser();
    $st = db()->prepare("
        SELECT id, nome, key_prefix, ambiente, rate_limit_rpm, expira_em, revogado_em, ultimo_uso_em, criado_em
        FROM aq_parceiro_api_keys WHERE parceiro_id = ? ORDER BY id DESC
    ");
    $st->execute([(int) $auth['parceiro']['id']]);
    json_out(['ok' => true, 'keys' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'parceiro_portal_usage') {
    $auth = PartnerPortalAuth::requireUser();
    $pid = (int) $auth['parceiro']['id'];
    $hours = max(1, min(168, (int) ($_GET['hours'] ?? 24)));
    $st = db()->prepare("
        SELECT DATE_FORMAT(criado_em, '%Y-%m-%d %H:00') AS bucket, COUNT(*) AS n,
          SUM(CASE WHEN http_status = 403 THEN 1 ELSE 0 END) AS n403,
          SUM(CASE WHEN http_status >= 500 THEN 1 ELSE 0 END) AS n5xx
        FROM aq_parceiro_api_log
        WHERE parceiro_id = ? AND criado_em >= DATE_SUB(NOW(), INTERVAL {$hours} HOUR)
        GROUP BY bucket
        ORDER BY bucket
    ");
    $st->execute([$pid]);
    $series = $st->fetchAll(PDO::FETCH_ASSOC);
    $st = db()->prepare("
        SELECT path, COUNT(*) AS n FROM aq_parceiro_api_log
        WHERE parceiro_id = ? AND criado_em >= DATE_SUB(NOW(), INTERVAL {$hours} HOUR)
        GROUP BY path ORDER BY n DESC LIMIT 8
    ");
    $st->execute([$pid]);
    json_out(['ok' => true, 'hours' => $hours, 'series' => $series, 'top_paths' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'parceiro_portal_webhooks') {
    $auth = PartnerPortalAuth::requireUser();
    json_out([
        'ok'       => true,
        'webhooks' => PartnerWebhook::listForPartner((int) $auth['parceiro']['id'], true),
        'events'   => PartnerWebhook::EVENTS,
    ]);
}

if ($action === 'parceiro_portal_docs') {
    PartnerPortalAuth::requireUser();
    json_out([
        'ok' => true,
        'docs' => [
            'curl'    => 'docs/api-v1-curl.md',
            'openapi' => 'docs/api-v1-openapi.yaml',
            'base'    => '/aquaiot-v2/api/v1/index.php?route=',
            'auth'    => 'Authorization: Bearer aq_live_… | aq_test_…',
        ],
    ]);
}
