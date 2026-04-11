<?php require_once __DIR__ . '/includes/require_vendedor_session.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Portal do Vendedor</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#07111d;--bg2:#0b1927;
  --card:rgba(14,32,53,.70);--card2:rgba(17,37,64,.70);
  --rim:#1a3a5c;--rim2:rgba(0,180,255,.12);
  --cyan:#00b4ff;--cyan2:#0088cc;
  --green:#00d97e;--amber:#f5a623;--red:#f0445a;
  --txt:#d0e4f7;--txt2:#6b8fad;--txt3:#3d5f7a;
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(5,11,22,.85);color:var(--txt);font-family:'Inter',sans-serif;font-size:13px;min-height:100vh}

/* TOPBAR */
.topbar{background:rgba(7,17,29,.96);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,180,255,.07);height:54px;display:flex;align-items:center;padding:0 1.6rem;gap:1rem;position:sticky;top:0;z-index:100}
.tb-logo{font-size:.9rem;font-weight:800;letter-spacing:.04em;color:var(--txt)}
.tb-logo span{color:var(--cyan)}
.tb-spacer{flex:1}
.tb-user{font-size:.78rem;color:var(--txt2);display:flex;align-items:center;gap:.5rem}
.tb-avatar{width:28px;height:28px;border-radius:7px;background:linear-gradient(135deg,#0077cc,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.75rem;flex-shrink:0}
.tb-btn{display:flex;align-items:center;gap:.4rem;padding:.35rem .8rem;border-radius:7px;font-size:.78rem;font-weight:600;cursor:pointer;border:none;background:linear-gradient(135deg,#005fa3,var(--cyan));color:#fff;transition:opacity .18s}
.tb-btn:hover{opacity:.85}
.tb-btn-outline{background:none;border:1px solid var(--rim);color:var(--txt2);cursor:pointer;padding:.35rem .8rem;border-radius:7px;font-size:.78rem;font-family:'Inter',sans-serif;transition:all .18s}
.tb-btn-outline:hover{border-color:var(--red);color:var(--red)}

/* CONTENT */
.content{padding:1.4rem 1.6rem;max-width:1200px;margin:0 auto}

/* SUB TABS */
.sub-tabs{display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1.2rem;flex-wrap:wrap}
.sub-tab{background:none;border:none;border-bottom:2px solid transparent;padding:.55rem 1rem;font-family:'Inter',sans-serif;font-size:.82rem;font-weight:600;color:var(--txt2);cursor:pointer;margin-bottom:-1px;transition:all .15s}
.sub-tab:hover{color:var(--txt)}
.sub-tab.active{color:var(--cyan);border-bottom-color:var(--cyan)}

/* PANEL */
.panel{background:var(--card);border:1px solid var(--rim2);border-radius:10px;padding:1rem 1.2rem}

/* KPI */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.9rem;margin-bottom:1.2rem}
.kpi-card{background:var(--card);border:1px solid var(--rim2);border-radius:10px;padding:.9rem 1rem}
.kpi-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.4rem}
.kpi-val{font-size:1.3rem;font-weight:800;font-variant-numeric:tabular-nums}
.kpi-val.cyan{color:var(--cyan)}.kpi-val.green{color:var(--green)}.kpi-val.amber{color:var(--amber)}.kpi-val.red{color:var(--red)}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:.4rem;padding:.45rem 1rem;border-radius:7px;font-size:.8rem;font-weight:600;cursor:pointer;border:1px solid var(--rim);background:rgba(255,255,255,.04);color:var(--txt);font-family:'Inter',sans-serif;transition:all .18s}
.btn:hover{background:rgba(255,255,255,.08)}
.btn-primary{background:linear-gradient(135deg,#005fa3,var(--cyan));border-color:transparent;color:#fff}
.btn-primary:hover{opacity:.88}
.btn-danger{background:rgba(240,68,90,.15);border-color:rgba(240,68,90,.3);color:var(--red)}
.btn-danger:hover{background:rgba(240,68,90,.25)}
.btn-success{background:rgba(0,217,126,.15);border-color:rgba(0,217,126,.3);color:var(--green)}
.btn-success:hover{background:rgba(0,217,126,.25)}

/* FORMS */
.form-group{margin-bottom:.9rem}
.form-group label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.35rem}
.form-group input,.form-group select,.form-group textarea{width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none;transition:border-color .15s}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:rgba(0,180,255,.4)}

/* MODAL */
.modal-bg{display:none;position:fixed;inset:0;z-index:500;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center}
.modal-bg.open{display:flex}
.modal{background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;padding:1.6rem;overflow-y:auto;max-height:92vh}
.modal h3{font-size:1rem;font-weight:800;margin-bottom:1.2rem}

/* MISC */
.empty{text-align:center;padding:2.5rem 0;color:var(--txt3);font-size:.85rem}
.spinner{display:inline-block;width:18px;height:18px;border:2px solid rgba(255,255,255,.15);border-top-color:var(--cyan);border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle}
@keyframes spin{to{transform:rotate(360deg)}}

.badge{border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700}
.badge-rascunho{background:rgba(107,143,173,.2);color:var(--txt2)}
.badge-enviado{background:rgba(0,180,255,.2);color:var(--cyan)}
.badge-aprovado{background:rgba(0,217,126,.2);color:var(--green)}
.badge-reprovado{background:rgba(240,68,90,.2);color:var(--red)}
.badge-cancelado{background:rgba(240,68,90,.12);color:var(--red)}
.badge-expirado{background:rgba(245,166,35,.15);color:var(--amber)}

/* META PROGRESS */
.meta-bar-wrap{background:rgba(255,255,255,.06);border-radius:8px;height:8px;margin-top:.4rem;overflow:hidden}
.meta-bar{height:8px;border-radius:8px;background:linear-gradient(90deg,var(--cyan),var(--green));transition:width .4s}

/* Toast */
.toast{position:fixed;bottom:1.5rem;right:1.5rem;z-index:1000;display:flex;flex-direction:column;gap:.5rem;pointer-events:none}
.toast-item{padding:.65rem 1.1rem;border-radius:8px;font-size:.82rem;font-weight:600;max-width:340px;pointer-events:auto;animation:toastIn .25s ease}
@keyframes toastIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.toast-item.ok,.toast-item.success{background:#0d2a1a;border:1px solid #00d97e44;color:var(--green)}
.toast-item.err,.toast-item.error{background:#2a0d13;border:1px solid #f0445a44;color:var(--red)}
.toast-item.warn,.toast-item.warning{background:#2a1e0d;border:1px solid #f5a62344;color:var(--amber)}
</style>
</head>
<body>

<div class="topbar">
  <div class="tb-logo"><span>Aqua</span>IOT</div>
  <span style="font-size:.75rem;color:var(--txt3)">Portal do Vendedor</span>
  <div class="tb-spacer"></div>
  <div class="tb-user">
    <div class="tb-avatar" id="vAvatar">V</div>
    <span id="vNome">...</span>
  </div>
  <button class="tb-btn-outline" onclick="logout()">Sair</button>
</div>

<div class="content">
  <!-- Sub-tabs -->
  <div class="sub-tabs">
    <button class="sub-tab active" id="vTab-dashboard" onclick="switchVTab('dashboard')">📊 Dashboard</button>
    <button class="sub-tab" id="vTab-orcamentos" onclick="switchVTab('orcamentos')">📋 Meus Orçamentos</button>
    <button class="sub-tab" id="vTab-comissoes" onclick="switchVTab('comissoes')">💰 Minhas Comissões</button>
  </div>

  <!-- ── DASHBOARD ── -->
  <div id="vPane-dashboard">
    <div style="display:flex;gap:.6rem;align-items:center;margin-bottom:1rem">
      <input type="month" id="vDashMes" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <button class="btn btn-primary" onclick="loadVDash()">Carregar</button>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card"><div class="kpi-label">Receita Aprovada</div><div class="kpi-val cyan" id="vKpiReceita">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Enviados</div><div class="kpi-val" style="color:var(--txt)" id="vKpiEnviados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Aprovados</div><div class="kpi-val green" id="vKpiAprovados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Reprovados</div><div class="kpi-val red" id="vKpiReprovados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Comissões Pendentes</div><div class="kpi-val amber" id="vKpiComissoes">—</div></div>
    </div>

    <!-- Meta do mês -->
    <div class="panel" id="vMetaPanel" style="display:none">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.6rem">🎯 Meta do Mês</div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
        <span id="vMetaLabel" style="font-size:.85rem"></span>
        <span id="vMetaBadge"></span>
      </div>
      <div class="meta-bar-wrap"><div class="meta-bar" id="vMetaBar" style="width:0%"></div></div>
      <div style="font-size:.72rem;color:var(--txt3);margin-top:.35rem" id="vMetaSub"></div>
    </div>
  </div>

  <!-- ── MEUS ORÇAMENTOS ── -->
  <div id="vPane-orcamentos" style="display:none">
    <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
      <select id="vOrcFiltroStatus" onchange="loadVOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">Todos os status</option>
        <option value="rascunho">Rascunho</option>
        <option value="enviado">Enviado</option>
        <option value="aprovado">Aprovado</option>
        <option value="reprovado">Reprovado</option>
        <option value="expirado">Expirado</option>
      </select>
      <input type="month" id="vOrcFiltroMes" onchange="loadVOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <div style="flex:1"></div>
      <button class="btn btn-primary" onclick="vNovoOrcamento()">+ Novo Orçamento</button>
    </div>
    <div class="panel">
      <div id="vTabelaOrcamentos"><div class="empty"><span class="spinner"></span></div></div>
    </div>
  </div>

  <!-- ── MINHAS COMISSÕES ── -->
  <div id="vPane-comissoes" style="display:none">
    <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap">
      <select id="vComFiltroStatus" onchange="loadVComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">Todos os status</option>
        <option value="pendente">Pendente</option>
        <option value="aprovada">Aprovada</option>
        <option value="paga">Paga</option>
      </select>
      <input type="month" id="vComFiltroMes" onchange="loadVComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
    </div>
    <div class="panel">
      <div id="vTabelaComissoes"><div class="empty"><span class="spinner"></span></div></div>
    </div>
  </div>
</div><!-- /content -->

<!-- ── MODAL ORÇAMENTO ─────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalOrc">
  <div class="modal" style="max-width:660px">
    <h3 id="vOrcModalTitulo">Novo Orçamento</h3>

    <!-- Nome + E-mail + Telefone -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Cliente / Lead *</label>
        <input type="text" id="vOrcClienteNome" placeholder="Nome do cliente">
      </div>
      <div class="form-group" style="margin:0">
        <label>E-mail</label>
        <input type="text" id="vOrcClienteContato" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="vOrcClienteTelefone" placeholder="(00) 00000-0000">
      </div>
    </div>

    <!-- Endereço -->
    <div class="form-group" style="margin-top:.7rem">
      <label>Endereço completo</label>
      <input type="text" id="vOrcClienteEndereco" placeholder="Rua, número, bairro, cidade - UF">
    </div>

    <!-- Condomínio + Validade + Desconto + Condição -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Condomínio existente</label>
        <select id="vOrcCondId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Nenhum (lead) —</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Validade</label>
        <input type="date" id="vOrcValidade">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (% — máx. 10%)</label>
        <input type="text" id="vOrcDescontoPct" placeholder="0" inputmode="decimal" oninput="vOrcValidarDesconto(this)">
        <p id="vOrcDescontoAviso" style="display:none;font-size:.7rem;color:var(--amber);margin-top:.25rem">⚠ Desconto acima de 10% afeta sua comissão. O admin pode liberar descontos maiores.</p>
      </div>
      <div class="form-group" style="margin:0">
        <label>Condição de Pagamento</label>
        <select id="vOrcCondicao" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Selecione —</option>
        </select>
      </div>
    </div>

    <!-- Seção de Itens do Orçamento -->
    <div style="margin-top:.9rem;border:1px solid rgba(0,180,255,.15);border-radius:8px;padding:.75rem;background:rgba(0,180,255,.02)">
      <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.6rem">📦 ITENS DO ORÇAMENTO</div>
      <div style="display:grid;grid-template-columns:1fr auto 1fr auto 1fr auto;gap:.4rem;align-items:center;margin-bottom:.65rem">
        <select id="vOrcAddKitSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Kit —</option></select>
        <button type="button" onclick="vOrcAdicionarKit()" class="btn btn-primary" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Kit</button>
        <select id="vOrcAddProdSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Produto —</option></select>
        <button type="button" onclick="vOrcAdicionarProduto()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Produto</button>
        <select id="vOrcAddServSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Serviço —</option></select>
        <button type="button" onclick="vOrcAdicionarServico()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Serviço</button>
      </div>
      <div id="vOrcItensModalWrap" style="max-height:190px;overflow-y:auto">
        <div style="font-size:.78rem;color:var(--txt3);padding:.4rem 0">Nenhum item. Use os botões acima para montar o orçamento.</div>
      </div>
      <div id="vOrcItensModalTotal" style="text-align:right;font-size:.85rem;margin-top:.5rem;padding-top:.45rem;border-top:1px solid rgba(255,255,255,.07)"></div>
    </div>

    <div class="form-group" style="margin-top:.7rem">
      <label>Observações ao cliente</label>
      <textarea id="vOrcObsCliente" rows="3" placeholder="Texto visível ao cliente na proposta..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="vOrc_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalOrc')">Cancelar</button>
      <button class="btn btn-primary" id="vBtnSalvarOrc" onclick="vSalvarOrcamento()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL ITENS ─────────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalItens">
  <div class="modal" style="max-width:760px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3>📋 Itens — <span id="vItensNumero" style="color:var(--cyan)">—</span></h3>
      <button class="btn btn-primary" onclick="vAbrirAddItem()">+ Item</button>
    </div>
    <div id="vItensTabela"><div class="empty"><span class="spinner"></span></div></div>
    <div style="margin-top:.8rem;padding-top:.6rem;border-top:1px solid var(--rim);text-align:right" id="vItensTotais"></div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalItens')">Fechar</button>
      <button class="btn btn-success" id="vBtnEnviar" onclick="vEnviarOrcamento()">📧 Enviar Proposta</button>
    </div>
    <input type="hidden" id="vItens_orcId">
  </div>
</div>

<!-- ── MODAL ADD ITEM ──────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalItem">
  <div class="modal" style="max-width:500px">
    <h3>Adicionar Item</h3>
    <div class="form-group">
      <label>Tipo</label>
      <select id="vItemTipo" onchange="vItemTipoChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
        <option value="personalizado">Personalizado</option>
      </select>
    </div>
    <div class="form-group" id="vItemProdWrap">
      <label>Produto</label>
      <select id="vItemProdId" onchange="vItemProdChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group" id="vItemServWrap" style="display:none">
      <label>Serviço</label>
      <select id="vItemServId" onchange="vItemServChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Descrição *</label>
      <input type="text" id="vItemDesc" placeholder="Descrição do item">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Quantidade</label>
        <input type="number" id="vItemQtd" min="0.001" step="0.001" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Valor unit. (R$)</label>
        <input type="text" id="vItemValUnit" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (%)</label>
        <input type="text" id="vItemDescPct" placeholder="0" inputmode="decimal">
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalItem')">Cancelar</button>
      <button class="btn btn-primary" id="vBtnSalvarItem" onclick="vSalvarItem()">💾 Salvar</button>
    </div>
  </div>
</div>

<div class="toast" id="toastContainer"></div>

<script>
let _vMe = null, _vCsrf = '', _vProdutos = [], _vServicos = [], _vKits = [], _vCondominios = [], _vCondicoes = [];
let _vItensModal = [], _vItensModalKey = 0, _vFirstKitId = null;

// ── API ────────────────────────────────────────────────────────────────
async function api(action, opts={}) {
  const headers = {...(opts.headers||{})};
  if ((opts.method||'GET').toUpperCase()==='POST' && _vCsrf) headers['X-CSRF-Token'] = _vCsrf;
  const r = await fetch('api/?action='+action, {credentials:'include',cache:'no-store',...opts,headers});
  if (!r.ok) {
    let msg = r.statusText;
    try { const j = await r.json(); if (j && j.error) msg = j.error; } catch(e){}
    return {error: msg};
  }
  return r.json().catch(()=>({}));
}
async function post(action, body) {
  return api(action, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
}

// ── TOAST ─────────────────────────────────────────────────────────────
function toast(msg, type='ok') {
  const c = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = 'toast-item ' + type;
  el.textContent = msg;
  c.appendChild(el);
  setTimeout(() => el.remove(), 3600);
}

// ── MODAL ─────────────────────────────────────────────────────────────
function vOpenModal(id) { document.getElementById(id).classList.add('open'); }
function vCloseModal(id) { document.getElementById(id).classList.remove('open'); }

// ── AUTH ──────────────────────────────────────────────────────────────
async function logout() {
  await post('logout',{});
  location.href = 'login.php';
}

// ── ESCAPE ────────────────────────────────────────────────────────────
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
const vFmt = v => 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
const vParseMoeda = s => parseFloat(String(s).replace(/[^\d,.-]/g,'').replace(',','.')) || 0;

const BADGE = {
  rascunho: '<span class="badge badge-rascunho">Rascunho</span>',
  enviado:  '<span class="badge badge-enviado">Enviado</span>',
  aprovado: '<span class="badge badge-aprovado">Aprovado</span>',
  reprovado:'<span class="badge badge-reprovado">Reprovado</span>',
  cancelado:'<span class="badge badge-cancelado">Cancelado</span>',
  expirado: '<span class="badge badge-expirado">Expirado</span>',
};

// ── TABS ─────────────────────────────────────────────────────────────
function switchVTab(tab) {
  ['dashboard','orcamentos','comissoes'].forEach(t => {
    document.getElementById('vTab-'+t).classList.toggle('active', t===tab);
    document.getElementById('vPane-'+t).style.display = t===tab ? '' : 'none';
  });
  if (tab==='orcamentos') loadVOrcamentos();
  if (tab==='comissoes')  loadVComissoes();
}

// ── INIT ─────────────────────────────────────────────────────────────
(async () => {
  const me = await api('me');
  if (!me.logged) { location.href = 'login.php'; return; }
  if (!me.admin && !me.vendedor) { location.href = 'index.php'; return; }
  // Acesso validado: admin ou vendedor
  _vCsrf = me.csrf || '';
  _vMe = me;
  document.getElementById('vNome').textContent = me.nome;
  document.getElementById('vAvatar').textContent = me.nome.charAt(0).toUpperCase();
  document.title = 'AquaIOT — Portal: ' + me.nome;

  const mesEl = document.getElementById('vDashMes');
  mesEl.value = new Date().toISOString().slice(0,7);
  document.getElementById('vOrcFiltroMes').value = new Date().toISOString().slice(0,7);
  document.getElementById('vComFiltroMes').value = new Date().toISOString().slice(0,7);

  await Promise.all([_vCarregarCondominios(), _vCarregarKits()]);
  loadVDash();
})();

async function _vCarregarCondominios() {
  const d = await api('orc_condominios_listar');
  _vCondominios = d.condominios || [];
  const opts = '<option value="">— Nenhum (lead) —</option>' + _vCondominios.map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
  document.getElementById('vOrcCondId').innerHTML = opts;
}

async function _vCarregarKits() {
  const [dk, dp, ds, dc] = await Promise.all([api('orc_kits_listar'), api('orc_produtos_listar'), api('orc_servicos_listar'), api('orc_condicoes_pag_get')]);
  _vKits      = dk.kits     || [];
  _vProdutos  = dp.produtos || [];
  _vServicos  = ds.servicos || [];
  _vCondicoes = dc.condicoes || [];
  _vPopularAddSelects();
  _vPreencherSelectCondicoes();
}

function _vPopularAddSelects() {
  const atv = arr => arr.filter(x => x.ativo != '0' && x.ativo != 0);
  const el  = id  => document.getElementById(id);
  if (el('vOrcAddKitSel'))  el('vOrcAddKitSel').innerHTML  = '<option value="">— Kit —</option>'     + atv(_vKits).map(k     => `<option value="${k.id}">${esc(k.nome)}</option>`).join('');
  if (el('vOrcAddProdSel')) el('vOrcAddProdSel').innerHTML = '<option value="">— Produto —</option>' + atv(_vProdutos).map(p  => `<option value="${p.id}">${esc(p.nome)}</option>`).join('');
  if (el('vOrcAddServSel')) el('vOrcAddServSel').innerHTML = '<option value="">— Serviço —</option>' + atv(_vServicos).map(s  => `<option value="${s.id}">${esc(s.nome)}</option>`).join('');
}

function _vPreencherSelectCondicoes() {
  const s = document.getElementById('vOrcCondicao');
  if (!s) return;
  const cur = s.value;
  s.innerHTML = '<option value="">— Selecione —</option>'
    + _vCondicoes.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
  s.value = cur;
}

// ── Item builder inline do modal (vendedor) ──────────────────────────────────
function vOrcAdicionarKit() {
  const kitId = document.getElementById('vOrcAddKitSel').value;
  if (!kitId) return;
  const k = _vKits.find(x => x.id == kitId);
  if (!k) return;
  if (_vFirstKitId === null) _vFirstKitId = parseInt(kitId);
  const itens = k.itens || [];
  if (!itens.length) {
    _vItensModal.push({ _key:++_vItensModalKey, tipo:'personalizado', produto_id:null, servico_id:null, descricao:k.nome, quantidade:1, valor_unitario:parseFloat(k.mensalidade||0), desconto_item_pct:0 });
  } else {
    itens.forEach(it => _vItensModal.push({ _key:++_vItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.nome||it.descricao||k.nome, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:0 }));
  }
  document.getElementById('vOrcAddKitSel').value = '';
  vOrcRenderItensModal();
}

function vOrcAdicionarProduto() {
  const prodId = document.getElementById('vOrcAddProdSel').value;
  if (!prodId) return;
  const p = _vProdutos.find(x => x.id == prodId);
  if (!p) return;
  _vItensModal.push({ _key:++_vItensModalKey, tipo:'produto', produto_id:parseInt(prodId), servico_id:null, descricao:p.nome, quantidade:1, valor_unitario:parseFloat(p.preco_venda)||0, desconto_item_pct:0 });
  document.getElementById('vOrcAddProdSel').value = '';
  vOrcRenderItensModal();
}

function vOrcAdicionarServico() {
  const servId = document.getElementById('vOrcAddServSel').value;
  if (!servId) return;
  const s = _vServicos.find(x => x.id == servId);
  if (!s) return;
  _vItensModal.push({ _key:++_vItensModalKey, tipo:'servico', produto_id:null, servico_id:parseInt(servId), descricao:s.nome, quantidade:1, valor_unitario:parseFloat(s.valor_unitario)||0, desconto_item_pct:0 });
  document.getElementById('vOrcAddServSel').value = '';
  vOrcRenderItensModal();
}

function vOrcRemoverItemModal(key) {
  _vItensModal = _vItensModal.filter(i => i._key !== key);
  vOrcRenderItensModal();
}

function _vUpdateItemQty(key, val) { const i = _vItensModal.find(x => x._key === key); if (i) { i.quantidade = parseFloat(val) || 1; vOrcRenderItensTotal(); } }
function _vUpdateItemVal(key, val) { const i = _vItensModal.find(x => x._key === key); if (i) { i.valor_unitario = vParseMoeda(val); vOrcRenderItensTotal(); } }

function vOrcRenderItensModal() {
  const wrap = document.getElementById('vOrcItensModalWrap');
  if (!wrap) return;
  if (!_vItensModal.length) {
    wrap.innerHTML = '<div style="font-size:.78rem;color:var(--txt3);padding:.4rem 0">Nenhum item. Use os botões acima para montar o orçamento.</div>';
    const tot = document.getElementById('vOrcItensModalTotal'); if (tot) tot.innerHTML = '';
    return;
  }
  const badge = t => ({produto:'<span style="background:rgba(0,180,255,.15);color:#7ab8ff;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">PROD</span>',servico:'<span style="background:rgba(0,217,126,.15);color:#00d97e;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">SERV</span>'})[t]||'<span style="background:rgba(255,170,0,.15);color:#ffaa00;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">ITEM</span>';
  const ss = 'background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:4px;padding:.22rem .4rem;color:var(--txt);font-size:.78rem;outline:none';
  const rows = _vItensModal.map(it => `
    <tr>
      <td style="padding:.3rem .4rem;font-size:.78rem">${badge(it.tipo)} ${esc(it.descricao)}</td>
      <td style="padding:.3rem .4rem;width:62px"><input type="number" min="0.001" step="any" value="${it.quantidade}" style="${ss};width:58px;text-align:center" oninput="_vUpdateItemQty(${it._key},this.value)"></td>
      <td style="padding:.3rem .4rem;width:92px"><input type="text" value="${parseFloat(it.valor_unitario).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})}" style="${ss};width:88px;text-align:right" oninput="_vUpdateItemVal(${it._key},this.value)"></td>
      <td data-vrowtotal="${it._key}" style="padding:.3rem .5rem;text-align:right;font-size:.78rem;font-weight:600;color:var(--cyan);white-space:nowrap">${vFmt(it.quantidade*it.valor_unitario*(1-(it.desconto_item_pct||0)/100))}</td>
      <td style="padding:.3rem .4rem"><button type="button" onclick="vOrcRemoverItemModal(${it._key})" style="background:rgba(255,60,60,.08);border:1px solid rgba(255,60,60,.2);border-radius:4px;color:var(--red);padding:.18rem .45rem;font-size:.72rem;cursor:pointer;line-height:1">✕</button></td>
    </tr>`).join('');
  wrap.innerHTML = `<table style="width:100%;border-collapse:collapse">
    <thead><tr style="border-bottom:1px solid rgba(255,255,255,.1);font-size:.65rem;text-transform:uppercase;color:var(--txt3)">
      <th style="padding:.3rem .4rem;text-align:left;font-weight:600">Item</th>
      <th style="padding:.3rem .4rem;text-align:center;font-weight:600">Qtd</th>
      <th style="padding:.3rem .4rem;text-align:right;font-weight:600">Unit. (R$)</th>
      <th style="padding:.3rem .4rem;text-align:right;font-weight:600">Total</th>
      <th></th>
    </tr></thead><tbody>${rows}</tbody></table>`;
  vOrcRenderItensTotal();
}

function vOrcRenderItensTotal() {
  let tot = 0;
  _vItensModal.forEach(i => {
    const rt = i.quantidade * i.valor_unitario * (1 - (i.desconto_item_pct || 0) / 100);
    tot += rt;
    const el = document.querySelector(`[data-vrowtotal="${i._key}"]`);
    if (el) el.textContent = vFmt(rt);
  });
  const el = document.getElementById('vOrcItensModalTotal');
  if (el) el.innerHTML = tot > 0 ? `Total dos itens: <strong style="color:var(--cyan)">${vFmt(tot)}</strong>` : '';
}

function vOrcValidarDesconto(input) {
  const v = parseFloat(input.value.replace(',','.')) || 0;
  const aviso = document.getElementById('vOrcDescontoAviso');
  if (v > 10) {
    input.value = '10';
    if (aviso) aviso.style.display = '';
  } else {
    if (aviso) aviso.style.display = 'none';
  }
}

// ── DASHBOARD ─────────────────────────────────────────────────────────
async function loadVDash() {
  const mes = document.getElementById('vDashMes').value;
  const d = await api('orc_dashboard' + (mes ? '&mes='+mes : ''));
  if (d.error) { toast(d.error,'err'); return; }

  document.getElementById('vKpiReceita').textContent   = vFmt(d.receita_aprovada||0);
  document.getElementById('vKpiEnviados').textContent  = d.enviados||0;
  document.getElementById('vKpiAprovados').textContent = d.aprovados||0;
  document.getElementById('vKpiReprovados').textContent= d.reprovados||0;
  document.getElementById('vKpiComissoes').textContent = vFmt(d.comissoes_pendentes||0);

  // Meta do mês
  const meta = d.meta_mes;
  const metaPanel = document.getElementById('vMetaPanel');
  if (meta && meta.meta_qtd) {
    metaPanel.style.display = '';
    const atual = parseInt(meta.aprovados_vendedor) || 0;
    const qtd   = parseInt(meta.meta_qtd) || 1;
    const pct   = Math.min(100, Math.round(atual / qtd * 100));
    document.getElementById('vMetaBar').style.width = pct + '%';
    document.getElementById('vMetaLabel').textContent = `${atual} de ${qtd} orçamentos aprovados`;
    document.getElementById('vMetaSub').textContent   = `Bônus: ${vFmt(meta.bonus_valor)}`;
    document.getElementById('vMetaBadge').innerHTML   = meta.atingida == 1
      ? '<span style="color:var(--green);font-weight:700;font-size:.8rem">✓ Meta Atingida!</span>'
      : `<span style="font-size:.75rem;color:var(--txt3)">${pct}%</span>`;
  } else {
    metaPanel.style.display = 'none';
  }
}

// ── ORÇAMENTOS ─────────────────────────────────────────────────────────
async function loadVOrcamentos() {
  document.getElementById('vTabelaOrcamentos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const status = document.getElementById('vOrcFiltroStatus').value;
  const mes    = document.getElementById('vOrcFiltroMes').value;
  let qs = 'orc_orcamentos_listar';
  if (status) qs += '&status=' + encodeURIComponent(status);
  if (mes)    qs += '&periodo=' + mes;
  const d = await api(qs);
  const orcs = d.orcamentos || [];
  if (!orcs.length) { document.getElementById('vTabelaOrcamentos').innerHTML = '<div class="empty">Nenhum orçamento encontrado</div>'; return; }

  const rows = orcs.map(o => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-weight:700;color:var(--cyan);font-size:.8rem">${esc(o.numero)}</td>
      <td style="padding:.45rem .5rem;font-size:.82rem">${esc(o.cliente_nome)}</td>
      <td style="padding:.45rem .5rem">${BADGE[o.status]||o.status}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:700;font-size:.82rem">${vFmt(o.total)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${o.validade||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <div style="display:flex;gap:.4rem;justify-content:flex-end">
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem" onclick="vAbrirItens(${o.id})">Itens</button>
          ${o.status==='rascunho'||o.status==='enviado' ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem" onclick="vEditarOrc(${o.id})">✏️</button>` : ''}
          ${o.token_aprovacao ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.1)" onclick="vCopyLink('${esc(o.token_aprovacao)}')">🔗</button>` : ''}
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.08)" onclick="vAbrirProposta(${o.id},'${o.token_aprovacao||''}')" title="Ver proposta / PDF">📄</button>
        </div>
      </td>
    </tr>`).join('');

  document.getElementById('vTabelaOrcamentos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em">
        <th style="padding:.5rem;text-align:left">Número</th>
        <th style="padding:.5rem;text-align:left">Cliente</th>
        <th style="padding:.5rem;text-align:left">Status</th>
        <th style="padding:.5rem;text-align:right">Total</th>
        <th style="padding:.5rem;text-align:center">Validade</th>
        <th style="padding:.5rem;text-align:right">Ações</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}

function vNovoOrcamento() {
  document.getElementById('vOrcModalTitulo').textContent = 'Novo Orçamento';
  document.getElementById('vOrc_id').value = '';
  document.getElementById('vOrcClienteNome').value = '';
  document.getElementById('vOrcClienteContato').value = '';
  document.getElementById('vOrcClienteTelefone').value = '';
  document.getElementById('vOrcClienteEndereco').value = '';
  document.getElementById('vOrcCondId').value = '';
  _vItensModal = []; _vFirstKitId = null; vOrcRenderItensModal();
  const v = new Date(); v.setDate(v.getDate()+30);
  document.getElementById('vOrcValidade').value = v.toISOString().slice(0,10);
  document.getElementById('vOrcDescontoPct').value = '';
  document.getElementById('vOrcCondicao').value = '';
  document.getElementById('vOrcObsCliente').value = '';
  const aviso = document.getElementById('vOrcDescontoAviso');
  if (aviso) aviso.style.display = 'none';
  if (!_vCondicoes.length) _vCarregarKits(); else _vPreencherSelectCondicoes();
  vOpenModal('vModalOrc');
}

async function vEditarOrc(id) {
  const d = await api('orc_orcamento_get&id='+id);
  if (d.error) { toast(d.error,'err'); return; }
  const o = d.orcamento;
  document.getElementById('vOrcModalTitulo').textContent = 'Editar — ' + o.numero;
  document.getElementById('vOrc_id').value = o.id;
  document.getElementById('vOrcClienteNome').value = o.cliente_nome||'';
  document.getElementById('vOrcClienteContato').value = o.cliente_contato||'';
  document.getElementById('vOrcClienteTelefone').value = o.cliente_telefone||'';
  document.getElementById('vOrcClienteEndereco').value = o.cliente_endereco||'';
  document.getElementById('vOrcCondId').value = o.condominio_id||'';
  document.getElementById('vOrcValidade').value = o.validade||'';
  document.getElementById('vOrcDescontoPct').value = o.desconto_pct>0 ? o.desconto_pct : '';
  document.getElementById('vOrcObsCliente').value = o.obs_cliente||'';
  const aviso = document.getElementById('vOrcDescontoAviso');
  if (aviso) aviso.style.display = 'none';
  if (!_vCondicoes.length) await _vCarregarKits(); else _vPreencherSelectCondicoes();
  document.getElementById('vOrcCondicao').value = o.condicao_pagamento||'';
  _vFirstKitId = o.kit_id || null;
  _vItensModal = (d.itens || []).map(it => ({ _key:++_vItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.descricao, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:parseFloat(it.desconto_item_pct)||0 }));
  if (!_vProdutos.length || !_vServicos.length) await _vCarregarKits(); else _vPopularAddSelects();
  vOrcRenderItensModal();
  vOpenModal('vModalOrc');
}

async function vSalvarOrcamento() {
  const btn = document.getElementById('vBtnSalvarOrc');
  btn.disabled = true; btn.textContent = 'Salvando…';
  const descPct = Math.min(10, parseFloat(document.getElementById('vOrcDescontoPct').value.replace(',','.')) || 0);
  const body = {
    id: document.getElementById('vOrc_id').value || null,
    cliente_nome: document.getElementById('vOrcClienteNome').value.trim(),
    cliente_contato: document.getElementById('vOrcClienteContato').value.trim(),
    cliente_telefone: document.getElementById('vOrcClienteTelefone').value.trim(),
    cliente_endereco: document.getElementById('vOrcClienteEndereco').value.trim(),
    condominio_id: document.getElementById('vOrcCondId').value || null,
    kit_id: _vFirstKitId,
    kit_quantidade: 1,
    validade: document.getElementById('vOrcValidade').value || null,
    desconto_pct: descPct,
    desconto_valor: 0,
    condicao_pagamento: document.getElementById('vOrcCondicao').value.trim(),
    obs_cliente: document.getElementById('vOrcObsCliente').value.trim(),
  };
  if (!body.cliente_nome) { toast('Informe o nome do cliente','warn'); btn.disabled=false; btn.textContent='💾 Salvar'; return; }
  const r = await post('orc_orcamento_salvar', body);
  if (r.error) { toast(r.error,'err'); btn.disabled=false; btn.textContent='💾 Salvar'; return; }
  // Salvar itens
  const itensPayload = _vItensModal.map(i => ({ tipo:i.tipo, produto_id:i.produto_id, servico_id:i.servico_id, descricao:i.descricao, quantidade:i.quantidade, valor_unitario:i.valor_unitario, desconto_item_pct:i.desconto_item_pct||0 }));
  const ri = await post('orc_itens_salvar', { orcamento_id: r.id, itens: itensPayload });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (ri.error) { toast('Cabeçalho salvo, mas erro nos itens: ' + ri.error, 'warn'); return; }
  toast('Orçamento salvo!','ok');
  vCloseModal('vModalOrc');
  loadVOrcamentos();
}

function vCopyLink(token) {
  const url = location.origin + '/aquaiot-v2/orcamento.php?t=' + token;
  navigator.clipboard.writeText(url).then(() => toast('Link copiado!','ok')).catch(() => toast(url,'warn'));
}

function vAbrirProposta(id, token) {
  const url = token ? 'proposta.php?t=' + token : 'proposta.php?id=' + id;
  window.open(url, '_blank');
}

// ── ITENS ─────────────────────────────────────────────────────────────
async function vAbrirItens(orcId) {
  document.getElementById('vItens_orcId').value = orcId;
  document.getElementById('vItensTabela').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  document.getElementById('vItensTotais').innerHTML = '';
  const d = await api('orc_orcamento_get&id='+orcId);
  if (d.error) { toast(d.error,'err'); return; }
  document.getElementById('vItensNumero').textContent = d.orcamento.numero;
  const podeEditar = ['rascunho','enviado'].includes(d.orcamento.status);
  document.getElementById('vBtnEnviar').style.display = d.orcamento.status==='rascunho' ? '' : 'none';
  _vRenderItens(d, podeEditar);
  vOpenModal('vModalItens');
}

function _vRenderItens(d, podeEditar) {
  const itens = d.itens || [];
  const T = d.totais || {};
  if (!itens.length) {
    document.getElementById('vItensTabela').innerHTML = '<div class="empty">Nenhum item. Clique em "+ Item" para adicionar.</div>';
  } else {
    const rows = itens.map(it => `
      <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
        <td style="padding:.4rem .5rem;font-size:.82rem">${esc(it.descricao)}</td>
        <td style="padding:.4rem .5rem;text-align:center;font-size:.78rem;color:var(--txt2)">${it.quantidade}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.78rem">${vFmt(it.valor_unitario)}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${vFmt(it.total_item)}</td>
        <td style="padding:.4rem .5rem;text-align:right">
          ${podeEditar ? `<button class="btn btn-danger" style="padding:.22rem .5rem;font-size:.7rem" onclick="vExcluirItem(${it.id})">×</button>` : ''}
        </td>
      </tr>`).join('');
    document.getElementById('vItensTabela').innerHTML = `
      <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
        <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
          <th style="padding:.4rem .5rem;text-align:left">Item</th>
          <th style="padding:.4rem .5rem;text-align:center">Qtd</th>
          <th style="padding:.4rem .5rem;text-align:right">Unit.</th>
          <th style="padding:.4rem .5rem;text-align:right">Total</th>
          <th></th>
        </tr></thead>
        <tbody>${rows}</tbody>
      </table></div>`;
  }
  document.getElementById('vItensTotais').innerHTML = `
    <div style="display:flex;flex-direction:column;gap:.3rem;align-items:flex-end">
      ${T.desconto>0 ? `<div style="font-size:.8rem;color:var(--red)">Desconto: -${vFmt(T.desconto)}</div>` : ''}
      <div style="font-size:1rem;font-weight:800;color:var(--cyan)">Total: ${vFmt(T.total)}</div>
    </div>`;
}

async function vExcluirItem(itemId) {
  if (!confirm('Remover este item?')) return;
  const orcId = document.getElementById('vItens_orcId').value;
  const r = await post('orc_itens_salvar', {orcamento_id: orcId, excluir_id: itemId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item removido','ok');
  const d = await api('orc_orcamento_get&id='+orcId);
  _vRenderItens(d, true);
}

async function vAbrirAddItem() {
  if (!_vProdutos.length) { const d = await api('orc_produtos_listar'); _vProdutos = d.produtos||[]; }
  if (!_vServicos.length) { const d = await api('orc_servicos_listar'); _vServicos = d.servicos||[]; }
  document.getElementById('vItemTipo').value = 'produto';
  document.getElementById('vItemDesc').value = '';
  document.getElementById('vItemQtd').value = 1;
  document.getElementById('vItemValUnit').value = '';
  document.getElementById('vItemDescPct').value = '';
  vItemTipoChange();
  vOpenModal('vModalItem');
}

function vItemTipoChange() {
  const tipo = document.getElementById('vItemTipo').value;
  document.getElementById('vItemProdWrap').style.display = tipo==='produto' ? '' : 'none';
  document.getElementById('vItemServWrap').style.display = tipo==='servico' ? '' : 'none';
  if (tipo==='produto') {
    document.getElementById('vItemProdId').innerHTML = '<option value="">— Selecione —</option>' +
      _vProdutos.map(p => `<option value="${p.id}" data-preco="${p.preco_venda}">${esc(p.nome)}</option>`).join('');
  }
  if (tipo==='servico') {
    document.getElementById('vItemServId').innerHTML = '<option value="">— Selecione —</option>' +
      _vServicos.map(s => `<option value="${s.id}" data-preco="${s.valor_unitario}">${esc(s.nome)}</option>`).join('');
  }
}

function vItemProdChange() {
  const sel = document.getElementById('vItemProdId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('vItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('vItemDesc').value = opt ? opt.text : '';
}
function vItemServChange() {
  const sel = document.getElementById('vItemServId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('vItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('vItemDesc').value = opt ? opt.text : '';
}

async function vSalvarItem() {
  const orcId = document.getElementById('vItens_orcId').value;
  const tipo  = document.getElementById('vItemTipo').value;
  const body = {
    orcamento_id: orcId,
    tipo,
    produto_id: tipo==='produto' ? (document.getElementById('vItemProdId').value||null) : null,
    servico_id: tipo==='servico' ? (document.getElementById('vItemServId').value||null) : null,
    descricao: document.getElementById('vItemDesc').value.trim(),
    quantidade: parseFloat(document.getElementById('vItemQtd').value)||1,
    valor_unitario: vParseMoeda(document.getElementById('vItemValUnit').value),
    desconto_item_pct: vParseMoeda(document.getElementById('vItemDescPct').value),
  };
  if (!body.descricao) { toast('Informe a descrição','warn'); return; }
  const btn = document.getElementById('vBtnSalvarItem');
  btn.disabled = true;
  const r = await post('orc_itens_salvar', body);
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item adicionado!','ok');
  vCloseModal('vModalItem');
  const d = await api('orc_orcamento_get&id='+orcId);
  _vRenderItens(d, true);
}

async function vEnviarOrcamento() {
  const orcId = document.getElementById('vItens_orcId').value;
  if (!confirm('Enviar esta proposta? O status mudará para "Enviado" e um link de aprovação será gerado.')) return;
  const r = await post('orc_orcamento_enviar', {id: orcId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Proposta enviada!','ok');
  if (r.token) vCopyLink(r.token);
  vCloseModal('vModalItens');
  loadVOrcamentos();
}

// ── COMISSÕES ─────────────────────────────────────────────────────────
async function loadVComissoes() {
  document.getElementById('vTabelaComissoes').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const status = document.getElementById('vComFiltroStatus').value;
  const mes    = document.getElementById('vComFiltroMes').value;
  let qs = 'orc_comissoes_listar';
  if (status) qs += '&status=' + encodeURIComponent(status);
  if (mes)    qs += '&mes=' + mes;
  const d = await api(qs);
  const comissoes = d.comissoes || [];
  if (!comissoes.length) { document.getElementById('vTabelaComissoes').innerHTML = '<div class="empty">Nenhuma comissão encontrada</div>'; return; }

  const COM_BADGE = {
    pendente: '<span class="badge" style="background:rgba(245,166,35,.2);color:var(--amber)">Pendente</span>',
    aprovada: '<span class="badge" style="background:rgba(0,180,255,.2);color:var(--cyan)">Aprovada</span>',
    paga:     '<span class="badge" style="background:rgba(0,217,126,.2);color:var(--green)">Paga</span>',
    cancelada:'<span class="badge" style="background:rgba(240,68,90,.12);color:var(--red)">Cancelada</span>',
  };

  const rows = comissoes.map(c => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem;color:var(--cyan)">${esc(c.orc_numero||'—')}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${c.tipo==='kit'?'Kit':'Bônus Meta'}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.85rem;font-weight:700;color:var(--amber)">${vFmt(c.valor)}</td>
      <td style="padding:.45rem .5rem">${COM_BADGE[c.status]||c.status}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${c.paga_em||'—'}</td>
    </tr>`).join('');

  document.getElementById('vTabelaComissoes').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.5rem;text-align:left">Orçamento</th>
        <th style="padding:.5rem;text-align:left">Tipo</th>
        <th style="padding:.5rem;text-align:right">Valor</th>
        <th style="padding:.5rem;text-align:left">Status</th>
        <th style="padding:.5rem;text-align:center">Pago em</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}

// ── Close modais ao clicar fora ──────────────────────────────────────
['vModalOrc','vModalItens','vModalItem'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', function(e){ if (e.target===this) vCloseModal(this.id); });
});
</script>
</body>
</html>
