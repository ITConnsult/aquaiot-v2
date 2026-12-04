<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/asset_version.php';
$wlSlug = isset($_GET['p']) ? preg_replace('/[^a-z0-9_-]/i', '', (string) $_GET['p']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AquaIOT — Área do Cliente</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=5">
<link id="wlFavicon" rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=5">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/aquaiot-base.css?v=<?= AQV2_BASE_CSS_VER ?>">
<style>
body{background:rgba(7,17,29,.62);color:var(--txt);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column}

/* NAV */
nav{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.6rem;border-bottom:1px solid rgba(0,180,255,.07);background:rgba(6,15,24,.95);backdrop-filter:blur(12px);position:sticky;top:0;z-index:10}
.logo{display:flex;align-items:center;gap:.6rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:800;letter-spacing:.04em;color:var(--txt)}
.logo-text span{color:var(--cyan)}
nav a.back{color:var(--txt2);font-size:.82rem;text-decoration:none;transition:color .2s;display:flex;align-items:center;gap:.3rem}
nav a.back:hover{color:var(--cyan)}

/* WRAP */
.wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem;position:relative}
.wrap::before{content:'';position:fixed;top:-20vh;left:-10vw;width:60vw;height:60vh;background:radial-gradient(ellipse,rgba(0,100,200,.06) 0%,transparent 70%);pointer-events:none}

/* CARD */
.card{
  background:rgba(14,32,53,.52);
  backdrop-filter:blur(20px);
  -webkit-backdrop-filter:blur(20px);
  border:1px solid rgba(0,180,255,.18);
  border-radius:14px;padding:2.5rem;width:100%;max-width:400px;
  box-shadow:0 0 80px rgba(0,100,200,.12),0 24px 48px rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.05);
  position:relative
}
.card-logo{display:flex;align-items:center;justify-content:center;margin-bottom:1.8rem}
.card-logo img{width:52px;height:52px;object-fit:contain}
.card h1{font-size:1.5rem;font-weight:800;text-align:center;margin-bottom:.3rem;letter-spacing:-.02em}
.card p.sub{color:var(--txt2);font-size:.82rem;margin-bottom:2rem;text-align:center}

/* FORM */
.form-group{margin-bottom:1rem}
label{display:block;font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt2);margin-bottom:.4rem}
input[type=email],input[type=password],#codigo2fa{
  width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);
  border-radius:8px;padding:.8rem 1rem;color:var(--txt);
  font-family:'Inter',sans-serif;font-size:.9rem;outline:none;transition:border-color .2s
}
input:focus{border-color:var(--cyan);background:rgba(0,180,255,.03)}
input::placeholder{color:var(--txt3)}

