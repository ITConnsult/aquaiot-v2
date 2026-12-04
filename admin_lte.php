<?php
/**
 * PILOTO AdminLTE 4 — dark mode + fundo AquaIOT (somente homolog).
 * Shell AdminLTE envolvendo a aba Instagram REAL e funcional.
 * Não substitui admin.php. A autenticação é feita pelo guard de sessão (server-side).
 */
require_once __DIR__ . '/includes/require_admin_session.php';
require_once __DIR__ . '/includes/asset_version.php';
require_once __DIR__ . '/lib/AdminPainelAcl.php';

$adminTabs = aquaiot_admin_painel_tabs_normalize($_SESSION['aq_admin_tabs'] ?? null, true);

/** Conta defensiva: nunca quebra a página se a tabela/coluna não existir. */
function lte_count(string $sql): string
{
    try {
        return number_format((int) db()->query($sql)->fetchColumn(), 0, ',', '.');
    } catch (Throwable $e) {
        return '—';
    }
}

$ambiente   = defined('APP_ENV') ? APP_ENV : (getenv('APP_ENV') ?: 'desconhecido');
$cClientes  = lte_count('SELECT COUNT(*) FROM aq_clientes');
$cCondos    = lte_count('SELECT COUNT(*) FROM aq_condominios');
$cSistemas  = lte_count('SELECT COUNT(*) FROM aq_condominio_sistemas');
$cChamados  = lte_count("SELECT COUNT(*) FROM aq_chamados WHERE status IN ('aberto','em_andamento','aguardando')");
$cPostsIg   = lte_count('SELECT COUNT(*) FROM ig_posts');
$cManut     = lte_count('SELECT COUNT(*) FROM aq_manutencoes');
$cFaturas   = lte_count('SELECT COUNT(*) FROM aq_faturas');
$cRede      = lte_count('SELECT COUNT(*) FROM rede_dispositivos');
$cBlog      = lte_count('SELECT COUNT(*) FROM blog_posts');

$ALTE = '4.0.0';
$BS   = '5.3.3';
$BI   = '1.11.3';

/** Menu — espelha as abas do admin atual. ready=true => seção implementada no piloto. */
$menu = [
    ['Principal'],
    ['visaogeral', 'Visão Geral', 'bi-grid-1x2-fill', true, true],
    ['Administração'],
    ['clientes', 'Clientes', 'bi-people-fill', false, true, $cClientes],
    ['admins', 'Administradores', 'bi-person-badge', false, true],
    ['contratos', 'Contratos', 'bi-file-earmark-text', false, true],
    ['chamados', 'Chamados', 'bi-chat-left-dots', false, true, $cChamados],
    ['whatsapp', 'WhatsApp Inbox', 'bi-whatsapp', false, true],
    ['financeiro', 'Financeiro', 'bi-cash-coin', false, true],
    ['orcamento', 'Orçamento', 'bi-receipt', false, true],
    ['instagram', 'Instagram', 'bi-instagram', false, true],
    ['blog', 'Blog Landing', 'bi-journal-richtext', false, true, $cBlog],
    ['parceiros', 'API Parceiros', 'bi-plugin', false, true],
    ['Monitron'],
    ['sistemas', 'Sistemas', 'bi-cpu', false, true, $cSistemas],
    ['config', 'Configuração', 'bi-gear', false, true],
    ['manutencao', 'Manutenção', 'bi-tools', false, true],
    ['historico', 'Histórico', 'bi-calendar3', false, true],
    ['rede', 'Rede', 'bi-diagram-3', false, true],
    ['Sistema'],
    ['planos', 'Planos', 'bi-box-seam', false, true],
    ['perfis', 'Perfis de Acesso', 'bi-shield-lock', false, true],
    ['auditoria', 'Auditoria', 'bi-clipboard-data', false, true],
    ['seguranca', 'Segurança', 'bi-shield-check', false, true],
];

