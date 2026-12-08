/* AquaIOT — Painel admin: pedidos do orçamento rápido do site (aba Orçamentos → Pedidos do site). */
(function () {
  'use strict';

  var SERV = { agua: 'Água', gas: 'Gás', reservatorio: 'Reservatório', bombas: 'Bombas' };
  var SERV_LONGO = { agua: 'Individualização de água', gas: 'Medição individual de gás', reservatorio: 'Monitoramento de reservatório', bombas: 'Monitoramento de bombas' };
  var PERFIL = { sindico: 'Síndico(a)', administradora: 'Administradora', construtora: 'Construtora / incorporadora', morador: 'Morador(a)', outro: 'Outro' };
  var HIDRO = { nao: 'Não, só o da rua', parcial: 'Alguns apartamentos', sim: 'Sim, todos', naosei: 'Não sei' };
  var ENTR = { '1': '1', '2': '2', '3': '3 ou mais', naosei: 'Não sei' };
  var PRAZO = { agora: 'O quanto antes', '3meses': 'Nos próximos 3 meses', pesquisa: 'Só pesquisando' };
  var STATUS = {};
  var pedidos = [];
  var buscaTimer = null;
  var iniciado = false;

  function e(s) { return typeof esc === 'function' ? esc(s) : String(s == null ? '' : s); }
  function reais(v) { return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function dataHora(s) {
    if (!s) return '';
    var d = new Date(s.replace(' ', 'T'));
    return isNaN(d) ? s : d.toLocaleDateString('pt-BR') + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  }
  function foneVisivel(f) {
    var d = String(f || '').replace(/\D/g, '');
    if (d.length > 11 && d.indexOf('55') === 0) d = d.slice(2);
    if (d.length === 11) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
    if (d.length === 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
    return f || '';
  }
  function waUrl(p) {
    var d = String(p.whatsapp || '').replace(/\D/g, '');
    if (d.length <= 11) d = '55' + d;
    var primeiro = String(p.nome || '').split(' ')[0];
    var msg = 'Olá, ' + primeiro + '! Aqui é da AquaIOT. Recebemos o seu pedido de orçamento (' + p.protocolo + ')' +
      (p.condominio ? ' do ' + p.condominio : '') + '.';
    return 'https://wa.me/' + d + '?text=' + encodeURIComponent(msg);
  }
  function estimativaTxt(p) {
    if (p.estimativa != null) return (p.minimo ? 'a partir de ' : '') + reais(p.estimativa) + '/mês';
    return p.servicos.indexOf('agua') >= 0 ? 'sob consulta' : '—';
  }

  function badge(n) {
    var sb = document.getElementById('sbBadgeOrcamento');
    var sub = document.getElementById('spBadgeSub');
    [sb, sub].forEach(function (el) {
      if (!el) return;
      el.textContent = n > 0 ? String(n) : '';
      el.style.display = n > 0 ? '' : 'none';
    });
  }

  async function resumoInicial() {
    var d = await api('sp_resumo');
    if (d && !d.error) badge(d.novos || 0);
  }

  window.spCarregar = async function () {
    if (!iniciado) {
      iniciado = true;
      var mes = document.getElementById('spFiltroMes');
      if (mes && !mes.value) mes.value = new Date().toISOString().slice(0, 7);
    }
    var q = new URLSearchParams({
      mes: document.getElementById('spFiltroMes').value || '',
      status: document.getElementById('spFiltroStatus').value || '',
      servico: document.getElementById('spFiltroServico').value || '',
      q: document.getElementById('spBusca').value || ''
    });
    var d = await api('sp_listar&' + q.toString());
    var tab = document.getElementById('spTabela');
    if (!d || d.error) { tab.innerHTML = '<div class="empty">' + e((d && d.error) || 'Erro ao carregar') + '</div>'; return; }
    STATUS = d.status || {};
    pedidos = d.pedidos || [];
    preencherStatus();
    resumo(d.resumo || {});
    tabela();
    resumoInicial(); // badge = novos de todos os meses
  };

  window.spBuscaDebounce = function () {
    clearTimeout(buscaTimer);
    buscaTimer = setTimeout(window.spCarregar, 350);
  };

  function preencherStatus() {
    var sel = document.getElementById('spFiltroStatus');
    if (sel.options.length > 1) return;
    Object.keys(STATUS).forEach(function (k) {
      var o = document.createElement('option'); o.value = k; o.textContent = STATUS[k]; sel.appendChild(o);
    });
  }

  function resumo(r) {
    var ps = r.por_status || {}, atual = document.getElementById('spFiltroStatus').value;
    var andamento = (ps.contato || 0) + (ps.visita || 0) + (ps.proposta || 0);
    var cards = [
      ['', r.total || 0, 'Pedidos no período'],
      ['novo', ps.novo || 0, 'Novos'],
      ['_and', andamento, 'Em andamento'],
      ['fechado', ps.fechado || 0, 'Fechados'],
      ['perdido', ps.perdido || 0, 'Perdidos']
    ];
    var taxa = r.total ? Math.round(100 * (ps.fechado || 0) / r.total) : 0;
    document.getElementById('spResumo').innerHTML = cards.map(function (c) {
      var on = c[0] !== '_and' && c[0] === atual;
      return '<div class="sp-card' + (on ? ' on' : '') + '" onclick="spFiltrarStatus(\'' + c[0] + '\')"><div class="n">' + c[1] + '</div><div class="l">' + e(c[2]) + '</div></div>';
    }).join('') +
      '<div class="sp-card" style="cursor:default"><div class="n">' + taxa + '%</div><div class="l">Conversão' +
      (r.mensalidade_fechada ? ' · ' + e(reais(r.mensalidade_fechada)) + '/mês' : '') + '</div></div>';
  }

  window.spFiltrarStatus = function (s) {
    if (s === '_and') return;
    document.getElementById('spFiltroStatus').value = s;
    window.spCarregar();
  };

  function tabela() {
    var tab = document.getElementById('spTabela');
    if (!pedidos.length) {
      tab.innerHTML = '<div class="empty" style="padding:2rem;text-align:center;color:var(--txt2)">Nenhum pedido com estes filtros.<br><small>Os pedidos chegam pela página <a href="/orcamento/" target="_blank" rel="noopener" style="color:var(--cyan)">aquaiot.com.br/orcamento</a>.</small></div>';
      return;
    }
    var linhas = pedidos.map(function (p) {
      var serv = p.servicos.map(function (s) { return '<span class="sp-tag">' + e(SERV[s] || s) + '</span>'; }).join('');
      return '<tr class="sp-linha" onclick="spAbrir(' + p.id + ')">' +
        '<td>' + e(dataHora(p.recebido_em)) + '<small>' + e(p.protocolo) + '</small></td>' +
        '<td><b>' + e(p.nome) + '</b><small>' + e(PERFIL[p.perfil] || '') + ' · ' + e(foneVisivel(p.whatsapp)) + '</small></td>' +
        '<td>' + e(p.condominio || '—') + '<small>' + e(p.cidade || '') + '</small></td>' +
        '<td style="text-align:center">' + p.aptos + '<small>' + p.blocos + ' bloco(s)</small></td>' +
        '<td>' + serv + '</td>' +
        '<td style="white-space:nowrap">' + e(estimativaTxt(p)) + (p.medidores ? '<small>' + p.medidores + ' medidores</small>' : '') + '</td>' +
        '<td><span class="sp-st ' + e(p.status) + '">' + e(STATUS[p.status] || p.status) + '</span>' + (p.observacao ? '<small title="' + e(p.observacao) + '">📝 ' + e(p.observacao.slice(0, 40)) + (p.observacao.length > 40 ? '…' : '') + '</small>' : '') + '</td>' +
        '<td style="text-align:right" onclick="event.stopPropagation()"><a class="btn btn-outline sp-wa" style="padding:.3rem .6rem;font-size:.72rem;text-decoration:none" href="' + e(waUrl(p)) + '" target="_blank" rel="noopener" title="Abrir conversa no WhatsApp">WhatsApp</a></td>' +
        '</tr>';
    }).join('');
    tab.innerHTML = '<div style="overflow-x:auto"><table class="sp-tbl"><thead><tr>' +
      '<th>Recebido</th><th>Contato</th><th>Condomínio</th><th style="text-align:center">Aptos</th><th>Serviços</th><th>Mensalidade est.</th><th>Status</th><th></th>' +
      '</tr></thead><tbody>' + linhas + '</tbody></table></div>';
  }

  window.spAbrir = function (id) {
    var p = pedidos.find(function (x) { return x.id === id; });
    if (!p) return;
    document.getElementById('spModalTitulo').textContent = (p.condominio || p.nome) + ' · ' + p.protocolo;
    var det = [
      ['Recebido', dataHora(p.recebido_em)],
      ['Nome', p.nome + (p.perfil ? ' · ' + (PERFIL[p.perfil] || p.perfil) : '')],
      ['WhatsApp', foneVisivel(p.whatsapp)],
      ['E-mail', p.email || '—'],
      ['Condomínio', [p.condominio, p.cidade].filter(Boolean).join(' – ') || '—'],
      ['Tamanho', p.aptos + ' apartamento(s) em ' + p.blocos + ' bloco(s)/torre(s)'],
      ['Serviços', p.servicos.map(function (s) { return SERV_LONGO[s] || s; }).join(', ')]
    ];
    if (p.servicos.indexOf('agua') >= 0) {
      det.push(['Hidrômetro individual', HIDRO[p.hidrometro] || '—']);
      det.push(['Entradas por apto', ENTR[p.entradas] || '—']);
    }
    if (p.servicos.indexOf('reservatorio') >= 0) det.push(['Reservatórios', String(p.reservatorios)]);
    if (p.servicos.indexOf('bombas') >= 0) det.push(['Bombas', String(p.bombas)]);
    det.push(['Prazo', PRAZO[p.prazo] || '—']);
    det.push(['Mensalidade est.', estimativaTxt(p) + (p.medidores ? ' (' + p.medidores + ' medidores)' : '')]);
    if (p.origem) det.push(['Veio da página', p.origem]);
    if (p.atualizado_em) det.push(['Última atualização', dataHora(p.atualizado_em) + (p.atualizado_por ? ' por ' + p.atualizado_por : '')]);

    var opts = Object.keys(STATUS).map(function (k) {
      return '<option value="' + k + '"' + (k === p.status ? ' selected' : '') + '>' + e(STATUS[k]) + '</option>';
    }).join('');
    document.getElementById('spModalCorpo').innerHTML =
      '<div class="sp-acoes">' +
        '<a class="btn btn-primary sp-wa" style="text-decoration:none" href="' + e(waUrl(p)) + '" target="_blank" rel="noopener">Abrir no WhatsApp</a>' +
        (p.email ? '<a class="btn btn-outline" style="text-decoration:none" href="mailto:' + e(p.email) + '?subject=' + encodeURIComponent('Orçamento AquaIOT ' + p.protocolo) + '">E-mail</a>' : '') +
        '<button class="btn btn-outline" onclick="spCriarOrcamento(' + p.id + ')">+ Criar orçamento</button>' +
      '</div>' +
      '<dl class="sp-det">' + det.map(function (d) { return '<dt>' + e(d[0]) + '</dt><dd>' + e(d[1]) + '</dd>'; }).join('') + '</dl>' +
      '<div class="form-group"><label style="font-size:.75rem;color:var(--txt2);font-weight:700">Status</label>' +
        '<select id="spStatusSel" class="orc-field-select" style="width:100%">' + opts + '</select></div>' +
      '<div class="form-group form-group--mt"><label style="font-size:.75rem;color:var(--txt2);font-weight:700">Observações</label>' +
        '<textarea id="spObs" rows="4" style="width:100%;font-family:inherit;font-size:.85rem;padding:.5rem .7rem" placeholder="Ex.: visita marcada para 12/12 às 14h com o síndico">' + e(p.observacao || '') + '</textarea></div>' +
      '<div style="display:flex;gap:.6rem;margin-top:1rem;justify-content:flex-end;align-items:center">' +
        '<button class="btn btn-danger" id="spExcluirBtn" style="margin-right:auto" onclick="spExcluir(' + p.id + ')">🗑 Excluir</button>' +
        '<button class="btn btn-outline" onclick="closeModal(\'modalSitePedido\')">Fechar</button>' +
        '<button class="btn btn-primary" id="spSalvarBtn" onclick="spSalvar(' + p.id + ')">Salvar</button>' +
      '</div>';
    openModal('modalSitePedido');
  };

  window.spSalvar = async function (id) {
    var btn = document.getElementById('spSalvarBtn');
    btn.disabled = true;
    var r = await post('sp_salvar', { id: id, status: document.getElementById('spStatusSel').value, observacao: document.getElementById('spObs').value });
    btn.disabled = false;
    if (!r || r.error) { toast((r && r.error) || 'Erro ao salvar', 'err'); return; }
    toast('Pedido atualizado', 'ok');
    closeModal('modalSitePedido');
    window.spCarregar();
  };

  window.spExcluir = async function (id) {
    var p = pedidos.find(function (x) { return x.id === id; });
    if (!p || !confirm('Excluir o pedido ' + p.protocolo + ' (' + p.nome + ')?\n\nUse para testes ou pedidos inválidos. Ele some da lista.')) return;
    var btn = document.getElementById('spExcluirBtn');
    btn.disabled = true;
    var r = await post('sp_excluir', { id: id });
    btn.disabled = false;
    if (!r || r.error) { toast((r && r.error) || 'Erro ao excluir', 'err'); return; }
    toast('Pedido excluído', 'ok');
    closeModal('modalSitePedido');
    window.spCarregar();
    resumoInicial();
  };

  /** Abre o "Novo Orçamento" já com os dados do pedido. */
  window.spCriarOrcamento = function (id) {
    var p = pedidos.find(function (x) { return x.id === id; });
    if (!p || typeof orcNovoOrcamento !== 'function') return;
    closeModal('modalSitePedido');
    orcNovoOrcamento();
    var set = function (elId, v) { var el = document.getElementById(elId); if (el) el.value = v; };
    set('orcClienteNome', p.condominio || p.nome);
    set('orcClienteContato', p.nome + (p.email ? ' · ' + p.email : ''));
    set('orcClienteTelefone', foneVisivel(p.whatsapp));
    set('orcClienteEndereco', p.cidade || '');
    if (p.estimativa != null) set('orcMensalidadeProposta', Number(p.estimativa).toFixed(2));
    var linhas = ['Pedido do site ' + p.protocolo + ' (' + dataHora(p.recebido_em) + ')',
      'Serviços: ' + p.servicos.map(function (s) { return SERV_LONGO[s] || s; }).join(', '),
      'Tamanho: ' + p.aptos + ' aptos em ' + p.blocos + ' bloco(s)'];
    if (p.servicos.indexOf('agua') >= 0) linhas.push('Hidrômetro individual: ' + (HIDRO[p.hidrometro] || '—') + ' · entradas/apto: ' + (ENTR[p.entradas] || '—'));
    if (p.servicos.indexOf('reservatorio') >= 0) linhas.push('Reservatórios: ' + p.reservatorios);
    if (p.servicos.indexOf('bombas') >= 0) linhas.push('Bombas: ' + p.bombas);
    linhas.push('Prazo: ' + (PRAZO[p.prazo] || '—'));
    set('orcObsInterna', linhas.join('\n'));
  };

  // Abrir a aba Orçamentos: se houver pedidos novos, mostra os pedidos primeiro.
  var origSwitch = window.switchTab;
  window.switchTab = function (n) {
    origSwitch(n);
    if (n === 'orcamento') {
      var b = document.getElementById('spBadgeSub');
      if (b && b.style.display !== 'none' && typeof switchOrcSub === 'function') switchOrcSub('pedidos');
    }
  };

  var m = document.getElementById('modalSitePedido');
  if (m) m.addEventListener('click', function (ev) { if (ev.target === this) closeModal('modalSitePedido'); });

  resumoInicial();
})();
