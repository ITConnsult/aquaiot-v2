<?php
require_once __DIR__ . '/config.php';
session_name('aqsid');
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if(empty($_SESSION['aq_id'])){ header('Location: login.php'); exit; }
$uNome    = htmlspecialchars($_SESSION['aq_nome'] ?? 'Usuário');
$uInitial = strtoupper(mb_substr($uNome, 0, 1));
$isAdmin  = !empty($_SESSION['aq_admin']);
$uId      = (int) $_SESSION['aq_id'];
session_write_close();
require_once __DIR__ . '/lib/ContaAquaIot.php';
$contaAquaiot = ContaAquaIot::vinculada(db(), $uId); // senha e 2FA ficam no Perfil do Hidro
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT &mdash; Meu Perfil</title>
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
main{flex:1;padding:2rem 1.4rem;max-width:860px;margin:0 auto;width:100%;position:relative;z-index:1;display:flex;flex-direction:column;gap:1.4rem}
.page-title{font-size:1.4rem;font-weight:800;letter-spacing:-.02em;margin-bottom:.25rem}
.page-sub{font-size:.82rem;color:var(--muted)}

/* CARD */
.card{background:var(--surf);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid var(--bdr);border-radius:12px;overflow:hidden}
.card-hdr{display:flex;align-items:center;gap:.5rem;padding:.85rem 1.2rem;border-bottom:1px solid var(--bdr)}
.hdr-icon{width:24px;height:24px;border-radius:6px;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.12);display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0}
.hdr-title{font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--txt)}
.card-body{padding:1.2rem}

/* FORM */
.form-row{margin-bottom:1rem}
label.lbl{display:block;font-size:.65rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--muted);margin-bottom:.4rem}
input.inp{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:8px;padding:.7rem .95rem;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.88rem;outline:none;transition:border-color .2s}
input.inp:focus{border-color:var(--cyan);background:rgba(0,207,255,.02)}
input.inp::placeholder{color:var(--muted)}
.hint{font-size:.7rem;color:var(--muted);margin-top:.35rem}

