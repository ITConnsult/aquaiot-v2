/**
 * AquaIOT — Visão Geral: layout personalizável com Gridstack
 * Drag & drop, resize, hide/show cards, múltiplas visualizações nomeadas.
 */

// ── Definição de todos os cards disponíveis ───────────────────────────────────
const VG_CARDS = [
  { id:'kpi-clientes',          label:'KPI: Clientes',             defW:3,  defH:3,  defX:0,  defY:0  },
  { id:'kpi-ativos',            label:'KPI: Clientes Ativos',      defW:3,  defH:3,  defX:3,  defY:0  },
  { id:'kpi-sistemas',          label:'KPI: Sistemas Monitron',    defW:3,  defH:3,  defX:6,  defY:0  },
  { id:'kpi-admins',            label:'KPI: Administradores',      defW:3,  defH:3,  defX:9,  defY:0  },
  { id:'kpi-cond-ativos',       label:'KPI: Contratos Ativos',     defW:4,  defH:3,  defX:0,  defY:3  },
  { id:'kpi-cond-avencer',      label:'KPI: A Vencer 30d',         defW:4,  defH:3,  defX:4,  defY:3  },
  { id:'kpi-cond-vencidos',     label:'KPI: Contratos Vencidos',   defW:4,  defH:3,  defX:8,  defY:3  },
  { id:'cond-status',           label:'Status dos Condomínios',    defW:12, defH:8,  defX:0,  defY:6  },
  { id:'atividade',             label:'Atividade Recente',         defW:7,  defH:8,  defX:0,  defY:14 },
  { id:'contratos-alertas',     label:'Alertas de Contratos',      defW:5,  defH:8,  defX:7,  defY:14 },
  // Financeiro
  { id:'fin-receita',           label:'Receita do Mês',            defW:3,  defH:3,  defX:0,  defY:22 },
  { id:'fin-areceber',          label:'A Receber',                 defW:3,  defH:3,  defX:3,  defY:22 },
  { id:'fin-atrasado',          label:'Em Atraso',                 defW:3,  defH:3,  defX:6,  defY:22 },
  { id:'fin-custos',            label:'Custos do Mês',             defW:3,  defH:3,  defX:9,  defY:22 },
  // Operacional
  { id:'kpi-chamados',          label:'Chamados Abertos',          defW:3,  defH:3,  defX:0,  defY:25 },
  { id:'kpi-chamados-urg',      label:'Chamados Urgentes',         defW:3,  defH:3,  defX:3,  defY:25 },
  { id:'kpi-orc',               label:'Orçamentos Aprovados',      defW:3,  defH:3,  defX:6,  defY:25 },
  { id:'kpi-fin-servicos',      label:'O.S. Abertas',              defW:3,  defH:3,  defX:9,  defY:25 },
  // Status
  { id:'kpi-inativos',          label:'Clientes Inativos',         defW:4,  defH:3,  defX:0,  defY:28 },
  { id:'kpi-alertas',           label:'Alertas Pendentes',         defW:4,  defH:3,  defX:4,  defY:28 },
  { id:'kpi-sistemas-status',   label:'Sistemas Online',           defW:4,  defH:3,  defX:8,  defY:28 },
  // Calendário
  { id:'calendario-vencimentos',label:'Calendário de Vencimentos', defW:12, defH:10, defX:0,  defY:31 },
  { id:'rede-dispositivos',      label:'Monitoramento de Rede',     defW:12, defH:8,  defX:0,  defY:41 },
  { id:'monitron-api',           label:'API Monitron (status)',     defW:12, defH:7,  defX:0,  defY:49 },
  { id:'mqtt-ingest',            label:'MQTT / MCX (ingestão)',     defW:12, defH:5,  defX:0,  defY:56 },
];

let _vgGrid        = null;     // instância GridStack
let _vgInited      = false;    // guard de inicialização única
let _vgEditMode    = false;
let _vgHidden      = new Set();
let _vgLayoutBak   = null;
let _vgCurrentView = '_default';
let _vgSavedViews  = [];       // lista de nomes de views salvas

// ── Layout padrão ─────────────────────────────────────────────────────────────
function vgDefaultLayout() {
  return VG_CARDS.map(c => ({
    id: c.id, x: c.defX, y: c.defY, w: c.defW, h: c.defH,
  }));
}

/** Garante que cards novos (ex.: rede) entram em layouts gravados antes da sua existência. */
function vgMergeSavedItems(items) {
  if (!items?.length) return items;
  const byId = new Map(items.map(it => [it.id, it]));
  VG_CARDS.forEach(c => {
    if (!byId.has(c.id)) {
      byId.set(c.id, { id: c.id, x: c.defX, y: c.defY, w: c.defW, h: c.defH });
    }
  });
  return [...byId.values()];
}

