<?php
/**
 * Portal Parceiro (F3 + F5.1 white label) — login + equipamentos, keys, uso e docs.
 */
require_once __DIR__ . '/includes/asset_version.php';
$portalSlug = isset($_GET['p']) ? preg_replace('/[^a-z0-9_-]/i', '', (string) $_GET['p']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AquaIOT — Portal Parceiro</title>
<link id="portalFavicon" rel="icon" href="data:,">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<style>
:root{
  --wl-primary:#00b4ff;
  --wl-secondary:#005fa3;
  --wl-bg:rgba(7,17,29,.72);
  --wl-card:rgba(10,22,38,.94);
  --wl-text:#e8eef5;
  --wl-muted:#8aa0b8;
  --wl-rim:rgba(0,180,255,.18);
}
body{background:var(--wl-bg);color:var(--wl-text);font-family:'Inter',sans-serif;min-height:100vh;margin:0}
body.wl-light{--wl-bg:#f4f7fb;--wl-card:#fff;--wl-text:#1a2b3c;--wl-muted:#5a6f82;--wl-rim:#d7e2ec}
nav{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.4rem;border-bottom:1px solid var(--wl-rim);background:var(--wl-card);backdrop-filter:blur(12px);position:sticky;top:0;z-index:10}
.brand-link{display:flex;align-items:center;gap:.65rem;text-decoration:none;color:var(--wl-text);font-weight:800;letter-spacing:.04em}
.brand-link img{max-height:36px;max-width:160px;object-fit:contain}
.brand-link .name span{color:var(--wl-primary)}
.wrap{max-width:1100px;margin:0 auto;padding:1.5rem 1.2rem 3rem}
.card{background:var(--wl-card);border:1px solid var(--wl-rim);border-radius:12px;padding:1.15rem 1.25rem;box-shadow:0 8px 28px rgba(0,0,0,.12)}
.login-wrap{min-height:calc(100vh - 64px);display:flex;align-items:center;justify-content:center;padding:2rem}
.login-card{width:100%;max-width:400px}
.login-logo{display:none;text-align:center;margin-bottom:1rem}
.login-logo img{max-height:56px;max-width:220px;object-fit:contain}
h1{font-size:1.35rem;margin:0 0 .35rem}
.sub{color:var(--wl-muted);font-size:.82rem;margin:0 0 1.4rem}
label{display:block;font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--wl-muted);margin-bottom:.35rem}
input{width:100%;background:rgba(6,14,26,.92);border:1px solid var(--wl-rim);border-radius:8px;padding:.75rem .9rem;color:var(--wl-text);font:inherit;margin-bottom:.85rem;outline:none}
body.wl-light input{background:#fff;color:#1a2b3c}
input:focus{border-color:var(--wl-primary)}
.btn{border:none;border-radius:8px;padding:.7rem 1rem;font:inherit;font-weight:700;cursor:pointer;background:linear-gradient(135deg,var(--wl-secondary),var(--wl-primary));color:#fff}
.btn:disabled{opacity:.5;cursor:not-allowed}
.btn-ghost{background:transparent;border:1px solid var(--wl-rim);color:var(--wl-muted)}
.err{display:none;background:rgba(240,68,90,.1);border:1px solid rgba(240,68,90,.3);color:#f88;padding:.65rem .8rem;border-radius:8px;font-size:.8rem;margin-top:.5rem}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.65rem;margin-bottom:1rem}
.kpi{background:var(--wl-card);border:1px solid var(--wl-rim);border-radius:10px;padding:.75rem}
.kpi b{display:block;font-size:1.2rem;margin-top:.2rem}
.kpi span{font-size:.62rem;color:var(--wl-muted);text-transform:uppercase;letter-spacing:.04em}
.panel{margin-bottom:1rem}
.panel h2{font-size:.9rem;margin:0 0 .65rem}
table{width:100%;border-collapse:collapse;font-size:.78rem}
td,th{padding:.4rem 0;border-bottom:1px solid rgba(128,128,128,.15);text-align:left}
code{font-family:'JetBrains Mono',monospace;font-size:.72rem;color:var(--wl-primary)}
.badge{display:inline-block;padding:.15rem .45rem;border-radius:999px;font-size:.65rem;background:color-mix(in srgb,var(--wl-primary) 18%,transparent);color:var(--wl-primary);border:1px solid color-mix(in srgb,var(--wl-primary) 35%,transparent)}
.badge.sandbox{background:rgba(245,166,35,.12);color:#f5a623;border-color:rgba(245,166,35,.3)}
#app{display:none}
.top-paths{font-size:.72rem;color:var(--wl-muted);line-height:1.6}
.portal-footer{text-align:center;padding:1.25rem 1rem 2rem;font-size:.72rem;color:var(--wl-muted)}
.portal-footer a{color:var(--wl-primary);text-decoration:none}
.portal-footer a:hover{text-decoration:underline}
#supportLine{display:none;margin-top:.35rem}
</style>
</head>
<body>
<nav>
  <a class="brand-link" id="brandLink" href="portal-parceiro.php<?= $portalSlug !== '' ? ('?p=' . htmlspecialchars($portalSlug, ENT_QUOTES)) : '' ?>">
    <img id="brandLogoImg" alt="" style="display:none">
    <span class="name" id="brandText">AQUA<span>IOT</span> · Parceiros</span>
  </a>
  <div id="navRight"></div>
</nav>

<div id="loginView" class="login-wrap">
  <div class="card login-card">
    <div class="login-logo" id="loginLogoWrap"><img id="loginLogoImg" alt=""></div>
    <h1 id="loginTitle">Portal Parceiro</h1>
    <p class="sub" id="loginSub">Equipamentos, API keys, uso e documentação</p>
    <label>E-mail</label>
    <input type="email" id="email" autocomplete="username" placeholder="voce@empresa.com">
    <label>Senha</label>
    <input type="password" id="senha" autocomplete="current-password" placeholder="••••••••">
    <button class="btn" style="width:100%" id="btnLogin" type="button">Entrar</button>
    <div class="err" id="loginErr"></div>
  </div>
</div>

<div id="app" class="wrap">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
    <div>
      <h1 id="titulo">Portal</h1>
      <p class="sub" id="subtitulo" style="margin:0"></p>
    </div>
    <span class="badge" id="ambBadge">live</span>
  </div>
  <div class="grid">
    <div class="kpi"><span>Equipamentos</span><b id="kSys">—</b></div>
    <div class="kpi"><span>API Keys</span><b id="kKeys">—</b></div>
    <div class="kpi"><span>Req 24h</span><b id="kReq">—</b></div>
  </div>
  <div class="card panel">
    <h2>Equipamentos autorizados</h2>
    <div id="sysBox">Carregando…</div>
  </div>
  <div class="card panel">
    <h2>API Keys <span style="font-weight:500;color:var(--wl-muted);font-size:.72rem">(prefixo apenas — secrets só no admin)</span></h2>
    <div id="keyBox">Carregando…</div>
  </div>
  <div class="card panel">
    <h2>Uso API (24h)</h2>
    <div class="top-paths" id="usageBox">Carregando…</div>
  </div>
  <div class="card panel">
    <h2>Webhooks</h2>
    <div id="whBox">Carregando…</div>
  </div>
  <div class="card panel">
    <h2>Documentação</h2>
    <p class="sub" style="margin:0">Base API: <code>/aquaiot-v2/api/v1</code></p>
    <p style="margin:.75rem 0 .4rem">
      <a class="btn" href="docs/" target="_blank" rel="noopener" style="display:inline-block;text-decoration:none">
        Abrir docs interactivas (Try it out)
      </a>
    </p>
    <p style="margin:.6rem 0 0;font-size:.8rem;color:var(--wl-muted)">
      Cole a API key em <strong>Authorize</strong> e teste os endpoints no browser.
    </p>
    <p style="margin:.6rem 0 0;font-size:.8rem">
      <a href="#" id="linkGuiaIntegrador" style="color:var(--wl-primary)">Guia do integrador</a>
      ·
      <a href="docs/api-v1-curl.md" target="_blank" rel="noopener" style="color:var(--wl-primary)">Exemplos cURL</a>
      ·
      <a href="docs/api-v1-openapi.yaml" target="_blank" rel="noopener" style="color:var(--wl-primary)">OpenAPI YAML</a>
    </p>
  </div>
</div>

<footer class="portal-footer">
  <div id="poweredBy"><a href="https://aquaiot.com.br" target="_blank" rel="noopener">Powered by AquaIOT</a></div>
  <div id="supportLine"></div>
</footer>

<script src="assets/js/aq-md-guide.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script>
const API = 'api/';
const PORTAL_SLUG = <?= json_encode($portalSlug, JSON_UNESCAPED_UNICODE) ?>;
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));}

function applyBranding(b){
  if (!b) return;
  const root = document.documentElement;
  if (b.cor_primaria) root.style.setProperty('--wl-primary', b.cor_primaria);
  if (b.cor_secundaria) root.style.setProperty('--wl-secondary', b.cor_secundaria);
  if (b.cor_fundo) root.style.setProperty('--wl-bg', b.cor_fundo);
  if (b.cor_texto) root.style.setProperty('--wl-text', b.cor_texto);
  document.body.classList.toggle('wl-light', b.tema === 'light');

  const nome = b.nome_produto || 'Portal';
  document.title = nome + ' — Portal';
  document.getElementById('loginTitle').textContent = nome;
  document.getElementById('loginSub').textContent = 'Acesso à API e equipamentos autorizados';

  const brandText = document.getElementById('brandText');
  const logoNav = document.getElementById('brandLogoImg');
  const logoLogin = document.getElementById('loginLogoImg');
  const loginWrap = document.getElementById('loginLogoWrap');
  const logoSrc = b.logo_login_url || b.logo_url;

  if (logoSrc) {
    logoNav.src = logoSrc;
    logoNav.alt = nome;
    logoNav.style.display = 'block';
    brandText.style.display = 'none';
    logoLogin.src = logoSrc;
    logoLogin.alt = nome;
    loginWrap.style.display = 'block';
  } else {
    logoNav.style.display = 'none';
    brandText.style.display = '';
    brandText.innerHTML = esc(nome);
    loginWrap.style.display = 'none';
  }

  if (b.favicon_url) {
    const fav = document.getElementById('portalFavicon');
    fav.href = b.favicon_url;
  }

  const powered = document.getElementById('poweredBy');
  powered.style.display = Number(b.powered_by_aquaiot) === 0 ? 'none' : '';

  const support = document.getElementById('supportLine');
  const bits = [];
  if (b.support_email) bits.push('<a href="mailto:' + esc(b.support_email) + '">' + esc(b.support_email) + '</a>');
  if (b.support_url) bits.push('<a href="' + esc(b.support_url) + '" target="_blank" rel="noopener">Suporte</a>');
  if (bits.length) {
    support.style.display = 'block';
    support.innerHTML = bits.join(' · ');
  }
}

async function apiGet(action){
  const r = await fetch(API + '?action=' + action, { credentials:'include' });
  return r.json();
}
async function apiPost(action, body){
  const r = await fetch(API + '?action=' + action, {
    method:'POST', credentials:'include',
    headers:{ 'Content-Type':'application/json' },
    body: JSON.stringify(body||{})
  });
  return r.json();
}

async function loadPublicBranding(){
  if (!PORTAL_SLUG) return;
  try {
    const d = await apiGet('parceiro_portal_branding_public&slug=' + encodeURIComponent(PORTAL_SLUG));
    if (d && d.branding) applyBranding(d.branding);
  } catch (e) { /* ignore */ }
}

async function boot(){
  await loadPublicBranding();
  const me = await apiGet('parceiro_portal_me');
  if (me && me.ok) { showApp(me); return; }
  document.getElementById('loginView').style.display='flex';
  document.getElementById('app').style.display='none';
}

async function doLogin(){
  const err = document.getElementById('loginErr');
  err.style.display='none';
  const btn = document.getElementById('btnLogin');
  btn.disabled = true;
  const d = await apiPost('parceiro_portal_login', {
    email: document.getElementById('email').value.trim(),
    senha: document.getElementById('senha').value
  });
  btn.disabled = false;
  if (d.error) { err.textContent = d.error; err.style.display='block'; return; }
  const me = await apiGet('parceiro_portal_me');
  if (me.ok) showApp(me);
}

async function doLogout(){
  await apiPost('parceiro_portal_logout', {});
  location.href = PORTAL_SLUG ? ('portal-parceiro.php?p=' + encodeURIComponent(PORTAL_SLUG)) : 'portal-parceiro.php';
}

async function showApp(me){
  if (me.branding) applyBranding(me.branding);
  document.getElementById('loginView').style.display='none';
  document.getElementById('app').style.display='block';
  document.getElementById('titulo').textContent = (me.branding && me.branding.nome_produto) || me.parceiro.nome;
  document.getElementById('subtitulo').textContent = me.usuario.nome + ' · ' + me.usuario.email + ' · ' + me.parceiro.slug;
  const badge = document.getElementById('ambBadge');
  badge.textContent = me.parceiro.ambiente || 'live';
  badge.className = 'badge' + (me.parceiro.ambiente === 'sandbox' ? ' sandbox' : '');
  document.getElementById('navRight').innerHTML = '<button class="btn btn-ghost" type="button" onclick="doLogout()">Sair</button>';
  document.getElementById('kSys').textContent = me.resumo?.sistemas ?? '—';
  document.getElementById('kKeys').textContent = me.resumo?.api_keys ?? '—';
  document.getElementById('kReq').textContent = me.resumo?.req_24h ?? '—';

  const [sys, keys, usage, wh] = await Promise.all([
    apiGet('parceiro_portal_systems'),
    apiGet('parceiro_portal_api_keys'),
    apiGet('parceiro_portal_usage&hours=24'),
    apiGet('parceiro_portal_webhooks'),
  ]);

  const systems = sys.systems || [];
  document.getElementById('sysBox').innerHTML = systems.length
    ? `<table>${systems.map(s=>`<tr><td><strong>${s.codigo}</strong> ${esc(s.alias||'')}</td><td>${esc(s.tipo_hardware||'')}</td><td>${esc(s.condominio_nome||'')}</td><td>${s.sandbox?'<span class="badge sandbox">sandbox</span>':''}</td></tr>`).join('')}</table>`
    : '<span style="color:var(--wl-muted)">Nenhum equipamento</span>';

  const ks = keys.keys || [];
  document.getElementById('keyBox').innerHTML = ks.length
    ? `<table>${ks.map(k=>`<tr><td><code>${esc(k.key_prefix)}…</code></td><td>${esc(k.nome)}</td><td>${esc(k.ambiente)}</td><td>${k.revogado_em?'revogada':(k.ultimo_uso_em||'—')}</td></tr>`).join('')}</table>`
    : '<span style="color:var(--wl-muted)">Nenhuma key</span>';

  const top = usage.top_paths || [];
  const total = (usage.series||[]).reduce((a,b)=>a+(+b.n||0),0);
  document.getElementById('usageBox').innerHTML =
    `Total: <strong>${total}</strong><br>` +
    (top.length ? top.map(p=>`<code>${esc(p.path)}</code> · ${p.n}`).join('<br>') : 'Sem pedidos no período');

  const whs = wh.webhooks || [];
  document.getElementById('whBox').innerHTML = whs.length
    ? `<table>${whs.map(w=>`<tr><td style="word-break:break-all">${esc(w.url)}</td><td>${(w.eventos||[]).map(esc).join(', ')}</td><td>${Number(w.ativo)?'activo':'off'}</td></tr>`).join('')}</table>`
    : '<span style="color:var(--wl-muted)">Nenhum webhook</span>';
}

document.getElementById('btnLogin').addEventListener('click', doLogin);
document.getElementById('senha').addEventListener('keydown', e => { if (e.key==='Enter') doLogin(); });
document.getElementById('linkGuiaIntegrador').addEventListener('click', function (e) {
  e.preventDefault();
  if (window.AqMdGuide) {
    AqMdGuide.open({
      url: 'docs/API-PARCEIROS-GUIA.md',
      title: 'Guia do integrador — Partner API',
      theme: document.body.classList.contains('wl-light') ? 'light' : 'dark'
    });
  }
});
boot();
</script>
</body>
</html>
