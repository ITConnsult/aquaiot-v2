/**
 * Piloto AdminLTE 4 — aba Financeiro (cobranças) migrada para componentes nativos.
 * Depende dos helpers globais de admin_lte.php: api, post, toast, esc.
 * Não altera produção — vive apenas no clone de homolog.
 */
(function () {
  'use strict';

  let _carregado = false;
  let _cobrancas = [];
  let _filtro = 'todos';
  let _comp = '';
  let _modal = null;

  const BRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  const money = (v) => BRL.format(Number(v || 0));

  function mesAtual() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  }

  function fmtData(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d)) return esc(String(s));
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
  }

  function compLabel(c) {
    if (!/^\d{4}-\d{2}$/.test(c)) return c;
    const [a, m] = c.split('-');
    const meses = ['', 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    return `${meses[parseInt(m, 10)]}/${a}`;
  }

  const STATUS = {
    pago: { txt: 'Pago', cls: 'text-bg-success' },
    pendente: { txt: 'Pendente', cls: 'text-bg-warning' },
    atrasado: { txt: 'Atrasado', cls: 'text-bg-danger' },
    cancelado: { txt: 'Cancelado', cls: 'text-bg-secondary' },
  };

  function setText(id, v) { const el = document.getElementById(id); if (el) el.textContent = v; }

  function visiveis() {
    if (_filtro === 'todos') return _cobrancas;
    return _cobrancas.filter((c) => c.status === _filtro);
  }

  function badgeStatus(s) {
    const m = STATUS[s] || { txt: esc(s || '—'), cls: 'text-bg-secondary' };
    return `<span class="badge ${m.cls}">${m.txt}</span>`;
  }

  function acoes(c) {
    const btns = [];
    if (c.status === 'pendente' || c.status === 'atrasado') {
      btns.push(`<button class="btn btn-sm btn-success" title="Registrar pagamento" onclick="LteFin.pagar(${c.id})"><i class="bi bi-cash"></i></button>`);
      btns.push(`<button class="btn btn-sm btn-outline-secondary" title="Cancelar" onclick="LteFin.cancelar(${c.id})"><i class="bi bi-x-circle"></i></button>`);
    } else if (c.status === 'pago' || c.status === 'cancelado') {
      btns.push(`<button class="btn btn-sm btn-outline-warning" title="Reabrir" onclick="LteFin.reabrir(${c.id})"><i class="bi bi-arrow-counterclockwise"></i></button>`);
    }
    return btns.join(' ');
  }

  function render() {
    const tbody = document.getElementById('lteFinTbody');
    if (!tbody) return;
    const rows = visiveis();
    setText('lteFinCount', `${rows.length}`);
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhuma cobrança nesta competência</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((c) => {
      const pag = c.status === 'pago'
        ? `<span class="small" style="color:var(--txt2)">${money(c.valor_pago ?? c.valor)}<br><span style="color:var(--txt3)">${fmtData(c.pago_em)}${c.forma_pagamento ? ' · ' + esc(c.forma_pagamento) : ''}</span></span>`
        : '<span style="color:var(--txt3)">—</span>';
      return `
      <tr>
        <td><span class="fw-semibold" style="color:var(--txt)">${esc(c.condominio_nome || '—')}</span></td>
        <td class="text-end fw-semibold">${money(c.valor)}</td>
        <td>${fmtData(c.vencimento)}</td>
        <td>${badgeStatus(c.status)}</td>
        <td>${pag}</td>
        <td class="text-end text-nowrap">${acoes(c)}</td>
      </tr>`;
    }).join('');
  }

  async function carregarDashboard() {
    const d = await api('fin_dashboard');
    if (d.error) return;
    setText('lteFinRecebido', money(d.recebido));
    setText('lteFinReceber', money(d.a_receber));
    setText('lteFinAtrasado', money(d.atrasado));
    setText('lteFinReceita', money(d.receita_esperada));
  }

  async function carregarCobrancas() {
    const tbody = document.getElementById('lteFinTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>';
    _comp = document.getElementById('lteFinMes')?.value || mesAtual();
    const d = await post('fin_cobrancas_listar', { competencia: _comp });
    setText('lteFinComp', '· ' + compLabel(_comp));
    if (d.error) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`;
      return;
    }
    _cobrancas = d.cobrancas || [];
    render();
  }

  function recarregar() {
    carregarDashboard();
    carregarCobrancas();
  }

  function setFiltro(f, btn) {
    _filtro = f;
    document.querySelectorAll('#lteFinFiltros .nav-link').forEach((a) => a.classList.remove('active'));
    if (btn) btn.classList.add('active');
    render();
  }

  // ── Pagamento ────────────────────────────────────────────────────────
  function getModal() {
    if (!_modal) _modal = new bootstrap.Modal(document.getElementById('lteFinPagModal'));
    return _modal;
  }

  function pagar(id) {
    const c = _cobrancas.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    document.getElementById('lteFinPagId').value = id;
    document.getElementById('lteFinPagSub').textContent = `${c.condominio_nome} · ${compLabel(c.competencia)} · ${money(c.valor)}`;
    document.getElementById('lteFinPagData').value = new Date().toISOString().slice(0, 10);
    document.getElementById('lteFinPagValor').value = '';
    document.getElementById('lteFinPagValor').placeholder = money(c.valor);
    document.getElementById('lteFinPagForma').value = '';
    document.getElementById('lteFinPagObs').value = '';
    document.getElementById('lteFinPagErro').style.display = 'none';
    getModal().show();
  }

  async function salvarPagamento() {
    const id = parseInt(document.getElementById('lteFinPagId').value, 10) || 0;
    const erro = document.getElementById('lteFinPagErro');
    const pago_em = document.getElementById('lteFinPagData').value;
    if (!id || !pago_em) { erro.textContent = 'Informe a data do pagamento.'; erro.style.display = ''; return; }
    const body = {
      id,
      pago_em,
      valor_pago: document.getElementById('lteFinPagValor').value || '',
      forma_pagamento: document.getElementById('lteFinPagForma').value || '',
      observacao: document.getElementById('lteFinPagObs').value || '',
    };
    const d = await post('fin_registrar_pagamento', body);
    if (d.error) { erro.textContent = d.error; erro.style.display = ''; return; }
    getModal().hide();
    toast('Pagamento registrado', 'ok');
    recarregar();
  }

  async function cancelar(id) {
    const c = _cobrancas.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    const motivo = prompt(`Cancelar a cobrança de "${c.condominio_nome}" (${compLabel(c.competencia)})?\nMotivo (opcional):`);
    if (motivo === null) return;
    const d = await post('fin_cancelar', { id, observacao: motivo });
    if (d.error) return toast(d.error, 'err');
    toast('Cobrança cancelada', 'ok');
    recarregar();
  }

  async function reabrir(id) {
    const c = _cobrancas.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    if (!confirm(`Reabrir a cobrança de "${c.condominio_nome}" (${compLabel(c.competencia)})?`)) return;
    const d = await post('fin_reabrir', { id });
    if (d.error) return toast(d.error, 'err');
    toast('Cobrança reaberta', 'ok');
    recarregar();
  }

  async function gerarMes() {
    const comp = document.getElementById('lteFinMes')?.value || mesAtual();
    if (!confirm(`Gerar cobranças do mês ${compLabel(comp)} para todos os condomínios com mensalidade?`)) return;
    const d = await post('fin_gerar_mes', { competencia: comp });
    if (d.error) return toast(d.error, 'err');
    toast(`${d.criadas} criada(s), ${d.ignoradas} já existiam`, 'ok');
    recarregar();
  }

  async function atualizarAtrasos() {
    const d = await post('fin_atualizar_atraso', {});
    if (d.error) return toast(d.error, 'err');
    toast('Atrasos atualizados', 'ok');
    recarregar();
  }

  function init() {
    if (_carregado) { recarregar(); return; }
    _carregado = true;
    const mes = document.getElementById('lteFinMes');
    if (mes) {
      mes.value = mesAtual();
      mes.addEventListener('change', carregarCobrancas);
    }
    const btnSalvar = document.getElementById('lteFinPagSalvar');
    if (btnSalvar) btnSalvar.addEventListener('click', salvarPagamento);
    recarregar();
  }

  window.LteFin = { init, setFiltro, pagar, cancelar, reabrir, gerarMes, atualizarAtrasos };
})();
