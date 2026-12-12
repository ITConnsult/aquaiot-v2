// ══════════════════════════════════════════════════════════════════════
// ABA FINANCEIRO
// ══════════════════════════════════════════════════════════════════════

const finFmt = v => 'R$ ' + Number(v||0).toLocaleString('pt-BR', {minimumFractionDigits:2});

const FIN_STATUS_LABEL = {
  pendente:    '<span style="color:var(--amber)">● Pendente</span>',
  pago:        '<span style="color:var(--green)">● Pago</span>',
  atrasado:    '<span style="color:var(--red)">● Atrasado</span>',
  isento:      '<span style="color:var(--txt3)">● Isento</span>',
  cancelado:   '<span style="color:var(--txt3)">● Cancelado</span>',
  agendado:    '<span style="color:var(--cyan)">● Agendado</span>',
  em_andamento:'<span style="color:var(--amber)">● Em andamento</span>',
  concluido:   '<span style="color:var(--green)">● Concluído</span>',
};
const FIN_CAT_LABEL  = {
  manutencao:'Manutenção', pecas:'Peças', energia:'Energia', transporte:'Transporte', mao_obra:'Mão de obra',
  pro_labore:'Pró-labore', contabilidade:'Contabilidade', tecnologia:'Tecnologia e hospedagem', impostos:'Impostos (DAS/INSS)',
  bancario:'Banco e tarifas', telefonia:'Telefone e internet', marketing:'Marketing', equipamentos:'Compra de equipamentos',
  administrativo:'Administrativo', outros:'Outros',
};
const FIN_TIPO_LABEL = { preventiva:'Preventiva', corretiva:'Corretiva', instalacao:'Instalação', calibracao:'Calibração', vistoria:'Vistoria', outros:'Outros' };

function finFmtComp(c) {
  if (!c) return '—';
  const [y,m] = c.split('-');
  return new Date(+y,+m-1,1).toLocaleDateString('pt-BR',{month:'short',year:'numeric'}).replace('.',' ').replace(/^\w/,s=>s.toUpperCase());
}
function escHtml(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
/** Escapa conteúdo para uso dentro de template literals (evita quebra com ${} ou `). */
function escTpl(s) {
  return escHtml(s).replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$\{/g, '\\${');
}
/** Tooltip visível (apenas data-tip; sem title nativo para não duplicar). */
function btnTooltip(label) {
  if (!label) return '';
  return ` data-tip="${escHtml(label)}"`;
}

// ── Sub-abas ─────────────────────────────────────────────────────────────
let _finSubAtual = 'cobrancas';
function switchFinSub(sub) {
  _finSubAtual = sub;
  const subIds = { cobrancas:'finSubCob', custos:'finSubCust', servicos:'finSubServ', lucratividade:'finSubLucr',
                   receitas:'finSubRec', recorrentes:'finSubRecor', caixa:'finSubCaixa', resumo:'finSubResumo' };
  const btnIds = { cobrancas:'finSubBtnCob', custos:'finSubBtnCust', servicos:'finSubBtnServ', lucratividade:'finSubBtnLucr',
                   receitas:'finSubBtnRec', recorrentes:'finSubBtnRecor', caixa:'finSubBtnCaixa', resumo:'finSubBtnResumo' };
  Object.entries(subIds).forEach(([k,v]) => {
    document.getElementById(v).style.display = k === sub ? '' : 'none';
    const btn = document.getElementById(btnIds[k]);
    if (btn) btn.classList.toggle('active', k === sub);
  });
  if (sub === 'cobrancas')     loadFinCobrancas();
  if (sub === 'custos')        loadFinCustos();
  if (sub === 'servicos')      loadFinServicos();
  if (sub === 'receitas')      feLoadReceitas();
  if (sub === 'recorrentes')   feLoadRecorrentes();
  if (sub === 'caixa')         feLoadCaixa();
  if (sub === 'resumo')        feLoadResumo();
  // lucratividade carrega apenas ao clicar em Calcular
}

// ── KPI Dashboard ─────────────────────────────────────────────────────────
async function loadFinDash() {
  const dash = await api('fin_dashboard');
  if (!dash || dash.error) return;
  const set = (id, html) => { const e = document.getElementById(id); if (e) e.innerHTML = html; };
  const dmy = d => d ? new Date(d+'T12:00').toLocaleDateString('pt-BR') : '';
  set('finKpiRecebido', finFmt(dash.recebido));
  set('finKpiRecebidoSub', `Mensalidades ${finFmt(dash.recebido_mensal)} · outras ${finFmt(dash.recebido_outras)}`);
  set('finKpiAreceber', finFmt(dash.a_receber));
  set('finKpiAreceberSub', dash.a_receber > 0
    ? (dash.prox_vencimento ? `Próximo vencimento ${dmy(dash.prox_vencimento)}` : 'Outras receitas pendentes')
    : 'Nada em aberto');
  set('finKpiAtrasado', finFmt(dash.atrasado));
  set('finKpiAtrasadoSub', dash.qt_atrasado > 0 ? `${dash.qt_atrasado} cobrança(s) vencida(s)` : 'Nenhuma cobrança vencida');
  set('finKpiCustos', finFmt(dash.total_custos));
  set('finKpiCustosSub', `Pago ${finFmt(dash.custos_pagos)}` + (dash.custos_pendentes > 0 ? ` · <span style="color:var(--amber)">a pagar ${finFmt(dash.custos_pendentes)}</span>` : ''));
  const saldo = document.getElementById('finKpiSaldo');
  if (saldo) { saldo.textContent = finFmt(dash.saldo_mes); saldo.style.color = dash.saldo_mes < 0 ? 'var(--red)' : 'var(--green)'; }
  set('finKpiServicos', String(dash.servicos_abertos));
  const sbBadge = document.getElementById('sbBadgeFinanceiro');
  if (dash.qt_atrasado > 0) { sbBadge.textContent = dash.qt_atrasado; sbBadge.style.display = ''; sbBadge.style.background = 'var(--red)'; }
  else if (dash.qt_pendente > 0) { sbBadge.textContent = dash.qt_pendente; sbBadge.style.display = ''; sbBadge.style.background = ''; }
  else sbBadge.style.display = 'none';
}

async function loadFinanceiro() {
  await loadFinDash();
  if (_finSubAtual === 'cobrancas') loadFinCobrancas();
  else if (_finSubAtual === 'custos') loadFinCustos();
  else if (_finSubAtual === 'servicos') loadFinServicos();
  else if (['receitas','recorrentes','caixa','resumo'].includes(_finSubAtual)) switchFinSub(_finSubAtual);
}

// Inicializa inputs de período
// finCompetencia (mês de uso) abre sempre no mês anterior: é a cobrança emitida
// no dia 1º e que vence no dia 10 do mês corrente.
(function() {
  const now = new Date();
  const ano  = now.getFullYear();
  const mes  = now.getMonth(); // 0-based
  let compAno = ano, compMes = mes - 1;
  if (compMes < 0) { compMes = 11; compAno--; }
  const compVal = compAno + '-' + String(compMes + 1).padStart(2, '0');
  const mesAtual = ano + '-' + String(mes + 1).padStart(2, '0');

  const elComp = document.getElementById('finCompetencia');
  if (elComp && !elComp.value) elComp.value = compVal;

  ['finCustPeriodo','finServPeriodo'].forEach(id => {
    const el = document.getElementById(id); if (el && !el.value) el.value = mesAtual;
  });
})();

// ══════════════════════════════════════════════════════════════════════
// COBRANÇAS
// ══════════════════════════════════════════════════════════════════════

let _finCobSeq = 0; // cancela respostas de chamadas anteriores (race condition)

async function loadFinCobrancas() {
  const seq = ++_finCobSeq;
  // Lê o mês ANTES de qualquer await para capturar o valor atual do seletor
  const comp = document.getElementById('finCompetencia').value || new Date().toISOString().slice(0,7);
  await loadFinDash();
  if (seq !== _finCobSeq) return; // chamada mais recente já foi disparada — descarta esta
  const regra = document.getElementById('finCobRegra');
  if (regra && /^\d{4}-\d{2}$/.test(comp)) {
    const [y, m] = comp.split('-').map(Number);
    const prox = new Date(y, m, 1); // mês seguinte ao de uso
    const mm = String(prox.getMonth() + 1).padStart(2, '0'), yy = prox.getFullYear();
    regra.textContent = `Uso de ${finFmtComp(comp)} → cobrança emitida em 01/${mm}/${yy}, vencimento 10/${mm}/${yy}`;
  }
  const d = await api('fin_cobrancas_listar&competencia=' + comp);
  if (seq !== _finCobSeq) return; // descarta se outra chamada chegou enquanto aguardava
  const el = document.getElementById('finTabela');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar cobranças</div></div>'; return; }
  if (!d.cobrancas || d.cobrancas.length === 0) {
    el.innerHTML = `<div class="empty-state"><div class="empty-icon">💳</div><div class="empty-text">Nenhuma cobrança em ${finFmtComp(comp)}</div><div class="empty-sub">Clique em "Gerar mês" para criar as cobranças automaticamente</div></div>`;
    return;
  }
  const rows = d.cobrancas.map(c => `
    <tr>
      <td><span style="font-weight:600">${escHtml(c.condominio_nome)}</span>${c.reajuste_indice?`<span style="font-size:.68rem;color:var(--txt3);margin-left:.4rem">${escHtml(c.reajuste_indice)}</span>`:''}</td>
      <td style="text-align:right">${finFmt(c.valor)}</td>
      <td>${c.vencimento?new Date(c.vencimento+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td>${FIN_STATUS_LABEL[c.status]||c.status}</td>
      <td>${c.pago_em?new Date(c.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right">${c.valor_pago!=null?finFmt(c.valor_pago):'—'}</td>
      <td>${escHtml(c.forma_pagamento||'—')}</td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        ${c.status==='pendente'||c.status==='atrasado'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem" onclick="abrirFinPag(${c.id},'${escHtml(c.condominio_nome)}','${c.competencia}',${c.valor})">Pagar</button>`:''}
        ${c.status==='pago'||c.status==='cancelado'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--txt3)" onclick="finReabrir(${c.id})">Reabrir</button>`:''}
        ${c.status!=='cancelado'&&c.status!=='pago'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--red)" onclick="finCancelar(${c.id})">Cancelar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--cyan)" onclick="finHistorico(${c.condominio_id},'${escHtml(c.condominio_nome)}')">Hist.</button>
      </div></td>
    </tr>`).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="text-align:left;padding:.5rem .6rem;font-weight:500">Condomínio</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Valor</th>
      <th style="padding:.5rem .6rem;font-weight:500">Vencimento</th>
      <th style="padding:.5rem .6rem;font-weight:500">Status</th>
      <th style="padding:.5rem .6rem;font-weight:500">Pago em</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Valor pago</th>
      <th style="padding:.5rem .6rem;font-weight:500">Forma</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function finGerarMes() {
  const comp = document.getElementById('finCompetencia').value; if (!comp) return;
  if (!confirm(`Gerar as cobranças do uso de ${finFmtComp(comp)} (vencimento dia 10 do mês seguinte)?\nCondomínios sem cobrança neste mês serão incluídos. Isso já acontece sozinho todo dia 1º.`)) return;
  const btn = document.getElementById('btnFinGerar');
  btn.disabled = true; btn.textContent = 'Gerando…';
  const r = await post('fin_gerar_mes', { competencia: comp });
  btn.disabled = false; btn.textContent = '＋ Gerar mês';
  if (r.error) { toast(r.error, 'err'); return; }
  const vencStr = r.vencimento ? new Date(r.vencimento+'T12:00').toLocaleDateString('pt-BR') : '—';
  if (r.criadas > 0) {
    toast(`${r.criadas} cobrança(s) criada(s). Vencimento: ${vencStr}`, 'ok');
  } else if (r.ignoradas > 0) {
    toast(`${r.ignoradas} cobrança(s) já existiam para ${finFmtComp(comp)} — exibindo abaixo.`, 'info');
  } else {
    toast(`Nenhum condomínio com mensalidade cadastrada.`, 'warn');
  }
  loadFinCobrancas();
}

function finNavMes(delta) {
  const el = document.getElementById('finCompetencia');
  if (!el.value) return;
  const [ano, mes] = el.value.split('-').map(Number);
  const d = new Date(ano, mes - 1 + delta, 1);
  el.value = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0');
  loadFinCobrancas();
}

async function finAtualizarAtraso() {
  const r = await post('fin_atualizar_atraso', {});
  if (r.ok) { toast('Status de atraso atualizado.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

function abrirFinPag(id, nome, comp, valor) {
  document.getElementById('finPagId').value = id;
  document.getElementById('finPagData').value = new Date().toISOString().slice(0,10);
  document.getElementById('finPagValor').value = '';
  document.getElementById('finPagForma').value = '';
  document.getElementById('finPagObs').value = '';
  document.getElementById('finPagDesc').textContent = `${nome} — ${finFmtComp(comp)} — ${finFmt(valor)}`;
  document.getElementById('modalFinPag').style.display = 'flex';
}
function fecharFinPag() { document.getElementById('modalFinPag').style.display = 'none'; }

async function confirmarFinPag() {
  const id = +document.getElementById('finPagId').value;
  const data = document.getElementById('finPagData').value;
  const valor = document.getElementById('finPagValor').value;
  const forma = document.getElementById('finPagForma').value;
  const obs = document.getElementById('finPagObs').value;
  if (!data) { toast('Informe a data do pagamento.', 'error'); return; }
  const r = await post('fin_registrar_pagamento', { id, pago_em:data, valor_pago:valor?+valor:null, forma_pagamento:forma, observacao:obs });
  if (r.ok) { fecharFinPag(); toast('Pagamento registrado!', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro ao registrar pagamento.', 'error');
}

async function finCancelar(id) {
  const obs = prompt('Motivo do cancelamento (opcional):'); if (obs === null) return;
  const r = await post('fin_cancelar', { id, observacao: obs });
  if (r.ok) { toast('Cobrança cancelada.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

async function finReabrir(id) {
  if (!confirm('Reabrir esta cobrança como pendente?')) return;
  const r = await post('fin_reabrir', { id });
  if (r.ok) { toast('Cobrança reaberta.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

async function finHistorico(condId, nome) {
  document.getElementById('finHistTitulo').textContent = 'Histórico — ' + nome;
  document.getElementById('finHistBody').innerHTML = '<span class="spinner"></span>';
  document.getElementById('modalFinHist').style.display = 'flex';
  const d = await post('fin_historico_condominio', { condominio_id: condId });
  if (!d || d.error) { document.getElementById('finHistBody').innerHTML = '<div class="empty-state"><div class="empty-text">Erro</div></div>'; return; }
  const rows = (d.historico||[]).map(h => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
      <td style="padding:.35rem .5rem">${finFmtComp(h.competencia)}</td>
      <td style="padding:.35rem .5rem;text-align:right">${finFmt(h.valor)}</td>
      <td style="padding:.35rem .5rem">${FIN_STATUS_LABEL[h.status]||h.status}</td>
      <td style="padding:.35rem .5rem">${h.pago_em?new Date(h.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="padding:.35rem .5rem;text-align:right">${h.valor_pago!=null?finFmt(h.valor_pago):'—'}</td>
      <td style="padding:.35rem .5rem">${escHtml(h.forma_pagamento||'—')}</td>
    </tr>`).join('');
  document.getElementById('finHistBody').innerHTML = rows
    ? `<table style="width:100%;border-collapse:collapse"><thead><tr style="color:var(--txt3);font-size:.75rem">
        <th style="text-align:left;padding:.3rem .5rem;font-weight:500">Mês</th><th style="text-align:right;padding:.3rem .5rem;font-weight:500">Valor</th>
        <th style="text-align:left;padding:.3rem .5rem;font-weight:500">Status</th><th style="text-align:left;padding:.3rem .5rem;font-weight:500">Pago em</th>
        <th style="text-align:right;padding:.3rem .5rem;font-weight:500">Valor pago</th><th style="text-align:left;padding:.3rem .5rem;font-weight:500">Forma</th>
      </tr></thead><tbody>${rows}</tbody></table>`
    : '<div class="empty-state"><div class="empty-text">Nenhum histórico</div></div>';
}

// ══════════════════════════════════════════════════════════════════════
// CUSTOS
// ══════════════════════════════════════════════════════════════════════

let _finCondominios = [];
let _finCustSeq = 0;
let _finServSeq = 0;

async function finCarregarCondominios() {
  if (_finCondominios.length) return;
  const d = await api('fin_condominios_listar');
  if (!d || d.error) return;
  _finCondominios = d.condominios || [];
  const opts = _finCondominios.map(c => `<option value="${c.id}">${escHtml(c.nome)}</option>`).join('');
  document.getElementById('finCustoCondominio').innerHTML = '<option value="">AquaIoT (empresa)</option>' + opts;
  document.getElementById('finServCondominio').innerHTML  = '<option value="">— Selecione —</option>' + opts;
  document.getElementById('finCustCondFiltro').innerHTML  = '<option value="">Todos (empresa e condomínios)</option><option value="empresa">Só custos da empresa</option>' + opts;
  ['feRecCond','feRecorCond'].forEach(id => { const el = document.getElementById(id); if (el) el.innerHTML = '<option value="">— Nenhum —</option>' + opts; });
  document.getElementById('finServCondFiltro').innerHTML  = '<option value="">Todos os condomínios</option>' + opts;
}

