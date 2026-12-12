// ══════════════════════════════════════════════════════════════════════
// FINANCEIRO DA EMPRESA — outras receitas, recorrentes, caixa e resumo do mês
// (usa finFmt, escHtml, finCarregarCondominios e FIN_STATUS_LABEL de admin-financeiro.js)
// ══════════════════════════════════════════════════════════════════════

let _feMeta = null;
let _feReceitas = {};
let _feRecorrentes = {};
const _feTh = 'padding:.5rem;font-weight:500';
const _feBtn = 'padding:.2rem .5rem;font-size:.65rem';

function feHoje() { return new Date().toISOString().slice(0, 10); }
function feMes() { return new Date().toISOString().slice(0, 7); }
function feData(d) { return d ? new Date(d + 'T12:00').toLocaleDateString('pt-BR') : '—'; }
function feFechar(id) { document.getElementById(id).style.display = 'none'; }
function feAbrirModal(id) { document.getElementById(id).style.display = 'flex'; }
function feVal(id) { return document.getElementById(id).value; }
function feSet(id, v) { document.getElementById(id).value = v ?? ''; }
function feOpcoes(obj) { return Object.entries(obj).map(([k, v]) => `<option value="${k}">${escHtml(v)}</option>`).join(''); }
function feVazio(icone, texto) { return `<div class="empty-state"><div class="empty-icon">${icone}</div><div class="empty-text">${texto}</div></div>`; }

(function () {
  ['feRecPeriodo', 'feRecorComp', 'feCaixaPeriodo', 'feResumoPeriodo'].forEach(id => {
    const el = document.getElementById(id); if (el && !el.value) el.value = feMes();
  });
})();

async function feCarregarMeta() {
  if (_feMeta) return _feMeta;
  const d = await api('fe_meta');
  if (!d || d.error) { toast(d?.error || 'Erro ao carregar o financeiro.', 'error'); return null; }
  _feMeta = d;
  document.getElementById('feRecCategoria').innerHTML = feOpcoes(d.categorias_receita);
  document.getElementById('feCxCategoria').innerHTML = feOpcoes(d.categorias_caixa);
  feSet('feAliquota', d.aliquota);
  Object.assign(FIN_CAT_LABEL, d.categorias_custo);
  return d;
}

