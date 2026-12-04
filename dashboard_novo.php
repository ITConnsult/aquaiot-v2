<?php
/**
 * AquaIOT — Dashboard do sistema (versão nova, em avaliação).
 * Mesmas APIs e permissões do dashboard.php; só a apresentação muda.
 * O dashboard.php continua sendo o oficial até a aprovação desta tela.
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
$uNome   = (string) ($_SESSION['aq_nome'] ?? 'Usuário');
$isAdmin = !empty($_SESSION['aq_admin']);
session_write_close();
$onlineMax = (int) (($_ENV['AQUAIOT_ONLINE_MAX_MIN'] ?? 60) ?: 60);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Monitoramento</title>
<link rel="manifest" href="/aquaiot-v2/manifest.json">
<meta name="theme-color" content="#0284c7">
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=5">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=5">
<script>
(function () {
  var t = null; try { t = localStorage.getItem('aq_tema'); } catch (e) {}
  if (t !== 'light' && t !== 'dark') t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', t);
})();
</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
:root, [data-theme="light"] {
  color-scheme: light;
  --bg: #f9fafb; --card: #ffffff; --ring: rgba(3,7,18,.07); --rim: #e5e7eb; --head: #f9fafb;
  --txt: #030712; --txt2: #6b7280; --txt3: #9ca3af;
  --primary: #0284c7; --primary-soft: rgba(14,165,233,.1);
  --ok: #16a34a; --ok-soft: rgba(22,163,74,.1);
  --warn: #d97706; --warn-soft: rgba(217,119,6,.1);
  --crit: #dc2626; --crit-soft: rgba(220,38,38,.1);
  --water1: #38bdf8; --water2: #0284c7; --tank: #f1f5f9; --shadow: 0 1px 2px rgba(3,7,18,.05);
}
[data-theme="dark"] {
  color-scheme: dark;
  --bg: #030712; --card: #111827; --ring: rgba(255,255,255,.1); --rim: rgba(255,255,255,.1); --head: rgba(255,255,255,.03);
  --txt: #ffffff; --txt2: #9ca3af; --txt3: #6b7280;
  --primary: #38bdf8; --primary-soft: rgba(56,189,248,.12);
  --ok: #4ade80; --ok-soft: rgba(74,222,128,.12);
  --warn: #fbbf24; --warn-soft: rgba(251,191,36,.12);
  --crit: #f87171; --crit-soft: rgba(248,113,113,.12);
  --water1: #38bdf8; --water2: #0369a1; --tank: #1f2937; --shadow: none;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
html { background: var(--bg); }
body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--txt); font-size: 14px; -webkit-font-smoothing: antialiased; min-height: 100vh; }
a { color: inherit; }
.ico { width: 20px; height: 20px; flex-shrink: 0; }
.mono { font-family: 'JetBrains Mono', monospace; }

/* Barra superior */
.top { position: sticky; top: 0; z-index: 50; background: var(--card); border-bottom: 1px solid var(--rim); box-shadow: var(--shadow); }
.top-in { max-width: 80rem; margin: 0 auto; height: 64px; display: flex; align-items: center; gap: 1rem; padding: 0 1.5rem; }
.brand { display: flex; align-items: center; gap: .6rem; text-decoration: none; font-weight: 800; letter-spacing: .02em; }
.brand img { width: 32px; height: 32px; object-fit: contain; }
.brand span b { color: var(--primary); }
.sel { position: relative; }
.sel select {
  appearance: none; -webkit-appearance: none; font: inherit; font-weight: 600; color: var(--txt); background: var(--head);
  border: none; box-shadow: inset 0 0 0 1px var(--ring); border-radius: .5rem; padding: .5rem 2.25rem .5rem .85rem; cursor: pointer; max-width: 22rem;
}
.sel svg { position: absolute; right: .6rem; top: 50%; transform: translateY(-50%); pointer-events: none; color: var(--txt3); width: 18px; height: 18px; }
.sp { flex: 1; }
.tbtn { display: inline-flex; align-items: center; gap: .4rem; height: 36px; padding: 0 .6rem; border-radius: .5rem; border: none; background: none; color: var(--txt2); cursor: pointer; font: inherit; font-size: .8125rem; font-weight: 500; text-decoration: none; }
.tbtn:hover { background: var(--head); color: var(--txt); }
[data-theme="light"] .i-sun, [data-theme="dark"] .i-moon { display: none; }
.av { width: 32px; height: 32px; border-radius: 9999px; background: #111827; color: #fff; font-weight: 600; font-size: .75rem; display: inline-flex; align-items: center; justify-content: center; }
[data-theme="dark"] .av { background: #374151; }

/* Conteúdo */
main { max-width: 80rem; margin: 0 auto; padding: 2rem 1.5rem 4rem; }
.head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
.head h1 { font-size: 1.875rem; font-weight: 700; letter-spacing: -.025em; }
.head p { color: var(--txt2); margin-top: .3rem; }
.pill { display: inline-flex; align-items: center; gap: .45rem; font-size: .8125rem; font-weight: 600; padding: .3rem .7rem; border-radius: 9999px; }
.pill i { width: 8px; height: 8px; border-radius: 9999px; background: currentColor; }
.pill.on { color: var(--ok); background: var(--ok-soft); }
.pill.on i { box-shadow: 0 0 0 0 currentColor; animation: pulse 2s infinite; }
.pill.off { color: var(--crit); background: var(--crit-soft); }
.pill.wait { color: var(--txt2); background: var(--head); }
@keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(22,163,74,.5); } 70% { box-shadow: 0 0 0 7px rgba(22,163,74,0); } 100% { box-shadow: 0 0 0 0 rgba(22,163,74,0); } }
.upd { display: flex; align-items: center; gap: .75rem; color: var(--txt2); font-size: .8125rem; }
.btn { display: inline-flex; align-items: center; gap: .4rem; font: inherit; font-size: .8125rem; font-weight: 600; border: none; border-radius: .5rem; padding: .45rem .75rem; cursor: pointer; background: var(--card); color: var(--txt); box-shadow: var(--shadow), inset 0 0 0 1px var(--ring); }
.btn:hover { background: var(--head); }
.btn .ico { width: 16px; height: 16px; }
.girando .ico { animation: gira 1s linear infinite; }
@keyframes gira { to { transform: rotate(360deg); } }

