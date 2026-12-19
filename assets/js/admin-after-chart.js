// ── CONTRATOS / CONDOMÍNIOS ───────────────────────────────────────────────────
let condAtual = []; // sistemas já vinculados ao condomínio editado

async function loadContratos() {
  const d = await api('admin_cond_listar');
  const lista = d.condominios || [];
  _condLista = Object.fromEntries(lista.map(c => [c.id, c]));
  document.getElementById('badgeContratos').textContent = lista.length + ' condomínio' + (lista.length !== 1 ? 's' : '');
  document.getElementById('sbBadgeContratos').textContent = lista.length;

  _renderReaujusteCheckboxes(lista);
  const el = document.getElementById('tabelaContratos');
  if (!lista.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🏢</div><div class="empty-text">Nenhum condomínio cadastrado</div><div class="empty-sub">Clique em "Novo Condomínio" para começar</div></div>';
    return;
  }

  const fmtData = d => d ? d.substring(0,10).split('-').reverse().join('/') : '—';
  const fmtVal  = v => v != null ? 'R$ ' + parseFloat(v).toFixed(2).replace('.',',') : '—';

  el.innerHTML = `<table>
    <thead><tr><th>Condomínio</th><th>Tipo</th><th>Plano</th><th>Equipamentos</th><th>Instalação</th><th>Mensalidade</th><th>Por Unidade</th><th>Ações</th></tr></thead>
    <tbody>` +
    lista.map(c => {
      const planoBadge = c.plano_nome
        ? `<span style="font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:12px;background:${c.plano_cor||'#00b4ff'}22;color:${c.plano_cor||'#00b4ff'};border:1px solid ${c.plano_cor||'#00b4ff'}44">${esc(c.plano_nome)}</span>`
        : `<span style="font-size:.65rem;color:var(--txt3)">—</span>`;
      const custoUnid = (c.mensalidade && c.num_unidades > 0)
        ? 'R$ ' + (parseFloat(c.mensalidade) / c.num_unidades).toFixed(2).replace('.',',')
        : '—';
      const unidLabel = c.num_unidades > 0 ? `<span style="font-size:.67rem;color:var(--txt3)">(${c.num_unidades} un.)</span>` : '';
      return `<tr>
      <td>
        <div class="user-name">${esc(c.nome)}${c.contrato_ultima_competencia ? ` <span class="status-chip" style="font-size:.6rem;background:rgba(255,80,80,.12);color:var(--red);border:1px solid rgba(255,80,80,.3)" title="${esc(c.contrato_cancel_motivo || '')}">Cancelado · cobrado até ${condFmtComp(c.contrato_ultima_competencia)}</span>` : ''}</div>
        <div class="user-email">${esc(c.localizacao || '—')}</div>
      </td>
      <td><span class="status-chip ${c.tipo === 'comodato' ? 'sc-active' : 'sc-admin'}" style="font-size:.65rem">${c.tipo === 'comodato' ? '&#x1F4CB; Comodato' : '&#x1F6D2; Compra'}</span></td>
      <td>${planoBadge}</td>
      <td style="text-align:center">
        <span style="font-size:.82rem;color:var(--cyan);font-weight:700">${c.total_sistemas}</span>
        <span style="font-size:.7rem;color:var(--txt3)"> equip.</span>
      </td>
      <td style="font-size:.72rem;color:var(--txt3);font-family:'JetBrains Mono',monospace">${fmtData(c.data_instalacao)}</td>
      <td style="font-size:.78rem;color:var(--txt2)">${fmtVal(c.mensalidade)}</td>
      <td style="font-size:.78rem;color:var(--txt2)">${custoUnid} ${unidLabel}</td>
      <td style="white-space:nowrap">
        <button class="action-btn" title="Detalhes (Responsáveis / Bombas)" onclick="openCondDetalhes(${c.id},'${esc(c.nome)}')">👥</button>
        <button class="action-btn" title="Editar" onclick="openCond(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn" title="Equipamentos" onclick="openCondSistemas(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg></button>
        ${c.contrato_path ? `<a class="action-btn" href="api/?action=admin_cond_contrato_download&id=${c.id}" target="_blank" title="Ver Contrato"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3h10v10H3zM5 6h6M5 8.5h4M5 11h3"/></svg></a>` : ''}
        <button class="action-btn" title="Relatório de Documentação" onclick="abrirRelatorioContrato(${c.id})">📋</button>
        ${c.contrato_ultima_competencia
          ? `<button class="action-btn" title="Reativar contrato" onclick="reativarContrato(${c.id})">↩</button>`
          : `<button class="action-btn" title="Cancelar contrato" onclick="abrirCancelarContrato(${c.id})">🚫</button>`}
        <button class="action-btn danger" title="Excluir" onclick="excluirCond(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 4h10M5 4V2h6v2M6 7v5M10 7v5"/><rect x="4" y="4" width="8" height="10" rx="1"/></svg></button>
      </td>
    </tr>`;}).join('') +
    '</tbody></table>';
}

async function openCond(id) {
  document.getElementById('cond_id').value = id;
  document.getElementById('condModalTitulo').textContent = id ? 'Editar Condomínio' : 'Novo Condomínio';
  document.getElementById('condNome').value = '';
  document.getElementById('condLocal').value = '';
  document.getElementById('condTipo').value = 'comodato';
  document.getElementById('condTempoAnos').value = '2';
  document.getElementById('condDataInst').value = '';
  document.getElementById('condMensalidade').value = '';
  document.getElementById('condContratoFile').value = '';
  document.getElementById('condContratoAtual').style.display = 'none';
  document.getElementById('condReajuste').value = '';
  document.getElementById('condIgpmInfo').style.display = 'none';
  document.getElementById('condPlanoId').value = '';
  document.getElementById('condNumUnidades').value = '';
  condToggleComodato();
  await preencherPlanosSelect('condPlanoId');
  openModal('modalCond');

  if (id) {
    try {
      const d = await api('admin_cond_get&id=' + id);
      if (d.condominio) {
        const c = d.condominio;
        document.getElementById('condNome').value       = c.nome || '';
        document.getElementById('condLocal').value      = c.localizacao || '';
        document.getElementById('condTipo').value       = c.tipo || 'comodato';
        document.getElementById('condTempoAnos').value   = c.tempo_anos || '2';
        document.getElementById('condDataInst').value    = c.data_instalacao || '';
        document.getElementById('condMensalidade').value = c.mensalidade
          ? parseFloat(c.mensalidade).toFixed(2).replace('.', ',') : '';
        document.getElementById('condReajuste').value    = c.reajuste_indice || '';
        document.getElementById('condPlanoId').value     = c.plano_id || '';
        document.getElementById('condNumUnidades').value = c.num_unidades || '';
        condToggleComodato();
        if (c.contrato_nome) {
          const el = document.getElementById('condContratoAtual');
          el.innerHTML = `&#x1F4CE; <a href="api/?action=admin_cond_contrato_download&id=${id}" target="_blank" style="color:var(--cyan)">${esc(c.contrato_nome)}</a>`;
          el.style.display = 'block';
        }
      }
    } catch(e) { toast('Erro ao carregar condomínio', 'err'); }
  }
}

function condToggleComodato() {
  const show = document.getElementById('condTipo').value === 'comodato';
  document.getElementById('condComodatoFields').style.display = show ? '' : 'none';
}

async function salvarCond() {
  const nome    = document.getElementById('condNome').value.trim();
  const local   = document.getElementById('condLocal').value.trim();
  const tipo    = document.getElementById('condTipo').value;
  const tempo    = document.getElementById('condTempoAnos').value;
  const data     = document.getElementById('condDataInst').value;
  const mensal   = document.getElementById('condMensalidade').value.trim();
  const reajuste = document.getElementById('condReajuste').value;
  const planoId  = document.getElementById('condPlanoId').value;
  const file     = document.getElementById('condContratoFile').files[0];
  const numUnidades = parseInt(document.getElementById('condNumUnidades').value) || 0;
  const id          = parseInt(document.getElementById('cond_id').value) || 0;

  if (!nome) return toast('Informe o nome do condomínio', 'err');

  const fd = new FormData();
  fd.append('id',              id);
  fd.append('nome',            nome);
  fd.append('localizacao',      local);
  fd.append('tipo',             tipo);
  fd.append('data_instalacao',  data);
  fd.append('mensalidade',      mensal);
  fd.append('reajuste_indice',  reajuste);
  fd.append('num_unidades',     numUnidades);
  if (planoId) fd.append('plano_id', planoId);
  if (tipo === 'comodato') fd.append('tempo_anos', tempo);
  if (file) fd.append('contrato', file);

  const btn = document.getElementById('btnSalvarCond');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  try {
    const r = await fetch('api/?action=admin_cond_salvar', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());

    if (r.ok) {
      toast(id ? 'Condomínio atualizado!' : 'Condomínio criado!', 'ok');
      closeModal('modalCond');
      loadContratos();
      loadContratosVG();
    } else {
      toast(r.error || 'Erro ao salvar', 'err');
    }
  } catch(e) { toast('Erro de conexão', 'err'); }

  btn.disabled = false; btn.textContent = '💾 Salvar';
}

async function buscarReajuste() {
  const btn  = document.getElementById('btnIgpm');
  const info = document.getElementById('condIgpmInfo');
  btn.disabled = true; btn.textContent = '⏳ Consultando BCB...';
  info.style.display = 'none';

  try {
    const d = await api('admin_cond_igpm');
    const idx = d.indices || {};

    const renderIndice = (key, cor) => {
      const i = idx[key]; if (!i) return '';
      const acum     = i.acumulado_12m.toFixed(2).replace('.', ',');
      const acumNum  = i.acumulado_12m;
      const mes      = i.ultimo_mes;
      const label    = i.label;
      const sinal    = v => (v >= 0 ? '+' : '') + v.toFixed(2).replace('.', ',') + '%';
      const serie    = (i.serie || []).map(m =>
        `<span title="${m.data}" style="color:${m.valor>=0?'var(--green)':'var(--red);opacity:.8'}">${sinal(m.valor)}</span>`
      ).join(' ');

      // Calcula prévia da mensalidade
      const mensal = parseFloat((document.getElementById('condMensalidade').value||'0').replace(',','.')) || 0;
      const novoVal = mensal > 0 ? (mensal * (1 + acumNum / 100)).toFixed(2).replace('.', ',') : null;
      const preview = novoVal
        ? `<span style="color:var(--txt3);font-size:.68rem">R$ ${mensal.toFixed(2).replace('.',',')} → <strong style="color:rgb(${cor})">R$ ${novoVal}</strong></span>`
        : `<span style="color:var(--txt3);font-size:.68rem">Informe a mensalidade para ver o novo valor</span>`;

      return `
        <div style="border:1px solid rgba(${cor},.2);border-radius:6px;padding:.55rem .7rem;margin-bottom:.5rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
            <strong style="font-size:.78rem;color:var(--txt)">${esc(label)}</strong>
            <span style="font-size:.72rem;color:var(--txt2)">Último: <span style="color:${mes.variacao>=0?'var(--green)':'var(--red)'}">${sinal(mes.variacao)}</span> <span style="color:var(--txt3)">(${mes.referencia})</span></span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
            <span style="font-size:.72rem;color:var(--txt2)">Acumulado 12 meses:</span>
            <strong style="color:rgb(${cor});font-size:.88rem">${acum}%</strong>
          </div>
          <div style="font-size:.62rem;color:var(--txt3);line-height:1.7;flex-wrap:wrap;display:flex;gap:.15rem;margin-bottom:.4rem">${serie}</div>
          <div style="display:flex;align-items:center;justify-content:space-between;padding-top:.35rem;border-top:1px solid rgba(${cor},.1)">
            ${preview}
            <button type="button"
              onclick="aplicarReajuste(${acumNum},'${esc(label)}','${key}')"
              style="background:rgba(${cor},.15);border:1px solid rgba(${cor},.35);border-radius:5px;padding:.2rem .65rem;color:rgb(${cor});font-size:.7rem;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;white-space:nowrap;transition:background .15s"
              onmouseover="this.style.background='rgba(${cor},.28)'" onmouseout="this.style.background='rgba(${cor},.15)'">
              ✔ Aplicar ${esc(label).split(' ')[0]}
            </button>
          </div>
        </div>`;
    };

    info.innerHTML =
      renderIndice('igpm', '0,207,255') +
      renderIndice('ipca', '80,200,120') +
      renderIndice('inpc', '255,180,50') +
      `<div style="font-size:.62rem;color:var(--txt3);text-align:right;margin-top:.2rem">Fonte: Banco Central do Brasil · Séries 189 / 433 / 188</div>`;
    info.style.display = 'block';

    // Auto-seleciona IGP-M se nenhum definido
    const sel = document.getElementById('condReajuste');
    if (!sel.value) sel.value = 'igpm';
  } catch(e) {
    info.innerHTML = `<span style="color:var(--red)">Não foi possível consultar. Verifique a conexão.</span>`;
    info.style.display = 'block';
  }
  btn.disabled = false; btn.textContent = '📊 Buscar Reajuste';
}

function aplicarReajuste(acumuladoPct, label, key) {
  const campo = document.getElementById('condMensalidade');
  const atual = parseFloat((campo.value || '0').replace(',', '.'));
  if (!atual || isNaN(atual)) {
    toast('Informe a mensalidade atual antes de aplicar o reajuste', 'err');
    return;
  }
  const novo = atual * (1 + acumuladoPct / 100);
  campo.value = novo.toFixed(2).replace('.', ',');

  // Seleciona o índice correspondente
  document.getElementById('condReajuste').value = key;

  // Feedback visual no campo
  campo.style.transition = 'box-shadow .3s';
  campo.style.boxShadow  = '0 0 0 2px rgba(0,207,255,.5)';
  setTimeout(() => { campo.style.boxShadow = ''; }, 1400);

  toast(`Reajuste ${label} aplicado: R$ ${atual.toFixed(2).replace('.',',')} → R$ ${novo.toFixed(2).replace('.',',')}`, 'ok');
}

function condFmtComp(c) {
  const [y, m] = String(c || '').split('-');
  return m ? `${m}/${y}` : '—';
}

