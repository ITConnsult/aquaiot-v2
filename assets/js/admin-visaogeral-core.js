/**
 * Visão Geral — dados e renderização (compartilhado admin LTE + legado).
 * Depende de: api(), esc() globais.
 */
(function (global) {
  'use strict';

  let sistemasMonitron = [];
  let statusMap = {};
  let updatesMap = {};
  let nivelSupMap = {};
  let nivelInfMap = {};
  let condOvData = [];
  let _condOvInterval = null;

  global.sistemasMonitron = sistemasMonitron;

  function finFmt(v) {
    return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
  }

  async function loadClientesForVg() {
    const d = await api('admin_clientes');
    const clientes = d.clientes || [];
    const total = clientes.filter(c => !c.admin).length;
    const ativos = clientes.filter(c => !c.admin && c.ativo).length;
    const admins = clientes.filter(c => c.admin).length;
    const inativos = clientes.filter(c => !c.admin && !c.ativo).length;
    const set = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v; };
    set('statClientes', total);
    set('statAtivos', ativos);
    set('statAdmins', admins);
    set('statAtivosPercent', total ? Math.round(ativos / total * 100) + '% de ativação' : '—');
    set('statInativos', inativos);
    const vendN = clientes.filter(c => c.vendedor && !c.admin).length;
    set('vgKpiCliSub', `Vendedores: ${vendN} · Contas cliente: ${total}`);
    set('vgKpiAtvSub', inativos ? `${inativos} conta(s) inativa(s)` : 'Sem contas inativas');
    set('vgKpiInatSub', total ? `${Math.round(inativos / Math.max(total, 1) * 100)}% do universo cliente` : '—');
    const admInat = clientes.filter(c => c.admin && !c.ativo).length;
    set('vgKpiAdmSub', admInat ? `${admInat} admin(s) inativo(s)` : 'Todos os admins ativos');
  }

  async function loadSistemasForVg() {
    const d = await api('admin_sistemas_monitron');
    sistemasMonitron = d.sistemas || [];
    global.sistemasMonitron = sistemasMonitron;
    const set = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v; };
    set('statSistemas', sistemasMonitron.length);
    const sisAtivos = sistemasMonitron.filter(s => s.ativo !== false).length;
    const sisInat = sistemasMonitron.length - sisAtivos;
    set('vgKpiSisSub', `${sisAtivos} ativo(s) · ${sisInat} inativo(s) na API`);
    renderSistemasVG();
    await loadStatusAll();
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
      const dashLink = typeof aqDashHref === 'function'
        ? aqDashHref(s.codigo, s.tiposistemaCodigo)
        : `dashboard.php?sistema=${s.codigo}`;
      return `<div class="sys-item" onclick="location.href='${dashLink}'">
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

    c.sistemas.forEach(s => {
      const cod = s.codigo;
      if (statusMap[cod] === true) { onlineSis++; online++; }
      if (nivelSupMap[cod] !== null && nivelSupMap[cod] !== undefined) nivelSupVals.push(nivelSupMap[cod]);
      if (nivelInfMap[cod] !== null && nivelInfMap[cod] !== undefined) nivelInfVals.push(nivelInfMap[cod]);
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
        ${nivelSup === null && nivelInf === null ? `<div style="font-size:.7rem;color:var(--txt3)">Nível não disponível</div>` : ''}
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
  if (typeof switchTab === 'function') switchTab('historico');
  if (global.LteHist) {
    global.LteHist.init();
    global.LteHist.abrirAlertas({ sistema: sistemaCodigo });
    return;
  }
  if (typeof switchHTab === 'function') switchHTab('alertas');
  const sel = document.getElementById('hAlertSys');
  if (sel && sistemaCodigo) {
    const trySelect = () => {
      const opt = Array.from(sel.options).find(o => parseInt(o.value, 10) === sistemaCodigo);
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

async function checkMonitronStatus() {
  const d = await api('monitron_status');
  if (d.warning === 'TOKEN_EXPIRING') {
    const banner = document.getElementById('bannerTokenActive');
    document.getElementById('bannerTokenMsg').textContent = d.message || '';
    document.getElementById('bannerTokenTime').textContent = d.detected ? 'Expira em: ' + d.detected : '';
    banner.style.display = 'flex';
  }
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
      const mesLbl = dash.mes_atual || '—';
      s('finVgReceitaSub', `Competência ${mesLbl} · ${dash.qt_pago ?? 0} paga(s) · esperado ${fmt(dash.receita_esperada)} · ${dash.total_conds ?? 0} cond.`);
      s('finVgAreceberSub', `${dash.qt_pendente ?? 0} cobrança(s) pendente(s) ou em aberto`);
      s('finVgAtrasadoSub', `${dash.qt_atrasado ?? 0} título(s) em atraso · valor acumulado acima`);
      s('finVgCustosSub', `Pendente ${fmt(dash.custos_pendentes)} · O.S. mês: ${dash.total_servicos ?? 0} total`);
      s('finVgServicosSub', `${dash.servicos_abertos ?? 0} em agendado/em_andamento · ${dash.total_servicos ?? 0} linhas no mês`);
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
  } catch (e) { calEl.innerHTML = '<div class="empty" style="padding:.8rem;font-size:.75rem">Erro ao carregar</div>'; }
}

  async function bootstrapVisaoGeral() {
    await Promise.all([
      loadClientesForVg(),
      loadSistemasForVg(),
      checkMonitronStatus(),
      loadContratosVG(),
      loadCondOv(),
      loadVgExtraCards(),
    ]);
    if (typeof loadRede === 'function') loadRede().catch(() => {});
    _startCondOvAutoRefresh();
    setTimeout(() => { if (typeof vgInit === 'function') vgInit(); }, 0);
  }

  global.openNovoCliente = function () {
    if (typeof switchTab === 'function') switchTab('clientes');
    if (global.LteClientes) global.LteClientes.novo();
  };

  global.abrirAlertasCondo = abrirAlertasCondo;
  global.bootstrapVisaoGeral = bootstrapVisaoGeral;
  global.loadVgCalendario = loadVgCalendario;
  global.loadMonitronApiCard = loadMonitronApiCard;
  global.loadMqttIngestCard = loadMqttIngestCard;
  global.loadVgExtraCards = loadVgExtraCards;
  global.checkMonitronStatus = checkMonitronStatus;
})(typeof window !== 'undefined' ? window : globalThis);