.alerta { display: flex; gap: .9rem; align-items: flex-start; border-radius: .75rem; padding: 1rem 1.25rem; margin-bottom: 1.5rem; background: var(--crit-soft); box-shadow: inset 0 0 0 1px rgba(220,38,38,.25); color: var(--crit); }
.alerta strong { display: block; color: var(--txt); font-size: .9375rem; }
.alerta span { display: block; color: var(--txt2); margin-top: .2rem; line-height: 1.5; }

.grid { display: grid; gap: 1.5rem; }
.g-top { grid-template-columns: repeat(2, minmax(0, 1fr)) minmax(16rem, .9fr); }
.g-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
@media (max-width: 1100px) { .g-top { grid-template-columns: repeat(2, minmax(0, 1fr)); } .g-top .lateral { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 1.5rem; } }
.grid > *, .lateral > * { min-width: 0; }
@media (max-width: 720px) {
  .g-top, .g-2, .g-top .lateral { grid-template-columns: 1fr; }
  .head h1 { font-size: 1.5rem; }
  .top-in { padding: 0 .75rem; gap: .35rem; }
  main { padding: 1.25rem 1rem 3rem; }
  .brand span, .tbtn .txt { display: none; }
  .sel select { max-width: 12rem; padding-right: 2rem; }
  #lnkClassico, .lnk-admin { display: none; }
  .tq { grid-template-columns: 6.5rem 1fr; gap: 1rem; }
  .tank { width: 6.5rem; height: 10rem; }
  .tank .pct { font-size: 1.4rem; }
  .big { font-size: 1.6rem; }
  .resumo { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .bombas { grid-template-columns: 1fr; }
}
.card { background: var(--card); border-radius: .75rem; box-shadow: var(--shadow), 0 0 0 1px var(--ring); }
.card-h { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--rim); }
.card-h h2 { font-size: 1rem; font-weight: 600; display: flex; align-items: center; gap: .55rem; }
.card-h h2 .ico { color: var(--primary); }
.card-b { padding: 1.25rem; }
.lateral { display: flex; flex-direction: column; gap: 1.5rem; }
.sec-t { font-size: 1.125rem; font-weight: 600; margin: 2.25rem 0 1rem; }
.vazio { color: var(--txt3); font-size: .875rem; padding: .5rem 0; }
.badge { font-size: .75rem; font-weight: 600; padding: .15rem .55rem; border-radius: .375rem; white-space: nowrap; }
.b-ok { color: var(--ok); background: var(--ok-soft); }
.b-warn { color: var(--warn); background: var(--warn-soft); }
.b-crit { color: var(--crit); background: var(--crit-soft); }
.b-mut { color: var(--txt2); background: var(--head); box-shadow: inset 0 0 0 1px var(--rim); }

