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
session_write_close(); // libera o lock de sessão antes de renderizar o HTML
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT &mdash; Painel de Monitoramento</title>
<link rel="manifest" href="/aquaiot-v2/manifest.json">
<meta name="theme-color" content="#00cfff">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="AquaIOT">
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link id="wlFavicon" rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<script>
/** Leitura da Monitron recente? data_update vem como "dd/mm/aaaa hh:mm:ss" (horário de Brasília). */
function aqLeituraRecente(dataUpdate, maxMin) {
  maxMin = maxMin || <?= (int) (($_ENV['AQUAIOT_ONLINE_MAX_MIN'] ?? 60) ?: 60) ?>;
  const m = /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/.exec(String(dataUpdate || '').trim());
  if (!m) return false;
  const ts = Date.parse(`${m[3]}-${m[2]}-${m[1]}T${m[4]}:${m[5]}:${m[6]}-03:00`);
  return !isNaN(ts) && (Date.now() - ts) / 60000 <= maxMin;
}
const VAPID_PUBLIC_KEY = <?= json_encode(VAPID_PUBLIC_KEY) ?>; window._isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;</script>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

/* NAV */
nav{background:rgba(5,11,22,.92);backdrop-filter:blur(20px);border-bottom:1px solid rgba(0,207,255,.07);display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.4rem;gap:.8rem;position:sticky;top:0;z-index:50}
.logo{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:900;color:var(--txt)}
.logo-text span{color:var(--cyan)}
.nav-ctr{display:flex;align-items:center;gap:.6rem;background:var(--surf);border:1px solid rgba(0,207,255,.1);border-radius:24px;padding:.3rem .45rem .3rem .85rem;flex:1;max-width:440px}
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

/* MAIN 3 colunas */
main{padding:.9rem 1.4rem;max-width:1600px;margin:0 auto;position:relative;z-index:1;display:grid;grid-template-columns:360px 1fr 360px;gap:.8rem;align-items:start}

/* COLUNA ESQUERDA */
.col-left{display:flex;flex-direction:column;gap:.65rem}
.card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.85rem;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04)}
.card-hdr{display:flex;align-items:center;gap:.45rem;margin-bottom:.65rem;padding-bottom:.58rem;border-bottom:1px solid var(--bdr)}
.hdr-icon{width:22px;height:22px;border-radius:6px;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.12);display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0}
.hdr-icon.g{background:rgba(0,230,118,.07);border-color:rgba(0,230,118,.12)}
.hdr-title{font-size:.64rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--txt);flex:1}
.hdr-badge{font-size:.64rem;font-weight:700}
.sys-grid{display:grid;grid-template-columns:1fr 1fr;gap:.45rem}
.sf{background:var(--bg2);border:1px solid var(--bdr);border-radius:6px;padding:.42rem .6rem}
.sf-lbl{font-size:.58rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.14rem}
.sf-val{font-size:.75rem;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--txt)}
.sf-val.c{color:var(--cyan)}.sf-val.g{color:var(--green)}.sf-val.r{color:var(--red)}.sf-val.y{color:var(--yellow)}

/* BOMBAS col-esq */
/* ONDAS SVG */
@keyframes waveSup1{from{transform:translateX(0)}to{transform:translateX(-160px)}}
@keyframes waveSup2{from{transform:translateX(0)}to{transform:translateX(-160px)}}
@keyframes waveCis1{from{transform:translateX(0)}to{transform:translateX(-160px)}}
@keyframes waveCis2{from{transform:translateX(0)}to{transform:translateX(-160px)}}
.wave-sup-1{animation:waveSup1 2.8s linear infinite}
.wave-sup-2{animation:waveSup2 3.8s linear infinite}
.wave-cis-1{animation:waveCis1 3.2s linear infinite}
.wave-cis-2{animation:waveCis2 4.4s linear infinite}
.wave-paused path,
.wave-paused .wave-sup-1,
.wave-paused .wave-sup-2,
.wave-paused .wave-cis-1,
.wave-paused .wave-cis-2{animation-play-state:paused !important}
.tank-wave-paused .tank-bubble{animation-play-state:paused !important}
.bomba-row{display:flex;align-items:center;gap:.7rem;background:var(--bg2);border:1px solid var(--bdr);border-radius:9px;padding:.65rem .8rem;margin-bottom:.42rem;position:relative;overflow:hidden;transition:border-color .2s}
.bomba-row:last-child{margin-bottom:0}
.bomba-row.on{border-color:rgba(0,230,118,.22);background:rgba(0,230,118,.02)}
.bomba-row.on::before{content:'';position:absolute;left:0;top:18%;bottom:18%;width:2px;background:var(--green);border-radius:0 2px 2px 0}
.bomba-row.fail{border-color:rgba(255,68,68,.35);animation:failB 1s ease infinite}
@keyframes failB{0%,100%{border-color:rgba(255,68,68,.22)}50%{border-color:rgba(255,68,68,.6)}}
.br-name{font-size:.82rem;font-weight:700;color:var(--txt)}
.br-st{font-size:.67rem;font-weight:600;margin-top:.05rem}
.on .br-st{color:var(--green)}.fail .br-st{color:var(--red)}
.bomba-row:not(.on):not(.fail) .br-st{color:var(--muted)}
.br-time{font-size:.62rem;font-family:'JetBrains Mono',monospace;color:var(--dim);background:var(--surf2);border-radius:4px;padding:.1rem .34rem;margin-left:auto}
.led{width:7px;height:7px;border-radius:50%;flex-shrink:0}
.led.on{background:var(--green);box-shadow:0 0 6px var(--green);animation:lp 2s infinite}
.led.off{background:rgba(255,255,255,.14)}
.led.fail{background:var(--red);box-shadow:0 0 5px var(--red);animation:blink .8s infinite}
@keyframes lp{0%,100%{box-shadow:0 0 3px var(--green)}50%{box-shadow:0 0 10px var(--green)}}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.12}}

/* ABASTECIMENTO col-esq */
.abast-row{display:flex;align-items:center;gap:.7rem;background:var(--bg2);border:1px solid var(--bdr);border-radius:9px;padding:.6rem .8rem;margin-bottom:.42rem;transition:border-color .2s}
.abast-row:last-child{margin-bottom:0}
.abast-row.on{border-color:rgba(0,230,118,.22);background:rgba(0,230,118,.02)}
.abast-row.hy{border-color:rgba(255,214,0,.22);background:rgba(255,214,0,.02)}
.abast-row.warn{border-color:rgba(255,68,68,.25);background:rgba(255,68,68,.02)}
.ar-name{font-size:.8rem;font-weight:700;color:var(--txt)}
.ar-st{font-size:.65rem;font-weight:600;margin-top:.04rem}
.on .ar-st{color:var(--green)}.hy .ar-st{color:var(--green)}.warn .ar-st{color:var(--red)}
.ar-reading{display:flex;flex-direction:column;align-items:flex-end;margin-left:auto}
.ar-rlbl{font-size:.56rem;color:#8a7020;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.ar-rval{font-size:1.05rem;font-weight:900;color:var(--yellow);line-height:1}
.ar-runit{font-size:.62rem;color:#8a7020}
/* Pump fault badges */
.pump-faults{display:flex;flex-wrap:wrap;gap:.2rem;margin-top:.22rem}
.pump-fault{font-size:.56rem;font-weight:700;padding:.1rem .36rem;border-radius:4px;background:rgba(255,68,68,.15);color:var(--red);border:1px solid rgba(255,68,68,.3)}
.pump-fault.warn{background:rgba(255,214,0,.12);color:var(--yellow);border-color:rgba(255,214,0,.3)}

/* EVENTOS col-esq */
.ev-list{display:flex;flex-direction:column;gap:.28rem;overflow-y:auto;max-height:200px}
.ev-list::-webkit-scrollbar{width:3px}
.ev-list::-webkit-scrollbar-thumb{background:var(--surf2)}
.ev-item{display:flex;align-items:center;gap:.55rem;background:var(--bg2);border:1px solid var(--bdr);border-radius:6px;padding:.42rem .65rem;flex-shrink:0}
.ev-ico{font-size:.72rem;width:20px;height:20px;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.04);border:1px solid var(--bdr);border-radius:5px;flex-shrink:0}
.ev-txt{flex:1;font-size:.72rem;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ev-tm{font-size:.6rem;color:var(--dim);font-family:'JetBrains Mono',monospace;white-space:nowrap}
.ev-tag{font-size:.56rem;font-weight:700;padding:.08rem .32rem;border-radius:3px;margin-left:.28rem;flex-shrink:0}
.ev-ok{background:rgba(0,192,96,.1);color:#00c060}
.ev-act{background:rgba(255,68,68,.1);color:#ff6060}

/* COLUNA DIREITA */
.col-right{display:flex;flex-direction:column;gap:.65rem}

/* RESERVATÓRIOS */
.res-row{display:grid;grid-template-columns:1fr 1fr;gap:.65rem}
.res-card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.85rem;position:relative;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04)}
.res-card.sup::after{content:'';position:absolute;top:0;left:10%;right:10%;height:2px;background:linear-gradient(90deg,transparent,rgba(0,207,255,.4),transparent)}
.res-card.inf::after{content:'';position:absolute;top:0;left:10%;right:10%;height:2px;background:linear-gradient(90deg,transparent,rgba(36,115,217,.4),transparent)}
.rc-hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:.7rem}
.rc-title{font-size:.62rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.sbadge{font-size:.6rem;font-weight:700;padding:.14rem .44rem;border-radius:9px}
.b-ok{background:rgba(0,230,118,.08);color:var(--green);border:1px solid rgba(0,230,118,.16)}
.b-warn{background:rgba(255,214,0,.08);color:var(--yellow);border:1px solid rgba(255,214,0,.16)}
.b-crit{background:rgba(255,68,68,.08);color:var(--red);border:1px solid rgba(255,68,68,.16)}
.rc-level{font-size:2.4rem;font-weight:900;letter-spacing:-.05em;line-height:1;margin-bottom:.6rem}
.rc-level.sup{color:var(--cyan)}.rc-level.inf{color:var(--blue)}
.rc-bar-wrap{height:6px;background:rgba(255,255,255,.05);border-radius:3px;margin:.55rem 0 .7rem;overflow:hidden}
.rc-bar{height:100%;border-radius:3px;transition:width .8s ease}
.rc-bar.sup{background:linear-gradient(90deg,#0055a0,var(--cyan))}
.rc-bar.inf{background:linear-gradient(90deg,#0a2060,var(--blue))}
.rc-table{display:flex;flex-direction:column;gap:.3rem}
.rc-row{display:flex;justify-content:space-between;align-items:center;padding:.28rem 0;border-bottom:1px solid var(--bdr)}
.rc-row:last-child{border-bottom:none}
.rc-lbl{font-size:.7rem;color:var(--muted)}
.rc-val{font-size:.75rem;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--txt)}
.rc-val.c{color:var(--cyan)}.rc-val.b{color:var(--blue)}.rc-val.r{color:var(--red)}.rc-val.g{color:var(--green)}

/* DIAGRAMA */
.scene-card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.9rem 1rem 1rem;position:relative;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04)}
.scene-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent 5%,rgba(0,207,255,.25) 30%,rgba(36,115,217,.3) 70%,transparent 95%)}
.scene-hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem}
.scene-title{font-size:.64rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)}

/* CHARTS */
.bottom-row{display:grid;grid-template-columns:1fr 1fr;gap:.65rem}
.chart-card{background:var(--surf);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--bdr);border-radius:12px;padding:.85rem;box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.04)}
.cht-hdr{display:flex;align-items:center;gap:.42rem;margin-bottom:.65rem}
.cht-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0}
.cht-hdr h3{font-size:.6rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);flex:1}
.chart-wrap{position:relative;height:130px}

