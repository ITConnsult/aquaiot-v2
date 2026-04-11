<?php
declare(strict_types=1);
/**
 * Portal vendedor — exige login e perfil vendedor ou admin.
 * Incluir no topo de vendedor.php antes de qualquer output HTML.
 */
require_once dirname(__DIR__) . '/config.php';

session_name('aqsid');
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['aq_id'])) {
    header('Location: login.php');
    exit;
}

$isAdmin    = !empty($_SESSION['aq_admin']);
$isVendedor = !empty($_SESSION['aq_vendedor']);
if (!$isAdmin && !$isVendedor) {
    header('Location: dashboard.php');
    exit;
}

session_write_close();
