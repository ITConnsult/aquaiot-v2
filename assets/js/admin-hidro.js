/**
 * AquaIOT — admin no estilo do Hidro: menu agrupado por tarefa (recolhível), barra superior
 * do Filament (recolher menu, busca, avisos e avatar com tema e sair) e ícones de linha.
 * Só é carregado com <html data-ui="hidro">. Move os botões existentes do menu (mantém
 * onclick, badges e permissões), então o restante do admin continua igual.
 */
(function () {
  'use strict';

  // Menu por tarefa (mesma ideia do Hidro: acompanhar, atender, vender, divulgar, administrar).
  var GRUPOS = [
    ['Monitoramento', ['visaogeral', 'sistemas', 'historico', 'rede', 'config']],
    ['Clientes', ['clientes', 'contratos', 'planos']],
    ['Atendimento', ['chamados', 'whatsapp', 'manutencao']],
    ['Comercial', ['orcamento', 'financeiro']],
    ['Marketing', ['instagram', 'blog']],
    ['Administração', ['admins', 'perfis', 'auditoria', 'seguranca', 'parceiros']],
  ];

  var SETA = '<svg class="h-chev" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 011.06.02L10 11.17l3.74-3.95a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>';

  function lerFechados() {
    try { return JSON.parse(localStorage.getItem('aq_menu_fechados') || '[]') || []; } catch (e) { return []; }
  }
  function salvarFechados(lista) {
    try { localStorage.setItem('aq_menu_fechados', JSON.stringify(lista)); } catch (e) { /* ok */ }
  }

  // Grupos do menu recolhíveis (como o Filament): clique no nome do grupo; o estado fica salvo.
  function reagruparMenu() {
    var nav = document.querySelector('.sidebar .sb-nav');
    if (!nav) return;
    var itens = {};
    nav.querySelectorAll('.sb-item[data-tab]').forEach(function (el) { itens[el.dataset.tab] = el; });
    var fechados = lerFechados();
    var frag = document.createDocumentFragment();
    var usados = {};
    var grupos = GRUPOS.slice();
    var resto = Object.keys(itens).filter(function (t) {
      return !GRUPOS.some(function (g) { return g[1].indexOf(t) >= 0; });
    });
    if (resto.length) grupos.push(['Outros', resto]); // abas novas ainda sem grupo
    grupos.forEach(function (g) {
      var presentes = g[1].filter(function (t) { return itens[t] && !usados[t]; });
      if (!presentes.length) return;
      var grupo = document.createElement('div');
      grupo.className = 'h-group' + (fechados.indexOf(g[0]) >= 0 ? ' h-fechado' : '');
      var cab = document.createElement('button');
      cab.type = 'button';
      cab.className = 'sb-section h-group-btn';
      cab.setAttribute('aria-expanded', fechados.indexOf(g[0]) >= 0 ? 'false' : 'true');
      cab.innerHTML = '<span>' + g[0] + '</span>' + SETA;
      cab.addEventListener('click', function () {
        var fechar = !grupo.classList.contains('h-fechado');
        grupo.classList.toggle('h-fechado', fechar);
        cab.setAttribute('aria-expanded', fechar ? 'false' : 'true');
        var lista = lerFechados().filter(function (x) { return x !== g[0]; });
        if (fechar) lista.push(g[0]);
        salvarFechados(lista);
      });
      var corpo = document.createElement('div');
      corpo.className = 'h-group-items';
      presentes.forEach(function (t) { corpo.appendChild(itens[t]); usados[t] = 1; });
      grupo.appendChild(cab);
      grupo.appendChild(corpo);
      frag.appendChild(grupo);
    });
    nav.innerHTML = '';
    nav.appendChild(frag);
  }

  // Tema: 'light', 'dark' ou 'system' (segue o sistema operacional).
  function preferenciaTema() {
    var t = null;
    try { t = localStorage.getItem('aq_tema'); } catch (e) { /* ok */ }
    return t === 'light' || t === 'dark' ? t : 'system';
  }

  function aplicarTema(pref) {
    var t = pref;
    if (pref === 'system') {
      t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      try { localStorage.removeItem('aq_tema'); } catch (e) { /* ok */ }
    } else {
      try { localStorage.setItem('aq_tema', pref); } catch (e) { /* ok */ }
    }
    document.documentElement.dataset.theme = t;
    document.querySelectorAll('.h-theme-opt').forEach(function (b) {
      b.classList.toggle('h-on', b.dataset.tema === pref);
    });
    // Gráficos (Chart.js) leem as cores na criação: avisa quem quiser redesenhar.
    try { window.dispatchEvent(new CustomEvent('aq-tema', { detail: t })); } catch (e) { /* ok */ }
  }

  var ICO = {
    menu: 'M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5',
    claro: 'M12 3v2.25m6.36.39l-1.59 1.59M21 12h-2.25m-.39 6.36l-1.59-1.59M12 18.75V21m-4.77-4.23l-1.59 1.59M5.25 12H3m4.23-4.77L5.64 5.64M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z',
    escuro: 'M21.75 15A9.72 9.72 0 0118 15.75 9.75 9.75 0 018.25 6c0-1.33.27-2.6.75-3.75A9.75 9.75 0 1021.75 15z',
    sistema: 'M9 17.25v1.01c0 .6-.24 1.17-.66 1.6L7.5 20.7h9l-.84-.84a2.25 2.25 0 01-.66-1.59v-1.02M21 5.25v10.5A2.25 2.25 0 0118.75 18H5.25A2.25 2.25 0 013 15.75V5.25A2.25 2.25 0 015.25 3h13.5A2.25 2.25 0 0121 5.25z',
    alerta2: 'M12 9v3.75m-9.3 3.38c-.87 1.5.22 3.37 1.95 3.37h14.7c1.73 0 2.82-1.87 1.95-3.37L13.95 3.38c-.87-1.5-3.03-1.5-3.9 0L2.7 16.13zM12 15.75h.01',
    celular2: 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3',
    perfil: 'M17.98 18.72A9.72 9.72 0 0012 16.5a9.72 9.72 0 00-5.98 2.22M15 9.75a3 3 0 11-6 0 3 3 0 016 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    sair: 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75',
  };
  function ico(nome, cls) {
    return '<svg class="' + (cls || 'h-tb-ico') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + ICO[nome] + '"/></svg>';
  }

  function iniciais(nome) {
    var p = String(nome || '').trim().split(/\s+/).filter(function (w) { return /^[A-Za-zÀ-ÿ]/.test(w); });
    if (!p.length || nome === '...') return 'A';
    return (p[0][0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
  }


  // ── Perfil (como a página de perfil do Hidro): nome/e-mail, WhatsApp de alertas e senha ──
  function esc(t) {
    return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function aviso(msg, tipo) {
    if (typeof toast === 'function') toast(msg, tipo); else alert(msg);
  }
  function campo(id, rotulo, tipo, valor, extra) {
    return '<label class="h-field"><span>' + rotulo + '</span><input id="' + id + '" type="' + tipo + '" value="' + esc(valor) + '"' + (extra || '') + '></label>';
  }

  // Página "Perfil" no formato da página de perfil do Hidro (Filament): nome, nova senha,
  // confirmação e senha atual (só aparece ao digitar uma nova senha). O e-mail só o administrador altera.
  async function abrirPerfil() {
    var content = document.querySelector('.main .content');
    if (!content) return;
    var d = await api('meu_perfil_get');
    if (d.error) return aviso(d.error, 'err');
    var pag = document.getElementById('tab-perfil');
    if (!pag) {
      pag = document.createElement('div');
      pag.id = 'tab-perfil';
      pag.className = 'tab-content';
      content.appendChild(pag);
    }
    pag.innerHTML =
      '<div class="page-header"><div><div class="page-title">Perfil</div></div></div>' +
      '<form class="h-perfil-form" novalidate autocomplete="off">' +
        '<div class="h-perfil-campos">' +
          campo('hpNome', 'Nome<sup>*</sup>', 'text', d.nome, ' maxlength="120" required autocomplete="name"') +
          campo('hpSenhaNova', 'Nova senha', 'password', '', ' autocomplete="new-password"') +
          campo('hpSenhaConf', 'Confirmar nova senha', 'password', '', ' autocomplete="new-password"') +
          '<div id="hpSenhaAtualWrap" hidden>' + campo('hpSenhaAtual', 'Senha atual<sup>*</sup>', 'password', '', ' autocomplete="current-password"') + '</div>' +
        '</div>' +
        '<div class="h-perfil-acoes">' +
          '<button type="submit" class="btn btn-primary" id="hpSalvar">Salvar alterações</button>' +
          '<button type="button" class="btn btn-outline" id="hpCancelar">Cancelar</button>' +
        '</div>' +
      '</form>' +
      '<section class="h-mfa" id="hMfa"></section>';
    document.querySelectorAll('.sb-item[data-tab]').forEach(function (t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-content').forEach(function (c) { c.classList.remove('active'); });
    pag.classList.add('active');
    window.scrollTo(0, 0);

    var nova = pag.querySelector('#hpSenhaNova');
    var conf = pag.querySelector('#hpSenhaConf');
    var atual = pag.querySelector('#hpSenhaAtual');
    nova.addEventListener('input', function () { pag.querySelector('#hpSenhaAtualWrap').hidden = nova.value === ''; });
    pag.querySelector('#hpCancelar').addEventListener('click', function () {
      if (typeof switchTab === 'function') switchTab('visaogeral');
    });
    pag.querySelector('form').addEventListener('submit', async function (e) {
      e.preventDefault();
      var b = pag.querySelector('#hpSalvar');
      var nome = pag.querySelector('#hpNome').value.trim();
      if (!nome) return aviso('Informe o nome', 'err');
      if (nova.value !== '') {
        if (nova.value.length < 8) return aviso('A nova senha deve ter no mínimo 8 caracteres', 'err');
        if (nova.value !== conf.value) return aviso('A confirmação não confere com a nova senha', 'err');
        if (!atual.value) return aviso('Informe a senha atual', 'err');
      }
      b.disabled = true;
      try {
        if (nova.value !== '') {
          var rs = await post('cliente_trocar_senha', { senha_atual: atual.value, senha_nova: nova.value });
          if (rs.error) return aviso(rs.error, 'err');
        }
        var r = await post('meu_perfil_salvar', { nome: nome });
        if (r.error) return aviso(r.error, 'err');
        var n = document.getElementById('sbNome');
        if (n) n.textContent = r.nome; // atualiza o avatar
        nova.value = ''; conf.value = ''; atual.value = '';
        pag.querySelector('#hpSenhaAtualWrap').hidden = true;
        aviso('Salvo', 'ok');
      } finally {
        b.disabled = false;
      }
    });
    pag.querySelector('#hpNome').focus();
    carregarMfa();
  }

  // ── 2FA obrigatório (ADMIN_2FA_OBRIGATORIO): como o Hidro, só o Perfil até ativar ──
  var exigindo2fa = false;
  window.aqExigir2fa = function () {
    exigindo2fa = true;
    document.documentElement.classList.add('h-2fa-pendente');
    // Qualquer outra tela volta para o Perfil com o aviso.
    var original = window.switchTab;
    window.switchTab = function () {
      aviso('Ative a verificação em duas etapas no seu Perfil para usar o painel.', 'err');
      abrirPerfil();
    };
    window.switchTab.original = original;
    abrirPerfil();
  };

  // ── Verificação em duas etapas (seção do perfil, como a do Filament) ─────
  async function carregarMfa() {
    var box = document.getElementById('hMfa');
    if (!box) return;
    var st = await api('2fa_status');
    if (st.error) { box.innerHTML = ''; return; }
    if (st.conta_aquaiot) {
      // Conta AquaIoT: senha, 2FA e passkey ficam no Perfil do Hidro.
      box.innerHTML = (exigindo2fa ?
        '<div class="h-alerta" role="alert">' + ico('alerta2', 'h-tb-ico') +
          '<div><strong>Ative a verificação em duas etapas</strong><span>Seu perfil de administrador exige o 2FA. Ative no Perfil da sua Conta AquaIoT e entre de novo.</span></div></div>' : '') +
        '<h2 class="h-mfa-tit">Senha e verificação em duas etapas</h2>' +
        '<p class="h-mfa-sub">Sua conta é uma Conta AquaIoT: a senha, o 2FA e a passkey valem para o portal e para o Hidro, e são alterados num lugar só.</p>' +
        '<div class="h-mfa-card">' +
          '<div class="h-mfa-ico">' + ico('celular2', 'h-tb-ico') + '</div>' +
          '<div class="h-mfa-txt"><div class="h-mfa-nome">Conta AquaIoT</div>' +
            '<div class="h-mfa-desc">Abra o Perfil para trocar a senha, ativar o 2FA ou cadastrar uma passkey.</div></div>' +
          '<div class="h-mfa-acoes"><a class="btn btn-primary" href="' + esc(st.url) + '" target="_blank" rel="noopener">Abrir Perfil</a></div>' +
        '</div>';
      return;
    }
    box.innerHTML = (exigindo2fa ?
      '<div class="h-alerta" role="alert">' + ico('alerta2', 'h-tb-ico') +
        '<div><strong>Ative a verificação em duas etapas</strong><span>Seu perfil de administrador exige o 2FA. Configure o aplicativo autenticador abaixo para liberar o painel.</span></div></div>' : '') +
      '<h2 class="h-mfa-tit">Autenticação em duas etapas</h2>' +
      '<p class="h-mfa-sub">Proteja sua conta pedindo, além da senha, um código do celular ao entrar.</p>' +
      '<div class="h-mfa-card">' +
        '<div class="h-mfa-ico">' + ico('celular2', 'h-tb-ico') + '</div>' +
        '<div class="h-mfa-txt"><div class="h-mfa-nome">Aplicativo autenticador' +
          (st.ativo ? ' <span class="h-badge-ok">Ativado</span>' : '') + '</div>' +
          '<div class="h-mfa-desc">' + (st.ativo
            ? 'Ao entrar, informe o código de 6 dígitos do aplicativo. Códigos de recuperação restantes: ' + st.recuperacao_restantes + '.'
            : 'Use um aplicativo como Google Authenticator, Microsoft Authenticator ou Authy para gerar os códigos.') + '</div></div>' +
        '<div class="h-mfa-acoes">' + (st.ativo
          ? '<button type="button" class="btn btn-outline" id="hMfaRec">Novos códigos de recuperação</button>' +
            '<button type="button" class="btn btn-danger" id="hMfaOff">Remover</button>'
          : '<button type="button" class="btn btn-primary" id="hMfaOn">Configurar</button>') + '</div>' +
      '</div>';
    var on = box.querySelector('#hMfaOn');
    if (on) on.addEventListener('click', configurarMfa);
    var rec = box.querySelector('#hMfaRec');
    if (rec) rec.addEventListener('click', function () {
      pedirCodigo('Novos códigos de recuperação', 'Os códigos atuais deixam de valer. Confirme com o código do aplicativo.', 'Gerar novos códigos', async function (codigo) {
        var r = await post('2fa_recuperacao', { codigo: codigo });
        if (r.error) return r.error;
        mostrarCodigos(r.codigos_recuperacao);
      });
    });
    var off = box.querySelector('#hMfaOff');
    if (off) off.addEventListener('click', function () {
      pedirCodigo('Remover o aplicativo autenticador', 'Sua conta volta a pedir só a senha. Confirme com o código do aplicativo ou um código de recuperação.', 'Remover', async function (codigo) {
        var r = await post('2fa_desativar', { codigo: codigo });
        if (r.error) return r.error;
        aviso('Verificação em duas etapas removida', 'ok');
        if (r.precisa_2fa) { setTimeout(function () { location.reload(); }, 800); return; }
        carregarMfa();
      }, true);
    });
  }

  function janela(titulo, corpoHtml) {
    var ov = document.createElement('div');
    ov.className = 'h-overlay';
    ov.innerHTML = '<div class="h-dialog h-dialog-sm" role="dialog" aria-modal="true"><div class="h-dialog-head"><h2>' + esc(titulo) + '</h2>' +
      '<button type="button" class="h-tb-btn h-fechar" aria-label="Fechar"><svg class="h-tb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 18L18 6M6 6l12 12"/></svg></button></div>' +
      '<div class="h-dialog-body h-dialog-pad">' + corpoHtml + '</div></div>';
    document.body.appendChild(ov);
    function fechar() { ov.remove(); document.removeEventListener('keydown', tecla); }
    function tecla(e) { if (e.key === 'Escape') fechar(); }
    document.addEventListener('keydown', tecla);
    ov.querySelector('.h-fechar').addEventListener('click', fechar);
    ov.fechar = fechar;
    return ov;
  }

  function pedirCodigo(titulo, texto, rotuloBotao, acao, perigo) {
    var ov = janela(titulo, '<p class="h-mfa-desc">' + esc(texto) + '</p>' +
      campo('hMfaCod', 'Código', 'text', '', ' inputmode="numeric" autocomplete="one-time-code" maxlength="11" placeholder="000000"') +
      '<div class="h-perfil-acoes"><button type="button" class="btn ' + (perigo ? 'btn-danger' : 'btn-primary') + '" id="hMfaOk">' + esc(rotuloBotao) + '</button>' +
      '<button type="button" class="btn btn-outline" id="hMfaCancel">Cancelar</button></div>');
    var inp = ov.querySelector('#hMfaCod');
    inp.focus();
    ov.querySelector('#hMfaCancel').addEventListener('click', ov.fechar);
    async function enviar() {
      var b = ov.querySelector('#hMfaOk');
      b.disabled = true;
      var erro = await acao(inp.value.trim());
      b.disabled = false;
      if (erro) return aviso(erro, 'err');
      ov.fechar();
    }
    ov.querySelector('#hMfaOk').addEventListener('click', enviar);
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') enviar(); });
  }

  async function configurarMfa() {
    var r = await post('2fa_iniciar', {});
    if (r.error) return aviso(r.error, 'err');
    var ov = janela('Configurar aplicativo autenticador',
      '<ol class="h-mfa-passos">' +
        '<li>Abra o aplicativo autenticador no celular e leia o QR code abaixo.</li>' +
        '<li>Se não conseguir ler, digite esta chave no aplicativo: <code class="h-mfa-chave">' + esc(r.segredo.replace(/(.{4})/g, '$1 ').trim()) + '</code></li>' +
        '<li>Informe o código de 6 dígitos que aparecer no aplicativo.</li>' +
      '</ol>' +
      '<div class="h-mfa-qr"><img alt="QR code para o aplicativo autenticador" width="200" height="200"></div>' +
      campo('hMfaCod', 'Código do aplicativo', 'text', '', ' inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000"') +
      '<div class="h-perfil-acoes"><button type="button" class="btn btn-primary" id="hMfaOk">Confirmar</button>' +
      '<button type="button" class="btn btn-outline" id="hMfaCancel">Cancelar</button></div>');
    // QR gerado no navegador: a chave não sai do painel.
    if (window.QRCode && QRCode.toDataURL) {
      QRCode.toDataURL(r.uri, { width: 200, margin: 1 }, function (err, url) {
        if (!err) ov.querySelector('.h-mfa-qr img').src = url;
      });
    }
    var inp = ov.querySelector('#hMfaCod');
    inp.focus();
    ov.querySelector('#hMfaCancel').addEventListener('click', ov.fechar);
    async function confirmar() {
      var b = ov.querySelector('#hMfaOk');
      b.disabled = true;
      var c = await post('2fa_confirmar', { codigo: inp.value.trim() });
      b.disabled = false;
      if (c.error) return aviso(c.error, 'err');
      ov.fechar();
      aviso('Verificação em duas etapas ativada', 'ok');
      carregarMfa();
      // Se o painel estava bloqueado pelo 2FA obrigatório, recarrega liberado ao fechar os códigos.
      mostrarCodigos(c.codigos_recuperacao, exigindo2fa ? function () { location.reload(); } : null);
    }
    ov.querySelector('#hMfaOk').addEventListener('click', confirmar);
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') confirmar(); });
  }

  function mostrarCodigos(codigos, aoFechar) {
    var ov = janela('Códigos de recuperação',
      '<p class="h-mfa-desc">Guarde estes códigos em um lugar seguro. Cada um permite entrar uma vez se você perder o celular. Eles não serão mostrados de novo.</p>' +
      '<div class="h-mfa-codigos">' + codigos.map(function (c) { return '<code>' + esc(c) + '</code>'; }).join('') + '</div>' +
      '<div class="h-perfil-acoes"><button type="button" class="btn btn-outline" id="hMfaCopiar">Copiar</button>' +
      '<button type="button" class="btn btn-primary" id="hMfaFeito">Já guardei</button></div>');
    ov.querySelector('#hMfaCopiar').addEventListener('click', function () {
      var t = codigos.join('\n');
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { aviso('Códigos copiados', 'ok'); });
    });
    ov.querySelector('#hMfaFeito').addEventListener('click', function () { ov.fechar(); if (aoFechar) aoFechar(); });
  }

  // Barra superior como a do Filament: recolher menu à esquerda; busca, avisos e avatar à direita.
  function montarTopo() {
    var bar = document.querySelector('.topbar');
    if (!bar || bar.querySelector('.h-user')) return;

    var recolher = document.createElement('button');
    recolher.type = 'button';
    recolher.className = 'h-tb-btn h-collapse';
    recolher.title = 'Recolher ou expandir o menu';
    recolher.setAttribute('aria-label', 'Recolher ou expandir o menu');
    recolher.innerHTML = ico('menu');
    recolher.addEventListener('click', function () { if (typeof sbToggleCollapse === 'function') sbToggleCollapse(); });
    bar.insertBefore(recolher, bar.firstChild);

    var busca = bar.querySelector('.tb-search');
    var avisos = bar.querySelector('.tb-alert-btn');
    var spacer = bar.querySelector('.tb-spacer');
    if (spacer && busca) spacer.after(busca);
    if (busca && avisos) busca.after(avisos);
    var inp = document.getElementById('tbSearch');
    if (inp) inp.placeholder = 'Pesquisar';

    var user = document.createElement('div');
    user.className = 'h-user';
    user.innerHTML =
      '<button type="button" class="h-avatar" aria-haspopup="menu" aria-expanded="false" title="Menu do usuário"></button>' +
      '<div class="h-menu" role="menu" hidden>' +
        '<button type="button" class="h-menu-item h-perfil" role="menuitem">' + ico('perfil', 'h-tb-ico') + '<span class="h-menu-nome"></span></button>' +
        '<div class="h-menu-sec">' +
          '<button type="button" class="h-theme-opt" data-tema="light" title="Tema claro" aria-label="Tema claro">' + ico('claro', 'h-tb-ico') + '</button>' +
          '<button type="button" class="h-theme-opt" data-tema="dark" title="Tema escuro" aria-label="Tema escuro">' + ico('escuro', 'h-tb-ico') + '</button>' +
          '<button type="button" class="h-theme-opt" data-tema="system" title="Tema do sistema" aria-label="Tema do sistema">' + ico('sistema', 'h-tb-ico') + '</button>' +
        '</div>' +
        '<button type="button" class="h-menu-item h-sair" role="menuitem">' + ico('sair', 'h-tb-ico') + '<span>Sair</span></button>' +
      '</div>';
    bar.appendChild(user);

    var btn = user.querySelector('.h-avatar');
    var menu = user.querySelector('.h-menu');
    function nomeAtual() {
      var n = document.getElementById('sbNome');
      return n ? n.textContent.trim() : '';
    }
    function atualizarNome() {
      var nome = nomeAtual();
      user.querySelectorAll('.h-avatar').forEach(function (a) { a.textContent = iniciais(nome); });
      user.querySelector('.h-menu-nome').textContent = nome && nome !== '...' ? nome : 'Administrador';
    }
    function abrir(sim) {
      menu.hidden = !sim;
      btn.setAttribute('aria-expanded', sim ? 'true' : 'false');
      if (sim) atualizarNome();
    }
    btn.addEventListener('click', function (e) { e.stopPropagation(); abrir(menu.hidden); });
    document.addEventListener('click', function (e) { if (!user.contains(e.target)) abrir(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') abrir(false); });
    user.querySelectorAll('.h-theme-opt').forEach(function (b) {
      b.addEventListener('click', function () { aplicarTema(b.dataset.tema); });
    });
    user.querySelector('.h-sair').addEventListener('click', function () { if (typeof logout === 'function') logout(); });
    user.querySelector('.h-perfil').addEventListener('click', function () { abrir(false); abrirPerfil(); });

    // O nome chega depois (admin-main.js preenche #sbNome): acompanha.
    var alvoNome = document.getElementById('sbNome');
    if (alvoNome) new MutationObserver(atualizarNome).observe(alvoNome, { childList: true, characterData: true, subtree: true });
    atualizarNome();
    aplicarTema(preferenciaTema());
  }

  // Sem escolha salva, acompanha o tema do sistema operacional.
  try {
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    mq.addEventListener('change', function (e) {
      var salvo = null;
      try { salvo = localStorage.getItem('aq_tema'); } catch (err) { /* ok */ }
      if (salvo !== 'light' && salvo !== 'dark') aplicarTema('system');
    });
  } catch (e) { /* navegador antigo */ }


  // ── Ícones de linha no lugar dos emojis (botões, abas e títulos) ──────────
  // Desenhos no estilo dos ícones do Hidro (traço 1.8, 24×24, cor do texto).
  var P = {
    salvar: 'M5 3h11l3 3v13a2 2 0 01-2 2H7a2 2 0 01-2-2zM8 3v5h7V3M8 21v-7h8v7',
    ok: 'M5 12.5l4.5 4.5L19 7.5',
    editar: 'M16.9 3.6a2.1 2.1 0 013 3L8 18.5 4 20l1.5-4z',
    atualizar: 'M20 5v5h-5M4 19v-5h5M19.3 10A7.5 7.5 0 006.2 7.2L4 10M4.7 14a7.5 7.5 0 0013.1 2.8L20 14',
    lixeira: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
    alerta: 'M12 9v4M12 17h.01M10.3 3.9L2 18a2 2 0 001.7 3h16.6a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
    mais: 'M12 5v14M5 12h14',
    engrenagem: 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-2.8 1.2V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-2.9-1.2l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00-1.2-2.9H3a2 2 0 110-4h.1a1.7 1.7 0 001.2-2.9l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 002.9-1.2V3a2 2 0 114 0v.1a1.7 1.7 0 002.9 1.2l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 001.2 2.9H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z',
    chave: 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.8-3.8a6 6 0 01-7.9 7.9l-6.9 6.9a2.1 2.1 0 01-3-3l6.9-6.9a6 6 0 017.9-7.9z',
    fechar: 'M6 6l12 12M18 6L6 18',
    prancheta: 'M9 3h6v4H9zM9 5H6v16h12V5h-3',
    gota: 'M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z',
    antena: 'M12 12v9M8.5 8.5a5 5 0 017 0M5.6 5.6a9 9 0 0112.8 0M12 12h.01',
    busca: 'M11 18a7 7 0 100-14 7 7 0 000 14zM21 21l-5-5',
    queda: 'M3 7l6 6 4-4 8 8M15 17h6v-6',
    alta: 'M3 17l6-6 4 4 8-8M15 7h6v6',
    barras: 'M4 20V11M10 20V5M16 20v-7M2 20h20',
    clipe: 'M20 11.5l-8.2 8.2a5 5 0 01-7-7l8.5-8.5a3.3 3.3 0 014.7 4.7l-8.5 8.5a1.7 1.7 0 01-2.4-2.4l7.8-7.8',
    predio: 'M4 21V5l8-2v18M12 9h8v12M8 8v.01M8 12v.01M8 16v.01M16 13v.01M16 17v.01M2 21h20',
    camera: 'M3 8h4l2-3h6l2 3h4v12H3zM12 17a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
    imagem: 'M4 4h16v16H4zM4 16l5-5 4 4 3-3 4 4M15 9h.01',
    local: 'M12 21s7-6 7-12a7 7 0 00-14 0c0 6 7 12 7 12zM12 11a2 2 0 100-4 2 2 0 000 4z',
    calendario: 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4',
    baixar: 'M12 4v12M7 11l5 5 5-5M4 20h16',
    alvo: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 16a4 4 0 100-8 4 4 0 000 8zM12 12h.01',
    brilho: 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z',
    globo: 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18',
    dinheiro: 'M12 3v18M17 7H9.5a3 3 0 000 6h5a3 3 0 010 6H6',
    sino: 'M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0',
    cartao: 'M3 6h18v12H3zM3 10h18M7 15h3',
    celular: 'M7 2h10v20H7zM11 18h2',
    conversa: 'M21 12a8 8 0 01-11.6 7.1L3 21l1.9-6.4A8 8 0 1121 12z',
    pessoas: 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
    pessoa: 'M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z',
    documento: 'M14 3H6v18h12V7zM14 3v4h4M9 13h6M9 17h4',
    enviar: 'M22 2L11 13M22 2l-7 20-4-9-9-4z',
    etiqueta: 'M3 3h8l10 10-8 8L3 11zM7.5 7.5h.01',
    video: 'M3 6h13v12H3zM16 10l5-3v10l-5-3',
    lua: 'M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z',
    email: 'M3 5h18v14H3zM3 6l9 7 9-7',
    cadeado: 'M5 11h14v10H5zM8 11V7a4 4 0 018 0v4',
    tomada: 'M9 2v6M15 2v6M6 8h12v4a6 6 0 01-12 0zM12 18v4',
    caixa: 'M3 13h5l2 3h4l2-3h5M5 5h14l2 8v6H3v-6z',
    relogio: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2',
    link: 'M10 14a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 10a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1',
    olho: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 100-6 3 3 0 000 6z',
    tela: 'M3 4h18v12H3zM8 20h8M12 16v4',
    impressora: 'M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z',
    escudo: 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
    estrela: 'M12 3l2.8 5.6 6.2.9-4.5 4.4 1 6.1L12 17l-5.5 3 1-6.1L3 9.5l6.2-.9z',
    bloqueio: 'M12 21a9 9 0 100-18 9 9 0 000 18zM5.6 5.6l12.8 12.8',
    peca: 'M10 4a2 2 0 114 0v2h4v4h-2a2 2 0 100 4h2v4h-4v-2a2 2 0 10-4 0v2H6v-4h2a2 2 0 100-4H6V6h4z',
    livro: 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 21V5M8 7h7',
  };
  var EMOJI = {
    '💾': 'salvar', '✅': 'ok', '✓': 'ok', '✔': 'ok', '✏': 'editar', '🖊': 'editar',
    '↺': 'atualizar', '↻': 'atualizar', '🔄': 'atualizar', '♻': 'atualizar', '🔁': 'atualizar',
    '🗑': 'lixeira', '⚠': 'alerta', '🚨': 'alerta', '＋': 'mais', '➕': 'mais',
    '⚙': 'engrenagem', '🔧': 'chave', '✕': 'fechar', '❌': 'fechar', '✗': 'fechar', '✖': 'fechar',
    '📋': 'prancheta', '📑': 'prancheta', '💧': 'gota', '📡': 'antena', '📶': 'antena', '🔍': 'busca',
    '📉': 'queda', '📈': 'alta', '📊': 'barras', '📎': 'clipe', '📌': 'local', '🏢': 'predio',
    '🏗': 'predio', '🏭': 'predio', '📷': 'camera', '🖼': 'imagem', '🎨': 'imagem', '📍': 'local',
    '📅': 'calendario', '⬇': 'baixar', '🎯': 'alvo', '✨': 'brilho', '🌐': 'globo', '💰': 'dinheiro',
    '🔔': 'sino', '💳': 'cartao', '📱': 'celular', '💬': 'conversa', '👥': 'pessoas', '👤': 'pessoa',
    '📝': 'documento', '📄': 'documento', '📘': 'livro', '📗': 'livro', '🚀': 'enviar', '🏷': 'etiqueta',
    '🎬': 'video', '🌙': 'lua', '📧': 'email', '🔑': 'cadeado', '🔐': 'cadeado', '🔌': 'tomada',
    '🧩': 'peca', '📭': 'caixa', '📦': 'caixa', '⏳': 'relogio', '⏰': 'relogio', '🕐': 'relogio',
    '⏱': 'relogio', '🔗': 'link', '👁': 'olho', '🖥': 'tela', '🖨': 'impressora', '🛡': 'escudo',
    '★': 'estrela', '⭐': 'estrela', '🏆': 'estrela', '⛔': 'bloqueio', '🚫': 'bloqueio',
    '🥇': 'estrela', '🥈': 'estrela', '🥉': 'estrela',
  };
  var RE_EMOJI = new RegExp('(' + Object.keys(EMOJI).map(function (k) {
    return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }).join('|') + ')\\uFE0F?\\s?', 'g');
  var TEM_EMOJI = new RegExp(RE_EMOJI.source);
  var ALVOS = 'button, a, td, th, .btn, .cfg-tab-btn, .sub-tab, .fin-sub, .filter-tab, .sc-tab, .panel-title, '
    + '.config-card h3, .empty-icon, .kpi-label, summary, .page-title, .form-section-title, .ig-field-label';

  function svg(nome) {
    return '<svg class="h-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
      + 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + P[nome] + '"/></svg>';
  }

  // Títulos soltos (div/span) que começam com emoji, fora de mensagens e prévias de post.
  var SEM_ICONE = '.wa-messages, .wa-thread-preview, .wa-msg, [id*="Preview"], [class*="preview"], textarea, [contenteditable]';
  var INICIO_EMOJI = new RegExp('^\\s*(' + RE_EMOJI.source.slice(1, RE_EMOJI.source.indexOf(')')) + ')');

  function trocarTitulos(raiz) {
    var area = raiz.closest ? (raiz.closest('.content, .modal') || (raiz.querySelector && raiz.querySelector('.content, .modal') ? raiz : null)) : null;
    if (!area) return;
    var walker = document.createTreeWalker(raiz, NodeFilter.SHOW_TEXT, null);
    var nos = [];
    while (walker.nextNode()) {
      var n = walker.currentNode;
      var v = n.nodeValue;
      if (v && v.length < 120 && INICIO_EMOJI.test(v) && n.parentElement && !n.parentElement.closest(SEM_ICONE)) nos.push(n);
    }
    nos.forEach(function (n) {
      var span = document.createElement('span');
      span.className = 'h-ico-wrap';
      span.innerHTML = n.nodeValue.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; })
        .replace(RE_EMOJI, function (m, e) { return svg(EMOJI[e]); });
      n.parentNode.replaceChild(span, n);
    });
  }

  function trocarEmojis(raiz) {
    if (!raiz || !raiz.querySelectorAll) return;
    trocarTitulos(raiz);
    var lista = raiz.matches && raiz.matches(ALVOS) ? [raiz] : [];
    raiz.querySelectorAll(ALVOS).forEach(function (el) { lista.push(el); });
    lista.forEach(function (el) {
      var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
      var nos = [];
      while (walker.nextNode()) nos.push(walker.currentNode);
      nos.forEach(function (n) {
        var t = n.nodeValue;
        if (!t || !TEM_EMOJI.test(t)) return;
        var span = document.createElement('span');
        span.className = 'h-ico-wrap';
        span.innerHTML = t.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; })
          .replace(RE_EMOJI, function (m, e) { return svg(EMOJI[e]); });
        n.parentNode.replaceChild(span, n);
      });
    });
  }

  // Fila: junta tudo o que o JS desenhar no mesmo quadro e troca de uma vez.
  var fila = [];
  var agendado = false;
  function observar() {
    var obs = new MutationObserver(function (muts) {
      muts.forEach(function (m) {
        m.addedNodes.forEach(function (n) {
          if (n.nodeType === 1) fila.push(n);
          else if (n.nodeType === 3 && n.parentElement) fila.push(n.parentElement);
        });
      });
      if (agendado || !fila.length) return;
      agendado = true;
      requestAnimationFrame(function () {
        agendado = false;
        var lote = fila;
        fila = [];
        lote.forEach(function (el) {
          if (el.isConnected) trocarEmojis(el.closest(ALVOS) || el);
        });
      });
    });
    obs.observe(document.body, { childList: true, subtree: true });
  }

  // Visão Geral: linhas menores e espaço igual ao do Hidro (lido por admin-vg-layout.js).
  window.AQ_VG_CELL_HEIGHT = 52;
  window.AQ_VG_MARGIN = 10;

  function iniciar() {
    reagruparMenu();
    montarTopo();
    trocarEmojis(document.body);
    observar();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
  else iniciar();
})();
