let clientes = [], sistemasMonitron = [], permAtual = [], perfisDisponiveis = [];
let clienteFilter = 'todos';
let clienteSearch  = '';
let statusMap = {}, updatesMap = {};
let ioConfig = null;

const TAB_LABELS = {visaogeral:'Visão Geral',clientes:'Clientes',admins:'Administradores',contratos:'Contratos',chamados:'Chamados',whatsapp:'WhatsApp Inbox',instagram:'Instagram Marketing',blog:'Blog Landing',parceiros:'API Parceiros',financeiro:'Financeiro',orcamento:'Orçamento',sistemas:'Sistemas Monitron',config:'Configuração',manutencao:'Manutenção',historico:'Histórico de Nível',seguranca:'Segurança',auditoria:'Auditoria',rede:'Monitoramento de Rede',planos:'Planos',perfis:'Perfis de Acesso'};

/** Lista de abas permitidas no painel admin; ['*'] = todas (ver API `me.admin_tabs`). */
let adminPainelTabs = ['*'];

function applyAdminPainelRestrictions() {
  const tabs = window._adminPainelTabs || adminPainelTabs || ['*'];
  if (!tabs.length || tabs.includes('*')) return;
  document.querySelector('.sidebar')?.classList.add('sidebar-admin-limited');
  document.querySelector('.main')?.classList.add('main-admin-whatsapp-only');
  document.getElementById('tab-whatsapp')?.classList.add('whatsapp-only-operator');
  if (tabs.includes('instagram') && !tabs.includes('whatsapp')) {
    document.querySelector('.main')?.classList.add('main-admin-instagram-only');
  }
  if (tabs.includes('blog') && !tabs.includes('whatsapp') && !tabs.includes('instagram')) {
    document.querySelector('.main')?.classList.add('main-admin-instagram-only');
  }
  document.querySelectorAll('.sb-nav > .sb-section').forEach((s) => { s.style.display = 'none'; });
  document.querySelectorAll('.sb-nav > .sb-item').forEach((btn) => {
    const id = btn.dataset.tab;
    const show = tabs.includes(id);
    btn.style.display = show ? '' : 'none';
    btn.classList.remove('active');
  });
  const ts = document.querySelector('.tb-search');
  if (ts) ts.style.display = 'none';
  const ch = document.getElementById('tbAlertChamados');
  if (ch) ch.style.display = 'none';
  const nb = document.getElementById('tbNovoClienteBtn');
  if (nb) nb.style.display = 'none';
  switchTab(tabs[0] || 'whatsapp');
  if (tabs[0] === 'instagram' && typeof igInit === 'function') igInit();
  if (tabs[0] === 'blog' && typeof blogInit === 'function') blogInit();
}

function fcAdminToggleScopeRow() {
  const adm = document.getElementById('fc_admin')?.checked;
  const row = document.getElementById('fc_admin_scope_row');
  if (row) row.style.display = adm ? 'block' : 'none';
}

function fcPainelModoFromCliente(c) {
  if (!c || !parseInt(c.admin, 10)) return 'full';
  const raw = c.admin_painel_tabs;
  if (raw == null || raw === '') return 'full';
  try {
    const a = typeof raw === 'string' ? JSON.parse(raw) : raw;
    if (Array.isArray(a) && a.some((x) => String(x).toLowerCase() === 'whatsapp')) return 'whatsapp';
    if (Array.isArray(a) && a.some((x) => String(x).toLowerCase() === 'instagram')) return 'instagram';
    if (Array.isArray(a) && a.some((x) => String(x).toLowerCase() === 'blog')) return 'blog';
  } catch (e) {}
  return 'full';
}

// ── Sidebar collapse ────────────────────────────────────────────────────────
function sbToggleCollapse() {
  const sb = document.querySelector('.sidebar');
  const collapsed = sb.classList.toggle('collapsed');
  localStorage.setItem('adminSbCollapsed', collapsed ? '1' : '0');
}
(function() {
  if (localStorage.getItem('adminSbCollapsed') === '1')
    document.querySelector('.sidebar').classList.add('collapsed');
})();

function switchTab(n) {
  const tabs = window._adminPainelTabs || adminPainelTabs || ['*'];
  if (tabs.length && !tabs.includes('*') && !tabs.includes(n)) {
    toast('Sem acesso a esta área do painel.', 'err');
    return;
  }
  document.querySelectorAll('.sb-item[data-tab]').forEach(t => t.classList.toggle('active', t.dataset.tab === n));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-'+n).classList.add('active');
  document.getElementById('tbCurrent').textContent = TAB_LABELS[n] || n;
  if (n === 'whatsapp') {
    waInboxEnsureLoaded();
  }
  if (n === 'instagram' && typeof igInit === 'function') {
    igInit();
  }
  if (n === 'blog' && typeof blogInit === 'function') {
    blogInit();
  }
  if (n === 'parceiros' && typeof parceiroInit === 'function') {
    parceiroInit();
  }
}

// Init
(async () => {
  const me = await api('me');
  if (!me.logged || !me.admin) { location.href = 'login.php'; return; }
  if (me.csrf) _csrfToken = me.csrf;
  adminPainelTabs = Array.isArray(me.admin_tabs) && me.admin_tabs.length ? me.admin_tabs : ['*'];
  window._adminPainelTabs = adminPainelTabs;

  document.getElementById('sbNome').textContent = me.nome;
  document.getElementById('sbAvatar').textContent = me.nome.charAt(0).toUpperCase();
  // 2FA obrigatório e ainda não ativado: só o Perfil (admin-hidro.js), sem carregar o restante.
  if (me.precisa_2fa) {
    if (typeof window.aqExigir2fa === 'function') window.aqExigir2fa();
    return;
  }
  const urole = document.querySelector('.sb-urole');
  if (urole) {
    if (adminPainelTabs.includes('*')) urole.textContent = 'Super Admin';
    else if (adminPainelTabs.includes('instagram')) urole.textContent = 'Colaborador · Instagram';
    else if (adminPainelTabs.includes('blog')) urole.textContent = 'Colaborador · Blog';
    else urole.textContent = 'Colaborador · WhatsApp';
  }

  const painelLimitado = !adminPainelTabs.includes('*');
  if (painelLimitado) {
    applyAdminPainelRestrictions();
    await loadClientes().catch(() => {});
    waInboxRefreshBadge();
    setInterval(waInboxRefreshBadge, 30000);
  } else {
    Promise.all([loadClientes(), loadSistemas(), checkMonitronStatus(), loadBloqueios(), loadIoConfig(), loadContratosVG(), loadPerfisDisponiveis(), loadCondOv(), loadVgExtraCards()]);
    _startCondOvAutoRefresh();
    setTimeout(() => { if (typeof vgInit === 'function') vgInit(); }, 0);
    async function _pollChamados() {
      const stats = await api('chamado_stats').catch(() => null);
      if (!stats) return;
      const total = parseInt(stats.aberto||0) + parseInt(stats.em_andamento||0) + parseInt(stats.aguardando||0);
      const btn  = document.getElementById('tbAlertChamados');
      const sbbg = document.getElementById('sbBadgeChamados');
      if (btn)  { btn.style.display  = total > 0 ? '' : 'none'; btn.title = total + ' chamado' + (total!==1?'s':'')+' aberto'+(total!==1?'s':''); }
      if (sbbg) { sbbg.style.display = total > 0 ? '' : 'none'; sbbg.textContent = total; }
    }
    _pollChamados();
    setInterval(_pollChamados, 60000);
    waInboxRefreshBadge();
    setInterval(waInboxRefreshBadge, 30000);
    setInterval(() => {
      const tab = document.getElementById('tab-visaogeral');
      if (tab && tab.classList.contains('active')) {
        loadMonitronApiCard().catch(() => {});
        loadMqttIngestCard().catch(() => {});
      }
    }, 75000);
  }

  let _searchTimer;
  document.getElementById('tbSearch').addEventListener('input', function() {
    clearTimeout(_searchTimer);
    const q = this.value.trim();
    _searchTimer = setTimeout(() => {
      const activeTab = document.querySelector('.tab-content.active')?.id?.replace('tab-','') || '';
      if (activeTab === 'clientes' || activeTab === 'visaogeral') {
        clienteSearch = q; renderClientes();
      } else if (activeTab === 'sistemas') {
        renderSistemas(q);
      } else if (q) {
        clienteSearch = q; switchTab('clientes'); renderClientes();
      }
    }, 250);
  });

  document.getElementById('fc_cep').addEventListener('input', function() {
    this.value = formatCep(this.value);
    if (this.value.replace(/\D/g,'').length === 8) buscarCep(this.value);
  });

  if (typeof igOAuthParams === 'function') {
    const igP = igOAuthParams();
    if (igP.get('oauth_ok') || igP.get('oauth_err') || (location.hash || '').startsWith('#instagram')) {
      switchTab('instagram');
    }
  }
})();