/* ALARM BANNER */
.alarm-banner{display:flex;align-items:center;gap:.8rem;background:linear-gradient(135deg,rgba(255,68,68,.1),rgba(255,68,68,.04));border:1px solid rgba(255,68,68,.3);border-radius:12px;padding:.7rem 1.1rem;animation:alarmGlow 2.5s ease infinite;margin-bottom:.65rem}
@keyframes alarmGlow{0%,100%{box-shadow:0 0 0 0 rgba(255,68,68,.1)}50%{box-shadow:0 0 20px 0 rgba(255,68,68,.08)}}
.alarm-banner.hidden{display:none}
.alarm-text{flex:1;font-size:.82rem;color:#ff9090;font-weight:500}

/* LOADING HÍDRICO */
.loading-overlay{position:fixed;inset:0;background:var(--bg);display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:9999;transition:opacity .6s;gap:1.4rem}
.loading-overlay.fade{opacity:0;pointer-events:none}
.ld-tank-wrap{position:relative;width:72px;height:96px}
.ld-tank{width:72px;height:96px;background:#03070f;border:1.8px solid rgba(0,207,255,.5);border-radius:6px;overflow:hidden;position:relative}
.ld-tank::before{content:'';position:absolute;inset:0;border-radius:5px;box-shadow:inset 0 0 18px rgba(0,207,255,.08)}
.ld-water{position:absolute;bottom:0;left:0;right:0;height:10%;background:linear-gradient(to top,#004a9a,#0e8cd4,rgba(0,207,255,.6));border-radius:0 0 4px 4px;animation:ldFill 2.4s cubic-bezier(.4,0,.2,1) forwards}
@keyframes ldFill{0%{height:8%}100%{height:88%}}
.ld-wave{position:absolute;left:-20%;width:140%;height:18px;top:0;background:radial-gradient(ellipse 50% 100% at 50% 0%,rgba(0,207,255,.35) 0%,transparent 100%);animation:ldWave 1.4s ease-in-out infinite alternate}
@keyframes ldWave{0%{transform:translateX(0) scaleX(1)}100%{transform:translateX(8%) scaleX(.97)}}
.ld-pct{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:'JetBrains Mono',monospace;font-size:1rem;font-weight:700;color:#fff;text-shadow:0 1px 4px rgba(0,0,0,.8)}
.ld-bub{position:absolute;border-radius:50%;background:rgba(255,255,255,.2);animation:ldBub linear infinite}
@keyframes ldBub{0%{opacity:.2;transform:translateY(0) scale(1)}100%{opacity:0;transform:translateY(-80px) scale(.5)}}
.ld-probe{position:absolute;right:-14px;top:6px;bottom:6px;width:6px;display:flex;flex-direction:column;align-items:center}
.ld-probe-line{flex:1;width:1.5px;background:linear-gradient(to bottom,rgba(0,207,255,.5),rgba(0,207,255,.15))}
.ld-probe-tip{width:8px;height:8px;border-radius:50%;background:rgba(0,207,255,.1);border:1.2px solid rgba(0,207,255,.65);animation:ldTip 2s ease infinite}
@keyframes ldTip{0%,100%{box-shadow:0 0 3px rgba(0,207,255,.4)}50%{box-shadow:0 0 8px rgba(0,207,255,.9)}}
.ld-cap{position:absolute;top:-4px;left:50%;transform:translateX(-50%);width:36px;height:7px;background:#050d1c;border:1.5px solid rgba(0,207,255,.45);border-radius:2px}
.ld-label{font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--cyan)}
.ld-sub{display:flex;align-items:center;gap:.45rem}
.ld-dot{width:4px;height:4px;border-radius:50%;background:var(--cyan);animation:ldDotP 1.4s ease infinite}
.ld-dot:nth-child(2){animation-delay:.25s}.ld-dot:nth-child(3){animation-delay:.5s}
@keyframes ldDotP{0%,100%{opacity:.2;transform:scale(.8)}50%{opacity:1;transform:scale(1.3)}}

/* TANK SVG */
.tank-wrap{display:flex;align-items:center;gap:.8rem;margin-top:.4rem}
/* Animações do novo reservatório */
@keyframes aqBubble{0%{transform:translateY(0) scale(1);opacity:0}8%{opacity:.55}88%{opacity:.2}100%{transform:translateY(-380px) scale(.35);opacity:0}}
@keyframes aqGlowPulse{0%,100%{opacity:.42}50%{opacity:.88}}
.tank-bubble{fill:rgba(255,255,255,.13);stroke:rgba(255,255,255,.18);stroke-width:.5;animation:aqBubble linear infinite}
.tank-glow-pulse{animation:aqGlowPulse 3s ease-in-out infinite}
.rc-card .rc-level,.rc-card .rc-bar-wrap{display:none}

/* BOMBAS INLINE */
.bombas-inline{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem}
.bombas-inline .bomba-row{margin-bottom:0;flex-direction:column;align-items:center;text-align:center;gap:.18rem;padding:.7rem .6rem}
.bombas-inline .br-name{font-size:.82rem;font-weight:700;color:var(--txt)}
.bombas-inline .br-st{font-size:.67rem;font-weight:600}
.bombas-inline .br-time{margin-left:0;font-size:.62rem;font-family:"JetBrains Mono",monospace;color:var(--dim);background:var(--surf2);border-radius:4px;padding:.1rem .34rem}
.bombas-inline .pump-faults{justify-content:center;margin-top:.1rem}
.bomba-svg-wrap{display:flex;align-items:center;justify-content:center;margin-bottom:.2rem}
.bomba-svg-wrap svg{width:64px;height:48px}

/* TOAST */
.toast-wrap{position:fixed;bottom:1.2rem;right:1.2rem;z-index:9999;display:flex;flex-direction:column-reverse;gap:.5rem;pointer-events:none}
.toast{pointer-events:auto;display:flex;align-items:flex-start;gap:.65rem;background:#0e1f38;border:1px solid rgba(0,207,255,.18);border-radius:10px;padding:.7rem 1rem;min-width:260px;max-width:340px;box-shadow:0 8px 32px rgba(0,0,0,.5);animation:toastIn .25s ease;font-size:.8rem;line-height:1.4}
.toast.warn{border-color:rgba(255,214,0,.35);background:#1a1400}
.toast.crit{border-color:rgba(255,68,68,.4);background:#1a0808}
.toast-ico{font-size:1.1rem;flex-shrink:0;margin-top:.05rem}
.toast-body{flex:1}
.toast-title{font-weight:700;color:var(--txt);margin-bottom:.1rem}
.toast-msg{color:var(--muted);font-size:.75rem}
.toast-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:.9rem;padding:0;align-self:flex-start;margin-top:.05rem}
.toast-close:hover{color:var(--txt)}
@keyframes toastIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

/* ANIMATIONS */
@keyframes alarmShake{0%,90%,100%{transform:rotate(0)}92%{transform:rotate(-8deg)}96%{transform:rotate(8deg)}}
@keyframes fadeUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
@keyframes spin{to{transform:rotate(360deg)}}

/* RESPONSIVE */
@media(max-width:1400px){main{grid-template-columns:320px 1fr 320px}}
@media(max-width:1100px){main{grid-template-columns:300px 1fr}}
@media(max-width:960px){
  main{grid-template-columns:1fr;padding:.6rem .8rem}
  .res-row,.bottom-row{grid-template-columns:1fr 1fr}
  .col-left{display:grid;grid-template-columns:1fr 1fr}
  .bombas-inline{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:680px){
  .res-row,.bottom-row{grid-template-columns:1fr}
  .bombas-inline{grid-template-columns:repeat(3,1fr)}
}
@media(max-width:560px){
  .col-left{grid-template-columns:1fr}
  nav{flex-wrap:wrap;gap:.4rem;padding:.5rem .8rem}
  .nav-ctr{order:3;flex:1 1 100%;max-width:none}
  .nav-r{order:2;margin-left:auto}
  .logo{order:1}
  .chip#updateTime{display:none}
  .bombas-inline{grid-template-columns:repeat(2,1fr)}
  .tank-wrap{flex-direction:column;align-items:flex-start}
  .tank-wrap svg{width:80px;height:128px}
  main{padding:.4rem .5rem;gap:.5rem}
  .card,.res-card,.chart-card,.scene-card{padding:.65rem .7rem}
  .sf-val{font-size:.7rem}
  .rc-level{font-size:2rem}
}

/* ── MOBILE BOTTOM NAV ─────────────────────────────────────────────────── */
.mob-nav{display:none;position:fixed;bottom:0;left:0;right:0;z-index:200;
  background:rgba(5,11,22,.97);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);
  border-top:1px solid rgba(0,207,255,.12);
  padding:.4rem .5rem calc(.4rem + env(safe-area-inset-bottom,.2rem));
  justify-content:space-around;align-items:center;gap:.2rem}
.mob-btn{display:flex;flex-direction:column;align-items:center;gap:.18rem;
  background:none;border:none;cursor:pointer;color:var(--muted);
  font-family:'Outfit',sans-serif;font-size:.58rem;font-weight:700;
  letter-spacing:.04em;text-transform:uppercase;
  padding:.32rem .7rem;border-radius:10px;transition:all .2s;text-decoration:none;flex:1;max-width:80px}
.mob-btn .mob-ico{font-size:1.3rem;line-height:1;display:block}
.mob-btn.active{color:var(--cyan);background:rgba(0,207,255,.09)}
.mob-btn.active .mob-ico{filter:drop-shadow(0 0 4px rgba(0,207,255,.6))}

/* AVISO DE ROTAÇÃO */
.rotate-overlay{display:none;position:fixed;inset:0;z-index:9999;
  background:rgba(5,11,22,.97);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);
  flex-direction:column;align-items:center;justify-content:center;gap:1.2rem;text-align:center;padding:2rem}
.rotate-overlay .rot-ico{font-size:3.5rem;animation:rotHint 2s ease-in-out infinite}
.rotate-overlay .rot-title{font-size:1.05rem;font-weight:800;color:var(--txt)}
.rotate-overlay .rot-sub{font-size:.78rem;color:var(--muted)}
@keyframes rotHint{0%,100%{transform:rotate(0deg)}50%{transform:rotate(90deg)}}
@keyframes flowDash{to{stroke-dashoffset:-24}}
@keyframes flowDashRev{to{stroke-dashoffset:24}}
@keyframes dropFall{0%{transform:translateY(-2px);opacity:.8}100%{transform:translateY(6px);opacity:0}}
@keyframes statusBlink{0%,100%{opacity:1}50%{opacity:.4}}
/* Tank SVG smooth level transitions */
#tankSupFill,#tankInfFill{transition:y .8s ease,height .8s ease}
#tankSupWaveG,#tankInfWaveG{transition:transform .8s ease}
/* Aviso rotação: aparece em touch/portrait — oculto no PWA instalado */
@media(hover:none) and (pointer:coarse) and (orientation:portrait){.rotate-overlay{display:flex}}
@media(display-mode:standalone){.rotate-overlay{display:none !important}}
/* PWA standalone portrait: cards de reservatório lado a lado, info ao lado da imagem */
@media(display-mode:standalone) and (orientation:portrait){
  .res-row{grid-template-columns:1fr 1fr !important;gap:.45rem}
  .res-card{padding:.6rem .55rem}
  .rc-level{font-size:1.7rem}
  /* Info ao lado do tank (cancela flex-direction:column do max-width:560px) */
  .tank-wrap{flex-direction:row !important;align-items:flex-start;gap:.45rem}
  .tank-wrap svg{width:52px !important;height:84px !important}
  .rc-title{font-size:.62rem}
  .rc-lbl{font-size:.58rem;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:52%}
  .rc-val{font-size:.62rem}
  .rc-row{padding:.2rem 0}
}

/* Layout mobile: touch + landscape (celulares em horizontal) */
/* mob-nav só aparece após dashboard carregar E em landscape */
body:not(.dash-loaded) .mob-nav{display:none !important}
body.portrait-mode .mob-nav{display:none !important}
@media(hover:none) and (pointer:coarse) and (orientation:landscape){
  .mob-nav{display:flex}
  /* main vira coluna única — card visível preenche toda a largura */
  main{grid-template-columns:1fr !important;padding-bottom:5.5rem;align-items:start}
  /* Ocultar seções secundárias por padrão */
  #cardAbast:not(.mob-visible),
  #cardDiagrama:not(.mob-visible),
  #colConsumos:not(.mob-visible){display:none}
  /* Diagrama: scroll horizontal quando expandido */
  #cardDiagrama.mob-visible{overflow-x:auto;-webkit-overflow-scrolling:touch}
  #cardDiagrama.mob-visible .scene-hdr{min-width:700px}
  #cardDiagrama.mob-visible svg{min-width:700px}
  /* Reservatórios: lado a lado no mobile, info ao lado da imagem */
  .res-row{grid-template-columns:1fr 1fr !important}
  .tank-wrap{flex-direction:row !important;align-items:flex-start;gap:.5rem}
  .tank-wrap svg{width:72px !important;height:115px !important}
  .rc-lbl{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
  /* Chips nav menores */
  .nav-r .upill span{display:none}
  .upill{padding:.22rem .4rem .22rem .28rem}
  /* Ocultar links redundantes do nav (duplicados no mob-nav) */
  #linkHistorico,#linkPerfil{display:none}
  /* Gráficos em coluna única para maior legibilidade */
  .bottom-row{grid-template-columns:1fr !important}
  /* Sistemas: 3 colunas */
  .sys-grid{grid-template-columns:repeat(3,1fr) !important}
  /* col-left herda 1fr e usa layout normal */
  .col-left{display:flex;flex-direction:column}
}
/* ── Visão Geral cards ── */
.ov-card{background:var(--surf);border:1px solid rgba(0,207,255,.1);border-radius:14px;padding:1rem 1.1rem;cursor:pointer;transition:border-color .15s,transform .1s;display:flex;flex-direction:column;gap:.6rem}
.ov-card:hover{border-color:rgba(0,207,255,.35);transform:translateY(-1px)}
.ov-card-name{font-size:.85rem;font-weight:700;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ov-card-local{font-size:.7rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ov-status-row{display:flex;align-items:center;gap:.45rem}
.ov-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.ov-bar-wrap{background:rgba(255,255,255,.06);border-radius:4px;height:6px;overflow:hidden;flex:1}
.ov-bar{height:100%;border-radius:4px;transition:width .4s}
.ov-pct{font-size:.72rem;font-weight:700;min-width:36px;text-align:right}
</style>
<script src="js/app.js"></script>
<script src="assets/js/aq-white-label.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
</head>
<body>

<!-- AVISO ROTAÇÃO MOBILE -->
<div class="rotate-overlay" id="rotateOverlay" aria-hidden="true">
  <div class="rot-ico">&#128241;</div>
  <div class="rot-title">Gire o dispositivo</div>
  <div class="rot-sub">O dashboard funciona melhor no modo paisagem (horizontal)</div>
  <button onclick="document.getElementById('rotateOverlay').style.display='none'" style="margin-top:.8rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);border-radius:8px;color:var(--cyan);font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;padding:.55rem 1.4rem;cursor:pointer">Continuar assim mesmo</button>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<nav class="mob-nav" id="mobNav">
  <button class="mob-btn" data-target="cardAbast" onclick="mobToggle('cardAbast')">
    <span class="mob-ico">&#127807;</span>Medi&ccedil;&atilde;o
  </button>
  <button class="mob-btn" data-target="cardDiagrama" onclick="mobToggle('cardDiagrama')">
    <span class="mob-ico">&#128295;</span>Diagrama
  </button>
  <button class="mob-btn" data-target="colConsumos" onclick="mobToggle('colConsumos')">
    <span class="mob-ico">&#128336;</span>Eventos
  </button>
  <a class="mob-btn" id="mobLinkHistorico" href="historico.php">
    <span class="mob-ico">&#128200;</span>Hist&oacute;rico
  </a>
  <a class="mob-btn" id="mobLinkRelatorio" href="relatorio.php">
    <span class="mob-ico">&#128438;</span>Assembleia
  </a>
  <a class="mob-btn" href="perfil.php">
    <span class="mob-ico">&#128100;</span>Perfil
  </a>
</nav>

<!-- LOADING HÍDRICO -->
<div class="loading-overlay" id="loadingOverlay">
  <div class="ld-tank-wrap">
    <div class="ld-cap"></div>
    <div class="ld-tank">
      <div class="ld-water"><div class="ld-wave"></div></div>
      <div class="ld-bub" style="width:5px;height:5px;left:18%;bottom:10%;animation-duration:2.8s;animation-delay:.2s"></div>
      <div class="ld-bub" style="width:3px;height:3px;left:44%;bottom:8%;animation-duration:2.2s;animation-delay:.9s"></div>
      <div class="ld-bub" style="width:4px;height:4px;left:65%;bottom:12%;animation-duration:3.1s;animation-delay:.4s"></div>
      <div class="ld-bub" style="width:3px;height:3px;left:55%;bottom:5%;animation-duration:2.5s;animation-delay:1.5s"></div>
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
    <img id="wlBrandLogo" src="../image/logo.png" width="28" height="28" alt="AquaIOT" style="object-fit:contain;">
    <span class="logo-text" id="wlBrandText">AQUA<span>IOT</span></span>
  </a>
  <span id="wlPoweredBy" style="display:none;font-size:.62rem;color:var(--muted);margin-left:.35rem;white-space:nowrap">Powered by AquaIOT</span>
  <div class="nav-ctr">
    <button id="btnVisaoGeral" onclick="showOverview()" style="display:none;background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;padding:.26rem .6rem;color:var(--cyan);font-size:.72rem;font-weight:600;cursor:pointer;white-space:nowrap;flex-shrink:0">⊞ Geral</button>
    <span class="nav-lbl">Sistema</span>
    <select class="sys-select" id="sysSelect" onchange="hideOverview();loadDashboard(this.value)">
      <option value="">Carregando...</option>
    </select>
    <div class="pill off" id="onlinePill" style="display:none"><span class="dot"></span><span id="onlineText">Offline</span></div>
    <div id="wanPill" style="display:none;align-items:center;gap:.3rem;font-size:.72rem;font-weight:600;padding:.2rem .6rem;border-radius:20px;border:1px solid rgba(0,207,255,.2);background:rgba(0,207,255,.06);color:var(--txt3)" title="Status da internet no local">
      🌐 <span id="wanText">—</span>
    </div>
  </div>
  <div class="nav-r">
    <span class="chip" id="updateTime" title="Última atualização">--</span>
    <span class="chip" id="staleChip" style="display:none;color:var(--yellow);border-color:rgba(255,214,0,.25)" title="Dados desatualizados">&#9203; --</span>
    <div class="upill">
      <div class="av"><?= $uInitial ?></div>
      <span style="font-size:.8rem;font-weight:600"><?= $uNome ?></span>
    </div>
    <span id="planoBadgeNav" style="display:none;font-size:.62rem;font-weight:700;padding:.15rem .48rem;border-radius:10px;border:1px solid;background:rgba(0,0,0,.15)"></span>
    <a id="linkHistorico" href="historico.php" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;text-decoration:none;transition:all .2s" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">&#128200; Hist&oacute;rico</a>
    <a id="linkRelatorio" href="relatorio.php" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;text-decoration:none;transition:all .2s" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">&#128438; Assembleia</a>
    <a href="ia.php" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;text-decoration:none;transition:all .2s" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">&#129504; IA</a>
    <button onclick="openChamadosModal()" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;cursor:pointer;transition:all .2s" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">🎫 Suporte</button>
    <?php $contaHidroEstilo = 'background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;padding:.26rem .7rem;color:var(--cyan);font-size:.74rem;cursor:pointer;font-family:inherit'; include __DIR__ . '/includes/conta_hidro_botao.php'; ?>
    <a id="linkPerfil" href="perfil.php" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;text-decoration:none;transition:all .2s" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">&#128100; Perfil</a>
    <?php if($isAdmin): ?><a href="admin.php" style="background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;padding:.26rem .7rem;color:var(--cyan);font-size:.74rem;text-decoration:none">Admin</a><?php endif; ?>
    <button id="btnPush" onclick="togglePush()" title="Ativar alertas no celular" style="background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .6rem;color:var(--muted);font-size:.82rem;cursor:pointer;transition:all .2s">🔔</button>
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
      <button onclick="_ovCountdown=1" style="background:rgba(0,207,255,.06);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.22rem .6rem;color:var(--muted);font-size:.68rem;cursor:pointer" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='var(--muted)'">↺ Agora</button>
    </div>
  </div>
  <div id="ovGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.85rem"></div>
</div>

<main id="mainContent" style="display:none">

<!-- ═══════════ COLUNA ESQUERDA ═══════════ -->
<div class="col-left">

  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#x1F4E1;</div>
      <span class="hdr-title">Informa&ccedil;&otilde;es do Sistema</span>
      <span class="hdr-badge" id="sysOnlineBadge" style="color:var(--muted)">--</span>
    </div>
    <div class="sys-grid">
      <div class="sf"><div class="sf-lbl">IP Local</div><div class="sf-val c" id="sysIp">--</div></div>
      <div class="sf"><div class="sf-lbl">Atualiza&ccedil;&atilde;o</div><div class="sf-val" id="sysUpdate">--</div></div>
      <div class="sf"><div class="sf-lbl">Alarme</div><div class="sf-val g" id="sysAlarm">--</div></div>
      <div class="sf"><div class="sf-lbl">Quedas Internet Hoje</div><div class="sf-val" id="sysQuedasInternet" style="color:var(--cyan)">--</div></div>
      <div class="sf"><div class="sf-lbl">Consumo Hoje (m&sup3;)</div><div class="sf-val" style="color:var(--yellow);font-size:.9rem;font-weight:900" id="kpiConsumoHoje">--</div></div>
      <div class="sf"><div class="sf-lbl">Consumo Hoje (L)</div><div class="sf-val" style="color:var(--yellow);font-size:.9rem;font-weight:900" id="kpiConsumoHojeL">--</div></div>
    </div>
  </div>

  <!-- AUTONOMIA HÍDRICA (R3) -->
  <div class="card" id="cardAutonomia" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">💧</div>
      <span class="hdr-title">Autonomia Hídrica</span>
      <span class="hdr-badge" id="autonomiaBadge" style="color:var(--cyan)">--</span>
    </div>
    <!-- Valor total em destaque -->
    <div style="text-align:center;padding:.6rem 0 .4rem">
      <div style="font-size:.62rem;color:var(--muted);text-transform:uppercase;letter-spacing:.09em;margin-bottom:.3rem">Total dos dois reservatórios</div>
      <div style="font-size:2.6rem;font-weight:900;font-family:'JetBrains Mono',monospace;line-height:1" id="autonomiaTotalVal">--</div>
      <div style="font-size:.72rem;color:var(--muted);margin-top:.3rem" id="autonomiaTotalSub"></div>
    </div>
    <!-- Detalhe por reservatório -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.4rem">
      <div style="background:rgba(0,180,255,.06);border:1px solid rgba(0,180,255,.12);border-radius:7px;padding:.55rem .75rem">
        <div style="font-size:.6rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.2rem">⬆ Superior</div>
        <div style="font-size:1.1rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:var(--cyan)" id="autonomiaSupVal">--</div>
        <div style="font-size:.62rem;color:var(--muted);margin-top:.1rem" id="autonomiaSupSub"></div>
      </div>
      <div style="background:rgba(0,120,255,.06);border:1px solid rgba(0,120,255,.12);border-radius:7px;padding:.55rem .75rem">
        <div style="font-size:.6rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.2rem">⬇ Inferior</div>
        <div style="font-size:1.1rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:#5599ff" id="autonomiaInfVal">--</div>
        <div style="font-size:.62rem;color:var(--muted);margin-top:.1rem" id="autonomiaInfSub"></div>
      </div>
    </div>
    <div style="font-size:.65rem;color:var(--muted);margin-top:.55rem;padding:.2rem .1rem;border-top:1px solid var(--bdr)" id="autonomiaConsumoInfo"></div>
  </div>

  <div class="card" id="quadroCard" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">&#x26A1;</div>
      <span class="hdr-title">Estado do Painel</span>
      <span class="hdr-badge" id="quadroBadge" style="color:var(--muted)">--</span>
    </div>
    <div id="quadroRows"></div>
  </div>

  <div class="card" id="cardAbast">
    <div class="card-hdr">
      <div class="hdr-icon g">&#127807;</div>
      <span class="hdr-title">Abastecimento e Medi&ccedil;&atilde;o</span>
      <span class="hdr-badge" id="abastSummary" style="color:var(--green)">--</span>
    </div>
    <div id="abastRows"></div>
  </div>


</div>

<!-- ═══════════ COLUNA DIREITA ═══════════ -->
<div class="col-right">

  <!-- Alarm banner -->
  <div class="alarm-banner hidden" id="alarmBanner">
    <span style="font-size:.95rem;animation:alarmShake 2s ease infinite">&#x1F6A8;</span>
    <span class="alarm-text" id="alarmText">Alarme ativo</span>
  </div>
  <!-- RESERVATÓRIOS -->
  <div class="res-row">
    <div class="res-card sup">
      <div class="rc-hdr">
        <span class="rc-title">&#11014; Reservat&oacute;rio Superior</span>
        <span class="sbadge b-ok" id="supBadge">Normal</span>
      </div>
      <div class="tank-wrap">
        <svg viewBox="0 0 300 480" width="120" height="192" style="display:block;overflow:visible">
          <defs>
            <linearGradient id="wGradS" x1="0" y1="0" x2="0" y2="1">
              <stop id="tankSupGradA" offset="0%" stop-color="#44ccff" stop-opacity=".75"/>
              <stop id="tankSupGradB" offset="100%" stop-color="#00b4ff" stop-opacity=".95"/>
            </linearGradient>
            <linearGradient id="glGS" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="rgba(255,255,255,.10)"/>
              <stop offset="30%" stop-color="rgba(255,255,255,.02)"/>
              <stop offset="70%" stop-color="rgba(255,255,255,.02)"/>
              <stop offset="100%" stop-color="rgba(255,255,255,.08)"/>
            </linearGradient>
            <linearGradient id="mHS" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#555"/><stop offset="25%" stop-color="#888"/>
              <stop offset="50%" stop-color="#aaa"/><stop offset="75%" stop-color="#888"/><stop offset="100%" stop-color="#555"/>
            </linearGradient>
            <linearGradient id="mVS" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#777"/><stop offset="40%" stop-color="#444"/><stop offset="100%" stop-color="#222"/>
            </linearGradient>
            <linearGradient id="shGS" x1="0" y1="0" x2="0" y2="1">
              <stop offset="44%" stop-color="rgba(255,255,255,0)"/>
              <stop offset="50%" stop-color="rgba(255,255,255,.07)"/>
              <stop offset="56%" stop-color="rgba(255,255,255,0)"/>
            </linearGradient>
            <clipPath id="cylCS"><rect x="68" y="60" width="164" height="360" rx="4"/></clipPath>
            <filter id="glwFS"><feGaussianBlur stdDeviation="5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            <filter id="tpGS"><feGaussianBlur stdDeviation="8"/></filter>
          </defs>
          <!-- Glow de fundo -->
          <ellipse id="tankSupGlow" cx="150" cy="300" rx="110" ry="85" fill="rgba(0,180,255,.12)" filter="url(#tpGS)" class="tank-glow-pulse"/>
          <!-- Base -->
          <rect x="55" y="432" width="190" height="8" rx="3" fill="url(#mVS)" opacity=".85"/>
          <rect x="45" y="437" width="210" height="14" rx="4" fill="url(#mVS)" opacity=".7"/>
          <!-- Aro inferior -->
          <rect x="58" y="412" width="184" height="22" rx="5" fill="url(#mHS)"/>
          <rect x="62" y="416" width="176" height="1.5" fill="rgba(255,255,255,.12)" rx="1"/>
          <!-- Corpo cilíndrico (fundo escuro) -->
          <rect x="68" y="60" width="164" height="360" rx="4" fill="rgba(5,12,25,.78)" stroke="rgba(255,255,255,.05)" stroke-width="1"/>
          <!-- Água + onda + bolhas (dentro do clip) -->
          <g clip-path="url(#cylCS)">
            <rect id="tankSupFill" x="68" y="240" width="164" height="180" fill="url(#wGradS)" filter="url(#glwFS)"/>
            <g id="tankSupWaveG" transform="translate(0,240)">
              <path fill="rgba(80,220,255,.42)" d="M48,0 Q80,-7 110,0 Q140,7 170,0 Q200,-7 232,0 Q262,7 300,0 L300,5 Q262,12 232,5 Q200,-2 170,5 Q140,12 110,5 Q80,-2 48,5 Z">
                <animateTransform attributeName="transform" type="translate" values="0 0;-22 0;0 0" dur="3s" repeatCount="indefinite"/>
              </path>
            </g>
            <circle class="tank-bubble" cx="88"  cy="420" r="4"   style="animation-duration:2.8s;animation-delay:0s"/>
            <circle class="tank-bubble" cx="125" cy="420" r="3"   style="animation-duration:3.6s;animation-delay:1.3s"/>
            <circle class="tank-bubble" cx="158" cy="420" r="5.5" style="animation-duration:2.3s;animation-delay:0.6s"/>
            <circle class="tank-bubble" cx="190" cy="420" r="2.5" style="animation-duration:4.1s;animation-delay:2.2s"/>
            <circle class="tank-bubble" cx="218" cy="420" r="3.5" style="animation-duration:3.2s;animation-delay:0.9s"/>
            <!-- Shimmer -->
            <rect x="68" y="60" width="164" height="360" fill="url(#shGS)" opacity=".5">
              <animateTransform attributeName="transform" type="translate" values="0 360;0 -360" dur="5s" repeatCount="indefinite"/>
            </rect>
          </g>
          <!-- Reflexos de vidro (sobre a água) -->
          <rect x="68" y="60" width="164" height="360" rx="4" fill="url(#glGS)" pointer-events="none"/>
          <rect x="78" y="70" width="3" height="340" rx="1.5" fill="rgba(255,255,255,.06)"/>
          <rect x="86" y="70" width="1.5" height="340" fill="rgba(255,255,255,.03)"/>
          <rect x="219" y="70" width="2" height="340" fill="rgba(255,255,255,.04)"/>
          <!-- Sonda sensor -->
          <line x1="228" y1="62" x2="228" y2="418" stroke="rgba(0,207,255,.15)" stroke-width="1.5"/>
          <circle cx="228" cy="416" r="3.5" fill="rgba(0,207,255,.08)" stroke="rgba(0,207,255,.65)" stroke-width="1.2"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2s" repeatCount="indefinite"/></circle>
          <!-- Aro superior -->
          <rect x="58" y="38" width="184" height="26" rx="5" fill="url(#mHS)"/>
          <rect x="62" y="53" width="176" height="1.5" fill="rgba(0,0,0,.3)" rx="1"/>
          <rect x="62" y="40" width="176" height="1.5" fill="rgba(255,255,255,.18)" rx="1"/>
          <!-- LED topo -->
          <ellipse cx="150" cy="51" rx="65" ry="8" fill="rgba(0,180,255,.25)" filter="url(#tpGS)" class="tank-glow-pulse"/>
          <!-- Escala -->
          <line x1="60" y1="420" x2="68" y2="420" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="424" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">0</text>
          <line x1="60" y1="330" x2="68" y2="330" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="334" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">25</text>
          <line x1="60" y1="240" x2="68" y2="240" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="244" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">50</text>
          <line x1="60" y1="150" x2="68" y2="150" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="154" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">75</text>
          <line x1="60" y1="60"  x2="68" y2="60"  stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="64"  text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">100</text>
          <!-- % -->
          <text id="tankSupPct" x="150" y="320" text-anchor="middle" fill="#fff" font-size="52" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 10px rgba(0,207,255,.65))">--%</text>
          <!-- Label -->
          <text x="150" y="470" text-anchor="middle" fill="rgba(0,180,255,.5)" font-size="14" font-weight="700" font-family="sans-serif" letter-spacing="2">SUPERIOR</text>
        </svg>
        <div class="rc-table" style="flex:1">
          <div class="rc-row"><span class="rc-lbl">N&iacute;vel atual</span><span class="rc-val c" id="supLv">--</span></div>
          <div class="rc-row"><span class="rc-lbl">M&aacute;x</span><span class="rc-val" id="supMax">--</span></div>
          <div class="rc-row"><span class="rc-lbl">M&iacute;n</span><span class="rc-val" id="supMin">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Cr&iacute;tico</span><span class="rc-val r" id="supCrit">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Volume</span><span class="rc-val" id="supVol">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Entrada anal&oacute;gica</span><span class="rc-val c" id="supEA">--</span></div>
        </div>
      </div>
    </div>
    <div class="res-card inf">
      <div class="rc-hdr">
        <span class="rc-title">&#11015; Reservat&oacute;rio Inferior</span>
        <span class="sbadge b-ok" id="infBadge">Normal</span>
      </div>
      <div class="tank-wrap">
        <svg viewBox="0 0 300 480" width="120" height="192" style="display:block;overflow:visible">
          <defs>
            <linearGradient id="mHI" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%"   stop-color="#3a4a5c"/>
              <stop offset="40%"  stop-color="#6a7a8c"/>
              <stop offset="100%" stop-color="#2a3a4c"/>
            </linearGradient>
            <linearGradient id="mVI" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%"   stop-color="#4a5a6c"/>
              <stop offset="100%" stop-color="#1a2a3c"/>
            </linearGradient>
            <linearGradient id="wGradI" x1="0" y1="0" x2="0" y2="1">
              <stop id="tankInfGradA" offset="0%"   stop-color="#60a0ff" stop-opacity=".75"/>
              <stop id="tankInfGradB" offset="100%" stop-color="#1a55c8" stop-opacity=".95"/>
            </linearGradient>
            <linearGradient id="glGI" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%"   stop-color="rgba(255,255,255,.06)"/>
              <stop offset="30%"  stop-color="rgba(255,255,255,.02)"/>
              <stop offset="70%"  stop-color="rgba(255,255,255,.01)"/>
              <stop offset="100%" stop-color="rgba(255,255,255,.05)"/>
            </linearGradient>
            <linearGradient id="shGI" x1="0" y1="0" x2="0" y2="1">
              <stop offset="44%" stop-color="rgba(255,255,255,0)"/>
              <stop offset="50%" stop-color="rgba(255,255,255,.07)"/>
              <stop offset="56%" stop-color="rgba(255,255,255,0)"/>
            </linearGradient>
            <clipPath id="cylCI"><rect x="68" y="60" width="164" height="360" rx="4"/></clipPath>
            <filter id="glwFI"><feGaussianBlur stdDeviation="5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            <filter id="tpGI"><feGaussianBlur stdDeviation="8"/></filter>
          </defs>
          <!-- Glow de fundo -->
          <ellipse id="tankInfGlow" cx="150" cy="300" rx="110" ry="85" fill="rgba(36,115,217,.12)" filter="url(#tpGI)" class="tank-glow-pulse"/>
          <!-- Base -->
          <rect x="55" y="432" width="190" height="8" rx="3" fill="url(#mVI)" opacity=".85"/>
          <rect x="45" y="437" width="210" height="14" rx="4" fill="url(#mVI)" opacity=".7"/>
          <!-- Aro inferior -->
          <rect x="58" y="412" width="184" height="22" rx="5" fill="url(#mHI)"/>
          <rect x="62" y="416" width="176" height="1.5" fill="rgba(255,255,255,.12)" rx="1"/>
          <!-- Corpo cilíndrico (fundo escuro) -->
          <rect x="68" y="60" width="164" height="360" rx="4" fill="rgba(5,12,25,.78)" stroke="rgba(255,255,255,.05)" stroke-width="1"/>
          <!-- Água + onda + bolhas (dentro do clip) -->
          <g clip-path="url(#cylCI)">
            <rect id="tankInfFill" x="68" y="240" width="164" height="180" fill="url(#wGradI)" filter="url(#glwFI)"/>
            <g id="tankInfWaveG" transform="translate(0,240)">
              <path fill="rgba(80,160,255,.42)" d="M48,0 Q80,-7 110,0 Q140,7 170,0 Q200,-7 232,0 Q262,7 300,0 L300,5 Q262,12 232,5 Q200,-2 170,5 Q140,12 110,5 Q80,-2 48,5 Z">
                <animateTransform attributeName="transform" type="translate" values="0 0;-22 0;0 0" dur="3.2s" repeatCount="indefinite"/>
              </path>
            </g>
            <circle class="tank-bubble" cx="92"  cy="420" r="3.5" style="animation-duration:3.1s;animation-delay:0.4s"/>
            <circle class="tank-bubble" cx="130" cy="420" r="4.5" style="animation-duration:2.6s;animation-delay:1.7s"/>
            <circle class="tank-bubble" cx="162" cy="420" r="3"   style="animation-duration:3.8s;animation-delay:0.2s"/>
            <circle class="tank-bubble" cx="195" cy="420" r="5"   style="animation-duration:2.5s;animation-delay:2.6s"/>
            <circle class="tank-bubble" cx="222" cy="420" r="2.5" style="animation-duration:4.3s;animation-delay:1.1s"/>
            <!-- Shimmer -->
            <rect x="68" y="60" width="164" height="360" fill="url(#shGI)" opacity=".5">
              <animateTransform attributeName="transform" type="translate" values="0 360;0 -360" dur="5.5s" repeatCount="indefinite"/>
            </rect>
          </g>
          <!-- Reflexos de vidro (sobre a água) -->
          <rect x="68" y="60" width="164" height="360" rx="4" fill="url(#glGI)" pointer-events="none"/>
          <rect x="78" y="70" width="3" height="340" rx="1.5" fill="rgba(255,255,255,.06)"/>
          <rect x="86" y="70" width="1.5" height="340" fill="rgba(255,255,255,.03)"/>
          <rect x="219" y="70" width="2" height="340" fill="rgba(255,255,255,.04)"/>
          <!-- Sonda sensor -->
          <line x1="228" y1="62" x2="228" y2="418" stroke="rgba(36,115,217,.15)" stroke-width="1.5"/>
          <circle cx="228" cy="416" r="3.5" fill="rgba(36,115,217,.08)" stroke="rgba(36,115,217,.65)" stroke-width="1.2"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2.4s" repeatCount="indefinite"/></circle>
          <!-- Aro superior -->
          <rect x="58" y="38" width="184" height="26" rx="5" fill="url(#mHI)"/>
          <rect x="62" y="53" width="176" height="1.5" fill="rgba(0,0,0,.3)" rx="1"/>
          <rect x="62" y="40" width="176" height="1.5" fill="rgba(255,255,255,.18)" rx="1"/>
          <!-- LED topo -->
          <ellipse cx="150" cy="51" rx="65" ry="8" fill="rgba(36,115,217,.25)" filter="url(#tpGI)" class="tank-glow-pulse"/>
          <!-- Escala -->
          <line x1="60" y1="420" x2="68" y2="420" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="424" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">0</text>
          <line x1="60" y1="330" x2="68" y2="330" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="334" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">25</text>
          <line x1="60" y1="240" x2="68" y2="240" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="244" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">50</text>
          <line x1="60" y1="150" x2="68" y2="150" stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="154" text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">75</text>
          <line x1="60" y1="60"  x2="68" y2="60"  stroke="rgba(255,255,255,.22)" stroke-width="1"/><text x="54" y="64"  text-anchor="end" fill="rgba(255,255,255,.25)" font-family="sans-serif" font-size="11" font-weight="500">100</text>
          <!-- % -->
          <text id="tankInfPct" x="150" y="320" text-anchor="middle" fill="#fff" font-size="52" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 10px rgba(36,115,217,.65))">--%</text>
          <!-- Label -->
          <text x="150" y="470" text-anchor="middle" fill="rgba(36,115,217,.5)" font-size="14" font-weight="700" font-family="sans-serif" letter-spacing="2">INFERIOR</text>
        </svg>
        <div class="rc-table" style="flex:1">
          <div class="rc-row"><span class="rc-lbl">N&iacute;vel atual</span><span class="rc-val b" id="infLv">--</span></div>
          <div class="rc-row"><span class="rc-lbl">M&aacute;x</span><span class="rc-val" id="infMax">--</span></div>
          <div class="rc-row"><span class="rc-lbl">M&iacute;n</span><span class="rc-val" id="infMin">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Cr&iacute;tico</span><span class="rc-val r" id="infCrit">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Volume</span><span class="rc-val" id="infVol">--</span></div>
          <div class="rc-row"><span class="rc-lbl">Entrada anal&oacute;gica</span><span class="rc-val c" id="infEA">--</span></div>
        </div>
      </div>
    </div>
  </div>

  <!-- BOMBAS DE RECALQUE — horizontal -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#9881;</div>
      <span class="hdr-title">Bombas de Recalque</span>
      <span class="hdr-badge" id="bombasSummary" style="color:var(--muted)">--</span>
    </div>
    <div id="bombasRows" class="bombas-inline"></div>
  </div>

  <!-- DIAGRAMA HIDRÁULICO — SVG idêntico ao preview_v6 -->
  <div class="scene-card" id="cardDiagrama">
    <div class="scene-hdr">
      <span class="scene-title">Diagrama Hidr&aacute;ulico do Sistema</span>
      <span style="font-size:.64rem;color:var(--muted);font-family:'JetBrains Mono',monospace">Auto-refresh: 30s</span>
    </div>

    <svg id="diag" width="100%" viewBox="0 0 1100 520" preserveAspectRatio="xMidYMid meet" style="display:block;overflow:visible">
      <defs>
        <linearGradient id="dgPH" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%"   stop-color="#3a4555"/><stop offset="40%" stop-color="#2a3340"/><stop offset="100%" stop-color="#1e2530"/>
        </linearGradient>
        <linearGradient id="dgPV" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%"   stop-color="#3a4555"/><stop offset="40%" stop-color="#2a3340"/><stop offset="100%" stop-color="#1e2530"/>
        </linearGradient>
        <linearGradient id="dgWater" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%"   stop-color="#44ccff" stop-opacity=".6"/>
          <stop offset="100%" stop-color="#0077cc" stop-opacity=".85"/>
        </linearGradient>
        <linearGradient id="dgMetal" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="#555"/><stop offset="30%" stop-color="#777"/><stop offset="50%" stop-color="#999"/><stop offset="70%" stop-color="#777"/><stop offset="100%" stop-color="#555"/>
        </linearGradient>
        <linearGradient id="dgGlass" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%"   stop-color="rgba(255,255,255,.10)"/>
          <stop offset="30%"  stop-color="rgba(255,255,255,.02)"/>
          <stop offset="70%"  stop-color="rgba(255,255,255,.02)"/>
          <stop offset="100%" stop-color="rgba(255,255,255,.08)"/>
        </linearGradient>
        <linearGradient id="dgBuild" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%"   stop-color="#2a3545"/>
          <stop offset="100%" stop-color="#1a2230"/>
        </linearGradient>
        <!-- Cisterna: x=169,y=436 w=160,h=70 (subterrânea) -->
        <clipPath id="clipCis"><rect x="169" y="436" width="160" height="70" rx="3"/></clipPath>
        <!-- Caixa Superior: x=636,y=81 w=158,h=98 -->
        <clipPath id="clipSup"><rect x="636" y="81" width="158" height="98" rx="3"/></clipPath>
        <filter id="fgC" x="-50%" y="-50%" width="200%" height="200%">
          <feGaussianBlur stdDeviation="2.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
        </filter>
        <filter id="fgW" x="-30%" y="-30%" width="160%" height="160%">
          <feGaussianBlur stdDeviation="1.8" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
        </filter>
        <filter id="dgShadow"><feDropShadow dx="0" dy="2" stdDeviation="4" flood-color="#000" flood-opacity=".5"/></filter>
        <marker id="dgArrow" viewBox="0 0 10 6" refX="10" refY="3" markerWidth="8" markerHeight="6" orient="auto">
          <path d="M0,0 L10,3 L0,6 Z" fill="#00b4ff" opacity=".7"/>
        </marker>
      </defs>

      <!-- ═══ CHÃO / SOLO ═══ -->
      <line x1="0" y1="430" x2="1100" y2="430" stroke="rgba(60,200,80,.4)" stroke-width="1.6" stroke-dasharray="16 8"/>
      <text x="550" y="424" text-anchor="middle" fill="rgba(60,200,80,.42)" font-size="7.5" font-weight="700" font-family="sans-serif" letter-spacing="3">NÍVEL DO SOLO</text>
      <rect x="0" y="430" width="1100" height="90" fill="rgba(3,8,16,.65)"/>
      <line x1="0" y1="462" x2="1100" y2="462" stroke="rgba(40,80,30,.1)" stroke-width=".6" stroke-dasharray="6 11"/>
      <line x1="0" y1="494" x2="1100" y2="494" stroke="rgba(40,80,30,.07)" stroke-width=".6" stroke-dasharray="6 11"/>

      <!-- ═══════════════════════════════════════════════════════
           1. CONCESSIONÁRIA — fundo da caixa alinhado ao solo (y=430)
      ═══════════════════════════════════════════════════════ -->
      <text x="98" y="335" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CONCESSIONÁRIA</text>
      <text x="98" y="323" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">ENTRADA</text>
      <!-- Tubo vindo da rua -->
      <rect x="0"  y="408" width="38" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="0"  y="409" width="38" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Caixa do hidrômetro (bottom=430, alinhada ao solo) -->
      <rect x="36" y="346" width="124" height="84" rx="6" fill="#1a2230" stroke="rgba(255,255,255,.08)" stroke-width="1" filter="url(#dgShadow)"/>
      <rect x="42" y="353" width="112" height="30" rx="3" fill="#111822" stroke="rgba(0,180,255,.15)" stroke-width=".5"/>
      <text x="98" y="365" text-anchor="middle" fill="rgba(0,207,255,.5)" font-family="sans-serif" font-size="7" font-weight="500" letter-spacing=".8">CONSUMO HOJE</text>
      <text id="diagHidro" x="98" y="381" text-anchor="middle" fill="rgba(0,207,255,.75)" font-size="13" font-weight="900" font-family="monospace">-- L</text>
      <line x1="42" y1="391" x2="154" y2="391" stroke="rgba(0,180,255,.12)" stroke-width=".5"/>
      <!-- Arco do medidor (base em y=427, apex ~y=400, não alcança CONSUMO HOJE) -->
      <path d="M55 427 A48 48 0 0 1 141 427" fill="none" stroke="rgba(0,207,255,.08)" stroke-width="9" stroke-linecap="round"/>
      <path d="M55 427 A48 48 0 0 1 74 407"  fill="none" stroke="rgba(0,207,255,.55)" stroke-width="8" stroke-linecap="round"/>
      <path d="M74 407 A48 48 0 0 1 98  400"  fill="none" stroke="rgba(255,214,0,.44)"  stroke-width="8" stroke-linecap="round"/>
      <line id="gaugeNeedle" x1="98" y1="423" x2="112" y2="409" stroke="#00cfff" stroke-width="2.5" stroke-linecap="round" filter="url(#fgC)">
        <animateTransform attributeName="transform" type="rotate" values="0 98 425;5 98 425;0 98 425" dur="1.8s" repeatCount="indefinite"/>
      </line>
      <circle cx="98" cy="423" r="4.5" fill="rgba(0,207,255,.6)" filter="url(#fgC)"/>
      <text x="98" y="429" text-anchor="middle" fill="rgba(200,214,229,.4)" font-family="sans-serif" font-size="8" font-weight="500">HIDRÔMETRO</text>
      <!-- Tubo saída do medidor (começa na borda direita do medidor x=160) -->
      <rect x="160" y="408" width="36" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="160" y="409" width="36" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Boia automática (fora do medidor, no trecho de saída) -->
      <circle id="diagBoia" cx="178" cy="415" r="10" fill="#111822" stroke="rgba(0,255,136,.5)" stroke-width="1.2"/>
      <text id="diagBoiaTxt" x="178" y="419" text-anchor="middle" fill="#00ff88" font-family="sans-serif" font-size="7" font-weight="700">A</text>
      <text x="178" y="404" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">BOIA</text>

      <!-- ═══════════════════════════════════════════════════════
           PIPE 4 — ALIMENTAÇÃO: CONCESSIONÁRIA → CISTERNA
           Saída do medidor → cotovelo → desce para a cisterna subterrânea
      ═══════════════════════════════════════════════════════ -->
      <!-- Cotovelo H→V -->
      <rect x="188" y="408" width="16" height="26" rx="4" fill="#2a3340"/>
      <!-- Tubo vertical: y=415 → y=434 (entra na cisterna) -->
      <rect x="190" y="415" width="14" height="20" rx="3" fill="url(#dgPV)"/>
      <rect x="191" y="415" width="2"  height="20" rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- pConc — linha azul concessionária → cisterna (dois trechos, evita o hidrômetro) -->
      <path d="M4 415 L36 415"
        stroke="rgba(0,207,255,.52)" stroke-width="4.5" fill="none" stroke-linecap="round"/>
      <path id="pConc" d="M162 415 L197 415 L197 433"
        stroke="rgba(0,207,255,.52)" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      <!-- Fluxo animado (ativo enquanto cisterna < 100%) — controlado por JS via flowConc -->
      <g id="flowConc">
        <!-- Tubo da rua -->
        <line x1="4" y1="415" x2="36" y2="415" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".6" style="animation:flowDash .8s linear infinite"/>
        <!-- Tubo saída medidor -->
        <line x1="162" y1="415" x2="188" y2="415" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".6" style="animation:flowDash .8s linear infinite"/>
        <!-- Descida para a cisterna -->
        <line x1="197" y1="413" x2="197" y2="433" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".65" style="animation:flowDash .8s linear infinite"/>
        <!-- Gotículas -->
        <circle cx="197" cy="434" r="2" fill="#44ccff" opacity=".7" style="animation:dropFall .8s ease-in 0s infinite"/>
        <circle cx="197" cy="434" r="2" fill="#44ccff" opacity=".7" style="animation:dropFall .8s ease-in .32s infinite"/>
        <circle cx="197" cy="434" r="2" fill="#44ccff" opacity=".7" style="animation:dropFall .8s ease-in .64s infinite"/>
      </g>

      <!-- ═══════════════════════════════════════════════════════
           2. CISTERNA — x=162-338, subterrânea (abaixo do solo)
      ═══════════════════════════════════════════════════════ -->
      <!-- Rótulo acima do solo -->
      <text x="250" y="374" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CISTERNA</text>
      <text x="250" y="362" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">SUBTERRÂNEA</text>
      <!-- Badge acima do solo -->
      <rect x="162" y="381" width="176" height="16" rx="4" fill="rgba(36,115,217,.1)" stroke="rgba(36,115,217,.24)" stroke-width=".7"/>
      <text x="250" y="392.5" text-anchor="middle" fill="rgba(80,160,255,.75)" font-size="8.5" font-weight="700" font-family="sans-serif">RESERV. INFERIOR</text>
      <!-- Tampão acesso (nível do solo) -->
      <rect x="207" y="424" width="88" height="8" rx="3" fill="#060e18" stroke="rgba(36,115,217,.44)" stroke-width="1.1"/>
      <line x1="234" y1="424" x2="234" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
      <line x1="252" y1="424" x2="252" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
      <line x1="270" y1="424" x2="270" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
      <text x="252" y="422" text-anchor="middle" fill="rgba(36,115,217,.44)" font-family="sans-serif" font-size="5.5" font-weight="700">ACESSO</text>
      <!-- Glow pulsante subterrâneo -->
      <rect x="158" y="432" width="188" height="78" rx="8" fill="none" stroke="rgba(36,115,217,.06)" stroke-width="18">
        <animate attributeName="stroke-opacity" values=".03;.22;.03" dur="5s" repeatCount="indefinite"/>
      </rect>
      <!-- Paredes subterrâneas -->
      <rect x="162" y="432" width="176" height="78" rx="6" fill="rgba(36,115,217,.05)" stroke="rgba(36,115,217,.58)" stroke-width="1.7"/>
      <rect x="166" y="434" width="168" height="74" rx="5" fill="#030810"/>
      <!-- Reflexo topo interno -->
      <line x1="172" y1="440" x2="328" y2="440" stroke="rgba(255,255,255,.08)" stroke-width="1.5"/>
      <!-- ÁGUA CISTERNA -->
      <g clip-path="url(#clipCis)">
        <rect id="cisFill" x="169" y="471" width="160" height="35" fill="url(#dgWater)"/>
        <!-- Wrapper vertical — JS move só este g para acompanhar o nível -->
        <g id="cisW1">
          <!-- Onda frente: 3x largura para loop suave -->
          <path class="wave-cis-1" fill="rgba(64,200,255,.30)"
            d="M169,471 C174,464 184,464 189,471 C194,478 204,478 209,471 C214,464 224,464 229,471 C234,478 244,478 249,471 C254,464 264,464 269,471 C274,478 284,478 289,471 C294,464 304,464 309,471 C314,478 324,478 329,471 C334,464 344,464 349,471 C354,478 364,478 369,471 C374,464 384,464 389,471 C394,478 404,478 409,471 C414,464 424,464 429,471 C434,478 444,478 449,471 C454,464 464,464 469,471 C474,478 484,478 489,471 C494,464 504,464 509,471 C514,478 524,478 529,471 L529,600 L169,600 Z"/>
          <!-- Onda atrás: phase invertida e opacidade menor -->
          <path class="wave-cis-2" fill="rgba(36,115,217,.20)"
            d="M169,473 C174,478 184,478 189,473 C194,468 204,468 209,473 C214,478 224,478 229,473 C234,468 244,468 249,473 C254,478 264,478 269,473 C274,468 284,468 289,473 C294,478 304,478 309,473 C314,468 324,468 329,473 C334,478 344,478 349,473 C354,468 364,468 369,473 C374,478 384,478 389,473 C394,468 404,468 409,473 C414,478 424,478 429,473 C434,468 444,468 449,473 C454,478 464,478 469,473 C474,468 484,468 489,473 C494,478 504,478 509,473 C514,468 524,468 529,473 L529,600 L169,600 Z"/>
        </g>
        <!-- Bolhas -->
        <circle cx="192" cy="505" r="2.2" fill="rgba(255,255,255,.2)"><animate attributeName="cy" values="505;437" dur="5.5s" repeatCount="indefinite"/><animate attributeName="opacity" values=".22;0" dur="5.5s" repeatCount="indefinite"/></circle>
        <circle cx="238" cy="507" r="1.8" fill="rgba(255,255,255,.16)"><animate attributeName="cy" values="507;438" dur="4.8s" repeatCount="indefinite" begin="1.2s"/><animate attributeName="opacity" values=".16;0" dur="4.8s" repeatCount="indefinite" begin="1.2s"/></circle>
        <circle cx="294" cy="503" r="2.4" fill="rgba(255,255,255,.14)"><animate attributeName="cy" values="503;437" dur="6.2s" repeatCount="indefinite" begin="2.6s"/><animate attributeName="opacity" values=".14;0" dur="6.2s" repeatCount="indefinite" begin="2.6s"/></circle>
      </g>
      <!-- Borda sobreposta -->
      <rect x="162" y="432" width="176" height="78" rx="6" fill="none" stroke="rgba(36,115,217,.58)" stroke-width="1.7"/>
      <!-- Sonda sensor -->
      <line x1="328" y1="434" x2="328" y2="508" stroke="rgba(0,207,255,.2)" stroke-width="1.3"/>
      <rect x="323" y="432" width="10" height="6" rx="1.5" fill="rgba(0,207,255,.4)" stroke="rgba(0,207,255,.6)" stroke-width=".8"/>
      <circle cx="328" cy="509" r="3.5" fill="rgba(0,207,255,.1)" stroke="rgba(0,207,255,.55)" stroke-width="1.1" filter="url(#fgC)"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2s" repeatCount="indefinite"/></circle>
      <!-- Barra sensor nível cisterna (lado esquerdo) -->
      <rect x="125" y="440" width="15" height="62" rx="2" fill="rgba(0,180,255,.05)" stroke="rgba(0,180,255,.15)" stroke-width=".5"/>
      <rect id="cisLvBar" x="127" y="471" width="11" height="31" rx="1" fill="#00b4ff" opacity=".4"/>
      <text x="132" y="514" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">SENSOR</text>
      <!-- % e label -->
      <text id="cisPct" x="249" y="476" text-anchor="middle" fill="#fff" font-size="24" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 6px rgba(36,115,217,.5))">50%</text>
      <text x="249" y="492" text-anchor="middle" fill="rgba(80,160,255,.42)" font-size="8" font-weight="700" font-family="sans-serif" letter-spacing="1.2">CISTERNA</text>

      <!-- ═══════════════════════════════════════════════════════
           PIPE 3 — SUCÇÃO: CISTERNA → CASA DE BOMBAS
      ═══════════════════════════════════════════════════════ -->
      <!-- Tubo sucção: cisterna→bomba (subterrâneo horizontal + vertical subindo) -->
      <rect x="336" y="466" width="48" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="336" y="467" width="48" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <rect x="376" y="464" width="18" height="18" rx="4" fill="#2a3340"/>
      <rect x="376" y="390" width="14" height="80" rx="3" fill="url(#dgPV)"/>
      <rect x="377" y="390" width="2"  height="80" rx="1" fill="rgba(255,255,255,.06)"/>
      <path id="pSucao"
        d="M338 473 L383 473 L383 394"
        stroke="rgba(0,207,255,.52)" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      <!-- Fluxo sucção (controlado por JS) -->
      <g id="flowSucao" opacity="0">
        <line x1="340" y1="473" x2="378" y2="473" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" style="animation:flowDash .8s linear infinite"/>
        <line x1="383" y1="471" x2="383" y2="396" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" style="animation:flowDash .8s linear infinite"/>
      </g>
      <!-- Rótulo sucção (acima do solo, entre cisterna e bomba) -->
      <rect x="338" y="418" width="46" height="12" rx="3" fill="rgba(36,115,217,.06)" stroke="rgba(36,115,217,.12)" stroke-width=".5"/>
      <text x="361" y="427" text-anchor="middle" fill="rgba(80,160,255,.58)" font-family="sans-serif" font-size="6.2" font-weight="700">SUCÇÃO</text>

      <!-- ═══════════════════════════════════════════════════════
           3. CASA DE BOMBAS — x=378-548, y=318-430
      ═══════════════════════════════════════════════════════ -->
      <!-- Telhado -->
      <path d="M373,358 L463,316 L553,358 Z" fill="#1a2535" stroke="rgba(255,255,255,.06)" stroke-width="1"/>
      <!-- Friso -->
      <rect x="375" y="354" width="176" height="6" rx="2" fill="url(#dgMetal)" opacity=".6"/>
      <!-- Corpo -->
      <rect x="378" y="358" width="170" height="72" rx="4" fill="#151d28" stroke="rgba(255,255,255,.08)" stroke-width="1" filter="url(#dgShadow)"/>
      <!-- Bomba B1 -->
      <g id="bg1" transform="translate(384,364)">
        <rect width="50" height="50" rx="4" fill="#06101e" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
        <g id="imp1">
          <circle cx="21" cy="22" r="13" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="1.3"/>
          <line x1="21" y1="10" x2="21" y2="34" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="9"  y1="22" x2="33" y2="22" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="12" y1="12" x2="30" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <line x1="30" y1="12" x2="12" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <circle cx="21" cy="22" r="4" fill="rgba(255,255,255,.1)"/>
        </g>
        <circle id="led1" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
        <text x="25" y="45" text-anchor="middle" fill="rgba(255,255,255,.32)" font-size="7" font-family="sans-serif" font-weight="700">B1</text>
      </g>
      <!-- Bomba B2 -->
      <g id="bg2" transform="translate(439,364)">
        <rect width="50" height="50" rx="4" fill="#06101e" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
        <g id="imp2">
          <circle cx="21" cy="22" r="13" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="1.3"/>
          <line x1="21" y1="10" x2="21" y2="34" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="9"  y1="22" x2="33" y2="22" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="12" y1="12" x2="30" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <line x1="30" y1="12" x2="12" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <circle cx="21" cy="22" r="4" fill="rgba(255,255,255,.1)"/>
        </g>
        <circle id="led2" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
        <text x="25" y="45" text-anchor="middle" fill="rgba(255,255,255,.32)" font-size="7" font-family="sans-serif" font-weight="700">B2</text>
      </g>
      <!-- Bomba B3 -->
      <g id="bg3" transform="translate(494,364)">
        <rect width="50" height="50" rx="4" fill="#06101e" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
        <g id="imp3">
          <circle cx="21" cy="22" r="13" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="1.3"/>
          <line x1="21" y1="10" x2="21" y2="34" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="9"  y1="22" x2="33" y2="22" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
          <line x1="12" y1="12" x2="30" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <line x1="30" y1="12" x2="12" y2="32" stroke="rgba(255,255,255,.07)" stroke-width=".7"/>
          <circle cx="21" cy="22" r="4" fill="rgba(255,255,255,.1)"/>
        </g>
        <circle id="led3" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
        <text x="25" y="45" text-anchor="middle" fill="rgba(255,255,255,.32)" font-size="7" font-family="sans-serif" font-weight="700">B3</text>
      </g>
      <!-- Janelas ventilação -->
      <rect x="394" y="420" width="60" height="8" rx="2" fill="rgba(36,115,217,.08)" stroke="rgba(36,115,217,.22)" stroke-width=".6"/>
      <rect x="474" y="420" width="60" height="8" rx="2" fill="rgba(36,115,217,.08)" stroke="rgba(36,115,217,.22)" stroke-width=".6"/>
      <!-- Spec texto -->
      <text x="463" y="440" text-anchor="middle" fill="rgba(200,214,229,.4)" font-family="sans-serif" font-size="8" font-weight="500">2 CV / 220V</text>
      <!-- Badge -->
      <rect x="378" y="300" width="170" height="14" rx="4" fill="rgba(36,115,217,.1)" stroke="rgba(36,115,217,.24)" stroke-width=".7"/>
      <text x="463" y="310.5" text-anchor="middle" fill="rgba(80,160,255,.75)" font-family="sans-serif" font-size="7.5" font-weight="700">CASA DE BOMBAS</text>
      <!-- Rótulo acima -->
      <text x="463" y="289" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CASA DE BOMBAS</text>
      <text x="463" y="277" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">BOMBEAMENTO</text>
      <!-- Calçada casa bombas -->
      <rect x="368" y="428" width="192" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>

      <!-- ═══════════════════════════════════════════════════════
           PIPE 1 — RECALQUE: CASA DE BOMBAS → CAIXA SUPERIOR
      ═══════════════════════════════════════════════════════ -->
      <!-- Tubo horizontal saindo da direita do prédio -->
      <rect x="548" y="388" width="52" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="548" y="389" width="52" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Cotovelo inferior (H→V) -->
      <rect x="593" y="388" width="16" height="18" rx="4" fill="#2a3340"/>
      <!-- Tubo vertical subindo -->
      <rect x="593" y="120" width="14" height="280" rx="3" fill="url(#dgPV)"/>
      <rect x="594" y="120" width="2"  height="280" rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Cotovelo superior (V→H) -->
      <rect x="593" y="116" width="16" height="22" rx="4" fill="#2a3340"/>
      <!-- Tubo horizontal para a caixa -->
      <rect x="600" y="120" width="38" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="600" y="121" width="38" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Manômetro -->
      <circle cx="600" cy="260" r="12" fill="#111822" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
      <text x="600" y="264" text-anchor="middle" fill="#00ff88" font-family="sans-serif" font-size="6" font-weight="600">2.4</text>
      <text x="600" y="277" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">bar</text>
      <!-- Badge recalque -->
      <rect x="516" y="106" width="70" height="12" rx="3" fill="rgba(36,115,217,.07)" stroke="rgba(36,115,217,.15)" stroke-width=".5"/>
      <text x="551" y="115" text-anchor="middle" fill="rgba(80,160,255,.65)" font-family="sans-serif" font-size="6.5" font-weight="700">↑ RECALQUE</text>
      <!-- Linha azul recalque (sempre visível, tracejado por cima quando bomba liga) -->
      <path id="pRecalque"
        d="M551 395 L600 395 L600 127 L634 127"
        stroke="rgba(0,207,255,.52)" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      <!-- Fluxo recalque (controlado por JS) -->
      <g id="flowRecalque" opacity="0">
        <line x1="551" y1="395" x2="594" y2="395" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" style="animation:flowDash .8s linear infinite"/>
        <line x1="600" y1="396" x2="600" y2="130" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" style="animation:flowDash .8s linear infinite"/>
        <line x1="607" y1="127" x2="634" y2="127" stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" style="animation:flowDash .8s linear infinite"/>
      </g>
      <!-- Balls mantidos invisíveis (compat. JS) -->
      <circle id="ballR1" r="0" fill="none"/>
      <circle id="ballR2" r="0" fill="none"/>
      <circle id="ballS1" r="0" fill="none"/>
      <circle id="ballS2" r="0" fill="none"/>

      <!-- ═══════════════════════════════════════════════════════
           4. CAIXA D'ÁGUA SUPERIOR — x=632-800, elevada
      ═══════════════════════════════════════════════════════ -->
      <!-- Pernas de suporte -->
      <rect x="654" y="186" width="6" height="244" rx="2" fill="url(#dgMetal)" opacity=".5"/>
      <rect x="782" y="186" width="6" height="244" rx="2" fill="url(#dgMetal)" opacity=".5"/>
      <line x1="657" y1="255" x2="785" y2="335" stroke="rgba(255,255,255,.04)" stroke-width="2"/>
      <line x1="785" y1="255" x2="657" y2="335" stroke="rgba(255,255,255,.04)" stroke-width="2"/>
      <!-- Glow pulsante -->
      <rect x="625" y="0" width="180" height="194" rx="8" fill="none" stroke="rgba(0,207,255,.07)" stroke-width="12">
        <animate attributeName="stroke-opacity" values=".04;.24;.04" dur="4s" repeatCount="indefinite"/>
      </rect>
      <!-- Aro superior -->
      <rect x="628" y="74" width="174" height="10" rx="3" fill="url(#dgMetal)"/>
      <rect x="631" y="75" width="168" height="2"  rx="1" fill="rgba(255,255,255,.12)"/>
      <!-- Aro inferior -->
      <rect x="628" y="180" width="174" height="8"  rx="3" fill="url(#dgMetal)" opacity=".7"/>
      <!-- Corpo -->
      <rect x="630" y="78"  width="170" height="108" rx="5" fill="url(#dgGlass)" stroke="rgba(0,207,255,.5)" stroke-width="1.4"/>
      <rect x="636" y="81"  width="158" height="101" rx="4" fill="#03070f"/>
      <!-- Tubo entrada esquerda (recalque) -->
      <rect x="616" y="120" width="22" height="14" rx="3" fill="url(#dgPH)"/>
      <circle cx="636" cy="127" r="6" fill="rgba(36,115,217,.12)" stroke="rgba(36,115,217,.5)" stroke-width="1.2"/>
      <!-- ÁGUA CAIXA SUPERIOR -->
      <g clip-path="url(#clipSup)">
        <rect id="supFill" x="636" y="130" width="158" height="49" fill="url(#dgWater)"/>
        <!-- Wrapper vertical — JS move só este g para acompanhar o nível -->
        <g id="supW1">
          <!-- Onda frente: 3x largura para loop suave -->
          <path class="wave-sup-1" fill="rgba(0,207,255,.30)"
            d="M636,130 C641,123 651,123 656,130 C661,137 671,137 676,130 C681,123 691,123 696,130 C701,137 711,137 716,130 C721,123 731,123 736,130 C741,137 751,137 756,130 C761,123 771,123 776,130 C781,137 791,137 796,130 C801,123 811,123 816,130 C821,137 831,137 836,130 C841,123 851,123 856,130 C861,137 871,137 876,130 C881,123 891,123 896,130 C901,137 911,137 916,130 C921,123 931,123 936,130 C941,137 951,137 956,130 C961,123 971,123 976,130 C981,137 991,137 996,130 L996,300 L636,300 Z"/>
          <!-- Onda atrás: phase invertida e opacidade menor -->
          <path class="wave-sup-2" fill="rgba(0,100,180,.20)"
            d="M636,132 C641,137 651,137 656,132 C661,127 671,127 676,132 C681,137 691,137 696,132 C701,127 711,127 716,132 C721,137 731,137 736,132 C741,127 751,127 756,132 C761,137 771,137 776,132 C781,127 791,127 796,132 C801,137 811,137 816,132 C821,127 831,127 836,132 C841,137 851,137 856,132 C861,127 871,127 876,132 C881,137 891,137 896,132 C901,127 911,127 916,132 C921,137 931,137 936,132 C941,127 951,127 956,132 C961,137 971,137 976,132 C981,127 991,127 996,132 L996,300 L636,300 Z"/>
        </g>
        <!-- Sensor wifi -->
        <path d="M700 94 Q715 87 730 94" stroke="rgba(0,207,255,.38)" stroke-width="1.2" fill="none"/>
        <path d="M705 99 Q715 92 725 99" stroke="rgba(0,207,255,.6)"  stroke-width="1.2" fill="none"/>
        <circle cx="715" cy="105" r="2.2" fill="#00cfff" filter="url(#fgC)"><animate attributeName="opacity" values="1;.3;1" dur="2s" repeatCount="indefinite"/></circle>
        <!-- Bolhas -->
        <circle cx="652" cy="176" r="1.8" fill="rgba(255,255,255,.2)"><animate attributeName="cy" values="178;87" dur="3s" repeatCount="indefinite"/><animate attributeName="opacity" values=".2;0" dur="3s" repeatCount="indefinite"/></circle>
        <circle cx="692" cy="178" r="1.4" fill="rgba(255,255,255,.16)"><animate attributeName="cy" values="178;88" dur="2.5s" repeatCount="indefinite" begin=".7s"/><animate attributeName="opacity" values=".16;0" dur="2.5s" repeatCount="indefinite" begin=".7s"/></circle>
        <circle cx="742" cy="176" r="1.6" fill="rgba(255,255,255,.14)"><animate attributeName="cy" values="177;88" dur="3.5s" repeatCount="indefinite" begin="1.4s"/><animate attributeName="opacity" values=".14;0" dur="3.5s" repeatCount="indefinite" begin="1.4s"/></circle>
        <circle cx="778" cy="174" r="1.3" fill="rgba(255,255,255,.12)"><animate attributeName="cy" values="175;88" dur="2.8s" repeatCount="indefinite" begin="2.1s"/><animate attributeName="opacity" values=".12;0" dur="2.8s" repeatCount="indefinite" begin="2.1s"/></circle>
      </g>
      <!-- Reflexo topo -->
      <line x1="638" y1="84" x2="788" y2="84" stroke="rgba(255,255,255,.09)" stroke-width="1.5"/>
      <!-- Borda sobreposta -->
      <rect x="630" y="78" width="170" height="108" rx="5" fill="none" stroke="rgba(0,207,255,.5)" stroke-width="1.4"/>
      <!-- Barra sensor nível superior -->
      <rect x="804" y="90" width="15" height="76" rx="2" fill="rgba(0,180,255,.05)" stroke="rgba(0,180,255,.15)" stroke-width=".5"/>
      <rect id="supLvBar" x="806" y="130" width="11" height="36" rx="1" fill="#00b4ff" opacity=".4"/>
      <text x="811" y="178" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">SENSOR</text>
      <!-- % texto -->
      <text id="supPctD" x="715" y="156" text-anchor="middle" fill="#fff" font-size="24" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 8px rgba(0,180,255,.5))">73%</text>
      <text x="715" y="171" text-anchor="middle" fill="rgba(0,207,255,.4)" font-family="sans-serif" font-size="7" font-weight="700" letter-spacing=".8">CAIXA D'ÁGUA</text>
      <!-- Badge -->
      <rect x="630" y="60" width="170" height="15" rx="4" fill="rgba(0,207,255,.09)" stroke="rgba(0,207,255,.2)" stroke-width=".7"/>
      <text x="715" y="71" text-anchor="middle" fill="rgba(0,207,255,.75)" font-family="sans-serif" font-size="7.5" font-weight="700">RESERV. SUPERIOR</text>
      <!-- Rótulo acima -->
      <text x="715" y="49" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CAIXA SUPERIOR</text>
      <text x="715" y="37" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">RESERVATÓRIO ELEVADO</text>

      <!-- ═══════════════════════════════════════════════════════
           PIPE 2 — GRAVIDADE: CAIXA SUPERIOR → PRÉDIO
      ═══════════════════════════════════════════════════════ -->
      <!-- Tubo vertical descendo à direita da caixa -->
      <rect x="782" y="186" width="14" height="100" rx="3" fill="url(#dgPV)"/>
      <rect x="783" y="186" width="2"  height="100" rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Cotovelo -->
      <rect x="782" y="280" width="18" height="18" rx="4" fill="#2a3340"/>
      <!-- Tubo horizontal ao prédio -->
      <rect x="792" y="282" width="78" height="14" rx="3" fill="url(#dgPH)"/>
      <rect x="792" y="283" width="78" height="2"  rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- Tubo vertical entrando no prédio -->
      <rect x="858" y="292" width="14" height="36" rx="3" fill="url(#dgPV)"/>
      <rect x="859" y="292" width="2"  height="36" rx="1" fill="rgba(255,255,255,.06)"/>
      <!-- pGrav — caminho stroke controlado por JS -->
      <path id="pGrav"
        d="M789 186 L789 289 L865 289 L865 326"
        stroke="rgba(0,207,255,.52)" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      <!-- Fluxo gravidade — alinhado ao centro dos tubos -->
      <line x1="789" y1="192" x2="789" y2="289"  stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".6" style="animation:flowDash .8s linear infinite"/>
      <line x1="789" y1="289" x2="865" y2="289"  stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".6" style="animation:flowDash .8s linear infinite"/>
      <line x1="865" y1="289" x2="865" y2="324"  stroke="#00b4ff" stroke-width="4" stroke-linecap="round" stroke-dasharray="8 16" opacity=".6" style="animation:flowDash .8s linear infinite"/>
      <!-- Conector saída caixa -->
      <circle cx="800" cy="127" r="6" fill="rgba(0,207,255,.1)" stroke="rgba(0,207,255,.48)" stroke-width="1.2"/>
      <!-- Rótulo gravidade -->
      <text x="778" y="244" text-anchor="end" fill="rgba(0,180,255,.35)" font-family="sans-serif" font-size="8" font-weight="500" transform="rotate(-90,778,244)">GRAVIDADE</text>

      <!-- ════���══════════════════════════════════════════════════
           5. PRÉDIO — x=822-1002, y=326-430
      ═══════════════════════════════════════════════════════ -->
      <!-- Corpo -->
      <rect x="822" y="326" width="178" height="104" rx="5" fill="url(#dgBuild)" stroke="rgba(255,255,255,.06)" stroke-width="1" filter="url(#dgShadow)"/>
      <!-- Friso topo -->
      <rect x="817" y="320" width="188" height="10" rx="3" fill="url(#dgMetal)" opacity=".5"/>
      <!-- Antenas -->
      <line x1="862" y1="320" x2="862" y2="304" stroke="rgba(255,255,255,.2)" stroke-width="1.1"/>
      <circle cx="862" cy="304" r="2" fill="rgba(255,255,255,.45)"/>
      <line x1="952" y1="320" x2="952" y2="307" stroke="rgba(255,255,255,.15)" stroke-width="1.1"/>
      <circle cx="952" cy="307" r="2" fill="rgba(255,255,255,.3)"/>
      <!-- Janelas linha 1 (y=342, h=20 → fundo=362) -->
      <rect x="838" y="342" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.15)" stroke-width=".8"/>
      <rect x="882" y="342" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.15)" stroke-width=".8"/>
      <rect x="926" y="342" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.15)" stroke-width=".8"/>
      <!-- Janelas linha 2 (y=370, h=20 → fundo=390) -->
      <rect x="838" y="370" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.12)" stroke-width=".8"/>
      <rect x="882" y="370" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.12)" stroke-width=".8"/>
      <rect x="926" y="370" width="34" height="20" rx="2" fill="#0a1018" stroke="rgba(0,180,255,.12)" stroke-width=".8"/>
      <!-- Brilho janelas linha 1 -->
      <rect x="840" y="344" width="30" height="16" rx="1" fill="#00b4ff" opacity=".03"/>
      <rect x="884" y="344" width="30" height="16" rx="1" fill="#00b4ff" opacity=".04"/>
      <rect x="928" y="344" width="30" height="16" rx="1" fill="#00b4ff" opacity=".03"/>
      <!-- Brilho janelas linha 2 -->
      <rect x="840" y="372" width="30" height="16" rx="1" fill="#00b4ff" opacity=".03"/>
      <rect x="884" y="372" width="30" height="16" rx="1" fill="#00b4ff" opacity=".04"/>
      <rect x="928" y="372" width="30" height="16" rx="1" fill="#00b4ff" opacity=".03"/>
      <!-- Porta (y=396 → y=430, 6px de margem abaixo das janelas) -->
      <rect x="893" y="396" width="36" height="34" rx="2" fill="#0a1018" stroke="rgba(255,255,255,.08)" stroke-width=".7"/>
      <line x1="911" y1="396" x2="911" y2="430" stroke="rgba(255,255,255,.05)" stroke-width=".8"/>
      <circle cx="921" cy="414" r="2" fill="rgba(255,255,255,.18)"/>
      <!-- Pulso de uso (ondas circulares) -->
      <circle cx="878" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="1.5s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="1.5s" repeatCount="indefinite"/></circle>
      <circle cx="920" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="1.8s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="1.8s" repeatCount="indefinite"/></circle>
      <circle cx="962" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="2.1s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="2.1s" repeatCount="indefinite"/></circle>
      <!-- Rótulo -->
      <text x="911" y="308" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">PRÉDIO</text>
      <text x="911" y="296" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">CONSUMO</text>
      <!-- Calçada prédio -->
      <rect x="814" y="428" width="196" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>

      <!-- Calçada concessionária -->
      <rect x="8" y="428" width="168" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>

    </svg>
  </div><!-- /scene-card -->