$allowedTabs = [];
foreach ($menu as $item) {
    if (count($item) === 1) {
        continue;
    }
    if (aquaiot_admin_painel_tabs_can_use_tab($adminTabs, $item[0])) {
        $allowedTabs[] = $item[0];
    }
}
if ($allowedTabs === [] || !in_array('visaogeral', $allowedTabs, true)) {
    $allowedTabs = array_values(array_unique(array_merge(['visaogeral'], $allowedTabs)));
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Piloto AdminLTE 4 (dark)</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@<?= $BI ?>/font/bootstrap-icons.min.css">
<!-- AdminLTE primeiro: dá o layout/chrome (.app-*) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@<?= $ALTE ?>/dist/css/adminlte.min.css">
<!-- Tokens + fundo AquaIOT -->
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<!-- Componentes nativos da aba Instagram (.card/.btn/ig-*) — depois, para vencer nos elementos partilhados -->
<link rel="stylesheet" href="assets/css/admin-panel.css?v=<?= AQV2_ADMIN_ASSETS_VER ?>">
<link rel="stylesheet" href="assets/vendor/gridstack.min.css?v=<?= AQV2_VENDOR_VER ?>">
<style>
  /* ── Reconciliação AdminLTE (shell) × admin-panel.css (conteúdo) ── */
  html, body { min-height: 100%; }
  /* Overlay escuro sobre a imagem de fundo (como no painel atual) — fundo visível, mas legível */
  body { display: block !important; background: rgba(5,11,22,.62) !important; }

  /* Sidebar AdminLTE no visual AquaIOT (dark glass) */
  .app-sidebar { background: var(--sidebar) !important; border-right: 1px solid rgba(0,180,255,.08); }
  .sidebar-brand { border-bottom: 1px solid rgba(0,180,255,.08); }
  .sidebar-brand .brand-text b { color: var(--cyan); }
  .app-sidebar .nav-link { color: var(--txt2); border-radius: 7px; margin: 1px .4rem; }
  .app-sidebar .nav-link:hover { color: var(--txt); background: rgba(0,180,255,.06); }
  .app-sidebar .nav-link.active { color: #fff; background: linear-gradient(135deg, rgba(0,95,163,.55), rgba(0,180,255,.22)); }
  .app-sidebar .nav-icon { color: var(--cyan); }
  .app-sidebar .nav-header { color: var(--txt3); text-transform: uppercase; letter-spacing: .06em; font-size: .66rem; }
  .nav-badge { background: rgba(0,180,255,.18) !important; color: var(--txt) !important; }

  /* Header / main / footer transparentes para o fundo aparecer */
  .app-header { background: rgba(7,17,29,.96) !important; backdrop-filter: blur(12px); border-bottom: 1px solid rgba(0,180,255,.08); }
  .app-header .nav-link { color: var(--txt2) !important; }
  .app-header .nav-link:hover { color: var(--txt) !important; }
  .app-main, .app-content { background: transparent !important; }
  /* Menos transparência: cards sólidos sobre o fundo (vale p/ Visão Geral, Clientes e Instagram) */
  .app-main .card,
  #sec-instagram .card,
  #sec-instagram .panel { background: var(--card-solid) !important; border: 1px solid var(--rim); }
  #sec-instagram .ig-preview-feed { background: var(--card2-solid) !important; }
  .app-content-header h3 { color: var(--txt); }
  .breadcrumb-item, .breadcrumb-item a, .breadcrumb-item.active { color: var(--txt2); }
  .app-footer { background: rgba(7,17,29,.9) !important; color: var(--txt3); border-top: 1px solid rgba(0,180,255,.08); }

  /* Banner do piloto */
  .aqua-banner { background: linear-gradient(90deg,#f0a500,#ff8c00); color:#1a1a1a; font-weight:700; font-size:.76rem; text-align:center; padding:.32rem; letter-spacing:.02em; position: sticky; top: 0; z-index: 1100; }

  /* Dropdown do usuário em dark */
  .app-header .dropdown-menu { background: var(--card-solid); border: 1px solid var(--rim); }
  .app-header .dropdown-item { color: var(--txt2); }
  .app-header .dropdown-item:hover { background: rgba(0,180,255,.08); color: var(--txt); }

  /* small-box (dashboard) — leve ajuste para combinar com o tema */
  .small-box { border: 1px solid rgba(0,180,255,.12); }
  /* Gridstack — Visão Geral */
  #sec-visaogeral #tab-visaogeral { display: block !important; }
  #vgGrid .grid-stack-item-content { background: transparent; border-radius: 0; overflow: hidden; padding: 0; inset: 4px; }
  #vgGrid.grid-stack-one-column-mode .grid-stack-item { position: relative !important; width: 100% !important; left: 0 !important; }
  #vgGrid.vg-edit-mode .grid-stack-item > .ui-resizable-se { display: block; }
  #vgGrid:not(.vg-edit-mode) .grid-stack-item > .ui-resizable-handle { display: none !important; }
  #vgGrid.vg-edit-mode .grid-stack-item-content { cursor: grab; }
  #vgGrid .grid-stack-placeholder > .placeholder-content { background: rgba(0,180,255,.12); border: 2px dashed rgba(0,180,255,.4); border-radius: 10px; }
  #sec-visaogeral .page-header { margin-bottom: .85rem; }
  #sec-visaogeral #vgViewSelect { max-width: 220px; min-width: 120px; }
  #sec-visaogeral #vgViewSelector { flex-shrink: 0; }
  .lte-vg-view-chips {
    display: flex; flex-wrap: wrap; gap: .4rem; align-items: center;
    margin-bottom: .75rem; padding: .45rem .55rem;
    background: rgba(0,0,0,.18); border: 1px solid rgba(255,255,255,.06); border-radius: 10px;
  }
  .lte-vg-view-chips::before {
    content: 'Visualizações'; font-size: .62rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .06em; color: var(--txt3); margin-right: .35rem; flex-shrink: 0;
  }
  .lte-vg-view-chip {
    border: 1px solid rgba(255,255,255,.1); background: rgba(255,255,255,.04);
    color: var(--txt2); border-radius: 999px; padding: .22rem .65rem;
    font-size: .72rem; font-weight: 600; cursor: pointer; transition: all .15s;
  }
  .lte-vg-view-chip:hover { border-color: rgba(0,180,255,.35); color: var(--txt); }
  .lte-vg-view-chip--active {
    border-color: rgba(0,180,255,.45); background: rgba(0,180,255,.12); color: var(--cyan);
  }

  /* ── KPI cards elegantes (substituem os small-box "crus") ── */
  .lte-kpi { display: flex; align-items: center; gap: .9rem; padding: 1rem 1.1rem; border-radius: 14px; background: linear-gradient(135deg, var(--card-solid), var(--card2-solid)); border: 1px solid var(--rim); position: relative; overflow: hidden; height: 100%; transition: border-color .15s, transform .15s; }
  .lte-kpi:hover { border-color: rgba(0,180,255,.35); transform: translateY(-1px); }
  .lte-kpi::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--cyan); }
  .lte-kpi__icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; color: #fff; flex-shrink: 0; box-shadow: 0 4px 14px rgba(0,0,0,.3); }
  .lte-kpi__value { font-size: 1.5rem; font-weight: 800; color: var(--txt); line-height: 1.1; letter-spacing: -.01em; }
  .lte-kpi__label { font-size: .7rem; color: var(--txt2); text-transform: uppercase; letter-spacing: .05em; margin-top: .2rem; }
  .lte-kpi--success::before { background: var(--green); } .lte-kpi--success .lte-kpi__icon { background: linear-gradient(135deg, #0a8f56, var(--green)); }
  .lte-kpi--warning::before { background: var(--amber); } .lte-kpi--warning .lte-kpi__icon { background: linear-gradient(135deg, #b9791a, var(--amber)); }
  .lte-kpi--danger::before  { background: var(--red); }   .lte-kpi--danger .lte-kpi__icon  { background: linear-gradient(135deg, #a82b3c, var(--red)); }
  .lte-kpi--info::before    { background: var(--cyan); }  .lte-kpi--info .lte-kpi__icon    { background: linear-gradient(135deg, #0088cc, var(--cyan)); }
  .lte-kpi--primary::before { background: var(--purple); }.lte-kpi--primary .lte-kpi__icon { background: linear-gradient(135deg, #6d3fd1, var(--purple)); }

  /* ── Polimento de tabelas e cabeçalhos de card ── */
  .app-main .card-header { background: rgba(255,255,255,.02); border-bottom: 1px solid var(--rim); }
  .app-main .table { color: var(--txt2); --bs-table-bg: transparent; --bs-table-color: var(--txt2); margin-bottom: 0; }
  .app-main .table > thead th { font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: var(--txt3); font-weight: 700; border-color: var(--rim); padding: .7rem .9rem; }
  .app-main .table > tbody > tr > td { border-color: rgba(255,255,255,.05); padding: .7rem .9rem; }
  .app-main .table > tbody > tr:hover > td { --bs-table-hover-bg: rgba(0,180,255,.05); --bs-table-hover-color: var(--txt); }
  .app-main .nav-pills .nav-link { color: var(--txt2); padding: .25rem .7rem; font-size: .8rem; border-radius: 7px; }
  .app-main .nav-pills .nav-link.active { background: linear-gradient(135deg, #005fa3, var(--cyan)); color: #fff; }
  .app-main .input-group-text { background: rgba(0,180,255,.07); border-color: var(--rim); color: var(--cyan); }
  .app-main .form-control { background: rgba(255,255,255,.04); border-color: var(--rim); color: var(--txt); }
  .app-main .form-select { background-color: rgba(255,255,255,.04); border-color: var(--rim); color: var(--txt); }
  .app-main .form-control:focus { background: rgba(255,255,255,.06); border-color: var(--cyan); box-shadow: 0 0 0 .2rem rgba(0,180,255,.12); }
  .app-main .form-select:focus { background-color: rgba(255,255,255,.06); border-color: var(--cyan); box-shadow: 0 0 0 .2rem rgba(0,180,255,.12); }

  /* Selects — seta indicadora (admin-panel.css remove appearance nativa) */
  .app-main .form-select,
  .lte-modal .form-select,
  .lte-modal .modal-body select.orc-field-select,
  .lte-modal .orc-field-select,
  .modal .form-group select,
  .modal .orc-field-select,
  #sec-orcamento select,
  #sec-whatsapp .form-select,
  #sec-whatsapp .wa-quick-select,
  #sec-whatsapp .wa-filters select,
  #sec-whatsapp .wa-head-actions select,
  #sec-whatsapp .wa-client select,
  #modalWaRules .form-select,
  #tab-orcamento select,
  #sec-instagram select.ig-field-select,
  #sec-instagram #igFiltroEstado {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%238898aa' d='M1 1l5 5 5-5'/%3E%3C/svg%3E") !important;
    background-repeat: no-repeat !important;
    background-position: right .65rem center !important;
    background-size: 10px 6px !important;
    padding-right: 2rem !important;
    cursor: pointer;
  }

  /* Seções */
  [data-section] { display: none; }

  /* Toasts (caso o admin-panel.css não posicione) */
  #toastContainer { position: fixed; bottom: 1rem; right: 1rem; z-index: 9999; display: flex; flex-direction: column; gap: .5rem; }
  .toast-item { background: var(--card-solid); border: 1px solid var(--rim); color: var(--txt); padding: .6rem .9rem; border-radius: 8px; font-size: .82rem; box-shadow: 0 8px 24px rgba(0,0,0,.4); }
  .toast-item.ok { border-color: rgba(0,217,126,.4); }
  .toast-item.err { border-color: rgba(240,68,90,.5); }

  /* ── Correções de conflito admin-panel.css × componentes nativos AdminLTE ── */
  /* A aba Instagram usa .tab-content, que vem com display:none no admin-panel.css */
  #sec-instagram .tab-content { display: block !important; }
  #sec-instagram .lte-ig-grid {
    display: grid;
    grid-template-columns: minmax(280px, 360px) minmax(0, 1fr);
    gap: 1rem;
    align-items: start;
  }
  @media (max-width: 991.98px) {
    #sec-instagram .lte-ig-grid { grid-template-columns: 1fr; }
  }
  #sec-instagram .lte-ig > .lte-panel,
  #sec-instagram .lte-ig-grid > .lte-panel { padding: 1rem 1.15rem; }
  #sec-instagram .lte-ig #igFiltroEstado { width: 100%; }
  #sec-blog .lte-blog-grid {
    display: grid;
    grid-template-columns: minmax(280px, 360px) minmax(0, 1fr);
    gap: 1rem;
    align-items: start;
  }
  @media (max-width: 991px) {
    #sec-blog .lte-blog-grid { grid-template-columns: 1fr; }
  }
  #sec-blog .tab-content { display: block !important; }
  #sec-parceiros .tab-content { display: block !important; }
  #sec-parceiros .page-header { display: none; }
  #sec-parceiros .card {
    background: rgba(10, 22, 38, .96) !important;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid var(--rim);
    border-radius: 12px;
    box-shadow: 0 8px 28px rgba(0, 0, 0, .45);
  }
  #sec-parceiros .form-control,
  #sec-parceiros select.form-control,
  #sec-parceiros textarea.form-control {
    background: rgba(6, 14, 26, .92) !important;
    border: 1px solid var(--rim);
    color: var(--txt);
  }

  /* Orçamento — piloto AdminLTE */
  #sec-orcamento {
    --orc-input: #152a45;
    --orc-input-border: #234a6e;
    --orc-surface: #0a1628;
  }
  #sec-orcamento .tab-content { display: block !important; }
  #sec-orcamento .page-header { display: none; }
  #sec-orcamento .panel {
    background: var(--card-solid) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    border: 1px solid var(--rim) !important;
  }
  #sec-orcamento .card.lte-panel {
    --bs-card-bg: transparent;
    background: var(--card-solid);
    border: 1px solid var(--rim);
    border-radius: 14px;
    box-shadow: none;
  }
  #sec-orcamento .lte-panel .lte-table-wrap {
    border: none;
    border-radius: 0;
    background: transparent;
  }
  #sec-orcamento .lte-panel__hdr--row { flex-wrap: wrap; gap: .65rem; }
  #sec-orcamento .lte-panel__hdr--row .lte-panel__title { flex: 1; min-width: 8rem; }

  /* Nav principal */
  #sec-orcamento .lte-orc-nav {
    padding: .45rem;
    background: var(--orc-surface);
    border: 1px solid var(--rim);
    border-radius: 12px;
    gap: .35rem !important;
  }
  #sec-orcamento .lte-orc-nav .nav-link.fin-sub {
    display: inline-flex; align-items: center; gap: .15rem;
    padding: .5rem .85rem; font-size: .78rem; font-weight: 600;
    color: var(--txt2); background: var(--card2-solid);
    border: 1px solid var(--rim); border-radius: 9px;
    transition: color .15s, background .15s, border-color .15s, transform .12s;
  }
  #sec-orcamento .lte-orc-nav .nav-link.fin-sub:hover {
    color: var(--txt); border-color: rgba(0,180,255,.28); background: rgba(0,180,255,.06);
  }
  #sec-orcamento .lte-orc-nav .nav-link.fin-sub.active {
    color: #fff; border-color: rgba(0,180,255,.45);
    background: linear-gradient(135deg, rgba(0,95,163,.55), rgba(0,180,255,.22));
    box-shadow: 0 2px 10px rgba(0,180,255,.18);
  }
  #sec-orcamento .lte-orc-nav .nav-link .bi { font-size: .9rem; opacity: .9; }
  #sec-orcamento .lte-orc-nav .nav-link.active .bi { opacity: 1; }

  /* Sub-nav (catálogo, composição) */
  #sec-orcamento .lte-orc-subnav .nav-link.fin-sub {
    padding: .38rem .75rem; font-size: .74rem; font-weight: 600;
    color: var(--txt2); background: rgba(255,255,255,.03);
    border: 1px solid var(--rim); border-radius: 8px;
  }
  #sec-orcamento .lte-orc-subnav .nav-link.fin-sub.active {
    color: var(--txt); background: rgba(0,180,255,.1); border-color: rgba(0,180,255,.32);
  }

  /* Toolbar e filtros */
  #sec-orcamento .lte-toolbar { margin-bottom: .85rem !important; }
  #sec-orcamento .lte-toolbar__row { align-items: center; }
  #sec-orcamento .input-group-text {
    background: var(--orc-input); border-color: var(--orc-input-border); color: var(--txt2);
  }
  #sec-orcamento input[type="month"],
  #sec-orcamento input[type="text"],
  #sec-orcamento input[type="email"],
  #sec-orcamento input[type="tel"],
  #sec-orcamento input[type="number"],
  #sec-orcamento textarea,
  #sec-orcamento .orc-field-input {
    background-color: var(--orc-input) !important;
    border-color: var(--orc-input-border) !important;
    color: var(--txt) !important;
  }
  #sec-orcamento select,
  #sec-orcamento .orc-field-select {
    background-color: var(--orc-input) !important;
    border-color: var(--orc-input-border) !important;
    color: var(--txt) !important;
  }
  #sec-orcamento .form-select:focus,
  #sec-orcamento .form-control:focus {
    border-color: var(--cyan) !important;
    box-shadow: 0 0 0 .2rem rgba(0,180,255,.12) !important;
  }
  #sec-orcamento .lte-orc-form .form-label {
    font-size: .68rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .05em; color: var(--txt3); margin-bottom: .35rem;
  }
  #sec-orcamento .lte-orc-block {
    padding: 1rem 1.1rem;
    background: rgba(0,0,0,.18);
    border: 1px solid var(--rim);
    border-radius: 10px;
  }

  /* Tabelas geradas pelo JS */
  #sec-orcamento .lte-table-wrap table,
  #sec-orcamento .lte-panel__body table {
    width: 100%; border-collapse: collapse; font-size: .8rem;
  }
  #sec-orcamento .lte-table-wrap thead tr,
  #sec-orcamento .lte-panel__body thead tr {
    color: var(--txt3);
    border-bottom: 2px solid rgba(255,255,255,.1);
    font-size: .68rem; text-transform: uppercase; letter-spacing: .04em;
  }
  #sec-orcamento .lte-table-wrap th,
  #sec-orcamento .lte-panel__body th { padding: .55rem .65rem; font-weight: 700; }
  #sec-orcamento .lte-table-wrap td,
  #sec-orcamento .lte-panel__body td { padding: .5rem .65rem; vertical-align: middle; }
  #sec-orcamento .lte-table-wrap tbody tr,
  #sec-orcamento .lte-panel__body tbody tr {
    border-bottom: 1px solid rgba(255,255,255,.05);
    transition: background .12s;
  }
  #sec-orcamento .lte-table-wrap tbody tr:hover,
  #sec-orcamento .lte-panel__body tbody tr:hover { background: rgba(0,180,255,.04); }
  #sec-orcamento .lte-table-wrap .btn,
  #sec-orcamento .lte-panel__body .btn {
    background: rgba(255,255,255,.06); border: 1px solid var(--rim);
    color: var(--txt2); border-radius: 7px;
  }
  #sec-orcamento .lte-table-wrap .btn:hover,
  #sec-orcamento .lte-panel__body .btn:hover {
    background: rgba(0,180,255,.12); border-color: rgba(0,180,255,.3); color: var(--txt);
  }

  /* Empty / loading */
  #sec-orcamento .empty {
    padding: 2.5rem 1rem; text-align: center;
    color: var(--txt3); font-size: .82rem;
  }
  #sec-orcamento .empty .spinner,
  #sec-orcamento .empty .spinner-border { opacity: .7; }

  /* KPIs do dashboard */
  #sec-orcamento .lte-kpi { min-height: 88px; }
  #sec-orcamento #orcPane-dashboard > .row.g-3.mb-3 { margin-bottom: 1.25rem !important; }

  /* Ranking de kits (barras injetadas pelo JS) */
  #sec-orcamento #orcDashRankingKits .empty { padding: 1.5rem; }

  /* WhatsApp Inbox — piloto AdminLTE (fundos sólidos para legibilidade) */
  #sec-whatsapp {
    --wa-bg: var(--card-solid);
    --wa-bg2: var(--card2-solid);
    --wa-input: #152a45;
    --wa-input-border: #234a6e;
    --wa-surface: #0a1628;
  }
  #sec-whatsapp .lte-wa-body {
    display: flex; flex-direction: column; min-height: 0;
    height: calc(100dvh - 10rem); max-height: calc(100dvh - 10rem);
    background: var(--wa-surface);
    border-radius: 12px;
    padding: .5rem;
  }
  #sec-whatsapp #tab-whatsapp {
    display: flex !important; flex-direction: column; flex: 1; min-height: 0;
    overflow: hidden; height: 100%; gap: .55rem;
  }

  /* Barra de stats compacta */
  #sec-whatsapp .lte-wa-stats-bar {
    display: flex; align-items: stretch; gap: .5rem; flex-wrap: wrap;
    padding: .55rem .75rem; border-radius: 10px;
    background: var(--wa-bg2); border: 1px solid var(--rim);
  }
  #sec-whatsapp .lte-wa-stat {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    min-width: 4.5rem; padding: .25rem .65rem; border-radius: 8px;
    background: var(--wa-bg); border: 1px solid var(--rim);
  }
  #sec-whatsapp .lte-wa-stat__val { font-size: 1rem; font-weight: 800; line-height: 1.1; color: var(--txt); }
  #sec-whatsapp .lte-wa-stat__lbl { font-size: .62rem; color: var(--txt2); text-transform: uppercase; letter-spacing: .03em; margin-top: .1rem; }
  #sec-whatsapp .lte-wa-stat--danger .lte-wa-stat__val { color: #ff8ca0; }
  #sec-whatsapp .lte-wa-stat--warn .lte-wa-stat__val { color: #ffe8a6; }
  #sec-whatsapp .lte-wa-stat--info .lte-wa-stat__val { color: var(--cyan); }
  #sec-whatsapp .lte-wa-stat--muted { background: transparent; border: none; justify-content: center; }
  #sec-whatsapp .lte-wa-stat--muted .lte-wa-stat__lbl { text-transform: none; letter-spacing: 0; font-size: .68rem; color: var(--txt2); }

  #sec-whatsapp #tab-whatsapp .wa-inbox-grid { flex: 1; min-height: 0; overflow: hidden; gap: .65rem; }
  #sec-whatsapp .lte-wa-inbox-grid {
    display: grid; grid-template-columns: minmax(220px, 260px) minmax(0, 1fr) minmax(220px, 270px);
    height: 100%; min-height: 0;
  }
  #sec-whatsapp .lte-wa-panel--sidebar,
  #sec-whatsapp .lte-wa-panel--thread,
  #sec-whatsapp .lte-wa-panel--client {
    display: flex; flex-direction: column; min-height: 0; height: 100%; position: relative;
  }
  #sec-whatsapp .lte-wa-panel--sidebar .lte-wa-thread-list,
  #sec-whatsapp .lte-wa-panel--client .lte-wa-client-body { flex: 1; min-height: 0; overflow-y: auto; }

  /* Etiquetas de coluna */
  #sec-whatsapp .lte-wa-col-tag {
    position: absolute; top: 0; left: 0; right: 0; z-index: 2;
    padding: .35rem .75rem; font-size: .62rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
    color: var(--txt2); background: var(--wa-bg2); border-bottom: 1px solid var(--rim);
    display: flex; align-items: center; gap: .4rem;
  }
  #sec-whatsapp .lte-wa-col-tag__n {
    width: 18px; height: 18px; border-radius: 5px; display: inline-flex; align-items: center; justify-content: center;
    background: var(--wa-bg); border: 1px solid var(--rim); font-size: .58rem; color: var(--txt);
  }
  #sec-whatsapp .lte-wa-col-tag--focus { color: #7dffb0; background: #0f2a22; border-bottom-color: rgba(37,211,102,.35); }
  #sec-whatsapp .lte-wa-col-tag--focus .lte-wa-col-tag__n { background: #1a4032; border-color: rgba(37,211,102,.45); color: #7dffb0; }
  #sec-whatsapp .lte-wa-panel__hdr--compact { padding-top: 2rem !important; }

  /* Painéis — fundo sólido */
  #sec-whatsapp .lte-wa-panel {
    background: var(--wa-bg) !important;
    border: 1px solid var(--rim) !important; border-radius: 14px !important;
    box-shadow: 0 4px 20px rgba(0,0,0,.35); overflow: hidden;
  }
  #sec-whatsapp .lte-wa-panel--sidebar,
  #sec-whatsapp .lte-wa-panel--client {
    background: var(--wa-bg2) !important;
    border-color: var(--rim) !important;
    box-shadow: 0 4px 16px rgba(0,0,0,.3);
  }
  #sec-whatsapp .lte-wa-panel--focus {
    background: var(--wa-bg) !important;
    border-color: rgba(37,211,102,.45) !important;
    box-shadow: 0 0 0 1px rgba(37,211,102,.2), 0 8px 28px rgba(0,0,0,.4);
  }
  #sec-whatsapp .lte-wa-panel__hdr {
    padding: .75rem 1rem; border-bottom: 1px solid var(--rim);
    background: var(--wa-bg2);
  }
  #sec-whatsapp .lte-wa-panel__hdr--row {
    display: flex; align-items: center; justify-content: space-between; gap: .5rem;
  }
  #sec-whatsapp .lte-wa-panel__title {
    display: flex; align-items: center; gap: .5rem;
    font-size: .82rem; font-weight: 700; color: var(--txt);
  }
  #sec-whatsapp .lte-wa-panel__icon {
    width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
    background: #1a4032; border: 1px solid rgba(37,211,102,.35); color: #25d366; font-size: .95rem;
  }

  /* Inputs — sólidos em toda a seção */
  #sec-whatsapp .form-control,
  #sec-whatsapp .lte-wa-compose-input {
    background: var(--wa-input) !important;
    border-color: var(--wa-input-border) !important;
    color: var(--txt) !important;
  }
  #sec-whatsapp .form-select,
  #sec-whatsapp .wa-quick-select {
    background-color: var(--wa-input) !important;
    border-color: var(--wa-input-border) !important;
    color: var(--txt) !important;
  }
  #sec-whatsapp .form-control::placeholder { color: var(--txt3); opacity: 1; }
  #sec-whatsapp .form-control:focus,
  #sec-whatsapp .lte-wa-compose-input:focus {
    background: #1a3352 !important;
    border-color: rgba(37,211,102,.5) !important;
    box-shadow: 0 0 0 .2rem rgba(37,211,102,.15) !important;
    color: var(--txt) !important;
  }
  #sec-whatsapp .form-select:focus {
    background-color: #1a3352 !important;
    border-color: rgba(37,211,102,.5) !important;
    box-shadow: 0 0 0 .2rem rgba(37,211,102,.15) !important;
    color: var(--txt) !important;
  }
  #sec-whatsapp .input-group-text {
    background: #1a3352 !important; border-color: var(--wa-input-border) !important; color: #25d366;
  }

  /* Sidebar header */
  #sec-whatsapp .wa-head-sub { font-size: .72rem; color: var(--txt); margin-top: .2rem; font-weight: 600; }
  #sec-whatsapp .wa-refresh-info { font-size: .62rem; color: var(--txt2); margin-top: .15rem; }
  @media (min-width: 768px) {
    #sec-whatsapp .wa-refresh-info { display: none; }
  }

  /* Botão Regras no header */
  #sec-whatsapp .lte-wa-rules-btn { display: inline-flex; align-items: center; gap: .35rem; }
  #sec-whatsapp .lte-wa-rules-btn-badge,
  #sec-whatsapp #waRulesHorarioBadge {
    font-size: .62rem !important; font-weight: 700 !important;
    padding: .15rem .45rem !important; border-radius: 999px !important;
    margin-left: .15rem !important; vertical-align: middle;
  }
  #sec-whatsapp .wa-rules-badge--open {
    color: #7dffb0 !important; border-color: rgba(37,211,102,.55) !important; background: #1a4032 !important;
  }
  #sec-whatsapp .wa-rules-badge--closed {
    color: #ffe8a6 !important; border-color: rgba(247,201,72,.55) !important; background: #3d3018 !important;
  }

  /* Modal regras automáticas */
  #modalWaRules .lte-wa-rules-modal { padding-top: .25rem; }
  #modalWaRules .wa-rules-inner { padding: 0; max-height: none; overflow: visible; }
  #modalWaRules .wa-rules-field label { font-size: .66rem; text-transform: uppercase; letter-spacing: .04em; color: var(--txt2); }
  #modalWaRules .wa-rules-check { font-size: .76rem; color: var(--txt); }
  #modalWaRules .wa-rules-help { font-size: .68rem; color: var(--txt2); }
  #modalWaRules .wa-rules-textarea { min-height: 56px; resize: vertical; }
  #modalWaRules .form-control {
    background: var(--wa-input, #152a45) !important;
    border-color: var(--wa-input-border, #234a6e) !important;
    color: var(--txt) !important;
  }
  #modalWaRules .form-select {
    background-color: var(--wa-input, #152a45) !important;
    border-color: var(--wa-input-border, #234a6e) !important;
    color: var(--txt) !important;
  }
  #modalWaRules .lte-wa-rules-modal-badge {
    font-size: .68rem !important; font-weight: 700 !important;
    padding: .28rem .65rem !important; border-radius: 999px !important;
  }
  #modalWaRules .wa-rules-badge--open {
    color: #7dffb0 !important; border-color: rgba(37,211,102,.55) !important; background: #1a4032 !important;
  }
  #modalWaRules .wa-rules-badge--closed {
    color: #ffe8a6 !important; border-color: rgba(247,201,72,.55) !important; background: #3d3018 !important;
  }
  /* Filtros sidebar */
  #sec-whatsapp .lte-wa-filters {
    padding: .65rem .85rem; gap: .5rem;
    background: var(--wa-bg2); border-bottom: 1px solid var(--rim);
    display: flex; flex-direction: column;
  }
  #sec-whatsapp .lte-wa-unread-toggle {
    margin-top: .15rem; padding: .45rem .65rem;
    background: var(--wa-bg); border: 1px solid var(--rim); border-radius: 10px;
  }
  #sec-whatsapp .lte-wa-unread-toggle .form-check {
    display: flex; align-items: center; justify-content: space-between;
    flex-direction: row-reverse; gap: .65rem; min-height: 1.5rem;
  }
  #sec-whatsapp .lte-wa-unread-toggle .form-check-label {
    font-size: .78rem; font-weight: 600; color: var(--txt);
    white-space: nowrap; cursor: pointer; margin: 0; flex: 1;
  }
  #sec-whatsapp .lte-wa-unread-toggle .form-check-input {
    width: 2.4em; height: 1.25em; margin: 0; flex-shrink: 0; cursor: pointer;
    background-color: #234a6e; border-color: #3a6288;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23d0e4f7'/%3e%3c/svg%3e");
  }
  #sec-whatsapp .lte-wa-unread-toggle .form-check-input:checked {
    background-color: #128c7e; border-color: #25d366;
  }
  #sec-whatsapp .lte-wa-unread-toggle .form-check-input:focus {
    box-shadow: 0 0 0 .2rem rgba(37,211,102,.2); border-color: #25d366;
  }

  /* Thread list */
  #sec-whatsapp .lte-wa-thread-list { padding: .35rem .45rem .55rem; background: var(--wa-bg2); }
  #sec-whatsapp .lte-wa-thread__top,
  #sec-whatsapp .lte-wa-thread__foot { display: flex; align-items: center; gap: .4rem; }
  #sec-whatsapp .lte-wa-thread__foot { margin-top: .25rem; flex-wrap: wrap; }
  #sec-whatsapp .lte-wa-thread__foot .ms-auto { margin-left: auto !important; }
  #sec-whatsapp .wa-thread-item,
  #sec-whatsapp .lte-wa-thread {
    border-radius: 10px; margin-bottom: .25rem; padding: .55rem .65rem;
    border: 1px solid transparent; cursor: pointer;
    transition: background .15s, border-color .15s;
    background: var(--wa-bg);
  }
  #sec-whatsapp .wa-thread-item:hover,
  #sec-whatsapp .lte-wa-thread:hover { background: #152a45; border-color: var(--rim); }
  #sec-whatsapp .wa-thread-item.active,
  #sec-whatsapp .lte-wa-thread.active {
    background: #0f2a22; border-color: rgba(37,211,102,.45);
    box-shadow: inset 3px 0 0 #25d366;
  }
  #sec-whatsapp .wa-thread-name { font-size: .78rem; font-weight: 700; color: var(--txt); flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  #sec-whatsapp .wa-thread-preview { font-size: .72rem; color: var(--txt2); line-height: 1.35; margin-top: .2rem;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  #sec-whatsapp .wa-thread-time { font-size: .64rem; flex-shrink: 0; color: var(--txt2); }
  #sec-whatsapp .wa-thread-ctx { font-size: .6rem; color: var(--txt2); margin-top: .2rem; }
  #sec-whatsapp .wa-pill { font-size: .58rem; font-weight: 600; }
  #sec-whatsapp .wa-unread { background: linear-gradient(135deg, #e63956, #ff4f6d); box-shadow: 0 2px 8px rgba(255,79,109,.35); color: #fff; }

  /* Cabeçalho da conversa */
  #sec-whatsapp .lte-wa-thread-head {
    padding: 2rem 1rem .75rem; border-bottom: 1px solid var(--rim);
    background: var(--wa-bg2);
    display: flex; flex-direction: column; gap: .65rem; flex-shrink: 0;
  }
  #sec-whatsapp .lte-wa-thread-head__contact { display: flex; align-items: center; gap: .65rem; min-width: 0; }
  #sec-whatsapp .lte-wa-thread-head__identity { min-width: 0; }
  #sec-whatsapp .lte-wa-avatar {
    width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    border: 1px solid rgba(37,211,102,.35); font-size: 1rem;
    background: #1a4032; color: #25d366;
  }
  #sec-whatsapp .wa-contact-name { font-size: .9rem; font-weight: 700; line-height: 1.2; color: var(--txt); }
  #sec-whatsapp .wa-contact-meta { font-size: .72rem; color: var(--txt2); margin-top: .12rem; }
  #sec-whatsapp .lte-wa-conv-fields {
    display: grid; grid-template-columns: minmax(110px, 1fr) minmax(110px, 1fr) minmax(0, 1.4fr);
    gap: .5rem; align-items: end;
  }
  #sec-whatsapp .lte-wa-field label {
    display: block; font-size: .62rem; text-transform: uppercase; letter-spacing: .04em;
    color: var(--txt2); margin-bottom: .2rem;
  }
  #sec-whatsapp .lte-wa-field--grow { min-width: 0; }
  #sec-whatsapp .lte-wa-conv-fields .form-select,
  #sec-whatsapp .lte-wa-conv-fields .form-control { font-size: .74rem; }

  /* Mensagens */
  #sec-whatsapp .lte-wa-messages {
    display: flex; flex-direction: column; gap: .45rem; flex: 1; min-height: 0; overflow-y: auto;
    background: var(--wa-surface);
    padding: .85rem 1rem;
  }
  #sec-whatsapp .wa-msg {
    border-radius: 12px; padding: .55rem .75rem; max-width: 78%;
    box-shadow: 0 2px 6px rgba(0,0,0,.25);
    color: var(--txt); font-size: .78rem; line-height: 1.45;
  }
  #sec-whatsapp .wa-msg { align-self: flex-start; }
  #sec-whatsapp .wa-msg.out { align-self: flex-end; }
  #sec-whatsapp .wa-msg.in {
    background: #1a3050; border: 1px solid var(--rim); border-bottom-left-radius: 4px;
  }
  #sec-whatsapp .wa-msg.out {
    background: linear-gradient(135deg, #0d5c4a, #128c7e);
    border: 1px solid rgba(37,211,102,.45); border-bottom-right-radius: 4px;
  }
  #sec-whatsapp .wa-msg-meta { font-size: .62rem; color: var(--txt2); opacity: 1; }
  #sec-whatsapp .wa-msg-text { color: var(--txt); }

  /* Composer */
  #sec-whatsapp .lte-wa-compose {
    padding: .75rem 1rem; border-top: 1px solid var(--rim);
    background: var(--wa-bg2);
  }
  #sec-whatsapp .lte-wa-compose__label {
    font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
    color: var(--txt2); margin-bottom: .45rem;
  }
  #sec-whatsapp .lte-wa-compose__tools { display: flex; gap: .4rem; margin-bottom: .45rem; flex-wrap: wrap; }
  #sec-whatsapp .lte-wa-compose__tools .wa-quick-select { flex: 1; min-width: 160px; max-width: 100%; }
  #sec-whatsapp .lte-wa-compose__row { display: flex; gap: .45rem; align-items: stretch; }
  #sec-whatsapp .lte-wa-compose__row .lte-wa-compose-input { flex: 1; min-width: 0; font-size: .82rem; resize: none; min-height: 52px; }
  #sec-whatsapp .lte-wa-send {
    width: 44px; flex-shrink: 0; padding: 0; display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #128c7e, #25d366); border: none; border-radius: 10px; color: #fff;
  }
  #sec-whatsapp .lte-wa-send:hover:not(:disabled) { filter: brightness(1.08); }
  #sec-whatsapp .lte-wa-compose-actions { margin-top: .35rem; }
  #sec-whatsapp .lte-wa-compose-media { display: flex; align-items: center; gap: .4rem; margin-bottom: .35rem; }
  #sec-whatsapp .wa-compose-hint { font-size: .7rem; color: var(--txt2); }

  /* Painel cliente */
  #sec-whatsapp .lte-wa-client-body { padding: .75rem .85rem; background: var(--wa-bg2); }
  #sec-whatsapp .lte-wa-client-badge {
    font-size: .62rem; padding: .2rem .5rem; border-radius: 999px;
    border: 1px solid var(--rim); color: var(--txt2); font-weight: 600; background: var(--wa-bg);
  }
  #sec-whatsapp .lte-wa-client-badge.ok { border-color: rgba(37,211,102,.5); color: #7dffb0; background: #1a4032; }
  #sec-whatsapp .lte-wa-client-section { margin-bottom: .65rem; }
  #sec-whatsapp .lte-wa-client-section__title {
    font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--txt2);
    margin-bottom: .4rem;
  }
  #sec-whatsapp .lte-wa-client-details { border: none; }
  #sec-whatsapp .lte-wa-client-details__sum {
    cursor: pointer; list-style: none; margin-bottom: .35rem; user-select: none; color: var(--txt);
  }
  #sec-whatsapp .lte-wa-client-details__sum::-webkit-details-marker { display: none; }
  #sec-whatsapp .lte-wa-client-details[open] .lte-wa-client-details__sum { margin-bottom: .45rem; }
  #sec-whatsapp .lte-wa-client-form label { font-size: .66rem; text-transform: uppercase; letter-spacing: .04em; color: var(--txt2); margin-top: .35rem; }
  #sec-whatsapp .lte-wa-client-form .req { color: #25d366; }
  #sec-whatsapp .lte-wa-link-row { display: flex; gap: .4rem; margin-bottom: .65rem; }
  #sec-whatsapp .lte-wa-ctx-block { padding: .65rem; border-radius: 10px; background: var(--wa-bg); border: 1px solid var(--rim); margin-bottom: .65rem; }
  #sec-whatsapp .lte-wa-client-actions { margin-top: .75rem; padding-top: .65rem; border-top: 1px solid var(--rim); }
  #sec-whatsapp .form-text { color: var(--txt2) !important; }

  /* Empty states */
  #sec-whatsapp .lte-wa-empty { text-align: center; padding: 2rem 1rem; color: var(--txt2); }
  #sec-whatsapp .lte-wa-empty--center { margin: auto; }
  #sec-whatsapp .lte-wa-empty--compact { padding: 1.25rem .5rem; }
  #sec-whatsapp .lte-wa-empty__icon {
    width: 52px; height: 52px; margin: 0 auto .75rem; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    background: var(--wa-bg); border: 1px solid var(--rim); color: var(--cyan); font-size: 1.35rem;
  }
  #sec-whatsapp .lte-wa-empty__icon--wa { background: #1a4032; border-color: rgba(37,211,102,.35); color: #25d366; }
  #sec-whatsapp .lte-wa-empty__title { font-size: .84rem; font-weight: 700; color: var(--txt); margin-bottom: .35rem; }
  #sec-whatsapp .lte-wa-empty__hint { font-size: .74rem; line-height: 1.45; max-width: 280px; margin: 0 auto; color: var(--txt2); }
  #sec-whatsapp .lte-wa-empty__hint strong { color: var(--txt); }

  /* Anula .panel legado (rgba + blur) dentro do inbox */
  #sec-whatsapp .panel {
    background: var(--wa-bg) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    border-color: var(--rim) !important;
    margin-bottom: 0 !important;
  }
  #sec-whatsapp .lte-wa-panel--sidebar.panel,
  #sec-whatsapp .lte-wa-panel--client.panel {
    background: var(--wa-bg2) !important;
  }
  /* admin-panel.css — inputs legados dentro do inbox */
  #sec-whatsapp .wa-filters input,
  #sec-whatsapp .wa-head-actions input,
  #sec-whatsapp .wa-compose textarea,
  #sec-whatsapp .wa-client input {
    background: var(--wa-input) !important;
    border-color: var(--wa-input-border) !important;
    color: var(--txt) !important;
  }
  #sec-whatsapp .wa-filters select,
  #sec-whatsapp .wa-head-actions select,
  #sec-whatsapp .wa-client select {
    background-color: var(--wa-input) !important;
    border-color: var(--wa-input-border) !important;
    color: var(--txt) !important;
  }

  @media (max-width: 980px) {
    #sec-whatsapp .lte-wa-body { height: auto; max-height: none; }
    #sec-whatsapp .lte-wa-inbox-grid { grid-template-columns: 1fr !important; height: auto; }
    #sec-whatsapp .lte-wa-panel--sidebar { max-height: 38vh; }
    #sec-whatsapp .lte-wa-messages { min-height: 200px; max-height: 40vh; }
    #sec-whatsapp .lte-wa-conv-fields { grid-template-columns: 1fr 1fr; }
    #sec-whatsapp .lte-wa-field--grow { grid-column: 1 / -1; }
  }

  /* admin-panel.css redefine .modal como uma caixa de 640px — restaurar o overlay do Bootstrap */
  .lte-modal.modal {
    position: fixed; inset: 0; width: 100%; height: 100%;
    max-width: none; max-height: none; padding: 0;
    background: transparent; backdrop-filter: none; border: 0; border-radius: 0;
    overflow-x: hidden; overflow-y: auto;
  }
  .lte-modal.modal::before { content: none !important; display: none; height: 0; margin: 0; background: none; }
  .lte-modal .modal-content { background: var(--card-solid); border: 1px solid var(--rim); color: var(--txt); padding: 0; border-radius: 14px; box-shadow: 0 24px 60px rgba(0,0,0,.55); overflow: hidden; }
  .lte-modal .modal-header { margin: 0; padding: 1rem 1.25rem; border-bottom: 1px solid var(--rim); background: linear-gradient(135deg, rgba(0,95,163,.32), rgba(0,180,255,.08)); align-items: center; }
  .lte-modal .modal-body { padding: 1.25rem; }
  .lte-modal .modal-footer { margin: 0; padding: .85rem 1.25rem; border-top: 1px solid var(--rim); }
  .lte-modal .form-text { color: var(--txt3); }

  /* ── Acabamento dos modais (AdminLTE/Bootstrap polido) ── */
  .lte-modal-icon { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #005fa3, var(--cyan)); color: #fff; font-size: 1.1rem; flex: 0 0 38px; flex-shrink: 0; box-shadow: 0 4px 14px rgba(0,180,255,.35); }
  /* admin-panel.css aplica flex:1 em .modal-header span:first-child — não esticar o ícone */
  .lte-modal .modal-header .lte-modal-icon {
    flex: 0 0 38px !important; width: 38px !important; min-width: 38px !important; max-width: 38px !important;
    overflow: visible !important; white-space: normal !important; text-overflow: clip !important;
    font-size: 1.1rem !important; font-weight: normal !important; color: #fff !important;
  }
  .lte-modal .modal-title { font-weight: 700; color: var(--txt); }
  .lte-modal .lte-sec { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--cyan); margin: 1.1rem 0 .5rem; display: flex; align-items: center; gap: .5rem; }
  .lte-modal .lte-sec:first-of-type { margin-top: 0; }
  .lte-modal .lte-sec::after { content: ''; flex: 1; height: 1px; background: linear-gradient(90deg, var(--rim), transparent); }
  .lte-modal .lte-sec .bi { font-size: .85rem; }
  .lte-modal .form-label { color: var(--txt2); font-size: .76rem; font-weight: 600; margin-bottom: .25rem; }
  .lte-modal .input-group-text { background: rgba(0,180,255,.08); border: 1px solid var(--rim); border-right: 0; color: var(--cyan); }
  .lte-modal .form-control { background: rgba(255,255,255,.04); border: 1px solid var(--rim); color: var(--txt); }
  .lte-modal .form-select { background-color: rgba(255,255,255,.04); border: 1px solid var(--rim); color: var(--txt); }
  .lte-modal .input-group .form-control, .lte-modal .input-group .form-select { border-left: 0; }
  .lte-modal .form-control::placeholder { color: var(--txt3); }
  .lte-modal .form-control:focus { background: rgba(255,255,255,.06); border-color: var(--cyan); box-shadow: 0 0 0 .2rem rgba(0,180,255,.15); }
  .lte-modal .form-select:focus { background-color: rgba(255,255,255,.06); border-color: var(--cyan); box-shadow: 0 0 0 .2rem rgba(0,180,255,.15); }
  .lte-modal .input-group:focus-within .input-group-text { border-color: var(--cyan); color: var(--cyan); }
  .lte-modal .form-control:disabled { opacity: .55; cursor: not-allowed; }
  /* Chips de seleção (permissões etc.) */
  .lte-modal .lte-perms { display: flex; flex-wrap: wrap; gap: .6rem; }
  .lte-modal .lte-perm { display: flex; align-items: center; margin: 0; padding: .55rem .9rem; border: 1px solid var(--rim); border-radius: 10px; background: rgba(255,255,255,.025); cursor: pointer; transition: border-color .15s, background .15s; }
  .lte-modal .lte-perm:hover { border-color: rgba(0,180,255,.4); background: rgba(0,180,255,.05); }
  .lte-modal .lte-perm:has(.form-check-input:checked) { border-color: var(--cyan); background: rgba(0,180,255,.1); }
  .lte-modal .lte-perm .form-check-label { color: var(--txt); font-weight: 600; cursor: pointer; }
  .lte-modal .form-check-input:checked { background-color: var(--cyan); border-color: var(--cyan); }
  .lte-modal .form-check-input:focus { box-shadow: 0 0 0 .2rem rgba(0,180,255,.2); border-color: var(--cyan); }

  /* Modais — formulários Bootstrap nativos + calibração config */
  .lte-modal .modal-body .form-label { font-size: .72rem; color: var(--txt3); margin-bottom: .25rem; }
  .lte-modal .modal-body .form-text { color: var(--txt3); font-size: .72rem; }
  .lte-modal .modal-body .lte-form-section-title {
    font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em;
    color: var(--cyan); margin: 0 0 .55rem;
  }
  #modalConfig .lte-cfg-nav .nav-link.cfg-tab-btn {
    border: 1px solid var(--rim); background: rgba(255,255,255,.03); color: var(--txt2);
    border-radius: 8px; padding: .35rem .65rem; font-size: .74rem;
  }
  #modalConfig .lte-cfg-nav .nav-link.cfg-tab-btn:hover { color: var(--txt); border-color: rgba(0,180,255,.28); background: rgba(0,180,255,.06); }
  #modalConfig .lte-cfg-nav .nav-link.cfg-tab-btn.active {
    background: rgba(0,180,255,.12); border-color: rgba(0,180,255,.35); color: var(--txt);
  }
  #modalConfig .config-card { background: rgba(0,0,0,.15); border: 1px solid var(--rim); border-radius: 12px; padding: 1rem; }
  #modalConfig .config-row {
    display: flex; justify-content: space-between; align-items: center; gap: .75rem;
    padding: .4rem 0; border-bottom: 1px solid rgba(255,255,255,.05);
  }
  #modalConfig .config-row .lbl { font-size: .74rem; color: var(--txt3); }
  #modalConfig .config-row .form-control { width: 90px; text-align: right; }
  .lte-restore-list { max-height: 360px; overflow-y: auto; display: flex; flex-direction: column; gap: .4rem; }
  .lte-modal .orc-field-select,
  .lte-modal select.orc-field-select { padding-right: 2rem !important; }
  .lte-modal .orc-itens-panel {
    background: rgba(0,0,0,.12); border: 1px solid var(--rim); border-radius: 10px; padding: .85rem;
  }
  .lte-modal .orc-itens-panel__title {
    font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
    color: var(--txt3); margin-bottom: .65rem;
  }

  /* Thread de conversa (Chamados) */
  .lte-chat { display: flex; flex-direction: column; gap: .55rem; max-height: 340px; overflow-y: auto; padding: .25rem; }
  .lte-chat__msg { padding: .55rem .75rem; border-radius: 10px; max-width: 85%; border: 1px solid var(--rim); background: rgba(255,255,255,.03); align-self: flex-start; }
  .lte-chat__msg.is-admin { align-self: flex-end; background: rgba(0,180,255,.1); border-color: rgba(0,180,255,.3); }
  .lte-chat__head { font-size: .66rem; color: var(--txt3); margin-bottom: .2rem; display: flex; justify-content: space-between; gap: 1rem; }
  .lte-chat__body { font-size: .84rem; color: var(--txt); white-space: pre-wrap; line-height: 1.45; }

  /* Sistemas / Condomínios */
  .lte-code { font-family: 'JetBrains Mono', monospace; color: var(--cyan); font-size: .74rem; font-weight: 600; background: rgba(0,180,255,.08); border: 1px solid rgba(0,180,255,.15); border-radius: 5px; padding: .15rem .4rem; }
  .lte-sis-ic { width: 30px; height: 30px; border-radius: 7px; background: linear-gradient(135deg,#0d2844,#1a5cad); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid rgba(0,180,255,.2); color: #cfeaff; }
  .lte-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; }
  .lte-dot--on  { background: #00d97e; box-shadow: 0 0 0 3px rgba(0,217,126,.18); }
  .lte-dot--off { background: #5b6b7d; box-shadow: 0 0 0 3px rgba(91,107,125,.14); }
  .lte-grp > td { background: rgba(0,180,255,.05) !important; cursor: pointer; user-select: none; border-top: 1px solid rgba(0,180,255,.12); }
  .lte-grp__nome { font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--txt2); }
  .lte-grp__chev { font-size: .7rem; color: var(--txt3); transition: transform .2s; }

  /* Abas dentro do modal (vence o .tab-content{display:none} global) */
  .lte-modal .tab-content { display: block !important; }
  .lte-modal .tab-pane:not(.show) { display: none !important; }
  .lte-modal .tab-pane.show.active { display: block !important; }
  .lte-tabs { border-bottom: 1px solid var(--rim); gap: .15rem; }
  .lte-tabs .nav-link { color: var(--txt2); border: none; border-bottom: 2px solid transparent; border-radius: 0; padding: .45rem .85rem; font-size: .82rem; background: transparent; }
  .lte-tabs .nav-link:hover { color: var(--txt); border-bottom-color: rgba(0,180,255,.3); }
  .lte-tabs .nav-link.active { color: var(--cyan); background: transparent; border-bottom-color: var(--cyan); }

  /* ── Design system global (piloto AdminLTE) ── */
  .app-main .app-content-header .small { color: var(--txt3); line-height: 1.4; }
  .app-main .lte-section-badge { font-size: .78rem; font-weight: 600; }

  /* Painel de dados (listagens, info cards) */
  .app-main .lte-panel { background: var(--card-solid); border: 1px solid var(--rim); border-radius: 14px; overflow: hidden; margin-bottom: 0; }
  .app-main .lte-panel > .lte-panel__hdr { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: .85rem 1.15rem; background: rgba(255,255,255,.02); border-bottom: 1px solid var(--rim); }
  .app-main .lte-panel__icon { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: linear-gradient(135deg, rgba(0,95,163,.45), rgba(0,180,255,.18)); border: 1px solid rgba(0,180,255,.2); box-shadow: 0 4px 12px rgba(0,0,0,.25); color: #fff; font-size: 1rem; }
  .app-main .lte-panel__title { font-weight: 700; font-size: .92rem; color: var(--txt); line-height: 1.2; }
  .app-main .lte-panel__sub { font-size: .72rem; color: var(--txt3); margin-top: .2rem; line-height: 1.35; }
  .app-main .lte-panel__actions { margin-left: auto; display: flex; flex-wrap: wrap; gap: .45rem; align-items: center; }
  .app-main .lte-panel__body { padding: 0; }
  .app-main .lte-panel__body--pad { padding: 1.15rem; }
  .app-main .lte-panel .list-group-item { border-color: var(--rim); color: var(--txt2); }
  .app-main .lte-sec { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--cyan); margin: 0 0 .5rem; display: flex; align-items: center; gap: .5rem; }
  .app-main .lte-sec .bi { font-size: .85rem; }

  /* Shell com abas padronizadas (Manutenção, Histórico, …) */
  .app-main .lte-manut-shell { background: var(--card-solid); border: 1px solid var(--rim); border-radius: 14px; overflow: hidden; }
  .app-main .lte-manut-shell > .card-header { background: rgba(255,255,255,.02); padding: 0; border-bottom: 1px solid var(--rim); }
  .app-main .lte-manut-tabs { flex-wrap: wrap; padding: .35rem .65rem 0; margin-bottom: 0; border-bottom: 1px solid var(--rim); }
  .app-main .lte-manut-tabs .nav-link { display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap; padding: .55rem .9rem; font-size: .8rem; font-weight: 500; transition: color .15s, border-color .15s; }
  .app-main .lte-manut-tabs .nav-link .bi { font-size: .95rem; opacity: .85; }
  .app-main .lte-manut-tabs .nav-link.active .bi { opacity: 1; }
  .app-main .lte-manut-tabs .nav-link.active { background: rgba(0,180,255,.07); border-radius: 8px 8px 0 0; }
  .app-main .lte-manut-body { padding: 1.15rem 1.25rem 1.25rem; min-height: 320px; }
  .app-main .lte-manut-pane { display: none; }
  .app-main .lte-manut-pane.active { display: block; animation: lteSubPaneIn .24s ease-out; }
  @keyframes lteSubPaneIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
  .app-main .lte-pane-bar { display: flex; flex-wrap: wrap; gap: .75rem 1rem; align-items: flex-end; justify-content: space-between; margin-bottom: 1rem; padding-bottom: .85rem; border-bottom: 1px solid rgba(255,255,255,.06); }
  .app-main .lte-pane-bar--flush { border-bottom: none; padding-bottom: 0; margin-bottom: .85rem; }
  .app-main .lte-pane-title { font-weight: 700; font-size: .92rem; color: var(--txt); display: flex; align-items: center; gap: .55rem; line-height: 1.2; }
  .app-main .lte-pane-title__icon { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: linear-gradient(135deg, rgba(0,95,163,.45), rgba(0,180,255,.18)); border: 1px solid rgba(0,180,255,.2); box-shadow: 0 4px 12px rgba(0,0,0,.25); }
  .app-main .lte-pane-title__icon .bi { color: #fff; font-size: 1rem; }
  .app-main .lte-pane-sub { font-size: .72rem; color: var(--txt3); margin-top: .2rem; line-height: 1.35; }
  .app-main .lte-pane-actions { display: flex; flex-wrap: wrap; gap: .45rem; align-items: center; }
  .app-main .lte-pane-filters { display: flex; flex-wrap: wrap; gap: .45rem; align-items: center; }
  .app-main .lte-manut-table-wrap,
  .app-main .lte-table-wrap { border: 1px solid var(--rim); border-radius: 10px; overflow: hidden; background: rgba(0,0,0,.12); }
  .app-main .lte-manut-block { border: 1px solid var(--rim); border-radius: 10px; overflow: hidden; background: rgba(0,0,0,.08); margin-bottom: 1rem; }
  .app-main .lte-manut-block__hdr { padding: .65rem 1rem; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--txt2); border-bottom: 1px solid var(--rim); background: rgba(255,255,255,.02); }
  .app-main .lte-export-card { background: rgba(0,0,0,.1); border: 1px solid var(--rim); border-radius: 12px; padding: 1.1rem 1.15rem; height: 100%; transition: border-color .15s; }
  .app-main .lte-export-card:hover { border-color: rgba(0,180,255,.28); }
  .app-main .lte-export-card__title { font-weight: 700; font-size: .88rem; margin-bottom: .85rem; display: flex; align-items: center; gap: .45rem; }
  .app-main .lte-export-card__title .bi { color: var(--cyan); }

  /* Toolbar de filtros (gradiente cyan) */
  .app-main .lte-toolbar,
  .app-main .lte-hist-toolbar { background: linear-gradient(135deg, rgba(0,95,163,.14), rgba(0,180,255,.05)); border: 1px solid rgba(0,180,255,.14); border-radius: 14px; padding: 1rem 1.1rem; margin-bottom: 1.1rem; }
  .app-main .lte-toolbar__row,
  .app-main .lte-hist-toolbar__row { display: flex; flex-wrap: wrap; gap: .65rem; align-items: flex-end; justify-content: space-between; }
  .app-main .lte-toolbar__filters,
  .app-main .lte-hist-toolbar__filters { display: flex; flex-wrap: wrap; gap: .45rem; align-items: center; flex: 1; justify-content: flex-end; }
  .app-main .lte-period-seg { display: inline-flex; background: rgba(0,0,0,.22); border: 1px solid var(--rim); border-radius: 10px; padding: 3px; gap: 2px; }
  .app-main .lte-period-seg .btn { border: none !important; border-radius: 7px !important; font-size: .72rem; font-weight: 600; padding: .28rem .65rem; color: var(--txt2); background: transparent; box-shadow: none !important; }
  .app-main .lte-period-seg .btn:hover { color: var(--txt); background: rgba(255,255,255,.06); }
  .app-main .lte-period-seg .btn.active { background: linear-gradient(135deg, #005fa3, var(--cyan)) !important; color: #fff !important; box-shadow: 0 2px 8px rgba(0,180,255,.25) !important; }
  .app-main .lte-hist-status { display: inline-flex; align-items: center; gap: .35rem; margin-top: .65rem; padding: .4rem .75rem; background: rgba(0,0,0,.25); border: 1px solid var(--rim); border-radius: 8px; font-size: .72rem; color: var(--txt2); min-height: 32px; }

  /* KPIs mini (Histórico, alertas) */
  .app-main .lte-hist-kpi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(148px, 1fr)); gap: .6rem; margin-bottom: 1.1rem; }
  .app-main .lte-hist-kpi { --kpi-accent: var(--cyan); background: linear-gradient(135deg, rgba(255,255,255,.03), rgba(0,0,0,.18)); border: 1px solid var(--rim); border-radius: 12px; padding: .72rem .85rem .72rem .95rem; position: relative; overflow: hidden; transition: border-color .15s, transform .15s, box-shadow .15s; }
  .app-main .lte-hist-kpi:hover { border-color: rgba(0,180,255,.32); transform: translateY(-1px); box-shadow: 0 6px 18px rgba(0,0,0,.22); }
  .app-main .lte-hist-kpi::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--kpi-accent); border-radius: 12px 0 0 12px; }
  .app-main .lte-hist-kpi__label { font-size: .6rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--txt3); margin-bottom: .25rem; line-height: 1.25; }
  .app-main .lte-hist-kpi__val { font-size: 1.05rem; font-weight: 800; font-family: 'JetBrains Mono', monospace; line-height: 1.15; }
  .app-main .lte-hist-kpi__sub { font-size: .58rem; color: var(--txt3); margin-top: .2rem; }

  /* Gráficos */
  .app-main .lte-chart-grid { display: grid; grid-template-columns: 1fr; gap: .85rem; }
  @media (min-width: 992px) {
    .app-main .lte-chart-grid--duo { grid-template-columns: repeat(2, 1fr); }
    .app-main .lte-chart-card--wide { grid-column: 1 / -1; }
  }
  .app-main .lte-chart-card { border: 1px solid var(--rim); border-radius: 14px; background: linear-gradient(180deg, rgba(255,255,255,.025) 0%, rgba(0,0,0,.14) 100%); overflow: hidden; margin-bottom: 0; transition: border-color .15s; }
  .app-main .lte-chart-card:hover { border-color: rgba(0,180,255,.22); }
  .app-main .lte-chart-card__hdr { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem; padding: .7rem 1rem; font-weight: 600; font-size: .82rem; background: rgba(255,255,255,.02); border-bottom: 1px solid rgba(255,255,255,.05); }
  .app-main .lte-chart-card__icon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: rgba(0,180,255,.12); border: 1px solid rgba(0,180,255,.2); color: var(--cyan); font-size: .9rem; flex-shrink: 0; }
  .app-main .lte-chart-card__body { padding: .85rem 1rem 1rem; }
  .app-main .lte-chart-wrap { position: relative; height: 240px; }
  .app-main .lte-chart-wrap--sm { height: 185px; }
  .app-main .lte-chart-wrap--xs { height: 170px; }
  .app-main .lte-entrada-chip { background: linear-gradient(135deg, rgba(255,255,255,.03), rgba(0,0,0,.15)); border: 1px solid rgba(255,255,255,.08); border-radius: 10px; padding: .65rem .8rem; height: 100%; transition: border-color .15s; }
  .app-main .lte-entrada-chip:hover { border-color: rgba(0,180,255,.2); }
  .app-main .lte-entrada-chip--fault { border-color: rgba(240,68,90,.4); background: linear-gradient(135deg, rgba(240,68,90,.08), rgba(0,0,0,.15)); }
  .app-main .lte-hist-empty { text-align: center; padding: 3rem 1.5rem; color: var(--txt3); font-size: .88rem; border: 1px dashed rgba(0,180,255,.2); border-radius: 14px; background: linear-gradient(135deg, rgba(0,95,163,.08), rgba(0,0,0,.12)); }
  .app-main .lte-hist-empty__icon { width: 72px; height: 72px; margin: 0 auto 1rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: rgba(0,180,255,.1); border: 1px solid rgba(0,180,255,.18); font-size: 1.75rem; color: var(--cyan); opacity: .85; }
  .app-main .lte-hist-empty__title { font-weight: 700; color: var(--txt2); font-size: .95rem; margin-bottom: .35rem; }
  .app-main .lte-hist-empty__hint { font-size: .78rem; max-width: 360px; margin: 0 auto; line-height: 1.45; }
  .app-main .lte-alert-kpi-row .lte-hist-kpi { min-height: 72px; }
  .app-main #lteHAlertTable tr.table-warning { --bs-table-bg: rgba(255,214,0,.06); }
  .app-main #lteHAlertTable tr.table-warning:hover { --bs-table-hover-bg: rgba(255,214,0,.1); cursor: pointer; }

  .lte-modal .form-label { font-size: .72rem; color: var(--txt3); margin-bottom: .15rem; text-transform: uppercase; letter-spacing: .03em; }

  /* Tooltip de ajuda (?) */
  .lte-help { font-size: .8rem; color: var(--txt3); cursor: help; opacity: .65; }
  .lte-help:hover { color: var(--cyan); opacity: 1; }

  /* Dropdown nativo dos selects no tema escuro */
  .app-main select.form-select option,
  .lte-modal select.form-select option,
  .app-main select option,
  .lte-modal select option {
    background-color: #0e1b2e;
    color: var(--txt);
  }
  .app-main select.form-select option:checked,
  .lte-modal select.form-select option:checked {
    background: linear-gradient(#13355c, #13355c);
    color: #fff;
  }

  /* Tabela de políticas por tipo */
  .lte-pol th { font-size: .66rem; text-transform: uppercase; letter-spacing: .03em; color: var(--txt3); white-space: nowrap; }
  .lte-pol td { vertical-align: middle; padding: .25rem .4rem; }
  .lte-pol .pol-cd { width: 72px; }
  .lte-pol-tpl-cell { background: rgba(0,0,0,.18); padding: .2rem .5rem .5rem 1.4rem !important; }

  /* Checklists (sistemas vinculados / reajuste em lote) */
  .lte-checklist { overflow-y: auto; border: 1px solid var(--rim); border-radius: 8px; padding: .4rem .6rem; background: rgba(255,255,255,.02); }
  .lte-chk { display: flex; align-items: center; gap: .5rem; padding: .25rem .15rem; font-size: .82rem; color: var(--txt); cursor: pointer; }
  .lte-chk input { flex-shrink: 0; }
  .lte-chk:hover { color: var(--cyan); }
  .lte-inline-form { background: rgba(0,0,0,.18); border: 1px solid var(--rim); border-radius: 10px; padding: .75rem; }

  /* Rede — cards MikroTik */
  #sec-rede .lte-rede-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1rem; }
  #sec-rede .lte-rede-grid .panel { background: var(--card-solid) !important; border: 1px solid var(--rim); border-radius: 14px; margin-bottom: 0; }
  #sec-rede .lte-rede-grid .empty { grid-column: 1 / -1; text-align: center; padding: 2.5rem 1rem; color: var(--txt3); }

  /* Config — cards de leitura */
  #sec-config .lte-cfg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: .85rem; margin-bottom: 1rem; }
  #sec-config .lte-cfg-card {
    border: 1px solid var(--rim); border-radius: 14px; overflow: hidden;
    background: linear-gradient(180deg, rgba(255,255,255,.025) 0%, rgba(0,0,0,.14) 100%);
    transition: border-color .15s, transform .15s;
  }
  #sec-config .lte-cfg-card:hover { border-color: rgba(0,180,255,.28); transform: translateY(-1px); }
  #sec-config .lte-cfg-card__hdr {
    display: flex; align-items: center; gap: .5rem; padding: .7rem 1rem;
    font-weight: 600; font-size: .82rem;
    background: rgba(255,255,255,.02); border-bottom: 1px solid rgba(255,255,255,.05);
  }
  #sec-config .lte-cfg-card__icon {
    width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
    background: rgba(0,180,255,.12); border: 1px solid rgba(0,180,255,.2); color: var(--cyan); font-size: .9rem;
  }
  #sec-config .lte-cfg-card__body { padding: .75rem 1rem 1rem; }
  #sec-config .lte-cfg-row { display: flex; justify-content: space-between; gap: .75rem; padding: .38rem 0; border-bottom: 1px solid rgba(255,255,255,.05); font-size: .78rem; }
  #sec-config .lte-cfg-row:last-child { border-bottom: 0; }
  #sec-config .lte-cfg-row__lbl { color: var(--txt3); }
  #sec-config .lte-cfg-row__val { color: var(--txt); font-weight: 600; text-align: right; }
  #sec-config .lte-cfg-actions {
    display: flex; flex-wrap: wrap; gap: .5rem; padding: .85rem 1rem;
    background: linear-gradient(135deg, rgba(0,95,163,.14), rgba(0,180,255,.05));
    border: 1px solid rgba(0,180,255,.14); border-radius: 14px;
  }
  #sec-config .lte-cfg-sys-hdr { display: flex; align-items: center; gap: .65rem; margin-bottom: .85rem; flex-wrap: wrap; }
  #sec-config .lte-cfg-sys-hdr .badge { font-size: .72rem; font-weight: 600; }

  /* Planos, Perfis, Auditoria, Segurança */
  #sec-planos .lte-sis-grid,
  #sec-perfis .lte-sis-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1rem;
  }
  #sec-planos .lte-sis-card,
  #sec-perfis .lte-sis-card {
    background: var(--card-solid); border: 1px solid var(--rim); border-radius: 14px;
    padding: 1.1rem 1.15rem; display: flex; flex-direction: column; gap: .65rem;
    border-left: 3px solid var(--sis-accent, var(--cyan));
    transition: border-color .15s, transform .12s;
  }
  #sec-planos .lte-sis-card:hover,
  #sec-perfis .lte-sis-card:hover { border-color: rgba(0,180,255,.32); transform: translateY(-1px); }
  #sec-perfis .lte-sis-card--perfil { border-left-color: var(--purple); }
  #sec-planos .lte-sis-card__hdr,
  #sec-perfis .lte-sis-card__hdr { display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem; }
  #sec-planos .lte-sis-card__title,
  #sec-perfis .lte-sis-card__title { display: flex; align-items: center; gap: .45rem; font-weight: 700; font-size: .9rem; color: var(--txt); flex-wrap: wrap; }
  #sec-planos .lte-sis-card__dot { width: 10px; height: 10px; border-radius: 50%; background: var(--sis-accent, var(--cyan)); flex-shrink: 0; }
  #sec-planos .lte-sis-card__actions,
  #sec-perfis .lte-sis-card__actions { display: flex; gap: .35rem; flex-shrink: 0; }
  #sec-planos .lte-sis-card__desc,
  #sec-perfis .lte-sis-card__desc { font-size: .76rem; color: var(--txt2); line-height: 1.4; }
  #sec-planos .lte-sis-tags,
  #sec-perfis .lte-sis-tags { display: flex; flex-wrap: wrap; gap: .3rem; }
  #sec-planos .lte-sis-tag {
    font-size: .62rem; padding: .15rem .42rem; border-radius: 5px;
    background: color-mix(in srgb, var(--sis-accent, var(--cyan)) 12%, transparent);
    color: var(--sis-accent, var(--cyan));
    border: 1px solid color-mix(in srgb, var(--sis-accent, var(--cyan)) 28%, transparent);
  }
  #sec-perfis .lte-sis-cat-badge { font-size: .65rem; font-weight: 600; padding: .18rem .5rem; border-radius: 5px; }
  #sec-planos .lte-sis-card__foot,
  #sec-perfis .lte-sis-card__foot { font-size: .68rem; color: var(--txt3); margin-top: .15rem; }
  #sec-planos .lte-sis-catalog,
  #sec-perfis .lte-sis-catalog {
    margin-top: 1.25rem; padding: 1rem 1.15rem;
    background: rgba(0,180,255,.04); border: 1px solid rgba(0,180,255,.12); border-radius: 14px;
  }
  #sec-planos .lte-sis-catalog__title,
  #sec-perfis .lte-sis-catalog__title {
    font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em;
    color: var(--cyan); margin-bottom: .75rem;
  }
  #sec-planos .lte-sis-cat-group,
  #sec-perfis .lte-sis-cat-group { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; margin-bottom: .45rem; }
  #sec-planos .lte-sis-cat-label,
  #sec-perfis .lte-sis-cat-label { font-size: .62rem; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .05em; margin-right: .25rem; }
  #sec-planos .lte-sis-cat-item,
  #sec-perfis .lte-sis-cat-item {
    font-size: .65rem; padding: .15rem .42rem; border-radius: 5px;
    background: rgba(0,180,255,.07); color: var(--txt2); border: 1px solid rgba(0,180,255,.12);
  }
  #sec-planos .lte-sis-empty,
  #sec-perfis .lte-sis-empty,
  #sec-auditoria .lte-sis-empty,
  #sec-seguranca .lte-sis-empty { grid-column: 1 / -1; text-align: center; padding: 2.5rem 1rem; color: var(--txt3); font-size: .84rem; }
  #sec-auditoria .lte-audit-nav,
  #sec-seguranca .lte-audit-nav { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; margin-top: .85rem; }
  .lte-sis-feat-block {
    background: rgba(0,0,0,.15); border: 1px solid var(--rim); border-radius: 10px;
    padding: .65rem .85rem; margin-bottom: .5rem;
  }
  .lte-sis-feat-block__title { font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--cyan); margin-bottom: .5rem; }
  .lte-sis-feat-block__items { display: flex; flex-wrap: wrap; gap: .35rem .75rem; }
  .lte-sis-feat-block__items--chips { gap: .35rem; }
  .lte-sis-feat-check { display: flex; align-items: center; gap: .35rem; font-size: .78rem; color: var(--txt2); cursor: pointer; margin: 0; }
  .lte-sis-feat-check--chip {
    padding: .25rem .55rem; border-radius: 7px; border: 1px solid var(--rim);
    background: rgba(255,255,255,.03);
  }
  .lte-sis-feat-check--chip:has(input:checked) { border-color: rgba(0,180,255,.35); background: rgba(0,180,255,.08); color: var(--txt); }

  body.lte-modal-open { overflow: hidden; }

  /* Modal Rede — dispositivo MikroTik */
  #modalRede .lte-rede-sis-list {
    max-height: 168px; overflow-y: auto;
    border: 1px solid var(--rim); border-radius: 10px;
    padding: .45rem .55rem; background: rgba(0,0,0,.18);
    display: flex; flex-direction: column; gap: .2rem;
  }
  #modalRede .lte-rede-sis-empty { color: var(--txt3); font-size: .78rem; padding: .5rem .35rem; }
  #modalRede .lte-rede-sis-item {
    display: flex; align-items: center; gap: .65rem; cursor: pointer;
    padding: .4rem .55rem; border-radius: 8px; margin: 0;
    transition: background .15s, border-color .15s;
    border: 1px solid transparent;
  }
  #modalRede .lte-rede-sis-item:hover { background: rgba(0,180,255,.06); border-color: rgba(0,180,255,.12); }
  #modalRede .lte-rede-sis-item:has(input:checked) { background: rgba(0,180,255,.1); border-color: rgba(0,180,255,.28); }
  #modalRede .lte-rede-sis-item input { flex-shrink: 0; cursor: pointer; }
  #modalRede .lte-rede-sis-code {
    display: inline-block; background: rgba(0,180,255,.12); color: var(--cyan);
    border: 1px solid rgba(0,180,255,.25); border-radius: 5px;
    padding: 1px 7px; font-size: .66rem; font-weight: 700; font-family: monospace; flex-shrink: 0;
  }
  #modalRede .lte-rede-sis-name { flex: 1; font-size: .8rem; color: var(--txt); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #modalRede .lte-rede-block {
    background: rgba(0,0,0,.12); border: 1px solid var(--rim); border-radius: 12px;
    padding: 1rem 1.05rem; margin-bottom: .35rem;
  }
  #modalRede .lte-rede-nome-group .form-control { min-width: 0; }
  #modalRede .lte-rede-ativo-addon {
    display: inline-flex; align-items: center; gap: .4rem; cursor: pointer;
    background: rgba(0,180,255,.08) !important; border-color: var(--rim) !important;
    padding: 0 .7rem !important; flex-shrink: 0; user-select: none;
    transition: background .15s, border-color .15s;
  }
  #modalRede .lte-rede-ativo-addon:hover { background: rgba(0,180,255,.12) !important; }
  #modalRede .lte-rede-ativo-addon:has(#redeAtivo:not(:checked)) {
    background: rgba(255,255,255,.03) !important; opacity: .75;
  }
  #modalRede .lte-rede-ativo-addon__lbl {
    font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
    color: var(--txt3); white-space: nowrap;
  }
  #modalRede .lte-rede-ativo-addon:has(#redeAtivo:checked) .lte-rede-ativo-addon__lbl { color: var(--cyan); }
  #modalRede .lte-rede-ativo-inline { display: inline-flex; align-items: center; padding-left: 0; min-height: 0; }
  #modalRede .lte-rede-ativo-inline .form-check-input {
    width: 2em; height: 1.1em; margin: 0; cursor: pointer; float: none;
  }
  #modalRede .lte-rede-snmp-row { margin-bottom: 0; padding-bottom: 1rem; }
  #modalRede .lte-rede-panel--spaced { margin-top: .85rem; }
  #modalRede details.lte-rede-panel {
    border: 1px solid var(--rim); border-radius: 12px; overflow: hidden;
    background: rgba(0,0,0,.12);
  }
  #modalRede details.lte-rede-panel summary {
    padding: .7rem 1rem; cursor: pointer; font-size: .8rem; font-weight: 600;
    color: var(--txt2); user-select: none; list-style: none;
    background: rgba(255,255,255,.02); transition: background .15s;
  }
  #modalRede details.lte-rede-panel summary::-webkit-details-marker { display: none; }
  #modalRede details.lte-rede-panel summary:hover { background: rgba(0,180,255,.05); color: var(--txt); }
  #modalRede details.lte-rede-panel[open] summary { border-bottom: 1px solid var(--rim); }
  #modalRede .lte-rede-panel__body { padding: .85rem 1rem 1rem; }
  #modalRede .lte-rede-panel__hint { font-size: .74rem; color: var(--txt3); margin: 0 0 .85rem; line-height: 1.45; }

  /* Modais Rede — teste, backups, detalhe */
  .lte-rede-submodal .lte-rede-panel__hint { font-size: .74rem; color: var(--txt3); margin: 0; line-height: 1.45; }
  .lte-rede-test-body { min-height: 100px; }
  .lte-rede-test-row {
    display: flex; justify-content: space-between; align-items: center; gap: .75rem;
    padding: .45rem 0; border-bottom: 1px solid rgba(255,255,255,.06); font-size: .8rem;
  }
  .lte-rede-test-row:last-child { border-bottom: 0; }
  .lte-rede-test-row__lbl { color: var(--txt2); }
  .lte-rede-test-row__val { font-weight: 700; text-align: right; }
  .lte-rede-test-row__val--ok { color: var(--green); }
  .lte-rede-test-row__val--err { color: var(--red); }
  .lte-rede-test-row__val--info { color: var(--cyan); }
  .lte-rede-test-banner {
    margin-top: .85rem; padding: .65rem .85rem; border-radius: 10px;
    text-align: center; font-size: .8rem; font-weight: 700;
  }
  .lte-rede-test-banner--ok { background: rgba(0,230,118,.1); color: var(--green); border: 1px solid rgba(0,230,118,.2); }
  .lte-rede-test-banner--err { background: rgba(255,68,68,.1); color: var(--red); border: 1px solid rgba(255,68,68,.2); }
  .lte-rede-test-loading { text-align: center; padding: 1.5rem 0; color: var(--txt3); font-size: .82rem; }
  #modalBackups .lte-rede-bkp-card {
    border: 1px solid var(--rim); border-radius: 12px; padding: .85rem 1rem;
    margin-bottom: .65rem; background: rgba(0,0,0,.14);
    transition: border-color .15s, transform .15s;
  }
  #modalBackups .lte-rede-bkp-card:hover { border-color: rgba(0,180,255,.28); transform: translateY(-1px); }
  #modalBackups .lte-rede-bkp-card__title { font-size: .84rem; font-weight: 600; color: var(--txt); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  #modalBackups .lte-rede-bkp-card__meta { font-size: .72rem; color: var(--txt3); margin-top: .2rem; }
  #modalBackups .lte-rede-bkp-card__obs { font-size: .72rem; color: var(--txt3); margin-top: .35rem; font-style: italic; }
  #modalBackups .lte-rede-bkp-empty { text-align: center; padding: 2.5rem 1rem; color: var(--txt3); font-size: .82rem; }
  .lte-rede-kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .55rem; margin-bottom: 1rem; }
  @media (max-width: 520px) { .lte-rede-kpi-grid { grid-template-columns: 1fr; } }
  .lte-rede-kpi-mini {
    background: rgba(0,0,0,.18); border: 1px solid var(--rim); border-radius: 10px;
    padding: .55rem .75rem;
  }
  .lte-rede-kpi-mini__lbl { font-size: .64rem; color: var(--txt3); text-transform: uppercase; letter-spacing: .04em; }
  .lte-rede-kpi-mini__val { font-weight: 700; font-size: .82rem; color: var(--txt); margin-top: .15rem; }
  .lte-rede-sec-title { font-size: .68rem; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .06em; margin: 0 0 .4rem; }
  .lte-rede-res-row { display: flex; justify-content: space-between; padding: .35rem 0; border-bottom: 1px solid rgba(255,255,255,.05); font-size: .78rem; }
  .lte-rede-restore-warn {
    margin-bottom: .85rem; padding: .65rem .85rem; border-radius: 10px; font-size: .78rem;
    background: rgba(255,200,0,.08); border: 1px solid rgba(255,200,0,.22); color: #ffd600;
  }
  .lte-rede-restore-item {
    display: flex; align-items: flex-start; gap: .65rem; padding: .45rem 0;
    border-bottom: 1px solid rgba(255,255,255,.05); cursor: pointer; margin: 0;
  }
  .lte-rede-restore-item:hover { background: rgba(0,180,255,.04); margin: 0 -.5rem; padding-left: .5rem; padding-right: .5rem; border-radius: 8px; }
  .lte-rede-restore-item input { margin-top: .25rem; flex-shrink: 0; cursor: pointer; }
  .lte-rede-restore-item__title { font-size: .82rem; font-weight: 600; color: var(--txt); }
  .lte-rede-restore-item__desc { font-size: .72rem; color: var(--txt3); }