let _csrfToken = '';
async function api(action, opts = {}) {
  const headers = { ...(opts.headers || {}) };
  if ((opts.method || 'GET').toUpperCase() === 'POST' && _csrfToken) {
    headers['X-CSRF-Token'] = _csrfToken;
  }
  const r = await fetch('api/?action=' + action, { credentials: 'include', cache: 'no-store', ...opts, headers });
  if (!r.ok) {
    let errMsg = r.statusText;
    try { const j = await r.json(); if (j && j.error) errMsg = j.error; } catch(e) {}
    console.error('API error', action, r.status, errMsg);
    return { error: errMsg };
  }
  return r.json().catch(e => { console.error('API JSON parse error', action, e); return {}; });
}
async function post(action, body) {
  return api(action, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
}

async function checkMonitronStatus() {
  const d = await api('monitron_status');
  if (d.warning === 'TOKEN_EXPIRING') {
    const banner = document.getElementById('bannerTokenActive');
    document.getElementById('bannerTokenMsg').textContent = d.message || '';
    document.getElementById('bannerTokenTime').textContent = d.detected ? 'Expira em: ' + d.detected : '';
    banner.style.display = 'flex';
  }
}

async function loadClientes() {
  const d = await api('admin_clientes');
  clientes = d.clientes || [];
  const total   = clientes.filter(c=>!c.admin).length;
  const ativos  = clientes.filter(c=>!c.admin && c.ativo).length;
  const admins  = clientes.filter(c=> c.admin).length;
  document.getElementById('statClientes').textContent = total;
  document.getElementById('statAtivos').textContent   = ativos;
  document.getElementById('statAdmins').textContent   = admins;
  document.getElementById('statAtivosPercent').textContent = total ? Math.round(ativos/total*100)+'% de ativação' : '—';
  const inativos = clientes.filter(c=>!c.admin && !c.ativo).length;
  const elInativo = document.getElementById('statInativos');
  if (elInativo) elInativo.textContent = inativos;
  const vendN = clientes.filter(c => c.vendedor && !c.admin).length;
  const subCli = document.getElementById('vgKpiCliSub');
  if (subCli) subCli.textContent = `Vendedores: ${vendN} · Contas cliente: ${total}`;
  const subAtv = document.getElementById('vgKpiAtvSub');
  if (subAtv) subAtv.textContent = inativos ? `${inativos} conta(s) inativa(s)` : 'Sem contas inativas';
  const subInat = document.getElementById('vgKpiInatSub');
  if (subInat) subInat.textContent = total ? `${Math.round(inativos / Math.max(total, 1) * 100)}% do universo cliente` : '—';
  const subAdm = document.getElementById('vgKpiAdmSub');
  if (subAdm) {
    const admInat = clientes.filter(c => c.admin && !c.ativo).length;
    subAdm.textContent = admInat ? `${admInat} admin(s) inativo(s)` : 'Todos os admins ativos';
  }
  document.getElementById('sbBadgeClientes').textContent = total;
  renderClientes();
  renderAdmins();
}

function setClienteFilter(f) {
  clienteFilter = f;
  document.querySelectorAll('.cli-filter-tab, .vg-filter-tab').forEach(t => t.classList.toggle('active', t.dataset.filter === f));
  renderClientes();
}

function initials(nome) {
  return (nome||'').split(' ').filter(Boolean).slice(0,2).map(w=>w[0].toUpperCase()).join('');
}
const AV_COLORS = ['','g','p','a'];

function renderAdmins() {
  const el = document.getElementById('tabelaAdmins');
  const rows = clientes.filter(c => c.admin);
  document.getElementById('badgeAdmins').textContent = rows.length + ' registros';
  if (!rows.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🔐</div><div class="empty-text">Nenhum administrador adicional</div><div class="empty-sub">Crie uma conta de administrador ou colaborador só WhatsApp</div></div>';
    return;
  }
  el.innerHTML = `<table><thead><tr><th>Administrador</th><th>Telefone</th><th>WhatsApp alertas</th><th>Status</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody>`
    + rows.map((c,i) => {
      const modo = fcPainelModoFromCliente(c);
      const scopeChip = modo === 'whatsapp'
        ? '<span class="status-chip sc-inactive" style="font-size:.52rem;padding:.08rem .38rem;vertical-align:middle;margin-left:.28rem;border-color:#0bd37f66;color:#a9f2ce">Só WhatsApp</span>'
        : '';
      return `<tr>
      <td><div class="user-cell"><div class="user-av ${AV_COLORS[i%4]}">${initials(c.nome)}</div><div><div class="user-name">${esc(c.nome)} <span class="status-chip sc-admin" style="font-size:.58rem;padding:.1rem .42rem;vertical-align:middle;margin-left:.3rem">ADMIN</span>${scopeChip}</div><div class="user-email">${esc(c.email)}</div></div></div></td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.7rem">${esc(c.telefone||'—')}</td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.65rem">${(+c.alertas_whatsapp && c.telefone_whatsapp) ? esc(String(c.telefone_whatsapp)) : '—'}</td>
      <td><span class="status-chip ${c.ativo?'sc-active':'sc-inactive'}"><span class="dot"></span>${c.ativo?'Ativo':'Inativo'}</span></td>
      <td style="color:var(--txt2);font-size:.7rem;font-family:'JetBrains Mono',monospace">${c.ultimo_login?(c.ultimo_login+'').substring(0,16).replace('T',' '):'Nunca'}</td>
      <td>
        <button class="action-btn" title="Editar" onclick="openEditar(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn ${c.ativo?'danger':''}" title="${c.ativo?'Desativar':'Ativar'}" onclick="toggleAtivo(${c.id},${c.ativo})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8">${c.ativo?'<circle cx="8" cy="8" r="6"/><path d="M5 8h6"/>':'<circle cx="8" cy="8" r="6"/><path d="M6 6l4 4M10 6l-4 4"/>'}</svg></button>
      </td>
    </tr>`;
    }).join('') + '</tbody></table>';
}

function renderClientes() {
  const el = document.getElementById('tabelaClientes');
  let rows = clientes.filter(c => !c.admin);
  if (clienteFilter === 'ativos')   rows = rows.filter(c => c.ativo);
  if (clienteFilter === 'inativos') rows = rows.filter(c => !c.ativo);
  if (clienteSearch) {
    const q = clienteSearch.toLowerCase();
    rows = rows.filter(c => (c.nome||'').toLowerCase().includes(q) || (c.email||'').toLowerCase().includes(q) || (c.telefone||'').toLowerCase().includes(q) || (String(c.telefone_whatsapp||'')).toLowerCase().includes(q));
  }
  document.getElementById('badgeClientes').textContent = rows.length + ' registros';
  if (!rows.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">👥</div><div class="empty-text">Nenhum cliente encontrado</div><div class="empty-sub">Crie um novo cliente com o botão acima</div></div>';
    return;
  }
  const tableHTML = `<table><thead><tr><th>Cliente</th><th>Telefone</th><th>WhatsApp alertas</th><th>Status</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody>`
    + rows.map((c,i) => `<tr>
      <td><div class="user-cell"><div class="user-av ${AV_COLORS[i%4]}">${initials(c.nome)}</div><div><div class="user-name">${esc(c.nome)}</div><div class="user-email">${esc(c.email)}</div></div></div></td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.7rem">${esc(c.telefone||'—')}</td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.65rem">${(+c.alertas_whatsapp && c.telefone_whatsapp) ? esc(String(c.telefone_whatsapp)) : '—'}</td>
      <td><span class="status-chip ${c.ativo?'sc-active':'sc-inactive'}"><span class="dot"></span>${c.ativo?'Ativo':'Inativo'}</span></td>
      <td style="color:var(--txt2);font-size:.7rem;font-family:'JetBrains Mono',monospace">${c.ultimo_login?(c.ultimo_login+'').substring(0,16).replace('T',' '):'Nunca'}</td>
      <td>
        <button class="action-btn" title="Sistemas" onclick="openPerm(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="7" width="8" height="7" rx="1.5"/><path d="M6 7V5a2 2 0 014 0v2"/></svg></button>
        <button class="action-btn" title="Editar" onclick="openEditar(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn ${c.ativo?'danger':''}" title="${c.ativo?'Desativar':'Ativar'}" onclick="toggleAtivo(${c.id},${c.ativo})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8">${c.ativo?'<circle cx="8" cy="8" r="6"/><path d="M5 8h6"/>':'<circle cx="8" cy="8" r="6"/><path d="M6 6l4 4M10 6l-4 4"/>'}</svg></button>
      </td>
    </tr>`).join('') + '</tbody></table>';
  el.innerHTML = tableHTML;
  // Replica na Visão Geral
  const vgEl = document.getElementById('tabelaClientesVG');
  if (vgEl) { vgEl.innerHTML = tableHTML; }
  const vgBadge = document.getElementById('badgeClientesVG');
  if (vgBadge) vgBadge.textContent = rows.length + ' registros';
  // Atualiza painel de atividade após ter os dados
  renderAtividadeVG();
}

async function loadSistemas() {
  const d = await api('admin_sistemas_monitron');
  sistemasMonitron = d.sistemas || [];
  window.sistemasMonitron = sistemasMonitron; // expõe para outros blocos <script>
  document.getElementById('statSistemas').textContent = sistemasMonitron.length;
  document.getElementById('sbBadgeSistemas').textContent = sistemasMonitron.length;
  document.getElementById('badgeSistemas').textContent = sistemasMonitron.length + ' sistemas';

  const sisAtivos = sistemasMonitron.filter(s => s.ativo !== false).length;
  const sisInat = sistemasMonitron.length - sisAtivos;
  const subSis = document.getElementById('vgKpiSisSub');
  if (subSis) subSis.textContent = `${sisAtivos} ativo(s) · ${sisInat} inativo(s) na API`;

  const sistemasAtivos = sistemasMonitron.filter(s => s.ativo !== false);
  ['configSysSelect','manutSysSelect'].forEach(id => {
    const sel = document.getElementById(id);
    sel.innerHTML = '<option value="">— Selecione um sistema —</option>'
      + sistemasAtivos.map(s => `<option value="${s.codigo}" data-local="${s.fk_local||''}" data-nome="${esc(s.idtexto)}" data-local-nome="${esc(s.local_nome||'')}">${esc(s.idtexto)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  });

  renderSistemasVG();
  loadStatusAll();
  const el = document.getElementById('tabelaSistemas');
  if (!sistemasMonitron.length) { el.innerHTML = '<div class="empty">Nenhum sistema na API Monitron.</div>'; return; }

  // Agrupar por local
  const grupos = {};
  sistemasMonitron.forEach(s => {
    const key = s.fk_local || '__sem_local';
    if (!grupos[key]) grupos[key] = { nome: s.local_nome || 'Sem local', cod: s.fk_local, sistemas: [] };
    grupos[key].sistemas.push(s);
  });

  const sisIcon = `<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>`;
  const locIcon = `<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 1C5.8 1 4 2.8 4 5c0 3.5 4 9 4 9s4-5.5 4-9c0-2.2-1.8-4-4-4z"/><circle cx="8" cy="5" r="1.5"/></svg>`;
  const chevronSvg = `<svg class="loc-chevron" width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" style="transition:transform .2s;flex-shrink:0;display:block"><path d="M4 6l4 4 4-4"/></svg>`;

  // Estado de collapse salvo no localStorage
  let collapsed = {};
  try { collapsed = JSON.parse(localStorage.getItem('aq_loc_collapsed') || '{}'); } catch(e){}

  const gruposList = Object.values(grupos);
  const rows = gruposList.map(g => {
    const gid = 'loc_' + (g.cod || 'sem');
    const isCollapsed = collapsed[gid] === true;
    const renameBtn = g.cod
      ? `<button class="action-btn" style="margin-right:.3rem" title="Renomear Local" onclick="event.stopPropagation();openRenomearLocal(${g.cod},'${esc(g.nome)}')"><svg width="10" height="10" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>`
      : '';
    const groupRow = `<tr class="loc-group-header" data-gid="${gid}" onclick="toggleLocalGrupo(this)" style="cursor:pointer;user-select:none">
      <td colspan="6" style="padding:.45rem .9rem;background:rgba(0,180,255,.04);border-top:1px solid rgba(0,180,255,.1);border-bottom:${isCollapsed?'1px solid rgba(0,180,255,.08)':'none'}">
        <div style="display:flex;align-items:center;gap:.5rem">
          <span style="color:var(--cyan);opacity:.7;display:flex">${locIcon}</span>
          <span style="font-size:.72rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--txt2)">${esc(g.nome)}</span>
          <span style="font-size:.68rem;color:var(--txt3);margin-left:.2rem">${g.sistemas.length} sistema${g.sistemas.length !== 1 ? 's' : ''}</span>
          <span style="margin-left:auto;display:flex;align-items:center">${renameBtn}<span style="color:var(--txt3);display:flex;transform:${isCollapsed?'rotate(-90deg)':'rotate(0)'};transition:transform .2s">${chevronSvg}</span></span>
        </div>
      </td>
    </tr>`;
    const dataRows = g.sistemas.map(s => `<tr class="loc-row-${gid}" style="display:${isCollapsed?'none':'table-row'}">
      <td style="padding:.6rem .9rem;vertical-align:middle;width:72px">
        <span style="font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.75rem;font-weight:600;background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:5px;padding:.18rem .45rem">#${s.codigo}</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle">
        <div style="display:flex;align-items:center;gap:.6rem">
          <div style="width:28px;height:28px;border-radius:6px;background:linear-gradient(135deg,#0d2844,#1a5cad);display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(0,180,255,.2)">${sisIcon}</div>
          <div>
            <div style="font-size:.8rem;font-weight:600;color:var(--txt);line-height:1.2">
              ${s.alias ? `<span style="color:var(--cyan)">${esc(s.alias)}</span> <span style="font-size:.65rem;color:var(--txt3);font-weight:400">(${esc(s.idtexto)})</span>` : esc(s.idtexto)}
            </div>
            <div style="font-size:.68rem;color:var(--txt3);font-family:'JetBrains Mono',monospace;margin-top:.1rem">${esc(s.imei||'—')}</div>
          </div>
        </div>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:140px">
        <span class="status-chip sc-admin" style="font-size:.68rem;padding:.22rem .6rem">${esc(s.tiposistemaNome||'—')}</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:110px;color:var(--txt3);font-size:.75rem;font-family:'JetBrains Mono',monospace">${(s.data_cadastro||'').substring(0,10)}</td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:68px;text-align:center" id="scoreCell_${s.codigo}">
        <span style="font-size:.65rem;color:var(--txt3)">—</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:80px">
        <div style="display:flex;align-items:center;gap:.3rem">
          <a class="action-btn" href="${[11,62].includes(s.tiposistemaCodigo)?'dashboard_nivel':'dashboard'}.php?sistema=${s.codigo}" target="_blank" title="Ver dashboard"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2H2v12h12v-4M10 2h4v4M8 8l6-6"/></svg></a>
          <button class="action-btn" title="Configurar sistema" onclick="openSistemaConfig(${s.codigo})" style="${s.ativo===false?'color:var(--txt3)':''}"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8" cy="8" r="2.5"/><path d="M8 1v2M8 13v2M1 8h2M13 8h2M3.05 3.05l1.41 1.41M11.54 11.54l1.41 1.41M3.05 12.95l1.41-1.41M11.54 4.46l1.41-1.41"/></svg></button>
          ${s.ativo===false ? `<span style="font-size:.58rem;padding:.1rem .35rem;background:rgba(240,68,90,.12);color:var(--red);border:1px solid rgba(240,68,90,.25);border-radius:4px">off</span>` : ''}
        </div>
      </td>
    </tr>`).join('');
    return groupRow + dataRows;
  }).join('');

  el.innerHTML = `<table style="table-layout:fixed;width:100%">
    <thead><tr>
      <th style="width:90px;padding:.55rem .9rem">Cód.</th>
      <th style="padding:.55rem .9rem">Nome / IMEI</th>
      <th style="width:140px;padding:.55rem .9rem">Tipo</th>
      <th style="width:110px;padding:.55rem .9rem">Cadastro</th>
      <th style="width:68px;padding:.55rem .9rem;text-align:center" title="Score de Saúde do Sistema (0–100)">Saúde</th>
      <th style="width:120px;padding:.55rem .9rem">Ações</th>
    </tr></thead>
    <tbody>${rows}</tbody>
  </table>`;

  // Carrega scores em background
  _loadScoresSistemas();
}

// ── SCORE DE SAÚDE (R5) ──────────────────────────────────────────────────────
async function _loadScoresSistemas() {
  const codigos = sistemasMonitron.map(s => s.codigo).join(',');
  if (!codigos) return;
  const d = await api(`admin_scores_get&codigos=${codigos}`).catch(() => null);
  if (!d?.scores) return;
  Object.entries(d.scores).forEach(([cod, sc]) => {
    const cell = document.getElementById(`scoreCell_${cod}`);
    if (!cell) return;
    const s = sc.score;
    const cor  = s >= 80 ? '#00d97e' : s >= 60 ? '#f5a623' : '#f0445a';
    const lbl  = s >= 80 ? 'Ótimo' : s >= 60 ? 'Regular' : 'Crítico';
    const tips = [
      `Disponibilidade: ${sc.disponibilidade}/25`,
      `Nível médio: ${sc.nivel_medio}/25${sc.nivel_med_val !== null ? ' ('+sc.nivel_med_val+'%)' : ''}`,
      `Bombas: ${sc.bombas}/25`,
      `Manutenção: ${sc.manutencao}/25${sc.dias_manut !== null ? ' ('+sc.dias_manut+'d atrás)' : ''}`,
    ].join('\n');
    cell.innerHTML = `<div title="${tips}" style="cursor:help;display:inline-flex;flex-direction:column;align-items:center;gap:1px">
      <span style="font-size:.8rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:${cor};line-height:1">${s}</span>
      <span style="font-size:.57rem;color:${cor};opacity:.75;font-weight:600">${lbl}</span>
    </div>`;
  });
}

function toggleLocalGrupo(headerRow) {
  const gid = headerRow.dataset.gid;
  const chevronEl = headerRow.querySelector('.loc-chevron');
  let collapsed = {};
  try { collapsed = JSON.parse(localStorage.getItem('aq_loc_collapsed') || '{}'); } catch(e){}

  const dataRows = headerRow.closest('table').querySelectorAll('.' + CSS.escape('loc-row-' + gid));
  const firstRow = dataRows[0];
  const isNowCollapsed = firstRow && firstRow.style.display !== 'none';

  dataRows.forEach(r => r.style.display = isNowCollapsed ? 'none' : 'table-row');
  const td = headerRow.querySelector('td');
  if (td) td.style.borderBottom = isNowCollapsed ? '1px solid rgba(0,180,255,.08)' : 'none';
  if (chevronEl) chevronEl.style.transform = isNowCollapsed ? 'rotate(-90deg)' : 'rotate(0)';

  collapsed[gid] = isNowCollapsed;
  localStorage.setItem('aq_loc_collapsed', JSON.stringify(collapsed));
}

// ── VISÃO GERAL: painéis laterais ───────────────────────────────────────────
function renderSistemasVG() {
  const el = document.getElementById('sistemasVGContent');
  if (!el) return;
  const lista = sistemasMonitron.filter(s => s.ativo !== false);
  const bd = document.getElementById('badgeSistemasVG');
  if (bd) bd.textContent = lista.length + ' sistemas';
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum sistema</div>'; return; }
  const sisIcon = `<svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>`;
  el.innerHTML = `<div class="sys-list" style="max-height:340px;overflow-y:auto">` +
    lista.map(s => {
      const hasStatus = s.codigo in statusMap;
      const online = statusMap[s.codigo];
      const dot = hasStatus
        ? `<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:${online?'var(--green)':'var(--red)'};flex-shrink:0;margin-left:auto" title="${online?'Online':'Offline'}"></span>`
        : `<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--txt3);flex-shrink:0;margin-left:auto" title="Verificando..."></span>`;
      const sub = `#${s.codigo} · ${esc(s.tiposistemaNome||'—')} · ${esc((s.imei||'').substring(0,14) || '—')}`;
      return `<div class="sys-item" onclick="location.href='dashboard.php?sistema=${s.codigo}'">
        <div class="sys-icon">${sisIcon}</div>
        <div class="sys-info">
          <div class="sys-name">${esc(s.alias || s.idtexto)}</div>
          <div class="sys-loc">${esc(s.local_nome||'Sem local')}</div>
          <div class="sys-loc" style="font-size:.58rem;opacity:.85;margin-top:.1rem">${sub}</div>
        </div>
        ${dot}
      </div>`;
    }).join('') +
    `</div>`;
}

async function loadStatusAll() {
  try {
    const d = await api('admin_status_all');
    if (d.status) {
      statusMap  = d.status;
      updatesMap = d.updates || {};
      nivelSupMap = d.nivelSup || {};
      nivelInfMap = d.nivelInf || {};
      renderSistemasVG();
      renderAtividadeVG();
      renderCondOv();
      // Atualiza card de status de sistemas na visão geral
      const onCnt  = Object.values(statusMap).filter(v=>v===true).length;
      const offCnt = Object.values(statusMap).filter(v=>v===false).length;
      const totCnt = Object.keys(statusMap).length;
      const elOn  = document.getElementById('statSistemasOnline');
      const elOff = document.getElementById('statSistemasOffline');
      if (elOn)  elOn.textContent  = onCnt;
      if (elOff) elOff.textContent = offCnt + ' offline · ' + (totCnt ? Math.round(onCnt/totCnt*100) : '—') + '% up';
      const subSt = document.getElementById('vgKpiSisStatusSub');
      if (subSt) {
        const sem = sistemasMonitron.filter(s => s.ativo !== false && statusMap[s.codigo] === undefined).length;
        subSt.textContent = totCnt ? `${totCnt} com telemetria · ${sem} sem leitura recente` : 'Sem dados de status';
      }
    }
  } catch (e) { /* silencioso */ }
}

// ── MULTI-CONDOMÍNIO OVERVIEW (A1) ────────────────────────────────────────────
let condOvData       = [];
let nivelSupMap      = {};
let nivelInfMap      = {};
let _condOvInterval  = null;

/** "dd/mm/aaaa hh:mm:ss" (Monitron, horário de Brasília) → timestamp em ms, ou null. */
function aqDataMonitronTs(txt) {
  const m = /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/.exec(String(txt || '').trim());
  if (!m) return null;
  const ts = Date.parse(`${m[3]}-${m[2]}-${m[1]}T${m[4]}:${m[5]}:${m[6]}-03:00`);
  return isNaN(ts) ? null : ts;
}

/** "há 5 min", "há 3 h", "há 150 dias". */
function aqTempoDesde(ts) {
  const min = Math.max(0, Math.round((Date.now() - ts) / 60000));
  if (min < 60) return `há ${min} min`;
  if (min < 2880) return `há ${Math.round(min / 60)} h`;
  return `há ${Math.floor(min / 1440)} dias`;
}

async function loadCondOv(force) {
  try {
    const d = await api('admin_condominios_overview');
    if (d.ok) {
      condOvData = d.condominios || [];
      renderCondOv();
      const now = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      document.getElementById('condOvRefreshInfo').textContent = 'Atualizado ' + now;
    }
  } catch (e) { /* silencioso */ }
}

function renderCondOv() {
  const el = document.getElementById('condOvGrid');
  if (!el || !condOvData.length) {
    if (el) el.innerHTML = '<div class="empty" style="padding:1.5rem;grid-column:1/-1">Nenhum condomínio cadastrado</div>';
    return;
  }

  let online = 0, alertaTotal = 0;
  const cards = condOvData.map(c => {
    // Calcular status geral e niveis
    let totalSis = c.sistemas.length;
    let onlineSis = 0;
    let nivelSupVals = [], nivelInfVals = [];
    let ultimoDado = null; // leitura mais recente entre os sistemas offline

    c.sistemas.forEach(s => {
      const cod = s.codigo;
      if (statusMap[cod] === true) {
        onlineSis++; online++;
        // Níveis só de sistemas online: offline, a Monitron devolve valores congelados (às vezes de meses).
        if (nivelSupMap[cod] !== null && nivelSupMap[cod] !== undefined) nivelSupVals.push(nivelSupMap[cod]);
        if (nivelInfMap[cod] !== null && nivelInfMap[cod] !== undefined) nivelInfVals.push(nivelInfMap[cod]);
      } else {
        const ts = aqDataMonitronTs(updatesMap[cod]);
        if (ts && (!ultimoDado || ts > ultimoDado.ts)) ultimoDado = { ts, txt: updatesMap[cod] };
      }
    });
    alertaTotal += c.alertas;

    const nivelSup = nivelSupVals.length ? Math.round(nivelSupVals.reduce((a,b)=>a+b,0) / nivelSupVals.length) : null;
    const nivelInf = nivelInfVals.length ? Math.round(nivelInfVals.reduce((a,b)=>a+b,0) / nivelInfVals.length) : null;

    // Cor de status
    const allOffline = totalSis > 0 && onlineSis === 0;
    const someOffline = onlineSis > 0 && onlineSis < totalSis;
    const statusColor = allOffline ? '#ff4d4d' : (someOffline ? '#f59e0b' : '#00d97e');
    const statusLabel = allOffline ? 'Offline' : (someOffline ? 'Parcial' : 'Online');

    // Cor de nível
    const lvlColor = (v) => v === null ? 'var(--txt3)' : (v < 20 ? '#ff4d4d' : (v < 40 ? '#f59e0b' : '#00d97e'));

    const alertBadge = c.alertas > 0
      ? `<span style="background:rgba(255,77,77,.15);color:#ff4d4d;border:1px solid rgba(255,77,77,.3);border-radius:5px;padding:.12rem .45rem;font-size:.68rem;font-weight:700">${c.alertas} alerta${c.alertas>1?'s':''}</span>`
      : `<span style="background:rgba(0,217,126,.08);color:#00d97e;border:1px solid rgba(0,217,126,.2);border-radius:5px;padding:.12rem .45rem;font-size:.68rem">OK</span>`;

    const nomeAbrev = c.nome.replace(/^Condomin[oi]o\s*[-–]\s*/i,'').replace(/^Residencial\s+/i,'');

    const primeiroSis = c.sistemas.length ? c.sistemas[0].codigo : 0;
    return `<div style="background:var(--card);border:1px solid var(--rim);border-radius:12px;padding:.85rem 1rem;display:flex;flex-direction:column;gap:.55rem;cursor:pointer;transition:border-color .15s"
        onmouseover="this.style.borderColor='rgba(0,180,255,.3)'" onmouseout="this.style.borderColor='var(--rim)'"
        onclick="abrirAlertasCondo(${primeiroSis})">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
        <div style="font-size:.82rem;font-weight:700;color:var(--txt);line-height:1.3;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(c.nome)}">${esc(nomeAbrev)}</div>
        ${alertBadge}
      </div>
      <div style="display:flex;align-items:center;gap:.5rem">
        <span style="width:7px;height:7px;border-radius:50%;background:${statusColor};flex-shrink:0;box-shadow:0 0 5px ${statusColor}55"></span>
        <span style="font-size:.72rem;color:${statusColor};font-weight:600">${statusLabel}</span>
        <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">${onlineSis}/${totalSis} sistema${totalSis!==1?'s':''}</span>
      </div>
      <div style="display:flex;gap:.8rem">
        ${nivelSup !== null ? `<div style="flex:1">
          <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">Sup</div>
          <div style="height:5px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden">
            <div style="height:100%;width:${nivelSup}%;background:${lvlColor(nivelSup)};border-radius:3px;transition:width .4s"></div>
          </div>
          <div style="font-size:.7rem;color:${lvlColor(nivelSup)};font-weight:600;margin-top:.15rem">${nivelSup}%</div>
        </div>` : ''}
        ${nivelInf !== null ? `<div style="flex:1">
          <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">Inf</div>
          <div style="height:5px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden">
            <div style="height:100%;width:${nivelInf}%;background:${lvlColor(nivelInf)};border-radius:3px;transition:width .4s"></div>
          </div>
          <div style="font-size:.7rem;color:${lvlColor(nivelInf)};font-weight:600;margin-top:.15rem">${nivelInf}%</div>
        </div>` : ''}
        ${nivelSup === null && nivelInf === null ? (allOffline && ultimoDado
          ? `<div style="font-size:.7rem;color:var(--txt3);line-height:1.4">Sem comunicação · último dado ${aqTempoDesde(ultimoDado.ts)}<br><span style="opacity:.8">${esc(ultimoDado.txt.slice(0, 10))}</span></div>`
          : `<div style="font-size:.7rem;color:var(--txt3)">Nível não disponível</div>`) : ''}
      </div>
    </div>`;
  });

  el.innerHTML = cards.join('');
  document.getElementById('condOvBadge').textContent = condOvData.length + ' condomínio' + (condOvData.length!==1?'s':'');
  const totalAlertas = condOvData.reduce((s,c) => s + (c.alertas||0), 0);
  const elAl = document.getElementById('statAlertasPendentes');
  if (elAl) elAl.textContent = totalAlertas;
  const subAl = document.getElementById('vgKpiAlertasSub');
  if (subAl) {
    const comAlerta = condOvData.filter(c => (c.alertas || 0) > 0).length;
    subAl.textContent = comAlerta ? `${comAlerta} cond. com alerta` : 'Nenhum condomínio com alerta';
  }
}

function abrirAlertasCondo(sistemaCodigo) {
  switchTab('historico');
  // Troca para sub-aba de alertas
  if (typeof switchHTab === 'function') switchHTab('alertas');
  // Pré-seleciona o sistema no filtro
  const sel = document.getElementById('hAlertSys');
  if (sel && sistemaCodigo) {
    // Espera o select ser populado (pode estar carregando) e seleciona
    const trySelect = () => {
      const opt = Array.from(sel.options).find(o => parseInt(o.value) === sistemaCodigo);
      if (opt) {
        sel.value = opt.value;
        if (typeof buscarAlertasHistorico === 'function') buscarAlertasHistorico();
      } else {
        setTimeout(trySelect, 200);
      }
    };
    trySelect();
  } else if (typeof buscarAlertasHistorico === 'function') {
    buscarAlertasHistorico();
  }
}

function _startCondOvAutoRefresh() {
  if (_condOvInterval) clearInterval(_condOvInterval);
  // Cada 60s: busca dados do DB (alertas etc) + status ao vivo já vem do loadStatusAll que roda em paralelo
  _condOvInterval = setInterval(async () => {
    await Promise.all([loadCondOv(), loadStatusAll()]);
  }, 60000);
}

function renderAtividadeVG() {
  const el = document.getElementById('atividadeVGContent');
  if (!el) return;
  const lista = sistemasMonitron
    .filter(s => s.ativo !== false)
    .map(s => ({ ...s, upd: updatesMap[s.codigo] || null }))
    .sort((a,b) => {
      if (!a.upd && !b.upd) return 0;
      if (!a.upd) return 1;
      if (!b.upd) return -1;
      return new Date(b.upd) - new Date(a.upd);
    });
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhuma atividade registrada.</div>'; return; }
  const onlineN = lista.filter(s => statusMap[s.codigo] === true).length;
  const offN = lista.filter(s => statusMap[s.codigo] === false).length;
  el.innerHTML = `<div style="max-height:min(52vh,420px);overflow-y:auto">` +
    lista.map(s => {
      const online = statusMap[s.codigo];
      const dotColor = (s.codigo in statusMap) ? (online ? 'green' : 'red') : 'blue';
      const upd = s.upd ? (s.upd+'').substring(0,16).replace('T',' ') : '—';
      const tipo = esc(s.tiposistemaNome || '—');
      const cod = s.codigo != null ? '#' + esc(String(s.codigo)) : '';
      return `<div class="activity-item">
        <div class="act-dot ${dotColor}"></div>
        <div>
          <div class="act-text"><strong>${esc(s.idtexto)}</strong> ${cod} — ${esc(s.local_nome||'Sem local')}</div>
          <div class="act-time" style="font-size:.62rem;color:var(--txt3)">${tipo} · IMEI ${esc(s.imei||'—')}</div>
          <div class="act-time">Última atualização: ${upd}</div>
        </div>
      </div>`;
    }).join('') +
    `</div><div class="kpi-sub" style="margin-top:.45rem;border-top:1px solid rgba(0,180,255,.08);padding-top:.35rem">${lista.length} sistema(s) listado(s) · <span style="color:var(--green)">${onlineN} online</span> · <span style="color:var(--red)">${offN} offline</span> · ${lista.length - onlineN - offN} sem telemetria</div>`;
}

// ── MODAL CLIENTE ──────────────────────────────────────────────────────────────
const FC_ADDR = ['fc_cep','fc_logradouro','fc_numero','fc_complemento','fc_bairro','fc_cidade','fc_estado'];

function openNovoCliente() {
  ['fc_id','fc_nome','fc_email','fc_tel','fc_whatsapp','fc_senha',...FC_ADDR].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
  document.getElementById('fc_admin').checked    = false;
  document.getElementById('fc_vendedor').checked = false;
  const rFull = document.querySelector('input[name="fc_admin_scope"][value="full"]');
  const rWa = document.querySelector('input[name="fc_admin_scope"][value="whatsapp"]');
  const rIg = document.querySelector('input[name="fc_admin_scope"][value="instagram"]');
  if (rFull) rFull.checked = true;
  if (rWa) rWa.checked = false;
  if (rIg) rIg.checked = false;
  fcAdminToggleScopeRow();
  document.getElementById('fc_email').disabled = false;
  document.getElementById('fc_senha_hint').style.display = 'none';
  document.getElementById('modalTitulo').textContent = 'Novo Cliente';
  openModal('modalCliente');
}
function openEditar(id) {
  const c = clientes.find(x=>x.id===id); if (!c) return;
  document.getElementById('fc_id').value         = c.id;
  document.getElementById('fc_nome').value        = c.nome||'';
  document.getElementById('fc_email').value       = c.email||'';
  document.getElementById('fc_tel').value         = c.telefone||'';
  const waIn = document.getElementById('fc_whatsapp');
  if (waIn) waIn.value = (c.telefone_whatsapp != null && String(c.telefone_whatsapp) !== '') ? String(c.telefone_whatsapp) : '';
  document.getElementById('fc_senha').value       = '';
  document.getElementById('fc_cep').value         = c.cep ? formatCep(c.cep) : '';
  document.getElementById('fc_logradouro').value  = c.logradouro||'';
  document.getElementById('fc_numero').value      = c.numero||'';
  document.getElementById('fc_complemento').value = c.complemento||'';
  document.getElementById('fc_bairro').value      = c.bairro||'';
  document.getElementById('fc_cidade').value      = c.cidade||'';
  document.getElementById('fc_estado').value      = c.estado||'';
  document.getElementById('fc_email').disabled   = true;
  document.getElementById('fc_senha_hint').style.display = '';
  document.getElementById('fc_admin').checked    = !!parseInt(c.admin);
  document.getElementById('fc_vendedor').checked = !!parseInt(c.vendedor);
  const modo = fcPainelModoFromCliente(c);
  const rFull = document.querySelector('input[name="fc_admin_scope"][value="full"]');
  const rWa = document.querySelector('input[name="fc_admin_scope"][value="whatsapp"]');
  const rIg = document.querySelector('input[name="fc_admin_scope"][value="instagram"]');
  if (modo === 'whatsapp' && rWa) { rWa.checked = true; }
  else if (modo === 'instagram' && rIg) { rIg.checked = true; }
  else if (rFull) { rFull.checked = true; }
  fcAdminToggleScopeRow();
  document.getElementById('modalTitulo').textContent = 'Editar Cliente';
  openModal('modalCliente');
}
async function salvarCliente() {
  const id  = document.getElementById('fc_id').value;
  const get = i => document.getElementById(i)?.value.trim() || '';
  const nome=get('fc_nome'), email=get('fc_email'), senha=get('fc_senha'),
        telefone=get('fc_tel'), cep=get('fc_cep').replace(/\D/g,''),
        logradouro=get('fc_logradouro'), numero=get('fc_numero'),
        bairro=get('fc_bairro'), cidade=get('fc_cidade'), estado=get('fc_estado');

  if (!nome||!telefone||!cep||!logradouro||!numero||!bairro||!cidade||!estado)
    return toast('Preencha todos os campos obrigatórios (*)','err');
  if (!id && !email) return toast('Email é obrigatório','err');
  if (!id && !senha) return toast('Senha é obrigatória para novo cliente','err');

  const body = { nome, email, senha, telefone, cep, logradouro, numero,
    complemento: get('fc_complemento'), bairro, cidade, estado,
    telefone_whatsapp: get('fc_whatsapp'),
    admin:    document.getElementById('fc_admin').checked,
    vendedor: document.getElementById('fc_vendedor').checked };
  if (document.getElementById('fc_admin').checked) {
    const sc = document.querySelector('input[name="fc_admin_scope"]:checked');
    const scope = sc ? sc.value : 'full';
    body.admin_painel_modo = scope === 'whatsapp' ? 'whatsapp' : (scope === 'instagram' ? 'instagram' : (scope === 'blog' ? 'blog' : 'full'));
    if (scope === 'instagram') body.admin_perfil_id = 1;
    else if (scope === 'full') body.admin_perfil_id = null;
  }
  if (id) body.id = parseInt(id);

  const btn = document.getElementById('btnSalvarCliente');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post(id ? 'admin_editar_cliente' : 'admin_criar_cliente', body);
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) { toast(r.message || (id?'Cliente atualizado!':'Cliente criado!'),'ok'); closeModal('modalCliente'); loadClientes(); }
  else toast(r.error||'Erro ao salvar','err');
}

function formatCep(v) {
  v = v.replace(/\D/g,'').substring(0,8);
  return v.length > 5 ? v.replace(/^(\d{5})(\d)/,'$1-$2') : v;
}

async function buscarCep(cep) {
  cep = cep.replace(/\D/g,'');
  if (cep.length !== 8) return;
  const spin = document.getElementById('fc_cep_spin');
  spin.style.display = 'inline-block';
  try {
    const d = await api(`buscar_cep&cep=${cep}`);
    if (d.error) { toast(d.error, 'err'); return; }
    document.getElementById('fc_logradouro').value = d.logradouro||'';
    document.getElementById('fc_bairro').value     = d.bairro||'';
    document.getElementById('fc_cidade').value     = d.localidade||'';
    document.getElementById('fc_estado').value     = d.uf||'';
    document.getElementById('fc_numero').focus();
  } catch(e) {
    toast('Erro ao consultar CEP','err');
  } finally {
    spin.style.display = 'none';
  }
}
async function toggleAtivo(id, atual) {
  const r = await post('admin_editar_cliente', {id, ativo: !atual});
  if (r.ok) { toast(r.message || (atual?'Desativado':'Ativado'),'ok'); loadClientes(); }
  else toast(r.error||'Erro','err');
}

// ── MODAL PERMISSÕES ──────────────────────────────────────────────────────────
// permAtual = [{codigo, perfil_id}]

async function loadPerfisDisponiveis() {
  if (perfisDisponiveis.length) return; // já carregado
  const d = await api('admin_perfis_listar');
  perfisDisponiveis = d.perfis || [];
  if (!_catalogoData.length) _catalogoData = d.catalogo || [];
}

function getPerfilId(c) {
  const item = permAtual.find(x => x.codigo === c);
  if (item) return item.perfil_id;
  return perfisDisponiveis.length ? perfisDisponiveis[0].id : 0;
}

async function openPerm(cid, nome) {
  document.getElementById('perm_cid').value = cid;
  document.getElementById('permNome').textContent = nome;
  document.getElementById('permBusca').value = '';
  document.getElementById('sistemasList').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  openModal('modalPerm');
  if (!perfisDisponiveis.length) await loadPerfisDisponiveis();
  const d = await api('admin_permissoes&cliente_id='+cid);
  permAtual = (d.permissoes||[]).map(p => ({
    codigo: p.sistema_codigo,
    perfil_id: p.perfil_id || (perfisDisponiveis[0]?.id ?? 0),
  }));
  renderSistemas('');
}

function renderSistemas(f) {
  f = f.toLowerCase();
  const lista = sistemasMonitron.filter(s => !f || s.idtexto.toLowerCase().includes(f) || (s.local_nome||'').toLowerCase().includes(f));
  const el = document.getElementById('sistemasList');
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhum sistema encontrado.</div>'; return; }
  el.innerHTML = lista.map(s => {
    const chk = permAtual.some(x => x.codigo === s.codigo);
    const pid = getPerfilId(s.codigo);
    const opts = perfisDisponiveis.map(p =>
      `<option value="${p.id}"${p.id === pid ? ' selected' : ''}}>${esc(p.nome)}${!p.editavel ? ' ★' : ''}</option>`
    ).join('');
    return `<label class="sistema-item ${chk?'checked':''}" id="si_${s.codigo}" style="align-items:center">
      <input type="checkbox" ${chk?'checked':''} onchange="toggleSis(${s.codigo},this.checked)">
      <div class="sis-info"><div class="sis-nome">${esc(s.idtexto)}</div><div class="sis-local">📍 ${esc(s.local_nome||'Sem local')}</div></div>
      <select id="perfil_${s.codigo}" onchange="setPerfilSis(${s.codigo},+this.value)" ${chk?'':' disabled'} style="background:rgba(255,255,255,.07);border:1px solid var(--rim);border-radius:6px;color:var(--txt);padding:.3rem .5rem;font-size:.78rem;cursor:pointer">${opts}</select>
    </label>`;
  }).join('');
  updCount();
}
function toggleSis(c, chk) {
  const defPerfil = perfisDisponiveis.length ? perfisDisponiveis[0].id : 0;
  if (chk && !permAtual.some(x => x.codigo === c)) permAtual.push({codigo:c, perfil_id: defPerfil});
  if (!chk) permAtual = permAtual.filter(x => x.codigo !== c);
  const el = document.getElementById('si_'+c); if (el) el.classList.toggle('checked', chk);
  const sel = document.getElementById('perfil_'+c); if (sel) sel.disabled = !chk;
  updCount();
}
function setPerfilSis(c, perfil_id) {
  const item = permAtual.find(x => x.codigo === c);
  if (item) item.perfil_id = perfil_id;
}
function updCount() { document.getElementById('permCount').textContent = permAtual.length+' sistema(s) selecionado(s)'; }
async function salvarPermissoes() {
  const cid = parseInt(document.getElementById('perm_cid').value);
  const sistemas = permAtual.map(({codigo:c, perfil_id}) => {
    const s = sistemasMonitron.find(x => x.codigo === c) || {};
    return {codigo:c, nome:s.idtexto||'', perfil_id, local_cod:s.fk_local, local_nome:s.local_nome||''};
  });
  const btn = document.getElementById('btnSalvarPerm');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_salvar_permissoes', {cliente_id:cid, sistemas});
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) { toast(r.vinculados+' sistema(s) vinculado(s)!','ok'); closeModal('modalPerm'); }
  else toast(r.error||'Erro','err');
}


// ── PERFIS DE ACESSO ─────────────────────────────────────────────────────────
let _perfisData    = [];   // [{id, nome, slug, editavel, acoes:[], descricao}]
let _catalogoData  = [];   // [{acao, label, categoria}]

async function loadPerfis() {
  const grid = document.getElementById('perfisGrid');
  grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span></div>';
  const d = await api('admin_perfis_listar');
  if (d.error) { grid.innerHTML = `<div class="empty" style="grid-column:1/-1">❌ ${esc(d.error)}</div>`; return; }
  _perfisData   = d.perfis   || [];
  _catalogoData = d.catalogo || [];
  renderPerfisGrid();
  renderCatalogo();
}

const CATEGORIA_CORES = {
  'Monitoramento':        {bg:'rgba(0,180,255,.10)', color:'#00b4ff'},
  'Configurações':        {bg:'rgba(245,166,35,.10)', color:'#f5a623'},
  'Financeiro':           {bg:'rgba(0,217,126,.10)', color:'#00d97e'},
  'Inteligência Artificial': {bg:'rgba(139,92,246,.10)', color:'#8b5cf6'},
};

function renderPerfisGrid() {
  const grid = document.getElementById('perfisGrid');
  if (!_perfisData.length) {
    grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:2rem 0">Nenhum perfil encontrado.</div>';
    return;
  }
  const byCategoria = {};
  _catalogoData.forEach(c => { byCategoria[c.acao] = c; });

  grid.innerHTML = _perfisData.map(p => {
    const acoesCats = {};
    (p.acoes || []).forEach(a => {
      const cat = byCategoria[a]?.categoria || 'Outros';
      acoesCats[cat] = (acoesCats[cat] || 0) + 1;
    });
    const catTags = Object.entries(acoesCats).map(([cat, n]) => {
      const c = CATEGORIA_CORES[cat] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
      return `<span style="font-size:.65rem;font-weight:600;padding:.18rem .5rem;border-radius:4px;background:${c.bg};color:${c.color}">${cat} (${n})</span>`;
    }).join('');
    const sistemaBadge = !p.editavel
      ? `<span style="font-size:.6rem;font-weight:700;padding:.15rem .45rem;border-radius:4px;background:rgba(0,180,255,.12);color:var(--cyan);margin-left:.4rem">SISTEMA</span>`
      : '';
    const podeExcluir = p.editavel;
    return `<div class="panel" style="padding:1.1rem 1.2rem;display:flex;flex-direction:column;gap:.75rem">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
        <div>
          <div style="font-size:.9rem;font-weight:700;color:var(--txt)">${esc(p.nome)}${sistemaBadge}</div>
          ${p.descricao ? `<div style="font-size:.75rem;color:var(--txt2);margin-top:.15rem">${esc(p.descricao)}</div>` : ''}
        </div>
        <div style="display:flex;gap:.4rem;flex-shrink:0">
          <button class="btn btn-secondary" style="padding:.28rem .7rem;font-size:.72rem" onclick="openPerfil(${p.id})">✏️ Editar</button>
          ${podeExcluir ? `<button class="btn btn-danger" style="padding:.28rem .7rem;font-size:.72rem" onclick="excluirPerfil(${p.id},'${esc(p.nome).replace(/'/g,"\\'")}')">🗑</button>` : ''}
        </div>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:.35rem">${catTags || '<span style="font-size:.72rem;color:var(--txt3)">Sem funcionalidades</span>'}</div>
      <div style="font-size:.72rem;color:var(--txt3)">${p.acoes.length} funcionalidade(s) habilitada(s)</div>
    </div>`;
  }).join('');
}

function renderCatalogo() {
  const el = document.getElementById('catalogoFuncs');
  if (!el) return;
  el.innerHTML = _catalogoData.map(c => {
    const cor = CATEGORIA_CORES[c.categoria] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
    return `<span title="${esc(c.categoria)}" style="font-size:.68rem;padding:.2rem .55rem;border-radius:5px;background:${cor.bg};color:${cor.color}">${esc(c.label)}</span>`;
  }).join('');
}

function openPerfil(id) {
  const p = _perfisData.find(x => x.id === id) || {id:0, nome:'', descricao:'', editavel:1, acoes:[]};
  document.getElementById('perfilId').value   = p.id || 0;
  document.getElementById('perfilNome').value = p.nome || '';
  document.getElementById('perfilDesc').value = p.descricao || '';
  document.getElementById('perfilModalTitulo').textContent = p.id ? 'Editar Perfil' : 'Novo Perfil';
  // Nome só editável em perfis personalizados
  document.getElementById('perfilNome').disabled = !p.editavel && !!p.id;

  // Renderiza checkboxes por categoria
  const byCategoria = {};
  _catalogoData.forEach(c => {
    if (!byCategoria[c.categoria]) byCategoria[c.categoria] = [];
    byCategoria[c.categoria].push(c);
  });
  const acoesAtivas = new Set(p.acoes || []);
  let html = '';
  Object.entries(byCategoria).forEach(([cat, itens]) => {
    const cor = CATEGORIA_CORES[cat] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
    html += `<div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:8px;padding:.65rem .9rem">
      <div style="font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:${cor.color};margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem">
        <span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${cor.color}"></span>${cat}
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:.3rem">`;
    itens.forEach(c => {
      const chk = acoesAtivas.has(c.acao) ? 'checked' : '';
      html += `<label style="display:flex;align-items:center;gap:.35rem;font-size:.78rem;color:var(--txt);cursor:pointer;padding:.2rem .5rem;border-radius:5px;border:1px solid rgba(255,255,255,.06);background:rgba(255,255,255,.04);min-width:fit-content">
        <input type="checkbox" value="${c.acao}" ${chk} style="accent-color:var(--cyan)">${esc(c.label)}
      </label>`;
    });
    html += `</div></div>`;
  });
  document.getElementById('perfilAcoesGrid').innerHTML = html;
  openModal('modalPerfil');
}

async function salvarPerfil() {
  const id   = parseInt(document.getElementById('perfilId').value) || 0;
  const nome = document.getElementById('perfilNome').value.trim();
  const desc = document.getElementById('perfilDesc').value.trim();
  if (!nome) { toast('Nome obrigatório','err'); return; }
  const acoes = [...document.querySelectorAll('#perfilAcoesGrid input[type=checkbox]:checked')].map(i=>i.value);
  const btn = document.getElementById('btnSalvarPerfil');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_perfil_salvar', {id, nome, descricao:desc, acoes});
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) {
    toast('Perfil salvo!', 'ok');
    closeModal('modalPerfil');
    loadPerfis();
  } else toast(r.error || 'Erro', 'err');
}

