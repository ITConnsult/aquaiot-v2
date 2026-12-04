<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/asset_version.php';
session_name('aqsid');
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if(empty($_SESSION['aq_id'])){ header('Location: login.php'); exit; }
$uNome    = htmlspecialchars($_SESSION['aq_nome'] ?? 'Usuário');
$uInitial = strtoupper(mb_substr($uNome, 0, 1));
$isAdmin  = !empty($_SESSION['aq_admin']);
session_write_close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT &mdash; Monitoramento de Nível</title>
<link rel="manifest" href="/aquaiot-v2/manifest.json">
<meta name="theme-color" content="#00cfff">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="AquaIOT">
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=5">
<link id="wlFavicon" rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=5">
<script>const VAPID_PUBLIC_KEY = <?= json_encode(VAPID_PUBLIC_KEY) ?>; window._isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;</script>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<style>
:root{
  --bg:#050b16;--bg2:#060d18;--surf:rgba(9,20,34,.52);--surf2:rgba(12,26,46,.58);
  --bdr:rgba(0,180,255,.12);
  --cyan:#00cfff;--blue:#2473d9;--green:#00e676;
  --red:#ff4444;--yellow:#ffd600;
  --txt:#cdd8f0;--muted:#3a6080;--dim:rgba(255,255,255,.18);
}
body{background:rgba(5,11,22,.62);color:var(--txt);font-family:'Outfit',sans-serif;font-size:13px;min-height:100vh}
body::before{content:'';position:fixed;top:-15vh;left:-8vw;width:50vw;height:50vh;background:radial-gradient(ellipse,rgba(0,100,200,.07) 0%,transparent 70%);pointer-events:none;z-index:0}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-thumb{background:var(--surf2);border-radius:2px}

/* ── NAV (idêntico ao dashboard.php) ── */
nav{background:rgba(5,11,22,.92);backdrop-filter:blur(20px);border-bottom:1px solid rgba(0,207,255,.07);display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.4rem;gap:.8rem;position:sticky;top:0;z-index:50}
.logo{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:900;color:var(--txt)}
.logo-text span{color:var(--cyan)}
.nav-ctr{display:flex;align-items:center;gap:.6rem;background:var(--surf);border:1px solid rgba(0,207,255,.1);border-radius:24px;padding:.3rem .45rem .3rem .85rem;flex:1;max-width:480px}
.nav-lbl{font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);white-space:nowrap}
.sys-select{background:transparent;border:none;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.82rem;font-weight:600;cursor:pointer;outline:none;flex:1}
.sys-select option{background:#091422}
.pill{display:inline-flex;align-items:center;gap:.28rem;font-size:.64rem;font-weight:700;padding:.22rem .56rem;border-radius:16px;background:rgba(0,230,118,.1);color:var(--green);border:1px solid rgba(0,230,118,.2)}
.pill.off{background:rgba(255,68,68,.1);color:var(--red);border-color:rgba(255,68,68,.2)}
.dot{width:5px;height:5px;border-radius:50%;background:currentColor;animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.35}}
.nav-r{display:flex;align-items:center;gap:.55rem}
.chip{font-size:.64rem;color:var(--muted);font-family:'JetBrains Mono',monospace;background:var(--surf);border:1px solid var(--bdr);border-radius:5px;padding:.22rem .5rem}
.upill{display:flex;align-items:center;gap:.45rem;background:var(--surf);border:1px solid var(--bdr);border-radius:24px;padding:.22rem .65rem .22rem .28rem}
.av{width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,#1a5cad,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.7rem}
.btn-out{background:transparent;border:1px solid var(--bdr);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;cursor:pointer;transition:all .2s}
.btn-out:hover{border-color:rgba(255,68,68,.4);color:var(--red)}

/* ── MAIN GRID: 4 colunas ── */
main{padding:.9rem 1.4rem;max-width:1600px;margin:0 auto;position:relative;z-index:1;
  display:grid;grid-template-columns:200px 1fr 1fr 220px;gap:.8rem;align-items:start}

/* ── CARDS ── */
.card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.85rem;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04)}
.card-hdr{display:flex;align-items:center;gap:.45rem;margin-bottom:.65rem;padding-bottom:.58rem;border-bottom:1px solid var(--bdr)}
.hdr-icon{width:22px;height:22px;border-radius:6px;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.12);display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0}
.hdr-title{font-size:.64rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--txt);flex:1}
.hdr-badge{font-size:.64rem;font-weight:700}

/* ── BADGES ── */
.sbadge{font-size:.6rem;font-weight:700;padding:.14rem .44rem;border-radius:9px}
.b-ok{background:rgba(0,230,118,.08);color:var(--green);border:1px solid rgba(0,230,118,.16)}
.b-warn{background:rgba(255,214,0,.08);color:var(--yellow);border:1px solid rgba(255,214,0,.16)}
.b-crit{background:rgba(255,68,68,.08);color:var(--red);border:1px solid rgba(255,68,68,.16)}

/* ── INFO FIELDS ── */
.sf-grid{display:grid;grid-template-columns:1fr;gap:.38rem}
.sf{background:var(--bg2);border:1px solid var(--bdr);border-radius:6px;padding:.42rem .6rem}
.sf-lbl{font-size:.58rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.14rem}
.sf-val{font-size:.75rem;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--txt)}
.sf-val.c{color:var(--cyan)}.sf-val.g{color:var(--green)}.sf-val.r{color:var(--red)}.sf-val.y{color:var(--yellow)}

/* ── LIMITE PILLS (estilo app) ── */
.lim-stack{display:flex;flex-direction:column;gap:.38rem}
.lim{display:flex;align-items:center;gap:.5rem;border-radius:7px;padding:.42rem .7rem;font-size:.75rem;font-weight:700;border:1px solid}
.lim.max{background:rgba(0,230,118,.08);border-color:rgba(0,230,118,.3);color:var(--green)}
.lim.min{background:rgba(255,214,0,.08);border-color:rgba(255,214,0,.3);color:var(--yellow)}
.lim.crit{background:rgba(255,68,68,.08);border-color:rgba(255,68,68,.3);color:var(--red)}
.lim-val{margin-left:auto;font-family:'JetBrains Mono',monospace}

/* ── ONLINE CARD ── */
.online-card{text-align:center;padding:.75rem}
.wifi-icon svg{display:block;margin:0 auto .35rem}
.online-txt{font-size:.85rem;font-weight:700;color:var(--green)}
.online-txt.off{color:var(--red)}