</div><!-- /col-right -->

<!-- ═══════════ COLUNA DIREITA — CONSUMOS ═══════════ -->
<div class="col-left" id="colConsumos">

  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#128336;</div>
      <span class="hdr-title">&Uacute;ltimos Eventos</span>
      <span class="hdr-badge" id="evBadge" style="color:var(--muted)">--</span>
    </div>
    <div class="ev-list" id="evList"></div>
  </div>

  <div class="chart-card">
    <div class="cht-hdr">
      <div class="cht-dot" style="background:var(--cyan);box-shadow:0 0 4px var(--cyan)"></div>
      <h3>Consumo Superior &mdash; 30 dias</h3>
      <span id="kpiSup30" style="font-family:'JetBrains Mono',monospace;font-size:.7rem;font-weight:700;color:var(--cyan)"></span>
      <span id="kpiSupMedia" style="font-size:.6rem;color:var(--muted);margin-left:.3rem"></span>
    </div>
    <div class="chart-wrap"><canvas id="chartSup"></canvas></div>
  </div>

  <div class="chart-card">
    <div class="cht-hdr">
      <div class="cht-dot" style="background:var(--blue);box-shadow:0 0 4px var(--blue)"></div>
      <h3>Consumo Inferior &mdash; 30 dias</h3>
      <span id="kpiInf30" style="font-family:'JetBrains Mono',monospace;font-size:.7rem;font-weight:700;color:var(--blue)"></span>
      <span id="kpiInfMedia" style="font-size:.6rem;color:var(--muted);margin-left:.3rem"></span>
    </div>
    <div class="chart-wrap"><canvas id="chartInf"></canvas></div>
  </div>