let _condLista = {};
function abrirCancelarContrato(id) {
  const c = _condLista[id];
  if (!c) return;
  const hoje = new Date();
  document.getElementById('cancContratoId').value = id;
  document.getElementById('cancContratoNome').textContent = c.nome;
  document.getElementById('cancContratoData').value = hoje.toISOString().slice(0, 10);
  document.getElementById('cancContratoUltima').value = hoje.toISOString().slice(0, 7);
  document.getElementById('cancContratoMotivo').value = '';
  document.getElementById('modalCancelarContrato').style.display = 'flex';
}

async function confirmarCancelarContrato() {
  const id = +document.getElementById('cancContratoId').value;
  const p = {
    id,
    data: document.getElementById('cancContratoData').value,
    ultima_competencia: document.getElementById('cancContratoUltima').value,
    motivo: document.getElementById('cancContratoMotivo').value.trim(),
  };
  if (!p.data || !p.ultima_competencia) { toast('Informe a data e o último mês cobrado.', 'err'); return; }
  if (!confirm(`Cancelar o contrato de "${_condLista[id]?.nome}"?\n\nA última mensalidade cobrada será a de ${condFmtComp(p.ultima_competencia)}. Cobranças em aberto de meses seguintes serão canceladas.`)) return;
  const r = await post('admin_cond_cancelar', p);
  if (r.ok) {
    document.getElementById('modalCancelarContrato').style.display = 'none';
    toast('Contrato cancelado' + (r.cobrancas_canceladas ? ` · ${r.cobrancas_canceladas} cobrança(s) em aberto cancelada(s)` : ''), 'ok');
    loadContratos();
  } else toast(r.error || 'Erro ao cancelar', 'err');
}

async function reativarContrato(id) {
  if (!confirm(`Reativar o contrato de "${_condLista[id]?.nome}"? As cobranças voltam a ser geradas nos próximos meses.`)) return;
  const r = await post('admin_cond_reativar', { id });
  if (r.ok) { toast('Contrato reativado', 'ok'); loadContratos(); }
  else toast(r.error || 'Erro ao reativar', 'err');
}

async function excluirCond(id, nome) {
  if (!confirm(`Excluir condomínio "${nome}"?\n\nOs vínculos de equipamentos serão removidos.`)) return;
  const r = await post('admin_cond_excluir', { id });
  if (r.ok) { toast('Condomínio excluído', 'ok'); loadContratos(); loadContratosVG(); }
  else toast(r.error || 'Erro ao excluir', 'err');
}

// Sistemas do condomínio
async function openCondSistemas(condId, nome) {
  document.getElementById('cond_sis_id').value = condId;
  document.getElementById('condSisNome').textContent = nome;
  document.getElementById('condSisBusca').value = '';
  document.getElementById('condSisList').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  openModal('modalCondSistemas');

  const d = await api('admin_cond_get&id=' + condId);
  condAtual = (d.sistemas || []).map(Number);
  renderCondSistemas('');
  updCondSisCount();
}

function renderCondSistemas(filtro) {
  const f = filtro.toLowerCase();
  const lista = sistemasMonitron.filter(s =>
    (!f || s.idtexto.toLowerCase().includes(f) || (s.local_nome||'').toLowerCase().includes(f))
  );
  const el = document.getElementById('condSisList');
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1rem">Nenhum sistema encontrado</div>'; return; }

  el.innerHTML = lista.map(s => {
    const chk    = condAtual.includes(s.codigo);
    const isMcx  = [11, 62].includes(s.tiposistemaCodigo);
    const hwBadge = isMcx
      ? `<span style="font-size:.64rem;color:#00d4ff;background:rgba(0,212,255,.12);border:1px solid rgba(0,212,255,.25);border-radius:4px;padding:.1rem .35rem;margin-left:.4rem">${s.tiposistemaCodigo===62?'MCX-030':'MDR'}</span>`
      : '';
    return `<div class="sistema-item" onclick="toggleCondSis(${s.codigo})" style="display:flex;align-items:center;gap:.8rem;padding:.5rem .6rem;border-radius:7px;cursor:pointer;transition:background .12s" onmouseover="this.style.background='rgba(0,180,255,.06)'" onmouseout="this.style.background=''">
      <input type="checkbox" id="cs_${s.codigo}" ${chk?'checked':''} onclick="event.stopPropagation();toggleCondSis(${s.codigo})" style="accent-color:var(--cyan)">
      <div style="flex:1;min-width:0">
        <div style="font-size:.82rem;font-weight:600;display:flex;align-items:center;gap:.3rem">${esc(s.idtexto)}${hwBadge}</div>
        <div style="font-size:.7rem;color:var(--txt3)">${esc(s.local_nome||'Sem local')}</div>
      </div>
    </div>`;
  }).join('');
}

function toggleCondSis(codigo) {
  const el = document.getElementById('cs_' + codigo);
  const idx = condAtual.indexOf(codigo);
  if (idx >= 0) { condAtual.splice(idx, 1); if(el) el.checked = false; }
  else { condAtual.push(codigo); if(el) el.checked = true; }
  updCondSisCount();
}

function updCondSisCount() {
  document.getElementById('condSisCount').textContent = condAtual.length + ' equipamento(s) selecionado(s)';
}