</style>
</head>
<body class="sidebar-expand-lg">
<div class="aqua-banner">⚠ PILOTO AdminLTE 4 (dark) · Ambiente <?= strtoupper(htmlspecialchars($ambiente)) ?> · não é o painel de produção</div>
<div class="app-wrapper">

  <!-- HEADER -->
  <nav class="app-header navbar navbar-expand">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list fs-4"></i></a></li>
        <li class="nav-item d-none d-md-block"><a href="admin.php" class="nav-link">Painel atual</a></li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item"><span class="nav-link small" style="color:var(--txt3)">Homolog · AdminLTE <?= $ALTE ?></span></li>
        <li class="nav-item dropdown">
          <a class="nav-link" data-bs-toggle="dropdown" href="#"><i class="bi bi-person-circle fs-5"></i></a>
          <div class="dropdown-menu dropdown-menu-end">
            <span class="dropdown-item-text small" style="color:var(--txt3)">Super Admin · Homolog</span>
            <div class="dropdown-divider"></div>
            <a href="admin.php" class="dropdown-item"><i class="bi bi-arrow-left me-2"></i>Voltar ao painel atual</a>
            <a href="#" class="dropdown-item" onclick="logout();return false"><i class="bi bi-box-arrow-right me-2"></i>Sair</a>
          </div>
        </li>
      </ul>
    </div>
  </nav>

  <!-- SIDEBAR -->
  <aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="#" class="brand-link" onclick="switchTab('visaogeral');return false">
        <i class="bi bi-droplet-fill brand-image ms-2 fs-4" style="color:var(--cyan)"></i>
        <span class="brand-text fw-light ms-2">AQUA<b>IOT</b></span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" role="menu">
          <?php
          $lastHeader = null;
          foreach ($menu as $item):
            if (count($item) === 1):
              $lastHeader = $item[0];
              continue;
            endif;
            [$tab, $label, $icon, $active, $ready] = $item;
            if (!aquaiot_admin_painel_tabs_can_use_tab($adminTabs, $tab)) {
              continue;
            }
            if ($lastHeader !== null):
          ?>
              <li class="nav-header"><?= htmlspecialchars($lastHeader) ?></li>
          <?php
              $lastHeader = null;
            endif;
            $badge = $item[5] ?? null;
          ?>
              <li class="nav-item">
                <a href="#<?= htmlspecialchars($tab) ?>" data-tab="<?= htmlspecialchars($tab) ?>"
                   class="nav-link<?= $active ? ' active' : '' ?>"
                   onclick="switchTab('<?= htmlspecialchars($tab) ?>');return false">
                  <i class="nav-icon bi <?= htmlspecialchars($icon) ?>"></i>
                  <p><?= htmlspecialchars($label) ?>
                    <?php if (!$ready): ?><i class="bi bi-lock-fill ms-1" style="font-size:.6rem;opacity:.4" title="Ainda não migrado neste piloto"></i><?php endif; ?>
                    <?php if ($badge !== null && $badge !== '—' && $badge !== '0'): ?>
                      <span class="nav-badge badge"><?= htmlspecialchars($badge) ?></span>
                    <?php endif; ?>
                  </p>
                </a>
              </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="app-main">

    <!-- ───────── SEÇÃO: VISÃO GERAL (GridStack — paridade legado) ───────── -->
    <?php include __DIR__ . '/includes/admin_lte_partials/sec_visaogeral.php'; ?>

    <!-- ───────── SEÇÃO: CLIENTES (nativo AdminLTE 4) ───────── -->
    <div id="sec-clientes" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Clientes</h3><div class="small">Gerencie contas, permissões e acessos ao painel</div></div>
            <div class="col-sm-4 text-sm-end">
              <button class="btn btn-primary btn-sm" onclick="LteClientes.novo()"><i class="bi bi-plus-lg me-1"></i>Novo cliente</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-people-fill"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteCliStatTotal">0</div><div class="lte-kpi__label">Clientes</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-check-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteCliStatAtivos">0</div><div class="lte-kpi__label">Ativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-pause-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteCliStatInativos">0</div><div class="lte-kpi__label">Inativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-person-badge"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteCliStatAdmins">0</div><div class="lte-kpi__label">Administradores</div></div></div></div>
          </div>

          <div class="card lte-panel">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-people"></i></span>
              <div>
                <div class="lte-panel__title">Lista de clientes</div>
                <div class="lte-panel__sub">Filtre por status ou busque por nome, e-mail e cidade</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteCliCount">0 registros</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <div class="lte-toolbar__row">
                  <ul class="nav nav-pills nav-sm" id="lteCliFiltros">
                    <li class="nav-item"><a href="#" class="nav-link active" onclick="LteClientes.setFiltro('todos',this);return false">Todos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteClientes.setFiltro('ativos',this);return false">Ativos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteClientes.setFiltro('inativos',this);return false">Inativos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteClientes.setFiltro('admins',this);return false">Admins</a></li>
                  </ul>
                  <div class="lte-toolbar__filters">
                    <div class="input-group input-group-sm" style="width:230px">
                      <span class="input-group-text"><i class="bi bi-search"></i></span>
                      <input type="text" class="form-control" id="lteCliBusca" placeholder="Buscar nome, email, cidade…">
                    </div>
                  </div>
                </div>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead>
                        <tr><th>Cliente</th><th>Telefone</th><th>Cidade</th><th>Estado</th><th>Último acesso</th><th class="text-end">Ações</th></tr>
                      </thead>
                      <tbody id="lteCliTbody">
                        <tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: ADMINISTRADORES (nativo AdminLTE 4) ───────── -->
    <div id="sec-admins" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Administradores</h3><div class="small">Contas administradoras — acesso total ou escopo restrito (WhatsApp / Instagram)</div></div>
            <div class="col-sm-4 text-sm-end">
              <button class="btn btn-primary btn-sm" onclick="LteAdmins.novo()"><i class="bi bi-plus-lg me-1"></i>Novo administrador</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-person-badge"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteAdmStatTotal">0</div><div class="lte-kpi__label">Administradores</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-check-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteAdmStatAtivos">0</div><div class="lte-kpi__label">Ativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-pause-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteAdmStatInativos">0</div><div class="lte-kpi__label">Inativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-whatsapp"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteAdmStatWa">0</div><div class="lte-kpi__label">Só WhatsApp</div></div></div></div>
          </div>

          <div class="card lte-panel">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-shield-lock"></i></span>
              <div>
                <div class="lte-panel__title">Administradores cadastrados</div>
                <div class="lte-panel__sub">Colaboradores com acesso ao painel administrativo</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteAdmCount">0 registros</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <div class="lte-toolbar__row">
                  <ul class="nav nav-pills nav-sm" id="lteAdmFiltros">
                    <li class="nav-item"><a href="#" class="nav-link active" onclick="LteAdmins.setFiltro('todos',this);return false">Todos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteAdmins.setFiltro('ativos',this);return false">Ativos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteAdmins.setFiltro('inativos',this);return false">Inativos</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteAdmins.setFiltro('whatsapp',this);return false">Só WhatsApp</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteAdmins.setFiltro('instagram',this);return false">Só Instagram</a></li>
                  </ul>
                  <div class="lte-toolbar__filters">
                    <div class="input-group input-group-sm" style="width:230px">
                      <span class="input-group-text"><i class="bi bi-search"></i></span>
                      <input type="text" class="form-control" id="lteAdmBusca" placeholder="Buscar nome, email, telefone…">
                    </div>
                  </div>
                </div>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead>
                        <tr><th>Administrador</th><th>Telefone</th><th>WhatsApp alertas</th><th>Status</th><th>Último acesso</th><th class="text-end">Ações</th></tr>
                      </thead>
                      <tbody id="lteAdmTbody">
                        <tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: CONTRATOS / CONDOMÍNIOS (nativo AdminLTE 4) ───────── -->
    <div id="sec-contratos" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-6"><h3 class="mb-0">Contratos / Condomínios</h3><div class="small" style="color:var(--txt3)">Condomínios, contratos e equipamentos vinculados</div></div>
            <div class="col-sm-6 text-sm-end">
              <button class="btn btn-sm btn-primary" id="lteConNovo"><i class="bi bi-plus-lg me-1"></i>Novo Condomínio</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-1">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-buildings"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteConKpiTotal">0</div><div class="lte-kpi__label">Condomínios</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-check-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteConKpiAtivos">0</div><div class="lte-kpi__label">Ativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-hourglass-split"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteConKpiAVencer">0</div><div class="lte-kpi__label">A vencer (30d)</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--danger"><div class="lte-kpi__icon"><i class="bi bi-x-octagon"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteConKpiVencidos">0</div><div class="lte-kpi__label">Vencidos</div></div></div></div>
          </div>

          <div class="card lte-panel mb-3">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-file-earmark-text"></i></span>
              <div>
                <div class="lte-panel__title">Condomínios</div>
                <div class="lte-panel__sub">Contratos, planos e equipamentos vinculados</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteConCount">0</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <div class="lte-toolbar__row">
                  <div class="lte-toolbar__filters" style="justify-content:flex-end;width:100%">
                    <div class="input-group input-group-sm" style="width:240px">
                      <span class="input-group-text"><i class="bi bi-search"></i></span>
                      <input type="text" class="form-control" id="lteConBusca" placeholder="Buscar por nome, local, plano…">
                    </div>
                  </div>
                </div>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Condomínio</th><th>Plano</th><th>Tipo</th><th class="text-center">Sistemas</th><th>Mensalidade</th><th>Vencimento</th><th>Ações</th></tr></thead>
                      <tbody id="lteConTbody"><tr><td colspan="7" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-lg-7">
              <div class="card lte-panel h-100">
                <div class="lte-panel__hdr">
                  <span class="lte-panel__icon"><i class="bi bi-calendar3"></i></span>
                  <div>
                    <div class="lte-panel__title">Calendário de vencimentos</div>
                    <div class="lte-panel__sub">Próximos 90 dias — contratos, manutenções e cobranças</div>
                  </div>
                  <button class="btn btn-sm btn-outline-secondary ms-auto" id="lteConCalAtualizar"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
                </div>
                <div class="lte-panel__body lte-panel__body--pad">
                  <div class="row g-3">
                    <div class="col-md-4"><div class="lte-sec"><i class="bi bi-file-text"></i> Contratos</div><div id="lteCalContratos"><div class="small" style="color:var(--txt3)">Clique em Atualizar.</div></div></div>
                    <div class="col-md-4"><div class="lte-sec"><i class="bi bi-tools"></i> Manutenções</div><div id="lteCalManut"><div class="small" style="color:var(--txt3)">—</div></div></div>
                    <div class="col-md-4"><div class="lte-sec"><i class="bi bi-cash-coin"></i> Cobranças</div><div id="lteCalCobr"><div class="small" style="color:var(--txt3)">—</div></div></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-5">
              <div class="card lte-panel h-100">
                <div class="lte-panel__hdr">
                  <span class="lte-panel__icon"><i class="bi bi-graph-up-arrow"></i></span>
                  <div>
                    <div class="lte-panel__title">Reajuste em lote</div>
                    <div class="lte-panel__sub">Aplique índices sobre mensalidades selecionadas</div>
                  </div>
                </div>
                <div class="lte-panel__body lte-panel__body--pad">
                  <div class="mb-2 d-flex flex-wrap gap-1" id="lteConIndices"><span class="small" style="color:var(--txt3)">Carregando índices…</span></div>
                  <div class="row g-2 align-items-end mb-2">
                    <div class="col-5"><label class="form-label">Percentual (%) <i class="bi bi-question-circle lte-help" title="Percentual de reajuste a aplicar sobre a mensalidade dos condomínios selecionados. Clique num índice acima para preencher."></i></label><input type="number" step="0.01" class="form-control form-control-sm" id="lteConReajPct" placeholder="Ex: 5.50"></div>
                    <div class="col-4"><label class="form-label">Índice</label><select class="form-select form-select-sm" id="lteConReajIndice"><option value="manual">Manual</option><option value="IGPM">IGP-M</option><option value="IPCA">IPCA</option><option value="INPC">INPC</option></select></div>
                    <div class="col-3"><button class="btn btn-sm btn-outline-info w-100" id="lteConReajBtnPreview"><i class="bi bi-search"></i></button></div>
                  </div>
                  <div class="lte-checklist mb-2" id="lteConReajLista" style="max-height:140px"><div class="small" style="color:var(--txt3)">Carregando…</div></div>
                  <div id="lteConReajPreview" class="mb-2" style="display:none"></div>
                  <div class="text-end"><button class="btn btn-sm btn-primary" id="lteConReajAplicar" disabled><i class="bi bi-check-lg me-1"></i>Aplicar</button></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: MANUTENÇÃO (nativo AdminLTE 4) ───────── -->
    <div id="sec-manutencao" data-section style="display:none">
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Manutenção</h3><div class="small" style="color:var(--txt3)">Histórico, fornecedores, leituras manuais e agenda dos sistemas</div></div>
            <div class="col-sm-4 text-sm-end"><span class="badge text-bg-dark px-3 py-2" id="lteManutTabBadge"><i class="bi bi-journal-text me-1"></i>Histórico</span></div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2" id="lteManutKpiRow">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-journal-text"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteManutKpiTotal">0</div><div class="lte-kpi__label">Registros</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-shield-check"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteManutKpiPrev">0</div><div class="lte-kpi__label">Preventivas</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-calendar-event"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteManutKpiProx">0</div><div class="lte-kpi__label">Próximas (30d)</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-building"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteManutKpiForn">0</div><div class="lte-kpi__label">Fornecedores</div></div></div></div>
          </div>

          <div class="card lte-manut-shell mb-0">
            <div class="card-header">
              <ul class="nav nav-tabs lte-tabs lte-manut-tabs" id="lteManutSubTabs" role="tablist">
                <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="lteMTab-historico" role="tab" aria-selected="true" aria-controls="lteMPane-historico"><i class="bi bi-journal-text"></i>Histórico</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteMTab-planos" role="tab" aria-selected="false" aria-controls="lteMPane-planos"><i class="bi bi-calendar-check"></i>Planos</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteMTab-agenda" role="tab" aria-selected="false" aria-controls="lteMPane-agenda"><i class="bi bi-tools"></i>Agenda Monitron</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteMTab-fornecedores" role="tab" aria-selected="false" aria-controls="lteMPane-fornecedores"><i class="bi bi-building"></i>Fornecedores</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteMTab-hidro" role="tab" aria-selected="false" aria-controls="lteMPane-hidro"><i class="bi bi-droplet"></i>Leitura Manual</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteMTab-csv" role="tab" aria-selected="false" aria-controls="lteMPane-csv"><i class="bi bi-download"></i>Exportar</button></li>
              </ul>
            </div>
            <div class="card-body lte-manut-body">

              <!-- Histórico -->
              <div class="lte-manut-pane active" id="lteMPane-historico" role="tabpanel" aria-labelledby="lteMTab-historico">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-journal-text"></i></span>Histórico de manutenções</div>
                    <div class="lte-pane-sub">Corretivas, preventivas, inspeções e registros com custo</div>
                  </div>
                  <div class="lte-pane-actions">
                    <button class="btn btn-sm btn-primary" id="lteManutNovo"><i class="bi bi-plus-lg me-1"></i>Registro</button>
                  </div>
                </div>
                <div class="lte-toolbar">
                  <div class="lte-toolbar__filters" style="justify-content:flex-start;width:100%">
                    <select class="form-select form-select-sm" style="width:auto;min-width:190px" id="lteManutFiltroSis"><option value="">— Todos os sistemas —</option></select>
                    <select class="form-select form-select-sm" style="width:auto;min-width:130px" id="lteManutFiltroTipo">
                      <option value="">Todos os tipos</option>
                      <option value="corretiva">Corretiva</option>
                      <option value="preventiva">Preventiva</option>
                      <option value="inspecao">Inspeção</option>
                      <option value="outro">Outro</option>
                    </select>
                  </div>
                </div>
                <div class="lte-manut-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Sistema</th><th>Tipo</th><th>Equipamento</th><th>Técnico</th><th class="text-end">Custo</th><th class="text-center">Início</th><th class="text-center">Próxima</th><th class="text-end">Ações</th></tr></thead>
                      <tbody id="lteManutTbody"><tr><td colspan="8" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Planos -->
              <div class="lte-manut-pane" id="lteMPane-planos" role="tabpanel" aria-labelledby="lteMTab-planos">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-calendar-check"></i></span>Planos por condomínio</div>
                    <div class="lte-pane-sub">Tipos de serviço, intervalos e agenda de execução</div>
                  </div>
                  <div class="lte-pane-actions">
                    <button class="btn btn-sm btn-outline-secondary" id="lteTipoNovo"><i class="bi bi-plus-lg me-1"></i>Tipo</button>
                    <button class="btn btn-sm btn-primary" id="ltePlanoNovo"><i class="bi bi-plus-lg me-1"></i>Plano</button>
                  </div>
                </div>
                <div class="lte-manut-block">
                  <div class="lte-manut-block__hdr">Tipos de manutenção</div>
                  <div id="lteManutTipos"><div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div></div>
                </div>
                <div class="lte-toolbar">
                  <div class="lte-toolbar__row">
                    <div class="lte-toolbar__filters" style="justify-content:flex-start">
                      <select class="form-select form-select-sm" style="width:auto;min-width:220px" id="ltePlanosFiltroCond"><option value="">— Todos os condomínios —</option></select>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" id="ltePlanosAtualizar"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
                  </div>
                </div>
                <div class="lte-manut-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Condomínio</th><th>Tipo</th><th>Intervalo</th><th>Próxima</th><th>Última</th><th>Custo</th><th>Status</th><th class="text-end">Ações</th></tr></thead>
                      <tbody id="ltePlanosTbody"><tr><td colspan="8" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Agenda Monitron -->
              <div class="lte-manut-pane" id="lteMPane-agenda" role="tabpanel" aria-labelledby="lteMTab-agenda">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-tools"></i></span>Agenda Monitron</div>
                    <div class="lte-pane-sub">Configuração de periodicidade na API do dispositivo</div>
                  </div>
                </div>
                <div class="lte-toolbar">
                  <div class="lte-toolbar__filters" style="justify-content:flex-start;width:100%">
                    <select class="form-select form-select-sm" style="width:auto;min-width:240px" id="lteAgendaSis"><option value="">— Selecione um sistema —</option></select>
                  </div>
                </div>
                <div class="lte-manut-table-wrap p-3" id="lteAgendaContent"><div class="text-center py-4 small" style="color:var(--txt3)">Selecione um sistema.</div></div>
              </div>

              <!-- Fornecedores -->
              <div class="lte-manut-pane" id="lteMPane-fornecedores" role="tabpanel" aria-labelledby="lteMTab-fornecedores">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-building"></i></span>Fornecedores &amp; técnicos</div>
                    <div class="lte-pane-sub">Empresas, autônomos e equipe de campo vinculados aos registros</div>
                  </div>
                  <div class="lte-pane-actions">
                    <button class="btn btn-sm btn-outline-info" id="lteFornNovo"><i class="bi bi-plus-lg me-1"></i>Fornecedor</button>
                  </div>
                </div>
                <div class="lte-manut-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Nome</th><th>Tipo</th><th>Especialidade</th><th>Contato</th><th class="text-center">Status</th><th class="text-end">Ações</th></tr></thead>
                      <tbody id="lteFornTbody"><tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Leitura manual -->
              <div class="lte-manut-pane" id="lteMPane-hidro" role="tabpanel" aria-labelledby="lteMTab-hidro">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-droplet"></i></span>Leitura manual do hidrômetro</div>
                    <div class="lte-pane-sub">Quando o sensor está inativo — entra no histórico de consumo</div>
                  </div>
                  <div class="lte-pane-actions">
                    <button class="btn btn-sm btn-primary" id="lteHidroNovo"><i class="bi bi-plus-lg me-1"></i>Leitura</button>
                    <button class="btn btn-sm btn-outline-secondary" id="lteHidroAtualizar"><i class="bi bi-arrow-repeat"></i></button>
                  </div>
                </div>
                <div class="lte-toolbar">
                  <div class="lte-toolbar__filters" style="justify-content:flex-start;width:100%">
                    <select class="form-select form-select-sm" style="width:auto;min-width:220px" id="lteHidroSis"><option value="">— Selecione um sistema —</option></select>
                  </div>
                </div>
                <div class="lte-manut-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Data/Hora</th><th class="text-end">Leitura (m³)</th><th>Obs</th><th>Por</th><th class="text-end">Ações</th></tr></thead>
                      <tbody id="lteHidroTbody"><tr><td colspan="5" class="text-center py-4" style="color:var(--txt3)">Selecione um sistema.</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Export CSV -->
              <div class="lte-manut-pane" id="lteMPane-csv" role="tabpanel" aria-labelledby="lteMTab-csv">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-download"></i></span>Exportar dados</div>
                    <div class="lte-pane-sub">CSV por sistema ou consolidado multi-condomínio</div>
                  </div>
                </div>
                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="lte-export-card">
                      <div class="lte-export-card__title"><i class="bi bi-bar-chart"></i>Histórico por sistema</div>
                      <div class="mb-2"><label class="form-label">Sistema</label><select class="form-select form-select-sm" id="lteCsvSis"><option value="">— Selecione —</option></select></div>
                      <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label">De</label><input type="month" class="form-control form-control-sm" id="lteCsvDe"></div>
                        <div class="col-6"><label class="form-label">Até</label><input type="month" class="form-control form-control-sm" id="lteCsvAte"></div>
                      </div>
                      <button class="btn btn-sm btn-primary" id="lteCsvExport"><i class="bi bi-download me-1"></i>Baixar CSV</button>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="lte-export-card">
                      <div class="lte-export-card__title"><i class="bi bi-graph-up"></i>Consolidado multi-condomínio</div>
                      <p class="small mb-3" style="color:var(--txt2)">Resumo mensal de todos os sistemas no período.</p>
                      <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label">De</label><input type="month" class="form-control form-control-sm" id="lteCsvConsDe"></div>
                        <div class="col-6"><label class="form-label">Até</label><input type="month" class="form-control form-control-sm" id="lteCsvConsAte"></div>
                      </div>
                      <button class="btn btn-sm btn-primary" id="lteCsvConsExport"><i class="bi bi-download me-1"></i>Baixar CSV consolidado</button>
                    </div>
                  </div>
                </div>
              </div>

            </div><!-- /lte-manut-body -->
          </div><!-- /lte-manut-shell -->
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: HISTÓRICO (nativo AdminLTE 4) ───────── -->
    <div id="sec-historico" data-section style="display:none">
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Histórico</h3><div class="small" style="color:var(--txt3)">Série temporal de níveis, consumo e alertas disparados</div></div>
            <div class="col-sm-4 text-sm-end"><span class="badge text-bg-dark px-3 py-2" id="lteHistTabBadge"><i class="bi bi-graph-up me-1"></i>Nível &amp; sensores</span></div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="card lte-manut-shell mb-0">
            <div class="card-header">
              <ul class="nav nav-tabs lte-tabs lte-manut-tabs" id="lteHistSubTabs" role="tablist">
                <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="lteHTab-nivel" role="tab" aria-selected="true" aria-controls="lteHPane-nivel"><i class="bi bi-graph-up"></i>Nível &amp; sensores</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteHTab-alertas" role="tab" aria-selected="false" aria-controls="lteHPane-alertas"><i class="bi bi-exclamation-triangle"></i>Alertas disparados</button></li>
              </ul>
            </div>
            <div class="card-body lte-manut-body">

              <!-- Nível -->
              <div class="lte-manut-pane active" id="lteHPane-nivel" role="tabpanel" aria-labelledby="lteHTab-nivel">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-graph-up"></i></span>Série temporal</div>
                    <div class="lte-pane-sub">Níveis, volumes, hidrômetro, bombas e rede WAN</div>
                  </div>
                </div>

                <div class="lte-hist-toolbar">
                  <div class="lte-hist-toolbar__row">
                    <div class="lte-period-seg" role="group" aria-label="Atalhos de período">
                      <button type="button" class="btn active" data-lte-period="hoje">Hoje</button>
                      <button type="button" class="btn" data-lte-period="ontem">Ontem</button>
                      <button type="button" class="btn" data-lte-period="7dias">7 dias</button>
                      <button type="button" class="btn" data-lte-period="mes">Este mês</button>
                    </div>
                    <div class="lte-hist-toolbar__filters">
                      <select class="form-select form-select-sm" style="width:auto;min-width:200px" id="lteHistSys"><option value="">— Selecione —</option></select>
                      <input type="datetime-local" class="form-control form-control-sm" style="width:auto" id="lteHistDtIni" title="Data início">
                      <input type="datetime-local" class="form-control form-control-sm" style="width:auto" id="lteHistDtFim" title="Data fim">
                      <select class="form-select form-select-sm" style="width:auto;min-width:90px" id="lteHistResolucao" title="Resolução">
                        <option value="auto">Auto</option>
                        <option value="5">5 min</option>
                        <option value="15">15 min</option>
                        <option value="60">1 h</option>
                      </select>
                      <button class="btn btn-sm btn-primary px-3" id="lteHistBuscar"><i class="bi bi-search me-1"></i>Buscar</button>
                      <button class="btn btn-sm btn-outline-secondary" id="lteHistCacheClear" title="Forçar nova busca na API"><i class="bi bi-arrow-repeat"></i></button>
                      <button class="btn btn-sm btn-outline-info" id="lteHistExportCsv" style="display:none"><i class="bi bi-download me-1"></i>CSV</button>
                    </div>
                  </div>
                  <div class="lte-hist-status" id="lteHistInfo"><i class="bi bi-info-circle" style="opacity:.6"></i><span>Selecione sistema e período, depois clique em Buscar.</span></div>
                </div>

                <div id="lteHistKpis" class="lte-hist-kpi-grid" style="display:none"></div>

                <div id="lteHistCharts" class="lte-chart-grid lte-chart-grid--duo" style="display:none">
                  <div class="lte-chart-card lte-chart-card--wide" id="lteHistChartNivelWrap">
                    <div class="lte-chart-card__hdr">
                      <span class="lte-chart-card__icon"><i class="bi bi-droplet-half"></i></span>
                      <span>Nível dos reservatórios (%)</span>
                      <span class="badge text-bg-danger ms-auto" id="lteHistAnomaliasBadge" style="display:none;font-size:.65rem"></span>
                    </div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap"><canvas id="lteHistChartNivel"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card" id="lteHistChartVolWrap">
                    <div class="lte-chart-card__hdr"><span class="lte-chart-card__icon"><i class="bi bi-water"></i></span><span>Volume (L)</span></div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap lte-chart-wrap--sm"><canvas id="lteHistChartVolume"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card" id="lteHistChartHidWrap">
                    <div class="lte-chart-card__hdr"><span class="lte-chart-card__icon"><i class="bi bi-speedometer2"></i></span><span>Hidrômetro (L)</span></div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap lte-chart-wrap--sm"><canvas id="lteHistChartHid"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card" id="lteHistChartBombasWrap" style="display:none">
                    <div class="lte-chart-card__hdr"><span class="lte-chart-card__icon"><i class="bi bi-fan"></i></span><span>Estado das bombas</span></div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap lte-chart-wrap--sm"><canvas id="lteHistChartBombas"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card" id="lteHistChartVazaoWrap" style="display:none">
                    <div class="lte-chart-card__hdr"><span class="lte-chart-card__icon"><i class="bi bi-arrow-down-up"></i></span><span>Vazão (L/dia)</span></div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap lte-chart-wrap--sm"><canvas id="lteHistChartVazao"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card lte-chart-card--wide" id="lteHistChartRedeWrap" style="display:none">
                    <div class="lte-chart-card__hdr">
                      <span class="lte-chart-card__icon"><i class="bi bi-wifi"></i></span>
                      <span>Internet — WAN &amp; latência</span>
                      <span class="badge text-bg-danger ms-auto" id="lteHistRedeBadge" style="display:none;font-size:.65rem"></span>
                    </div>
                    <div class="lte-chart-card__body"><div class="lte-chart-wrap lte-chart-wrap--xs"><canvas id="lteHistChartRede"></canvas></div></div>
                  </div>
                  <div class="lte-chart-card lte-chart-card--wide" id="lteHistEntradasWrap" style="display:none">
                    <div class="lte-chart-card__hdr">
                      <span class="lte-chart-card__icon"><i class="bi bi-input-cursor"></i></span>
                      <span>Entradas digitais</span>
                      <span class="small fw-normal ms-1" style="color:var(--txt3)">· estado no período · badge = variações</span>
                    </div>
                    <div class="lte-chart-card__body"><div id="lteHistEntradasGrid" class="lte-entradas-grid"></div></div>
                  </div>
                </div>

                <div id="lteHistEmpty" class="lte-hist-empty">
                  <div class="lte-hist-empty__icon"><i class="bi bi-graph-up-arrow"></i></div>
                  <div class="lte-hist-empty__title">Nenhum dado carregado</div>
                  <div class="lte-hist-empty__hint">Escolha um sistema, use um atalho de período ou defina datas manualmente e clique em <strong>Buscar</strong>.</div>
                </div>
              </div>

              <!-- Alertas -->
              <div class="lte-manut-pane" id="lteHPane-alertas" role="tabpanel" aria-labelledby="lteHTab-alertas">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-exclamation-triangle"></i></span>Alertas disparados</div>
                    <div class="lte-pane-sub">Registro de alertas enviados aos clientes e operadores</div>
                  </div>
                </div>

                <div class="lte-hist-toolbar mb-3">
                  <div class="lte-hist-toolbar__filters" style="justify-content:flex-start;width:100%">
                    <select class="form-select form-select-sm" style="width:auto;min-width:180px" id="lteHAlertSys"><option value="0">— Todos —</option></select>
                    <select class="form-select form-select-sm" style="width:auto;min-width:160px" id="lteHAlertTipo">
                      <option value="todos">— Todos —</option>
                      <option value="sup_critico">Sup Crítico</option>
                      <option value="sup_aviso">Sup abaixo do mínimo</option>
                      <option value="sup_ultrapassagem">Sup acima de 100%</option>
                      <option value="inf_critico">Inf Crítico</option>
                      <option value="inf_aviso">Inf abaixo do mínimo</option>
                      <option value="inf_ultrapassagem">Inf acima de 100%</option>
                      <option value="sup_transbordo">Sup Transbordo</option>
                      <option value="inf_transbordo">Inf Transbordo</option>
                      <option value="vazamento_noturno">Vazamento Noturno</option>
                      <option value="consumo_anomalo_diario">Consumo Anômalo</option>
                      <option value="dados_sem_retorno">Sem Retorno</option>
                      <option value="dados_congelados">Dados Congelados</option>
                      <option value="wan_offline">WAN Offline</option>
                      <option value="bomba0_falha,bomba1_falha,bomba2_falha,bomba3_falha,bomba4_falha,bomba5_falha">Bomba Falha</option>
                      <option value="bomba0_surto,bomba1_surto,bomba2_surto,bomba3_surto,bomba4_surto,bomba5_surto">Bomba Surto</option>
                    </select>
                    <input type="date" class="form-control form-control-sm" style="width:auto" id="lteHAlertDtIni">
                    <input type="date" class="form-control form-control-sm" style="width:auto" id="lteHAlertDtFim">
                    <label class="form-check-label small d-flex align-items-center gap-1 mb-0 px-1" style="color:var(--txt2)">
                      <input type="checkbox" class="form-check-input mt-0" id="lteHAlertNaoVis"> Não visualizados
                    </label>
                    <button class="btn btn-sm btn-primary px-3" id="lteHAlertBuscar"><i class="bi bi-search me-1"></i>Buscar</button>
                    <button class="btn btn-sm btn-outline-info" id="lteHAlertExportCsv" style="display:none"><i class="bi bi-download me-1"></i>CSV</button>
                  </div>
                </div>

                <div id="lteHAlertKpis" class="lte-hist-kpi-grid lte-alert-kpi-row mb-3"></div>

                <div class="lte-manut-table-wrap">
                  <div id="lteHAlertTable"><div class="text-center py-4 small" style="color:var(--txt3)">Use os filtros acima para buscar alertas disparados.</div></div>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: SISTEMAS / CONDOMÍNIOS (nativo AdminLTE 4) ───────── -->
    <div id="sec-sistemas" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-6"><h3 class="mb-0">Sistemas Monitron</h3><div class="small" style="color:var(--txt3)">Condomínios &amp; dispositivos</div></div>
            <div class="col-sm-6 text-sm-end">
              <button class="btn btn-sm btn-outline-secondary" onclick="LteSis.init()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-1">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-cpu"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteSisKpiTotal">0</div><div class="lte-kpi__label">Sistemas</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-check-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteSisKpiAtivos">0</div><div class="lte-kpi__label">Ativos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-broadcast"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteSisKpiOnline">—</div><div class="lte-kpi__label">Online agora</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-geo-alt"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteSisKpiCond">0</div><div class="lte-kpi__label">Condomínios</div></div></div></div>
          </div>

          <div class="card lte-panel">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-hdd-network"></i></span>
              <div>
                <div class="lte-panel__title">Sistemas na API</div>
                <div class="lte-panel__sub">Dispositivos Monitron agrupados por condomínio ou lista plana</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteSisCount">0</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <div class="lte-toolbar__row">
                  <div class="btn-group btn-group-sm" id="lteSisViewToggle" role="group">
                    <button type="button" class="btn btn-outline-info active" onclick="LteSis.setView('condominio',this)"><i class="bi bi-geo-alt me-1"></i>Por condomínio</button>
                    <button type="button" class="btn btn-outline-info" onclick="LteSis.setView('lista',this)"><i class="bi bi-list-ul me-1"></i>Dispositivos</button>
                  </div>
                  <div class="lte-toolbar__filters">
                    <div class="input-group input-group-sm" style="width:230px">
                      <span class="input-group-text"><i class="bi bi-search"></i></span>
                      <input type="text" class="form-control" id="lteSisBusca" placeholder="Buscar sistema, IMEI, condomínio…">
                    </div>
                  </div>
                </div>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Cód.</th><th>Nome / IMEI</th><th>Tipo</th><th class="text-center" title="Score de saúde 0–100">Saúde</th><th class="text-center">Online</th><th>Ações</th></tr></thead>
                      <tbody id="lteSisTbody"><tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: CONFIGURAÇÃO (nativo AdminLTE 4) ───────── -->
    <div id="sec-config" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Configuração</h3><div class="small">Parâmetros dos reservatórios, bombas e labels de entradas digitais</div></div>
            <div class="col-sm-4 text-sm-end"><span class="badge text-bg-dark px-3 py-2" id="lteCfgTabBadge"><i class="bi bi-gear me-1"></i>Configuração do sistema</span></div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="card lte-manut-shell mb-0">
            <div class="card-header">
              <ul class="nav nav-tabs lte-tabs lte-manut-tabs" id="lteCfgSubTabs" role="tablist">
                <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="lteCfgTab-sistema" role="tab" aria-selected="true"><i class="bi bi-gear"></i>Configuração do sistema</button></li>
                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="lteCfgTab-labels" role="tab" aria-selected="false"><i class="bi bi-tags"></i>Labels I/O</button></li>
              </ul>
            </div>
            <div class="card-body lte-manut-body">
              <div class="lte-manut-pane active" id="lteCfgPane-sistema">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-gear"></i></span>Configuração Monitron</div>
                    <div class="lte-pane-sub">Reservatórios, bombas, calibração e backup por dispositivo</div>
                  </div>
                </div>
                <div class="lte-toolbar">
                  <div class="lte-toolbar__filters" style="justify-content:flex-start;width:100%">
                    <select class="form-select form-select-sm" style="width:auto;min-width:280px" id="lteCfgSysSelect"><option value="">— Selecione um sistema —</option></select>
                  </div>
                </div>
                <div id="lteCfgContent"></div>
              </div>
              <div class="lte-manut-pane" id="lteCfgPane-labels">
                <div class="lte-pane-bar lte-pane-bar--flush align-items-start">
                  <div>
                    <div class="lte-pane-title"><span class="lte-pane-title__icon"><i class="bi bi-tags"></i></span>Labels de entradas/saídas</div>
                    <div class="lte-pane-sub">Nomes exibidos no dashboard, histórico e relatórios — configuração global</div>
                  </div>
                </div>
                <div id="lteIoConfigEditor"><div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: CHAMADOS (nativo AdminLTE 4) ───────── -->
    <div id="sec-chamados" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Chamados</h3><div class="small">Fila de suporte — abertos, em andamento e resolvidos</div></div>
            <div class="col-sm-4 text-sm-end">
              <button class="btn btn-sm btn-outline-secondary" onclick="LteCham.init()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-folder2-open"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteChamKpiAberto">0</div><div class="lte-kpi__label">Abertos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-hourglass-split"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteChamKpiAndamento">0</div><div class="lte-kpi__label">Em andamento</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-pause-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteChamKpiAguardando">0</div><div class="lte-kpi__label">Aguardando</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--danger"><div class="lte-kpi__icon"><i class="bi bi-exclamation-triangle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteChamKpiUrgente">0</div><div class="lte-kpi__label">Urgentes</div></div></div></div>
          </div>

          <div class="card lte-panel">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-ticket-detailed"></i></span>
              <div>
                <div class="lte-panel__title">Fila de chamados</div>
                <div class="lte-panel__sub">Clique num chamado para abrir a conversa</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteChamCount">0</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <ul class="nav nav-pills nav-sm mb-0" id="lteChamFiltros">
                  <li class="nav-item"><a href="#" class="nav-link active" onclick="LteCham.setFiltro('',this);return false">Todos</a></li>
                  <li class="nav-item"><a href="#" class="nav-link" onclick="LteCham.setFiltro('aberto',this);return false">Abertos</a></li>
                  <li class="nav-item"><a href="#" class="nav-link" onclick="LteCham.setFiltro('em_andamento',this);return false">Em andamento</a></li>
                  <li class="nav-item"><a href="#" class="nav-link" onclick="LteCham.setFiltro('aguardando',this);return false">Aguardando</a></li>
                  <li class="nav-item"><a href="#" class="nav-link" onclick="LteCham.setFiltro('resolvido',this);return false">Resolvidos</a></li>
                </ul>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Chamado</th><th>Prioridade</th><th>Status</th><th>Aberto por</th><th class="text-center">Msgs</th><th>Atualizado</th></tr></thead>
                      <tbody id="lteChamTbody"><tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: FINANCEIRO (nativo AdminLTE 4) ───────── -->
    <div id="sec-financeiro" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0">Financeiro</h3><div class="small">Cobranças mensais, recebimentos e inadimplência</div></div>
            <div class="col-sm-4 text-sm-end"><span class="badge text-bg-dark px-3 py-2 lte-section-badge"><i class="bi bi-receipt me-1"></i>Cobranças</span></div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-check2-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteFinRecebido">—</div><div class="lte-kpi__label">Recebido no mês</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-hourglass-split"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteFinReceber">—</div><div class="lte-kpi__label">A receber</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--danger"><div class="lte-kpi__icon"><i class="bi bi-exclamation-octagon"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteFinAtrasado">—</div><div class="lte-kpi__label">Atrasado</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-graph-up-arrow"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteFinReceita">—</div><div class="lte-kpi__label">Receita esperada</div></div></div></div>
          </div>

          <div class="card lte-panel">
            <div class="lte-panel__hdr">
              <span class="lte-panel__icon"><i class="bi bi-receipt"></i></span>
              <div>
                <div class="lte-panel__title">Cobranças <span id="lteFinComp" class="text-secondary small fw-normal"></span></div>
                <div class="lte-panel__sub">Filtre por status ou gere cobranças do mês</div>
              </div>
              <span class="badge text-bg-dark px-3 py-2 ms-auto" id="lteFinCount">0</span>
            </div>
            <div class="lte-panel__body">
              <div class="lte-toolbar" style="margin:1rem 1.15rem 0;border-radius:12px">
                <div class="lte-toolbar__row">
                  <ul class="nav nav-pills nav-sm mb-0" id="lteFinFiltros">
                    <li class="nav-item"><a href="#" class="nav-link active" onclick="LteFin.setFiltro('todos',this);return false">Todas</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteFin.setFiltro('pendente',this);return false">Pendentes</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteFin.setFiltro('atrasado',this);return false">Atrasadas</a></li>
                    <li class="nav-item"><a href="#" class="nav-link" onclick="LteFin.setFiltro('pago',this);return false">Pagas</a></li>
                  </ul>
                  <div class="lte-toolbar__filters">
                    <div class="input-group input-group-sm" style="width:auto">
                      <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                      <input type="month" class="form-control" id="lteFinMes" style="width:160px">
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" onclick="LteFin.atualizarAtrasos()" title="Marca como atrasadas as cobranças vencidas"><i class="bi bi-arrow-repeat me-1"></i>Atrasos</button>
                    <button class="btn btn-sm btn-primary" onclick="LteFin.gerarMes()"><i class="bi bi-plus-lg me-1"></i>Gerar mês</button>
                  </div>
                </div>
              </div>
              <div class="p-3 pt-2">
                <div class="lte-table-wrap">
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                      <thead><tr><th>Condomínio</th><th class="text-end">Valor</th><th>Vencimento</th><th>Status</th><th>Pagamento</th><th class="text-end">Ações</th></tr></thead>
                      <tbody id="lteFinTbody"><tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: REDE (nativo AdminLTE 4) ───────── -->
    <div id="sec-rede" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8"><h3 class="mb-0"><i class="bi bi-hdd-network me-2"></i>Monitoramento de Rede</h3><div class="small">MikroTik via SNMP/VPN — status e métricas por condomínio</div></div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LteRede.refresh()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button class="btn btn-sm btn-primary" onclick="openModalRede(0)"><i class="bi bi-plus-lg me-1"></i>Adicionar dispositivo</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="row g-3 mb-2">
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-hdd-network"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteRedeKpiTotal">0</div><div class="lte-kpi__label">Dispositivos</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-wifi"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteRedeKpiOnline">0</div><div class="lte-kpi__label">Online</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--danger"><div class="lte-kpi__icon"><i class="bi bi-wifi-off"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteRedeKpiOffline">0</div><div class="lte-kpi__label">Offline</div></div></div></div>
            <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-pause-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="lteRedeKpiInativo">0</div><div class="lte-kpi__label">Inativos</div></div></div></div>
          </div>
          <div id="redeGrid" class="lte-rede-grid"></div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: WHATSAPP INBOX ───────── -->
    <div id="sec-whatsapp" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-whatsapp me-2" style="color:#25d366"></i>WhatsApp Inbox</h3>
              <div class="small">Fluxo: escolher conversa → responder → vincular cliente (colunas numeradas abaixo)</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <span class="badge rounded-pill px-3 py-2" style="background:rgba(37,211,102,.15);border:1px solid rgba(37,211,102,.3);color:#7dffb0" id="waBadgeTotal">—</span>
              <button type="button" class="btn btn-sm btn-outline-secondary lte-wa-rules-btn" onclick="LteWa.openRules()">
                <i class="bi bi-robot me-1"></i>Regras
                <span class="lte-wa-rules-btn-badge panel-badge wa-rules-badge" id="waRulesHorarioBadge">—</span>
              </button>
              <button class="btn btn-sm btn-outline-secondary" onclick="LteWa.refresh()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content pb-2">
        <div class="container-fluid lte-wa-body">
          <div id="tab-whatsapp" class="tab-content active">
            <div class="lte-wa-stats-bar flex-shrink-0" aria-label="Resumo do inbox">
              <div class="lte-wa-stat"><span class="lte-wa-stat__val" id="waKpiAbertas">—</span><span class="lte-wa-stat__lbl">Abertas</span></div>
              <div class="lte-wa-stat lte-wa-stat--danger"><span class="lte-wa-stat__val" id="waKpiNaoLidas">—</span><span class="lte-wa-stat__lbl">Não lidas</span></div>
              <div class="lte-wa-stat lte-wa-stat--warn"><span class="lte-wa-stat__val" id="waKpiAguardando">—</span><span class="lte-wa-stat__lbl">Aguardando</span></div>
              <div class="lte-wa-stat lte-wa-stat--info"><span class="lte-wa-stat__val" id="waKpiSla">—</span><span class="lte-wa-stat__lbl">1ª resp. (h)</span></div>
              <div class="lte-wa-stat lte-wa-stat--muted ms-auto d-none d-md-flex"><span class="lte-wa-stat__lbl" id="waLastRefreshTop">Atualização: —</span></div>
            </div>
            <?php include __DIR__ . '/includes/admin_lte_partials/sec_whatsapp.php'; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: ORÇAMENTO ───────── -->
    <div id="sec-orcamento" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-receipt me-2"></i>Orçamentos</h3>
              <div class="small">Catálogo, propostas comerciais, comissões e metas de vendas</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <span class="badge text-bg-dark px-3 py-2 lte-section-badge"><i class="bi bi-cart-check me-1"></i>Comercial</span>
              <button type="button" class="btn btn-sm btn-primary" onclick="orcNovoOrcamento()"><i class="bi bi-plus-lg me-1"></i>Novo orçamento</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid pt-1">
          <?php include __DIR__ . '/includes/admin_lte_partials/sec_orcamento.php'; ?>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: PLANOS ───────── -->
    <div id="sec-planos" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-box-seam me-2"></i>Planos</h3>
              <div class="small">Planos de serviço e funcionalidades por nível</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadPlanos()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-primary" onclick="openPlano(0)"><i class="bi bi-plus-lg me-1"></i>Novo plano</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div id="planosGrid" class="lte-sis-grid"><div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div></div>
          <div class="lte-sis-catalog">
            <div class="lte-sis-catalog__title"><i class="bi bi-list-check me-1"></i>Features disponíveis no catálogo</div>
            <div id="planosCatalogo"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: PERFIS DE ACESSO ───────── -->
    <div id="sec-perfis" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Perfis de Acesso</h3>
              <div class="small">Funcionalidades permitidas por perfil de administrador</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadPerfis()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-primary" onclick="openPerfil(0)"><i class="bi bi-plus-lg me-1"></i>Novo perfil</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div id="perfisGrid" class="lte-sis-grid"><div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div></div>
          <div class="lte-sis-catalog">
            <div class="lte-sis-catalog__title"><i class="bi bi-key me-1"></i>Funcionalidades disponíveis</div>
            <div id="catalogoFuncs" class="d-flex flex-wrap gap-1"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: AUDITORIA ───────── -->
    <div id="sec-auditoria" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-clipboard-data me-2"></i>Auditoria</h3>
              <div class="small">Histórico de ações administrativas</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <div class="input-group input-group-sm" style="width:auto;min-width:200px">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="auditFiltro" class="form-control" placeholder="Filtrar…">
              </div>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadAuditoria(0)"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="card lte-panel">
            <div class="lte-panel__body p-0" id="auditoriaGrid"><div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div></div>
          </div>
          <div class="lte-audit-nav" id="auditoriaNav"></div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: SEGURANÇA ───────── -->
    <div id="sec-seguranca" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-shield-check me-2"></i>Segurança</h3>
              <div class="small">IPs bloqueados por excesso de tentativas de login</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadBloqueios()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-danger" onclick="desbloquearTodos()"><i class="bi bi-unlock me-1"></i>Desbloquear todos</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid">
          <div class="card lte-panel">
            <div class="lte-panel__body p-0" id="bloqueiosGrid"><div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: INSTAGRAM ───────── -->
    <div id="sec-instagram" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-instagram me-2"></i>Instagram Marketing</h3>
              <div class="small">Feed · carrossel · IA · métricas · aprovação humana</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <span class="badge text-bg-dark px-3 py-2 lte-section-badge d-none d-md-inline"><i class="bi bi-instagram me-1"></i>Social</span>
              <a class="btn btn-sm btn-outline-secondary" href="ig_relatorio_instagram.php?meses=1" target="_blank" rel="noopener"><i class="bi bi-bar-chart-line me-1"></i>Relatório</a>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="igLoadPosts()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-primary" onclick="igNovoPost()"><i class="bi bi-plus-lg me-1"></i>Novo post</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid pt-1">
          <?php include __DIR__ . '/includes/admin_lte_partials/sec_instagram.php'; ?>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: BLOG LANDING ───────── -->
    <div id="sec-blog" data-section>
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-journal-richtext me-2"></i>Blog — Landing Page</h3>
              <div class="small">Artigos SEO · IA · revisão · publicação no site</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <a class="btn btn-sm btn-outline-secondary" href="/blog/" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Ver blog</a>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="blogLoadPosts()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-primary" onclick="blogNovoArtigo()"><i class="bi bi-plus-lg me-1"></i>Novo artigo</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid pt-1">
          <?php include __DIR__ . '/includes/admin_lte_partials/sec_blog.php'; ?>
        </div>
      </div>
    </div>

    <!-- ───────── SEÇÃO: API PARCEIROS ───────── -->
    <div id="sec-parceiros" data-section style="display:none">
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-sm-8">
              <h3 class="mb-0"><i class="bi bi-plugin me-2"></i>API Parceiros</h3>
              <div class="small">Integradores M2M · equipamentos · API keys · auditoria</div>
            </div>
            <div class="col-sm-4 text-sm-end d-flex align-items-center justify-content-sm-end gap-2 flex-wrap">
              <a class="btn btn-sm btn-outline-secondary" href="docs/api-v1-curl.md" target="_blank" rel="noopener"><i class="bi bi-file-text me-1"></i>cURL</a>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="parceiroLoadList()"><i class="bi bi-arrow-repeat me-1"></i>Atualizar</button>
              <button type="button" class="btn btn-sm btn-primary" onclick="parceiroNovo()"><i class="bi bi-plus-lg me-1"></i>Novo parceiro</button>
            </div>
          </div>
        </div>
      </div>
      <div class="app-content">
        <div class="container-fluid pt-1">
          <?php include __DIR__ . '/includes/admin_tabs/tab_parceiros.php'; ?>
        </div>
      </div>
    </div>

  </main>

  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">Piloto de avaliação</div>
    <strong>AquaIOT</strong> — homolog · AdminLTE <?= $ALTE ?> · Bootstrap <?= $BS ?>
  </footer>