</div><!-- /col-consumos -->
</main>

<script>

// ── SISTEMA DE ALERTAS ───────────────────────────────────────────────────
const _alertState = {}; // chave => true quando já notificado nesta sessão
// Thresholds dinâmicos — carregados via alertas_get ao trocar de sistema
let _alertThresholds = { nivel_sup_warn: 25, nivel_sup_crit: 15, nivel_inf_warn: 25, nivel_inf_crit: 15 };

// ── Detecção de falta de abastecimento da concessionária ─────────────────────
// Dispara quando o reservatório inferior não sobe em 30min com bombas desligadas
let _infAbastTrack = { ref: null, refTs: null, alerted: false };

function checkAbastecimento(nInf, saidas) {
  // Considera bomba off quando saida === 0; ignora índices além das bombas habilitadas
  const todasOff = !saidas.length || saidas.every(v => v === 0);
  const agora = Date.now();

  if (!todasOff) {
    // Alguma bomba ligada → concessionária enchendo o inferior não é esperada agora; resetar
    _infAbastTrack = { ref: null, refTs: null, alerted: false };
    return;
  }

  // Todas as bombas desligadas
  if (_infAbastTrack.ref === null) {
    _infAbastTrack = { ref: nInf, refTs: agora, alerted: false };
    return;
  }

  if (nInf > _infAbastTrack.ref + 1) {
    // Subiu mais de 1% → concessionária está abastecendo; resetar
    _infAbastTrack = { ref: nInf, refTs: agora, alerted: false };
    return;
  }

  // Estável ou caindo com bombas off — verificar 30min
  const minutos = (agora - _infAbastTrack.refTs) / 60000;
  if (minutos >= 30 && !_infAbastTrack.alerted) {
    _infAbastTrack.alerted = true;
    showToast(
      'Possível Falta d\'Água',
      `Reservatório inferior em ${nInf}% e não está subindo há ${Math.round(minutos)}min com bombas desligadas — verificar abastecimento da concessionária`,
      'warn', 0
    );
    if (typeof browserNotify === 'function')
      browserNotify('AquaIOT — Abastecimento', `Inferior sem subir por ${Math.round(minutos)}min com bombas desligadas`);
  }
}

function showToast(title, msg, type = 'warn', dur = 6000) {
  const wrap = document.getElementById('toastWrap');
  if (!wrap) return;
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  const ico = type === 'crit' ? '🚨' : '⚠️';
  t.innerHTML = `<span class="toast-ico">${ico}</span>
    <div class="toast-body"><div class="toast-title">${title}</div><div class="toast-msg">${msg}</div></div>
    <button class="toast-close" onclick="this.parentElement.remove()">✕</button>`;
  wrap.appendChild(t);
  if (dur > 0) setTimeout(() => t.remove(), dur);
}

function browserNotify(title, body) {
  if (!('Notification' in window)) return;
  if (Notification.permission === 'granted') {
    new Notification(title, { body, icon: '/aquaiot-v2/icons/icon-192.png', badge: '/aquaiot-v2/icons/icon-192.png' });
  } else if (Notification.permission === 'default') {
    Notification.requestPermission().then(p => {
      if (p === 'granted') new Notification(title, { body, icon: '/aquaiot-v2/icons/icon-192.png' });
    });
  }
}

