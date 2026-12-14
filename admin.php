<?php
require_once __DIR__ . '/includes/require_admin_session.php';
require_once __DIR__ . '/includes/asset_version.php';
require_once __DIR__ . '/includes/admin_ui.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Painel Admin</title>
<?= aq_admin_ui_head() ?>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<link rel="stylesheet" href="assets/css/admin-panel.css?v=<?= AQV2_ADMIN_ASSETS_VER ?>">
<link rel="stylesheet" href="assets/vendor/gridstack.min.css?v=<?= AQV2_VENDOR_VER ?>">
<?php if (aq_admin_ui() === 'hidro'): ?>
<link rel="stylesheet" href="assets/css/admin-hidro.css?v=<?= AQV2_ADMIN_ASSETS_VER ?>">
<?php endif; ?>
<link rel="stylesheet" href="assets/css/admin-financeiro.css?v=<?= AQV2_ADMIN_ASSETS_VER ?>">
<style>
/* ── Gridstack: visão geral ── */
#vgGrid .grid-stack-item-content {
  background: transparent;
  border-radius: 0;
  overflow: hidden;
  padding: 0;
  inset: 4px;
}
#vgGrid.grid-stack-one-column-mode .grid-stack-item {
  position: relative !important;
  width: 100% !important;
  left: 0 !important;
}
/* Handle de resize visível apenas em modo edição */
#vgGrid.vg-edit-mode .grid-stack-item > .ui-resizable-se {
  display: block;
}
#vgGrid:not(.vg-edit-mode) .grid-stack-item > .ui-resizable-handle {
  display: none !important;
}
/* Cursor drag somente no edit mode */
#vgGrid.vg-edit-mode .grid-stack-item-content {
  cursor: grab;
}
/* Placeholder de drop */
#vgGrid .grid-stack-placeholder > .placeholder-content {
  background: rgba(0,180,255,.12);
  border: 2px dashed rgba(0,180,255,.4);
  border-radius: 10px;
}
</style>
</head>
<body>

<?php include __DIR__ . '/includes/admin_sidebar_topbar.php'; ?>

<?php include __DIR__ . '/includes/admin_content_tabs.php'; ?>

<?php include __DIR__ . '/includes/admin_modals.php'; ?>

<script src="assets/vendor/gridstack.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<?php if (aq_admin_ui() === 'hidro'): ?>
<script src="assets/js/admin-hidro.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<?php endif; ?>
<script src="assets/js/admin-main.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<!-- ══ HISTÓRICO: Chart.js (local) + lógica ══ -->
<script src="assets/vendor/chart.umd.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script src="assets/js/admin-after-chart.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-rede.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-financeiro.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-fin-empresa.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-site-pedidos.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/vendor/qrcode.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script src="assets/js/admin-qr-bomba.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-vg-layout.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-instagram.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-blog.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/aq-md-guide.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-parceiros.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
</body>
</html>
