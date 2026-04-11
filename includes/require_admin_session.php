<?php
declare(strict_types=1);
/**
 * Painel admin — exige sessão PHP com flag admin (além da API).
 * Incluir no topo de admin.php antes de qualquer output HTML.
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

if (empty($_SESSION['aq_id']) || empty($_SESSION['aq_admin'])) {
    header('Location: login.php');
    exit;
}

session_write_close();