/* Reservatório */
.tq { display: grid; grid-template-columns: 8.5rem 1fr; gap: 1.5rem; align-items: center; }
.tank { position: relative; width: 8.5rem; height: 12rem; border-radius: 1rem 1rem 1.25rem 1.25rem; background: var(--tank); overflow: hidden; box-shadow: inset 0 0 0 2px var(--rim); }
.water { position: absolute; left: 0; right: 0; bottom: 0; height: 0; background: linear-gradient(180deg, var(--water1), var(--water2)); transition: height 1.2s cubic-bezier(.2,.8,.2,1); }
.water svg { position: absolute; left: 0; top: -10px; width: 200%; height: 12px; animation: onda 4s linear infinite; }
.water svg path { fill: var(--water1); }
@keyframes onda { to { transform: translateX(-50%); } }
.tank.warn .water { background: linear-gradient(180deg, #fbbf24, #d97706); } .tank.warn .water svg path { fill: #fbbf24; }
.tank.crit .water { background: linear-gradient(180deg, #f87171, #dc2626); } .tank.crit .water svg path { fill: #f87171; }
.tank.parado .water { filter: grayscale(1) opacity(.55); } .tank.parado .water svg { animation: none; }
.tank .pct { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; font-weight: 700; color: #fff; text-shadow: 0 1px 4px rgba(0,0,0,.35); letter-spacing: -.02em; }
.tank .pct.escuro { color: var(--txt); text-shadow: none; }
.marca { position: absolute; left: 0; right: 0; border-top: 2px dashed; opacity: .7; }
.marca.m-warn { border-color: var(--warn); } .marca.m-crit { border-color: var(--crit); }
.dados { display: flex; flex-direction: column; gap: .7rem; }
.dado { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; padding-bottom: .55rem; border-bottom: 1px solid var(--rim); }
.dado:last-child { border-bottom: none; padding-bottom: 0; }
.dado span { color: var(--txt2); }
.dado b { font-weight: 600; font-variant-numeric: tabular-nums; }
.barra { height: 6px; border-radius: 9999px; background: var(--head); box-shadow: inset 0 0 0 1px var(--rim); overflow: hidden; margin-top: .35rem; }
.barra i { display: block; height: 100%; background: var(--primary); border-radius: 9999px; transition: width 1s; }

/* Números grandes */
.big { font-size: 2rem; font-weight: 700; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
.big small { font-size: .9375rem; font-weight: 500; color: var(--txt2); margin-left: .25rem; letter-spacing: 0; }
.sub { color: var(--txt2); margin-top: .35rem; line-height: 1.45; }

/* Bombas */
.bombas { display: grid; grid-template-columns: repeat(auto-fill, minmax(15.5rem, 1fr)); gap: 1rem; }
.bomba { border-radius: .75rem; padding: 1rem 1.1rem; box-shadow: inset 0 0 0 1px var(--rim); display: flex; flex-direction: column; gap: .6rem; }
.bomba-t { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 600; }
.bomba-ic { width: 40px; height: 40px; border-radius: .6rem; display: flex; align-items: center; justify-content: center; background: var(--head); color: var(--txt3); }
.bomba.liga .bomba-ic { background: var(--ok-soft); color: var(--ok); }
.bomba.liga .bomba-ic .ico { animation: gira 1.6s linear infinite; }
.bomba.falha .bomba-ic { background: var(--crit-soft); color: var(--crit); }
.bomba-l { display: flex; gap: .75rem; align-items: center; }
.bomba-m { color: var(--txt2); font-size: .8125rem; }
.chips { display: flex; flex-wrap: wrap; gap: .35rem; }

/* Lista de estados e eventos */
.lista { display: flex; flex-direction: column; }
.li { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 0; border-bottom: 1px solid var(--rim); }
.li:last-child { border-bottom: none; }
.li-t { display: flex; align-items: center; gap: .6rem; min-width: 0; }
.dot { width: 8px; height: 8px; border-radius: 9999px; flex-shrink: 0; background: var(--txt3); }
.dot.ok { background: var(--ok); } .dot.crit { background: var(--crit); } .dot.warn { background: var(--warn); }
.ev-q { color: var(--txt2); font-size: .8125rem; margin-top: .15rem; }

/* Gráfico */
.tabs { display: inline-flex; gap: .25rem; padding: .2rem; border-radius: .6rem; background: var(--head); box-shadow: inset 0 0 0 1px var(--rim); }
.tabs button { font: inherit; font-size: .8125rem; font-weight: 600; border: none; background: none; color: var(--txt2); padding: .35rem .75rem; border-radius: .45rem; cursor: pointer; }
.tabs button.on { background: var(--card); color: var(--primary); box-shadow: var(--shadow), 0 0 0 1px var(--ring); }
.graf { position: relative; height: 16rem; }
.resumo { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-top: 1.25rem; }
.resumo div span { display: block; color: var(--txt2); font-size: .8125rem; }
.resumo div b { font-size: 1.125rem; font-weight: 600; font-variant-numeric: tabular-nums; }

.skel { background: linear-gradient(90deg, var(--head), var(--rim), var(--head)); background-size: 200% 100%; animation: sk 1.2s infinite; border-radius: .5rem; height: 1rem; }
@keyframes sk { to { background-position: -200% 0; } }
.rodape { margin-top: 2.5rem; text-align: center; color: var(--txt3); font-size: .8125rem; }
.rodape a { color: var(--primary); }
[hidden] { display: none !important; }
</style>
</head>
<body>
<header class="top">
  <div class="top-in">
    <a class="brand" href="dashboard_novo.php" title="AquaIOT"><img src="../image/logo.png" alt=""><span>AQUA<b>IOT</b></span></a>
    <div class="sel" id="selWrap" hidden>
      <select id="sel" aria-label="Sistema"></select>
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 011.06.02L10 11.17l3.74-3.95a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
    </div>
    <div class="sp"></div>
    <a class="tbtn" id="lnkClassico" href="dashboard.php" title="Voltar ao painel atual"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg><span class="txt">Painel atual</span></a>
    <?php if ($isAdmin): ?><a class="tbtn lnk-admin" href="admin.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg><span class="txt">Admin</span></a><?php endif; ?>
    <button class="tbtn" id="btnTema" title="Tema claro/escuro" aria-label="Tema claro/escuro">
      <svg class="ico i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21.75 15A9.72 9.72 0 0118 15.75 9.75 9.75 0 018.25 6c0-1.33.27-2.6.75-3.75A9.75 9.75 0 1021.75 15z"/></svg>
      <svg class="ico i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 3v2.25m6.36.39l-1.59 1.59M21 12h-2.25m-.39 6.36l-1.59-1.59M12 18.75V21m-4.77-4.23l-1.59 1.59M5.25 12H3m4.23-4.77L5.64 5.64M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
    </button>
    <button class="tbtn" id="btnSair" title="Sair"><span class="av" id="av"></span></button>
  </div>
</header>

<main>
  <div class="head">
    <div>
      <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
        <h1 id="titulo">Carregando…</h1>
        <span class="pill wait" id="pill"><i></i><span>Verificando</span></span>
      </div>
      <p id="subtitulo">&nbsp;</p>
    </div>
    <div class="upd">
      <span id="atualizado"></span>
      <button class="btn" id="btnAtualizar" title="Atualizar agora"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.02 9.35h4.99V4.36M2.99 19.64v-4.99h4.99M3.6 9.02a8.25 8.25 0 0113.8-3.7l3.18 3.18M20.4 14.98a8.25 8.25 0 01-13.8 3.7l-3.18-3.18"/></svg>Atualizar</button>
    </div>
  </div>

  <div class="alerta" id="offline" hidden>
    <svg class="ico" style="width:24px;height:24px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m-9.3 3.38c-.87 1.5.22 3.37 1.95 3.37h14.7c1.73 0 2.82-1.87 1.95-3.37L13.95 3.38c-.87-1.5-3.03-1.5-3.9 0L2.7 16.13zM12 15.75h.01"/></svg>
    <div><strong id="offTit"></strong><span id="offTxt"></span></div>
  </div>

  <div class="grid g-top">
    <section class="card" id="cSup">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18"/></svg>Reservatório superior</h2><span class="badge b-mut" id="supSt">—</span></div>
      <div class="card-b"><div class="tq" id="supTq"><div class="skel" style="height:12rem"></div><div class="skel"></div></div></div>
    </section>
    <section class="card" id="cInf">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3"/></svg>Cisterna (inferior)</h2><span class="badge b-mut" id="infSt">—</span></div>
      <div class="card-b"><div class="tq" id="infTq"><div class="skel" style="height:12rem"></div><div class="skel"></div></div></div>
    </section>
    <div class="lateral">
      <section class="card" id="cAut">
        <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Autonomia</h2></div>
        <div class="card-b" id="autB"><div class="skel" style="height:2rem;width:60%"></div></div>
      </section>
      <section class="card" id="cTotal">
        <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z"/></svg>Água armazenada</h2></div>
        <div class="card-b" id="totB"><div class="skel" style="height:2rem;width:60%"></div></div>
      </section>
    </div>
  </div>

  <h2 class="sec-t" id="tBombas">Bombas e painel</h2>
  <div class="grid g-2">
    <section class="card" id="cBombas">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>Bombas de recalque</h2><span class="badge b-mut" id="bombasSt">—</span></div>
      <div class="card-b"><div class="bombas" id="bombas"><div class="skel" style="height:6rem"></div></div></div>
    </section>
    <section class="card" id="cPainel">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 17.25v1.01c0 .6-.24 1.17-.66 1.6L7.5 20.7h9l-.84-.84a2.25 2.25 0 01-.66-1.59v-1.02M21 5.25v10.5A2.25 2.25 0 0118.75 18H5.25A2.25 2.25 0 013 15.75V5.25A2.25 2.25 0 015.25 3h13.5A2.25 2.25 0 0121 5.25z"/></svg>Quadro de comando</h2><span class="badge b-mut" id="painelSt">—</span></div>
      <div class="card-b"><div class="lista" id="painel"><div class="skel"></div></div></div>
    </section>
  </div>

  <h2 class="sec-t">Consumo e histórico</h2>
  <div class="grid g-2">
    <section class="card" id="cConsumo">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>Consumo — últimos 30 dias</h2>
        <div class="tabs" role="tablist"><button class="on" data-t="sup">Superior</button><button data-t="inf">Cisterna</button></div></div>
      <div class="card-b"><div class="graf"><canvas id="graf"></canvas></div>
        <div class="resumo"><div><span>Total</span><b id="cTot">—</b></div><div><span>Média por dia</span><b id="cMed">—</b></div><div><span>Maior dia</span><b id="cMax">—</b></div></div>
      </div>
    </section>
    <section class="card" id="cEventos">
      <div class="card-h"><h2><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14.86 17.08a23.85 23.85 0 005.45-1.31A8.97 8.97 0 0118 9.75V9A6 6 0 006 9v.75a8.97 8.97 0 01-2.31 6.02c1.73.64 3.55 1.08 5.45 1.31m5.71 0a24.25 24.25 0 01-5.71 0m5.71 0a3 3 0 11-5.71 0"/></svg>Últimos eventos</h2><span class="badge b-mut" id="evSt">—</span></div>
      <div class="card-b"><div class="lista" id="eventos"><div class="skel"></div></div></div>
    </section>
  </div>

  <h2 class="sec-t">Equipamento</h2>
  <section class="card"><div class="card-b"><div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(12rem,1fr));gap:1rem" id="info"></div></div></section>

  <p class="rodape">Versão nova do painel, em avaliação. <a id="lnkClassico2" href="dashboard.php">Voltar ao painel atual</a></p>
</main>

<script src="assets/vendor/chart.umd.min.js?v=<?= AQV2_VENDOR_VER ?>"></script>
<script>
'use strict';
const ONLINE_MAX_MIN = <?= $onlineMax ?>;
const NOME = <?= json_encode($uNome, JSON_UNESCAPED_UNICODE) ?>;
let csrf = '';
let sistemas = [];
let codigo = 0;
let ioCfg = null;
let consumo = { sup: null, inf: null };
let grafico = null;
let abaConsumo = 'sup';
let timer = null;

const $ = (id) => document.getElementById(id);
const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const num = (v) => { const n = parseFloat(v); return isNaN(n) ? null : n; };
const fmt = (v, d = 0) => v === null || v === undefined ? '—' : Number(v).toLocaleString('pt-BR', { minimumFractionDigits: d, maximumFractionDigits: d });

async function api(acao, qs = '', ms = 15000) {
  const ctl = new AbortController();
  const t = setTimeout(() => ctl.abort(), ms);
  try {
    const r = await fetch(`api/?action=${acao}${qs}`, { credentials: 'include', signal: ctl.signal });
    if (r.status === 401) { location.href = 'login.php'; return null; }
    const j = await r.json();
    return r.ok ? j : { erro: j.error || ('HTTP ' + r.status) };
  } catch (e) {
    return { erro: 'Sem resposta' };
  } finally {
    clearTimeout(t);
  }
}

/* "dd/mm/aaaa hh:mm:ss" (horário de Brasília) → ms */
function tsMonitron(txt) {
  const m = /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/.exec(String(txt || '').trim());
  if (!m) return null;
  const t = Date.parse(`${m[3]}-${m[2]}-${m[1]}T${m[4]}:${m[5]}:${m[6]}-03:00`);
  return isNaN(t) ? null : t;
}
function tempoDesde(ts) {
  const min = Math.max(0, Math.round((Date.now() - ts) / 60000));
  if (min < 1) return 'agora';
  if (min < 60) return `há ${min} min`;
  if (min < 2880) return `há ${Math.round(min / 60)} h`;
  return `há ${Math.floor(min / 1440)} dias`;
}
/* Eventos: a Monitron grava horário local com "Z" — mostrar como veio. */
function dataEvento(iso) {
  const m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(String(iso || ''));
  return m ? { txt: `${m[3]}/${m[2]} ${m[4]}:${m[5]}`, ms: Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5]) } : null;
}
function duracao(min) {
  if (min < 60) return `${min} min`;
  if (min < 1440) return `${Math.floor(min / 60)} h ${min % 60 ? (min % 60) + ' min' : ''}`.trim();
  return `${Math.floor(min / 1440)} d ${Math.floor((min % 1440) / 60)} h`;
}

const ICO = {
  bomba: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.25"/><path d="M12 12l3.5-5.5M12 12l-6.3 1.6M12 12l2.8 6.1"/><circle cx="12" cy="12" r="1.4" fill="currentColor"/></svg>',
};

/* ── Reservatório ─────────────────────────────────────────────────────── */
function desenharTanque(el, badgeEl, pct, volL, capM3, warn, crit, parado) {
  if (pct === null) {
    el.innerHTML = '<div class="vazio" style="grid-column:1/-1">Este sistema não tem este reservatório ou sensor.</div>';
    badgeEl.className = 'badge b-mut'; badgeEl.textContent = '—';
    return;
  }
  const nivel = Math.max(0, Math.min(100, pct));
  const classe = parado ? 'parado' : (crit !== null && nivel <= crit ? 'crit' : (warn !== null && nivel <= warn ? 'warn' : ''));
  const st = parado ? ['b-mut', 'Última leitura'] : (classe === 'crit' ? ['b-crit', 'Crítico'] : (classe === 'warn' ? ['b-warn', 'Atenção'] : ['b-ok', 'Normal']));
  badgeEl.className = 'badge ' + st[0]; badgeEl.textContent = st[1];
  const volM3 = volL !== null ? volL / 1000 : null;
  const livre = capM3 !== null && volM3 !== null ? Math.max(0, capM3 - volM3) : null;
  el.innerHTML = `
    <div class="tank ${classe}">
      ${warn !== null ? `<div class="marca m-warn" style="bottom:${warn}%" title="Alerta ${warn}%"></div>` : ''}
      ${crit !== null ? `<div class="marca m-crit" style="bottom:${crit}%" title="Crítico ${crit}%"></div>` : ''}
      <div class="water" style="height:0%"><svg viewBox="0 0 200 12" preserveAspectRatio="none"><path d="M0 6 Q 12.5 0 25 6 T 50 6 T 75 6 T 100 6 T 125 6 T 150 6 T 175 6 T 200 6 V 12 H 0 Z"/></svg></div>
      <div class="pct ${nivel < 35 ? 'escuro' : ''}">${fmt(nivel)}%</div>
    </div>
    <div class="dados">
      <div><div class="big">${volM3 !== null ? fmt(volM3, 1) : '—'}<small>m³</small></div>
        <div class="sub">${capM3 ? `de ${fmt(capM3, 1)} m³ de capacidade` : 'volume atual'}</div>
        ${capM3 ? `<div class="barra"><i style="width:${nivel}%"></i></div>` : ''}</div>
      <div class="dado"><span>Espaço livre</span><b>${livre !== null ? fmt(livre, 1) + ' m³' : '—'}</b></div>
      <div class="dado"><span>Alerta / crítico</span><b>${warn !== null ? warn + '%' : '—'} / ${crit !== null ? crit + '%' : '—'}</b></div>
    </div>`;
  requestAnimationFrame(() => { const w = el.querySelector('.water'); if (w) w.style.height = nivel + '%'; });
}

/* ── Bombas e quadro (saídas/entradas digitais + rótulos do io_config) ─── */
function bits(txt) { try { const a = JSON.parse(txt || '[]'); return Array.isArray(a) ? a.map((x) => +x) : []; } catch (e) { return []; } }

function desenharBombas(ss, parado) {
  const saidas = bits(ss.saidasDigitais);
  const entradas = bits(ss.entradasDigitais);
  const cfgS = (ioCfg && ioCfg.saidas) || [];
  const cfgE = (ioCfg && ioCfg.entradas) || {};
  const nomes = cfgS.length ? cfgS.map((s) => s.label) : ['Bomba 1', 'Bomba 2', 'Bomba 3'];
  let ligadas = 0, falhas = 0;
  const html = nomes.map((nome, i) => {
    const n = i + 1;
    const horas = num(ss['tempoBomba' + n]);
    const liga = saidas[i] === 1;
    const avisos = Object.keys(cfgE).filter((k) => cfgE[k].grupo === 'bomba' + n).map((k) => {
      const e = cfgE[k]; const v = entradas[+k];
      const falha = e.fault_when !== null && e.fault_when !== undefined && v === +e.fault_when;
      return { falha, txt: falha ? e.label.replace(/\s*-\s*B\d$/i, '') : null };
    }).filter((x) => x.falha);
    if (liga && !parado) ligadas++;
    if (avisos.length && !parado) falhas++;
    const cls = parado ? '' : (avisos.length ? 'falha' : (liga ? 'liga' : ''));
    const estado = parado ? '<span class="badge b-mut">Sem dados</span>' : (avisos.length ? '<span class="badge b-crit">Falha</span>' : (liga ? '<span class="badge b-ok">Ligada</span>' : '<span class="badge b-mut">Desligada</span>'));
    return `<div class="bomba ${cls}">
      <div class="bomba-t"><div class="bomba-l"><div class="bomba-ic">${ICO.bomba}</div><div>${esc(nome)}<div class="bomba-m">${horas !== null ? fmt(horas, 0) + ' h de uso' : '—'}</div></div></div>${estado}</div>
      ${avisos.length ? `<div class="chips">${avisos.map((a) => `<span class="badge b-crit">${esc(a.txt)}</span>`).join('')}</div>` : ''}
    </div>`;
  }).join('');
  $('bombas').innerHTML = html || '<div class="vazio">Nenhuma bomba configurada.</div>';
  const st = $('bombasSt');
  if (parado) { st.className = 'badge b-mut'; st.textContent = 'Sem dados recentes'; }
  else if (falhas) { st.className = 'badge b-crit'; st.textContent = falhas + (falhas > 1 ? ' com falha' : ' com falha'); }
  else { st.className = 'badge ' + (ligadas ? 'b-ok' : 'b-mut'); st.textContent = ligadas ? `${ligadas} ligada${ligadas > 1 ? 's' : ''}` : 'Todas desligadas'; }

  // Quadro de comando: entradas dos grupos "sistema" e "nivel"
  const itens = Object.keys(cfgE).filter((k) => ['sistema', 'nivel'].includes(cfgE[k].grupo)).sort((a, b) => a - b);
  let falhaQ = 0;
  $('painel').innerHTML = itens.length ? itens.map((k) => {
    const e = cfgE[k]; const v = entradas[+k];
    const falha = e.fault_when !== null && e.fault_when !== undefined && v === +e.fault_when;
    if (falha && !parado) falhaQ++;
    const rot = v === 1 ? (e.label1 || 'Ativo') : (e.label0 || 'Inativo');
    const cor = parado ? '' : (falha ? 'crit' : (v === 1 ? 'ok' : ''));
    return `<div class="li"><div class="li-t"><span class="dot ${cor}"></span><span>${esc(e.label)}</span></div><span class="badge ${parado ? 'b-mut' : (falha ? 'b-crit' : (v === 1 ? 'b-ok' : 'b-mut'))}">${esc(v === undefined ? '—' : rot)}</span></div>`;
  }).join('') : '<div class="vazio">Sem sinais do quadro configurados.</div>';
  const ps = $('painelSt');
  if (parado) { ps.className = 'badge b-mut'; ps.textContent = 'Sem dados recentes'; }
  else { ps.className = 'badge ' + (falhaQ ? 'b-crit' : 'b-ok'); ps.textContent = falhaQ ? `${falhaQ} falha${falhaQ > 1 ? 's' : ''}` : 'Normal'; }
}

/* ── Consumo ──────────────────────────────────────────────────────────── */
function desenharConsumo() {
  const d = consumo[abaConsumo];
  const lista = (d && Array.isArray(d.consumos)) ? d.consumos : [];
  const vals = lista.map((x) => num(x.valor) || 0);
  const tot = vals.reduce((a, b) => a + b, 0);
  $('cTot').textContent = lista.length ? fmt(tot, 1) + ' m³' : '—';
  $('cMed').textContent = lista.length ? fmt(tot / lista.length, 1) + ' m³' : '—';
  $('cMax').textContent = lista.length ? fmt(Math.max(...vals), 1) + ' m³' : '—';
  const css = getComputedStyle(document.documentElement);
  const cor = css.getPropertyValue('--primary').trim();
  const txt2 = css.getPropertyValue('--txt2').trim();
  const rim = css.getPropertyValue('--rim').trim();
  if (grafico) grafico.destroy();
  if (!window.Chart || !lista.length) return;
  grafico = new Chart($('graf'), {
    type: 'bar',
    data: { labels: lista.map((x) => x.dataconsumo), datasets: [{ data: vals, backgroundColor: cor, borderRadius: 4, maxBarThickness: 18 }] },
    options: {
      responsive: true, maintainAspectRatio: false, animation: { duration: 500 },
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ` ${fmt(c.parsed.y, 2)} m³` } } },
      scales: {
        x: { grid: { display: false }, ticks: { color: txt2, maxRotation: 0, autoSkipPadding: 10, font: { family: 'Inter', size: 11 } } },
        y: { grid: { color: rim }, border: { display: false }, ticks: { color: txt2, font: { family: 'Inter', size: 11 }, callback: (v) => v + ' m³' } },
      },
    },
  });
}