async function loadFinCustos() {
  const seq    = ++_finCustSeq;
  const periodo = document.getElementById('finCustPeriodo').value || new Date().toISOString().slice(0,7);
  const condId  = document.getElementById('finCustCondFiltro').value;
  await finCarregarCondominios();
  if (seq !== _finCustSeq) return;
  let qs = 'fin_custos_listar&periodo=' + periodo;
  if (condId) qs += '&condominio_id=' + condId;
  const d = await api(qs);
  if (seq !== _finCustSeq) return;
  const el = document.getElementById('finTabelaCust');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar custos</div></div>'; return; }
  if (!d.custos || d.custos.length === 0) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">📉</div><div class="empty-text">Nenhum custo registrado neste período</div></div>'; return;
  }
  const total    = d.custos.reduce((s,c) => s + +c.valor, 0);
  const pendente = d.custos.filter(c => c.status_pagamento === 'pendente').reduce((s,c) => s + +c.valor, 0);
  const dmy = v => v ? new Date(v+'T12:00').toLocaleDateString('pt-BR') : '—';
  const td  = 'padding:.6rem .6rem;vertical-align:middle;border-bottom:1px solid rgba(255,255,255,.05)';
  const nw  = td + ';white-space:nowrap';
  const btn = 'padding:.25rem .55rem;font-size:.7rem;white-space:nowrap';
  const rows = d.custos.map(c => {
    const dadosJson = escHtml(JSON.stringify(c));
    const pend   = c.status_pagamento === 'pendente';
    const quem   = c.condominio_id ? escHtml(c.condominio_nome) : (c.rateio ? 'AquaIoT · ' + escHtml(finRateioDescricao(c.rateio)) : 'AquaIoT (empresa)');
    const extras = [quem, c.fornecedor ? escHtml(c.fornecedor) : '', c.nota_fiscal ? 'NF ' + escHtml(c.nota_fiscal) : ''].filter(Boolean).join(' · ');
    let situacao;
    if (pend) {
      situacao = `<span style="color:var(--amber);font-weight:600">● A pagar</span>`;
    } else {
      const det = [dmy(c.pago_em), c.forma_pagamento ? escHtml(c.forma_pagamento) : '',
        (c.valor_pago != null && +c.valor_pago !== +c.valor) ? finFmt(c.valor_pago) : ''].filter(Boolean).join(' · ');
      situacao = `<span style="color:var(--green);font-weight:600">● Pago</span><div style="font-size:.7rem;color:var(--txt3);margin-top:.1rem">${det}</div>`;
    }
    return `<tr>
      <td style="${nw};font-size:.78rem;color:var(--txt2)">${dmy(c.data)}</td>
      <td style="${td};min-width:200px">
        <div style="font-weight:600;font-size:.84rem">${escHtml(c.descricao)}</div>
        <div style="font-size:.7rem;color:${c.condominio_id ? 'var(--txt3)' : 'var(--cyan)'};margin-top:.1rem">${extras}</div>
      </td>
      <td style="${nw}"><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.15rem .45rem;border-radius:.3rem">${FIN_CAT_LABEL[c.categoria]||escHtml(c.categoria)}</span></td>
      <td style="${nw};text-align:right;font-weight:600">${finFmt(c.valor)}</td>
      <td style="${nw}">${situacao}</td>
      <td style="${nw};text-align:right">
        ${pend ? `<button class="btn btn-outline" style="${btn};color:var(--green)" onclick="abrirFinCustoPagar(${c.id},${c.valor})">Pagar</button>` : ''}
        <button class="btn btn-outline" style="${btn}" onclick='abrirFinCustoComDados(${dadosJson})'>Editar</button>
        <button class="btn btn-outline" style="${btn};color:var(--red)" title="Excluir" onclick="finCustoExcluir(${c.id})">✕</button>
      </td>
    </tr>`;
  }).join('');
  const th = 'padding:.55rem .6rem;font-weight:500;white-space:nowrap;text-align:left';
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="${th}">Data</th><th style="${th}">Descrição</th><th style="${th}">Categoria</th>
      <th style="${th};text-align:right">Valor</th><th style="${th}">Situação</th><th style="${th};text-align:right">Ações</th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="font-weight:600">
      <td colspan="3" style="padding:.6rem;color:var(--txt3)">Total (${d.custos.length} lançamento${d.custos.length===1?'':'s'})</td>
      <td style="padding:.6rem;text-align:right;white-space:nowrap">${finFmt(total)}</td>
      <td colspan="2" style="padding:.6rem;font-size:.75rem;color:var(--amber);white-space:nowrap">${pendente > 0 ? 'a pagar ' + finFmt(pendente) : ''}</td>
    </tr></tfoot></table></div>`;
}

function finCustoReset() {
  document.getElementById('finCustoId').value = 0;
  document.getElementById('finCustoTitulo').textContent = '📉 Novo Custo';
  document.getElementById('finCustoCondominio').value = '';
  finRateioMontar('finCustoRateio', 'finCustoRateioConds', 'finCustoCondominio', null);
  finCustoRateioToggle();
  document.getElementById('finCustoData').value = new Date().toISOString().slice(0,10);
  document.getElementById('finCustoCategoria').value = 'outros';
  document.getElementById('finCustoDesc').value = '';
  document.getElementById('finCustoValor').value = '';
  document.getElementById('finCustoFornec').value = '';
  document.getElementById('finCustoNF').value = '';
  document.getElementById('finCustoServico').innerHTML = '<option value="">— Nenhuma OS —</option>';
  document.getElementById('finCustoStatusPag').value = 'pendente';
  document.getElementById('finCustoPagoEm').value = '';
  document.getElementById('finCustoValorPago').value = '';
  document.getElementById('finCustoForma').value = '';
  document.getElementById('finCustoObs').value = '';
  finCustoTogglePag();
}

// ── Rateio de custo da empresa entre condomínios ─────────────────────────
// valor salvo: null | 'todos' | 'ids:1,2,5'
function finRateioMontar(chkId, boxId, selectCondId, valor) {
  const box = document.getElementById(boxId);
  const marcados = String(valor || '').startsWith('ids:') ? String(valor).slice(4).split(',') : [];
  const conds = [...document.getElementById(selectCondId).options].filter(o => o.value);
  box.innerHTML = `<div style="font-size:.7rem;color:var(--txt3);margin-bottom:.3rem">Divide o valor igualmente entre os condomínios marcados que foram cobrados no mês. Sem nenhum marcado, divide entre todos os cobrados.</div>
    <div style="display:flex;flex-wrap:wrap;gap:.3rem .9rem">${conds.map(o => `<label style="display:flex;align-items:center;gap:.35rem;margin:0;font-size:.78rem;font-weight:400"><input type="checkbox" value="${escHtml(o.value)}" style="width:auto" ${marcados.includes(o.value) ? 'checked' : ''}>${escHtml(o.textContent)}</label>`).join('')}</div>`;
  document.getElementById(chkId).checked = !!valor;
  finRateioToggle(chkId, boxId);
}
function finRateioToggle(chkId, boxId) {
  document.getElementById(boxId).style.display = document.getElementById(chkId).checked ? '' : 'none';
}
function finRateioValor(chkId, boxId) {
  if (!document.getElementById(chkId).checked) return '';
  const ids = [...document.querySelectorAll('#' + boxId + ' input:checked')].map(i => i.value);
  return ids.length ? 'ids:' + ids.join(',') : 'todos';
}
function finRateioDescricao(rateio) {
  if (!rateio) return '';
  if (rateio === 'todos') return 'rateado entre todos os condomínios';
  const sel = document.getElementById('finCustoCondominio');
  const nomes = String(rateio).slice(4).split(',').map(id => { const o = sel && [...sel.options].find(x => x.value === id); return o ? o.textContent : '#' + id; });
  return 'rateado: ' + nomes.join(', ');
}

function finCustoRateioToggle() {
  const empresa = !document.getElementById('finCustoCondominio').value;
  document.getElementById('fgFinCustoRateio').style.display = empresa ? '' : 'none';
  if (!empresa) { document.getElementById('finCustoRateio').checked = false; finRateioToggle('finCustoRateio', 'finCustoRateioConds'); }
}

async function finCustoCarregarOS() {
  finCustoRateioToggle();
  const condId = document.getElementById('finCustoCondominio').value;
  const sel = document.getElementById('finCustoServico');
  sel.innerHTML = '<option value="">— Nenhuma OS —</option>';
  if (!condId) return;
  const d = await post('fin_servicos_abertos', { condominio_id: condId });
  if (d && d.servicos && d.servicos.length) {
    const tipos = { preventiva:'Prev.', corretiva:'Corr.', instalacao:'Inst.', calibracao:'Cal.', vistoria:'Vist.', outros:'OS' };
    d.servicos.forEach(s => {
      const dt = s.data_abertura ? new Date(s.data_abertura+'T12:00').toLocaleDateString('pt-BR') : '';
      sel.insertAdjacentHTML('beforeend', `<option value="${s.id}">[${tipos[s.tipo]||'OS'} ${dt}] ${escHtml(s.descricao).substring(0,60)}</option>`);
    });
  }
}

async function abrirFinCusto(id) {
  await finCarregarCondominios();
  finCustoReset();
  document.getElementById('modalFinCusto').style.display = 'flex';
}

function abrirFinCustoComDados(dados) {
  finCarregarCondominios().then(() => {
    finCustoReset();
    document.getElementById('finCustoId').value = dados.id || 0;
    document.getElementById('finCustoTitulo').textContent = '📉 Editar Custo';
    document.getElementById('finCustoCondominio').value = dados.condominio_id || '';
    finRateioMontar('finCustoRateio', 'finCustoRateioConds', 'finCustoCondominio', dados.rateio);
    finCustoRateioToggle();
    document.getElementById('finCustoData').value = dados.data || '';
    document.getElementById('finCustoCategoria').value = dados.categoria || 'outros';
    document.getElementById('finCustoDesc').value = dados.descricao || '';
    document.getElementById('finCustoValor').value = dados.valor || '';
    document.getElementById('finCustoFornec').value = dados.fornecedor || '';
    document.getElementById('finCustoNF').value = dados.nota_fiscal || '';
    // Carregar OS do condomínio e pre-selecionar
    if (dados.condominio_id) {
      finCustoCarregarOS().then(() => {
        if (dados.servico_id) document.getElementById('finCustoServico').value = dados.servico_id;
      });
    }
    document.getElementById('finCustoStatusPag').value = dados.status_pagamento || 'pendente';
    document.getElementById('finCustoPagoEm').value = dados.pago_em || '';
    document.getElementById('finCustoValorPago').value = dados.valor_pago || '';
    document.getElementById('finCustoForma').value = dados.forma_pagamento || '';
    document.getElementById('finCustoObs').value = dados.observacao || '';
    finCustoTogglePag();
    document.getElementById('modalFinCusto').style.display = 'flex';
  });
}

function abrirFinCustoPagar(id, valor) {
  finCarregarCondominios().then(() => {
    finCustoReset();
    document.getElementById('finCustoId').value = id;
    document.getElementById('finCustoTitulo').textContent = '📉 Registrar Pagamento — Custo';
    document.getElementById('finCustoStatusPag').value = 'pago';
    document.getElementById('finCustoPagoEm').value = new Date().toISOString().slice(0,10);
    document.getElementById('finCustoValorPago').value = valor || '';
    finCustoTogglePag();
    document.getElementById('modalFinCusto').style.display = 'flex';
  });
}

function finCustoTogglePag() {
  const isPago = document.getElementById('finCustoStatusPag').value === 'pago';
  ['fgCustoPagoEm','fgCustoValorPago','fgCustoForma'].forEach(id => {
    const el = document.getElementById(id); if (el) el.style.display = isPago ? '' : 'none';
  });
}

function fecharFinCusto() { document.getElementById('modalFinCusto').style.display = 'none'; }

async function salvarFinCusto() {
  const payload = {
    id: +document.getElementById('finCustoId').value,
    condominio_id: +document.getElementById('finCustoCondominio').value,
    rateio: finRateioValor('finCustoRateio', 'finCustoRateioConds'),
    data: document.getElementById('finCustoData').value,
    categoria: document.getElementById('finCustoCategoria').value,
    descricao: document.getElementById('finCustoDesc').value.trim(),
    valor: document.getElementById('finCustoValor').value,
    fornecedor: document.getElementById('finCustoFornec').value.trim(),
    nota_fiscal: document.getElementById('finCustoNF').value.trim(),
    servico_id: document.getElementById('finCustoServico').value || '',
    status_pagamento: document.getElementById('finCustoStatusPag').value,
    pago_em: document.getElementById('finCustoPagoEm').value,
    valor_pago: document.getElementById('finCustoValorPago').value,
    forma_pagamento: document.getElementById('finCustoForma').value,
    observacao: document.getElementById('finCustoObs').value.trim(),
  };
  if (!payload.data)          { toast('Informe a data.', 'error'); return; }
  if (!payload.descricao)     { toast('Informe a descrição.', 'error'); return; }
  if (!payload.valor || +payload.valor <= 0) { toast('Informe o valor.', 'error'); return; }
  const r = await post('fin_custo_salvar', payload);
  if (r.ok) { fecharFinCusto(); toast('Custo salvo!', 'success'); loadFinCustos(); }
  else toast(r.error||'Erro ao salvar.', 'error');
}

async function finCustoExcluir(id) {
  if (!confirm('Excluir este custo? Esta ação não pode ser desfeita.')) return;
  const r = await post('fin_custo_excluir', { id });
  if (r.ok) { toast('Custo excluído.', 'success'); loadFinCustos(); }
  else toast(r.error||'Erro.', 'error');
}

// ══════════════════════════════════════════════════════════════════════
// SERVIÇOS
// ══════════════════════════════════════════════════════════════════════

async function loadFinServicos() {
  const seq    = ++_finServSeq;
  const periodo = document.getElementById('finServPeriodo').value || new Date().toISOString().slice(0,7);
  const condId  = document.getElementById('finServCondFiltro').value;
  const status  = document.getElementById('finServStatusFiltro').value;
  await finCarregarCondominios();
  if (seq !== _finServSeq) return;
  let qs = 'fin_servicos_listar&periodo=' + periodo;
  if (condId) qs += '&condominio_id=' + condId;
  if (status) qs += '&status=' + status;
  const d = await api(qs);
  if (seq !== _finServSeq) return;
  const el = document.getElementById('finTabelaServ');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar serviços</div></div>'; return; }
  if (!d.servicos || d.servicos.length === 0) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🔧</div><div class="empty-text">Nenhuma OS registrada neste período</div></div>'; return;
  }
  const rows = d.servicos.map(s => {
    const dadosJson = escHtml(JSON.stringify(s));
    return `<tr>
      <td style="font-size:.75rem;color:var(--txt3)">${s.data_abertura?new Date(s.data_abertura+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td><span style="font-weight:600;font-size:.82rem">${escHtml(s.condominio_nome)}</span></td>
      <td><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${FIN_TIPO_LABEL[s.tipo]||s.tipo}</span></td>
      <td>${FIN_STATUS_LABEL[s.status]||s.status}</td>
      <td style="font-size:.82rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${escHtml(s.descricao)}">${escHtml(s.descricao)}</td>
      <td style="font-size:.78rem">${escHtml(s.tecnico||'—')}</td>
      <td style="text-align:right;font-weight:600">${s.valor!=null?finFmt(s.valor):'—'}</td>
      <td>${FIN_STATUS_LABEL[s.status_pagamento]||s.status_pagamento}</td>
      <td>${s.pago_em?new Date(s.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right;font-size:.82rem">${s.valor_pago!=null?finFmt(s.valor_pago):'—'}</td>
      <td style="font-size:.78rem">${escHtml(s.forma_pagamento||'—')}</td>
      <td style="text-align:center">
        ${+s.qt_custos > 0
          ? `<button class="btn btn-outline" style="padding:.2rem .4rem;font-size:.65rem;color:var(--amber)" title="Ver ${s.qt_custos} custo(s) vinculado(s) — ${finFmt(s.total_custos_vinculados)}" onclick="verCustosOS(${s.id},'${escHtml(s.descricao).substring(0,30)}')">💰 ${s.qt_custos}</button>`
          : '<span style="color:var(--txt3);font-size:.7rem">—</span>'}
      </td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick='abrirFinServicoComDados(${dadosJson})'>Editar</button>
        ${s.status_pagamento==='pendente'&&s.valor?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--green)" onclick="abrirFinServicoPagar(${s.id},${s.valor})">Pagar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick="adicionarCustoOS(${s.id},${s.condominio_id})" title="Adicionar custo vinculado a esta OS">＋ Custo</button>
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--red)" onclick="finServicoExcluir(${s.id})">Excluir</button>
      </div></td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="padding:.5rem .5rem;font-weight:500">Abertura</th><th style="padding:.5rem .5rem;font-weight:500">Condomínio</th>
      <th style="padding:.5rem .5rem;font-weight:500">Tipo</th><th style="padding:.5rem .5rem;font-weight:500">Status</th>
      <th style="padding:.5rem .5rem;font-weight:500">Descrição</th><th style="padding:.5rem .5rem;font-weight:500">Técnico</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor</th><th style="padding:.5rem .5rem;font-weight:500">St. Pag.</th>
      <th style="padding:.5rem .5rem;font-weight:500">Pago em</th><th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor pago</th>
      <th style="padding:.5rem .5rem;font-weight:500">Forma</th>
      <th style="text-align:center;padding:.5rem .5rem;font-weight:500">Custos</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function finServicoReset() {
  document.getElementById('finServId').value = 0;
  document.getElementById('finServTitulo').textContent = '🔧 Nova Ordem de Serviço';
  document.getElementById('finServCondominio').value = '';
  document.getElementById('finServSistema').innerHTML = '<option value="">— Opcional —</option>';
  document.getElementById('finServTipo').value = 'outros';
  document.getElementById('finServStatus').value = 'agendado';
  document.getElementById('finServDataAb').value = new Date().toISOString().slice(0,10);
  document.getElementById('finServDataEx').value = '';
  document.getElementById('finServTecnico').value = '';
  document.getElementById('finServDesc').value = '';
  document.getElementById('finServSolucao').value = '';
  document.getElementById('finServValor').value = '';
  document.getElementById('finServStatusPag').value = 'pendente';
  document.getElementById('finServPagoEm').value = '';
  document.getElementById('finServValorPago').value = '';
  document.getElementById('finServForma').value = '';
  document.getElementById('finServObs').value = '';
  finServTogglePag();
}

async function abrirFinServico(id) {
  await finCarregarCondominios();
  finServicoReset();
  document.getElementById('modalFinServico').style.display = 'flex';
}

function abrirFinServicoComDados(dados) {
  finCarregarCondominios().then(() => {
    finServicoReset();
    document.getElementById('finServId').value = dados.id || 0;
    document.getElementById('finServTitulo').textContent = '🔧 Editar OS';
    document.getElementById('finServCondominio').value = dados.condominio_id || '';
    document.getElementById('finServTipo').value = dados.tipo || 'outros';
    document.getElementById('finServStatus').value = dados.status || 'agendado';
    document.getElementById('finServDataAb').value = dados.data_abertura || '';
    document.getElementById('finServDataEx').value = dados.data_execucao || '';
    document.getElementById('finServTecnico').value = dados.tecnico || '';
    document.getElementById('finServDesc').value = dados.descricao || '';
    document.getElementById('finServSolucao').value = dados.solucao || '';
    document.getElementById('finServValor').value = dados.valor || '';
    document.getElementById('finServStatusPag').value = dados.status_pagamento || 'pendente';
    document.getElementById('finServPagoEm').value = dados.pago_em || '';
    document.getElementById('finServValorPago').value = dados.valor_pago || '';
    document.getElementById('finServForma').value = dados.forma_pagamento || '';
    document.getElementById('finServObs').value = dados.observacao || '';
    finServTogglePag();
    if (dados.condominio_id) {
      finServCarregarSistemas().then(() => {
        if (dados.sistema_codigo) document.getElementById('finServSistema').value = dados.sistema_codigo;
      });
    }
    document.getElementById('modalFinServico').style.display = 'flex';
  });
}

function abrirFinServicoPagar(id, valor) {
  finCarregarCondominios().then(() => {
    finServicoReset();
    document.getElementById('finServId').value = id;
    document.getElementById('finServTitulo').textContent = '🔧 Registrar Pagamento — OS';
    document.getElementById('finServStatusPag').value = 'pago';
    document.getElementById('finServPagoEm').value = new Date().toISOString().slice(0,10);
    document.getElementById('finServValorPago').value = valor || '';
    finServTogglePag();
    document.getElementById('modalFinServico').style.display = 'flex';
  });
}

async function finServCarregarSistemas() {
  const condId = document.getElementById('finServCondominio').value;
  const sel = document.getElementById('finServSistema');
  sel.innerHTML = '<option value="">— Opcional —</option>';
  if (!condId) return;
  const d = await post('fin_sistemas_listar', { condominio_id: condId });
  if (d && d.sistemas && d.sistemas.length)
    d.sistemas.forEach(s => sel.insertAdjacentHTML('beforeend', `<option value="${s.id}">Sistema ${s.nome}</option>`));
}

function finServTogglePag() {
  const isPago = document.getElementById('finServStatusPag').value === 'pago';
  ['fgServPagoEm','fgServValorPago','fgServForma'].forEach(id => {
    const el = document.getElementById(id); if (el) el.style.display = isPago ? '' : 'none';
  });
}

function fecharFinServico() { document.getElementById('modalFinServico').style.display = 'none'; }

async function salvarFinServico() {
  const payload = {
    id: +document.getElementById('finServId').value,
    condominio_id: +document.getElementById('finServCondominio').value,
    sistema_codigo: document.getElementById('finServSistema').value || '',
    tipo: document.getElementById('finServTipo').value,
    status: document.getElementById('finServStatus').value,
    data_abertura: document.getElementById('finServDataAb').value,
    data_execucao: document.getElementById('finServDataEx').value,
    tecnico: document.getElementById('finServTecnico').value.trim(),
    descricao: document.getElementById('finServDesc').value.trim(),
    solucao: document.getElementById('finServSolucao').value.trim(),
    valor: document.getElementById('finServValor').value,
    status_pagamento: document.getElementById('finServStatusPag').value,
    pago_em: document.getElementById('finServPagoEm').value,
    valor_pago: document.getElementById('finServValorPago').value,
    forma_pagamento: document.getElementById('finServForma').value,
    observacao: document.getElementById('finServObs').value.trim(),
  };
  if (!payload.condominio_id) { toast('Selecione o condomínio.', 'error'); return; }
  if (!payload.data_abertura) { toast('Informe a data de abertura.', 'error'); return; }
  if (!payload.descricao)     { toast('Informe a descrição.', 'error'); return; }
  const r = await post('fin_servico_salvar', payload);
  if (r.ok) { fecharFinServico(); toast('OS salva!', 'success'); loadFinServicos(); }
  else toast(r.error||'Erro ao salvar.', 'error');
}

async function finServicoExcluir(id) {
  if (!confirm('Excluir esta OS? Esta ação não pode ser desfeita.')) return;
  const r = await post('fin_servico_excluir', { id });
  if (r.ok) { toast('OS excluída.', 'success'); loadFinServicos(); }
  else toast(r.error||'Erro.', 'error');
}

// ── Vínculo OS → ver / adicionar custos ─────────────────────────────────
async function verCustosOS(servicoId, descOS) {
  // Incrementa seq ANTES do switchFinSub para cancelar o loadFinCustos genérico que ele dispara
  const seq = ++_finCustSeq;
  switchFinSub('custos');
  const el = document.getElementById('finTabelaCust');
  el.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span></div>';
  const d = await api('fin_custos_listar&servico_id=' + servicoId);
  if (seq !== _finCustSeq) return;
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar</div></div>'; return; }
  if (!d.custos || d.custos.length === 0) {
    el.innerHTML = `<div class="empty-state"><div class="empty-icon">📉</div><div class="empty-text">Nenhum custo vinculado a esta OS</div><button class="btn btn-primary" style="margin-top:.8rem" onclick="adicionarCustoOS(${servicoId},0)">＋ Adicionar custo</button></div>`;
    return;
  }
  const total = d.custos.reduce((s,c) => s + +c.valor, 0);
  const rows = d.custos.map(c => {
    const dadosJson = escHtml(JSON.stringify(c));
    return `<tr>
      <td style="font-size:.75rem;color:var(--txt3)">${c.data?new Date(c.data+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td><span style="font-weight:600;font-size:.82rem">${escHtml(c.condominio_nome)}</span></td>
      <td><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${FIN_CAT_LABEL[c.categoria]||c.categoria}</span></td>
      <td style="font-size:.82rem">${escHtml(c.descricao)}</td>
      <td style="text-align:right;font-weight:600">${finFmt(c.valor)}</td>
      <td style="font-size:.78rem">${escHtml(c.fornecedor||'—')}</td>
      <td>${FIN_STATUS_LABEL[c.status_pagamento]||c.status_pagamento}</td>
      <td>${c.pago_em?new Date(c.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right;font-size:.82rem">${c.valor_pago!=null?finFmt(c.valor_pago):'—'}</td>
      <td style="font-size:.78rem">${escHtml(c.forma_pagamento||'—')}</td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick='abrirFinCustoComDados(${dadosJson})'>Editar</button>
        ${c.status_pagamento==='pendente'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--green)" onclick="abrirFinCustoPagar(${c.id},${c.valor})">Pagar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--red)" onclick="finCustoExcluir(${c.id})">Excluir</button>
      </div></td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="font-size:.78rem;color:var(--txt3);margin-bottom:.5rem;padding:.3rem .5rem;background:rgba(255,180,0,.08);border-radius:.4rem;border-left:3px solid var(--amber)">
    Custos vinculados à OS: <strong>${escHtml(descOS)}</strong>
    <button class="btn btn-outline" style="padding:.1rem .4rem;font-size:.65rem;margin-left:.5rem" onclick="loadFinCustos()">Ver todos</button>
  </div>
  <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="padding:.5rem .5rem;font-weight:500">Data</th><th style="padding:.5rem .5rem;font-weight:500">Condomínio</th>
      <th style="padding:.5rem .5rem;font-weight:500">Categoria</th><th style="padding:.5rem .5rem;font-weight:500">Descrição</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor</th><th style="padding:.5rem .5rem;font-weight:500">Fornecedor</th>
      <th style="padding:.5rem .5rem;font-weight:500">St. Pag.</th><th style="padding:.5rem .5rem;font-weight:500">Pago em</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor pago</th><th style="padding:.5rem .5rem;font-weight:500">Forma</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="border-top:1px solid rgba(255,255,255,.1);font-weight:600">
      <td colspan="4" style="padding:.5rem;color:var(--txt3)">Total (${d.custos.length} custo(s))</td>
      <td style="text-align:right;padding:.5rem">${finFmt(total)}</td>
      <td colspan="6"></td>
    </tr></tfoot></table></div>`;
}

async function adicionarCustoOS(servicoId, condId) {
  await finCarregarCondominios();
  finCustoReset();
  if (condId) {
    document.getElementById('finCustoCondominio').value = condId;
    await finCustoCarregarOS();
    document.getElementById('finCustoServico').value = servicoId;
  }
  document.getElementById('finCustoTitulo').textContent = '📉 Novo Custo — vinculado à OS';
  document.getElementById('modalFinCusto').style.display = 'flex';
}

// ══════════════════════════════════════════════════════════════════════
// LUCRATIVIDADE
// ══════════════════════════════════════════════════════════════════════

function finLucrTipoChange() {
  const tipo = document.getElementById('finLucrTipo').value;
  document.getElementById('finLucrMes').style.display = tipo === 'mes' ? '' : 'none';
  document.getElementById('finLucrAno').style.display = tipo === 'ano' ? '' : 'none';
}

(function() {
  const mes = new Date().toISOString().slice(0,7);
  const ano = new Date().getFullYear();
  const m = document.getElementById('finLucrMes'); if (m && !m.value) m.value = mes;
  const a = document.getElementById('finLucrAno'); if (a && !a.value) a.value = ano;
})();

async function loadFinLucratividade() {
  const tipo    = document.getElementById('finLucrTipo').value;
  const periodo = tipo === 'ano'
    ? document.getElementById('finLucrAno').value
    : document.getElementById('finLucrMes').value;
  if (!periodo) { toast('Selecione o período.', 'error'); return; }

  const el = document.getElementById('finTabelaLucr');
  el.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span></div>';

  const d = await api(`fin_lucratividade&tipo=${tipo}&periodo=${periodo}`);
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao calcular</div></div>'; return; }
  const E = d.empresa || { receitas: 0, a_receber: 0, custos_gerais: 0, resultado: 0, resultado_geral: 0, margem_geral: null };
  if ((!d.lucratividade || d.lucratividade.length === 0) && !E.receitas && !E.custos_gerais) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">📊</div><div class="empty-text">Nenhum dado financeiro neste período</div></div>';
    return;
  }

  const T = d.totais;
  const corMargem = m => m === null ? 'var(--txt3)' : m >= 50 ? 'var(--green)' : m >= 0 ? 'var(--amber)' : 'var(--red)';
  const fmtMargem = m => m === null ? '—' : `<span style="color:${corMargem(m)};font-weight:700">${m > 0 ? '+' : ''}${m}%</span>`;
  const td = 'padding:.55rem .6rem;white-space:nowrap';
  const nada = '<span style="color:var(--txt3)">—</span>';
  const cor = v => v >= 0 ? 'var(--green)' : 'var(--red)';

  const custoCel = (total, rat) => total > 0
    ? `<span style="color:var(--red)">${finFmt(total)}</span>${rat > 0 ? `<div style="font-size:.68rem;color:var(--txt3)">rateio ${finFmt(rat)}</div>` : ''}`
    : nada;

  const receitaCel = (v, aberto) => v > 0
    ? `<span style="color:var(--green)">${finFmt(v)}</span>${aberto > 0 ? `<div style="font-size:.68rem;color:var(--txt3)">a receber ${finFmt(aberto)}</div>` : ''}`
    : nada;

  const rows = d.lucratividade.map(r => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="${td};font-weight:600;font-size:.82rem">${escHtml(r.condominio_nome)}</td>
      <td style="${td};text-align:right;color:var(--txt3)">${r.mensalidade?finFmt(r.mensalidade):'—'}</td>
      <td style="${td};text-align:right">${receitaCel(r.cobrado, r.a_receber)}</td>
      <td style="${td};text-align:right">${custoCel(r.total_custos, r.custos_rateados)}</td>
      <td style="${td};text-align:right;font-weight:700;color:${cor(r.lucro_bruto)}">${finFmt(r.lucro_bruto)}</td>
      <td style="${td};text-align:center">${fmtMargem(r.margem)}</td>
    </tr>`).join('');

  const sec = t => `<tr><td colspan="6" style="padding:.8rem .6rem .35rem;font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">${t}</td></tr>`;
  const linhaEmpresa = `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="${td};font-weight:600;font-size:.82rem;color:var(--cyan)">AquaIoT (empresa)
        <div style="font-size:.68rem;color:var(--txt3);font-weight:400">Outras receitas e custos gerais (não rateados)</div></td>
      <td style="${td};text-align:right;color:var(--txt3)">—</td>
      <td style="${td};text-align:right">${receitaCel(E.receitas + E.a_receber, E.a_receber)}</td>
      <td style="${td};text-align:right">${custoCel(E.custos_gerais, 0)}</td>
      <td style="${td};text-align:right;font-weight:700;color:${cor(E.resultado)}">${finFmt(E.resultado)}</td>
      <td style="${td};text-align:center">—</td>
    </tr>`;

  const th = 'padding:.5rem .6rem;font-weight:600;white-space:nowrap';
  el.innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em">
        <th style="${th};text-align:left"></th>
        <th style="${th};text-align:right">Mensalidade</th>
        <th style="${th};text-align:right">Receita</th>
        <th style="${th};text-align:right">Custos</th>
        <th style="${th};text-align:right">Lucro</th>
        <th style="${th};text-align:center">Margem</th>
      </tr></thead>
      <tbody>
        ${rows ? sec('Condomínios') + rows : ''}
        ${rows ? `<tr style="background:rgba(255,255,255,.03)">
          <td style="${td};font-weight:700">Subtotal condomínios (${d.lucratividade.length})</td><td></td>
          <td style="${td};text-align:right;font-weight:700">${receitaCel(T.cobrado, T.a_receber)}</td>
          <td style="${td};text-align:right;font-weight:700">${custoCel(T.custos, T.custos_rateados)}</td>
          <td style="${td};text-align:right;font-weight:700;color:${cor(T.lucro_bruto)}">${finFmt(T.lucro_bruto)}</td>
          <td style="${td};text-align:center">${fmtMargem(T.margem)}</td></tr>` : ''}
        ${sec('Empresa')}
        ${linhaEmpresa}
      </tbody>
      <tfoot><tr style="border-top:2px solid rgba(255,255,255,.15);background:rgba(255,255,255,.05)">
        <td style="${td};font-weight:700" colspan="4">RESULTADO GERAL DA AQUAIOT
          <div style="font-size:.68rem;color:var(--txt3);font-weight:400">Lucro dos condomínios + resultado da empresa</div></td>
        <td style="${td};text-align:right;font-weight:800;font-size:.95rem;color:${cor(E.resultado_geral)}">${finFmt(E.resultado_geral)}</td>
        <td style="${td};text-align:center">${fmtMargem(E.margem_geral)}</td>
      </tr></tfoot>
    </table></div>
    <div style="font-size:.7rem;color:var(--txt3);margin-top:.6rem">Receita = mensalidades do mês de uso (faturadas, pagas ou não) e outras receitas do mês. Custos com "rateio" são custos da empresa divididos igualmente entre os condomínios cobrados no mês. Marque a opção "Ratear entre os condomínios" no custo ou no recorrente.</div>`;
}

// ── Hook no switchTab ────────────────────────────────────────────────────
(function() {
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'financeiro') loadFinanceiro();
    if (n === 'orcamento') loadOrcamento();
  };
})();

// ── Fecha modais ao clicar fora ──────────────────────────────────────────
['modalFinPag','modalFinHist','modalFinCusto','modalFinServico','modalFeReceita','modalFeRecorrente','modalFeCaixa'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });
});