function checkAlerts(nSup, nInf, saidas, entradas, ea1 = null, ea2 = null, eaMaxSup = null, eaMaxInf = null, nivelMaxSupPct = null, nivelMaxInfPct = null) {
  const t = _alertThresholds;
  // Transbordo: EA acima do calibrado e nível % estritamente acima do máximo configurado (não dispara só ao “bater” o % máximo).
  const pctOkSup = nivelMaxSupPct == null || (nSup != null && !Number.isNaN(nSup) && nSup > nivelMaxSupPct);
  const pctOkInf = nivelMaxInfPct == null || (nInf != null && !Number.isNaN(nInf) && nInf > nivelMaxInfPct);
  const transbSup = eaMaxSup !== null && ea1 !== null && ea1 > eaMaxSup && pctOkSup;
  if (transbSup && !_alertState['sup_transb']) {
    _alertState['sup_transb'] = true;
    const pctHint = (nSup != null && nivelMaxSupPct != null) ? ` — ${nSup}% (máx. ${nivelMaxSupPct}%)` : '';
    showToast('Risco de Transbordo — Superior', `Sensor EA1 em ${ea1} (limite EA: ${eaMaxSup})${pctHint}`, 'crit', 0);
    browserNotify('AquaIOT — Transbordo Superior', `Reservatório Superior acima do limite (EA1: ${ea1})`);
  } else if (!transbSup) { delete _alertState['sup_transb']; }

  const transbInf = eaMaxInf !== null && ea2 !== null && ea2 > eaMaxInf && pctOkInf;
  if (transbInf && !_alertState['inf_transb']) {
    _alertState['inf_transb'] = true;
    const pctHint = (nInf != null && nivelMaxInfPct != null) ? ` — ${nInf}% (máx. ${nivelMaxInfPct}%)` : '';
    showToast('Risco de Transbordo — Inferior', `Sensor EA2 em ${ea2} (limite EA: ${eaMaxInf})${pctHint}`, 'crit', 0);
    browserNotify('AquaIOT — Transbordo Inferior', `Reservatório Inferior acima do limite (EA2: ${ea2})`);
  } else if (!transbInf) { delete _alertState['inf_transb']; }

  // Reservatório Superior crítico
  if (nSup < t.nivel_sup_crit && !_alertState['sup_crit']) {
    _alertState['sup_crit'] = true;
    showToast('Reservatório Superior Crítico', `Nível em ${nSup}% — abaixo de ${t.nivel_sup_crit}%`, 'crit', 0);
    browserNotify('AquaIOT — Alerta Crítico', `Reservatório Superior em ${nSup}%`);
  } else if (nSup >= t.nivel_sup_crit) { delete _alertState['sup_crit']; }

  // Reservatório Inferior crítico
  if (nInf < t.nivel_inf_crit && !_alertState['inf_crit']) {
    _alertState['inf_crit'] = true;
    showToast('Reservatório Inferior Crítico', `Nível em ${nInf}% — abaixo de ${t.nivel_inf_crit}%`, 'crit', 0);
    browserNotify('AquaIOT — Alerta Crítico', `Reservatório Inferior em ${nInf}%`);
  } else if (nInf >= t.nivel_inf_crit) { delete _alertState['inf_crit']; }

  // Reservatório Superior em atenção
  if (nSup < t.nivel_sup_warn && nSup >= t.nivel_sup_crit && !_alertState['sup_warn']) {
    _alertState['sup_warn'] = true;
    showToast('Reservatório Superior Baixo', `Nível em ${nSup}%`, 'warn');
    browserNotify('AquaIOT — Nível Baixo', `Reservatório Superior em ${nSup}%`);
  } else if (nSup >= t.nivel_sup_warn) { delete _alertState['sup_warn']; }

  // Reservatório Inferior em atenção
  if (nInf < t.nivel_inf_warn && nInf >= t.nivel_inf_crit && !_alertState['inf_warn']) {
    _alertState['inf_warn'] = true;
    showToast('Reservatório Inferior Baixo', `Nível em ${nInf}%`, 'warn');
    browserNotify('AquaIOT — Nível Baixo', `Reservatório Inferior em ${nInf}%`);
  } else if (nInf >= t.nivel_inf_warn) { delete _alertState['inf_warn']; }

  // Bomba em falha
  [0,1,2].forEach(i => {
    const key = `bomba${i}_fail`;
    if (saidas[i] === 2 && !_alertState[key]) {
      _alertState[key] = true;
      const nomes = ['Bomba 1', 'Bomba 2', 'Bomba 3'];
      showToast(`${nomes[i]} em Falha`, 'Verifique o painel elétrico.', 'crit', 0);
      browserNotify('AquaIOT — Falha de Bomba', `${nomes[i]} reportou falha.`);
    } else if (saidas[i] !== 2) { delete _alertState[key]; }
  });
}

// LOADING TANK COUNTER
(function(){
  let v=0;
  const el=document.getElementById('ldPct');
  if(!el)return;
  const t=setInterval(()=>{
    const step=v<80?3:v<95?.4:0;
    v=Math.min(v+step,95);
    el.textContent=Math.round(v)+'%';
    if(v>=95)clearInterval(t);
  },55);
  const obs=new MutationObserver(()=>{
    const ov=document.getElementById('loadingOverlay');
    if(ov&&ov.classList.contains('fade')){el.textContent='100%';clearInterval(t);}
  });
  obs.observe(document.getElementById('loadingOverlay'),{attributes:true});
})();


// Ondas da água — caixa anima com qualquer nível > 0; cisterna só pausa em 100% sem bomba ligada
function bombasLigadas(saidas) {
  return saidas[0] === 1 || saidas[1] === 1 || saidas[2] === 1;
}
function ondasCaixaAtivas(nSup) {
  return nSup > 0;
}
function ondasCisternaAtivas(nInf, bombasOn) {
  if (nInf <= 0) return false;
  if (nInf >= 100 && !bombasOn) return false;
  return true;
}
function setWavePaused(el, paused) {
  if (el) el.classList.toggle('wave-paused', paused);
}
function setTankClipAnimPaused(waveEl, paused) {
  const clip = waveEl && waveEl.parentElement;
  if (!clip) return;
  clip.classList.toggle('tank-wave-paused', paused);
  clip.querySelectorAll('animate, animateTransform').forEach((a) => {
    if (paused) {
      if (!a.hasAttribute('data-aq-rc')) {
        a.setAttribute('data-aq-rc', a.getAttribute('repeatCount') || 'indefinite');
      }
      a.setAttribute('repeatCount', '0');
    } else {
      a.setAttribute('repeatCount', a.getAttribute('data-aq-rc') || 'indefinite');
    }
  });
}

// DIAGRAMA SVG — sincronização com API
function updateDiagrama(saidas, nSup, nInf, h1Final){
  // Caixa d'água (superior): clipSup y=81 h=98 → bottom=179
  const hS=Math.round((Math.max(0,Math.min(100,nSup))/100)*98), yS=179-hS;
  const sF=document.getElementById('supFill'),sW=document.getElementById('supW1'),sP=document.getElementById('supPctD');
  if(sF){sF.setAttribute('y',yS);sF.setAttribute('height',hS);}
  // Onda path: desloca verticalmente para acompanhar o nível (base y=130, bottom=179)
  if(sW)sW.setAttribute("transform",`translate(0,${yS-130})`);
  if(sP)sP.textContent=nSup+'%';
  const sLv=document.getElementById('supLvBar');
  if(sLv){const bH=Math.round((hS/98)*76);sLv.setAttribute('y',90+76-bH);sLv.setAttribute('height',bH);}
  // Cisterna (inferior): clipCis y=436 h=70 → bottom=506
  const hI=Math.round((Math.max(0,Math.min(100,nInf))/100)*70), yI=506-hI;
  const iF=document.getElementById('cisFill'),iW=document.getElementById('cisW1'),iP=document.getElementById('cisPct');
  if(iF){iF.setAttribute('y',yI);iF.setAttribute('height',hI);}
  // Onda path: desloca verticalmente para acompanhar o nível (base y=471, bottom=506)
  if(iW)iW.setAttribute("transform",`translate(0,${yI-471})`);
  if(iP)iP.textContent=nInf+'%';
  const cLv=document.getElementById('cisLvBar');
  if(cLv){const bH=Math.round((hI/70)*62);cLv.setAttribute('y',502-bH);cLv.setAttribute('height',bH);}
  const anyOn = bombasLigadas(saidas);
  const supWaves = ondasCaixaAtivas(nSup);
  const cisWaves = ondasCisternaAtivas(nInf, anyOn);
  setWavePaused(sW, !supWaves);
  setWavePaused(iW, !cisWaves);
  setTankClipAnimPaused(document.getElementById('tankSupWaveG'), !supWaves);
  setTankClipAnimPaused(document.getElementById('tankInfWaveG'), !cisWaves);
  // Bombas via saidasDigitais
  [0,1,2].forEach(i=>{
    const n=i+1;
    const on=saidas[i]===1, fail=saidas[i]===2;
    const bg=document.getElementById('bg'+n); if(!bg)return;
    const rect=bg.querySelector('rect');
    rect.setAttribute('stroke',on?'rgba(0,210,255,.6)':fail?'rgba(255,60,60,.55)':'rgba(255,255,255,.1)');
    rect.setAttribute('fill',on?'#071e38':fail?'#1e0707':'#06101e');
    const led=document.getElementById('led'+n);
    if(led){led.setAttribute('fill',on?'#00e676':fail?'#ff4444':'rgba(255,255,255,.12)');
    led.style.filter=on?'drop-shadow(0 0 5px #00e676)':fail?'drop-shadow(0 0 5px #ff4444)':'none';}
    const imp=document.getElementById('imp'+n); if(!imp)return;
    const col=on?'rgba(0,200,232,.85)':fail?'rgba(200,40,40,.75)':'rgba(255,255,255,.12)';
    imp.querySelectorAll('line').forEach(l=>l.setAttribute('stroke',col));
    imp.querySelectorAll('circle').forEach(c=>{c.setAttribute('stroke',col);c.setAttribute('fill',col);});
    let at=imp.querySelector('animateTransform');
    if(on&&!at){at=document.createElementNS('http://www.w3.org/2000/svg','animateTransform');at.setAttribute('attributeName','transform');at.setAttribute('type','rotate');at.setAttribute('from','0 21 22');at.setAttribute('to','360 21 22');at.setAttribute('dur','.45s');at.setAttribute('repeatCount','indefinite');imp.appendChild(at);}
    else if(!on&&at)at.remove();
  });
  // Fluxo concessionária → cisterna (ativo sempre que cisterna < 100%)
  const concAtivo = nInf < 100;
  const fC=document.getElementById('flowConc');
  if(fC)fC.style.opacity=concAtivo?'1':'0';
  const pC=document.getElementById('pConc');
  if(pC)pC.setAttribute('stroke',concAtivo?'rgba(0,207,255,.52)':'none');
  // Boia: verde=aberta (fluxo), vermelho=fechada (cisterna cheia)
  const boiaEl=document.getElementById('diagBoia'),boiaTxt=document.getElementById('diagBoiaTxt');
  if(boiaEl)boiaEl.setAttribute('stroke',concAtivo?'rgba(0,255,136,.5)':'rgba(255,68,68,.5)');
  if(boiaTxt){boiaTxt.textContent=concAtivo?'A':'F';boiaTxt.setAttribute('fill',concAtivo?'#00ff88':'#ff4444');}
  // Visibilidade dos fluxos animados (CSS dash)
  const fR=document.getElementById('flowRecalque'),fS=document.getElementById('flowSucao');
  if(fR)fR.style.opacity=anyOn?'1':'0';
  if(fS)fS.style.opacity=anyOn?'1':'0';
  const ps=document.getElementById('pSucao');
  if(ps){ps.setAttribute('stroke',anyOn?'rgba(36,115,217,.6)':'none');ps.setAttribute('stroke-width','4.2');}
  const pR=document.getElementById('pRecalque');
  if(pR)pR.setAttribute('stroke',anyOn?'rgba(0,207,255,.52)':'none');
  // Gauge do hidrômetro
  updateGaugeNeedle(nInf);
}

// Controla o ponteiro do gauge do hidrômetro
// Zero: cisterna 100% OU leitura parada por ≥ 90s (3 ciclos de 30s)
function updateGaugeNeedle(nInf) {
  const needle = document.getElementById('gaugeNeedle');
  if (!needle) return;
  // Posições calculadas a partir do pivô (98, 423):
  //   ativo  → aponta superior-direito: x2=112 y2=409
  //   zero   → aponta esquerda (início do arco): x2=84  y2=424
  const stagnant = _lastHidroChange > 0 && (Date.now() - _lastHidroChange) >= 1800000;
  const isZero = nInf >= 100 || stagnant;
  const x2 = isZero ? 84  : 112;
  const y2 = isZero ? 424 : 409;
  needle.setAttribute('x2', x2);
  needle.setAttribute('y2', y2);
  // Controlar animação de oscilação
  let at = needle.querySelector('animateTransform');
  if (!isZero) {
    if (!at) {
      at = document.createElementNS('http://www.w3.org/2000/svg', 'animateTransform');
      at.setAttribute('attributeName', 'transform');
      at.setAttribute('type', 'rotate');
      at.setAttribute('values', '0 98 425;5 98 425;0 98 425');
      at.setAttribute('dur', '1.8s');
      at.setAttribute('repeatCount', 'indefinite');
      needle.appendChild(at);
    }
  } else {
    if (at) at.remove();
  }
}

// CHARTS
const chartCfg = (label, color) => ({
  type:'bar',
  data:{labels:[],datasets:[{label,data:[],backgroundColor:color+'22',borderColor:color,borderWidth:1.5,borderRadius:4,borderSkipped:false,hoverBackgroundColor:color+'44'}]},
  options:{
    responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false},tooltip:{backgroundColor:'#091422',borderColor:'rgba(255,255,255,.07)',borderWidth:1,titleColor:'rgba(255,255,255,.4)',bodyColor:'#fff',padding:8,cornerRadius:6}},
    scales:{x:{ticks:{color:'rgba(255,255,255,.25)',font:{size:8,family:'JetBrains Mono'}},grid:{color:'rgba(255,255,255,.03)'}},y:{ticks:{color:'rgba(255,255,255,.25)',font:{size:8}},grid:{color:'rgba(255,255,255,.04)'}}}
  }
});

let chartSup, chartInf;
window.addEventListener('load', () => {
  chartSup = new Chart(document.getElementById('chartSup'), chartCfg('Sup', '#00cfff'));
  chartInf = new Chart(document.getElementById('chartInf'), chartCfg('Inf', '#2473d9'));
});

function updateChart(chart, consumos) {
  if (!chart || !consumos?.length) return;
  chart.data.labels = consumos.map(c => c.dataconsumo?.substring(0,5)||'').reverse();
  chart.data.datasets[0].data = consumos.map(c => c.valor).reverse();
  chart.update('active');
}

