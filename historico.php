<?php
require_once __DIR__ . '/config.php';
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
<title>AquaIOT &mdash; Histórico</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#050b16;--bg2:#060d18;--surf:rgba(9,20,34,.72);--surf2:rgba(12,26,46,.72);
  --bdr:rgba(255,255,255,.05);
  --cyan:#00cfff;--blue:#2473d9;--green:#00e676;
  --red:#ff4444;--yellow:#ffd600;
  --txt:#cdd8f0;--muted:#3a6080;--dim:rgba(255,255,255,.18);
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(5,11,22,.80);color:var(--txt);font-family:'Outfit',sans-serif;font-size:13px;min-height:100vh}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-thumb{background:var(--surf2);border-radius:2px}

/* NAV */
nav{background:rgba(5,11,22,.92);backdrop-filter:blur(20px);border-bottom:1px solid rgba(0,207,255,.07);display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.4rem;gap:.8rem;position:sticky;top:0;z-index:50}
.logo{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:900;color:var(--txt)}
.logo-text span{color:var(--cyan)}
.nav-r{display:flex;align-items:center;gap:.55rem}
.upill{display:flex;align-items:center;gap:.45rem;background:var(--surf);border:1px solid var(--bdr);border-radius:24px;padding:.22rem .65rem .22rem .28rem}
.av{width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,#1a5cad,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.7rem}
.btn-nav{background:transparent;border:1px solid var(--bdr);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;transition:all .2s}
.btn-nav:hover{border-color:rgba(0,207,255,.3);color:var(--cyan)}
.nav-title{font-size:.78rem;font-weight:700;color:var(--txt);letter-spacing:.04em}

/* PAGE */
.page{max-width:1200px;margin:0 auto;padding:1.2rem 1.4rem}

/* CARD */
.card{background:var(--surf);border:1px solid var(--bdr);border-radius:12px;padding:1rem 1.1rem;margin-bottom:.8rem}
.card-title{font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:.85rem}

/* FILTROS */
.filter-row{display:flex;flex-wrap:wrap;gap:.65rem;align-items:flex-end}
.filter-group{display:flex;flex-direction:column;gap:.28rem}
.filter-label{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--muted)}
.filter-input{background:var(--bg2);border:1px solid rgba(255,255,255,.08);border-radius:7px;padding:.46rem .75rem;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.82rem;outline:none;transition:border-color .2s}
.filter-input:focus{border-color:rgba(0,207,255,.3)}
select.filter-input{cursor:pointer}
select.filter-input option{background:#060d18}

/* PERIOD SHORTCUTS */
.period-btns{display:flex;flex-wrap:wrap;gap:.35rem;margin-bottom:.75rem;align-items:center}
.period-lbl{font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:.09em;color:var(--muted);margin-right:.2rem}
.pbtn{background:var(--bg2);border:1px solid rgba(255,255,255,.07);border-radius:6px;padding:.24rem .65rem;color:var(--muted);font-size:.72rem;cursor:pointer;transition:all .18s;font-family:'Outfit',sans-serif}
.pbtn:hover,.pbtn.active{background:rgba(0,207,255,.08);border-color:rgba(0,207,255,.25);color:var(--cyan)}

/* BUTTONS */
.btn{border:none;border-radius:7px;padding:.46rem 1rem;font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:all .2s}
.btn-primary{background:linear-gradient(135deg,#0e52ad,var(--cyan));color:#fff}
.btn-primary:hover{opacity:.9}
.btn-primary:disabled{opacity:.5;cursor:not-allowed}
.btn-outline{background:transparent;border:1px solid rgba(255,255,255,.1);color:var(--muted)}
.btn-outline:hover{border-color:rgba(0,207,255,.3);color:var(--cyan)}
.btn-outline:disabled{opacity:.4;cursor:not-allowed}

/* SPINNER */
.spinner{width:14px;height:14px;border:2px solid rgba(255,255,255,.15);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;flex-shrink:0}
@keyframes spin{to{transform:rotate(360deg)}}

/* KPIs */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(148px,1fr));gap:.5rem;margin-bottom:.8rem}
.kpi{background:var(--bg2);border:1px solid rgba(255,255,255,.06);border-radius:8px;padding:.6rem .85rem}
.kpi-lbl{font-size:.58rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:.22rem}
.kpi-val{font-size:1.05rem;font-weight:800;font-family:'JetBrains Mono',monospace}

/* CHART PANEL */
.chart-panel{background:var(--surf);border:1px solid var(--bdr);border-radius:12px;padding:.85rem 1rem;margin-bottom:.65rem}
.chart-hdr{display:flex;align-items:center;gap:.5rem;margin-bottom:.7rem}
.chart-title{font-size:.62rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);flex:1}
.chart-wrap{position:relative}