async function excluirPerfil(id, nome) {
  if (!confirm(`Excluir perfil "${nome}"?\n\nEsta ação não pode ser desfeita.`)) return;
  const r = await post('admin_perfil_excluir', {id});
  if (r.ok) { toast('Perfil excluído', 'ok'); loadPerfis(); }
  else toast(r.error || 'Erro', 'err');
}

// ── PLANOS ───────────────────────────────────────────────────────────────────
let planosData = [];      // cache dos planos carregados
let planosCatalogo = [];  // cache do catalogo de features

async function loadPlanos() {
  const d = await api('admin_planos_listar');
  planosData = d.planos || [];
  planosCatalogo = d.catalogo || [];
  renderPlanosGrid(planosData);
  renderPlanosCatalogo(planosCatalogo);
}

function renderPlanosGrid(planos) {
  const el = document.getElementById('planosGrid');
  if (!planos.length) {
    el.innerHTML = '<div class="empty-state" style="grid-column:1/-1"><div class="empty-text">Nenhum plano cadastrado</div></div>';
    return;
  }
  el.innerHTML = planos.map(p => {
    const cor = p.cor || '#00b4ff';
    const features = (p.features || []);
    return `<div style="background:var(--card);border:1px solid ${cor}33;border-radius:10px;padding:1.2rem;display:flex;flex-direction:column;gap:.75rem">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem">
        <div style="display:flex;align-items:center;gap:.55rem">
          <span style="width:10px;height:10px;border-radius:50%;background:${cor};display:inline-block;flex-shrink:0"></span>
          <span style="font-size:.88rem;font-weight:700;color:var(--txt)">${esc(p.nome)}</span>
          ${p.editavel ? '' : '<span style="font-size:.6rem;padding:.1rem .4rem;background:rgba(0,180,255,.1);color:var(--cyan);border-radius:5px;border:1px solid rgba(0,180,255,.2)">sistema</span>'}
        </div>
        <div style="display:flex;gap:.35rem">
          <button class="action-btn" title="Editar" onclick="openPlano(${p.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
          ${p.editavel && !p.em_uso ? `<button class="action-btn danger" title="Excluir" onclick="excluirPlano(${p.id},'${esc(p.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 4h10M5 4V2h6v2M6 7v5M10 7v5"/><rect x="4" y="4" width="8" height="10" rx="1"/></svg></button>` : ''}
        </div>
      </div>
      ${p.descricao ? `<div style="font-size:.75rem;color:var(--txt2)">${esc(p.descricao)}</div>` : ''}
      <div style="display:flex;flex-wrap:wrap;gap:.3rem">
        ${features.map(f => {
          const cat = planosCatalogo.find(c => c.slug === f);
          return `<span style="font-size:.62rem;padding:.15rem .4rem;border-radius:5px;background:${cor}18;color:${cor};border:1px solid ${cor}33">${esc(cat?.label || f)}</span>`;
        }).join('')}
      </div>
      ${p.em_uso ? `<div style="font-size:.68rem;color:var(--txt3)">Em uso por ${p.em_uso} condomínio(s)</div>` : ''}
    </div>`;
  }).join('');
}

function renderPlanosCatalogo(catalogo) {
  const el = document.getElementById('planosCatalogo');
  if (!el) return;
  const categorias = [...new Set(catalogo.map(c => c.categoria))];
  el.innerHTML = categorias.map(cat => {
    const items = catalogo.filter(c => c.categoria === cat);
    return `<div style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:center;margin-right:.8rem">
      <span style="font-size:.62rem;font-weight:700;color:var(--txt3);text-transform:uppercase;letter-spacing:.06em;margin-right:.2rem">${esc(cat)}:</span>
      ${items.map(c => `<span style="font-size:.65rem;padding:.15rem .42rem;border-radius:5px;background:rgba(0,180,255,.07);color:var(--txt2);border:1px solid rgba(0,180,255,.12)">${esc(c.label)}</span>`).join('')}
    </div>`;
  }).join('');
}

async function preencherPlanosSelect(selectId) {
  if (!planosData.length) {
    const d = await api('admin_planos_listar');
    planosData = d.planos || [];
    planosCatalogo = d.catalogo || [];
  }
  const sel = document.getElementById(selectId);
  const valAtual = sel.value;
  sel.innerHTML = '<option value="">— Sem plano definido —</option>' +
    planosData.map(p => `<option value="${p.id}" ${valAtual == p.id ? 'selected' : ''}>${esc(p.nome)}</option>`).join('');
  if (valAtual) sel.value = valAtual;
}

function openPlano(id) {
  document.getElementById('planoId').value = id;
  document.getElementById('planoModalTitulo').textContent = id ? 'Editar Plano' : 'Novo Plano';
  document.getElementById('planoNome').value = '';
  document.getElementById('planoCor').value = '#00b4ff';
  document.getElementById('planoDesc').value = '';
  document.getElementById('planoOrdem').value = 99;

  const plano = planosData.find(p => p.id === id) || null;
  const isSystem = plano && !plano.editavel;

  document.getElementById('planoNome').disabled = isSystem;
  document.getElementById('planoOrdem').disabled = isSystem;

  if (plano) {
    document.getElementById('planoNome').value  = plano.nome;
    document.getElementById('planoCor').value   = plano.cor || '#00b4ff';
    document.getElementById('planoDesc').value  = plano.descricao || '';
    document.getElementById('planoOrdem').value = plano.ordem;
  }

  // Renderiza checkboxes de features agrupadas por categoria
  const grid = document.getElementById('planoFeaturesGrid');
  const categorias = [...new Set(planosCatalogo.map(c => c.categoria))];
  grid.innerHTML = categorias.map(cat => {
    const items = planosCatalogo.filter(c => c.categoria === cat);
    return `<div style="background:rgba(0,180,255,.03);border:1px solid rgba(0,180,255,.08);border-radius:7px;padding:.65rem .85rem">
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--cyan);opacity:.8;margin-bottom:.5rem">${esc(cat)}</div>
      <div style="display:flex;flex-wrap:wrap;gap:.35rem .9rem">
        ${items.map(c => `<label style="display:flex;align-items:center;gap:.35rem;cursor:pointer;font-size:.78rem;color:var(--txt2)">
          <input type="checkbox" value="${c.slug}" ${plano?.features?.includes(c.slug) ? 'checked' : ''} style="accent-color:var(--cyan)">
          ${esc(c.label)}
        </label>`).join('')}
      </div>
    </div>`;
  }).join('');

  openModal('modalPlano');
}

async function salvarPlano() {
  const id       = parseInt(document.getElementById('planoId').value) || 0;
  const nome     = document.getElementById('planoNome').value.trim();
  const cor      = document.getElementById('planoCor').value;
  const desc     = document.getElementById('planoDesc').value.trim();
  const ordem    = parseInt(document.getElementById('planoOrdem').value) || 99;
  const features = [...document.querySelectorAll('#planoFeaturesGrid input[type=checkbox]:checked')].map(c => c.value);

  if (!nome) return toast('Informe o nome do plano', 'err');

  const r = await post('admin_plano_salvar', {id, nome, cor, descricao: desc, ordem, features});
  if (r.ok) {
    toast(id ? 'Plano atualizado!' : 'Plano criado!', 'ok');
    closeModal('modalPlano');
    planosData = [];
    loadPlanos();
  } else {
    toast(r.error || 'Erro ao salvar', 'err');
  }
}

async function excluirPlano(id, nome) {
  if (!confirm(`Excluir plano "${nome}"?

Esta ação não pode ser desfeita.`)) return;
  const r = await post('admin_plano_excluir', {id});
  if (r.ok) { toast('Plano excluído', 'ok'); planosData = []; loadPlanos(); }
  else toast(r.error || 'Erro', 'err');
}

// ── CONFIGURAÇÃO ──────────────────────────────────────────────────────────────
let configAtual    = null;
let calibracaoAtual = null;
let manutAtual  = [];