// ═══════════════════════════════════════════════════════════════════════════
// MÓDULO ORÇAMENTO
// ═══════════════════════════════════════════════════════════════════════════
let _orcLoaded = false;
let _orcProdutos = [], _orcServicos = [], _orcKits = [], _orcVendedores = [], _orcCondominios = [];
let _orcKitItensTemp = [];
let _orcItensModal = [], _orcItensModalKey = 0, _orcFirstKitId = null;

const orcFmt = v => 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});

/** Exibe data (ISO ou datetime) como DD-MM-AAAA */
function orcFmtData(d) {
  if (!d) return '—';
  const s = String(d).trim().slice(0, 10);
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}-${m[2]}-${m[1]}` : s;
}
/** ISO YYYY-MM-DD → valor para input DD-MM-AAAA */
function orcIsoToInputDate(iso) {
  if (!iso) return '';
  const s = String(iso).trim().slice(0, 10);
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}-${m[2]}-${m[1]}` : s;
}
/** DD-MM-AAAA, DD/MM/AAAA ou ISO → YYYY-MM-DD para API */
function orcInputDateToIso(v) {
  const s = String(v || '').trim();
  if (!s) return null;
  const br = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
  if (br) {
    const dd = br[1].padStart(2, '0');
    const mm = br[2].padStart(2, '0');
    const yyyy = br[3];
    if (+mm < 1 || +mm > 12 || +dd < 1 || +dd > 31) return null;
    return `${yyyy}-${mm}-${dd}`;
  }
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
  return null;
}
function orcHojeInputDate() {
  return orcIsoToInputDate(new Date().toISOString().slice(0, 10));
}
function orcMaskDateBrInput(el) {
  if (!el || el.dataset.orcDateBr) return;
  el.dataset.orcDateBr = '1';
  el.type = 'text';
  el.setAttribute('placeholder', 'DD-MM-AAAA');
  el.setAttribute('inputmode', 'numeric');
  el.setAttribute('maxlength', '10');
  el.autocomplete = 'off';
  el.addEventListener('input', () => {
    let d = el.value.replace(/\D/g, '').slice(0, 8);
    if (d.length > 4) el.value = `${d.slice(0, 2)}-${d.slice(2, 4)}-${d.slice(4)}`;
    else if (d.length > 2) el.value = `${d.slice(0, 2)}-${d.slice(2)}`;
    else el.value = d;
  });
}
function orcInitOrcDateInputs() {
  ['orcValidade', 'orcPagarComData'].forEach(id => {
    const el = document.getElementById(id);
    if (el) orcMaskDateBrInput(el);
  });
}

/** Resposta de orc_orcamento_get: itens/totais/histórico vêm dentro de orcamento. */
function _orcItemTotal(it) {
  const q = _orcParseQty(it.quantidade);
  const v = parseFloat(it.valor_unitario) || 0;
  const d = parseFloat(it.desconto_item_pct) || 0;
  const calc = q * v * (1 - d / 100);
  if (it.total_item != null && it.total_item !== '') {
    const stored = parseFloat(it.total_item);
    if (Number.isFinite(stored) && stored > 0) return stored;
  }
  return calc;
}
function _orcUnpackGet(d) {
  if (!d || d.error) return null;
  const o = d.orcamento || d;
  const itens = (o.itens || d.itens || []).map(it => {
    const norm = _orcItemFromApi(it);
    return { ...it, ...norm, total_item: _orcItemTotal({ ...it, quantidade: norm.quantidade }) };
  });
  return {
    orcamento: o,
    itens,
    totais: o.totais || d.totais || {},
    historico: o.historico || d.historico || [],
  };
}
const orcParseMoeda = s => parseFloat(String(s).replace(/[^\d,.-]/g,'').replace(',','.')) || 0;

/** Quantidade vinda do MySQL (ex.: "17.000") ou do formulário. */
function _orcParseQty(v) {
  if (v == null || v === '') return 1;
  if (typeof v === 'number' && Number.isFinite(v) && v > 0) return v;
  const s = String(v).trim().replace(',', '.');
  const n = parseFloat(s);
  return Number.isFinite(n) && n > 0 ? n : 1;
}

function _orcQtyInputValue(q) {
  const n = _orcParseQty(q);
  return Number.isInteger(n) ? String(n) : String(n);
}

function _orcItemFromApi(it) {
  let q = _orcParseQty(it.quantidade);
  const v = parseFloat(it.valor_unitario) || 0;
  const d = parseFloat(it.desconto_item_pct) || 0;
  const total = it.total_item != null && it.total_item !== ''
    ? parseFloat(it.total_item)
    : q * v * (1 - d / 100);
  if (v > 0 && total > 0) {
    const implied = total / (v * (1 - d / 100));
    if (implied > 0 && Math.abs(implied - q) > 0.009) {
      q = Math.round(implied * 1000) / 1000;
    }
  }
  return {
    tipo: it.tipo,
    produto_id: it.produto_id || null,
    servico_id: it.servico_id || null,
    descricao: it.descricao,
    quantidade: q,
    valor_unitario: parseFloat(it.valor_unitario) || 0,
    desconto_item_pct: parseFloat(it.desconto_item_pct) || 0,
    custo_unitario: parseFloat(it.custo_unitario || 0) || 0,
  };
}

const ORC_STATUS_BADGE = {
  rascunho: '<span style="background:rgba(107,143,173,.2);color:var(--txt2);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Rascunho</span>',
  enviado:  '<span style="background:rgba(0,180,255,.2);color:var(--cyan);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Enviado</span>',
  aprovado: '<span style="background:rgba(0,217,126,.2);color:var(--green);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Aprovado</span>',
  reprovado:'<span style="background:rgba(240,68,90,.2);color:var(--red);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Reprovado</span>',
  cancelado:'<span style="background:rgba(240,68,90,.15);color:var(--red);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:600">Cancelado</span>',
  expirado: '<span style="background:rgba(245,166,35,.15);color:var(--amber);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:600">Expirado</span>',
};

function switchOrcSub(sub) {
  ['pedidos','orcamentos','catalogo','comissoes','metas','dashboard','proposta','composicao'].forEach(s => {
    const btn = document.getElementById('orcSub-'+s);
    const pane = document.getElementById('orcPane-'+s);
    if (btn) btn.classList.toggle('active', s === sub);
    if (pane) pane.style.display = s === sub ? '' : 'none';
  });
  if (sub === 'pedidos' && typeof spCarregar === 'function') spCarregar();
  if (sub === 'catalogo') { switchOrcCatSub('produtos'); loadOrcProdutos(); }
  if (sub === 'comissoes') loadOrcComissoes();
  if (sub === 'metas') loadOrcMetas();
  if (sub === 'proposta') { propInitWizard(); propLoadLista(); }
  if (sub === 'composicao') propInitComposicaoAdmin();
}

function switchOrcCatSub(sub) {
  ['produtos','servicos','kits','condicoes'].forEach(s => {
    document.getElementById('orcCatSub-'+s).classList.toggle('active', s === sub);
    document.getElementById('orcCatPane-'+s).style.display = s === sub ? '' : 'none';
  });
  if (sub === 'produtos') loadOrcProdutos();
  if (sub === 'servicos') loadOrcServicos();
  if (sub === 'kits') loadOrcKits();
  if (sub === 'condicoes') loadOrcCondicoes();
}

let _orcCondicoes = [];
async function loadOrcCondicoes() {
  const d = await api('orc_condicoes_pag_get');
  _orcCondicoes = d.condicoes || [];
  const el = document.getElementById('orcCondicoesEdit');
  if (el) el.value = _orcCondicoes.join('\n');
  _orcPreencherSelectCondicoes();
}

function _orcPreencherSelectCondicoes() {
  const sels = ['orcCondicao'];
  sels.forEach(id => {
    const s = document.getElementById(id);
    if (!s) return;
    const cur = s.value;
    s.innerHTML = '<option value="">— Selecione —</option>'
      + _orcCondicoes.map(c => `<option value="${escHtml(c)}">${escHtml(c)}</option>`).join('');
    s.value = cur;
  });
}