/* INFO BAR */
.info-bar{display:flex;align-items:center;gap:.6rem;font-size:.72rem;color:var(--muted)}
.info-tag{display:inline-flex;align-items:center;gap:.28rem;padding:.15rem .5rem;border-radius:5px;font-size:.65rem;font-weight:700}
.tag-cache{background:rgba(0,230,118,.1);color:var(--green);border:1px solid rgba(0,230,118,.2)}
.tag-live{background:rgba(255,214,0,.1);color:var(--yellow);border:1px solid rgba(255,214,0,.2)}
.tag-err{background:rgba(255,68,68,.1);color:var(--red);border:1px solid rgba(255,68,68,.2)}

/* ANOMALY BADGE */
.anom-badge{font-size:.65rem;background:rgba(255,80,80,.12);color:#ff6b6b;border:1px solid rgba(255,80,80,.25);border-radius:5px;padding:.12rem .5rem}

/* EMPTY STATE */
.empty-state{text-align:center;padding:3.5rem 1rem;color:var(--muted);font-size:.88rem}
.empty-icon{font-size:2.2rem;margin-bottom:.8rem;opacity:.4}

/* TOAST */
.toast-wrap{position:fixed;bottom:1.2rem;right:1.2rem;z-index:9999;display:flex;flex-direction:column-reverse;gap:.5rem;pointer-events:none}
.toast-item{pointer-events:auto;background:#0e1f38;border:1px solid rgba(0,207,255,.2);border-radius:9px;padding:.6rem .9rem;font-size:.78rem;color:var(--txt);box-shadow:0 8px 24px rgba(0,0,0,.5);animation:toastIn .2s ease;min-width:220px}
.toast-item.err{border-color:rgba(255,68,68,.35);background:#1a0808}
@keyframes toastIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

/* RESPONSIVE */
@media(max-width:768px){
  .page{padding:.8rem}
  nav{flex-wrap:wrap;gap:.4rem;padding:.5rem .8rem}
  .filter-group.flex-1{flex:1 1 100%}
  .kpi-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
  .kpi-grid{grid-template-columns:1fr 1fr}
  .filter-row{flex-direction:column;align-items:stretch}
  .filter-group{width:100%}
}
</style>
<script src="js/app.js"></script>
</head>
<body>

<div class="toast-wrap" id="toastWrap"></div>

<nav>
  <a href="dashboard.php" class="logo">
    <img src="../image/logo.png" width="28" height="28" alt="AquaIOT" style="object-fit:contain">
    <span class="logo-text">AQUA<span>IOT</span></span>
  </a>
  <span class="nav-title">Hist&oacute;rico de N&iacute;vel</span>
  <div class="nav-r">
    <a href="dashboard.php" class="btn-nav">&#8592; Dashboard</a>
    <a href="ia.php" class="btn-nav" style="color:var(--cyan)">&#129504; IA</a>
    <div class="upill">
      <div class="av"><?= $uInitial ?></div>
      <span style="font-size:.8rem;font-weight:600"><?= $uNome ?></span>
    </div>
    <?php if($isAdmin): ?><a href="admin.php" style="background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;padding:.26rem .7rem;color:var(--cyan);font-size:.74rem;text-decoration:none">Admin</a><?php endif; ?>
  </div>
</nav>

<div class="page">

  <!-- FILTROS -->
  <div class="card">
    <div class="card-title">&#128337; Per&iacute;odo e Sistema</div>

    <div class="period-btns">
      <span class="period-lbl">Per&iacute;odo:</span>
      <button class="pbtn" onclick="setPeriodo('hoje')">Hoje</button>
      <button class="pbtn" onclick="setPeriodo('ontem')">Ontem</button>
      <button class="pbtn" onclick="setPeriodo('7dias')">7 dias</button>
      <button class="pbtn" onclick="setPeriodo('mes')">Este m&ecirc;s</button>
    </div>

    <div class="filter-row">
      <div class="filter-group flex-1" style="flex:1;min-width:200px">
        <span class="filter-label">Sistema</span>
        <select id="histSys" class="filter-input">
          <option value="">Carregando sistemas...</option>
        </select>
      </div>
      <div class="filter-group">
        <span class="filter-label">Data in&iacute;cio</span>
        <input type="datetime-local" id="histIni" class="filter-input">
      </div>
      <div class="filter-group">
        <span class="filter-label">Data fim</span>
        <input type="datetime-local" id="histFim" class="filter-input">
      </div>
      <div class="filter-group">
        <span class="filter-label">Resolu&ccedil;&atilde;o</span>
        <select id="histRes" class="filter-input">
          <option value="auto">Auto</option>
          <option value="5">5 min</option>
          <option value="15">15 min</option>
          <option value="60">1 hora</option>
        </select>
      </div>
      <button class="btn btn-primary" id="btnBuscar" onclick="buscar()" style="align-self:flex-end;height:36px">Buscar</button>
      <button class="btn btn-outline" id="btnCSV" onclick="exportCSV()" style="align-self:flex-end;height:36px;display:none">&#8595; CSV</button>
    </div>

    <div class="info-bar" id="infoBar" style="margin-top:.7rem;display:none">
      <span id="infoText">—</span>
    </div>
  </div>

  <!-- KPIs -->
  <div class="kpi-grid" id="kpiGrid" style="display:none"></div>

  <!-- GRÁFICO NÍVEL -->
  <div class="chart-panel" id="panelNivel" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:var(--cyan);flex-shrink:0"></div>
      <span class="chart-title">N&iacute;vel dos Reservat&oacute;rios (%)</span>
      <span id="anomBadge" class="anom-badge" style="display:none"></span>
    </div>
    <div class="chart-wrap" style="height:220px"><canvas id="cNivel"></canvas></div>
  </div>

  <!-- GRÁFICO VOLUME -->
  <div class="chart-panel" id="panelVol" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:var(--blue);flex-shrink:0"></div>
      <span class="chart-title">Volume dos Reservat&oacute;rios (L)</span>
    </div>
    <div class="chart-wrap" style="height:190px"><canvas id="cVol"></canvas></div>
  </div>

  <!-- GRÁFICO HIDRÔMETRO -->
  <div class="chart-panel" id="panelHid" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:var(--green);flex-shrink:0"></div>
      <span class="chart-title">Hidr&ocirc;metro (m&sup3;)</span>
    </div>
    <div class="chart-wrap" style="height:180px"><canvas id="cHid"></canvas></div>
  </div>

  <!-- GRÁFICO BOMBAS -->
  <div class="chart-panel" id="panelBombas" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:var(--yellow);flex-shrink:0"></div>
      <span class="chart-title">Estado das Bombas</span>
    </div>
    <div class="chart-wrap" style="height:160px"><canvas id="cBombas"></canvas></div>
  </div>

  <!-- GRÁFICO VAZÃO -->
  <div class="chart-panel" id="panelVazao" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:#a78bfa;flex-shrink:0"></div>
      <span class="chart-title">Vaz&atilde;o Hidr&ocirc;metro (L/dia)</span>
    </div>
    <div class="chart-wrap" style="height:170px"><canvas id="cVazao"></canvas></div>
  </div>

  <!-- GRÁFICO REDE -->
  <div class="chart-panel" id="panelRede" style="display:none">
    <div class="chart-hdr">
      <div style="width:8px;height:8px;border-radius:50%;background:#00cfff;flex-shrink:0"></div>
      <span class="chart-title">🌐 Internet — WAN &amp; Latência</span>
      <span id="redeBadge" style="display:none;margin-left:.5rem;font-size:.65rem;padding:.1rem .5rem;border-radius:10px;background:rgba(255,68,68,.15);color:#ff4444;font-weight:700"></span>
    </div>
    <div class="chart-wrap" style="height:160px"><canvas id="cRede"></canvas></div>
  </div>

  <!-- ESTADO VAZIO -->
  <div id="emptyState">
    <div class="empty-state">
      <div class="empty-icon">&#128200;</div>
      Selecione um sistema e per&iacute;odo para carregar o hist&oacute;rico.
    </div>
  </div>

</div><!-- /page -->

<script>
// ── Utilitários ──────────────────────────────────────────────────────────────
const H_PAD = v => String(v).padStart(2,'0');
const H_FMT = d => `${d.getFullYear()}-${H_PAD(d.getMonth()+1)}-${H_PAD(d.getDate())}T${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`;
const el    = id => document.getElementById(id);

function toast(msg, type = 'info') {
  const wrap = el('toastWrap'); if (!wrap) return;
  const t = document.createElement('div');
  t.className = 'toast-item' + (type === 'error' ? ' err' : '');
  t.textContent = msg;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 4000);
}

function setPeriodo(p) {
  const now = new Date();
  let ini, fim = new Date(now);
  if (p === 'hoje')  { ini = new Date(now); ini.setHours(0,0,0,0); }
  else if (p === 'ontem') {
    ini = new Date(now); ini.setDate(ini.getDate()-1); ini.setHours(0,0,0,0);
    fim = new Date(now); fim.setDate(fim.getDate()-1); fim.setHours(23,59,0,0);
  }
  else if (p === '7dias') { ini = new Date(now); ini.setDate(ini.getDate()-6); ini.setHours(0,0,0,0); }
  else if (p === 'mes')   { ini = new Date(now.getFullYear(), now.getMonth(), 1); }
  el('histIni').value = H_FMT(ini);
  el('histFim').value = H_FMT(fim);
}

function autoResolution(diffMs) {
  if (diffMs <= 12 * 3600000)  return 5;
  if (diffMs <= 3  * 86400000) return 15;
  if (diffMs <= 14 * 86400000) return 60;
  return 180;
}

// ── API ──────────────────────────────────────────────────────────────────────
let _csrfToken = '';
const api = (action, opts = {}) => {
  const headers = { ...(opts.headers || {}) };
  if ((opts.method || 'GET').toUpperCase() === 'POST' && _csrfToken)
    headers['X-CSRF-Token'] = _csrfToken;
  return fetch(`api/?action=${action}`, { credentials: 'include', ...opts, headers }).then(r => r.json());
};
const apiPost = (action, body) => api(action, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(body)
});

// ── Resolução do ioConfig ────────────────────────────────────────────────────
let ioConfig = null;

const IO_DEFAULT = {
   0: { label:'Sensor Fluxo / Poço',  grupo:'nivel'  },
   1: { label:'Energia / Falha Fase', grupo:'sistema' },
   4: { label:'Relé 1 / Ar B1',       grupo:'bomba1'  },
   5: { label:'Relé 2 / Ar B2',       grupo:'bomba2'  },
   6: { label:'Sobrecarga B1',         grupo:'bomba1'  },
   7: { label:'Sobrecarga B2',         grupo:'bomba2'  },
  10: { label:'Relé 3 / Ar B3',       grupo:'bomba3'  },
  11: { label:'Sobrecarga B3',         grupo:'bomba3'  },
};

let ENTRADAS_IDX = [];

function buildMap() {
  const src = ioConfig?.entradas ?? IO_DEFAULT;
  ENTRADAS_IDX = Object.keys(src).map(Number).sort((a,b)=>a-b);
}
buildMap();

// ── Processamento dos dados ──────────────────────────────────────────────────
function groupByTime(raw, resMin) {
  const ms = resMin * 60000;
  const buckets = {};
  raw.forEach(r => {
    const t = Math.floor(new Date(r.data_update).getTime() / ms) * ms;
    if (!buckets[t]) buckets[t] = [];
    buckets[t].push(r);
  });
  return Object.entries(buckets).sort((a,b)=>a[0]-b[0]).map(([ts, group]) => ({
    ...group[Math.floor(group.length / 2)], _ts: parseInt(ts)
  }));
}

function insertGaps(pts, resMin) {
  const threshold = resMin * 3 * 60000;
  const labels = [], data = { nSup:[], nInf:[], vSup:[], vInf:[], hid:[], vaz1:[], vaz2:[] };
  const pumps = [[],[],[]];
  const ENT_N = 8;
  const entradas = Array.from({length: ENT_N}, () => []);
  const isMulti = pts.length > 0 && ((pts[pts.length-1]._ts - pts[0]._ts) > 86400000);
  pts.forEach((r, i) => {
    if (i > 0 && (r._ts - pts[i-1]._ts) > threshold) {
      labels.push('');
      Object.keys(data).forEach(k => data[k].push(null));
      pumps.forEach(p => p.push(null));
      entradas.forEach(e => e.push(null));
    }
    const d = new Date(r.data_update);
    labels.push(isMulti
      ? `${H_PAD(d.getDate())}/${H_PAD(d.getMonth()+1)} ${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
      : `${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
    );
    const s = r.status || {};
    data.nSup.push(parseFloat(s.nivelPrcTanqueSuperior  ?? null));
    data.nInf.push(parseFloat(s.nivelPrcTanqueInferior  ?? null));
    data.vSup.push(parseFloat(s.volumeNivelTanqueSuperior ?? null));
    data.vInf.push(parseFloat(s.volumeNivelTanqueInferior ?? null));
    data.hid.push( parseFloat(s.hidrometro1 ?? null));
    data.vaz1.push(parseFloat(s.vazaoLitroDiaH1 ?? null));
    data.vaz2.push(parseFloat(s.vazaoLitroDiaH2 ?? null));
    try {
      const saidas = Array.isArray(s.saidasDigitais) ? s.saidasDigitais : JSON.parse(s.saidasDigitais || '[0,0,0]');
      for (let p = 0; p < 3; p++) pumps[p].push(saidas[p] ?? 0);
    } catch { for (let p = 0; p < 3; p++) pumps[p].push(null); }
    try {
      const ents = Array.isArray(s.entradasDigitais) ? s.entradasDigitais : JSON.parse(s.entradasDigitais || '[]');
      for (let e = 0; e < ENT_N; e++) entradas[e].push(ents[e] ?? null);
    } catch { for (let e = 0; e < ENT_N; e++) entradas[e].push(null); }
  });
  return { labels, data, pumps, entradas };
}

function detectAnomalias(nSup, nInf) {
  const anomSup = nSup.map(() => null), anomInf = nInf.map(() => null);
  let count = 0;
  for (let i = 1; i < nSup.length; i++) {
    if (nSup[i] !== null && nSup[i-1] !== null && (nSup[i-1] - nSup[i]) >= 8) { anomSup[i] = nSup[i]; count++; }
    if (nInf[i] !== null && nInf[i-1] !== null && (nInf[i-1] - nInf[i]) >= 8) { anomInf[i] = nInf[i]; count++; }
  }
  return { anomSup, anomInf, count };
}

// ── Charts ───────────────────────────────────────────────────────────────────
const gc = 'rgba(255,255,255,.04)', tc = 'rgba(255,255,255,.25)';
const baseOpts = () => ({
  responsive: true, maintainAspectRatio: false, animation: false, spanGaps: false,
  plugins: { legend: { labels: { color: tc, font: { size: 10 }, boxWidth: 12 } } },
  scales: {
    x: { ticks: { color: tc, font: { size: 9, family:'JetBrains Mono' }, maxTicksLimit: 14, maxRotation: 0 }, grid: { color: gc } },
    y: { ticks: { color: tc, font: { size: 9 } }, grid: { color: gc } }
  }
});

let cNivel, cVol, cHid, cBombas, cVazao, cRede;
window.addEventListener('load', () => {
  cNivel  = new Chart(el('cNivel'),  { type:'line', data:{labels:[],datasets:[]}, options: baseOpts() });
  cVol    = new Chart(el('cVol'),    { type:'line', data:{labels:[],datasets:[]}, options: baseOpts() });
  cHid    = new Chart(el('cHid'),    { type:'line', data:{labels:[],datasets:[]}, options: baseOpts() });
  cVazao  = new Chart(el('cVazao'),  { type:'line', data:{labels:[],datasets:[]}, options: baseOpts() });
  cBombas = new Chart(el('cBombas'), { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = baseOpts();
    o.scales.y = { ...o.scales.y, min: -0.1, max: 1.1,
      ticks: { ...o.scales.y.ticks, callback: v => v === 1 ? 'Ligada' : v === 0 ? 'Deslig.' : '', stepSize: 1 } };
    return o;
  })() });
  cRede = new Chart(el('cRede'), { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = baseOpts();
    o.scales.yLat = { type:'linear', position:'left',  ticks:{ color:tc, font:{size:9}, callback: v => v+'ms' }, grid:{ color:gc }, title:{ display:true, text:'Latência', color:tc, font:{size:9} } };
    o.scales.yWan = { type:'linear', position:'right', min:-0.1, max:1.1, ticks:{ color:tc, font:{size:9}, callback: v => v===1?'UP':v===0?'DOWN':'', stepSize:1 }, grid:{ drawOnChartArea:false } };
    delete o.scales.y;
    return o;
  })() });
});