async function loadConfig(codigo) {
  if (!codigo) return;
  const el = document.getElementById('configContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_config_get&codigo=' + codigo);
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  // Suporta dois formatos de resposta do Monitron:
  // Formato A (aninhado): config_sistema.configuracao + config_sistema.calibracao
  // Formato B (plano):    campos diretamente em config_sistema (sem chave "configuracao")
  const cs = d.config_sistema ?? null;
  if (!cs) { el.innerHTML = '<div class="empty">Configuração não disponível.</div>'; return; }
  configAtual     = cs.configuracao ?? (cs.habilitaBomba1 !== undefined || cs.manutencao !== undefined ? cs : null);
  calibracaoAtual = cs.calibracao ?? null;
  if (!configAtual) { el.innerHTML = '<div class="empty">Configuração não disponível.</div>'; return; }
  renderConfig(codigo, configAtual, calibracaoAtual);
}
function renderConfig(codigo, cfg, calib) {
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const sel = document.getElementById('configSysSelect');
  const opt = sel.options[sel.selectedIndex];
  const sisNome   = opt ? opt.dataset.nome : '';
  const localNome = opt ? opt.dataset.localNome : '';
  const localCod  = opt ? opt.dataset.local : '';
  const tipoLabel = t => t == '1' ? 'Cilíndrico' : 'Caixa';
  const bombaLabel = v => v === 'S'
    ? `<span class="status-chip sc-active"><span class="dot"></span>Habilitada</span>`
    : `<span class="status-chip sc-inactive"><span class="dot"></span>Desabilitada</span>`;
  document.getElementById('configContent').innerHTML = `
    <div class="config-grid">
      <div class="config-card"><h3>🏗️ Reservatório Superior</h3>
        <div class="config-row"><span class="lbl">Nível Máximo</span><span class="val">${sup.nivelMaximo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Nível Mínimo</span><span class="val">${sup.nivelMinimo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Alarme</span><span class="val">${sup.nivelAlarme??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Tipo</span><span class="val">${tipoLabel(sup.tipo)}</span></div>
        <div class="config-row"><span class="lbl">Raio / Lado A</span><span class="val">${sup.raio??sup.medidaLadoA??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Lado B</span><span class="val">${sup.medidaLadoB??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Profundidade</span><span class="val">${sup.profundidade??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Calibração</span><span class="val">${sup.calibracao!=null&&sup.calibracao!==''?sup.calibracao+' cm':'—'}</span></div>
      </div>
      <div class="config-card"><h3>🏗️ Reservatório Inferior</h3>
        <div class="config-row"><span class="lbl">Nível Máximo</span><span class="val">${inf.nivelMaximo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Nível Mínimo</span><span class="val">${inf.nivelMinimo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Alarme</span><span class="val">${inf.nivelAlarme??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Tipo</span><span class="val">${tipoLabel(inf.tipo)}</span></div>
        <div class="config-row"><span class="lbl">Raio / Lado A</span><span class="val">${inf.raio??inf.medidaLadoA??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Lado B</span><span class="val">${inf.medidaLadoB??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Profundidade</span><span class="val">${inf.profundidade??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Calibração</span><span class="val">${inf.calibracao!=null&&inf.calibracao!==''?inf.calibracao+' cm':'—'}</span></div>
      </div>
      <div class="config-card"><h3>⚙️ Bombas & Sistema</h3>
        <div class="config-row"><span class="lbl">Bomba 1</span><span class="val">${bombaLabel(cfg.habilitaBomba1)}</span></div>
        <div class="config-row"><span class="lbl">Bomba 2</span><span class="val">${bombaLabel(cfg.habilitaBomba2)}</span></div>
        <div class="config-row"><span class="lbl">Bomba 3</span><span class="val">${bombaLabel(cfg.habilitaBomba3)}</span></div>
        <div class="config-row"><span class="lbl">Intervalo envio</span><span class="val">${cfg.intervaloEnvioStatus??'—'} min</span></div>
      </div>
      ${calib ? `<div class="config-card"><h3>🎯 Calibração</h3>
        <div style="font-size:.72rem;color:var(--txt3);margin-bottom:.5rem;font-weight:600">SUPERIOR</div>
        <div class="config-row"><span class="lbl">Altura 1 - Vazio (cm)</span><span class="val">${calib.reservatorioSuperior?.AlturaPtoCalibracaoZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA1)</span><span class="val">${calib.reservatorioSuperior?.VlrEntradaAnZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Altura 2 - Fundo (cm)</span><span class="val">${calib.reservatorioSuperior?.AlturaPtoCalibracao??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA1)</span><span class="val">${calib.reservatorioSuperior?.ValorEntradaAnalogica??'—'}</span></div>
        <div style="font-size:.72rem;color:var(--txt3);margin:.7rem 0 .5rem;font-weight:600">INFERIOR</div>
        <div class="config-row"><span class="lbl">Altura 1 - Vazio (cm)</span><span class="val">${calib.reservatorioInferior?.AlturaPtoCalibracaoZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA2)</span><span class="val">${calib.reservatorioInferior?.VlrEntradaAnZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Altura 2 - Fundo (cm)</span><span class="val">${calib.reservatorioInferior?.AlturaPtoCalibracao??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA2)</span><span class="val">${calib.reservatorioInferior?.ValorEntradaAnalogica??'—'}</span></div>
      </div>` : ''}
    </div>
    <div class="config-actions">
      <button class="btn btn-primary" onclick="openEditConfig(${codigo},'${esc(sisNome)}')">✏️ Editar Configuração</button>
      <button class="btn btn-outline" onclick="openRenomearSistema(${codigo},'${esc(sisNome)}')">✏️ Renomear Sistema</button>
      ${localCod?`<button class="btn btn-outline" onclick="openRenomearLocal(${localCod},'${esc(localNome)}')">📍 Renomear Local</button>`:''}
      <button class="btn btn-outline" style="color:var(--green);border-color:rgba(0,217,126,.25)" onclick="openBackup(${codigo},'${esc(sisNome)}','${esc(localNome)}')">💾 Backup</button>
      <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.25)" onclick="openRestore(${codigo},'${esc(sisNome)}')">♻️ Restaurar</button>
    </div>`;
}
function openEditConfig(codigo, sisNome) {
  if (!configAtual) return;
  const cfg = configAtual;
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const manut = cfg.manutencao ?? {};
  const csup = calibracaoAtual?.reservatorioSuperior ?? {};
  const cinf = calibracaoAtual?.reservatorioInferior ?? {};
  document.getElementById('cfg_codigo').value = codigo;
  document.getElementById('cfgSisNome').textContent = sisNome;
  // Reservatórios
  document.getElementById('cfg_sup_max').value    = sup.nivelMaximo ?? '';
  document.getElementById('cfg_sup_min').value    = sup.nivelMinimo ?? '';
  document.getElementById('cfg_sup_alarme').value = sup.nivelAlarme ?? '';
  document.getElementById('cfg_sup_tipo').value   = sup.tipo ?? '0';
  document.getElementById('cfg_sup_raio').value   = sup.raio ?? sup.medidaLadoA ?? '';
  document.getElementById('cfg_sup_ladob').value  = sup.medidaLadoB ?? '';
  document.getElementById('cfg_sup_prof').value   = sup.profundidade ?? '';
  document.getElementById('cfg_inf_max').value    = inf.nivelMaximo ?? '';
  document.getElementById('cfg_inf_min').value    = inf.nivelMinimo ?? '';
  document.getElementById('cfg_inf_alarme').value = inf.nivelAlarme ?? '';
  document.getElementById('cfg_inf_tipo').value   = inf.tipo ?? '0';
  document.getElementById('cfg_inf_raio').value   = inf.raio ?? inf.medidaLadoA ?? '';
  document.getElementById('cfg_inf_ladob').value  = inf.medidaLadoB ?? '';
  document.getElementById('cfg_inf_prof').value   = inf.profundidade ?? '';
  // Bombas
  document.getElementById('cfg_bomba1').value    = cfg.habilitaBomba1 ?? 'N';
  document.getElementById('cfg_bomba2').value    = cfg.habilitaBomba2 ?? 'N';
  document.getElementById('cfg_bomba3').value    = cfg.habilitaBomba3 ?? 'N';
  document.getElementById('cfg_intervalo').value = cfg.intervaloEnvioStatus ?? '10';
  // Manutenção (períodos)
  document.getElementById('cfg_manut_b1').value = manut.periodoBomba1 ?? '0';
  document.getElementById('cfg_manut_b2').value = manut.periodoBomba2 ?? '0';
  document.getElementById('cfg_manut_b3').value = manut.periodoBomba3 ?? '0';
  document.getElementById('cfg_manut_b4').value = manut.periodoBomba4 ?? '0';
  document.getElementById('cfg_manut_cx').value = manut.periodoCaixadagua ?? '0';
  // Calibração
  document.getElementById('calib_sup_zero').value  = csup.VlrEntradaAnZero ?? '';
  document.getElementById('calib_sup_ptzero').value = csup.AlturaPtoCalibracaoZero ?? '';
  document.getElementById('calib_sup_val').value   = csup.ValorEntradaAnalogica ?? '';
  document.getElementById('calib_sup_pt').value    = csup.AlturaPtoCalibracao ?? '';
  document.getElementById('calib_inf_zero').value  = cinf.VlrEntradaAnZero ?? '';
  document.getElementById('calib_inf_ptzero').value = cinf.AlturaPtoCalibracaoZero ?? '';
  document.getElementById('calib_inf_val').value   = cinf.ValorEntradaAnalogica ?? '';
  document.getElementById('calib_inf_pt').value    = cinf.AlturaPtoCalibracao ?? '';
  document.getElementById('cfg_full_json').value  = JSON.stringify(cfg);
  document.getElementById('cfg_calib_json').value = JSON.stringify(calibracaoAtual ?? {});
  switchCfgTab('reservatorios', document.querySelector('.cfg-tab-btn'));
  openModal('modalConfig');
}
// Monta o payload completo (dataconfig + calibracao) a partir dos campos do formulário
function montarPayloadConfig() {
  const codigo   = parseInt(document.getElementById('cfg_codigo').value);
  const _orig = JSON.parse(document.getElementById('cfg_full_json').value || '{}');
  const {calibracao: _dropCalib, configuracao: _dropConf, ...original} = _orig; // garante campos soltos apenas
  const sup = {...(original.reservatorioSuperior ?? {})};
  const inf = {...(original.reservatorioInferior ?? {})};
  sup.nivelMaximo  = document.getElementById('cfg_sup_max').value;
  sup.nivelMinimo  = document.getElementById('cfg_sup_min').value;
  sup.nivelAlarme  = document.getElementById('cfg_sup_alarme').value;
  sup.tipo         = document.getElementById('cfg_sup_tipo').value;
  sup.raio         = document.getElementById('cfg_sup_raio').value;
  sup.medidaLadoA  = document.getElementById('cfg_sup_raio').value;
  sup.medidaLadoB  = document.getElementById('cfg_sup_ladob').value;
  sup.profundidade = document.getElementById('cfg_sup_prof').value;
  inf.nivelMaximo  = document.getElementById('cfg_inf_max').value;
  inf.nivelMinimo  = document.getElementById('cfg_inf_min').value;
  inf.nivelAlarme  = document.getElementById('cfg_inf_alarme').value;
  inf.tipo         = document.getElementById('cfg_inf_tipo').value;
  inf.raio         = document.getElementById('cfg_inf_raio').value;
  inf.medidaLadoA  = document.getElementById('cfg_inf_raio').value;
  inf.medidaLadoB  = document.getElementById('cfg_inf_ladob').value;
  inf.profundidade = document.getElementById('cfg_inf_prof').value;
  const manutObj = {
    periodoBomba1:     document.getElementById('cfg_manut_b1').value,
    periodoBomba2:     document.getElementById('cfg_manut_b2').value,
    periodoBomba3:     document.getElementById('cfg_manut_b3').value,
    periodoBomba4:     document.getElementById('cfg_manut_b4').value,
    periodoCaixadagua: document.getElementById('cfg_manut_cx').value,
  };
  const configuracao = {
    ...original,
    habilitaBomba1: document.getElementById('cfg_bomba1').value,
    habilitaBomba2: document.getElementById('cfg_bomba2').value,
    habilitaBomba3: document.getElementById('cfg_bomba3').value,
    intervaloEnvioStatus: document.getElementById('cfg_intervalo').value,
    manutencao: manutObj,
    reservatorioSuperior: sup,
    reservatorioInferior: inf,
  };
  // Calibração lida dos campos do formulário (aba Calibração do modal)
  const calibracao = {
    reservatorioSuperior: {
      VlrEntradaAnZero:        document.getElementById('calib_sup_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_sup_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_sup_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_sup_pt').value,
    },
    reservatorioInferior: {
      VlrEntradaAnZero:        document.getElementById('calib_inf_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_inf_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_inf_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_inf_pt').value,
    },
  };
  // Estrutura final: dataconfig = { calibracao, configuracao }
  const temCalibracao = Object.values(calibracao.reservatorioSuperior).some(v => v !== '') ||
                        Object.values(calibracao.reservatorioInferior).some(v => v !== '');
  const dataconfig = { configuracao };
  if (temCalibracao) dataconfig.calibracao = calibracao;
  return { codigo, dataconfig };
}

// Payload travado no momento do preview — confirmarEnvioConfig usa exatamente este
let _payloadConfirmado = null;

// Mostra preview do JSON completo no mesmo formato do GET /config/{codigo}
function previewConfig() {
  const { codigo, dataconfig } = montarPayloadConfig();
  // Trava o payload agora — confirmarEnvioConfig vai usar este exato objeto
  _payloadConfirmado = { codigo, dataconfig };

  // Exibe no formato idêntico ao retorno do Monitron para fácil comparação
  const preview = {
    status: 'PREVIEW',
    config_sistema: {
      calibracao: dataconfig.calibracao ?? '(será mantida a calibração atual do dispositivo)',
      configuracao: dataconfig,
    },
  };

  document.getElementById('previewJsonContent').textContent = JSON.stringify(preview, null, 2);

  // Validações
  const avisos = [];
  if (dataconfig.habilitaBomba1 !== 'S' && dataconfig.habilitaBomba2 !== 'S') avisos.push('⚠️ Nenhuma bomba habilitada');
  if (!dataconfig.reservatorioSuperior?.profundidade) avisos.push('⚠️ Profundidade do reservatório superior não definida');
  if (!dataconfig.reservatorioInferior?.profundidade) avisos.push('⚠️ Profundidade do reservatório inferior não definida');
  if (!dataconfig.intervaloEnvioStatus || dataconfig.intervaloEnvioStatus === '0') avisos.push('⚠️ Intervalo de envio de status é 0');
  if (!dataconfig.calibracao) avisos.push('⚠️ Calibração não preenchida no formulário — o servidor usará a calibração atual do dispositivo');

  const divVal = document.getElementById('previewJsonValidacao');
  if (avisos.length) {
    divVal.innerHTML = avisos.map(a => `<div style="color:var(--amber,#ffa500)">${a}</div>`).join('');
  } else {
    divVal.innerHTML = '<div style="color:var(--green,#00e676)">✅ Payload completo — config e calibração incluídas</div>';
  }

  openModal('modalPreviewJson');
}

// Confirma e envia usando o payload travado no momento do preview (nunca remonta)
async function confirmarEnvioConfig() {
  if (!_payloadConfirmado) return toast('Erro: payload não encontrado, abra o Preview novamente.', 'err');
  const { codigo, dataconfig } = _payloadConfirmado;
  closeModal('modalPreviewJson');
  const btn = document.getElementById('btnSalvarConfig');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_config_update', { codigo, dataconfig });
  btn.disabled = false; btn.textContent = '💾 Salvar Configuração';
  _payloadConfirmado = null;
  if (r.ok) { toast(r.message||'Configuração atualizada!','ok'); closeModal('modalConfig'); loadConfig(codigo); }
  else toast(r.error||'Erro ao salvar','err');
}

async function salvarConfig() {
  const { codigo, dataconfig } = montarPayloadConfig();
  const btn = document.getElementById('btnSalvarConfig');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_config_update', { codigo, dataconfig });
  btn.disabled = false; btn.textContent = '💾 Salvar Configuração';
  if (r.ok) { toast(r.message||'Configuração atualizada!','ok'); closeModal('modalConfig'); loadConfig(codigo); }
  else toast(r.error||'Erro ao salvar','err');
}

function copiarPreviewJson() {
  const txt = document.getElementById('previewJsonContent').textContent;
  navigator.clipboard.writeText(txt).then(() => toast('JSON copiado!','ok')).catch(() => toast('Erro ao copiar','err'));
}

// ── ZERAR CONTADORES DE BOMBA ─────────────────────────────────────────────────
async function zerarBomba(num) {
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  if (!confirm(`Tem certeza que deseja zerar os contadores da Bomba ${num}?\nEsta ação reinicia horas e acionamentos no dispositivo e não pode ser desfeita.`)) return;
  const r = await post('admin_zerar_bomba', { codigo, bomba: num });
  if (r.ok) { toast(`Contadores da Bomba ${num} zerados com sucesso!`, 'ok'); loadConfig(codigo); }
  else toast(r.error || 'Erro ao zerar contadores', 'err');
}
async function salvarCalibracao() {
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  const calibracao = {
    reservatorioSuperior: {
      VlrEntradaAnZero:        document.getElementById('calib_sup_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_sup_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_sup_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_sup_pt').value,
    },
    reservatorioInferior: {
      VlrEntradaAnZero:        document.getElementById('calib_inf_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_inf_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_inf_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_inf_pt').value,
    },
  };
  const btn = document.getElementById('btnSalvarCalib');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_calibracao_update', { codigo, calibracao });
  btn.disabled = false; btn.textContent = '🎯 Salvar Calibração';
  if (r.ok) { toast('Calibração salva com sucesso!', 'ok'); loadConfig(codigo); }
  else toast(r.error || 'Erro ao salvar calibração', 'err');
}
async function capturarAnalogica(target, field) {
  // target: 'sup' | 'inf' | undefined (ambos)
  // field:  'zero' | 'val' | undefined (ambos campos do reservatório)
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  const btn = document.getElementById('btnCapturarAnalogica');
  if (btn && !target) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>'; }
  const d = await api('admin_sistema_status&codigo=' + codigo);
  if (btn && !target) { btn.disabled = false; btn.textContent = '📡 Capturar ambos'; }
  if (d.error) return toast(d.error || 'Erro ao capturar valores', 'err');
  const v1 = d.EntradaAnalogica1 ?? null;
  const v2 = d.EntradaAnalogica2 ?? null;
  const ts = d.data_update ? ` (${d.data_update})` : '';
  if (!target || target === 'sup') {
    if (v1 !== null) {
      if (!field || field === 'zero') document.getElementById('calib_sup_zero').value = v1;
      if (!field || field === 'val')  document.getElementById('calib_sup_val').value  = v1;
      const lbl = document.getElementById('calib_sup_live');
      if (lbl) lbl.textContent = v1 + ts;
    }
  }
  if (!target || target === 'inf') {
    if (v2 !== null) {
      if (!field || field === 'zero') document.getElementById('calib_inf_zero').value = v2;
      if (!field || field === 'val')  document.getElementById('calib_inf_val').value  = v2;
      const lbl = document.getElementById('calib_inf_live');
      if (lbl) lbl.textContent = v2 + ts;
    }
  }
  if (!target) toast('Valores analógicos capturados!', 'ok');
}
function switchConfigSubTab(tab, btn) {
  ['sistema','labels'].forEach(t => {
    const el = document.getElementById('cfgsubtab-' + t);
    if (el) el.style.display = t === tab ? '' : 'none';
  });
  document.querySelectorAll('[id^="cfgsubtab-btn-"]').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}
function switchCfgTab(tab, btn) {
  document.querySelectorAll('.cfg-tab-content').forEach(el => el.style.display = 'none');
  document.querySelectorAll('.cfg-tab-btn').forEach(b => b.classList.remove('active'));
  const el = document.getElementById('cfgtab-' + tab);
  if (el) el.style.display = '';
  if (btn) btn.classList.add('active');
}

// ── BACKUP / RESTORE ──────────────────────────────────────────────────────────
function openBackup(codigo, sisNome, localNome) {
  if (!configAtual) return toast('Carregue a configuração antes de fazer backup','err');
  document.getElementById('backup_codigo').value    = codigo;
  document.getElementById('backup_sis_nome').value  = sisNome;
  document.getElementById('backup_local_nome').value = localNome || '';
  document.getElementById('backupSisNome').textContent = sisNome;
  document.getElementById('backup_nome').value      = '';
  openModal('modalBackup');
  setTimeout(() => document.getElementById('backup_nome').focus(), 150);
}
async function salvarBackup() {
  const codigo     = parseInt(document.getElementById('backup_codigo').value);
  const sisNome    = document.getElementById('backup_sis_nome').value;
  const localNome  = document.getElementById('backup_local_nome').value;
  const nomeBackup = document.getElementById('backup_nome').value.trim();
  if (!nomeBackup) return toast('Digite um nome para o backup','err');
  const btn = document.getElementById('btnSalvarBackup');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const config_json = { configuracao: configAtual, calibracao: calibracaoAtual ?? null };
  const r = await post('admin_backup_salvar', { codigo, sistema_nome: sisNome, local_nome: localNome, nome_backup: nomeBackup, config_json });
  btn.disabled = false; btn.textContent = '💾 Salvar Backup';
  if (r.ok) { toast('Backup salvo com sucesso!','ok'); closeModal('modalBackup'); }
  else toast(r.error||'Erro ao salvar backup','err');
}

async function openRestore(codigo, sisNome) {
  document.getElementById('restore_codigo').value = codigo;
  document.getElementById('restoreSisNome').textContent = sisNome;
  document.getElementById('restoreList').innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  openModal('modalRestore');
  const d = await api('admin_backup_listar');
  const lista = d.backups ?? [];
  if (!lista.length) {
    document.getElementById('restoreList').innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum backup salvo.</div>';
    return;
  }
  document.getElementById('restoreList').innerHTML = lista.map(b => `
    <div data-backup-item style="display:flex;align-items:center;justify-content:space-between;background:rgba(0,0,0,.18);border:1px solid rgba(0,180,255,.08);border-radius:8px;padding:.7rem 1rem;gap:.6rem">
      <div style="min-width:0">
        <div style="font-size:.88rem;font-weight:600;color:var(--txt)">${esc(b.nome_backup)}</div>
        <div style="font-size:.72rem;color:var(--cyan);opacity:.8;margin-top:.1rem">${esc(b.sistema_nome||'Sistema #'+b.sistema_codigo)}</div>
        ${b.local_nome ? `<div style="font-size:.7rem;color:var(--txt2);margin-top:.1rem">📍 ${esc(b.local_nome)}</div>` : ''}
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.1rem">${(b.criado_em+'').substring(0,16).replace('T',' ')}</div>
      </div>
      <div style="display:flex;gap:.4rem;flex-shrink:0">
        <button class="btn btn-primary" style="padding:.3rem .8rem;font-size:.75rem" onclick="confirmarRestore(${b.id},'${esc(b.nome_backup)}','${esc(b.sistema_nome||'')}')">♻️ Restaurar</button>
        <button class="btn btn-danger"  style="padding:.3rem .7rem;font-size:.75rem" onclick="excluirBackup(${b.id},this)">🗑</button>
      </div>
    </div>`).join('');
}
async function confirmarRestore(id, nome, origemNome) {
  const destino = document.getElementById('restoreSisNome').textContent;
  const aviso   = origemNome && origemNome !== destino ? `\n\nOrigem: ${origemNome}\nDestino: ${destino}` : '';
  if (!confirm(`Restaurar o backup "${nome}"?${aviso}\n\nA configuração atual do sistema será substituída.`)) return;
  const destCodigo = parseInt(document.getElementById('restore_codigo').value);
  const r = await post('admin_backup_restaurar', { id, destino_codigo: destCodigo });
  if (r.ok) {
    toast(r.message||'Configuração restaurada!','ok');
    closeModal('modalRestore');
    const codigo = parseInt(document.getElementById('restore_codigo').value);
    loadConfig(codigo);
  } else toast(r.error||'Erro ao restaurar','err');
}
async function excluirBackup(id, btn) {
  if (!confirm('Excluir este backup?')) return;
  btn.disabled = true;
  const r = await post('admin_backup_excluir', { id });
  if (r.ok) {
    btn.closest('[data-backup-item]').remove();
    toast('Backup excluído','ok');
  } else { btn.disabled = false; toast(r.error||'Erro','err'); }
}

// ── ALERTAS CONFIGURÁVEIS ─────────────────────────────────────────────────────
async function openAlertas(codigo, nome) {
  openSistemaConfig(codigo, 'alertas');
}

async function salvarAlertas() {
  const codigo        = parseInt(document.getElementById('alertas_codigo').value);
  const sup_warn      = parseInt(document.getElementById('al_sup_warn').value);
  const sup_crit      = parseInt(document.getElementById('al_sup_crit').value);
  const inf_warn      = parseInt(document.getElementById('al_inf_warn').value);
  const inf_crit      = parseInt(document.getElementById('al_inf_crit').value);
  const vaz_not_ativo = document.getElementById('al_vaz_not_ativo').checked ? 1 : 0;
  const vaz_not_lh    = parseInt(document.getElementById('al_vaz_not_lh').value) || 20;
  const vaz_dia_ativo  = document.getElementById('al_vaz_dia_ativo').checked ? 1 : 0;
  const vaz_dia_fator  = parseFloat(document.getElementById('al_vaz_dia_fator').value) || 2.0;
  const bomba_ativo    = document.getElementById('al_bomba_ativo').checked ? 1 : 0;
  const wan_ativo      = document.getElementById('al_wan_ativo').checked ? 1 : 0;
  const wan_min        = parseInt(document.getElementById('al_wan_min').value) || 10;
  const manut_ativo    = document.getElementById('al_manut_ativo').checked ? 1 : 0;
  const manut_inicio   = document.getElementById('al_manut_inicio').value || null;
  const manut_fim      = document.getElementById('al_manut_fim').value || null;
  const dados_parados  = document.getElementById('al_dados_parados_ativo').checked ? 1 : 0;

  if (sup_crit >= sup_warn) return toast('Crítico Superior deve ser menor que Atenção Superior', 'err');
  if (inf_crit >= inf_warn) return toast('Crítico Inferior deve ser menor que Atenção Inferior', 'err');

  const btn = document.getElementById('btnSalvarAlertas');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_alertas_save', {
    sistema_codigo: codigo,
    nivel_sup_warn: sup_warn, nivel_sup_crit: sup_crit,
    nivel_inf_warn: inf_warn, nivel_inf_crit: inf_crit,
    vazamento_noturno_ativo: vaz_not_ativo, vazamento_noturno_lh: vaz_not_lh,
    vazamento_diario_ativo:  vaz_dia_ativo, vazamento_diario_fator: vaz_dia_fator,
    bomba_falha_ativo: bomba_ativo,
    wan_offline_ativo: wan_ativo, wan_offline_duration_min: wan_min,
    manutencao_ativo: manut_ativo, manutencao_inicio: manut_inicio, manutencao_fim: manut_fim,
    dados_parados_ativo: dados_parados,
    capacidade_m3_sup:    document.getElementById('al_cap_sup').value        || null,
    capacidade_m3_inf:    document.getElementById('al_cap_inf').value        || null,
    consumo_diario_m3:    document.getElementById('al_consumo_diario').value || null,
    autonomia_aviso_h:    document.getElementById('al_aut_aviso').value      || 12,
    autonomia_critico_h:  document.getElementById('al_aut_critico').value    || 6,
  });
  btn.disabled = false; btn.textContent = '🔔 Salvar Alertas';
  if (r.ok) { toast('Alertas salvos!', 'ok'); closeModal('modalAlertas'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function calcCapacidadeDoHardware() {
  const codigo = parseInt(document.getElementById('alertas_codigo').value);
  if (!codigo) return;
  const d = await api('admin_config_get&codigo=' + codigo);
  if (d.error || !d.config_sistema) { toast('Configuração Monitron não disponível', 'err'); return; }
  const cs = d.config_sistema;
  const cfg = cs.configuracao ?? (cs.habilitaBomba1 !== undefined ? cs : null);
  if (!cfg) { toast('Configuração Monitron não disponível', 'err'); return; }
  const calcVol = (res) => {
    const prof = parseFloat(res.profundidade);
    if (!prof || prof <= 0) return null;
    if (res.tipo == '1') { // Cilíndrico
      const r = parseFloat(res.raio);
      if (!r || r <= 0) return null;
      return +(Math.PI * Math.pow(r / 100, 2) * (prof / 100)).toFixed(2);
    } else { // Retangular
      const a = parseFloat(res.medidaLadoA ?? res.raio);
      const b = parseFloat(res.medidaLadoB ?? res.medidaLadoA ?? res.raio);
      if (!a || a <= 0 || !b || b <= 0) return null;
      return +((a / 100) * (b / 100) * (prof / 100)).toFixed(2);
    }
  };
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const vSup = calcVol(sup);
  const vInf = calcVol(inf);
  if (vSup !== null) document.getElementById('al_cap_sup').value = vSup;
  if (vInf !== null) document.getElementById('al_cap_inf').value = vInf;
  if (vSup === null && vInf === null) toast('Dimensões incompletas no hardware — preencha manualmente', 'err');
  else toast(`Capacidades calculadas: Sup ${vSup ?? '—'} m³ · Inf ${vInf ?? '—'} m³`, 'ok');
}

// ── FICHA DE EQUIPAMENTO ──────────────────────────────────────────────────────
async function openFicha(codigo, nome) {
  openSistemaConfig(codigo, 'ficha');
}

function fichaToggleComodato() {
  const isComodato = document.getElementById('fichaTipo').value === 'comodato';
  document.getElementById('fichaComodatoFields').style.display = isComodato ? '' : 'none';
}

async function salvarFicha() {
  const codigo   = parseInt(document.getElementById('ficha_codigo').value);
  const tipo     = document.getElementById('fichaTipo').value;
  const local    = document.getElementById('fichaLocal').value.trim();
  const dataInst = document.getElementById('fichaDataInst').value;
  const mensal   = document.getElementById('fichaMensalidade').value.trim();
  const tempo    = document.getElementById('fichaTempoAnos').value;
  const file     = document.getElementById('fichaContratoFile').files[0];

  if (!local) return toast('Informe a localização do equipamento', 'err');

  const fd = new FormData();
  fd.append('sistema_codigo',  codigo);
  fd.append('tipo',            tipo);
  fd.append('localizacao',     local);
  fd.append('data_instalacao', dataInst);
  fd.append('mensalidade',     mensal);
  if (tipo === 'comodato') {
    fd.append('tempo_anos', tempo);
    if (file) fd.append('contrato', file);
  }

  const btn = document.getElementById('btnSalvarFicha');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  try {
    const r = await fetch('api/?action=admin_ficha_save', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());

    if (r.ok) {
      toast('Ficha salva com sucesso!', 'ok');
      closeModal('modalFicha');
    } else {
      toast(r.error || 'Erro ao salvar ficha', 'err');
    }
  } catch(e) {
    toast('Erro de conexão', 'err');
  }

  btn.disabled = false; btn.textContent = '💾 Salvar Ficha';
}

// ── ALIAS ─────────────────────────────────────────────────────────────────────
function openAliasModal(codigo, aliasAtual, nomeOriginal) {
  openSistemaConfig(codigo, 'geral');
}

async function salvarAlias() {
  const codigo = parseInt(document.getElementById('aliasCodigo').value);
  const alias  = document.getElementById('aliasInput').value.trim();
  const btn    = document.getElementById('btnSalvarAlias');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alias_save', { codigo, alias });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) {
    // Atualiza cache local
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.alias = alias || null;
    toast(alias ? `Alias definido: "${alias}"` : 'Alias removido', 'ok');
    closeModal('modalAlias');
    renderSistemas(); // re-renderiza a lista para refletir o alias
    // Invalida cache Monitron para o próximo loadSistemas
  } else {
    toast(r.error || 'Erro ao salvar', 'err');
  }
}

// ── RENOMEAR sistema / local ─────────────────────────────────────────────────
function openRenomearSistema(codigo, nomeAtual) {
  openSistemaConfig(codigo, 'geral');
}
function openRenomearLocal(codigo, nomeAtual) {
  document.getElementById('renomearTitulo').textContent = '📍 Renomear Local';
  document.getElementById('renomearLabel').textContent = 'Novo nome do local';
  document.getElementById('renomear_nome').value = nomeAtual;
  document.getElementById('renomear_tipo').value = 'local';
  document.getElementById('renomear_codigo').value = codigo;
  openModal('modalRenomear');
}
async function confirmarRenomear() {
  const tipo   = document.getElementById('renomear_tipo').value;
  const codigo = parseInt(document.getElementById('renomear_codigo').value);
  const nome   = document.getElementById('renomear_nome').value.trim();
  if (!nome) { toast('Informe o novo nome','err'); return; }
  const action = tipo === 'local' ? 'admin_local_alterar' : 'admin_sistema_alterar';
  const btn = document.getElementById('btnRenomear');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post(action, { codigo, nome });
  btn.disabled = false; btn.textContent = '✅ Confirmar';
  if (r.ok) { toast(r.message||'Renomeado!','ok'); closeModal('modalRenomear'); loadSistemas(); }
  else toast(r.error||'Erro ao renomear','err');
}

// ── MANUTENÇÃO — sub-abas ────────────────────────────────────────────────────
let _mTabAtual = 'historico';
let _fornecedoresCache = [];

function switchMTab(t) {
  _mTabAtual = t;
  ['historico','planos','agenda','fornecedores','hidro','csv'].forEach(n => {
    document.getElementById('mTab-'+n)?.classList.toggle('active', n===t);
    const pane = document.getElementById('mPane-'+n);
    if (pane) pane.style.display = n===t ? '' : 'none';
  });
  if (t==='historico')    loadHistoricoManut();
  if (t==='fornecedores') loadFornecedores();
  if (t==='hidro')        loadHidroManual();
}

// ── Histórico de Manutenções (S3/A5) ─────────────────────────────────────
const MANUT_TIPO_LABEL = {corretiva:'🔧 Corretiva',preventiva:'🛡 Preventiva',inspecao:'🔍 Inspeção',outro:'📌 Outro'};

async function loadHistoricoManut() {
  const codigo = document.getElementById('manutFiltroSistema')?.value || '';
  const tipo   = document.getElementById('manutFiltroTipo')?.value   || '';
  let qs = 'admin_manutencoes_listar';
  if (codigo) qs += '&sistema_codigo=' + codigo;
  const el = document.getElementById('manutHistoricoTabela');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(qs);
  let rows = (d.manutencoes || []);
  if (tipo) rows = rows.filter(m => m.tipo === tipo);
  if (!rows.length) { el.innerHTML = '<div class="empty">Nenhum registro encontrado</div>'; return; }
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Sistema</th>
      <th style="padding:.5rem;text-align:left">Tipo</th>
      <th style="padding:.5rem;text-align:left">Equipamento</th>
      <th style="padding:.5rem;text-align:left">Técnico</th>
      <th style="padding:.5rem;text-align:right">Custo</th>
      <th style="padding:.5rem;text-align:center">Início</th>
      <th style="padding:.5rem;text-align:center">Próxima</th>
      <th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${rows.map(m => `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;color:var(--txt2);font-size:.75rem">${escHtml(m.sistema_nome||'#'+m.sistema_codigo)}</td>
      <td style="padding:.45rem .5rem">${MANUT_TIPO_LABEL[m.tipo]||m.tipo}</td>
      <td style="padding:.45rem .5rem;font-weight:600">${escHtml(m.equipamento)}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${m.tecnico?escHtml(m.tecnico):'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--cyan)">${m.custo>0?'R$ '+parseFloat(m.custo).toLocaleString('pt-BR',{minimumFractionDigits:2}):'—'}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem">${(m.data_inicio||'').slice(0,10)||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${m.proxima_prevista?'var(--amber)':'var(--txt3)'}">${(m.proxima_prevista||'').slice(0,10)||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.2rem .5rem;font-size:.7rem" onclick="editarManutNova(${JSON.stringify(m).replace(/"/g,'&quot;')})">✏️</button>
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem;margin-left:.3rem" onclick="excluirManutNova(${m.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table></div>`;
}

function _mnClearFoto() {
  const fa = document.getElementById('mnFotoAtual');
  const ff = document.getElementById('mnFotoFile');
  if (fa) { fa.innerHTML=''; fa.style.display='none'; }
  if (ff) ff.value='';
}

function openModalManutNova() {
  ['mnId','mnEquipamento','mnTecnico','mnCusto','mnDataFim','mnProxima'].forEach(i => { const el=document.getElementById(i); if(el) el.value=''; });
  document.getElementById('mnDescricao').value = '';
  document.getElementById('mnDataInicio').value = new Date().toISOString().slice(0,10);
  document.getElementById('mnTipo').value = 'corretiva';
  document.getElementById('mnFornecedor').value = '';
  _mnClearFoto();
  const sisEl = document.getElementById('manutFiltroSistema');
  if (sisEl) document.getElementById('mnSistema').value = sisEl.value || '';
  document.getElementById('modalManutNovaTitulo').textContent = '🔧 Registrar Manutenção';
  openModal('modalManutNova');
}

function editarManutNova(m) {
  document.getElementById('mnId').value          = m.id;
  document.getElementById('mnSistema').value     = m.sistema_codigo;
  document.getElementById('mnTipo').value        = m.tipo;
  document.getElementById('mnEquipamento').value = m.equipamento;
  document.getElementById('mnDescricao').value   = m.descricao||'';
  document.getElementById('mnTecnico').value     = m.tecnico||'';
  document.getElementById('mnFornecedor').value  = m.fornecedor_id||'';
  document.getElementById('mnCusto').value       = m.custo||'';
  document.getElementById('mnDataInicio').value  = (m.data_inicio||'').slice(0,10);
  document.getElementById('mnDataFim').value     = (m.data_fim||'').slice(0,10);
  document.getElementById('mnProxima').value     = (m.proxima_prevista||'').slice(0,10);
  // Foto existente
  const fa = document.getElementById('mnFotoAtual');
  const ff = document.getElementById('mnFotoFile');
  if (ff) ff.value='';
  if (fa) {
    if (m.foto_path) {
      fa.innerHTML = `📷 <a href="api/?action=admin_manutencao_foto_download&id=${m.id}" target="_blank" style="color:var(--cyan)">Ver foto atual</a> <span style="color:var(--txt3);font-size:.72rem">(enviar novo arquivo para substituir)</span>`;
      fa.style.display='block';
    } else { fa.innerHTML=''; fa.style.display='none'; }
  }
  document.getElementById('modalManutNovaTitulo').textContent = '✏️ Editar Manutenção';
  openModal('modalManutNova');
}

async function salvarManutNova() {
  const get = i => document.getElementById(i)?.value.trim()||'';
  const fotoFile = document.getElementById('mnFotoFile')?.files[0];

  const btn = document.getElementById('btnSalvarManutNova');
  const sistCod = parseInt(get('mnSistema'))||0;
  const equip   = get('mnEquipamento');
  if (!sistCod || !equip) { toast('Sistema e equipamento são obrigatórios','err'); return; }

  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  let r;
  if (fotoFile) {
    // Multipart para upload de foto
    const fd = new FormData();
    fd.append('id', parseInt(get('mnId'))||0);
    fd.append('sistema_codigo', sistCod);
    fd.append('tipo', get('mnTipo'));
    fd.append('equipamento', equip);
    fd.append('descricao', get('mnDescricao'));
    fd.append('tecnico', get('mnTecnico'));
    fd.append('fornecedor_id', parseInt(get('mnFornecedor'))||0);
    fd.append('custo', parseFloat(get('mnCusto'))||0);
    fd.append('data_inicio', get('mnDataInicio'));
    fd.append('data_fim', get('mnDataFim'));
    fd.append('proxima_prevista', get('mnProxima'));
    fd.append('foto', fotoFile);
    r = await fetch('api/?action=admin_manutencao_salvar', {
      method:'POST', credentials:'same-origin',
      headers:{'X-CSRF-Token': _csrfToken},
      body: fd
    }).then(res=>res.json()).catch(()=>({}));
  } else {
    r = await post('admin_manutencao_salvar', {
      id: parseInt(get('mnId'))||0,
      sistema_codigo: sistCod, tipo: get('mnTipo'), equipamento: equip,
      descricao: get('mnDescricao'), tecnico: get('mnTecnico'),
      fornecedor_id: parseInt(get('mnFornecedor'))||0,
      custo: parseFloat(get('mnCusto'))||0,
      data_inicio: get('mnDataInicio'), data_fim: get('mnDataFim'),
      proxima_prevista: get('mnProxima'),
    });
  }
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Manutenção salva!','ok'); closeModal('modalManutNova'); loadHistoricoManut();
}

async function excluirManutNova(id) {
  if (!confirm('Excluir este registro de manutenção?')) return;
  const r = await post('admin_manutencao_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadHistoricoManut(); }
}

// ── Fornecedores (A8) ─────────────────────────────────────────────────────
async function loadFornecedores() {
  const el = document.getElementById('fornecedoresTabela');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_fornecedores_listar');
  _fornecedoresCache = d.fornecedores || [];
  _atualizarSelectFornecedores();
  if (!_fornecedoresCache.length) { el.innerHTML = '<div class="empty">Nenhum fornecedor cadastrado</div>'; return; }
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Nome</th><th style="padding:.5rem;text-align:left">Tipo</th>
      <th style="padding:.5rem;text-align:left">Especialidade</th><th style="padding:.5rem;text-align:left">Contato</th>
      <th style="padding:.5rem;text-align:center">Ativo</th><th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${_fornecedoresCache.map(f => `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-weight:600">${escHtml(f.nome)}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${{empresa:'Empresa',tecnico:'Técnico',autonomo:'Autônomo'}[f.tipo]||f.tipo}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${f.especialidade?escHtml(f.especialidade):'—'}</td>
      <td style="padding:.45rem .5rem;font-size:.75rem">${f.telefone?escHtml(f.telefone):''}${f.email?' · '+escHtml(f.email):''}</td>
      <td style="padding:.45rem .5rem;text-align:center">${parseInt(f.ativo)?'✅':'⛔'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.2rem .5rem;font-size:.7rem" onclick="editarFornecedor(${JSON.stringify(f).replace(/"/g,'&quot;')})">✏️</button>
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem;margin-left:.3rem" onclick="excluirFornecedor(${f.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table></div>`;
}

function _atualizarSelectFornecedores() {
  const opts = '<option value="">— Nenhum —</option>' + _fornecedoresCache.filter(f=>f.ativo).map(f=>`<option value="${f.id}">${escHtml(f.nome)}</option>`).join('');
  document.getElementById('mnFornecedor').innerHTML = opts;
}

function openModalFornecedor() {
  ['fId','fNome','fCnpj','fEspec','fTel','fEmail','fObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('fTipo').value='empresa';
  document.getElementById('modalFornecedorTitulo').textContent='🏭 Novo Fornecedor / Técnico';
  openModal('modalFornecedor');
}
function editarFornecedor(f) {
  document.getElementById('fId').value    = f.id;
  document.getElementById('fNome').value  = f.nome||'';
  document.getElementById('fTipo').value  = f.tipo||'empresa';
  document.getElementById('fCnpj').value  = f.cnpj_cpf||'';
  document.getElementById('fEspec').value = f.especialidade||'';
  document.getElementById('fTel').value   = f.telefone||'';
  document.getElementById('fEmail').value = f.email||'';
  document.getElementById('fObs').value   = f.obs||'';
  document.getElementById('modalFornecedorTitulo').textContent='✏️ Editar Fornecedor';
  openModal('modalFornecedor');
}
async function salvarFornecedor() {
  const get = i => document.getElementById(i)?.value.trim()||'';
  const body = {id:parseInt(get('fId'))||0, nome:get('fNome'), tipo:get('fTipo'), cnpj_cpf:get('fCnpj'), especialidade:get('fEspec'), telefone:get('fTel'), email:get('fEmail'), obs:get('fObs'), ativo:1};
  if (!body.nome) { toast('Nome é obrigatório','err'); return; }
  const btn=document.getElementById('btnSalvarFornecedor'); btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_fornecedor_salvar', body);
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error){toast(r.error,'err');return;}
  toast('Fornecedor salvo!','ok'); closeModal('modalFornecedor'); loadFornecedores();
}
async function excluirFornecedor(id) {
  if (!confirm('Excluir este fornecedor?')) return;
  const r = await post('admin_fornecedor_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadFornecedores(); }
}

// ── Leitura Manual do Hidrômetro (S5) ────────────────────────────────────
async function loadHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  const el = document.getElementById('hidroManualTabela');
  if (!codigo) { el.innerHTML='<div class="empty">Selecione um sistema.</div>'; return; }
  el.innerHTML='<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_hidro_manual_listar&sistema_codigo='+codigo);
  const rows = d.leituras||[];
  if (!rows.length) { el.innerHTML='<div class="empty">Nenhuma leitura manual registrada</div>'; return; }
  el.innerHTML=`<table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Data/Hora</th>
      <th style="padding:.5rem;text-align:right">Leitura (m³)</th>
      <th style="padding:.5rem;text-align:left">Obs</th>
      <th style="padding:.5rem;text-align:left">Por</th>
      <th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${rows.map(r=>`<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.75rem">${(r.leitura_em||'').replace('T',' ').slice(0,16)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:700;color:var(--cyan)">${parseFloat(r.leitura_m3).toLocaleString('pt-BR',{minimumFractionDigits:3})} m³</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${r.obs?escHtml(r.obs):'—'}</td>
      <td style="padding:.45rem .5rem;color:var(--txt3);font-size:.75rem">${escHtml(r.criado_por||'—')}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem" onclick="excluirHidroManual(${r.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table>`;
}

function openModalHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  if (!codigo) { toast('Selecione um sistema primeiro','err'); return; }
  document.getElementById('hmLeitura').value = '';
  document.getElementById('hmData').value = new Date().toISOString().slice(0,16);
  document.getElementById('hmObs').value = '';
  openModal('modalHidroManual');
}
async function salvarHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  const leitura = parseFloat(document.getElementById('hmLeitura').value);
  const data    = document.getElementById('hmData').value;
  const obs     = document.getElementById('hmObs').value.trim();
  if (!codigo || !leitura || !data) { toast('Preencha todos os campos obrigatórios','err'); return; }
  const btn=document.getElementById('btnSalvarHidroManual'); btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_hidro_manual_salvar', {sistema_codigo:parseInt(codigo), leitura_m3:leitura, leitura_em:data, obs});
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error){toast(r.error,'err');return;}
  toast('Leitura registrada!','ok'); closeModal('modalHidroManual'); loadHidroManual();
}
async function excluirHidroManual(id) {
  if (!confirm('Excluir esta leitura?')) return;
  const r = await post('admin_hidro_manual_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadHidroManual(); }
}

// ── CSV Exports (S9 + A9) ─────────────────────────────────────────────────
function exportHistoricoCsv() {
  const codigo = document.getElementById('csvSistema').value;
  const de     = document.getElementById('csvDe').value;
  const ate    = document.getElementById('csvAte').value;
  if (!codigo) { toast('Selecione um sistema','err'); return; }
  let url = 'api/?action=admin_historico_csv&sistema_codigo='+codigo;
  if (de)  url += '&de='+de;
  if (ate) url += '&ate='+ate;
  window.open(url, '_blank');
}
function exportConsolidadoCsv() {
  const de  = document.getElementById('csvConsDe').value;
  const ate = document.getElementById('csvConsAte').value;
  let url = 'api/?action=admin_consolidado_csv';
  if (de)  url += '&de='+de;
  if (ate) url += '&ate='+ate;
  window.open(url, '_blank');
}

// ── Init da aba Manutenção ────────────────────────────────────────────────
function initTabManutencao() {
  // Popula selects de sistema na aba manutenção
  const sistemas = (window.sistemasMonitron || []).filter(s => s.ativo !== false);
  const opts = '<option value="">— Todos —</option>' + sistemas.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'Sistema #'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  ['manutFiltroSistema','hidroManualSistema','csvSistema'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.innerHTML = opts.replace('— Todos —', id==='manutFiltroSistema'?'— Todos os sistemas —':'— Selecione —');
  });
  // Também popula selects mnSistema (no modal)
  const optsMn = sistemas.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'Sistema #'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  const mnSis = document.getElementById('mnSistema'); if (mnSis) mnSis.innerHTML = '<option value="">—</option>'+optsMn;
  // Defaults CSV
  const hoje = new Date().toISOString().slice(0,7);
  const h11  = new Date(Date.now()-11*30*24*3600*1000).toISOString().slice(0,7);
  ['csvDe','csvConsDe'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.value)el.value=h11;});
  ['csvAte','csvConsAte'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.value)el.value=hoje;});
  // Carrega histórico
  loadHistoricoManut();
  loadFornecedores();
}

// ── MANUTENÇÃO (Monitron) ─────────────────────────────────────────────────
async function loadManutencao(codigo) {
  if (!codigo) return;
  const el = document.getElementById('manutContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_manutencao_get&codigo=' + codigo);
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  const lista = d.data ?? [];
  manutAtual = lista;
  const sel = document.getElementById('manutSysSelect');
  const opt = sel.options[sel.selectedIndex];
  const sisNome = opt ? opt.dataset.nome : '';
  let html = `<div class="manut-actions"><button class="btn btn-primary" onclick="openNovaManutencao(${codigo},'${esc(sisNome)}')">+ Nova Manutenção</button></div>`;
  if (!lista.length) {
    html += '<div class="empty">Nenhuma manutenção registrada para este sistema.</div>';
  } else {
    html += `<table><thead><tr><th>Tipo</th><th>Período</th><th>Próxima</th><th>Aviso</th><th>Ações</th></tr></thead><tbody>`
      + lista.map(m => {
        const nome    = esc(m.nome || m.tipoManutencaoNome || ('Tipo ' + (m.fk_tipoManutencao||'?')));
        const periodo = m.periodoMeses ? m.periodoMeses + ' meses' : '—';
        const proxima = (m.dataProxima||m.proxima_data||'').substring(0,10) || '—';
        const aviso   = (m.dataAviso||'').substring(0,10) || '—';
        return `<tr>
          <td>${nome}</td>
          <td>${periodo}</td>
          <td style="color:var(--txt2);font-size:.75rem;font-family:'JetBrains Mono',monospace">${proxima}</td>
          <td style="color:var(--txt2);font-size:.75rem;font-family:'JetBrains Mono',monospace">${aviso}</td>
          <td>
            <button class="action-btn" title="Editar" onclick="openEditManutencao(${codigo},'${esc(sisNome)}',${m.fk_tipoManutencao},${m.periodoMeses||0},'${esc(m.nome||'')}')">
              <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg>
            </button>
          </td>
        </tr>`;
      }).join('') + '</tbody></table>';
  }
  el.innerHTML = html;
}
function _preencherSelectManut(tipoSelecionado) {
  const sel = document.getElementById('manut_tipo');
  const existentes = manutAtual.map(m =>
    `<option value="${m.fk_tipoManutencao}" ${m.fk_tipoManutencao == tipoSelecionado ? 'selected' : ''}>${esc(m.nome || 'Tipo ' + m.fk_tipoManutencao)}</option>`
  ).join('');
  sel.innerHTML = '<option value="">— Selecione —</option>'
    + existentes
    + `<option value="__custom" ${!tipoSelecionado && !existentes ? 'selected' : ''}>Outro código...</option>`;
  document.getElementById('manut_tipo_custom_wrap').style.display = 'none';
  document.getElementById('manut_tipo_custom').value = '';
}

function openNovaManutencao(codigo, sisNome) {
  document.getElementById('manut_codigo').value = codigo;
  document.getElementById('manutSisNome').textContent = sisNome;
  document.getElementById('manut_periodo').value = '';
  _preencherSelectManut(null);
  openModal('modalManut');
}

function openEditManutencao(codigo, sisNome, tipoId, periodo, tipoNome) {
  document.getElementById('manut_codigo').value = codigo;
  document.getElementById('manutSisNome').textContent = sisNome;
  document.getElementById('manut_periodo').value = periodo || '';
  _preencherSelectManut(tipoId);
  openModal('modalManut');
}

async function salvarManutencao() {
  const codigo  = parseInt(document.getElementById('manut_codigo').value);
  let tipoVal   = document.getElementById('manut_tipo').value;
  if (tipoVal === '__custom') tipoVal = document.getElementById('manut_tipo_custom').value;
  const tipo    = parseInt(tipoVal);
  const periodo = parseInt(document.getElementById('manut_periodo').value);
  if (!tipo || !periodo) { toast('Preencha todos os campos','err'); return; }
  const btn = document.getElementById('btnSalvarManut');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_manutencao_configurar', { codigo, fk_tipoManutencao: tipo, periodoMeses: periodo });
  btn.disabled = false; btn.textContent = '💾 Configurar';
  if (r.ok) { toast('Manutenção configurada!','ok'); closeModal('modalManut'); loadManutencao(codigo); }
  else toast(r.error||'Erro ao configurar','err');
}

function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('show'); }));

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function toast(msg, t='') {
  const d = document.createElement('div');
  d.className = 'toast-item '+(t||''); d.textContent = msg;
  document.getElementById('toastContainer').appendChild(d);
  setTimeout(()=>d.remove(),3500);
}
async function logout() { await fetch('api/?action=logout',{credentials:'include'}); location.href='login.php'; }

// ── IO CONFIG ─────────────────────────────────────────────────────────────
async function loadIoConfig() {
  const d = await api('io_config_get');
  if (d.config) ioConfig = d.config;
  buildEntradasMap();
  renderIoConfigEditor();
}

function renderIoConfigEditor() {
  const el = document.getElementById('ioConfigEditor');
  if (!el) return;
  const entradas = ioConfig?.entradas ?? IO_DEFAULT_ENTRADAS;
  const saidas   = ioConfig?.saidas   ?? {'0':{label:'Bomba 1'},'1':{label:'Bomba 2'},'2':{label:'Bomba 3/4'}};
  const grupoOpts = ['sistema','bomba1','bomba2','bomba3','nivel']
    .map(g => `<option value="${g}">${g}</option>`).join('');

  const entRows = Object.entries(entradas).sort((a,b)=>parseInt(a[0])-parseInt(b[0])).map(([k,v]) => {
    const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
    const fwVal = fw === 0 ? '0' : fw === 1 ? '1' : '';
    return `
    <tr data-idx="${k}" data-tipo="entrada">
      <td style="padding:.35rem .6rem;font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.72rem">${k}</td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label)}" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .55rem;color:var(--txt);font-size:.78rem;width:100%" class="io-label-inp"></td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label0||'')}" placeholder="ex: Inativo" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem;width:100%" class="io-l0-inp"></td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label1||'')}" placeholder="ex: Ativo" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem;width:100%" class="io-l1-inp"></td>
      <td style="padding:.35rem .4rem"><select style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem" class="io-grupo-sel">${grupoOpts.replace(`"${v.grupo}"`,`"${v.grupo}" selected`)}</select></td>
      <td style="padding:.35rem .4rem"><select style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem" class="io-fw-sel" title="Qual estado representa falha no dashboard">
        <option value="">—</option>
        <option value="0"${fwVal==='0'?' selected':''}>Valor 0</option>
        <option value="1"${fwVal==='1'?' selected':''}>Valor 1</option>
      </select></td>
    </tr>`;
  }).join('');

  const saidaRows = Object.entries(saidas).sort((a,b)=>parseInt(a[0])-parseInt(b[0])).map(([k,v]) => `
    <tr data-idx="${k}" data-tipo="saida">
      <td style="padding:.35rem .6rem;font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.72rem">${k}</td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label)}" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .55rem;color:var(--txt);font-size:.78rem;width:100%" class="io-label-inp"></td>
      <td colspan="2" style="padding:.35rem .4rem;color:var(--txt3);font-size:.72rem">—</td>
    </tr>`).join('');

  el.innerHTML = `
    <div style="margin-bottom:.6rem">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2);margin-bottom:.5rem">Entradas Digitais</div>
      <table style="width:100%;border-collapse:collapse">
        <thead><tr style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--txt3)">
          <th style="padding:.3rem .6rem;text-align:left">Idx</th>
          <th style="padding:.3rem .4rem;text-align:left">Label</th>
          <th style="padding:.3rem .4rem;text-align:left" title="O que significa quando o valor é 0">Valor 0</th>
          <th style="padding:.3rem .4rem;text-align:left" title="O que significa quando o valor é 1">Valor 1</th>
          <th style="padding:.3rem .4rem;text-align:left">Grupo</th>
          <th style="padding:.3rem .4rem;text-align:left" title="Qual estado representa falha no dashboard">Falha</th>
        </tr></thead>
        <tbody>${entRows}</tbody>
      </table>
    </div>
    <div style="margin-bottom:.8rem">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2);margin-bottom:.5rem">Saídas Digitais (Bombas)</div>
      <table style="width:100%;border-collapse:collapse">
        <thead><tr style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--txt3)">
          <th style="padding:.3rem .6rem;text-align:left">Idx</th>
          <th style="padding:.3rem .4rem;text-align:left">Label</th>
          <th colspan="2"></th>
        </tr></thead>
        <tbody>${saidaRows}</tbody>
      </table>
    </div>
    <div style="display:flex;gap:.6rem;padding-top:.6rem;border-top:1px solid rgba(0,180,255,.07)">
      <button class="btn btn-primary" onclick="saveIoConfig()">💾 Salvar Labels</button>
      <button class="btn btn-outline" onclick="resetIoConfig()">↺ Restaurar Padrão</button>
    </div>`;
}

async function saveIoConfig() {
  const el = document.getElementById('ioConfigEditor');
  if (!el) return;
  const config = { entradas: {}, saidas: {} };
  el.querySelectorAll('tr[data-idx]').forEach(row => {
    const idx  = row.dataset.idx;
    const tipo = row.dataset.tipo;
    const label = row.querySelector('.io-label-inp')?.value?.trim() || '';
    if (tipo === 'entrada') {
      const grupo  = row.querySelector('.io-grupo-sel')?.value || 'sistema';
      const label0 = row.querySelector('.io-l0-inp')?.value?.trim() || '';
      const label1 = row.querySelector('.io-l1-inp')?.value?.trim() || '';
      const fwStr  = row.querySelector('.io-fw-sel')?.value || '';
      const fault_when = fwStr === '0' ? 0 : fwStr === '1' ? 1 : null;
      config.entradas[idx] = { label, grupo, label0, label1, fault_when };
    } else {
      config.saidas[idx] = { label };
    }
  });
  const r = await post('admin_io_config_save', { config });
  if (r.ok) { ioConfig = config; buildEntradasMap(); toast('Labels de I/O salvas!', 'ok'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function resetIoConfig() {
  if (!confirm('Restaurar as labels para o padrão da documentação Monitron?')) return;
  const r = await post('admin_io_config_save', { config: {
    entradas: {
      '0': {label:'Sensor Fluxo / Poço', grupo:'nivel',   label0:'Inativo', label1:'Ativo',  fault_when:null},
      '1': {label:'Energia / Falha Fase',grupo:'sistema', label0:'Falha',   label1:'OK',     fault_when:0},
      '2': {label:'Quadro Manual',       grupo:'sistema', label0:'',        label1:'Manual', fault_when:null},
      '3': {label:'Quadro Auto',         grupo:'sistema', label0:'',        label1:'Auto',   fault_when:null},
      '4': {label:'Relé 1 / Ar B1',     grupo:'bomba1',  label0:'Falha',   label1:'Normal', fault_when:0},
      '5': {label:'Relé 2 / Ar B2',     grupo:'bomba2',  label0:'Falha',   label1:'Normal', fault_when:0},
      '6': {label:'Sobrecarga B1',       grupo:'bomba1',  label0:'Normal',  label1:'Falha',  fault_when:1},
      '7': {label:'Sobrecarga B2',       grupo:'bomba2',  label0:'Normal',  label1:'Falha',  fault_when:1},
      '10':{label:'Relé 3 / Ar B3',     grupo:'bomba3',  label0:'Falha',   label1:'Normal', fault_when:0},
      '11':{label:'Sobrecarga B3',       grupo:'bomba3',  label0:'Normal',  label1:'Falha',  fault_when:1},
    },
    saidas: {
      '0':{label:'Bomba 1'}, '1':{label:'Bomba 2'}, '2':{label:'Bomba 3/4'}
    }
  }});
  if (r.ok) { await loadIoConfig(); toast('Labels restauradas para o padrão!', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

// ── SEGURANÇA ──────────────────────────────────────────────────────────────
async function loadBloqueios() {
  const grid = document.getElementById('bloqueiosGrid');
  grid.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_rl_list');
  const badge = document.getElementById('sbBadgeSeguranca');
  if (!d.bloqueios || d.bloqueios.length === 0) {
    badge.style.display = 'none';
    grid.innerHTML = '<div class="empty" style="padding:2rem 0">✅ Nenhum IP bloqueado no momento.</div>';
    return;
  }
  badge.textContent = d.bloqueios.length;
  badge.style.display = '';
  const fmt = s => s ? s.substring(0,16).replace('T',' ') : '—';
  grid.innerHTML = `
    <table style="width:100%;border-collapse:collapse;font-size:.83rem">
      <thead>
        <tr style="color:var(--txt2);border-bottom:1px solid var(--rim)">
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">IP</th>
          <th style="padding:.55rem .8rem;text-align:center;font-weight:600">Tentativas</th>
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">Desde</th>
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">Libera em</th>
          <th style="padding:.55rem .8rem;text-align:right;font-weight:600">Ação</th>
        </tr>
      </thead>
      <tbody>
        ${d.bloqueios.map(b => `
        <tr style="border-bottom:1px solid rgba(255,255,255,.04)">
          <td style="padding:.55rem .8rem;font-family:monospace;color:var(--cyan)">${esc(b.ip)}</td>
          <td style="padding:.55rem .8rem;text-align:center">
            <span style="background:rgba(240,68,90,.15);color:#f47f8a;border-radius:4px;padding:.15rem .5rem;font-weight:600">${b.tentativas}</span>
          </td>
          <td style="padding:.55rem .8rem;color:var(--txt2)">${fmt(b.desde)}</td>
          <td style="padding:.55rem .8rem;color:var(--txt2)">${fmt(b.expira_em)}</td>
          <td style="padding:.55rem .8rem;text-align:right">
            <button class="btn btn-success" style="padding:.25rem .7rem;font-size:.75rem" onclick="desbloquearIP('${esc(b.chave)}')">Desbloquear</button>
          </td>
        </tr>`).join('')}
      </tbody>
    </table>`;
}

async function desbloquearIP(chave) {
  const r = await post('admin_rl_unblock', { chave });
  if (r.ok) { toast('IP desbloqueado.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro ao desbloquear.', 'error');
}

async function desbloquearTodos() {
  if (!confirm('Desbloquear todos os IPs?')) return;
  const r = await post('admin_rl_unblock_all', {});
  if (r.ok) { toast('Todos os bloqueios removidos.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro.', 'error');
}
async function limparCacheHistorico() {
  const codigo = document.getElementById('histSysSelect').value;
  const r = await fetch('api/?action=nivel_historico_cache_clear', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken },
    body: JSON.stringify({ codigo: codigo ? parseInt(codigo) : null })
  });
  const j = await r.json();
  toast(j.message || 'Cache limpo.', r.ok ? 'ok' : 'error');
}

async function loadContratosVG() {
  try {
    const d = await api('admin_cond_stats');
    if (!d || d.error) return;

    const s = d.stats || {};
    document.getElementById('statCondAtivos').textContent   = parseInt(s.ativos)   || 0;
    document.getElementById('statCondAVencer').textContent  = parseInt(s.a_vencer) || 0;
    document.getElementById('statCondVencidos').textContent = parseInt(s.vencidos) || 0;

    const hdrMeta = document.getElementById('vgCondOvHdrMeta');
    if (hdrMeta) {
      hdrMeta.textContent = `Cadastro: ${parseInt(s.total, 10) || 0} · compra ${parseInt(s.compra, 10) || 0} · comodato ${parseInt(s.comodato, 10) || 0}`;
    }
    const subCA = document.getElementById('vgKpiCondAtivosSub');
    if (subCA) subCA.textContent = `Inclui compras e comodatos dentro da vigência`;
    const subCV = document.getElementById('vgKpiCondVencSub');
    if (subCV) subCV.textContent = `Só comodatos com término já passado`;
    const subCav = document.getElementById('vgKpiCondAvencerSub');
    if (subCav) subCav.textContent = `Comodatos com vencimento nos próximos 30 dias`;
    const del = document.getElementById('statCondAtivosDelta');
    if (del) del.textContent = (parseInt(s.comodato, 10) || 0) + ' comodato(s) cadastrados';

    const alertas = d.alertas || [];
    const el = document.getElementById('contratosAlertasVG');
    if (!el) return;

    if (!alertas.length) {
      el.innerHTML = '<div class="empty" style="padding:1rem 0;text-align:center;color:var(--txt3);font-size:.75rem">Nenhum alerta no momento</div>';
      return;
    }

    const hoje = new Date(); hoje.setHours(0,0,0,0);
    const fmtD = sd => sd ? sd.substring(0,10).split('-').reverse().join('/') : '—';
    const fmtV = v => v != null ? 'R$ ' + parseFloat(v).toFixed(2).replace('.',',') : '—';

    el.innerHTML = alertas.map(a => {
      const venc = a.data_vencimento ? new Date(a.data_vencimento) : null;
      const vencido = venc && venc < hoje;
      const cor = vencido ? 'var(--red)' : 'var(--amber)';
      const label = vencido ? '🔴 Vencido' : '🟡 Vence em breve';
      return `<div style="display:flex;align-items:center;gap:.65rem;padding:.55rem 0;border-bottom:1px solid rgba(0,180,255,.06)">
        <div style="flex:1;min-width:0">
          <div style="font-size:.78rem;font-weight:600;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(a.nome)}</div>
          <div style="font-size:.67rem;color:var(--txt3)">${esc(a.localizacao||'—')} · ${fmtV(a.mensalidade)}</div>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div style="font-size:.67rem;font-weight:700;color:${cor}">${label}</div>
          <div style="font-size:.65rem;color:var(--txt3);font-family:'JetBrains Mono',monospace">${fmtD(a.data_vencimento)}</div>
        </div>
      </div>`;
    }).join('');
  } catch(e) { console.error('loadContratosVG:', e); }
}

// ── API MONITRON (Visão Geral) ────────────────────────────────────────────────
async function loadMonitronApiCard() {
  const root = document.getElementById('monitronApiCardRoot');
  const badge = document.getElementById('monApiBadge');
  const meta = document.getElementById('monApiMeta');
  const statusLine = document.getElementById('monApiStatusLine');
  const latLine = document.getElementById('monApiLatencyLine');
  const list = document.getElementById('monApiOutagesList');
  const hasUi = !!(root || list);
  try {
    const d = await api('admin_monitron_api_health');
    if (!hasUi) {
      if (typeof toast === 'function') {
        toast('Card «API Monitron» não está na página (layout pode ter removido o bloco). Visão Geral → Personalizar → Resetar padrão → Salvar.', 'err');
      }
      return;
    }
    if (!d || d.error) {
      if (badge) { badge.textContent = 'Erro'; badge.style.cssText = 'background:rgba(239,68,68,.12);color:#f87171;border-color:rgba(239,68,68,.25)'; }
      if (statusLine) statusLine.textContent = d && d.error ? String(d.error) : 'Sem resposta';
      if (latLine) latLine.textContent = '';
      if (meta) meta.textContent = '';
      if (list) list.innerHTML = '<div style="color:var(--txt3);padding:.4rem 0">Não foi possível obter o estado da API.</div>';
      return;
    }
    const online = d.status === 'online';
    if (badge) {
      badge.textContent = online ? 'Operacional' : 'Indisponível';
      badge.style.cssText = online
        ? 'background:rgba(34,197,94,.1);color:#4ade80;border-color:rgba(34,197,94,.25)'
        : 'background:rgba(239,68,68,.12);color:#f87171;border-color:rgba(239,68,68,.25)';
    }
    if (statusLine) {
      statusLine.textContent = online ? 'Ligação OK — GET /sistema/lista' : 'Falha na ligação ou resposta inválida';
    }
    if (latLine) {
      const ms = d.latency_ms != null ? `${d.latency_ms} ms` : '—';
      const code = d.http_code != null ? ` · HTTP ${d.http_code}` : '';
      latLine.textContent = `Latência ${ms}${code}`;
    }
    if (meta) {
      const chk = d.last_checked_at ? d.last_checked_at.replace('T', ' ').substring(0, 19) : '—';
      meta.textContent = (d.cached ? 'Cache · ' : '') + `Última verificação (UTC): ${chk}`;
    }
    const outs = Array.isArray(d.outages) ? d.outages : [];
    if (!list) return;
    if (!outs.length) {
      list.innerHTML = '<div style="color:var(--txt3);padding:.35rem 0">Nenhuma queda registada neste histórico.</div>';
      return;
    }
    const fmtIso = (s) => {
      if (!s) return '—';
      try {
        const x = new Date(s);
        return isNaN(x.getTime()) ? esc(String(s)) : x.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
      } catch (e) { return esc(String(s)); }
    };
    const dur = (sec) => {
      if (sec == null || sec === '') return '—';
      const n = parseInt(sec, 10);
      if (!n) return '< 1 min';
      if (n < 60) return `${n}s`;
      const m = Math.floor(n / 60);
      if (m < 120) return `${m} min`;
      const h = Math.floor(m / 60);
      return `${h}h ${m % 60}m`;
    };
    list.innerHTML = '<div style="display:flex;flex-direction:column;gap:.35rem">' + outs.slice(0, 25).map((o) => {
      const open = !o.up_at;
      const bg = open ? 'rgba(239,68,68,.06)' : 'transparent';
      const border = open ? 'rgba(239,68,68,.2)' : 'var(--rim)';
      const st = open ? '<span style="color:#f87171;font-weight:700">Em curso</span>' : `<span style="color:var(--txt3)">Duração ${dur(o.duration_sec)}</span>`;
      return `<div style="padding:.45rem .55rem;border-radius:8px;border:1px solid ${border};background:${bg}">
        <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap">
          <span style="font-family:'JetBrains Mono',monospace;font-size:.68rem;color:var(--txt)">↓ ${fmtIso(o.down_at)}</span>
          ${o.up_at ? `<span style="font-family:'JetBrains Mono',monospace;font-size:.68rem;color:var(--txt3)">↑ ${fmtIso(o.up_at)}</span>` : ''}
        </div>
        <div style="margin-top:.25rem;display:flex;justify-content:space-between;gap:.4rem;align-items:flex-start;flex-wrap:wrap">
          <span style="flex:1;min-width:0;word-break:break-word">${esc(o.summary || '—')}</span>
          ${st}
        </div>
      </div>`;
    }).join('') + '</div>';
  } catch (e) {
    if (list) list.innerHTML = '<div style="color:var(--txt3)">Erro ao carregar.</div>';
  }
}

// ── MQTT / MCX ingestão (Visão Geral) — admin_mqtt_ingest_health ─────────────
async function loadMqttIngestCard() {
  const badge = document.getElementById('mqttIngestBadge');
  const meta = document.getElementById('mqttIngestMeta');
  const summaryEl = document.getElementById('mqttIngestSummary');
  const lastEl = document.getElementById('mqttIngestLast');
  const ageEl = document.getElementById('mqttIngestAge');
  const hbEl = document.getElementById('mqttIngestHb');
  const root = document.getElementById('mqttIngestCardRoot');
  const hasUi = !!(root && summaryEl);
  const fmtIso = (s) => {
    if (!s) return '—';
    try {
      const x = new Date(String(s).replace(' ', 'T'));
      return isNaN(x.getTime()) ? String(s) : x.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    } catch (e) { return String(s); }
  };
  const fmtMin = (m) => {
    if (m == null || m === '') return '—';
    const n = Number(m);
    if (!Number.isFinite(n)) return '—';
    if (n < 1) return '< 1 min';
    if (n < 120) return `${Math.round(n)} min`;
    const h = Math.floor(n / 60);
    const mm = Math.round(n % 60);
    return `${h}h ${mm}m`;
  };
  try {
    const d = await api('admin_mqtt_ingest_health');
    if (!hasUi) {
      if (typeof toast === 'function') {
        toast('Card «MQTT / MCX» não está no layout. Visão Geral → Personalizar → Resetar padrão → Salvar.', 'err');
      }
      return;
    }
    if (!d || d.error) {
      if (badge) {
        badge.textContent = 'Erro';
        badge.style.cssText = 'background:rgba(239,68,68,.12);color:#f87171;border-color:rgba(239,68,68,.25)';
      }
      if (summaryEl) summaryEl.textContent = d && d.error ? String(d.error) : 'Não foi possível obter o estado da ingestão.';
      if (meta) meta.textContent = '';
      if (lastEl) lastEl.textContent = '—';
      if (ageEl) ageEl.textContent = '—';
      if (hbEl) hbEl.textContent = '—';
      return;
    }
    const mode = d.mode || 'active';
    const st = d.status || 'ok';
    if (badge) {
      if (mode === 'disabled') {
        badge.textContent = 'Sem MCX';
        badge.style.cssText = 'background:rgba(148,163,184,.12);color:var(--txt2);border-color:var(--rim)';
      } else if (st === 'ok') {
        badge.textContent = 'OK';
        badge.style.cssText = 'background:rgba(34,197,94,.1);color:#4ade80;border-color:rgba(34,197,94,.25)';
      } else if (st === 'warn') {
        badge.textContent = 'Atenção';
        badge.style.cssText = 'background:rgba(245,158,11,.12);color:#fbbf24;border-color:rgba(245,158,11,.28)';
      } else {
        badge.textContent = 'Crítico';
        badge.style.cssText = 'background:rgba(239,68,68,.12);color:#f87171;border-color:rgba(239,68,68,.25)';
      }
    }
    if (summaryEl) summaryEl.textContent = d.summary || '—';
    if (lastEl) lastEl.textContent = fmtIso(d.last_coletado_em);
    if (ageEl) ageEl.textContent = fmtMin(d.data_age_minutes);
    if (hbEl) {
      const hbAt = d.heartbeat_at ? fmtIso(d.heartbeat_at) : '—';
      const hbAge = fmtMin(d.heartbeat_age_minutes);
      hbEl.textContent = d.heartbeat_at ? `${hbAt} (${hbAge})` : '— (sem heartbeat)';
    }
    if (meta) {
      const dev = d.dispositivos != null ? `${d.dispositivos} disp.` : '';
      const th = d.threshold_warn_data_min != null
        ? ` · limiares dados ${d.threshold_warn_data_min}/${d.threshold_crit_data_min} min · HB ${d.threshold_crit_hb_min} min`
        : '';
      meta.textContent = (dev + th).trim() || '—';
    }
  } catch (e) {
    if (summaryEl) summaryEl.textContent = 'Erro ao carregar dados MQTT.';
    console.error('loadMqttIngestCard', e);
  }
}

// ── CARDS EXTRA DA VISÃO GERAL ────────────────────────────────────────────────
async function loadVgExtraCards() {
  const s = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v; };
  const fmt = v => (typeof finFmt === 'function') ? finFmt(v) : 'R$ ' + Number(v||0).toLocaleString('pt-BR', {minimumFractionDigits:2});

  // Financeiro (fin_dashboard — todos os campos expostos na API)
  try {
    const dash = await api('fin_dashboard');
    if (dash && !dash.error) {
      s('finVgReceita',  fmt(dash.recebido));
      s('finVgAreceber', fmt(dash.a_receber));
      s('finVgAtrasado', fmt(dash.atrasado));
      s('finVgCustos',   fmt(dash.total_custos));
      s('finVgServicos', (dash.servicos_abertos ?? '—') + ' abertas');
      if ((dash.qt_atrasado||0) > 0) {
        s('finVgAtrasadoQt', dash.qt_atrasado + ' cobranças vencidas');
      } else {
        s('finVgAtrasadoQt', 'Cobranças vencidas');
      }
      const dmy = d => d ? new Date(d+'T12:00').toLocaleDateString('pt-BR') : '—';
      s('finVgReceitaSub', `Entrou no mês · mensalidades ${fmt(dash.recebido_mensal)} · outras ${fmt(dash.recebido_outras)}`);
      s('finVgAreceberSub', `Em aberto · próximo vencimento ${dmy(dash.prox_vencimento)}`);
      s('finVgAtrasadoSub', `${dash.qt_atrasado ?? 0} título(s) vencido(s)`);
      s('finVgCustosSub', `Pago ${fmt(dash.custos_pagos)} · pendente ${fmt(dash.custos_pendentes)}`);
      s('finVgServicosSub', `${dash.servicos_abertos ?? 0} agendada(s) ou em andamento`);
    }
  } catch(e) { /* silencioso */ }

  // Chamados (chamado_stats — totais e SLA médio)
  try {
    const stats = await api('chamado_stats');
    if (stats && !stats.error) {
      const ab = parseInt(stats.aberto, 10) || 0;
      const em = parseInt(stats.em_andamento, 10) || 0;
      const ag = parseInt(stats.aguardando, 10) || 0;
      const res = parseInt(stats.resolvido, 10) || 0;
      const tot = parseInt(stats.total, 10) || 0;
      s('chamVgAbertos', ab + em);
      s('chamVgUrgentes', stats.urgente ?? '—');
      const avg = stats.avg_resolucao_h != null ? Number(stats.avg_resolucao_h).toFixed(1) + ' h méd.' : '—';
      s('chamVgSub', `Aguardando: ${ag} · Total fila: ${tot} · Resolvidos/fechados: ${res} · SLA ${avg}`);
      s('chamVgUrgSub', `Urgentes ainda abertos (não resolvido/fechado)`);
    }
  } catch(e) { /* silencioso */ }

  // Orçamentos (orc_dashboard — admin vê funil completo do mês)
  try {
    const orc = await api('orc_dashboard');
    if (orc && !orc.error) {
      s('orcVgAprovados', orc.aprovados ?? '—');
      const receita = fmt(orc.receita_aprovada);
      s('orcVgReceita', 'Receita: ' + receita);
      const mesOrc = orc.mes || '—';
      const comP = fmt(orc.comissoes_pendentes);
      s('orcVgSub', `Mês ${mesOrc} · Rascunho ${orc.rascunhos ?? 0} · Enviados ${orc.enviados ?? 0} · Reprovados ${orc.reprovados ?? 0} · Expirados ${orc.expirados ?? 0} · Total linhas ${orc.total_orcamentos ?? orc.total ?? '—'} · Comissões pendentes ${comP}`);
    }
  } catch(e) { /* silencioso */ }

  // Calendário de Vencimentos
  loadVgCalendario();

  loadMonitronApiCard().catch(() => {});
  loadMqttIngestCard().catch(() => {});
}

async function loadVgCalendario() {
  const calEl = document.getElementById('calendarioVGContent');
  if (!calEl) return;
  calEl.innerHTML = '<div class="empty" style="padding:1rem 0"><span class="spinner"></span></div>';
  try {
    const d = await api('admin_calendario_vencimentos');
    if (d.error) { calEl.innerHTML = '<div class="empty" style="padding:.8rem;font-size:.75rem">Sem dados de vencimentos</div>'; return; }
    const items = d.eventos || [];
    if (!items.length) {
      calEl.innerHTML = '<div style="font-size:.78rem;color:var(--txt3);padding:.8rem 0">Nenhum vencimento nos próximos 90 dias.</div>';
      return;
    }
    const fmtDt = v => v ? v.substring(0,10).split('-').reverse().join('/') : '—';
    const typeColor = {contrato:'var(--cyan)', manutencao:'#ffa500', cobranca:'var(--green)'};
    const typeLabel = {contrato:'Contrato', manutencao:'Manutenção', cobranca:'Cobrança'};
    calEl.innerHTML = '<div style="display:flex;flex-direction:column;gap:.3rem">' +
      items.slice(0, 45).map(i => {
        const cor  = typeColor[i.tipo] || 'var(--txt2)';
        const dias = Math.round((new Date(i.data) - new Date()) / 86400000);
        const urgBg = dias <= 7 ? 'rgba(255,60,60,.08)' : dias <= 30 ? 'rgba(255,170,0,.06)' : 'transparent';
        const diasLabel = dias <= 0 ? '⚠️ Vencido' : dias === 1 ? 'Amanhã' : dias + ' dias';
        const corDias = dias <= 7 ? 'var(--red)' : dias <= 30 ? '#ffa500' : 'var(--txt2)';
        return `<div style="display:flex;align-items:center;gap:.65rem;padding:.4rem .6rem;border-radius:7px;border:1px solid var(--rim);background:${urgBg}">
          <span style="font-size:.6rem;font-weight:700;padding:.12rem .4rem;border-radius:8px;background:${cor}22;color:${cor};white-space:nowrap;flex-shrink:0">${typeLabel[i.tipo]||i.tipo}</span>
          <div style="flex:1;min-width:0">
            <div style="font-size:.78rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(i.descricao)}</div>
            ${i.condominio ? `<div style="font-size:.67rem;color:var(--txt3)">${esc(i.condominio)}</div>` : ''}
          </div>
          <div style="text-align:right;flex-shrink:0">
            <div style="font-size:.75rem;font-family:'JetBrains Mono',monospace;color:${corDias}">${fmtDt(i.data)}</div>
            <div style="font-size:.63rem;color:var(--txt3)">${diasLabel}</div>
          </div>
        </div>`;
      }).join('') + '</div>';
  } catch(e) { calEl.innerHTML = '<div class="empty" style="padding:.8rem;font-size:.75rem">Erro ao carregar</div>'; }
}

let ENTRADAS_MAP = {};
let ENTRADAS_IDX = [];
const IO_DEFAULT_ENTRADAS = {
   0: { label:'Sensor Fluxo / Poço', grupo:'nivel',   label0:'Inativo', label1:'Ativo',  fault_when:null },
   1: { label:'Energia / Falha Fase',grupo:'sistema', label0:'Falha',   label1:'OK',     fault_when:0    },
   2: { label:'Quadro Manual',       grupo:'sistema', label0:'',        label1:'Manual', fault_when:null },
   3: { label:'Quadro Auto',         grupo:'sistema', label0:'',        label1:'Auto',   fault_when:null },
   4: { label:'Relé 1 / Ar B1',     grupo:'bomba1',  label0:'Falha',   label1:'Normal', fault_when:0    },
   5: { label:'Relé 2 / Ar B2',     grupo:'bomba2',  label0:'Falha',   label1:'Normal', fault_when:0    },
   6: { label:'Sobrecarga B1',       grupo:'bomba1',  label0:'Normal',  label1:'Falha',  fault_when:1    },
   7: { label:'Sobrecarga B2',       grupo:'bomba2',  label0:'Normal',  label1:'Falha',  fault_when:1    },
  10: { label:'Relé 3 / Ar B3',     grupo:'bomba3',  label0:'Falha',   label1:'Normal', fault_when:0    },
  11: { label:'Sobrecarga B3',       grupo:'bomba3',  label0:'Normal',  label1:'Falha',  fault_when:1    },
};

function buildEntradasMap() {
  const src = ioConfig?.entradas ?? IO_DEFAULT_ENTRADAS;
  ENTRADAS_MAP = {};
  Object.entries(src).forEach(([k,v]) => {
    const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
    ENTRADAS_MAP[parseInt(k)] = { label: v.label, grupo: v.grupo, label0: v.label0||'', label1: v.label1||'', fault_when: fw };
  });
  ENTRADAS_IDX = Object.keys(ENTRADAS_MAP).map(Number).sort((a,b)=>a-b);
}
buildEntradasMap(); // inicializa com defaults imediatamente

// ── WhatsApp Inbox (MVP) ─────────────────────────────────────────────────────
const WA_INBOX_QUICK_REPLIES = {
  welcome: 'Olá! Recebemos sua mensagem e vamos te atender agora.',
  details: 'Pode me enviar mais detalhes (condomínio, bloco e problema)?',
  checking: 'Perfeito. Vou verificar internamente e retorno em instantes.',
  done: 'Chamado concluído por aqui. Se precisar, estou à disposição!',
  thanks: 'Obrigado pelo contato!',
  schedule: 'Combinado — retorno com uma atualização em breve.',
  doc: 'Pode enviar uma foto ou documento (quando possível) para eu analisar melhor?',
  urgent: 'Entendido — estou tratando com prioridade.',
};

const WA_INBOX_QUICK_PRESETS = [
  ['welcome', 'Boas-vindas'],
  ['details', 'Pedir detalhes'],
  ['checking', 'Em verificação'],
  ['done', 'Concluir atendimento'],
  ['thanks', 'Agradecer contato'],
  ['schedule', 'Agendar retorno'],
  ['doc', 'Pedir foto/documento'],
  ['urgent', 'Prioridade / urgência'],
];

function waInboxQuickMap() {
  const m = { ...WA_INBOX_QUICK_REPLIES };
  for (const s of waInboxState.regrasSnippets || []) {
    if (s && s.key && s.text) {
      m[`sn_${s.key}`] = s.text;
    }
  }
  return m;
}

function waInboxRebuildQuickSelect() {
  const sel = document.getElementById('waQuickSelect');
  if (!sel) return;
  const m = waInboxQuickMap();
  let h = '<option value="">Respostas rápidas…</option>';
  for (const [k, lab] of WA_INBOX_QUICK_PRESETS) {
    if (m[k]) h += `<option value="${k}">${lab}</option>`;
  }
  for (const s of waInboxState.regrasSnippets || []) {
    if (s && s.key && s.text) {
      h += `<option value="sn_${s.key}">${esc(s.label || s.key)}</option>`;
    }
  }
  sel.innerHTML = h;
}

function waInboxQuickFromSelect(sel) {
  if (!sel) return;
  const k = sel.value;
  if (!k) return;
  const text = waInboxQuickMap()[k];
  if (text) waInboxQuickApply(text);
  sel.value = '';
}

function waInboxQuickApplyKey(key) {
  const text = waInboxQuickMap()[key];
  if (text) waInboxQuickApply(text);
}

let waInboxState = {
  loaded: false,
  loading: false,
  clientePanelLoading: false,
  pendingMediaFile: null,
  threads: [],
  selectedId: 0,
  selectedThread: null,
  refreshTimer: null,
  debounceTimer: null,
  lastRefreshAt: null,
  waSistemasAll: [],
  vinculoCtxDisponivel: false,
  regrasSnippets: [],
  regrasHorarioAberto: null,
};

function waInboxStatusLabel(s) {
  const m = {
    nova: 'Nova',
    em_andamento: 'Em andamento',
    aguardando_cliente: 'Aguardando cliente',
    resolvida: 'Resolvida',
    arquivada: 'Arquivada',
  };
  return m[s] || s || '—';
}

function waInboxFmtDate(v) {
  if (!v) return '—';
  const d = new Date(v.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return String(v).replace('T', ' ').slice(0, 16);
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  const mo = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}/${mo} ${hh}:${mm}`;
}

