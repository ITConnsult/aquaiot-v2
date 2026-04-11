<?php require_once __DIR__ . '/includes/require_admin_session.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Painel Admin</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=2">
<link rel="stylesheet" href="assets/css/admin-panel.css?v=1">
</head>
<body>

<?php include __DIR__ . '/includes/admin_sidebar_topbar.php'; ?>

<?php include __DIR__ . '/includes/admin_content_tabs.php'; ?>

<?php include __DIR__ . '/includes/admin_modals.php'; ?>

<script src="assets/js/admin-main.js?v=1"></script>
<!-- ══ HISTÓRICO: Chart.js + lógica ══ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="assets/js/admin-after-chart.js?v=1"></script>
<script src="assets/js/admin-rede.js?v=1"></script>
<script src="assets/js/admin-financeiro.js?v=1"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script src="assets/js/admin-qr-bomba.js?v=1"></script>
</body>
</html>
