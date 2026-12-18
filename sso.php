<?php
declare(strict_types=1);
/**
 * Conta AquaIoT — entrada pelo passe de uso único emitido a pedido do Hidro.
 * Troca o passe por uma sessão do portal e segue para a página inicial da conta.
 * Conta com 2FA no portal que entrou no Hidro sem segundo fator: pede o código aqui (login.php).
 */
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/includes/request_real_ip.php';
require_once __DIR__ . '/lib/ContaAquaIot.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

session_name('aqsid');
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function sso_ir(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

$pdo    = db();
$passe  = ContaAquaIot::consumir($pdo, (string) ($_GET['t'] ?? ''), aquaiot_request_real_ip());
if ($passe === null) {
    sso_ir('login.php?sso=expirado');
}

$st = $pdo->prepare('SELECT ' . ContaAquaIot::colunasLogin($pdo) . ' FROM aq_clientes WHERE id = ?');
$st->execute([$passe['cliente_id']]);
$user = $st->fetch(PDO::FETCH_ASSOC);
if (!$user || !(int) $user['ativo']) {
    sso_ir('login.php?sso=desativada');
}

$email = strtolower(trim((string) $user['email']));
$auditoria = ['via' => 'Conta AquaIoT (Hidro)', 'hidro_user_id' => $passe['hidro_user_id'], 'mfa' => $passe['mfa']];

// Passe emitido pelo Hidro = conta ligada a uma Conta AquaIoT (senha e 2FA passam a valer só no Hidro).
ContaAquaIot::marcar($pdo, (int) $user['id']);

// Conta antiga (não ligada) com 2FA do portal e sem segundo fator no Hidro: o código do portal ainda é exigido.
if (!empty($user['totp_ativo']) && !$passe['mfa'] && !ContaAquaIot::vinculada($pdo, (int) $user['id'])) {
    session_regenerate_id(true);
    foreach (array_keys($_SESSION) as $k) {
        unset($_SESSION[$k]);
    }
    $_SESSION['aq_2fa_id']    = (int) $user['id'];
    $_SESSION['aq_2fa_ate']   = time() + 300;
    $_SESSION['aq_2fa_email'] = $email;
    audit_log(['id' => (int) $user['id'], 'nome' => (string) $user['nome']], 'login_sso_pede_2fa', 'cliente', (string) $user['id'], (string) $user['nome'], $auditoria);
    sso_ir('login.php?etapa=2fa');
}

ContaAquaIot::abrirSessao($user, $email, $passe['mfa']);
if ($passe['hidro_user_id'] !== null && $passe['hidro']) {
    // Veio do Hidro e usa os dois: o portal mostra o botão para voltar ao Hidro.
    $_SESSION['aq_conta'] = ['user_id' => $passe['hidro_user_id'], 'hidro' => true, 'mfa' => $passe['mfa']];
}
audit_log(['id' => (int) $user['id'], 'nome' => (string) $user['nome']], 'login_sso', 'cliente', (string) $user['id'], (string) $user['nome'], $auditoria);
sso_ir(ContaAquaIot::destino($user));