function waInboxFmtClock(d) {
  if (!(d instanceof Date) || Number.isNaN(d.getTime())) return '—';
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  const ss = String(d.getSeconds()).padStart(2, '0');
  return `${hh}:${mm}:${ss}`;
}

function waInboxRefreshInfo(syncOk = true) {
  const el = document.getElementById('waLastRefresh');
  if (!el) return;
  if (!waInboxState.lastRefreshAt) {
    el.textContent = 'Atualização: aguardando…';
    return;
  }
  const now = new Date();
  const diffSec = Math.max(0, Math.floor((now.getTime() - waInboxState.lastRefreshAt.getTime()) / 1000));
  const label = syncOk ? 'Atualização' : 'Última atualização';
  el.textContent = `${label}: ${waInboxFmtClock(waInboxState.lastRefreshAt)} · há ${diffSec}s`;
}

function waInboxEscapeText(s) {
  return esc(String(s || '')).replace(/\n/g, '<br>');
}

function waInboxSetComposeEnabled(on) {
  const inp = document.getElementById('waComposeText');
  const btn = document.getElementById('waSendBtn');
  const owner = document.getElementById('waConversationOwner');
  const qsel = document.getElementById('waQuickSelect');
  const mediaBtn = document.getElementById('waMediaPickBtn');
  const mediaClear = document.getElementById('waMediaClearBtn');
  if (inp) inp.disabled = !on;
  if (btn) btn.disabled = !on;
  if (owner) owner.disabled = !on;
  if (qsel) qsel.disabled = !on;
  if (mediaBtn) mediaBtn.disabled = !on;
  if (mediaClear) mediaClear.disabled = !on;
  document.querySelectorAll('.wa-quick-chips .wa-quick-btn').forEach((b) => { b.disabled = !on; });
  const hint = document.getElementById('waComposeHint');
  if (hint) {
    hint.textContent = on
      ? 'Enter envia texto · com 📎 Mídia, o texto vira legenda no WhatsApp · JPEG/PNG/WebP até 5 MB · PDF até 12 MB · Shift+Enter nova linha · J/K fila'
      : 'Sem conversa selecionada';
  }
}