/* BTN */
.btn-submit{background:linear-gradient(135deg,#005fa3,var(--cyan));border:none;border-radius:8px;color:#fff;font-family:'Outfit',sans-serif;font-size:.88rem;font-weight:700;padding:.7rem 1.6rem;cursor:pointer;transition:opacity .2s,transform .15s;display:inline-flex;align-items:center;gap:.45rem}
.btn-submit:hover{opacity:.88;transform:translateY(-1px)}
.btn-submit:disabled{opacity:.5;cursor:not-allowed;transform:none}

/* ALERT */
.alert{border-radius:8px;padding:.7rem 1rem;font-size:.82rem;margin-bottom:1rem;display:none}
.alert.ok{background:rgba(0,230,118,.08);border:1px solid rgba(0,230,118,.2);color:#4dffa0}
.alert.err{background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.2);color:#ff8080}

/* SISTEMAS LIST */
.sys-item{display:flex;align-items:center;gap:.85rem;padding:.7rem .9rem;border-bottom:1px solid var(--bdr)}
.sys-item:last-child{border-bottom:none}
.sys-icon{width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#0d2844,#1a5cad);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.95rem}
.sys-nome{font-weight:600;font-size:.88rem;line-height:1.3}
.sys-local{font-size:.7rem;color:var(--muted);margin-top:.1rem}
.sys-cod{margin-left:auto;font-family:'JetBrains Mono',monospace;font-size:.7rem;color:var(--muted);background:var(--surf2);border:1px solid var(--bdr);border-radius:4px;padding:.12rem .45rem}

/* SPINNER */
.spinner{display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle}
@keyframes spin{to{transform:rotate(360deg)}}

.empty-msg{padding:2rem;text-align:center;color:var(--muted);font-size:.85rem}

/* FATURA */
.sys-sel{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:8px;padding:.65rem .9rem;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.88rem;outline:none;margin-bottom:1rem;transition:border-color .2s}
.sys-sel:focus{border-color:var(--cyan)}
.drop-zone{border:2px dashed var(--rim);border-radius:10px;padding:2rem 1rem;text-align:center;cursor:pointer;transition:all .2s;background:rgba(0,207,255,.02)}
.drop-zone:hover,.drop-zone.drag{border-color:var(--cyan);background:rgba(0,207,255,.05)}
.drop-zone .dz-ico{font-size:2rem;margin-bottom:.5rem}
.drop-zone .dz-txt{font-size:.82rem;color:var(--muted);line-height:1.5}
.drop-zone .dz-txt strong{color:var(--cyan)}
#dzInput{display:none}
.btn-upload{background:linear-gradient(135deg,#005fa3,var(--cyan));border:none;border-radius:8px;color:#fff;font-family:'Outfit',sans-serif;font-size:.88rem;font-weight:700;padding:.65rem 1.4rem;cursor:pointer;transition:opacity .2s;display:inline-flex;align-items:center;gap:.4rem;margin-top:.75rem}
.btn-upload:disabled{opacity:.45;cursor:not-allowed}
.upload-status{margin-top:.75rem;font-size:.8rem;color:var(--muted);min-height:1.2rem}
.upload-status.err{color:#ff8080}
.upload-status.ok{color:#4dffa0}
/* Tabela de faturas */
.fat-table{width:100%;border-collapse:collapse;font-size:.8rem}
.fat-table th{text-align:left;padding:.55rem .75rem;color:var(--muted);font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:.65rem;border-bottom:1px solid var(--bdr)}
.fat-table td{padding:.6rem .75rem;border-bottom:1px solid var(--bdr);vertical-align:top}
.fat-table tr:last-child td{border-bottom:none}
.fat-table tr:hover td{background:rgba(0,207,255,.03)}
.comp-badge{display:inline-block;font-family:'JetBrains Mono',monospace;font-size:.72rem;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.15);border-radius:5px;padding:.1rem .4rem;color:var(--cyan)}
.val-verde{color:#4dffa0;font-weight:700}
.val-amarelo{color:#ffd600;font-weight:700}
.val-vermelho{color:#ff8080;font-weight:700}
.ia-resumo{font-size:.76rem;color:var(--muted);line-height:1.4;margin-top:.3rem;font-style:italic}
.diverg{font-size:.7rem;padding:.1rem .35rem;border-radius:4px;display:inline-block}
.diverg.ok{background:rgba(0,230,118,.1);color:#4dffa0}
.diverg.warn{background:rgba(255,214,0,.1);color:#ffd600}
.diverg.bad{background:rgba(255,68,68,.1);color:#ff8080}

/* ── DIAGNÓSTICO IA ─────────────────────────────────────────── */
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
.ia-operacional{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.4rem;margin-top:.3rem}
.ia-op-item{background:rgba(255,255,255,.03);border:1px solid var(--bdr);border-radius:6px;padding:.4rem .55rem}
.ia-op-lbl{font-size:.57rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:.15rem}
.ia-op-val{font-size:.85rem;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--cyan)}

@media(max-width:600px){
  main{padding:1rem .8rem}
  .card-body{padding:.9rem}
  .fat-table th:nth-child(3),.fat-table td:nth-child(3){display:none}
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
    <?php if($isAdmin): ?><a href="admin.php" class="nav-link">Admin</a><?php endif; ?>
    <button class="btn-out" onclick="doLogout()">Sair</button>
  </div>
</nav>

<main>
  <div>
    <div class="page-title">Meu Perfil</div>
    <div class="page-sub">Altere sua senha, configure alertas por WhatsApp e veja os sistemas a que tem acesso</div>
  </div>

  <!-- TROCAR SENHA -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#128274;</div>
      <span class="hdr-title">Alterar Senha</span>
    </div>
    <div class="card-body">
<?php if ($contaAquaiot): ?>
      <p style="margin:0 0 1rem;line-height:1.5">Sua conta é uma <strong>Conta AquaIoT</strong>: a mesma senha vale para o portal e para os hidrômetros (Hidro). A troca de senha, a verificação em duas etapas e a passkey ficam no Perfil da conta.</p>
      <a class="btn-submit" style="display:inline-block;text-decoration:none;text-align:center" href="<?= htmlspecialchars(ContaAquaIot::perfilUrl()) ?>" target="_blank" rel="noopener">&#128274; Abrir Perfil da Conta AquaIoT</a>
    </div>
  </div>
<?php else: ?>
      <div class="alert ok" id="msgOk"></div>
      <div class="alert err" id="msgErr"></div>

      <div class="form-row">
        <label class="lbl" for="senhaAtual">Senha Atual</label>
        <input class="inp" type="password" id="senhaAtual" placeholder="••••••••" autocomplete="current-password">
      </div>
      <div class="form-row">
        <label class="lbl" for="senhaNova">Nova Senha</label>
        <input class="inp" type="password" id="senhaNova" placeholder="Mínimo 8 caracteres" autocomplete="new-password">
        <div class="hint">Use letras, números e símbolos para maior segurança.</div>
      </div>
      <div class="form-row" style="margin-bottom:1.4rem">
        <label class="lbl" for="senhaConf">Confirmar Nova Senha</label>
        <input class="inp" type="password" id="senhaConf" placeholder="Repita a nova senha" autocomplete="new-password">
      </div>
      <button class="btn-submit" id="btnSalvar" onclick="trocarSenha()">
        &#128274; Salvar Senha
      </button>
    </div>
  </div>
<?php endif; ?>

  <!-- WHATSAPP (alertas operacionais — Z-API) -->
  <div class="card" id="cardWhatsApp" style="display:none">
    <div class="card-hdr">
      <div class="hdr-icon">&#128172;</div>
      <span class="hdr-title">Alertas por WhatsApp</span>
    </div>
    <div class="card-body">
      <p style="font-size:.8rem;color:var(--muted);line-height:1.5;margin-bottom:1rem">
        Número para receber os mesmos alertas operacionais enviados por notificação no browser (ex.: internet offline, níveis, transbordo).
        O envio por WhatsApp fica <strong>ativo</strong> quando existe um número válido definido pelo administrador.
      </p>
      <p id="waHintAdmin" style="font-size:.78rem;color:var(--muted);line-height:1.45;margin-bottom:1rem;padding:.65rem .85rem;background:rgba(0,180,255,.06);border-radius:8px;border:1px solid rgba(0,180,255,.12)">
        A alteração do número é feita pelo <strong>administrador AquaIOT</strong> no painel interno: <strong>Clientes</strong> (ou <strong>Administradores</strong>) → <strong>Editar</strong> → campo WhatsApp (alertas).
      </p>
      <div class="form-row">
        <label class="lbl" for="waTel">WhatsApp registado (só leitura)</label>
        <input class="inp" type="tel" id="waTel" placeholder="—" inputmode="numeric" autocomplete="tel" readonly aria-readonly="true">
        <div class="hint">Ex.: Brasil 55 + DDD + 9 dígitos. Na conta de demonstração o valor pode ser apenas informativo.</div>
      </div>
    </div>
  </div>

  <!-- MEUS SISTEMAS -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#128225;</div>
      <span class="hdr-title">Meus Sistemas</span>
    </div>
    <div id="listaSistemas"><div class="empty-msg"><span class="spinner"></span> Carregando...</div></div>
  </div>

  <!-- LINK PARA IA -->
  <div class="card">
    <div class="card-hdr">
      <div class="hdr-icon">&#129504;</div>
      <span class="hdr-title">IA &amp; Faturas</span>
    </div>
    <div class="card-body" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
      <div style="flex:1;font-size:.8rem;color:var(--muted);line-height:1.55">
        Upload de fatura da concession&aacute;ria, hist&oacute;rico e diagn&oacute;stico inteligente com an&aacute;lise de vazamentos, efici&ecirc;ncia energ&eacute;tica e recomenda&ccedil;&otilde;es personalizadas.
      </div>
      <a href="ia.php" style="background:linear-gradient(135deg,#005fa3,var(--cyan));border:none;border-radius:8px;color:#fff;font-family:'Outfit',sans-serif;font-size:.88rem;font-weight:700;padding:.65rem 1.4rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;white-space:nowrap">
        &#129504; Abrir IA &amp; Faturas
      </a>
    </div>
  </div>
</main>

<script>
let _csrf = '';
let _sistemas = [];
let _selectedFile = null;

(async () => {
  const me = await fetch('api/?action=me', { credentials: 'include' }).then(r => r.json());
  if (!me.logged) { location.href = 'login.php'; return; }
  _csrf = me.csrf || '';
  try {
    const wa = await fetch('api/?action=cliente_whatsapp_get', { credentials: 'include' }).then(r => r.json());
    if (wa.ok && wa.disponivel) {
      document.getElementById('cardWhatsApp').style.display = '';
      document.getElementById('waTel').value = wa.telefone_whatsapp || '';
    }
  } catch (e) { /* ignora */ }
  loadSistemas();
})();

async function loadSistemas() {
  const d = await fetch('api/?action=meus_sistemas', { credentials: 'include' }).then(r => r.json());
  const el = document.getElementById('listaSistemas');
  _sistemas = d.sistemas || [];
  if (!_sistemas.length) { el.innerHTML = '<div class="empty-msg">Nenhum sistema vinculado à sua conta.</div>'; return; }
  el.innerHTML = _sistemas.map(s => `
    <div class="sys-item">
      <div class="sys-icon">&#128225;</div>
      <div>
        <div class="sys-nome">${esc(s.idtexto || s.sistema_nome || '—')}</div>
        ${s.local ? `<div class="sys-local">${esc(s.local)}</div>` : ''}
      </div>
      <span class="sys-cod">#${s.codigo}</span>
    </div>
  `).join('');

  // Preenche select de sistemas para fatura
  const sel = document.getElementById('fatSistema');
  _sistemas.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.codigo;
    opt.textContent = (s.idtexto || s.sistema_nome || '#' + s.codigo) + (s.local ? ' — ' + s.local : '');
    sel.appendChild(opt);
  });
  if (_sistemas.length === 1) {
    sel.value = _sistemas[0].codigo;
    loadFaturas(_sistemas[0].codigo, _sistemas[0].idtexto || _sistemas[0].sistema_nome);
  }
  sel.addEventListener('change', () => {
    const s = _sistemas.find(x => x.codigo == sel.value);
    if (s) loadFaturas(s.codigo, s.idtexto || s.sistema_nome);
  });
}

async function trocarSenha() {
  const atual = document.getElementById('senhaAtual').value;
  const nova  = document.getElementById('senhaNova').value;
  const conf  = document.getElementById('senhaConf').value;
  const btn   = document.getElementById('btnSalvar');
  hideMsg();

  if (!atual || !nova || !conf) return showErr('Preencha todos os campos.');
  if (nova.length < 8) return showErr('A nova senha deve ter no mínimo 8 caracteres.');
  if (nova !== conf) return showErr('Nova senha e confirmação não coincidem.');

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Salvando...';

  try {
    const r = await fetch('api/?action=cliente_trocar_senha', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrf },
      body: JSON.stringify({ senha_atual: atual, senha_nova: nova }),
    }).then(r => r.json());

    if (r.ok) {
      showOk('Senha alterada com sucesso!');
      document.getElementById('senhaAtual').value = '';
      document.getElementById('senhaNova').value  = '';
      document.getElementById('senhaConf').value  = '';
    } else {
      showErr(r.error || 'Erro ao alterar senha.');
    }
  } catch {
    showErr('Erro de conexão. Tente novamente.');
  } finally {
    btn.disabled = false;
    btn.innerHTML = '&#128274; Salvar Senha';
  }
}

function showOk(msg) { const el = document.getElementById('msgOk'); el.textContent = msg; el.style.display = 'block'; document.getElementById('msgErr').style.display = 'none'; }
function showErr(msg) { const el = document.getElementById('msgErr'); el.textContent = msg; el.style.display = 'block'; document.getElementById('msgOk').style.display = 'none'; }
function hideMsg() { document.getElementById('msgOk').style.display = 'none'; document.getElementById('msgErr').style.display = 'none'; }

async function doLogout() {
  await fetch('api/?action=logout', { method: 'POST', credentials: 'include', headers: { 'X-CSRF-Token': _csrf } });
  location.href = 'login.php';
}

// esc — definida em js/app.js
</script>
</body>
</html>