// ── Dados brutos para export ─────────────────────────────────────────────────
let rawData = [];

// ── Buscar histórico ─────────────────────────────────────────────────────────
async function buscar() {
  const codigo = el('histSys').value;
  const dtini  = el('histIni').value;
  const dtfim  = el('histFim').value;
  if (!codigo || !dtini || !dtfim) { toast('Preencha sistema e período.', 'error'); return; }

  const diffMs   = new Date(dtfim) - new Date(dtini);
  const diffDias = diffMs / 86400000;
  if (diffDias > 365) { toast('Período máximo: 12 meses (365 dias).', 'error'); return; }
  if (diffMs <= 0)   { toast('Data fim deve ser posterior à data início.', 'error'); return; }

  const diffH  = diffMs / 3600000;
  const selRes = el('histRes').value;
  const resMin = selRes === 'auto' ? autoResolution(diffMs) : parseInt(selRes);

  if (diffH > 48) {
    if (!confirm(`Período de ${Math.round(diffDias)} dias com resolução ${resMin}min pode demorar alguns segundos. Continuar?`)) return;
  }

  const btn = el('btnBuscar');
  btn.disabled = true;
  btn.innerHTML = `<span class="spinner"></span> ${diffH > 12 ? 'Buscando...' : ''}`;
  el('infoBar').style.display = 'none';
  el('emptyState').style.display = 'none';

  try {
    const payload = { codigo: parseInt(codigo), dtini: dtini+':00', dtfim: dtfim+':59', resolucao: resMin };
    const hdrs    = { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken };

    const [res, redeRes] = await Promise.all([
      fetch('api/?action=nivel_historico', { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }),
      fetch('api/?action=rede_historico',  { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }).catch(() => null),
    ]);
    const json = await res.json();
    const redeJson = redeRes ? await redeRes.json().catch(() => null) : null;
    if (!res.ok) { toast(json.error || `Erro ${res.status}`, 'error'); el('emptyState').style.display = ''; return; }

    rawData = json.data ?? [];
    if (!rawData.length) { toast('Nenhum dado no período selecionado.', 'error'); el('emptyState').style.display = ''; return; }

    const pts = groupByTime(rawData, resMin);
    const { labels, data, pumps, entradas } = insertGaps(pts, resMin);
    const { nSup, nInf, vSup, vInf, hid, vaz1, vaz2 } = data;

    // Cache info
    const ci = json._cache ?? {};
    const tag = ci.hit
      ? `<span class="info-tag tag-cache">● cache</span> ${(ci.criado_em||'').substring(0,16).replace('T',' ')}`
      : `<span class="info-tag tag-live">● ao vivo</span> ${ci.registros??0} registros brutos`;
    el('infoText').innerHTML = `${pts.length} pontos · ${resMin}min · ${tag}`;
    el('infoBar').style.display = 'flex';

    // ── Gráfico Nível ──
    const { anomSup, anomInf, count: nAnom } = detectAnomalias(nSup, nInf);
    cNivel.data.labels = labels;
    cNivel.data.datasets = [
      { label:'Superior (%)', data:nSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Inferior (%)', data:nInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Queda Sup.',   data:anomSup, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ff4444', showLine:false },
      { label:'Queda Inf.',   data:anomInf, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ffaa00', showLine:false },
    ];
    cNivel.options.scales.y.min = 0; cNivel.options.scales.y.max = 100;
    cNivel.update();
    const ab = el('anomBadge');
    if (nAnom > 0) { ab.textContent = `⚠ ${nAnom} queda${nAnom>1?'s':''} brusca${nAnom>1?'s':''}`; ab.style.display = ''; }
    else ab.style.display = 'none';

    // ── Gráfico Volume ──
    cVol.data.labels = labels;
    cVol.data.datasets = [
      { label:'Vol. Superior (L)', data:vSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vol. Inferior (L)', data:vInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    cVol.update();

    // ── Gráfico Hidrômetro ──
    cHid.data.labels = labels;
    cHid.data.datasets = [
      { label:'Hidrômetro 1 (m³)', data:hid, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    cHid.update();

    // ── Gráfico Bombas ──
    const pColors = ['#00cfff','#ffd600','#00e676'];
    const pLabels = ['Bomba 1','Bomba 2','Bomba 3'];
    const activePumps = pumps.map((p,i) => ({d:p,i})).filter(({d}) => d.some(v => v === 1));
    cBombas.data.labels = labels;
    cBombas.data.datasets = activePumps.map(({d,i}) => ({
      label: pLabels[i], data: d, borderColor: pColors[i],
      backgroundColor: 'transparent', borderWidth: 2, pointRadius: 0, stepped: 'before', tension: 0
    }));
    cBombas.update();
    el('panelBombas').style.display = activePumps.length ? 'block' : 'none';

    // ── Gráfico Vazão ──
    const temVaz = vaz1.some(v => v !== null && v > 0);
    cVazao.data.labels = labels;
    cVazao.data.datasets = [
      { label:'Vazão H1 (L/dia)', data:vaz1, borderColor:'#a78bfa', backgroundColor:'rgba(167,139,250,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vazão H2 (L/dia)', data:vaz2, borderColor:'#fb923c', backgroundColor:'rgba(251,146,60,.05)',  borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    cVazao.update();
    el('panelVazao').style.display = temVaz ? 'block' : 'none';

    // ── Gráfico Rede + marcadores no cNivel ──────────────────────────────────
    const temRede = redeJson && !redeJson.sem_dispositivo && !redeJson.sem_dados;
    if (temRede) {
      const rs = redeJson.series;
      const rLabels = rs.map(r => r.ts.substring(11,16));
      const rLat    = rs.map(r => r.lat !== null ? parseFloat(r.lat) : null);
      const rWan    = rs.map(r => r.wan !== null ? parseInt(r.wan)   : null);

      cRede.data.labels = rLabels;
      cRede.data.datasets = [
        { label:'Latência (ms)', data:rLat, borderColor:'#ffd600', backgroundColor:'rgba(255,214,0,.05)',
          borderWidth:1.5, pointRadius:0, tension:0.3, yAxisID:'yLat', spanGaps:true },
        { label:'WAN Status',   data:rWan, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.12)',
          borderWidth:2, pointRadius:0, stepped:'before', fill:true, yAxisID:'yWan', spanGaps:true },
      ];
      cRede.update();

      // Badge de quedas no painel
      const rb = el('redeBadge');
      const nq = redeJson.resumo.quedas;
      if (nq > 0) { rb.textContent = `${nq} queda${nq>1?'s':''} de internet`; rb.style.display='inline'; }
      else rb.style.display = 'none';
      el('panelRede').style.display = 'block';

      // ── Opção A: marcadores de queda de internet no gráfico de Nível ───────
      const internetDown = labels.map(lbl => {
        // Verifica se esse timestamp está dentro de algum período de queda
        return redeJson.quedas_periodos.some(q => lbl >= q.inicio.substring(11,16) && lbl <= q.fim.substring(11,16)) ? 50 : null;
      });
      if (internetDown.some(v => v !== null)) {
        cNivel.data.datasets.push({
          label: '🌐 Internet OFF',
          data: internetDown,
          borderColor: 'transparent',
          backgroundColor: 'rgba(255,68,68,.18)',
          fill: true,
          pointRadius: 0,
          tension: 0,
          order: 10,
        });
      }
      cNivel.update();
    } else {
      el('panelRede').style.display = 'none';
    }

    // ── Mostra painéis ──
    ['panelNivel','panelVol','panelHid'].forEach(id => el(id).style.display = 'block');

    // ── KPIs ──
    const valid = arr => arr.filter(v => v !== null && !isNaN(v));
    const avg   = arr => { const v = valid(arr); return v.length ? (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1) : '—'; };
    const minV  = arr => { const v = valid(arr); return v.length ? Math.min(...v) : '—'; };
    const maxV  = arr => { const v = valid(arr); return v.length ? Math.max(...v) : '—'; };
    const hidV  = hid.filter(v => v !== null && v > 0);
    const hidMin = hidV.length ? Math.min(...hidV) : null;
    const hidMax = hidV.length ? Math.max(...hidV) : null;
    const consumo = hidMin !== null && hidMax !== null ? (hidMax - hidMin).toFixed(2) : null;

    const minBomba = pumps.map((p,i) => ({i, mins: p.filter(v=>v===1).length * resMin})).filter(b=>b.mins>0);
    const fmtMin = m => m >= 60 ? `${Math.floor(m/60)}h${m%60 ? ` ${m%60}m` : ''}` : `${m}min`;

    // KPIs de entradas digitais configuradas
    const entCfg = Object.entries(ioConfig?.entradas ?? {}).sort((a,b) => parseInt(a[0]) - parseInt(b[0]));
    const entKpis = entCfg.flatMap(([k, cfg]) => {
      const idx = parseInt(k);
      const vals = (entradas[idx] ?? []).filter(v => v !== null);
      if (!vals.length) return [];
      const minsOn  = vals.filter(v => v === 1).length * resMin;
      const minsOff = vals.filter(v => v === 0).length * resMin;
      const fw = cfg.fault_when;
      const hasFault = fw !== null && fw !== undefined && vals.some(v => v === fw);
      const pctOn = Math.round(vals.filter(v => v === 1).length / vals.length * 100);
      return [{
        lbl:   cfg.label || `Entrada ${idx + 1}`,
        val:   minsOn > 0 ? fmtMin(minsOn) : fmtMin(minsOff),
        sub:   minsOn > 0 ? `${pctOn}% — ${cfg.label1 || 'Ativo'}` : `0% — ${cfg.label0 || 'Inativo'}`,
        color: hasFault ? '#f0445a' : minsOn > 0 ? '#00e676' : 'var(--muted)',
      }];
    });

    const kpis = [
      { lbl:'Nível Sup. Médio', val: avg(nSup)+'%',     color:'#00cfff' },
      { lbl:'Nível Sup. Mín.',  val: minV(nSup)+'%',    color:'#00cfff' },
      { lbl:'Nível Sup. Máx.',  val: maxV(nSup)+'%',    color:'#00cfff' },
      { lbl:'Nível Inf. Médio', val: avg(nInf)+'%',     color:'#2473d9' },
      { lbl:'Nível Inf. Mín.',  val: minV(nInf)+'%',    color:'#2473d9' },
      { lbl:'Nível Inf. Máx.',  val: maxV(nInf)+'%',    color:'#2473d9' },
      ...(hidMin !== null ? [{ lbl:'Hidrômetro Início', val: hidMin.toFixed(2)+' m³', color:'#00e676' }] : []),
      ...(hidMax !== null ? [{ lbl:'Hidrômetro Fim',    val: hidMax.toFixed(2)+' m³', color:'#00e676' }] : []),
      ...(consumo !== null ? [{ lbl:'Consumo Período',  val: consumo+' m³',           color:'#ffd600' }] : []),
      ...minBomba.map(b => ({
        lbl: `${pLabels[b.i]} Ligada`,
        val: fmtMin(b.mins),
        color: pColors[b.i]
      })),
      ...entKpis,
      // ── KPIs de rede ──
      ...(temRede ? (() => {
        const r = redeJson.resumo;
        const dispPct = r.disponibilidade_pct !== null ? r.disponibilidade_pct : null;
        const dispColor = dispPct === null ? 'var(--muted)' : dispPct >= 99 ? '#00e676' : dispPct >= 95 ? '#ffd600' : '#ff4444';
        return [
          { lbl:'🌐 Disponibilidade', val: dispPct !== null ? dispPct+'%' : '—', color: dispColor,
            sub: r.offline_min > 0 ? fmtMin(r.offline_min)+' offline' : 'Sem quedas' },
          { lbl:'Quedas Internet',   val: r.quedas > 0 ? r.quedas : '0', color: r.quedas > 0 ? '#ff4444' : '#00e676' },
          { lbl:'Latência Média',    val: r.latencia_media_ms !== null ? r.latencia_media_ms+' ms' : '—', color:'#ffd600' },
        ];
      })() : []),
    ];
    const kg = el('kpiGrid');
    kg.style.display = 'grid';
    kg.innerHTML = kpis.map(k => `
      <div class="kpi">
        <div class="kpi-lbl">${k.lbl}</div>
        <div class="kpi-val" style="color:${k.color}">${k.val}</div>
        ${k.sub ? `<div style="font-size:.58rem;color:var(--muted);margin-top:.1rem">${k.sub}</div>` : ''}
      </div>`).join('');

    el('btnCSV').style.display = 'inline-flex';

  } catch(e) {
    toast('Erro ao buscar histórico.', 'error');
    console.error(e);
    el('emptyState').style.display = '';
  } finally {
    btn.disabled = false; btn.innerHTML = 'Buscar';
  }
}

// ── Export CSV ───────────────────────────────────────────────────────────────
function exportCSV() {
  if (!rawData.length) return;
  const headers = ['data_update','nivel_sup_pct','nivel_inf_pct','vol_sup_l','vol_inf_l',
                   'hidrometro1_m3','vazao_h1_l_dia','bomba1','bomba2','bomba3'];
  const rows = rawData.map(r => {
    const s = r.status || {};
    let saidas = [];
    try { saidas = JSON.parse(s.saidasDigitais || '[]'); } catch {}
    return [
      r.data_update,
      s.nivelPrcTanqueSuperior ?? '',
      s.nivelPrcTanqueInferior ?? '',
      s.volumeNivelTanqueSuperior ?? '',
      s.volumeNivelTanqueInferior ?? '',
      s.hidrometro1 ?? '',
      s.vazaoLitroDiaH1 ?? '',
      saidas[0] ?? '', saidas[1] ?? '', saidas[2] ?? '',
    ].join(',');
  });
  const csv = '\uFEFF' + [headers.join(','), ...rows].join('\r\n');
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv;charset=utf-8'}));
  const sysEl = el('histSys');
  const sysNome = sysEl.options[sysEl.selectedIndex]?.text || 'sistema';
  const dtIni = el('histIni').value.substring(0,10);
  a.download = `historico_${sysNome.replace(/[^a-z0-9]/gi,'_')}_${dtIni}.csv`;
  a.click();
}

// ── Init ─────────────────────────────────────────────────────────────────────
async function init() {
  // Verifica sessão e obtém CSRF
  const me = await api('me');
  if (!me.logged) { location.href = 'login.php'; return; }
  if (me.csrf) _csrfToken = me.csrf;

  // Carrega sistemas e ioConfig em paralelo
  const [sysRes, ioCfgRes] = await Promise.all([api('meus_sistemas'), api('io_config_get')]);
  if (ioCfgRes.config) { ioConfig = ioCfgRes.config; buildMap(); }

  const sel = el('histSys');
  sel.innerHTML = '<option value="">— Selecione —</option>';
  const sistemas = (sysRes.sistemas ?? []).filter(s => !(s.local ?? '').toLowerCase().includes('teste'));
  sistemas.forEach(s => {
    const o = document.createElement('option');
    o.value = s.codigo;
    o.textContent = s.local ? `${s.local} — ${s.idtexto}` : s.idtexto;
    sel.appendChild(o);
  });

  // Pré-seleciona sistema da URL ou do sysSelect do dashboard (via localStorage)
  const sp = new URLSearchParams(location.search).get('sistema');
  if (sp) {
    const opt = [...sel.options].find(o => o.value == sp);
    if (opt) opt.selected = true;
  }

  // Define período padrão como "hoje"
  setPeriodo('hoje');
}

init();
</script>
</body>
</html>