</div>

<!-- MODAL: criar/editar cliente (Bootstrap nativo) -->
<div class="modal fade lte-modal" id="lteCliModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-person-plus-fill"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="lteCliModalTitle">Novo cliente</h5>
            <div class="small" style="color:var(--txt3)">Cadastro e permissões de acesso</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteCliId" value="0">
        <div id="lteCliErro" class="alert alert-danger py-2 px-3" style="display:none"></div>

        <div class="lte-sec"><i class="bi bi-person-vcard"></i> Identificação</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nome *</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" class="form-control" id="lteCliNome" placeholder="Nome completo"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">E-mail *</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
              <input type="email" class="form-control" id="lteCliEmail" placeholder="email@dominio.com"></div>
          </div>
        </div>

        <div class="lte-sec"><i class="bi bi-key"></i> Acesso &amp; contato</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Senha</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" class="form-control" id="lteCliSenha" autocomplete="new-password" placeholder="••••••••"></div>
            <div class="form-text" id="lteCliSenhaHelp">Mínimo 8 caracteres.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Telefone</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-telephone"></i></span>
              <input type="text" class="form-control" id="lteCliTelefone" placeholder="(00) 00000-0000"></div>
          </div>
        </div>

        <div class="lte-sec"><i class="bi bi-geo-alt"></i> Endereço</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">CEP</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-mailbox"></i></span>
              <input type="text" class="form-control" id="lteCliCep" placeholder="00000-000"></div>
          </div>
          <div class="col-md-7">
            <label class="form-label">Logradouro</label>
            <input type="text" class="form-control" id="lteCliLogradouro">
          </div>
          <div class="col-md-2">
            <label class="form-label">Número</label>
            <input type="text" class="form-control" id="lteCliNumero">
          </div>
          <div class="col-md-5">
            <label class="form-label">Complemento</label>
            <input type="text" class="form-control" id="lteCliComplemento">
          </div>
          <div class="col-md-4">
            <label class="form-label">Bairro</label>
            <input type="text" class="form-control" id="lteCliBairro">
          </div>
          <div class="col-md-2">
            <label class="form-label">Cidade</label>
            <input type="text" class="form-control" id="lteCliCidade">
          </div>
          <div class="col-md-1">
            <label class="form-label">UF</label>
            <input type="text" class="form-control text-uppercase" id="lteCliEstado" maxlength="2">
          </div>
        </div>

        <div class="lte-sec"><i class="bi bi-shield-lock"></i> Permissões</div>
        <div class="lte-perms">
          <label class="lte-perm" id="lteCliAtivoWrap" for="lteCliAtivo">
            <div class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="lteCliAtivo" checked>
              <span class="form-check-label">Ativo</span>
            </div>
          </label>
          <label class="lte-perm" for="lteCliAdmin">
            <div class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="lteCliAdmin">
              <span class="form-check-label">Administrador</span>
            </div>
          </label>
          <label class="lte-perm" for="lteCliVendedor">
            <div class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="lteCliVendedor">
              <span class="form-check-label">Vendedor</span>
            </div>
          </label>
        </div>
        <div id="lteCliAdminScope" class="lte-inline-form mt-2" style="display:none">
          <div class="small fw-semibold mb-2" style="color:var(--txt2)"><i class="bi bi-sliders me-1"></i>Escopo do administrador</div>
          <div class="d-flex flex-column gap-2">
            <label class="lte-chk mb-0"><input type="radio" name="lteCliAdminScope" value="full" checked> Todas as abas (administração completa)</label>
            <label class="lte-chk mb-0"><input type="radio" name="lteCliAdminScope" value="whatsapp"> Apenas WhatsApp Inbox</label>
            <label class="lte-chk mb-0"><input type="radio" name="lteCliAdminScope" value="instagram"> Apenas Instagram Marketing</label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary px-4" id="lteCliSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: configurar sistema (Bootstrap nativo, multi-aba) -->