// API
let _csrfToken = '';
const api = (action, params='', timeoutMs=14000, externalSignal=null, fetchOpts={}) => {
  const ctrl = new AbortController();
  const tid = setTimeout(()=>ctrl.abort(), timeoutMs);
  if(externalSignal) externalSignal.addEventListener('abort',()=>ctrl.abort());
  const method = (fetchOpts.method || 'GET').toUpperCase();
  const headers = { ...(fetchOpts.headers || {}) };
  if(method === 'POST' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
  return fetch(`api/?action=${action}${params}`, {signal:ctrl.signal, credentials:'include', cache:'no-store', ...fetchOpts, headers})
    .then(r=>r.json())
    .catch(()=>({}))
    .finally(()=>clearTimeout(tid));
};

const post = (action, body) => api(action, '', 14000, null, {
  method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
});

// RESERVOIR
function lvlClass(p){ return p>=50?'ok':p>=25?'warn':'crit'; }
function badgeInfo(p){ return p>=50?['badge-ok','Normal']:p>=25?['badge-warn','Aten\u00e7\u00e3o']:['badge-crit','Cr\u00edtico']; }

function setReservoir(prefix, pct) {
  const isInf=prefix==='inf';
  const lEl=document.getElementById(prefix+'LevelVal');
  const bEl=document.getElementById(prefix+'Badge');
  const pEl=document.getElementById(isInf?'ipct':'spct');
  const fEl=document.getElementById(isInf?'ifill':'sfill');
  const wEl=document.getElementById(isInf?'iwave':'swave');
  const c=Math.max(0,Math.min(100,pct));
  const cls=lvlClass(c);
  const col=cls==='ok'?(isInf?'var(--blue)':'var(--cyan)'):cls==='warn'?'var(--yellow)':'var(--red)';
  if(lEl){lEl.textContent=c+'%';lEl.style.color=col;}
  if(pEl) pEl.textContent=c+'%';
  if(fEl){
    if(isInf){const h=Math.round((c/100)*85),y=162-h;fEl.setAttribute('y',y);fEl.setAttribute('height',h);if(wEl)wEl.setAttribute('cy',y);}
    else{const h=Math.round((c/100)*46),y=58-h;fEl.setAttribute('y',y);fEl.setAttribute('height',h);if(wEl)wEl.setAttribute('cy',y);}
  }
  const [bc,bl]=badgeInfo(c);
  if(bEl){bEl.className='status-badge '+bc;bEl.textContent=bl;}
}

// SVG BUILDERS
function svgBomba(st){
  const on=st==='on',fail=st==='fail';
  const body=on?'#071e38':fail?'#1e0707':'#07101e';
  const str=on?'rgba(0,210,255,.55)':fail?'rgba(255,60,60,.55)':'rgba(255,255,255,.12)';
  const imp=on?'#00c8e8':fail?'#cc2828':'rgba(255,255,255,.15)';
  const spin=on?`<animateTransform attributeName="transform" type="rotate" from="0 20 20" to="360 20 20" dur=".7s" repeatCount="indefinite"/>`:'';
  return `<svg width="52" height="39" viewBox="0 0 56 42" fill="none">
    <path d="M4 9Q4 5 8 5L38 5Q42 5 42 9L42 31Q42 35 38 35L8 35Q4 35 4 31Z" fill="${body}" stroke="${str}" stroke-width="1.1"/>
    <rect x="15" y="0" width="10" height="7" rx="2" fill="${body}" stroke="${str}" stroke-width="1"/>
    <line x1="20" y1="3" x2="20" y2="6" stroke="${imp}" stroke-width=".8"/>
    <rect x="42" y="15" width="12" height="8" rx="2" fill="${body}" stroke="${str}" stroke-width="1"/>
    <line x1="48" y1="16" x2="48" y2="22" stroke="${imp}" stroke-width=".8"/>
    <g>${spin}
      <circle cx="20" cy="20" r="9" fill="none" stroke="${imp}" stroke-width="1.3"/>
      <line x1="20" y1="12" x2="20" y2="28" stroke="${imp}" stroke-width="1.1"/>
      <line x1="12" y1="20" x2="28" y2="20" stroke="${imp}" stroke-width="1.1"/>
      <line x1="14" y1="14" x2="26" y2="26" stroke="${imp}" stroke-width=".7"/>
      <line x1="26" y1="14" x2="14" y2="26" stroke="${imp}" stroke-width=".7"/>
      <circle cx="20" cy="20" r="3" fill="${imp}" opacity=".7"/>
    </g>
    <rect x="33" y="7" width="13" height="26" rx="3" fill="${on?'#061928':fail?'#160404':'#050d18'}" stroke="${str}" stroke-width="1"/>
    <line x1="35" y1="13" x2="44" y2="13" stroke="${imp}" stroke-width=".7" opacity=".7"/>
    <line x1="35" y1="19" x2="44" y2="19" stroke="${imp}" stroke-width=".7" opacity=".6"/>
    <line x1="35" y1="25" x2="44" y2="25" stroke="${imp}" stroke-width=".7" opacity=".5"/>
    <circle cx="6" cy="8" r="1.4" fill="${str}"/><circle cx="6" cy="32" r="1.4" fill="${str}"/>
    <circle cx="34" cy="8" r="1.4" fill="${str}"/><circle cx="34" cy="32" r="1.4" fill="${str}"/>
    <rect x="2" y="35" width="44" height="5" rx="1.2" fill="${on?'rgba(0,80,140,.6)':fail?'rgba(100,0,0,.5)':'rgba(255,255,255,.05)'}" stroke="${str}" stroke-width=".8"/>
    <rect x="6" y="40" width="5" height="2" rx=".6" fill="${str}"/>
    <rect x="35" y="40" width="5" height="2" rx=".6" fill="${str}"/>
  </svg>`;
}

function svgPoco(st){
  const on=st==='on';
  const str=on?'rgba(0,230,118,.55)':'rgba(255,255,255,.12)';
  const wat=on?'rgba(0,200,255,.65)':'rgba(255,255,255,.08)';
  return `<svg width="52" height="39" viewBox="0 0 56 42" fill="none">
    <rect x="2" y="14" width="52" height="5" rx="1.5" fill="#051805" stroke="rgba(40,180,60,.22)" stroke-width=".8"/>
    <rect x="2" y="14" width="52" height="2" rx="1" fill="rgba(40,200,60,.12)"/>
    <rect x="22" y="18" width="12" height="22" rx="2" fill="${on?'#031d36':'#07101e'}" stroke="${str}" stroke-width="1.1"/>
    ${on?`<rect x="24" y="19" width="8" height="20" rx="1" fill="${wat}" opacity=".35"><animate attributeName="height" values="20;16;20" dur="1.1s" repeatCount="indefinite"/></rect>`:''}
    <ellipse cx="28" cy="24" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".5"/>
    <ellipse cx="28" cy="30" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".35"/>
    <ellipse cx="28" cy="36" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".2"/>
    <path d="M25 40L28 42L31 40Z" fill="${str}" opacity=".7"/>
    <rect x="20" y="5" width="16" height="11" rx="2.5" fill="${on?'#052a18':'#07101e'}" stroke="${str}" stroke-width="1.2"/>
    <rect x="18" y="4" width="20" height="3" rx="1.5" fill="${on?'#063520':'#080e1c'}" stroke="${str}" stroke-width=".9"/>
    <rect x="36" y="8" width="14" height="6" rx="2" fill="${on?'#052a18':'#07101e'}" stroke="${str}" stroke-width="1"/>
    <circle cx="43" cy="11" r="4" fill="${on?'#062a16':'#08101e'}" stroke="${str}" stroke-width="1"/>
    <line x1="43" y1="8" x2="43" y2="14" stroke="${str}" stroke-width="1.3"/>
    <line x1="40" y1="11" x2="46" y2="11" stroke="${str}" stroke-width="1.3"/>
    ${on?`<line x1="50" y1="11" x2="56" y2="11" stroke="rgba(0,210,255,.6)" stroke-width="2.2" stroke-dasharray="2 2"><animate attributeName="stroke-dashoffset" values="0;-8" dur=".45s" repeatCount="indefinite"/></line>`:''}
    <circle cx="24" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <circle cx="28" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <circle cx="32" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <rect x="4" y="33" width="16" height="5" rx="1.2" fill="rgba(40,180,60,.07)" stroke="${str}" stroke-width=".8"/>
  </svg>`;
}

function svgHidro(st){
  const on=st==='on';
  const str=on?'rgba(255,214,0,.6)':'rgba(255,255,255,.12)';
  const ndl=on?'#ffd600':'rgba(255,255,255,.18)';
  const ang=on?-35:85;
  const nx=(26+13*Math.cos((ang-90)*Math.PI/180)).toFixed(1);
  const ny=(27+13*Math.sin((ang-90)*Math.PI/180)).toFixed(1);
  return `<svg width="52" height="39" viewBox="0 0 56 42" fill="none">
    <rect x="3" y="3" width="44" height="32" rx="5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width="1.2"/>
    <rect x="6" y="6" width="38" height="26" rx="3" fill="${on?'#0e0c00':'#040810'}" stroke="${str}" stroke-width=".5" opacity=".5"/>
    <path d="M11 28A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="5.5" stroke-linecap="round"/>
    ${on?`<path d="M11 28A17 17 0 0 1 20 13.7" fill="none" stroke="rgba(0,230,118,.35)" stroke-width="4" stroke-linecap="round"/>
    <path d="M20 13.7A17 17 0 0 1 32 12" fill="none" stroke="rgba(255,214,0,.4)" stroke-width="4" stroke-linecap="round"/>
    <path d="M32 12A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,100,0,.25)" stroke-width="4" stroke-linecap="round"/>`
    :`<path d="M11 28A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,255,255,.05)" stroke-width="4" stroke-linecap="round"/>`}
    <line x1="11" y1="28" x2="12.8" y2="25" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="17.5" y1="15.5" x2="18.9" y2="17.8" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="26" y1="11" x2="26" y2="14" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="34.5" y1="15.5" x2="33.1" y2="17.8" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="41" y1="28" x2="39.2" y2="25" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="26" y1="27" x2="${nx}" y2="${ny}" stroke="${ndl}" stroke-width="1.7" stroke-linecap="round">${on?`<animateTransform attributeName="transform" type="rotate" values="0 26 27;3 26 27;0 26 27" dur="2.2s" repeatCount="indefinite"/>`:''}
    </line>
    <circle cx="26" cy="27" r="3" fill="${str}" opacity=".85"/>
    <rect x="0" y="15" width="5" height="6" rx="1.5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width=".9"/>
    <rect x="47" y="15" width="5" height="6" rx="1.5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width=".9"/>
    <circle cx="5" cy="5" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="45" cy="5" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="5" cy="33" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="45" cy="33" r="1.3" fill="${str}" opacity=".5"/>
  </svg>`;
}

function mkLed(st){
  return `<div class="eqp-led ${st==='on'?'led-on':st==='fail'?'led-fail':'led-off'}"></div>`;
}

// fmtRuntime — definida em js/app.js

// CARD ESTADO DO PAINEL — grupo 'sistema'
function renderQuadroCard(entradas) {
  const card = document.getElementById('quadroCard');
  const grid = document.getElementById('quadroRows');
  if (!grid) return;
  const ioCE = ioConfig?.entradas ?? {};
  const sysEntries = Object.entries(ioCE)
    .filter(([,v]) => v.grupo === 'sistema')
    .sort((a,b) => parseInt(a[0]) - parseInt(b[0]));
  if (!sysEntries.length) { if(card) card.style.display='none'; return; }
  if(card) card.style.display='';
  let faultCount = 0;
  grid.innerHTML = sysEntries.map(([k, cfg], idx, arr) => {
    const i = parseInt(k), v = entradas[i] ?? null;
    const stateLabel = v === null ? 'Aguardando' : v === 0 ? (cfg.label0 || 'Off') : (cfg.label1 || 'On');
    const fw = cfg.fault_when;
    const isFault = v !== null && fw !== null && fw !== undefined && v === fw;
    if (isFault) faultCount++;
    const col = v === null ? 'var(--dim)' : isFault ? 'var(--red)' : v === 1 ? 'var(--green)' : 'var(--muted)';
    const ledCls = v === null ? 'off' : isFault ? 'fail' : v === 1 ? 'on' : 'off';
    const mb = idx < arr.length - 1 ? 'margin-bottom:.35rem' : '';
    return `<div style="display:flex;align-items:center;gap:.65rem;padding:.45rem .6rem;background:var(--bg2);border:1px solid ${isFault?'rgba(255,68,68,.28)':'var(--bdr)'};border-radius:7px;${mb}${isFault?';animation:failB .9s ease infinite':''}">
      <div class="led ${ledCls}"></div>
      <div style="flex:1">
        <div style="font-size:.76rem;font-weight:600;color:var(--txt)">${cfg.label}</div>
        <div style="font-size:.65rem;font-weight:600;margin-top:.03rem;color:${col}">${stateLabel}</div>
      </div>
    </div>`;
  }).join('');
  const badge = document.getElementById('quadroBadge');
  if (badge) {
    if (faultCount > 0) { badge.style.color='var(--red)'; badge.textContent=`${faultCount} falha${faultCount!==1?'s':''}`; }
    else { badge.style.color='var(--green)'; badge.textContent='Normal'; }
  }
}

// RENDER EQUIPAMENTOS
function renderEquipamentos(saidas, nomes, tempos, habilitadas=[true,true,true], entradas=[]){
  const bGrid=document.getElementById('bombasRows');
  const aGrid=document.getElementById('abastRows');
  bGrid.innerHTML=''; aGrid.innerHTML='';
  let bOn=0, bFail=0, bDesab=0;

  // Falhas por bomba — construído a partir de ioConfig ou fallback hardcoded
  const ioCfgEnt = ioConfig?.entradas ?? {};
  const buildFaults = (grupo) => Object.entries(ioCfgEnt)
    .filter(([,v]) => v.grupo === grupo && (v.fault_when === 0 || v.fault_when === 1))
    .map(([k,v]) => ({i: parseInt(k), l: v.label, fw: v.fault_when}));
  const pumpFaults=[
    buildFaults('bomba1').length ? buildFaults('bomba1') : [{i:4,l:'Falha Elét.',fw:0},{i:6,l:'Sobrecarga',fw:1}],
    buildFaults('bomba2').length ? buildFaults('bomba2') : [{i:5,l:'Falha Elét.',fw:0},{i:7,l:'Sobrecarga',fw:1}],
    buildFaults('bomba3').length ? buildFaults('bomba3') : [{i:10,l:'Falha Elét.',fw:0},{i:11,l:'Sobrecarga',fw:1}],
  ];

  [0,1,2].forEach(i=>{
    const val=saidas[i]??0, isOn=val===1, isFail=val===2;
    const habilitada=habilitadas[i]!==false;
    const st=isOn?'on':isFail?'fail':'off';
    if(!habilitada){
      bDesab++;
      const d=document.createElement('div');
      d.className='bomba-row'; d.style.opacity='.35'; d.style.pointerEvents='none';
      d.innerHTML=`<div class="bomba-svg-wrap">${svgBomba('off')}</div>`
        +`<div class="br-name">${nomes[i]||'Bomba '+(i+1)}</div>`
        +`<div class="br-st" style="color:var(--dim)">Desabilitada</div>`;
      bGrid.appendChild(d);
      return;
    }
    if(isOn) bOn++; if(isFail) bFail++;
    const th=fmtRuntime(tempos[i]);
    const ledCls=st;
    // Badge de falha — fw=0: falha quando valor=0; fw=1: falha quando valor=1
    const faults=(pumpFaults[i]||[]).filter(f=>{
      const v=entradas[f.i]; if(v===null||v===undefined)return false;
      return v === f.fw;
    });
    const faultHtml=faults.length?`<div class="pump-faults">${faults.map(f=>`<span class="pump-fault">${f.l}</span>`).join('')}</div>`:'';
    const d=document.createElement('div');
    d.className=`bomba-row${isOn?' on':isFail?' fail':''}`;
    d.innerHTML=`<div class="bomba-svg-wrap">${svgBomba(st)}</div>`
      +`<div class="br-name">${nomes[i]||'Bomba '+(i+1)}</div>`
      +`<div class="br-st">${isFail?'Falha':isOn?'Ligada':'Desligada'}</div>`
      +faultHtml
      +(th?`<div class="br-time">${th}</div>`:'');
    bGrid.appendChild(d);
  });

  const bs=document.getElementById('bombasSummary');
  if(bs){
    const sfx=bDesab>0?` \u00b7 ${bDesab} desabilitada${bDesab!==1?'s':''}` : '';
    if(bFail>0){bs.style.color='var(--red)';bs.textContent=`${bOn} ligada${bOn!==1?'s':''} \u00b7 ${bFail} com falha${sfx}`;}
    else if(bOn>0){bs.style.color='var(--green)';bs.textContent=`${bOn} ligada${bOn!==1?'s':''}${sfx}`;}
    else{bs.style.color=bDesab===3?'var(--dim)':'var(--muted)';bs.textContent=bDesab===3?'Bombas desabilitadas':'Todas desligadas'+sfx;}
  }

  // Abastecimento — entradas grupo 'nivel' do io_config (dinâmico)
  Object.entries(ioCfgEnt)
    .filter(([,v])=>v.grupo==='nivel')
    .sort((a,b)=>parseInt(a[0])-parseInt(b[0]))
    .forEach(([k,cfg])=>{
      const idx=parseInt(k), v=entradas[idx]??null;
      const stateLabel=v===null?'Aguardando':v===0?(cfg.label0||'Inativo'):(cfg.label1||'Ativo');
      const fw=cfg.fault_when;
      const isFault=v!==null&&fw!==null&&fw!==undefined&&v===fw;
      const ledCls=v===null?'off':isFault?'fail':v===1?'on':'off';
      const dRow=document.createElement('div');
      dRow.className=`abast-row${v===1?' on':isFault?' warn':''}`;
      dRow.innerHTML=`<div class="led ${ledCls}"></div>`
        +`<div style="flex:1"><div class="ar-name">${cfg.label}</div>`
        +`<div class="ar-st">${stateLabel}</div></div>`;
      aGrid.appendChild(dRow);
    });

  // Hidrômetro — leitura vem de hidrometro1_m3 (não entradasDigitais)
  const dH=document.createElement('div');
  dH.className='abast-row hy';
  dH.innerHTML=`<div class="led on"></div>`
    +`<div style="flex:1"><div class="ar-name">Hidr&ocirc;metro</div>`
    +`<div class="ar-st">Monitorando</div></div>`
    +`<div class="ar-reading"><div class="ar-rlbl">Leitura atual</div>`
    +`<div class="ar-rval" id="hidroReadVal">--<span class="ar-runit"> L</span></div></div>`;
  aGrid.appendChild(dH);

  const as=document.getElementById('abastSummary');
  if(as){
    const n=Object.entries(ioCfgEnt)
      .filter(([,v])=>v.grupo==='nivel')
      .filter(([k])=>entradas[parseInt(k)]===1).length;
    as.style.color=n>0?'var(--green)':'var(--muted)';
    as.textContent=`${n} ativo${n!==1?'s':''}`;
  }
}

function renderBombasSimples(bombas){
  const g=document.getElementById('bombasRows'); g.innerHTML='';
  let lig=0;
  bombas.forEach((b,i)=>{
    const st=b.status===1?'on':b.status===2?'fail':'off'; if(st==='on')lig++;
    const d=document.createElement('div');
    d.className=`bomba-row${st==='on'?' on':st==='fail'?' fail':''}`;
    d.innerHTML=`<div class="led ${st==='on'?'on':st==='fail'?'fail':'off'}"></div>`
      +`<div style="flex:1"><div class="br-name">${b.nome||'Bomba '+(i+1)}</div>`
      +`<div class="br-st">${st==='on'?'Ligada':st==='fail'?'Falha':'Desligada'}</div></div>`;
    g.appendChild(d);
  });
  const bs=document.getElementById('bombasSummary');
  if(bs){bs.style.color=lig>0?'var(--green)':'var(--muted)';bs.textContent=lig>0?`${lig} ligada${lig!==1?'s':''}`:'Todas desligadas';}
  const ag=document.getElementById('abastRows'); ag.innerHTML='';
  const dP=document.createElement('div'); dP.className='abast-row';
  dP.innerHTML=`<div class="led off"></div><div style="flex:1"><div class="ar-name">Po&ccedil;o Artesiano</div><div class="ar-st" style="color:var(--muted)">Desligado</div></div>`;
  ag.appendChild(dP);
  const dH=document.createElement('div'); dH.className='abast-row hy';
  dH.innerHTML=`<div class="led off"></div><div style="flex:1"><div class="ar-name">Hidr&ocirc;metro Concess.</div><div class="ar-st" style="color:var(--muted)">Monitorando</div></div><div class="ar-reading"><div class="ar-rlbl">Leitura atual</div><div class="ar-rval" id="hidroReadVal">--<span class="ar-runit"> L</span></div></div>`;
  ag.appendChild(dH);
}

// INIT
async function init(){
  const me=await api('me'); if(!me.logged){location.href='login.php';return;}
  if(me.csrf) _csrfToken=me.csrf;
  if(me.admin) window._isAdmin = true;
  if(me.demo){
    const b=document.createElement('div');
    b.style.cssText='display:block;width:100%;background:linear-gradient(90deg,#f59e0b,#d97706);color:#1a1a00;font-size:.78rem;font-weight:700;text-align:center;padding:.35rem 1rem;letter-spacing:.04em;';
    b.textContent='⚠️ Conta de Demonstração — visualização apenas. Algumas funções estão desativadas.';
    const nav=document.querySelector('nav');
    if(nav) nav.parentNode.insertBefore(b,nav); else document.body.prepend(b);
  }
  let [sys, ioCfgRes] = await Promise.all([api('meus_sistemas'), api('io_config_get')]);
  // Primeira chamada pode falhar (Monitron lento, JSON inválido → {}) ou cache admin vazio; tenta de novo uma vez
  const sysVazio = !sys || !Object.keys(sys).length || sys.error || !Array.isArray(sys.sistemas) || sys.sistemas.length === 0;
  if (sysVazio) {
    await new Promise((r) => setTimeout(r, 450));
    sys = await api('meus_sistemas');
  }
  if(ioCfgRes.config) ioConfig=ioCfgRes.config;
  // Mapa codigo → {slug, acoes[]} para controle de UI por perfil
  window._perfilMap = {};
  // Mapa codigo → {slug, nome, features[]} para controle de UI por plano
  window._planoMap = {};
  (sys.sistemas||[]).forEach(s=>{
    window._perfilMap[s.codigo] = {slug: s.perfil_slug || s.papel || 'sindico', acoes: s.acoes || []};
    window._planoMap[s.codigo]  = {slug: s.plano_slug || 'nivel', nome: s.plano_nome || 'Nível', cor: s.plano_cor || '#6b8fad', features: s.plano_features || ['status','nivel','alertas']};
  });
  const sel=document.getElementById('sysSelect'); sel.innerHTML='';
  if(sys.sistemas?.length){
    const up=new URLSearchParams(window.location.search);
    const saved=parseInt(sessionStorage.getItem('aq_last_sistema_mcd')||'0')||null;
    const sp=up.get('sistema')?parseInt(up.get('sistema')):saved;
    const sistemas = sys.sistemas;
    // Sistemas MCX/MDR vão para dashboard_nivel.php
    const MCX_TIPOS = [11, 62];
    const isMcxMdr = s => MCX_TIPOS.includes(s.tiposistemaCodigo) || ['mcx30','mdr'].includes(s.tipo_hardware);
    const sistemasNivel = sistemas.filter(s => isMcxMdr(s));
    const sistemasMain  = sistemas.filter(s => !isMcxMdr(s));

    // Se sistema selecionado via ?sistema= for MCX/MDR, redirecionar diretamente
    if (sp) {
      const sSel = sistemas.find(s => s.codigo === sp);
      if (sSel && isMcxMdr(sSel)) {
        location.replace('dashboard_nivel.php?sistema=' + sp); return;
      }
    }

    // Se só tem sistemas MCX/MDR, redireciona para dashboard_nivel.php
    if (sistemasMain.length === 0 && sistemasNivel.length > 0) {
      location.replace('dashboard_nivel.php' + (sistemasNivel[0] ? '?sistema=' + sistemasNivel[0].codigo : '')); return;
    }

    // Popula dropdown apenas com sistemas não-MCX/MDR
    sistemasMain.forEach(s=>{
      const o=document.createElement('option'); o.value=String(s.codigo);
      const nome = s.alias || s.idtexto;
      o.textContent=nome;
      if(sp&&s.codigo===sp)o.selected=true;
      sel.appendChild(o);
    });
    // Guarda lista para a visão geral
    _ovSistemas = sistemasMain;
    if (!sistemasMain.length) {
      sel.innerHTML='<option>Nenhum sistema encontrado</option>';
      document.getElementById('loadingOverlay').classList.add('fade');
      return;
    }
    // Se há mais de 1 sistema e nenhum foi selecionado via ?sistema=, abre visão geral
    if (sistemasMain.length > 1 && !sp) {
      document.getElementById('btnVisaoGeral').style.display = '';
      showOverview();
    } else {
      if (sistemasMain.length > 1) document.getElementById('btnVisaoGeral').style.display = '';
      await loadDashboard(sp??sistemasMain[0]?.codigo);
    }
  } else {
    sel.innerHTML='<option>Nenhum sistema encontrado</option>';
    document.getElementById('loadingOverlay').classList.add('fade');
  }
}

// Retorna o perfil do usuário no sistema atualmente selecionado
function getPerfilAtual() {
  const codigo = parseInt(document.getElementById('sysSelect')?.value);
  return (window._perfilMap && codigo) ? (window._perfilMap[codigo] || {slug:'sindico', acoes:[]}) : {slug:'sindico', acoes:[]};
}
// Verifica se a ação está permitida no perfil atual
function acaoPermite(acao) {
  const p = getPerfilAtual();
  if (p.acoes.includes('*')) return true; // admin
  return p.acoes.includes(acao);
}
// Compatibilidade: verifica se o slug do perfil está na lista (legado)
function papelPermite(papeis) { return papeis.includes(getPerfilAtual().slug); }

// Retorna o plano do sistema atualmente selecionado
function getPlanoAtual() {
  const codigo = parseInt(document.getElementById('sysSelect')?.value);
  return (window._planoMap && codigo) ? (window._planoMap[codigo] || {slug:'nivel',features:['status','nivel','alertas']}) : {slug:'nivel',features:['status','nivel','alertas']};
}
// Verifica se a feature está disponível no plano atual (admin sempre true)
function planoPermite(feature) {
  if (window._isAdmin) return true;
  const p = getPlanoAtual();
  if (p.features.includes('*')) return true;
  return p.features.includes(feature);
}
// Retorna HTML de card bloqueado por plano para inserir no lugar de uma funcionalidade
function planoBloqueadoHTML(labelFeature) {
  const plano = getPlanoAtual();
  return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.65rem;padding:2.5rem 1rem;background:rgba(0,0,0,.18);border:1px dashed rgba(255,255,255,.1);border-radius:10px;text-align:center">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.25)" stroke-width="1.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
    <div style="font-size:.8rem;font-weight:600;color:rgba(255,255,255,.4)">${labelFeature} indisponível no plano <strong style="color:${plano.cor||'#6b8fad'}">${plano.nome}</strong></div>
    <div style="font-size:.7rem;color:rgba(255,255,255,.2)">Entre em contato com a AquaIOT para fazer upgrade</div>
  </div>`;
}
function recursoBloqueadoHTML(titulo, subtitulo) {
  return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.55rem;padding:1.6rem 1rem;background:rgba(0,0,0,.16);border:1px dashed rgba(255,255,255,.1);border-radius:10px;text-align:center">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
    <div style="font-size:.78rem;font-weight:600;color:rgba(255,255,255,.42)">${titulo}</div>
    <div style="font-size:.68rem;color:rgba(255,255,255,.26);max-width:24rem;line-height:1.35">${subtitulo}</div>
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

let refreshInterval;
let configSistema = null;
let lastStatusData = null;
let ioConfig = null;
let _bgCtrl = null; // AbortController para fase lenta
let _lastFetchTs = 0; // timestamp da última busca bem-sucedida
let _prevHidroHoje = null;   // último valor de hidro_hoje recebido
let _lastHidroChange = 0;    // timestamp da última mudança de hidro_hoje

// Chip de dados desatualizados — atualiza a cada 30s
setInterval(() => {
  const chip = document.getElementById('staleChip');
  if (!chip || !_lastFetchTs) return;
  const mins = Math.floor((Date.now() - _lastFetchTs) / 60000);
  if (mins >= 2) {
    chip.style.display = '';
    chip.textContent = `⏳ ${mins}m atrás`;
  } else {
    chip.style.display = 'none';
  }
}, 30000);

function clearConsumoUI(){
  const el=id=>document.getElementById(id);
  [chartSup,chartInf].forEach(c=>{if(c){c.data.labels=[];c.data.datasets[0].data=[];c.update('none');}});
  ['kpiSup30','kpiSupMedia','kpiInf30','kpiInfMedia','kpiConsumoHoje','kpiConsumoHojeL'].forEach(id=>{if(el(id))el(id).textContent='--';});
  const h=el('hidroReadVal'); if(h) h.innerHTML='--<span class="ar-runit"> L</span>';
  const dm=el('diagHidro'); if(dm) dm.textContent='-- L';
}

// ── VISÃO GERAL (multi-sistema) ────────────────────────────────────────────────
let _ovSistemas = [];        // lista completa de sistemas do usuário
let _ovStatus   = {};        // codigo → {online, nivelSup, nivelInf, update}
let _ovInterval = null;

let _ovCountdown = 60;
let _ovCountTimer = null;

function showOverview() {
  clearInterval(refreshInterval);
  document.getElementById('mainContent').style.display = 'none';
  document.getElementById('loadingOverlay').classList.add('fade');
  document.getElementById('overviewPanel').style.display = '';
  document.getElementById('sysSelect').value = '';
  if (window.AqWhiteLabel) AqWhiteLabel.reset();
  renderOvCards();
  loadOvStatus();
  _startOvRefresh();
}

function hideOverview() {
  document.getElementById('overviewPanel').style.display = 'none';
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
  _ovInterval = null;
}

function _startOvRefresh() {
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
  _ovCountdown = 60;
  _updateOvCountdown();
  _ovCountTimer = setInterval(() => {
    _ovCountdown--;
    _updateOvCountdown();
    if (_ovCountdown <= 0) {
      _ovCountdown = 60;
      loadOvStatus();
    }
  }, 1000);
}

function _updateOvCountdown() {
  const el = document.getElementById('ovCountdown');
  if (el) el.textContent = 'Atualiza em ' + _ovCountdown + 's';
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
      let saidas = [];
      try { saidas = Array.isArray(ss?.saidasDigitais) ? ss.saidasDigitais : JSON.parse(ss?.saidasDigitais ?? '[]'); } catch(e) {}
      _ovStatus[codigo] = {
        online:   !!ss && aqLeituraRecente(d?.data_update),
        nivelSup: ss?.nivelPrcTanqueSuperior ?? null,
        nivelInf: ss?.nivelPrcTanqueInferior ?? null,
        saidas:   saidas,
        update:   d?.data_update ?? null,
      };
    });
    renderOvCards();
    const now = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const el = document.getElementById('ovLastUpdate');
    if (el) el.textContent = 'Atualizado às ' + now;
    _ovCountdown = 60;
    _updateOvCountdown();
  } catch(e) {}
}

function renderOvCards() {
  const el = document.getElementById('ovGrid');
  if (!el || !_ovSistemas.length) return;

  const lvlColor = v => v === null ? 'var(--muted)' : (v < 20 ? '#ff4d4d' : (v < 40 ? '#f59e0b' : '#00d97e'));

  el.innerHTML = _ovSistemas.map(s => {
    const st     = _ovStatus[s.codigo] || {};
    const online  = st.online;
    const dotClr  = online === undefined ? 'var(--muted)' : (online ? '#00d97e' : '#ff4d4d');
    const stLbl   = online === undefined ? '...' : (online ? 'Online' : 'Offline');
    const ns      = st.nivelSup;
    const ni      = st.nivelInf;

    const barHtml = (label, val) => val !== null ? `
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.25rem">
          <span style="font-size:.65rem;color:var(--muted)">${label}</span>
          <span class="ov-pct" style="color:${lvlColor(val)}">${val}%</span>
        </div>
        <div class="ov-bar-wrap"><div class="ov-bar" style="width:${val}%;background:${lvlColor(val)}"></div></div>
      </div>` : '';

    // Bombas
    const saidas = st.saidas || [];
    const bombasHtml = (() => {
      const ativas = saidas.slice(0, 3).map((v, i) => ({ i, v })).filter(b => b.v !== undefined && b.v !== null);
      if (!ativas.length) return '';
      const chips = ativas.map(({ i, v }) => {
        const isOn   = v === 1;
        const isFail = v === 2;
        const clr    = isFail ? '#ff4d4d' : (isOn ? '#00d97e' : 'rgba(255,255,255,.2)');
        const bg     = isFail ? 'rgba(255,77,77,.12)' : (isOn ? 'rgba(0,217,126,.1)' : 'rgba(255,255,255,.04)');
        const lbl    = isFail ? 'Falha' : (isOn ? 'Ligada' : 'Deslig.');
        return `<div style="display:flex;align-items:center;gap:.3rem;flex:1;min-width:0">
          <span style="width:7px;height:7px;border-radius:50%;background:${clr};flex-shrink:0;${isOn?'box-shadow:0 0 5px '+clr+'88':''}"></span>
          <div style="background:${bg};border:1px solid ${clr}44;border-radius:6px;padding:.18rem .4rem;flex:1;min-width:0">
            <div style="font-size:.6rem;color:var(--muted);line-height:1">B${i+1}</div>
            <div style="font-size:.68rem;font-weight:700;color:${clr};line-height:1.3">${lbl}</div>
          </div>
        </div>`;
      }).join('');
      return `<div style="border-top:1px solid rgba(255,255,255,.05);padding-top:.55rem">
        <div style="font-size:.65rem;color:var(--muted);margin-bottom:.35rem">Bombas</div>
        <div style="display:flex;gap:.35rem">${chips}</div>
      </div>`;
    })();

    const nome = s.alias || s.idtexto;
    const nomeDisplay = (s.local ? s.local + ' — ' : '') + nome;

    return `<div class="ov-card" onclick="hideOverview();loadDashboard(${s.codigo})">
      <div>
        <div class="ov-card-name" title="${esc(nomeDisplay)}">${esc(nome)}</div>
        ${s.local ? `<div class="ov-card-local">${esc(s.local)}</div>` : ''}
      </div>
      <div class="ov-status-row">
        <span class="ov-dot" style="background:${dotClr};box-shadow:0 0 6px ${dotClr}66"></span>
        <span style="font-size:.72rem;font-weight:600;color:${dotClr}">${stLbl}</span>
      </div>
      ${barHtml('Reservatório Superior', ns)}
      ${barHtml('Reservatório Inferior', ni)}
      ${ns === null && ni === null && online ? '<div style="font-size:.68rem;color:var(--muted)">Aguardando leitura...</div>' : ''}
      ${bombasHtml}
    </div>`;
  }).join('');
}

async function loadDashboard(codigo, silent=false){
  if(!codigo)return;
  sessionStorage.setItem('aq_last_sistema_mcd', String(codigo));
  clearInterval(refreshInterval);
  // White label do parceiro vinculado a este equipamento
  if (!silent && window.AqWhiteLabel) {
    AqWhiteLabel.applyForSistema(codigo).then((b) => {
      const _selOpt2 = document.getElementById('sysSelect');
      const _opt2 = _selOpt2 && _selOpt2.querySelector(`option[value="${codigo}"]`);
      if (_opt2) {
        const brand = (b && b.nome_produto) ? b.nome_produto : 'AquaIOT';
        document.title = brand + ' — ' + _opt2.textContent;
      }
    });
  }
  // Atualiza título da aba com alias/nome do sistema selecionado
  const _selOpt = document.getElementById('sysSelect');
  if (_selOpt) {
    _selOpt.value = String(codigo);
    const _opt = _selOpt.querySelector(`option[value="${codigo}"]`);
    if (_opt) document.title = 'AquaIOT — ' + _opt.textContent;
  }
  // Atualiza link do Histórico com o sistema atual
  const lh = document.getElementById('linkHistorico');
  if (lh) lh.href = `historico.php?sistema=${codigo}`;
  const mlh = document.getElementById('mobLinkHistorico');
  if (mlh) mlh.href = `historico.php?sistema=${codigo}`;
  const lr = document.getElementById('linkRelatorio');
  if (lr) lr.href = `relatorio.php?codigo=${codigo}`;
  const mlr = document.getElementById('mobLinkRelatorio');
  if (mlr) mlr.href = `relatorio.php?codigo=${codigo}`;
  // Exibe badge do plano no nav
  const planoAtual = (window._planoMap || {})[codigo];
  const planoBadgeEl = document.getElementById('planoBadgeNav');
  if (planoBadgeEl && planoAtual) {
    planoBadgeEl.textContent = planoAtual.nome;
    planoBadgeEl.style.color = planoAtual.cor || '#6b8fad';
    planoBadgeEl.style.borderColor = (planoAtual.cor || '#6b8fad') + '55';
    planoBadgeEl.style.display = '';
  }
  const canAlertas = acaoPermiteCodigo(codigo, 'alertas_get') && planoPermiteCodigo(codigo, 'alertas');
  if (canAlertas) {
    api('alertas_get', `&sistema=${codigo}`, 5000).then(t => {
      if (t.ok) _alertThresholds = { nivel_sup_warn: t.nivel_sup_warn, nivel_sup_crit: t.nivel_sup_crit, nivel_inf_warn: t.nivel_inf_warn, nivel_inf_crit: t.nivel_inf_crit };
    }).catch(() => {});
  }
  // Reseta estado de alertas ao trocar de sistema para não suprimir alertas válidos
  if (!silent) {
    Object.keys(_alertState).forEach(k => delete _alertState[k]);
    _infAbastTrack = { ref: null, refTs: null, alerted: false };
  }
  if(!silent){
    clearConsumoUI();
    configSistema=null; lastStatusData=null;
    document.getElementById('mainContent').style.display='none';
    const lo=document.getElementById('loadingOverlay');
    lo.classList.remove('fade'); lo.style.opacity='1'; lo.style.pointerEvents='auto';
  }
  const canStatus = acaoPermiteCodigo(codigo, 'status') && planoPermiteCodigo(codigo, 'status');
  const canDashboard = acaoPermiteCodigo(codigo, 'dashboard') && planoPermiteCodigo(codigo, 'status');
  const canEventos = acaoPermiteCodigo(codigo, 'eventos') && planoPermiteCodigo(codigo, 'eventos');
  const mc = document.getElementById('mainContent');
  if (mc) {
    let g = document.getElementById('dashPermGate');
    if (!g) { g = document.createElement('div'); g.id = 'dashPermGate'; mc.insertBefore(g, mc.firstChild); }
    if (!canStatus && !window._isAdmin) {
      g.innerHTML = recursoBloqueadoHTML('Monitoramento em tempo real', 'O seu perfil ou o plano do condomínio não inclui a leitura de status. Contacte o administrador ou a AquaIOT.');
      g.style.display = 'block';
    } else { g.innerHTML = ''; g.style.display = 'none'; }
  }
  try{
    const [sRes,dRes,eRes]=await Promise.all([
      canStatus ? api('status',`&codigo=${codigo}`) : Promise.resolve(null),
      canDashboard ? api('dashboard',`&codigo=${codigo}`) : Promise.resolve({ _noPerm: true }),
      canEventos ? api('eventos',`&codigo=${codigo}`) : Promise.resolve({ _noPerm: true }),
    ]);
    lastStatusData = sRes;
    if (sRes?.status_sistema) {
      _lastFetchTs = Date.now();
      const chip = document.getElementById('staleChip');
      if (chip) chip.style.display = 'none';
    }
    try{ if (sRes) renderStatus(sRes); }catch(e){console.error('renderStatus',e);}
    try{ renderDashboard(canDashboard ? dRes : { _noPerm: true }); }catch(e){console.error('renderDashboard',e);}
    try{ renderEventos(canEventos ? eRes : { _noPerm: true }); }catch(e){console.error('renderEventos',e);}
  }catch(e){console.error(e);}
  if(!silent){
    document.getElementById('mainContent').style.display='grid';
    document.body.classList.add('dash-loaded');
    const lo=document.getElementById('loadingOverlay');
    lo.style.opacity='0'; lo.style.pointerEvents='none'; lo.classList.add('fade');
  }
  refreshInterval=setInterval(()=>loadDashboard(codigo,true),30000);
  // Background: config + consumos (não bloqueiam o dashboard)
  if(_bgCtrl) _bgCtrl.abort();
  _bgCtrl = new AbortController();
  const bgSig = _bgCtrl.signal;
  const canCfg = acaoPermiteCodigo(codigo, 'sistema_config') && planoPermiteCodigo(codigo, 'configuracao');
  const canVol = acaoPermiteCodigo(codigo, 'consumo') && planoPermiteCodigo(codigo, 'consumo');
  const canAut = acaoPermiteCodigo(codigo, 'autonomia_get') && planoPermiteCodigo(codigo, 'autonomia');
  const cardAut = document.getElementById('cardAutonomia');
  if (cardAut) cardAut.style.display = canAut ? '' : 'none';
  Promise.all([
    canCfg ? api('sistema_config',`&codigo=${codigo}`,8000,bgSig) : Promise.resolve(null),
    canVol ? api('consumo_volume',`&codigo=${codigo}&tipo=sup`,14000,bgSig) : Promise.resolve({ _noPerm: true }),
    canVol ? api('consumo_volume',`&codigo=${codigo}&tipo=inf`,14000,bgSig) : Promise.resolve({ _noPerm: true }),
    canAut ? api('autonomia_get',`&codigo=${codigo}`,10000,bgSig) : Promise.resolve({ ok: false }),
  ]).then(([cfgRes,cSup,cInf,autRes])=>{
    if(bgSig.aborted) return;
    const cfg = cfgRes.config_sistema ?? null;
    if(cfg){
      // Normaliza formato: aninhado {configuracao:{...}} ou plano {habilitaBomba1:...}
      if(!cfg.configuracao){const {calibracao:_cal,...rest}=cfg;configSistema={configuracao:rest,calibracao:_cal??null};}
      else{configSistema=cfg;}
      if(lastStatusData) renderStatus(lastStatusData);
    }
    renderConsumo(cSup,cInf);
    renderAutonomia(autRes);
  });
}

function renderAutonomia(d) {
  const card = document.getElementById('cardAutonomia');
  if (!card) return;
  const temDados = d && d.ok && (d.capacidade_m3_sup !== null || d.capacidade_m3_inf !== null);
  if (!temDados) { card.style.display = 'none'; return; }
  card.style.display = '';

  // Thresholds configurados por sistema (usados tanto no card quanto no toast)
  const limCrit  = d.autonomia_critico_h ?? 6;
  const limAviso = d.autonomia_aviso_h   ?? 12;

  const fmtH = h => {
    if (h === null) return { txt: '—', sub: 'sem dados', cor: 'var(--muted)' };
    const fmt = h >= 48 ? Math.round(h/24)+'d'
              : h >= 24 ? Math.round(h/24)+'d '+Math.round(h%24)+'h'
              : Math.round(h)+'h';
    if (h > limAviso) return { txt: fmt, sub: Math.round(h)+'h · suficiente', cor: '#00d97e' };
    if (h > limCrit)  return { txt: fmt, sub: 'atenção — verificar reabastecimento', cor: '#f5a623' };
    return { txt: fmt, sub: 'crítico — reabastecer', cor: '#f0445a' };
  };

  // Autonomia total: soma dos volumes / consumo diário conjunto
  // vol_total_m3 = (nivel_sup_pct/100 * cap_sup) + (nivel_inf_pct/100 * cap_inf)
  // consumo_diario = consumo_medio_m3_mes / 30
  let autonomiaTotal = null;
  const capSup = d.capacidade_m3_sup;
  const capInf = d.capacidade_m3_inf;
  const nSup   = d.nivel_sup_pct;
  const nInf   = d.nivel_inf_pct;
  const consumoDiario = d.consumo_medio_m3_mes > 0 ? d.consumo_medio_m3_mes / 30 : 0;
  if (consumoDiario > 0) {
    let volTotal = 0, temCap = false;
    if (capSup !== null && nSup !== null) { volTotal += (nSup / 100) * capSup; temCap = true; }
    if (capInf !== null && nInf !== null) { volTotal += (nInf / 100) * capInf; temCap = true; }
    if (temCap) autonomiaTotal = (volTotal / consumoDiario) * 24; // em horas
  }

  const total = fmtH(autonomiaTotal);
  const sup   = fmtH(d.autonomia_h_sup);
  const inf   = fmtH(d.autonomia_h_inf);

  const tv  = document.getElementById('autonomiaTotalVal');
  const ts  = document.getElementById('autonomiaTotalSub');
  const sv  = document.getElementById('autonomiaSupVal');
  const ss  = document.getElementById('autonomiaSupSub');
  const iv  = document.getElementById('autonomiaInfVal');
  const is  = document.getElementById('autonomiaInfSub');
  const badge = document.getElementById('autonomiaBadge');
  const info  = document.getElementById('autonomiaConsumoInfo');

  if (tv) { tv.textContent = total.txt; tv.style.color = total.cor; }
  if (ts)   ts.textContent = total.sub;
  if (sv) { sv.textContent = sup.txt; sv.style.color = sup.cor; }
  if (ss)   ss.textContent = sup.sub;
  if (iv) { iv.textContent = inf.txt; iv.style.color = inf.cor; }
  if (is)   is.textContent = inf.sub;

  if (badge) {
    if (autonomiaTotal !== null) {
      const fc = fmtH(autonomiaTotal);
      badge.textContent = fc.txt; badge.style.color = fc.cor;
    } else {
      badge.textContent = 'sem consumo'; badge.style.color = 'var(--muted)';
    }
  }

  // Quando não há consumo: mostrar volume disponível no lugar da autonomia
  if (d.sem_consumo) {
    const volT = (d.vol_atual_m3_sup ?? 0) + (d.vol_atual_m3_inf ?? 0);
    if (tv) { tv.textContent = volT.toFixed(1)+' m³'; tv.style.color = 'var(--cyan)'; }
    if (ts)   ts.textContent = 'volume disponível · sem histórico de consumo';
  }

  // Alerta toast (opção 3): usa thresholds configurados por sistema
  if (autonomiaTotal !== null && typeof showToast === 'function') {
    if (autonomiaTotal < limCrit)       showToast('Autonomia Hídrica Crítica', `Menos de ${limCrit}h de água disponível (${total.txt})`, 'crit', 12000);
    else if (autonomiaTotal < limAviso) showToast('Autonomia Baixa', `Menos de ${limAviso}h de autonomia total (${total.txt})`, 'warn', 8000);
  }

  if (info) {
    const partes = [];
    if (d.consumo_fonte === 'hidrometro')    partes.push(`Consumo médio: ${d.consumo_medio_m3_mes.toFixed(1)} m³/mês`);
    else if (d.consumo_fonte === 'estimado') partes.push(`Consumo estimado: ${d.consumo_diario_m3} m³/dia`);
    else                                     partes.push('Sem dados de consumo');
    if (d.vol_atual_m3_sup !== null) partes.push(`Vol. sup: ${d.vol_atual_m3_sup} m³`);
    if (d.vol_atual_m3_inf !== null) partes.push(`Vol. inf: ${d.vol_atual_m3_inf} m³`);
    info.textContent = partes.join(' · ');
  }
}

function renderStatus(data){
  const s=data?.status_sistema; if(!s)return;

  const nSup=parseInt(s.nivelPrcTanqueSuperior??s.nivelPrc??0);
  const nInf=parseInt(s.nivelPrcTanqueInferior??s.nivelPrcInf??0);
  const vSup=s.volumeNivelTanqueSuperior??null;
  const vInf=s.volumeNivelTanqueInferior??null;
  const h1=parseFloat(s.hidrometro1??s.hidrometro??0);
  const h2=parseFloat(s.hidrometro2??0);
  const hFinal=h1>0?h1.toFixed(2):h2>0?h2.toFixed(2):'--';
  const ea1=s.EntradaAnalogica1??s.entradaAnalogica1??null;
  const ea2=s.EntradaAnalogica2??s.entradaAnalogica2??null;
  const vazao=s.vazaoLitroDiaH1??s.vazao??null;
  // Online só com leitura recente: a Monitron devolve os últimos valores mesmo com o equipamento offline.
  const online=!!(s.ip_local&&s.ip_local!=='0.0.0.0') && aqLeituraRecente(data.data_update);

  // NAV
  const utEl=document.getElementById('updateTime');if(utEl)utEl.textContent=data.data_update??'--';
  const nb=document.getElementById('onlinePill'); if(nb){nb.style.display='inline-flex';nb.className='pill '+(online?'':'off');}
  const otEl=document.getElementById('onlineText');if(otEl)otEl.textContent=online?'Online':'Offline';

  // WAN pill — busca status da internet do MikroTik vinculado (fire-and-forget)
  const _wanCodigo = document.getElementById('sysSelect')?.value;
  const _wanOk = _wanCodigo && acaoPermiteCodigo(parseInt(_wanCodigo, 10), 'status') && planoPermiteCodigo(parseInt(_wanCodigo, 10), 'status');
  if (_wanOk) api('rede_wan',`&codigo=${_wanCodigo}`).then(wan => {
    const pill = document.getElementById('wanPill');
    const txt  = document.getElementById('wanText');
    if (!pill || !txt) return;
    if (!wan || wan.sem_dispositivo) {
      pill.style.display = 'none';
      const qEl = document.getElementById('sysQuedasInternet');
      if (qEl) { qEl.textContent = 'N/A'; qEl.style.color = 'var(--txt3)'; }
      return;
    }
    pill.style.display = 'inline-flex';
    if (wan.sem_dados) {
      txt.textContent = 'Sem dados';
      pill.style.color = 'var(--txt3)';
      return;
    }
    const isUp = wan.wan_status === 1;
    const lat  = wan.latencia_ms != null ? ' · ' + wan.latencia_ms.toFixed(0) + 'ms' : '';
    txt.textContent = (isUp ? 'OK' : 'Offline') + lat;
    pill.style.color      = isUp ? 'var(--green)' : 'var(--red)';
    pill.style.borderColor = isUp ? 'rgba(0,230,118,.25)' : 'rgba(255,68,68,.25)';
    pill.style.background  = isUp ? 'rgba(0,230,118,.06)' : 'rgba(255,68,68,.06)';
    pill.title = `Internet no local · Atualizado: ${wan.coletado_em ?? '—'}`;
    // Quedas hoje
    const qEl = document.getElementById('sysQuedasInternet');
    if (qEl) {
      const q = wan.quedas_hoje ?? 0;
      qEl.textContent = q + (q === 1 ? ' queda' : ' quedas');
      qEl.style.color = q === 0 ? 'var(--green)' : q <= 2 ? 'var(--yellow)' : 'var(--red)';
    }
    // Alerta visual + browserNotify quando WAN fica offline (uma vez por sessão)
    if (!isUp && !_alertState['wan_offline']) {
      _alertState['wan_offline'] = true;
      showToast('Internet Offline', 'Sem conexão WAN no local do equipamento.', 'warn', 8000);
      browserNotify('AquaIOT — Internet Offline', 'Sem conexão WAN no local do equipamento.');
    } else if (isUp) { delete _alertState['wan_offline']; }
  }).catch(() => {});

  // Reservat�rios
  setReservoir('sup',nSup); setReservoir('inf',nInf);
  // Sincronizar col-dir reservatórios
  function setRC(prefix, n, max, min, crit, vol, ea){
    const c=lvlClass(n),col=c==='ok'?(prefix==='sup'?'var(--cyan)':'var(--blue)'):c==='warn'?'var(--yellow)':'var(--red)';
    const cap=prefix==='sup'?'Sup':'Inf';
    const lvEl=document.getElementById(prefix+'Lv');if(lvEl){lvEl.textContent=n+'%';lvEl.style.color=col;}
    const bEl=document.getElementById(prefix+'Badge');
    const[bc,bl]=badgeInfo(n);if(bEl){bEl.className='sbadge '+bc.replace('badge-','b-');bEl.textContent=bl;}
    const ids={Max:prefix+'Max',Min:prefix+'Min',Crit:prefix+'Crit',Vol:prefix+'Vol',EA:prefix+'EA'};
    if(document.getElementById(ids.Max))document.getElementById(ids.Max).textContent=max?max+'%':'--';
    if(document.getElementById(ids.Min))document.getElementById(ids.Min).textContent=min?min+'%':'--';
    if(document.getElementById(ids.Crit))document.getElementById(ids.Crit).textContent=crit?crit+'%':'--';
    if(document.getElementById(ids.Vol))document.getElementById(ids.Vol).textContent=vol!==null?vol+' L':'--';
    if(document.getElementById(ids.EA))document.getElementById(ids.EA).textContent=ea!=null?parseFloat(ea).toFixed(2)+' V':'--';
    // Tanque SVG — viewBox 300x480, água y=60..420, height=360
    const pct=Math.max(0,Math.min(100,n));
    const wH=Math.round((pct/100)*360), wY=420-wH;
    const tF  =document.getElementById(`tank${cap}Fill`);
    const tWG =document.getElementById(`tank${cap}WaveG`);
    const tP  =document.getElementById(`tank${cap}Pct`);
    const tGA =document.getElementById(`tank${cap}GradA`);
    const tGB =document.getElementById(`tank${cap}GradB`);
    const tGlw=document.getElementById(`tank${cap}Glow`);
    if(tF){tF.style.y=wY+'px';tF.style.height=wH+'px';}
    if(tWG)tWG.style.transform='translateY('+wY+'px)';
    if(tP){tP.textContent=pct+'%';tP.setAttribute('y',Math.min(410,Math.max(120,wY+Math.max(Math.round(wH/2),50)+20)));}
    // Cor por nível
    let wA,wB,gC;
    if(pct<20){wA='#ff4444';wB='#cc0000';gC='rgba(255,60,60,.15)';}
    else if(pct<50){wA='#ffcc44';wB='#cc7700';gC='rgba(255,180,0,.12)';}
    else{wA=prefix==='sup'?'#44ccff':'#60a0ff';wB=prefix==='sup'?'#00b4ff':'#1a55c8';gC=prefix==='sup'?'rgba(0,180,255,.12)':'rgba(36,115,217,.12)';}
    if(tGA)tGA.setAttribute('stop-color',wA);
    if(tGB)tGB.setAttribute('stop-color',wB);
    if(tGlw)tGlw.setAttribute('fill',gC);
  }
  const cfgSup2=configSistema?.configuracao?.reservatorioSuperior??{};
  const cfgInf2=configSistema?.configuracao?.reservatorioInferior??{};
  setRC('sup',nSup,cfgSup2.nivelMaximo,cfgSup2.nivelMinimo,cfgSup2.nivelAlarme,vSup,ea1);
  setRC('inf',nInf,cfgInf2.nivelMaximo,cfgInf2.nivelMinimo,cfgInf2.nivelAlarme,vInf,ea2);
  // Atualizar diagrama SVG
  let dSaidas=[];
  try{dSaidas=Array.isArray(s.saidasDigitais)?s.saidasDigitais:JSON.parse(s.saidasDigitais??'[]');}catch(e){}
  updateDiagrama(dSaidas,nSup,nInf,h1);

  // Parse entradasDigitais
  let entradas=[];
  try{entradas=Array.isArray(s.entradasDigitais)?s.entradasDigitais:JSON.parse(s.entradasDigitais??'[]');}catch(e){}

  // Card Estado do Painel (grupo='sistema')
  renderQuadroCard(entradas);

  // Sistema card
  const ipEl=document.getElementById('sysIp'); if(ipEl)ipEl.textContent=(online?s.ip_local:'--');
  const updEl=document.getElementById('sysUpdate'); if(updEl)updEl.textContent=data.data_update??'--';
  // sysQuedasInternet is populated via rede_wan callback above
  const sobEl=document.getElementById('sysOnlineBadge');
  if(sobEl){sobEl.style.color=online?'var(--green)':'var(--red)';sobEl.textContent=online?'Online':'Offline';}

  // Equipamentos
  const cfg = configSistema?.configuracao ?? {};
  const ioCfgS = ioConfig?.saidas ?? {};
  const getSaidaNome = (i, def) => { const s = Array.isArray(ioCfgS) ? ioCfgS[i] : ioCfgS[String(i)]; return s?.label || def; };
  const nomes = [getSaidaNome(0,'Bomba 1'), getSaidaNome(1,'Bomba 2'), getSaidaNome(2,'Bomba 3')];
  const tempos=[s.tempoBomba1,s.tempoBomba2,s.tempoBomba3].map(t=>parseFloat(t??0));
  // habilitaBomba1/2/3 do config — "N" = desabilitada; sem config assume todas habilitadas
  const habilitadas = configSistema ? [
    cfg.habilitaBomba1 !== 'N',
    cfg.habilitaBomba2 !== 'N',
    cfg.habilitaBomba3 !== 'N',
  ] : [true, true, true];
  let saidas=[];
  try{saidas=Array.isArray(s.saidasDigitais)?s.saidasDigitais:JSON.parse(s.saidasDigitais??'[]');}catch(e){}

  if(saidas.length>0){
    const calibSup = configSistema?.calibracao?.reservatorioSuperior ?? {};
    const calibInf = configSistema?.calibracao?.reservatorioInferior ?? {};
    const eaMaxSup = calibSup.ValorEntradaAnalogica != null ? parseFloat(calibSup.ValorEntradaAnalogica) : null;
    const eaMaxInf = calibInf.ValorEntradaAnalogica != null ? parseFloat(calibInf.ValorEntradaAnalogica) : null;
    const parseEa = (v) => {
      if (v === null || v === undefined || v === '') return null;
      const n = parseFloat(v);
      return Number.isFinite(n) ? n : null;
    };
    const nmSup = cfgSup2.nivelMaximo != null && cfgSup2.nivelMaximo !== '' ? parseFloat(cfgSup2.nivelMaximo) : null;
    const nmInf = cfgInf2.nivelMaximo != null && cfgInf2.nivelMaximo !== '' ? parseFloat(cfgInf2.nivelMaximo) : null;
    checkAlerts(nSup, nInf, saidas, entradas, parseEa(ea1), parseEa(ea2), eaMaxSup, eaMaxInf,
      Number.isFinite(nmSup) ? nmSup : null, Number.isFinite(nmInf) ? nmInf : null);
    checkAbastecimento(nInf, saidas);
    renderEquipamentos(saidas,nomes,tempos,habilitadas,entradas);
    setTimeout(()=>{
      const hEl=document.getElementById('hidroReadVal');
      if(hEl)hEl.innerHTML=hFinal+'<span class="hidro-read-unit"> L</span>';
      const htEl=document.getElementById('hidroReadTime');
      if(htEl&&data.data_update)htEl.textContent='Atualizado: '+(data.data_update||'').substring(0,5);
    },80);
  } else if(Array.isArray(s.bombas)){
    renderBombasSimples(s.bombas);
    setTimeout(()=>{const hEl=document.getElementById('hidroReadVal');if(hEl)hEl.innerHTML=hFinal+'<span class="hidro-read-unit"> L</span>';},80);
  } else {
    document.getElementById('bombasRows').innerHTML='<div style="color:var(--dim);font-size:.78rem">Dados indispon\u00edveis</div>';
    document.getElementById('abastRows').innerHTML='<div style="color:var(--dim);font-size:.78rem">Dados indispon\u00edveis</div>';
  }
}

function renderDashboard(data){
  const alEl=document.getElementById('alarmBanner');
  const sysAlEl=document.getElementById('sysAlarm');
  if (data?._noPerm) {
    if (alEl) alEl.classList.add('hidden');
    if (sysAlEl) { sysAlEl.textContent = '—'; sysAlEl.className = 'sf-val'; sysAlEl.style.color = 'var(--muted)'; }
    return;
  }
  const al=(data?.alarme??[]).filter(a=>a&&a!=='Sem alarme');
  if(al.length){
    alEl.classList.remove('hidden');
    document.getElementById('alarmText').textContent=al.join(' \u00b7 ');
    if(sysAlEl){sysAlEl.textContent=al[0];sysAlEl.className='sf-val red';}
  } else {
    alEl.classList.add('hidden');
    if(sysAlEl){sysAlEl.textContent='Sem alarme';sysAlEl.className='sf-val green';}
  }
}

function renderConsumo(cSup, cInf){
  if (cSup?._noPerm || cInf?._noPerm) {
    const charts = document.getElementById('chartsWrap') || document.querySelector('.charts-section');
    if (charts) charts.innerHTML = recursoBloqueadoHTML('Gráficos de consumo', 'Função não incluída no seu perfil de acesso ou no plano do condomínio.');
    return;
  }
  // Plan lock: se qualquer resposta vier com upgrade:true, mostra lock em vez dos gráficos
  if (cSup?.upgrade || cInf?.upgrade) {
    const charts = document.getElementById('chartsWrap') || document.querySelector('.charts-section');
    if (charts) charts.innerHTML = planoBloqueadoHTML('Gráficos de consumo');
    return;
  }
  const fmt = v => parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})+' m³';
  const el  = id => document.getElementById(id);

  const applyChart = (cRes, chart, prefix) => {
    const consumos = cRes?.consumos ?? [];
    if (!consumos.length) return;
    updateChart(chart, consumos);
    const total = consumos.reduce((s,c) => s + parseFloat(c.valor||0), 0);
    const media = total / consumos.length;
    if(el(`kpi${prefix}30`))    el(`kpi${prefix}30`).textContent   = fmt(total);
    if(el(`kpi${prefix}Media`)) el(`kpi${prefix}Media`).textContent = 'Média '+fmt(media)+'/dia';
  };

  applyChart(cSup, chartSup, 'Sup');
  applyChart(cInf, chartInf, 'Inf');

  // Consumo hoje via hidrômetro (retornado apenas pelo tipo=sup; valor em Litros)
  if (cSup?.hidro_hoje != null) {
    const litros = parseFloat(cSup.hidro_hoje);
    const valL  = litros.toLocaleString('pt-BR', {maximumFractionDigits:0}) + ' L';
    const valM3 = (litros / 1000).toLocaleString('pt-BR', {minimumFractionDigits:3, maximumFractionDigits:3}) + ' m³';
    if (el('kpiConsumoHoje'))  el('kpiConsumoHoje').textContent  = valM3;
    if (el('kpiConsumoHojeL')) el('kpiConsumoHojeL').textContent = valL;
    const mEl = document.getElementById('diagHidro');
    if (mEl) mEl.textContent = valL;
    // Rastrear mudança de valor
    if (cSup.hidro_hoje !== _prevHidroHoje) {
      _prevHidroHoje = cSup.hidro_hoje;
      _lastHidroChange = Date.now();
    }
  } else {
    if (el('kpiConsumoHojeL')) el('kpiConsumoHojeL').textContent = '--';
    const mEl = document.getElementById('diagHidro');
    if (mEl) mEl.textContent = '-- L';
  }
}

function renderEventos(data){
  const list=document.getElementById('evList');
  if (data?._noPerm) {
    if (list) list.innerHTML = recursoBloqueadoHTML('Eventos recentes', 'Sem permissão no perfil ou no plano para listar eventos.');
    const evBadgeEl = document.getElementById('evBadge'); if (evBadgeEl) evBadgeEl.textContent = '—';
    return;
  }
  if (data?.upgrade) {
    if (list) list.innerHTML = planoBloqueadoHTML('Eventos');
    return;
  }
  const evs=data?.eventos??data?.data??[];
  const evBadgeEl=document.getElementById('evBadge');if(evBadgeEl)evBadgeEl.textContent=evs.length+' evento'+(evs.length!==1?'s':'');
  if(!evs.length){list.innerHTML='<div style="color:var(--dim);font-size:.72rem;padding:.3rem 0">Nenhum evento recente.</div>';return;}
  const iMap={
    'Falha':'&#x1F6A8;',
    'Cr\u00edtico':'&#x1F534;',
    'N\u00edvel alto':'&#x1F4A7;',
    'N\u00edvel':'&#x1F4A7;',
    'Bomba':'&#x2699;',
    'PERSONALIZADA':'&#x1F4CB;',
    'Ligou':'&#x26A1;',
    'Desligou':'&#x23F9;'
  };
  list.innerHTML=evs.slice(0,20).map(ev=>{
    const nome=ev.nome??ev.descricao??ev.texto??ev.evento??'--';
    const key=Object.keys(iMap).find(k=>nome.includes(k))||'';
    const icon=iMap[key]||'&#x1F4CB;';
    const tag=ev.status==='A'?'<span class="ev-tag ev-act">ATIVO</span>':'<span class="ev-tag ev-ok">OK</span>';
    const dt=ev.data_inicio_evento??ev.data_servidor??ev.datahora??'';
    const tm=dt?dt.substring(0,16).replace('T',' '):'';
    return `<div class="ev-item"><span class="ev-ico">${icon}</span><span class="ev-txt">${nome}${tag}</span><span class="ev-tm">${tm}</span></div>`;
  }).join('');
}

async function doLogout(){await fetch('api/?action=logout');location.href='login.php';}

// Força ocultação da mob-nav em portrait via JS (media query inconsistente em alguns browsers)
function _updateOrientationClass() {
  const isPortrait = window.innerHeight > window.innerWidth;
  document.body.classList.toggle('portrait-mode', isPortrait);
}
window.addEventListener('resize', _updateOrientationClass);
window.addEventListener('orientationchange', _updateOrientationClass);
_updateOrientationClass();

function mobToggle(id) {
  // Dispensar overlay de rotação ao interagir com o nav
  const overlay = document.getElementById('rotateOverlay');
  if (overlay) overlay.style.display = 'none';

  const el = document.getElementById(id);
  if (!el) return;
  const willShow = !el.classList.contains('mob-visible');
  el.classList.toggle('mob-visible', willShow);
  if (willShow) setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 80);
  document.querySelectorAll(`.mob-btn[data-target="${id}"]`).forEach(b =>
    b.classList.toggle('active', willShow)
  );
}

init();

</script>

<!-- ══ PWA + Web Push ════════════════════════════════════════════════════ -->
<script>
// ── Converte base64url para Uint8Array (necessário para VAPID subscribe) ──────
function urlBase64ToUint8Array(b64) {
  const pad = '='.repeat((4 - b64.length % 4) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

// ── Estado do botão 🔔 ────────────────────────────────────────────────────────
function atualizarBtnPush(inscrito) {
  const btn = document.getElementById('btnPush');
  if (!btn) return;
  if (inscrito) {
    btn.textContent   = '🔔';
    btn.title         = 'Alertas ativos — clique para desativar';
    btn.style.color   = 'var(--cyan)';
    btn.style.borderColor = 'rgba(0,207,255,.4)';
  } else {
    btn.textContent   = '🔕';
    btn.title         = 'Ativar alertas no celular';
    btn.style.color   = 'var(--muted)';
    btn.style.borderColor = 'rgba(0,207,255,.15)';
  }
}

// ── Captura beforeinstallprompt o mais cedo possível (antes de qualquer await) ─
// O Chrome dispara esse evento muito antes do SW estar pronto — precisa ser
// capturado no topo, fora de qualquer função async, para não perder o evento.
window.addEventListener('beforeinstallprompt', e => {
  e.preventDefault();
  window._installPrompt = e;
  mostrarBannerInstalar();
});

// ── Inicializa Service Worker e verifica estado atual da subscription ─────────
let _swReg = null;

async function initPWA() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;

  try {
    _swReg = await navigator.serviceWorker.register('/aquaiot-v2/sw.js', { scope: '/aquaiot-v2/' });

    // Aguarda o SW ficar ativo antes de verificar subscription
    await navigator.serviceWorker.ready;

    // Verifica se já há subscription ativa
    const sub = await _swReg.pushManager.getSubscription();
    atualizarBtnPush(!!sub);

    // Se o evento já foi capturado antes do SW estar pronto, mostra o banner agora
    if (window._installPrompt && !document.getElementById('installBanner')) {
      mostrarBannerInstalar();
    }
  } catch (e) {
    console.warn('PWA init:', e);
  }
}

// ── Toggle: inscreve ou cancela push ─────────────────────────────────────────
async function togglePush() {
  if (!_swReg) {
    toast('Notificações não suportadas neste navegador.', 'error');
    return;
  }

  const sub = await _swReg.pushManager.getSubscription();

  if (sub) {
    // Já inscrito → cancela
    await sub.unsubscribe();
    await post('push_unsubscribe', { endpoint: sub.endpoint });
    atualizarBtnPush(false);
    toast('Alertas desativados.', 'success');
    return;
  }

  // Pede permissão
  const perm = await Notification.requestPermission();
  if (perm !== 'granted') {
    toast('Permissão de notificação negada.', 'error');
    return;
  }

  try {
    const novaSub = await _swReg.pushManager.subscribe({
      userVisibleOnly:      true,
      applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
    });

    await post('push_subscribe', {
      subscription:   novaSub.toJSON(),
      sistema_codigo: +document.getElementById('sysSelect')?.value || null,
    });

    atualizarBtnPush(true);
    toast('🔔 Alertas ativados! Push com app/PWA fechado: WAN, níveis e demais alertas do sistema selecionado.', 'success');

    // Envia notificação de teste para confirmar
    setTimeout(async () => {
      const r = await post('push_test', {});
      if (!r.ok) console.warn('push_test:', r.error);
    }, 1500);

  } catch (e) {
    console.error('Push subscribe error:', e);
    const msg = e.message?.includes('Registration failed')
      ? 'Falha no registro push. Tente recarregar a página.'
      : 'Erro ao ativar alertas: ' + e.message;
    toast(msg, 'error');
  }
}

// ── Banner "Adicionar à tela inicial" ─────────────────────────────────────────
function mostrarBannerInstalar() {
  if (sessionStorage.getItem('aq_banner_skip')) return;
  if (window.matchMedia('(display-mode: standalone)').matches) return; // já instalado

  const banner = document.createElement('div');
  banner.id = 'installBanner';
  banner.style.cssText = 'position:fixed;bottom:1rem;left:50%;transform:translateX(-50%);z-index:900;background:var(--bg2);border:1px solid rgba(0,207,255,.3);border-radius:12px;padding:.75rem 1.1rem;display:flex;align-items:center;gap:.75rem;box-shadow:0 4px 20px rgba(0,0,0,.5);max-width:340px;width:calc(100% - 2rem)';
  banner.innerHTML = `
    <div style="font-size:1.5rem">📲</div>
    <div style="flex:1">
      <div style="font-weight:700;font-size:.82rem;color:var(--txt)">Instalar AquaIOT</div>
      <div style="font-size:.72rem;color:var(--muted)">Adicione à tela inicial para acesso rápido</div>
    </div>
    <button onclick="instalarApp()" style="background:var(--cyan);color:#050b16;border:none;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;font-weight:700;cursor:pointer">Instalar</button>
    <button onclick="fecharBannerInstalar()" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1rem;padding:.2rem">×</button>`;
  document.body.appendChild(banner);
}

async function instalarApp() {
  if (!window._installPrompt) return;
  window._installPrompt.prompt();
  const { outcome } = await window._installPrompt.userChoice;
  if (outcome === 'accepted') fecharBannerInstalar();
}

function fecharBannerInstalar() {
  document.getElementById('installBanner')?.remove();
  sessionStorage.setItem('aq_banner_skip', '1');
}

// Suprime overlay de rotação quando rodando como PWA instalado
if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
  document.querySelectorAll('.rotate-overlay').forEach(el => el.style.display = 'none');
}