/* ── Eventos ──────────────────────────────────────────────────────────── */
function desenharEventos(r) {
  const lista = (r && Array.isArray(r.eventos)) ? r.eventos.slice(0, 8) : [];
  const ativos = lista.filter((e) => e.status !== 'R').length;
  const st = $('evSt');
  st.className = 'badge ' + (ativos ? 'b-crit' : 'b-mut');
  st.textContent = ativos ? `${ativos} em aberto` : (lista.length ? 'Todos resolvidos' : '—');
  $('eventos').innerHTML = lista.length ? lista.map((e) => {
    const ini = dataEvento(e.data_inicio_evento || e.data_servidor);
    const fim = dataEvento(e.data_fim_evento);
    const aberto = e.status !== 'R';
    const dur = ini && fim && !aberto ? duracao(Math.max(1, Math.round((fim.ms - ini.ms) / 60000))) : null;
    return `<div class="li"><div class="li-t"><span class="dot ${aberto ? 'crit' : 'ok'}"></span><div><div>${esc(e.nome)}</div>
      <div class="ev-q">${ini ? ini.txt : ''}${dur ? ' · durou ' + dur : (aberto ? ' · em andamento' : '')}</div></div></div>
      <span class="badge ${aberto ? 'b-crit' : 'b-ok'}">${aberto ? 'Aberto' : 'Resolvido'}</span></div>`;
  }).join('') : (r && r.erro ? `<div class="vazio">${esc(r.erro)}</div>` : '<div class="vazio">Nenhum evento recente.</div>');
}