<div class="modal fade lte-modal" id="lteSisModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-cpu"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="lteSisModalTitulo">Sistema</h5>
            <div class="small" id="lteSisModalSub" style="color:var(--txt3)">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <ul class="nav nav-tabs lte-tabs" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#lteSisPaneGeral" type="button"><i class="bi bi-sliders me-1"></i>Geral</button></li>
          <li class="nav-item" id="lteSisTabHwLi" style="display:none"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lteSisPaneHw" type="button"><i class="bi bi-rulers me-1"></i>Hardware</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lteSisPaneAlertas" type="button"><i class="bi bi-bell me-1"></i>Alertas</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lteSisPanePol" type="button"><i class="bi bi-sliders2 me-1"></i>Políticas &amp; Padrões</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lteSisPaneFicha" type="button"><i class="bi bi-file-earmark-text me-1"></i>Ficha técnica</button></li>
        </ul>
        <div class="tab-content pt-3">

          <!-- GERAL -->
          <div class="tab-pane fade show active" id="lteSisPaneGeral">
            <div class="lte-sec"><i class="bi bi-pencil-square"></i> Nome no Monitron
              <i class="bi bi-question-circle lte-help" title="Renomeia o sistema na API Monitron (afeta a origem dos dados). Use 'Renomear' para confirmar."></i></div>
            <div class="input-group mb-3">
              <span class="input-group-text"><i class="bi bi-cpu"></i></span>
              <input type="text" class="form-control" id="lteSisNome" placeholder="Nome do sistema na API Monitron">
              <button class="btn btn-outline-info" id="lteSisRenomear" type="button"><i class="bi bi-check-lg me-1"></i>Renomear</button>
            </div>
            <div class="lte-sec"><i class="bi bi-tag"></i> Apelido (alias)
              <i class="bi bi-question-circle lte-help" title="Nome amigável exibido no dashboard dos clientes. Não altera o nome no Monitron."></i></div>
            <div class="input-group mb-3">
              <span class="input-group-text"><i class="bi bi-tag"></i></span>
              <input type="text" class="form-control" id="lteSisAlias" placeholder="Nome amigável no dashboard (não altera Monitron)">
            </div>
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" id="lteSisAtivo">
              <label class="form-check-label" for="lteSisAtivo">Sistema ativo (visível para clientes)
                <i class="bi bi-question-circle lte-help" title="Quando desligado, o sistema fica oculto para os clientes no dashboard."></i></label>
            </div>
            <div class="text-end">
              <button type="button" class="btn btn-primary px-4" id="lteSisSalvar"><i class="bi bi-check-lg me-1"></i>Salvar geral</button>
            </div>
          </div>

          <!-- HARDWARE / MCX -->
          <div class="tab-pane fade" id="lteSisPaneHw">
            <div class="d-flex flex-wrap gap-2 mb-3">
              <span class="badge text-bg-dark">HW: <span id="lteSisHwTipo">—</span></span>
              <span class="badge text-bg-dark">Device: <span id="lteSisHwDevice">—</span></span>
              <span class="badge text-bg-info">Leitura AI01: <span id="lteSisHwAi01">—</span>
                <i class="bi bi-arrow-repeat ms-1" id="lteSisHwRefresh" style="cursor:pointer" title="Atualizar leitura"></i></span>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-md-6">
                <label class="form-label">Reservatório (AI01) <i class="bi bi-question-circle lte-help" title="Indica se a entrada analógica AI01 do dispositivo mede o reservatório superior ou inferior."></i></label>
                <select class="form-select" id="lteSisMcxReserv"><option value="superior">Superior</option><option value="inferior">Inferior</option></select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Rótulo AI01 <i class="bi bi-question-circle lte-help" title="Texto exibido no dashboard para essa leitura. Ex: 'Nível Reservatório Superior'."></i></label>
                <input type="text" class="form-control" id="lteSisMcxLabel" placeholder="Ex: Nível Reservatório Superior">
              </div>
            </div>
            <div class="lte-sec"><i class="bi bi-graph-up-arrow"></i> Calibração (2 pontos)
              <i class="bi bi-question-circle lte-help" title="Converte o valor bruto do sensor (AI01) em altura. Informe dois pares altura↔valor conhecidos para criar a reta de calibração."></i></div>
            <div class="row g-2 align-items-end">
              <div class="col-6 col-md-3"><label class="form-label">Altura 1 (m) <i class="bi bi-question-circle lte-help" title="Altura real medida no ponto 1 (em metros)."></i></label><input type="number" step="any" class="form-control" id="lteSisMcxAlt1"></div>
              <div class="col-6 col-md-3"><label class="form-label">Valor 1 <i class="bi bi-question-circle lte-help" title="Leitura bruta do sensor (AI01) correspondente à Altura 1."></i></label><input type="number" step="any" class="form-control" id="lteSisMcxVal1"></div>
              <div class="col-6 col-md-3"><label class="form-label">Altura 2 (m) <i class="bi bi-question-circle lte-help" title="Altura real medida no ponto 2 (em metros)."></i></label><input type="number" step="any" class="form-control" id="lteSisMcxAlt2"></div>
              <div class="col-6 col-md-3"><label class="form-label">Valor 2 <i class="bi bi-question-circle lte-help" title="Leitura bruta do sensor (AI01) correspondente à Altura 2."></i></label><input type="number" step="any" class="form-control" id="lteSisMcxVal2"></div>
            </div>
            <div class="lte-sec mt-3"><i class="bi bi-box"></i> Reservatório
              <i class="bi bi-question-circle lte-help" title="Geometria do reservatório, usada para converter altura em volume (m³) e calcular autonomia."></i></div>
            <div class="row g-2 align-items-end">
              <div class="col-md-4">
                <label class="form-label">Altura total (m) <i class="bi bi-question-circle lte-help" title="Altura interna total do reservatório (em metros), do fundo até a borda."></i></label>
                <input type="number" step="any" class="form-control" id="lteSisMcxAltTot">
              </div>
              <div class="col-md-4">
                <label class="form-label">Forma <i class="bi bi-question-circle lte-help" title="Formato do reservatório: retangular (lados A×B) ou cilíndrico (raio)."></i></label>
                <div class="btn-group w-100" role="group">
                  <input type="radio" class="btn-check" name="lteSisMcxForma" id="lteSisFormaRet" value="retangular" checked>
                  <label class="btn btn-outline-secondary btn-sm" for="lteSisFormaRet">Retangular</label>
                  <input type="radio" class="btn-check" name="lteSisMcxForma" id="lteSisFormaCil" value="cilindrico">
                  <label class="btn btn-outline-secondary btn-sm" for="lteSisFormaCil">Cilíndrico</label>
                </div>
              </div>
            </div>
            <div class="row g-2 mt-1" id="lteSisDimsRet">
              <div class="col-6"><label class="form-label">Lado A (m)</label><input type="number" step="any" class="form-control" id="lteSisMcxLadoA"></div>
              <div class="col-6"><label class="form-label">Lado B (m)</label><input type="number" step="any" class="form-control" id="lteSisMcxLadoB"></div>
            </div>
            <div class="row g-2 mt-1" id="lteSisDimsCil" style="display:none">
              <div class="col-6"><label class="form-label">Raio (m)</label><input type="number" step="any" class="form-control" id="lteSisMcxRaio"></div>
            </div>
            <div class="text-end mt-3">
              <button type="button" class="btn btn-primary px-4" id="lteSisSalvarMcx"><i class="bi bi-check-lg me-1"></i>Salvar calibração</button>
            </div>
          </div>

          <!-- ALERTAS -->
          <div class="tab-pane fade" id="lteSisPaneAlertas">
            <div class="lte-sec"><i class="bi bi-droplet-half"></i> Limiares de nível (%)
              <i class="bi bi-question-circle lte-help" title="Percentuais que disparam aviso (atenção) e alerta crítico em cada reservatório. O crítico deve ser sempre menor que a atenção."></i></div>
            <div class="row g-2 align-items-end">
              <div class="col-6 col-md-3"><label class="form-label">Sup. atenção <i class="bi bi-question-circle lte-help" title="% do reservatório superior que dispara aviso."></i></label><input type="number" class="form-control" id="lteSisAlSupWarn"></div>
              <div class="col-6 col-md-3"><label class="form-label">Sup. crítico <i class="bi bi-question-circle lte-help" title="% do reservatório superior que dispara alerta crítico (menor que a atenção)."></i></label><input type="number" class="form-control" id="lteSisAlSupCrit"></div>
              <div class="col-6 col-md-3"><label class="form-label">Inf. atenção <i class="bi bi-question-circle lte-help" title="% do reservatório inferior que dispara aviso."></i></label><input type="number" class="form-control" id="lteSisAlInfWarn"></div>
              <div class="col-6 col-md-3"><label class="form-label">Inf. crítico <i class="bi bi-question-circle lte-help" title="% do reservatório inferior que dispara alerta crítico (menor que a atenção)."></i></label><input type="number" class="form-control" id="lteSisAlInfCrit"></div>
            </div>
            <div class="lte-sec mt-3"><i class="bi bi-exclamation-octagon"></i> Detecções
              <i class="bi bi-question-circle lte-help" title="Liga/desliga as detecções automáticas e ajusta seus parâmetros."></i></div>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="lteSisAlVazNot"><label class="form-check-label" for="lteSisAlVazNot">Vazamento noturno <i class="bi bi-question-circle lte-help" title="Detecta consumo de água durante a madrugada (quando deveria ser ~zero)."></i></label></div>
                <div class="input-group input-group-sm mt-1"><span class="input-group-text" title="Vazão mínima em litros/hora para considerar vazamento">L/h</span><input type="number" class="form-control" id="lteSisAlVazNotLh"></div>
              </div>
              <div class="col-md-6">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="lteSisAlVazDia"><label class="form-check-label" for="lteSisAlVazDia">Vazamento diário <i class="bi bi-question-circle lte-help" title="Detecta consumo diário muito acima da média histórica."></i></label></div>
                <div class="input-group input-group-sm mt-1"><span class="input-group-text" title="Multiplicador da média: consumo acima de média × fator dispara alerta">Fator</span><input type="number" step="any" class="form-control" id="lteSisAlVazDiaFator"></div>
              </div>
              <div class="col-md-6">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="lteSisAlBomba"><label class="form-check-label" for="lteSisAlBomba">Falha de bomba <i class="bi bi-question-circle lte-help" title="Alerta quando uma bomba não liga/desliga como esperado."></i></label></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="lteSisAlDados"><label class="form-check-label" for="lteSisAlDados">Dados parados <i class="bi bi-question-circle lte-help" title="Alerta quando o sistema para de enviar leituras (dados congelados)."></i></label></div>
              </div>
              <div class="col-md-6" id="lteSisAlWanSec">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="lteSisAlWan"><label class="form-check-label" for="lteSisAlWan">WAN offline (MikroTik) <i class="bi bi-question-circle lte-help" title="Alerta de queda de internet, disponível quando há MikroTik vinculado ao sistema."></i></label></div>
                <div class="input-group input-group-sm mt-1"><span class="input-group-text" title="Minutos offline antes de disparar o alerta">min</span><input type="number" class="form-control" id="lteSisAlWanMin"></div>
              </div>
            </div>
            <div class="lte-sec mt-3"><i class="bi bi-tools"></i> Janela de manutenção
              <i class="bi bi-question-circle lte-help" title="Durante a janela de manutenção os alertas ficam silenciados para evitar falsos positivos."></i></div>
            <div class="row g-2">
              <div class="col-md-5"><div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" id="lteSisAlManut"><label class="form-check-label" for="lteSisAlManut">Em manutenção</label></div></div>
              <div class="col-md-3"><label class="form-label">Início</label><input type="datetime-local" class="form-control form-control-sm" id="lteSisAlManutIni"></div>
              <div class="col-md-4"><label class="form-label">Fim</label><input type="datetime-local" class="form-control form-control-sm" id="lteSisAlManutFim"></div>
            </div>
            <div class="lte-sec mt-3"><i class="bi bi-hourglass"></i> Capacidade &amp; autonomia
              <i class="bi bi-question-circle lte-help" title="Usados para estimar por quanto tempo a água disponível dura, com base no consumo. Dispara alertas de autonomia baixa."></i></div>
            <div class="row g-2 align-items-end">
              <div class="col-6 col-md-3"><label class="form-label">Cap. sup (m³) <i class="bi bi-question-circle lte-help" title="Capacidade total do reservatório superior em metros cúbicos."></i></label><input type="number" step="any" class="form-control" id="lteSisAlCapSup"></div>
              <div class="col-6 col-md-3"><label class="form-label">Cap. inf (m³) <i class="bi bi-question-circle lte-help" title="Capacidade total do reservatório inferior em metros cúbicos."></i></label><input type="number" step="any" class="form-control" id="lteSisAlCapInf"></div>
              <div class="col-6 col-md-2"><label class="form-label">Consumo/dia <i class="bi bi-question-circle lte-help" title="Consumo médio diário (m³) usado no cálculo de autonomia."></i></label><input type="number" step="any" class="form-control" id="lteSisAlConsumo"></div>
              <div class="col-6 col-md-2"><label class="form-label">Aviso (h) <i class="bi bi-question-circle lte-help" title="Autonomia restante (horas) que dispara aviso."></i></label><input type="number" class="form-control" id="lteSisAlAutAviso"></div>
              <div class="col-6 col-md-2"><label class="form-label">Crítico (h) <i class="bi bi-question-circle lte-help" title="Autonomia restante (horas) que dispara alerta crítico."></i></label><input type="number" class="form-control" id="lteSisAlAutCrit"></div>
            </div>
            <div class="text-end mt-3">
              <button type="button" class="btn btn-primary px-4" id="lteSisSalvarAlertas"><i class="bi bi-bell me-1"></i>Salvar alertas</button>
            </div>
          </div>

          <!-- POLÍTICAS & PADRÕES -->
          <div class="tab-pane fade" id="lteSisPanePol">
            <div class="lte-sec"><i class="bi bi-globe2"></i> Padrões globais
              <i class="bi bi-question-circle lte-help" title="Valores padrão herdados por todos os sistemas que usam o modelo global. Alterar aqui afeta todos os sistemas em herança."></i></div>
            <div class="row g-2 align-items-end">
              <div class="col-6 col-md-3"><label class="form-label">Cooldown (min) <i class="bi bi-question-circle lte-help" title="Tempo mínimo entre dois alertas iguais, evitando spam de notificações."></i></label><input type="number" class="form-control" id="lteSisDefCd"></div>
              <div class="col-6 col-md-2"><label class="form-label">Sup. aviso (%) <i class="bi bi-question-circle lte-help" title="Nível do reservatório superior que dispara aviso (atenção)."></i></label><input type="number" class="form-control" id="lteSisDefSupWarn"></div>
              <div class="col-6 col-md-2"><label class="form-label">Sup. crítico (%) <i class="bi bi-question-circle lte-help" title="Nível do reservatório superior que dispara alerta crítico. Deve ser menor que o aviso."></i></label><input type="number" class="form-control" id="lteSisDefSupCrit"></div>
              <div class="col-6 col-md-2"><label class="form-label">Inf. aviso (%) <i class="bi bi-question-circle lte-help" title="Nível do reservatório inferior que dispara aviso (atenção)."></i></label><input type="number" class="form-control" id="lteSisDefInfWarn"></div>
              <div class="col-6 col-md-3"><label class="form-label">Inf. crítico (%) <i class="bi bi-question-circle lte-help" title="Nível do reservatório inferior que dispara alerta crítico. Deve ser menor que o aviso."></i></label><input type="number" class="form-control" id="lteSisDefInfCrit"></div>
            </div>
            <div class="text-end mt-2">
              <button type="button" class="btn btn-sm btn-outline-info" id="lteSisSalvarDefaults"><i class="bi bi-globe2 me-1"></i>Salvar padrões globais</button>
            </div>

            <div class="lte-sec mt-3"><i class="bi bi-list-check"></i> Políticas por tipo de alerta
              <i class="bi bi-question-circle lte-help" title="Configure cada tipo de alerta individualmente para este sistema. Marque 'Herda global' para usar o modelo padrão."></i></div>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0 lte-pol">
                <thead><tr>
                  <th>Tipo</th>
                  <th class="text-center" title="Liga/desliga este tipo de alerta para o sistema">Ativo</th>
                  <th title="Tempo mínimo (min) entre alertas iguais. Vazio = usa o padrão global">Cooldown</th>
                  <th class="text-center" title="Enviar notificação push">Push</th>
                  <th class="text-center" title="Enviar mensagem por WhatsApp">WhatsApp</th>
                  <th class="text-center" title="Usar a configuração do modelo global em vez de personalizar">Herda global</th>
                </tr></thead>
                <tbody id="lteSisPolTbody"></tbody>
              </table>
            </div>
            <div class="small mt-1" style="color:var(--txt3)"><i class="bi bi-info-circle me-1"></i>Variáveis nos templates: <code>{nome}</code>, <code>{offline_min}</code>, <code>{nivel}</code> etc.</div>
            <div class="text-end mt-2">
              <button type="button" class="btn btn-primary px-4" id="lteSisSalvarPol"><i class="bi bi-check-lg me-1"></i>Salvar políticas deste sistema</button>
            </div>
          </div>

          <!-- FICHA TÉCNICA -->
          <div class="tab-pane fade" id="lteSisPaneFicha">
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Tipo de contrato <i class="bi bi-question-circle lte-help" title="Comodato (equipamento cedido), Locação (alugado) ou Próprio (do condomínio)."></i></label>
                <select class="form-select" id="lteSisFichaTipo"><option value="comodato">Comodato</option><option value="locacao">Locação</option><option value="proprio">Próprio</option></select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Localização do equipamento <i class="bi bi-question-circle lte-help" title="Onde o equipamento está fisicamente instalado no condomínio."></i></label>
                <input type="text" class="form-control" id="lteSisFichaLocal" placeholder="Ex: Casa de bombas — subsolo">
              </div>
              <div class="col-md-6">
                <label class="form-label">Data de instalação <i class="bi bi-question-circle lte-help" title="Data em que o equipamento foi instalado no local."></i></label>
                <input type="date" class="form-control" id="lteSisFichaData">
              </div>
              <div class="col-md-6">
                <label class="form-label">Mensalidade (R$) <i class="bi bi-question-circle lte-help" title="Valor mensal cobrado pelo serviço/equipamento."></i></label>
                <input type="text" class="form-control" id="lteSisFichaMensal" placeholder="0,00">
              </div>
            </div>
            <div id="lteSisFichaComodato" class="mt-2">
              <div class="row g-2 align-items-end">
                <div class="col-md-4">
                  <label class="form-label">Tempo (anos) <i class="bi bi-question-circle lte-help" title="Duração do contrato de comodato em anos."></i></label>
                  <input type="number" class="form-control" id="lteSisFichaTempo" value="2">
                </div>
                <div class="col-md-8">
                  <label class="form-label">Contrato (PDF) <i class="bi bi-question-circle lte-help" title="Anexe o PDF do contrato assinado. O arquivo atual fica disponível para download abaixo."></i></label>
                  <input type="file" class="form-control" id="lteSisFichaFile" accept="application/pdf">
                  <div class="small mt-1" id="lteSisFichaContratoAtual" style="display:none"></div>
                </div>
              </div>
            </div>
            <div class="text-end mt-3">
              <button type="button" class="btn btn-primary px-4" id="lteSisSalvarFicha"><i class="bi bi-check-lg me-1"></i>Salvar ficha</button>
            </div>
          </div>

        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: condomínio (criar/editar) -->