/* BTN */
.btn-login{
  width:100%;margin-top:1.4rem;padding:.9rem;
  background:linear-gradient(135deg,#005fa3,var(--cyan));
  border:none;border-radius:9px;color:#fff;
  font-family:'Inter',sans-serif;font-size:.9rem;font-weight:700;
  cursor:pointer;letter-spacing:.02em;transition:opacity .2s,transform .15s
}
.btn-login:hover{opacity:.9;transform:translateY(-1px)}
.btn-login:disabled{opacity:.5;cursor:not-allowed;transform:none}

/* ERROR */
.error-msg{
  background:rgba(240,68,90,.08);border:1px solid rgba(240,68,90,.22);
  border-radius:8px;padding:.72rem 1rem;color:#f47f8a;
  font-size:.8rem;margin-top:.8rem;display:none
}

/* DIVIDER */
.divider{text-align:center;margin-top:1.8rem;font-size:.78rem;color:var(--txt2)}
.divider a{color:var(--cyan);text-decoration:none}
.divider a:hover{text-decoration:underline}
/* ESQUECI SENHA */
.forgot-link{display:block;text-align:right;margin-top:.3rem;font-size:.72rem;color:var(--txt2);text-decoration:none;transition:color .2s;cursor:pointer}
.forgot-link:hover{color:var(--cyan)}
.forgot-box{display:none;margin-top:1.2rem;border-top:1px solid rgba(0,180,255,.08);padding-top:1.1rem}
.forgot-box p{font-size:.8rem;color:var(--txt2);margin-bottom:.7rem;line-height:1.5}
.forgot-box input[type=email]{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:8px;padding:.75rem 1rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.88rem;outline:none;transition:border-color .2s}
.forgot-box input[type=email]:focus{border-color:var(--cyan)}
.btn-forgot{width:100%;margin-top:.75rem;padding:.75rem;background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.2);border-radius:8px;color:var(--cyan);font-family:'Inter',sans-serif;font-size:.85rem;font-weight:600;cursor:pointer;transition:all .2s}
.btn-forgot:hover{background:rgba(0,180,255,.14)}
.btn-forgot:disabled{opacity:.5;cursor:not-allowed}
.msg-forgot{border-radius:7px;padding:.6rem .85rem;font-size:.78rem;margin-top:.6rem;display:none}
.msg-forgot.ok{background:rgba(0,217,126,.07);border:1px solid rgba(0,217,126,.2);color:#4dffa0}
.msg-forgot.err{background:rgba(240,68,90,.07);border:1px solid rgba(240,68,90,.2);color:#f47f8a}

/* SPINNER */
.spinner{display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle;margin-right:5px}
@keyframes spin{to{transform:rotate(360deg)}}
#codigo2fa{letter-spacing:.3em;text-align:center;font-family:'JetBrains Mono',monospace;font-size:1.05rem}
</style>
</head>
<body>

<nav>
  <a href="/" class="logo">
    <img id="wlBrandLogo" src="../image/logo.png" width="30" height="30" alt="AquaIOT" style="object-fit:contain;">
    <span class="logo-text" id="wlBrandText">AQUA<span>IOT</span></span>
  </a>
  <a href="/" class="back">
    <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 12L6 8l4-4"/></svg>
    Voltar ao site
  </a>
</nav>

<div class="wrap">
  <div class="card">
    <div class="card-logo">
      <img id="wlCardLogo" src="../image/logo.png" width="52" height="52" alt="AquaIOT" style="object-fit:contain;">
    </div>
    <h1 id="wlLoginTitle">Área do Cliente</h1>
    <p class="sub" id="wlLoginSub">Acesse seu painel de monitoramento em tempo real</p>

    <div id="passoSenha">
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" placeholder="seu@email.com" autocomplete="email">
    </div>
    <div class="form-group">
      <label for="senha">Senha</label>
      <input type="password" id="senha" placeholder="••••••••" autocomplete="current-password">
      <a class="forgot-link" onclick="toggleForgot()">Esqueceu a senha?</a>
    </div>

    </div>

    <!-- 2FA: código do aplicativo autenticador (ou de recuperação) -->
    <div id="passo2fa" style="display:none">
      <div class="form-group">
        <label for="codigo2fa" id="codigo2faLbl">Código do aplicativo autenticador</label>
        <input type="text" id="codigo2fa" inputmode="numeric" autocomplete="one-time-code" maxlength="11" placeholder="000000">
        <a class="forgot-link" id="link2faRec" onclick="toggle2faRecuperacao()">Usar um código de recuperação</a>
      </div>
    </div>

    <div class="error-msg" id="errMsg"></div>

    <button class="btn-login" id="btnLogin" onclick="doLogin()">Entrar</button>

    <!-- RECUPERAÇÃO DE SENHA -->
    <div class="forgot-box" id="forgotBox">
      <p>Informe seu email e enviaremos um link para redefinir sua senha.</p>
      <input type="email" id="forgotEmail" placeholder="seu@email.com" autocomplete="email">
      <button class="btn-forgot" id="btnForgot" onclick="doForgot()">Enviar link de recuperação</button>
      <div class="msg-forgot" id="msgForgot"></div>
    </div>

    <p class="divider">
      Sem acesso?
      <a id="wlSupportLink" href="https://wa.me/5548998624844?text=Preciso%20de%20acesso%20ao%20portal%20AquaIOT" target="_blank">Fale com a AquaIOT</a>
    </p>
    <p id="wlPoweredBy" style="display:none;text-align:center;margin-top:1rem;font-size:.68rem;color:var(--txt3)">
      <a href="https://aquaiot.com.br" target="_blank" rel="noopener" style="color:var(--cyan);text-decoration:none">Powered by AquaIOT</a>
    </p>
  </div>
</div>

<script src="assets/js/aq-white-label.js?v=<?= AQV2_ADMIN_ASSETS_VER ?>"></script>
<script>
const WL_SLUG = <?= json_encode($wlSlug, JSON_UNESCAPED_UNICODE) ?>;
if (WL_SLUG && window.AqWhiteLabel) {
  AqWhiteLabel.applyPublicSlug(WL_SLUG);
  try { sessionStorage.setItem('aq_wl_slug', WL_SLUG); } catch (e) {}
}

fetch('api/?action=me', { credentials: 'include' })
  .then(r => r.json())
  .then(d => { if (d.logged) location.href = d.admin ? 'admin.php' : d.vendedor ? 'vendedor.php' : 'dashboard.php'; });

document.getElementById('senha').addEventListener('keydown', e => {
  if (e.key === 'Enter') doLogin();
});
document.getElementById('codigo2fa').addEventListener('keydown', e => {
  if (e.key === 'Enter') doLogin();
});

let etapa2fa = false;
let recuperacao2fa = false;

function mostrar2fa(sim) {
  etapa2fa = sim;
  document.getElementById('passoSenha').style.display = sim ? 'none' : '';
  document.getElementById('passo2fa').style.display = sim ? '' : 'none';
  document.getElementById('btnLogin').innerHTML = sim ? 'Verificar' : 'Entrar';
  if (sim) { const c = document.getElementById('codigo2fa'); c.value = ''; c.focus(); }
}

function toggle2faRecuperacao() {
  recuperacao2fa = !recuperacao2fa;
  const c = document.getElementById('codigo2fa');
  document.getElementById('codigo2faLbl').textContent = recuperacao2fa ? 'Código de recuperação' : 'Código do aplicativo autenticador';
  document.getElementById('link2faRec').textContent = recuperacao2fa ? 'Usar o código do aplicativo' : 'Usar um código de recuperação';
  c.placeholder = recuperacao2fa ? 'xxxxx-xxxxx' : '000000';
  c.inputMode = recuperacao2fa ? 'text' : 'numeric';
  c.value = ''; c.focus();
}

async function doLogin2fa() {
  const codigo = document.getElementById('codigo2fa').value.trim();
  const btn = document.getElementById('btnLogin');
  if (!codigo) { showErr('Informe o código.'); return; }
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Verificando...';
  document.getElementById('errMsg').style.display = 'none';
  try {
    const res = await fetch('api/?action=login_2fa', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ codigo }),
    });
    const data = await res.json();
    if (data.ok) {
      location.href = data.admin ? 'admin.php' : data.vendedor ? 'vendedor.php' : 'dashboard.php';
      return;
    }
    if (data.reiniciar) mostrar2fa(false);
    showErr(data.error || 'Código inválido.');
  } catch (e) {
    showErr('Erro de conexão. Tente novamente.');
  } finally {
    btn.disabled = false;
    btn.innerHTML = etapa2fa ? 'Verificar' : 'Entrar';
  }
}

