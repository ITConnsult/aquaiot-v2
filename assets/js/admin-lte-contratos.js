/**
 * Piloto AdminLTE 4 — aba Contratos / Condomínios migrada para componentes nativos.
 * Cobre: condomínios (CRUD + sistemas vinculados + contrato), índices de reajuste,
 * calendário de vencimentos, reajuste em lote e detalhe (responsáveis + bombas).
 * Depende dos helpers globais de admin_lte.php: api, post, toast, esc. Lê _csrfToken (escopo global).
 * Não altera produção — vive apenas no clone de homolog.
 */
(function () {
  'use strict';

  let _carregado = false;
  let _conds = [];
  let _planos = [];
  let _sistemas = [];
  let _filtro = '';
  let _modal = null;       // modal de condomínio
  let _detModal = null;    // modal de detalhe
  let _detCond = null;
  let _qrModal = null;
  let _qrCanvas = null;
  let _qrCtx = null;
  let _editId = 0;

  const CARGOS = { sindico: 'Síndico', vice_sindico: 'Vice-síndico', conselheiro: 'Conselheiro', zelador: 'Zelador', administradora: 'Administradora', outro: 'Outro' };

  const $ = (id) => document.getElementById(id);
  function setText(id, v) { const el = $(id); if (el) el.textContent = v; }
  function setVal(id, v) { const el = $(id); if (el) el.value = v == null ? '' : v; }
  function show(id, on) { const el = $(id); if (el) el.style.display = on ? '' : 'none'; }

  function fmtMoeda(v) {
    if (v == null || v === '') return '—';
    return 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function fmtData(s) {
    if (!s) return '—';
    return String(s).slice(0, 10).split('-').reverse().join('/');
  }
  function vencimento(c) {
    if (c.tipo !== 'comodato' || !c.data_instalacao || !c.tempo_anos) return null;
    const d = new Date(String(c.data_instalacao).slice(0, 10) + 'T00:00:00');
    d.setFullYear(d.getFullYear() + Number(c.tempo_anos));
    return d;
  }

  // ── Listagem + KPIs ──────────────────────────────────────────────────
  function visiveis() {
    const f = _filtro.toLowerCase();
    if (!f) return _conds;
    return _conds.filter((c) =>
      String(c.nome || '').toLowerCase().includes(f) ||
      String(c.localizacao || '').toLowerCase().includes(f) ||
      String(c.plano_nome || '').toLowerCase().includes(f));
  }

  function render() {
    const tbody = $('lteConTbody');
    if (!tbody) return;
    const rows = visiveis();
    setText('lteConCount', rows.length);
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4" style="color:var(--txt3)">Nenhum condomínio</td></tr>';
      return;
    }
    const hoje = new Date(); hoje.setHours(0, 0, 0, 0);
    tbody.innerHTML = rows.map((c) => {
      const venc = vencimento(c);
      let vencCell = '<span style="color:var(--txt3)">—</span>';
      if (venc) {
        const dias = Math.round((venc - hoje) / 86400000);
        const cls = dias < 0 ? 'text-bg-danger' : dias <= 30 ? 'text-bg-warning' : 'text-bg-dark';
        const txt = dias < 0 ? 'vencido' : dias <= 30 ? `${dias}d` : '';
        vencCell = `<span class="badge ${cls}">${fmtData(venc.toISOString())}${txt ? ' · ' + txt : ''}</span>`;
      }
      const plano = c.plano_nome
        ? `<span class="badge" style="background:${esc(c.plano_cor || '#334')};color:#fff">${esc(c.plano_nome)}</span>`
        : '<span class="badge text-bg-dark">—</span>';
      const tipoBadge = c.tipo === 'compra'
        ? '<span class="badge text-bg-info">Compra</span>'
        : '<span class="badge text-bg-secondary">Comodato</span>';
      const contratoBtn = c.contrato_nome
        ? `<a class="btn btn-sm btn-outline-info" href="api/?action=admin_cond_contrato_download&id=${c.id}" target="_blank" title="Ver contrato"><i class="bi bi-paperclip"></i></a>`
        : '';
      return `<tr>
        <td>
          <div class="fw-semibold" style="color:var(--txt)">${esc(c.nome || '—')}</div>
          <div class="small" style="color:var(--txt3)">${esc(c.localizacao || 'Sem localização')}</div>
        </td>
        <td>${plano}</td>
        <td>${tipoBadge}</td>
        <td class="text-center"><span class="badge text-bg-dark"><i class="bi bi-cpu me-1"></i>${c.total_sistemas || 0}</span></td>
        <td class="text-nowrap">${fmtMoeda(c.mensalidade)}</td>
        <td>${vencCell}</td>
        <td class="text-nowrap">
          <button class="btn btn-sm btn-outline-secondary" title="Detalhes (responsáveis e bombas)" onclick="LteCon.detalhe(${c.id})"><i class="bi bi-people"></i></button>
          <button class="btn btn-sm btn-outline-secondary" title="Editar" onclick="LteCon.editar(${c.id})"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-info" title="Relatório de Documentação" onclick="LteCon.relatorio(${c.id})"><i class="bi bi-file-earmark-text"></i></button>
          ${contratoBtn}
          <button class="btn btn-sm btn-outline-danger" title="Excluir" onclick="LteCon.excluir(${c.id})"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
    }).join('');
  }

  async function carregarStats() {
    const d = await api('admin_cond_stats');
    if (d.error || !d.stats) return;
    setText('lteConKpiTotal', d.stats.total ?? 0);
    setText('lteConKpiAtivos', d.stats.ativos ?? 0);
    setText('lteConKpiAVencer', d.stats.a_vencer ?? 0);
    setText('lteConKpiVencidos', d.stats.vencidos ?? 0);
  }

  async function carregarLista() {
    const tbody = $('lteConTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>';
    const d = await api('admin_cond_listar');
    if (d.error) { if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`; return; }
    _conds = d.condominios || [];
    render();
    renderReajusteLista();
  }

  async function carregarPlanos() {
    const d = await api('admin_planos_listar').catch(() => null);
    _planos = d && d.planos ? d.planos : [];
  }
  async function carregarSistemas() {
    const d = await api('admin_sistemas_monitron').catch(() => null);
    _sistemas = d && d.sistemas ? d.sistemas : [];
  }

  function setFiltro(v) { _filtro = v; render(); }

  // ── Modal condomínio (CRUD) ──────────────────────────────────────────
  function getModal() { if (!_modal) _modal = new bootstrap.Modal($('lteConModal')); return _modal; }

  function preencherPlanos(sel) {
    const el = $('lteConPlano');
    if (!el) return;
    el.innerHTML = '<option value="">— Sem plano —</option>' +
      _planos.map((p) => `<option value="${p.id}">${esc(p.nome)}</option>`).join('');
    if (sel) el.value = sel;
  }

  function renderSistemasCheck(selecionados) {
    const box = $('lteConSistemas');
    if (!box) return;
    const sel = new Set((selecionados || []).map(Number));
    if (!_sistemas.length) { box.innerHTML = '<div class="small" style="color:var(--txt3)">Nenhum sistema disponível</div>'; return; }
    box.innerHTML = _sistemas.map((s) => `
      <label class="lte-chk">
        <input type="checkbox" value="${s.codigo}" ${sel.has(Number(s.codigo)) ? 'checked' : ''}>
        <span>${esc(s.alias || s.idtexto || ('#' + s.codigo))}${s.local_nome ? ' · ' + esc(s.local_nome) : ''}</span>
      </label>`).join('');
  }

  function toggleTipo() {
    show('lteConTempoWrap', $('lteConTipo').value === 'comodato');
  }

  async function novo() { abrir(0); }
  async function editar(id) { abrir(id); }

  async function abrir(id) {
    _editId = id;
    setText('lteConModalTitulo', id ? 'Editar condomínio' : 'Novo condomínio');
    preencherPlanos('');
    // reset
    ['lteConNome', 'lteConLocal', 'lteConData', 'lteConMensal', 'lteConUnidades'].forEach((i) => setVal(i, ''));
    setVal('lteConTipo', 'comodato');
    setVal('lteConTempo', '2');
    setVal('lteConIndice', 'igpm');
    $('lteConFile').value = '';
    show('lteConContratoAtual', false);
    toggleTipo();

    let sistemasSel = [];
    if (id) {
      const d = await api('admin_cond_get&id=' + id);
      if (d.error) return toast(d.error, 'err');
      const c = d.condominio;
      setVal('lteConNome', c.nome || '');
      setVal('lteConLocal', c.localizacao || '');
      setVal('lteConTipo', c.tipo || 'comodato');
      setVal('lteConTempo', c.tempo_anos || '2');
      setVal('lteConData', c.data_instalacao ? String(c.data_instalacao).slice(0, 10) : '');
      setVal('lteConMensal', c.mensalidade != null ? Number(c.mensalidade).toFixed(2).replace('.', ',') : '');
      setVal('lteConIndice', c.reajuste_indice || 'nenhum');
      setVal('lteConUnidades', c.num_unidades || '');
      preencherPlanos(c.plano_id || '');
      toggleTipo();
      if (c.contrato_nome) {
        const el = $('lteConContratoAtual');
        el.innerHTML = `<i class="bi bi-paperclip"></i> <a href="api/?action=admin_cond_contrato_download&id=${id}" target="_blank" style="color:var(--cyan)">${esc(c.contrato_nome)}</a>`;
        el.style.display = '';
      }
      sistemasSel = d.sistemas || [];
    }
    renderSistemasCheck(sistemasSel);
    getModal().show();
  }

  async function salvar() {
    const nome = $('lteConNome').value.trim();
    if (!nome) return toast('Nome obrigatório', 'err');
    const fd = new FormData();
    fd.append('id', _editId || 0);
    fd.append('nome', nome);
    fd.append('localizacao', $('lteConLocal').value.trim());
    fd.append('tipo', $('lteConTipo').value);
    fd.append('tempo_anos', $('lteConTempo').value);
    fd.append('data_instalacao', $('lteConData').value);
    fd.append('mensalidade', $('lteConMensal').value.trim());
    fd.append('reajuste_indice', $('lteConIndice').value);
    fd.append('plano_id', $('lteConPlano').value);
    fd.append('num_unidades', $('lteConUnidades').value || 0);
    const file = $('lteConFile').files[0];
    if (file) fd.append('contrato', file);

    const headers = {};
    if (typeof _csrfToken === 'string' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
    let r;
    try {
      r = await fetch('api/?action=admin_cond_salvar', { method: 'POST', credentials: 'include', headers, body: fd }).then((res) => res.json());
    } catch (e) { return toast('Erro de conexão', 'err'); }
    if (r.error) return toast(r.error, 'err');
    const condId = r.id || _editId;
    // sistemas vinculados
    const sistemas = Array.from($('lteConSistemas').querySelectorAll('input:checked')).map((el) => parseInt(el.value, 10));
    await post('admin_cond_sistemas_salvar', { condominio_id: condId, sistemas });
    toast('Condomínio salvo', 'ok');
    getModal().hide();
    carregarLista();
    carregarStats();
  }

  async function excluir(id) {
    const c = _conds.find((x) => x.id === id);
    if (!confirm(`Excluir o condomínio "${c ? c.nome : id}"? Esta ação não pode ser desfeita.`)) return;
    const r = await post('admin_cond_excluir', { id });
    if (r.error) return toast(r.error, 'err');
    toast('Condomínio excluído', 'ok');
    carregarLista();
    carregarStats();
  }

  function relatorio(id) {
    window.open('relatorio_contrato.php?id=' + id, '_blank', 'noopener');
  }

  // ── Índices de reajuste (BCB) ────────────────────────────────────────
  async function carregarIndices() {
    const box = $('lteConIndices');
    if (!box) return;
    box.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Buscando índices…';
    const d = await api('admin_cond_igpm').catch(() => null);
    if (!d || !d.indices) { box.innerHTML = '<span class="small" style="color:var(--txt3)">Índices indisponíveis</span>'; return; }
    box.innerHTML = Object.entries(d.indices).map(([k, idx]) =>
      `<button type="button" class="btn btn-sm btn-outline-info" title="Usar ${esc(idx.label)} acumulado 12m no reajuste" onclick="LteCon.usarIndice(${idx.acumulado_12m})">
        ${esc(idx.label.split(' ')[0])}: <strong>${idx.acumulado_12m.toFixed(2)}%</strong>
      </button>`).join(' ');
  }
  function usarIndice(pct) { setVal('lteConReajPct', pct); }

  // ── Calendário de vencimentos ────────────────────────────────────────
  function listaCal(items, tipo) {
    if (!items || !items.length) return '<div class="small py-2" style="color:var(--txt3)">Nada nos próximos dias</div>';
    return items.map((it) => {
      const dias = Number(it.dias_restantes);
      const cls = dias < 0 ? 'text-bg-danger' : dias <= 7 ? 'text-bg-warning' : 'text-bg-dark';
      let titulo = '', sub = '';
      if (tipo === 'contrato') { titulo = it.nome; sub = fmtMoeda(it.mensalidade); }
      else if (tipo === 'manut') { titulo = it.sistema_nome; sub = `${it.tipo || ''} ${it.equipamento || ''}`.trim(); }
      else { titulo = it.condominio_nome; sub = fmtMoeda(it.valor) + ' · ' + (it.status || ''); }
      const data = it.vence_em || it.proxima_prevista || it.vencimento;
      return `<div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid var(--rim)">
        <div style="min-width:0"><div class="small fw-semibold text-truncate" style="color:var(--txt)">${esc(titulo || '—')}</div><div class="small" style="color:var(--txt3)">${esc(sub)}</div></div>
        <span class="badge ${cls} ms-2 flex-shrink-0">${fmtData(data)}</span>
      </div>`;
    }).join('');
  }
  async function carregarCalendario() {
    ['lteCalContratos', 'lteCalManut', 'lteCalCobr'].forEach((id) => { const e = $(id); if (e) e.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; });
    const d = await api('admin_calendario_vencimentos').catch(() => null);
    if (!d) return;
    $('lteCalContratos').innerHTML = listaCal(d.contratos, 'contrato');
    $('lteCalManut').innerHTML = listaCal(d.manutencoes, 'manut');
    $('lteCalCobr').innerHTML = listaCal(d.cobrancas, 'cobr');
  }

  // ── Reajuste em lote ─────────────────────────────────────────────────
  function renderReajusteLista() {
    const box = $('lteConReajLista');
    if (!box) return;
    if (!_conds.length) { box.innerHTML = '<div class="small" style="color:var(--txt3)">Sem condomínios</div>'; return; }
    box.innerHTML = _conds.map((c) => `
      <label class="lte-chk">
        <input type="checkbox" value="${c.id}">
        <span>${esc(c.nome)} <span style="color:var(--txt3)">(${fmtMoeda(c.mensalidade)})</span></span>
      </label>`).join('');
  }
  function reajIdsSelecionados() {
    return Array.from($('lteConReajLista').querySelectorAll('input:checked')).map((el) => parseInt(el.value, 10));
  }
  async function reajustePreview() {
    const ids = reajIdsSelecionados();
    const pct = parseFloat($('lteConReajPct').value);
    if (!ids.length) return toast('Selecione ao menos um condomínio', 'err');
    if (!pct) return toast('Informe o percentual', 'err');
    const d = await post('admin_reajuste_preview', { ids, pct, indice: $('lteConReajIndice').value });
    if (d.error) return toast(d.error, 'err');
    const el = $('lteConReajPreview');
    el.style.display = '';
    el.innerHTML = `<table class="table table-sm mb-0"><thead><tr><th>Condomínio</th><th class="text-end">Atual</th><th class="text-end">Novo (+${pct}%)</th></tr></thead><tbody>` +
      d.preview.map((p) => `<tr><td>${esc(p.nome)}</td><td class="text-end">${fmtMoeda(p.atual)}</td><td class="text-end fw-semibold" style="color:var(--cyan)">${fmtMoeda(p.novo)}</td></tr>`).join('') +
      '</tbody></table>';
    $('lteConReajAplicar').disabled = false;
  }
  async function reajusteAplicar() {
    const ids = reajIdsSelecionados();
    const pct = parseFloat($('lteConReajPct').value);
    if (!ids.length || !pct) return;
    if (!confirm(`Aplicar reajuste de ${pct}% em ${ids.length} condomínio(s)?`)) return;
    const r = await post('admin_reajuste_aplicar', { ids, pct });
    if (r.error) return toast(r.error, 'err');
    toast(`Reajuste aplicado em ${r.aplicados} condomínio(s)`, 'ok');
    $('lteConReajPreview').style.display = 'none';
    $('lteConReajAplicar').disabled = true;
    carregarLista();
  }

  // ── Detalhe: responsáveis + bombas ───────────────────────────────────
  function getDetModal() { if (!_detModal) _detModal = new bootstrap.Modal($('lteConDetModal')); return _detModal; }

  async function detalhe(id) {
    const c = _conds.find((x) => x.id === id);
    _detCond = c || { id };
    setText('lteConDetTitulo', c ? c.nome : 'Condomínio');
    setText('lteConDetSub', c ? (c.localizacao || 'Sem localização') : '');
    // ativa aba responsáveis
    const t = document.querySelector('#lteConDetModal .nav-link[data-bs-target="#lteConDetResp"]');
    if (t && window.bootstrap) bootstrap.Tab.getOrCreateInstance(t).show();
    cancelarResp(); cancelarBomba();
    getDetModal().show();
    loadResp();
    loadBombas();
    // popular select de sistema das bombas
    const sel = $('lteBombaSistema');
    if (sel) sel.innerHTML = '<option value="">— Nenhum —</option>' +
      _sistemas.map((s) => `<option value="${s.codigo}">${esc(s.alias || s.idtexto || ('#' + s.codigo))}</option>`).join('');
  }

  // Responsáveis
  async function loadResp() {
    const box = $('lteRespLista');
    box.innerHTML = '<div class="text-center py-2"><span class="spinner-border spinner-border-sm"></span></div>';
    const d = await api('admin_resp_listar&condominio_id=' + _detCond.id);
    if (d.error) { box.innerHTML = `<div class="text-danger small">${esc(d.error)}</div>`; return; }
    const lista = d.responsaveis || [];
    if (!lista.length) { box.innerHTML = '<div class="small py-2" style="color:var(--txt3)">Nenhum responsável cadastrado</div>'; return; }
    box.innerHTML = lista.map((r) => `
      <div class="d-flex justify-content-between align-items-start py-2" style="border-bottom:1px solid var(--rim)">
        <div style="min-width:0">
          <div class="fw-semibold" style="color:var(--txt)">${esc(r.nome)} <span class="badge text-bg-secondary ms-1">${esc(CARGOS[r.cargo] || r.cargo)}</span></div>
          <div class="small" style="color:var(--txt3)">${esc([r.telefone, r.email].filter(Boolean).join(' · ') || '—')}</div>
          ${r.mandato_inicio ? `<div class="small" style="color:var(--txt3)"><i class="bi bi-calendar3 me-1"></i>Mandato: ${fmtData(r.mandato_inicio)} → ${fmtData(r.mandato_fim) || '?'}</div>` : ''}
        </div>
        <div class="flex-shrink-0">
          <button class="btn btn-sm btn-outline-secondary" onclick='LteCon.editarResp(${JSON.stringify(r).replace(/'/g, "&#39;")})' title="Editar"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger" onclick="LteCon.excluirResp(${r.id})" title="Excluir"><i class="bi bi-trash"></i></button>
        </div>
      </div>`).join('');
  }
  function novoResp() {
    setVal('lteRespId', '');
    setVal('lteRespNome', ''); setVal('lteRespTel', ''); setVal('lteRespEmail', ''); setVal('lteRespCpf', '');
    setVal('lteRespMandatoIni', ''); setVal('lteRespMandatoFim', '');
    setVal('lteRespCargo', 'sindico');
    show('lteRespForm', true);
  }
  function editarResp(r) {
    setVal('lteRespId', r.id);
    setVal('lteRespCargo', r.cargo || 'outro');
    setVal('lteRespNome', r.nome || '');
    setVal('lteRespTel', r.telefone || '');
    setVal('lteRespEmail', r.email || '');
    setVal('lteRespCpf', r.cpf || '');
    setVal('lteRespMandatoIni', (r.mandato_inicio || '').slice(0, 10));
    setVal('lteRespMandatoFim', (r.mandato_fim || '').slice(0, 10));
    show('lteRespForm', true);
  }
  function cancelarResp() { show('lteRespForm', false); }
  async function salvarResp() {
    const nome = $('lteRespNome').value.trim();
    if (!nome) return toast('Informe o nome', 'err');
    const r = await post('admin_resp_salvar', {
      id: parseInt($('lteRespId').value, 10) || 0,
      condominio_id: _detCond.id,
      cargo: $('lteRespCargo').value,
      nome,
      telefone: $('lteRespTel').value.trim(),
      email: $('lteRespEmail').value.trim(),
      cpf: $('lteRespCpf').value.trim(),
      mandato_inicio: $('lteRespMandatoIni').value || null,
      mandato_fim: $('lteRespMandatoFim').value || null,
    });
    if (r.error) return toast(r.error, 'err');
    toast('Responsável salvo', 'ok');
    cancelarResp();
    loadResp();
  }
  async function excluirResp(id) {
    if (!confirm('Excluir este responsável?')) return;
    const r = await post('admin_resp_excluir', { id });
    if (r.error) return toast(r.error, 'err');
    toast('Responsável excluído', 'ok');
    loadResp();
  }

  // Bombas
  let _bombasCache = [];

  async function loadBombas() {
    const box = $('lteBombaLista');
    box.innerHTML = '<div class="text-center py-2"><span class="spinner-border spinner-border-sm"></span></div>';
    const d = await api('admin_bomba_listar&condominio_id=' + _detCond.id);
    if (d.error) { box.innerHTML = `<div class="text-danger small">${esc(d.error)}</div>`; return; }
    const lista = d.bombas || [];
    _bombasCache = lista;
    if (!lista.length) { box.innerHTML = '<div class="small py-2" style="color:var(--txt3)">Nenhuma bomba cadastrada</div>'; return; }
    box.innerHTML = lista.map((b) => `
      <div class="d-flex justify-content-between align-items-start py-2" style="border-bottom:1px solid var(--rim)">
        <div style="min-width:0">
          <div class="fw-semibold" style="color:var(--txt)"><span class="badge text-bg-dark me-1">#${b.posicao}</span>${esc(b.descricao || 'Bomba')}</div>
          <div class="small" style="color:var(--txt3)">${esc([b.marca, b.modelo, b.potencia_cv ? b.potencia_cv + ' CV' : ''].filter(Boolean).join(' · ') || '—')}</div>
        </div>
        <div class="flex-shrink-0">
          ${b.foto_path ? `<a class="btn btn-sm btn-outline-info" href="api/?action=admin_bomba_foto_download&id=${b.id}" target="_blank" title="Foto"><i class="bi bi-image"></i></a>` : ''}
          <button type="button" class="btn btn-sm btn-outline-info" data-bomba-act="qr" data-bomba-id="${b.id}" title="QR Code"><i class="bi bi-qr-code"></i></button>
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bomba-act="edit" data-bomba-id="${b.id}" title="Editar"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger" data-bomba-act="del" data-bomba-id="${b.id}" title="Excluir"><i class="bi bi-trash"></i></button>
        </div>
      </div>`).join('');
  }
  function novoBomba() {
    ['lteBombaId', 'lteBombaDesc', 'lteBombaMarca', 'lteBombaModelo', 'lteBombaSerie', 'lteBombaPot', 'lteBombaCorr', 'lteBombaTensao', 'lteBombaAno'].forEach((i) => setVal(i, ''));
    setVal('lteBombaPos', '1');
    setVal('lteBombaSistema', '');
    $('lteBombaFoto').value = '';
    show('lteBombaForm', true);
  }
  function editarBomba(b) {
    setVal('lteBombaId', b.id);
    setVal('lteBombaPos', b.posicao || 1);
    setVal('lteBombaDesc', b.descricao || '');
    setVal('lteBombaMarca', b.marca || '');
    setVal('lteBombaModelo', b.modelo || '');
    setVal('lteBombaSerie', b.numero_serie || '');
    setVal('lteBombaPot', b.potencia_cv || '');
    setVal('lteBombaCorr', b.corrente_a || '');
    setVal('lteBombaTensao', b.tensao_v || '');
    setVal('lteBombaAno', b.ano_fabricacao || '');
    setVal('lteBombaSistema', b.sistema_codigo || '');
    $('lteBombaFoto').value = '';
    show('lteBombaForm', true);
  }
  function cancelarBomba() { show('lteBombaForm', false); }
  async function salvarBomba() {
    const fd = new FormData();
    fd.append('id', $('lteBombaId').value || 0);
    fd.append('condominio_id', _detCond.id);
    fd.append('posicao', $('lteBombaPos').value || 1);
    fd.append('sistema_codigo', $('lteBombaSistema').value);
    fd.append('descricao', $('lteBombaDesc').value.trim());
    fd.append('marca', $('lteBombaMarca').value.trim());
    fd.append('modelo', $('lteBombaModelo').value.trim());
    fd.append('numero_serie', $('lteBombaSerie').value.trim());
    fd.append('potencia_cv', $('lteBombaPot').value);
    fd.append('corrente_a', $('lteBombaCorr').value);
    fd.append('tensao_v', $('lteBombaTensao').value);
    fd.append('ano_fabricacao', $('lteBombaAno').value);
    fd.append('data_instalacao', '');
    fd.append('obs', '');
    const foto = $('lteBombaFoto').files[0];
    if (foto) fd.append('foto', foto);
    const headers = {};
    if (typeof _csrfToken === 'string' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
    let r;
    try { r = await fetch('api/?action=admin_bomba_salvar', { method: 'POST', credentials: 'include', headers, body: fd }).then((res) => res.json()); }
    catch (e) { return toast('Erro de conexão', 'err'); }
    if (r.error) return toast(r.error, 'err');
    toast('Bomba salva', 'ok');
    cancelarBomba();
    loadBombas();
  }
  async function excluirBomba(id) {
    if (!confirm('Excluir esta bomba?')) return;
    const r = await post('admin_bomba_excluir', { id });
    if (r.error) return toast(r.error, 'err');
    toast('Bomba excluída', 'ok');
    loadBombas();
  }

  // ── QR Code da bomba ─────────────────────────────────────────────────
  function getQrModal() {
    if (!_qrModal) _qrModal = new bootstrap.Modal($('lteBombaQrModal'));
    return _qrModal;
  }
  function qrFallbackImg(wrap, url) {
    _qrCanvas = null;
    wrap.innerHTML = '';
    const img = document.createElement('img');
    img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&qzone=1&data=' + encodeURIComponent(url);
    img.width = 220; img.height = 220;
    img.style.cssText = 'border-radius:8px;display:block';
    img.alt = 'QR Code';
    img.onerror = () => { wrap.innerHTML = `<div class="text-danger small">Erro ao gerar QR</div><div class="small mt-1" style="color:var(--txt3);word-break:break-all">${esc(url)}</div>`; };
    wrap.appendChild(img);
  }
  async function qrBomba(bombaId) {
    const b = _bombasCache.find((x) => Number(x.id) === Number(bombaId));
    const tituloPre = b ? (b.descricao || 'Bomba #' + b.posicao) : ('Bomba #' + bombaId);
    setText('lteBombaQrTitulo', 'QR Code — ' + tituloPre);
    const wrap = $('lteBombaQrWrap');
    wrap.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    setVal('lteBombaQrUrl', '');
    getQrModal().show();
    const d = await api('admin_bomba_qr&id=' + bombaId);
    if (!d.ok) { toast(d.error || 'Erro ao gerar QR', 'err'); bootstrap.Modal.getInstance($('lteBombaQrModal'))?.hide(); return; }
    if (d.bomba) {
      setText('lteBombaQrTitulo', 'QR Code — ' + (d.bomba.descricao || 'Bomba #' + (d.bomba.posicao || bombaId)));
    }
    _qrCtx = {
      url: d.url,
      titulo: d.bomba?.descricao || tituloPre,
      posicao: d.bomba?.posicao || b?.posicao || '',
      condNome: d.bomba?.cond_nome || _detCond?.nome || '',
      marca: d.bomba?.marca || b?.marca || '',
      modelo: d.bomba?.modelo || b?.modelo || '',
    };
    setVal('lteBombaQrUrl', d.url);
    if (typeof QRCode !== 'undefined') {
      wrap.innerHTML = '';
      const canvas = document.createElement('canvas');
      wrap.appendChild(canvas);
      _qrCanvas = canvas;
      try {
        QRCode.toCanvas(canvas, d.url, { width: 220, margin: 2, color: { dark: '#cdd8f0', light: '#071428' } },
          (err) => { if (err) qrFallbackImg(wrap, d.url); });
      } catch (e) { qrFallbackImg(wrap, d.url); }
    } else {
      qrFallbackImg(wrap, d.url);
    }
  }
  function copyQrUrl() {
    const url = $('lteBombaQrUrl').value;
    if (!url) return;
    navigator.clipboard.writeText(url).then(() => toast('Link copiado!', 'ok')).catch(() => toast('Não foi possível copiar', 'err'));
  }

  function qrImgParaEtiqueta(url, cb) {
    if (typeof QRCode !== 'undefined') {
      const c = document.createElement('canvas');
      QRCode.toCanvas(c, url, { width: 400, margin: 1, color: { dark: '#000000', light: '#ffffff' } }, (err) => {
        cb(err ? null : c.toDataURL('image/png'));
      });
      return;
    }
    cb('https://api.qrserver.com/v1/create-qr-code/?size=400x400&qzone=1&data=' + encodeURIComponent(url));
  }

  function printQrEtiqueta() {
    const url = $('lteBombaQrUrl').value;
    if (!url) return toast('Aguarde o QR carregar', 'err');
    const ctx = _qrCtx || {};
    const titulo = ctx.titulo || $('lteBombaQrTitulo').textContent.replace(/^QR Code —\s*/, '');
    const linha2 = [ctx.marca, ctx.modelo].filter(Boolean).join(' · ');
    const posTxt = ctx.posicao ? 'Bomba #' + ctx.posicao : '';

    qrImgParaEtiqueta(url, (imgSrc) => {
      if (!imgSrc) return toast('Erro ao gerar QR para impressão', 'err');
      const w = window.open('', '_blank', 'width=420,height=320');
      if (!w) return toast('Permita pop-ups para imprimir', 'err');
      w.document.write(`<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Etiqueta — ${esc(titulo)}</title>
<style>
  @page { size: 80mm 50mm; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #fff; color: #000; }
  body { font-family: Arial, Helvetica, sans-serif; }
  .etq {
    width: 80mm; height: 50mm;
    padding: 2.5mm 3mm;
    display: flex; flex-direction: row; align-items: center; gap: 2.5mm;
    overflow: hidden;
  }
  .etq__qr { flex-shrink: 0; width: 34mm; height: 34mm; display: flex; align-items: center; justify-content: center; }
  .etq__qr img { width: 34mm; height: 34mm; display: block; }
  .etq__info { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: center; }
  .etq__brand { font-size: 7pt; font-weight: 800; letter-spacing: .12em; color: #005fa3; text-transform: uppercase; }
  .etq__titulo { font-size: 9.5pt; font-weight: 700; line-height: 1.15; margin-top: .8mm; word-wrap: break-word; }
  .etq__pos { font-size: 7pt; font-weight: 600; color: #333; margin-top: .5mm; }
  .etq__sub { font-size: 6.5pt; color: #444; line-height: 1.2; margin-top: .6mm; word-wrap: break-word; }
  .etq__hint { font-size: 5.5pt; color: #666; margin-top: 1.2mm; line-height: 1.2; }
  @media print {
    html, body { width: 80mm; height: 50mm; }
    .etq { page-break-after: avoid; }
  }
</style></head><body>
  <div class="etq">
    <div class="etq__qr"><img src="${imgSrc}" alt="QR Code"></div>
    <div class="etq__info">
      <div class="etq__brand">AquaIOT</div>
      <div class="etq__titulo">${esc(titulo)}</div>
      ${posTxt ? `<div class="etq__pos">${esc(posTxt)}</div>` : ''}
      ${linha2 ? `<div class="etq__sub">${esc(linha2)}</div>` : ''}
      ${ctx.condNome ? `<div class="etq__sub">${esc(ctx.condNome)}</div>` : ''}
      <div class="etq__hint">Escaneie para abrir a ficha do equipamento</div>
    </div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},300);};<\/script>
</body></html>`);
      w.document.close();
    });
  }

  function init() {
    if (_carregado) { carregarStats(); carregarLista(); return; }
    _carregado = true;
    $('lteConBusca')?.addEventListener('input', (e) => setFiltro(e.target.value));
    $('lteConNovo')?.addEventListener('click', novo);
    $('lteConSalvar')?.addEventListener('click', salvar);
    $('lteConTipo')?.addEventListener('change', toggleTipo);
    $('lteConReajBtnPreview')?.addEventListener('click', reajustePreview);
    $('lteConReajAplicar')?.addEventListener('click', reajusteAplicar);
    $('lteConCalAtualizar')?.addEventListener('click', carregarCalendario);
    $('lteRespNovo')?.addEventListener('click', novoResp);
    $('lteRespSalvar')?.addEventListener('click', salvarResp);
    $('lteRespCancelar')?.addEventListener('click', cancelarResp);
    $('lteBombaNovo')?.addEventListener('click', novoBomba);
    $('lteBombaSalvar')?.addEventListener('click', salvarBomba);
    $('lteBombaCancelar')?.addEventListener('click', cancelarBomba);
    $('lteBombaLista')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-bomba-act]');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      const id = parseInt(btn.dataset.bombaId, 10);
      const act = btn.dataset.bombaAct;
      if (act === 'qr') qrBomba(id);
      else if (act === 'edit') { const b = _bombasCache.find((x) => Number(x.id) === id); if (b) editarBomba(b); }
      else if (act === 'del') excluirBomba(id);
    });
    $('lteConDetRelatorio')?.addEventListener('click', () => { if (_detCond) relatorio(_detCond.id); });
    $('lteBombaQrCopy')?.addEventListener('click', copyQrUrl);
    $('lteBombaQrPrintEtiqueta')?.addEventListener('click', printQrEtiqueta);
    carregarPlanos();
    carregarSistemas();
    carregarStats();
    carregarLista();
    carregarIndices();
  }

  window.LteCon = {
    init, setFiltro, novo, editar, excluir, salvar,
    detalhe, usarIndice, relatorio,
    editarResp, excluirResp, editarBomba, excluirBomba, qrBomba,
    carregarCalendario,
  };
})();