<div class="modal fade lte-modal" id="lteConModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-buildings"></i></span>
          <h5 class="modal-title mb-0" id="lteConModalTitulo">Condomínio</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2">
          <div class="col-md-8"><label class="form-label">Nome <i class="bi bi-question-circle lte-help" title="Nome do condomínio (obrigatório)."></i></label><input type="text" class="form-control" id="lteConNome"></div>
          <div class="col-md-4"><label class="form-label">Nº unidades <i class="bi bi-question-circle lte-help" title="Quantidade de unidades, usada para cálculo de custo por unidade."></i></label><input type="number" class="form-control" id="lteConUnidades"></div>
          <div class="col-md-12"><label class="form-label">Localização <i class="bi bi-question-circle lte-help" title="Endereço ou bairro do condomínio."></i></label><input type="text" class="form-control" id="lteConLocal"></div>
          <div class="col-md-4"><label class="form-label">Tipo <i class="bi bi-question-circle lte-help" title="Comodato (equipamento cedido, com prazo) ou Compra."></i></label><select class="form-select" id="lteConTipo"><option value="comodato">Comodato</option><option value="compra">Compra</option></select></div>
          <div class="col-md-4" id="lteConTempoWrap"><label class="form-label">Tempo (anos) <i class="bi bi-question-circle lte-help" title="Duração do comodato em anos (define o vencimento a partir da data de instalação)."></i></label><input type="number" class="form-control" id="lteConTempo" value="2"></div>
          <div class="col-md-4"><label class="form-label">Data de instalação <i class="bi bi-question-circle lte-help" title="Data base do contrato; usada para calcular o vencimento do comodato."></i></label><input type="date" class="form-control" id="lteConData"></div>
          <div class="col-md-4"><label class="form-label">Mensalidade (R$) <i class="bi bi-question-circle lte-help" title="Valor mensal cobrado deste condomínio."></i></label><input type="text" class="form-control" id="lteConMensal" placeholder="0,00"></div>
          <div class="col-md-4"><label class="form-label">Índice de reajuste <i class="bi bi-question-circle lte-help" title="Índice usado como referência para reajustes (IGP-M, IPCA, INPC) ou nenhum."></i></label><select class="form-select" id="lteConIndice"><option value="igpm">IGP-M</option><option value="ipca">IPCA</option><option value="inpc">INPC</option><option value="nenhum">Nenhum</option></select></div>
          <div class="col-md-4"><label class="form-label">Plano <i class="bi bi-question-circle lte-help" title="Plano de funcionalidades atribuído ao condomínio."></i></label><select class="form-select" id="lteConPlano"><option value="">— Sem plano —</option></select></div>
          <div class="col-md-12">
            <label class="form-label">Contrato (PDF/JPG/PNG) <i class="bi bi-question-circle lte-help" title="Documento do contrato. Máx. 10 MB."></i></label>
            <input type="file" class="form-control" id="lteConFile" accept="application/pdf,image/*">
            <div class="small mt-1" id="lteConContratoAtual" style="display:none"></div>
          </div>
        </div>
        <div class="lte-sec mt-3"><i class="bi bi-cpu"></i> Sistemas vinculados
          <i class="bi bi-question-circle lte-help" title="Marque os sistemas Monitron que pertencem a este condomínio."></i></div>
        <div class="lte-checklist" id="lteConSistemas" style="max-height:180px"><div class="small" style="color:var(--txt3)">Carregando…</div></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary px-4" id="lteConSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: detalhe do condomínio (responsáveis + bombas) -->