// ── Inicialização ─────────────────────────────────────────────────────────────
async function vgInit() {
  if (_vgInited) return;
  _vgInited = true;

  // Inicializa Gridstack nos itens pré-renderizados pelo PHP
  _vgGrid = GridStack.init({
    column: 12,
    cellHeight: window.AQ_VG_CELL_HEIGHT || 70, // o visual novo (admin-hidro.js) usa linhas menores
    margin: window.AQ_VG_MARGIN || 8,
    float: false,
    staticGrid: true,
    resizable: { handles: 'se' },
    animate: true,
  }, '#vgGrid');

  // Carrega lista de views salvas e popula o select
  await _vgLoadViewList();

  // Carrega o layout da view padrão
  await vgSwitchView('_default', true);

  if (typeof loadRede === 'function') {
    loadRede().catch(() => {});
  }
}

// ── Carrega lista de views do servidor ───────────────────────────────────────
async function _vgLoadViewList() {
  try {
    const d = await api('dashboard_layout_list&tela=visaogeral');
    _vgSavedViews = d.views || [];
  } catch(e) { _vgSavedViews = []; }
  _vgRenderViewSelect();
}

// ── Renderiza o <select> de views ────────────────────────────────────────────
function _vgRenderViewSelect() {
  const sel = document.getElementById('vgViewSelect');
  if (!sel) return;

  // Garante que '_default' aparece como "Padrão"
  const allViews = ['_default', ..._vgSavedViews.filter(v => v !== '_default')];
  sel.innerHTML = allViews.map(v =>
    `<option value="${esc(v)}"${v === _vgCurrentView ? ' selected' : ''}>${v === '_default' ? 'Padrão' : esc(v)}</option>`
  ).join('');

  // Botão excluir: visível só para views custom
  const btnDel = document.getElementById('btnVgDeleteView');
  if (btnDel) btnDel.style.display = _vgCurrentView !== '_default' ? '' : 'none';

  // Label do botão salvar no edit bar
  const saveLabel = document.getElementById('vgSaveBtnLabel');
  if (saveLabel) {
    saveLabel.textContent = _vgCurrentView === '_default'
      ? 'Salvar Padrão'
      : 'Salvar "' + _vgCurrentView + '"';
  }
}

// ── Troca de view ─────────────────────────────────────────────────────────────
async function vgSwitchView(nome, skipUiUpdate = false) {
  if (!_vgGrid) return;

  _vgCurrentView = nome;

  // 1. Mostrar todos os cards ocultos
  [...document.querySelectorAll('#vgCardPool [gs-id]')].forEach(el => {
    document.getElementById('vgGrid').appendChild(el);
    _vgGrid.makeWidget(el);
  });
  _vgHidden = new Set();

  // 2. Carregar layout salvo (ou padrão)
  const d = await api('dashboard_layout_load&tela=visaogeral&nome_view=' + encodeURIComponent(nome));
  const saved = d?.layout;

  if (saved) {
    if (saved.items?.length) _vgGrid.load(vgMergeSavedItems(saved.items), false);
    (saved._hidden || []).forEach(id => { _vgHidden.add(id); _vgHideCard(id); });
  } else {
    _vgGrid.load(vgDefaultLayout(), false);
  }

  if (!skipUiUpdate) _vgRenderViewSelect();
  _vgRenderCardToggles();
}

// ── Salvar view atual com novo nome ──────────────────────────────────────────
async function vgSaveCurrentAsNew() {
  const nome = prompt('Nome da visualização:');
  if (!nome || !nome.trim()) return;
  const nomeLimpo = nome.trim().substring(0, 50);

  const layout = _vgSerialize();
  const res = await post('dashboard_layout_save', {
    tela: 'visaogeral', nome_view: nomeLimpo, layout,
  });
  if (res.error) return toast(res.error, 'err');

  // Atualiza estado local
  if (!_vgSavedViews.includes(nomeLimpo)) _vgSavedViews.push(nomeLimpo);
  _vgCurrentView = nomeLimpo;
  _vgRenderViewSelect();
  toast(`Visualização "${nomeLimpo}" salva!`, 'ok');
}

// ── Excluir view atual ────────────────────────────────────────────────────────
async function vgDeleteCurrentView() {
  if (_vgCurrentView === '_default') return;
  if (!confirm(`Excluir a visualização "${_vgCurrentView}"?`)) return;

  const res = await post('dashboard_layout_delete', {
    tela: 'visaogeral', nome_view: _vgCurrentView,
  });
  if (res.error) return toast(res.error, 'err');

  _vgSavedViews = _vgSavedViews.filter(v => v !== _vgCurrentView);
  _vgCurrentView = '_default';
  await vgSwitchView('_default');
  toast('Visualização excluída', 'ok');
}

// ── Move card do grid para o pool (sem remover do DOM) ────────────────────────
function _vgHideCard(id) {
  const el = _vgFindGridEl(id);
  if (!el) return;
  _vgGrid.removeWidget(el, false);
  document.getElementById('vgCardPool').appendChild(el);
}

// ── Devolve card do pool para o grid ─────────────────────────────────────────
function _vgShowCard(id) {
  const pool = document.getElementById('vgCardPool');
  const el = pool?.querySelector(`[gs-id="${id}"]`);
  if (!el) return;
  document.getElementById('vgGrid').appendChild(el);
  _vgGrid.makeWidget(el);
}

