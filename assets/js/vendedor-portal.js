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
function btnTooltip(label) {
  if (!label) return '';
  return ` data-tip="${esc(label)}"`;
}
function orcFmtData(d) {
  if (!d) return '—';
  const s = String(d).trim().slice(0, 10);
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}-${m[2]}-${m[1]}` : s;
}
function orcIsoToInputDate(iso) {
  if (!iso) return '';
  const s = String(iso).trim().slice(0, 10);
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}-${m[2]}-${m[1]}` : s;
}
function orcInputDateToIso(v) {
  const s = String(v || '').trim();
  if (!s) return null;
  const br = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
  if (br) {
    const dd = br[1].padStart(2, '0'), mm = br[2].padStart(2, '0'), yyyy = br[3];
    if (+mm < 1 || +mm > 12 || +dd < 1 || +dd > 31) return null;
    return `${yyyy}-${mm}-${dd}`;
  }
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
  return null;
}
function orcMaskDateBrInput(el) {
  if (!el || el.dataset.orcDateBr) return;
  el.dataset.orcDateBr = '1';
  el.type = 'text';
  el.setAttribute('placeholder', 'DD-MM-AAAA');
  el.setAttribute('inputmode', 'numeric');
  el.setAttribute('maxlength', '10');
  el.autocomplete = 'off';
  el.addEventListener('input', () => {
    let d = el.value.replace(/\D/g, '').slice(0, 8);
    if (d.length > 4) el.value = `${d.slice(0, 2)}-${d.slice(2, 4)}-${d.slice(4)}`;
    else if (d.length > 2) el.value = `${d.slice(0, 2)}-${d.slice(2)}`;
    else el.value = d;
  });
}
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
      <td style="padding:.3rem .4rem"><button type="button"${btnTooltip('Remover item')} onclick="vOrcRemoverItemModal(${it._key})" style="background:rgba(255,60,60,.08);border:1px solid rgba(255,60,60,.2);border-radius:4px;color:var(--red);padding:.18rem .45rem;font-size:.72rem;cursor:pointer;line-height:1">✕</button></td>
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
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${orcFmtData(o.validade)}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <div style="display:flex;gap:.4rem;justify-content:flex-end">
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Ver e editar itens do orçamento')} onclick="vAbrirItens(${o.id})">Itens</button>
          ${o.status==='rascunho'||o.status==='enviado' ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Editar orçamento')} onclick="vEditarOrc(${o.id})">✏️</button>` : ''}
          ${o.token_aprovacao ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.1)"${btnTooltip('Copiar link de aprovação')} onclick="vCopyLink('${esc(o.token_aprovacao)}')">🔗</button>` : ''}
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.08)"${btnTooltip('Ver proposta comercial / PDF')} onclick="vAbrirProposta(${o.id},'${o.token_aprovacao||''}')">📄</button>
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
  orcMaskDateBrInput(document.getElementById('vOrcValidade'));
  document.getElementById('vOrcValidade').value = orcIsoToInputDate(v.toISOString().slice(0, 10));
  document.getElementById('vOrcDiasDispEquip').value = '';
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
  orcMaskDateBrInput(document.getElementById('vOrcValidade'));
  document.getElementById('vOrcValidade').value = orcIsoToInputDate(o.validade || '');
  document.getElementById('vOrcDiasDispEquip').value = o.dias_disponibilidade_equipamentos > 0 ? o.dias_disponibilidade_equipamentos : '';
  document.getElementById('vOrcDescontoPct').value = o.desconto_pct>0 ? o.desconto_pct : '';
  document.getElementById('vOrcObsCliente').value = o.obs_cliente||'';
  const aviso = document.getElementById('vOrcDescontoAviso');
  if (aviso) aviso.style.display = 'none';
  if (!_vCondicoes.length) await _vCarregarKits(); else _vPreencherSelectCondicoes();
  document.getElementById('vOrcCondicao').value = o.condicao_pagamento||'';
  _vFirstKitId = o.kit_id || null;
  const vGet = _vUnpackGet(d);
  _vItensModal = (vGet?.itens || []).map(it => ({ _key:++_vItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.descricao, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:parseFloat(it.desconto_item_pct)||0 }));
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
    validade: (() => {
      const raw = document.getElementById('vOrcValidade').value.trim();
      if (!raw) return null;
      const iso = orcInputDateToIso(raw);
      if (!iso) { toast('Validade inválida. Use DD-MM-AAAA', 'warn'); return '__invalid__'; }
      return iso;
    })(),
    dias_disponibilidade_equipamentos: (() => {
      const v = parseInt(document.getElementById('vOrcDiasDispEquip').value, 10);
      return v > 0 ? v : null;
    })(),
    desconto_pct: descPct,
    desconto_valor: 0,
    condicao_pagamento: document.getElementById('vOrcCondicao').value.trim(),
    obs_cliente: document.getElementById('vOrcObsCliente').value.trim(),
  };
  if (!body.cliente_nome) { toast('Informe o nome do cliente','warn'); btn.disabled=false; btn.textContent='💾 Salvar'; return; }
  if (body.validade === '__invalid__') { btn.disabled=false; btn.textContent='💾 Salvar'; return; }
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

function _vItemTotal(it) {
  if (it.total_item != null && it.total_item !== '') return parseFloat(it.total_item);
  const q = parseFloat(it.quantidade) || 0;
  const v = parseFloat(it.valor_unitario) || 0;
  const d = parseFloat(it.desconto_item_pct) || 0;
  return q * v * (1 - d / 100);
}
function _vUnpackGet(d) {
  if (!d || d.error) return null;
  const o = d.orcamento || d;
  const itens = (o.itens || d.itens || []).map(it => ({ ...it, total_item: _vItemTotal(it) }));
  return { orcamento: o, itens, totais: o.totais || d.totais || {}, historico: o.historico || d.historico || [] };
}

function _vRenderItens(d, podeEditar) {
  const pack = _vUnpackGet(d) || { itens: [], totais: {} };
  const itens = pack.itens;
  const T = pack.totais;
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
          ${podeEditar ? `<button class="btn btn-danger" style="padding:.22rem .5rem;font-size:.7rem"${btnTooltip('Excluir item')} onclick="vExcluirItem(${it.id})">×</button>` : ''}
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