<div class="modal fade lte-modal" id="lteConDetModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-people"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="lteConDetTitulo">Condomínio</h5>
            <div class="small" id="lteConDetSub" style="color:var(--txt3)">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <ul class="nav nav-tabs lte-tabs" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#lteConDetResp" type="button"><i class="bi bi-person-vcard me-1"></i>Responsáveis</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lteConDetBombas" type="button"><i class="bi bi-fan me-1"></i>Bombas</button></li>
        </ul>
        <div class="tab-content pt-3">
          <!-- RESPONSÁVEIS -->
          <div class="tab-pane fade show active" id="lteConDetResp">
            <div class="d-flex justify-content-end mb-2"><button class="btn btn-sm btn-outline-info" id="lteRespNovo"><i class="bi bi-plus-lg me-1"></i>Novo responsável</button></div>
            <div id="lteRespForm" class="lte-inline-form mb-2" style="display:none">
              <input type="hidden" id="lteRespId">
              <div class="row g-2">
                <div class="col-md-8"><label class="form-label">Nome</label><input type="text" class="form-control form-control-sm" id="lteRespNome"></div>
                <div class="col-md-4"><label class="form-label">Cargo</label><select class="form-select form-select-sm" id="lteRespCargo"><option value="sindico">Síndico</option><option value="vice_sindico">Vice-síndico</option><option value="administradora">Administradora</option><option value="zelador">Zelador</option><option value="conselheiro">Conselheiro</option><option value="outro">Outro</option></select></div>
                <div class="col-md-4"><label class="form-label">Telefone</label><input type="text" class="form-control form-control-sm" id="lteRespTel"></div>
                <div class="col-md-5"><label class="form-label">E-mail</label><input type="email" class="form-control form-control-sm" id="lteRespEmail"></div>
                <div class="col-md-3"><label class="form-label">CPF</label><input type="text" class="form-control form-control-sm" id="lteRespCpf"></div>
                <div class="col-md-6"><label class="form-label">Início do mandato <i class="bi bi-question-circle lte-help" title="Data de início do mandato do responsável (síndico, conselheiro, etc.)."></i></label><input type="date" class="form-control form-control-sm" id="lteRespMandatoIni"></div>
                <div class="col-md-6"><label class="form-label">Fim do mandato <i class="bi bi-question-circle lte-help" title="Data prevista de término do mandato."></i></label><input type="date" class="form-control form-control-sm" id="lteRespMandatoFim"></div>
              </div>
              <div class="text-end mt-2">
                <button class="btn btn-sm btn-outline-secondary" id="lteRespCancelar">Cancelar</button>
                <button class="btn btn-sm btn-primary" id="lteRespSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
              </div>
            </div>
            <div id="lteRespLista"></div>
          </div>
          <!-- BOMBAS -->
          <div class="tab-pane fade" id="lteConDetBombas">
            <div class="d-flex justify-content-end mb-2"><button class="btn btn-sm btn-outline-info" id="lteBombaNovo"><i class="bi bi-plus-lg me-1"></i>Nova bomba</button></div>
            <div id="lteBombaForm" class="lte-inline-form mb-2" style="display:none">
              <input type="hidden" id="lteBombaId">
              <div class="row g-2">
                <div class="col-md-2"><label class="form-label">Posição</label><input type="number" class="form-control form-control-sm" id="lteBombaPos" value="1"></div>
                <div class="col-md-6"><label class="form-label">Descrição</label><input type="text" class="form-control form-control-sm" id="lteBombaDesc"></div>
                <div class="col-md-4"><label class="form-label">Sistema</label><select class="form-select form-select-sm" id="lteBombaSistema"><option value="">— Nenhum —</option></select></div>
                <div class="col-md-4"><label class="form-label">Marca</label><input type="text" class="form-control form-control-sm" id="lteBombaMarca"></div>
                <div class="col-md-4"><label class="form-label">Modelo</label><input type="text" class="form-control form-control-sm" id="lteBombaModelo"></div>
                <div class="col-md-4"><label class="form-label">Nº série</label><input type="text" class="form-control form-control-sm" id="lteBombaSerie"></div>
                <div class="col-md-3"><label class="form-label">Potência (CV)</label><input type="number" step="any" class="form-control form-control-sm" id="lteBombaPot"></div>
                <div class="col-md-3"><label class="form-label">Corrente (A)</label><input type="number" step="any" class="form-control form-control-sm" id="lteBombaCorr"></div>
                <div class="col-md-3"><label class="form-label">Tensão (V)</label><input type="number" class="form-control form-control-sm" id="lteBombaTensao"></div>
                <div class="col-md-3"><label class="form-label">Ano fab.</label><input type="number" class="form-control form-control-sm" id="lteBombaAno"></div>
                <div class="col-md-12"><label class="form-label">Foto (JPG/PNG)</label><input type="file" class="form-control form-control-sm" id="lteBombaFoto" accept="image/*"></div>
              </div>
              <div class="text-end mt-2">
                <button class="btn btn-sm btn-outline-secondary" id="lteBombaCancelar">Cancelar</button>
                <button class="btn btn-sm btn-primary" id="lteBombaSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
              </div>
            </div>
            <div id="lteBombaLista"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-info" id="lteConDetRelatorio"><i class="bi bi-file-earmark-text me-1"></i>Relatório de Documentação</button>
        <button type="button" class="btn btn-outline-secondary ms-auto" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: QR Code da bomba -->