/* Autonomia estimada: água armazenada ÷ consumo médio diário dos últimos 30 dias (reservatório superior). */
let ultimoAut = null;
function estimarAutonomia() {
  if (!ultimoAut || !ultimoAut.ss) return null;
  const lista = consumo.sup && Array.isArray(consumo.sup.consumos) ? consumo.sup.consumos : [];
  const vals = lista.map((x) => num(x.valor) || 0).filter((v) => v > 0);
  if (vals.length < 3) return null;
  const mediaDia = vals.reduce((a, b) => a + b, 0) / vals.length; // m³/dia
  const ss = ultimoAut.ss;
  const armazenado = ((num(ss.volumeNivelTanqueSuperior) || 0) + (num(ss.volumeNivelTanqueInferior) || 0)) / 1000;
  if (mediaDia <= 0 || armazenado <= 0) return null;
  const horas = armazenado / mediaDia * 24;
  const a = ultimoAut.aut || {};
  const avisoH = num(a.autonomia_aviso_h), critH = num(a.autonomia_critico_h);
  const cls = critH !== null && horas <= critH ? 'b-crit' : (avisoH !== null && horas <= avisoH ? 'b-warn' : 'b-ok');
  return `<div class="big">${horas >= 48 ? fmt(horas / 24, 1) + '<small>dias</small>' : fmt(horas, 1) + '<small>h</small>'}</div>
    <div class="sub">estimativa pelo consumo médio de ${fmt(mediaDia, 1)} m³/dia (últimos 30 dias)</div>
    <div style="margin-top:.6rem"><span class="badge ${cls}">${cls === 'b-crit' ? 'Crítica' : cls === 'b-warn' ? 'Atenção' : 'Confortável'}</span></div>`;
}