function waInboxOnMediaInput(el) {
  const f = el?.files && el.files[0];
  if (!f) return;
  const ok = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
  if (!ok.includes(f.type)) {
    toast('Tipo não permitido. Use JPEG, PNG, WebP ou PDF.', 'err');
    el.value = '';
    return;
  }
  const max = f.type === 'application/pdf' ? 12 * 1024 * 1024 : 5 * 1024 * 1024;
  if (f.size > max) {
    toast('Ficheiro demasiado grande para este tipo.', 'err');
    el.value = '';
    return;
  }
  waInboxState.pendingMediaFile = f;
  waInboxUpdateMediaChip();
}

function waInboxClearAttachment() {
  waInboxState.pendingMediaFile = null;
  const el = document.getElementById('waMediaInput');
  if (el) el.value = '';
  waInboxUpdateMediaChip();
}

function waInboxUpdateMediaChip() {
  const row = document.getElementById('waComposeMediaRow');
  const chip = document.getElementById('waMediaChipText');
  const f = waInboxState.pendingMediaFile;
  if (!row || !chip) return;
  if (!f) {
    row.style.display = 'none';
    chip.textContent = '';
    return;
  }
  const kb = (f.size / 1024).toFixed(f.size > 102400 ? 0 : 1);
  chip.textContent = `${f.name} · ${kb} KB`;
  row.style.display = 'flex';
}

