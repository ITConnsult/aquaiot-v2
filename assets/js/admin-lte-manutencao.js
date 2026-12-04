/**
 * Piloto AdminLTE 4 — aba Manutenção migrada para componentes nativos.
 * Sub-abas: Histórico, Planos, Agenda Monitron, Fornecedores, Leitura Manual, Exportar CSV.
 * Depende dos helpers globais de admin_lte.php: api, post, toast, esc, _csrfToken.
 */
(function () {
  'use strict';

  const TIPO_LABEL = { corretiva: 'Corretiva', preventiva: 'Preventiva', inspecao: 'Inspeção', outro: 'Outro' };
  const TIPO_BADGE = { corretiva: 'text-bg-danger', preventiva: 'text-bg-success', inspecao: 'text-bg-info', outro: 'text-bg-secondary' };
  const FORN_TIPO = { empresa: 'Empresa', tecnico: 'Técnico', autonomo: 'Autônomo' };

  let _carregado = false;
  let _mTab = 'historico';
  let _sistemas = [];
  let _conds = [];
  let _fornecedores = [];
  let _manutTipos = [];
  let _historico = [];
  let _planosCache = [];
  let _manutAtual = []; // agenda Monitron

  const $ = (id) => document.getElementById(id);
  function setText(id, v) { const el = $(id); if (el) el.textContent = v; }
  function setVal(id, v) { const el = $(id); if (el) el.value = v == null ? '' : v; }
  function show(id, on) { const el = $(id); if (el) el.style.display = on ? '' : 'none'; }
  function fmtData(s) { return s ? String(s).slice(0, 10).split('-').reverse().join('/') : '—'; }
  function fmtMoeda(v) {
    if (!v || Number(v) <= 0) return '—';
    return 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function sisLabel(s) {
    const n = s.idtexto || ('Sistema #' + s.codigo);
    return s.local_nome ? n + ' — ' + s.local_nome : n;
  }
  function bsModal(id) {
    const el = $(id);
    if (!el) return null;
    return bootstrap.Modal.getOrCreateInstance(el);
  }

  // ── Init / sistemas ────────────────────────────────────────────────────
  async function carregarSistemas() {
    const d = await api('admin_sistemas_monitron');
    _sistemas = (d.sistemas || []).filter((s) => s.ativo !== false);
    const optTodos = '<option value="">— Todos os sistemas —</option>';
    const optSel = '<option value="">— Selecione —</option>';
    const optsTodos = optTodos + _sistemas.map((s) => `<option value="${s.codigo}">${esc(sisLabel(s))}</option>`).join('');
    const optsSel = optSel + _sistemas.map((s) => `<option value="${s.codigo}">${esc(sisLabel(s))}</option>`).join('');
    if ($('lteManutFiltroSis')) $('lteManutFiltroSis').innerHTML = optsTodos;
    if ($('lteHidroSis')) $('lteHidroSis').innerHTML = optsSel;
    if ($('lteCsvSis')) $('lteCsvSis').innerHTML = optsSel;
    if ($('lteAgendaSis')) {
      $('lteAgendaSis').innerHTML = optSel + _sistemas.map((s) =>
        `<option value="${s.codigo}" data-nome="${esc(s.idtexto || sisLabel(s))}">${esc(sisLabel(s))}</option>`).join('');
    }
    if ($('lteMnSistema')) {
      $('lteMnSistema').innerHTML = optSel + _sistemas.map((s) => `<option value="${s.codigo}">${esc(sisLabel(s))}</option>`).join('');
    }
  }

  async function carregarConds(comTodos, selId) {
    if (!_conds.length) {
      const d = await api('admin_cond_listar');
      _conds = d.condominios || [];
    }
    const sel = $(selId);
    if (!sel) return;
    const op = comTodos ? '<option value="">— Todos os condomínios —</option>' : '<option value="">— Selecione —</option>';
    sel.innerHTML = op + _conds.map((c) => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
  }

  function atualizarKpis(rows) {
    const hoje = new Date(); hoje.setHours(0, 0, 0, 0);
    const lim30 = new Date(hoje); lim30.setDate(lim30.getDate() + 30);
    const prox = rows.filter((m) => {
      if (!m.proxima_prevista) return false;
      const d = new Date(String(m.proxima_prevista).slice(0, 10) + 'T00:00:00');
      return d >= hoje && d <= lim30;
    }).length;
    const prev = rows.filter((m) => m.tipo === 'preventiva').length;
    setText('lteManutKpiTotal', rows.length);
    setText('lteManutKpiPrev', prev);
    setText('lteManutKpiProx', prox);
    setText('lteManutKpiForn', _fornecedores.filter((f) => parseInt(f.ativo)).length);
  }

  // ── Sub-abas ─────────────────────────────────────────────────────────
  const TAB_LABELS = {
    historico: 'Histórico',
    planos: 'Planos',
    agenda: 'Agenda Monitron',
    fornecedores: 'Fornecedores',
    hidro: 'Leitura Manual',
    csv: 'Exportar',
  };
  const TAB_BADGE_ICON = {
    historico: 'bi-journal-text',
    planos: 'bi-calendar-check',
    agenda: 'bi-tools',
    fornecedores: 'bi-building',
    hidro: 'bi-droplet',
    csv: 'bi-download',
  };

  function setMTab(t) {
    _mTab = t;
    ['historico', 'planos', 'agenda', 'fornecedores', 'hidro', 'csv'].forEach((n) => {
      const tabBtn = $('lteMTab-' + n);
      const pane = $('lteMPane-' + n);
      const on = n === t;
      if (tabBtn) {
        tabBtn.classList.toggle('active', on);
        tabBtn.setAttribute('aria-selected', on ? 'true' : 'false');
      }
      if (pane) {
        if (on) {
          pane.classList.remove('active');
          void pane.offsetWidth; // reflow → reanima transição
          pane.classList.add('active');
        } else {
          pane.classList.remove('active');
        }
      }
    });
    const badge = $('lteManutTabBadge');
    if (badge) {
      badge.innerHTML = `<i class="bi ${TAB_BADGE_ICON[t] || 'bi-wrench'} me-1"></i>${esc(TAB_LABELS[t] || t)}`;
    }
    show('lteManutKpiRow', t !== 'csv');
    if (t === 'historico') loadHistorico();
    if (t === 'planos') { loadTipos(); loadContratos(); carregarConds(true, 'ltePlanosFiltroCond'); }
    if (t === 'fornecedores') loadFornecedores();
    if (t === 'hidro') loadHidro();
    if (t === 'csv') initCsvDefaults();
  }

  // ── Histórico de manutenções ─────────────────────────────────────────
  async function loadHistorico() {
    const tbody = $('lteManutTbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr>';
    const codigo = $('lteManutFiltroSis')?.value || '';
    const tipo = $('lteManutFiltroTipo')?.value || '';
    let qs = 'admin_manutencoes_listar';
    if (codigo) qs += '&sistema_codigo=' + codigo;
    const d = await api(qs);
    let rows = d.manutencoes || [];
    if (tipo) rows = rows.filter((m) => m.tipo === tipo);
    _historico = rows;
    atualizarKpis(rows);
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4" style="color:var(--txt3)">Nenhum registro encontrado</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((m) => {
      const tb = TIPO_BADGE[m.tipo] || 'text-bg-secondary';
      return `<tr>
        <td class="small" style="color:var(--txt2)">${esc(m.sistema_nome || '#' + m.sistema_codigo)}</td>
        <td><span class="badge ${tb}">${esc(TIPO_LABEL[m.tipo] || m.tipo)}</span></td>
        <td class="fw-semibold">${esc(m.equipamento)}</td>
        <td>${m.tecnico ? esc(m.tecnico) : '—'}</td>
        <td class="text-end" style="color:var(--cyan)">${fmtMoeda(m.custo)}</td>
        <td class="text-center small">${fmtData(m.data_inicio)}</td>
        <td class="text-center small">${m.proxima_prevista ? `<span class="text-warning">${fmtData(m.proxima_prevista)}</span>` : '—'}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-secondary" data-manut-act="edit" data-manut-id="${m.id}" title="Editar"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger ms-1" data-manut-act="del" data-manut-id="${m.id}" title="Excluir"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
    }).join('');
  }

  function clearFoto() {
    show('lteMnFotoAtual', false);
    if ($('lteMnFotoAtual')) $('lteMnFotoAtual').innerHTML = '';
    if ($('lteMnFotoFile')) $('lteMnFotoFile').value = '';
  }

  function novoRegistro() {
    ['lteMnId', 'lteMnEquipamento', 'lteMnTecnico', 'lteMnCusto', 'lteMnDataFim', 'lteMnProxima'].forEach((id) => setVal(id, ''));
    setVal('lteMnDescricao', '');
    setVal('lteMnDataInicio', new Date().toISOString().slice(0, 10));
    setVal('lteMnTipo', 'corretiva');
    setVal('lteMnFornecedor', '');
    clearFoto();
    const filtro = $('lteManutFiltroSis')?.value;
    if (filtro) setVal('lteMnSistema', filtro);
    setText('lteManutModalTitulo', 'Registrar Manutenção');
    bsModal('lteManutModal').show();
  }

  function editarRegistro(id) {
    const m = _historico.find((x) => Number(x.id) === Number(id));
    if (!m) return;
    setVal('lteMnId', m.id);
    setVal('lteMnSistema', m.sistema_codigo);
    setVal('lteMnTipo', m.tipo);
    setVal('lteMnEquipamento', m.equipamento);
    setVal('lteMnDescricao', m.descricao || '');
    setVal('lteMnTecnico', m.tecnico || '');
    setVal('lteMnFornecedor', m.fornecedor_id || '');
    setVal('lteMnCusto', m.custo || '');
    setVal('lteMnDataInicio', (m.data_inicio || '').slice(0, 10));
    setVal('lteMnDataFim', (m.data_fim || '').slice(0, 10));
    setVal('lteMnProxima', (m.proxima_prevista || '').slice(0, 10));
    clearFoto();
    if (m.foto_path && $('lteMnFotoAtual')) {
      $('lteMnFotoAtual').innerHTML = `<a href="api/?action=admin_manutencao_foto_download&id=${m.id}" target="_blank" class="text-info">Ver foto atual</a> <span class="small" style="color:var(--txt3)">(novo arquivo substitui)</span>`;
      show('lteMnFotoAtual', true);
    }
    setText('lteManutModalTitulo', 'Editar Manutenção');
    bsModal('lteManutModal').show();
  }

  async function salvarRegistro() {
    const get = (id) => $(id)?.value.trim() || '';
    const fotoFile = $('lteMnFotoFile')?.files[0];
    const sistCod = parseInt(get('lteMnSistema'), 10) || 0;
    const equip = get('lteMnEquipamento');
    if (!sistCod || !equip) { toast('Sistema e equipamento são obrigatórios', 'err'); return; }
    const btn = $('lteMnSalvar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    let r;
    const payload = {
      id: parseInt(get('lteMnId'), 10) || 0,
      sistema_codigo: sistCod,
      tipo: get('lteMnTipo'),
      equipamento: equip,
      descricao: get('lteMnDescricao'),
      tecnico: get('lteMnTecnico'),
      fornecedor_id: parseInt(get('lteMnFornecedor'), 10) || 0,
      custo: parseFloat(get('lteMnCusto')) || 0,
      data_inicio: get('lteMnDataInicio'),
      data_fim: get('lteMnDataFim'),
      proxima_prevista: get('lteMnProxima'),
    };
    if (fotoFile) {
      const fd = new FormData();
      Object.entries(payload).forEach(([k, v]) => fd.append(k, v));
      fd.append('foto', fotoFile);
      r = await fetch('api/?action=admin_manutencao_salvar', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'X-CSRF-Token': _csrfToken },
        body: fd,
      }).then((res) => res.json()).catch(() => ({}));
    } else {
      r = await post('admin_manutencao_salvar', payload);
    }
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Salvar'; }
    if (r.error) { toast(r.error, 'err'); return; }
    toast('Manutenção salva!', 'ok');
    bsModal('lteManutModal').hide();
    loadHistorico();
  }

  async function excluirRegistro(id) {
    if (!confirm('Excluir este registro de manutenção?')) return;
    const r = await post('admin_manutencao_excluir', { id });
    if (r.error) toast(r.error, 'err');
    else { toast('Excluído', 'ok'); loadHistorico(); }
  }

  // ── Fornecedores ─────────────────────────────────────────────────────
  function atualizarSelectFornecedores() {
    const opts = '<option value="">— Nenhum —</option>' +
      _fornecedores.filter((f) => parseInt(f.ativo)).map((f) => `<option value="${f.id}">${esc(f.nome)}</option>`).join('');
    if ($('lteMnFornecedor')) $('lteMnFornecedor').innerHTML = opts;
  }

  async function loadFornecedores() {
    const tbody = $('lteFornTbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr>';
    const d = await api('admin_fornecedores_listar');
    _fornecedores = d.fornecedores || [];
    atualizarSelectFornecedores();
    setText('lteManutKpiForn', _fornecedores.filter((f) => parseInt(f.ativo)).length);
    if (!_fornecedores.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum fornecedor cadastrado</td></tr>';
      return;
    }
    tbody.innerHTML = _fornecedores.map((f) => `<tr>
      <td class="fw-semibold">${esc(f.nome)}</td>
      <td>${esc(FORN_TIPO[f.tipo] || f.tipo)}</td>
      <td style="color:var(--txt2)">${f.especialidade ? esc(f.especialidade) : '—'}</td>
      <td class="small">${[f.telefone, f.email].filter(Boolean).map(esc).join(' · ') || '—'}</td>
      <td class="text-center">${parseInt(f.ativo) ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>'}</td>
      <td class="text-end">
        <button class="btn btn-sm btn-outline-secondary" data-forn-act="edit" data-forn-id="${f.id}"><i class="bi bi-pencil"></i></button>
        <button class="btn btn-sm btn-outline-danger ms-1" data-forn-act="del" data-forn-id="${f.id}"><i class="bi bi-trash"></i></button>
      </td>
    </tr>`).join('');
  }

  function novoFornecedor() {
    ['lteFId', 'lteFNome', 'lteFCnpj', 'lteFEspec', 'lteFTel', 'lteFEmail', 'lteFObs'].forEach((id) => setVal(id, ''));
    setVal('lteFTipo', 'empresa');
    setText('lteFornModalTitulo', 'Novo Fornecedor / Técnico');
    bsModal('lteFornModal').show();
  }

  function editarFornecedor(id) {
    const f = _fornecedores.find((x) => Number(x.id) === Number(id));
    if (!f) return;
    setVal('lteFId', f.id);
    setVal('lteFNome', f.nome || '');
    setVal('lteFTipo', f.tipo || 'empresa');
    setVal('lteFCnpj', f.cnpj_cpf || '');
    setVal('lteFEspec', f.especialidade || '');
    setVal('lteFTel', f.telefone || '');
    setVal('lteFEmail', f.email || '');
    setVal('lteFObs', f.obs || '');
    setText('lteFornModalTitulo', 'Editar Fornecedor');
    bsModal('lteFornModal').show();
  }

  async function salvarFornecedor() {
    const get = (id) => $(id)?.value.trim() || '';
    const body = {
      id: parseInt(get('lteFId'), 10) || 0,
      nome: get('lteFNome'),
      tipo: get('lteFTipo'),
      cnpj_cpf: get('lteFCnpj'),
      especialidade: get('lteFEspec'),
      telefone: get('lteFTel'),
      email: get('lteFEmail'),
      obs: get('lteFObs'),
      ativo: 1,
    };
    if (!body.nome) { toast('Nome é obrigatório', 'err'); return; }
    const btn = $('lteFSalvar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_fornecedor_salvar', body);
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Salvar'; }
    if (r.error) { toast(r.error, 'err'); return; }
    toast('Fornecedor salvo!', 'ok');
    bsModal('lteFornModal').hide();
    loadFornecedores();
  }

  async function excluirFornecedor(id) {
    if (!confirm('Excluir este fornecedor?')) return;
    const r = await post('admin_fornecedor_excluir', { id });
    if (r.error) toast(r.error, 'err');
    else { toast('Excluído', 'ok'); loadFornecedores(); }
  }

  // ── Planos de manutenção ───────────────────────────────────────────────
  async function loadTipos() {
    const el = $('lteManutTipos');
    if (!el) return;
    el.innerHTML = '<div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>';
    const d = await api('admin_manut_tipos_listar');
    _manutTipos = d.tipos || [];
    if (!_manutTipos.length) {
      el.innerHTML = '<div class="text-center py-3 small" style="color:var(--txt3)">Nenhum tipo cadastrado</div>';
      return;
    }
    el.innerHTML = `<div class="table-responsive"><table class="table table-sm table-hover mb-0">
      <thead><tr><th>Nome</th><th>Slug</th><th>Intervalo</th><th>Custo padrão</th><th>Status</th><th></th></tr></thead>
      <tbody>${_manutTipos.map((t) => `<tr>
        <td class="fw-semibold">${esc(t.nome)}</td>
        <td class="small" style="color:var(--txt3)">${esc(t.slug)}</td>
        <td>${t.intervalo_meses ? t.intervalo_meses + 'm' : 'Avulso'}</td>
        <td>${t.custo_padrao ? fmtMoeda(t.custo_padrao) : '—'}</td>
        <td>${t.ativo ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>'}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-secondary" data-tipo-act="edit" data-tipo-id="${t.id}"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger ms-1" data-tipo-act="del" data-tipo-id="${t.id}"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`).join('')}</tbody></table></div>`;
  }

  async function loadContratos() {
    const tbody = $('ltePlanosTbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr>';
    const condId = $('ltePlanosFiltroCond')?.value || '';
    const d = await api('admin_manut_contratos_listar' + (condId ? '&condominio_id=' + condId : ''));
    const lista = d.contratos || [];
    if (!lista.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4" style="color:var(--txt3)">Nenhum plano cadastrado</td></tr>';
      return;
    }
    const hoje = new Date().toISOString().slice(0, 10);
    tbody.innerHTML = lista.map((mc) => {
      const vencido = mc.proxima_data && mc.proxima_data <= hoje;
      const custo = mc.custo_personalizado != null ? fmtMoeda(mc.custo_personalizado) : (mc.custo_efetivo ? fmtMoeda(mc.custo_efetivo) : '—');
      return `<tr>
        <td class="fw-semibold">${esc(mc.condominio_nome)}</td>
        <td>${esc(mc.tipo_nome)}</td>
        <td>${mc.intervalo_meses ? mc.intervalo_meses + 'm' : 'Avulso'}</td>
        <td class="${vencido ? 'text-danger fw-bold' : ''}">${mc.proxima_data || '—'}${vencido ? ' ⚠' : ''}</td>
        <td class="small" style="color:var(--txt3)">${mc.ultima_realizada || '—'}</td>
        <td>${custo}</td>
        <td>${mc.ativo ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>'}</td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-success" data-plano-act="exec" data-plano-id="${mc.id}" data-plano-tipo="${esc(mc.tipo_nome)}" data-plano-cond="${esc(mc.condominio_nome)}" title="Executar"><i class="bi bi-check-lg"></i></button>
          <button class="btn btn-sm btn-outline-secondary ms-1" data-plano-act="edit" data-plano-id="${mc.id}"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger ms-1" data-plano-act="del" data-plano-id="${mc.id}"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
    }).join('');
    _planosCache = lista;
  }

  function preencherTipoSelect(selId) {
    const sel = $(selId);
    if (!sel) return;
    sel.innerHTML = _manutTipos.filter((t) => t.ativo).map((t) =>
      `<option value="${t.id}">${esc(t.nome)}${t.intervalo_meses ? ' (' + t.intervalo_meses + 'm)' : ''}</option>`).join('');
  }

  function novoTipo() {
    ['lteMtId', 'lteMtNome', 'lteMtSlug', 'lteMtIntervalo', 'lteMtCusto', 'lteMtDescricao'].forEach((id) => setVal(id, ''));
    if ($('lteMtAtivo')) $('lteMtAtivo').checked = true;
    setText('lteTipoModalTitulo', 'Novo Tipo de Manutenção');
    bsModal('lteTipoModal').show();
  }

  function editarTipo(id) {
    const t = _manutTipos.find((x) => Number(x.id) === Number(id));
    if (!t) return;
    setVal('lteMtId', t.id);
    setVal('lteMtNome', t.nome);
    setVal('lteMtSlug', t.slug);
    setVal('lteMtIntervalo', t.intervalo_meses || '');
    setVal('lteMtCusto', t.custo_padrao || '');
    setVal('lteMtDescricao', t.descricao || '');
    if ($('lteMtAtivo')) $('lteMtAtivo').checked = t.ativo == 1;
    setText('lteTipoModalTitulo', 'Editar Tipo');
    bsModal('lteTipoModal').show();
  }

  async function salvarTipo() {
    const r = await post('admin_manut_tipo_salvar', {
      id: parseInt($('lteMtId')?.value, 10) || 0,
      nome: $('lteMtNome')?.value || '',
      slug: $('lteMtSlug')?.value || '',
      intervalo_meses: parseInt($('lteMtIntervalo')?.value, 10) || 0,
      custo_padrao: parseFloat($('lteMtCusto')?.value) || 0,
      descricao: $('lteMtDescricao')?.value || '',
      ativo: $('lteMtAtivo')?.checked ? 1 : 0,
    });
    if (r.ok) { bsModal('lteTipoModal').hide(); loadTipos(); toast('Tipo salvo', 'ok'); }
    else toast(r.error || 'Erro', 'err');
  }

  async function excluirTipo(id) {
    if (!confirm('Excluir este tipo de manutenção?')) return;
    const r = await post('admin_manut_tipo_excluir', { id });
    if (r.ok) { loadTipos(); toast('Tipo excluído', 'ok'); }
    else toast(r.error || 'Erro', 'err');
  }

  async function novoPlano() {
    ['lteMcId', 'lteMcProxima', 'lteMcCusto'].forEach((id) => setVal(id, ''));
    if ($('lteMcAutoLancar')) $('lteMcAutoLancar').checked = true;
    if ($('lteMcAtivo')) $('lteMcAtivo').checked = true;
    await carregarConds(false, 'lteMcCond');
    preencherTipoSelect('lteMcTipo');
    setText('ltePlanoModalTitulo', 'Novo Plano de Manutenção');
    bsModal('ltePlanoModal').show();
  }

  async function editarPlano(id) {
    const mc = _planosCache.find((x) => Number(x.id) === Number(id));
    if (!mc) return;
    setVal('lteMcId', mc.id);
    setVal('lteMcProxima', mc.proxima_data || '');
    setVal('lteMcCusto', mc.custo_personalizado || '');
    if ($('lteMcAutoLancar')) $('lteMcAutoLancar').checked = mc.auto_lancar == 1;
    if ($('lteMcAtivo')) $('lteMcAtivo').checked = mc.ativo == 1;
    await carregarConds(false, 'lteMcCond');
    preencherTipoSelect('lteMcTipo');
    setVal('lteMcCond', mc.condominio_id);
    setVal('lteMcTipo', mc.tipo_id);
    setText('ltePlanoModalTitulo', 'Editar Plano');
    bsModal('ltePlanoModal').show();
  }

  async function salvarPlano() {
    const r = await post('admin_manut_contrato_salvar', {
      id: parseInt($('lteMcId')?.value, 10) || 0,
      condominio_id: parseInt($('lteMcCond')?.value, 10),
      tipo_id: parseInt($('lteMcTipo')?.value, 10),
      proxima_data: $('lteMcProxima')?.value || null,
      custo_personalizado: parseFloat($('lteMcCusto')?.value) || null,
      auto_lancar: $('lteMcAutoLancar')?.checked ? 1 : 0,
      ativo: $('lteMcAtivo')?.checked ? 1 : 0,
    });
    if (r.ok) { bsModal('ltePlanoModal').hide(); loadContratos(); toast('Plano salvo', 'ok'); }
    else toast(r.error || 'Erro', 'err');
  }

  async function excluirPlano(id) {
    if (!confirm('Excluir este plano de manutenção?')) return;
    const r = await post('admin_manut_contrato_excluir', { id });
    if (r.ok) { loadContratos(); toast('Plano excluído', 'ok'); }
    else toast(r.error || 'Erro', 'err');
  }

  function abrirExecutar(id, tipo, cond) {
    setVal('lteMeId', id);
    setVal('lteMeData', new Date().toISOString().slice(0, 10));
    setVal('lteMeObs', '');
    if ($('lteMeInfo')) $('lteMeInfo').innerHTML = `<strong>${esc(tipo)}</strong><br><span class="small" style="color:var(--txt3)">${esc(cond)}</span>`;
    bsModal('lteExecModal').show();
  }

  async function confirmarExecutar() {
    const id = parseInt($('lteMeId')?.value, 10);
    const data = $('lteMeData')?.value;
    const obs = $('lteMeObs')?.value || '';
    if (!data) { toast('Informe a data', 'err'); return; }
    const r = await post('admin_manut_contrato_executar', { id, data, obs });
    if (r.ok) {
      bsModal('lteExecModal').hide();
      loadContratos();
      loadHistorico();
      toast('Manutenção registrada' + (r.proxima_data ? '. Próxima: ' + r.proxima_data : ''), 'ok');
    } else toast(r.error || 'Erro', 'err');
  }

  // ── Agenda Monitron ────────────────────────────────────────────────────
  async function loadAgenda() {
    const codigo = $('lteAgendaSis')?.value;
    const el = $('lteAgendaContent');
    if (!el) return;
    if (!codigo) { el.innerHTML = '<div class="text-center py-4 small" style="color:var(--txt3)">Selecione um sistema.</div>'; return; }
    el.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>';
    const d = await api('admin_manutencao_get&codigo=' + codigo);
    if (d.error) { el.innerHTML = `<div class="text-danger small py-3">${esc(d.error)}</div>`; return; }
    _manutAtual = d.data ?? [];
    const sel = $('lteAgendaSis');
    const opt = sel?.options[sel.selectedIndex];
    const sisNome = opt?.dataset.nome || '';
    let html = `<div class="mb-3"><button class="btn btn-sm btn-primary" id="lteAgendaNova"><i class="bi bi-plus-lg me-1"></i>Nova Manutenção</button></div>`;
    if (!_manutAtual.length) {
      html += '<div class="text-center py-3 small" style="color:var(--txt3)">Nenhuma manutenção registrada para este sistema.</div>';
    } else {
      html += `<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
        <thead><tr><th>Tipo</th><th>Período</th><th>Próxima</th><th>Aviso</th><th class="text-end">Ações</th></tr></thead><tbody>
        ${_manutAtual.map((m) => {
          const nome = esc(m.nome || m.tipoManutencaoNome || ('Tipo ' + (m.fk_tipoManutencao || '?')));
          const periodo = m.periodoMeses ? m.periodoMeses + ' meses' : '—';
          const proxima = (m.dataProxima || m.proxima_data || '').substring(0, 10) || '—';
          const aviso = (m.dataAviso || '').substring(0, 10) || '—';
          return `<tr>
            <td>${nome}</td><td>${periodo}</td>
            <td class="small font-monospace" style="color:var(--txt2)">${proxima}</td>
            <td class="small font-monospace" style="color:var(--txt2)">${aviso}</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-agenda-act="edit" data-agenda-tipo="${m.fk_tipoManutencao}" data-agenda-periodo="${m.periodoMeses || 0}"><i class="bi bi-pencil"></i></button></td>
          </tr>`;
        }).join('')}</tbody></table></div>`;
    }
    el.innerHTML = html;
    $('lteAgendaNova')?.addEventListener('click', () => openAgendaModal(null));
    el.querySelectorAll('[data-agenda-act="edit"]').forEach((btn) => {
      btn.addEventListener('click', () => openAgendaModal(parseInt(btn.dataset.agendaTipo, 10), parseInt(btn.dataset.agendaPeriodo, 10)));
    });
    el._agendaCodigo = codigo;
    el._agendaNome = sisNome;
  }

  function preencherSelectAgenda(tipoSel) {
    const sel = $('lteMonTipo');
    if (!sel) return;
    const existentes = _manutAtual.map((m) =>
      `<option value="${m.fk_tipoManutencao}" ${m.fk_tipoManutencao == tipoSel ? 'selected' : ''}>${esc(m.nome || 'Tipo ' + m.fk_tipoManutencao)}</option>`).join('');
    sel.innerHTML = '<option value="">— Selecione —</option>' + existentes +
      `<option value="__custom">Outro código…</option>`;
    show('lteMonTipoCustomWrap', false);
    setVal('lteMonTipoCustom', '');
  }

  function openAgendaModal(tipoId, periodo) {
    const el = $('lteAgendaContent');
    const codigo = el?._agendaCodigo || $('lteAgendaSis')?.value;
    const nome = el?._agendaNome || '';
    if (!codigo) { toast('Selecione um sistema', 'err'); return; }
    setVal('lteMonCodigo', codigo);
    setText('lteMonSisNome', nome);
    setVal('lteMonPeriodo', periodo || '');
    preencherSelectAgenda(tipoId);
    bsModal('lteMonModal').show();
  }

  async function salvarAgenda() {
    const codigo = parseInt($('lteMonCodigo')?.value, 10);
    let tipoVal = $('lteMonTipo')?.value;
    if (tipoVal === '__custom') tipoVal = $('lteMonTipoCustom')?.value;
    const tipo = parseInt(tipoVal, 10);
    const periodo = parseInt($('lteMonPeriodo')?.value, 10);
    if (!tipo || !periodo) { toast('Preencha todos os campos', 'err'); return; }
    const btn = $('lteMonSalvar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_manutencao_configurar', { codigo, fk_tipoManutencao: tipo, periodoMeses: periodo });
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Configurar'; }
    if (r.ok) { toast('Manutenção configurada!', 'ok'); bsModal('lteMonModal').hide(); loadAgenda(); }
    else toast(r.error || 'Erro ao configurar', 'err');
  }

  // ── Leitura manual hidrômetro ──────────────────────────────────────────
  async function loadHidro() {
    const codigo = $('lteHidroSis')?.value;
    const tbody = $('lteHidroTbody');
    if (!tbody) return;
    if (!codigo) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4" style="color:var(--txt3)">Selecione um sistema.</td></tr>';
      return;
    }
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></td></tr>';
    const d = await api('admin_hidro_manual_listar&sistema_codigo=' + codigo);
    const rows = d.leituras || [];
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4" style="color:var(--txt3)">Nenhuma leitura manual registrada</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td class="small">${(r.leitura_em || '').replace('T', ' ').slice(0, 16)}</td>
      <td class="text-end fw-bold" style="color:var(--cyan)">${parseFloat(r.leitura_m3).toLocaleString('pt-BR', { minimumFractionDigits: 3 })} m³</td>
      <td style="color:var(--txt2)">${r.obs ? esc(r.obs) : '—'}</td>
      <td class="small" style="color:var(--txt3)">${esc(r.criado_por || '—')}</td>
      <td class="text-end"><button class="btn btn-sm btn-outline-danger" data-hidro-act="del" data-hidro-id="${r.id}"><i class="bi bi-trash"></i></button></td>
    </tr>`).join('');
  }

  function openHidroModal() {
    const codigo = $('lteHidroSis')?.value;
    if (!codigo) { toast('Selecione um sistema primeiro', 'err'); return; }
    setVal('lteHmLeitura', '');
    setVal('lteHmData', new Date().toISOString().slice(0, 16));
    setVal('lteHmObs', '');
    bsModal('lteHidroModal').show();
  }

  async function salvarHidro() {
    const codigo = $('lteHidroSis')?.value;
    const leitura = parseFloat($('lteHmLeitura')?.value);
    const data = $('lteHmData')?.value;
    const obs = $('lteHmObs')?.value.trim() || '';
    if (!codigo || !leitura || !data) { toast('Preencha todos os campos obrigatórios', 'err'); return; }
    const btn = $('lteHmSalvar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_hidro_manual_salvar', { sistema_codigo: parseInt(codigo, 10), leitura_m3: leitura, leitura_em: data, obs });
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Salvar'; }
    if (r.error) { toast(r.error, 'err'); return; }
    toast('Leitura registrada!', 'ok');
    bsModal('lteHidroModal').hide();
    loadHidro();
  }

  async function excluirHidro(id) {
    if (!confirm('Excluir esta leitura?')) return;
    const r = await post('admin_hidro_manual_excluir', { id });
    if (r.error) toast(r.error, 'err');
    else { toast('Excluído', 'ok'); loadHidro(); }
  }

  // ── Export CSV ─────────────────────────────────────────────────────────
  function initCsvDefaults() {
    const hoje = new Date().toISOString().slice(0, 7);
    const h11 = new Date(Date.now() - 11 * 30 * 24 * 3600 * 1000).toISOString().slice(0, 7);
    ['lteCsvDe', 'lteCsvConsDe'].forEach((id) => { if ($(id) && !$(id).value) setVal(id, h11); });
    ['lteCsvAte', 'lteCsvConsAte'].forEach((id) => { if ($(id) && !$(id).value) setVal(id, hoje); });
  }

  function exportHistoricoCsv() {
    const codigo = $('lteCsvSis')?.value;
    const de = $('lteCsvDe')?.value;
    const ate = $('lteCsvAte')?.value;
    if (!codigo) { toast('Selecione um sistema', 'err'); return; }
    let url = 'api/?action=admin_historico_csv&sistema_codigo=' + codigo;
    if (de) url += '&de=' + de;
    if (ate) url += '&ate=' + ate;
    window.open(url, '_blank');
  }

  function exportConsolidadoCsv() {
    const de = $('lteCsvConsDe')?.value;
    const ate = $('lteCsvConsAte')?.value;
    let url = 'api/?action=admin_consolidado_csv';
    if (de) url += '&de=' + de;
    if (ate) url += '&ate=' + ate;
    window.open(url, '_blank');
  }

  // ── Init ───────────────────────────────────────────────────────────────
  function init() {
    if (_carregado) {
      if (_mTab === 'historico') loadHistorico();
      return;
    }
    _carregado = true;

    $('lteManutNovo')?.addEventListener('click', novoRegistro);
    $('lteFornNovo')?.addEventListener('click', novoFornecedor);
    $('lteMnSalvar')?.addEventListener('click', salvarRegistro);
    $('lteFSalvar')?.addEventListener('click', salvarFornecedor);
    $('lteManutFiltroSis')?.addEventListener('change', loadHistorico);
    $('lteManutFiltroTipo')?.addEventListener('change', loadHistorico);

    $('lteManutTbody')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-manut-act]');
      if (!btn) return;
      const id = parseInt(btn.dataset.manutId, 10);
      if (btn.dataset.manutAct === 'edit') editarRegistro(id);
      else if (btn.dataset.manutAct === 'del') excluirRegistro(id);
    });

    $('lteFornTbody')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-forn-act]');
      if (!btn) return;
      const id = parseInt(btn.dataset.fornId, 10);
      if (btn.dataset.fornAct === 'edit') editarFornecedor(id);
      else if (btn.dataset.fornAct === 'del') excluirFornecedor(id);
    });

    ['historico', 'planos', 'agenda', 'fornecedores', 'hidro', 'csv'].forEach((n) => {
      $('lteMTab-' + n)?.addEventListener('click', (e) => { e.preventDefault(); setMTab(n); });
    });

    $('ltePlanosFiltroCond')?.addEventListener('change', loadContratos);
    $('ltePlanosAtualizar')?.addEventListener('click', loadContratos);
    $('lteTipoNovo')?.addEventListener('click', novoTipo);
    $('ltePlanoNovo')?.addEventListener('click', novoPlano);
    $('lteMtSalvar')?.addEventListener('click', salvarTipo);
    $('lteMcSalvar')?.addEventListener('click', salvarPlano);
    $('lteMeConfirmar')?.addEventListener('click', confirmarExecutar);

    $('lteManutTipos')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-tipo-act]');
      if (!btn) return;
      const id = parseInt(btn.dataset.tipoId, 10);
      if (btn.dataset.tipoAct === 'edit') editarTipo(id);
      else if (btn.dataset.tipoAct === 'del') excluirTipo(id);
    });

    $('ltePlanosTbody')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-plano-act]');
      if (!btn) return;
      const id = parseInt(btn.dataset.planoId, 10);
      if (btn.dataset.planoAct === 'exec') abrirExecutar(id, btn.dataset.planoTipo, btn.dataset.planoCond);
      else if (btn.dataset.planoAct === 'edit') editarPlano(id);
      else if (btn.dataset.planoAct === 'del') excluirPlano(id);
    });

    $('lteAgendaSis')?.addEventListener('change', loadAgenda);
    $('lteMonSalvar')?.addEventListener('click', salvarAgenda);
    $('lteMonTipo')?.addEventListener('change', function () {
      show('lteMonTipoCustomWrap', this.value === '__custom');
    });

    $('lteHidroSis')?.addEventListener('change', loadHidro);
    $('lteHidroNovo')?.addEventListener('click', openHidroModal);
    $('lteHidroAtualizar')?.addEventListener('click', loadHidro);
    $('lteHmSalvar')?.addEventListener('click', salvarHidro);
    $('lteHidroTbody')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-hidro-act="del"]');
      if (btn) excluirHidro(parseInt(btn.dataset.hidroId, 10));
    });

    $('lteCsvExport')?.addEventListener('click', exportHistoricoCsv);
    $('lteCsvConsExport')?.addEventListener('click', exportConsolidadoCsv);

    $('lteMtNome')?.addEventListener('input', () => {
      if (!$('lteMtSlug')?.value && $('lteMtNome')?.value) {
        setVal('lteMtSlug', $('lteMtNome').value.toLowerCase().replace(/[^a-z0-9]+/g, '_'));
      }
    });

    carregarSistemas().then(() => {
      loadFornecedores();
      loadHistorico();
    });
  }

  window.LteManut = { init, setMTab, loadHistorico, loadFornecedores, loadAgenda };
})();