async function salvarCondicoesPag() {
  const raw = document.getElementById('orcCondicoesEdit').value;
  const lista = raw.split('\n').map(s => s.trim()).filter(Boolean);
  const r = await post('orc_condicoes_pag_save', {condicoes: lista});
  if (r.error) { toast(r.error, 'err'); return; }
  _orcCondicoes = lista;
  _orcPreencherSelectCondicoes();
  toast('Condições salvas!', 'ok');
}

async function loadOrcamento() {
  if (_orcLoaded) return;
  _orcLoaded = true;
  // Inicializa mês default
  const mesEl = document.getElementById('orcFiltroMes');
  if (!mesEl.value) mesEl.value = new Date().toISOString().slice(0,7);
  document.getElementById('orcDashMes').value = new Date().toISOString().slice(0,7);
  document.getElementById('orcMetaFiltroMes').value = new Date().toISOString().slice(0,7);

  await Promise.all([_orcCarregarVendedores(), _orcCarregarCondominios(), _orcCarregarKitsSelect()]);
  orcInitOrcDateInputs();
  loadOrcamentos();
}

async function _orcCarregarVendedores() {
  const d = await api('orc_vendedores_listar');
  _orcVendedores = d.vendedores || [];
  const opts = '<option value="">— Todos —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcFiltroVendedor','orcComFiltroVendedor'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = opts; });
  const optsSemTodos = '<option value="">— Sem vendedor —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcVendedorId'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = optsSemTodos; });
  const optsMeta = '<option value="">— Global (todos) —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcMetaVendedor'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = optsMeta; });
}

async function _orcCarregarCondominios() {
  const d = await api('orc_condominios_listar');
  _orcCondominios = d.condominios || [];
  const opts = '<option value="">— Nenhum (lead) —</option>' + _orcCondominios.map(c => `<option value="${c.id}">${escHtml(c.nome)}</option>`).join('');
  document.getElementById('orcCondominioId').innerHTML = opts;
}

async function _orcCarregarKitsSelect() {
  const [dk, dp, ds, dc] = await Promise.all([api('orc_kits_listar'), api('orc_produtos_listar'), api('orc_servicos_listar'), api('orc_condicoes_pag_get')]);
  _orcKits      = dk.kits     || [];
  _orcProdutos  = dp.produtos || [];
  _orcServicos  = ds.servicos || [];
  _orcCondicoes = dc.condicoes || [];
  _orcPopularAddSelects();
  _orcPreencherSelectCondicoes();
}

function _orcPopularAddSelects() {
  const atv = arr => arr.filter(x => x.ativo != '0' && x.ativo != 0);
  const el  = id  => document.getElementById(id);
  if (el('orcAddKitSel'))  el('orcAddKitSel').innerHTML  = '<option value="">— Kit —</option>'     + atv(_orcKits).map(k    => `<option value="${k.id}">${escHtml(k.nome)}</option>`).join('');
  if (el('orcAddProdSel')) el('orcAddProdSel').innerHTML = '<option value="">— Produto —</option>' + atv(_orcProdutos).map(p => `<option value="${p.id}">${escHtml(p.nome)}</option>`).join('');
  if (el('orcAddServSel')) el('orcAddServSel').innerHTML = '<option value="">— Serviço —</option>' + atv(_orcServicos).map(s => `<option value="${s.id}">${escHtml(s.nome)}</option>`).join('');
}

// ── Item builder inline do modal ────────────────────────────────────────────
function orcAdicionarKit() {
  const kitId = document.getElementById('orcAddKitSel').value;
  if (!kitId) return;
  const k = _orcKits.find(x => x.id == kitId);
  if (!k) return;
  if (_orcFirstKitId === null) _orcFirstKitId = parseInt(kitId);
  const campo = document.getElementById('orcMensalidadeProposta');
  if (k.mensalidade && campo && !campo.value) campo.value = parseFloat(k.mensalidade).toFixed(2).replace('.', ',');
  const itens = k.itens || [];
  if (!itens.length) {
    _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'personalizado', produto_id:null, servico_id:null, descricao:k.nome, quantidade:1, valor_unitario:parseFloat(k.mensalidade||0), desconto_item_pct:0, custo_unitario:0 });
  } else {
    itens.forEach(it => _orcItensModal.push({ _key:++_orcItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.nome||it.descricao||k.nome, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:0, custo_unitario:parseFloat(it.custo_unitario||0) }));
  }
  document.getElementById('orcAddKitSel').value = '';
  orcRenderItensModal();
}

function orcAdicionarProduto() {
  const prodId = document.getElementById('orcAddProdSel').value;
  if (!prodId) return;
  const p = _orcProdutos.find(x => x.id == prodId);
  if (!p) return;
  _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'produto', produto_id:parseInt(prodId), servico_id:null, descricao:p.nome, quantidade:1, valor_unitario:parseFloat(p.preco_venda)||0, desconto_item_pct:0, custo_unitario:parseFloat(p.custo_unitario||0) });
  document.getElementById('orcAddProdSel').value = '';
  orcRenderItensModal();
}

function orcAdicionarServico() {
  const servId = document.getElementById('orcAddServSel').value;
  if (!servId) return;
  const s = _orcServicos.find(x => x.id == servId);
  if (!s) return;
  _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'servico', produto_id:null, servico_id:parseInt(servId), descricao:s.nome, quantidade:1, valor_unitario:parseFloat(s.valor_unitario)||0, desconto_item_pct:0, custo_unitario:parseFloat(s.custo_interno||0) });
  document.getElementById('orcAddServSel').value = '';
  orcRenderItensModal();
}

function orcRemoverItemModal(key) {
  _orcItensModal = _orcItensModal.filter(i => i._key !== key);
  orcRenderItensModal();
}

function _orcUpdateItemQty(key, val) {
  const i = _orcItensModal.find(x => x._key === key);
  if (i) { i.quantidade = _orcParseQty(val); orcRenderItensTotal(); }
}
function _orcUpdateItemVal(key, val) { const i = _orcItensModal.find(x => x._key === key); if (i) { i.valor_unitario = orcParseMoeda(val); orcRenderItensTotal(); } }

function orcRenderItensModal() {
  const wrap = document.getElementById('orcItensModalWrap');
  if (!wrap) return;
  if (!_orcItensModal.length) {
    wrap.innerHTML = '<div class="empty" style="padding:.5rem 0;font-size:.78rem;color:var(--txt3)">Nenhum item. Use os botões acima para montar o orçamento.</div>';
    const tot = document.getElementById('orcItensModalTotal'); if (tot) tot.innerHTML = '';
    return;
  }
  const badge = t => ({produto:'<span class="orc-badge orc-badge--prod">PROD</span>',servico:'<span class="orc-badge orc-badge--serv">SERV</span>'})[t]||'<span class="orc-badge orc-badge--item">ITEM</span>';
  const rows = _orcItensModal.map(it => `
    <tr>
      <td>${badge(it.tipo)} ${escHtml(it.descricao)}</td>
      <td class="orc-itens-table__qtd"><input type="text" inputmode="decimal" class="orc-field-input orc-field-input--sm orc-field-input--qty" value="${_orcQtyInputValue(it.quantidade)}" oninput="_orcUpdateItemQty(${it._key},this.value)" title="Quantidade"></td>
      <td><input type="text" class="orc-field-input orc-field-input--sm orc-field-input--money" value="${parseFloat(it.valor_unitario).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})}" oninput="_orcUpdateItemVal(${it._key},this.value)"></td>
      <td data-rowtotal="${it._key}" style="text-align:right;font-weight:600;color:var(--cyan);white-space:nowrap">${orcFmt(it.quantidade*it.valor_unitario*(1-(it.desconto_item_pct||0)/100))}</td>
      <td><button type="button" class="btn btn-danger" style="padding:.2rem .45rem;font-size:.7rem;line-height:1" onclick="orcRemoverItemModal(${it._key})" title="Remover">✕</button></td>
    </tr>`).join('');
  wrap.innerHTML = `<table class="orc-itens-table">
    <thead><tr>
      <th style="text-align:left">Item</th>
      <th style="text-align:center">Qtd</th>
      <th style="text-align:right">Unit. (R$)</th>
      <th style="text-align:right">Total</th>
      <th></th>
    </tr></thead><tbody>${rows}</tbody></table>`;
  orcRenderItensTotal();
}

function orcRenderItensTotal() {
  let tot = 0;
  _orcItensModal.forEach(i => {
    const rt = i.quantidade * i.valor_unitario * (1 - (i.desconto_item_pct || 0) / 100);
    tot += rt;
    const el = document.querySelector(`[data-rowtotal="${i._key}"]`);
    if (el) el.textContent = orcFmt(rt);
  });
  const el = document.getElementById('orcItensModalTotal');
  if (el) el.innerHTML = tot > 0 ? `Total dos itens: <strong style="color:var(--cyan)">${orcFmt(tot)}</strong>` : '';
}

