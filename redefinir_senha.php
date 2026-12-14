<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AquaIOT — Redefinir Senha</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#07111d;--card:#0e2035;
  --rim:#1a3a5c;--rim2:rgba(0,180,255,.12);
  --cyan:#00b4ff;--red:#f0445a;--green:#00d97e;
  --txt:#d0e4f7;--txt2:#6b8fad;--txt3:#3d5f7a;
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(7,17,29,.78);color:var(--txt);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column}
nav{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.6rem;border-bottom:1px solid rgba(0,180,255,.07);background:rgba(6,15,24,.95);backdrop-filter:blur(12px);position:sticky;top:0;z-index:10}
.logo{display:flex;align-items:center;gap:.6rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:800;letter-spacing:.04em;color:var(--txt)}
.logo-text span{color:var(--cyan)}
nav a.back{color:var(--txt2);font-size:.82rem;text-decoration:none;transition:color .2s;display:flex;align-items:center;gap:.3rem}
nav a.back:hover{color:var(--cyan)}
.wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem;position:relative}
.card{background:var(--card);border:1px solid var(--rim2);border-radius:14px;padding:2.5rem;width:100%;max-width:400px;box-shadow:0 0 60px rgba(0,100,200,.1),0 24px 48px rgba(0,0,0,.3)}
.card-logo{display:flex;align-items:center;justify-content:center;margin-bottom:1.8rem}
.card h1{font-size:1.4rem;font-weight:800;text-align:center;margin-bottom:.3rem;letter-spacing:-.02em}
.card p.sub{color:var(--txt2);font-size:.82rem;margin-bottom:2rem;text-align:center;line-height:1.5}
.form-group{margin-bottom:1rem}
label{display:block;font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt2);margin-bottom:.4rem}
input[type=password]{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:8px;padding:.8rem 1rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.9rem;outline:none;transition:border-color .2s}
input:focus{border-color:var(--cyan);background:rgba(0,180,255,.03)}
input::placeholder{color:var(--txt3)}
.btn{width:100%;margin-top:1.4rem;padding:.9rem;background:linear-gradient(135deg,#005fa3,var(--cyan));border:none;border-radius:9px;color:#fff;font-family:'Inter',sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;transition:opacity .2s,transform .15s}
.btn:hover{opacity:.9;transform:translateY(-1px)}
.btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
.msg{border-radius:8px;padding:.72rem 1rem;font-size:.8rem;margin-bottom:.8rem;display:none}
.msg.ok{background:rgba(0,217,126,.08);border:1px solid rgba(0,217,126,.22);color:#4dffa0}
.msg.err{background:rgba(240,68,90,.08);border:1px solid rgba(240,68,90,.22);color:#f47f8a}
.spinner{display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle;margin-right:5px}
@keyframes spin{to{transform:rotate(360deg)}}
.hint{font-size:.72rem;color:var(--txt2);margin-top:.35rem}
</style>
</head>
<body>
<nav>
  <a href="/" class="logo">
    <img src="../image/logo.png" width="30" height="30" alt="AquaIOT" style="object-fit:contain">
    <span class="logo-text">AQUA<span>IOT</span></span>
  </a>
  <a href="login.php" class="back">
    <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 12L6 8l4-4"/></svg>
    Voltar ao login
  </a>
</nav>

<div class="wrap">
  <div class="card">
    <div class="card-logo">
      <img src="../image/logo.png" width="52" height="52" alt="AquaIOT" style="object-fit:contain">
    </div>

    <!-- Estado: verificando token -->
    <div id="stateLoading">
      <h1>&#128272; Verificando link...</h1>
      <p class="sub">Aguarde um instante.</p>
    </div>

    <!-- Estado: token inválido/expirado -->
    <div id="stateInvalid" style="display:none">
      <h1 style="color:#f47f8a">Link expirado</h1>
      <p class="sub">Este link de redefinição é inválido ou já expirou.<br>Solicite um novo link na página de login.</p>
      <a href="login.php" style="display:block;text-align:center;margin-top:1.5rem;color:var(--cyan);font-size:.88rem">&#8592; Voltar ao login</a>
    </div>

    <!-- Estado: formulário de nova senha -->
    <div id="stateForm" style="display:none">
      <h1>Nova senha</h1>
      <p class="sub">Escolha uma senha segura para sua conta AquaIOT.</p>
      <div class="msg ok" id="msgOk"></div>
      <div class="msg err" id="msgErr"></div>
      <div class="form-group">
        <label for="senhaNova">Nova Senha</label>
        <input type="password" id="senhaNova" placeholder="Mínimo 8 caracteres" autocomplete="new-password">
        <p class="hint">Use letras, números e símbolos para maior segurança.</p>
      </div>
      <div class="form-group">
        <label for="senhaConf">Confirmar Senha</label>
        <input type="password" id="senhaConf" placeholder="Repita a nova senha" autocomplete="new-password">
      </div>
      <button class="btn" id="btnSalvar" onclick="salvarSenha()">&#128272; Salvar nova senha</button>
    </div>

    <!-- Estado: sucesso -->
    <div id="stateSuccess" style="display:none">
      <h1 style="color:#4dffa0">Senha alterada!</h1>
      <p class="sub">Sua senha foi atualizada com sucesso.<br>Você já pode fazer login com a nova senha.</p>
      <a href="login.php" class="btn" style="display:block;text-align:center;text-decoration:none;margin-top:1.4rem">Ir para o login</a>
    </div>
  </div>
</div>

<script>
const _token = new URLSearchParams(location.search).get('token') || '';

function show(id) {
  ['stateLoading','stateInvalid','stateForm','stateSuccess'].forEach(s => {
    document.getElementById(s).style.display = (s === id) ? 'block' : 'none';
  });
}

(async () => {
  if (!_token || _token.length !== 64) { show('stateInvalid'); return; }
  try {
    const r = await fetch('api/?action=verificar_token_reset&token=' + encodeURIComponent(_token), { credentials: 'include' }).then(r => r.json());
    show(r.valido ? 'stateForm' : 'stateInvalid');
  } catch {
    show('stateInvalid');
  }
})();

document.addEventListener('keydown', e => {
  if (e.key === 'Enter') salvarSenha();
});

async function salvarSenha() {
  const nova = document.getElementById('senhaNova').value;
  const conf = document.getElementById('senhaConf').value;
  const btn  = document.getElementById('btnSalvar');

  document.getElementById('msgOk').style.display  = 'none';
  document.getElementById('msgErr').style.display = 'none';

  if (!nova || !conf) return showErr('Preencha os dois campos.');
  if (nova.length < 8) return showErr('A senha deve ter no mínimo 8 caracteres.');
  if (nova !== conf) return showErr('As senhas não coincidem.');

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Salvando...';

  try {
    const r = await fetch('api/?action=redefinir_senha', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: _token, senha_nova: nova }),
    }).then(r => r.json());

    if (r.ok) {
      show('stateSuccess');
    } else {
      showErr(r.error || 'Erro ao redefinir senha.');
      btn.disabled = false;
      btn.innerHTML = '&#128272; Salvar nova senha';
    }
  } catch {
    showErr('Erro de conexão. Tente novamente.');
    btn.disabled = false;
    btn.innerHTML = '&#128272; Salvar nova senha';
  }
}

function showErr(msg) {
  const el = document.getElementById('msgErr');
  el.textContent = msg;
  el.style.display = 'block';
}
</script>
</body>
</html>