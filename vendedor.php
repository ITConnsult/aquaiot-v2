<?php
require_once __DIR__ . '/includes/require_vendedor_session.php';
require_once __DIR__ . '/includes/asset_version.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Portal do Vendedor</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<link rel="stylesheet" href="assets/css/vendedor-portal.css?v=<?= AQV2_VENDEDOR_ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/includes/vendedor_body.php'; ?>

<script src="assets/js/vendedor-portal.js?v=<?= AQV2_VENDEDOR_ASSETS_VER ?>"></script>
</body>
</html>