// ── ORÇAMENTOS LIST ─────────────────────────────────────────────────────
async function loadOrcamentos() {
  const status   = document.getElementById('orcFiltroStatus').value;
  const vendedor = document.getElementById('orcFiltroVendedor').value;
  const mes      = document.getElementById('orcFiltroMes').value;
  let qs = 'orc_orcamentos_listar';
  const p = [];
  if (status)   p.push('status='+encodeURIComponent(status));
  if (vendedor) p.push('vendedor_id='+vendedor);
  if (mes)      p.push('periodo='+mes);
  if (p.length) qs += '&' + p.join('&');

  document.getElementById('orcTabelaOrcamentos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(qs);
  const orcs = d.orcamentos || [];
  if (!orcs.length) { document.getElementById('orcTabelaOrcamentos').innerHTML = '<div class="empty">Nenhum orçamento encontrado</div>'; return; }

  const rows = orcs.map(o => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem;font-weight:700;color:var(--cyan)">${escHtml(o.numero)}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem">${escHtml(o.cliente_nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem;color:var(--txt2)">${o.vendedor_nome ? escHtml(o.vendedor_nome) : '<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem">${ORC_STATUS_BADGE[o.status] || o.status}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.82rem;font-weight:600">${orcFmt(o.total)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${orcFmtData(o.validade)}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <div style="display:flex;gap:.4rem;justify-content:flex-end;flex-wrap:wrap">
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Ver e editar itens do orçamento')} onclick="orcAbrirItens(${o.id})">Itens</button>
          ${o.status==='rascunho'||o.status==='enviado' ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Editar orçamento')} onclick="orcEditarOrcamento(${o.id})">✏️</button>` : ''}
          ${o.status==='enviado' ? `<button class="btn btn-success" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Marcar como aprovado')} onclick="orcAltStatus(${o.id},'aprovado','${escHtml(o.numero)}')">✅</button><button class="btn btn-danger" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Marcar como reprovado')} onclick="orcAltStatus(${o.id},'reprovado','${escHtml(o.numero)}')">❌</button>` : ''}
          ${o.status==='rascunho' ? `<button class="btn btn-danger" style="padding:.28rem .6rem;font-size:.72rem"${btnTooltip('Excluir orçamento')} onclick="orcExcluir(${o.id},'${escHtml(o.numero)}')">🗑</button>` : ''}
          ${o.token_aprovacao ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.1)"${btnTooltip('Copiar link de aprovação')} onclick="orcCopyLink('${o.token_aprovacao}')">🔗</button>` : ''}
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.08)"${btnTooltip('Ver proposta comercial / PDF')} onclick="orcAbrirProposta(${o.id},'${o.token_aprovacao||''}')">📄</button>
          ${o.status==='aprovado' && !o.condominio_id ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,217,126,.1);border-color:rgba(0,217,126,.3);color:var(--green)"${btnTooltip('Converter lead em condomínio')} onclick="orcAbrirConverterLead(${o.id},'${escHtml(o.cliente_nome)}')">🏢</button>` : ''}
        </div>
      </td>
    </tr>`).join('');

  document.getElementById('orcTabelaOrcamentos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em">
        <th style="padding:.5rem;text-align:left">Número</th>
        <th style="padding:.5rem;text-align:left">Cliente</th>
        <th style="padding:.5rem;text-align:left">Vendedor</th>
        <th style="padding:.5rem;text-align:left">Status</th>
        <th style="padding:.5rem;text-align:right">Total</th>
        <th style="padding:.5rem;text-align:center">Validade</th>
        <th style="padding:.5rem;text-align:right">Ações</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}

function orcNovoOrcamento() {
  document.getElementById('orcModalTitulo').textContent = 'Novo Orçamento';
  document.getElementById('orc_id').value = '';
  document.getElementById('orcClienteNome').value = '';
  document.getElementById('orcClienteContato').value = '';
  document.getElementById('orcClienteTelefone').value = '';
  document.getElementById('orcClienteEndereco').value = '';
  document.getElementById('orcCondominioId').value = '';
  document.getElementById('orcVendedorId').value = '';
  _orcItensModal = []; _orcFirstKitId = null; orcRenderItensModal();
  const v = new Date(); v.setDate(v.getDate()+30);
  document.getElementById('orcValidade').value = orcIsoToInputDate(v.toISOString().slice(0, 10));
  document.getElementById('orcDiasExec').value = 1;
  document.getElementById('orcDiasDispEquip').value = '';
  document.getElementById('orcDespDesloc').value = '';
  document.getElementById('orcDescontoPct').value = '';
  document.getElementById('orcDescontoVal').value = '';
  document.getElementById('orcCondicao').value = '';
  document.getElementById('orcObsInterna').value = '';
  document.getElementById('orcObsCliente').value = '';
  document.getElementById('orcMensalidadeProposta').value = '';
  if (!_orcCondicoes.length) loadOrcCondicoes(); else _orcPreencherSelectCondicoes();
  openModal('modalOrc');
}

async function orcEditarOrcamento(id) {
  const d = await api('orc_orcamento_get&id='+id);
  if (d.error) { toast(d.error,'err'); return; }
  const o = d.orcamento;
  document.getElementById('orcModalTitulo').textContent = 'Editar — ' + o.numero;
  document.getElementById('orc_id').value = o.id;
  document.getElementById('orcClienteNome').value = o.cliente_nome || '';
  document.getElementById('orcClienteContato').value = o.cliente_contato || '';
  document.getElementById('orcClienteTelefone').value = o.cliente_telefone || '';
  document.getElementById('orcClienteEndereco').value = o.cliente_endereco || '';
  document.getElementById('orcCondominioId').value = o.condominio_id || '';
  document.getElementById('orcVendedorId').value = o.vendedor_id || '';
  document.getElementById('orcValidade').value = orcIsoToInputDate(o.validade || '');
  document.getElementById('orcDiasExec').value = o.dias_execucao || 1;
  document.getElementById('orcDiasDispEquip').value = o.dias_disponibilidade_equipamentos > 0 ? o.dias_disponibilidade_equipamentos : '';
  document.getElementById('orcDespDesloc').value = o.despesa_deslocamento > 0 ? o.despesa_deslocamento : '';
  document.getElementById('orcDescontoPct').value = o.desconto_pct > 0 ? o.desconto_pct : '';
  document.getElementById('orcDescontoVal').value = o.desconto_valor > 0 ? o.desconto_valor : '';
  document.getElementById('orcObsInterna').value = o.obs_interna || '';
  document.getElementById('orcObsCliente').value = o.obs_cliente || '';
  document.getElementById('orcMensalidadeProposta').value = o.mensalidade_proposta > 0 ? parseFloat(o.mensalidade_proposta).toFixed(2).replace('.',',') : '';
  if (!_orcCondicoes.length) await loadOrcCondicoes(); else _orcPreencherSelectCondicoes();
  document.getElementById('orcCondicao').value = o.condicao_pagamento || '';
  _orcFirstKitId = o.kit_id || null;
  const orcGet = _orcUnpackGet(d);
  _orcItensModal = (orcGet?.itens || []).map(it => {
    const row = _orcItemFromApi(it);
    return { _key: ++_orcItensModalKey, ...row };
  });
  if (!_orcProdutos.length || !_orcServicos.length) await _orcCarregarKitsSelect(); else _orcPopularAddSelects();
  orcRenderItensModal();
  openModal('modalOrc');
}

async function salvarOrcamento() {
  const btn = document.getElementById('btnSalvarOrc');
  btn.disabled = true; btn.textContent = 'Salvando…';
  const body = {
    id: document.getElementById('orc_id').value || null,
    cliente_nome: document.getElementById('orcClienteNome').value.trim(),
    cliente_contato: document.getElementById('orcClienteContato').value.trim(),
    cliente_telefone: document.getElementById('orcClienteTelefone').value.trim(),
    cliente_endereco: document.getElementById('orcClienteEndereco').value.trim(),
    condominio_id: document.getElementById('orcCondominioId').value || null,
    vendedor_id: document.getElementById('orcVendedorId').value || null,
    kit_id: _orcFirstKitId,
    kit_quantidade: 1,
    validade: (() => {
      const raw = document.getElementById('orcValidade').value.trim();
      if (!raw) return null;
      const iso = orcInputDateToIso(raw);
      if (!iso) { toast('Validade inválida. Use DD-MM-AAAA', 'warn'); return '__invalid__'; }
      return iso;
    })(),
    dias_execucao: parseInt(document.getElementById('orcDiasExec').value) || 1,
    dias_disponibilidade_equipamentos: (() => {
      const v = parseInt(document.getElementById('orcDiasDispEquip').value, 10);
      return v > 0 ? v : null;
    })(),
    despesa_deslocamento: orcParseMoeda(document.getElementById('orcDespDesloc').value),
    desconto_pct: orcParseMoeda(document.getElementById('orcDescontoPct').value),
    desconto_valor: orcParseMoeda(document.getElementById('orcDescontoVal').value),
    condicao_pagamento: document.getElementById('orcCondicao').value.trim(),
    obs_interna: document.getElementById('orcObsInterna').value.trim(),
    obs_cliente: document.getElementById('orcObsCliente').value.trim(),
    mensalidade_proposta: orcParseMoeda(document.getElementById('orcMensalidadeProposta').value) || null,
  };
  if (!body.cliente_nome) { toast('Informe o nome do cliente','warn'); btn.disabled=false; btn.textContent='Salvar'; return; }
  if (body.validade === '__invalid__') { btn.disabled=false; btn.textContent='Salvar'; return; }
  const r = await post('orc_orcamento_salvar', body);
  if (r.error) { toast(r.error,'err'); btn.disabled=false; btn.textContent='Salvar'; return; }
  // Salvar itens
  const itensPayload = _orcItensModal.map(i => ({ tipo:i.tipo, produto_id:i.produto_id, servico_id:i.servico_id, descricao:i.descricao, quantidade:i.quantidade, valor_unitario:i.valor_unitario, desconto_item_pct:i.desconto_item_pct||0, custo_unitario:i.custo_unitario||0 }));
  const ri = await post('orc_itens_salvar', { orcamento_id: r.id, itens: itensPayload });
  btn.disabled = false; btn.textContent = 'Salvar';
  if (ri.error) { toast('Cabeçalho salvo, mas erro nos itens: ' + ri.error, 'warn'); return; }
  toast('Orçamento salvo!','ok');
  closeModal('modalOrc');
  loadOrcamentos();
}

async function orcExcluir(id, numero) {
  if (!confirm(`Excluir o orçamento ${numero}?`)) return;
  const r = await post('orc_orcamento_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Orçamento excluído','ok');
  loadOrcamentos();
}

async function orcAltStatus(id, status, numero) {
  const label = status === 'aprovado' ? 'Aprovar' : status === 'reprovado' ? 'Reprovar' : 'Cancelar';
  const obs = prompt(`${label} orçamento ${numero}\nObservação (opcional):`);
  if (obs === null) return; // cancelou
  const r = await post('orc_orcamento_status', {id, status, obs: obs.trim()});
  if (r.error) { toast(r.error,'err'); return; }
  toast(`Orçamento ${status}!`, status === 'aprovado' ? 'ok' : 'warn');
  loadOrcamentos();
}

function orcCopyLink(token) {
  const url = location.origin + '/aquaiot-v2/orcamento.php?t=' + token;
  navigator.clipboard.writeText(url).then(() => toast('Link copiado!','ok')).catch(() => toast(url,'warn'));
}

function orcAbrirProposta(id, token) {
  const url = token ? 'proposta.php?t=' + token : 'proposta.php?id=' + id;
  window.open(url, '_blank');
}

function orcAbrirConverterLead(id, clienteNome) {
  document.getElementById('leadOrcId').value  = id;
  document.getElementById('leadCondNome').value = clienteNome || '';
  document.getElementById('leadCondTipo').value = 'residencial';
  openModal('modalOrcConverterLead');
}
async function confirmarConverterLead() {
  const id   = parseInt(document.getElementById('leadOrcId').value);
  const nome = document.getElementById('leadCondNome').value.trim();
  const tipo = document.getElementById('leadCondTipo').value;
  if (!nome) { toast('Informe o nome do condomínio','err'); return; }
  const btn = document.getElementById('btnConverterLead');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('orc_converter_lead', {id, nome, tipo});
  btn.disabled = false; btn.textContent = '🏢 Criar Condomínio';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Condomínio "' + r.nome + '" criado e vinculado!', 'ok');
  closeModal('modalOrcConverterLead');
  loadOrcamentos();
}

function orcExportCsv(tipo) {
  const mesEl = tipo === 'orcamentos' ? document.getElementById('orcFiltroMes') : document.getElementById('orcComFiltroMes');
  const mes = mesEl ? mesEl.value : '';
  let url = 'api/?action=orc_export_csv&tipo=' + tipo;
  if (mes) url += '&mes=' + mes;
  window.open(url, '_blank');
}

// ── ITENS ───────────────────────────────────────────────────────────────
async function orcAbrirItens(orcId) {
  document.getElementById('orcItens_orcId').value = orcId;
  document.getElementById('orcItensTabela').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  document.getElementById('orcItensTotais').innerHTML = '';
  const d = await api('orc_orcamento_get&id='+orcId);
  if (d.error) { toast(d.error,'err'); return; }
  document.getElementById('orcItensNumero').textContent = d.orcamento.numero;
  const podeEditar = ['rascunho','enviado'].includes(d.orcamento.status);
  document.getElementById('btnOrcEnviar').style.display = podeEditar && d.orcamento.status === 'rascunho' ? '' : 'none';
  _orcRenderItens(d, podeEditar);
  openModal('modalOrcItens');
}

function _orcRenderItens(d, podeEditar) {
  const pack = _orcUnpackGet(d) || { itens: [], totais: {}, historico: [] };
  const itens = pack.itens;
  const T = pack.totais;
  if (!itens.length) {
    document.getElementById('orcItensTabela').innerHTML = '<div class="empty">Nenhum item adicionado</div>';
  } else {
    const rows = itens.map(it => `
      <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
        <td style="padding:.4rem .5rem;font-size:.8rem">${escHtml(it.descricao)}</td>
        <td style="padding:.4rem .5rem;text-align:center;font-size:.78rem;color:var(--txt2)">${it.quantidade}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.78rem">${orcFmt(it.valor_unitario)}</td>
        <td style="padding:.4rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${it.desconto_item_pct > 0 ? it.desconto_item_pct+'%' : '—'}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(it.total_item)}</td>
        <td style="padding:.4rem .5rem;text-align:right">
          ${podeEditar ? `<button class="btn btn-danger" style="padding:.22rem .5rem;font-size:.7rem"${btnTooltip('Excluir item')} onclick="orcExcluirItem(${it.id})">🗑</button>` : ''}
        </td>
      </tr>`).join('');
    document.getElementById('orcItensTabela').innerHTML = `
      <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
        <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
          <th style="padding:.45rem .5rem;text-align:left">Item</th>
          <th style="padding:.45rem .5rem;text-align:center">Qtd</th>
          <th style="padding:.45rem .5rem;text-align:right">Unit.</th>
          <th style="padding:.45rem .5rem;text-align:center">Desc.</th>
          <th style="padding:.45rem .5rem;text-align:right">Total</th>
          <th></th>
        </tr></thead>
        <tbody>${rows}</tbody>
      </table></div>`;
  }
  document.getElementById('orcItensTotais').innerHTML = `
    <div style="display:flex;flex-direction:column;gap:.3rem;align-items:flex-end">
      <div style="font-size:.8rem;color:var(--txt2)">Subtotal: <strong style="color:var(--txt)">${orcFmt(T.subtotal)}</strong></div>
      ${T.desconto>0 ? `<div style="font-size:.8rem;color:var(--red)">Desconto: -${orcFmt(T.desconto)}</div>` : ''}
      ${T.despesa_deslocamento>0 ? `<div style="font-size:.8rem;color:var(--txt2)">Deslocamento: +${orcFmt(T.despesa_deslocamento)}</div>` : ''}
      <div style="font-size:1rem;font-weight:800;color:var(--cyan)">Total: ${orcFmt(T.total)}</div>
      ${T.margem_bruta!==null ? `<div style="font-size:.75rem;color:var(--txt3)">Margem bruta: <span style="color:${T.margem_bruta>=30?'var(--green)':T.margem_bruta>=0?'var(--amber)':'var(--red)'};font-weight:700">${T.margem_bruta}%</span></div>` : ''}
    </div>`;

  // O4 — Histórico (timeline)
  const hist = pack.historico;
  const histWrap = document.getElementById('orcHistoricoWrap');
  if (hist.length) {
    histWrap.style.display = '';
    const HIST_ICON = {criado:'📝',enviado:'📧',aprovado:'✅',aprovado_cliente:'🖊️',reprovado:'❌',cancelado:'🚫',item_adicionado:'➕',item_removido:'🗑',itens_atualizados:'🔄',status:'🔁'};
    document.getElementById('orcHistoricoLista').innerHTML = hist.map(h => `
      <div style="display:flex;gap:.6rem;align-items:flex-start;padding:.35rem 0;border-bottom:1px solid rgba(255,255,255,.04)">
        <span style="font-size:.9rem;flex-shrink:0">${HIST_ICON[h.tipo] || '•'}</span>
        <div style="flex:1;min-width:0">
          <div style="font-size:.78rem;color:var(--txt)">${escHtml(h.descricao)}</div>
          <div style="font-size:.68rem;color:var(--txt3);margin-top:.15rem">${escHtml(h.usuario_nome||'Sistema')} · ${(h.criado_em||'').replace('T',' ').slice(0,16)}</div>
        </div>
      </div>`).join('');
  } else {
    histWrap.style.display = 'none';
  }
}

async function orcExcluirItem(itemId) {
  if (!confirm('Remover este item?')) return;
  const orcId = document.getElementById('orcItens_orcId').value;
  const r = await post('orc_itens_salvar', {orcamento_id: orcId, excluir_id: itemId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item removido','ok');
  const d = await api('orc_orcamento_get&id='+orcId);
  _orcRenderItens(d, true);
}

async function orcAbrirAddItem() {
  // Carrega produtos e serviços se necessário
  if (!_orcProdutos.length) { const d = await api('orc_produtos_listar'); _orcProdutos = d.produtos || []; }
  if (!_orcServicos.length) { const d = await api('orc_servicos_listar'); _orcServicos = d.servicos || []; }

  document.getElementById('orcItemTitulo').textContent = 'Adicionar Item';
  document.getElementById('orcItem_id').value = '';
  document.getElementById('orcItemTipo').value = 'produto';
  document.getElementById('orcItemDesc').value = '';
  document.getElementById('orcItemQtd').value = 1;
  document.getElementById('orcItemValUnit').value = '';
  document.getElementById('orcItemDescPct').value = '';
  orcItemTipoChange();
  openModal('modalOrcItem');
}

function orcItemTipoChange() {
  const tipo = document.getElementById('orcItemTipo').value;
  document.getElementById('orcItemProdWrap').style.display = tipo === 'produto' ? '' : 'none';
  document.getElementById('orcItemServWrap').style.display = tipo === 'servico' ? '' : 'none';
  if (tipo === 'produto') {
    const opts = '<option value="">— Selecione —</option>' + _orcProdutos.map(p => `<option value="${p.id}" data-preco="${p.preco_venda}">${escHtml(p.nome)}</option>`).join('');
    document.getElementById('orcItemProdId').innerHTML = opts;
  }
  if (tipo === 'servico') {
    const opts = '<option value="">— Selecione —</option>' + _orcServicos.map(s => `<option value="${s.id}" data-preco="${s.valor_unitario}">${escHtml(s.nome)}</option>`).join('');
    document.getElementById('orcItemServId').innerHTML = opts;
  }
}

function orcItemProdChange() {
  const sel = document.getElementById('orcItemProdId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('orcItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('orcItemDesc').value = opt ? opt.text : '';
}
function orcItemServChange() {
  const sel = document.getElementById('orcItemServId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('orcItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('orcItemDesc').value = opt ? opt.text : '';
}

async function salvarOrcItem() {
  const orcId = document.getElementById('orcItens_orcId').value;
  const tipo  = document.getElementById('orcItemTipo').value;
  const body = {
    orcamento_id: orcId,
    tipo,
    produto_id: tipo==='produto' ? (document.getElementById('orcItemProdId').value || null) : null,
    servico_id: tipo==='servico' ? (document.getElementById('orcItemServId').value || null) : null,
    descricao: document.getElementById('orcItemDesc').value.trim(),
    quantidade: parseFloat(document.getElementById('orcItemQtd').value) || 1,
    valor_unitario: orcParseMoeda(document.getElementById('orcItemValUnit').value),
    desconto_item_pct: orcParseMoeda(document.getElementById('orcItemDescPct').value),
  };
  if (!body.descricao) { toast('Informe a descrição do item','warn'); return; }
  const btn = document.getElementById('btnSalvarOrcItem');
  btn.disabled = true;
  const r = await post('orc_itens_salvar', body);
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item adicionado!','ok');
  closeModal('modalOrcItem');
  const d = await api('orc_orcamento_get&id='+orcId);
  _orcRenderItens(d, true);
}

async function enviarOrcamento() {
  const orcId = document.getElementById('orcItens_orcId').value;
  if (!confirm('Enviar esta proposta ao cliente? O status será alterado para "Enviado" e um link de aprovação será gerado.')) return;
  const r = await post('orc_orcamento_enviar', {id: orcId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Proposta enviada!','ok');
  if (r.token) { orcCopyLink(r.token); }
  closeModal('modalOrcItens');
  loadOrcamentos();
}

// ── CATÁLOGO — PRODUTOS ─────────────────────────────────────────────────
async function loadOrcProdutos() {
  document.getElementById('orcTabelaProdutos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_produtos_listar');
  _orcProdutos = d.produtos || [];
  if (!_orcProdutos.length) { document.getElementById('orcTabelaProdutos').innerHTML = '<div class="empty">Nenhum produto cadastrado</div>'; return; }
  const rows = _orcProdutos.map(p => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt3)">${p.sku||'—'}</td>
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(p.nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${p.categoria}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--txt2)">${orcFmt(p.custo_unitario)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(p.preco_venda)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${p.ativo?'var(--green)':'var(--red)'}">${p.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Editar produto')} onclick="orcAbrirProduto(${p.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Excluir produto')} onclick="orcExcluirProd(${p.id},'${escHtml(p.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaProdutos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">SKU</th><th style="padding:.45rem .5rem;text-align:left">Nome</th>
        <th style="padding:.45rem .5rem;text-align:left">Cat.</th><th style="padding:.45rem .5rem;text-align:right">Custo</th>
        <th style="padding:.45rem .5rem;text-align:right">Preço Venda</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirProduto(id) {
  document.getElementById('orcProdTitulo').textContent = id ? 'Editar Produto' : 'Novo Produto';
  document.getElementById('orcProd_id').value = id || '';
  if (id) {
    const p = _orcProdutos.find(x => x.id == id) || {};
    document.getElementById('orcProdSku').value = p.sku||'';
    document.getElementById('orcProdCat').value = p.categoria||'hardware';
    document.getElementById('orcProdNome').value = p.nome||'';
    document.getElementById('orcProdFornec').value = p.fornecedor||'';
    document.getElementById('orcProdCusto').value = p.custo_unitario||'';
    document.getElementById('orcProdPreco').value = p.preco_venda||'';
    document.getElementById('orcProdMargem').value = p.margem_minima_pct||20;
    document.getElementById('orcProdDesc').value = p.descricao||'';
  } else {
    ['orcProdSku','orcProdNome','orcProdFornec','orcProdCusto','orcProdPreco','orcProdDesc'].forEach(i => document.getElementById(i).value='');
    document.getElementById('orcProdCat').value = 'hardware';
    document.getElementById('orcProdMargem').value = 20;
  }
  openModal('modalOrcProduto');
}

async function salvarOrcProduto() {
  const btn = document.getElementById('btnSalvarOrcProd');
  btn.disabled = true;
  const r = await post('orc_produto_salvar', {
    id: document.getElementById('orcProd_id').value || null,
    sku: document.getElementById('orcProdSku').value.trim(),
    nome: document.getElementById('orcProdNome').value.trim(),
    categoria: document.getElementById('orcProdCat').value,
    fornecedor: document.getElementById('orcProdFornec').value.trim(),
    custo_unitario: orcParseMoeda(document.getElementById('orcProdCusto').value),
    preco_venda: orcParseMoeda(document.getElementById('orcProdPreco').value),
    margem_minima_pct: parseFloat(document.getElementById('orcProdMargem').value)||20,
    descricao: document.getElementById('orcProdDesc').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Produto salvo!','ok');
  closeModal('modalOrcProduto');
  loadOrcProdutos();
}

async function orcExcluirProd(id, nome) {
  if (!confirm(`Excluir o produto "${nome}"?`)) return;
  const r = await post('orc_produto_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Produto excluído','ok');
  loadOrcProdutos();
}

// ── CATÁLOGO — SERVIÇOS ─────────────────────────────────────────────────
async function loadOrcServicos() {
  document.getElementById('orcTabelaServicos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_servicos_listar');
  _orcServicos = d.servicos || [];
  if (!_orcServicos.length) { document.getElementById('orcTabelaServicos').innerHTML = '<div class="empty">Nenhum serviço cadastrado</div>'; return; }
  const rows = _orcServicos.map(s => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(s.nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${s.categoria}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(s.valor_unitario)} / ${s.unidade}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${s.ativo?'var(--green)':'var(--red)'}">${s.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Editar serviço')} onclick="orcAbrirServico(${s.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Excluir serviço')} onclick="orcExcluirServ(${s.id},'${escHtml(s.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaServicos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Nome</th><th style="padding:.45rem .5rem;text-align:left">Cat.</th>
        <th style="padding:.45rem .5rem;text-align:right">Valor</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirServico(id) {
  document.getElementById('orcServTitulo').textContent = id ? 'Editar Serviço' : 'Novo Serviço';
  document.getElementById('orcServ_id').value = id || '';
  if (id) {
    const s = _orcServicos.find(x => x.id == id) || {};
    document.getElementById('orcServNome').value = s.nome||'';
    document.getElementById('orcServCat').value = s.categoria||'instalacao';
    document.getElementById('orcServUnid').value = s.unidade||'visita';
    document.getElementById('orcServValor').value = s.valor_unitario||'';
    document.getElementById('orcServCusto').value = s.custo_interno||'';
    document.getElementById('orcServDesc').value = s.descricao||'';
  } else {
    ['orcServNome','orcServValor','orcServCusto','orcServDesc'].forEach(i => document.getElementById(i).value='');
    document.getElementById('orcServCat').value = 'instalacao';
    document.getElementById('orcServUnid').value = 'visita';
  }
  openModal('modalOrcServico');
}

async function salvarOrcServico() {
  const btn = document.getElementById('btnSalvarOrcServ');
  btn.disabled = true;
  const r = await post('orc_servico_salvar', {
    id: document.getElementById('orcServ_id').value || null,
    nome: document.getElementById('orcServNome').value.trim(),
    categoria: document.getElementById('orcServCat').value,
    unidade: document.getElementById('orcServUnid').value,
    valor_unitario: orcParseMoeda(document.getElementById('orcServValor').value),
    custo_interno: orcParseMoeda(document.getElementById('orcServCusto').value),
    descricao: document.getElementById('orcServDesc').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Serviço salvo!','ok');
  closeModal('modalOrcServico');
  loadOrcServicos();
}

async function orcExcluirServ(id, nome) {
  if (!confirm(`Excluir o serviço "${nome}"?`)) return;
  const r = await post('orc_servico_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Serviço excluído','ok');
  loadOrcServicos();
}

// ── CATÁLOGO — KITS ─────────────────────────────────────────────────────
async function loadOrcKits() {
  document.getElementById('orcTabelaKits').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_kits_listar');
  _orcKits = d.kits || [];
  if (!_orcKits.length) { document.getElementById('orcTabelaKits').innerHTML = '<div class="empty">Nenhum kit cadastrado</div>'; return; }
  const rows = _orcKits.map(k => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(k.nome)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--cyan)">${k.mensalidade ? orcFmt(k.mensalidade) + '/mês' : '—'}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--amber)">${orcFmt(k.comissao_valor)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${k.qt_itens||0} itens</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${k.ativo?'var(--green)':'var(--red)'}">${k.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Editar kit')} onclick="orcAbrirKit(${k.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Excluir kit')} onclick="orcExcluirKit(${k.id},'${escHtml(k.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaKits').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Nome</th><th style="padding:.45rem .5rem;text-align:right">Mensalidade</th>
        <th style="padding:.45rem .5rem;text-align:right">Comissão</th>
        <th style="padding:.45rem .5rem;text-align:center">Itens</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirKit(id) {
  if (!_orcProdutos.length) { const d = await api('orc_produtos_listar'); _orcProdutos = d.produtos || []; }
  if (!_orcServicos.length) { const d = await api('orc_servicos_listar'); _orcServicos = d.servicos || []; }

  document.getElementById('orcKitTitulo').textContent = id ? 'Editar Kit' : 'Novo Kit';
  document.getElementById('orcKit_id').value = id || '';
  _orcKitItensTemp = [];
  document.getElementById('orcKitItensData').value = '[]';

  if (id) {
    const k = _orcKits.find(x => x.id == id) || {};
    document.getElementById('orcKitNome').value = k.nome||'';
    document.getElementById('orcKitDesc').value = k.descricao||'';
    document.getElementById('orcKitComissao').value = k.comissao_valor||'';
    document.getElementById('orcKitMensalidade').value = k.mensalidade||'';
    if (k.itens) { _orcKitItensTemp = k.itens; }
    else {
      const kd = await api('orc_kits_listar');
      const kk = (kd.kits||[]).find(x => x.id == id);
      _orcKitItensTemp = kk && kk.itens ? kk.itens : [];
    }
  } else {
    ['orcKitNome','orcKitDesc','orcKitComissao','orcKitMensalidade'].forEach(i => document.getElementById(i).value='');
  }

  orcKitItemTipoChange();
  _orcRenderKitItens();
  openModal('modalOrcKit');
}

function orcKitItemTipoChange() {
  const tipo = document.getElementById('orcKitItemTipo').value;
  const lista = tipo === 'produto' ? _orcProdutos : _orcServicos;
  document.getElementById('orcKitItemRef').innerHTML = '<option value="">— Selecione —</option>' +
    lista.map(x => `<option value="${x.id}">${escHtml(x.nome)}</option>`).join('');
}

function orcKitAddItem() {
  const tipo = document.getElementById('orcKitItemTipo').value;
  const refId = parseInt(document.getElementById('orcKitItemRef').value);
  const qtd = parseFloat(document.getElementById('orcKitItemQtd').value)||1;
  if (!refId) { toast('Selecione um item','warn'); return; }
  const lista = tipo === 'produto' ? _orcProdutos : _orcServicos;
  const item = lista.find(x => x.id == refId);
  _orcKitItensTemp.push({tipo, produto_id: tipo==='produto'?refId:null, servico_id: tipo==='servico'?refId:null, quantidade: qtd, _nome: item ? item.nome : refId});
  _orcRenderKitItens();
}

function _orcRenderKitItens() {
  const el = document.getElementById('orcKitItensList');
  if (!_orcKitItensTemp.length) { el.innerHTML = '<div style="color:var(--txt3);font-size:.78rem;padding:.3rem">Nenhum item</div>'; return; }
  el.innerHTML = _orcKitItensTemp.map((it, i) => `
    <div style="display:flex;align-items:center;gap:.5rem;padding:.3rem 0;border-bottom:1px solid rgba(255,255,255,.05)">
      <span style="font-size:.75rem;flex:1;color:var(--txt)">${escHtml(it._nome||it.tipo)} <span style="color:var(--txt3)">x${it.quantidade}</span></span>
      <button type="button" class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem"${btnTooltip('Remover item do kit')} onclick="_orcKitRemoveItem(${i})">×</button>
    </div>`).join('');
  document.getElementById('orcKitItensData').value = JSON.stringify(_orcKitItensTemp);
}

function _orcKitRemoveItem(i) {
  _orcKitItensTemp.splice(i,1);
  _orcRenderKitItens();
}

async function salvarOrcKit() {
  const btn = document.getElementById('btnSalvarOrcKit');
  btn.disabled = true;
  const r = await post('orc_kit_salvar', {
    id: document.getElementById('orcKit_id').value || null,
    nome: document.getElementById('orcKitNome').value.trim(),
    descricao: document.getElementById('orcKitDesc').value.trim(),
    comissao_valor: orcParseMoeda(document.getElementById('orcKitComissao').value),
    mensalidade: orcParseMoeda(document.getElementById('orcKitMensalidade').value) || null,
    itens: _orcKitItensTemp,
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Kit salvo!','ok');
  closeModal('modalOrcKit');
  loadOrcKits();
  _orcCarregarKitsSelect();
}

async function orcExcluirKit(id, nome) {
  if (!confirm(`Excluir o kit "${nome}"?`)) return;
  const r = await post('orc_kit_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Kit excluído','ok');
  loadOrcKits();
}

// ── COMISSÕES ────────────────────────────────────────────────────────────
async function loadOrcComissoes() {
  document.getElementById('orcTabelaComissoes').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const vendedor = document.getElementById('orcComFiltroVendedor').value;
  const status   = document.getElementById('orcComFiltroStatus').value;
  const mes      = document.getElementById('orcComFiltroMes').value;
  let qs = 'orc_comissoes_listar';
  const p = [];
  if (vendedor) p.push('vendedor_id='+vendedor);
  if (status)   p.push('status='+encodeURIComponent(status));
  if (mes)      p.push('mes='+mes);
  if (p.length) qs += '&' + p.join('&');
  const d = await api(qs);
  const comissoes = d.comissoes || [];
  if (!comissoes.length) { document.getElementById('orcTabelaComissoes').innerHTML = '<div class="empty">Nenhuma comissão encontrada</div>'; return; }

  const COM_BADGE = {pendente:'<span style="background:rgba(245,166,35,.2);color:var(--amber);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Pendente</span>',aprovada:'<span style="background:rgba(0,180,255,.2);color:var(--cyan);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Aprovada</span>',paga:'<span style="background:rgba(0,217,126,.2);color:var(--green);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Paga</span>',cancelada:'<span style="background:rgba(240,68,90,.15);color:var(--red);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:600">Cancelada</span>'};

  const rows = comissoes.map(c => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem">${escHtml(c.vendedor_nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--cyan)">${escHtml(c.orc_numero||'—')}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${c.tipo==='kit'?'Kit':'Bônus Meta'}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.82rem;font-weight:600;color:var(--amber)">${orcFmt(c.valor)}</td>
      <td style="padding:.45rem .5rem">${COM_BADGE[c.status]||c.status}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${orcFmtData(c.paga_em)}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        ${c.status==='pendente'||c.status==='aprovada' ? `<button class="btn btn-success" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Registrar pagamento da comissão')} onclick="orcAbrirPagarCom(${c.id},'${escHtml(c.vendedor_nome)}',${c.valor})">Pagar</button>` : ''}
      </td>
    </tr>`).join('');

  document.getElementById('orcTabelaComissoes').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Vendedor</th><th style="padding:.45rem .5rem;text-align:left">Orçamento</th>
        <th style="padding:.45rem .5rem;text-align:left">Tipo</th><th style="padding:.45rem .5rem;text-align:right">Valor</th>
        <th style="padding:.45rem .5rem;text-align:left">Status</th><th style="padding:.45rem .5rem;text-align:center">Pago em</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function orcAbrirPagarCom(id, nome, valor) {
  document.getElementById('orcPagarCom_id').value = id;
  document.getElementById('orcPagarComInfo').textContent = `Vendedor: ${nome} — Valor: ${orcFmt(valor)}`;
  document.getElementById('orcPagarComData').value = orcHojeInputDate();
  document.getElementById('orcPagarComObs').value = '';
  openModal('modalOrcPagarCom');
}

async function confirmarPagarCom() {
  const btn = document.getElementById('btnConfPagarCom');
  btn.disabled = true;
  const pagaIso = orcInputDateToIso(document.getElementById('orcPagarComData').value);
  if (!pagaIso) {
    toast('Data de pagamento inválida. Use DD-MM-AAAA', 'warn');
    btn.disabled = false;
    return;
  }
  const r = await post('orc_comissao_pagar', {
    id: document.getElementById('orcPagarCom_id').value,
    paga_em: pagaIso,
    obs: document.getElementById('orcPagarComObs').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Comissão marcada como paga!','ok');
  closeModal('modalOrcPagarCom');
  loadOrcComissoes();
}

// ── METAS ────────────────────────────────────────────────────────────────
async function loadOrcMetas() {
  document.getElementById('orcTabelaMetas').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const mes = document.getElementById('orcMetaFiltroMes').value;
  const qs = mes ? 'orc_metas_listar&mes='+mes : 'orc_metas_listar';
  const d = await api(qs);
  const metas = d.metas || [];
  if (!metas.length) { document.getElementById('orcTabelaMetas').innerHTML = '<div class="empty">Nenhuma meta cadastrada</div>'; return; }
  const rows = metas.map(m => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem">${m.vendedor_nome ? escHtml(m.vendedor_nome) : '<span style="color:var(--cyan)">Global</span>'}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem">${m.mes_referencia}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.8rem">${m.aprovados||0} / ${m.meta_qtd}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--amber)">${orcFmt(m.bonus_valor)}</td>
      <td style="padding:.45rem .5rem;text-align:center">${m.atingida ? '<span style="color:var(--green);font-weight:700">✓ Atingida</span>' : '<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Editar meta')} onclick="orcAbrirMeta(${m.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem"${btnTooltip('Excluir meta')} onclick="orcExcluirMeta(${m.id})">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaMetas').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Vendedor</th><th style="padding:.45rem .5rem;text-align:left">Mês</th>
        <th style="padding:.45rem .5rem;text-align:center">Progresso</th><th style="padding:.45rem .5rem;text-align:right">Bônus</th>
        <th style="padding:.45rem .5rem;text-align:center">Situação</th><th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function orcAbrirMeta(id) {
  document.getElementById('orcMetaTitulo').textContent = id ? 'Editar Meta' : 'Nova Meta';
  document.getElementById('orcMeta_id').value = id || '';
  if (id) {
    const d = (document.querySelector(`#orcTabelaMetas tr[data-id="${id}"]`)); // fallback to blank
    document.getElementById('orcMetaMes').value = '';
    document.getElementById('orcMetaQtd').value = 1;
    document.getElementById('orcMetaBonus').value = '';
  } else {
    document.getElementById('orcMetaMes').value = new Date().toISOString().slice(0,7);
    document.getElementById('orcMetaQtd').value = 1;
    document.getElementById('orcMetaBonus').value = '';
    document.getElementById('orcMetaVendedor').value = '';
  }
  openModal('modalOrcMeta');
}

async function salvarOrcMeta() {
  const btn = document.getElementById('btnSalvarOrcMeta');
  btn.disabled = true;
  const r = await post('orc_meta_salvar', {
    id: document.getElementById('orcMeta_id').value || null,
    vendedor_id: document.getElementById('orcMetaVendedor').value || null,
    mes_referencia: document.getElementById('orcMetaMes').value,
    meta_qtd: parseInt(document.getElementById('orcMetaQtd').value)||1,
    bonus_valor: orcParseMoeda(document.getElementById('orcMetaBonus').value),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Meta salva!','ok');
  closeModal('modalOrcMeta');
  loadOrcMetas();
}

async function orcExcluirMeta(id) {
  if (!confirm('Excluir esta meta?')) return;
  const r = await post('orc_meta_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Meta excluída','ok');
  loadOrcMetas();
}

// ── DASHBOARD ────────────────────────────────────────────────────────────
async function loadOrcDashboard() {
  const mes = document.getElementById('orcDashMes').value;
  document.getElementById('orcDashPorVendedor').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const qs = mes ? 'orc_dashboard&mes='+mes : 'orc_dashboard';
  const d = await api(qs);
  if (d.error) { toast(d.error,'err'); return; }

  const enviados   = d.enviados  || 0;
  const aprovados  = d.aprovados || 0;
  const conversao  = enviados > 0 ? Math.round(aprovados / enviados * 100) : null;

  document.getElementById('orcKpiReceita').textContent    = orcFmt(d.receita_aprovada||0);
  document.getElementById('orcKpiEnviados').textContent   = enviados;
  document.getElementById('orcKpiAprovados').textContent  = aprovados;
  document.getElementById('orcKpiReprovados').textContent = (d.reprovados||0) + ' / ' + (d.expirados||0);
  document.getElementById('orcKpiMargem').textContent     = d.margem_media !== null ? (d.margem_media||0)+'%' : '—';
  document.getElementById('orcKpiConversao').textContent  = conversao !== null ? conversao+'%' : '—';
  document.getElementById('orcKpiComissoes').textContent  = orcFmt(d.comissoes_pendentes||0);

  // ── Por Vendedor ──────────────────────────────────────────────────────
  const vendedores = d.por_vendedor || [];
  if (!vendedores.length) {
    document.getElementById('orcDashPorVendedor').innerHTML = '<div class="empty">Nenhum dado no período</div>';
  } else {
    const rows = vendedores.map(v => {
      const vConv = (v.enviados||0) > 0 ? Math.round((v.aprovados||0) / v.enviados * 100) : null;
      return `
      <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
        <td style="padding:.45rem .5rem">${escHtml(v.nome)}</td>
        <td style="padding:.45rem .5rem;text-align:center">${v.enviados||0}</td>
        <td style="padding:.45rem .5rem;text-align:center;color:var(--green)">${v.aprovados||0}</td>
        <td style="padding:.45rem .5rem;text-align:center;color:${vConv!==null&&vConv>=50?'var(--green)':vConv!==null&&vConv>=25?'var(--amber)':'var(--red)'}">${vConv!==null?vConv+'%':'—'}</td>
        <td style="padding:.45rem .5rem;text-align:right;font-weight:700;color:var(--cyan)">${orcFmt(v.receita)}</td>
        <td style="padding:.45rem .5rem;text-align:right;color:var(--amber)">${orcFmt(v.comissoes)}</td>
      </tr>`;
    }).join('');
    document.getElementById('orcDashPorVendedor').innerHTML = `
      <table style="width:100%;border-collapse:collapse;font-size:.8rem">
        <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
          <th style="padding:.45rem .5rem;text-align:left">Vendedor</th>
          <th style="padding:.45rem .5rem;text-align:center">Env.</th>
          <th style="padding:.45rem .5rem;text-align:center">Apr.</th>
          <th style="padding:.45rem .5rem;text-align:center">Conv.</th>
          <th style="padding:.45rem .5rem;text-align:right">Receita</th>
          <th style="padding:.45rem .5rem;text-align:right">Com.</th>
        </tr></thead><tbody>${rows}</tbody></table>`;
  }

  // ── Ranking de Kits ───────────────────────────────────────────────────
  const kits = d.ranking_kits || [];
  if (!kits.length) {
    document.getElementById('orcDashRankingKits').innerHTML = '<div class="empty">Nenhum kit aprovado no período</div>';
  } else {
    const maxRec = Math.max(...kits.map(k => parseFloat(k.receita)||0));
    const kitRows = kits.map((k, i) => {
      const pct = maxRec > 0 ? Math.round((parseFloat(k.receita)||0) / maxRec * 100) : 0;
      const medal = i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : `${i+1}.`;
      return `
      <div style="margin-bottom:.7rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.25rem">
          <span style="font-size:.8rem">${medal} ${escHtml(k.nome)}</span>
          <span style="font-size:.75rem;color:var(--txt3)">${k.qtd_aprovados}× · <b style="color:var(--cyan)">${orcFmt(k.receita)}</b></span>
        </div>
        <div style="height:5px;border-radius:3px;background:rgba(255,255,255,.06)">
          <div style="height:100%;border-radius:3px;width:${pct}%;background:linear-gradient(90deg,var(--cyan2),var(--cyan));transition:width .4s"></div>
        </div>
      </div>`;
    }).join('');
    document.getElementById('orcDashRankingKits').innerHTML = kitRows;
  }
}

// ── Close modais ao clicar fora ──────────────────────────────────────────
['modalOrc','modalOrcItens','modalOrcItem','modalOrcProduto','modalOrcServico','modalOrcKit','modalOrcPagarCom','modalOrcMeta','modalOrcConverterLead'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', function(e) { if (e.target === this) closeModal(this.id); });
});

// ═══════════════════════════════════════════════════════════════════════════
// CHAMADOS (A6 + A10)
// ═══════════════════════════════════════════════════════════════════════════
const CHAM_STATUS_LABEL = {aberto:'Aberto',em_andamento:'Em andamento',aguardando:'Aguardando',resolvido:'Resolvido',fechado:'Fechado'};
const CHAM_PRIO_LABEL   = {baixa:'Baixa',media:'Média',alta:'Alta',urgente:'Urgente'};
const CHAM_PRIO_COLOR   = {baixa:'var(--txt3)',media:'var(--cyan)',alta:'#ffa500',urgente:'var(--red)'};
let _chamadoAtualId = null;

async function loadChamados() {
  const status     = document.getElementById('chamFiltroStatus')?.value     || '';
  const prioridade = document.getElementById('chamFiltroPrioridade')?.value || '';
  document.getElementById('tabelaChamados').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(`chamado_listar&status=${status}&prioridade=${prioridade}`);
  const stats = await api('chamado_stats');
  // KPIs
  document.getElementById('kpiChamAberto').textContent    = stats.aberto     ?? '—';
  document.getElementById('kpiChamAndamento').textContent = stats.em_andamento ?? '—';
  document.getElementById('kpiChamAguardando').textContent= stats.aguardando  ?? '—';
  document.getElementById('kpiChamUrgente').textContent   = stats.urgente     ?? '—';
  document.getElementById('kpiChamTempo').textContent     = stats.avg_resolucao_h ?? '—';
  const total = parseInt(stats.aberto||0) + parseInt(stats.em_andamento||0) + parseInt(stats.aguardando||0);
  document.getElementById('badgeChamados').textContent = total + ' chamados';
  const badge = document.getElementById('sbBadgeChamados');
  if (badge) { badge.style.display = total > 0 ? '' : 'none'; badge.textContent = total; }

  if (!d.chamados?.length) {
    document.getElementById('tabelaChamados').innerHTML = '<div class="empty" style="padding:2rem">Nenhum chamado encontrado</div>';
    return;
  }
  const rows = d.chamados.map(c => {
    const sc = c.status === 'resolvido' || c.status === 'fechado';
    const prioColor = CHAM_PRIO_COLOR[c.prioridade] || 'var(--txt2)';
    const ago = _chamAgo(c.atualizado_em);
    return `<tr style="${sc ? 'opacity:.55' : ''}">
      <td><span class="badge" style="background:rgba(0,180,255,.1);color:var(--cyan);font-size:.68rem">#${c.id}</span></td>
      <td>
        <div style="font-weight:600;font-size:.82rem;cursor:pointer;color:var(--cyan)" onclick="openChamado(${c.id})">${esc(c.assunto)}</div>
        <div style="font-size:.7rem;color:var(--txt3)">${esc(c.criado_por_nome||'')}${c.condominio_nome ? ' · '+esc(c.condominio_nome) : ''}</div>
      </td>
      <td><span style="font-size:.73rem;color:${prioColor};font-weight:600">${CHAM_PRIO_LABEL[c.prioridade]||c.prioridade}</span></td>
      <td><span style="font-size:.73rem;color:var(--txt2)">${CHAM_STATUS_LABEL[c.status]||c.status}</span></td>
      <td style="font-size:.72rem;color:var(--txt3)">${esc(c.responsavel_nome||'—')}</td>
      <td style="font-size:.7rem;color:var(--txt3)">${c.total_msgs} msg${c.total_msgs!=1?'s':''} · ${ago}</td>
      <td><button class="btn btn-outline" style="font-size:.72rem;padding:.2rem .6rem" onclick="openChamado(${c.id})">Abrir</button></td>
    </tr>`;
  }).join('');
  document.getElementById('tabelaChamados').innerHTML = `
    <table><thead><tr>
      <th style="width:60px">#</th><th>Assunto</th><th style="width:90px">Prioridade</th>
      <th style="width:110px">Status</th><th style="width:120px">Responsável</th>
      <th style="width:130px">Atividade</th><th style="width:70px"></th>
    </tr></thead><tbody>${rows}</tbody></table>`;
}

function _chamAgo(ts) {
  if (!ts) return '—';
  const diff = Math.floor((Date.now() - new Date(ts)) / 60000);
  if (diff < 60) return diff + 'min atrás';
  if (diff < 1440) return Math.floor(diff/60) + 'h atrás';
  return Math.floor(diff/1440) + 'd atrás';
}

async function openChamado(id) {
  _chamadoAtualId = id;
  const d = await api(`chamado_get&id=${id}`);
  const c = d.chamado;
  document.getElementById('chamModalTitulo').textContent = `#${c.id} — ${c.assunto}`;
  document.getElementById('chamModalCond').textContent   = c.condominio_nome ? '📍 '+c.condominio_nome : '';
  document.getElementById('chamModalNovoStatus').value   = c.status;

  const sbStatus = document.getElementById('chamModalBadgeStatus');
  sbStatus.textContent = CHAM_STATUS_LABEL[c.status] || c.status;
  sbStatus.style.cssText = 'background:rgba(0,180,255,.12);color:var(--cyan);font-size:.7rem;padding:.2rem .6rem;border-radius:4px';

  const sbPrio = document.getElementById('chamModalBadgePrio');
  sbPrio.textContent = CHAM_PRIO_LABEL[c.prioridade] || c.prioridade;
  sbPrio.style.cssText = `font-size:.7rem;padding:.2rem .6rem;border-radius:4px;color:${CHAM_PRIO_COLOR[c.prioridade]};background:rgba(0,0,0,.2)`;

  const msgs = (c.mensagens || []).map(m => {
    const isAdmin = m.is_admin == 1;
    return `<div style="display:flex;flex-direction:column;align-items:${isAdmin?'flex-end':'flex-start'}">
      <div style="max-width:85%;background:${isAdmin?'rgba(0,180,255,.12)':'var(--bg3)'};border:1px solid var(--rim);border-radius:10px;padding:.55rem .8rem">
        <div style="font-size:.68rem;color:var(--txt3);margin-bottom:.25rem">${esc(m.autor_nome||'?')} · ${m.criado_em?.slice(0,16).replace('T',' ')||''}</div>
        <div style="font-size:.82rem;white-space:pre-wrap">${esc(m.mensagem)}</div>
      </div>
    </div>`;
  }).join('');
  document.getElementById('chamMsgs').innerHTML = msgs || '<div class="empty">Sem mensagens</div>';
  document.getElementById('chamResposta').value = '';
  openModal('modalChamado');
  setTimeout(() => { const el = document.getElementById('chamMsgs'); if(el) el.scrollTop = el.scrollHeight; }, 100);
}

async function chamResponder() {
  const msg = document.getElementById('chamResposta').value.trim();
  if (!msg || !_chamadoAtualId) return;
  const r = await post('chamado_responder', { chamado_id: _chamadoAtualId, mensagem: msg });
  if (r.ok) { await openChamado(_chamadoAtualId); loadChamados(); }
  else toast(r.error || 'Erro ao enviar', 'err');
}

async function chamSalvarStatus() {
  const status = document.getElementById('chamModalNovoStatus').value;
  if (!_chamadoAtualId) return;
  const r = await post('chamado_status', { chamado_id: _chamadoAtualId, status });
  if (r.ok) { closeModal('modalChamado'); loadChamados(); toast('Status atualizado', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

// ═══════════════════════════════════════════════════════════════════════════
// PLANOS DE MANUTENÇÃO (M1)
// ═══════════════════════════════════════════════════════════════════════════
let _manutTipos = [];

// Carregado quando switchMTab('planos') é chamado
(function() {
  const orig = window.switchMTab;
  window.switchMTab = function(t) {
    orig(t);
    if (t === 'planos') { loadManutTipos(); loadManutContratos(); _preencherCondSelect('planosFiltroCond', true); }
  };
})();

async function loadManutTipos() {
  const d = await api('admin_manut_tipos_listar');
  _manutTipos = d.tipos || [];
  if (!_manutTipos.length) {
    document.getElementById('tabelaManutTipos').innerHTML = '<div class="empty" style="padding:1rem">Nenhum tipo cadastrado</div>';
    return;
  }
  const rows = _manutTipos.map(t => `<tr>
    <td style="font-size:.82rem;font-weight:600">${esc(t.nome)}</td>
    <td style="font-size:.75rem;color:var(--txt3)">${esc(t.slug)}</td>
    <td style="font-size:.78rem">${t.intervalo_meses ? t.intervalo_meses+'m' : 'Avulso'}</td>
    <td style="font-size:.78rem">${t.custo_padrao ? 'R$ '+parseFloat(t.custo_padrao).toFixed(2).replace('.',',') : '—'}</td>
    <td><span style="font-size:.7rem;color:${t.ativo?'var(--green)':'var(--red)'}">${t.ativo?'Ativo':'Inativo'}</span></td>
    <td>
      <button class="btn btn-outline" style="font-size:.7rem;padding:.2rem .55rem"${btnTooltip('Editar tipo de manutenção')} onclick='editarManutTipo(${JSON.stringify(t)})'>✏️</button>
      <button class="btn btn-danger"  style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem"${btnTooltip('Excluir tipo de manutenção')} onclick="excluirManutTipo(${t.id})">🗑</button>
    </td>
  </tr>`).join('');
  document.getElementById('tabelaManutTipos').innerHTML = `<table><thead><tr>
    <th>Nome</th><th>Slug</th><th>Intervalo</th><th>Custo Padrão</th><th>Status</th><th style="width:90px"></th>
  </tr></thead><tbody>${rows}</tbody></table>`;
}

async function loadManutContratos() {
  const condId = document.getElementById('planosFiltroCond')?.value || '';
  const d = await api(`admin_manut_contratos_listar${condId ? '&condominio_id='+condId : ''}`);
  const lista = d.contratos || [];
  if (!lista.length) {
    document.getElementById('tabelaManutContratos').innerHTML = '<div class="empty" style="padding:1.5rem">Nenhum plano cadastrado</div>';
    return;
  }
  const hoje = new Date().toISOString().slice(0,10);
  const rows = lista.map(mc => {
    const vencido  = mc.proxima_data && mc.proxima_data <= hoje;
    const proxCor  = vencido ? 'var(--red)' : mc.proxima_data ? 'var(--cyan)' : 'var(--txt3)';
    const custo    = mc.custo_personalizado ?? null;
    const custoStr = custo !== null ? 'R$ '+parseFloat(custo).toFixed(2).replace('.',',') :
                     (mc.custo_efetivo ? 'R$ '+parseFloat(mc.custo_efetivo||0).toFixed(2).replace('.',',') : '—');
    return `<tr>
      <td style="font-size:.82rem;font-weight:600">${esc(mc.condominio_nome)}</td>
      <td style="font-size:.8rem">${esc(mc.tipo_nome)}</td>
      <td style="font-size:.78rem">${mc.intervalo_meses ? mc.intervalo_meses+'m' : 'Avulso'}</td>
      <td style="font-size:.78rem;color:${proxCor};font-weight:${vencido?'700':'400'}">${mc.proxima_data || '—'}${vencido?' ⚠️':''}</td>
      <td style="font-size:.78rem;color:var(--txt3)">${mc.ultima_realizada || '—'}</td>
      <td style="font-size:.78rem">${custoStr}</td>
      <td><span style="font-size:.7rem;color:${mc.ativo?'var(--green)':'var(--red)'}">${mc.ativo?'Ativo':'Inativo'}</span></td>
      <td style="white-space:nowrap">
        <button class="btn btn-primary"  style="font-size:.7rem;padding:.2rem .55rem"${btnTooltip('Registrar execução da manutenção')} onclick="openModalManutExecutar(${mc.id},'${esc(mc.tipo_nome)}','${esc(mc.condominio_nome)}')">✅ Executar</button>
        <button class="btn btn-outline"  style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem"${btnTooltip('Editar contrato de manutenção')} onclick='editarManutContrato(${JSON.stringify(mc)})'>✏️</button>
        <button class="btn btn-danger"   style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem"${btnTooltip('Excluir contrato de manutenção')} onclick="excluirManutContrato(${mc.id})">🗑</button>
      </td>
    </tr>`;
  }).join('');
  document.getElementById('tabelaManutContratos').innerHTML = `<table><thead><tr>
    <th>Condomínio</th><th>Tipo</th><th>Intervalo</th><th>Próxima</th><th>Última</th><th>Custo</th><th>Status</th><th style="width:160px"></th>
  </tr></thead><tbody>${rows}</tbody></table>`;
}

function openModalManutTipo(id) {
  document.getElementById('mtId').value       = id || '';
  document.getElementById('mtNome').value     = '';
  document.getElementById('mtSlug').value     = '';
  document.getElementById('mtIntervalo').value = '';
  document.getElementById('mtCusto').value    = '';
  document.getElementById('mtDescricao').value = '';
  document.getElementById('mtAtivo').checked  = true;
  document.getElementById('modalManutTipoTitulo').textContent = id ? '✏️ Editar Tipo' : '📋 Novo Tipo';
  openModal('modalManutTipo');
}

function editarManutTipo(t) {
  document.getElementById('mtId').value        = t.id;
  document.getElementById('mtNome').value      = t.nome;
  document.getElementById('mtSlug').value      = t.slug;
  document.getElementById('mtIntervalo').value = t.intervalo_meses || '';
  document.getElementById('mtCusto').value     = t.custo_padrao || '';
  document.getElementById('mtDescricao').value = t.descricao || '';
  document.getElementById('mtAtivo').checked   = t.ativo == 1;
  document.getElementById('modalManutTipoTitulo').textContent = '✏️ Editar Tipo';
  openModal('modalManutTipo');
  // Auto-gera slug a partir do nome se vazio
  document.getElementById('mtNome').oninput = () => {
    if (!document.getElementById('mtSlug').value)
      document.getElementById('mtSlug').value = document.getElementById('mtNome').value.toLowerCase().replace(/[^a-z0-9]+/g,'_');
  };
}

async function salvarManutTipo() {
  const r = await post('admin_manut_tipo_salvar', {
    id:               parseInt(document.getElementById('mtId').value) || 0,
    nome:             document.getElementById('mtNome').value,
    slug:             document.getElementById('mtSlug').value,
    intervalo_meses:  parseInt(document.getElementById('mtIntervalo').value) || 0,
    custo_padrao:     parseFloat(document.getElementById('mtCusto').value) || 0,
    descricao:        document.getElementById('mtDescricao').value,
    ativo:            document.getElementById('mtAtivo').checked ? 1 : 0,
  });
  if (r.ok) { closeModal('modalManutTipo'); loadManutTipos(); toast('Tipo salvo', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function excluirManutTipo(id) {
  if (!confirm('Excluir este tipo de manutenção?')) return;
  const r = await post('admin_manut_tipo_excluir', { id });
  if (r.ok) { loadManutTipos(); toast('Tipo excluído', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function openModalManutContrato(id) {
  document.getElementById('mcId').value       = id || '';
  document.getElementById('mcProxima').value  = '';
  document.getElementById('mcCusto').value    = '';
  document.getElementById('mcAutoLancar').checked = true;
  document.getElementById('mcAtivo').checked  = true;
  document.getElementById('modalManutContratoTitulo').textContent = id ? '✏️ Editar Plano' : '📅 Novo Plano';
  // Popula selects
  await _preencherCondSelect('mcCondId', false);
  _preencherTipoSelect('mcTipoId');
  openModal('modalManutContrato');
}

function editarManutContrato(mc) {
  document.getElementById('mcId').value        = mc.id;
  document.getElementById('mcProxima').value   = mc.proxima_data || '';
  document.getElementById('mcCusto').value     = mc.custo_personalizado || '';
  document.getElementById('mcAutoLancar').checked = mc.auto_lancar == 1;
  document.getElementById('mcAtivo').checked   = mc.ativo == 1;
  document.getElementById('modalManutContratoTitulo').textContent = '✏️ Editar Plano';
  _preencherCondSelect('mcCondId', false).then(() => {
    document.getElementById('mcCondId').value = mc.condominio_id;
  });
  _preencherTipoSelect('mcTipoId');
  setTimeout(() => { document.getElementById('mcTipoId').value = mc.tipo_id; }, 100);
  openModal('modalManutContrato');
}

async function salvarManutContrato() {
  const r = await post('admin_manut_contrato_salvar', {
    id:                  parseInt(document.getElementById('mcId').value) || 0,
    condominio_id:       parseInt(document.getElementById('mcCondId').value),
    tipo_id:             parseInt(document.getElementById('mcTipoId').value),
    proxima_data:        document.getElementById('mcProxima').value || null,
    custo_personalizado: parseFloat(document.getElementById('mcCusto').value) || null,
    auto_lancar:         document.getElementById('mcAutoLancar').checked ? 1 : 0,
    ativo:               document.getElementById('mcAtivo').checked ? 1 : 0,
  });
  if (r.ok) { closeModal('modalManutContrato'); loadManutContratos(); toast('Plano salvo', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function excluirManutContrato(id) {
  if (!confirm('Excluir este plano de manutenção?')) return;
  const r = await post('admin_manut_contrato_excluir', { id });
  if (r.ok) { loadManutContratos(); toast('Plano excluído', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

function openModalManutExecutar(id, tipo, cond) {
  document.getElementById('meId').value = id;
  document.getElementById('meData').value = new Date().toISOString().slice(0,10);
  document.getElementById('meObs').value = '';
  document.getElementById('meInfo').innerHTML = `<strong>${esc(tipo)}</strong><br><span style="color:var(--txt3)">${esc(cond)}</span>`;
  openModal('modalManutExecutar');
}

async function confirmarManutExecutar() {
  const id   = parseInt(document.getElementById('meId').value);
  const data = document.getElementById('meData').value;
  const obs  = document.getElementById('meObs').value;
  if (!data) return toast('Informe a data', 'err');
  const r = await post('admin_manut_contrato_executar', { id, data, obs });
  if (r.ok) {
    closeModal('modalManutExecutar');
    loadManutContratos();
    toast('Manutenção registrada' + (r.proxima_data ? '. Próxima: '+r.proxima_data : ''), 'ok');
  } else toast(r.error || 'Erro', 'err');
}

function _preencherTipoSelect(selId) {
  const sel = document.getElementById(selId);
  if (!sel) return;
  sel.innerHTML = _manutTipos.filter(t => t.ativo).map(t =>
    `<option value="${t.id}">${esc(t.nome)}${t.intervalo_meses?' ('+t.intervalo_meses+'m)':''}</option>`
  ).join('');
}

async function _preencherCondSelect(selId, comTodos) {
  const sel = document.getElementById(selId);
  if (!sel) return;
  // reutiliza a lista do módulo contratos se disponível, senão chama API
  const conds = window._condominiosList || [];
  const opcoes = comTodos ? '<option value="">— Todos —</option>' : '';
  if (conds.length) {
    sel.innerHTML = opcoes + conds.map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
    return;
  }
  const d = await api('admin_cond_listar');
  window._condominiosList = d.condominios || [];
  sel.innerHTML = opcoes + (d.condominios||[]).map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
}

// ── Proposta comercial (composição + wizard) ─────────────────────────────────
let _propTipos = [];
let _propComposicaoCache = null;
let _propUltimaPreview = null;

async function propInitWizard() {
  if (!_propTipos.length) {
    const d = await api('prop_tipos_listar');
    if (d.error) { toast(d.error, 'err'); return; }
    _propTipos = d.tipos || [];
  }
  const sel = document.getElementById('propTipoSolucao');
  if (sel) {
    sel.innerHTML = _propTipos.map(t => `<option value="${escHtml(t.codigo)}">${escHtml(t.nome)}</option>`).join('');
    sel.onchange = () => propOnTipoChange();
  }
  const condSel = document.getElementById('propCondominioId');
  if (condSel && condSel.options.length < 2) {
    await _orcCarregarCondominios();
    condSel.innerHTML = '<option value="">— Nenhum —</option>' + (_orcCondominios||[]).map(c =>
      `<option value="${c.id}">${escHtml(c.nome)}</option>`).join('');
    condSel.onchange = () => {
      const c = (_orcCondominios||[]).find(x => String(x.id) === condSel.value);
      if (c) document.getElementById('propClienteNome').value = c.nome;
    };
  }
  const mEl = document.getElementById('propMensalidadeProposta');
  if (mEl && !mEl.dataset.bound) {
    mEl.dataset.bound = '1';
    mEl.addEventListener('input', () => { mEl.dataset.userEdited = '1'; });
  }
  propOnTipoChange();
}

async function propPreencherMensalidadeSugerida(codigo) {
  const el = document.getElementById('propMensalidadeProposta');
  if (!el || el.dataset.userEdited === '1') return;
  const d = await api('prop_composicao_get&tipo=' + encodeURIComponent(codigo));
  if (d.error || !d.tipo?.kit_id) return;
  if (!_orcKits.length) await _orcCarregarKitsSelect();
  const k = _orcKits.find(x => String(x.id) === String(d.tipo.kit_id));
  if (k?.mensalidade) {
    el.value = parseFloat(k.mensalidade).toFixed(2).replace('.', ',');
  }
}

function propOnTipoChange() {
  const cod = document.getElementById('propTipoSolucao')?.value || '';
  const indiv = document.getElementById('propCamposIndiv');
  if (indiv) indiv.style.display = cod === 'individualizacao' ? '' : 'none';
  propCarregarDespesas(cod);
  if (cod) propPreencherMensalidadeSugerida(cod);
}


async function propCarregarDespesas(codigo) {
  const box = document.getElementById('propDespesasBox');
  if (!box || !codigo) return;
  const d = await api('prop_composicao_get&tipo=' + encodeURIComponent(codigo));
  if (d.error) { box.innerHTML = ''; return; }
  const despesasRaw = (d.composicao?.despesas || []).filter(x => !x.obrigatorio || x.obrigatorio === '0' || x.obrigatorio === 0);
  const despesasSeen = new Set();
  const despesas = despesasRaw.filter(x => {
    if (despesasSeen.has(x.codigo)) return false;
    despesasSeen.add(x.codigo);
    return true;
  });
  const opcionais = (d.composicao?.itens || []).filter(x => x.obrigatoriedade === 'opcional');
  if (!despesas.length && !opcionais.length) { box.innerHTML = ''; return; }
  let html = '';
  if (opcionais.length) {
    html += '<div style="font-size:.72rem;font-weight:700;color:var(--txt3);margin-bottom:.4rem">Itens opcionais</div>'
      + opcionais.map(x => `<label style="font-size:.78rem;display:flex;gap:.5rem;margin-bottom:.25rem"><input type="checkbox" class="prop-opc-cb" value="${escHtml(x.codigo)}"> ${escHtml(x.nome_exibicao)}</label>`).join('');
  }
  if (despesas.length) {
    html += '<div style="font-size:.72rem;font-weight:700;color:var(--txt3);margin:.6rem 0 .4rem">Despesas opcionais</div>'
      + despesas.map(x => `<label style="font-size:.78rem;display:flex;gap:.5rem;margin-bottom:.25rem"><input type="checkbox" class="prop-desp-cb" value="${escHtml(x.codigo)}"> ${escHtml(x.nome)} (${orcFmt(x.valor_padrao)})</label>`).join('');
  }
  box.innerHTML = html;
}

function propWizardPayload() {
  const med = document.querySelector('input[name="propMedidor"]:checked');
  const despesas = [...document.querySelectorAll('.prop-desp-cb:checked')].map(el => el.value);
  const opcionais = [...document.querySelectorAll('.prop-opc-cb:checked')].map(el => el.value);
  const cod = document.getElementById('propTipoSolucao')?.value || '';
  const payload = {
    tipo_solucao: cod,
    unidades: parseInt(document.getElementById('propUnidades')?.value || '0', 10),
    torres: parseInt(document.getElementById('propTorres')?.value || '1', 10),
    complexidade_mao_obra: document.getElementById('propComplexidade')?.value || 'media',
    possui_hidrometro_compativel: med ? med.value === 'sim' : null,
    incluir_despesas: despesas,
    incluir_opcionais: opcionais,
    tom_formal: document.getElementById('propTomFormal')?.checked ? 1 : 0,
    tom_resumo_whatsapp: document.getElementById('propTomWhatsapp')?.checked ? 1 : 0,
  };
  if (cod === 'individualizacao') {
    payload.gateways = Math.max(1, parseInt(document.getElementById('propGateways')?.value || '1', 10));
    payload.andares = Math.max(1, parseInt(document.getElementById('propAndares')?.value || '1', 10));
    const mpa = parseInt(document.getElementById('propMedidoresAndar')?.value || '0', 10);
    if (mpa > 0) payload.medidores_por_andar = mpa;
  }
  return payload;
}

function propRenderPreviewTable(data) {
  const el = document.getElementById('propPreviewTabela');
  if (!el) return;
  const linhas = data.linhas || [];
  if (!linhas.length) {
    el.innerHTML = '<div class="empty" style="color:var(--amber)">Nenhuma linha gerada.</div>';
    return;
  }
  let html = '<table class="data-table" style="font-size:.8rem"><thead><tr><th>Item</th><th>Qtd</th><th>Unit.</th><th>Total</th></tr></thead><tbody>';
  linhas.forEach(l => {
    const tot = parseFloat(l.quantidade) * parseFloat(l.valor_unitario);
    const ap = l.a_partir_de ? ' <span style="font-size:.68rem;color:var(--txt3)">a partir de</span>' : '';
    html += `<tr><td>${escHtml(l.descricao)}${ap}</td><td>${l.quantidade}</td><td>${orcFmt(l.valor_unitario)}</td><td>${orcFmt(tot)}</td></tr>`;
  });
  html += `</tbody></table><p style="margin-top:.6rem;font-size:.82rem;font-weight:600">Subtotal estimado: ${orcFmt(data.subtotal_estimado)}</p>`;
  if ((data.avisos||[]).length) {
    html += '<ul style="margin-top:.5rem;font-size:.75rem;color:var(--amber)">' + data.avisos.map(a => `<li>${escHtml(a)}</li>`).join('') + '</ul>';
  }
  el.innerHTML = html;
}

async function propPreviewComposicao() {
  const payload = propWizardPayload();
  if (!payload.tipo_solucao) { toast('Selecione o tipo de solução', 'err'); return; }
  const d = await post('prop_compor_preview', payload);
  if (d.error) { toast(d.error, 'err'); return; }
  _propUltimaPreview = d;
  propRenderPreviewTable(d);
}

async function propCriarRascunho() {
  const payload = {
    ...propWizardPayload(),
    condominio_id: document.getElementById('propCondominioId')?.value || '',
    cliente_nome: document.getElementById('propClienteNome')?.value?.trim() || '',
    cliente_contato: document.getElementById('propClienteEmail')?.value?.trim() || '',
    cliente_telefone: document.getElementById('propClienteTelefone')?.value?.trim() || '',
    mensalidade_proposta: orcParseMoeda(document.getElementById('propMensalidadeProposta')?.value || '') || null,
  };
  if (!payload.cliente_nome && !payload.condominio_id) {
    toast('Informe cliente ou condomínio', 'err');
    return;
  }
  const d = await post('prop_criar_rascunho', payload);
  if (d.error) { toast(d.error, 'err'); return; }
  toast(`Orçamento ${d.numero} criado`, 'ok');
  if (d.avisos?.length) toast(d.avisos.join(' · '), 'warn');
  if (d.link) {
    try { await navigator.clipboard.writeText(d.link); toast('Link da proposta copiado (rascunho — envie após revisar)', 'ok'); } catch(e) {}
  }
  propLoadLista();
  if (typeof orcEditarOrcamento === 'function') orcEditarOrcamento(d.orcamento_id);
}

const PROP_STATUS_BADGE = {
  rascunho: '<span class="badge" style="background:rgba(107,143,173,.2);color:var(--txt2)">Rascunho</span>',
  revisao: '<span class="badge" style="background:rgba(245,158,11,.15);color:var(--amber)">Revisão</span>',
  enviado: '<span class="badge" style="background:rgba(0,180,255,.15);color:var(--cyan)">Enviado</span>',
  visualizado: '<span class="badge" style="background:rgba(0,180,255,.25);color:#7ab8ff">👁 Visualizado</span>',
  aprovado: '<span class="badge" style="background:rgba(0,217,126,.15);color:var(--green)">✅ Aprovado</span>',
  expirado: '<span class="badge" style="background:rgba(240,68,90,.12);color:var(--red)">Expirado</span>',
  cancelado: '<span class="badge" style="background:rgba(240,68,90,.12);color:var(--red)">Cancelado</span>',
};

async function propLoadLista() {
  const el = document.getElementById('propListaPropostas');
  if (!el) return;
  const st = document.getElementById('propListaFiltroStatus')?.value || '';
  let qs = 'prop_listar';
  if (st) qs += '&status=' + encodeURIComponent(st);
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(qs);
  if (d.error) { el.innerHTML = `<div class="empty">${escHtml(d.error)}</div>`; return; }
  const rows = d.propostas || [];
  if (!rows.length) {
    el.innerHTML = '<div class="empty" style="color:var(--txt3)">Nenhuma proposta gerada ainda</div>';
    return;
  }
  const tr = rows.map(p => {
    const podeEnviar = ['rascunho','revisao'].includes(p.status);
    const linkBtn = p.token ? `<button class="btn" style="padding:.22rem .5rem;font-size:.68rem"${btnTooltip('Copiar link da proposta')} onclick="propCopiarLink('${p.token}')">🔗</button>` : '';
    const verBtn = p.token && p.status !== 'rascunho' ? `<button class="btn" style="padding:.22rem .5rem;font-size:.68rem"${btnTooltip('Abrir proposta no navegador')} onclick="window.open('proposta.php?t=${p.token}','_blank')">Ver</button>` : '';
    let assembleiaTxt = '—';
    if (p.tera_assembleia === 1 || p.tera_assembleia === '1') {
      assembleiaTxt = p.data_assembleia ? 'Sim · ' + orcFmtData(p.data_assembleia) : 'Sim';
    } else if (p.tera_assembleia === 0 || p.tera_assembleia === '0') {
      assembleiaTxt = 'Não';
    }
    const pdfTxt = p.pdf_baixado_em ? '📄' : '—';
    return `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.4rem .5rem;font-size:.78rem;font-weight:600;color:var(--cyan)">${escHtml(p.numero)}</td>
      <td style="padding:.4rem .5rem;font-size:.78rem">${escHtml(p.cliente_nome)}</td>
      <td style="padding:.4rem .5rem;font-size:.75rem;color:var(--txt2)">${escHtml(p.tipo_nome||'')}</td>
      <td style="padding:.4rem .5rem">${PROP_STATUS_BADGE[p.status]||p.status}</td>
      <td style="padding:.4rem .5rem;text-align:right;font-size:.78rem">${orcFmt(p.total)}</td>
      <td style="padding:.4rem .5rem;font-size:.7rem;color:var(--txt3)">${p.visualizado_em ? '👁' : '—'}</td>
      <td style="padding:.4rem .5rem;font-size:.68rem;color:var(--txt2)">${escHtml(assembleiaTxt)}</td>
      <td style="padding:.4rem .5rem;font-size:.7rem;color:var(--txt3)" title="${p.pdf_baixado_em ? escHtml(p.pdf_baixado_em) : ''}">${pdfTxt}</td>
      <td style="padding:.4rem .5rem;font-size:.7rem;color:var(--txt3)">${orcFmtData(p.validade)}</td>
      <td style="padding:.4rem .5rem;text-align:right;white-space:nowrap">
        <div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
          ${podeEnviar ? `<button class="btn btn-primary" style="padding:.22rem .5rem;font-size:.68rem"${btnTooltip('Enviar proposta ao cliente')} onclick="propEnviar(${p.id})">Enviar</button>` : ''}
          <button class="btn" style="padding:.22rem .5rem;font-size:.68rem"${btnTooltip('Abrir orçamento vinculado')} onclick="orcEditarOrcamento(${p.orcamento_id})">Orçamento</button>
          ${verBtn}${linkBtn}
        </div>
      </td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table class="data-table" style="font-size:.78rem;width:100%">
    <thead><tr style="color:var(--txt3);font-size:.68rem;text-transform:uppercase">
      <th style="text-align:left;padding:.4rem .5rem">Orçamento</th>
      <th style="text-align:left;padding:.4rem .5rem">Cliente</th>
      <th style="text-align:left;padding:.4rem .5rem">Solução</th>
      <th style="text-align:left;padding:.4rem .5rem">Status</th>
      <th style="text-align:right;padding:.4rem .5rem">Total</th>
      <th style="padding:.4rem .5rem">Viu</th>
      <th style="padding:.4rem .5rem">Assembleia</th>
      <th style="padding:.4rem .5rem">PDF</th>
      <th style="padding:.4rem .5rem">Validade</th>
      <th style="text-align:right;padding:.4rem .5rem">Ações</th>
    </tr></thead><tbody>${tr}</tbody></table></div>`;
}

function propCopiarLink(token) {
  const url = location.origin + '/aquaiot-v2/proposta.php?t=' + token;
  navigator.clipboard.writeText(url).then(() => toast('Link copiado','ok')).catch(() => toast(url,'warn'));
}

async function propEnviar(propId) {
  if (!confirm('Enviar proposta ao cliente? Será gerado link com validade de 30 dias.')) return;
  const r = await post('prop_enviar', { id: propId });
  if (r.error) { toast(r.error,'err'); return; }
  toast(r.email_enviado ? 'Enviado! E-mail disparado ao cliente.' : 'Proposta enviada!','ok');
  if (r.link) propCopiarLink(r.token);
  propLoadLista();
  loadOrcamentos();
}

let _propCompSub = 'itens';

function propRefreshCompSubView() {
  const sub = _propCompSub;
  ['itens', 'textos'].forEach(s => {
    const btn = document.getElementById('propCompSub-' + s);
    if (btn) btn.classList.toggle('active', s === sub);
  });
  const panelItens = document.getElementById('propCompPanelItens');
  const panelTextos = document.getElementById('propCompPanelTextos');
  const btnNovo = document.getElementById('propBtnNovoItem');
  if (panelItens) panelItens.style.display = sub === 'itens' ? '' : 'none';
  if (panelTextos) panelTextos.style.display = sub === 'textos' ? '' : 'none';
  if (btnNovo) btnNovo.style.display = sub === 'itens' ? '' : 'none';
}

async function propSwitchCompSub(sub) {
  _propCompSub = sub;
  propRefreshCompSubView();
  if (sub === 'textos') await propLoadTextosNarrativa();
  else await propLoadComposicaoAdmin();
}

function propOnCompTipoChange() {
  if (_propCompSub === 'textos') propLoadTextosNarrativa();
  else propLoadComposicaoAdmin();
}

const PROP_NARR_SECOES = [
  { id: 'intro', label: 'Apresentação', tituloKey: 'intro_titulo' },
  { id: 'situacao_atual', label: 'Situação atual (antes)', tituloKey: 'situacao_atual_titulo' },
  { id: 'solucao', label: 'O que está incluso (depois)', tituloKey: 'solucao_titulo' },
  { id: 'proximos_passos', label: 'Validade e próximos passos', tituloKey: 'proximos_passos_titulo' },
];

async function propLoadTextosNarrativa() {
  const cod = document.getElementById('propCompTipo')?.value;
  const el = document.getElementById('propComposicaoTextos');
  if (!el) return;
  if (!cod) {
    el.innerHTML = '<div class="empty" style="padding:1.5rem 0;color:var(--txt3)">Selecione o tipo de solução acima.</div>';
    return;
  }
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('prop_textos_narrativa_get&tipo=' + encodeURIComponent(cod));
  if (d.error) { el.innerHTML = `<div class="empty">${escHtml(d.error)}</div>`; return; }
  const textos = d.textos || {};
  const ph = (d.placeholders || []).join(', ');
  let html = `<p class="prop-comp-intro">
    Textos exibidos na página pública da proposta para <strong>${escHtml(d.tipo?.nome || cod)}</strong>.
    Deixe em branco para usar o texto padrão (com comparativo antes/depois na individualização).
    Placeholders: <span style="color:var(--txt3);font-size:.72rem">${escHtml(ph)}</span></p>`;
  PROP_NARR_SECOES.forEach(sec => {
    const titulo = textos[sec.tituloKey] || '';
    const corpo = textos[sec.id] || '';
    html += `<div class="prop-narr-card">
      <div class="prop-narr-card__title">${escHtml(sec.label)}</div>
      <label class="prop-field-label" style="margin-bottom:.35rem">Título da seção (opcional)
        <input type="text" class="orc-field-input prop-narr-titulo" data-sec="${sec.tituloKey}" value="${escHtml(titulo)}" placeholder="Padrão automático">
      </label>
      <label class="prop-field-label">Conteúdo HTML
        <textarea class="orc-field-input prop-narr-html" data-sec="${sec.id}" rows="8">` + escHtml(corpo) + `</textarea>
      </label>
    </div>`;
  });
  html += `<button type="button" class="btn btn-primary" style="margin-top:.25rem" onclick="propSalvarTextosNarrativa()">Salvar textos</button>`;
  el.innerHTML = html;
}

async function propSalvarTextosNarrativa() {
  const cod = document.getElementById('propCompTipo')?.value;
  if (!cod) { toast('Selecione o tipo', 'err'); return; }
  const textos = {};
  document.querySelectorAll('.prop-narr-titulo').forEach(inp => {
    if (inp.dataset.sec && inp.value.trim()) textos[inp.dataset.sec] = inp.value.trim();
  });
  document.querySelectorAll('.prop-narr-html').forEach(ta => {
    if (ta.dataset.sec && ta.value.trim()) textos[ta.dataset.sec] = ta.value.trim();
  });
  const r = await post('prop_textos_narrativa_salvar', { tipo: cod, textos });
  if (r.error) toast(r.error, 'err');
  else toast('Textos salvos. Novas propostas usarão estes templates ao enviar.', 'ok');
}

async function propInitComposicaoAdmin() {
  if (!_propTipos.length) {
    const d = await api('prop_tipos_listar');
    if (d.error) { toast(d.error, 'err'); return; }
    _propTipos = d.tipos || [];
  }
  const sel = document.getElementById('propCompTipo');
  if (sel) {
    sel.innerHTML = '<option value="">— Tipo —</option>' + _propTipos.map(t =>
      `<option value="${escHtml(t.codigo)}">${escHtml(t.nome)}</option>`).join('');
    if (!sel.value && _propTipos[0]) sel.value = _propTipos[0].codigo;
  }
  propRefreshCompSubView();
  if (_propCompSub === 'textos') await propLoadTextosNarrativa();
  else await propLoadComposicaoAdmin();
}

async function propLoadComposicaoAdmin() {
  const cod = document.getElementById('propCompTipo')?.value;
  const el = document.getElementById('propComposicaoAdmin');
  if (!el || !cod) return;
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const [comp, prod, serv] = await Promise.all([
    api('prop_composicao_get&tipo=' + encodeURIComponent(cod)),
    api('orc_produtos_listar'),
    api('orc_servicos_listar'),
  ]);
  if (comp.error) { el.innerHTML = `<div class="empty">${escHtml(comp.error)}</div>`; return; }
  _propComposicaoCache = comp;
  const produtos = prod.produtos || [];
  const servicos = serv.servicos || [];
  const itens = comp.composicao?.itens || [];
  const mo = comp.composicao?.mao_obra || [];
  const grupos = comp.composicao?.grupos || [];
  let html = '<h4 class="prop-comp-section-title">Itens da solução</h4>';
  if (!itens.length) {
    html += `<div class="empty" style="padding:1.2rem 0;color:var(--txt3)">
      Nenhum item para <strong>${escHtml(comp.tipo?.nome || cod)}</strong>.
      Clique em <strong>+ Novo item</strong> ou escolha outro tipo (ex.: Individualização já vem com itens padrão).
    </div>`;
  } else {
  html += '<div class="prop-comp-table-wrap"><table class="data-table"><thead><tr><th>Item</th><th>Grupo</th><th>Produto catálogo</th><th>Serviço</th><th>Preço override</th><th></th></tr></thead><tbody>';
  itens.forEach(it => {
    const pOpts = '<option value="">—</option>' + produtos.map(p =>
      `<option value="${p.id}" ${String(p.id)===String(it.produto_id)?'selected':''}>${escHtml(p.nome)}</option>`).join('');
    const sOpts = '<option value="">—</option>' + servicos.map(s =>
      `<option value="${s.id}" ${String(s.id)===String(it.servico_id)?'selected':''}>${escHtml(s.nome)}</option>`).join('');
    html += `<tr>
      <td><strong>${escHtml(it.nome_exibicao)}</strong><div class="prop-comp-item-meta">${escHtml(it.codigo)} · ${escHtml(it.condicao)}</div></td>
      <td>${escHtml(it.grupo_titulo||'—')}</td>
      <td><select class="prop-item-prod orc-field-select" data-id="${it.id}">${pOpts}</select></td>
      <td><select class="prop-item-serv orc-field-select" data-id="${it.id}">${sOpts}</select></td>
      <td><input type="number" step="0.01" class="prop-item-preco orc-field-input orc-field-input--num" data-id="${it.id}" value="${it.preco_venda_override??''}" placeholder="catálogo"></td>
      <td><div class="prop-comp-actions">
        <button type="button" class="btn btn-outline" style="padding:.22rem .55rem;font-size:.68rem"${btnTooltip('Salvar vínculo com catálogo')} onclick="propSalvarItemCatalogo(${it.id})">Salvar</button>
        <button type="button" class="btn btn-danger" style="padding:.22rem .45rem;font-size:.7rem;line-height:1"${btnTooltip('Excluir item da composição')} onclick="propExcluirItem(${it.id})">✕</button>
      </div></td>
    </tr>`;
  });
  html += '</tbody></table></div>';
  }
  window._propGruposAtual = grupos;
  if (mo.length) {
    html += '<h4 class="prop-comp-section-title">Mão de obra por complexidade</h4><div class="prop-comp-table-wrap"><table class="data-table"><thead><tr><th>Complexidade</th><th>Valor (R$)</th><th>Descrição</th><th></th></tr></thead><tbody>';
    mo.forEach(m => {
      html += `<tr>
        <td>${escHtml(m.complexidade)}</td>
        <td><input type="number" class="prop-mo-valor orc-field-input orc-field-input--num" data-tipo="${comp.tipo.id}" data-cx="${m.complexidade}" value="${m.valor_override??''}"></td>
        <td><input type="text" class="prop-mo-desc orc-field-input orc-field-input--text" data-tipo="${comp.tipo.id}" data-cx="${m.complexidade}" value="${escHtml(m.descricao||'')}"></td>
        <td><div class="prop-comp-actions"><button type="button" class="btn btn-outline" style="padding:.22rem .55rem;font-size:.68rem" ${btnTooltip('Salvar valor e descrição da mão de obra')} onclick="propSalvarMaoObra(${comp.tipo.id},'${m.complexidade}')">Salvar</button></div></td>
      </tr>`;
    });
    html += '</tbody></table></div>';
  }
  el.innerHTML = html;
}

async function propSalvarItemCatalogo(itemId) {
  const prod = document.querySelector(`.prop-item-prod[data-id="${itemId}"]`)?.value || '';
  const serv = document.querySelector(`.prop-item-serv[data-id="${itemId}"]`)?.value || '';
  const preco = document.querySelector(`.prop-item-preco[data-id="${itemId}"]`)?.value;
  const r = await post('prop_item_catalogo_salvar', {
    id: itemId,
    produto_id: prod,
    servico_id: serv,
    preco_venda_override: preco === '' ? null : preco,
  });
  if (r.error) toast(r.error, 'err');
  else toast('Item atualizado', 'ok');
}

async function propSalvarMaoObra(tipoId, cx) {
  const valor = document.querySelector(`.prop-mo-valor[data-tipo="${tipoId}"][data-cx="${cx}"]`)?.value;
  const desc = document.querySelector(`.prop-mo-desc[data-tipo="${tipoId}"][data-cx="${cx}"]`)?.value;
  const r = await post('prop_mao_obra_salvar', {
    tipo_solucao_id: tipoId,
    complexidade: cx,
    valor_override: valor,
    descricao: desc,
  });
  if (r.error) toast(r.error, 'err');
  else toast('Mão de obra salva', 'ok');
}

function propAbrirNovoItem() {
  const cod = document.getElementById('propCompTipo')?.value;
  if (!cod) { toast('Selecione o tipo de solução', 'err'); return; }
  const grupos = window._propGruposAtual || (_propComposicaoCache?.composicao?.grupos) || [];
  const selGrupo = document.getElementById('propNewGrupo');
  if (selGrupo) {
    selGrupo.innerHTML = '<option value="">— Sem grupo —</option>' + grupos.map(g =>
      `<option value="${g.id}">${escHtml(g.titulo)}</option>`).join('');
  }
  const codIn = document.getElementById('propNewCodigo');
  const nomeIn = document.getElementById('propNewNome');
  if (codIn) codIn.value = '';
  if (nomeIn) nomeIn.value = '';
  openModal('modalPropItem');
}

async function propSalvarNovoItem() {
  const tipo = document.getElementById('propCompTipo')?.value;
  const r = await post('prop_item_criar', {
    tipo,
    codigo: document.getElementById('propNewCodigo')?.value?.trim(),
    nome_exibicao: document.getElementById('propNewNome')?.value?.trim(),
    tipo_linha: document.getElementById('propNewTipoLinha')?.value,
    obrigatoriedade: document.getElementById('propNewObrig')?.value,
    condicao: document.getElementById('propNewCond')?.value,
    grupo_id: document.getElementById('propNewGrupo')?.value || '',
  });
  if (r.error) { toast(r.error, 'err'); return; }
  closeModal('modalPropItem');
  toast('Item criado', 'ok');
  propLoadComposicaoAdmin();
}

async function propExcluirItem(id) {
  if (!confirm('Desativar este item da composição?')) return;
  const r = await post('prop_item_excluir', { id });
  if (r.error) toast(r.error, 'err');
  else { toast('Item removido', 'ok'); propLoadComposicaoAdmin(); }
}
