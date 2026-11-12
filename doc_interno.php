<?php
declare(strict_types=1);
/**
 * Serve documentação interna (markdown) apenas para administradores logados.
 * Os ficheiros ficam em includes/docs_internos/*.md.php e devolvem 404 se acedidos directamente.
 * Uso: doc_interno.php?doc=admin-api-parceiros
 */
require_once __DIR__ . '/config.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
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
$isAdmin = !empty($_SESSION['aq_id']) && !empty($_SESSION['aq_admin']);
session_write_close();

if (!$isAdmin) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Acesso negado';
    exit;
}

$docs = [
    'admin-api-parceiros'     => 'ADMIN-API-PARCEIROS',
    'alertas-melhorias-plano' => 'ALERTAS-MELHORIAS-PLANO',
    'alertas-notificacoes'    => 'ALERTAS-NOTIFICACOES',
];
$slug = (string)($_GET['doc'] ?? '');
if (!isset($docs[$slug])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Documento não encontrado';
    exit;
}

define('AQ_DOC_INTERNO', true);
header('Content-Type: text/markdown; charset=utf-8');
require __DIR__ . '/includes/docs_internos/' . $docs[$slug] . '.md.php';