async function salvarCondSistemas() {
  const condId = parseInt(document.getElementById('cond_sis_id').value);
  const btn = document.getElementById('btnSalvarCondSis');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_cond_sistemas_salvar', { condominio_id: condId, sistemas: condAtual });
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) { toast('Equipamentos atualizados!', 'ok'); closeModal('modalCondSistemas'); loadContratos(); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

// ── MODAL CONFIGURAR SISTEMA (unificado) ────────────────────────────────────
let _scCodigo = 0;
let _scPoliticasCache = [];

function _scEl(id) {
  return document.getElementById(id);
}

function _scSetVal(id, v) {
  const el = _scEl(id);
  if (!el) return;
  el.value = v != null ? String(v) : '';
}

function _scSetChecked(id, on) {
  const el = _scEl(id);
  if (!el) return;
  el.checked = !!on;
}

function _scSetDisplay(id, disp) {
  const el = _scEl(id);
  if (!el) return;
  el.style.display = disp;
}

const SC_ALERTA_TIPO_LABELS = {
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

/** Resposta admin_alertas_get: true = tabela aq_alertas_politica existe; false = migrar BD */
let _scPoliticasTabelaOk;

function scPoliticaRowSetDisabled(tr, dis) {
  tr.querySelectorAll('input[type="checkbox"],input[type="number"]').forEach(el => {
    if (el.classList.contains('sc_al_pol_herda')) return;
    el.disabled = !!dis;
  });
  const sub = tr.nextElementSibling;
  if (sub && sub.classList && sub.classList.contains('sc_al_pol_tpl_row')) {
    sub.querySelectorAll('input.sc_al_pol_tit_tpl,textarea.sc_al_pol_corpo_tpl').forEach(el => { el.disabled = !!dis; });
  }
}

function scRenderPoliticasTable() {
  const tb = document.getElementById('sc_al_pol_tbody');
  const sec = document.getElementById('sc_al_politicas_section');
  const btnPol = document.getElementById('scBtnSalvarPoliticas');
  if (!tb || !sec) return;
  tb.innerHTML = '';
  if (btnPol) btnPol.style.display = '';

  if (_scPoliticasCache.length) {
    sec.style.display = '';
    _scPoliticasCache.forEach(row => {
    const tr = document.createElement('tr');
    tr.className = 'sc_al_pol_main';
    tr.dataset.tipo = row.tipo;
    const herda = +row.herda_global === 1;
    const cdVal = row.cooldown_min != null && row.cooldown_min !== '' ? String(row.cooldown_min) : '';
    const lab = SC_ALERTA_TIPO_LABELS[row.tipo] || row.tipo;
    tr.innerHTML = `
      <td style="padding:.2rem .35rem;font-size:.58rem;color:var(--txt2)">${esc(lab)}</td>
      <td style="padding:.2rem"><input type="checkbox" class="sc_al_pol_ativo" ${+row.ativo ? 'checked' : ''}></td>
      <td style="padding:.2rem"><input type="number" class="sc_al_pol_cd" min="0" max="10080" placeholder="—" value="${cdVal}" style="width:52px;font-size:.62rem"></td>
      <td style="padding:.2rem"><input type="checkbox" class="sc_al_pol_push" ${+row.push_ativo ? 'checked' : ''}></td>
      <td style="padding:.2rem"><input type="checkbox" class="sc_al_pol_wa" ${+row.whatsapp_ativo ? 'checked' : ''}></td>
      <td style="padding:.2rem"><input type="checkbox" class="sc_al_pol_herda" ${herda ? 'checked' : ''} title="Herdar modelo global"></td>`;
    const hInp = tr.querySelector('.sc_al_pol_herda');
    hInp.addEventListener('change', () => scPoliticaRowSetDisabled(tr, hInp.checked));
    tb.appendChild(tr);
    const trTpl = document.createElement('tr');
    trTpl.className = 'sc_al_pol_tpl_row';
    trTpl.dataset.tipo = row.tipo;
    const tdTpl = document.createElement('td');
    tdTpl.colSpan = 6;
    tdTpl.style.cssText = 'padding:.15rem .35rem .35rem 1rem;border-bottom:1px solid rgba(255,255,255,.06);background:rgba(0,0,0,.12)';
    tdTpl.innerHTML = `<div style="display:flex;flex-direction:column;gap:.2rem">
      <input type="text" class="sc_al_pol_tit_tpl" maxlength="200" placeholder="Título opcional (máx. 200)" style="width:100%;font-size:.58rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:4px;padding:.2rem .35rem;color:var(--txt)">
      <textarea class="sc_al_pol_corpo_tpl" rows="2" maxlength="2000" placeholder="Corpo opcional (máx. 2000). Ex.: {nome} — WAN {offline_min} min" style="width:100%;font-size:.58rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:4px;padding:.25rem .35rem;color:var(--txt);resize:vertical;font-family:inherit"></textarea>
    </div>`;
    trTpl.appendChild(tdTpl);
    trTpl.querySelector('.sc_al_pol_tit_tpl').value = row.titulo_template != null ? String(row.titulo_template) : '';
    trTpl.querySelector('.sc_al_pol_corpo_tpl').value = row.corpo_template != null ? String(row.corpo_template) : '';
    tb.appendChild(trTpl);
    scPoliticaRowSetDisabled(tr, herda);
    });
    return;
  }

  if (_scPoliticasTabelaOk === false) {
    sec.style.display = '';
    if (btnPol) btnPol.style.display = 'none';
    tb.innerHTML = '<tr><td colspan="6" style="padding:.45rem;font-size:.62rem;color:var(--txt3);line-height:1.35">Nesta base de dados a tabela <code style="font-size:.58rem">aq_alertas_politica</code> ainda não existe. No servidor, execute <code style="font-size:.58rem">php deploy/run_alertas_politica_mensagens_migration.php</code> (ou o SQL em <code style="font-size:.58rem">deploy/sql/</code>), depois recarregue o painel (Ctrl+F5).</td></tr>';
    return;
  }

  if (_scPoliticasTabelaOk === true && !_scPoliticasCache.length) {
    sec.style.display = '';
    tb.innerHTML = '<tr><td colspan="6" style="padding:.45rem;font-size:.62rem;color:var(--txt3)">Não foi possível carregar a lista de políticas. Verifique o log da API ou contacte suporte.</td></tr>';
    return;
  }

  // Resposta sem chaves (API/OPcache antigo, JSON inválido parcial, ou cache intermedário): não deixar o bloco invisível sem explicação
  if (_scPoliticasTabelaOk === undefined && !_scPoliticasCache.length) {
    sec.style.display = '';
    if (btnPol) btnPol.style.display = 'none';
    tb.innerHTML = '<tr><td colspan="6" style="padding:.45rem;font-size:.62rem;color:var(--txt3);line-height:1.35">O painel não recebeu o estado das políticas por tipo (<code>alertas_politicas_tabela_ok</code> / <code>alertas_politicas_efetivas</code>). Faça <strong>Ctrl+F5</strong>, confirme o deploy de <code>api/actions/admin_config.php</code> e <code>assets/js/admin-after-chart.js</code> em produção e, se usar OPcache PHP, reinicie o PHP-FPM ou invalide a cache após deploy.</td></tr>';
    return;
  }

  sec.style.display = 'none';
}

function scPopulatePoliticasFromApi(d) {
  const def = d.alertas_defaults_globais;
  const det = document.getElementById('sc_al_details_defaults');
  if (det) {
    if (!def) {
      det.style.display = 'none';
    } else {
      det.style.display = '';
      _scSetVal('sc_al_def_cd', def.cooldown_min_padrao ?? 30);
      _scSetVal('sc_al_def_sup_warn', def.nivel_sup_warn ?? 25);
      _scSetVal('sc_al_def_sup_crit', def.nivel_sup_crit ?? 15);
      _scSetVal('sc_al_def_inf_warn', def.nivel_inf_warn ?? 25);
      _scSetVal('sc_al_def_inf_crit', def.nivel_inf_crit ?? 15);
    }
  }
  let tOk = d.alertas_politicas_tabela_ok;
  if (tOk !== true && tOk !== false) {
    if (tOk === 1 || tOk === '1') {
      tOk = true;
    } else if (tOk === 0 || tOk === '0') {
      tOk = false;
    }
  }
  _scPoliticasTabelaOk = tOk;
  const pol = d.alertas_politicas_efetivas;
  _scPoliticasCache = Array.isArray(pol) ? pol.slice() : [];
  scRenderPoliticasTable();
}

async function scSalvarAlertasDefaultsGlobais() {
  const elW = _scEl('sc_al_def_sup_warn');
  const elC = _scEl('sc_al_def_sup_crit');
  const elIw = _scEl('sc_al_def_inf_warn');
  const elIc = _scEl('sc_al_def_inf_crit');
  const elCd = _scEl('sc_al_def_cd');
  if (!elW || !elC || !elIw || !elIc || !elCd) {
    return toast('UI de padrões globais indisponível (HTML desatualizado). Atualize admin_modals.php ou faça Ctrl+F5.', 'err');
  }
  const supcw = parseInt(elW.value, 10);
  const supcc = parseInt(elC.value, 10);
  const infw = parseInt(elIw.value, 10);
  const infc = parseInt(elIc.value, 10);
  if (supcc >= supcw) return toast('Crítico sup. deve ser menor que aviso sup.', 'err');
  if (infc >= infw) return toast('Crítico inf. deve ser menor que aviso inf.', 'err');
  const btn = document.getElementById('scBtnSalvarAlertasDefaults');
  if (btn) { btn.disabled = true; btn.textContent = '…'; }
  const r = await post('admin_alertas_defaults_save', {
    cooldown_min_padrao: parseInt(elCd.value, 10) || 0,
    nivel_sup_warn: supcw, nivel_sup_crit: supcc,
    nivel_inf_warn: infw, nivel_inf_crit: infc,
  });
  if (btn) { btn.disabled = false; btn.textContent = 'Salvar padrões globais'; }
  if (r.ok) toast('Padrões globais salvos', 'ok');
  else toast(r.error || 'Erro', 'err');
}

async function scSalvarPoliticasAlertas() {
  const codigo = _scCodigo;
  const tb = document.getElementById('sc_al_pol_tbody');
  if (!tb) return;
  const politicas = [];
  tb.querySelectorAll('tr.sc_al_pol_main[data-tipo]').forEach(tr => {
    const tipo = tr.dataset.tipo;
    const herda = tr.querySelector('.sc_al_pol_herda')?.checked;
    if (herda) {
      politicas.push({ tipo, herda_global: 1 });
      return;
    }
    const cdIn = tr.querySelector('.sc_al_pol_cd');
    const cdRaw = (cdIn && cdIn.value !== '') ? parseInt(cdIn.value, 10) : null;
    const sub = tr.nextElementSibling;
    let titulo_template = '';
    let corpo_template = '';
    if (sub && sub.classList.contains('sc_al_pol_tpl_row')) {
      titulo_template = sub.querySelector('.sc_al_pol_tit_tpl')?.value?.trim() ?? '';
      corpo_template = sub.querySelector('.sc_al_pol_corpo_tpl')?.value?.trim() ?? '';
    }
    politicas.push({
      tipo,
      ativo: tr.querySelector('.sc_al_pol_ativo')?.checked ? 1 : 0,
      cooldown_min: cdRaw === null || Number.isNaN(cdRaw) ? null : cdRaw,
      push_ativo: tr.querySelector('.sc_al_pol_push')?.checked ? 1 : 0,
      whatsapp_ativo: tr.querySelector('.sc_al_pol_wa')?.checked ? 1 : 0,
      titulo_template,
      corpo_template,
    });
  });
  const btn = document.getElementById('scBtnSalvarPoliticas');
  if (btn) { btn.disabled = true; btn.textContent = '…'; }
  const r = await post('admin_alertas_politicas_save', { sistema_codigo: codigo, politicas });
  if (btn) { btn.disabled = false; btn.textContent = 'Salvar políticas deste sistema'; }
  if (r.ok) {
    toast('Políticas salvas', 'ok');
    const d = await api(`admin_alertas_get&sistema=${codigo}`);
    if (d && !d.error) scPopulatePoliticasFromApi(d);
  } else toast(r.error || 'Erro', 'err');
}

function scSwitchTab(t) {
  const fb = document.getElementById('scPanePoliticaDeployFb');
  if (fb) fb.remove();

  const map = {
    geral: { tab: 'scTabGeral', pane: 'scPaneGeral' },
    alertas: { tab: 'scTabAlertas', pane: 'scPaneAlertas' },
    politica: { tab: 'scTabPolitica', pane: 'scPanePolitica' },
    mcx: { tab: 'scTabMcx', pane: 'scPaneMcx' },
    ficha: { tab: 'scTabFicha', pane: 'scPaneFicha' },
  };
  Object.keys(map).forEach((key) => {
    const ids = map[key];
    const tab = document.getElementById(ids.tab);
    const pane = document.getElementById(ids.pane);
    if (tab) tab.classList.toggle('active', key === t);
    if (pane) pane.style.display = key === t ? '' : 'none';
  });

  // Deploy parcial: JS novo com aba "Política" mas HTML antigo sem #scPanePolitica — sem isto, nenhum painel fica visível.
  if (t === 'politica' && !document.getElementById('scPanePolitica')) {
    const bar = document.querySelector('#modalSistemaConfig .modal > div[style*="border-bottom"]');
    const host = bar && bar.parentElement ? bar.parentElement : document.getElementById('modalSistemaConfig');
    if (host) {
      const div = document.createElement('div');
      div.id = 'scPanePoliticaDeployFb';
      div.style.cssText = 'margin-top:.35rem;padding:.55rem .65rem;border:1px solid rgba(255,170,0,.35);border-radius:8px;background:rgba(255,170,0,.08);font-size:.62rem;color:var(--txt2);line-height:1.45';
      div.innerHTML = '<strong style="display:block;margin-bottom:.25rem;font-size:.68rem;color:#ffa500">Deploy incompleto (aba Política)</strong><span style="color:var(--txt3)">O JavaScript já tem a aba <strong>Política &amp; padrões</strong>, mas o HTML servido <strong>não inclui <code>#scPanePolitica</code></strong> (falta atualizar <code>includes/admin_modals.php</code> no servidor). Faça deploy desse ficheiro junto com os JS, ou <strong>Ctrl+F5</strong>. Enquanto isso, use a aba <strong>Alertas</strong> se a política ainda estiver lá.</span>';
      if (bar && bar.nextSibling) host.insertBefore(div, bar.nextSibling);
      else host.appendChild(div);
    }
  }
}

async function openSistemaConfig(codigo, tab) {
  tab = tab || 'geral';
  _scCodigo = codigo;
  const s = sistemasMonitron.find(x => x.codigo === codigo);
  if (!s) return;

  const isMcx = [11, 62].includes(s.tiposistemaCodigo);

  // Header
  document.getElementById('scSisNome').textContent = s.alias || s.idtexto;
  document.getElementById('sc_codigo').value = codigo;

  // Geral
  document.getElementById('sc_aliasInput').value = s.alias || '';
  document.getElementById('scAtivo').checked = s.ativo !== false;
  document.getElementById('scRenomearNome').value = s.idtexto;

  // MCX tab visibility + HW info bar
  document.getElementById('scTabMcx').style.display = isMcx ? '' : 'none';
  const hwInfo = document.getElementById('scHwInfo');
  hwInfo.style.display = isMcx ? 'flex' : 'none';
  if (isMcx) {
    document.getElementById('scHwBadge').textContent = '...';
    document.getElementById('scDeviceId').textContent = '...';
    document.getElementById('sc_mcxValorAtual').textContent = '...';
    document.getElementById('sc_mcxReservatorio').value = 'superior';
    document.getElementById('sc_mcxLabelAi01').value = '';
    ['sc_mcxCalAltura1','sc_mcxCalValor1','sc_mcxCalAltura2','sc_mcxCalValor2',
     'sc_mcxReservatorioAltura','sc_mcxLadoA','sc_mcxLadoB','sc_mcxRaio'].forEach(id => {
      const el = document.getElementById(id); if (el) el.value = '';
    });
    document.getElementById('sc_mcxFormaRetangular').checked = true;
    scToggleMcxForma();
  }

  // Ficha reset
  document.getElementById('sc_fichaLocal').value = '';
  document.getElementById('sc_fichaDataInst').value = '';
  document.getElementById('sc_fichaMensalidade').value = '';
  document.getElementById('sc_fichaContratoFile').value = '';
  document.getElementById('sc_fichaContratoAtual').style.display = 'none';
  document.getElementById('sc_fichaContratoAtual').innerHTML = '';
  document.getElementById('sc_fichaTipo').value = 'comodato';
  document.getElementById('sc_fichaTempoAnos').value = '2';
  scFichaToggleComodato();

  scSwitchTab(tab);
  openModal('modalSistemaConfig');

  _scPoliticasCache = [];
  _scPoliticasTabelaOk = undefined;
  const tbPol = document.getElementById('sc_al_pol_tbody');
  if (tbPol) tbPol.innerHTML = '';
  const secPol = document.getElementById('sc_al_politicas_section');
  if (secPol) secPol.style.display = 'none';
  const detDef = document.getElementById('sc_al_details_defaults');
  if (detDef) detDef.style.display = 'none';

  // Load all data in parallel (fire & forget — populate fields when ready)
  api(`admin_alertas_get&sistema=${codigo}`).then(d => {
    if (!d || d.error) return;
    _scSetVal('sc_al_sup_warn', d.nivel_sup_warn ?? 25);
    _scSetVal('sc_al_sup_crit', d.nivel_sup_crit ?? 15);
    _scSetVal('sc_al_inf_warn', d.nivel_inf_warn ?? 25);
    _scSetVal('sc_al_inf_crit', d.nivel_inf_crit ?? 15);
    _scSetChecked('sc_al_vaz_not_ativo', +d.vazamento_noturno_ativo !== 0);
    _scSetVal('sc_al_vaz_not_lh', d.vazamento_noturno_lh ?? 20);
    _scSetChecked('sc_al_vaz_dia_ativo', +d.vazamento_diario_ativo !== 0);
    _scSetVal('sc_al_vaz_dia_fator', d.vazamento_diario_fator ?? 2.0);
    _scSetChecked('sc_al_bomba_ativo', +d.bomba_falha_ativo !== 0);
    _scSetChecked('sc_al_wan_ativo', +d.wan_offline_ativo !== 0);
    _scSetVal('sc_al_wan_min', d.wan_offline_duration_min ?? 10);
    _scSetDisplay('sc_al_wan_section', d.tem_mikrotik ? '' : 'none');
    _scSetChecked('sc_al_manut_ativo', +d.manutencao_ativo !== 0);
    _scSetVal('sc_al_manut_inicio', d.manutencao_inicio ? d.manutencao_inicio.replace(' ', 'T').slice(0, 16) : '');
    _scSetVal('sc_al_manut_fim', d.manutencao_fim ? d.manutencao_fim.replace(' ', 'T').slice(0, 16) : '');
    _scSetChecked('sc_al_dados_parados_ativo', +d.dados_parados_ativo !== 0);
    _scSetVal('sc_al_cap_sup', d.capacidade_m3_sup ?? '');
    _scSetVal('sc_al_cap_inf', d.capacidade_m3_inf ?? '');
    _scSetVal('sc_al_consumo_diario', d.consumo_diario_m3 ?? '');
    _scSetVal('sc_al_aut_aviso', d.autonomia_aviso_h ?? 12);
    _scSetVal('sc_al_aut_critico', d.autonomia_critico_h ?? 6);
    scPopulatePoliticasFromApi(d);
  }).catch(() => {});

  if (isMcx) {
    api('mcx_dispositivo_get&codigo=' + codigo).then(d => {
      if (!d || d.error) return;
      const hwL = { mcx30: 'MCX-030', mdr: 'MDR', monitron: 'Monitron' };
      document.getElementById('scHwBadge').textContent = hwL[d.tipo_hardware] || d.tipo_hardware || '—';
      document.getElementById('scDeviceId').textContent = d.device_id || '— não vinculado —';
      document.getElementById('sc_mcxReservatorio').value = d.ai01_reservatorio || 'superior';
      document.getElementById('sc_mcxLabelAi01').value    = d.label_ai01 || '';
      if (d.cal_altura1 != null) document.getElementById('sc_mcxCalAltura1').value = d.cal_altura1;
      if (d.cal_valor1  != null) document.getElementById('sc_mcxCalValor1').value  = d.cal_valor1;
      if (d.cal_altura2 != null) document.getElementById('sc_mcxCalAltura2').value = d.cal_altura2;
      if (d.cal_valor2  != null) document.getElementById('sc_mcxCalValor2').value  = d.cal_valor2;
      if (d.reservatorio_altura != null) document.getElementById('sc_mcxReservatorioAltura').value = d.reservatorio_altura;
      const forma = d.reservatorio_forma || 'retangular';
      document.getElementById(forma === 'cilindrico' ? 'sc_mcxFormaCilindrico' : 'sc_mcxFormaRetangular').checked = true;
      scToggleMcxForma();
      if (d.reservatorio_lado_a != null) document.getElementById('sc_mcxLadoA').value = d.reservatorio_lado_a;
      if (d.reservatorio_lado_b != null) document.getElementById('sc_mcxLadoB').value = d.reservatorio_lado_b;
      if (d.reservatorio_raio   != null) document.getElementById('sc_mcxRaio').value  = d.reservatorio_raio;
      document.getElementById('sc_mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
    }).catch(() => {});
  }

  api('admin_ficha_get&sistema=' + codigo).then(d => {
    if (!d || !d.ficha) return;
    const f = d.ficha;
    document.getElementById('sc_fichaTipo').value        = f.tipo || 'comodato';
    document.getElementById('sc_fichaLocal').value       = f.localizacao || '';
    document.getElementById('sc_fichaTempoAnos').value   = f.tempo_anos || '2';
    document.getElementById('sc_fichaDataInst').value    = f.data_instalacao || '';
    document.getElementById('sc_fichaMensalidade').value = f.mensalidade ? parseFloat(f.mensalidade).toFixed(2).replace('.', ',') : '';
    scFichaToggleComodato();
    if (f.contrato_nome) {
      const el = document.getElementById('sc_fichaContratoAtual');
      el.innerHTML = `📎 <a href="api/?action=admin_ficha_contrato_download&sistema=${codigo}" target="_blank" style="color:var(--cyan)">${esc(f.contrato_nome)}</a>`;
      el.style.display = 'block';
    }
  }).catch(() => {});
}

function scToggleMcxForma() {
  const cil = document.getElementById('sc_mcxFormaCilindrico').checked;
  document.getElementById('sc_mcxDimsRetangular').style.display = cil ? 'none' : 'grid';
  document.getElementById('sc_mcxDimsCilindrico').style.display = cil ? 'block' : 'none';
}

function scFichaToggleComodato() {
  const isComodato = document.getElementById('sc_fichaTipo').value === 'comodato';
  document.getElementById('sc_fichaComodatoFields').style.display = isComodato ? '' : 'none';
}

async function scRefreshMcxValor() {
  const btn = document.getElementById('scBtnRefreshAi01');
  btn.textContent = '…'; btn.disabled = true;
  const d = await api('mcx_dispositivo_get&codigo=' + _scCodigo);
  btn.textContent = '↺'; btn.disabled = false;
  document.getElementById('sc_mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
}

async function scSalvarAlias() {
  const codigo = _scCodigo;
  const alias  = document.getElementById('sc_aliasInput').value.trim();
  const btn    = document.getElementById('scBtnSalvarAlias');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alias_save', { codigo, alias });
  btn.disabled = false; btn.textContent = '💾 Salvar Alias';
  if (r.ok) {
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.alias = alias || null;
    document.getElementById('scSisNome').textContent = alias || (s?.idtexto || '');
    toast(alias ? `Alias definido: "${alias}"` : 'Alias removido', 'ok');
    renderSistemas('');
  } else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarAtivo() {
  const codigo = _scCodigo;
  const ativo  = document.getElementById('scAtivo').checked ? 1 : 0;
  const btn    = document.getElementById('scBtnSalvarAtivo');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_ativo_save', { codigo, ativo });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) {
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.ativo = ativo === 1;
    toast(ativo ? 'Sistema ativado' : 'Sistema desativado', 'ok');
    renderSistemas('');
    loadSistemas();
  } else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarRenomear() {
  const codigo = _scCodigo;
  const nome   = document.getElementById('scRenomearNome').value.trim();
  if (!nome) { toast('Informe o novo nome', 'err'); return; }
  const btn    = document.getElementById('scBtnRenomear');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alterar', { codigo, nome });
  btn.disabled = false; btn.textContent = '✅ Renomear';
  if (r.ok) {
    toast('Sistema renomeado!', 'ok');
    closeModal('modalSistemaConfig');
    loadSistemas();
  } else toast(r.error || 'Erro ao renomear', 'err');
}

async function scSalvarAlertas() {
  const codigo = _scCodigo;
  const sup_warn = parseInt(document.getElementById('sc_al_sup_warn').value);
  const sup_crit = parseInt(document.getElementById('sc_al_sup_crit').value);
  const inf_warn = parseInt(document.getElementById('sc_al_inf_warn').value);
  const inf_crit = parseInt(document.getElementById('sc_al_inf_crit').value);
  if (sup_crit >= sup_warn) return toast('Crítico Superior deve ser menor que Atenção Superior', 'err');
  if (inf_crit >= inf_warn) return toast('Crítico Inferior deve ser menor que Atenção Inferior', 'err');
  const btn = document.getElementById('scBtnSalvarAlertas');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_alertas_save', {
    sistema_codigo: codigo,
    nivel_sup_warn: sup_warn, nivel_sup_crit: sup_crit,
    nivel_inf_warn: inf_warn, nivel_inf_crit: inf_crit,
    vazamento_noturno_ativo:  document.getElementById('sc_al_vaz_not_ativo').checked  ? 1 : 0,
    vazamento_noturno_lh:     parseInt(document.getElementById('sc_al_vaz_not_lh').value)   || 20,
    vazamento_diario_ativo:   document.getElementById('sc_al_vaz_dia_ativo').checked  ? 1 : 0,
    vazamento_diario_fator:   parseFloat(document.getElementById('sc_al_vaz_dia_fator').value) || 2.0,
    bomba_falha_ativo:        document.getElementById('sc_al_bomba_ativo').checked    ? 1 : 0,
    wan_offline_ativo:        document.getElementById('sc_al_wan_ativo').checked      ? 1 : 0,
    wan_offline_duration_min: parseInt(document.getElementById('sc_al_wan_min').value) || 10,
    manutencao_ativo:         document.getElementById('sc_al_manut_ativo').checked    ? 1 : 0,
    manutencao_inicio:        document.getElementById('sc_al_manut_inicio').value     || null,
    manutencao_fim:           document.getElementById('sc_al_manut_fim').value        || null,
    dados_parados_ativo:      document.getElementById('sc_al_dados_parados_ativo').checked ? 1 : 0,
    capacidade_m3_sup:        document.getElementById('sc_al_cap_sup').value          || null,
    capacidade_m3_inf:        document.getElementById('sc_al_cap_inf').value          || null,
    consumo_diario_m3:        document.getElementById('sc_al_consumo_diario').value   || null,
    autonomia_aviso_h:        document.getElementById('sc_al_aut_aviso').value        || 12,
    autonomia_critico_h:      document.getElementById('sc_al_aut_critico').value      || 6,
  });
  btn.disabled = false; btn.textContent = '🔔 Salvar Alertas';
  if (r.ok) toast('Alertas salvos!', 'ok');
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarMcxConfig() {
  const codigo = _scCodigo;
  const btn    = document.getElementById('scBtnSalvarMcx');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const fv = id => { const v = document.getElementById(id)?.value; return v !== '' && v != null ? v : null; };
  const r = await post('mcx_dispositivo_save', {
    sistema_codigo:      codigo,
    ai01_reservatorio:   document.getElementById('sc_mcxReservatorio').value,
    label_ai01:          document.getElementById('sc_mcxLabelAi01').value.trim(),
    cal_altura1:         fv('sc_mcxCalAltura1'),
    cal_valor1:          fv('sc_mcxCalValor1'),
    cal_altura2:         fv('sc_mcxCalAltura2'),
    cal_valor2:          fv('sc_mcxCalValor2'),
    reservatorio_altura: fv('sc_mcxReservatorioAltura'),
    reservatorio_forma:  document.querySelector('input[name="sc_mcxForma"]:checked')?.value || 'retangular',
    reservatorio_lado_a: fv('sc_mcxLadoA'),
    reservatorio_lado_b: fv('sc_mcxLadoB'),
    reservatorio_raio:   fv('sc_mcxRaio'),
  });
  btn.disabled = false; btn.textContent = '💾 Salvar MCX';
  if (r.ok) toast('Calibração MCX salva!', 'ok');
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarFicha() {
  const codigo = _scCodigo;
  const local  = document.getElementById('sc_fichaLocal').value.trim();
  if (!local) return toast('Informe a localização do equipamento', 'err');
  const tipo    = document.getElementById('sc_fichaTipo').value;
  const dataInst = document.getElementById('sc_fichaDataInst').value;
  const mensal  = document.getElementById('sc_fichaMensalidade').value.trim();
  const tempo   = document.getElementById('sc_fichaTempoAnos').value;
  const file    = document.getElementById('sc_fichaContratoFile').files[0];
  const fd      = new FormData();
  fd.append('sistema_codigo', codigo);
  fd.append('tipo',           tipo);
  fd.append('localizacao',    local);
  fd.append('data_instalacao', dataInst);
  fd.append('mensalidade',    mensal);
  if (tipo === 'comodato') {
    fd.append('tempo_anos', tempo);
    if (file) fd.append('contrato', file);
  }
  const btn = document.getElementById('scBtnSalvarFicha');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  try {
    const r = await fetch('api/?action=admin_ficha_save', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());
    btn.disabled = false; btn.textContent = '💾 Salvar Ficha';
    if (r.ok) toast('Ficha salva!', 'ok');
    else toast(r.error || 'Erro ao salvar ficha', 'err');
  } catch(e) { btn.disabled = false; btn.textContent = '💾 Salvar Ficha'; toast('Erro de conexão', 'err'); }
}

// ── CONFIG MCX/MDR ──────────────────────────────────────────────────────────
async function openMcxConfig(codigo, nome) {
  openSistemaConfig(codigo, 'mcx');
}

function toggleMcxForma() {
  const cil = document.getElementById('mcxFormaCilindrico').checked;
  document.getElementById('mcxDimsRetangular').style.display = cil ? 'none' : 'grid';
  document.getElementById('mcxDimsCilindrico').style.display = cil ? 'block' : 'none';
}

async function refreshMcxValorAtual() {
  const codigo = parseInt(document.getElementById('mcxConfigCodigo').value);
  const btn = document.getElementById('btnRefreshAi01');
  btn.textContent = '…'; btn.disabled = true;
  const d = await api('mcx_dispositivo_get&codigo=' + codigo);
  btn.textContent = '↺'; btn.disabled = false;
  document.getElementById('mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
}

async function salvarMcxConfig() {
  const codigo = parseInt(document.getElementById('mcxConfigCodigo').value);
  const btn    = document.getElementById('btnSalvarMcx');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  const payload = {
    sistema_codigo:      codigo,
    ai01_reservatorio:   document.getElementById('mcxReservatorio').value,
    label_ai01:          document.getElementById('mcxLabelAi01').value.trim(),
    cal_altura1:         document.getElementById('mcxCalAltura1').value,
    cal_valor1:          document.getElementById('mcxCalValor1').value,
    cal_altura2:         document.getElementById('mcxCalAltura2').value,
    cal_valor2:          document.getElementById('mcxCalValor2').value,
    reservatorio_altura: document.getElementById('mcxReservatorioAltura').value,
    reservatorio_forma:  document.querySelector('input[name="mcxForma"]:checked').value,
    reservatorio_lado_a: document.getElementById('mcxLadoA').value,
    reservatorio_lado_b: document.getElementById('mcxLadoB').value,
    reservatorio_raio:   document.getElementById('mcxRaio').value,
  };

  const r = await post('mcx_dispositivo_save', payload);
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) { toast('Calibração salva!', 'ok'); closeModal('modalMcxConfig'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

// ── DETALHES DO CONDOMÍNIO (Responsáveis + Bombas) ───────────────────────────

const CARGO_LABEL = {sindico:'Síndico',vice_sindico:'Vice-síndico',conselheiro:'Conselheiro',zelador:'Zelador',administradora:'Administradora',outro:'Outro'};
let _detCondId = 0;

async function openCondDetalhes(condId, nome) {
  _detCondId = condId;
  document.getElementById('condDetNome').textContent = nome;
  document.getElementById('detCondId').value = condId;
  // Popular select de sistema no modal bomba com sistemas vinculados
  const sist = (window.sistemasMonitron||[]).filter(s => s.ativo !== false);
  document.getElementById('bombaSistema').innerHTML = '<option value="">— Nenhum —</option>' +
    sist.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'#'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  switchDetTab('resp');
  openModal('modalCondDetalhes');
}

function switchDetTab(t) {
  ['resp','bombas'].forEach(n => {
    document.getElementById(`detTab-${n}`)?.classList.toggle('active', n===t);
    document.getElementById(`detPane-${n}`)?.style && (document.getElementById(`detPane-${n}`).style.display = n===t?'':'none');
  });
  if (t==='resp')   loadDetResp();
  if (t==='bombas') loadDetBombas();
}

async function loadDetResp() {
  const el = document.getElementById('detRespList');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_resp_listar&condominio_id='+_detCondId);
  const lista = d.responsaveis||[];
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhum responsável cadastrado</div>'; return; }
  const fmtData = s => s ? s.slice(0,10).split('-').reverse().join('/') : '—';
  el.innerHTML = lista.map(r => `
    <div style="display:flex;align-items:flex-start;gap:.8rem;padding:.6rem .5rem;border-bottom:1px solid var(--rim)">
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.85rem">${esc(r.nome)}</div>
        <div style="font-size:.72rem;color:var(--cyan);margin:.1rem 0">${CARGO_LABEL[r.cargo]||r.cargo}</div>
        <div style="font-size:.72rem;color:var(--txt3)">${[r.telefone,r.email].filter(Boolean).join(' · ')||'—'}</div>
        ${r.mandato_inicio ? `<div style="font-size:.7rem;color:var(--txt3)">Mandato: ${fmtData(r.mandato_inicio)} → ${fmtData(r.mandato_fim)||'?'}</div>` : ''}
      </div>
      <div style="display:flex;gap:.3rem;flex-shrink:0">
        <button class="action-btn" title="Editar" onclick="editarResp(${JSON.stringify(r).replace(/"/g,'&quot;')})">✏️</button>
        <button class="action-btn danger" title="Excluir" onclick="excluirResp(${r.id})">🗑</button>
      </div>
    </div>`).join('');
}

function openModalResp(id) {
  ['respNome','respTelefone','respCpf','respEmail','respObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('respCargo').value='sindico';
  document.getElementById('respMandatoInicio').value='';
  document.getElementById('respMandatoFim').value='';
  document.getElementById('resp_id').value = id||'';
  document.getElementById('respModalTitulo').textContent = id ? '✏️ Editar Responsável' : '👤 Novo Responsável';
  openModal('modalResp');
}

function editarResp(r) {
  document.getElementById('resp_id').value          = r.id;
  document.getElementById('respCargo').value        = r.cargo||'outro';
  document.getElementById('respNome').value         = r.nome||'';
  document.getElementById('respTelefone').value     = r.telefone||'';
  document.getElementById('respEmail').value        = r.email||'';
  document.getElementById('respCpf').value          = r.cpf||'';
  document.getElementById('respMandatoInicio').value= (r.mandato_inicio||'').slice(0,10);
  document.getElementById('respMandatoFim').value   = (r.mandato_fim||'').slice(0,10);
  document.getElementById('respObs').value          = r.obs||'';
  document.getElementById('respModalTitulo').textContent = '✏️ Editar Responsável';
  openModal('modalResp');
}

async function salvarResp() {
  const nome = document.getElementById('respNome').value.trim();
  if (!nome) { toast('Informe o nome','err'); return; }
  const btn = document.getElementById('btnSalvarResp');
  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_resp_salvar', {
    id: parseInt(document.getElementById('resp_id').value)||0,
    condominio_id: _detCondId,
    cargo:          document.getElementById('respCargo').value,
    nome,
    telefone:       document.getElementById('respTelefone').value.trim(),
    email:          document.getElementById('respEmail').value.trim(),
    cpf:            document.getElementById('respCpf').value.trim(),
    mandato_inicio: document.getElementById('respMandatoInicio').value||null,
    mandato_fim:    document.getElementById('respMandatoFim').value||null,
    obs:            document.getElementById('respObs').value.trim(),
  });
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Responsável salvo!','ok'); closeModal('modalResp'); loadDetResp();
}

async function excluirResp(id) {
  if (!confirm('Excluir este responsável?')) return;
  const r = await post('admin_resp_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadDetResp(); }
}

// ── Bombas ────────────────────────────────────────────────────────────────────

async function loadDetBombas() {
  const el = document.getElementById('detBombaList');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_bomba_listar&condominio_id='+_detCondId);
  const lista = d.bombas||[];
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhuma bomba cadastrada</div>'; return; }
  el.innerHTML = lista.map(b => {
    const specs = [
      b.potencia_cv ? b.potencia_cv+' CV' : '',
      b.corrente_a  ? b.corrente_a+' A'   : '',
      b.tensao_v    ? b.tensao_v+' V'     : '',
    ].filter(Boolean).join(' · ');
    return `<div style="display:flex;align-items:flex-start;gap:.8rem;padding:.7rem .5rem;border-bottom:1px solid var(--rim)">
      ${b.foto_path ? `<a href="api/?action=admin_bomba_foto_download&id=${b.id}" target="_blank" style="flex-shrink:0"><img src="api/?action=admin_bomba_foto_download&id=${b.id}" style="width:52px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--rim)" alt="foto"></a>` : `<div style="width:52px;height:52px;background:var(--bg3);border:1px solid var(--rim);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0">⚙️</div>`}
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.85rem">B${b.posicao} ${b.descricao?'— '+esc(b.descricao):''}</div>
        <div style="font-size:.78rem;color:var(--cyan);margin:.1rem 0">${[b.marca,b.modelo].filter(Boolean).join(' / ')||'—'}</div>
        ${b.numero_serie ? `<div style="font-size:.7rem;color:var(--txt3)">NS: ${esc(b.numero_serie)}</div>` : ''}
        ${specs ? `<div style="font-size:.72rem;color:var(--txt3)">${specs}</div>` : ''}
      </div>
      <div style="display:flex;gap:.3rem;flex-shrink:0">
        <button class="action-btn" title="Editar" onclick="editarBomba(${JSON.stringify(b).replace(/"/g,'&quot;')})">✏️</button>
        <button class="action-btn danger" title="Excluir" onclick="excluirBomba(${b.id})">🗑</button>
        <button class="action-btn" title="QR Code" onclick="openBombaQR(${b.id},'B${b.posicao}${b.descricao?' — '+esc(b.descricao):''}')">
          <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="1" width="5" height="5" rx=".7"/><rect x="10" y="1" width="5" height="5" rx=".7"/><rect x="1" y="10" width="5" height="5" rx=".7"/><rect x="10" y="10" width="5" height="5" rx=".7"/><path d="M3 3h1v1H3zM12 3h1v1h-1zM3 12h1v1H3zM12 12h1v1h-1z"/></svg>
        </button>
      </div>
    </div>`;
  }).join('');
}

function openModalBomba(id) {
  ['bomba_id','bombaDescricao','bombaMarca','bombaModelo','bombaNumSerie','bombaPotencia','bombaCorrente','bombaAnoFab','bombaObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('bombaPosicao').value='1';
  document.getElementById('bombaTensao').value='';
  document.getElementById('bombaSistema').value='';
  document.getElementById('bombaDataInst').value='';
  document.getElementById('bombaFotoFile').value='';
  document.getElementById('bombaFotoAtual').style.display='none';
  document.getElementById('bombaModalTitulo').textContent = id ? '✏️ Editar Bomba' : '⚙️ Nova Bomba';
  openModal('modalBomba');
}

function editarBomba(b) {
  document.getElementById('bomba_id').value       = b.id;
  document.getElementById('bombaPosicao').value   = b.posicao||1;
  document.getElementById('bombaSistema').value   = b.sistema_codigo||'';
  document.getElementById('bombaDescricao').value = b.descricao||'';
  document.getElementById('bombaMarca').value     = b.marca||'';
  document.getElementById('bombaModelo').value    = b.modelo||'';
  document.getElementById('bombaNumSerie').value  = b.numero_serie||'';
  document.getElementById('bombaPotencia').value  = b.potencia_cv||'';
  document.getElementById('bombaCorrente').value  = b.corrente_a||'';
  document.getElementById('bombaTensao').value    = b.tensao_v||'';
  document.getElementById('bombaAnoFab').value    = b.ano_fabricacao||'';
  document.getElementById('bombaDataInst').value  = (b.data_instalacao||'').slice(0,10);
  document.getElementById('bombaObs').value       = b.obs||'';
  document.getElementById('bombaFotoFile').value  = '';
  const fa = document.getElementById('bombaFotoAtual');
  if (b.foto_path) {
    fa.innerHTML = `📷 <a href="api/?action=admin_bomba_foto_download&id=${b.id}" target="_blank" style="color:var(--cyan)">Ver foto atual</a> <span style="color:var(--txt3);font-size:.72rem">(enviar novo arquivo para substituir)</span>`;
    fa.style.display='block';
  } else { fa.style.display='none'; }
  document.getElementById('bombaModalTitulo').textContent = '✏️ Editar Bomba';
  openModal('modalBomba');
}

async function salvarBomba() {
  const btn = document.getElementById('btnSalvarBomba');
  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const fotoFile = document.getElementById('bombaFotoFile')?.files[0];
  const fd = new FormData();
  fd.append('id',            parseInt(document.getElementById('bomba_id').value)||0);
  fd.append('condominio_id', _detCondId);
  fd.append('posicao',       document.getElementById('bombaPosicao').value||1);
  fd.append('sistema_codigo', document.getElementById('bombaSistema').value||'');
  fd.append('descricao',     document.getElementById('bombaDescricao').value.trim());
  fd.append('marca',         document.getElementById('bombaMarca').value.trim());
  fd.append('modelo',        document.getElementById('bombaModelo').value.trim());
  fd.append('numero_serie',  document.getElementById('bombaNumSerie').value.trim());
  fd.append('potencia_cv',   document.getElementById('bombaPotencia').value||'');
  fd.append('corrente_a',    document.getElementById('bombaCorrente').value||'');
  fd.append('tensao_v',      document.getElementById('bombaTensao').value||'');
  fd.append('ano_fabricacao',document.getElementById('bombaAnoFab').value||'');
  fd.append('data_instalacao',document.getElementById('bombaDataInst').value||'');
  fd.append('obs',           document.getElementById('bombaObs').value.trim());
  if (fotoFile) fd.append('foto', fotoFile);
  const r = await fetch('api/?action=admin_bomba_salvar', {
    method:'POST', credentials:'same-origin',
    headers:{'X-CSRF-Token': _csrfToken}, body: fd
  }).then(res=>res.json()).catch(()=>({}));
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Bomba salva!','ok'); closeModal('modalBomba'); loadDetBombas();
}

async function excluirBomba(id) {
  if (!confirm('Excluir este registro de bomba?')) return;
  const r = await post('admin_bomba_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadDetBombas(); }
}

function abrirRelatorioContrato(condId) {
  window.open('relatorio_contrato.php?id=' + condId, '_blank');
}

// ── A7: Calendário de Vencimentos ────────────────────────────────────────────
async function loadCalendarioVenc() {
  const el = document.getElementById('calendarioVencContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_calendario_vencimentos');
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  const items = d.eventos || [];
  if (!items.length) { el.innerHTML = '<div style="font-size:.8rem;color:var(--txt3);padding:.5rem 0">Nenhum vencimento nos próximos 90 dias.</div>'; return; }
  const fmtDt = s => s ? s.substring(0,10).split('-').reverse().join('/') : '—';
  const typeColor = {contrato:'var(--cyan)', manutencao:'#ffa500', cobranca:'var(--green)'};
  const typeLabel = {contrato:'Contrato', manutencao:'Manutenção', cobranca:'Cobrança'};
  el.innerHTML = '<div style="display:flex;flex-direction:column;gap:.4rem">' +
    items.map(i => {
      const cor = typeColor[i.tipo] || 'var(--txt2)';
      const diasRestantes = Math.round((new Date(i.data) - new Date()) / 86400000);
      const urgBg = diasRestantes <= 7 ? 'rgba(255,60,60,.08)' : diasRestantes <= 30 ? 'rgba(255,170,0,.06)' : 'transparent';
      return `<div style="display:flex;align-items:center;gap:.8rem;padding:.5rem .7rem;border-radius:7px;border:1px solid var(--rim);background:${urgBg}">
        <span style="font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:10px;background:${cor}22;color:${cor};white-space:nowrap">${typeLabel[i.tipo]||i.tipo}</span>
        <div style="flex:1;min-width:0">
          <div style="font-size:.82rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(i.descricao)}</div>
          ${i.condominio ? `<div style="font-size:.7rem;color:var(--txt3)">${esc(i.condominio)}</div>` : ''}
        </div>
        <div style="text-align:right;white-space:nowrap">
          <div style="font-size:.8rem;font-family:'JetBrains Mono',monospace;color:${diasRestantes<=7?'var(--red)':diasRestantes<=30?'#ffa500':'var(--txt2)'}">${fmtDt(i.data)}</div>
          <div style="font-size:.68rem;color:var(--txt3)">${diasRestantes <= 0 ? '⚠️ Vencido' : diasRestantes === 1 ? 'Amanhã' : `${diasRestantes} dias`}</div>
        </div>
      </div>`;
    }).join('') + '</div>';
}

// ── A11: Reajuste em Lote ────────────────────────────────────────────────────
let _reajusteIds = [];

async function previewReajuste() {
  const perc = parseFloat(document.getElementById('reajustePerc').value);
  if (isNaN(perc)) return toast('Informe o percentual', 'err');
  const ids = _reajusteIds;
  if (!ids.length) return toast('Nenhum condomínio selecionado', 'err');
  const d = await post('admin_reajuste_preview', { percentual: perc, ids });
  if (d.error) return toast(d.error, 'err');
  const items = d.preview || [];
  const fmtV = v => 'R$ ' + parseFloat(v||0).toFixed(2).replace('.',',');
  const el = document.getElementById('reajustePreviewResult');
  el.style.display = '';
  el.innerHTML = `<div style="font-weight:700;margin-bottom:.6rem">Preview — ${perc >= 0 ? '+' : ''}${perc}%</div>` +
    '<table style="width:100%;border-collapse:collapse">' +
    '<thead><tr><th style="text-align:left;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Condomínio</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Atual</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Novo</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Δ</th></tr></thead>' +
    '<tbody>' + items.map(it => `<tr>
      <td style="padding:.3rem .5rem;font-size:.8rem">${esc(it.nome)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:var(--txt3)">${fmtV(it.mensalidade_atual)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:var(--cyan)">${fmtV(it.mensalidade_nova)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:${it.delta>=0?'var(--green)':'var(--red)'}">+${fmtV(it.delta)}</td>
    </tr>`).join('') + '</tbody></table>';
  document.getElementById('btnAplicarReajuste').disabled = false;
}

async function aplicarReajuste() {
  const perc = parseFloat(document.getElementById('reajustePerc').value);
  if (isNaN(perc)) return toast('Informe o percentual', 'err');
  const ids = _reajusteIds;
  if (!ids.length) return toast('Nenhum condomínio selecionado', 'err');
  if (!confirm(`Aplicar reajuste de ${perc}% em ${ids.length} condomínio(s)?\n\nEsta ação não pode ser desfeita.`)) return;
  const btn = document.getElementById('btnAplicarReajuste');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_reajuste_aplicar', { percentual: perc, ids });
  btn.disabled = false; btn.textContent = '✅ Aplicar';
  if (r.ok) {
    toast(`Reajuste aplicado em ${r.atualizados} condomínio(s)!`, 'ok');
    document.getElementById('reajustePreviewResult').style.display = 'none';
    loadContratos();
  } else toast(r.error || 'Erro ao aplicar', 'err');
}

function _renderReaujusteCheckboxes(lista) {
  _reajusteIds = lista.filter(c => c.mensalidade > 0).map(c => c.id);
  const el = document.getElementById('reajusteListaContratos');
  if (!lista.length) { el.innerHTML = '<span style="color:var(--txt3)">Nenhum condomínio cadastrado.</span>'; return; }
  const comMens = lista.filter(c => c.mensalidade > 0);
  const semMens = lista.filter(c => !c.mensalidade || c.mensalidade <= 0);
  el.innerHTML = `<label style="display:flex;align-items:center;gap:.4rem;font-size:.8rem;margin-bottom:.5rem;cursor:pointer">
    <input type="checkbox" id="reajusteTodos" checked style="accent-color:var(--cyan)" onchange="_toggleTodosReajuste(this.checked)">
    <strong>Selecionar todos</strong> (${comMens.length} com mensalidade definida)
  </label>` +
  '<div style="display:flex;flex-wrap:wrap;gap:.4rem">' +
  comMens.map(c => `<label style="display:flex;align-items:center;gap:.3rem;font-size:.77rem;background:var(--bg3);border:1px solid var(--rim);border-radius:6px;padding:.25rem .5rem;cursor:pointer">
    <input type="checkbox" class="reajuste-chk" value="${c.id}" checked style="accent-color:var(--cyan)" onchange="_syncReajusteIds()">
    ${esc(c.nome)}
  </label>`).join('') +
  (semMens.length ? `<span style="font-size:.7rem;color:var(--txt3);align-self:center">(${semMens.length} sem mensalidade — ignorados)</span>` : '') +
  '</div>';
}

function _toggleTodosReajuste(v) {
  document.querySelectorAll('.reajuste-chk').forEach(cb => cb.checked = v);
  _syncReajusteIds();
}

function _syncReajusteIds() {
  _reajusteIds = [...document.querySelectorAll('.reajuste-chk:checked')].map(cb => +cb.value);
  const total  = document.querySelectorAll('.reajuste-chk').length;
  const todos  = document.getElementById('reajusteTodos');
  if (todos) todos.checked = _reajusteIds.length === total;
  document.getElementById('btnAplicarReajuste').disabled = true;
  document.getElementById('reajustePreviewResult').style.display = 'none';
}

// ── Intercepta switchTab para inicializar ao abrir ──────────────────────────
(function(){
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'visaogeral') {
      if (typeof vgInit === 'function') vgInit();
      if (typeof loadMqttIngestCard === 'function') loadMqttIngestCard().catch(() => {});
    }
    if (n === 'historico') { initHistoricoTab(); initHAlertTab(); }
    if (n === 'seguranca') loadBloqueios();
    if (n === 'auditoria') loadAuditoria();
    if (n === 'contratos') { loadContratos(); loadCalendarioVenc(); }
    if (n === 'planos') loadPlanos();
    if (n === 'perfis') loadPerfis();
    if (n === 'manutencao') initTabManutencao();
    if (n === 'chamados') loadChamados();
  };
})();

// ── Histórico Sub-tabs ───────────────────────────────────────────────────────
function switchHTab(t) {
  ['nivel','alertas'].forEach(p => {
    document.getElementById('hPane-' + p).style.display = p === t ? '' : 'none';
    document.getElementById('hTab-'  + p).classList.toggle('active', p === t);
  });
}

// ── Alertas Disparados ───────────────────────────────────────────────────────
let _hAlertInited = false;
let _hAlertData   = [];

function initHAlertTab() {
  if (_hAlertInited) return;
  _hAlertInited = true;
  // Popula select de sistemas a partir do cache global já carregado
  const sel = document.getElementById('hAlertSys');
  const lista = window.sistemasMonitron || [];
  lista.slice().sort((a,b) => {
    const na = a.alias || a.local_nome || a.idtexto || '';
    const nb = b.alias || b.local_nome || b.idtexto || '';
    return na.localeCompare(nb);
  }).forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.codigo;
    opt.textContent = s.alias || s.local_nome || s.idtexto || s.codigo;
    sel.appendChild(opt);
  });
  // defaults de datas: últimos 30 dias
  const hoje = new Date();
  const ini  = new Date(hoje); ini.setDate(ini.getDate() - 30);
  document.getElementById('hAlertDtFim').value = hoje.toISOString().slice(0,10);
  document.getElementById('hAlertDtIni').value = ini.toISOString().slice(0,10);
}

async function buscarAlertasHistorico() {
  const btn = document.querySelector('[onclick="buscarAlertasHistorico()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>'; }
  const qs = [
    'sistema='  + encodeURIComponent(document.getElementById('hAlertSys').value),
    'tipo='     + encodeURIComponent(document.getElementById('hAlertTipo').value),
    'dt_ini='   + encodeURIComponent(document.getElementById('hAlertDtIni').value),
    'dt_fim='   + encodeURIComponent(document.getElementById('hAlertDtFim').value),
    'nao_visualizados=' + (document.getElementById('hAlertNaoVis').checked ? '1' : ''),
  ].join('&');
  const d = await api('admin_alertas_historico&' + qs);
  if (btn) { btn.disabled = false; btn.textContent = 'Buscar'; }
  if (d.error) return toast(d.error, 'err');
  _hAlertData = d.registros || [];
  renderHAlertKpis(d);
  renderHAlertTable(_hAlertData);
  document.getElementById('btnHAlertCSV').style.display = _hAlertData.length ? '' : 'none';
}

function renderHAlertKpis(d) {
  const kpiEl = document.getElementById('hAlertKpis');
  const TIPO_LABELS = {
    sup_critico:'Sup Crítico', sup_aviso:'Sup abaixo do mínimo', sup_ultrapassagem:'Sup >100%',
    inf_critico:'Inf Crítico', inf_aviso:'Inf abaixo do mínimo', inf_ultrapassagem:'Inf >100%',
    sup_transbordo:'Sup Transbordo', inf_transbordo:'Inf Transbordo',
    vazamento_noturno:'Vazamento Noturno', consumo_anomalo_diario:'Consumo Anômalo',
    dados_sem_retorno:'Sem Retorno', dados_congelados:'Dados Congelados',
    wan_offline:'WAN Offline',
  };
  const topTipoLbl = (t) => {
    if (!t) return '—';
    if (t.startsWith('bomba') && t.endsWith('_falha')) return 'Bomba Falha';
    if (t.startsWith('bomba') && t.endsWith('_surto')) return 'Bomba Surto';
    return TIPO_LABELS[t] || t;
  };
  const kpis = [
    { label:'Total', val: d.total, color:'var(--cyan)' },
    { label:'Não visualizados', val: d.nao_vis, color: d.nao_vis > 0 ? 'var(--amber)' : 'var(--txt3)' },
    { label:'Tipo mais frequente', val: topTipoLbl(d.top_tipo), color:'var(--txt)' },
    { label:'Sistema mais crítico', val: d.top_sis || '—', color:'var(--txt)', small: true },
  ];
  kpiEl.innerHTML = kpis.map(k => `
    <div class="panel" style="padding:.75rem 1rem">
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt3);margin-bottom:.3rem">${k.label}</div>
      <div style="font-size:${k.small?'1rem':'1.35rem'};font-weight:700;color:${k.color}">${k.val}</div>
    </div>`).join('');
}

function _hAlertTipoBadge(tipo) {
  const map = {
    sup_critico:          { label:'Sup Crítico',       bg:'rgba(255,50,50,.18)',    color:'#ff6b6b' },
    sup_aviso:            { label:'Sup abaixo mín.',  bg:'rgba(255,180,0,.18)',    color:'#ffc107' },
    sup_ultrapassagem:    { label:'Sup >100%',        bg:'rgba(0,120,255,.22)',    color:'#5bc0ff' },
    inf_critico:          { label:'Inf Crítico',        bg:'rgba(255,50,50,.18)',    color:'#ff6b6b' },
    inf_aviso:            { label:'Inf abaixo mín.',    bg:'rgba(255,180,0,.18)',    color:'#ffc107' },
    inf_ultrapassagem:    { label:'Inf >100%',          bg:'rgba(0,120,255,.22)',    color:'#5bc0ff' },
    sup_transbordo:       { label:'Transbordo Sup',     bg:'rgba(0,120,255,.18)',    color:'#5bc0ff' },
    inf_transbordo:       { label:'Transbordo Inf',     bg:'rgba(0,120,255,.18)',    color:'#5bc0ff' },
    vazamento_noturno:    { label:'Vazamento Noturno',  bg:'rgba(0,220,180,.15)',    color:'#00dca0' },
    consumo_anomalo_diario:{ label:'Consumo Anômalo',  bg:'rgba(255,130,0,.18)',    color:'#ff9830' },
    dados_sem_retorno:    { label:'Sem Retorno',        bg:'rgba(150,150,150,.18)', color:'#aaa' },
    dados_congelados:     { label:'Dados Congelados',   bg:'rgba(150,150,150,.18)', color:'#aaa' },
    wan_offline:          { label:'WAN Offline',        bg:'rgba(200,50,50,.18)',   color:'#ff5050' },
  };
  // bomba*
  if (tipo.startsWith('bomba') && tipo.endsWith('_falha'))
    return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:rgba(255,50,50,.18);color:#ff6b6b">Bomba Falha</span>`;
  if (tipo.startsWith('bomba') && tipo.endsWith('_surto'))
    return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:rgba(255,130,0,.18);color:#ff9830">Bomba Surto</span>`;
  const m = map[tipo] || { label: tipo, bg:'rgba(100,100,100,.15)', color:'var(--txt2)' };
  return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:${m.bg};color:${m.color}">${m.label}</span>`;
}

function _hAlertValorFmt(tipo, valor) {
  if (valor === null || valor === '') return '—';
  const v = parseFloat(valor);
  if (isNaN(v)) return esc(valor);
  if (tipo.includes('nivel') || tipo.includes('sup') || tipo.includes('inf') || tipo.includes('transbordo'))
    return v.toFixed(1) + '%';
  if (tipo.includes('vazamento') || tipo.includes('consumo'))
    return v.toFixed(1) + ' L/h';
  return v.toFixed(1);
}

function renderHAlertTable(rows) {
  const wrap = document.getElementById('hAlertTable');
  if (!rows.length) {
    wrap.innerHTML = '<div class="empty" style="padding:2.5rem;text-align:center;color:var(--txt3);font-size:.85rem">Nenhum alerta encontrado no período.</div>';
    return;
  }
  const fmt = ts => ts ? ts.replace('T',' ').slice(0,16) : '—';
  wrap.innerHTML = `
    <table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead>
        <tr style="border-bottom:1px solid var(--rim)">
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Data</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Local / Cond.</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Tipo</th>
          <th style="padding:.5rem .6rem;text-align:right;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Valor</th>
          <th style="padding:.5rem .6rem;text-align:center;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Notif.</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Visualizado</th>
          <th style="padding:.5rem .6rem;text-align:center;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Chamado</th>
        </tr>
      </thead>
      <tbody>
        ${rows.map((r,i) => `<tr data-alerta-id="${r.id}" style="border-bottom:1px solid var(--rim);background:${r.visualizado_em?'transparent':'rgba(255,200,0,.04)'};${!r.visualizado_em?'cursor:pointer':''}" ${!r.visualizado_em ? `onclick="marcarAlertaVisualizado(${r.id},this)" title="Clique para marcar como visualizado"` : ''}>
          <td style="padding:.45rem .6rem;color:var(--txt3);white-space:nowrap">${fmt(r.criado_em)}</td>
          <td style="padding:.45rem .6rem">
            <div style="font-weight:600;color:var(--txt)">${esc(r.local_nome||'Sis. '+r.sistema_codigo)}</div>
            ${r.condominio_nome ? `<div style="font-size:.7rem;color:var(--txt3)">${esc(r.condominio_nome)}</div>` : ''}
          </td>
          <td style="padding:.45rem .6rem">${_hAlertTipoBadge(r.tipo)}</td>
          <td style="padding:.45rem .6rem;text-align:right;font-weight:600;color:var(--txt)">${_hAlertValorFmt(r.tipo, r.valor)}</td>
          <td style="padding:.45rem .6rem;text-align:center;color:var(--txt3)">${r.notificados||0}</td>
          <td style="padding:.45rem .6rem;color:var(--txt3);font-size:.75rem;white-space:nowrap">${r.visualizado_em ? fmt(r.visualizado_em) : '<span style="color:var(--amber);font-size:.7rem">⚠ Pendente — clique p/ marcar</span>'}</td>
          <td style="padding:.45rem .6rem;text-align:center">${r.chamado_id ? `<span style="font-size:.72rem;color:var(--cyan)">#${r.chamado_id}</span>` : '<span style="color:var(--txt3)">—</span>'}</td>
        </tr>`).join('')}
      </tbody>
    </table>`;
}

async function marcarAlertaVisualizado(alertaId, rowEl) {
  const res = await post('chamado_alerta_visualizar', { alerta_id: alertaId });
  if (res.error) return toast(res.error, 'err');
  // Atualiza a linha visualmente sem recarregar a tabela
  if (rowEl) {
    const agora = new Date().toISOString().replace('T',' ').slice(0,16);
    rowEl.style.background = 'transparent';
    rowEl.style.cursor = '';
    rowEl.removeAttribute('onclick');
    rowEl.removeAttribute('title');
    const tdVis = rowEl.querySelectorAll('td')[5];
    if (tdVis) tdVis.innerHTML = `<span style="color:var(--txt3);font-size:.75rem">${agora}</span>`;
  }
  // Atualiza o KPI de não visualizados
  const naoVisEl = document.getElementById('hAlertKpis');
  if (naoVisEl) {
    const spans = naoVisEl.querySelectorAll('.kpi-val');
    if (spans[1]) {
      const cur = parseInt(spans[1].textContent) || 0;
      if (cur > 0) spans[1].textContent = cur - 1;
    }
  }
}

async function exportarAlertasCSV() {
  const qs = [
    'sistema='  + encodeURIComponent(document.getElementById('hAlertSys').value),
    'tipo='     + encodeURIComponent(document.getElementById('hAlertTipo').value),
    'dt_ini='   + encodeURIComponent(document.getElementById('hAlertDtIni').value),
    'dt_fim='   + encodeURIComponent(document.getElementById('hAlertDtFim').value),
    'nao_visualizados=' + (document.getElementById('hAlertNaoVis').checked ? '1' : ''),
    'exportar=1',
  ].join('&');
  window.location = 'api/?action=admin_alertas_historico&' + qs;
}

let histTabInited = false;
let histChartNivel = null, histChartVolume = null, histChartHid = null,
    histChartBombas = null, histChartVazao = null, histChartRede = null;
let histRawData = [];

const H_PAD  = v => String(v).padStart(2,'0');
const H_FMT  = d => `${d.getFullYear()}-${H_PAD(d.getMonth()+1)}-${H_PAD(d.getDate())}T${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`;

// ── Atalhos de período ───────────────────────────────────────────────────────
function setPeriodo(p) {
  const now = new Date();
  let ini, fim = new Date(now);
  if (p === 'hoje')  { ini = new Date(now); ini.setHours(0,0,0,0); }
  else if (p === 'ontem') {
    ini = new Date(now); ini.setDate(ini.getDate()-1); ini.setHours(0,0,0,0);
    fim = new Date(now); fim.setDate(fim.getDate()-1); fim.setHours(23,59,0,0);
  }
  else if (p === '7dias') { ini = new Date(now); ini.setDate(ini.getDate()-6); ini.setHours(0,0,0,0); }
  else if (p === 'mes')   { ini = new Date(now.getFullYear(), now.getMonth(), 1); }
  document.getElementById('histDtIni').value = H_FMT(ini);
  document.getElementById('histDtFim').value = H_FMT(fim);
}

// ── Resolução automática por duração ────────────────────────────────────────
function autoResolution(diffMs) {
  if (diffMs <= 12 * 3600000)  return 5;
  if (diffMs <= 3  * 86400000) return 15;
  if (diffMs <= 14 * 86400000) return 60;
  return 180;
}

// ── Agrupamento por janela temporal (média das métricas numéricas) ───────────
function groupByTime(raw, resMin) {
  const ms = resMin * 60000;
  const buckets = {};
  raw.forEach(r => {
    const t = Math.floor(new Date(r.data_update).getTime() / ms) * ms;
    if (!buckets[t]) buckets[t] = [];
    buckets[t].push(r);
  });
  return Object.entries(buckets).sort((a,b)=>a[0]-b[0]).map(([ts, group]) => {
    const mid = group[Math.floor(group.length / 2)]; // representante central
    return { ...mid, _ts: parseInt(ts) };
  });
}

// ── Insere null onde gap > 3× resolução (indica dispositivo offline) ─────────
function insertGaps(pts, resMin) {
  const threshold = resMin * 3 * 60000;
  const labels = [], data = { nSup:[], nInf:[], vSup:[], vInf:[], hid:[], vaz1:[], vaz2:[] };
  const pumps = [[],[],[]]; // saídas 0=Bomba1, 1=Bomba2, 2=Bomba3 (índices 3 e 4 = reset eventos, ignorados)
  const entradas = {}; ENTRADAS_IDX.forEach(i => entradas[i] = []);
  const isMulti = pts.length > 0 && ((pts[pts.length-1]._ts - pts[0]._ts) > 86400000);

  pts.forEach((r, i) => {
    if (i > 0 && (r._ts - pts[i-1]._ts) > threshold) {
      // Insere ponto nulo (gap = offline)
      labels.push('');
      Object.keys(data).forEach(k => data[k].push(null));
      pumps.forEach(p => p.push(null));
      ENTRADAS_IDX.forEach(i => entradas[i].push(null));
    }
    const d = new Date(r.data_update);

    labels.push(isMulti
      ? `${H_PAD(d.getDate())}/${H_PAD(d.getMonth()+1)} ${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
      : `${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
    );
    const s = r.status || {};
    data.nSup.push(parseFloat(s.nivelPrcTanqueSuperior  ?? null));
    data.nInf.push(parseFloat(s.nivelPrcTanqueInferior  ?? null));
    data.vSup.push(parseFloat(s.volumeNivelTanqueSuperior ?? null));
    data.vInf.push(parseFloat(s.volumeNivelTanqueInferior ?? null));
    data.hid.push( parseFloat(s.hidrometro1 ?? null));
    data.vaz1.push(parseFloat(s.vazaoLitroDiaH1 ?? null));
    data.vaz2.push(parseFloat(s.vazaoLitroDiaH2 ?? null));
    try {
      const saidas = JSON.parse(s.saidasDigitais || '[0,0,0]');
      for (let p = 0; p < 3; p++) pumps[p].push(saidas[p] ?? 0);
    } catch { for (let p = 0; p < 3; p++) pumps[p].push(null); }
    try {
      const ent = JSON.parse(s.entradasDigitais || '[]');
      ENTRADAS_IDX.forEach(i => entradas[i].push(ent[i] ?? null));
    } catch { ENTRADAS_IDX.forEach(i => entradas[i].push(null)); }
  });
  return { labels, data, pumps, entradas };
}

// ── Detecção de quedas bruscas (drop > 8% consecutivos) ─────────────────────
function detectAnomalias(labels, nSup, nInf) {
  const anomSup = nSup.map(() => null);
  const anomInf = nInf.map(() => null);
  let count = 0;
  for (let i = 1; i < nSup.length; i++) {
    if (nSup[i] !== null && nSup[i-1] !== null && (nSup[i-1] - nSup[i]) >= 8) {
      anomSup[i] = nSup[i]; count++;
    }
    if (nInf[i] !== null && nInf[i-1] !== null && (nInf[i-1] - nInf[i]) >= 8) {
      anomInf[i] = nInf[i]; count++;
    }
  }
  return { anomSup, anomInf, count };
}

// ── Inicialização da tab ─────────────────────────────────────────────────────
function initHistoricoTab() {
  if (histTabInited) return;
  histTabInited = true;

  const sel = document.getElementById('histSysSelect');
  const ativos = sistemasMonitron.filter(s => s.ativo !== false);
  sel.innerHTML = '<option value="">— Selecione —</option>'
    + ativos.map(s => `<option value="${s.codigo}">${s.local_nome ? esc(s.local_nome)+' — ' : ''}${esc(s.idtexto)}</option>`).join('');

  setPeriodo('hoje');

  const gc = 'rgba(255,255,255,.04)', tc = 'rgba(255,255,255,.25)';
  const base = () => ({
    responsive: true, maintainAspectRatio: false, animation: false,
    spanGaps: false,
    plugins: { legend: { labels: { color: tc, font: { size: 10 }, boxWidth: 12 } } },
    scales: {
      x: { ticks: { color: tc, font: { size: 9, family:'JetBrains Mono' }, maxTicksLimit: 14, maxRotation: 0 }, grid: { color: gc } },
      y: { ticks: { color: tc, font: { size: 9 } }, grid: { color: gc } }
    }
  });

  histChartNivel  = new Chart(document.getElementById('histChartNivel'),  { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartVolume = new Chart(document.getElementById('histChartVolume'), { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartHid    = new Chart(document.getElementById('histChartHid'),    { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartBombas = new Chart(document.getElementById('histChartBombas'), { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = base();
    o.scales.y = { ...o.scales.y, min: -0.1, max: 1.1, ticks: { ...o.scales.y.ticks, callback: v => v === 1 ? 'Ligada' : v === 0 ? 'Deslig.' : '', stepSize: 1 } };
    return o;
  })() });
  histChartVazao  = new Chart(document.getElementById('histChartVazao'),  { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartRede   = new Chart(document.getElementById('histChartRede'),   { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = base();
    o.scales.yLat = { type:'linear', position:'left',  ticks:{ color:tc, font:{size:9}, callback: v => v+'ms' }, grid:{ color:gc }, title:{ display:true, text:'Latência', color:tc, font:{size:9} } };
    o.scales.yWan = { type:'linear', position:'right', min:-0.1, max:1.1, ticks:{ color:tc, font:{size:9}, callback: v => v===1?'UP':v===0?'DOWN':'', stepSize:1 }, grid:{ drawOnChartArea:false } };
    delete o.scales.y;
    return o;
  })() });
}

// ── Busca e renderização ─────────────────────────────────────────────────────
async function buscarHistorico() {
  const codigo = document.getElementById('histSysSelect').value;
  const dtini  = document.getElementById('histDtIni').value;
  const dtfim  = document.getElementById('histDtFim').value;
  if (!codigo || !dtini || !dtfim) { toast('Preencha sistema e período.','error'); return; }

  const btn = document.getElementById('btnBuscarHist');
  const diffMs  = new Date(dtfim) - new Date(dtini);
  const diffH   = diffMs / 3600000;
  const selRes  = document.getElementById('histResolucao').value;
  const resMin  = selRes === 'auto' ? autoResolution(diffMs) : parseInt(selRes);

  // Limite máximo de 3 meses
  const diffDias = diffMs / 86400000;
  if (diffDias > 92) {
    toast('Período máximo permitido é 3 meses (92 dias).', 'error');
    return;
  }

  // Aviso para períodos longos
  if (diffH > 48) {
    const ok = confirm(`Período de ${Math.round(diffDias)} dias com resolução ${resMin}min pode demorar alguns segundos.\n\nContinuar?`);
    if (!ok) return;
  }

  btn.disabled = true;
  btn.innerHTML = diffH > 12
    ? '<span class="spinner"></span> Buscando...'
    : '<span class="spinner"></span>';
  document.getElementById('histInfo').textContent = diffH > 12 ? 'Aguarde, baixando dados...' : '—';

  try {
    const payload = { codigo: parseInt(codigo), dtini: dtini+':00', dtfim: dtfim+':59', resolucao: resMin };
    const hdrs    = { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken };

    const [res, redeRes] = await Promise.all([
      fetch('api/?action=nivel_historico', { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }),
      fetch('api/?action=rede_historico',  { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }).catch(() => null),
    ]);
    const json     = await res.json();
    const redeJson = redeRes ? await redeRes.json().catch(() => null) : null;
    if (!res.ok) { toast(`Erro ${res.status} ao buscar histórico.`, 'error'); return; }
    histRawData = json.data ?? [];

    if (!histRawData.length) { toast('Nenhum dado no período.','error'); return; }

    // resMin e diffMs já calculados antes do fetch
    // Server-side já filtrou pela resolução; groupByTime apenas organiza timestamps
    const pts = groupByTime(histRawData, resMin);
    const cacheInfo = json._cache ?? {};
    const cacheTag  = cacheInfo.hit
      ? `<span style="color:#00e676;font-weight:700">● cache</span> · ${(cacheInfo.criado_em||'').substring(0,16).replace('T',' ')}`
      : `<span style="color:#ffd600;font-weight:700">● ao vivo</span> · ${cacheInfo.registros??0} brutos`;
    document.getElementById('histInfo').innerHTML =
      `${pts.length} pts (${resMin}min) · ${cacheTag}`;

    const { labels, data, pumps, entradas } = insertGaps(pts, resMin);
    const { nSup, nInf, vSup, vInf, hid, vaz1, vaz2 } = data;

    // ── Anomalias ──
    const { anomSup, anomInf, count: nAnom } = detectAnomalias(labels, nSup, nInf);
    const badge = document.getElementById('histAnomaliasBadge');
    if (nAnom > 0) {
      badge.textContent = `⚠ ${nAnom} queda${nAnom>1?'s':''} brusca${nAnom>1?'s':''}`;
      badge.style.display = 'inline';
    } else {
      badge.style.display = 'none';
    }

    // ── Gráfico Nível % ──
    histChartNivel.data.labels = labels;
    histChartNivel.data.datasets = [
      { label:'Superior (%)', data:nSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Inferior (%)', data:nInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Queda Sup.',   data:anomSup, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ff4444', pointBorderColor:'#ff4444', showLine:false },
      { label:'Queda Inf.',   data:anomInf, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ffaa00', pointBorderColor:'#ffaa00', showLine:false },
    ];
    histChartNivel.options.scales.y.min = 0;
    histChartNivel.options.scales.y.max = 100;
    histChartNivel.update();

    // ── Gráfico Volume ──
    histChartVolume.data.labels = labels;
    histChartVolume.data.datasets = [
      { label:'Vol. Superior (L)', data:vSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vol. Inferior (L)', data:vInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartVolume.update();

    // ── Gráfico Hidrômetro ──
    histChartHid.data.labels = labels;
    histChartHid.data.datasets = [
      { label:'Hidrômetro 1 (L)', data:hid, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartHid.update();

    // ── Gráfico Bombas (linhas degrau) ──
    const pumpColors  = ['#00cfff','#ffd600','#00e676'];
    const pumpLabels  = ['Bomba 1','Bomba 2','Bomba 3'];
    const activePumps = pumps.map((p,i) => ({ data:p, idx:i })).filter(({ data }) => data.some(v => v === 1));
    histChartBombas.data.labels = labels;
    histChartBombas.data.datasets = activePumps.map(({ data:d, idx }) => ({
      label: pumpLabels[idx],
      data: d,
      borderColor: pumpColors[idx],
      backgroundColor: 'transparent',
      borderWidth: 2,
      pointRadius: 0,
      stepped: 'before',
      tension: 0,
    }));
    histChartBombas.update();
    document.getElementById('histChartBombasPanel').style.display = activePumps.length ? 'block' : 'none';

    // ── Gráfico Vazão ──
    const temVaz = vaz1.some(v => v !== null && v > 0);
    histChartVazao.data.labels = labels;
    histChartVazao.data.datasets = [
      { label:'Vazão H1 (L/dia)', data:vaz1, borderColor:'#a78bfa', backgroundColor:'rgba(167,139,250,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vazão H2 (L/dia)', data:vaz2, borderColor:'#fb923c', backgroundColor:'rgba(251,146,60,.05)',  borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartVazao.update();
    document.getElementById('histChartVazaoPanel').style.display = temVaz ? 'block' : 'none';

    // ── Gráfico Rede + marcadores no histChartNivel ──────────────────────────
    const temRede = redeJson && !redeJson.sem_dispositivo && !redeJson.sem_dados;
    if (temRede) {
      const rs      = redeJson.series;
      const rLabels = rs.map(r => r.ts.substring(11,16));
      const rLat    = rs.map(r => r.lat  !== null ? parseFloat(r.lat) : null);
      const rWan    = rs.map(r => r.wan  !== null ? parseInt(r.wan)   : null);
      histChartRede.data.labels   = rLabels;
      histChartRede.data.datasets = [
        { label:'Latência (ms)', data:rLat, borderColor:'#ffd600', backgroundColor:'rgba(255,214,0,.05)',   borderWidth:1.5, pointRadius:0, tension:0.3, yAxisID:'yLat', spanGaps:true },
        { label:'WAN Status',   data:rWan, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.12)',   borderWidth:2,   pointRadius:0, stepped:'before', fill:true, yAxisID:'yWan', spanGaps:true },
      ];
      histChartRede.update();
      const rb = document.getElementById('histRedeBadge');
      const nq = redeJson.resumo.quedas;
      if (nq > 0) { rb.textContent = `${nq} queda${nq>1?'s':''} de internet`; rb.style.display='inline'; }
      else rb.style.display = 'none';
      document.getElementById('histChartRedePanel').style.display = 'block';
      // Marcadores de queda no gráfico de nível
      const internetDown = labels.map(lbl =>
        redeJson.quedas_periodos.some(q => lbl >= q.inicio.substring(11,16) && lbl <= q.fim.substring(11,16)) ? 50 : null
      );
      if (internetDown.some(v => v !== null)) {
        histChartNivel.data.datasets.push({ label:'🌐 Internet OFF', data:internetDown, borderColor:'transparent', backgroundColor:'rgba(255,68,68,.18)', fill:true, pointRadius:0, tension:0, order:10 });
        histChartNivel.update();
      }
    } else {
      document.getElementById('histChartRedePanel').style.display = 'none';
    }

    // ── KPIs ──
    const valid  = arr => arr.filter(v => v !== null);
    const avg    = arr => { const v = valid(arr); return v.length ? (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1) : '—'; };
    const minV   = arr => { const v = valid(arr); return v.length ? Math.min(...v) : '—'; };
    const maxV   = arr => { const v = valid(arr); return v.length ? Math.max(...v) : '—'; };
    // Início/Fim = primeiro/último valor válido (cronológico), não min/max
    const hidValidos = hid.filter(v => v !== null && v > 0);
    const hidInicio = hidValidos.length ? hidValidos[0] : '—';
    const hidFim    = hidValidos.length ? hidValidos[hidValidos.length - 1] : '—';
    // Consumo = soma de incrementos positivos (ignora resets do medidor)
    let consumoTotal = 0;
    for (let i = 1; i < hidValidos.length; i++) {
      const diff = hidValidos[i] - hidValidos[i - 1];
      if (diff > 0) consumoTotal += diff;
    }
    const consumo = hidValidos.length > 1 ? consumoTotal.toFixed(2) : '—';

    // Tempo de bomba ligada (soma de pontos com estado 1 × resolução)
    const minBomba = pumps.map((p, i) => {
      const on = p.filter(v => v === 1).length;
      return { idx: i, mins: on * resMin };
    }).filter(b => b.mins > 0);

    const kpis = [
      { label:'Nível Sup. Médio', val: avg(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Sup. Mín.',  val: minV(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Sup. Máx.',  val: maxV(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Inf. Médio', val: avg(nInf)+'%',          color:'#2473d9' },
      { label:'Nível Inf. Mín.',  val: minV(nInf)+'%',          color:'#2473d9' },
      { label:'Nível Inf. Máx.',  val: maxV(nInf)+'%',          color:'#2473d9' },
      { label:'Hidrômetro Início',val: hidInicio !== '—' ? hidInicio.toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#00e676' },
      { label:'Hidrômetro Fim',   val: hidFim    !== '—' ? hidFim.toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#00e676' },
      { label:'Consumo Período',  val: consumo !== '—' ? parseFloat(consumo).toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#ffd600' },
      ...minBomba.map(b => ({
        label: `${pumpLabels[b.idx]} Ligada`,
        val: b.mins >= 60 ? `${Math.floor(b.mins/60)}h${b.mins%60?` ${b.mins%60}min`:''}` : `${b.mins}min`,
        color: pumpColors[b.idx]
      })),
      ...(temRede ? (() => {
        const r = redeJson.resumo;
        const dp = r.disponibilidade_pct;
        const dpColor = dp === null ? 'var(--txt3)' : dp >= 99 ? '#00e676' : dp >= 95 ? '#ffd600' : '#ff4444';
        const fmtM = m => m >= 60 ? `${Math.floor(m/60)}h${m%60?` ${m%60}min`:''}` : `${m}min`;
        return [
          { label:'🌐 Disponibilidade', val: dp !== null ? dp+'%' : '—', color: dpColor,
            sub: r.offline_min > 0 ? fmtM(r.offline_min)+' offline' : 'Sem quedas' },
          { label:'Quedas Internet',    val: String(r.quedas),  color: r.quedas > 0 ? '#ff4444' : '#00e676' },
          { label:'Latência Média',     val: r.latencia_media_ms !== null ? r.latencia_media_ms+' ms' : '—', color:'#ffd600' },
        ];
      })() : []),
    ];

    const kpiEl = document.getElementById('histKpis');
    kpiEl.style.display = 'grid';
    kpiEl.innerHTML = kpis.map(k => `
      <div style="background:var(--bg2);border:1px solid var(--rim2);border-radius:8px;padding:.65rem .9rem">
        <div style="font-size:.59rem;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:.25rem">${k.label}</div>
        <div style="font-size:1.05rem;font-weight:800;color:${k.color};font-family:'JetBrains Mono',monospace">${k.val}</div>
        ${k.sub ? `<div style="font-size:.58rem;color:var(--txt3);margin-top:.1rem">${k.sub}</div>` : ''}
      </div>`).join('');

    ['histChartPanel','histChartVol','histChartHidPanel'].forEach(id => document.getElementById(id).style.display = 'block');
    document.getElementById('histEmpty').style.display = 'none';
    document.getElementById('btnExportCSV').style.display = 'inline-flex';

    // ── Painel Entradas Digitais ──
    const grupoColors = { sistema:'#a78bfa', bomba1:'#00cfff', bomba2:'#ffd600', bomba3:'#00e676', nivel:'#2473d9' };
    const grupoNomes  = { sistema:'Sistema', bomba1:'Bomba 1', bomba2:'Bomba 2', bomba3:'Bomba 3', nivel:'Nível' };
    const fmtMinEnt = m => m >= 60 ? `${Math.floor(m/60)}h${m%60 ? ` ${m%60}m` : ''}` : `${m}min`;
    // Agrupa por grupo
    const grupos = {};
    ENTRADAS_IDX.forEach(i => {
      const g = ENTRADAS_MAP[i].grupo;
      if (!grupos[g]) grupos[g] = [];
      grupos[g].push(i);
    });
    const entEl = document.getElementById('histEntradasGrid');
    entEl.innerHTML = Object.entries(grupos).map(([g, idxs]) => `
      <div style="margin-bottom:.9rem">
        <div style="font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:${grupoColors[g]};margin-bottom:.45rem">${grupoNomes[g]}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:.4rem">
          ${idxs.map(i => {
            const cfg = ENTRADAS_MAP[i];
            const arr = (entradas[i] ?? []).filter(v => v !== null);
            if (!arr.length) return '';
            const minsOn  = arr.filter(v => v === 1).length * resMin;
            const minsOff = arr.filter(v => v === 0).length * resMin;
            const pctOn   = Math.round(arr.filter(v => v === 1).length / arr.length * 100);
            const fw = cfg.fault_when;
            const hasFault = fw !== null && fw !== undefined && arr.some(v => v === fw);
            let count = 0;
            for (let x = 1; x < arr.length; x++) if (arr[x] !== arr[x-1]) count++;
            const varBadge = count > 0 ? `<span style="font-size:.52rem;background:rgba(255,214,0,.15);color:#ffd600;border-radius:3px;padding:1px 4px;margin-left:4px">${count}×</span>` : '';
            const color = hasFault ? '#f0445a' : minsOn > 0 ? '#00e676' : 'var(--txt3)';
            const valTxt = minsOn > 0 ? fmtMinEnt(minsOn) : '0min';
            const subLbl = `${pctOn}% — ${minsOn > 0 ? (cfg.label1 || 'Ativo') : (cfg.label0 || 'Inativo')}`;
            return `<div style="background:var(--bg2);border:1px solid rgba(255,255,255,.07);border-radius:7px;padding:.55rem .75rem${hasFault?';border-color:rgba(240,68,90,.35)':''}">
              <div style="font-size:.58rem;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.2rem">${cfg.label}${varBadge}</div>
              <div style="font-size:1rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:${color}">${valTxt}</div>
              <div style="font-size:.58rem;color:var(--txt3);margin-top:.15rem">${subLbl}</div>
            </div>`;
          }).join('')}
        </div>
      </div>`).join('');
    document.getElementById('histEntradasPanel').style.display = 'block';

  } catch(e) {
    toast('Erro ao buscar histórico.','error');
    console.error(e);
  } finally {
    btn.disabled = false; btn.innerHTML = 'Buscar';
  }
}

// ── Exportar CSV ─────────────────────────────────────────────────────────────
function exportCSV() {
  if (!histRawData.length) return;
  const headers = ['data_update','nivel_sup_pct','nivel_inf_pct','vol_sup_l','vol_inf_l',
                   'hidrometro1_L','hidrometro2_L','vazao_h1_l_dia','vazao_h2_l_dia',
                   'bomba1','bomba2','bomba3',
                   ...ENTRADAS_IDX.map(i => ENTRADAS_MAP[i].label.toLowerCase().replace(/\s/g,'_').replace(/[^a-z0-9_]/g,''))];
  const rows = histRawData.map(r => {
    const s = r.status || {};
    let saidas = [];
    try { saidas = JSON.parse(s.saidasDigitais || '[]'); } catch {}
    return [
      r.data_update,
      s.nivelPrcTanqueSuperior  ?? '',
      s.nivelPrcTanqueInferior  ?? '',
      s.volumeNivelTanqueSuperior ?? '',
      s.volumeNivelTanqueInferior ?? '',
      s.hidrometro1 ?? '',
      s.hidrometro2 ?? '',
      s.vazaoLitroDiaH1 ?? '',
      s.vazaoLitroDiaH2 ?? '',
      ...[0,1,2].map(i => saidas[i] ?? ''),
      ...(() => { let ent=[]; try{ent=JSON.parse(s.entradasDigitais||'[]');}catch{} return ENTRADAS_IDX.map(i=>ent[i]??''); })(),
    ].join(',');
  });
  const csv = '\uFEFF' + [headers.join(','), ...rows].join('\r\n'); // BOM para Excel
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv;charset=utf-8'}));
  const selEl = document.getElementById('histSysSelect');
  const sysNome = selEl.options[selEl.selectedIndex]?.text || 'sistema';
  const dtIni = document.getElementById('histDtIni').value.substring(0,10);
  a.download = `historico_${sysNome.replace(/[^a-z0-9]/gi,'_')}_${dtIni}.csv`;
  a.click();
}

// ── AUDITORIA ────────────────────────────────────────────────────────────────
let _auditOffset = 0;
const _auditLimit = 50;

async function loadAuditoria(offset = 0) {
  _auditOffset = offset;
  const filtro = document.getElementById('auditFiltro')?.value || '';
  const resultado = document.getElementById('auditResultado')?.value || '';
  const de  = document.getElementById('auditDe')?.value || '';
  const ate = document.getElementById('auditAte')?.value || '';
  const grid   = document.getElementById('auditoriaGrid');
  const nav    = document.getElementById('auditoriaNav');
  if (!grid) return;
  grid.innerHTML = '<div class="empty" style="padding:1.5rem 0">Carregando...</div>';

  const q = `&limit=${_auditLimit}&offset=${offset}&filtro=${encodeURIComponent(filtro)}&resultado=${encodeURIComponent(resultado)}&de=${encodeURIComponent(de)}&ate=${encodeURIComponent(ate)}`;
  const res = await api(`admin_auditoria${q}`);
  // Tudo que vem da trilha é texto (pode ter sido digitado por qualquer um, ex.: e-mail no login): sempre escapado.
  const e = v => String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  if (!res || res.error) { grid.innerHTML = `<div class="empty">${e(res?.error || 'Erro')}</div>`; return; }

  const { logs = [], total = 0 } = res;
  if (!logs.length) { grid.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum registro encontrado.</div>'; nav.innerHTML = ''; return; }

  const acoesMap = {
    criar_cliente: '👤 Criar cliente', editar_cliente: '✏️ Editar cliente', excluir_cliente: '🗑️ Excluir cliente',
    salvar_permissoes: '🔑 Permissões', criar_admin: '⭐ Criar admin',
    login_success: '🔓 Login', login_falhou: '⛔ Login não entrou', login_2fa_falhou: '⛔ Código 2FA inválido',
    logout: '🚪 Saída', login_sso: '🔓 Login (vindo do Hidro)', config_update: '⚙️ Configuração do sistema',
    admin_cond_atualizar: '🏢 Condomínio alterado', admin_cond_criar: '🏢 Condomínio criado',
  };
  const corRes = { ok: 'var(--green,#22c55e)', falhou: 'var(--red,#ef4444)', negado: 'var(--yellow,#eab308)' };
  const val = v => v === null || v === undefined || v === '' ? '—' : (typeof v === 'object' ? JSON.stringify(v) : String(v));
  const detalhe = l => {
    const partes = [];
    if (l.mudancas && Object.keys(l.mudancas).length) {
      partes.push(`<table style="width:100%;border-collapse:collapse;font-size:.74rem;margin-bottom:.5rem">
        <thead><tr style="color:var(--txt3);text-align:left"><th style="padding:.2rem .4rem">Campo</th><th style="padding:.2rem .4rem">Antes</th><th style="padding:.2rem .4rem">Depois</th></tr></thead>
        <tbody>${Object.entries(l.mudancas).map(([k, p]) => `<tr style="border-top:1px solid rgba(255,255,255,.05)">
          <td style="padding:.2rem .4rem;font-family:monospace">${e(k)}</td>
          <td style="padding:.2rem .4rem;color:var(--red,#ef4444);word-break:break-all">${e(val(p?.[0]))}</td>
          <td style="padding:.2rem .4rem;color:var(--green,#22c55e);word-break:break-all">${e(val(p?.[1]))}</td></tr>`).join('')}</tbody></table>`);
    }
    const info = [];
    if (l.detalhes && typeof l.detalhes === 'object') Object.entries(l.detalhes).forEach(([k, v]) => info.push(`<b>${e(k)}:</b> ${e(val(v))}`));
    if (l.origem) info.push(`<b>origem:</b> ${e(l.origem)}`);
    if (l.conta_id) info.push(`<b>Conta AquaIoT:</b> #${e(l.conta_id)}`);
    if (l.user_agent) info.push(`<b>navegador:</b> ${e(l.user_agent)}`);
    if (info.length) partes.push(`<div style="font-size:.72rem;color:var(--txt2);line-height:1.5">${info.join(' · ')}</div>`);
    return partes.join('') || '<div style="font-size:.72rem;color:var(--txt3)">Sem detalhes registrados.</div>';
  };

  grid.innerHTML = `<table style="width:100%;border-collapse:collapse;font-size:.78rem">
    <thead><tr style="color:var(--txt3);text-align:left;border-bottom:1px solid var(--rim)">
      <th style="padding:.4rem .6rem;font-weight:600">Data</th>
      <th style="padding:.4rem .6rem;font-weight:600">Quem</th>
      <th style="padding:.4rem .6rem;font-weight:600">Ação</th>
      <th style="padding:.4rem .6rem;font-weight:600">Resultado</th>
      <th style="padding:.4rem .6rem;font-weight:600">Alvo</th>
      <th style="padding:.4rem .6rem;font-weight:600">IP</th>
    </tr></thead>
    <tbody>
      ${logs.map(l => {
        const res = l.resultado || 'ok';
        const temMud = l.mudancas && Object.keys(l.mudancas).length;
        return `<tr style="border-bottom:1px solid rgba(255,255,255,.03);cursor:pointer" onclick="const d=this.nextElementSibling;d.style.display=d.style.display==='none'?'':'none'">
        <td style="padding:.38rem .6rem;color:var(--txt3);white-space:nowrap">${e(l.criado_em?.substring(0,16) || '-')}</td>
        <td style="padding:.38rem .6rem;font-weight:600">${e(l.admin_nome || '-')}</td>
        <td style="padding:.38rem .6rem">${e(acoesMap[l.acao] || l.acao)}${temMud ? ' <span title="tem antes/depois" style="color:var(--cyan)">●</span>' : ''}</td>
        <td style="padding:.38rem .6rem;color:${corRes[res] || 'var(--txt2)'};font-weight:600">${e(res)}</td>
        <td style="padding:.38rem .6rem;color:var(--txt2)">${l.alvo_nome ? `${e(l.alvo_nome)}${l.alvo_tipo ? ' <span style="color:var(--txt3);font-size:.7rem">(' + e(l.alvo_tipo) + (l.alvo_id ? ' #' + e(l.alvo_id) : '') + ')</span>' : ''}` : '-'}</td>
        <td style="padding:.38rem .6rem;color:var(--txt3);font-family:monospace">${e(l.ip || '-')}</td>
      </tr>
      <tr style="display:none;background:rgba(0,207,255,.03)"><td colspan="6" style="padding:.5rem .8rem">${detalhe(l)}</td></tr>`;
      }).join('')}
    </tbody>
  </table>`;

  // Paginação
  const pages = Math.ceil(total / _auditLimit);
  const cur   = Math.floor(offset / _auditLimit) + 1;
  nav.innerHTML = `<span>${total} registro${total !== 1 ? 's' : ''}</span>
    ${offset > 0 ? `<button class="btn btn-outline" onclick="loadAuditoria(${offset - _auditLimit})" style="padding:.25rem .6rem;font-size:.72rem">&#8592; Anterior</button>` : ''}
    <span style="margin:0 .3rem">Pág. ${cur}/${pages || 1}</span>
    ${offset + _auditLimit < total ? `<button class="btn btn-outline" onclick="loadAuditoria(${offset + _auditLimit})" style="padding:.25rem .6rem;font-size:.72rem">Próxima &#8594;</button>` : ''}`;
}

// Busca com debounce no filtro
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('auditFiltro');
  if (inp) {
    let t;
    inp.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => loadAuditoria(0), 350); });
  }
});
