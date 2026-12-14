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
<title>AquaIOT &mdash; IA &amp; Faturas</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#050b16;--bg2:#060d18;--surf:#091422;--surf2:#0c1a2e;
  --bdr:rgba(255,255,255,.05);
  --cyan:#00cfff;--blue:#2473d9;--green:#00e676;
  --red:#ff4444;--yellow:#ffd600;
  --txt:#cdd8f0;--muted:#3a6080;--dim:rgba(255,255,255,.18);
  --rim:#1a3a5c;--rim2:rgba(0,180,255,.12);
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(5,11,22,.82);color:var(--txt);font-family:'Outfit',sans-serif;font-size:13px;min-height:100vh;display:flex;flex-direction:column}
body::before{content:'';position:fixed;top:-15vh;left:-8vw;width:50vw;height:50vh;background:radial-gradient(ellipse,rgba(0,100,200,.07) 0%,transparent 70%);pointer-events:none;z-index:0}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-thumb{background:var(--surf2);border-radius:2px}

/* NAV */
nav{background:rgba(5,11,22,.92);backdrop-filter:blur(20px);border-bottom:1px solid rgba(0,207,255,.07);display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.4rem;gap:.8rem;position:sticky;top:0;z-index:50;flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:900;color:var(--txt)}
.logo-text span{color:var(--cyan)}
.nav-r{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}
.upill{display:flex;align-items:center;gap:.45rem;background:var(--surf);border:1px solid var(--bdr);border-radius:24px;padding:.22rem .65rem .22rem .28rem}
.av{width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,#1a5cad,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.7rem}
.nav-link{background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;text-decoration:none;transition:color .2s}
.nav-link:hover{color:var(--cyan)}
.nav-link.active{background:rgba(0,207,255,.1);color:var(--cyan);border-color:rgba(0,207,255,.3)}
.btn-out{background:transparent;border:1px solid var(--bdr);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;cursor:pointer;transition:all .2s}
.btn-out:hover{border-color:rgba(255,68,68,.4);color:var(--red)}

/* MAIN */
main{flex:1;padding:2rem 1.4rem;max-width:960px;margin:0 auto;width:100%;position:relative;z-index:1;display:flex;flex-direction:column;gap:1.4rem}
.page-title{font-size:1.4rem;font-weight:800;letter-spacing:-.02em;margin-bottom:.25rem}
.page-sub{font-size:.78rem;color:var(--muted)}

/* CARD */
.card{background:rgba(9,20,34,.72);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid rgba(0,180,255,.1);border-radius:12px;overflow:hidden}
.card-hdr{display:flex;align-items:center;gap:.6rem;padding:.75rem 1rem;border-bottom:1px solid var(--bdr)}
.hdr-icon{width:28px;height:28px;border-radius:7px;background:rgba(0,207,255,.08);display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0}
.hdr-title{font-size:.88rem;font-weight:700}
.card-body{padding:1rem 1.1rem}
.empty-msg{padding:1.5rem;text-align:center;color:var(--muted);font-size:.8rem}

/* FORM */
.sys-sel{width:100%;background:var(--surf2);border:1px solid var(--rim);border-radius:7px;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.82rem;padding:.5rem .75rem;outline:none;margin-bottom:.9rem;appearance:none}
.sys-sel:focus{border-color:var(--cyan)}

/* DROP ZONE */
.drop-zone{border:2px dashed rgba(0,207,255,.2);border-radius:10px;padding:1.8rem 1rem;text-align:center;cursor:pointer;transition:all .2s;background:rgba(0,207,255,.02);display:flex;align-items:center;gap:1rem}
.drop-zone:hover,.drop-zone.drag{border-color:var(--cyan);background:rgba(0,207,255,.05)}
.dz-ico{font-size:2rem;flex-shrink:0}
.dz-txt{font-size:.8rem;color:var(--muted);text-align:left;line-height:1.55}
.dz-txt strong{color:var(--txt)}
#dzInput{display:none}
.btn-upload{background:linear-gradient(135deg,#005fa3,var(--cyan));border:none;border-radius:8px;color:#fff;font-family:'Outfit',sans-serif;font-size:.88rem;font-weight:700;padding:.65rem 1.4rem;cursor:pointer;transition:opacity .2s;display:inline-flex;align-items:center;gap:.4rem;margin-top:.75rem}
.btn-upload:disabled{opacity:.45;cursor:not-allowed}
.upload-status{margin-top:.75rem;font-size:.8rem;color:var(--muted);min-height:1.2rem}
.upload-status.err{color:#ff8080}
.upload-status.ok{color:#4dffa0}
.spinner{display:inline-block;width:12px;height:12px;border:2px solid rgba(0,207,255,.3);border-top-color:var(--cyan);border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle}
@keyframes spin{to{transform:rotate(360deg)}}

/* TABELA FATURAS */
.fat-table{width:100%;border-collapse:collapse;font-size:.8rem}
.fat-table th{text-align:left;padding:.55rem .75rem;color:var(--muted);font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:.62rem;border-bottom:1px solid var(--bdr)}
.fat-table td{padding:.6rem .75rem;border-bottom:1px solid var(--bdr);vertical-align:top}
.fat-table tr:last-child td{border-bottom:none}
.fat-table tr:hover td{background:rgba(0,207,255,.03)}
.comp-badge{display:inline-block;font-family:'JetBrains Mono',monospace;font-size:.72rem;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.15);border-radius:5px;padding:.1rem .4rem;color:var(--cyan)}
.val-verde{color:#4dffa0;font-weight:700}
.val-amarelo{color:#ffd600;font-weight:700}
.val-vermelho{color:#ff8080;font-weight:700}
.ia-resumo{font-size:.75rem;color:var(--muted);line-height:1.4;margin-top:.3rem;font-style:italic}
.diverg{font-size:.68rem;padding:.1rem .35rem;border-radius:4px;display:inline-block}
.diverg.ok{background:rgba(0,230,118,.1);color:#4dffa0}
.diverg.warn{background:rgba(255,214,0,.1);color:#ffd600}
.diverg.bad{background:rgba(255,68,68,.1);color:#ff8080}

/* ── DIAGNÓSTICO CONSUMO ─────────────────────────────────── */
.consumo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.7rem;margin-bottom:.9rem}
.diag-card{border-radius:8px;padding:.7rem .9rem;border-left:3px solid}
.diag-card.info    {border-color:var(--cyan);background:rgba(0,207,255,.04)}
.diag-card.aviso   {border-color:var(--yellow);background:rgba(255,214,0,.04)}
.diag-card.alerta  {border-color:#ff9800;background:rgba(255,152,0,.06)}
.diag-card.critico {border-color:var(--red);background:rgba(255,68,68,.06)}
.diag-tipo{font-size:.6rem;text-transform:uppercase;letter-spacing:.08em;font-weight:700;opacity:.6;margin-bottom:.2rem}
.diag-titulo{font-size:.8rem;font-weight:700;margin-bottom:.25rem;line-height:1.3}
.diag-desc{font-size:.74rem;color:var(--muted);line-height:1.45}
.bomba-grid{display:flex;flex-wrap:wrap;gap:.6rem;margin-bottom:.9rem}
.bomba-card{flex:1;min-width:150px;border-radius:8px;padding:.6rem .85rem;border:1px solid var(--bdr);background:var(--surf)}
.bomba-status{display:inline-flex;align-items:center;gap:.3rem;font-size:.7rem;font-weight:700;padding:.15rem .45rem;border-radius:12px;margin-bottom:.3rem}
.bomba-status.otima  {background:rgba(0,230,118,.1);color:#4dffa0}
.bomba-status.normal {background:rgba(0,207,255,.1);color:var(--cyan)}
.bomba-status.atencao{background:rgba(255,214,0,.1);color:var(--yellow)}
.bomba-status.critico{background:rgba(255,68,68,.1);color:#ff8080}
.previsao-box{background:rgba(0,207,255,.04);border:1px solid rgba(0,207,255,.15);border-radius:8px;padding:.8rem 1rem;margin-bottom:.9rem;display:flex;flex-wrap:wrap;gap:1rem;align-items:center}
.prev-val{font-size:1.5rem;font-weight:900;color:var(--cyan)}
.prev-label{font-size:.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em}
.tend-badge{display:inline-flex;align-items:center;gap:.3rem;font-size:.72rem;font-weight:700;padding:.2rem .55rem;border-radius:12px}
.tend-crescente {background:rgba(255,152,0,.1);color:#ff9800}
.tend-estavel   {background:rgba(0,207,255,.1);color:var(--cyan)}
.tend-decrescente{background:rgba(0,230,118,.1);color:#4dffa0}

/* ── DIAGNÓSTICO IA ───────────────────────────────────────── */
.ia-panel{padding:1.1rem 1.2rem}
.ia-panel-hdr{display:flex;align-items:center;gap:.6rem;margin-bottom:.9rem;flex-wrap:wrap}
.risk-badge{display:inline-flex;align-items:center;gap:.35rem;font-size:.72rem;font-weight:700;padding:.22rem .65rem;border-radius:20px;letter-spacing:.04em}
.risk-nenhum{background:rgba(0,230,118,.1);color:#4dffa0;border:1px solid rgba(0,230,118,.25)}
.risk-baixo{background:rgba(0,207,255,.1);color:#7bdfff;border:1px solid rgba(0,207,255,.25)}
.risk-medio{background:rgba(255,214,0,.1);color:#ffd600;border:1px solid rgba(255,214,0,.25)}
.risk-alto{background:rgba(255,68,68,.12);color:#ff8080;border:1px solid rgba(255,68,68,.3)}
.ia-sec{font-size:.6rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--muted);margin:.85rem 0 .35rem}
.ia-resumo-deep{font-size:.8rem;color:var(--txt);line-height:1.55;background:rgba(0,207,255,.03);border:1px solid var(--bdr);border-radius:7px;padding:.65rem .9rem}
.ia-recom-list{list-style:none;display:flex;flex-direction:column;gap:.32rem;padding:0}
.ia-recom-list li{font-size:.78rem;color:var(--txt);padding-left:1rem;position:relative;line-height:1.45}
.ia-recom-list li::before{content:'›';position:absolute;left:0;color:var(--cyan);font-weight:900}
.ia-level-row{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;font-size:.78rem;margin-top:.4rem}
.ia-chip{background:rgba(255,255,255,.04);border:1px solid var(--bdr);border-radius:5px;padding:.15rem .45rem;font-family:'JetBrains Mono',monospace;font-size:.7rem}
.ia-chip.sug{border-color:rgba(0,207,255,.35);color:var(--cyan);background:rgba(0,207,255,.06)}
.ia-diverg{font-size:.78rem;color:var(--yellow);line-height:1.4;background:rgba(255,214,0,.04);border:1px solid rgba(255,214,0,.12);border-radius:6px;padding:.5rem .75rem;margin-top:.3rem}
.btn-ia{background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:6px;color:var(--cyan);font-family:'Outfit',sans-serif;font-size:.72rem;font-weight:600;padding:.26rem .7rem;cursor:pointer;transition:all .2s;display:inline-flex;align-items:center;gap:.3rem;white-space:nowrap}
.btn-ia:hover{background:rgba(0,207,255,.15)}
.btn-ia:disabled{opacity:.45;cursor:not-allowed}
.ia-economia{color:#4dffa0;font-size:.73rem;margin-left:.3rem}

@media(max-width:600px){
  main{padding:1rem .8rem}
  .card-body{padding:.9rem}
  .fat-table th:nth-child(4),.fat-table td:nth-child(4){display:none}
  .fat-table th:nth-child(5),.fat-table td:nth-child(5){display:none}
  .drop-zone{flex-direction:column;padding:1.2rem}
}
</style>
<script src="js/app.js"></script>
</head>
<body>
<nav>
  <a href="dashboard.php" class="logo">
    <img src="../image/logo.png" width="28" height="28" alt="" style="object-fit:contain">
    <span class="logo-text">AQUA<span>IOT</span></span>
  </a>
  <div class="nav-r">
    <div class="upill">
      <div class="av"><?= $uInitial ?></div>
      <span style="font-size:.8rem;font-weight:600"><?= $uNome ?></span>
    </div>
    <a href="dashboard.php" class="nav-link">&#8592; Dashboard</a>
    <a href="historico.php" class="nav-link">&#128200; Hist&oacute;rico</a>
    <a href="ia.php" class="nav-link active">&#129504; IA</a>
    <a href="perfil.php" class="nav-link">&#128100; Perfil</a>
    <?php if($isAdmin): ?><a href="admin.php" class="nav-link">Admin</a><?php endif; ?>
    <button class="btn-out" onclick="doLogout()">Sair</button>
  </div>
</nav>

<main>
  <div>
    <div class="page-title">&#129504; IA &amp; Faturas</div>
    <div class="page-sub">Upload de fatura, hist&oacute;rico e diagn&oacute;stico inteligente por IA</div>
  </div>

  <!-- IA CONSUMO — ANÁLISE DE PADRÕES -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">🧠</div>
      <span class="hdr-title">Diagn&oacute;stico Inteligente de Consumo</span>
      <span style="font-size:.68rem;color:var(--muted);margin-left:auto">sem necessidade de fatura</span>
    </div>
    <div class="card-body">
      <p style="font-size:.78rem;color:var(--muted);margin-bottom:.9rem;line-height:1.5">
        A IA analisa o hist&oacute;rico operacional dos &uacute;ltimos meses — consumo do sensor, tempo de bomba, n&iacute;veis — e identifica padr&otilde;es, anomalias, sa&uacute;de das bombas e faz a previs&atilde;o do m&ecirc;s atual.
      </p>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;margin-bottom:.75rem">
        <div style="flex:1;min-width:180px">
          <label style="font-size:.7rem;color:var(--muted);display:block;margin-bottom:.3rem">Sistema</label>
          <select class="sys-sel" id="consumoSistema" style="margin:0"></select>
        </div>
        <div style="min-width:100px">
          <label style="font-size:.7rem;color:var(--muted);display:block;margin-bottom:.3rem">Per&iacute;odo</label>
          <select class="sys-sel" id="consumoMeses" style="margin:0">
            <option value="3">3 meses</option>
            <option value="6">6 meses</option>
            <option value="12" selected>12 meses</option>
          </select>
        </div>
        <button class="btn-ia" id="btnConsumoAnalisar" onclick="analisarConsumo(false)" style="height:36px;padding:.3rem 1rem;font-size:.82rem">
          🧠 Analisar
        </button>
        <button class="btn-ia" id="btnConsumoForcar" onclick="analisarConsumo(true)" style="height:36px;padding:.3rem .7rem;font-size:.72rem;opacity:.6" title="Forçar nova análise ignorando cache">
          ↺
        </button>
      </div>
      <div id="consumoStatus" style="font-size:.75rem;color:var(--muted);min-height:1.1rem"></div>
    </div>
  </div>

  <!-- RESULTADO DA ANÁLISE DE CONSUMO -->
  <div class="card" id="cardConsumoResult" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">📊</div>
      <span class="hdr-title" id="consumoResultTitulo">Resultado da Análise</span>
      <div id="consumoTendBadge" style="margin-left:auto"></div>
    </div>
    <div id="consumoResultBody" class="card-body">
    </div>
  </div>

  <!-- UPLOAD DE FATURA -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#128196;</div>
      <span class="hdr-title">Fatura da Concession&aacute;ria &mdash; An&aacute;lise por IA</span>
    </div>
    <div class="card-body">
      <p style="font-size:.78rem;color:var(--muted);margin-bottom:1rem;line-height:1.5">
        Fa&ccedil;a upload da sua fatura de &aacute;gua (PDF ou foto). A IA extrai os dados automaticamente e compara com o consumo medido pelos sensores.
      </p>

      <select class="sys-sel" id="fatSistema">
        <option value="">Selecione o sistema...</option>
      </select>

      <div class="drop-zone" id="dropZone" onclick="document.getElementById('dzInput').click()">
        <div class="dz-ico">&#128196;</div>
        <div class="dz-txt">
          <strong>Clique para selecionar</strong> ou arraste as faturas aqui<br>
          PDF, JPG, PNG ou WebP &mdash; m&aacute;x. 10 MB por arquivo &mdash; <strong>m&uacute;ltiplos arquivos permitidos</strong>
        </div>
        <input type="file" id="dzInput" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple onchange="onFilesSelected(this.files)">
      </div>

      <div id="uploadStatus" class="upload-status"></div>
      <button class="btn-upload" id="btnUpload" disabled onclick="doUpload()">
        &#129302; Analisar com IA
      </button>
    </div>
  </div>

  <!-- HISTÓRICO DE FATURAS -->
  <div class="card" id="cardFaturas" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">&#128200;</div>
      <span class="hdr-title">Hist&oacute;rico de Faturas</span>
      <span id="fatSistemaNome" style="font-size:.7rem;color:var(--muted);margin-left:auto"></span>
    </div>
    <div id="fatBody">
      <div class="empty-msg"><span class="spinner"></span> Carregando...</div>
    </div>
  </div>

  <!-- DIAGNÓSTICO IA -->
  <div class="card" id="cardAnalise" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">&#129504;</div>
      <span class="hdr-title">Diagn&oacute;stico IA &mdash; An&aacute;lise Profunda</span>
      <span id="analiseSistemaNome" style="font-size:.7rem;color:var(--muted);margin-left:auto"></span>
    </div>
    <div id="analiseBody">
      <div class="empty-msg">Clique em <strong>Diagnosticar</strong> em uma fatura para ver o diagn&oacute;stico completo.</div>
    </div>
  </div>
</main>

<script>
let _csrf = '';
let _sistemas = [];
let _selectedFiles = [];
let _fatCodigo = null;
let _analiseCache = {};

(async () => {
  const me = await fetch('api/?action=me', { credentials: 'include' }).then(r => r.json());
  if (!me.logged) { location.href = 'login.php'; return; }
  _csrf = me.csrf || '';
  loadSistemas();
})();

async function loadSistemas() {
  const d = await fetch('api/?action=meus_sistemas', { credentials: 'include' }).then(r => r.json());
  _sistemas = d.sistemas || [];

  const sel = document.getElementById('fatSistema');
  _sistemas.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.codigo;
    opt.textContent = (s.idtexto || s.sistema_nome || '#' + s.codigo) + (s.local ? ' — ' + s.local : '');
    sel.appendChild(opt);
  });
  syncConsumoSistema();

  if (_sistemas.length === 1) {
    sel.value = _sistemas[0].codigo;
    loadFaturas(_sistemas[0].codigo, _sistemas[0].idtexto || _sistemas[0].sistema_nome);
  }
  sel.addEventListener('change', () => {
    const s = _sistemas.find(x => x.codigo == sel.value);
    if (s) loadFaturas(s.codigo, s.idtexto || s.sistema_nome);
    document.getElementById('btnUpload').disabled = !(sel.value && _selectedFiles.length);
    // Sincroniza o select de consumo
    document.getElementById('consumoSistema').value = sel.value;
  });
}

async function doLogout() {
  await fetch('api/?action=logout', { method: 'POST', credentials: 'include', headers: { 'X-CSRF-Token': _csrf } });
  location.href = 'login.php';
}

// ── UPLOAD ──────────────────────────────────────────────────────────────────
const dz = document.getElementById('dropZone');
dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('drag'); });
dz.addEventListener('dragleave', () => dz.classList.remove('drag'));
dz.addEventListener('drop', e => {
  e.preventDefault(); dz.classList.remove('drag');
  if (e.dataTransfer.files.length) onFilesSelected(e.dataTransfer.files);
});

function onFilesSelected(fileList) {
  const status  = document.getElementById('uploadStatus');
  const btn     = document.getElementById('btnUpload');
  const allowed = ['application/pdf','image/jpeg','image/png','image/webp'];
  const valid = [], errors = [];
  for (const file of fileList) {
    if (!allowed.includes(file.type)) { errors.push(file.name + ': formato inválido'); continue; }
    if (file.size > 10 * 1024 * 1024) { errors.push(file.name + ': maior que 10 MB'); continue; }
    valid.push(file);
  }
  if (errors.length) {
    status.className = 'upload-status err';
    status.textContent = '❌ ' + errors.join(' | ');
    if (!valid.length) return;
  }
  _selectedFiles = valid;
  if (!errors.length) {
    status.className = 'upload-status ok';
    status.textContent = valid.length === 1
      ? '📎 ' + valid[0].name + ' (' + (valid[0].size / 1024).toFixed(0) + ' KB)'
      : '📎 ' + valid.length + ' arquivos selecionados (' + valid.map(f => f.name).join(', ') + ')';
  }
  btn.disabled = !(document.getElementById('fatSistema').value && valid.length);
}

async function doUpload() {
  const codigo = document.getElementById('fatSistema').value;
  if (!codigo || !_selectedFiles.length) return;

  const btn    = document.getElementById('btnUpload');
  const status = document.getElementById('uploadStatus');
  const total  = _selectedFiles.length;
  btn.disabled = true;
  status.className = 'upload-status';

  const results = { ok: [], err: [] };

  for (let i = 0; i < total; i++) {
    const file = _selectedFiles[i];
    btn.innerHTML = `<span class="spinner"></span> Analisando ${i + 1}/${total}...`;
    status.textContent = `Processando "${file.name}"... isso pode levar até 30 segundos.`;

    try {
      const fd = new FormData();
      fd.append('sistema_codigo', codigo);
      fd.append('fatura', file);
      const r = await fetch('api/?action=fatura_upload', {
        method: 'POST', credentials: 'include',
        headers: { 'X-CSRF-Token': _csrf },
        body: fd,
      }).then(r => r.json());

      if (r.ok) results.ok.push(fmtComp(r.competencia) || file.name);
      else       results.err.push(file.name + ': ' + (r.error || 'erro desconhecido'));
    } catch {
      results.err.push(file.name + ': erro de conexão');
    }
  }

  _selectedFiles = [];
  document.getElementById('dzInput').value = '';
  btn.disabled = false;
  btn.innerHTML = '🤖 Analisar com IA';

  if (results.ok.length && !results.err.length) {
    status.className = 'upload-status ok';
    status.textContent = '✅ ' + results.ok.length + ' fatura(s) processada(s): ' + results.ok.join(', ');
  } else if (results.ok.length && results.err.length) {
    status.className = 'upload-status';
    status.innerHTML = `<span style="color:var(--green)">✅ ${results.ok.join(', ')}</span> &nbsp;|&nbsp; <span style="color:#ff8080">❌ ${results.err.join(' | ')}</span>`;
  } else {
    status.className = 'upload-status err';
    status.textContent = '❌ ' + results.err.join(' | ');
  }

  const s = _sistemas.find(x => x.codigo == codigo);
  loadFaturas(codigo, s ? (s.idtexto || s.sistema_nome) : '');
}

// ── HISTÓRICO DE FATURAS ─────────────────────────────────────────────────────
async function loadFaturas(codigo, nome) {
  _fatCodigo = codigo;
  const card = document.getElementById('cardFaturas');
  const body = document.getElementById('fatBody');
  document.getElementById('fatSistemaNome').textContent = nome || '';
  card.style.display = 'block';
  body.innerHTML = '<div class="empty-msg"><span class="spinner"></span> Carregando...</div>';

  try {
    const d = await fetch('api/?action=fatura_listar&sistema=' + codigo, { credentials: 'include' }).then(r => r.json());
    const faturas = d.faturas || [];

    if (!faturas.length) {
      body.innerHTML = '<div class="empty-msg">Nenhuma fatura enviada ainda para este sistema.</div>';
      return;
    }

    faturas.forEach(f => {
      if (f.ia_analise_json) _analiseCache[`${codigo}|${f.competencia}`] = f.ia_analise_json;
    });

    body.innerHTML = '<table class="fat-table"><thead><tr>'
      + '<th>Competência</th><th>Consumo</th><th>Tarifa m³</th><th>Valor Total</th><th>Vencimento</th><th>Insights IA</th><th></th>'
      + '</tr></thead><tbody>'
      + faturas.map(f => {
          const comp   = fmtComp(f.competencia);
          const cons   = f.consumo_m3  != null ? parseFloat(f.consumo_m3).toLocaleString('pt-BR') + ' m³' : '—';
          const tarifa = f.tarifa_m3   != null ? 'R$ ' + parseFloat(f.tarifa_m3).toLocaleString('pt-BR', {minimumFractionDigits:2}) : '—';
          const val    = f.valor_total != null ? 'R$ ' + parseFloat(f.valor_total).toLocaleString('pt-BR', {minimumFractionDigits:2}) : '—';
          const venc   = f.vencimento  ? fmtDate(f.vencimento) : '—';
          let diverg = '';
          if (f.divergencia_pct != null) {
            const p = parseFloat(f.divergencia_pct);
            const cls = p < 3 ? 'ok' : p < 8 ? 'warn' : 'bad';
            diverg = `<span class="diverg ${cls}">&#9650;${p.toFixed(1)}% vs sensor</span> `;
          }
          const resumo = f.ia_resumo ? `<div class="ia-resumo">&#129302; ${esc(f.ia_resumo)}</div>` : '';
          const jaAnalisado = !!f.ia_analise_json;
          const btnLbl = jaAnalisado ? '&#129504; Ver diagn&oacute;stico' : '&#129504; Diagnosticar';
          return `<tr>
            <td><span class="comp-badge">${esc(comp)}</span></td>
            <td class="val-amarelo">${esc(cons)}</td>
            <td style="font-family:'JetBrains Mono',monospace;font-size:.75rem;color:var(--muted)">${esc(tarifa)}</td>
            <td class="val-verde">${esc(val)}</td>
            <td>${esc(venc)}</td>
            <td>${diverg}${resumo}</td>
            <td style="white-space:nowrap"><button class="btn-ia" onclick="showAnalise(${codigo},'${f.competencia}')">${btnLbl}</button></td>
          </tr>`;
        }).join('')
      + '</tbody></table>';
  } catch {
    body.innerHTML = '<div class="empty-msg">Erro ao carregar faturas.</div>';
  }
}

// ── ANÁLISE IA ───────────────────────────────────────────────────────────────
async function showAnalise(codigo, competencia) {
  const card     = document.getElementById('cardAnalise');
  const body     = document.getElementById('analiseBody');
  const nameSpan = document.getElementById('analiseSistemaNome');
  const s        = _sistemas.find(x => x.codigo == codigo);
  nameSpan.textContent = (s ? (s.idtexto || s.sistema_nome) : '') + ' — ' + fmtComp(competencia);
  card.style.display = 'block';
  card.scrollIntoView({ behavior: 'smooth', block: 'start' });

  const key = `${codigo}|${competencia}`;
  if (_analiseCache[key]) { renderAnalise(body, _analiseCache[key], competencia); return; }

  body.innerHTML = '<div class="empty-msg"><span class="spinner"></span> Computando resumo operacional...</div>';

  fetch('api/?action=resumo_mensal_computar', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrf },
    body: JSON.stringify({ sistema_codigo: parseInt(codigo), competencia }),
  }).catch(() => {});

  body.innerHTML = '<div class="empty-msg"><span class="spinner"></span> Consultando IA &mdash; pode levar at&eacute; 30s...</div>';

  try {
    const ar = await fetch('api/?action=fatura_analisar', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrf },
      body: JSON.stringify({ sistema_codigo: parseInt(codigo), competencia }),
    }).then(r => r.json());

    if (ar.ok && ar.analise) {
      _analiseCache[key] = ar.analise;
      renderAnalise(body, ar.analise, competencia);
      document.querySelectorAll('.btn-ia').forEach(btn => {
        if (btn.getAttribute('onclick') === `showAnalise(${codigo},'${competencia}')`) {
          btn.innerHTML = '&#129504; Ver diagn&oacute;stico';
        }
      });
    } else {
      body.innerHTML = `<div class="empty-msg" style="color:#ff8080">&#9888; ${esc(ar.error || 'Erro na análise IA.')}</div>`;
    }
  } catch {
    body.innerHTML = '<div class="empty-msg" style="color:#ff8080">&#9888; Erro de conexão. Tente novamente.</div>';
  }
}

function renderAnalise(container, a, competencia) {
  const riskMap = {
    nenhum: { cls: 'risk-nenhum', lbl: '&#128994; Sem risco detectado' },
    baixo:  { cls: 'risk-baixo',  lbl: '&#128309; Risco baixo' },
    medio:  { cls: 'risk-medio',  lbl: '&#128992; Risco m&eacute;dio' },
    alto:   { cls: 'risk-alto',   lbl: '&#128308; RISCO ALTO' },
  };
  const risk = riskMap[a.risco_vazamento] || riskMap.nenhum;

  const recomHtml = (a.recomendacoes || []).length
    ? `<ul class="ia-recom-list">${a.recomendacoes.map(r => `<li>${esc(r)}</li>`).join('')}</ul>`
    : '<span style="font-size:.78rem;color:var(--muted)">Nenhuma recomendação específica para este período.</span>';

  let levelHtml = '';
  if (a.sugestao_nivel_min_sup != null || a.sugestao_nivel_max_sup != null) {
    const econ = a.economia_estimada_pct != null
      ? `<span class="ia-economia">&#8776; ${parseFloat(a.economia_estimada_pct).toFixed(1)}% economia estimada</span>` : '';
    levelHtml = `
      <div class="ia-sec">Ajuste sugerido &mdash; n&iacute;vel tanque superior</div>
      <div class="ia-level-row">
        <span style="color:var(--muted)">M&iacute;nimo sugerido:</span>
        <span class="ia-chip sug">${a.sugestao_nivel_min_sup ?? '—'}%</span>
        <span style="color:var(--muted);margin:0 .2rem">&middot;</span>
        <span style="color:var(--muted)">M&aacute;ximo sugerido:</span>
        <span class="ia-chip sug">${a.sugestao_nivel_max_sup ?? '—'}%</span>
        ${econ}
      </div>`;
  }

  const divHtml = a.divergencia_analise && a.divergencia_analise !== 'Sem divergencia significativa'
    ? `<div class="ia-sec">Diverg&ecirc;ncia detectada</div><div class="ia-diverg">${esc(a.divergencia_analise)}</div>`
    : '';

  container.innerHTML = `
    <div class="ia-panel">
      <div class="ia-panel-hdr">
        <span class="risk-badge ${risk.cls}">${risk.lbl}</span>
        <span style="font-size:.68rem;color:var(--muted);margin-left:auto">Compet&ecirc;ncia: ${esc(fmtComp(competencia))}</span>
      </div>
      <div class="ia-sec">Resumo do diagn&oacute;stico</div>
      <div class="ia-resumo-deep">${esc(a.resumo || '—')}</div>
      ${divHtml}
      <div class="ia-sec">Recomenda&ccedil;&otilde;es</div>
      ${recomHtml}
      ${levelHtml}
      <div style="margin-top:.9rem;font-size:.65rem;color:var(--muted)">
        &#129302; An&aacute;lise gerada por IA &mdash; use como suporte &agrave; decis&atilde;o, n&atilde;o como diagn&oacute;stico definitivo.
      </div>
    </div>`;
}

// ── ANÁLISE DE CONSUMO ───────────────────────────────────────────────────────

async function analisarConsumo(forcar = false) {
  const codigo = document.getElementById('consumoSistema').value;
  const meses  = +document.getElementById('consumoMeses').value;
  if (!codigo) { toast('Selecione um sistema.', 'error'); return; }

  const btn    = document.getElementById('btnConsumoAnalisar');
  const status = document.getElementById('consumoStatus');
  const card   = document.getElementById('cardConsumoResult');

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Analisando...';
  status.textContent = forcar
    ? '🔄 Gerando nova análise — pode levar até 30s...'
    : '🧠 Consultando IA — pode levar até 30s...';

  try {
    const r = await fetch('api/?action=ia_consumo_analisar', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrf },
      body: JSON.stringify({ sistema_codigo: +codigo, meses, forcar }),
    }).then(r => r.json());

    btn.disabled = false;
    btn.innerHTML = '🧠 Analisar';

    if (!r.ok) {
      status.textContent = '❌ ' + (r.error || 'Erro desconhecido');
      return;
    }

    const s = _sistemas.find(x => x.codigo == codigo);
    const nome = s ? (s.idtexto || s.sistema_nome) : '#' + codigo;
    status.textContent = r.cache
      ? `✓ Análise em cache — ${r.meses_analisados ?? meses} meses`
      : `✓ Nova análise concluída — ${r.meses_analisados ?? meses} meses analisados`;

    renderConsumoAnalise(r.analise, nome, r.meses_analisados ?? meses);
    card.style.display = 'block';
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });

  } catch (e) {
    btn.disabled = false;
    btn.innerHTML = '🧠 Analisar';
    status.textContent = '❌ Erro de conexão. Tente novamente.';
  }
}

function renderConsumoAnalise(a, nomeSistema, mesesAnalisados) {
  // Título
  document.getElementById('consumoResultTitulo').textContent =
    `Diagnóstico — ${nomeSistema} — ${mesesAnalisados} meses`;

  // Badge tendência
  const tendMap = {
    crescente:   { cls: 'tend-crescente',  ico: '↗', lbl: 'Consumo crescente' },
    estavel:     { cls: 'tend-estavel',    ico: '→', lbl: 'Consumo estável'   },
    decrescente: { cls: 'tend-decrescente',ico: '↘', lbl: 'Consumo caindo'    },
  };
  const tend = tendMap[a.tendencia_consumo] || tendMap.estavel;
  document.getElementById('consumoTendBadge').innerHTML =
    `<span class="tend-badge ${tend.cls}">${tend.ico} ${tend.lbl}</span>`;

  const body = document.getElementById('consumoResultBody');

  // ── Resumo geral ──────────────────────────────────────────────────────────
  let html = `<div class="ia-sec">Resumo geral</div>
    <div class="ia-resumo-deep">${esc(a.resumo_geral || '—')}</div>`;

  // ── Previsão do mês atual ─────────────────────────────────────────────────
  if (a.previsao_mes_atual) {
    const p = a.previsao_mes_atual;
    const m3 = p.consumo_estimado_m3 != null
      ? parseFloat(p.consumo_estimado_m3).toLocaleString('pt-BR', {maximumFractionDigits:1}) + ' m³' : '—';
    const brl = p.valor_estimado_brl != null
      ? 'R$ ' + parseFloat(p.valor_estimado_brl).toLocaleString('pt-BR', {minimumFractionDigits:2}) : null;
    const confMap = { alta: '🟢 Alta', media: '🟡 Média', baixa: '🔴 Baixa' };
    html += `<div class="ia-sec">Previsão — mês atual</div>
      <div class="previsao-box">
        <div>
          <div class="prev-label">Consumo estimado</div>
          <div class="prev-val">${esc(m3)}</div>
        </div>
        ${brl ? `<div><div class="prev-label">Valor estimado</div><div class="prev-val" style="font-size:1.1rem;color:var(--green)">${esc(brl)}</div></div>` : ''}
        <div style="flex:1">
          <div style="font-size:.72rem;color:var(--muted);margin-bottom:.25rem">Confiança: <strong>${confMap[p.confianca] || p.confianca}</strong></div>
          <div style="font-size:.72rem;color:var(--muted)">${esc(p.base || '')}</div>
        </div>
      </div>`;
  }

  // ── Saúde das bombas ──────────────────────────────────────────────────────
  const bombas = (a.saude_bombas || []).filter(b => b && b.bomba);
  if (bombas.length) {
    html += `<div class="ia-sec">Saúde das bombas</div><div class="bomba-grid">`;
    bombas.forEach(b => {
      const stMap = { otima: '● Ótima', normal: '● Normal', atencao: '▲ Atenção', critico: '✖ Crítico' };
      html += `<div class="bomba-card">
        <div><span class="bomba-status ${b.status || 'normal'}">${stMap[b.status] || b.status}</span></div>
        <div style="font-size:.78rem;font-weight:700;margin-bottom:.2rem">Bomba ${b.bomba}</div>
        <div style="font-size:.72rem;color:var(--muted);line-height:1.4">${esc(b.descricao || '—')}</div>
      </div>`;
    });
    html += `</div>`;
  }

  // ── Diagnósticos ─────────────────────────────────────────────────────────
  const diags = a.diagnosticos || [];
  if (diags.length) {
    html += `<div class="ia-sec">Diagnósticos</div><div class="consumo-grid">`;
    diags.forEach(d => {
      const sev = d.severidade || 'info';
      const tipoIcon = { consumo:'💧', bomba:'⚙️', nivel:'📊', vazamento:'🚨', eficiencia:'⚡', sazonalidade:'📅' };
      html += `<div class="diag-card ${sev}">
        <div class="diag-tipo">${tipoIcon[d.tipo] || '•'} ${esc(d.tipo || '')}</div>
        <div class="diag-titulo">${esc(d.titulo || '')}</div>
        <div class="diag-desc">${esc(d.descricao || '')}</div>
      </div>`;
    });
    html += `</div>`;
  }

  // ── Padrões detectados ────────────────────────────────────────────────────
  const padroes = a.padroes || [];
  if (padroes.length) {
    html += `<div class="ia-sec">Padrões detectados</div>
      <ul class="ia-recom-list">${padroes.map(p => `<li>${esc(p)}</li>`).join('')}</ul>`;
  }

  // ── Recomendações ─────────────────────────────────────────────────────────
  const recs = a.recomendacoes || [];
  if (recs.length) {
    html += `<div class="ia-sec">Recomendações</div>
      <ul class="ia-recom-list">${recs.map(r => `<li>${esc(r)}</li>`).join('')}</ul>`;
  }

  html += `<div style="margin-top:1rem;font-size:.65rem;color:var(--muted)">
    🤖 Análise gerada por IA com base nos dados dos sensores — use como suporte à decisão.
  </div>`;

  body.innerHTML = html;
}

// Preenche o select de consumo com os mesmos sistemas do select de fatura
function syncConsumoSistema() {
  const src  = document.getElementById('fatSistema');
  const dest = document.getElementById('consumoSistema');
  dest.innerHTML = '<option value="">Selecione o sistema...</option>';
  for (const opt of src.options) {
    if (opt.value) dest.appendChild(opt.cloneNode(true));
  }
  // Se só há um sistema, seleciona automaticamente
  if (_sistemas.length === 1) dest.value = _sistemas[0].codigo;
}

// fmtComp, fmtDate, esc — definidas em js/app.js
</script>
</body>
</html>