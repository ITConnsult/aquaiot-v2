<?php
/**
 * AquaIOT — API: Push Notifications
 * Actions: push_subscribe, push_unsubscribe, push_status, push_test
 */

$user = session_cliente();

// ── push_subscribe — salva ou atualiza a subscription do dispositivo ──────────
if ($action === 'push_subscribe') {
    $sub = $input['subscription'] ?? null;

    if (empty($sub['endpoint']) || empty($sub['keys']['p256dh']) || empty($sub['keys']['auth'])) {
        json_out(['error' => 'Subscription inválida.'], 400);
    }

    $endpoint  = trim($sub['endpoint']);
    $p256dh    = trim($sub['keys']['p256dh']);
    $authKey   = trim($sub['keys']['auth']);
    $ua        = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $sistCod   = (int)($input['sistema_codigo'] ?? 0) ?: null;

    if ($sistCod) {
        require_perm($user, $sistCod, 'push_subscribe');
        require_plano($sistCod, 'push');
    }

    $pdo = db();

    // Upsert — endpoint é chave natural do dispositivo
    $pdo->prepare('
        INSERT INTO aq_push_subscriptions (cliente_id, endpoint, p256dh, auth_key, sistema_codigo, user_agent)
        VALUES (?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            cliente_id     = VALUES(cliente_id),
            p256dh         = VALUES(p256dh),
            auth_key       = VALUES(auth_key),
            sistema_codigo = VALUES(sistema_codigo),
            user_agent     = VALUES(user_agent),
            ultimo_uso     = NOW()
    ')->execute([$user['id'], $endpoint, $p256dh, $authKey, $sistCod, $ua]);

    json_out(['ok' => true]);
}

// ── push_unsubscribe — remove a subscription do dispositivo atual ─────────────
if ($action === 'push_unsubscribe') {
    $endpoint = trim($input['endpoint'] ?? '');
    if (!$endpoint) json_out(['error' => 'endpoint obrigatório'], 400);

    db()->prepare('DELETE FROM aq_push_subscriptions WHERE endpoint = ? AND cliente_id = ?')
       ->execute([$endpoint, $user['id']]);

    json_out(['ok' => true]);
}

// ── push_status — verifica se este endpoint já está inscrito ──────────────────
if ($action === 'push_status') {
    $endpoint = trim($input['endpoint'] ?? $_GET['endpoint'] ?? '');
    if (!$endpoint) json_out(['inscrito' => false]);

    $st = db()->prepare('SELECT id FROM aq_push_subscriptions WHERE endpoint = ? AND cliente_id = ? LIMIT 1');
    $st->execute([$endpoint, $user['id']]);
    json_out(['inscrito' => (bool)$st->fetch()]);
}

// ── push_test — envia notificação de teste para o usuário atual ───────────────
if ($action === 'push_test') {
    require_once dirname(__DIR__, 2) . '/lib/PushNotification.php';

    $res = PushNotification::enviarParaCliente(
        $user['id'],
        '🔔 AquaIOT — Teste',
        'Notificações estão funcionando! Você receberá alertas críticos aqui.',
        '/aquaiot-v2/dashboard.php',
        false
    );

    if ($res['enviados'] === 0) {
        json_out(['error' => 'Nenhum dispositivo inscrito encontrado. Ative as notificações primeiro.'], 400);
    }

    json_out(['ok' => true, 'enviados' => $res['enviados']]);
}