function waInboxMessageMediaHtml(m) {
  let blocks = '';
  let payload = null;
  try {
    payload = m.payload_json ? JSON.parse(m.payload_json) : null;
  } catch (e) {
    payload = null;
  }
  const mu = (m.media_url || '').trim();
  if (/^https?:\/\//i.test(mu)) {
    const pathPart = mu.split(/[?#]/)[0] || '';
    if (/\.(jpe?g|png|gif|webp)$/i.test(pathPart)) {
      blocks += `<a href="${esc(mu)}" target="_blank" rel="noopener noreferrer" class="wa-msg-img-wrap"><img class="wa-msg-img" src="${esc(mu)}" alt=""></a>`;
    } else {
      blocks += `<a class="wa-msg-doc-link" href="${esc(mu)}" target="_blank" rel="noopener noreferrer">📎 Abrir ficheiro</a>`;
    }
  }
  if (payload && payload.outbound) {
    const ob = payload.outbound;
    if (ob.kind === 'image') {
      blocks += '<div class="wa-msg-outbound-note">📷 Imagem enviada (pré-visualização indisponível)</div>';
    } else if (ob.kind === 'document') {
      const fn = esc(ob.orig_filename || 'documento.pdf');
      blocks += `<div class="wa-msg-outbound-note">📎 PDF enviado · ${fn}</div>`;
    }
  }
  return blocks;
}

function waInboxRenderThreads() {
  const list = document.getElementById('waThreadList');
  if (!list) return;
  const rows = waInboxState.threads || [];
  const badge = document.getElementById('waBadgeTotal');
  if (badge) badge.textContent = `${rows.length} conversa(s)`;
  const headSub = document.getElementById('waHeadSub');
  if (headSub) {
    const un = rows.reduce((acc, r) => acc + (parseInt(r.nao_lidas || 0, 10) || 0), 0);
    headSub.textContent = `${rows.length} conversa(s) · ${un} não lida(s)`;
  }
  if (!rows.length) {
    list.innerHTML = '<div class="empty-state"><div class="empty-icon">📭</div><div class="empty-text">Sem conversas</div><div class="empty-sub">Aguardando mensagens no webhook da Z-API.</div></div>';
    return;
  }

  list.innerHTML = rows.map((r) => {
    const id = parseInt(r.id || 0, 10);
    const unread = parseInt(r.nao_lidas || 0, 10) || 0;
    const active = id === waInboxState.selectedId ? ' active' : '';
    const phone = r.telefone_e164 || '—';
    const name = r.nome_exibicao || `Contato ${phone}`;
    const preview = r.ultima_msg_preview || '';
    const status = r.status || 'nova';
    const ctxBits = [];
    if (r.condominio_nome) ctxBits.push(esc(String(r.condominio_nome)));
    if (r.sistema_codigo) ctxBits.push('Sistema #' + esc(String(r.sistema_codigo)));
    const ctxHtml = ctxBits.length ? `<div class="wa-thread-ctx">${ctxBits.join(' · ')}</div>` : '';
    return `<div class="wa-thread-item${active}" onclick="waInboxSelect(${id})">
      <div class="wa-thread-top">
        <div class="wa-thread-name">${esc(name)}</div>
        <div class="wa-thread-time">${waInboxFmtDate(r.ultima_msg_em)}</div>
      </div>
      <div class="wa-thread-meta">
        <span class="wa-pill ${esc(status)}">${esc(waInboxStatusLabel(status))}</span>
        ${r.cliente_id ? `<span class="wa-pill wa-cli-pill" title="${esc(r.cliente_nome || 'Cliente vinculado')}">Cliente</span>` : ''}
        <span class="wa-thread-phone">${esc(phone)}</span>
        ${unread > 0 ? `<span class="wa-unread">${unread}</span>` : ''}
      </div>
      ${ctxHtml}
      <div class="wa-thread-preview">${esc(preview)}</div>
    </div>`;
  }).join('');
}

function waInboxSelectedIndex() {
  if (!waInboxState.selectedId) return -1;
  return waInboxState.threads.findIndex(t => parseInt(t.id || 0, 10) === waInboxState.selectedId);
}

function waInboxSelectRelative(delta) {
  if (!waInboxState.threads.length) return;
  const idx = waInboxSelectedIndex();
  const start = idx >= 0 ? idx : 0;
  let next = start + delta;
  if (next < 0) next = 0;
  if (next >= waInboxState.threads.length) next = waInboxState.threads.length - 1;
  const id = parseInt(waInboxState.threads[next]?.id || 0, 10);
  if (id > 0) waInboxSelect(id);
}

async function waInboxRefresh() {
  const list = document.getElementById('waThreadList');
  if (!list) return;
  waInboxState.loading = true;
  const q = document.getElementById('waFilterQ')?.value?.trim() || '';
  const status = document.getElementById('waFilterStatus')?.value || '';
  const owner = document.getElementById('waFilterOwner')?.value || '';
  const unreadOnly = document.getElementById('waFilterUnread')?.checked ? 1 : 0;
  const d = await api(
    `wa_inbox_threads&limit=120`
    + `${status ? `&status=${encodeURIComponent(status)}` : ''}`
    + `${owner ? `&owner_cliente_id=${encodeURIComponent(owner)}` : ''}`
    + `${unreadOnly ? '&only_unread=1' : ''}`
    + `${q ? `&q=${encodeURIComponent(q)}` : ''}`
  );
  waInboxState.loading = false;
  if (!d || d.error) {
    waInboxRefreshInfo(false);
    list.innerHTML = `<div class="empty" style="padding:1rem">${esc(d?.error || 'Erro ao carregar inbox')}</div>`;
    return;
  }
  waInboxState.lastRefreshAt = new Date();
  waInboxRefreshInfo(true);
  waInboxState.threads = d.threads || [];
  waInboxRenderThreads();
  waInboxRefreshStats();
  if (waInboxState.selectedId) {
    const exists = waInboxState.threads.some(t => parseInt(t.id || 0, 10) === waInboxState.selectedId);
    if (exists) {
      waInboxState.selectedThread = waInboxState.threads.find(t => parseInt(t.id || 0, 10) === waInboxState.selectedId) || null;
      waInboxBindSelectedMeta();
    } else {
      waInboxState.selectedId = 0;
      waInboxState.selectedThread = null;
      waInboxResetThreadPane();
    }
  } else if (waInboxState.threads.length) {
    waInboxSelect(parseInt(waInboxState.threads[0].id || 0, 10));
  }
}

function waInboxDebouncedRefresh() {
  clearTimeout(waInboxState.debounceTimer);
  waInboxState.debounceTimer = setTimeout(() => waInboxRefresh(), 260);
}

function waInboxBindSelectedMeta() {
  const t = waInboxState.selectedThread;
  const nameEl = document.getElementById('waContactName');
  const metaEl = document.getElementById('waContactMeta');
  const stSel = document.getElementById('waConversationStatus');
  const assunto = document.getElementById('waConversationAssunto');
  const ownerSel = document.getElementById('waConversationOwner');
  if (!t) return;
  if (nameEl) nameEl.textContent = t.nome_exibicao || `Contato ${t.telefone_e164 || ''}`;
  if (metaEl) metaEl.textContent = `${t.telefone_e164 || '—'} · Última mensagem: ${waInboxFmtDate(t.ultima_msg_em)}`;
  if (ownerSel) {
    waInboxPopulateOwners();
    ownerSel.value = t.owner_cliente_id ? String(t.owner_cliente_id) : '';
    ownerSel.disabled = false;
  }
  if (stSel) { stSel.disabled = false; stSel.value = t.status || 'nova'; }
  if (assunto) { assunto.disabled = false; assunto.value = t.assunto || ''; }
  waInboxSetComposeEnabled(true);
}

function waInboxResetThreadPane() {
  const msg = document.getElementById('waMessages');
  if (msg) {
    msg.innerHTML = '<div class="wa-placeholder"><div class="wa-ph-icon">💬</div><div class="wa-ph-title">Selecione uma conversa</div><div class="wa-ph-sub">As mensagens aparecerão aqui em ordem cronológica.</div></div>';
  }
  const nameEl = document.getElementById('waContactName');
  const metaEl = document.getElementById('waContactMeta');
  const stSel = document.getElementById('waConversationStatus');
  const assunto = document.getElementById('waConversationAssunto');
  const ownerSel = document.getElementById('waConversationOwner');
  if (nameEl) nameEl.textContent = 'Selecione uma conversa';
  if (metaEl) metaEl.textContent = '—';
  if (ownerSel) { ownerSel.disabled = true; ownerSel.value = ''; }
  if (stSel) { stSel.disabled = true; stSel.value = 'nova'; }
  if (assunto) { assunto.disabled = true; assunto.value = ''; }
  waInboxSetComposeEnabled(false);
  waInboxClearAttachment();
  waInboxClearClientePanel();
}

function waInboxClearClientePanel() {
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  const badge = document.getElementById('waClientBadge');
  if (ph) { ph.style.display = ''; ph.textContent = 'Selecione uma conversa para consultar ou cadastrar o contacto como cliente.'; }
  if (wrap) wrap.style.display = 'none';
  if (badge) { badge.textContent = '—'; badge.classList.remove('ok'); }
  ['wc_id','wc_nome','wc_email','wc_senha','wc_tel','wc_whatsapp','wc_cep','wc_logradouro','wc_numero','wc_complemento','wc_bairro','wc_cidade','wc_estado'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) { el.value = ''; el.disabled = true; }
  });
  const linkSel = document.getElementById('waClienteLinkSelect');
  const linkBtn = document.getElementById('waClienteLinkBtn');
  const saveBtn = document.getElementById('waClienteSaveBtn');
  const unlinkBtn = document.getElementById('waClienteUnlinkBtn');
  const cepBtn = document.getElementById('waCepBtn');
  if (linkSel) { linkSel.disabled = true; linkSel.value = ''; }
  if (linkBtn) linkBtn.disabled = true;
  if (saveBtn) saveBtn.disabled = true;
  if (unlinkBtn) unlinkBtn.disabled = true;
  if (cepBtn) cepBtn.disabled = true;
  const sr = document.getElementById('wc_senha_req');
  if (sr) sr.style.display = '';
  waInboxState.waSistemasAll = [];
  waInboxState.vinculoCtxDisponivel = false;
  const ctxRow = document.getElementById('waClientCtxRow');
  if (ctxRow) ctxRow.style.display = 'none';
  const vpcC = document.getElementById('waVpcCondominio');
  const vpcS = document.getElementById('waVpcSistema');
  if (vpcC) { vpcC.innerHTML = '<option value="">— Nenhum —</option>'; vpcC.disabled = true; vpcC.value = ''; }
  if (vpcS) { vpcS.innerHTML = '<option value="">— Nenhum —</option>'; vpcS.disabled = true; vpcS.value = ''; }
  const vpcSv = document.getElementById('waVpcSaveBtn');
  const vpcCl = document.getElementById('waVpcClearBtn');
  if (vpcSv) vpcSv.disabled = true;
  if (vpcCl) vpcCl.disabled = true;
}

function waInboxVpcOnCondominioChange(preferSistema) {
  const sisSel = document.getElementById('waVpcSistema');
  const condoSel = document.getElementById('waVpcCondominio');
  if (!sisSel) return;
  const condoId = parseInt(condoSel?.value || '0', 10);
  const prev = preferSistema != null && preferSistema !== ''
    ? String(preferSistema)
    : (sisSel.value || '');
  const all = waInboxState.waSistemasAll || [];
  const list = condoId > 0 ? all.filter(s => parseInt(String(s.condominio_id || 0), 10) === condoId) : all;
  sisSel.innerHTML = '<option value="">— Nenhum —</option>'
    + list.map(s => `<option value="${s.sistema_codigo}">${esc(s.label || ('#' + s.sistema_codigo))}</option>`).join('');
  const pick = prev && list.some(s => String(s.sistema_codigo) === prev) ? prev : '';
  sisSel.value = pick;
}

function waInboxFillVpcPanel(d) {
  const row = document.getElementById('waClientCtxRow');
  const condoSel = document.getElementById('waVpcCondominio');
  const sisSel = document.getElementById('waVpcSistema');
  const saveBtn = document.getElementById('waVpcSaveBtn');
  const clearBtn = document.getElementById('waVpcClearBtn');
  const hint = document.getElementById('waVpcHint');
  const hasCliente = !!(d?.cliente && d.cliente.id);
  waInboxState.waSistemasAll = Array.isArray(d?.sistemas) ? d.sistemas : [];
  waInboxState.vinculoCtxDisponivel = !!d?.vinculo_ctx_disponivel;
  if (!row || !condoSel || !sisSel) return;
  if (!hasCliente) {
    row.style.display = 'none';
    return;
  }
  row.style.display = '';
  const condos = d.condominios || [];
  const curC = d.conversa && d.conversa.condominio_id != null ? String(d.conversa.condominio_id) : '';
  condoSel.innerHTML = '<option value="">— Nenhum —</option>'
    + condos.map(c => `<option value="${c.id}">${esc(c.nome || '')}</option>`).join('');
  condoSel.value = condos.some(x => String(x.id) === curC) ? curC : '';
  condoSel.disabled = false;
  const curS = d.contato && d.contato.sistema_codigo != null ? String(d.contato.sistema_codigo) : '';
  waInboxVpcOnCondominioChange(curS || undefined);
  sisSel.disabled = false;
  const ok = waInboxState.vinculoCtxDisponivel;
  if (saveBtn) saveBtn.disabled = !ok;
  if (clearBtn) clearBtn.disabled = !ok;
  if (hint) {
    hint.textContent = ok
      ? 'Os sistemas listados respeitam o condomínio escolhido.'
      : 'Execute no MySQL: deploy/sql/wa-inbox-conversa-vinculo.sql para gravar condomínio na conversa.';
  }
}

async function waInboxSaveVinculo() {
  const convId = waInboxState.selectedId;
  if (!convId || !waInboxState.vinculoCtxDisponivel) return;
  const c = parseInt(document.getElementById('waVpcCondominio')?.value || '0', 10);
  const s = parseInt(document.getElementById('waVpcSistema')?.value || '0', 10);
  const body = { conversation_id: convId };
  body.condominio_id = c > 0 ? c : '';
  body.sistema_codigo = s > 0 ? s : '';
  const r = await post('wa_inbox_conversation_vinculo', body);
  if (!r || r.error) {
    toast(r?.error || 'Erro ao guardar vínculo', 'err');
    return;
  }
  toast('Vínculo atualizado', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxClearVinculo() {
  const convId = waInboxState.selectedId;
  if (!convId || !waInboxState.vinculoCtxDisponivel) return;
  if (!confirm('Remover condomínio e sistema desta conversa?')) return;
  const r = await post('wa_inbox_conversation_vinculo', { conversation_id: convId, condominio_id: '', sistema_codigo: '' });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao limpar', 'err');
    return;
  }
  toast('Vínculo removido', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

function waInboxFillClienteLinkSelect() {
  const sel = document.getElementById('waClienteLinkSelect');
  if (!sel) return;
  const rows = (clientes || []).filter(c => !c.admin).slice().sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || ''), 'pt'));
  const cur = sel.value || '';
  sel.innerHTML = '<option value="">Vincular cliente existente…</option>'
    + rows.map(c => `<option value="${c.id}">${esc(c.nome || '')} · ${esc(c.email || '')}</option>`).join('');
  sel.value = cur;
}