/* ── RESERVATÓRIO ── */
.res-card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.85rem;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04);display:flex;flex-direction:column;align-items:center}
.res-card.sup{border-top:2px solid rgba(0,207,255,.3)}
.res-card.inf{border-top:2px solid rgba(36,115,217,.3)}
.rc-hdr{display:flex;justify-content:space-between;align-items:center;width:100%;margin-bottom:.65rem}
.rc-title{font-size:.62rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.rc-level{font-size:2.6rem;font-weight:900;letter-spacing:-.05em;line-height:1;margin:.4rem 0 .2rem;font-family:'JetBrains Mono',monospace}
.rc-level.sup{color:var(--cyan)}.rc-level.inf{color:var(--blue)}
.rc-litros{font-size:.78rem;color:var(--muted);font-family:'JetBrains Mono',monospace;margin-bottom:.5rem}
.rc-bar-wrap{height:5px;background:rgba(255,255,255,.05);border-radius:3px;width:100%;overflow:hidden;margin:.4rem 0 .6rem}
.rc-bar{height:100%;border-radius:3px;transition:width .8s ease}
.rc-bar.sup{background:linear-gradient(90deg,#0055a0,var(--cyan))}
.rc-bar.inf{background:linear-gradient(90deg,#0a2060,var(--blue))}

/* ── TANK SVG TRANSITIONS ── */
#tankSupFill,#tankInfFill{transition:y .8s ease,height .8s ease}
#tankSupWaveG,#tankInfWaveG{transition:transform .8s ease}
@keyframes aqBubble{0%{transform:translateY(0) scale(1);opacity:0}8%{opacity:.55}88%{opacity:.2}100%{transform:translateY(-380px) scale(.35);opacity:0}}
@keyframes aqGlowPulse{0%,100%{opacity:.42}50%{opacity:.88}}
.tank-bubble{fill:rgba(255,255,255,.13);stroke:rgba(255,255,255,.18);stroke-width:.5;animation:aqBubble linear infinite}
.tank-glow-pulse{animation:aqGlowPulse 3s ease-in-out infinite}

/* ── CÍRCULO DE CONSUMO (estilo app) ── */
.consumo-wrap{display:flex;flex-direction:column;align-items:center;gap:.5rem;margin:.3rem 0}
.consumo-circle{width:96px;height:96px;border-radius:50%;border:2px solid rgba(0,207,255,.3);background:rgba(9,20,34,.7);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.05rem}
.consumo-unit{font-size:.65rem;font-weight:700;letter-spacing:.05em;color:var(--muted)}
.consumo-val{font-size:1.45rem;font-weight:900;color:var(--cyan);line-height:1.1;font-family:'JetBrains Mono',monospace}
.consumo-lbl{font-size:.68rem;font-weight:600;color:var(--txt)}

/* ── STATUS BOX ── */
.status-box{border:1px solid var(--bdr);border-radius:8px;padding:.6rem .7rem;background:var(--bg2);text-align:center}
.status-lbl{font-size:.6rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:.5rem;display:flex;align-items:center;justify-content:center;gap:.4rem}
.status-sep{width:18px;height:1px;background:var(--bdr)}
.status-leds{display:flex;gap:.45rem;justify-content:center}
.sled{width:20px;height:20px;border-radius:50%;border:1.5px solid}
.sled.on{background:rgba(0,230,118,.18);border-color:var(--green)}
.sled.off{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.14)}

/* ── ALARM BANNER ── */
.alarm-banner{display:flex;align-items:center;gap:.8rem;background:linear-gradient(135deg,rgba(255,68,68,.1),rgba(255,68,68,.04));border:1px solid rgba(255,68,68,.3);border-radius:12px;padding:.7rem 1.1rem;animation:alarmGlow 2.5s ease infinite;margin-bottom:.65rem}
@keyframes alarmGlow{0%,100%{box-shadow:0 0 0 0 rgba(255,68,68,.1)}50%{box-shadow:0 0 20px 0 rgba(255,68,68,.08)}}
.alarm-banner.hidden{display:none}
.alarm-text{flex:1;font-size:.82rem;color:#ff9090;font-weight:500}

/* ── LOADING ── */
.loading-overlay{position:fixed;inset:0;z-index:200;background:var(--bg);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.2rem;transition:opacity .5s;pointer-events:auto}
.loading-overlay.fade{opacity:0;pointer-events:none}
.ld-tank-wrap{position:relative;width:54px;height:100px}
.ld-cap{position:absolute;top:-4px;left:50%;transform:translateX(-50%);width:36px;height:7px;background:#050d1c;border:1.5px solid rgba(0,207,255,.45);border-radius:2px}
.ld-tank{position:absolute;inset:0;top:5px;border:2px solid rgba(0,207,255,.35);border-radius:6px;overflow:hidden;background:#040c1c}
.ld-water{position:absolute;left:0;right:0;bottom:0;top:100%;background:linear-gradient(to bottom,rgba(0,150,220,.7),rgba(0,80,180,.9));transition:top .3s ease}
.ld-wave{position:absolute;left:-20%;width:140%;height:18px;top:0;background:radial-gradient(ellipse 50% 100% at 50% 0%,rgba(0,207,255,.35) 0%,transparent 100%);animation:ldWave 1.4s ease-in-out infinite alternate}
@keyframes ldWave{0%{transform:translateX(0) scaleX(1)}100%{transform:translateX(8%) scaleX(.97)}}
.ld-pct{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:'JetBrains Mono',monospace;font-size:1rem;font-weight:700;color:#fff;text-shadow:0 1px 4px rgba(0,0,0,.8)}
.ld-bub{position:absolute;border-radius:50%;background:rgba(255,255,255,.2);animation:ldBub linear infinite}
@keyframes ldBub{0%{opacity:.2;transform:translateY(0) scale(1)}100%{opacity:0;transform:translateY(-80px) scale(.5)}}
.ld-probe{position:absolute;right:-14px;top:6px;bottom:6px;width:6px;display:flex;flex-direction:column;align-items:center}
.ld-probe-line{flex:1;width:1.5px;background:linear-gradient(to bottom,rgba(0,207,255,.5),rgba(0,207,255,.15))}
.ld-probe-tip{width:8px;height:8px;border-radius:50%;background:rgba(0,207,255,.1);border:1.2px solid rgba(0,207,255,.65);animation:ldTip 2s ease infinite}
@keyframes ldTip{0%,100%{box-shadow:0 0 3px rgba(0,207,255,.4)}50%{box-shadow:0 0 8px rgba(0,207,255,.9)}}
.ld-label{font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--cyan)}
.ld-sub{display:flex;align-items:center;gap:.45rem}
.ld-dot{width:4px;height:4px;border-radius:50%;background:var(--cyan);animation:ldDotP 1.4s ease infinite}
.ld-dot:nth-child(2){animation-delay:.25s}.ld-dot:nth-child(3){animation-delay:.5s}
@keyframes ldDotP{0%,100%{opacity:.2;transform:scale(.8)}50%{opacity:1;transform:scale(1.3)}}

/* ── TOAST ── */
.toast-wrap{position:fixed;bottom:1.2rem;right:1.2rem;z-index:9999;display:flex;flex-direction:column-reverse;gap:.5rem;pointer-events:none}
.toast{pointer-events:auto;display:flex;align-items:flex-start;gap:.65rem;background:#0e1f38;border:1px solid rgba(0,207,255,.18);border-radius:10px;padding:.7rem 1rem;min-width:260px;max-width:340px;box-shadow:0 8px 32px rgba(0,0,0,.5);animation:toastIn .25s ease;font-size:.8rem;line-height:1.4}
.toast.warn{border-color:rgba(255,214,0,.35);background:#1a1400}
.toast.crit{border-color:rgba(255,68,68,.4);background:#1a0808}
.toast-ico{font-size:1.1rem;flex-shrink:0;margin-top:.05rem}
.toast-body{flex:1}.toast-title{font-weight:700;color:var(--txt);margin-bottom:.1rem}
.toast-msg{color:var(--muted);font-size:.75rem}
.toast-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:.9rem;padding:0;align-self:flex-start;margin-top:.05rem}
.toast-close:hover{color:var(--txt)}
@keyframes toastIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@keyframes spin{to{transform:rotate(360deg)}}

/* ── COL ESQUERDA ── */
.col-left{display:flex;flex-direction:column;gap:.65rem}

/* ── RESPONSIVE ── */
@media(max-width:1100px){main{grid-template-columns:180px 1fr 1fr 200px}}
@media(max-width:820px){
  main{grid-template-columns:1fr 1fr;padding:.6rem .8rem}
  .col-left{display:contents}
}
@media(max-width:520px){
  main{grid-template-columns:1fr;padding:.5rem .6rem}
}

/* ── VISÃO GERAL cards ── */
.ov-card{background:var(--surf);border:1px solid rgba(0,207,255,.1);border-radius:14px;padding:1rem 1.1rem;cursor:pointer;transition:border-color .15s,transform .1s;display:flex;flex-direction:column;gap:.6rem}
.ov-card:hover{border-color:rgba(0,207,255,.35);transform:translateY(-1px)}
.ov-card-name{font-size:.85rem;font-weight:700;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ov-card-local{font-size:.7rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ov-status-row{display:flex;align-items:center;gap:.45rem}
.ov-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.ov-bar-wrap{background:rgba(255,255,255,.06);border-radius:4px;height:6px;overflow:hidden;flex:1}
.ov-bar{height:100%;border-radius:4px;transition:width .4s}
.ov-pct{font-size:.72rem;font-weight:700;min-width:36px;text-align:right}

/* Aviso rotação */
.rotate-overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(5,11,22,.97);backdrop-filter:blur(12px);flex-direction:column;align-items:center;justify-content:center;gap:1.2rem;text-align:center;padding:2rem}
.rotate-overlay .rot-ico{font-size:3.5rem;animation:rotHint 2s ease-in-out infinite}
@keyframes rotHint{0%,100%{transform:rotate(0deg)}50%{transform:rotate(90deg)}}
@media(hover:none) and (pointer:coarse) and (orientation:portrait){.rotate-overlay{display:flex}}
@media(display-mode:standalone){.rotate-overlay{display:none !important}}

/* ── HISTÓRICO + RESUMO ── */
.sec-wrap{padding:.5rem 1.4rem .9rem;max-width:1600px;margin:0 auto}
.sec-hdr{font-size:.64rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:.6rem;display:flex;align-items:center;gap:.5rem}
.sec-hdr::after{content:'';flex:1;height:1px;background:var(--bdr)}
.chart-wrap{height:200px;position:relative}
.rm-card{background:var(--surf);border:1px solid var(--bdr);border-radius:12px;padding:.75rem .9rem;display:flex;flex-direction:column;gap:.3rem}
.rm-card:hover{border-color:rgba(0,207,255,.2)}
.rm-comp{font-size:.88rem;font-weight:800;color:var(--txt);margin-bottom:.1rem;font-family:'JetBrains Mono',monospace}
.rm-row{display:flex;align-items:center;justify-content:space-between;gap:.3rem}
.rm-lbl{font-size:.62rem;color:var(--muted)}
.rm-val{font-size:.7rem;font-weight:700;font-family:'JetBrains Mono',monospace}
.rm-divider{height:1px;background:var(--bdr);margin:.15rem 0}
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="js/app.js"></script>
<script src="assets/js/aq-white-label.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
</head>
<body>

<!-- Aviso rotação -->
<div class="rotate-overlay" id="rotateOverlay" aria-hidden="true">
  <div class="rot-ico">&#128241;</div>
  <div style="font-size:1.05rem;font-weight:800;color:var(--txt)">Gire o dispositivo</div>
  <div style="font-size:.78rem;color:var(--muted)">O painel funciona melhor no modo paisagem (horizontal)</div>
  <button onclick="document.getElementById('rotateOverlay').style.display='none'" style="margin-top:.8rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);border-radius:8px;color:var(--cyan);font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;padding:.55rem 1.4rem;cursor:pointer">Continuar assim mesmo</button>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<!-- Loading -->
<div class="loading-overlay" id="loadingOverlay">
  <div class="ld-tank-wrap">
    <div class="ld-cap"></div>
    <div class="ld-tank">
      <div class="ld-water"><div class="ld-wave"></div></div>
      <div class="ld-bub" style="width:5px;height:5px;left:18%;bottom:10%;animation-duration:2.8s;animation-delay:.2s"></div>
      <div class="ld-bub" style="width:3px;height:3px;left:44%;bottom:8%;animation-duration:2.2s;animation-delay:.9s"></div>
      <div class="ld-bub" style="width:4px;height:4px;left:65%;bottom:12%;animation-duration:3.1s;animation-delay:.4s"></div>
      <div class="ld-pct" id="ldPct">0%</div>
    </div>
    <div class="ld-probe"><div class="ld-probe-line"></div><div class="ld-probe-tip"></div></div>
  </div>
  <div class="ld-label">AquaIOT</div>
  <div class="ld-sub"><span class="ld-dot"></span><span class="ld-dot"></span><span class="ld-dot"></span></div>
</div>

<!-- NAV -->
<nav>
  <a href="/" class="logo">
    <img id="wlBrandLogo" src="../image/logo.png" width="28" height="28" alt="AquaIOT" style="object-fit:contain">
    <span class="logo-text" id="wlBrandText">AQUA<span>IOT</span></span>
  </a>
  <span id="wlPoweredBy" style="display:none;font-size:.62rem;color:var(--muted);margin-left:.35rem;white-space:nowrap">Powered by AquaIOT</span>
  <div class="nav-ctr">
    <button id="btnVisaoGeral" onclick="showOverview()" style="display:none;background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;padding:.26rem .6rem;color:var(--cyan);font-size:.72rem;font-weight:600;cursor:pointer;white-space:nowrap;flex-shrink:0">&#x229E; Geral</button>
    <span class="nav-lbl">Sistema</span>
    <select class="sys-select" id="sysSelect" onchange="hideOverview();loadDashboard(this.value)">
      <option value="">Carregando...</option>
    </select>
    <div class="pill off" id="onlinePill" style="display:none"><span class="dot"></span><span id="onlineText">Offline</span></div>
  </div>
  <div class="nav-r">
    <span class="chip" id="updateTime" title="Última atualização">--</span>
    <span class="chip" id="staleChip" style="display:none;color:var(--yellow);border-color:rgba(255,214,0,.25)">&#9203; --</span>
    <?php if($isAdmin): ?>
    <a href="dashboard.php" class="btn-out" title="Painel completo">&#x1F4CA; Completo</a>
    <?php endif; ?>
    <div class="upill">
      <div class="av"><?= $uInitial ?></div>
      <span style="font-size:.8rem;font-weight:600"><?= $uNome ?></span>
    </div>
    <a href="perfil.php" class="btn-out">Perfil</a>
    <button id="btnPush" onclick="togglePush()" title="Ativar alertas no celular" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .6rem;color:var(--muted);font-size:.82rem;cursor:pointer;transition:all .2s">🔕</button>
    <button class="btn-out" onclick="doLogout()">Sair</button>
  </div>
</nav>

<!-- ═══ VISÃO GERAL (multi-sistema) ═══ -->
<div id="overviewPanel" style="display:none;padding:1rem 1.4rem;max-width:1200px;margin:0 auto">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
    <div>
      <div style="font-size:1.05rem;font-weight:700;color:var(--txt)">Visão Geral</div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:.15rem">Todos os seus sistemas</div>
    </div>
    <div style="display:flex;align-items:center;gap:.8rem">
      <span id="ovCountdown" style="font-size:.68rem;color:var(--muted)"></span>
      <span id="ovLastUpdate" style="font-size:.68rem;color:var(--muted)"></span>
      <button onclick="_ovCountdown=1" style="background:rgba(0,207,255,.06);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.22rem .6rem;color:var(--muted);font-size:.68rem;cursor:pointer" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">&#x21BA; Agora</button>
    </div>
  </div>
  <div id="ovGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.85rem"></div>
</div>

<!-- MAIN -->
<main id="mainContent" style="display:none">

  <!-- ═══ COL 1: Online + Limites + Status ═══ -->
  <div class="col-left">

    <!-- Online/Offline -->
    <div class="card online-card">
      <div class="wifi-icon" id="wifiIcon">
        <svg width="36" height="26" viewBox="0 0 36 26" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M2 9C9 2 27 2 34 9" stroke="#00e676" stroke-width="2.5" stroke-linecap="round" id="wArc3"/>
          <path d="M7 15C11 10 25 10 29 15" stroke="#00e676" stroke-width="2.5" stroke-linecap="round" id="wArc2"/>
          <path d="M12 20C14.5 17 21.5 17 24 20" stroke="#00e676" stroke-width="2.5" stroke-linecap="round" id="wArc1"/>
          <circle cx="18" cy="24" r="2.5" fill="#00e676" id="wDot"/>
        </svg>
      </div>
      <div class="online-txt" id="onlineCardTxt">Online</div>
    </div>

    <!-- Limites Superior -->
    <div class="card">
      <div class="card-hdr">
        <div class="hdr-icon">&#x1F4D0;</div>
        <span class="hdr-title">Limites &mdash; Superior</span>
      </div>
      <div class="lim-stack">
        <div class="lim max"><span>M&aacute;x:</span><span class="lim-val" id="supMax">--%</span></div>
        <div class="lim min"><span>M&iacute;n:</span><span class="lim-val" id="supMin">--%</span></div>
        <div class="lim crit"><span>Cr&iacute;t:</span><span class="lim-val" id="supCrit">--%</span></div>
      </div>
    </div>

    <!-- Limites Inferior -->
    <div class="card" id="cardLimitesInf">
      <div class="card-hdr">
        <div class="hdr-icon">&#x1F4D0;</div>
        <span class="hdr-title">Limites &mdash; Inferior</span>
      </div>
      <div class="lim-stack">
        <div class="lim max"><span>M&aacute;x:</span><span class="lim-val" id="infMax">--%</span></div>
        <div class="lim min"><span>M&iacute;n:</span><span class="lim-val" id="infMin">--%</span></div>
        <div class="lim crit"><span>Cr&iacute;t:</span><span class="lim-val" id="infCrit">--%</span></div>
      </div>
    </div>

    <!-- Status -->
    <div class="card">
      <div class="card-hdr">
        <div class="hdr-icon">&#x26A1;</div>
        <span class="hdr-title">Status</span>
        <span class="hdr-badge" id="statusBadge" style="color:var(--muted)">--</span>
      </div>
      <div class="status-box">
        <div class="status-lbl">
          <div class="status-sep"></div>STATUS<div class="status-sep"></div>
        </div>
        <div class="status-leds" id="statusLeds">
          <div class="sled off"></div>
          <div class="sled off"></div>
        </div>
      </div>
      <div style="margin-top:.55rem;display:flex;flex-direction:column;gap:.3rem">
        <div class="sf"><div class="sf-lbl">IP Local</div><div class="sf-val c" id="sysIp">--</div></div>
        <div class="sf"><div class="sf-lbl">Alarme</div><div class="sf-val g" id="sysAlarm">--</div></div>
      </div>
    </div>

  </div>

  <!-- ═══ COL 2: Reservatório Superior ═══ -->
  <div class="res-card sup">
    <!-- Alarm banner por tanque -->
    <div class="alarm-banner hidden" id="alarmBannerSup" style="width:100%">
      <span style="font-size:.95rem">&#x1F6A8;</span>
      <span class="alarm-text" id="alarmTextSup">Alarme ativo</span>
    </div>

    <div class="rc-hdr">
      <span class="rc-title">&#11014; Reservat&oacute;rio Superior</span>
      <span class="sbadge b-ok" id="supBadge">Normal</span>
    </div>

    <!-- SVG Tank Superior — idêntico ao dashboard.php -->
    <svg viewBox="0 0 300 480" width="110" height="176" style="display:block;overflow:visible;margin:.3rem auto">
      <defs>
        <linearGradient id="wGradS" x1="0" y1="0" x2="0" y2="1">
          <stop id="tankSupGradA" offset="0%" stop-color="#44ccff" stop-opacity=".75"/>
          <stop id="tankSupGradB" offset="100%" stop-color="#00b4ff" stop-opacity=".95"/>
        </linearGradient>
        <linearGradient id="glGS" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="rgba(255,255,255,.10)"/><stop offset="30%" stop-color="rgba(255,255,255,.02)"/>
          <stop offset="70%" stop-color="rgba(255,255,255,.02)"/><stop offset="100%" stop-color="rgba(255,255,255,.08)"/>
        </linearGradient>
        <linearGradient id="mHS" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="#555"/><stop offset="25%" stop-color="#888"/>
          <stop offset="50%" stop-color="#aaa"/><stop offset="75%" stop-color="#888"/><stop offset="100%" stop-color="#555"/>
        </linearGradient>
        <linearGradient id="mVS" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#777"/><stop offset="40%" stop-color="#444"/><stop offset="100%" stop-color="#222"/>
        </linearGradient>
        <linearGradient id="shGS" x1="0" y1="0" x2="0" y2="1">
          <stop offset="44%" stop-color="rgba(255,255,255,0)"/><stop offset="50%" stop-color="rgba(255,255,255,.07)"/>
          <stop offset="56%" stop-color="rgba(255,255,255,0)"/>
        </linearGradient>
        <!-- Barra colorida lateral: verde→amarelo→vermelho -->
        <linearGradient id="barGS" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#00e676"/>
          <stop offset="40%" stop-color="#ffd600"/>
          <stop offset="70%" stop-color="#ff8800"/>
          <stop offset="100%" stop-color="#ff4444"/>
        </linearGradient>
        <clipPath id="cylCS"><rect x="68" y="60" width="164" height="360" rx="4"/></clipPath>
        <filter id="glwFS"><feGaussianBlur stdDeviation="5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
        <filter id="tpGS"><feGaussianBlur stdDeviation="8"/></filter>
      </defs>
      <ellipse id="tankSupGlow" cx="150" cy="300" rx="110" ry="85" fill="rgba(0,180,255,.12)" filter="url(#tpGS)" class="tank-glow-pulse"/>
      <rect x="55" y="432" width="190" height="8" rx="3" fill="url(#mVS)" opacity=".85"/>
      <rect x="45" y="437" width="210" height="14" rx="4" fill="url(#mVS)" opacity=".7"/>
      <rect x="58" y="412" width="184" height="22" rx="5" fill="url(#mHS)"/>
      <rect x="68" y="60" width="164" height="360" rx="4" fill="rgba(5,12,25,.78)" stroke="rgba(255,255,255,.05)" stroke-width="1"/>
      <g clip-path="url(#cylCS)">
        <rect id="tankSupFill" x="68" y="420" width="164" height="0" fill="url(#wGradS)" filter="url(#glwFS)"/>
        <g id="tankSupWaveG" transform="translate(0,420)">
          <path fill="rgba(80,220,255,.42)" d="M48,0 Q80,-7 110,0 Q140,7 170,0 Q200,-7 232,0 Q262,7 300,0 L300,5 Q262,12 232,5 Q200,-2 170,5 Q140,12 110,5 Q80,-2 48,5 Z">
            <animateTransform attributeName="transform" type="translate" values="0 0;-22 0;0 0" dur="3s" repeatCount="indefinite"/>
          </path>
        </g>
        <circle class="tank-bubble" cx="88"  cy="420" r="4"   style="animation-duration:2.8s;animation-delay:0s"/>
        <circle class="tank-bubble" cx="125" cy="420" r="3"   style="animation-duration:3.6s;animation-delay:1.3s"/>
        <circle class="tank-bubble" cx="158" cy="420" r="5.5" style="animation-duration:2.3s;animation-delay:0.6s"/>
        <circle class="tank-bubble" cx="218" cy="420" r="3.5" style="animation-duration:3.2s;animation-delay:0.9s"/>
        <rect x="68" y="60" width="164" height="360" fill="url(#shGS)" opacity=".5">
          <animateTransform attributeName="transform" type="translate" values="0 360;0 -360" dur="5s" repeatCount="indefinite"/>
        </rect>
      </g>
      <rect x="68" y="60" width="164" height="360" rx="4" fill="url(#glGS)" pointer-events="none"/>
      <rect x="78" y="70" width="3" height="340" rx="1.5" fill="rgba(255,255,255,.06)"/>
      <line x1="228" y1="62" x2="228" y2="418" stroke="rgba(0,207,255,.15)" stroke-width="1.5"/>
      <circle cx="228" cy="416" r="3.5" fill="rgba(0,207,255,.08)" stroke="rgba(0,207,255,.65)" stroke-width="1.2"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2s" repeatCount="indefinite"/></circle>
      <rect x="58" y="38" width="184" height="26" rx="5" fill="url(#mHS)"/>
      <!-- Barra colorida lateral -->
      <rect x="242" y="62" width="12" height="356" rx="5" fill="rgba(255,255,255,.04)"/>
      <rect x="242" y="62" width="12" height="356" rx="5" fill="url(#barGS)" opacity=".85"/>
      <!-- Percentual no centro -->
      <text id="tankSupPct" x="150" y="280" text-anchor="middle" fill="white" font-size="52" font-weight="700" font-family="JetBrains Mono, monospace" opacity=".9">--%</text>
      <text id="tankSupLitros" x="150" y="320" text-anchor="middle" fill="rgba(255,255,255,.55)" font-size="20" font-family="JetBrains Mono, monospace">-- L</text>
    </svg>

    <div class="rc-level sup" id="supLv">--%</div>
    <div class="rc-litros" id="supVol">-- Litros</div>
    <div class="rc-bar-wrap"><div class="rc-bar sup" id="supBar" style="width:0%"></div></div>
  </div>

  <!-- ═══ COL 3: Reservatório Inferior ═══ -->
  <div class="res-card inf" id="cardReservatorioInf">
    <div class="alarm-banner hidden" id="alarmBannerInf" style="width:100%">
      <span style="font-size:.95rem">&#x1F6A8;</span>
      <span class="alarm-text" id="alarmTextInf">Alarme ativo</span>
    </div>

    <div class="rc-hdr">
      <span class="rc-title">&#11015; Reservat&oacute;rio Inferior</span>
      <span class="sbadge b-ok" id="infBadge">Normal</span>
    </div>

    <svg viewBox="0 0 300 480" width="110" height="176" style="display:block;overflow:visible;margin:.3rem auto">
      <defs>
        <linearGradient id="wGradI" x1="0" y1="0" x2="0" y2="1">
          <stop id="tankInfGradA" offset="0%" stop-color="#60a0ff" stop-opacity=".75"/>
          <stop id="tankInfGradB" offset="100%" stop-color="#1a55c8" stop-opacity=".95"/>
        </linearGradient>
        <linearGradient id="glGI" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="rgba(255,255,255,.10)"/><stop offset="30%" stop-color="rgba(255,255,255,.02)"/>
          <stop offset="70%" stop-color="rgba(255,255,255,.02)"/><stop offset="100%" stop-color="rgba(255,255,255,.08)"/>
        </linearGradient>
        <linearGradient id="barGI" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#00e676"/>
          <stop offset="40%" stop-color="#ffd600"/>
          <stop offset="70%" stop-color="#ff8800"/>
          <stop offset="100%" stop-color="#ff4444"/>
        </linearGradient>
        <clipPath id="cylCI"><rect x="68" y="60" width="164" height="360" rx="4"/></clipPath>
        <filter id="glwFI"><feGaussianBlur stdDeviation="5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
        <filter id="tpGI"><feGaussianBlur stdDeviation="8"/></filter>
      </defs>
      <ellipse id="tankInfGlow" cx="150" cy="300" rx="110" ry="85" fill="rgba(36,115,217,.12)" filter="url(#tpGI)" class="tank-glow-pulse"/>
      <rect x="55" y="432" width="190" height="8" rx="3" fill="url(#mVS)" opacity=".85"/>
      <rect x="45" y="437" width="210" height="14" rx="4" fill="url(#mVS)" opacity=".7"/>
      <rect x="58" y="412" width="184" height="22" rx="5" fill="url(#mHS)"/>
      <rect x="68" y="60" width="164" height="360" rx="4" fill="rgba(5,12,25,.78)" stroke="rgba(255,255,255,.05)" stroke-width="1"/>
      <g clip-path="url(#cylCI)">
        <rect id="tankInfFill" x="68" y="420" width="164" height="0" fill="url(#wGradI)" filter="url(#glwFI)"/>
        <g id="tankInfWaveG" transform="translate(0,420)">
          <path fill="rgba(80,150,255,.42)" d="M48,0 Q80,-7 110,0 Q140,7 170,0 Q200,-7 232,0 Q262,7 300,0 L300,5 Q262,12 232,5 Q200,-2 170,5 Q140,12 110,5 Q80,-2 48,5 Z">
            <animateTransform attributeName="transform" type="translate" values="0 0;-22 0;0 0" dur="3.5s" repeatCount="indefinite"/>
          </path>
        </g>
        <circle class="tank-bubble" cx="90"  cy="420" r="3.5" style="animation-duration:3.1s;animation-delay:.5s"/>
        <circle class="tank-bubble" cx="130" cy="420" r="4.5" style="animation-duration:2.6s;animation-delay:1.1s"/>
        <circle class="tank-bubble" cx="170" cy="420" r="3"   style="animation-duration:3.8s;animation-delay:.3s"/>
        <circle class="tank-bubble" cx="210" cy="420" r="4"   style="animation-duration:2.9s;animation-delay:1.7s"/>
        <rect x="68" y="60" width="164" height="360" fill="url(#shGS)" opacity=".5">
          <animateTransform attributeName="transform" type="translate" values="0 360;0 -360" dur="6s" repeatCount="indefinite"/>
        </rect>
      </g>
      <rect x="68" y="60" width="164" height="360" rx="4" fill="url(#glGI)" pointer-events="none"/>
      <rect x="78" y="70" width="3" height="340" rx="1.5" fill="rgba(255,255,255,.06)"/>
      <line x1="228" y1="62" x2="228" y2="418" stroke="rgba(36,115,217,.2)" stroke-width="1.5"/>
      <circle cx="228" cy="416" r="3.5" fill="rgba(36,115,217,.1)" stroke="rgba(36,115,217,.65)" stroke-width="1.2"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2.5s" repeatCount="indefinite"/></circle>
      <rect x="58" y="38" width="184" height="26" rx="5" fill="url(#mHS)"/>
      <rect x="242" y="62" width="12" height="356" rx="5" fill="rgba(255,255,255,.04)"/>
      <rect x="242" y="62" width="12" height="356" rx="5" fill="url(#barGI)" opacity=".85"/>
      <text id="tankInfPct" x="150" y="280" text-anchor="middle" fill="white" font-size="52" font-weight="700" font-family="JetBrains Mono, monospace" opacity=".9">--%</text>
      <text id="tankInfLitros" x="150" y="320" text-anchor="middle" fill="rgba(255,255,255,.55)" font-size="20" font-family="JetBrains Mono, monospace">-- L</text>
    </svg>

    <div class="rc-level inf" id="infLv">--%</div>
    <div class="rc-litros" id="infVol">-- Litros</div>
    <div class="rc-bar-wrap"><div class="rc-bar inf" id="infBar" style="width:0%"></div></div>
  </div>

  <!-- ═══ COL 4: Consumo + Info sistema ═══ -->
  <div class="col-left">

    <!-- Círculo consumo estilo app -->
    <div class="card" id="cardConsumo" style="text-align:center">
      <div class="card-hdr">
        <div class="hdr-icon" style="background:rgba(0,207,255,.07)">&#x1F4A7;</div>
        <span class="hdr-title">Consumo</span>
      </div>
      <div class="consumo-wrap">
        <div class="consumo-circle">
          <div class="consumo-unit">M&sup3;</div>
          <div class="consumo-val" id="consumoM3">--</div>
          <div class="consumo-lbl">Consumo</div>
        </div>
      </div>
      <div style="margin-top:.6rem;font-size:.65rem;color:var(--muted)" id="consumoSubLbl">
        Vol. atual: <span style="color:var(--yellow);font-family:'JetBrains Mono',monospace;font-weight:700" id="hidroVal">-- L</span>
      </div>
      <div style="margin-top:.25rem;font-size:.65rem;color:var(--muted)">
        Consumo 24h: <span style="color:var(--txt);font-family:'JetBrains Mono',monospace" id="consumoHojeL">-- L</span>
      </div>
    </div>


    <!-- Autonomia (se disponível) -->
    <div class="card" id="cardAutonomia" style="display:none">
      <div class="card-hdr">
        <div class="hdr-icon">&#x1F30A;</div>
        <span class="hdr-title">Autonomia H&iacute;drica</span>
        <span class="hdr-badge" id="autonomiaBadge" style="color:var(--cyan)">--</span>
      </div>
      <div style="text-align:center;padding:.5rem 0 .3rem">
        <div style="font-size:2.2rem;font-weight:900;font-family:'JetBrains Mono',monospace;line-height:1;color:var(--cyan)" id="autonomiaTotalVal">--</div>
        <div style="font-size:.7rem;color:var(--muted);margin-top:.25rem" id="autonomiaTotalSub"></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-top:.4rem">
        <div class="sf"><div class="sf-lbl">&#x2B06; Superior</div><div class="sf-val c" id="autonomiaSupVal">--</div><div style="font-size:.6rem;color:var(--muted);margin-top:.1rem" id="autonomiaSupSub"></div></div>
        <div class="sf"><div class="sf-lbl">&#x2B07; Inferior</div><div class="sf-val" style="color:#5599ff" id="autonomiaInfVal">--</div><div style="font-size:.6rem;color:var(--muted);margin-top:.1rem" id="autonomiaInfSub"></div></div>
      </div>
      <div style="font-size:.62rem;color:var(--muted);margin-top:.5rem;padding-top:.4rem;border-top:1px solid var(--bdr)" id="autonomiaConsumoInfo"></div>
    </div>

  </div>

</main>

<!-- ═══ HISTÓRICO DE NÍVEL ═══ -->
<div id="secHistorico" style="display:none" class="sec-wrap">
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#x1F4C8;</div>
      <span class="hdr-title">Hist&oacute;rico de N&iacute;vel</span>
      <span id="histPeriodoLbl" style="font-size:.6rem;color:var(--muted);margin-left:auto"></span>
    </div>
    <div class="chart-wrap"><canvas id="histChart"></canvas></div>
  </div>
</div>

<!-- ═══ RESUMO MENSAL ═══ -->
<div id="secResumo" style="display:none" class="sec-wrap" style="padding-top:0">
  <div class="sec-hdr">Resumo Mensal</div>
  <div id="resumoGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(155px,1fr));gap:.65rem"></div>
</div>

<script>
// ── API helpers ──────────────────────────────────────────────────────────────
let _csrfToken = '';
const api = (action, params='', timeoutMs=14000, externalSignal=null, fetchOpts={}) => {
  const ctrl = new AbortController();
  const tid = setTimeout(() => ctrl.abort(), timeoutMs);
  if (externalSignal) externalSignal.addEventListener('abort', () => ctrl.abort());
  const method = (fetchOpts.method || 'GET').toUpperCase();
  const headers = { ...(fetchOpts.headers || {}) };
  if (method === 'POST' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
  return fetch(`api/?action=${action}${params}`, {
    signal: ctrl.signal, credentials: 'include', cache: 'no-store', ...fetchOpts, headers
  }).then(r => r.json()).catch(() => ({})).finally(() => clearTimeout(tid));
};
const post = (action, body) => api(action, '', 14000, null, {
  method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
});

// ── Variáveis de estado ─────────────────────────────────────────────────────
let refreshInterval;
let configSistema = null;
let lastStatusData = null;
let _alertThresholds = { nivel_sup_warn:25, nivel_sup_crit:15, nivel_inf_warn:25, nivel_inf_crit:15 };
let _alertState = {};
let _lastFetchTs = 0;
let _prevHidroHoje = null;
let _bgCtrl = null;

// ── Stale chip ─────────────────────────────────────────────────────────────
setInterval(() => {
  const chip = document.getElementById('staleChip');
  if (!chip || !_lastFetchTs) return;
  const mins = Math.floor((Date.now() - _lastFetchTs) / 60000);
  if (mins >= 2) { chip.style.display = ''; chip.textContent = `⏳ ${mins}m atrás`; }
  else { chip.style.display = 'none'; }
}, 30000);

// ── Helpers ─────────────────────────────────────────────────────────────────
/** prefix: 'sup' | 'inf' — usa limiares do tanque correto; >100% = ultrapassagem (crítico visual). */
function lvlClassTank(prefix, n) {
  if (n === null || n === undefined || Number.isNaN(n)) return 'ok';
  if (n > 100) return 'crit';
  const t = _alertThresholds;
  const c = t[`nivel_${prefix}_crit`];
  const w = t[`nivel_${prefix}_warn`];
  if (n <= c) return 'crit';
  if (n <= w) return 'warn';
  return 'ok';
}
function badgeInfoTank(prefix, n) {
  const cl = lvlClassTank(prefix, n);
  if (cl === 'crit' && n > 100) return ['b-crit', 'Acima do máx.'];
  if (cl === 'crit') return ['b-crit', 'Crítico'];
  if (cl === 'warn') return ['b-warn', 'Atenção'];
  return ['b-ok', 'Normal'];
}
function fmtVol(v) {
  if (v === null || v === undefined) return '-- Litros';
  const n = parseFloat(v);
  if (isNaN(n)) return '-- Litros';
  return n.toLocaleString('pt-BR') + ' Litros';
}

// ── Atualizar SVG tank ──────────────────────────────────────────────────────
function setTankSVG(prefix, pct) {
  const cap = prefix === 'sup' ? 'Sup' : 'Inf';
  const p = Math.max(0, Math.min(100, pct));
  const wH = Math.round((p / 100) * 360);
  const wY = 420 - wH;
  const tF   = document.getElementById(`tank${cap}Fill`);
  const tWG  = document.getElementById(`tank${cap}WaveG`);
  const tPct = document.getElementById(`tank${cap}Pct`);
  const tGA  = document.getElementById(`tank${cap}GradA`);
  const tGB  = document.getElementById(`tank${cap}GradB`);
  const tGlw = document.getElementById(`tank${cap}Glow`);
  if (tF) { tF.setAttribute('y', wY); tF.setAttribute('height', wH); }
  if (tWG) tWG.setAttribute('transform', `translate(0,${wY})`);
  if (tPct) {
    tPct.textContent = Math.round(p) + '%';
    const ty = Math.min(410, Math.max(120, wY + Math.max(Math.round(wH / 2), 50) + 20));
    tPct.setAttribute('y', ty);
  }
  let wA, wB, gC;
  if (p < 20) { wA='#ff4444'; wB='#cc0000'; gC='rgba(255,60,60,.15)'; }
  else if (p < 50) { wA='#ffcc44'; wB='#cc7700'; gC='rgba(255,180,0,.12)'; }
  else {
    wA = prefix==='sup' ? '#44ccff' : '#60a0ff';
    wB = prefix==='sup' ? '#00b4ff' : '#1a55c8';
    gC = prefix==='sup' ? 'rgba(0,180,255,.12)' : 'rgba(36,115,217,.12)';
  }
  if (tGA) tGA.setAttribute('stop-color', wA);
  if (tGB) tGB.setAttribute('stop-color', wB);
  if (tGlw) tGlw.setAttribute('fill', gC);
}

// ── Atualizar litros no SVG ─────────────────────────────────────────────────
function setTankLitros(prefix, vol) {
  const cap = prefix === 'sup' ? 'Sup' : 'Inf';
  const el = document.getElementById(`tank${cap}Litros`);
  if (!el) return;
  el.textContent = vol !== null ? parseFloat(vol).toLocaleString('pt-BR') + ' L' : '-- L';
}

// ── Render Status ───────────────────────────────────────────────────────────
function renderStatus(data) {
  const s = data?.status_sistema; if (!s) return;

  const rawSup = s.nivelPrcTanqueSuperior ?? s.nivelPrc ?? null;
  const rawInf = s.nivelPrcTanqueInferior ?? s.nivelPrcInf ?? null;
  const hasSup = rawSup !== null && rawSup !== undefined;
  const hasInf = rawInf !== null && rawInf !== undefined;
  const nSup = hasSup ? Math.max(0, Math.min(100, parseFloat(rawSup))) : 0;
  const nInf = hasInf ? Math.max(0, Math.min(100, parseFloat(rawInf))) : 0;
  const vSup = s.volumeNivelTanqueSuperior ?? null;
  const vInf = s.volumeNivelTanqueInferior ?? null;
  const h1   = parseFloat(s.hidrometro1 ?? s.hidrometro ?? 0);

  // Offline = sem update MQTT por 30+ min (usa _stale_min se disponível)
  const staleMin = data._stale_min;
  const online = staleMin !== undefined ? staleMin < 30 : (s.ip_local && s.ip_local !== '0.0.0.0');

  // Mostrar/ocultar reservatório inferior e seus limites
  const cardResInf = document.getElementById('cardReservatorioInf');
  const cardLimInf = document.getElementById('cardLimitesInf');
  if (cardResInf) cardResInf.style.display = hasInf ? '' : 'none';
  if (cardLimInf) cardLimInf.style.display = hasInf ? '' : 'none';

  // NAV pill
  const utEl = document.getElementById('updateTime'); if (utEl) utEl.textContent = data.data_update ?? '--';
  const nb = document.getElementById('onlinePill');
  if (nb) { nb.style.display='inline-flex'; nb.className='pill '+(online?'':'off'); }
  const otEl = document.getElementById('onlineText'); if (otEl) otEl.textContent = online ? 'Online' : 'Offline';

  // Online card
  const oct = document.getElementById('onlineCardTxt');
  if (oct) { oct.textContent = online ? 'Online' : 'Offline'; oct.className = 'online-txt' + (online ? '' : ' off'); }
  ['wArc1','wArc2','wArc3','wDot'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.style.stroke = online ? '#00e676' : '#ff4444';
  });
  const wDot = document.getElementById('wDot');
  if (wDot) wDot.setAttribute('fill', online ? '#00e676' : '#ff4444');

  // Limites — usa sempre _alertThresholds (configurável pelo admin em modalAlertas)
  const t = _alertThresholds;
  const el = id => document.getElementById(id);
  // Superior: Max=100% fixo, Atenção=warn, Crítico=crit
  if (el('supMax'))  el('supMax').textContent  = '100%';
  if (el('supMin'))  el('supMin').textContent  = t.nivel_sup_warn + '%';
  if (el('supCrit')) el('supCrit').textContent = t.nivel_sup_crit + '%';
  // Inferior
  if (el('infMax'))  el('infMax').textContent  = '100%';
  if (el('infMin'))  el('infMin').textContent  = t.nivel_inf_warn + '%';
  if (el('infCrit')) el('infCrit').textContent = t.nivel_inf_crit + '%';

  // Status LEDs — com lógica de tendência para MCX/MDR
  const trend  = data._trend  ?? null;   // 'rising' | 'falling' | 'stable' | null
  const atCrit = hasSup && nSup <= t.nivel_sup_crit;
  const leds = document.getElementById('statusLeds');
  if (leds) {
    let c1 = lvlClassTank('sup', nSup);
    // Tendência: nível crítico (baixo) + subindo → normaliza; + caindo → crítico (só faixa ≤ crit, não ultrapassagem)
    if (atCrit && trend === 'rising')  c1 = 'ok';
    if (atCrit && trend === 'falling') c1 = 'crit';
    const c2 = hasInf ? lvlClassTank('inf', nInf) : null;
    const led2 = c2 ? `<div class="sled ${c2==='ok'?'on':'off'}" title="Inferior: ${nInf}%"></div>` : '';
    leds.innerHTML = `<div class="sled ${c1==='ok'?'on':'off'}" title="Superior: ${nSup}%"></div>${led2}`;
    const sb = document.getElementById('statusBadge');
    if (sb) {
      const worst = (c1==='crit'||(c2&&c2==='crit')) ? 'Crítico' : (c1==='warn'||(c2&&c2==='warn')) ? 'Atenção' : 'Normal';
      const wc = worst==='Crítico' ? 'var(--red)' : worst==='Atenção' ? 'var(--yellow)' : 'var(--green)';
      sb.textContent = worst; sb.style.color = wc;
    }
  }
  // IP (mantido no card de status esquerdo)
  if(el('sysIp')) el('sysIp').textContent = s.ip_local || '--';

  // Atualização + alerta nas info-fields do Status card
  if (el('sysAlarm')) el('sysAlarm').textContent = '--'; // atualizado por renderDashboard

  // Hidrômetro
  const hFinal = h1 > 0 ? h1.toFixed(2) : '0.00';
  if (el('hidroVal')) el('hidroVal').textContent = parseFloat(hFinal).toLocaleString('pt-BR') + ' L';

  // Reservatórios SVG + UI
  const updateRes = (prefix, n, vol, badge, lv, volEl, bar) => {
    setTankSVG(prefix, n);
    setTankLitros(prefix, vol);
    const raw = (typeof n === 'number' && !Number.isNaN(n)) ? n : null;
    const pct = raw !== null ? Math.max(0, Math.min(100, raw)) : 0;
    const tc = _alertThresholds[`nivel_${prefix}_crit`];
    const tw = _alertThresholds[`nivel_${prefix}_warn`];
    const color = raw !== null && raw > 100 ? 'var(--red)'
      : pct <= tc ? 'var(--red)' : pct <= tw ? 'var(--yellow)' : (prefix === 'sup' ? 'var(--cyan)' : 'var(--blue)');
    const pctLabel = raw !== null && raw > 100 ? (Math.round(raw * 10) / 10) + '%' : Math.round(pct) + '%';
    if (el(lv)) { el(lv).textContent = pctLabel; el(lv).style.color = color; }
    if (el(volEl)) el(volEl).textContent = fmtVol(vol);
    if (el(bar)) el(bar).style.width = pct + '%';
    const [bc, bl] = badgeInfoTank(prefix, n);
    if (el(badge)) { el(badge).className = 'sbadge ' + bc; el(badge).textContent = bl; }
    // Alarme por tanque: ultrapassagem >100% | crítico | abaixo do mínimo (aviso)
    const bannerEl = el(prefix==='sup' ? 'alarmBannerSup' : 'alarmBannerInf');
    const txtEl    = el(prefix==='sup' ? 'alarmTextSup'   : 'alarmTextInf');
    if (bannerEl && txtEl) {
      if (raw !== null && raw > 100) {
        bannerEl.classList.remove('hidden');
        txtEl.textContent = `Nível ${prefix==='sup'?'superior':'inferior'} acima de 100%: ${(Math.round(raw * 10) / 10)}%`;
      } else if (pct <= _alertThresholds[`nivel_${prefix}_crit`]) {
        bannerEl.classList.remove('hidden');
        txtEl.textContent = `Nível ${prefix==='sup'?'superior':'inferior'} crítico (≤ ${_alertThresholds[`nivel_${prefix}_crit`]}%): ${pct}%`;
      } else if (pct <= _alertThresholds[`nivel_${prefix}_warn`]) {
        bannerEl.classList.remove('hidden');
        txtEl.textContent = `Nível ${prefix==='sup'?'superior':'inferior'} abaixo do mínimo (≤ ${_alertThresholds[`nivel_${prefix}_warn`]}%): ${pct}%`;
      } else {
        bannerEl.classList.add('hidden');
      }
    }
  };
  if (hasSup) updateRes('sup', nSup, vSup, 'supBadge', 'supLv', 'supVol', 'supBar');
  if (hasInf) updateRes('inf', nInf, vInf, 'infBadge', 'infLv', 'infVol', 'infBar');
}

// ── Render Dashboard (alarme global) ───────────────────────────────────────
function renderDashboard(data) {
  const sysAlEl1 = document.getElementById('sysAlarm');
  const sysAlEl2 = document.getElementById('sysAlarmCol4');
  if (data?._noPerm) {
    if (sysAlEl1) { sysAlEl1.textContent = '—'; sysAlEl1.className = 'sf-val'; sysAlEl1.style.color = 'var(--muted)'; }
    if (sysAlEl2) { sysAlEl2.textContent = '—'; sysAlEl2.className = 'sf-val'; sysAlEl2.style.color = 'var(--muted)'; }
    return;
  }
  const al = (data?.alarme ?? []).filter(a => a && a !== 'Sem alarme');
  if (al.length) {
    if (sysAlEl1) { sysAlEl1.textContent = al[0]; sysAlEl1.className = 'sf-val r'; }
    if (sysAlEl2) { sysAlEl2.textContent = al[0]; sysAlEl2.className = 'sf-val r'; }
  } else {
    if (sysAlEl1) { sysAlEl1.textContent = 'Sem alarme'; sysAlEl1.className = 'sf-val g'; }
    if (sysAlEl2) { sysAlEl2.textContent = 'Sem alarme'; sysAlEl2.className = 'sf-val g'; }
  }
}

// ── Render Consumo ──────────────────────────────────────────────────────────
function renderConsumo(cData) {
  if (!cData) return;
  const el = id => document.getElementById(id);
  const cardConsumo = document.getElementById('cardConsumo');
  if (cData._noPerm) {
    if (cardConsumo) cardConsumo.style.display = 'none';
    return;
  }
  if (cardConsumo) cardConsumo.style.display = '';
  // Consumo MCX/MDR (consumo_mcx)
  if (cData.consumo_litros !== undefined) {
    const litros = parseFloat(cData.consumo_litros);
    const m3 = (litros / 1000).toLocaleString('pt-BR', {minimumFractionDigits:3, maximumFractionDigits:3});
    const lStr = litros.toLocaleString('pt-BR', {maximumFractionDigits:0}) + ' L';
    if (el('consumoM3')) el('consumoM3').textContent = m3;
    if (el('consumoHojeL')) el('consumoHojeL').textContent = lStr;
    if (el('hidroVal')) {
      const volL = cData.vol_atual_l;
      el('hidroVal').textContent = volL !== null ? parseFloat(volL).toLocaleString('pt-BR') + ' L' : '-- L';
      el('hidroVal').parentElement.querySelector('.consumo-lbl') && null;
    }
    return;
  }
  // Monitron (consumo_volume / hidro)
  if (cData.hidro_hoje != null) {
    const litros = parseFloat(cData.hidro_hoje);
    const m3 = (litros / 1000).toLocaleString('pt-BR', {minimumFractionDigits:3, maximumFractionDigits:3});
    const lStr = litros.toLocaleString('pt-BR', {maximumFractionDigits:0}) + ' L';
    if (el('consumoM3')) el('consumoM3').textContent = m3;
    if (el('consumoHojeL')) el('consumoHojeL').textContent = lStr;
  }
}

// ── Render Autonomia (reutilizado do dashboard completo) ──────────────────
function renderAutonomia(d) {
  const card = document.getElementById('cardAutonomia'); if (!card) return;
  const temDados = d && d.ok && (d.capacidade_m3_sup !== null || d.capacidade_m3_inf !== null);
  if (!temDados) { card.style.display='none'; return; }
  card.style.display='';
  const limCrit=d.autonomia_critico_h??6, limAviso=d.autonomia_aviso_h??12;
  const fmtH = h => {
    if(h===null) return {txt:'—',sub:'sem dados',cor:'var(--muted)'};
    const fmt=h>=48?Math.round(h/24)+'d':h>=24?Math.round(h/24)+'d '+Math.round(h%24)+'h':Math.round(h)+'h';
    if(h>limAviso) return {txt:fmt,sub:Math.round(h)+'h · suficiente',cor:'#00d97e'};
    if(h>limCrit)  return {txt:fmt,sub:'atenção',cor:'#f5a623'};
    return {txt:fmt,sub:'crítico — reabastecer',cor:'#f0445a'};
  };
  const capSup=d.capacidade_m3_sup, capInf=d.capacidade_m3_inf;
  const nSup = d.nivel_sup_pct == null ? null : Math.min(100, Math.max(0, d.nivel_sup_pct));
  const nInf = d.nivel_inf_pct == null ? null : Math.min(100, Math.max(0, d.nivel_inf_pct));
  const cd=d.consumo_medio_m3_mes>0?d.consumo_medio_m3_mes/30:0;
  let autonomiaTotal=null;
  if(cd>0){let vT=0,tC=false;
    if(capSup!==null&&nSup!==null){vT+=(nSup/100)*capSup;tC=true;}
    if(capInf!==null&&nInf!==null){vT+=(nInf/100)*capInf;tC=true;}
    if(tC)autonomiaTotal=(vT/cd)*24;
  }
  const total=fmtH(autonomiaTotal), sup=fmtH(d.autonomia_h_sup), inf=fmtH(d.autonomia_h_inf);
  const el=id=>document.getElementById(id);
  if(el('autonomiaTotalVal')){el('autonomiaTotalVal').textContent=total.txt;el('autonomiaTotalVal').style.color=total.cor;}
  if(el('autonomiaTotalSub'))el('autonomiaTotalSub').textContent=total.sub;
  if(el('autonomiaSupVal')){el('autonomiaSupVal').textContent=sup.txt;el('autonomiaSupVal').style.color=sup.cor;}
  if(el('autonomiaSupSub'))el('autonomiaSupSub').textContent=sup.sub;
  if(el('autonomiaInfVal')){el('autonomiaInfVal').textContent=inf.txt;el('autonomiaInfVal').style.color=inf.cor;}
  if(el('autonomiaInfSub'))el('autonomiaInfSub').textContent=inf.sub;
  const badge=el('autonomiaBadge');
  if(badge&&autonomiaTotal!==null){const fc=fmtH(autonomiaTotal);badge.textContent=fc.txt;badge.style.color=fc.cor;}
  const info=el('autonomiaConsumoInfo');
  if(info){const p=[];
    if(d.consumo_fonte==='hidrometro')p.push(`Consumo médio: ${d.consumo_medio_m3_mes.toFixed(1)} m³/mês`);
    else if(d.consumo_fonte==='estimado')p.push(`Estimado: ${d.consumo_diario_m3} m³/dia`);
    else p.push('Sem dados de consumo');
    if(d.vol_atual_m3_sup!==null)p.push(`Vol. sup: ${d.vol_atual_m3_sup} m³`);
    if(d.vol_atual_m3_inf!==null)p.push(`Vol. inf: ${d.vol_atual_m3_inf} m³`);
    info.textContent=p.join(' · ');
  }
  if(d.sem_consumo&&el('autonomiaTotalVal')){
    const volT=(d.vol_atual_m3_sup??0)+(d.vol_atual_m3_inf??0);
    el('autonomiaTotalVal').textContent=volT.toFixed(1)+' m³';el('autonomiaTotalVal').style.color='var(--cyan)';
    if(el('autonomiaTotalSub'))el('autonomiaTotalSub').textContent='volume disponível · sem histórico de consumo';
  }
}

// ── Loading overlay progress ────────────────────────────────────────────────
let _ldTimer = null;
let _ldVal   = 0;
function ldSetPct(p) {
  _ldVal = Math.max(0, Math.min(100, p));
  const water = document.querySelector('.ld-water');
  const pct   = document.getElementById('ldPct');
  if (water) water.style.top = (100 - _ldVal) + '%';
  if (pct)   pct.textContent  = Math.round(_ldVal) + '%';
}
function ldStart() {
  clearInterval(_ldTimer);
  ldSetPct(0);
  // Sobe rapidamente até ~70%, depois desacelera esperando a API
  _ldTimer = setInterval(() => {
    const step = _ldVal < 30 ? 4 : _ldVal < 60 ? 2 : _ldVal < 85 ? 0.6 : 0.1;
    ldSetPct(_ldVal + step);
    if (_ldVal >= 90) clearInterval(_ldTimer);
  }, 80);
}
function ldFinish() {
  clearInterval(_ldTimer);
  ldSetPct(100);
}

// ── Visão Geral (multi-sistema) ─────────────────────────────────────────────
let _ovSistemas = [];
let _ovStatus   = {};
let _ovInterval = null;
let _ovCountdown = 60;
let _ovCountTimer = null;

function recursoBloqueadoHTML(titulo, subtitulo) {
  return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.55rem;padding:1.4rem 1rem;background:rgba(0,0,0,.16);border:1px dashed rgba(255,255,255,.1);border-radius:10px;text-align:center">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
    <div style="font-size:.74rem;font-weight:600;color:rgba(255,255,255,.42)">${titulo}</div>
    <div style="font-size:.65rem;color:rgba(255,255,255,.26);max-width:22rem;line-height:1.35">${subtitulo}</div>
  </div>`;
}
function acaoPermiteCodigo(codigo, acao) {
  if (window._isAdmin) return true;
  const p = (window._perfilMap || {})[codigo];
  if (!p) return false;
  if ((p.acoes || []).includes('*')) return true;
  return (p.acoes || []).includes(acao);
}
function planoPermiteCodigo(codigo, feature) {
  if (window._isAdmin) return true;
  const p = (window._planoMap || {})[codigo];
  if (!p) return false;
  if ((p.features || []).includes('*')) return true;
  return (p.features || []).includes(feature);
}

function showOverview() {
  clearInterval(refreshInterval);
  document.getElementById('mainContent').style.display = 'none';
  document.getElementById('loadingOverlay').classList.add('fade');
  document.getElementById('overviewPanel').style.display = '';
  document.getElementById('sysSelect').value = '';
  if (window.AqWhiteLabel) AqWhiteLabel.reset();
  // Oculta seções fora do mainContent ao entrar na visão geral
  const sH = document.getElementById('secHistorico'); if (sH) sH.style.display = 'none';
  const sR = document.getElementById('secResumo');    if (sR) sR.style.display = 'none';
  renderOvCards();
  loadOvStatus();
  _startOvRefresh();
}

function hideOverview() {
  document.getElementById('overviewPanel').style.display = 'none';
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
}

function _startOvRefresh() {
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
  _ovCountdown = 60;
  _ovInterval = setInterval(() => loadOvStatus(), 60000);
  _ovCountTimer = setInterval(() => {
    _ovCountdown--;
    const el = document.getElementById('ovCountdown');
    if (el) el.textContent = `Próxima em ${_ovCountdown}s`;
    if (_ovCountdown <= 0) { _ovCountdown = 60; loadOvStatus(); }
  }, 1000);
}

async function loadOvStatus() {
  try {
    const handles = _ovSistemas.map(s => {
      const ok = acaoPermiteCodigo(s.codigo, 'status') && planoPermiteCodigo(s.codigo, 'status');
      return ok
        ? api('status', `&codigo=${s.codigo}`, 8000).then(d => ({ codigo: s.codigo, d })).catch(() => ({ codigo: s.codigo, d: null }))
        : Promise.resolve({ codigo: s.codigo, d: null });
    });
    const results = await Promise.all(handles);
    results.forEach(({ codigo, d }) => {
      const ss = d?.status_sistema ?? null;
      const staleMin = d?._stale_min;
      _ovStatus[codigo] = {
        online:   staleMin !== undefined ? staleMin < 30 : !!ss,
        nivelSup: ss?.nivelPrcTanqueSuperior ?? null,
        nivelInf: ss?.nivelPrcTanqueInferior ?? null,
        update:   d?.data_update ?? null,
      };
    });
    renderOvCards();
    const now = new Date().toLocaleTimeString('pt-BR', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
    const el = document.getElementById('ovLastUpdate');
    if (el) el.textContent = 'Atualizado às ' + now;
    _ovCountdown = 60;
  } catch(e) {}
}

function renderOvCards() {
  const el = document.getElementById('ovGrid');
  if (!el || !_ovSistemas.length) return;

  const lvlColor = v => v === null ? 'var(--muted)' : (v < 20 ? '#ff4d4d' : (v < 40 ? '#f59e0b' : '#00d97e'));

  el.innerHTML = _ovSistemas.map(s => {
    const st    = _ovStatus[s.codigo] || {};
    const online = st.online;
    const dotClr = online === undefined ? 'var(--muted)' : (online ? '#00d97e' : '#ff4d4d');
    const stLbl  = online === undefined ? '...' : (online ? 'Online' : 'Offline');
    const ns     = st.nivelSup;
    const ni     = st.nivelInf;

    const barHtml = (label, val) => val !== null && val !== undefined ? `
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.25rem">
          <span style="font-size:.65rem;color:var(--muted)">${label}</span>
          <span class="ov-pct" style="color:${lvlColor(val)}">${Math.round(val)}%</span>
        </div>
        <div class="ov-bar-wrap"><div class="ov-bar" style="width:${val}%;background:${lvlColor(val)}"></div></div>
      </div>` : '';

    const nome = s.alias || s.idtexto;
    return `<div class="ov-card" onclick="hideOverview();loadDashboard(${s.codigo})">
      <div>
        <div class="ov-card-name" title="${esc(nome)}">${esc(nome)}</div>
        ${s.local ? `<div class="ov-card-local">${esc(s.local)}</div>` : ''}
      </div>
      <div class="ov-status-row">
        <span class="ov-dot" style="background:${dotClr};box-shadow:0 0 6px ${dotClr}66"></span>
        <span style="font-size:.72rem;font-weight:600;color:${dotClr}">${stLbl}</span>
      </div>
      ${barHtml('Reservatório Superior', ns)}
      ${barHtml('Reservatório Inferior', ni)}
      ${ns === null && ni === null && online ? '<div style="font-size:.68rem;color:var(--muted)">Aguardando leitura...</div>' : ''}
    </div>`;
  }).join('');
}

// ── Toast ───────────────────────────────────────────────────────────────────
function showToast(title, msg, type='info', dur=5000) {
  const wrap = document.getElementById('toastWrap'); if (!wrap) return;
  const t = document.createElement('div'); t.className='toast'+(type==='warn'?' warn':type==='crit'?' crit':'');
  const ico = type==='crit'?'🚨':type==='warn'?'⚠️':'ℹ️';
  t.innerHTML=`<span class="toast-ico">${ico}</span><div class="toast-body"><div class="toast-title">${title}</div><div class="toast-msg">${msg}</div></div><button class="toast-close" onclick="this.parentElement.remove()">✕</button>`;
  wrap.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';t.style.transition='opacity .4s';setTimeout(()=>t.remove(),400);},dur);
}

// ── Load Dashboard ──────────────────────────────────────────────────────────
async function loadDashboard(codigo, silent=false) {
  if (!codigo) return;
  sessionStorage.setItem('aq_last_sistema_mcx', String(codigo));
  clearInterval(refreshInterval);
  if (!silent && window.AqWhiteLabel) {
    AqWhiteLabel.applyForSistema(codigo).then((b) => {
      const selOpt2 = document.getElementById('sysSelect');
      const opt2 = selOpt2 && selOpt2.querySelector(`option[value="${codigo}"]`);
      if (opt2) {
        const brand = (b && b.nome_produto) ? b.nome_produto : 'AquaIOT';
        document.title = brand + ' — ' + opt2.textContent;
      }
    });
  }
  // Atualiza título da aba com alias/nome do sistema selecionado
  const selOpt = document.getElementById('sysSelect');
  if (selOpt) {
    selOpt.value = String(codigo);
    const opt = selOpt.querySelector(`option[value="${codigo}"]`);
    if (opt) document.title = 'AquaIOT — ' + opt.textContent;
  }
  const canAlertas = acaoPermiteCodigo(codigo, 'alertas_get') && planoPermiteCodigo(codigo, 'alertas');
  if (canAlertas) {
    api('alertas_get', `&sistema=${codigo}`, 5000).then(t => {
      if (t?.ok) _alertThresholds = { nivel_sup_warn:t.nivel_sup_warn, nivel_sup_crit:t.nivel_sup_crit, nivel_inf_warn:t.nivel_inf_warn, nivel_inf_crit:t.nivel_inf_crit };
    }).catch(()=>{});
  }
  if (!silent) {
    configSistema=null; lastStatusData=null;
    hideOverview();
    document.getElementById('mainContent').style.display='none';
    const lo=document.getElementById('loadingOverlay');
    lo.classList.remove('fade'); lo.style.opacity='1'; lo.style.pointerEvents='auto';
    ldStart();
  }
  const canStatus = acaoPermiteCodigo(codigo, 'status') && planoPermiteCodigo(codigo, 'status');
  const canDashboard = acaoPermiteCodigo(codigo, 'dashboard') && planoPermiteCodigo(codigo, 'status');
  const mc = document.getElementById('mainContent');
  if (mc) {
    let g = document.getElementById('dashPermGate');
    if (!g) { g = document.createElement('div'); g.id = 'dashPermGate'; mc.insertBefore(g, mc.firstChild); }
    if (!canStatus && !window._isAdmin) {
      g.innerHTML = recursoBloqueadoHTML('Monitoramento em tempo real', 'O seu perfil ou o plano não inclui leitura de status.');
      g.style.display = 'block';
    } else { g.innerHTML = ''; g.style.display = 'none'; }
  }
  try {
    const [sRes, dRes] = await Promise.all([
      canStatus ? api('status', `&codigo=${codigo}`) : Promise.resolve(null),
      canDashboard ? api('dashboard', `&codigo=${codigo}`) : Promise.resolve({ _noPerm: true }),
    ]);
    lastStatusData = sRes;
    if (sRes?.status_sistema) { _lastFetchTs = Date.now(); const chip=document.getElementById('staleChip'); if(chip)chip.style.display='none'; }
    try{ if (sRes) renderStatus(sRes); }catch(e){console.error('renderStatus',e);}
    try{ renderDashboard(canDashboard ? dRes : { _noPerm: true }); }catch(e){console.error('renderDashboard',e);}
  } catch(e){ console.error(e); }
  if (!silent) {
    ldFinish();
    document.getElementById('mainContent').style.display='grid';
    const lo=document.getElementById('loadingOverlay');
    lo.style.opacity='0'; lo.style.pointerEvents='none'; lo.classList.add('fade');
  }
  refreshInterval = setInterval(()=>loadDashboard(codigo, true), 30000);
  // Background: config + consumo + autonomia
  if (_bgCtrl) _bgCtrl.abort();
  _bgCtrl = new AbortController();
  const bgSig = _bgCtrl.signal;
  const canCfg = acaoPermiteCodigo(codigo, 'sistema_config') && planoPermiteCodigo(codigo, 'configuracao');
  const canVol = acaoPermiteCodigo(codigo, 'consumo') && planoPermiteCodigo(codigo, 'consumo');
  const canAut = acaoPermiteCodigo(codigo, 'autonomia_get') && planoPermiteCodigo(codigo, 'autonomia');
  const cardAut = document.getElementById('cardAutonomia');
  if (cardAut) cardAut.style.display = canAut ? '' : 'none';
  // Detecta hardware da resposta de status para escolher API de consumo
  const isMcxMdr = lastStatusData?._hardware === 'mcx30' || lastStatusData?._hardware === 'mdr';
  const consumoAction = !canVol
    ? Promise.resolve({ _noPerm: true })
    : (isMcxMdr
      ? api('consumo_mcx', `&codigo=${codigo}`, 14000, bgSig)
      : api('consumo_volume', `&codigo=${codigo}&tipo=sup`, 14000, bgSig));

  Promise.all([
    canCfg ? api('sistema_config', `&codigo=${codigo}`, 8000, bgSig) : Promise.resolve(null),
    consumoAction,
    canAut ? api('autonomia_get', `&codigo=${codigo}`, 10000, bgSig) : Promise.resolve({ ok: false }),
  ]).then(([cfgRes, cRes, autRes]) => {
    if (bgSig.aborted) return;
    if (cfgRes?.config_sistema) {
      const cfg = cfgRes.config_sistema;
      if (!cfg.configuracao){ const{calibracao:_cal,...rest}=cfg; configSistema={configuracao:rest,calibracao:_cal??null}; }
      else{ configSistema=cfg; }
      if (lastStatusData) renderStatus(lastStatusData);
    }
    renderConsumo(cRes);
    renderAutonomia(autRes);
  }).catch(()=>{});

  // Histórico + Resumo Mensal (apenas na primeira carga, não no refresh silencioso)
  if (!silent) {
    loadHistorico(codigo).catch(()=>{});
    loadResumoMensal(codigo).catch(()=>{});
  }
}

// ── Histórico de Nível ──────────────────────────────────────────────────────
let _histChart = null;
async function loadHistorico(codigo) {
  const secEl = document.getElementById('secHistorico');
  if (!secEl) return;
  const canHist = acaoPermiteCodigo(codigo, 'nivel') && planoPermiteCodigo(codigo, 'historico');
  if (!canHist) {
    secEl.style.display = 'none';
    return;
  }
  const pad2 = n => String(n).padStart(2,'0');
  const hoje = new Date();
  const fmtDate = d => `${d.getFullYear()}-${pad2(d.getMonth()+1)}-${pad2(d.getDate())}`;
  const dtfim = fmtDate(hoje);
  const d7 = new Date(hoje - 7 * 86400000);
  const dtini = fmtDate(d7);
  const lbl = document.getElementById('histPeriodoLbl');
  if (lbl) lbl.textContent = `${dtini.split('-').reverse().join('/')} → ${dtfim.split('-').reverse().join('/')}`;

  const hw = lastStatusData?._hardware;
  const isMcxMdr = hw === 'mcx30' || hw === 'mdr';

  try {
    let rows;
    if (isMcxMdr) {
      const r = await api('nivel_historico_mcx', `&sistema=${codigo}&dias=7`);
      rows = r?.data ?? [];
    } else {
      const r = await post('nivel_historico', { codigo, dtini: dtini + 'T00:00:00', dtfim: dtfim + 'T23:59:59', resolucao: 60 });
      rows = r?.data ?? [];
    }
    if (!rows.length) { secEl.style.display = 'none'; return; }
    secEl.style.display = '';
    const labels = rows.map(d => {
      const dt = new Date((d.data_update ?? '').replace(' ','T'));
      return `${pad2(dt.getDate())}/${pad2(dt.getMonth()+1)} ${pad2(dt.getHours())}h`;
    });
    const dsSup = rows.map(d => (d.nivelPrcTanqueSuperior ?? d.nivelPrc) !== undefined ? parseFloat(d.nivelPrcTanqueSuperior ?? d.nivelPrc) : null);
    const dsInf = rows.map(d => d.nivelPrcTanqueInferior !== undefined ? parseFloat(d.nivelPrcTanqueInferior) : null);
    const hasSup = dsSup.some(v => v !== null && !isNaN(v));
    const hasInf = dsInf.some(v => v !== null && !isNaN(v));
    const ctx = document.getElementById('histChart');
    if (!ctx) return;
    if (_histChart) { _histChart.destroy(); _histChart = null; }
    const datasets = [];
    if (hasSup) datasets.push({ label: 'Superior (%)', data: dsSup, borderColor: '#00cfff', backgroundColor: 'rgba(0,207,255,.07)', tension: .35, pointRadius: 0, fill: true, spanGaps: true, borderWidth: 1.8 });
    if (hasInf) datasets.push({ label: 'Inferior (%)', data: dsInf, borderColor: '#2473d9', backgroundColor: 'rgba(36,115,217,.07)', tension: .35, pointRadius: 0, fill: true, spanGaps: true, borderWidth: 1.8 });
    _histChart = new Chart(ctx, {
      type: 'line', data: { labels, datasets },
      options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { labels: { color: '#cdd8f0', font: { family: 'Outfit', size: 11 }, boxWidth: 14 } },
          tooltip: { backgroundColor: '#091422', borderColor: 'rgba(0,180,255,.2)', borderWidth: 1, titleFont: { family: 'Outfit' }, bodyFont: { family: 'JetBrains Mono' }, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y !== null ? ctx.parsed.y.toFixed(1) + '%' : '—'}` } }
        },
        scales: {
          x: { ticks: { color: '#3a6080', maxTicksLimit: 12, font: { size: 10, family: 'JetBrains Mono' } }, grid: { color: 'rgba(0,180,255,.05)' }, border: { color: 'rgba(0,180,255,.1)' } },
          y: { min: 0, max: 100, ticks: { color: '#3a6080', callback: v => v + '%', font: { size: 10, family: 'JetBrains Mono' } }, grid: { color: 'rgba(0,180,255,.05)' }, border: { color: 'rgba(0,180,255,.1)' } }
        }
      }
    });
  } catch(e) { console.error('loadHistorico', e); }
}

// ── Resumo Mensal ────────────────────────────────────────────────────────────
async function loadResumoMensal(codigo) {
  const secEl = document.getElementById('secResumo');
  const grid  = document.getElementById('resumoGrid');
  if (!secEl || !grid) return;
  const canRes = acaoPermiteCodigo(codigo, 'resumo_mensal_listar') && planoPermiteCodigo(codigo, 'resumo_mensal');
  if (!canRes) {
    secEl.style.display = 'none';
    return;
  }
  try {
    const r = await api('resumo_mensal_listar', `&sistema=${codigo}`, 12000);
    const rows = (r?.resumos ?? []).slice(0, 6);
    if (!rows.length) { secEl.style.display = 'none'; return; }
    secEl.style.display = '';
    const meses = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
    const fmtComp = c => { const [y,m] = (c||'').split('-'); return (meses[parseInt(m)-1]||m) + '/' + (y||'').slice(2); };
    const fmtBomba = min => { const n = parseInt(min)||0; if (!n) return '--'; const h=Math.floor(n/60),m=n%60; return h ? `${h}h${m?m+'m':''}` : `${m}m`; };
    const lvlColor = v => v === null ? 'var(--muted)' : (v < 20 ? 'var(--red)' : v < 40 ? 'var(--yellow)' : null);
    grid.innerHTML = rows.map(row => {
      const supMed = row.nivel_sup_medio !== null ? Math.round(parseFloat(row.nivel_sup_medio)) : null;
      const infMed = row.nivel_inf_medio !== null ? Math.round(parseFloat(row.nivel_inf_medio)) : null;
      const bomba  = (parseInt(row.tempo_bomba_1_min||0) + parseInt(row.tempo_bomba_2_min||0) + parseInt(row.tempo_bomba_3_min||0));
      const consumo = row.consumo_hidrometro_m3 ? parseFloat(row.consumo_hidrometro_m3).toFixed(1) : null;
      const sc = lvlColor(supMed) || 'var(--cyan)';
      const ic = lvlColor(infMed) || '#5599ff';
      return `<div class="rm-card">
        <div class="rm-comp">${fmtComp(row.competencia)}</div>
        <div class="rm-divider"></div>
        ${supMed !== null ? `<div class="rm-row"><span class="rm-lbl">&#x2B06; Sup. m&eacute;dio</span><span class="rm-val" style="color:${sc}">${supMed}%</span></div>` : ''}
        ${infMed !== null ? `<div class="rm-row"><span class="rm-lbl">&#x2B07; Inf. m&eacute;dio</span><span class="rm-val" style="color:${ic}">${infMed}%</span></div>` : ''}
        <div class="rm-row"><span class="rm-lbl">&#x26A1; Bomba</span><span class="rm-val" style="color:#a0b8d8">${fmtBomba(bomba)}</span></div>
        ${consumo ? `<div class="rm-row"><span class="rm-lbl">&#x1F4A7; Consumo</span><span class="rm-val" style="color:var(--cyan)">${consumo} m&sup3;</span></div>` : ''}
      </div>`;
    }).join('');
  } catch(e) { console.error('loadResumoMensal', e); }
}

// ── Logout ──────────────────────────────────────────────────────────────────
async function doLogout(){ await fetch('api/?action=logout'); location.href='login.php'; }

// ── Push Notifications ───────────────────────────────────────────────────────
function urlBase64ToUint8Array(b64) {
  const pad = '='.repeat((4 - b64.length % 4) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}
function atualizarBtnPush(inscrito) {
  const btn = document.getElementById('btnPush');
  if (!btn) return;
  if (inscrito) {
    btn.textContent = '🔔'; btn.title = 'Alertas ativos — clique para desativar';
    btn.style.color = 'var(--cyan)'; btn.style.borderColor = 'rgba(0,207,255,.4)';
  } else {
    btn.textContent = '🔕'; btn.title = 'Ativar alertas no celular';
    btn.style.color = 'var(--muted)'; btn.style.borderColor = 'rgba(0,207,255,.15)';
  }
}
let _swReg = null;
async function initPWA() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
  try {
    _swReg = await navigator.serviceWorker.register('/aquaiot-v2/sw.js', { scope: '/aquaiot-v2/' });
    await navigator.serviceWorker.ready;
    const sub = await _swReg.pushManager.getSubscription();
    atualizarBtnPush(!!sub);
  } catch (e) { console.warn('PWA init:', e); }
}
async function togglePush() {
  if (!_swReg) { showToast('Aviso', 'Notificações não suportadas neste navegador.', 'warn'); return; }
  const sub = await _swReg.pushManager.getSubscription();
  if (sub) {
    await sub.unsubscribe();
    await post('push_unsubscribe', { endpoint: sub.endpoint });
    atualizarBtnPush(false);
    showToast('OK', 'Alertas desativados.', 'info');
    return;
  }
  const perm = await Notification.requestPermission();
  if (perm !== 'granted') { showToast('Aviso', 'Permissão de notificação negada.', 'warn'); return; }
  try {
    const novaSub = await _swReg.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
    });
    await post('push_subscribe', {
      subscription:   novaSub.toJSON(),
      sistema_codigo: +document.getElementById('sysSelect')?.value || null,
    });
    atualizarBtnPush(true);
    showToast('OK', '🔔 Alertas ativados! Push com app/PWA fechado inclui WAN, níveis e demais alertas deste sistema.', 'info');
    setTimeout(async () => { try { await post('push_test', {}); } catch(e){} }, 1500);
  } catch (e) {
    console.error('Push subscribe error:', e);
    const msg = e.message?.includes('Registration failed')
      ? 'Falha no registro push. Tente recarregar a página.'
      : 'Erro ao ativar alertas: ' + e.message;
    showToast('Erro', msg, 'crit');
  }
}

// ── Init ────────────────────────────────────────────────────────────────────
async function init() {
  initPWA();
  const me = await api('me');
  if (!me.logged) { location.href = 'login.php'; return; }
  if (me.csrf) _csrfToken = me.csrf;
  if (me.admin) window._isAdmin = true;

  let sys = await api('meus_sistemas');
  const sysVazio = !sys || !Object.keys(sys).length || sys.error || !Array.isArray(sys.sistemas) || sys.sistemas.length === 0;
  if (sysVazio) {
    await new Promise((r) => setTimeout(r, 450));
    sys = await api('meus_sistemas');
  }
  window._perfilMap = {};
  window._planoMap = {};
  (sys.sistemas || []).forEach(s => {
    window._perfilMap[s.codigo] = { slug: s.perfil_slug || s.papel || 'sindico', acoes: s.acoes || [] };
    window._planoMap[s.codigo] = {
      slug: s.plano_slug || 'nivel', nome: s.plano_nome || 'Nível', cor: s.plano_cor || '#6b8fad',
      features: s.plano_features || ['status', 'nivel', 'alertas'],
    };
  });
  const sel = document.getElementById('sysSelect');
  const up   = new URLSearchParams(window.location.search);
  const saved = parseInt(sessionStorage.getItem('aq_last_sistema') || '0') || null;
  const sp   = up.get('sistema') ? parseInt(up.get('sistema')) : saved;

  const sistemas = sys.sistemas || [];
  if (!sistemas.length) {
    sel.innerHTML = '<option>Nenhum sistema</option>';
    document.getElementById('loadingOverlay')?.classList.add('fade');
    return;
  }

  sel.innerHTML = '';
  // Filtra sistemas ativos e do tipo MCX/MDR (este dashboard é exclusivo para nível MCX/MDR)
  const MCX_TIPOS = [11, 62];
  const isMcxMdr = s => MCX_TIPOS.includes(s.tiposistemaCodigo) || ['mcx30','mdr'].includes(s.tipo_hardware);
  const sistemasAtivos = sistemas.filter(s => s.ativo !== false && isMcxMdr(s));
  if (!sistemasAtivos.length) {
    sel.innerHTML = '<option>Nenhum sistema MCX/MDR ativo</option>';
    document.getElementById('loadingOverlay')?.classList.add('fade');
    return;
  }
  _ovSistemas = sistemasAtivos;
  // Valida sp: ignora se aponta para sistema inativo/tipo errado ou inexistente
  const spValido = sp && sistemasAtivos.some(s => s.codigo === sp) ? sp : null;
  sistemasAtivos.forEach(s => {
    const o = document.createElement('option');
    o.value = String(s.codigo);
    o.textContent = s.alias || s.idtexto;
    if (spValido && s.codigo === spValido) o.selected = true;
    sel.appendChild(o);
  });

  // Mostra botão Geral se houver mais de 1 sistema ativo
  if (sistemasAtivos.length > 1) {
    document.getElementById('btnVisaoGeral').style.display = '';
  }

  // Se vários sistemas ativos e nenhum selecionado, abre visão geral
  if (sistemasAtivos.length > 1 && !spValido) {
    showOverview();
    return;
  }

  const codigo = spValido ?? sistemasAtivos[0].codigo;
  await loadDashboard(codigo);
}

init();
</script>
</body>
</html>