// ── Encontra elemento no grid pelo gs-id ─────────────────────────────────────
function _vgFindGridEl(id) {
  return document.querySelector(`#vgGrid [gs-id="${id}"]`);
}

// ── Painel de toggles de cards ────────────────────────────────────────────────
function _vgRenderCardToggles() {
  const wrap = document.getElementById('vgCardToggles');
  if (!wrap) return;
  wrap.innerHTML = VG_CARDS.map(c => {
    const visible = !_vgHidden.has(c.id);
    return `<label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;padding:.3rem .65rem;border-radius:7px;border:1px solid ${visible?'rgba(0,180,255,.35)':'var(--rim)'};background:${visible?'rgba(0,180,255,.08)':'transparent'};font-size:.75rem;color:${visible?'var(--cyan)':'var(--txt3)'};transition:all .15s" id="vgtog-${c.id}">
      <input type="checkbox" style="display:none" ${visible?'checked':''} onchange="vgToggleCard('${c.id}',this.checked)">
      <svg width="10" height="10" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2">${visible?'<path d="M13 2H4L2 4v10h12V4l-1-2z"/><path d="M5 2v4h6V2M5 14v-5h6v5"/>':'<path d="M4 8h8"/>'}</svg>
      ${c.label}
    </label>`;
  }).join('');
}

// ── Toggle visibilidade de card ───────────────────────────────────────────────
function vgToggleCard(id, show) {
  if (show) { _vgHidden.delete(id); _vgShowCard(id); }
  else      { _vgHidden.add(id);    _vgHideCard(id); }
  _vgRenderCardToggles();
}

function vgToggleCardPanel() {
  const p = document.getElementById('vgCardPanel');
  if (p) p.style.display = p.style.display === 'none' ? '' : 'none';
}

// ── Modo edição ───────────────────────────────────────────────────────────────
function vgEditStart() {
  _vgLayoutBak = _vgSerialize();
  _vgEditMode  = true;
  _vgGrid.setStatic(false);
  document.getElementById('vgGrid').classList.add('vg-edit-mode');
  document.getElementById('vgEditBar').style.display = 'flex';
  document.getElementById('vgViewSelector').style.display = 'none';
  document.getElementById('btnVgPersonalizar').style.display = 'none';
  _vgRenderViewSelect(); // atualiza label do botão salvar
}

function vgEditCancel() {
  if (_vgLayoutBak) {
    const bak = _vgLayoutBak;
    VG_CARDS.forEach(c => {
      const wasHidden = (bak._hidden || []).includes(c.id);
      const isHidden  = _vgHidden.has(c.id);
      if (wasHidden && !isHidden) { _vgHidden.add(c.id);    _vgHideCard(c.id); }
      if (!wasHidden && isHidden) { _vgHidden.delete(c.id); _vgShowCard(c.id); }
    });
    if (bak.items?.length) _vgGrid.load(bak.items, false);
    _vgRenderCardToggles();
  }
  _vgEditEnd();
}

function _vgEditEnd() {
  _vgEditMode = false;
  _vgGrid.setStatic(true);
  document.getElementById('vgGrid').classList.remove('vg-edit-mode');
  document.getElementById('vgEditBar').style.display = 'none';
  document.getElementById('vgCardPanel').style.display = 'none';
  document.getElementById('vgViewSelector').style.display = '';
  document.getElementById('btnVgPersonalizar').style.display = '';
}

async function vgEditSave() {
  const layout = _vgSerialize();
  const res = await post('dashboard_layout_save', {
    tela: 'visaogeral', nome_view: _vgCurrentView, layout,
  });
  if (res.error) return toast(res.error, 'err');

  // Garante que a view aparece na lista
  if (_vgCurrentView !== '_default' && !_vgSavedViews.includes(_vgCurrentView)) {
    _vgSavedViews.push(_vgCurrentView);
  }
  const label = _vgCurrentView === '_default' ? 'Padrão' : `"${_vgCurrentView}"`;
  toast(`Layout ${label} salvo!`, 'ok');
  _vgEditEnd();
}

async function vgEditReset() {
  if (!confirm('Resetar para o layout padrão?')) return;
  // Reseta visualmente (sem salvar)
  [...document.querySelectorAll('#vgCardPool [gs-id]')].forEach(el => {
    document.getElementById('vgGrid').appendChild(el);
    _vgGrid.makeWidget(el);
  });
  _vgHidden = new Set();
  _vgGrid.load(vgDefaultLayout(), false);
  _vgRenderCardToggles();
  toast('Layout resetado — clique em Salvar para confirmar', 'ok');
}

// ── Serializar layout atual ───────────────────────────────────────────────────
function _vgSerialize() {
  const gsItems = _vgGrid.save(false) || [];
  return {
    items: gsItems.map(n => ({ id: n.id, x: n.x, y: n.y, w: n.w, h: n.h })),
    _hidden: [..._vgHidden],
  };
}

// ── Hook para switchTab ───────────────────────────────────────────────────────
(function(){
  window.vgTabHook = function() { vgInit(); };
})();