// ── Outras receitas ──────────────────────────────────────────────────────
async function feLoadReceitas() {
  const el = document.getElementById('feTabelaRec');
  if (!await feCarregarMeta()) return;
  const d = await api('fe_receitas_listar&periodo=' + (feVal('feRecPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  _feReceitas = {};
  if (!d.receitas.length) { el.innerHTML = feVazio('💰', 'Nenhuma receita neste mês'); return; }
  let total = 0, recebido = 0;
  const st = { pendente: '<span style="color:var(--amber)">● A receber</span>', recebido: '<span style="color:var(--green)">● Recebido</span>', cancelado: '<span style="color:var(--txt3)">● Cancelado</span>' };
  const rows = d.receitas.map(r => {
    _feReceitas[r.id] = r;
    if (r.status !== 'cancelado') total += +r.valor;
    if (r.status === 'recebido') recebido += +(r.valor_recebido ?? r.valor);
    return `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.75rem;color:var(--txt3)">${feData(r.data)}</td>
      <td style="padding:.45rem .5rem"><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${escHtml(_feMeta.categorias_receita[r.categoria] || r.categoria)}</span></td>
      <td style="padding:.45rem .5rem">${escHtml(r.descricao)}${r.recorrente_id ? ' <span title="Gerada por recorrente" style="color:var(--txt3)">🔁</span>' : ''}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem">${escHtml(r.cliente || r.condominio_nome || '—')}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:600">${finFmt(r.valor)}</td>
      <td style="padding:.45rem .5rem">${st[r.status] || r.status}</td>
      <td style="padding:.45rem .5rem;font-size:.75rem">${feData(r.recebido_em)}</td>
      <td style="padding:.45rem .5rem"><div style="display:flex;gap:.3rem;justify-content:flex-end">
        ${r.status === 'pendente' ? `<button class="btn btn-outline" style="${_feBtn};color:var(--green)" onclick="feAbrirReceita(${r.id}, true)">Receber</button>` : ''}
        <button class="btn btn-outline" style="${_feBtn}" onclick="feAbrirReceita(${r.id})">Editar</button>
        <button class="btn btn-outline" style="${_feBtn};color:var(--red)" onclick="feExcluirReceita(${r.id})">Excluir</button>
      </div></td></tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="${_feTh}">Data</th><th style="${_feTh}">Tipo</th><th style="${_feTh}">Descrição</th><th style="${_feTh}">Cliente</th>
      <th style="${_feTh};text-align:right">Valor</th><th style="${_feTh}">Situação</th><th style="${_feTh}">Recebido em</th><th></th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="border-top:1px solid rgba(255,255,255,.1);font-weight:600">
      <td colspan="4" style="padding:.5rem;color:var(--txt3)">Total do mês · recebido ${finFmt(recebido)}</td>
      <td style="padding:.5rem;text-align:right">${finFmt(total)}</td><td colspan="3"></td>
    </tr></tfoot></table></div>`;
}

function feRecTogglePag() {
  const rec = feVal('feRecStatus') === 'recebido';
  ['fgFeRecEm', 'fgFeRecValor', 'fgFeRecForma'].forEach(id => { document.getElementById(id).style.display = rec ? '' : 'none'; });
  if (rec && !feVal('feRecRecebidoEm')) feSet('feRecRecebidoEm', feHoje());
}

async function feAbrirReceita(id, receber = false) {
  if (!await feCarregarMeta()) return;
  await finCarregarCondominios();
  const r = id ? _feReceitas[id] : null;
  document.getElementById('feRecTitulo').textContent = r ? (receber ? '💰 Registrar recebimento' : '💰 Editar receita') : '💰 Nova receita';
  feSet('feRecId', r?.id || 0);
  feSet('feRecData', r?.data || feHoje());
  feSet('feRecCategoria', r?.categoria || 'outros');
  feSet('feRecDesc', r?.descricao);
  feSet('feRecCliente', r?.cliente);
  feSet('feRecCond', r?.condominio_id || '');
  feSet('feRecValor', r?.valor);
  feSet('feRecNF', r?.nota_fiscal);
  feSet('feRecStatus', receber ? 'recebido' : (r?.status || 'pendente'));
  feSet('feRecRecebidoEm', r?.recebido_em || '');
  feSet('feRecValorRecebido', r?.valor_recebido ?? '');
  feSet('feRecForma', r?.forma_pagamento || '');
  feSet('feRecObs', r?.observacao);
  feRecTogglePag();
  feAbrirModal('modalFeReceita');
}

async function feSalvarReceita() {
  const p = {
    id: +feVal('feRecId'), data: feVal('feRecData'), categoria: feVal('feRecCategoria'), descricao: feVal('feRecDesc').trim(),
    cliente: feVal('feRecCliente').trim(), condominio_id: feVal('feRecCond'), valor: feVal('feRecValor'), nota_fiscal: feVal('feRecNF').trim(),
    status: feVal('feRecStatus'), recebido_em: feVal('feRecRecebidoEm'), valor_recebido: feVal('feRecValorRecebido'),
    forma_pagamento: feVal('feRecForma'), observacao: feVal('feRecObs').trim(),
  };
  if (!p.data || !p.descricao || !(+p.valor > 0)) { toast('Informe data, descrição e valor.', 'error'); return; }
  const r = await post('fe_receita_salvar', p);
  if (r.ok) { feFechar('modalFeReceita'); toast('Receita salva!', 'success'); feLoadReceitas(); }
  else toast(r.error || 'Erro ao salvar.', 'error');
}

async function feExcluirReceita(id) {
  if (!confirm('Excluir esta receita? Esta ação não pode ser desfeita.')) return;
  const r = await post('fe_receita_excluir', { id });
  if (r.ok) { toast('Receita excluída.', 'success'); feLoadReceitas(); } else toast(r.error || 'Erro.', 'error');
}

// ── Recorrentes ──────────────────────────────────────────────────────────
async function feLoadRecorrentes() {
  const el = document.getElementById('feTabelaRecor');
  if (!await feCarregarMeta()) return;
  const d = await api('fe_recorrentes_listar');
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  _feRecorrentes = {};
  if (!d.recorrentes.length) { el.innerHTML = feVazio('🔁', 'Nenhum recorrente cadastrado. Cadastre pró-labore, contabilidade, servidor, síndico, hospedagem…'); return; }
  let custos = 0, receitas = 0;
  const mes = feMes();
  const rows = d.recorrentes.map(r => {
    _feRecorrentes[r.id] = r;
    const vigente = +r.ativo && r.inicio <= mes && (!r.fim || r.fim >= mes);
    if (vigente) r.tipo === 'custo' ? custos += +r.valor : receitas += +r.valor;
    const cats = r.tipo === 'custo' ? _feMeta.categorias_custo : _feMeta.categorias_receita;
    return `<tr style="border-bottom:1px solid rgba(255,255,255,.05);${vigente ? '' : 'opacity:.5'}">
      <td style="padding:.45rem .5rem">${r.tipo === 'custo' ? '<span style="color:var(--red)">Custo</span>' : '<span style="color:var(--green)">Receita</span>'}</td>
      <td style="padding:.45rem .5rem;font-size:.75rem">${escHtml(cats[r.categoria] || r.categoria)}</td>
      <td style="padding:.45rem .5rem">${escHtml(r.descricao)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem">${escHtml(r.tipo === 'custo' ? (r.fornecedor || r.condominio_nome || '—') : (r.cliente || r.condominio_nome || '—'))}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:600">${finFmt(r.valor)}</td>
      <td style="padding:.45rem .5rem;text-align:center" title="${+(r.antecipa_fds ?? 1) ? 'Fim de semana: antecipa para sexta' : ''}">${r.dia}${+(r.antecipa_fds ?? 1) ? '<span style="color:var(--txt3)">*</span>' : ''}</td>
      <td style="padding:.45rem .5rem;font-size:.75rem">${finFmtComp(r.inicio)}${r.fim ? ' a ' + finFmtComp(r.fim) : ' em diante'}${+r.ativo ? '' : ' · inativo'}</td>
      <td style="padding:.45rem .5rem"><div style="display:flex;gap:.3rem;justify-content:flex-end">
        <button class="btn btn-outline" style="${_feBtn}" onclick="feAbrirRecorrente(${r.id})">Editar</button>
        <button class="btn btn-outline" style="${_feBtn};color:var(--red)" onclick="feExcluirRecorrente(${r.id})">Excluir</button>
      </div></td></tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="${_feTh}">É</th><th style="${_feTh}">Categoria</th><th style="${_feTh}">Descrição</th><th style="${_feTh}">Fornecedor / cliente</th>
      <th style="${_feTh};text-align:right">Valor/mês</th><th style="${_feTh}">Dia</th><th style="${_feTh}">Vigência</th><th></th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="border-top:1px solid rgba(255,255,255,.1);font-weight:600">
      <td colspan="8" style="padding:.5rem;color:var(--txt3)">Vigentes neste mês: receitas <span style="color:var(--green)">${finFmt(receitas)}</span> · custos <span style="color:var(--red)">${finFmt(custos)}</span> · saldo <span style="color:${receitas - custos >= 0 ? 'var(--green)' : 'var(--red)'}">${finFmt(receitas - custos)}</span></td>
    </tr></tfoot></table></div>`;
}

function feRecorTipoChange(categoria) {
  const custo = feVal('feRecorTipo') === 'custo';
  document.getElementById('feRecorCategoria').innerHTML = feOpcoes(custo ? _feMeta.categorias_custo : _feMeta.categorias_receita);
  feSet('feRecorCategoria', categoria || 'outros');
  document.getElementById('fgFeRecorFornec').style.display = custo ? '' : 'none';
  document.getElementById('fgFeRecorCliente').style.display = custo ? 'none' : '';
  feRecorRateioToggle();
}

function feRecorRateioToggle() {
  const ok = feVal('feRecorTipo') === 'custo' && !feVal('feRecorCond');
  document.getElementById('fgFeRecorRateio').style.display = ok ? '' : 'none';
  if (!ok) { document.getElementById('feRecorRateio').checked = false; finRateioToggle('feRecorRateio', 'feRecorRateioConds'); }
}

async function feAbrirRecorrente(id) {
  if (!await feCarregarMeta()) return;
  await finCarregarCondominios();
  const r = id ? _feRecorrentes[id] : null;
  document.getElementById('feRecorTitulo').textContent = r ? '🔁 Editar recorrente' : '🔁 Novo recorrente';
  feSet('feRecorId', r?.id || 0);
  feSet('feRecorTipo', r?.tipo || 'custo');
  feRecorTipoChange(r?.categoria);
  feSet('feRecorDesc', r?.descricao);
  feSet('feRecorValor', r?.valor);
  feSet('feRecorDia', r?.dia || 10);
  feSet('feRecorFornec', r?.fornecedor);
  feSet('feRecorCliente', r?.cliente);
  feSet('feRecorCond', r?.condominio_id || '');
  finRateioMontar('feRecorRateio', 'feRecorRateioConds', 'feRecorCond', r?.rateio || null);
  feRecorRateioToggle();
  feSet('feRecorInicio', r?.inicio || feMes());
  feSet('feRecorFim', r?.fim || '');
  document.getElementById('feRecorAtivo').checked = r ? !!+r.ativo : true;
  document.getElementById('feRecorFds').checked = r ? +(r.antecipa_fds ?? 1) === 1 : true;
  feSet('feRecorObs', r?.observacao);
  feAbrirModal('modalFeRecorrente');
}

async function feSalvarRecorrente() {
  const p = {
    id: +feVal('feRecorId'), tipo: feVal('feRecorTipo'), categoria: feVal('feRecorCategoria'), descricao: feVal('feRecorDesc').trim(),
    valor: feVal('feRecorValor'), dia: feVal('feRecorDia'), fornecedor: feVal('feRecorFornec').trim(), cliente: feVal('feRecorCliente').trim(),
    condominio_id: feVal('feRecorCond'), inicio: feVal('feRecorInicio'), fim: feVal('feRecorFim'),
    ativo: document.getElementById('feRecorAtivo').checked ? 1 : 0, antecipa_fds: document.getElementById('feRecorFds').checked ? 1 : 0,
    rateio: finRateioValor('feRecorRateio', 'feRecorRateioConds'),
    observacao: feVal('feRecorObs').trim(),
  };
  if (!p.descricao || !(+p.valor > 0) || !p.inicio) { toast('Informe descrição, valor e o mês de início.', 'error'); return; }
  const r = await post('fe_recorrente_salvar', p);
  if (r.ok) { feFechar('modalFeRecorrente'); toast('Recorrente salvo!', 'success'); feLoadRecorrentes(); }
  else toast(r.error || 'Erro ao salvar.', 'error');
}

async function feExcluirRecorrente(id) {
  if (!confirm('Excluir este recorrente? Os lançamentos já gerados continuam.')) return;
  const r = await post('fe_recorrente_excluir', { id });
  if (r.ok) { toast('Recorrente excluído.', 'success'); feLoadRecorrentes(); } else toast(r.error || 'Erro.', 'error');
}

async function feGerarRecorrentes() {
  const comp = feVal('feRecorComp') || feMes();
  if (!confirm(`Gerar os custos e receitas recorrentes de ${finFmtComp(comp)}? Os que já existem não são duplicados.`)) return;
  const r = await post('fe_recorrentes_gerar', { competencia: comp });
  if (r.ok) toast(`${r.criados} lançamento(s) criado(s)` + (r.existentes ? `, ${r.existentes} já existia(m)` : '') + '.', 'success');
  else toast(r.error || 'Erro ao gerar.', 'error');
}

// ── Caixa ────────────────────────────────────────────────────────────────
const FE_ORIGEM = { mensalidade: 'Mensalidade', os: 'OS', receita: 'Receita', custo: 'Custo', caixa: 'Caixa' };

function feKpi(rotulo, valor, cor) {
  return `<div class="kpi-card ${cor}"><div class="kpi-label">${rotulo}</div><div class="kpi-val ${cor} sm">${finFmt(valor)}</div></div>`;
}

async function feLoadCaixa() {
  const el = document.getElementById('feTabelaCaixa');
  if (!await feCarregarMeta()) return;
  const d = await api('fe_caixa_listar&periodo=' + (feVal('feCaixaPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  document.getElementById('feCaixaKpis').innerHTML = feKpi('Saldo anterior', d.saldo_anterior, 'blue') + feKpi('Entradas', d.entradas, 'green')
    + feKpi('Saídas', d.saidas, 'red') + feKpi('Saldo final', d.saldo_final, d.saldo_final >= 0 ? 'green' : 'red');
  const aviso = d.tem_saldo_inicial ? '' : `<div style="padding:.7rem .8rem;margin-bottom:.6rem;border:1px solid rgba(255,200,0,.3);border-radius:.5rem;font-size:.78rem;color:var(--amber)">
    Lance o <b>saldo inicial</b> da conta da empresa (botão "Lançamento de caixa" → Saldo inicial). O caixa passa a contar a partir dele e o saldo bate com o banco.</div>`;
  if (!d.movimentos.length) { el.innerHTML = aviso + feVazio('🏦', 'Nenhuma entrada ou saída neste mês'); return; }
  const rows = d.movimentos.map(m => `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.75rem;color:var(--txt3)">${feData(m.data)}</td>
      <td style="padding:.45rem .5rem;font-size:.72rem">${FE_ORIGEM[m.origem] || m.origem}</td>
      <td style="padding:.45rem .5rem">${escHtml(m.descricao)}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--green)">${m.tipo === 'entrada' ? finFmt(m.valor) : ''}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--red)">${m.tipo === 'saida' ? finFmt(m.valor) : ''}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:600;color:${m.saldo >= 0 ? 'var(--txt1)' : 'var(--red)'}">${finFmt(m.saldo)}</td>
      <td style="padding:.45rem .5rem">${m.origem === 'caixa' ? `<div style="display:flex;gap:.3rem;justify-content:flex-end">
        <button class="btn btn-outline" style="${_feBtn}" onclick="feAbrirCaixa(${m.id})">Editar</button>
        <button class="btn btn-outline" style="${_feBtn};color:var(--red)" onclick="feExcluirCaixa(${m.id})">Excluir</button></div>` : ''}</td>
    </tr>`).join('');
  el.innerHTML = aviso + `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="${_feTh}">Data</th><th style="${_feTh}">Origem</th><th style="${_feTh}">Descrição</th>
      <th style="${_feTh};text-align:right">Entrada</th><th style="${_feTh};text-align:right">Saída</th><th style="${_feTh};text-align:right">Saldo</th><th></th>
    </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function feCxCategoriaChange() {
  const fixo = _feMeta.caixa_sentido[feVal('feCxCategoria')];
  const sel = document.getElementById('feCxTipo');
  if (fixo) sel.value = fixo;
  sel.disabled = !!fixo;
}

async function feAbrirCaixa(id) {
  if (!await feCarregarMeta()) return;
  let r = null;
  if (id) {
    const d = await api('fe_caixa_get&id=' + id);
    if (!d || d.error) { toast(d?.error || 'Erro ao carregar.', 'error'); return; }
    r = d.lancamento;
  }
  document.getElementById('feCxTitulo').textContent = r ? '🏦 Editar lançamento' : '🏦 Lançamento de caixa';
  feSet('feCxId', r?.id || 0);
  feSet('feCxData', r?.data || feHoje());
  feSet('feCxCategoria', r?.categoria || 'aporte_socio');
  feSet('feCxTipo', r?.tipo || 'entrada');
  feCxCategoriaChange();
  feSet('feCxValor', r?.valor);
  feSet('feCxDesc', r?.descricao);
  feSet('feCxObs', r?.observacao);
  feAbrirModal('modalFeCaixa');
}

async function feSalvarCaixa() {
  const p = {
    id: +feVal('feCxId'), data: feVal('feCxData'), categoria: feVal('feCxCategoria'), tipo: feVal('feCxTipo'),
    valor: feVal('feCxValor'), descricao: feVal('feCxDesc').trim(), observacao: feVal('feCxObs').trim(),
  };
  if (!p.data || !(+p.valor > 0)) { toast('Informe a data e o valor.', 'error'); return; }
  const r = await post('fe_caixa_salvar', p);
  if (r.ok) { feFechar('modalFeCaixa'); toast('Lançamento salvo!', 'success'); feLoadCaixa(); }
  else toast(r.error || 'Erro ao salvar.', 'error');
}

async function feExcluirCaixa(id) {
  if (!confirm('Excluir este lançamento de caixa?')) return;
  const r = await post('fe_caixa_excluir', { id });
  if (r.ok) { toast('Lançamento excluído.', 'success'); feLoadCaixa(); } else toast(r.error || 'Erro.', 'error');
}

// ── Resumo do mês ────────────────────────────────────────────────────────
function feLinhas(obj, cor) {
  const itens = Object.entries(obj || {});
  if (!itens.length) return '<tr><td colspan="2" style="padding:.35rem .5rem;color:var(--txt3);font-size:.78rem">Nada lançado</td></tr>';
  return itens.map(([k, v]) => `<tr><td style="padding:.35rem .5rem;font-size:.8rem">${escHtml(k)}</td>
    <td style="padding:.35rem .5rem;text-align:right;color:${cor}">${finFmt(v)}</td></tr>`).join('');
}

async function feLoadResumo() {
  const el = document.getElementById('feResumo');
  if (!await feCarregarMeta()) return;
  const d = await api('fe_resumo&periodo=' + (feVal('feResumoPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  const R = d.resultado;
  feSet('feAliquota', d.aliquota);
  const corRes = R.resultado >= 0 ? 'var(--green)' : 'var(--red)';
  const bloco = (titulo, corpo) => `<div class="panel" style="padding:.8rem 1rem"><div style="font-weight:700;font-size:.85rem;margin-bottom:.5rem">${titulo}</div>${corpo}</div>`;
  const tabela = linhas => `<table style="width:100%;border-collapse:collapse">${linhas}</table>`;
  el.innerHTML = `
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.7rem;margin-bottom:.9rem">
      ${feKpi('Receita bruta', R.receita_bruta, 'green')}
      ${feKpi(R.imposto_estimado ? `Imposto (estimado ${d.aliquota}%)` : 'Imposto lançado', R.imposto, 'amber')}
      ${feKpi('Custos', R.custos, 'red')}
      <div class="kpi-card ${R.resultado >= 0 ? 'green' : 'red'}"><div class="kpi-label">Resultado${R.margem !== null ? ' · ' + R.margem + '%' : ''}</div>
        <div class="kpi-val sm" style="color:${corRes}">${finFmt(R.resultado)}</div></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:.9rem">
      ${bloco('Receitas (competência)', tabela(feLinhas(d.receitas, 'var(--green)')))}
      ${bloco('Custos da empresa', tabela(feLinhas(d.custos_empresa, 'var(--red)')))}
      ${bloco('Custos dos condomínios', tabela(feLinhas(d.custos_cond, 'var(--red)')))}
      ${bloco('Pendências e caixa', tabela(`
        <tr><td style="padding:.35rem .5rem;font-size:.8rem">A receber do mês</td><td style="padding:.35rem .5rem;text-align:right">${finFmt(d.a_receber)}</td></tr>
        <tr><td style="padding:.35rem .5rem;font-size:.8rem">A pagar do mês</td><td style="padding:.35rem .5rem;text-align:right">${finFmt(d.a_pagar)}</td></tr>
        <tr><td style="padding:.35rem .5rem;font-size:.8rem">Entrou no caixa</td><td style="padding:.35rem .5rem;text-align:right;color:var(--green)">${finFmt(d.caixa.entradas)}</td></tr>
        <tr><td style="padding:.35rem .5rem;font-size:.8rem">Saiu do caixa</td><td style="padding:.35rem .5rem;text-align:right;color:var(--red)">${finFmt(d.caixa.saidas)}</td></tr>
        <tr><td style="padding:.35rem .5rem;font-size:.8rem;font-weight:700">Saldo no fim do mês</td><td style="padding:.35rem .5rem;text-align:right;font-weight:700">${finFmt(d.caixa.saldo_final)}</td></tr>`))}
    </div>
    <div style="font-size:.72rem;color:var(--txt3);margin-top:.7rem">Resultado pela competência (mês a que cada valor se refere). ${R.imposto_estimado
      ? 'Imposto estimado pela alíquota acima; ao lançar o DAS como custo na categoria "Impostos", o valor real passa a ser usado.'
      : 'Imposto = custos lançados na categoria "Impostos".'}</div>`;
}

async function feSalvarAliquota() {
  const r = await post('fe_aliquota_salvar', { aliquota: feVal('feAliquota') });
  if (r.ok) { toast('Alíquota salva.', 'success'); if (_feMeta) _feMeta.aliquota = r.aliquota; feLoadResumo(); }
  else toast(r.error || 'Erro ao salvar.', 'error');
}
