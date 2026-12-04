/**
 * Piloto AdminLTE 4 — Planos, Perfis, Auditoria, Segurança (nativo LTE).
 */
'use strict';

// ── PLANOS ───────────────────────────────────────────────────────────────────
let planosData = [];
let planosCatalogo = [];

async function loadPlanos() {
  const el = document.getElementById('planosGrid');
  if (!el) return;
  el.innerHTML = '<div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div>';
  const d = await api('admin_planos_listar');
  planosData = d.planos || [];
  planosCatalogo = d.catalogo || [];
  renderPlanosGrid(planosData);
  renderPlanosCatalogo(planosCatalogo);
}

function renderPlanosGrid(planos) {
  const el = document.getElementById('planosGrid');
  if (!el) return;
  if (!planos.length) {
    el.innerHTML = '<div class="empty lte-sis-empty">Nenhum plano cadastrado</div>';
    return;
  }
  el.innerHTML = planos.map((p) => {
    const cor = p.cor || '#00b4ff';
    const features = p.features || [];
    const nomeEsc = esc(p.nome).replace(/'/g, "\\'");
    return `<div class="lte-sis-card" style="--sis-accent:${cor}">
      <div class="lte-sis-card__hdr">
        <div class="lte-sis-card__title">
          <span class="lte-sis-card__dot"></span>
          <span>${esc(p.nome)}</span>
          ${p.editavel ? '' : '<span class="badge text-bg-info ms-1" style="font-size:.58rem">sistema</span>'}
        </div>
        <div class="lte-sis-card__actions">
          <button type="button" class="btn btn-sm btn-outline-secondary" title="Editar" onclick="openPlano(${p.id})"><i class="bi bi-pencil"></i></button>
          ${p.editavel && !p.em_uso ? `<button type="button" class="btn btn-sm btn-outline-danger" title="Excluir" onclick="excluirPlano(${p.id},'${nomeEsc}')"><i class="bi bi-trash"></i></button>` : ''}
        </div>
      </div>
      ${p.descricao ? `<div class="lte-sis-card__desc">${esc(p.descricao)}</div>` : ''}
      <div class="lte-sis-tags">
        ${features.map((f) => {
          const cat = planosCatalogo.find((c) => c.slug === f);
          return `<span class="lte-sis-tag">${esc(cat?.label || f)}</span>`;
        }).join('')}
      </div>
      ${p.em_uso ? `<div class="lte-sis-card__foot">Em uso por ${p.em_uso} condomínio(s)</div>` : ''}
    </div>`;
  }).join('');
}

function renderPlanosCatalogo(catalogo) {
  const el = document.getElementById('planosCatalogo');
  if (!el) return;
  const categorias = [...new Set(catalogo.map((c) => c.categoria))];
  el.innerHTML = categorias.map((cat) => {
    const items = catalogo.filter((c) => c.categoria === cat);
    return `<div class="lte-sis-cat-group">
      <span class="lte-sis-cat-label">${esc(cat)}</span>
      ${items.map((c) => `<span class="lte-sis-cat-item">${esc(c.label)}</span>`).join('')}
    </div>`;
  }).join('');
}

function openPlano(id) {
  document.getElementById('planoId').value = id;
  document.getElementById('planoModalTitulo').textContent = id ? 'Editar Plano' : 'Novo Plano';
  document.getElementById('planoNome').value = '';
  document.getElementById('planoCor').value = '#00b4ff';
  document.getElementById('planoDesc').value = '';
  document.getElementById('planoOrdem').value = 99;

  const plano = planosData.find((p) => p.id === id) || null;
  const isSystem = plano && !plano.editavel;
  document.getElementById('planoNome').disabled = isSystem;
  document.getElementById('planoOrdem').disabled = isSystem;

  if (plano) {
    document.getElementById('planoNome').value = plano.nome;
    document.getElementById('planoCor').value = plano.cor || '#00b4ff';
    document.getElementById('planoDesc').value = plano.descricao || '';
    document.getElementById('planoOrdem').value = plano.ordem;
  }

  const grid = document.getElementById('planoFeaturesGrid');
  const categorias = [...new Set(planosCatalogo.map((c) => c.categoria))];
  grid.innerHTML = categorias.map((cat) => {
    const items = planosCatalogo.filter((c) => c.categoria === cat);
    return `<div class="lte-sis-feat-block">
      <div class="lte-sis-feat-block__title">${esc(cat)}</div>
      <div class="lte-sis-feat-block__items">
        ${items.map((c) => `<label class="lte-sis-feat-check">
          <input type="checkbox" class="form-check-input" value="${c.slug}" ${plano?.features?.includes(c.slug) ? 'checked' : ''}>
          ${esc(c.label)}
        </label>`).join('')}
      </div>
    </div>`;
  }).join('');
  openModal('modalPlano');
}

async function salvarPlano() {
  const id = parseInt(document.getElementById('planoId').value, 10) || 0;
  const nome = document.getElementById('planoNome').value.trim();
  const cor = document.getElementById('planoCor').value;
  const desc = document.getElementById('planoDesc').value.trim();
  const ordem = parseInt(document.getElementById('planoOrdem').value, 10) || 99;
  const features = [...document.querySelectorAll('#planoFeaturesGrid input[type=checkbox]:checked')].map((c) => c.value);
  if (!nome) return toast('Informe o nome do plano', 'err');
  const r = await post('admin_plano_salvar', { id, nome, cor, descricao: desc, ordem, features });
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
  if (!confirm(`Excluir plano "${nome}"?\n\nEsta ação não pode ser desfeita.`)) return;
  const r = await post('admin_plano_excluir', { id });
  if (r.ok) { toast('Plano excluído', 'ok'); planosData = []; loadPlanos(); }
  else toast(r.error || 'Erro', 'err');
}

// ── PERFIS ─────────────────────────────────────────────────────────────────────
let _perfisData = [];
let _catalogoData = [];

const CATEGORIA_CORES = {
  Monitoramento: { bg: 'rgba(0,180,255,.10)', color: '#00b4ff' },
  Configurações: { bg: 'rgba(245,166,35,.10)', color: '#f5a623' },
  Financeiro: { bg: 'rgba(0,217,126,.10)', color: '#00d97e' },
  'Inteligência Artificial': { bg: 'rgba(139,92,246,.10)', color: '#8b5cf6' },
};

async function loadPerfis() {
  const grid = document.getElementById('perfisGrid');
  if (!grid) return;
  grid.innerHTML = '<div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div>';
  const d = await api('admin_perfis_listar');
  if (d.error) { grid.innerHTML = `<div class="empty lte-sis-empty">${esc(d.error)}</div>`; return; }
  _perfisData = d.perfis || [];
  _catalogoData = d.catalogo || [];
  renderPerfisGrid();
  renderCatalogo();
}

function renderPerfisGrid() {
  const grid = document.getElementById('perfisGrid');
  if (!_perfisData.length) {
    grid.innerHTML = '<div class="empty lte-sis-empty">Nenhum perfil encontrado</div>';
    return;
  }
  const byCategoria = {};
  _catalogoData.forEach((c) => { byCategoria[c.acao] = c; });

  grid.innerHTML = _perfisData.map((p) => {
    const acoesCats = {};
    (p.acoes || []).forEach((a) => {
      const cat = byCategoria[a]?.categoria || 'Outros';
      acoesCats[cat] = (acoesCats[cat] || 0) + 1;
    });
    const catTags = Object.entries(acoesCats).map(([cat, n]) => {
      const c = CATEGORIA_CORES[cat] || { bg: 'rgba(255,255,255,.07)', color: 'var(--txt2)' };
      return `<span class="lte-sis-cat-badge" style="background:${c.bg};color:${c.color}">${esc(cat)} (${n})</span>`;
    }).join('');
    const nomeEsc = esc(p.nome).replace(/'/g, "\\'");
    return `<div class="lte-sis-card lte-sis-card--perfil">
      <div class="lte-sis-card__hdr">
        <div class="lte-sis-card__title">
          <span>${esc(p.nome)}</span>
          ${!p.editavel ? '<span class="badge text-bg-info ms-1" style="font-size:.58rem">SISTEMA</span>' : ''}
        </div>
        <div class="lte-sis-card__actions">
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openPerfil(${p.id})"><i class="bi bi-pencil me-1"></i>Editar</button>
          ${p.editavel ? `<button type="button" class="btn btn-sm btn-outline-danger" onclick="excluirPerfil(${p.id},'${nomeEsc}')"><i class="bi bi-trash"></i></button>` : ''}
        </div>
      </div>
      ${p.descricao ? `<div class="lte-sis-card__desc">${esc(p.descricao)}</div>` : ''}
      <div class="lte-sis-tags">${catTags || '<span class="text-secondary small">Sem funcionalidades</span>'}</div>
      <div class="lte-sis-card__foot">${p.acoes.length} funcionalidade(s) habilitada(s)</div>
    </div>`;
  }).join('');
}

function renderCatalogo() {
  const el = document.getElementById('catalogoFuncs');
  if (!el) return;
  el.innerHTML = _catalogoData.map((c) => {
    const cor = CATEGORIA_CORES[c.categoria] || { bg: 'rgba(255,255,255,.07)', color: 'var(--txt2)' };
    return `<span class="lte-sis-cat-item" title="${esc(c.categoria)}" style="background:${cor.bg};color:${cor.color};border-color:${cor.color}33">${esc(c.label)}</span>`;
  }).join('');
}

function openPerfil(id) {
  const p = _perfisData.find((x) => x.id === id) || { id: 0, nome: '', descricao: '', editavel: 1, acoes: [] };
  document.getElementById('perfilId').value = p.id || 0;
  document.getElementById('perfilNome').value = p.nome || '';
  document.getElementById('perfilDesc').value = p.descricao || '';
  document.getElementById('perfilModalTitulo').textContent = p.id ? 'Editar Perfil' : 'Novo Perfil';
  document.getElementById('perfilNome').disabled = !p.editavel && !!p.id;

  const byCategoria = {};
  _catalogoData.forEach((c) => {
    if (!byCategoria[c.categoria]) byCategoria[c.categoria] = [];
    byCategoria[c.categoria].push(c);
  });
  const acoesAtivas = new Set(p.acoes || []);
  let html = '';
  Object.entries(byCategoria).forEach(([cat, itens]) => {
    const cor = CATEGORIA_CORES[cat] || { color: 'var(--txt2)' };
    html += `<div class="lte-sis-feat-block">
      <div class="lte-sis-feat-block__title" style="color:${cor.color}">${esc(cat)}</div>
      <div class="lte-sis-feat-block__items lte-sis-feat-block__items--chips">`;
    itens.forEach((c) => {
      const chk = acoesAtivas.has(c.acao) ? 'checked' : '';
      html += `<label class="lte-sis-feat-check lte-sis-feat-check--chip">
        <input type="checkbox" class="form-check-input" value="${c.acao}" ${chk}>
        ${esc(c.label)}
      </label>`;
    });
    html += '</div></div>';
  });
  document.getElementById('perfilAcoesGrid').innerHTML = html;
  openModal('modalPerfil');
}

async function salvarPerfil() {
  const id = parseInt(document.getElementById('perfilId').value, 10) || 0;
  const nome = document.getElementById('perfilNome').value.trim();
  const desc = document.getElementById('perfilDesc').value.trim();
  if (!nome) { toast('Nome obrigatório', 'err'); return; }
  const acoes = [...document.querySelectorAll('#perfilAcoesGrid input[type=checkbox]:checked')].map((i) => i.value);
  const btn = document.getElementById('btnSalvarPerfil');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
  const r = await post('admin_perfil_salvar', { id, nome, descricao: desc, acoes });
  btn.disabled = false;
  btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Salvar';
  if (r.ok) {
    toast('Perfil salvo!', 'ok');
    closeModal('modalPerfil');
    loadPerfis();
  } else toast(r.error || 'Erro', 'err');
}

async function excluirPerfil(id, nome) {
  if (!confirm(`Excluir perfil "${nome}"?\n\nEsta ação não pode ser desfeita.`)) return;
  const r = await post('admin_perfil_excluir', { id });
  if (r.ok) { toast('Perfil excluído', 'ok'); loadPerfis(); }
  else toast(r.error || 'Erro', 'err');
}

// ── AUDITORIA ─────────────────────────────────────────────────────────────────
let _auditOffset = 0;
const _auditLimit = 50;

async function loadAuditoria(offset = 0) {
  _auditOffset = offset;
  const filtro = document.getElementById('auditFiltro')?.value || '';
  const grid = document.getElementById('auditoriaGrid');
  const nav = document.getElementById('auditoriaNav');
  if (!grid) return;
  grid.innerHTML = '<div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div>';

  const res = await api(`admin_auditoria&limit=${_auditLimit}&offset=${offset}&filtro=${encodeURIComponent(filtro)}`);
  if (!res || res.error) { grid.innerHTML = `<div class="empty lte-sis-empty">${esc(res?.error || 'Erro')}</div>`; return; }

  const { logs = [], total = 0 } = res;
  if (!logs.length) {
    grid.innerHTML = '<div class="empty lte-sis-empty">Nenhum registro encontrado</div>';
    if (nav) nav.innerHTML = '';
    return;
  }

  const acoesMap = {
    criar_cliente: 'Criar cliente', editar_cliente: 'Editar cliente', excluir_cliente: 'Excluir cliente',
    salvar_permissoes: 'Permissões', criar_admin: 'Criar admin',
  };

  grid.innerHTML = `<div class="lte-table-wrap"><table class="table table-sm table-hover mb-0">
    <thead><tr>
      <th>Data</th><th>Admin</th><th>Ação</th><th>Alvo</th><th>IP</th>
    </tr></thead><tbody>
      ${logs.map((l) => `<tr>
        <td class="text-secondary">${l.criado_em?.substring(0, 16) || '—'}</td>
        <td><strong>${esc(l.admin_nome || '—')}</strong></td>
        <td>${esc(acoesMap[l.acao] || l.acao)}</td>
        <td>${l.alvo_nome ? `${esc(l.alvo_nome)}${l.alvo_tipo ? ` <span class="text-secondary small">(${esc(l.alvo_tipo)})</span>` : ''}` : '—'}</td>
        <td class="font-monospace text-info">${esc(l.ip || '—')}</td>
      </tr>`).join('')}
    </tbody></table></div>`;

  if (!nav) return;
  const pages = Math.ceil(total / _auditLimit);
  const cur = Math.floor(offset / _auditLimit) + 1;
  nav.innerHTML = `<span class="text-secondary small">${total} registro${total !== 1 ? 's' : ''}</span>
    ${offset > 0 ? `<button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadAuditoria(${offset - _auditLimit})"><i class="bi bi-chevron-left"></i> Anterior</button>` : ''}
    <span class="small">Pág. ${cur}/${pages || 1}</span>
    ${offset + _auditLimit < total ? `<button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadAuditoria(${offset + _auditLimit})">Próxima <i class="bi bi-chevron-right"></i></button>` : ''}`;
}

// ── SEGURANÇA ─────────────────────────────────────────────────────────────────
async function loadBloqueios() {
  const grid = document.getElementById('bloqueiosGrid');
  if (!grid) return;
  grid.innerHTML = '<div class="empty lte-sis-empty"><span class="spinner-border spinner-border-sm"></span></div>';
  const d = await api('admin_rl_list');
  const badge = document.getElementById('sbBadgeSeguranca');
  if (!d.bloqueios || !d.bloqueios.length) {
    if (badge) badge.style.display = 'none';
    grid.innerHTML = '<div class="empty lte-sis-empty"><i class="bi bi-shield-check text-success me-1"></i> Nenhum IP bloqueado no momento</div>';
    return;
  }
  if (badge) {
    badge.textContent = d.bloqueios.length;
    badge.style.display = '';
  }
  const fmt = (s) => (s ? s.substring(0, 16).replace('T', ' ') : '—');
  grid.innerHTML = `<div class="lte-table-wrap"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>IP</th><th class="text-center">Tentativas</th><th>Desde</th><th>Libera em</th><th class="text-end">Ação</th></tr></thead>
    <tbody>${d.bloqueios.map((b) => `<tr>
      <td class="font-monospace text-info">${esc(b.ip)}</td>
      <td class="text-center"><span class="badge text-bg-danger">${b.tentativas}</span></td>
      <td class="text-secondary">${fmt(b.desde)}</td>
      <td class="text-secondary">${fmt(b.expira_em)}</td>
      <td class="text-end"><button type="button" class="btn btn-sm btn-success" onclick="desbloquearIP('${esc(b.chave)}')">Desbloquear</button></td>
    </tr>`).join('')}
    </tbody></table></div>`;
}

async function desbloquearIP(chave) {
  const r = await post('admin_rl_unblock', { chave });
  if (r.ok) { toast('IP desbloqueado.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro ao desbloquear.', 'err');
}

async function desbloquearTodos() {
  if (!confirm('Desbloquear todos os IPs?')) return;
  const r = await post('admin_rl_unblock_all', {});
  if (r.ok) { toast('Todos os bloqueios removidos.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro.', 'err');
}

  let _auditBound = false;

  function bindAuditFilter() {
    if (_auditBound) return;
    const inp = document.getElementById('auditFiltro');
    if (!inp) return;
    let t;
    inp.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => loadAuditoria(0), 350);
    });
    _auditBound = true;
  }

  function initPlanos() {
    loadPlanos();
  }

  function initPerfis() {
    loadPerfis();
  }

  function initAuditoria() {
    bindAuditFilter();
    loadAuditoria(0);
  }

function initSeguranca() {
  loadBloqueios();
}

window.LteSis = Object.assign(window.LteSis || {}, {
  initPlanos,
  initPerfis,
  initAuditoria,
  initSeguranca,
});