function waInboxApplyClientePanel(d) {
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  const badge = document.getElementById('waClientBadge');
  const contato = d?.contato || {};
  const c = d?.cliente;
  waInboxFillClienteLinkSelect();
  if (ph) ph.style.display = 'none';
  if (wrap) wrap.style.display = '';
  if (badge) {
    if (c && c.id) {
      badge.textContent = 'Vinculado';
      badge.classList.add('ok');
    } else {
      badge.textContent = 'Sem cliente';
      badge.classList.remove('ok');
    }
  }
  const setv = (id, v, dis) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.value = v != null ? String(v) : '';
    el.disabled = !!dis;
  };
  const phone = contato.telefone_e164 || '';
  const nomeHint = contato.nome_exibicao || '';
  if (c && c.id) {
    setv('wc_id', c.id, true);
    setv('wc_nome', c.nome || '', false);
    setv('wc_email', c.email || '', true);
    setv('wc_senha', '', false);
    setv('wc_tel', c.telefone || '', false);
    const wa = (c.telefone_whatsapp != null && String(c.telefone_whatsapp) !== '') ? String(c.telefone_whatsapp) : '';
    setv('wc_whatsapp', wa, false);
    setv('wc_cep', c.cep ? formatCep(String(c.cep)) : '', false);
    setv('wc_logradouro', c.logradouro || '', false);
    setv('wc_numero', c.numero || '', false);
    setv('wc_complemento', c.complemento || '', false);
    setv('wc_bairro', c.bairro || '', false);
    setv('wc_cidade', c.cidade || '', false);
    setv('wc_estado', c.estado || '', false);
    const sr = document.getElementById('wc_senha_req');
    if (sr) sr.style.display = 'none';
  } else {
    setv('wc_id', '', true);
    setv('wc_nome', nomeHint, false);
    setv('wc_email', '', false);
    setv('wc_senha', '', false);
    setv('wc_tel', phone, false);
    setv('wc_whatsapp', phone.replace(/\D/g, '') || '', false);
    setv('wc_cep', '', false);
    setv('wc_logradouro', '', false);
    setv('wc_numero', '', false);
    setv('wc_complemento', '', false);
    setv('wc_bairro', '', false);
    setv('wc_cidade', '', false);
    setv('wc_estado', '', false);
    const sr = document.getElementById('wc_senha_req');
    if (sr) sr.style.display = '';
  }
  const linkSel = document.getElementById('waClienteLinkSelect');
  const linkBtn = document.getElementById('waClienteLinkBtn');
  const saveBtn = document.getElementById('waClienteSaveBtn');
  const unlinkBtn = document.getElementById('waClienteUnlinkBtn');
  const cepBtn = document.getElementById('waCepBtn');
  const hasCliente = !!(c && c.id);
  if (linkSel) linkSel.disabled = hasCliente;
  if (linkBtn) linkBtn.disabled = hasCliente;
  if (saveBtn) saveBtn.disabled = false;
  if (unlinkBtn) unlinkBtn.disabled = !hasCliente;
  if (cepBtn) cepBtn.disabled = false;
  waInboxFillVpcPanel(d);
}

async function waInboxFetchClientePanel(conversationId) {
  const id = parseInt(conversationId || 0, 10);
  if (!id) return;
  waInboxState.clientePanelLoading = true;
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  if (ph && waInboxState.selectedId === id) {
    ph.style.display = '';
    ph.textContent = 'A carregar ficha do cliente…';
  }
  if (wrap) wrap.style.display = 'none';
  const d = await api(`wa_inbox_contato_cliente&conversation_id=${id}`);
  waInboxState.clientePanelLoading = false;
  if (waInboxState.selectedId !== id) return;
  if (!d || d.error) {
    if (ph) {
      ph.style.display = '';
      ph.textContent = d?.error || 'Erro ao carregar dados do cliente';
    }
    return;
  }
  waInboxApplyClientePanel(d);
}

async function waInboxSaveClientePanel() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  const get = i => document.getElementById(i)?.value.trim() || '';
  const cid = parseInt(get('wc_id') || '0', 10);
  const nome = get('wc_nome');
  const email = get('wc_email');
  const senha = get('wc_senha');
  const telefone = get('wc_tel');
  const cep = get('wc_cep').replace(/\D/g, '');
  const logradouro = get('wc_logradouro');
  const numero = get('wc_numero');
  const bairro = get('wc_bairro');
  const cidade = get('wc_cidade');
  const estado = get('wc_estado').toUpperCase();
  const complemento = get('wc_complemento');
  const telefone_whatsapp = get('wc_whatsapp');
  if (!nome || !telefone || !cep || !logradouro || !numero || !bairro || !cidade || !estado) {
    toast('Preencha todos os campos obrigatórios (*)', 'err');
    return;
  }
  if (!(cid > 0)) {
    if (!email) {
      toast('Email é obrigatório para novo cliente', 'err');
      return;
    }
    if (!senha || senha.length < 8) {
      toast('Senha com pelo menos 8 caracteres é obrigatória para novo cliente', 'err');
      return;
    }
  }
  const btn = document.getElementById('waClienteSaveBtn');
  if (btn) { btn.disabled = true; btn.textContent = 'A guardar…'; }
  try {
    if (cid > 0) {
      const body = {
        id: cid,
        nome,
        telefone,
        cep,
        logradouro,
        numero,
        complemento,
        bairro,
        cidade,
        estado,
        telefone_whatsapp,
      };
      if (senha) body.senha = senha;
      const r = await post('admin_editar_cliente', body);
      if (!r || r.error) {
        toast(r?.error || 'Erro ao atualizar cliente', 'err');
        return;
      }
      toast('Cliente atualizado', 'ok');
      await loadClientes();
      await waInboxFetchClientePanel(convId);
      await waInboxRefresh();
      return;
    }
    const r = await post('wa_inbox_contato_criar_cliente', {
      conversation_id: convId,
      nome,
      email,
      senha,
      telefone,
      cep,
      logradouro,
      numero,
      complemento,
      bairro,
      cidade,
      estado,
      telefone_whatsapp,
    });
    if (!r || r.error) {
      toast(r?.error || 'Erro ao criar cliente', 'err');
      return;
    }
    toast(r.message ? r.message.replace(/^Cliente criado\./, 'Cliente criado e vinculado ao contacto.') : 'Cliente criado e vinculado ao contacto', 'ok');
    await loadClientes();
    await waInboxFetchClientePanel(convId);
    await waInboxRefresh();
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Guardar cliente'; }
  }
}

async function waInboxLinkCliente() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  const sel = document.getElementById('waClienteLinkSelect');
  const clienteId = parseInt(sel?.value || '0', 10);
  if (!clienteId) {
    toast('Escolha um cliente na lista', 'err');
    return;
  }
  const r = await post('wa_inbox_contato_link', { conversation_id: convId, cliente_id: clienteId });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao vincular', 'err');
    return;
  }
  toast('Contacto vinculado ao cliente', 'ok');
  await loadClientes();
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxUnlinkCliente() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  if (!confirm('Desvincular este contacto WhatsApp do cliente na base de dados?')) return;
  const r = await post('wa_inbox_contato_unlink', { conversation_id: convId });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao desvincular', 'err');
    return;
  }
  toast('Vínculo removido', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxBuscarCep() {
  const raw = document.getElementById('wc_cep')?.value || '';
  const cep = raw.replace(/\D/g, '');
  if (cep.length !== 8) {
    toast('CEP com 8 dígitos', 'err');
    return;
  }
  const d = await api(`buscar_cep&cep=${cep}`);
  if (d.error) {
    toast(d.error, 'err');
    return;
  }
  const lg = document.getElementById('wc_logradouro');
  const br = document.getElementById('wc_bairro');
  const cd = document.getElementById('wc_cidade');
  const uf = document.getElementById('wc_estado');
  if (lg) lg.value = d.logradouro || '';
  if (br) br.value = d.bairro || '';
  if (cd) cd.value = d.localidade || '';
  if (uf) uf.value = d.uf || '';
  document.getElementById('wc_numero')?.focus();
}

async function waInboxSelect(conversationId) {
  const id = parseInt(conversationId || 0, 10);
  if (!id) return;
  const prevId = waInboxState.selectedId;
  waInboxState.selectedId = id;
  if (prevId !== id) waInboxClearAttachment();
  waInboxState.selectedThread = waInboxState.threads.find(t => parseInt(t.id || 0, 10) === id) || null;
  waInboxRenderThreads();
  waInboxBindSelectedMeta();
  waInboxFetchClientePanel(id);

  const box = document.getElementById('waMessages');
  if (box) box.innerHTML = '<div class="empty" style="padding:1rem"><span class="spinner"></span></div>';
  const d = await api(`wa_inbox_messages&conversation_id=${id}&limit=200`);
  if (!d || d.error) {
    if (box) box.innerHTML = `<div class="empty" style="padding:1rem">${esc(d?.error || 'Erro ao carregar mensagens')}</div>`;
    return;
  }
  const rows = d.messages || [];
  if (!rows.length) {
    if (box) box.innerHTML = '<div class="wa-placeholder"><div class="wa-ph-title">Sem mensagens nesta conversa</div></div>';
    return;
  }
  if (box) {
    box.innerHTML = rows.map((m) => {
      const dir = m.direcao === 'out' ? 'out' : 'in';
      const status = m.status ? `<span>${esc(m.status)}</span>` : '';
      const err = m.erro ? `<span class="wa-msg-failed">${esc(m.erro)}</span>` : '';
      const text = waInboxEscapeText(m.corpo || '');
      const mediaBlock = waInboxMessageMediaHtml(m);
      const author = dir === 'out' && m.autor_nome
        ? `<div class="wa-msg-author">${esc(m.autor_nome)}</div>`
        : '';
      const autoTag = dir === 'out' && m.origem === 'auto' ? '<span class="wa-msg-auto">regra</span> ' : '';
      return `<div class="wa-msg ${dir}">
        ${author}
        ${mediaBlock}
        <div class="wa-msg-text">${text}</div>
        <div class="wa-msg-meta">
          ${autoTag}<span>${waInboxFmtDate(m.criada_em || m.enviada_em)}</span>
          ${status}
          ${err}
        </div>
      </div>`;
    }).join('');
    box.scrollTop = box.scrollHeight;
  }
  const ta = document.getElementById('waComposeText');
  if (ta) ta.focus();
}

async function waInboxSend() {
  const id = waInboxState.selectedId;
  if (!id) return;
  const ta = document.getElementById('waComposeText');
  const btn = document.getElementById('waSendBtn');
  const text = ta?.value?.trim() || '';
  const file = waInboxState.pendingMediaFile;
  if (!file && !text) return;
  if (btn) { btn.disabled = true; btn.textContent = 'Enviando…'; }
  try {
    if (file) {
      const fd = new FormData();
      fd.append('conversation_id', String(id));
      fd.append('caption', text);
      fd.append('file', file, file.name);
      const r = await fetch('api/?action=wa_inbox_send_media', {
        method: 'POST',
        credentials: 'include',
        cache: 'no-store',
        headers: { 'X-CSRF-Token': _csrfToken },
        body: fd,
      });
      let j = {};
      try {
        j = await r.json();
      } catch (e) {
        j = {};
      }
      if (!r.ok || j.error || j.ok === false) {
        toast(j.error || 'Falha ao enviar mídia', 'err');
        return;
      }
      waInboxClearAttachment();
      if (ta) ta.value = '';
      toast('Mídia enviada', 'ok');
    } else {
      const d = await post('wa_inbox_send', { conversation_id: id, message: text });
      if (!d || d.error || d.ok === false) {
        toast(d?.error || 'Falha ao enviar mensagem', 'err');
        return;
      }
      if (ta) ta.value = '';
    }
    await waInboxSelect(id);
    await waInboxRefresh();
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Enviar'; }
  }
}

async function waInboxUpdateConversation() {
  const id = waInboxState.selectedId;
  if (!id) return;
  const status = document.getElementById('waConversationStatus')?.value || '';
  const assunto = document.getElementById('waConversationAssunto')?.value || '';
  const ownerRaw = document.getElementById('waConversationOwner')?.value || '';
  const owner = ownerRaw !== '' ? parseInt(ownerRaw, 10) : 0;
  const d = await post('wa_inbox_conversation_update', { conversation_id: id, status, assunto, owner_cliente_id: owner });
  if (!d || d.error) {
    toast(d?.error || 'Falha ao atualizar conversa', 'err');
    return;
  }
  await waInboxRefresh();
}

function waInboxPopulateOwners() {
  const rows = (clientes || []).filter(c => !!c.admin && !!c.ativo);
  const fill = (selId, defaultLabel, keepCurrent = true) => {
    const sel = document.getElementById(selId);
    if (!sel) return;
    const cur = keepCurrent ? (sel.value || '') : '';
    sel.innerHTML = `<option value="">${defaultLabel}</option>` + rows.map(r => `<option value="${r.id}">${esc(r.nome || ('Admin #' + r.id))}</option>`).join('');
    if (keepCurrent) sel.value = cur;
  };
  fill('waConversationOwner', 'Sem responsável');
  fill('waFilterOwner', 'Todos responsáveis');
}

async function waInboxRefreshStats() {
  const d = await api('wa_inbox_stats');
  if (!d || d.error) return;
  const s = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  s('waKpiAbertas', d.abertas ?? 0);
  s('waKpiNaoLidas', d.nao_lidas ?? 0);
  s('waKpiAguardando', d.aguardando_cliente ?? 0);
  s('waKpiSla', d.avg_first_response_h != null ? Number(d.avg_first_response_h).toFixed(2) : '—');
}

function waInboxQuickApply(text) {
  const ta = document.getElementById('waComposeText');
  if (!ta || ta.disabled) return;
  const t = (text || '').trim();
  if (!t) return;
  if (ta.value.trim() === '') ta.value = t;
  else ta.value = `${ta.value.trim()}\n${t}`;
  ta.focus();
}

function waInboxTrySendFromShortcut() {
  const tab = document.getElementById('tab-whatsapp');
  if (!tab || !tab.classList.contains('active')) return false;
  if (!waInboxState.selectedId) return false;
  waInboxSend();
  return true;
}

function waInboxGlobalKeydown(ev) {
  const tab = document.getElementById('tab-whatsapp');
  if (!tab || !tab.classList.contains('active')) return;
  const target = ev.target;
  const tag = target?.tagName?.toLowerCase?.() || '';
  const isInput = tag === 'input' || tag === 'textarea' || tag === 'select';

  // Ctrl/Cmd+Enter: enviar mesmo fora do textarea
  if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
    ev.preventDefault();
    waInboxTrySendFromShortcut();
    return;
  }

  // Alt+R: refresh manual rápido
  if (ev.altKey && (ev.key === 'r' || ev.key === 'R')) {
    ev.preventDefault();
    waInboxRefresh();
    return;
  }

  // J/K: navegação de fila (somente fora de campos)
  if (!isInput && !ev.ctrlKey && !ev.metaKey && !ev.altKey) {
    if (ev.key === 'j' || ev.key === 'J') {
      ev.preventDefault();
      waInboxSelectRelative(1);
      return;
    }
    if (ev.key === 'k' || ev.key === 'K') {
      ev.preventDefault();
      waInboxSelectRelative(-1);
      return;
    }
  }
}

function waInboxRefreshBadge() {
  api('wa_inbox_threads&limit=80').then((d) => {
    if (!d || d.error) return;
    const rows = d.threads || [];
    const unread = rows.reduce((acc, r) => acc + (parseInt(r.nao_lidas || 0, 10) || 0), 0);
    const badge = document.getElementById('sbBadgeWhatsapp');
    if (badge) {
      badge.style.display = unread > 0 ? '' : 'none';
      badge.textContent = unread > 99 ? '99+' : String(unread);
    }
  }).catch(() => {});
}

function waInboxRulesSnippetHtml() {
  return `<div class="wa-sn-block">
    <div class="wa-sn-fields">
      <input type="text" class="wa-sn-k" maxlength="32" placeholder="chave">
      <input type="text" class="wa-sn-l" maxlength="80" placeholder="rótulo no menu">
    </div>
    <textarea class="wa-sn-t" rows="2" maxlength="2000" placeholder="Texto ao aplicar"></textarea>
  </div>`;
}

function waInboxRulesAddSnippetRow(data) {
  const mount = document.getElementById('waRulesSnippetsMount');
  if (!mount) return;
  const wrap = document.createElement('div');
  wrap.innerHTML = waInboxRulesSnippetHtml().trim();
  const block = wrap.firstElementChild;
  mount.appendChild(block);
  if (data) {
    block.querySelector('.wa-sn-k').value = data.key || '';
    block.querySelector('.wa-sn-l').value = data.label || '';
    block.querySelector('.wa-sn-t').value = data.text || '';
  }
}

function waInboxRulesClearSnippetRows() {
  const mount = document.getElementById('waRulesSnippetsMount');
  if (mount) mount.innerHTML = '';
}

function waInboxGatherSnippets() {
  const out = [];
  document.querySelectorAll('#waRulesSnippetsMount .wa-sn-block').forEach((w) => {
    const k = (w.querySelector('.wa-sn-k')?.value || '').trim().toLowerCase().replace(/[^a-z0-9_]/g, '');
    const label = (w.querySelector('.wa-sn-l')?.value || '').trim();
    const text = (w.querySelector('.wa-sn-t')?.value || '').trim();
    if (!k && !text) return;
    if (!k || !text) return;
    out.push({ key: k, label: label || k, text });
  });
  return out;
}

function waInboxRulesApplyBadge() {
  const el = document.getElementById('waRulesHorarioBadge');
  if (!el) return;
  const r = waInboxState.regrasHorarioAberto;
  if (r === null) {
    el.textContent = '—';
    el.classList.remove('wa-rules-badge--open', 'wa-rules-badge--closed');
    return;
  }
  el.textContent = r ? 'Aberto' : 'Fechado';
  el.classList.toggle('wa-rules-badge--open', r);
  el.classList.toggle('wa-rules-badge--closed', !r);
}

async function waInboxLoadRegras() {
  const d = await api('wa_inbox_regras_get');
  if (!d || d.error) return;
  const rg = d.regras || {};
  waInboxState.regrasSnippets = Array.isArray(rg.snippets) ? rg.snippets : [];
  waInboxState.regrasHorarioAberto = typeof d.horario_aberto_agora === 'boolean' ? d.horario_aberto_agora : null;
  waInboxRulesApplyBadge();
  const tzSel = document.getElementById('waRulesTz');
  if (tzSel) {
    const tzs = d.timezones || ['America/Sao_Paulo'];
    tzSel.innerHTML = tzs.map((z) => `<option value="${esc(z)}">${esc(z)}</option>`).join('');
    tzSel.value = rg.timezone || tzs[0];
  }
  const hEn = document.getElementById('waRulesHorarioEnabled');
  if (hEn) hEn.checked = !!rg.horario_enabled;
  const wk = document.getElementById('waRulesWeekdaysOnly');
  if (wk) wk.checked = rg.weekdays_only !== false;
  const ini = document.getElementById('waRulesIni');
  const fim = document.getElementById('waRulesFim');
  if (ini) ini.value = (rg.hora_inicio || '09:00').length === 5 ? rg.hora_inicio : '09:00';
  if (fim) fim.value = (rg.hora_fim || '18:00').length === 5 ? rg.hora_fim : '18:00';
  const out = document.getElementById('waRulesOutside');
  if (out) out.value = rg.outside_message || '';
  const cd = document.getElementById('waRulesCooldown');
  if (cd) cd.value = String(rg.outside_cooldown_min != null ? rg.outside_cooldown_min : 360);
  const we = document.getElementById('waRulesWelcomeEnabled');
  if (we) we.checked = !!rg.welcome_enabled;
  const wt = document.getElementById('waRulesWelcome');
  if (wt) wt.value = rg.welcome_message || '';
  waInboxRulesClearSnippetRows();
  const sn = waInboxState.regrasSnippets;
  if (sn.length) {
    sn.forEach((s) => waInboxRulesAddSnippetRow(s));
  } else {
    waInboxRulesAddSnippetRow(null);
  }
}

async function waInboxRulesSave() {
  const btn = document.getElementById('waRulesSaveBtn');
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'A guardar…';
  }
  try {
    const ini = (document.getElementById('waRulesIni')?.value || '09:00').slice(0, 5);
    const fim = (document.getElementById('waRulesFim')?.value || '18:00').slice(0, 5);
    const regras = {
      horario_enabled: !!document.getElementById('waRulesHorarioEnabled')?.checked,
      weekdays_only: !!document.getElementById('waRulesWeekdaysOnly')?.checked,
      timezone: document.getElementById('waRulesTz')?.value || 'America/Sao_Paulo',
      hora_inicio: ini,
      hora_fim: fim,
      outside_message: document.getElementById('waRulesOutside')?.value || '',
      outside_cooldown_min: parseInt(document.getElementById('waRulesCooldown')?.value || '360', 10),
      welcome_enabled: !!document.getElementById('waRulesWelcomeEnabled')?.checked,
      welcome_message: document.getElementById('waRulesWelcome')?.value || '',
      snippets: waInboxGatherSnippets(),
    };
    const r = await post('wa_inbox_regras_save', { regras });
    if (!r || r.error) {
      toast(r?.error || 'Erro ao guardar regras', 'err');
      return;
    }
    toast('Regras guardadas', 'ok');
    waInboxState.regrasSnippets = r.regras?.snippets || [];
    waInboxState.regrasHorarioAberto = typeof r.horario_aberto_agora === 'boolean' ? r.horario_aberto_agora : null;
    waInboxRulesApplyBadge();
    waInboxRebuildQuickSelect();
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Guardar regras';
    }
  }
}

async function waInboxEnsureLoaded() {
  if (waInboxState.loaded) return;
  waInboxState.loaded = true;
  if (!Array.isArray(clientes) || !clientes.length) {
    try {
      await loadClientes();
    } catch (e) {}
  }
  waInboxPopulateOwners();
  waInboxFillClienteLinkSelect();
  await waInboxLoadRegras();
  waInboxRebuildQuickSelect();
  waInboxRefreshInfo(false);
  waInboxRefresh();
  if (waInboxState.refreshTimer) clearInterval(waInboxState.refreshTimer);
  waInboxState.refreshTimer = setInterval(() => {
    const tab = document.getElementById('tab-whatsapp');
    if (tab && tab.classList.contains('active')) waInboxRefresh();
    else waInboxRefreshInfo(false);
  }, 15000);
  setInterval(() => {
    const tab = document.getElementById('tab-whatsapp');
    if (tab && tab.classList.contains('active')) waInboxRefreshInfo(true);
  }, 1000);
  const ta = document.getElementById('waComposeText');
  if (ta) {
    ta.addEventListener('keydown', (ev) => {
      if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
        ev.preventDefault();
        waInboxSend();
        return;
      }
      if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        waInboxSend();
      }
    });
  }
  if (!window.__waInboxKeybindAttached) {
    window.addEventListener('keydown', waInboxGlobalKeydown);
    window.__waInboxKeybindAttached = true;
  }
  const wcCep = document.getElementById('wc_cep');
  if (wcCep && !wcCep.dataset.waFmtBound) {
    wcCep.dataset.waFmtBound = '1';
    wcCep.addEventListener('input', function () {
      this.value = formatCep(this.value);
      if (this.value.replace(/\D/g, '').length === 8) waInboxBuscarCep();
    });
  }
  const waVpcC = document.getElementById('waVpcCondominio');
  if (waVpcC && !waVpcC.dataset.waBound) {
    waVpcC.dataset.waBound = '1';
    waVpcC.addEventListener('change', () => waInboxVpcOnCondominioChange());
  }
  const waDet = document.getElementById('waRulesDetails');
  if (waDet && !waDet.dataset.waBound) {
    waDet.dataset.waBound = '1';
    if (localStorage.getItem('wa_rules_details_open') === '1') {
      waDet.open = true;
    }
    waDet.addEventListener('toggle', () => {
      localStorage.setItem('wa_rules_details_open', waDet.open ? '1' : '0');
    });
  }
}
