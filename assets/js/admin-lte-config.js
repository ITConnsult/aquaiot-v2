/**
 * Piloto AdminLTE 4 — aba Configuração (sistema Monitron + labels I/O).
 * Porta admin-main.js (loadConfig, edit modal, backup, I/O labels).
 */
(function () {
  'use strict';

  const IO_DEFAULT_ENTRADAS = {
    0: { label: 'Sensor Fluxo / Poço', grupo: 'nivel', label0: 'Inativo', label1: 'Ativo', fault_when: null },
    1: { label: 'Energia / Falha Fase', grupo: 'sistema', label0: 'Falha', label1: 'OK', fault_when: 0 },
    2: { label: 'Quadro Manual', grupo: 'sistema', label0: '', label1: 'Manual', fault_when: null },
    3: { label: 'Quadro Auto', grupo: 'sistema', label0: '', label1: 'Auto', fault_when: null },
    4: { label: 'Relé 1 / Ar B1', grupo: 'bomba1', label0: 'Falha', label1: 'Normal', fault_when: 0 },
    5: { label: 'Relé 2 / Ar B2', grupo: 'bomba2', label0: 'Falha', label1: 'Normal', fault_when: 0 },
    6: { label: 'Sobrecarga B1', grupo: 'bomba1', label0: 'Normal', label1: 'Falha', fault_when: 1 },
    7: { label: 'Sobrecarga B2', grupo: 'bomba2', label0: 'Normal', label1: 'Falha', fault_when: 1 },
    10: { label: 'Relé 3 / Ar B3', grupo: 'bomba3', label0: 'Falha', label1: 'Normal', fault_when: 0 },
    11: { label: 'Sobrecarga B3', grupo: 'bomba3', label0: 'Normal', label1: 'Falha', fault_when: 1 },
  };

  let _carregado = false;
  let _subTab = 'sistema';
  let _codigoAtual = '';
  let configAtual = null;
  let calibracaoAtual = null;
  let _payloadConfirmado = null;
  let ioConfig = null;

  const $ = (id) => document.getElementById(id);

  function selMeta() {
    const sel = $('lteCfgSysSelect');
    if (!sel || sel.selectedIndex < 0) return { codigo: '', nome: '', local: '', localNome: '' };
    const opt = sel.options[sel.selectedIndex];
    return {
      codigo: sel.value,
      nome: opt?.dataset?.nome || '',
      local: opt?.dataset?.local || '',
      localNome: opt?.dataset?.localNome || '',
    };
  }

  async function carregarSistemas() {
    const sel = $('lteCfgSysSelect');
    if (!sel) return;
    const d = await api('admin_sistemas_monitron');
    const list = (d.sistemas || []).filter((s) => s.ativo !== false);
    sel.innerHTML = '<option value="">— Selecione um sistema —</option>'
      + list.map((s) => `<option value="${s.codigo}" data-local="${s.fk_local || ''}" data-nome="${esc(s.idtexto)}" data-local-nome="${esc(s.local_nome || '')}">${esc(s.idtexto)}${s.local_nome ? ' — ' + esc(s.local_nome) : ''}</option>`).join('');
  }

  function setSubTab(t, btn) {
    _subTab = t;
    ['sistema', 'labels'].forEach((n) => {
      const pane = $('lteCfgPane-' + n);
      const tabBtn = $('lteCfgTab-' + n);
      const on = n === t;
      if (pane) pane.classList.toggle('active', on);
      if (tabBtn) {
        tabBtn.classList.toggle('active', on);
        tabBtn.setAttribute('aria-selected', on ? 'true' : 'false');
      }
    });
    const badge = $('lteCfgTabBadge');
    if (badge) {
      const icon = t === 'labels' ? 'bi-tags' : 'bi-gear';
      const label = t === 'labels' ? 'Labels I/O' : 'Configuração do sistema';
      badge.innerHTML = `<i class="bi ${icon} me-1"></i>${label}`;
    }
    if (t === 'labels' && !ioConfig) loadIoConfig();
  }

  async function loadConfig(codigo) {
    codigo = codigo || $('lteCfgSysSelect')?.value;
    _codigoAtual = codigo || '';
    const el = $('lteCfgContent');
    if (!el) return;
    if (!codigo) {
      el.innerHTML = '<div class="lte-hist-empty"><div class="lte-hist-empty__icon"><i class="bi bi-gear"></i></div><div class="lte-hist-empty__title">Selecione um sistema</div><div class="lte-hist-empty__hint">Escolha um dispositivo Monitron para visualizar reservatórios, bombas e calibração.</div></div>';
      return;
    }
    el.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>';
    const d = await api('admin_config_get&codigo=' + codigo);
    if (d.error) { el.innerHTML = `<div class="alert alert-danger mb-0">${esc(d.error)}</div>`; return; }
    const cs = d.config_sistema ?? null;
    if (!cs) { el.innerHTML = '<div class="text-center py-4" style="color:var(--txt3)">Configuração não disponível.</div>'; return; }
    configAtual = cs.configuracao ?? (cs.habilitaBomba1 !== undefined || cs.manutencao !== undefined ? cs : null);
    calibracaoAtual = cs.calibracao ?? null;
    if (!configAtual) { el.innerHTML = '<div class="text-center py-4" style="color:var(--txt3)">Configuração não disponível.</div>'; return; }
    renderConfig(codigo, configAtual, calibracaoAtual);
  }

  function cfgCard(title, icon, rows) {
    return `<div class="lte-cfg-card"><div class="lte-cfg-card__hdr"><span class="lte-cfg-card__icon"><i class="bi bi-${icon}"></i></span>${title}</div><div class="lte-cfg-card__body">${rows}</div></div>`;
  }

  function cfgRow(lbl, val) {
    return `<div class="lte-cfg-row"><span class="lte-cfg-row__lbl">${lbl}</span><span class="lte-cfg-row__val">${val}</span></div>`;
  }

  function renderConfig(codigo, cfg, calib) {
    const meta = selMeta();
    const sup = cfg.reservatorioSuperior ?? {};
    const inf = cfg.reservatorioInferior ?? {};
    const tipoLabel = (t) => (t == '1' ? 'Cilíndrico' : 'Caixa');
    const bombaLabel = (v) => v === 'S'
      ? '<span class="badge text-bg-success">Habilitada</span>'
      : '<span class="badge text-bg-secondary">Desabilitada</span>';

    let html = `<div class="lte-cfg-sys-hdr">
      <span class="badge text-bg-primary"><i class="bi bi-cpu me-1"></i>${esc(meta.nome || codigo)}</span>
      ${meta.localNome ? `<span class="badge text-bg-dark border border-secondary-subtle"><i class="bi bi-geo-alt me-1"></i>${esc(meta.localNome)}</span>` : ''}
    </div>
    <div class="lte-cfg-grid">
      ${cfgCard('Reservatório Superior', 'droplet-half', [
        cfgRow('Nível máximo', (sup.nivelMaximo ?? '—') + '%'),
        cfgRow('Nível mínimo', (sup.nivelMinimo ?? '—') + '%'),
        cfgRow('Alarme', (sup.nivelAlarme ?? '—') + '%'),
        cfgRow('Tipo', tipoLabel(sup.tipo)),
        cfgRow('Raio / Lado A', (sup.raio ?? sup.medidaLadoA ?? '—') + ' cm'),
        cfgRow('Profundidade', (sup.profundidade ?? '—') + ' cm'),
      ].join(''))}
      ${cfgCard('Reservatório Inferior', 'droplet', [
        cfgRow('Nível máximo', (inf.nivelMaximo ?? '—') + '%'),
        cfgRow('Nível mínimo', (inf.nivelMinimo ?? '—') + '%'),
        cfgRow('Alarme', (inf.nivelAlarme ?? '—') + '%'),
        cfgRow('Tipo', tipoLabel(inf.tipo)),
        cfgRow('Raio / Lado A', (inf.raio ?? inf.medidaLadoA ?? '—') + ' cm'),
        cfgRow('Profundidade', (inf.profundidade ?? '—') + ' cm'),
      ].join(''))}
      ${cfgCard('Bombas & sistema', 'fan', [
        cfgRow('Bomba 1', bombaLabel(cfg.habilitaBomba1)),
        cfgRow('Bomba 2', bombaLabel(cfg.habilitaBomba2)),
        cfgRow('Bomba 3', bombaLabel(cfg.habilitaBomba3)),
        cfgRow('Intervalo envio', (cfg.intervaloEnvioStatus ?? '—') + ' min'),
      ].join(''))}`;

    if (calib) {
      html += cfgCard('Calibração', 'crosshair', [
        '<div class="lte-sec mt-0 mb-1"><i class="bi bi-arrow-up"></i> Superior</div>',
        cfgRow('Altura vazio (cm)', calib.reservatorioSuperior?.AlturaPtoCalibracaoZero ?? '—'),
        cfgRow('Sensor EA1 (zero)', calib.reservatorioSuperior?.VlrEntradaAnZero ?? '—'),
        cfgRow('Altura fundo (cm)', calib.reservatorioSuperior?.AlturaPtoCalibracao ?? '—'),
        cfgRow('Sensor EA1 (fundo)', calib.reservatorioSuperior?.ValorEntradaAnalogica ?? '—'),
        '<div class="lte-sec mb-1 mt-2"><i class="bi bi-arrow-down"></i> Inferior</div>',
        cfgRow('Altura vazio (cm)', calib.reservatorioInferior?.AlturaPtoCalibracaoZero ?? '—'),
        cfgRow('Sensor EA2 (zero)', calib.reservatorioInferior?.VlrEntradaAnZero ?? '—'),
        cfgRow('Altura fundo (cm)', calib.reservatorioInferior?.AlturaPtoCalibracao ?? '—'),
        cfgRow('Sensor EA2 (fundo)', calib.reservatorioInferior?.ValorEntradaAnalogica ?? '—'),
      ].join(''));
    }
    html += `</div>
    <div class="lte-cfg-actions">
      <button class="btn btn-sm btn-primary" onclick="LteCfg.openEditConfig()"><i class="bi bi-pencil me-1"></i>Editar configuração</button>
      <button class="btn btn-sm btn-outline-info" onclick="LteCfg.openBackup()"><i class="bi bi-download me-1"></i>Backup</button>
      <button class="btn btn-sm btn-outline-warning" onclick="LteCfg.openRestore()"><i class="bi bi-arrow-repeat me-1"></i>Restaurar</button>
    </div>`;

    $('lteCfgContent').innerHTML = html;
  }

  function openEditConfig() {
    if (!configAtual || !_codigoAtual) return toast('Carregue a configuração primeiro', 'err');
    const cfg = configAtual;
    const sup = cfg.reservatorioSuperior ?? {};
    const inf = cfg.reservatorioInferior ?? {};
    const manut = cfg.manutencao ?? {};
    const csup = calibracaoAtual?.reservatorioSuperior ?? {};
    const cinf = calibracaoAtual?.reservatorioInferior ?? {};
    const meta = selMeta();
    $('cfg_codigo').value = _codigoAtual;
    $('cfgSisNome').textContent = meta.nome || _codigoAtual;
    const set = (id, v) => { const el = $(id); if (el) el.value = v ?? ''; };
    set('cfg_sup_max', sup.nivelMaximo); set('cfg_sup_min', sup.nivelMinimo); set('cfg_sup_alarme', sup.nivelAlarme);
    set('cfg_sup_tipo', sup.tipo ?? '0'); set('cfg_sup_raio', sup.raio ?? sup.medidaLadoA); set('cfg_sup_ladob', sup.medidaLadoB); set('cfg_sup_prof', sup.profundidade);
    set('cfg_inf_max', inf.nivelMaximo); set('cfg_inf_min', inf.nivelMinimo); set('cfg_inf_alarme', inf.nivelAlarme);
    set('cfg_inf_tipo', inf.tipo ?? '0'); set('cfg_inf_raio', inf.raio ?? inf.medidaLadoA); set('cfg_inf_ladob', inf.medidaLadoB); set('cfg_inf_prof', inf.profundidade);
    set('cfg_bomba1', cfg.habilitaBomba1 ?? 'N'); set('cfg_bomba2', cfg.habilitaBomba2 ?? 'N'); set('cfg_bomba3', cfg.habilitaBomba3 ?? 'N');
    set('cfg_intervalo', cfg.intervaloEnvioStatus ?? '10');
    set('cfg_manut_b1', manut.periodoBomba1 ?? '0'); set('cfg_manut_b2', manut.periodoBomba2 ?? '0');
    set('cfg_manut_b3', manut.periodoBomba3 ?? '0'); set('cfg_manut_b4', manut.periodoBomba4 ?? '0'); set('cfg_manut_cx', manut.periodoCaixadagua ?? '0');
    set('calib_sup_zero', csup.VlrEntradaAnZero); set('calib_sup_ptzero', csup.AlturaPtoCalibracaoZero);
    set('calib_sup_val', csup.ValorEntradaAnalogica); set('calib_sup_pt', csup.AlturaPtoCalibracao);
    set('calib_inf_zero', cinf.VlrEntradaAnZero); set('calib_inf_ptzero', cinf.AlturaPtoCalibracaoZero);
    set('calib_inf_val', cinf.ValorEntradaAnalogica); set('calib_inf_pt', cinf.AlturaPtoCalibracao);
    $('cfg_full_json').value = JSON.stringify(cfg);
    $('cfg_calib_json').value = JSON.stringify(calibracaoAtual ?? {});
    switchCfgTab('reservatorios', document.querySelector('.cfg-tab-btn'));
    openModal('modalConfig');
  }

  function montarPayloadConfig() {
    const codigo = parseInt($('cfg_codigo').value, 10);
    const _orig = JSON.parse($('cfg_full_json').value || '{}');
    const { calibracao: _dc, configuracao: _df, ...original } = _orig;
    const sup = { ...(original.reservatorioSuperior ?? {}) };
    const inf = { ...(original.reservatorioInferior ?? {}) };
    const gv = (id) => $(id)?.value ?? '';
    sup.nivelMaximo = gv('cfg_sup_max'); sup.nivelMinimo = gv('cfg_sup_min'); sup.nivelAlarme = gv('cfg_sup_alarme');
    sup.tipo = gv('cfg_sup_tipo'); sup.raio = gv('cfg_sup_raio'); sup.medidaLadoA = gv('cfg_sup_raio');
    sup.medidaLadoB = gv('cfg_sup_ladob'); sup.profundidade = gv('cfg_sup_prof');
    inf.nivelMaximo = gv('cfg_inf_max'); inf.nivelMinimo = gv('cfg_inf_min'); inf.nivelAlarme = gv('cfg_inf_alarme');
    inf.tipo = gv('cfg_inf_tipo'); inf.raio = gv('cfg_inf_raio'); inf.medidaLadoA = gv('cfg_inf_raio');
    inf.medidaLadoB = gv('cfg_inf_ladob'); inf.profundidade = gv('cfg_inf_prof');
    const configuracao = {
      ...original,
      habilitaBomba1: gv('cfg_bomba1'), habilitaBomba2: gv('cfg_bomba2'), habilitaBomba3: gv('cfg_bomba3'),
      intervaloEnvioStatus: gv('cfg_intervalo'),
      manutencao: {
        periodoBomba1: gv('cfg_manut_b1'), periodoBomba2: gv('cfg_manut_b2'), periodoBomba3: gv('cfg_manut_b3'),
        periodoBomba4: gv('cfg_manut_b4'), periodoCaixadagua: gv('cfg_manut_cx'),
      },
      reservatorioSuperior: sup, reservatorioInferior: inf,
    };
    const calibracao = {
      reservatorioSuperior: {
        VlrEntradaAnZero: gv('calib_sup_zero'), AlturaPtoCalibracaoZero: gv('calib_sup_ptzero'),
        ValorEntradaAnalogica: gv('calib_sup_val'), AlturaPtoCalibracao: gv('calib_sup_pt'),
      },
      reservatorioInferior: {
        VlrEntradaAnZero: gv('calib_inf_zero'), AlturaPtoCalibracaoZero: gv('calib_inf_ptzero'),
        ValorEntradaAnalogica: gv('calib_inf_val'), AlturaPtoCalibracao: gv('calib_inf_pt'),
      },
    };
    const temCalibracao = Object.values(calibracao.reservatorioSuperior).some((v) => v !== '')
      || Object.values(calibracao.reservatorioInferior).some((v) => v !== '');
    const dataconfig = { configuracao };
    if (temCalibracao) dataconfig.calibracao = calibracao;
    return { codigo, dataconfig };
  }

  function previewConfig() {
    const { codigo, dataconfig } = montarPayloadConfig();
    _payloadConfirmado = { codigo, dataconfig };
    const preview = { status: 'PREVIEW', config_sistema: { calibracao: dataconfig.calibracao ?? '(mantida no dispositivo)', configuracao: dataconfig } };
    $('previewJsonContent').textContent = JSON.stringify(preview, null, 2);
    const avisos = [];
    if (dataconfig.configuracao?.habilitaBomba1 !== 'S' && dataconfig.configuracao?.habilitaBomba2 !== 'S') avisos.push('Nenhuma bomba habilitada');
    if (!dataconfig.configuracao?.reservatorioSuperior?.profundidade) avisos.push('Profundidade superior não definida');
    const divVal = $('previewJsonValidacao');
    if (divVal) divVal.innerHTML = avisos.length
      ? avisos.map((a) => `<div style="color:var(--amber)">⚠ ${esc(a)}</div>`).join('')
      : '<div style="color:var(--green)">✓ Payload completo</div>';
    openModal('modalPreviewJson');
  }

  async function confirmarEnvioConfig() {
    if (!_payloadConfirmado) return toast('Abra o Preview novamente', 'err');
    const { codigo, dataconfig } = _payloadConfirmado;
    closeModal('modalPreviewJson');
    const btn = $('btnSalvarConfig');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_config_update', { codigo, dataconfig });
    if (btn) { btn.disabled = false; btn.textContent = '💾 Salvar Configuração'; }
    _payloadConfirmado = null;
    if (r.ok) { toast(r.message || 'Configuração atualizada!', 'ok'); closeModal('modalConfig'); loadConfig(String(codigo)); }
    else toast(r.error || 'Erro ao salvar', 'err');
  }

  async function salvarConfig() {
    const { codigo, dataconfig } = montarPayloadConfig();
    const btn = $('btnSalvarConfig');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_config_update', { codigo, dataconfig });
    if (btn) { btn.disabled = false; btn.textContent = '💾 Salvar Configuração'; }
    if (r.ok) { toast(r.message || 'Configuração atualizada!', 'ok'); closeModal('modalConfig'); loadConfig(String(codigo)); }
    else toast(r.error || 'Erro ao salvar', 'err');
  }

  function copiarPreviewJson() {
    const txt = $('previewJsonContent')?.textContent || '';
    navigator.clipboard.writeText(txt).then(() => toast('JSON copiado!', 'ok')).catch(() => toast('Erro ao copiar', 'err'));
  }

  async function zerarBomba(num) {
    const codigo = parseInt($('cfg_codigo')?.value, 10);
    if (!codigo) return toast('Nenhum sistema selecionado', 'err');
    if (!confirm(`Zerar contadores da Bomba ${num}? Ação irreversível.`)) return;
    const r = await post('admin_zerar_bomba', { codigo, bomba: num });
    if (r.ok) { toast(`Bomba ${num} zerada`, 'ok'); loadConfig(String(codigo)); }
    else toast(r.error || 'Erro', 'err');
  }

  async function salvarCalibracao() {
    const codigo = parseInt($('cfg_codigo')?.value, 10);
    if (!codigo) return toast('Nenhum sistema selecionado', 'err');
    const gv = (id) => $(id)?.value ?? '';
    const calibracao = {
      reservatorioSuperior: { VlrEntradaAnZero: gv('calib_sup_zero'), AlturaPtoCalibracaoZero: gv('calib_sup_ptzero'), ValorEntradaAnalogica: gv('calib_sup_val'), AlturaPtoCalibracao: gv('calib_sup_pt') },
      reservatorioInferior: { VlrEntradaAnZero: gv('calib_inf_zero'), AlturaPtoCalibracaoZero: gv('calib_inf_ptzero'), ValorEntradaAnalogica: gv('calib_inf_val'), AlturaPtoCalibracao: gv('calib_inf_pt') },
    };
    const btn = $('btnSalvarCalib');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_calibracao_update', { codigo, calibracao });
    if (btn) { btn.disabled = false; btn.textContent = '🎯 Salvar Calibração'; }
    if (r.ok) { toast('Calibração salva!', 'ok'); loadConfig(String(codigo)); }
    else toast(r.error || 'Erro', 'err');
  }

  async function capturarAnalogica(target, field) {
    const codigo = parseInt($('cfg_codigo')?.value, 10);
    if (!codigo) return toast('Nenhum sistema selecionado', 'err');
    const d = await api('admin_sistema_status&codigo=' + codigo);
    if (d.error) return toast(d.error || 'Erro', 'err');
    const v1 = d.EntradaAnalogica1 ?? null;
    const v2 = d.EntradaAnalogica2 ?? null;
    const ts = d.data_update ? ` (${d.data_update})` : '';
    if (!target || target === 'sup') {
      if (v1 !== null) {
        if (!field || field === 'zero') $('calib_sup_zero').value = v1;
        if (!field || field === 'val') $('calib_sup_val').value = v1;
        const lbl = $('calib_sup_live'); if (lbl) lbl.textContent = v1 + ts;
      }
    }
    if (!target || target === 'inf') {
      if (v2 !== null) {
        if (!field || field === 'zero') $('calib_inf_zero').value = v2;
        if (!field || field === 'val') $('calib_inf_val').value = v2;
        const lbl = $('calib_inf_live'); if (lbl) lbl.textContent = v2 + ts;
      }
    }
    if (!target) toast('Valores capturados!', 'ok');
  }

  function switchCfgTab(tab, btn) {
    document.querySelectorAll('.cfg-tab-content').forEach((el) => { el.style.display = 'none'; });
    document.querySelectorAll('.cfg-tab-btn').forEach((b) => b.classList.remove('active'));
    const el = $('cfgtab-' + tab);
    if (el) el.style.display = '';
    if (btn) btn.classList.add('active');
  }

  function openBackup() {
    if (!configAtual) return toast('Carregue a configuração antes', 'err');
    const meta = selMeta();
    $('backup_codigo').value = _codigoAtual;
    $('backup_sis_nome').value = meta.nome;
    $('backup_local_nome').value = meta.localNome || '';
    $('backupSisNome').textContent = meta.nome;
    $('backup_nome').value = '';
    openModal('modalBackup');
  }

  async function salvarBackup() {
    const codigo = parseInt($('backup_codigo').value, 10);
    const nomeBackup = $('backup_nome').value.trim();
    if (!nomeBackup) return toast('Digite um nome para o backup', 'err');
    const btn = $('btnSalvarBackup');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const r = await post('admin_backup_salvar', {
      codigo, sistema_nome: $('backup_sis_nome').value, local_nome: $('backup_local_nome').value,
      nome_backup: nomeBackup, config_json: { configuracao: configAtual, calibracao: calibracaoAtual ?? null },
    });
    if (btn) { btn.disabled = false; btn.textContent = '💾 Salvar Backup'; }
    if (r.ok) { toast('Backup salvo!', 'ok'); closeModal('modalBackup'); }
    else toast(r.error || 'Erro', 'err');
  }

  async function openRestore() {
    const meta = selMeta();
    $('restore_codigo').value = _codigoAtual;
    $('restoreSisNome').textContent = meta.nome || _codigoAtual;
    $('restoreList').innerHTML = '<div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>';
    openModal('modalRestore');
    const d = await api('admin_backup_listar');
    const lista = d.backups ?? [];
    if (!lista.length) {
      $('restoreList').innerHTML = '<div class="text-center py-3" style="color:var(--txt3)">Nenhum backup salvo.</div>';
      return;
    }
    $('restoreList').innerHTML = lista.map((b) => `
      <div class="lte-inline-form mb-2 d-flex align-items-center justify-content-between gap-2">
        <div class="min-w-0">
          <div class="fw-semibold small">${esc(b.nome_backup)}</div>
          <div class="small" style="color:var(--txt3)">${esc(b.sistema_nome || 'Sistema #' + b.sistema_codigo)} · ${(b.criado_em + '').substring(0, 16).replace('T', ' ')}</div>
        </div>
        <div class="d-flex gap-1 flex-shrink-0">
          <button class="btn btn-sm btn-primary" onclick="LteCfg.confirmarRestore(${b.id},'${esc(b.nome_backup)}')">Restaurar</button>
          <button class="btn btn-sm btn-outline-danger" onclick="LteCfg.excluirBackup(${b.id},this)"><i class="bi bi-trash"></i></button>
        </div>
      </div>`).join('');
  }

  async function confirmarRestore(id, nome) {
    if (!confirm(`Restaurar backup "${nome}"? A configuração atual será substituída.`)) return;
    const destCodigo = parseInt($('restore_codigo').value, 10);
    const r = await post('admin_backup_restaurar', { id, destino_codigo: destCodigo });
    if (r.ok) { toast(r.message || 'Restaurado!', 'ok'); closeModal('modalRestore'); loadConfig(String(destCodigo)); }
    else toast(r.error || 'Erro', 'err');
  }

  async function excluirBackup(id, btn) {
    if (!confirm('Excluir este backup?')) return;
    btn.disabled = true;
    const r = await post('admin_backup_excluir', { id });
    if (r.ok) { btn.closest('.lte-inline-form')?.remove(); toast('Backup excluído', 'ok'); }
    else { btn.disabled = false; toast(r.error || 'Erro', 'err'); }
  }

  async function loadIoConfig() {
    const d = await api('io_config_get');
    if (d.config) ioConfig = d.config;
    renderIoConfigEditor();
  }

  function renderIoConfigEditor() {
    const el = $('lteIoConfigEditor');
    if (!el) return;
    const entradas = ioConfig?.entradas ?? IO_DEFAULT_ENTRADAS;
    const saidas = ioConfig?.saidas ?? { 0: { label: 'Bomba 1' }, 1: { label: 'Bomba 2' }, 2: { label: 'Bomba 3/4' } };
    const grupoOpts = ['sistema', 'bomba1', 'bomba2', 'bomba3', 'nivel']
      .map((g) => `<option value="${g}">${g}</option>`).join('');

    const entRows = Object.entries(entradas).sort((a, b) => parseInt(a[0], 10) - parseInt(b[0], 10)).map(([k, v]) => {
      const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
      const fwVal = fw === 0 ? '0' : fw === 1 ? '1' : '';
      return `<tr data-idx="${k}" data-tipo="entrada">
        <td class="font-monospace text-info small">${k}</td>
        <td><input type="text" class="form-control form-control-sm io-label-inp" value="${esc(v.label)}"></td>
        <td><input type="text" class="form-control form-control-sm io-l0-inp" value="${esc(v.label0 || '')}" placeholder="Valor 0"></td>
        <td><input type="text" class="form-control form-control-sm io-l1-inp" value="${esc(v.label1 || '')}" placeholder="Valor 1"></td>
        <td><select class="form-select form-select-sm io-grupo-sel">${grupoOpts.replace(`"${v.grupo}"`, `"${v.grupo}" selected`)}</select></td>
        <td><select class="form-select form-select-sm io-fw-sel"><option value="">—</option><option value="0"${fwVal === '0' ? ' selected' : ''}>Valor 0</option><option value="1"${fwVal === '1' ? ' selected' : ''}>Valor 1</option></select></td>
      </tr>`;
    }).join('');

    const saidaRows = Object.entries(saidas).sort((a, b) => parseInt(a[0], 10) - parseInt(b[0], 10)).map(([k, v]) => `
      <tr data-idx="${k}" data-tipo="saida">
        <td class="font-monospace text-info small">${k}</td>
        <td colspan="4"><input type="text" class="form-control form-control-sm io-label-inp" value="${esc(v.label)}"></td>
      </tr>`).join('');

    el.innerHTML = `
      <div class="lte-table-wrap mb-3">
        <div class="lte-manut-block__hdr">Entradas digitais</div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Idx</th><th>Label</th><th>Valor 0</th><th>Valor 1</th><th>Grupo</th><th>Falha</th></tr></thead>
            <tbody>${entRows}</tbody>
          </table>
        </div>
      </div>
      <div class="lte-table-wrap mb-3">
        <div class="lte-manut-block__hdr">Saídas digitais (bombas)</div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Idx</th><th colspan="4">Label</th></tr></thead>
            <tbody>${saidaRows}</tbody>
          </table>
        </div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-sm btn-primary" onclick="LteCfg.saveIoConfig()"><i class="bi bi-check-lg me-1"></i>Salvar labels</button>
        <button class="btn btn-sm btn-outline-secondary" onclick="LteCfg.resetIoConfig()"><i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar padrão</button>
      </div>`;
  }

  async function saveIoConfig() {
    const el = $('lteIoConfigEditor');
    if (!el) return;
    const config = { entradas: {}, saidas: {} };
    el.querySelectorAll('tr[data-idx]').forEach((row) => {
      const idx = row.dataset.idx;
      const tipo = row.dataset.tipo;
      const label = row.querySelector('.io-label-inp')?.value?.trim() || '';
      if (tipo === 'entrada') {
        const fwStr = row.querySelector('.io-fw-sel')?.value || '';
        config.entradas[idx] = {
          label, grupo: row.querySelector('.io-grupo-sel')?.value || 'sistema',
          label0: row.querySelector('.io-l0-inp')?.value?.trim() || '',
          label1: row.querySelector('.io-l1-inp')?.value?.trim() || '',
          fault_when: fwStr === '0' ? 0 : fwStr === '1' ? 1 : null,
        };
      } else {
        config.saidas[idx] = { label };
      }
    });
    const r = await post('admin_io_config_save', { config });
    if (r.ok) { ioConfig = config; toast('Labels salvas!', 'ok'); }
    else toast(r.error || 'Erro ao salvar', 'err');
  }

  async function resetIoConfig() {
    if (!confirm('Restaurar labels para o padrão Monitron?')) return;
    const r = await post('admin_io_config_save', { config: { entradas: IO_DEFAULT_ENTRADAS, saidas: { 0: { label: 'Bomba 1' }, 1: { label: 'Bomba 2' }, 2: { label: 'Bomba 3/4' } } } });
    if (r.ok) { ioConfig = r.config || null; await loadIoConfig(); toast('Padrão restaurado', 'ok'); }
    else toast(r.error || 'Erro', 'err');
  }

  function init() {
    if (!_carregado) {
      _carregado = true;
      $('lteCfgSysSelect')?.addEventListener('change', (e) => loadConfig(e.target.value));
      ['sistema', 'labels'].forEach((n) => {
        $('lteCfgTab-' + n)?.addEventListener('click', (e) => { e.preventDefault(); setSubTab(n); });
      });
    }
    carregarSistemas().then(() => loadConfig($('lteCfgSysSelect')?.value || ''));
  }

  window.LteCfg = {
    init, setSubTab, loadConfig, openEditConfig, openBackup, openRestore,
    confirmarRestore, excluirBackup, saveIoConfig, resetIoConfig,
  };

  window.switchCfgTab = switchCfgTab;
  window.previewConfig = previewConfig;
  window.confirmarEnvioConfig = confirmarEnvioConfig;
  window.salvarConfig = salvarConfig;
  window.copiarPreviewJson = copiarPreviewJson;
  window.zerarBomba = zerarBomba;
  window.salvarCalibracao = salvarCalibracao;
  window.capturarAnalogica = capturarAnalogica;
  window.salvarBackup = salvarBackup;
  window.loadConfig = loadConfig;
})();