<div class="modal fade lte-modal" id="lteBombaQrModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-qr-code"></i></span>
          <h5 class="modal-title mb-0" id="lteBombaQrTitulo">QR Code</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body text-center">
        <p class="small mb-3" style="color:var(--txt3)">Escaneie para acessar a ficha do equipamento · etiqueta <strong>80×50 mm</strong></p>
        <div id="lteBombaQrWrap" class="d-flex justify-content-center align-items-center" style="min-height:220px"></div>
        <div class="input-group input-group-sm mt-3">
          <input type="text" class="form-control" id="lteBombaQrUrl" readonly placeholder="URL do QR">
          <button class="btn btn-outline-info" type="button" id="lteBombaQrCopy" title="Copiar link"><i class="bi bi-clipboard"></i></button>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary" id="lteBombaQrPrintEtiqueta"><i class="bi bi-printer me-1"></i>Imprimir etiqueta</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: registro de manutenção -->
<div class="modal fade lte-modal" id="lteManutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-tools"></i></span>
          <h5 class="modal-title mb-0" id="lteManutModalTitulo">Registrar Manutenção</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteMnId">
        <div class="row g-2">
          <div class="col-md-6"><label class="form-label">Sistema *</label><select class="form-select form-select-sm" id="lteMnSistema"></select></div>
          <div class="col-md-6"><label class="form-label">Tipo *</label><select class="form-select form-select-sm" id="lteMnTipo"><option value="corretiva">Corretiva</option><option value="preventiva">Preventiva</option><option value="inspecao">Inspeção</option><option value="outro">Outro</option></select></div>
          <div class="col-12"><label class="form-label">Equipamento *</label><input type="text" class="form-control form-control-sm" id="lteMnEquipamento" placeholder="Ex.: Bomba 1, Sensor de nível…"></div>
          <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control form-control-sm" id="lteMnDescricao" rows="2"></textarea></div>
          <div class="col-md-6"><label class="form-label">Técnico responsável</label><input type="text" class="form-control form-control-sm" id="lteMnTecnico"></div>
          <div class="col-md-6"><label class="form-label">Fornecedor</label><select class="form-select form-select-sm" id="lteMnFornecedor"><option value="">— Nenhum —</option></select></div>
          <div class="col-md-4"><label class="form-label">Custo (R$)</label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="lteMnCusto"></div>
          <div class="col-md-4"><label class="form-label">Data início *</label><input type="date" class="form-control form-control-sm" id="lteMnDataInicio"></div>
          <div class="col-md-4"><label class="form-label">Data fim</label><input type="date" class="form-control form-control-sm" id="lteMnDataFim"></div>
          <div class="col-md-6"><label class="form-label">Próxima prevista</label><input type="date" class="form-control form-control-sm" id="lteMnProxima"></div>
          <div class="col-12">
            <label class="form-label">Foto (JPG/PNG, máx 8 MB)</label>
            <div id="lteMnFotoAtual" class="small mb-1" style="display:none"></div>
            <input type="file" class="form-control form-control-sm" id="lteMnFotoFile" accept=".jpg,.jpeg,.png,.webp">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary px-4" id="lteMnSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: fornecedor -->
<div class="modal fade lte-modal" id="lteFornModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <span class="lte-modal-icon"><i class="bi bi-building"></i></span>
        <h5 class="modal-title mb-0" id="lteFornModalTitulo">Fornecedor / Técnico</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteFId">
        <div class="row g-2">
          <div class="col-12"><label class="form-label">Nome *</label><input type="text" class="form-control form-control-sm" id="lteFNome"></div>
          <div class="col-md-6"><label class="form-label">Tipo</label><select class="form-select form-select-sm" id="lteFTipo"><option value="empresa">Empresa</option><option value="tecnico">Técnico (CLT)</option><option value="autonomo">Autônomo</option></select></div>
          <div class="col-md-6"><label class="form-label">CNPJ / CPF</label><input type="text" class="form-control form-control-sm" id="lteFCnpj"></div>
          <div class="col-md-6"><label class="form-label">Especialidade</label><input type="text" class="form-control form-control-sm" id="lteFEspec"></div>
          <div class="col-md-6"><label class="form-label">Telefone</label><input type="text" class="form-control form-control-sm" id="lteFTel"></div>
          <div class="col-12"><label class="form-label">E-mail</label><input type="email" class="form-control form-control-sm" id="lteFEmail"></div>
          <div class="col-12"><label class="form-label">Observações</label><textarea class="form-control form-control-sm" id="lteFObs" rows="2"></textarea></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="lteFSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: tipo de manutenção -->
<div class="modal fade lte-modal" id="lteTipoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title mb-0" id="lteTipoModalTitulo">Tipo de Manutenção</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteMtId">
        <div class="row g-2">
          <div class="col-12"><label class="form-label">Nome *</label><input type="text" class="form-control form-control-sm" id="lteMtNome"></div>
          <div class="col-md-6"><label class="form-label">Slug</label><input type="text" class="form-control form-control-sm" id="lteMtSlug"></div>
          <div class="col-md-6"><label class="form-label">Intervalo (meses)</label><input type="number" min="1" max="120" class="form-control form-control-sm" id="lteMtIntervalo"></div>
          <div class="col-md-6"><label class="form-label">Custo padrão (R$)</label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="lteMtCusto"></div>
          <div class="col-md-6 d-flex align-items-end"><label class="form-check"><input type="checkbox" class="form-check-input" id="lteMtAtivo" checked> Ativo</label></div>
          <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control form-control-sm" id="lteMtDescricao" rows="2"></textarea></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="lteMtSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: plano de manutenção -->
<div class="modal fade lte-modal" id="ltePlanoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title mb-0" id="ltePlanoModalTitulo">Plano de Manutenção</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteMcId">
        <div class="row g-2">
          <div class="col-12"><label class="form-label">Condomínio *</label><select class="form-select form-select-sm" id="lteMcCond"></select></div>
          <div class="col-12"><label class="form-label">Tipo *</label><select class="form-select form-select-sm" id="lteMcTipo"></select></div>
          <div class="col-md-6"><label class="form-label">Próxima data</label><input type="date" class="form-control form-control-sm" id="lteMcProxima"></div>
          <div class="col-md-6"><label class="form-label">Custo personalizado (R$)</label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="lteMcCusto" placeholder="Usar padrão do tipo"></div>
          <div class="col-md-6"><label class="form-check"><input type="checkbox" class="form-check-input" id="lteMcAutoLancar" checked> Lançamento automático</label></div>
          <div class="col-md-6"><label class="form-check"><input type="checkbox" class="form-check-input" id="lteMcAtivo" checked> Ativo</label></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="lteMcSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: executar manutenção agendada -->
<div class="modal fade lte-modal" id="lteExecModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title mb-0">Executar Manutenção</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteMeId">
        <div id="lteMeInfo" class="small mb-3 p-2 rounded" style="background:var(--bg3);color:var(--txt2)"></div>
        <div class="mb-2"><label class="form-label">Data de realização *</label><input type="date" class="form-control form-control-sm" id="lteMeData"></div>
        <div class="mb-2"><label class="form-label">Observação</label><input type="text" class="form-control form-control-sm" id="lteMeObs"></div>
        <p class="small mb-0" style="color:var(--txt3)">Cria registro no histórico, lança custo financeiro e calcula próxima data.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="lteMeConfirmar"><i class="bi bi-check-lg me-1"></i>Confirmar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: agenda Monitron -->
<div class="modal fade lte-modal" id="lteMonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title mb-0">Configurar — <span id="lteMonSisNome" style="color:var(--cyan)">…</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteMonCodigo">
        <div class="mb-2"><label class="form-label">Tipo de Manutenção</label><select class="form-select form-select-sm" id="lteMonTipo"></select>
          <div id="lteMonTipoCustomWrap" style="display:none" class="mt-2">
            <input type="number" min="1" class="form-control form-control-sm" id="lteMonTipoCustom" placeholder="Código numérico Monitron">
            <span class="small" style="color:var(--txt3)">Código fornecido pela Monitron.</span>
          </div>
        </div>
        <div class="mb-2"><label class="form-label">Período (meses)</label><input type="number" min="1" max="120" class="form-control form-control-sm" id="lteMonPeriodo"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="lteMonSalvar"><i class="bi bi-check-lg me-1"></i>Configurar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: leitura manual hidrômetro -->
<div class="modal fade lte-modal" id="lteHidroModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title mb-0">Leitura Manual do Hidrômetro</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="small" style="color:var(--txt2)">Use quando o sensor está inativo. A leitura será registrada no histórico.</p>
        <div class="mb-2"><label class="form-label">Leitura (m³) *</label><input type="number" step="0.001" min="0" class="form-control form-control-sm" id="lteHmLeitura"></div>
        <div class="mb-2"><label class="form-label">Data e hora *</label><input type="datetime-local" class="form-control form-control-sm" id="lteHmData"></div>
        <div class="mb-2"><label class="form-label">Observação</label><input type="text" class="form-control form-control-sm" id="lteHmObs"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="lteHmSalvar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: renomear condomínio / local (Bootstrap nativo) -->
<div class="modal fade lte-modal" id="lteLocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-geo-alt"></i></span>
          <div>
            <h5 class="modal-title mb-0">Renomear condomínio</h5>
            <div class="small" id="lteLocModalSub" style="color:var(--txt3)">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Novo nome <i class="bi bi-question-circle lte-help" title="Renomeia o local (condomínio) na API Monitron. Reflete em todos os sistemas vinculados."></i></label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
          <input type="text" class="form-control" id="lteLocNome" placeholder="Nome do condomínio">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary px-4" id="lteLocSalvar"><i class="bi bi-check-lg me-1"></i>Renomear</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: detalhe do chamado (Bootstrap nativo) -->
<div class="modal fade lte-modal" id="lteChamModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-ticket-detailed"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="lteChamTitulo">Chamado</h5>
            <div class="small" id="lteChamSub" style="color:var(--txt3)">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div id="lteChamMeta" class="d-flex flex-wrap gap-2 mb-3"></div>
        <div class="lte-sec"><i class="bi bi-sliders"></i> Status &amp; atribuição</div>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
          <select class="form-select form-select-sm" id="lteChamStatus" style="width:auto">
            <option value="aberto">Aberto</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando">Aguardando</option>
            <option value="resolvido">Resolvido</option>
            <option value="fechado">Fechado</option>
          </select>
          <button class="btn btn-sm btn-primary" id="lteChamSalvarStatus"><i class="bi bi-check-lg me-1"></i>Salvar status</button>
        </div>
        <div class="lte-sec"><i class="bi bi-chat-dots"></i> Conversa</div>
        <div id="lteChamThread" class="lte-chat"></div>
        <div class="mt-3">
          <textarea class="form-control" id="lteChamResposta" rows="2" placeholder="Escreva uma resposta…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary px-4" id="lteChamResponder"><i class="bi bi-send me-1"></i>Responder</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: registrar pagamento (Bootstrap nativo) -->
<div class="modal fade lte-modal" id="lteFinPagModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-cash-coin"></i></span>
          <div>
            <h5 class="modal-title mb-0">Registrar pagamento</h5>
            <div class="small" id="lteFinPagSub" style="color:var(--txt3)">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="lteFinPagId" value="0">
        <div id="lteFinPagErro" class="alert alert-danger py-2 px-3" style="display:none"></div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Data do pagamento *</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
              <input type="date" class="form-control" id="lteFinPagData"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Valor pago</label>
            <div class="input-group"><span class="input-group-text">R$</span>
              <input type="number" step="0.01" class="form-control" id="lteFinPagValor" placeholder="Valor da cobrança"></div>
            <div class="form-text">Deixe vazio para usar o valor da cobrança.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Forma de pagamento</label>
            <select class="form-select" id="lteFinPagForma">
              <option value="">—</option>
              <option>PIX</option><option>Boleto</option><option>Transferência</option>
              <option>Dinheiro</option><option>Cartão</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Observação</label>
            <input type="text" class="form-control" id="lteFinPagObs" placeholder="Opcional">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success px-4" id="lteFinPagSalvar"><i class="bi bi-check-lg me-1"></i>Confirmar pagamento</button>
      </div>
    </div>
  </div>
</div>

<div id="toastContainer"></div>

<?php include __DIR__ . '/includes/admin_lte_partials/modals_config.php'; ?>
<?php include __DIR__ . '/includes/admin_lte_partials/modals_rede.php'; ?>
<?php include __DIR__ . '/includes/admin_lte_partials/modals_whatsapp.php'; ?>
<?php include __DIR__ . '/includes/admin_lte_partials/modals_orcamento.php'; ?>
<?php include __DIR__ . '/includes/admin_lte_partials/modals_sistema.php'; ?>

<!-- Bootstrap + AdminLTE (chrome) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@<?= $BS ?>/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@<?= $ALTE ?>/dist/js/adminlte.min.js"></script>

<!-- Helpers mínimos (compatíveis com admin-instagram.js) — substituem o admin-main.js acoplado -->
<script>
  let _csrfToken = '';
  window.AQ_PILOT_LTE = <?= (defined('APP_ENV') && APP_ENV !== 'production') ? 'true' : 'false' ?>;
  /** URL do painel do cliente (legado ou piloto LTE conforme ambiente). */
  function aqDashPage(tipoCodigo) {
    const mcx = [11, 62].includes(Number(tipoCodigo));
    if (window.AQ_PILOT_LTE) return mcx ? 'dashboard_nivel_lte.php' : 'dashboard_lte.php';
    return mcx ? 'dashboard_nivel.php' : 'dashboard.php';
  }
  function aqDashHref(codigo, tipoCodigo) {
    return aqDashPage(tipoCodigo) + '?sistema=' + encodeURIComponent(codigo);
  }
  async function api(action, opts = {}) {
    const headers = { ...(opts.headers || {}) };
    if ((opts.method || 'GET').toUpperCase() === 'POST' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
    const r = await fetch('api/?action=' + action, { credentials: 'include', cache: 'no-store', ...opts, headers });
    if (!r.ok) {
      let errMsg = r.statusText;
      try { const j = await r.json(); if (j && j.error) errMsg = j.error; } catch (e) {}
      console.error('API error', action, r.status, errMsg);
      return { error: errMsg };
    }
    return r.json().catch(() => ({}));
  }
  async function post(action, body) {
    return api(action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
  }
  function esc(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function toast(msg, t = '') {
    if (t === 'success') t = 'ok';
    if (t === 'error') t = 'err';
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    d.className = 'toast-item ' + (t || '');
    d.textContent = msg;
    c.appendChild(d);
    setTimeout(() => d.remove(), 3500);
  }
  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (el.classList.contains('modal') && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(el).show();
      return;
    }
    el.classList.add('show');
    document.body.classList.add('lte-modal-open');
  }
  function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (el.classList.contains('modal') && typeof bootstrap !== 'undefined') {
      const inst = bootstrap.Modal.getInstance(el);
      if (inst) { inst.hide(); return; }
    }
    el.classList.remove('show');
    if (!document.querySelector('.modal.show')) {
      document.body.classList.remove('lte-modal-open');
    }
  }
  async function logout() { try { await fetch('api/?action=logout', { credentials: 'include' }); } catch (e) {} location.href = 'login.php'; }

  /** Navegação entre seções do piloto. */
  let _igCarregado = false;
  const LTE_ALLOWED_TABS = <?= json_encode($allowedTabs, JSON_UNESCAPED_UNICODE) ?>;
  function switchTab(name) {
    if (LTE_ALLOWED_TABS.length && !LTE_ALLOWED_TABS.includes(name)) {
      toast('Sem permissão para esta área do painel', 'error');
      name = LTE_ALLOWED_TABS[0] || 'visaogeral';
    }
    document.querySelectorAll('[data-section]').forEach((s) => { s.style.display = 'none'; });
    const sec = document.getElementById('sec-' + name);
    if (sec) {
      sec.style.display = 'block';
    } else {
      toast('Módulo "' + name + '" ainda não migrado neste piloto', '');
      // volta para visão geral para não deixar tela vazia
      document.getElementById('sec-visaogeral').style.display = 'block';
      name = 'visaogeral';
    }
    document.querySelectorAll('.sidebar-menu .nav-link').forEach((a) => a.classList.remove('active'));
    document.querySelector('.sidebar-menu .nav-link[data-tab="' + name + '"]')?.classList.add('active');
    if (name === 'instagram' && window.LteIg) {
      LteIg.init();
      _igCarregado = true;
    }
    if (name === 'blog' && typeof blogLoadPosts === 'function') {
      blogLoadPosts();
    }
    if (name === 'parceiros' && typeof parceiroInit === 'function') {
      parceiroInit();
    }
    if (name === 'clientes' && window.LteClientes) {
      LteClientes.init();
    }
    if (name === 'admins' && window.LteAdmins) {
      LteAdmins.init();
    }
    if (name === 'financeiro' && window.LteFin) {
      LteFin.init();
    }
    if (name === 'chamados' && window.LteCham) {
      LteCham.init();
    }
    if (name === 'sistemas' && window.LteSis) {
      LteSis.init();
    }
    if (name === 'config' && window.LteCfg) {
      LteCfg.init();
    }
    if (name === 'contratos' && window.LteCon) {
      LteCon.init();
    }
    if (name === 'manutencao' && window.LteManut) {
      LteManut.init();
    }
    if (name === 'historico' && window.LteHist) {
      LteHist.init();
    }
    if (name === 'whatsapp' && window.LteWa) {
      LteWa.init();
    }
    if (name === 'orcamento' && window.LteOrc) {
      LteOrc.init();
    }
    if (name === 'planos' && window.LteSis) {
      LteSis.initPlanos();
    }
    if (name === 'perfis' && window.LteSis) {
      LteSis.initPerfis();
    }
    if (name === 'auditoria' && window.LteSis) {
      LteSis.initAuditoria();
    }
    if (name === 'seguranca' && window.LteSis) {
      LteSis.initSeguranca();
    }
    if (name === 'visaogeral' && window.LteVg) {
      LteVg.init();
      LteVg.onTabShow?.();
    }
    if (name === 'rede' && window.LteRede) {
      LteRede.init();
    } else if (window.LteRede) {
      LteRede.stopRefresh();
    }
  }

  // Bootstrap leve: pega o CSRF (sessão já validada pelo guard server-side).
  (async () => {
    try {
      const me = await api('me');
      if (me && me.csrf) _csrfToken = me.csrf;
    } catch (e) { console.warn('me() falhou', e); }
    // abre Instagram direto se a URL pedir
    if ((location.hash || '').startsWith('#instagram')) switchTab('instagram');
    else if (window.LteVg) LteVg.init();
  })();
</script>

<script src="assets/vendor/gridstack.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script src="assets/js/admin-vg-layout.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-visaogeral-core.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-visaogeral.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<!-- Chart.js (algumas métricas) + lógica real da aba Instagram -->
<script src="assets/vendor/chart.umd.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script src="assets/js/admin-instagram.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-instagram.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-blog.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-parceiros.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-clientes.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-admins.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-fin.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-chamados.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-sistemas.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-config.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/vendor/qrcode.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script src="assets/js/admin-lte-contratos.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-manutencao.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-historico.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-whatsapp-inbox.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-whatsapp.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-orc.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-sistema.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-rede.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script src="assets/js/admin-lte-rede.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
</body>
</html>
