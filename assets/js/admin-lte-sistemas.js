/**
 * Piloto AdminLTE 4 — aba Sistemas (Monitron) migrada para componentes nativos.
 * Cobre as duas visões: "Por condomínio" (locais agrupados) e "Dispositivos" (lista plana).
 * Depende dos helpers globais de admin_lte.php: api, post, toast, esc.
 * Não altera produção — vive apenas no clone de homolog.
 */
(function () {
  'use strict';

  let _carregado = false;
  let _sistemas = [];
  let _filtro = '';
  let _view = 'condominio';
  let _scores = {};
  let _online = {};
  let _modal = null;
  let _atual = null;
  let _locModal = null;
  let _locAtual = null;
  let _polCache = [];
  let _polTabelaOk;

  const POL_LABELS = {
    wan_offline: 'Internet offline (WAN)',
    dados_sem_retorno: 'Sem dados (API)',
    dados_congelados: 'Dados congelados',
    sup_transbordo: 'Transbordo superior',
    inf_transbordo: 'Transbordo inferior',
    sup_ultrapassagem: 'Ultrapassagem sup.',
    sup_critico: 'Nível crítico sup.',
    sup_aviso: 'Aviso sup.',
    inf_ultrapassagem: 'Ultrapassagem inf.',
    inf_critico: 'Nível crítico inf.',
    inf_aviso: 'Aviso inf.',
    vazamento_noturno: 'Vazamento noturno',
    consumo_anomalo_diario: 'Consumo anômalo (dia)',
    bomba0_surto: 'Bomba 1 — surto', bomba0_falha: 'Bomba 1 — falha',
    bomba1_surto: 'Bomba 2 — surto', bomba1_falha: 'Bomba 2 — falha',
    bomba2_surto: 'Bomba 3 — surto', bomba2_falha: 'Bomba 3 — falha',
  };

  function setText(id, v) { const el = document.getElementById(id); if (el) el.textContent = v; }

  function dashUrl(s) {
    if (typeof aqDashHref === 'function') return aqDashHref(s.codigo, s.tiposistemaCodigo);
    const base = [11, 62].includes(Number(s.tiposistemaCodigo)) ? 'dashboard_nivel' : 'dashboard';
    return `${base}.php?sistema=${s.codigo}`;
  }

  function visiveis() {
    const f = _filtro.toLowerCase();
    if (!f) return _sistemas;
    return _sistemas.filter((s) =>
      String(s.idtexto || '').toLowerCase().includes(f) ||
      String(s.alias || '').toLowerCase().includes(f) ||
      String(s.local_nome || '').toLowerCase().includes(f) ||
      String(s.imei || '').toLowerCase().includes(f) ||
      String(s.codigo || '').includes(f));
  }

  function scoreCell(cod) {
    return `<span id="sisScore_${cod}" class="badge text-bg-dark">—</span>`;
  }
  function dotCell(cod) {
    return `<span id="sisDot_${cod}" class="lte-dot lte-dot--off" title="Verificando…"></span>`;
  }

  function rowSistema(s) {
    const nome = s.alias
      ? `<span style="color:var(--cyan);font-weight:600">${esc(s.alias)}</span> <span class="small" style="color:var(--txt3)">(${esc(s.idtexto)})</span>`
      : `<span style="font-weight:600;color:var(--txt)">${esc(s.idtexto || '—')}</span>`;
    const off = s.ativo === false
      ? ' <span class="badge text-bg-danger" style="font-size:.6rem">off</span>' : '';
    return `
      <td class="text-nowrap"><span class="lte-code">#${s.codigo}</span></td>
      <td>
        <div class="d-flex align-items-center gap-2">
          <span class="lte-sis-ic"><i class="bi bi-cpu"></i></span>
          <div>
            <div style="line-height:1.2">${nome}${off}</div>
            <div class="small" style="color:var(--txt3);font-family:'JetBrains Mono',monospace">${esc(s.imei || '—')}</div>
          </div>
        </div>
      </td>
      <td><span class="badge text-bg-secondary">${esc(s.tiposistemaNome || '—')}</span></td>
      <td class="text-center">${scoreCell(s.codigo)}</td>
      <td class="text-center">${dotCell(s.codigo)}</td>
      <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-info" href="${dashUrl(s)}" target="_blank" title="Dashboard"><i class="bi bi-graph-up"></i></a>
        <button class="btn btn-sm btn-outline-secondary" title="Configurar" onclick="LteSis.config(${s.codigo})"><i class="bi bi-gear"></i></button>
      </td>`;
  }

  function renderLista(rows) {
    if (!rows.length) return '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum sistema</td></tr>';
    return rows.map((s) => `<tr>${rowSistema(s)}</tr>`).join('');
  }

  function renderCondominio(rows) {
    const grupos = {};
    rows.forEach((s) => {
      const key = s.fk_local || '__sem';
      if (!grupos[key]) grupos[key] = { fk: s.fk_local || null, nome: s.local_nome || 'Sem condomínio', sistemas: [] };
      grupos[key].sistemas.push(s);
    });
    const lista = Object.values(grupos).sort((a, b) => a.nome.localeCompare(b.nome));
    if (!lista.length) return '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum sistema</td></tr>';
    return lista.map((g, i) => {
      const gid = 'gloc_' + i;
      const renBtn = g.fk
        ? `<button class="btn btn-sm btn-link p-0 ms-1 lte-grp__ren" title="Renomear condomínio" onclick="event.stopPropagation();LteSis.renomearLocal(${g.fk})"><i class="bi bi-pencil"></i></button>`
        : '';
      const head = `<tr class="lte-grp" onclick="LteSis.toggleGrupo('${gid}',this)">
        <td colspan="6">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-chevron-down lte-grp__chev"></i>
            <i class="bi bi-geo-alt" style="color:var(--cyan)"></i>
            <span class="lte-grp__nome">${esc(g.nome)}</span>
            <span class="badge text-bg-dark ms-1">${g.sistemas.length}</span>
            ${renBtn}
          </div>
        </td></tr>`;
      const body = g.sistemas.map((s) => `<tr class="${gid}">${rowSistema(s)}</tr>`).join('');
      return head + body;
    }).join('');
  }

  function render() {
    const tbody = document.getElementById('lteSisTbody');
    if (!tbody) return;
    const rows = visiveis();
    setText('lteSisCount', `${rows.length}`);
    tbody.innerHTML = _view === 'condominio' ? renderCondominio(rows) : renderLista(rows);
    aplicarScores();
    aplicarOnline();
  }

  function toggleGrupo(gid, headRow) {
    const linhas = document.querySelectorAll('#lteSisTbody .' + CSS.escape(gid));
    const chev = headRow.querySelector('.lte-grp__chev');
    const oculto = linhas.length && linhas[0].style.display === 'none';
    linhas.forEach((r) => { r.style.display = oculto ? 'table-row' : 'none'; });
    if (chev) chev.style.transform = oculto ? 'rotate(0)' : 'rotate(-90deg)';
  }

  function aplicarScores() {
    Object.entries(_scores).forEach(([cod, sc]) => {
      const el = document.getElementById('sisScore_' + cod);
      if (!el) return;
      const s = sc.score;
      const cls = s >= 80 ? 'text-bg-success' : s >= 60 ? 'text-bg-warning' : 'text-bg-danger';
      el.className = 'badge ' + cls;
      el.textContent = s;
    });
  }

  function aplicarOnline() {
    Object.entries(_online).forEach(([cod, on]) => {
      const el = document.getElementById('sisDot_' + cod);
      if (!el) return;
      el.className = 'lte-dot ' + (on ? 'lte-dot--on' : 'lte-dot--off');
      el.title = on ? 'Online' : 'Offline';
    });
  }

  async function carregarScores() {
    const codigos = _sistemas.map((s) => s.codigo).join(',');
    if (!codigos) return;
    const d = await api('admin_scores_get&codigos=' + codigos).catch(() => null);
    if (d && d.scores) { _scores = d.scores; aplicarScores(); }
  }

  async function carregarOnline() {
    const d = await api('admin_status_all').catch(() => null);
    if (d && d.status) {
      _online = d.status;
      const n = Object.values(_online).filter(Boolean).length;
      setText('lteSisKpiOnline', n);
      aplicarOnline();
    }
  }

  async function carregar() {
    const tbody = document.getElementById('lteSisTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando sistemas Monitron…</td></tr>';
    const d = await api('admin_sistemas_monitron');
    if (d.error) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`;
      return;
    }
    _sistemas = d.sistemas || [];
    const ativos = _sistemas.filter((s) => s.ativo !== false).length;
    const conds = new Set(_sistemas.map((s) => s.fk_local || '__sem')).size;
    setText('lteSisKpiTotal', _sistemas.length);
    setText('lteSisKpiAtivos', ativos);
    setText('lteSisKpiCond', conds);
    render();
    carregarScores();
    carregarOnline();
  }

  function setFiltro(v) { _filtro = v; render(); }

  function setView(v, btn) {
    _view = v;
    document.querySelectorAll('#lteSisViewToggle .btn').forEach((b) => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    render();
  }

  // ── Config (modal multi-aba) ─────────────────────────────────────────
  function getModal() {
    if (!_modal) _modal = new bootstrap.Modal(document.getElementById('lteSisModal'));
    return _modal;
  }
  const $ = (id) => document.getElementById(id);
  function setVal(id, v) { const el = $(id); if (el) el.value = (v ?? '') === null ? '' : (v ?? ''); }
  function setChk(id, v) { const el = $(id); if (el) el.checked = !!v; }
  function show(id, on) { const el = $(id); if (el) el.style.display = on ? '' : 'none'; }

  function toggleMcxForma() {
    const cil = $('lteSisFormaCil')?.checked;
    show('lteSisDimsRet', !cil);
    show('lteSisDimsCil', !!cil);
  }
  function toggleFichaComodato() {
    show('lteSisFichaComodato', $('lteSisFichaTipo')?.value === 'comodato');
  }

  function config(cod) {
    const s = _sistemas.find((x) => Number(x.codigo) === Number(cod));
    if (!s) return;
    _atual = s;
    setText('lteSisModalTitulo', s.alias || s.idtexto || ('#' + s.codigo));
    setText('lteSisModalSub', (s.local_nome || 'Sem condomínio') + ' · IMEI ' + (s.imei || '—'));

    // Geral
    setVal('lteSisNome', s.idtexto || '');
    setVal('lteSisAlias', s.alias || '');
    setChk('lteSisAtivo', s.ativo !== false);

    // Aba Hardware só para MCX/MDR (tiposistema 11/62)
    const isMcx = [11, 62].includes(Number(s.tiposistemaCodigo));
    show('lteSisTabHwLi', isMcx);

    // Ativa sempre a aba Geral ao abrir
    const tabGeral = document.querySelector('#lteSisModal .nav-link[data-bs-target="#lteSisPaneGeral"]');
    if (tabGeral && window.bootstrap) bootstrap.Tab.getOrCreateInstance(tabGeral).show();

    getModal().show();

    // Hardware (MCX)
    if (isMcx) carregarMcx(cod);
    // Alertas
    carregarAlertas(cod);
    // Ficha
    carregarFicha(cod);
  }

  async function carregarMcx(cod) {
    setText('lteSisHwTipo', '…'); setText('lteSisHwDevice', '…'); setText('lteSisHwAi01', '…');
    const d = await api('mcx_dispositivo_get&codigo=' + cod).catch(() => null);
    if (!d || d.error) return;
    const hwL = { mcx30: 'MCX-030', mdr: 'MDR', monitron: 'Monitron' };
    setText('lteSisHwTipo', hwL[d.tipo_hardware] || d.tipo_hardware || '—');
    setText('lteSisHwDevice', d.device_id || 'não vinculado');
    setText('lteSisHwAi01', d.ai01_atual != null ? d.ai01_atual : '—');
    setVal('lteSisMcxReserv', d.ai01_reservatorio || 'superior');
    setVal('lteSisMcxLabel', d.label_ai01 || '');
    setVal('lteSisMcxAlt1', d.cal_altura1); setVal('lteSisMcxVal1', d.cal_valor1);
    setVal('lteSisMcxAlt2', d.cal_altura2); setVal('lteSisMcxVal2', d.cal_valor2);
    setVal('lteSisMcxAltTot', d.reservatorio_altura);
    setChk('lteSisFormaCil', (d.reservatorio_forma || 'retangular') === 'cilindrico');
    setChk('lteSisFormaRet', (d.reservatorio_forma || 'retangular') !== 'cilindrico');
    setVal('lteSisMcxLadoA', d.reservatorio_lado_a); setVal('lteSisMcxLadoB', d.reservatorio_lado_b);
    setVal('lteSisMcxRaio', d.reservatorio_raio);
    toggleMcxForma();
  }

  async function refreshAi01() {
    if (!_atual) return;
    setText('lteSisHwAi01', '…');
    const d = await api('mcx_dispositivo_get&codigo=' + _atual.codigo).catch(() => null);
    setText('lteSisHwAi01', d && d.ai01_atual != null ? d.ai01_atual : '—');
  }

  async function carregarAlertas(cod) {
    const d = await api('admin_alertas_get&sistema=' + cod).catch(() => null);
    if (!d || d.error) return;
    setVal('lteSisAlSupWarn', d.nivel_sup_warn ?? 25);
    setVal('lteSisAlSupCrit', d.nivel_sup_crit ?? 15);
    setVal('lteSisAlInfWarn', d.nivel_inf_warn ?? 25);
    setVal('lteSisAlInfCrit', d.nivel_inf_crit ?? 15);
    setChk('lteSisAlVazNot', +d.vazamento_noturno_ativo !== 0);
    setVal('lteSisAlVazNotLh', d.vazamento_noturno_lh ?? 20);
    setChk('lteSisAlVazDia', +d.vazamento_diario_ativo !== 0);
    setVal('lteSisAlVazDiaFator', d.vazamento_diario_fator ?? 2.0);
    setChk('lteSisAlBomba', +d.bomba_falha_ativo !== 0);
    setChk('lteSisAlDados', +d.dados_parados_ativo !== 0);
    setChk('lteSisAlWan', +d.wan_offline_ativo !== 0);
    setVal('lteSisAlWanMin', d.wan_offline_duration_min ?? 10);
    show('lteSisAlWanSec', !!d.tem_mikrotik);
    setChk('lteSisAlManut', +d.manutencao_ativo !== 0);
    setVal('lteSisAlManutIni', d.manutencao_inicio ? d.manutencao_inicio.replace(' ', 'T').slice(0, 16) : '');
    setVal('lteSisAlManutFim', d.manutencao_fim ? d.manutencao_fim.replace(' ', 'T').slice(0, 16) : '');
    setVal('lteSisAlCapSup', d.capacidade_m3_sup ?? '');
    setVal('lteSisAlCapInf', d.capacidade_m3_inf ?? '');
    setVal('lteSisAlConsumo', d.consumo_diario_m3 ?? '');
    setVal('lteSisAlAutAviso', d.autonomia_aviso_h ?? 12);
    setVal('lteSisAlAutCrit', d.autonomia_critico_h ?? 6);
    populatePoliticas(d);
  }

  // ── Políticas & Padrões ──────────────────────────────────────────────
  function polRowDisabled(tr, dis) {
    tr.querySelectorAll('input.pol-ativo,input.pol-cd,input.pol-push,input.pol-wa').forEach((el) => { el.disabled = !!dis; });
    const sub = tr.nextElementSibling;
    if (sub && sub.classList.contains('lte-pol-tpl')) {
      sub.querySelectorAll('.pol-tit,.pol-corpo').forEach((el) => { el.disabled = !!dis; });
    }
  }

  function renderPoliticas() {
    const tb = $('lteSisPolTbody');
    if (!tb) return;
    tb.innerHTML = '';
    if (_polCache.length) {
      show('lteSisSalvarPol', true);
      _polCache.forEach((row) => {
        const herda = +row.herda_global === 1;
        const lab = POL_LABELS[row.tipo] || row.tipo;
        const cd = row.cooldown_min != null && row.cooldown_min !== '' ? row.cooldown_min : '';
        const tr = document.createElement('tr');
        tr.className = 'lte-pol-main';
        tr.dataset.tipo = row.tipo;
        tr.innerHTML =
          `<td class="small" style="color:var(--txt2)">${esc(lab)}</td>` +
          `<td class="text-center"><input type="checkbox" class="form-check-input pol-ativo" ${+row.ativo ? 'checked' : ''}></td>` +
          `<td><input type="number" min="0" max="10080" class="form-control form-control-sm pol-cd" value="${cd}" placeholder="—"></td>` +
          `<td class="text-center"><input type="checkbox" class="form-check-input pol-push" ${+row.push_ativo ? 'checked' : ''}></td>` +
          `<td class="text-center"><input type="checkbox" class="form-check-input pol-wa" ${+row.whatsapp_ativo ? 'checked' : ''}></td>` +
          `<td class="text-center"><input type="checkbox" class="form-check-input pol-herda" ${herda ? 'checked' : ''} title="Herdar do modelo global"></td>`;
        tb.appendChild(tr);
        const trT = document.createElement('tr');
        trT.className = 'lte-pol-tpl';
        trT.dataset.tipo = row.tipo;
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'lte-pol-tpl-cell';
        td.innerHTML =
          `<input type="text" maxlength="200" class="form-control form-control-sm mb-1 pol-tit" placeholder="Título opcional (máx. 200)">` +
          `<textarea rows="2" maxlength="2000" class="form-control form-control-sm pol-corpo" placeholder="Corpo opcional. Ex.: {nome} — WAN {offline_min} min"></textarea>`;
        trT.appendChild(td);
        tb.appendChild(trT);
        trT.querySelector('.pol-tit').value = row.titulo_template != null ? String(row.titulo_template) : '';
        trT.querySelector('.pol-corpo').value = row.corpo_template != null ? String(row.corpo_template) : '';
        const h = tr.querySelector('.pol-herda');
        h.addEventListener('change', () => polRowDisabled(tr, h.checked));
        polRowDisabled(tr, herda);
      });
      return;
    }
    show('lteSisSalvarPol', _polTabelaOk === true);
    if (_polTabelaOk === false) {
      tb.innerHTML = '<tr><td colspan="6" class="small py-2" style="color:var(--txt3)">A tabela <code>aq_alertas_politica</code> ainda não existe nesta base. Rode a migração do deploy e recarregue (Ctrl+F5).</td></tr>';
      return;
    }
    tb.innerHTML = '<tr><td colspan="6" class="text-center small py-2" style="color:var(--txt3)">Nenhuma política para exibir</td></tr>';
  }

  function populatePoliticas(d) {
    const def = d.alertas_defaults_globais;
    if (def) {
      setVal('lteSisDefCd', def.cooldown_min_padrao ?? 30);
      setVal('lteSisDefSupWarn', def.nivel_sup_warn ?? 25);
      setVal('lteSisDefSupCrit', def.nivel_sup_crit ?? 15);
      setVal('lteSisDefInfWarn', def.nivel_inf_warn ?? 25);
      setVal('lteSisDefInfCrit', def.nivel_inf_crit ?? 15);
    }
    let tOk = d.alertas_politicas_tabela_ok;
    if (tOk === 1 || tOk === '1') tOk = true;
    else if (tOk === 0 || tOk === '0') tOk = false;
    _polTabelaOk = tOk;
    _polCache = Array.isArray(d.alertas_politicas_efetivas) ? d.alertas_politicas_efetivas.slice() : [];
    renderPoliticas();
  }

  async function salvarDefaults() {
    const sw = parseInt($('lteSisDefSupWarn').value, 10), sc = parseInt($('lteSisDefSupCrit').value, 10);
    const iw = parseInt($('lteSisDefInfWarn').value, 10), ic = parseInt($('lteSisDefInfCrit').value, 10);
    if (sc >= sw) return toast('Crítico sup. deve ser menor que aviso sup.', 'err');
    if (ic >= iw) return toast('Crítico inf. deve ser menor que aviso inf.', 'err');
    const r = await post('admin_alertas_defaults_save', {
      cooldown_min_padrao: parseInt($('lteSisDefCd').value, 10) || 0,
      nivel_sup_warn: sw, nivel_sup_crit: sc, nivel_inf_warn: iw, nivel_inf_crit: ic,
    });
    if (r.error) return toast(r.error, 'err');
    toast('Padrões globais salvos', 'ok');
  }

  async function salvarPoliticas() {
    if (!_atual) return;
    const tb = $('lteSisPolTbody');
    if (!tb) return;
    const politicas = [];
    tb.querySelectorAll('tr.lte-pol-main[data-tipo]').forEach((tr) => {
      const tipo = tr.dataset.tipo;
      const herda = tr.querySelector('.pol-herda')?.checked;
      if (herda) { politicas.push({ tipo, herda_global: 1 }); return; }
      const cdIn = tr.querySelector('.pol-cd');
      const cd = cdIn && cdIn.value !== '' ? parseInt(cdIn.value, 10) : null;
      const sub = tr.nextElementSibling;
      let tit = '', corpo = '';
      if (sub && sub.classList.contains('lte-pol-tpl')) {
        tit = sub.querySelector('.pol-tit')?.value?.trim() ?? '';
        corpo = sub.querySelector('.pol-corpo')?.value?.trim() ?? '';
      }
      politicas.push({
        tipo,
        ativo: tr.querySelector('.pol-ativo')?.checked ? 1 : 0,
        cooldown_min: cd === null || Number.isNaN(cd) ? null : cd,
        push_ativo: tr.querySelector('.pol-push')?.checked ? 1 : 0,
        whatsapp_ativo: tr.querySelector('.pol-wa')?.checked ? 1 : 0,
        titulo_template: tit,
        corpo_template: corpo,
      });
    });
    const r = await post('admin_alertas_politicas_save', { sistema_codigo: _atual.codigo, politicas });
    if (r.error) return toast(r.error, 'err');
    toast('Políticas salvas', 'ok');
    const d = await api('admin_alertas_get&sistema=' + _atual.codigo);
    if (d && !d.error) populatePoliticas(d);
  }

  // ── Renomear condomínio (local) ──────────────────────────────────────
  function getLocModal() {
    if (!_locModal) _locModal = new bootstrap.Modal(document.getElementById('lteLocModal'));
    return _locModal;
  }
  function renomearLocal(fk) {
    const s = _sistemas.find((x) => Number(x.fk_local) === Number(fk));
    _locAtual = { fk, nome: s ? s.local_nome : '' };
    $('lteLocNome').value = _locAtual.nome || '';
    setText('lteLocModalSub', 'Código do local: #' + fk);
    getLocModal().show();
  }
  async function salvarLocal() {
    if (!_locAtual) return;
    const nome = $('lteLocNome').value.trim();
    if (!nome) return toast('Informe o nome', 'err');
    const r = await post('admin_local_alterar', { codigo: _locAtual.fk, nome });
    if (r.error) return toast(r.error, 'err');
    _sistemas.forEach((s) => { if (Number(s.fk_local) === Number(_locAtual.fk)) s.local_nome = nome; });
    toast(r.message || 'Condomínio renomeado', 'ok');
    getLocModal().hide();
    render();
  }

  async function carregarFicha(cod) {
    setVal('lteSisFichaLocal', ''); setVal('lteSisFichaData', ''); setVal('lteSisFichaMensal', '');
    setVal('lteSisFichaTipo', 'comodato'); setVal('lteSisFichaTempo', '2');
    const fileEl = $('lteSisFichaFile'); if (fileEl) fileEl.value = '';
    show('lteSisFichaContratoAtual', false);
    const d = await api('admin_ficha_get&sistema=' + cod).catch(() => null);
    if (d && d.ficha) {
      const f = d.ficha;
      setVal('lteSisFichaTipo', f.tipo || 'comodato');
      setVal('lteSisFichaLocal', f.localizacao || '');
      setVal('lteSisFichaTempo', f.tempo_anos || '2');
      setVal('lteSisFichaData', f.data_instalacao || '');
      setVal('lteSisFichaMensal', f.mensalidade ? parseFloat(f.mensalidade).toFixed(2).replace('.', ',') : '');
      if (f.contrato_nome) {
        const el = $('lteSisFichaContratoAtual');
        el.innerHTML = `<i class="bi bi-paperclip"></i> <a href="api/?action=admin_ficha_contrato_download&sistema=${cod}" target="_blank" style="color:var(--cyan)">${esc(f.contrato_nome)}</a>`;
        el.style.display = '';
      }
    }
    toggleFichaComodato();
  }

  // ── Savers ───────────────────────────────────────────────────────────
  async function salvarGeral() {
    if (!_atual) return;
    const alias = $('lteSisAlias').value.trim();
    const ativo = $('lteSisAtivo').checked ? 1 : 0;
    const r1 = await post('admin_sistema_alias_save', { codigo: _atual.codigo, alias });
    if (r1.error) return toast(r1.error, 'err');
    const r2 = await post('admin_sistema_ativo_save', { codigo: _atual.codigo, ativo });
    if (r2.error) return toast(r2.error, 'err');
    _atual.alias = alias || null;
    _atual.ativo = !!ativo;
    toast('Geral salvo', 'ok');
    setText('lteSisModalTitulo', _atual.alias || _atual.idtexto);
    setText('lteSisKpiAtivos', _sistemas.filter((s) => s.ativo !== false).length);
    render();
  }

  async function renomear() {
    if (!_atual) return;
    const nome = $('lteSisNome').value.trim();
    if (!nome) return toast('Informe o novo nome', 'err');
    const r = await post('admin_sistema_alterar', { codigo: _atual.codigo, nome });
    if (r.error) return toast(r.error, 'err');
    _atual.idtexto = nome;
    toast(r.message || 'Sistema renomeado', 'ok');
    render();
  }

  async function salvarMcx() {
    if (!_atual) return;
    const fv = (id) => { const v = $(id)?.value; return v !== '' && v != null ? v : null; };
    const r = await post('mcx_dispositivo_save', {
      sistema_codigo: _atual.codigo,
      ai01_reservatorio: $('lteSisMcxReserv').value,
      label_ai01: $('lteSisMcxLabel').value.trim(),
      cal_altura1: fv('lteSisMcxAlt1'), cal_valor1: fv('lteSisMcxVal1'),
      cal_altura2: fv('lteSisMcxAlt2'), cal_valor2: fv('lteSisMcxVal2'),
      reservatorio_altura: fv('lteSisMcxAltTot'),
      reservatorio_forma: document.querySelector('input[name="lteSisMcxForma"]:checked')?.value || 'retangular',
      reservatorio_lado_a: fv('lteSisMcxLadoA'), reservatorio_lado_b: fv('lteSisMcxLadoB'),
      reservatorio_raio: fv('lteSisMcxRaio'),
    });
    if (r.error) return toast(r.error, 'err');
    toast('Calibração MCX salva', 'ok');
  }

  async function salvarAlertas() {
    if (!_atual) return;
    const sw = parseInt($('lteSisAlSupWarn').value), sc = parseInt($('lteSisAlSupCrit').value);
    const iw = parseInt($('lteSisAlInfWarn').value), ic = parseInt($('lteSisAlInfCrit').value);
    if (sc >= sw) return toast('Crítico Superior deve ser menor que Atenção Superior', 'err');
    if (ic >= iw) return toast('Crítico Inferior deve ser menor que Atenção Inferior', 'err');
    const r = await post('admin_alertas_save', {
      sistema_codigo: _atual.codigo,
      nivel_sup_warn: sw, nivel_sup_crit: sc, nivel_inf_warn: iw, nivel_inf_crit: ic,
      vazamento_noturno_ativo: $('lteSisAlVazNot').checked ? 1 : 0,
      vazamento_noturno_lh: parseInt($('lteSisAlVazNotLh').value) || 20,
      vazamento_diario_ativo: $('lteSisAlVazDia').checked ? 1 : 0,
      vazamento_diario_fator: parseFloat($('lteSisAlVazDiaFator').value) || 2.0,
      bomba_falha_ativo: $('lteSisAlBomba').checked ? 1 : 0,
      wan_offline_ativo: $('lteSisAlWan').checked ? 1 : 0,
      wan_offline_duration_min: parseInt($('lteSisAlWanMin').value) || 10,
      manutencao_ativo: $('lteSisAlManut').checked ? 1 : 0,
      manutencao_inicio: $('lteSisAlManutIni').value || null,
      manutencao_fim: $('lteSisAlManutFim').value || null,
      dados_parados_ativo: $('lteSisAlDados').checked ? 1 : 0,
      capacidade_m3_sup: $('lteSisAlCapSup').value || null,
      capacidade_m3_inf: $('lteSisAlCapInf').value || null,
      consumo_diario_m3: $('lteSisAlConsumo').value || null,
      autonomia_aviso_h: $('lteSisAlAutAviso').value || 12,
      autonomia_critico_h: $('lteSisAlAutCrit').value || 6,
    });
    if (r.error) return toast(r.error, 'err');
    toast('Alertas salvos', 'ok');
  }

  async function salvarFicha() {
    if (!_atual) return;
    const local = $('lteSisFichaLocal').value.trim();
    if (!local) return toast('Informe a localização do equipamento', 'err');
    const tipo = $('lteSisFichaTipo').value;
    const fd = new FormData();
    fd.append('sistema_codigo', _atual.codigo);
    fd.append('tipo', tipo);
    fd.append('localizacao', local);
    fd.append('data_instalacao', $('lteSisFichaData').value);
    fd.append('mensalidade', $('lteSisFichaMensal').value.trim());
    if (tipo === 'comodato') {
      fd.append('tempo_anos', $('lteSisFichaTempo').value);
      const file = $('lteSisFichaFile').files[0];
      if (file) fd.append('contrato', file);
    }
    try {
      const headers = {};
      if (typeof _csrfToken === 'string' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
      const r = await fetch('api/?action=admin_ficha_save', { method: 'POST', credentials: 'include', headers, body: fd }).then((res) => res.json());
      if (r.error) return toast(r.error, 'err');
      toast('Ficha salva', 'ok');
      carregarFicha(_atual.codigo);
    } catch (e) { toast('Erro de conexão', 'err'); }
  }

  function init() {
    if (_carregado) { carregar(); return; }
    _carregado = true;
    $('lteSisBusca')?.addEventListener('input', (e) => setFiltro(e.target.value));
    $('lteSisSalvar')?.addEventListener('click', salvarGeral);
    $('lteSisRenomear')?.addEventListener('click', renomear);
    $('lteSisSalvarMcx')?.addEventListener('click', salvarMcx);
    $('lteSisSalvarAlertas')?.addEventListener('click', salvarAlertas);
    $('lteSisSalvarFicha')?.addEventListener('click', salvarFicha);
    $('lteSisSalvarDefaults')?.addEventListener('click', salvarDefaults);
    $('lteSisSalvarPol')?.addEventListener('click', salvarPoliticas);
    $('lteSisHwRefresh')?.addEventListener('click', refreshAi01);
    $('lteSisFormaRet')?.addEventListener('change', toggleMcxForma);
    $('lteSisFormaCil')?.addEventListener('change', toggleMcxForma);
    $('lteSisFichaTipo')?.addEventListener('change', toggleFichaComodato);
    $('lteLocSalvar')?.addEventListener('click', salvarLocal);
    carregar();
  }

  window.LteSis = { init, setView, setFiltro, config, toggleGrupo, renomearLocal };
})();