// Inicializa ao carregar
initPWA();
</script>

<!-- ═══ MODAL CHAMADOS / SUPORTE ════════════════════════════════════════════ -->
<div id="modalChamados" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:900;align-items:center;justify-content:center">
  <div style="background:#071428;border:1px solid rgba(0,180,255,.2);border-radius:12px;width:min(98vw,600px);max-height:88vh;display:flex;flex-direction:column;box-shadow:0 8px 40px rgba(0,0,0,.6)">
    <div style="padding:.9rem 1.2rem;border-bottom:1px solid rgba(0,180,255,.1);display:flex;align-items:center;gap:.6rem">
      <span style="font-size:.9rem;font-weight:700;flex:1;color:var(--txt)">🎫 Suporte / Chamados</span>
      <button onclick="document.getElementById('modalChamados').style.display='none'" style="background:none;border:none;color:var(--muted);font-size:1.1rem;cursor:pointer">✕</button>
    </div>
    <!-- Sub-tabs -->
    <div style="display:flex;gap:.3rem;padding:.5rem 1rem;border-bottom:1px solid rgba(0,180,255,.1)">
      <button id="dashChamTab-lista" style="padding:.28rem .75rem;border-radius:5px;font-size:.74rem;font-weight:600;cursor:pointer;border:none;background:rgba(0,180,255,.12);color:var(--cyan);font-family:'Inter',sans-serif" onclick="dashChamSwitchTab('lista')">Meus Chamados</button>
      <button id="dashChamTab-novo" style="padding:.28rem .75rem;border-radius:5px;font-size:.74rem;font-weight:600;cursor:pointer;border:none;background:transparent;color:var(--muted);font-family:'Inter',sans-serif" onclick="dashChamSwitchTab('novo')">+ Novo Chamado</button>
    </div>
    <!-- Lista -->
    <div id="dashChamPane-lista" style="flex:1;overflow-y:auto;padding:.8rem 1rem">
      <div id="dashChamLista" style="display:flex;flex-direction:column;gap:.5rem"><div style="text-align:center;color:var(--muted);padding:1rem"><span class="spinner"></span></div></div>
    </div>
    <!-- Novo -->
    <div id="dashChamPane-novo" style="display:none;padding:.8rem 1rem;overflow-y:auto">
      <div style="display:flex;flex-direction:column;gap:.7rem">
        <div>
          <label style="font-size:.75rem;color:var(--muted);display:block;margin-bottom:.25rem">Assunto *</label>
          <input id="dashChamAssunto" type="text" placeholder="Descreva brevemente o problema" style="width:100%;background:#060d1a;border:1px solid rgba(0,180,255,.15);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-size:.82rem;font-family:'Inter',sans-serif;outline:none;box-sizing:border-box">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
          <div>
            <label style="font-size:.75rem;color:var(--muted);display:block;margin-bottom:.25rem">Categoria</label>
            <select id="dashChamCategoria" style="width:100%;background:#060d1a;border:1px solid rgba(0,180,255,.15);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-size:.8rem;font-family:'Inter',sans-serif;outline:none">
              <option value="suporte">Suporte técnico</option>
              <option value="manutencao">Manutenção</option>
              <option value="financeiro">Financeiro</option>
              <option value="outros">Outros</option>
            </select>
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--muted);display:block;margin-bottom:.25rem">Prioridade</label>
            <select id="dashChamPrioridade" style="width:100%;background:#060d1a;border:1px solid rgba(0,180,255,.15);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-size:.8rem;font-family:'Inter',sans-serif;outline:none">
              <option value="baixa">Baixa</option>
              <option value="media" selected>Média</option>
              <option value="alta">Alta</option>
              <option value="urgente">Urgente</option>
            </select>
          </div>
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--muted);display:block;margin-bottom:.25rem">Descrição *</label>
          <textarea id="dashChamMensagem" rows="4" placeholder="Descreva o problema em detalhes…" style="width:100%;background:#060d1a;border:1px solid rgba(0,180,255,.15);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-size:.82rem;font-family:'Inter',sans-serif;resize:vertical;outline:none;box-sizing:border-box"></textarea>
        </div>
        <button onclick="dashChamEnviar()" style="background:linear-gradient(135deg,#005fa3,var(--cyan));color:#fff;border:none;border-radius:7px;padding:.55rem 1.2rem;font-size:.82rem;font-weight:600;cursor:pointer;align-self:flex-end">Abrir Chamado</button>
      </div>
    </div>
    <!-- Thread -->
    <div id="dashChamPane-thread" style="display:none;flex:1;overflow-y:auto;flex-direction:column">
      <div style="padding:.6rem 1rem;border-bottom:1px solid rgba(0,180,255,.1);display:flex;align-items:center;gap:.5rem">
        <button onclick="dashChamSwitchTab('lista')" style="background:none;border:none;color:var(--cyan);cursor:pointer;font-size:.8rem">← Voltar</button>
        <span id="dashChamThreadTitulo" style="font-size:.82rem;font-weight:600;flex:1;color:var(--txt)"></span>
        <span id="dashChamThreadStatus" style="font-size:.7rem;color:var(--muted)"></span>
      </div>
      <div id="dashChamThreadMsgs" style="flex:1;overflow-y:auto;padding:.8rem 1rem;display:flex;flex-direction:column;gap:.6rem"></div>
      <div style="padding:.7rem 1rem;border-top:1px solid rgba(0,180,255,.1);display:flex;gap:.5rem">
        <textarea id="dashChamThreadResp" rows="2" placeholder="Sua resposta…" style="flex:1;background:#060d1a;border:1px solid rgba(0,180,255,.15);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-size:.8rem;font-family:'Inter',sans-serif;resize:none;outline:none"></textarea>
        <button onclick="dashChamResponder()" style="background:linear-gradient(135deg,#005fa3,var(--cyan));color:#fff;border:none;border-radius:7px;padding:.4rem .8rem;font-size:.8rem;font-weight:600;cursor:pointer;align-self:flex-end">Enviar</button>
      </div>
    </div>
  </div>
