<?php
/**
 * PILOTO Dashboard AdminLTE 4 — painel do cliente (homolog).
 * Mesma lógica/IDs do dashboard.php; shell AdminLTE 4 + visual AquaIOT.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/asset_version.php';
session_name('aqsid');
session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
if (empty($_SESSION['aq_id'])) {
    header('Location: login.php');
    exit;
}
$uNome    = htmlspecialchars($_SESSION['aq_nome'] ?? 'Usuário');
$uInitial = strtoupper(mb_substr($uNome, 0, 1));
$isAdmin  = !empty($_SESSION['aq_admin']);
session_write_close();

$ALTE = '4.0.0';
$BS   = '5.3.3';
$BI   = '1.11.3';
$ambiente = defined('APP_ENV') ? APP_ENV : (getenv('APP_ENV') ?: 'desconhecido');
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Monitoramento (AdminLTE)</title>
<link rel="manifest" href="/aquaiot-v2/manifest.json">
<meta name="theme-color" content="#00cfff">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="AquaIOT">
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=4">
<script>const VAPID_PUBLIC_KEY = <?= json_encode(VAPID_PUBLIC_KEY) ?>; window._isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@<?= $BI ?>/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@<?= $ALTE ?>/dist/css/adminlte.min.css">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<link rel="stylesheet" href="assets/css/dashboard-lte.css?v=<?= AQV2_DASHBOARD_ASSETS_VER ?>">
<link rel="stylesheet" href="assets/css/dashboard-lte-hydro.css?v=<?= AQV2_DASHBOARD_ASSETS_VER ?>">
<style>
  html, body { min-height: 100%; }
  body { display: block !important; background: rgba(5,11,22,.62) !important; font-family: 'Inter', sans-serif; }

  .aqua-banner { background: linear-gradient(90deg,#f0a500,#ff8c00); color:#1a1a1a; font-weight:700; font-size:.76rem; text-align:center; padding:.32rem; letter-spacing:.02em; position:sticky; top:0; z-index:1100; }

  .app-sidebar { background: var(--sidebar) !important; border-right: 1px solid rgba(0,180,255,.08); }
  .sidebar-brand { border-bottom: 1px solid rgba(0,180,255,.08); }
  .sidebar-brand .brand-text b { color: var(--cyan); }
  .app-sidebar .nav-link { color: var(--txt2); border-radius: 7px; margin: 1px .4rem; }
  .app-sidebar .nav-link:hover, .app-sidebar .nav-link.active { color: var(--txt); background: rgba(0,180,255,.06); }
  .app-sidebar .nav-link.active { background: linear-gradient(135deg, rgba(0,95,163,.55), rgba(0,180,255,.22)); color:#fff; }
  .app-sidebar .nav-icon { color: var(--cyan); }
  .app-sidebar .nav-header { color: var(--txt3); text-transform: uppercase; letter-spacing: .06em; font-size: .66rem; }

  .app-header { background: rgba(7,17,29,.96) !important; backdrop-filter: blur(12px); border-bottom: 1px solid rgba(0,180,255,.08); }
  .app-header .nav-link { color: var(--txt2) !important; }
  .app-main, .app-content { background: transparent !important; }
  .app-footer { background: rgba(7,17,29,.9) !important; color: var(--txt3); border-top: 1px solid rgba(0,180,255,.08); font-size: .72rem; }

  /* Toolbar do sistema (substitui nav legado) */
  .dash-lte-toolbar { display:flex; align-items:center; gap:.55rem; flex:1; max-width:560px; margin:0 .5rem; background: rgba(9,20,34,.85); border:1px solid rgba(0,180,255,.12); border-radius: 24px; padding: .28rem .55rem .28rem .75rem; }
  .dash-lte-toolbar__lbl { font-size:.62rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--txt3); white-space:nowrap; }
  .dash-lte-toolbar select { background:transparent; border:none; color:var(--txt); font-size:.82rem; font-weight:600; flex:1; outline:none; cursor:pointer; padding:.15rem .25rem; }
  .dash-lte-toolbar select option { background:#091422; color:var(--txt); }
  .dash-lte-pill { display:inline-flex; align-items:center; gap:.28rem; font-size:.64rem; font-weight:700; padding:.2rem .52rem; border-radius:16px; white-space:nowrap; }
  .dash-lte-pill--ok { background:rgba(0,230,118,.1); color:var(--green); border:1px solid rgba(0,230,118,.2); }
  .dash-lte-pill--off { background:rgba(255,68,68,.1); color:var(--red); border:1px solid rgba(255,68,68,.2); }
  .dash-lte-pill--wan { background:rgba(0,180,255,.06); color:var(--txt2); border:1px solid rgba(0,180,255,.15); font-size:.68rem; }
  .dash-lte-pill .dot { width:5px; height:5px; border-radius:50%; background:currentColor; animation:pulse 2s infinite; }
  @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.35} }

  .dash-lte-chip { font-size:.64rem; color:var(--txt3); font-family:'JetBrains Mono',monospace; background:rgba(9,20,34,.75); border:1px solid rgba(0,180,255,.12); border-radius:5px; padding:.2rem .48rem; }
  .dash-lte-chip--warn { color:var(--amber); border-color:rgba(255,214,0,.25); }

  .app-header .dropdown-menu { background: var(--card-solid); border: 1px solid var(--rim); }
  .app-header .dropdown-item { color: var(--txt2); font-size: .82rem; }
  .app-header .dropdown-item:hover { background: rgba(0,180,255,.08); color: var(--txt); }

  /* Cards sólidos (legibilidade sobre fundo) */
  #dashLteRoot .card,
  #dashLteRoot .scene-card,
  #dashLteRoot .chart-card,
  #dashLteRoot .res-card,
  #dashLteRoot .ov-card {
    background: var(--card-solid) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    border-color: var(--rim) !important;
    box-shadow: 0 4px 24px rgba(0,0,0,.22) !important;
  }
  #dashLteRoot .sf { background: var(--card2-solid); border-color: var(--rim); }

  /* Visão geral — cards estilo KPI */
  #dashLteRoot #overviewPanel { padding: 0 !important; max-width: none !important; margin: 0 !important; }
  #dashLteRoot .ov-card {
    border-radius: 14px !important;
    padding: 1rem 1.1rem !important;
    background: linear-gradient(135deg, var(--card-solid), var(--card2-solid)) !important;
    position: relative;
    overflow: hidden;
  }
  #dashLteRoot .ov-card::before {
    content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px;
    background: var(--cyan); opacity: .85;
  }
  #dashLteRoot .lte-dash-panel,
  #dashLteRoot .lte-chart-panel {
    background: var(--card-solid) !important;
    border-color: var(--rim) !important;
  }
  #dashLteRoot .lte-kpi-mini { background: var(--card2-solid) !important; }
  #dashLteRoot #ovGrid { --bs-gutter-x: 1rem; }
  #dashLteRoot #ovGrid .ov-card { height: 100%; }

  /* Grid principal dentro do app-main */
  #dashLteRoot #mainContent { max-width: none; padding: .75rem 1rem 1.25rem; }

  /* Modal chamados Bootstrap */
  .lte-modal .modal-content { background: var(--card-solid); border: 1px solid var(--rim); color: var(--txt); }
  .lte-modal .modal-header { border-bottom-color: var(--rim); background: rgba(255,255,255,.02); }
  .lte-modal .modal-footer { border-top-color: var(--rim); }
  .lte-modal .form-control, .lte-modal .form-select, .lte-modal textarea {
    background: var(--card2-solid); border-color: var(--rim); color: var(--txt);
  }
  .lte-modal .nav-pills .nav-link { color: var(--txt2); font-size: .78rem; }
  .lte-modal .nav-pills .nav-link.active { background: linear-gradient(135deg,#005fa3,var(--cyan)); color:#fff; }

  @media (max-width: 991px) {
    .dash-lte-toolbar { max-width: none; margin: .35rem 0 0; order: 3; width: 100%; }
    .app-header .container-fluid { flex-wrap: wrap; }
  }
</style>
<script src="js/app.js"></script>
<script src="assets/vendor/chart.umd.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
</head>
<body class="sidebar-expand-lg layout-fixed">
<div class="aqua-banner">⚠ PILOTO Dashboard AdminLTE 4 · <?= strtoupper(htmlspecialchars($ambiente)) ?> · <a href="dashboard.php" style="color:#1a1a1a;text-decoration:underline">Painel atual</a></div>

<div class="app-wrapper">
  <nav class="app-header navbar navbar-expand">
    <div class="container-fluid flex-wrap">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list fs-4"></i></a></li>
        <li class="nav-item d-none d-md-block"><a href="dashboard.php" class="nav-link small">Painel atual</a></li>
      </ul>

      <div class="dash-lte-toolbar">
        <button id="btnVisaoGeral" type="button" onclick="showOverview()" style="display:none" class="btn btn-sm btn-outline-info py-0 px-2 me-1 flex-shrink-0"><i class="bi bi-grid-3x3-gap me-1"></i>Geral</button>
        <span class="dash-lte-toolbar__lbl">Sistema</span>
        <select id="sysSelect" onchange="if(this.value){_clearOvSelectPlaceholder();hideOverview();loadDashboard(this.value);}else if(typeof showOverview==='function')showOverview();" aria-label="Selecionar sistema">
          <option value="">Carregando...</option>
        </select>
        <div class="pill off" id="onlinePill" style="display:none"><span class="dot"></span><span id="onlineText">Offline</span></div>
        <div id="wanPill" class="dash-lte-pill dash-lte-pill--wan" style="display:none" title="Status da internet no local">🌐 <span id="wanText">—</span></div>
      </div>

      <ul class="navbar-nav ms-auto align-items-center gap-1 flex-row">
        <li class="nav-item d-none d-lg-block"><span class="dash-lte-chip" id="updateTime" title="Última atualização">--</span></li>
        <li class="nav-item d-none d-lg-block"><span class="dash-lte-chip dash-lte-chip--warn" id="staleChip" style="display:none" title="Dados desatualizados">⏳ --</span></li>
        <li class="nav-item"><span id="planoBadgeNav" class="badge rounded-pill" style="display:none;font-size:.62rem"></span></li>
        <li class="nav-item"><button type="button" id="btnPush" class="btn btn-sm btn-outline-secondary border-0" onclick="togglePush()" title="Alertas no celular"><i class="bi bi-bell"></i></button></li>
        <li class="nav-item dropdown">
          <a class="nav-link d-flex align-items-center gap-2 pe-1" data-bs-toggle="dropdown" href="#">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;background:linear-gradient(135deg,#1a5cad,var(--cyan));font-size:.72rem"><?= $uInitial ?></span>
            <span class="d-none d-md-inline small fw-semibold" style="color:var(--txt)"><?= $uNome ?></span>
          </a>
          <div class="dropdown-menu dropdown-menu-end shadow">
            <span class="dropdown-item-text small" style="color:var(--txt3)"><?= $uNome ?></span>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" id="linkHistorico" href="historico.php"><i class="bi bi-graph-up me-2"></i>Histórico</a>
            <a class="dropdown-item" id="linkRelatorio" href="relatorio.php"><i class="bi bi-file-earmark-bar-graph me-2"></i>Assembleia</a>
            <a class="dropdown-item" href="ia.php"><i class="bi bi-stars me-2"></i>IA</a>
            <a class="dropdown-item" href="#" onclick="openChamadosModal();return false"><i class="bi bi-chat-left-dots me-2"></i>Suporte</a>
            <a class="dropdown-item" id="linkPerfil" href="perfil.php"><i class="bi bi-person me-2"></i>Perfil</a>
            <?php if ($isAdmin): ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="admin_lte.php"><i class="bi bi-shield-lock me-2"></i>Admin (LTE)</a>
            <a class="dropdown-item" href="admin.php"><i class="bi bi-gear me-2"></i>Admin</a>
            <?php endif; ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="#" onclick="doLogout();return false"><i class="bi bi-box-arrow-right me-2"></i>Sair</a>
          </div>
        </li>
      </ul>
    </div>
  </nav>

  <aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="#" class="brand-link" onclick="if(typeof dashLteOpenMonitor==='function')dashLteOpenMonitor();return false">
        <i class="bi bi-droplet-fill brand-image ms-2 fs-4" style="color:var(--cyan)"></i>
        <span class="brand-text fw-light ms-2">AQUA<b>IOT</b></span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" role="menu">
          <li class="nav-header">Monitoramento</li>
          <li class="nav-item">
            <a href="#" class="nav-link active" id="navDashMonitor" onclick="dashLteNav('monitor');return false">
              <i class="nav-icon bi bi-speedometer2"></i><p>Painel do sistema</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="#" class="nav-link" id="navDashOverview" onclick="dashLteNav('overview');return false">
              <i class="nav-icon bi bi-grid-3x3-gap"></i><p>Visão geral</p>
            </a>
          </li>
          <li class="nav-header">Relatórios</li>
          <li class="nav-item"><a href="historico.php" class="nav-link"><i class="nav-icon bi bi-calendar3"></i><p>Histórico</p></a></li>
          <li class="nav-item"><a href="relatorio.php" class="nav-link"><i class="nav-icon bi bi-file-earmark-bar-graph"></i><p>Assembleia</p></a></li>
          <li class="nav-header">Conta</li>
          <li class="nav-item"><a href="ia.php" class="nav-link"><i class="nav-icon bi bi-stars"></i><p>Assistente IA</p></a></li>
          <li class="nav-item"><a href="#" class="nav-link" onclick="openChamadosModal();return false"><i class="nav-icon bi bi-headset"></i><p>Suporte</p></a></li>
          <li class="nav-item"><a href="perfil.php" class="nav-link"><i class="nav-icon bi bi-person-circle"></i><p>Perfil</p></a></li>
          <?php if ($isAdmin): ?>
          <li class="nav-header">Administração</li>
          <li class="nav-item"><a href="admin_lte.php" class="nav-link"><i class="nav-icon bi bi-shield-lock"></i><p>Painel admin LTE</p></a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </aside>

  <main class="app-main">
    <div class="app-content-header d-none d-md-block" id="dashLteHeader">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-sm-8">
            <h3 class="mb-0" style="color:var(--txt)">Monitoramento</h3>
            <div class="small" style="color:var(--txt2)">Níveis, bombas e consumo em tempo real</div>
          </div>
          <div class="col-sm-4 text-sm-end">
            <span class="badge text-bg-dark px-3 py-2"><i class="bi bi-droplet me-1"></i>AquaIOT v2</span>
          </div>
        </div>
      </div>
    </div>
    <div class="app-content pb-3">
      <div class="container-fluid" id="dashLteRoot">
        <?php include __DIR__ . '/includes/dashboard_lte_body.php'; ?>
      </div>
    </div>
  </main>

  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">AdminLTE <?= $ALTE ?></div>
    <strong>AquaIOT</strong> · Piloto dashboard homolog
  </footer>
</div>

<?php include __DIR__ . '/includes/dashboard_lte_modal_chamados.php'; ?>
<script src="assets/js/dashboard-lte-visual.js?v=<?= AQV2_DASHBOARD_ASSETS_VER ?>"></script>
<script src="assets/js/dashboard-lte-tank-canvas.js?v=<?= AQV2_DASHBOARD_ASSETS_VER ?>"></script>
<?php include __DIR__ . '/includes/dashboard_lte_scripts.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@<?= $BS ?>/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@<?= $ALTE ?>/dist/js/adminlte.min.js"></script>
<script>
  function dashLteNav(mode) {
    document.querySelectorAll('.sidebar-menu .nav-link').forEach(a => a.classList.remove('active'));
    if (mode === 'overview') {
      document.getElementById('navDashOverview')?.classList.add('active');
      if (typeof showOverview === 'function') showOverview();
    } else {
      document.getElementById('navDashMonitor')?.classList.add('active');
      if (typeof dashLteOpenMonitor === 'function') dashLteOpenMonitor();
    }
  }
  // Sidebar sync quando showOverview/hideOverview forem chamados pelo JS legado
  document.addEventListener('DOMContentLoaded', () => {
    const ov = document.getElementById('overviewPanel');
    const mc = document.getElementById('mainContent');
    if (!ov || !mc) return;
    const sync = () => {
      const onOv = ov.style.display !== 'none';
      document.getElementById('navDashOverview')?.classList.toggle('active', onOv);
      document.getElementById('navDashMonitor')?.classList.toggle('active', !onOv);
      document.getElementById('dashLteHeader')?.classList.toggle('d-none', onOv);
    };
    new MutationObserver(sync).observe(ov, { attributes: true, attributeFilter: ['style'] });
    sync();
  });
</script>
</body>
</html>
