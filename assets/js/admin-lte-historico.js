/**
 * Piloto AdminLTE 4 — aba Histórico (nível/sensores + alertas disparados).
 * Porta a lógica de admin-after-chart.js com IDs lte* e shell padronizado.
 * Depende: Chart.js, api, post, toast, esc, _csrfToken.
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

  const TAB_LABELS = { nivel: 'Nível & sensores', alertas: 'Alertas disparados' };
  const TAB_BADGE_ICON = { nivel: 'bi-graph-up', alertas: 'bi-exclamation-triangle' };
  const ALERT_TIPO_LABELS = {
    sup_critico: 'Sup Crítico', sup_aviso: 'Sup abaixo do mínimo', sup_ultrapassagem: 'Sup >100%',
    inf_critico: 'Inf Crítico', inf_aviso: 'Inf abaixo do mínimo', inf_ultrapassagem: 'Inf >100%',
    sup_transbordo: 'Sup Transbordo', inf_transbordo: 'Inf Transbordo',
    vazamento_noturno: 'Vazamento Noturno', consumo_anomalo_diario: 'Consumo Anômalo',
    dados_sem_retorno: 'Sem Retorno', dados_congelados: 'Dados Congelados', wan_offline: 'WAN Offline',
  };

  let _carregado = false;
  let _hTab = 'nivel';
  let _chartsInited = false;
  let _alertInited = false;
  let _sistemas = [];
  let _entradasMap = {};
  let _entradasIdx = [];
  let _histRaw = [];
  let _alertData = [];
  let _alertNaoVis = 0;

  let _cNivel = null, _cVolume = null, _cHid = null, _cBombas = null, _cVazao = null, _cRede = null;

  const $ = (id) => document.getElementById(id);
  function show(id, on) { const el = $(id); if (el) el.style.display = on ? '' : 'none'; }
  function setText(id, v) { const el = $(id); if (el) el.textContent = v; }

  const H_PAD = (v) => String(v).padStart(2, '0');
  const H_FMT = (d) => `${d.getFullYear()}-${H_PAD(d.getMonth() + 1)}-${H_PAD(d.getDate())}T${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`;

  function buildEntradasMap(src) {
    _entradasMap = {};
    Object.entries(src || IO_DEFAULT_ENTRADAS).forEach(([k, v]) => {
      const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
      _entradasMap[parseInt(k, 10)] = { label: v.label, grupo: v.grupo, label0: v.label0 || '', label1: v.label1 || '', fault_when: fw };
    });
    _entradasIdx = Object.keys(_entradasMap).map(Number).sort((a, b) => a - b);
  }

  async function carregarSistemas() {
    const d = await api('admin_sistemas_monitron');
    _sistemas = (d.sistemas || []).filter((s) => s.ativo !== false);
    const optSel = '<option value="">— Selecione —</option>';
    const optTodos = '<option value="0">— Todos —</option>';
    const opts = optSel + _sistemas.map((s) => {
      const lbl = (s.local_nome ? esc(s.local_nome) + ' — ' : '') + esc(s.idtexto || ('Sistema #' + s.codigo));
      return `<option value="${s.codigo}">${lbl}</option>`;
    }).join('');
    if ($('lteHistSys')) $('lteHistSys').innerHTML = opts;
    const alertSel = $('lteHAlertSys');
    if (alertSel) {
      alertSel.innerHTML = optTodos + _sistemas.map((s) => {
        const lbl = s.alias || s.local_nome || s.idtexto || s.codigo;
        return `<option value="${s.codigo}">${esc(lbl)}</option>`;
      }).join('');
    }
  }

  // ── Sub-abas ─────────────────────────────────────────────────────────
  function setHTab(t) {
    _hTab = t;
    ['nivel', 'alertas'].forEach((n) => {
      const tabBtn = $('lteHTab-' + n);
      const pane = $('lteHPane-' + n);
      const on = n === t;
      if (tabBtn) {
        tabBtn.classList.toggle('active', on);
        tabBtn.setAttribute('aria-selected', on ? 'true' : 'false');
      }
      if (pane) {
        if (on) {
          pane.classList.remove('active');
          void pane.offsetWidth;
          pane.classList.add('active');
        } else {
          pane.classList.remove('active');
        }
      }
    });
    const badge = $('lteHistTabBadge');
    if (badge) {
      badge.innerHTML = `<i class="bi ${TAB_BADGE_ICON[t] || 'bi-calendar3'} me-1"></i>${esc(TAB_LABELS[t] || t)}`;
    }
    if (t === 'alertas') initAlertTab();
  }

  function setHistInfo(html) {
    const el = $('lteHistInfo');
    if (!el) return;
    el.innerHTML = `<i class="bi bi-info-circle" style="opacity:.6"></i><span>${html}</span>`;
  }

  function setPeriodo(p) {
    const now = new Date();
    let ini, fim = new Date(now);
    if (p === 'hoje') { ini = new Date(now); ini.setHours(0, 0, 0, 0); }
    else if (p === 'ontem') {
      ini = new Date(now); ini.setDate(ini.getDate() - 1); ini.setHours(0, 0, 0, 0);
      fim = new Date(now); fim.setDate(fim.getDate() - 1); fim.setHours(23, 59, 0, 0);
    } else if (p === '7dias') { ini = new Date(now); ini.setDate(ini.getDate() - 6); ini.setHours(0, 0, 0, 0); }
    else if (p === 'mes') { ini = new Date(now.getFullYear(), now.getMonth(), 1); }
    setVal('lteHistDtIni', H_FMT(ini));
    setVal('lteHistDtFim', H_FMT(fim));
    document.querySelectorAll('[data-lte-period]').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.ltePeriod === p);
    });
  }
  function setVal(id, v) { const el = $(id); if (el) el.value = v; }

  function autoResolution(diffMs) {
    if (diffMs <= 12 * 3600000) return 5;
    if (diffMs <= 3 * 86400000) return 15;
    if (diffMs <= 14 * 86400000) return 60;
    return 180;
  }

  function groupByTime(raw, resMin) {
    const ms = resMin * 60000;
    const buckets = {};
    raw.forEach((r) => {
      const t = Math.floor(new Date(r.data_update).getTime() / ms) * ms;
      if (!buckets[t]) buckets[t] = [];
      buckets[t].push(r);
    });
    return Object.entries(buckets).sort((a, b) => a[0] - b[0]).map(([ts, group]) => {
      const mid = group[Math.floor(group.length / 2)];
      return { ...mid, _ts: parseInt(ts, 10) };
    });
  }

  function insertGaps(pts, resMin) {
    const threshold = resMin * 3 * 60000;
    const labels = [], data = { nSup: [], nInf: [], vSup: [], vInf: [], hid: [], vaz1: [], vaz2: [] };
    const pumps = [[], [], []];
    const entradas = {};
    _entradasIdx.forEach((i) => { entradas[i] = []; });
    const isMulti = pts.length > 0 && ((pts[pts.length - 1]._ts - pts[0]._ts) > 86400000);

    pts.forEach((r, i) => {
      if (i > 0 && (r._ts - pts[i - 1]._ts) > threshold) {
        labels.push('');
        Object.keys(data).forEach((k) => data[k].push(null));
        pumps.forEach((p) => p.push(null));
        _entradasIdx.forEach((idx) => entradas[idx].push(null));
      }
      const d = new Date(r.data_update);
      labels.push(isMulti
        ? `${H_PAD(d.getDate())}/${H_PAD(d.getMonth() + 1)} ${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
        : `${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`);
      const s = r.status || {};
      data.nSup.push(parseFloat(s.nivelPrcTanqueSuperior ?? null));
      data.nInf.push(parseFloat(s.nivelPrcTanqueInferior ?? null));
      data.vSup.push(parseFloat(s.volumeNivelTanqueSuperior ?? null));
      data.vInf.push(parseFloat(s.volumeNivelTanqueInferior ?? null));
      data.hid.push(parseFloat(s.hidrometro1 ?? null));
      data.vaz1.push(parseFloat(s.vazaoLitroDiaH1 ?? null));
      data.vaz2.push(parseFloat(s.vazaoLitroDiaH2 ?? null));
      try {
        const saidas = JSON.parse(s.saidasDigitais || '[0,0,0]');
        for (let p = 0; p < 3; p++) pumps[p].push(saidas[p] ?? 0);
      } catch { for (let p = 0; p < 3; p++) pumps[p].push(null); }
      try {
        const ent = JSON.parse(s.entradasDigitais || '[]');
        _entradasIdx.forEach((idx) => entradas[idx].push(ent[idx] ?? null));
      } catch { _entradasIdx.forEach((idx) => entradas[idx].push(null)); }
    });
    return { labels, data, pumps, entradas };
  }

  function detectAnomalias(labels, nSup, nInf) {
    const anomSup = nSup.map(() => null);
    const anomInf = nInf.map(() => null);
    let count = 0;
    for (let i = 1; i < nSup.length; i++) {
      if (nSup[i] !== null && nSup[i - 1] !== null && (nSup[i - 1] - nSup[i]) >= 8) { anomSup[i] = nSup[i]; count++; }
      if (nInf[i] !== null && nInf[i - 1] !== null && (nInf[i - 1] - nInf[i]) >= 8) { anomInf[i] = nInf[i]; count++; }
    }
    return { anomSup, anomInf, count };
  }

  function chartBase() {
    const gc = 'rgba(255,255,255,.04)', tc = 'rgba(255,255,255,.25)';
    return {
      responsive: true, maintainAspectRatio: false, animation: false, spanGaps: false,
      plugins: { legend: { labels: { color: tc, font: { size: 10 }, boxWidth: 12 } } },
      scales: {
        x: { ticks: { color: tc, font: { size: 9, family: 'JetBrains Mono' }, maxTicksLimit: 14, maxRotation: 0 }, grid: { color: gc } },
        y: { ticks: { color: tc, font: { size: 9 } }, grid: { color: gc } },
      },
    };
  }

  function initCharts() {
    if (_chartsInited || typeof Chart === 'undefined') return;
    _chartsInited = true;
    const base = chartBase();
    _cNivel = new Chart($('lteHistChartNivel'), { type: 'line', data: { labels: [], datasets: [] }, options: base });
    _cVolume = new Chart($('lteHistChartVolume'), { type: 'line', data: { labels: [], datasets: [] }, options: base });
    _cHid = new Chart($('lteHistChartHid'), { type: 'line', data: { labels: [], datasets: [] }, options: base });
    const bombasOpt = chartBase();
    bombasOpt.scales.y = { ...bombasOpt.scales.y, min: -0.1, max: 1.1, ticks: { ...bombasOpt.scales.y.ticks, callback: (v) => (v === 1 ? 'Ligada' : v === 0 ? 'Deslig.' : ''), stepSize: 1 } };
    _cBombas = new Chart($('lteHistChartBombas'), { type: 'line', data: { labels: [], datasets: [] }, options: bombasOpt });
    _cVazao = new Chart($('lteHistChartVazao'), { type: 'line', data: { labels: [], datasets: [] }, options: base });
    const redeOpt = chartBase();
    const tc = 'rgba(255,255,255,.25)', gc = 'rgba(255,255,255,.04)';
    redeOpt.scales.yLat = { type: 'linear', position: 'left', ticks: { color: tc, font: { size: 9 }, callback: (v) => v + 'ms' }, grid: { color: gc }, title: { display: true, text: 'Latência', color: tc, font: { size: 9 } } };
    redeOpt.scales.yWan = { type: 'linear', position: 'right', min: -0.1, max: 1.1, ticks: { color: tc, font: { size: 9 }, callback: (v) => (v === 1 ? 'UP' : v === 0 ? 'DOWN' : ''), stepSize: 1 }, grid: { drawOnChartArea: false } };
    delete redeOpt.scales.y;
    _cRede = new Chart($('lteHistChartRede'), { type: 'line', data: { labels: [], datasets: [] }, options: redeOpt });
  }

  function renderHistKpis(kpis) {
    const el = $('lteHistKpis');
    if (!el) return;
    el.style.display = 'grid';
    el.innerHTML = kpis.map((k) => `
      <div class="lte-hist-kpi" style="--kpi-accent:${k.color}">
        <div class="lte-hist-kpi__label">${esc(k.label)}</div>
        <div class="lte-hist-kpi__val" style="color:${k.color}">${esc(String(k.val))}</div>
        ${k.sub ? `<div class="lte-hist-kpi__sub">${esc(k.sub)}</div>` : ''}
      </div>`).join('');
  }

  async function buscarHistorico() {
    initCharts();
    const codigo = $('lteHistSys')?.value;
    const dtini = $('lteHistDtIni')?.value;
    const dtfim = $('lteHistDtFim')?.value;
    if (!codigo || !dtini || !dtfim) { toast('Preencha sistema e período.', 'err'); return; }

    const btn = $('lteHistBuscar');
    const diffMs = new Date(dtfim) - new Date(dtini);
    const diffH = diffMs / 3600000;
    const diffDias = diffMs / 86400000;
    const selRes = $('lteHistResolucao')?.value || 'auto';
    const resMin = selRes === 'auto' ? autoResolution(diffMs) : parseInt(selRes, 10);

    if (diffDias > 92) { toast('Período máximo permitido é 3 meses (92 dias).', 'err'); return; }
    if (diffH > 48 && !confirm(`Período de ${Math.round(diffDias)} dias com resolução ${resMin}min pode demorar.\n\nContinuar?`)) return;

    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    setHistInfo(diffH > 12 ? 'Aguarde, baixando dados…' : 'Consultando API…');

    try {
      const payload = { codigo: parseInt(codigo, 10), dtini: dtini + ':00', dtfim: dtfim + ':59', resolucao: resMin };
      const hdrs = { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken };
      const [res, redeRes] = await Promise.all([
        fetch('api/?action=nivel_historico', { method: 'POST', credentials: 'include', headers: hdrs, body: JSON.stringify(payload) }),
        fetch('api/?action=rede_historico', { method: 'POST', credentials: 'include', headers: hdrs, body: JSON.stringify(payload) }).catch(() => null),
      ]);
      const json = await res.json();
      const redeJson = redeRes ? await redeRes.json().catch(() => null) : null;
      if (!res.ok) { toast('Erro ' + res.status + ' ao buscar histórico.', 'err'); return; }

      _histRaw = json.data ?? [];
      if (!_histRaw.length) { toast('Nenhum dado no período.', 'err'); return; }

      const pts = groupByTime(_histRaw, resMin);
      const cacheInfo = json._cache ?? {};
      const cacheTag = cacheInfo.hit
        ? `<span style="color:#00e676;font-weight:700">● cache</span> · ${(cacheInfo.criado_em || '').substring(0, 16).replace('T', ' ')}`
        : `<span style="color:#ffd600;font-weight:700">● ao vivo</span> · ${cacheInfo.registros ?? 0} brutos`;
      if ($('lteHistInfo')) $('lteHistInfo').innerHTML = `<i class="bi bi-hdd-network" style="opacity:.6;color:var(--cyan)"></i><span>${pts.length} pts (${resMin}min) · ${cacheTag}</span>`;

      const { labels, data, pumps, entradas } = insertGaps(pts, resMin);
      const { nSup, nInf, vSup, vInf, hid, vaz1, vaz2 } = data;
      const pumpColors = ['#00cfff', '#ffd600', '#00e676'];
      const pumpLabels = ['Bomba 1', 'Bomba 2', 'Bomba 3'];

      const { anomSup, anomInf, count: nAnom } = detectAnomalias(labels, nSup, nInf);
      const badge = $('lteHistAnomaliasBadge');
      if (badge) {
        if (nAnom > 0) { badge.textContent = `⚠ ${nAnom} queda${nAnom > 1 ? 's' : ''} brusca${nAnom > 1 ? 's' : ''}`; show('lteHistAnomaliasBadge', true); }
        else show('lteHistAnomaliasBadge', false);
      }

      _cNivel.data.labels = labels;
      _cNivel.data.datasets = [
        { label: 'Superior (%)', data: nSup, borderColor: '#00cfff', backgroundColor: 'rgba(0,207,255,.07)', borderWidth: 1.5, pointRadius: 0, tension: 0.3, fill: true },
        { label: 'Inferior (%)', data: nInf, borderColor: '#2473d9', backgroundColor: 'rgba(36,115,217,.07)', borderWidth: 1.5, pointRadius: 0, tension: 0.3, fill: true },
        { label: 'Queda Sup.', data: anomSup, borderColor: 'transparent', backgroundColor: 'transparent', pointRadius: 5, pointBackgroundColor: '#ff4444', pointBorderColor: '#ff4444', showLine: false },
        { label: 'Queda Inf.', data: anomInf, borderColor: 'transparent', backgroundColor: 'transparent', pointRadius: 5, pointBackgroundColor: '#ffaa00', pointBorderColor: '#ffaa00', showLine: false },
      ];
      _cNivel.options.scales.y.min = 0;
      _cNivel.options.scales.y.max = 100;
      _cNivel.update();

      _cVolume.data.labels = labels;
      _cVolume.data.datasets = [
        { label: 'Vol. Superior (L)', data: vSup, borderColor: '#00cfff', backgroundColor: 'rgba(0,207,255,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3 },
        { label: 'Vol. Inferior (L)', data: vInf, borderColor: '#2473d9', backgroundColor: 'rgba(36,115,217,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3 },
      ];
      _cVolume.update();

      _cHid.data.labels = labels;
      _cHid.data.datasets = [{ label: 'Hidrômetro 1 (L)', data: hid, borderColor: '#00e676', backgroundColor: 'rgba(0,230,118,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3 }];
      _cHid.update();

      const activePumps = pumps.map((p, i) => ({ data: p, idx: i })).filter(({ data: d }) => d.some((v) => v === 1));
      _cBombas.data.labels = labels;
      _cBombas.data.datasets = activePumps.map(({ data: d, idx }) => ({
        label: pumpLabels[idx], data: d, borderColor: pumpColors[idx], backgroundColor: 'transparent',
        borderWidth: 2, pointRadius: 0, stepped: 'before', tension: 0,
      }));
      _cBombas.update();
      show('lteHistChartBombasWrap', activePumps.length > 0);

      const temVaz = vaz1.some((v) => v !== null && v > 0);
      _cVazao.data.labels = labels;
      _cVazao.data.datasets = [
        { label: 'Vazão H1 (L/dia)', data: vaz1, borderColor: '#a78bfa', backgroundColor: 'rgba(167,139,250,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3 },
        { label: 'Vazão H2 (L/dia)', data: vaz2, borderColor: '#fb923c', backgroundColor: 'rgba(251,146,60,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3 },
      ];
      _cVazao.update();
      show('lteHistChartVazaoWrap', temVaz);

      const temRede = redeJson && !redeJson.sem_dispositivo && !redeJson.sem_dados;
      if (temRede) {
        const rs = redeJson.series;
        const rLabels = rs.map((r) => r.ts.substring(11, 16));
        _cRede.data.labels = rLabels;
        _cRede.data.datasets = [
          { label: 'Latência (ms)', data: rs.map((r) => (r.lat !== null ? parseFloat(r.lat) : null)), borderColor: '#ffd600', backgroundColor: 'rgba(255,214,0,.05)', borderWidth: 1.5, pointRadius: 0, tension: 0.3, yAxisID: 'yLat', spanGaps: true },
          { label: 'WAN Status', data: rs.map((r) => (r.wan !== null ? parseInt(r.wan, 10) : null)), borderColor: '#00e676', backgroundColor: 'rgba(0,230,118,.12)', borderWidth: 2, pointRadius: 0, stepped: 'before', fill: true, yAxisID: 'yWan', spanGaps: true },
        ];
        _cRede.update();
        const rb = $('lteHistRedeBadge');
        const nq = redeJson.resumo.quedas;
        if (rb) {
          if (nq > 0) { rb.textContent = `${nq} queda${nq > 1 ? 's' : ''} de internet`; show('lteHistRedeBadge', true); }
          else show('lteHistRedeBadge', false);
        }
        show('lteHistChartRedeWrap', true);
        const internetDown = labels.map((lbl) =>
          redeJson.quedas_periodos.some((q) => lbl >= q.inicio.substring(11, 16) && lbl <= q.fim.substring(11, 16)) ? 50 : null);
        if (internetDown.some((v) => v !== null)) {
          _cNivel.data.datasets.push({ label: 'Internet OFF', data: internetDown, borderColor: 'transparent', backgroundColor: 'rgba(255,68,68,.18)', fill: true, pointRadius: 0, tension: 0, order: 10 });
          _cNivel.update();
        }
      } else {
        show('lteHistChartRedeWrap', false);
      }

      const valid = (arr) => arr.filter((v) => v !== null);
      const avg = (arr) => { const v = valid(arr); return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(1) : '—'; };
      const minV = (arr) => { const v = valid(arr); return v.length ? Math.min(...v) : '—'; };
      const maxV = (arr) => { const v = valid(arr); return v.length ? Math.max(...v) : '—'; };
      const hidValidos = hid.filter((v) => v !== null && v > 0);
      const hidInicio = hidValidos.length ? hidValidos[0] : '—';
      const hidFim = hidValidos.length ? hidValidos[hidValidos.length - 1] : '—';
      let consumoTotal = 0;
      for (let i = 1; i < hidValidos.length; i++) {
        const diff = hidValidos[i] - hidValidos[i - 1];
        if (diff > 0) consumoTotal += diff;
      }
      const consumo = hidValidos.length > 1 ? consumoTotal.toFixed(2) : '—';
      const minBomba = pumps.map((p, i) => ({ idx: i, mins: p.filter((v) => v === 1).length * resMin })).filter((b) => b.mins > 0);

      const kpis = [
        { label: 'Nível Sup. Médio', val: avg(nSup) + '%', color: '#00cfff' },
        { label: 'Nível Sup. Mín.', val: minV(nSup) + '%', color: '#00cfff' },
        { label: 'Nível Sup. Máx.', val: maxV(nSup) + '%', color: '#00cfff' },
        { label: 'Nível Inf. Médio', val: avg(nInf) + '%', color: '#2473d9' },
        { label: 'Nível Inf. Mín.', val: minV(nInf) + '%', color: '#2473d9' },
        { label: 'Nível Inf. Máx.', val: maxV(nInf) + '%', color: '#2473d9' },
        { label: 'Hidrômetro Início', val: hidInicio !== '—' ? Number(hidInicio).toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' L' : '—', color: '#00e676' },
        { label: 'Hidrômetro Fim', val: hidFim !== '—' ? Number(hidFim).toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' L' : '—', color: '#00e676' },
        { label: 'Consumo Período', val: consumo !== '—' ? parseFloat(consumo).toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' L' : '—', color: '#ffd600' },
        ...minBomba.map((b) => ({
          label: pumpLabels[b.idx] + ' Ligada',
          val: b.mins >= 60 ? `${Math.floor(b.mins / 60)}h${b.mins % 60 ? ` ${b.mins % 60}min` : ''}` : `${b.mins}min`,
          color: pumpColors[b.idx],
        })),
        ...(temRede ? (() => {
          const r = redeJson.resumo;
          const dp = r.disponibilidade_pct;
          const dpColor = dp === null ? 'var(--txt3)' : dp >= 99 ? '#00e676' : dp >= 95 ? '#ffd600' : '#ff4444';
          const fmtM = (m) => (m >= 60 ? `${Math.floor(m / 60)}h${m % 60 ? ` ${m % 60}min` : ''}` : `${m}min`);
          return [
            { label: 'Disponibilidade', val: dp !== null ? dp + '%' : '—', color: dpColor, sub: r.offline_min > 0 ? fmtM(r.offline_min) + ' offline' : 'Sem quedas' },
            { label: 'Quedas Internet', val: String(r.quedas), color: r.quedas > 0 ? '#ff4444' : '#00e676' },
            { label: 'Latência Média', val: r.latencia_media_ms !== null ? r.latencia_media_ms + ' ms' : '—', color: '#ffd600' },
          ];
        })() : []),
      ];
      renderHistKpis(kpis);

      const grupoColors = { sistema: '#a78bfa', bomba1: '#00cfff', bomba2: '#ffd600', bomba3: '#00e676', nivel: '#2473d9' };
      const grupoNomes = { sistema: 'Sistema', bomba1: 'Bomba 1', bomba2: 'Bomba 2', bomba3: 'Bomba 3', nivel: 'Nível' };
      const fmtMinEnt = (m) => (m >= 60 ? `${Math.floor(m / 60)}h${m % 60 ? ` ${m % 60}m` : ''}` : `${m}min`);
      const grupos = {};
      _entradasIdx.forEach((i) => {
        const g = _entradasMap[i].grupo;
        if (!grupos[g]) grupos[g] = [];
        grupos[g].push(i);
      });
      const entEl = $('lteHistEntradasGrid');
      if (entEl) {
        entEl.innerHTML = Object.entries(grupos).map(([g, idxs]) => `
          <div class="mb-3">
            <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.06em;color:${grupoColors[g]}">${grupoNomes[g]}</div>
            <div class="row g-2">
              ${idxs.map((i) => {
                const cfg = _entradasMap[i];
                const arr = (entradas[i] ?? []).filter((v) => v !== null);
                if (!arr.length) return '';
                const minsOn = arr.filter((v) => v === 1).length * resMin;
                const pctOn = Math.round(arr.filter((v) => v === 1).length / arr.length * 100);
                const fw = cfg.fault_when;
                const hasFault = fw !== null && fw !== undefined && arr.some((v) => v === fw);
                let count = 0;
                for (let x = 1; x < arr.length; x++) if (arr[x] !== arr[x - 1]) count++;
                const color = hasFault ? '#f0445a' : minsOn > 0 ? '#00e676' : 'var(--txt3)';
                return `<div class="col-lg-3 col-md-4 col-6">
                  <div class="lte-entrada-chip${hasFault ? ' lte-entrada-chip--fault' : ''}">
                    <div class="small text-uppercase" style="font-size:.58rem;color:var(--txt3)">${esc(cfg.label)}${count > 0 ? ` <span class="badge text-bg-warning" style="font-size:.52rem">${count}×</span>` : ''}</div>
                    <div class="fw-bold font-monospace" style="font-size:1rem;color:${color}">${minsOn > 0 ? fmtMinEnt(minsOn) : '0min'}</div>
                    <div style="font-size:.58rem;color:var(--txt3)">${pctOn}% — ${minsOn > 0 ? (cfg.label1 || 'Ativo') : (cfg.label0 || 'Inativo')}</div>
                  </div>
                </div>`;
              }).join('')}
            </div>
          </div>`).join('');
        show('lteHistEntradasWrap', entEl.innerHTML.trim().length > 0);
      }

      show('lteHistEmpty', false);
      const chartsEl = $('lteHistCharts');
      if (chartsEl) chartsEl.style.display = 'grid';
      show('lteHistExportCsv', true);
    } catch (e) {
      toast('Erro ao buscar histórico.', 'err');
      console.error(e);
    } finally {
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-search me-1"></i>Buscar'; }
    }
  }

  function exportCsv() {
    if (!_histRaw.length) return;
    const headers = ['data_update', 'nivel_sup_pct', 'nivel_inf_pct', 'vol_sup_l', 'vol_inf_l',
      'hidrometro1_L', 'hidrometro2_L', 'vazao_h1_l_dia', 'vazao_h2_l_dia', 'bomba1', 'bomba2', 'bomba3',
      ..._entradasIdx.map((i) => _entradasMap[i].label.toLowerCase().replace(/\s/g, '_').replace(/[^a-z0-9_]/g, ''))];
    const rows = _histRaw.map((r) => {
      const s = r.status || {};
      let saidas = [];
      try { saidas = JSON.parse(s.saidasDigitais || '[]'); } catch { /* noop */ }
      return [
        r.data_update,
        s.nivelPrcTanqueSuperior ?? '', s.nivelPrcTanqueInferior ?? '',
        s.volumeNivelTanqueSuperior ?? '', s.volumeNivelTanqueInferior ?? '',
        s.hidrometro1 ?? '', s.hidrometro2 ?? '', s.vazaoLitroDiaH1 ?? '', s.vazaoLitroDiaH2 ?? '',
        ...[0, 1, 2].map((i) => saidas[i] ?? ''),
        ...(() => { let ent = []; try { ent = JSON.parse(s.entradasDigitais || '[]'); } catch { /* noop */ } return _entradasIdx.map((i) => ent[i] ?? ''); })(),
      ].join(',');
    });
    const csv = '\uFEFF' + [headers.join(','), ...rows].join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const selEl = $('lteHistSys');
    const sysNome = selEl?.options[selEl.selectedIndex]?.text || 'sistema';
    a.download = `historico_${sysNome.replace(/[^a-z0-9]/gi, '_')}_${($('lteHistDtIni')?.value || '').substring(0, 10)}.csv`;
    a.click();
  }

  async function limparCache() {
    const codigo = $('lteHistSys')?.value;
    const r = await fetch('api/?action=nivel_historico_cache_clear', {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken },
      body: JSON.stringify({ codigo: codigo ? parseInt(codigo, 10) : null }),
    });
    const j = await r.json();
    toast(j.message || 'Cache limpo.', r.ok ? 'ok' : 'err');
  }

  // ── Alertas ────────────────────────────────────────────────────────────
  function initAlertTab() {
    if (_alertInited) return;
    _alertInited = true;
    const hoje = new Date();
    const ini = new Date(hoje); ini.setDate(ini.getDate() - 30);
    setVal('lteHAlertDtFim', hoje.toISOString().slice(0, 10));
    setVal('lteHAlertDtIni', ini.toISOString().slice(0, 10));
    renderAlertKpis({ total: '—', nao_vis: '—', top_tipo: null, top_sis: null });
  }

  function topTipoLbl(t) {
    if (!t) return '—';
    if (t.startsWith('bomba') && t.endsWith('_falha')) return 'Bomba Falha';
    if (t.startsWith('bomba') && t.endsWith('_surto')) return 'Bomba Surto';
    return ALERT_TIPO_LABELS[t] || t;
  }

  function renderAlertKpis(d) {
    _alertNaoVis = parseInt(d.nao_vis, 10) || 0;
    const el = $('lteHAlertKpis');
    if (!el) return;
    const kpis = [
      { label: 'Total', val: d.total, color: 'var(--cyan)' },
      { label: 'Não visualizados', val: d.nao_vis, color: d.nao_vis > 0 ? '#ffd600' : 'var(--txt3)' },
      { label: 'Tipo mais frequente', val: topTipoLbl(d.top_tipo), color: 'var(--txt)', small: true },
      { label: 'Sistema mais crítico', val: d.top_sis || '—', color: 'var(--txt)', small: true },
    ];
    el.innerHTML = kpis.map((k) => {
      const accent = k.label.includes('Não visualiz') && Number(k.val) > 0 ? '#ffd600' : 'var(--cyan)';
      return `
      <div class="lte-hist-kpi" style="--kpi-accent:${accent}">
        <div class="lte-hist-kpi__label">${esc(k.label)}</div>
        <div class="lte-hist-kpi__val" style="color:${k.color};font-size:${k.small ? '1rem' : '1.2rem'}">${esc(String(k.val))}</div>
      </div>`;
    }).join('');
  }

  function alertTipoBadge(tipo) {
    const map = {
      sup_critico: ['Sup Crítico', 'text-bg-danger'],
      sup_aviso: ['Sup abaixo mín.', 'text-bg-warning'],
      sup_ultrapassagem: ['Sup >100%', 'text-bg-info'],
      inf_critico: ['Inf Crítico', 'text-bg-danger'],
      inf_aviso: ['Inf abaixo mín.', 'text-bg-warning'],
      inf_ultrapassagem: ['Inf >100%', 'text-bg-info'],
      sup_transbordo: ['Transbordo Sup', 'text-bg-info'],
      inf_transbordo: ['Transbordo Inf', 'text-bg-info'],
      vazamento_noturno: ['Vazamento Noturno', 'text-bg-success'],
      consumo_anomalo_diario: ['Consumo Anômalo', 'text-bg-warning'],
      dados_sem_retorno: ['Sem Retorno', 'text-bg-secondary'],
      dados_congelados: ['Dados Congelados', 'text-bg-secondary'],
      wan_offline: ['WAN Offline', 'text-bg-danger'],
    };
    if (tipo.startsWith('bomba') && tipo.endsWith('_falha')) return '<span class="badge text-bg-danger">Bomba Falha</span>';
    if (tipo.startsWith('bomba') && tipo.endsWith('_surto')) return '<span class="badge text-bg-warning">Bomba Surto</span>';
    const m = map[tipo] || [tipo, 'text-bg-secondary'];
    return `<span class="badge ${m[1]}">${esc(m[0])}</span>`;
  }

  function alertValorFmt(tipo, valor) {
    if (valor === null || valor === '') return '—';
    const v = parseFloat(valor);
    if (isNaN(v)) return esc(valor);
    if (tipo.includes('nivel') || tipo.includes('sup') || tipo.includes('inf') || tipo.includes('transbordo')) return v.toFixed(1) + '%';
    if (tipo.includes('vazamento') || tipo.includes('consumo')) return v.toFixed(1) + ' L/h';
    return v.toFixed(1);
  }

  function renderAlertTable(rows) {
    const wrap = $('lteHAlertTable');
    if (!wrap) return;
    if (!rows.length) {
      wrap.innerHTML = '<div class="text-center py-4 small" style="color:var(--txt3)">Nenhum alerta encontrado no período.</div>';
      return;
    }
    const fmt = (ts) => (ts ? ts.replace('T', ' ').slice(0, 16) : '—');
    wrap.innerHTML = `<div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th>Data</th><th>Local / Cond.</th><th>Tipo</th><th class="text-end">Valor</th><th class="text-center">Notif.</th><th>Visualizado</th><th class="text-center">Chamado</th></tr></thead>
      <tbody>${rows.map((r) => `<tr data-alerta-id="${r.id}" class="${r.visualizado_em ? '' : 'table-warning'}" style="${!r.visualizado_em ? 'cursor:pointer' : ''}" ${!r.visualizado_em ? 'data-alerta-pend="1"' : ''}>
        <td class="small" style="color:var(--txt3);white-space:nowrap">${fmt(r.criado_em)}</td>
        <td><div class="fw-semibold">${esc(r.local_nome || 'Sis. ' + r.sistema_codigo)}</div>${r.condominio_nome ? `<div class="small" style="color:var(--txt3)">${esc(r.condominio_nome)}</div>` : ''}</td>
        <td>${alertTipoBadge(r.tipo)}</td>
        <td class="text-end fw-semibold">${alertValorFmt(r.tipo, r.valor)}</td>
        <td class="text-center small" style="color:var(--txt3)">${r.notificados || 0}</td>
        <td class="small" style="color:var(--txt3)">${r.visualizado_em ? fmt(r.visualizado_em) : '<span class="text-warning">Pendente — clique</span>'}</td>
        <td class="text-center">${r.chamado_id ? `<span class="text-info">#${r.chamado_id}</span>` : '—'}</td>
      </tr>`).join('')}</tbody></table></div>`;
  }

  async function buscarAlertas() {
    const btn = $('lteHAlertBuscar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    const qs = [
      'sistema=' + encodeURIComponent($('lteHAlertSys')?.value || '0'),
      'tipo=' + encodeURIComponent($('lteHAlertTipo')?.value || 'todos'),
      'dt_ini=' + encodeURIComponent($('lteHAlertDtIni')?.value || ''),
      'dt_fim=' + encodeURIComponent($('lteHAlertDtFim')?.value || ''),
      'nao_visualizados=' + ($('lteHAlertNaoVis')?.checked ? '1' : ''),
    ].join('&');
    const d = await api('admin_alertas_historico&' + qs);
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-search me-1"></i>Buscar'; }
    if (d.error) { toast(d.error, 'err'); return; }
    _alertData = d.registros || [];
    renderAlertKpis(d);
    renderAlertTable(_alertData);
    show('lteHAlertExportCsv', _alertData.length > 0);
  }

  async function marcarVisualizado(alertaId, rowEl) {
    const res = await post('chamado_alerta_visualizar', { alerta_id: alertaId });
    if (res.error) { toast(res.error, 'err'); return; }
    if (rowEl) {
      rowEl.classList.remove('table-warning');
      rowEl.style.cursor = '';
      rowEl.removeAttribute('data-alerta-pend');
      const tdVis = rowEl.querySelectorAll('td')[5];
      if (tdVis) tdVis.innerHTML = `<span class="small" style="color:var(--txt3)">${new Date().toISOString().replace('T', ' ').slice(0, 16)}</span>`;
    }
    if (_alertNaoVis > 0) {
      _alertNaoVis--;
      renderAlertKpis({ total: _alertData.length, nao_vis: _alertNaoVis, top_tipo: null, top_sis: null });
    }
  }

  function exportAlertasCsv() {
    const qs = [
      'sistema=' + encodeURIComponent($('lteHAlertSys')?.value || '0'),
      'tipo=' + encodeURIComponent($('lteHAlertTipo')?.value || 'todos'),
      'dt_ini=' + encodeURIComponent($('lteHAlertDtIni')?.value || ''),
      'dt_fim=' + encodeURIComponent($('lteHAlertDtFim')?.value || ''),
      'nao_visualizados=' + ($('lteHAlertNaoVis')?.checked ? '1' : ''),
      'exportar=1',
    ].join('&');
    window.location = 'api/?action=admin_alertas_historico&' + qs;
  }

  /** Abre aba alertas com filtros (deep-link desde chamados). */
  function abrirAlertas(opts) {
    setHTab('alertas');
    if (opts?.sistema) setVal('lteHAlertSys', opts.sistema);
    if (opts?.naoVis) { const c = $('lteHAlertNaoVis'); if (c) c.checked = true; }
    buscarAlertas();
  }

  // ── Init ───────────────────────────────────────────────────────────────
  function init() {
    if (_carregado) return;
    _carregado = true;
    buildEntradasMap(IO_DEFAULT_ENTRADAS);
    api('io_config_get').then((d) => {
      if (d.config?.entradas) buildEntradasMap(d.config.entradas);
    }).catch(() => {});

    ['nivel', 'alertas'].forEach((n) => {
      $('lteHTab-' + n)?.addEventListener('click', (e) => { e.preventDefault(); setHTab(n); });
    });

    document.querySelectorAll('[data-lte-period]').forEach((btn) => {
      btn.addEventListener('click', () => setPeriodo(btn.dataset.ltePeriod));
    });
    ['lteHistDtIni', 'lteHistDtFim'].forEach((id) => {
      $(id)?.addEventListener('change', () => {
        document.querySelectorAll('[data-lte-period]').forEach((b) => b.classList.remove('active'));
      });
    });

    $('lteHistBuscar')?.addEventListener('click', buscarHistorico);
    $('lteHistExportCsv')?.addEventListener('click', exportCsv);
    $('lteHistCacheClear')?.addEventListener('click', limparCache);
    $('lteHAlertBuscar')?.addEventListener('click', buscarAlertas);
    $('lteHAlertExportCsv')?.addEventListener('click', exportAlertasCsv);

    $('lteHAlertTable')?.addEventListener('click', (e) => {
      const row = e.target.closest('tr[data-alerta-pend]');
      if (!row) return;
      marcarVisualizado(parseInt(row.dataset.alertaId, 10), row);
    });

    carregarSistemas().then(() => {
      setPeriodo('hoje');
      initCharts();
    });
  }

  window.LteHist = { init, setHTab, buscarHistorico, buscarAlertas, abrirAlertas };
})();