/* ── Carregamento ─────────────────────────────────────────────────────── */
async function carregar(primeira) {
  if (!codigo) return;
  $('btnAtualizar').classList.add('girando');
  const sis = sistemas.find((s) => s.codigo === codigo) || {};
  $('titulo').textContent = sis.alias || sis.idtexto || ('Sistema ' + codigo);
  $('subtitulo').textContent = [sis.local, sis.tiposistemaNome, '#' + codigo].filter(Boolean).join(' · ');
  document.title = (sis.alias || 'Sistema') + ' — AquaIOT';
  ['lnkClassico', 'lnkClassico2'].forEach((id) => { $(id).href = 'dashboard.php?sistema=' + codigo; });

  const [st, al, aut, ev] = await Promise.all([
    api('status', `&codigo=${codigo}`, 10000),
    api('alertas_get', `&sistema=${codigo}`, 8000),
    api('autonomia_get', `&codigo=${codigo}`, 10000),
    api('eventos', `&codigo=${codigo}`, 10000),
  ]);
  $('btnAtualizar').classList.remove('girando');

  const ss = (st && st.status_sistema) || null;
  const tsLeitura = st ? tsMonitron(st.data_update) : null;
  const minLeitura = tsLeitura ? (Date.now() - tsLeitura) / 60000 : null;
  const online = !!ss && minLeitura !== null && minLeitura <= ONLINE_MAX_MIN;
  const parado = !!ss && !online;

  const pill = $('pill');
  pill.className = 'pill ' + (online ? 'on' : (ss || (st && st.erro) ? 'off' : 'wait'));
  pill.querySelector('span').textContent = online ? 'Online' : (ss ? 'Offline' : (st && st.erro ? 'Sem resposta' : 'Verificando'));
  $('atualizado').textContent = tsLeitura ? `Leitura ${tempoDesde(tsLeitura)}` : '';

  const off = $('offline');
  if (parado) {
    off.hidden = false;
    $('offTit').textContent = `Equipamento sem comunicação ${tempoDesde(tsLeitura)}`;
    $('offTxt').textContent = `Os valores abaixo são a última leitura recebida (${st.data_update}). Verifique a energia e a internet do gateway no local.`;
  } else if (st && st.erro && !ss) {
    off.hidden = false;
    $('offTit').textContent = 'Não foi possível ler o equipamento agora';
    $('offTxt').textContent = 'A plataforma de telemetria não respondeu. Tente atualizar em alguns minutos.';
  } else {
    off.hidden = true;
  }

  const warnS = al && !al.erro ? num(al.nivel_sup_warn) : null, critS = al && !al.erro ? num(al.nivel_sup_crit) : null;
  const warnI = al && !al.erro ? num(al.nivel_inf_warn) : null, critI = al && !al.erro ? num(al.nivel_inf_crit) : null;
  const capS = aut && aut.ok ? num(aut.capacidade_m3_sup) : null, capI = aut && aut.ok ? num(aut.capacidade_m3_inf) : null;

  if (ss) {
    desenharTanque($('supTq'), $('supSt'), num(ss.nivelPrcTanqueSuperior), num(ss.volumeNivelTanqueSuperior), capS, warnS, critS, parado);
    desenharTanque($('infTq'), $('infSt'), num(ss.nivelPrcTanqueInferior), num(ss.volumeNivelTanqueInferior), capI, warnI, critI, parado);
    desenharBombas(ss, parado);
    const vS = num(ss.volumeNivelTanqueSuperior) || 0, vI = num(ss.volumeNivelTanqueInferior) || 0;
    const capT = (capS || 0) + (capI || 0);
    $('totB').innerHTML = `<div class="big">${fmt((vS + vI) / 1000, 1)}<small>m³</small></div>
      <div class="sub">${capT ? `${fmt(((vS + vI) / 1000) / capT * 100)}% da capacidade total (${fmt(capT, 1)} m³)` : 'somando os dois reservatórios'}${parado ? ' · última leitura' : ''}</div>
      ${capT ? `<div class="barra"><i style="width:${Math.min(100, ((vS + vI) / 1000) / capT * 100)}%"></i></div>` : ''}`;
  } else {
    const msg = '<div class="vazio" style="grid-column:1/-1">Sem dados deste reservatório agora.</div>';
    $('supTq').innerHTML = msg; $('infTq').innerHTML = msg;
    $('bombas').innerHTML = '<div class="vazio">Sem dados das bombas agora.</div>';
    $('painel').innerHTML = '<div class="vazio">Sem dados do quadro agora.</div>';
    $('totB').innerHTML = '<div class="vazio">—</div>';
  }

  // Autonomia
  ultimoAut = { aut, parado, ss };
  if (parado) {
    $('autB').innerHTML = `<div class="big" style="color:var(--txt3)">—</div><div class="sub">Sem leitura recente para calcular.</div>`;
  } else if (aut && aut.ok) {
    const h = [num(aut.autonomia_h_sup), num(aut.autonomia_h_inf)].filter((x) => x !== null);
    const horas = h.length ? h.reduce((a, b) => a + b, 0) : null;
    const avisoH = num(aut.autonomia_aviso_h), critH = num(aut.autonomia_critico_h);
    const cls = horas === null ? 'b-mut' : (critH !== null && horas <= critH ? 'b-crit' : (avisoH !== null && horas <= avisoH ? 'b-warn' : 'b-ok'));
    $('autB').innerHTML = horas !== null
      ? `<div class="big">${horas >= 48 ? fmt(horas / 24, 1) + '<small>dias</small>' : fmt(horas, 1) + '<small>h</small>'}</div>
         <div class="sub">de água com o consumo atual${parado ? ' (última leitura)' : ''}</div>
         <div style="margin-top:.6rem"><span class="badge ${cls}">${cls === 'b-crit' ? 'Crítica' : cls === 'b-warn' ? 'Atenção' : 'Confortável'}</span></div>`
      : (estimarAutonomia() || `<div class="big" style="color:var(--txt3)">—</div><div class="sub">${aut.sem_consumo ? 'Ainda sem consumo registrado para calcular.' : 'Não foi possível calcular agora.'}</div>`);
  } else {
    $('autB').innerHTML = '<div class="vazio">Indisponível no seu plano ou sem dados.</div>';
  }

  desenharEventos(ev);

  // Equipamento
  $('info').innerHTML = [
    ['Código', '#' + codigo],
    ['Modelo', sis.tiposistemaNome || '—'],
    ['Local', sis.local || '—'],
    ['Última leitura', st && st.data_update ? st.data_update : '—'],
    ['IP local', ss && ss.ip_local ? ss.ip_local : '—'],
    ['Hidrômetro', ss && num(ss.hidrometro1) ? fmt(num(ss.hidrometro1), 0) + ' m³' : '—'],
  ].map(([k, v]) => `<div><div class="sub" style="margin:0 0 .2rem">${k}</div><div style="font-weight:600" class="${k === 'IP local' ? 'mono' : ''}">${esc(v)}</div></div>`).join('');

  // Consumo: só na primeira vez ou ao trocar de sistema (pesado)
  if (primeira) {
    consumo = { sup: null, inf: null };
    const [cs, ci] = await Promise.all([
      api('consumo_volume', `&codigo=${codigo}&tipo=sup`, 15000),
      api('consumo_volume', `&codigo=${codigo}&tipo=inf`, 15000),
    ]);
    consumo = { sup: cs, inf: ci };
    desenharConsumo();
    // Com o consumo carregado, a autonomia pode ser estimada (se o servidor não calculou).
    if (ultimoAut && !ultimoAut.parado && ultimoAut.aut && ultimoAut.aut.ok
        && num(ultimoAut.aut.autonomia_h_sup) === null && num(ultimoAut.aut.autonomia_h_inf) === null) {
      const est = estimarAutonomia();
      if (est) $('autB').innerHTML = est;
    }
  }
}