</div>

<script>
// ── Chamados no dashboard (cliente) ──────────────────────────────────────────
const _dashChamApi = (action, body) => fetch('/aquaiot-v2/api/?action='+action, {
  method: body ? 'POST' : 'GET',
  headers: body ? {'Content-Type':'application/json','X-CSRF-Token': window._csrfToken||''} : {},
  body: body ? JSON.stringify(body) : undefined
}).then(r => r.json());

let _dashChamThread = null;

function openChamadosModal() {
  document.getElementById('modalChamados').style.display = 'flex';
  dashChamSwitchTab('lista');
}

function dashChamSwitchTab(tab) {
  ['lista','novo','thread'].forEach(t => {
    const p = document.getElementById('dashChamPane-'+t);
    if (p) p.style.display = t === tab ? (t === 'thread' ? 'flex' : 'block') : 'none';
    const b = document.getElementById('dashChamTab-'+t);
    if (b) b.style.cssText = t === tab
      ? 'padding:.28rem .75rem;border-radius:5px;font-size:.74rem;font-weight:600;cursor:pointer;border:none;background:rgba(0,180,255,.12);color:var(--cyan);font-family:Inter,sans-serif'
      : 'padding:.28rem .75rem;border-radius:5px;font-size:.74rem;font-weight:600;cursor:pointer;border:none;background:transparent;color:var(--txt2);font-family:Inter,sans-serif';
  });
  if (tab === 'lista') dashChamCarregar();
}

async function dashChamCarregar() {
  const d = await _dashChamApi('chamado_listar');
  const lista = d.chamados || [];
  const el = document.getElementById('dashChamLista');
  if (!lista.length) { el.innerHTML = '<div style="text-align:center;color:var(--txt3);padding:1.5rem">Nenhum chamado aberto</div>'; return; }
  const STATUS = {aberto:'Aberto',em_andamento:'Em andamento',aguardando:'Aguardando',resolvido:'✅ Resolvido',fechado:'Fechado'};
  const PCOLOR = {baixa:'var(--txt3)',media:'var(--cyan)',alta:'#ffa500',urgente:'var(--red)'};
  el.innerHTML = lista.map(c => `
    <div onclick="dashChamAbrirThread(${c.id})" style="background:var(--bg3);border:1px solid var(--rim);border-radius:8px;padding:.65rem .9rem;cursor:pointer;transition:border-color .15s" onmouseover="this.style.borderColor='var(--cyan)'" onmouseout="this.style.borderColor='var(--rim)'">
      <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.25rem">
        <span style="font-size:.78rem;font-weight:600">${c.assunto}</span>
        <span style="flex:1"></span>
        <span style="font-size:.68rem;color:${PCOLOR[c.prioridade]}">${c.prioridade}</span>
        <span style="font-size:.68rem;color:var(--txt3)">${STATUS[c.status]||c.status}</span>
      </div>
      <div style="font-size:.68rem;color:var(--txt3)">#${c.id} · ${c.total_msgs} msg · ${c.ultima_msg?.slice(0,10)||c.criado_em?.slice(0,10)||''}</div>
    </div>`).join('');
}

async function dashChamAbrirThread(id) {
  _dashChamThread = id;
  const d = await _dashChamApi('chamado_get&id='+id);
  const c = d.chamado;
  document.getElementById('dashChamThreadTitulo').textContent = c.assunto;
  document.getElementById('dashChamThreadStatus').textContent  = c.status;
  const msgs = (c.mensagens||[]).map(m => {
    const isAdmin = m.is_admin == 1;
    return `<div style="display:flex;flex-direction:column;align-items:${isAdmin?'flex-end':'flex-start'}">
      <div style="max-width:85%;background:${isAdmin?'rgba(0,180,255,.1)':'var(--bg3)'};border:1px solid var(--rim);border-radius:9px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">${m.autor_nome||'?'} · ${m.criado_em?.slice(0,16).replace('T',' ')||''}</div>
        <div style="font-size:.8rem;white-space:pre-wrap">${m.mensagem.replace(/</g,'&lt;')}</div>
      </div>
    </div>`;
  }).join('');
  const msgsEl = document.getElementById('dashChamThreadMsgs');
  msgsEl.innerHTML = msgs || '<div style="color:var(--txt3);text-align:center;padding:1rem">Sem mensagens</div>';
  document.getElementById('dashChamThreadResp').value = '';
  dashChamSwitchTab('thread');
  setTimeout(() => { msgsEl.scrollTop = msgsEl.scrollHeight; }, 100);
}

async function dashChamEnviar() {
  const assunto   = document.getElementById('dashChamAssunto').value.trim();
  const mensagem  = document.getElementById('dashChamMensagem').value.trim();
  const categoria = document.getElementById('dashChamCategoria').value;
  const prioridade= document.getElementById('dashChamPrioridade').value;
  if (!assunto || !mensagem) { alert('Preencha assunto e descrição'); return; }
  const r = await _dashChamApi('chamado_abrir', { assunto, mensagem, categoria, prioridade });
  if (r.ok) {
    document.getElementById('dashChamAssunto').value  = '';
    document.getElementById('dashChamMensagem').value = '';
    dashChamSwitchTab('lista');
  } else alert(r.error || 'Erro ao abrir chamado');
}

async function dashChamResponder() {
  const msg = document.getElementById('dashChamThreadResp').value.trim();
  if (!msg || !_dashChamThread) return;
  const r = await _dashChamApi('chamado_responder', { chamado_id: _dashChamThread, mensagem: msg });
  if (r.ok) dashChamAbrirThread(_dashChamThread);
  else alert(r.error || 'Erro ao responder');
}

// Expõe csrfToken para as chamadas
document.addEventListener('DOMContentLoaded', () => {
  fetch('/aquaiot-v2/api/?action=me').then(r=>r.json()).then(d => { window._csrfToken = d.csrf || ''; });
});
</script>
</body>
</html>