async function doLogin() {
  if (etapa2fa) return doLogin2fa();
  const email = document.getElementById('email').value.trim();
  const senha = document.getElementById('senha').value;
  const btn   = document.getElementById('btnLogin');
  const err   = document.getElementById('errMsg');

  if (!email || !senha) { showErr('Preencha email e senha.'); return; }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Entrando...';
  err.style.display = 'none';

  try {
    const res = await fetch('api/?action=login', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, senha }),
    });
    const data = await res.json();
    if (data.ok) {
      location.href = data.admin ? 'admin.php' : data.vendedor ? 'vendedor.php' : 'dashboard.php';
    } else if (data.need_2fa) {
      mostrar2fa(true);
    } else {
      showErr(data.error || 'Email ou senha incorretos.');
    }
  } catch (e) {
    showErr('Erro de conexão. Tente novamente.');
  } finally {
    btn.disabled = false;
    btn.innerHTML = etapa2fa ? 'Verificar' : 'Entrar';
  }
}

function showErr(msg) {
  const el = document.getElementById('errMsg');
  el.textContent = msg;
  el.style.display = 'block';
}

function toggleForgot() {
  const box = document.getElementById('forgotBox');
  const visible = box.style.display === 'block';
  box.style.display = visible ? 'none' : 'block';
  if (!visible) document.getElementById('forgotEmail').focus();
}

async function doForgot() {
  const email = document.getElementById('forgotEmail').value.trim();
  const btn   = document.getElementById('btnForgot');
  const msg   = document.getElementById('msgForgot');
  msg.style.display = 'none';

  if (!email) { msg.className = 'msg-forgot err'; msg.textContent = 'Informe seu email.'; msg.style.display = 'block'; return; }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Enviando...';

  try {
    await fetch('api/?action=esqueci_senha', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email }),
    });
    msg.className = 'msg-forgot ok';
    msg.textContent = 'Se o email estiver cadastrado, você receberá o link em instantes.';
    msg.style.display = 'block';
    document.getElementById('forgotEmail').value = '';
  } catch {
    msg.className = 'msg-forgot err';
    msg.textContent = 'Erro de conexão. Tente novamente.';
    msg.style.display = 'block';
  } finally {
    btn.disabled = false;
    btn.innerHTML = 'Enviar link de recuperação';
  }
}
</script>
</body>
</html>