function agendar() {
  clearInterval(timer);
  timer = setInterval(() => { if (!document.hidden) carregar(false); }, 60000);
}

async function iniciar() {
  const me = await api('me');
  if (!me || !me.logged) { location.href = 'login.php'; return; }
  csrf = me.csrf || '';
  const p = String(NOME).trim().split(/\s+/).filter((w) => /^[A-Za-zÀ-ÿ]/.test(w));
  $('av').textContent = p.length ? (p[0][0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase() : 'U';
  const [sis, io] = await Promise.all([api('meus_sistemas'), api('io_config_get')]);
  ioCfg = io && io.config ? io.config : null;
  sistemas = (sis && Array.isArray(sis.sistemas)) ? sis.sistemas.filter((s) => s.ativo !== false) : [];
  if (!sistemas.length) {
    $('titulo').textContent = 'Nenhum sistema liberado';
    $('subtitulo').textContent = 'Fale com a administração do condomínio para liberar o acesso.';
    $('pill').hidden = true;
    return;
  }
  const pedido = parseInt(new URLSearchParams(location.search).get('sistema'), 10);
  codigo = sistemas.some((s) => s.codigo === pedido) ? pedido : sistemas[0].codigo;
  const sel = $('sel');
  sel.innerHTML = sistemas.map((s) => `<option value="${s.codigo}">${esc(s.alias || s.idtexto || ('Sistema ' + s.codigo))}</option>`).join('');
  sel.value = String(codigo);
  $('selWrap').hidden = sistemas.length < 2;
  sel.addEventListener('change', () => {
    codigo = parseInt(sel.value, 10);
    history.replaceState(null, '', '?sistema=' + codigo);
    carregar(true);
  });
  await carregar(true);
  agendar();
}

$('btnAtualizar').addEventListener('click', () => carregar(false));
document.querySelectorAll('.tabs button').forEach((b) => b.addEventListener('click', () => {
  document.querySelectorAll('.tabs button').forEach((x) => x.classList.toggle('on', x === b));
  abaConsumo = b.dataset.t;
  desenharConsumo();
}));
$('btnTema').addEventListener('click', () => {
  const t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', t);
  try { localStorage.setItem('aq_tema', t); } catch (e) {}
  desenharConsumo();
});
$('btnSair').addEventListener('click', async () => {
  if (!confirm('Sair do painel?')) return;
  await fetch('api/?action=logout', { method: 'POST', credentials: 'include', headers: { 'X-CSRF-Token': csrf } }).catch(() => {});
  location.href = 'login.php';
});
document.addEventListener('visibilitychange', () => { if (!document.hidden) carregar(false); });
iniciar();
</script>
</body>
</html>
