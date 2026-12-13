// ══════════════════════════════════════════════════════════════════════
// FINANCEIRO DA EMPRESA — outras receitas, recorrentes, caixa e resumo do mês
// (usa finFmt, escHtml, finCarregarCondominios, finPill, finBtn, finTabela… de admin-financeiro.js)
// ══════════════════════════════════════════════════════════════════════

let _feMeta = null;
let _feReceitas = {};
let _feRecorrentes = {};

function feHoje() { return new Date().toISOString().slice(0, 10); }
function feMes() { return new Date().toISOString().slice(0, 7); }
function feData(d) { return d ? new Date(d + 'T12:00').toLocaleDateString('pt-BR') : '—'; }
function feFechar(id) { document.getElementById(id).style.display = 'none'; }
function feAbrirModal(id) { document.getElementById(id).style.display = 'flex'; }
function feVal(id) { return document.getElementById(id).value; }
function feSet(id, v) { document.getElementById(id).value = v ?? ''; }
function feOpcoes(obj) { return Object.entries(obj).map(([k, v]) => `<option value="${k}">${escHtml(v)}</option>`).join(''); }
function feVazio(icone, texto, sub = '') { return finVazio(icone, texto, sub); }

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
  el.innerHTML = finCarregando();
  if (!await feCarregarMeta()) return;
  const d = await api('fe_receitas_listar&periodo=' + (feVal('feRecPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  _feReceitas = {};
  if (!d.receitas.length) { el.innerHTML = feVazio('💰', 'Nenhuma receita neste mês'); return; }
  let total = 0, recebido = 0;
  const rows = d.receitas.map(r => {
    _feReceitas[r.id] = r;
    if (r.status !== 'cancelado') total += +r.valor;
    if (r.status === 'recebido') recebido += +(r.valor_recebido ?? r.valor);
    const quem = [r.cliente ? escHtml(r.cliente) : '', r.condominio_nome ? escHtml(r.condominio_nome) : '', r.recorrente_id ? '🔁 recorrente' : ''].filter(Boolean).join(' · ');
    const det = r.status === 'recebido'
      ? [feData(r.recebido_em), r.forma_pagamento ? escHtml(r.forma_pagamento) : '', (r.valor_recebido != null && +r.valor_recebido !== +r.valor) ? finFmt(r.valor_recebido) : ''].filter(Boolean).join(' · ')
      : '';
    return `<tr>
      <td class="fin-dt">${feData(r.data)}</td>
      <td class="fin-wdesc"><span class="fin-b">${escHtml(r.descricao)}</span>${quem ? `<span class="fin-det">${quem}</span>` : ''}</td>
      <td><span class="fin-chip">${escHtml(_feMeta.categorias_receita[r.categoria] || r.categoria)}</span></td>
      <td class="fin-num fin-b">${finFmt(r.valor)}</td>
      <td class="fin-nw">${finPill(r.status, r.status === 'pendente' ? 'A receber' : null)}${det ? `<span class="fin-det">${det}</span>` : ''}</td>
      <td><div class="fin-acts">
        ${r.status === 'pendente' ? finBtn('Receber', `feAbrirReceita(${r.id}, true)`, 'ok') : ''}
        ${finBtn('Editar', `feAbrirReceita(${r.id})`)}
        ${finBtnExcluir(`feExcluirReceita(${r.id})`)}
      </div></td></tr>`;
  }).join('');
  el.innerHTML = finTabela(
    '<th>Data</th><th>Descrição</th><th>Categoria</th><th class="fin-r">Valor</th><th>Situação</th><th class="fin-r">Ações</th>',
    rows,
    `<tr><td colspan="3">Total do mês</td><td class="fin-num">${finFmt(total)}</td>
      <td colspan="2"><span class="fin-pos">recebido ${finFmt(recebido)}</span>${total - recebido > 0.004 ? ` · <span style="color:var(--amber)">a receber ${finFmt(total - recebido)}</span>` : ''}</td></tr>`
  );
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
  el.innerHTML = finCarregando();
  if (!await feCarregarMeta()) return;
  await finCarregarCondominios();
  const d = await api('fe_recorrentes_listar');
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  _feRecorrentes = {};
  if (!d.recorrentes.length) { el.innerHTML = feVazio('🔁', 'Nenhum recorrente cadastrado', 'Cadastre pró-labore, contabilidade, servidor, síndico, hospedagem…'); return; }
  // Mês de referência: o atual; se nada estiver vigente ainda, o primeiro mês em que algo começa.
  const atual = feMes();
  const vale = (r, m) => +r.ativo && r.inicio <= m && (!r.fim || r.fim >= m);
  const futuros = d.recorrentes.filter(r => +r.ativo && r.inicio > atual).map(r => r.inicio).sort();
  const mes = d.recorrentes.some(r => vale(r, atual)) || !futuros.length ? atual : futuros[0];
  const soma = { receita: 0, custo: 0 };
  const linha = r => {
    _feRecorrentes[r.id] = r;
    if (vale(r, mes)) soma[r.tipo] += +r.valor;
    const parado = !+r.ativo || (r.fim && r.fim < atual);
    const cats = r.tipo === 'custo' ? _feMeta.categorias_custo : _feMeta.categorias_receita;
    const quem = r.tipo === 'custo' ? (r.fornecedor || r.condominio_nome || '') : (r.cliente || r.condominio_nome || '');
    const sub = [quem ? escHtml(quem) : '', r.rateio ? finRateioHtml(r.rateio) : ''].filter(Boolean).join(' · ');
    const fds = +(r.antecipa_fds ?? 1);
    const vig = r.fim ? 'até ' + finFmtComp(r.fim) : (r.inicio > atual ? 'sem data de fim' : 'desde ' + finFmtComp(r.inicio));
    const situacao = !+r.ativo ? finPill('cancelado', 'Inativo') : (r.fim && r.fim < atual ? finPill('cancelado', 'Encerrado') : (r.inicio > atual ? finPill('agendado', 'A partir de ' + finFmtComp(r.inicio)) : finPill('pago', 'Vigente')));
    return `<tr class="${parado ? 'fin-inativo' : ''}">
      <td class="fin-wdesc"><span class="fin-b">${escHtml(r.descricao)}</span>${sub ? `<span class="fin-det">${sub}</span>` : ''}</td>
      <td><span class="fin-chip">${escHtml(cats[r.categoria] || r.categoria)}</span></td>
      <td class="fin-num fin-b">${finFmt(r.valor)}</td>
      <td class="fin-nw" title="${fds ? 'Se cair no fim de semana, antecipa para sexta' : ''}">dia ${r.dia}${fds ? '<span class="fin-mute">*</span>' : ''}</td>
      <td class="fin-nw">${situacao}<span class="fin-det">${vig}</span></td>
      <td><div class="fin-acts">${finBtn('Editar', `feAbrirRecorrente(${r.id})`)}${finBtnExcluir(`feExcluirRecorrente(${r.id})`)}</div></td></tr>`;
  };
  const grupo = (t, lista) => lista.length ? `<tr class="fin-grupo"><td colspan="6">${t}</td></tr>` + lista.map(linha).join('') : '';
  const ord = (a, b) => (+b.ativo - +a.ativo) || a.descricao.localeCompare(b.descricao, 'pt-BR');
  const receitas = d.recorrentes.filter(r => r.tipo === 'receita').sort(ord);
  const custos = d.recorrentes.filter(r => r.tipo === 'custo').sort(ord);
  const corpo = grupo('Receitas recorrentes', receitas) + grupo('Custos recorrentes', custos);
  const saldo = soma.receita - soma.custo;
  el.innerHTML = finTabela(
    '<th>Descrição</th><th>Categoria</th><th class="fin-r">Valor/mês</th><th>Vence</th><th>Vigência</th><th class="fin-r">Ações</th>',
    corpo,
    `<tr><td colspan="6">${mes === atual ? 'Vigentes em' : 'A partir de'} ${finFmtComp(mes)} (sem as mensalidades dos condomínios): receitas <span class="fin-pos">${finFmt(soma.receita)}</span> · custos <span class="fin-neg">${finFmt(soma.custo)}</span> · saldo <span class="${saldo >= 0 ? 'fin-pos' : 'fin-neg'}">${finFmt(saldo)}</span></td></tr>`
  );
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

function feKpi(rotulo, valor, cor, sub = '') {
  return `<div class="kpi-card ${cor}"><div class="kpi-label">${rotulo}</div><div class="kpi-val ${cor} sm">${finFmt(valor)}</div>${sub ? `<div class="kpi-sub">${sub}</div>` : ''}</div>`;
}

async function feLoadCaixa() {
  const el = document.getElementById('feTabelaCaixa');
  el.innerHTML = finCarregando();
  if (!await feCarregarMeta()) return;
  const d = await api('fe_caixa_listar&periodo=' + (feVal('feCaixaPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  document.getElementById('feCaixaKpis').innerHTML = feKpi('Saldo anterior', d.saldo_anterior, 'blue') + feKpi('Entradas', d.entradas, 'green')
    + feKpi('Saídas', d.saidas, 'red') + feKpi('Saldo final', d.saldo_final, d.saldo_final >= 0 ? 'green' : 'red');
  const aviso = d.tem_saldo_inicial ? '' : `<div class="fin-alert" style="margin:.8rem .8rem 0">
    Ainda não há <b>saldo inicial</b>. Lance o saldo da conta da empresa em "Lançamento de caixa" → Saldo inicial: o caixa passa a contar a partir dele e o saldo bate com o banco.</div>`;
  if (!d.movimentos.length) { el.innerHTML = aviso + feVazio('🏦', 'Nenhuma entrada ou saída neste mês'); return; }
  const rows = d.movimentos.map(m => `<tr>
      <td class="fin-dt">${feData(m.data)}</td>
      <td class="fin-wdesc"><span class="fin-b">${escHtml(m.descricao)}</span><span class="fin-det">${FE_ORIGEM[m.origem] || escHtml(m.origem)}</span></td>
      <td class="fin-num fin-pos">${m.tipo === 'entrada' ? finFmt(m.valor) : ''}</td>
      <td class="fin-num fin-neg">${m.tipo === 'saida' ? finFmt(m.valor) : ''}</td>
      <td class="fin-num fin-b ${m.saldo >= 0 ? '' : 'fin-neg'}">${finFmt(m.saldo)}</td>
      <td><div class="fin-acts">${m.origem === 'caixa' ? finBtn('Editar', `feAbrirCaixa(${m.id})`) + finBtnExcluir(`feExcluirCaixa(${m.id})`) : ''}</div></td>
    </tr>`).join('');
  el.innerHTML = aviso + finTabela(
    '<th>Data</th><th>Descrição</th><th class="fin-r">Entrada</th><th class="fin-r">Saída</th><th class="fin-r">Saldo</th><th class="fin-r">Ações</th>',
    rows,
    `<tr><td colspan="2">Movimento do mês (${d.movimentos.length})</td><td class="fin-num fin-pos">${finFmt(d.entradas)}</td><td class="fin-num fin-neg">${finFmt(d.saidas)}</td><td class="fin-num">${finFmt(d.saldo_final)}</td><td></td></tr>`
  );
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
function feLinhas(obj, cls) {
  const itens = Object.entries(obj || {});
  if (!itens.length) return '<div><span class="fin-mute">Nada lançado</span><span></span></div>';
  const total = itens.reduce((t, [, v]) => t + +v, 0);
  return itens.map(([k, v]) => `<div><span>${escHtml(k)}</span><span class="${cls}">${finFmt(v)}</span></div>`).join('')
    + (itens.length > 1 ? `<div class="tot"><span>Total</span><span class="${cls}">${finFmt(total)}</span></div>` : '');
}

async function feLoadResumo() {
  const el = document.getElementById('feResumo');
  el.innerHTML = finCarregando();
  if (!await feCarregarMeta()) return;
  const d = await api('fe_resumo&periodo=' + (feVal('feResumoPeriodo') || feMes()));
  if (!d || d.error) { el.innerHTML = feVazio('⚠️', escHtml(d?.error || 'Erro ao carregar')); return; }
  const R = d.resultado;
  feSet('feAliquota', d.aliquota);
  const bloco = (titulo, corpo) => `<div class="fin-bloco"><h4>${titulo}</h4><div class="fin-lista">${corpo}</div></div>`;
  el.innerHTML = `
    <div class="fin-kpis">
      ${feKpi('Receita bruta', R.receita_bruta, 'green', 'Mês de uso / competência')}
      ${feKpi(R.imposto_estimado ? `Imposto (estimado ${d.aliquota}%)` : 'Imposto lançado', R.imposto, 'amber', R.imposto_estimado ? 'Pela alíquota do Simples' : 'Custos em "Impostos"')}
      ${feKpi('Custos', R.custos, 'red', 'Empresa + condomínios')}
      <div class="kpi-card ${R.resultado >= 0 ? 'green' : 'red'}"><div class="kpi-label">Resultado</div>
        <div class="kpi-val sm" style="color:${R.resultado >= 0 ? 'var(--green)' : 'var(--red)'}">${finFmt(R.resultado)}</div>
        <div class="kpi-sub">${R.margem !== null ? 'Margem ' + R.margem + '%' : '&nbsp;'}</div></div>
    </div>
    <div class="fin-blocos">
      ${bloco('Receitas do mês', feLinhas(d.receitas, 'fin-pos'))}
      ${bloco('Custos da empresa', feLinhas(d.custos_empresa, 'fin-neg'))}
      ${bloco('Custos dos condomínios', feLinhas(d.custos_cond, 'fin-neg'))}
      ${bloco('Pendências e caixa', `
        <div><span>A receber do mês</span><span>${finFmt(d.a_receber)}</span></div>
        <div><span>A pagar do mês</span><span>${finFmt(d.a_pagar)}</span></div>
        <div><span>Entrou no caixa</span><span class="fin-pos">${finFmt(d.caixa.entradas)}</span></div>
        <div><span>Saiu do caixa</span><span class="fin-neg">${finFmt(d.caixa.saidas)}</span></div>
        <div class="tot"><span>Saldo no fim do mês</span><span>${finFmt(d.caixa.saldo_final)}</span></div>`)}
    </div>
    <p class="fin-hint" style="margin-top:.9rem">Resultado pela competência (mês a que cada valor se refere). ${R.imposto_estimado
      ? 'O imposto é estimado pela alíquota acima; quando o DAS for lançado como custo na categoria "Impostos", o valor real passa a ser usado.'
      : 'Imposto = custos lançados na categoria "Impostos".'}</p>`;
}

async function feSalvarAliquota() {
  const r = await post('fe_aliquota_salvar', { aliquota: feVal('feAliquota') });
  if (r.ok) { toast('Alíquota salva.', 'success'); if (_feMeta) _feMeta.aliquota = r.aliquota; feLoadResumo(); }
  else toast(r.error || 'Erro ao salvar.', 'error');
}
