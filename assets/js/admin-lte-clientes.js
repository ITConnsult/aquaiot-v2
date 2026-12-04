/**
 * Piloto AdminLTE 4 — aba Clientes migrada para componentes nativos
 * (Bootstrap 5.3: cards, small-box, table, badges, modal).
 * Depende dos helpers globais definidos em admin_lte.php: api, post, toast, esc.
 * Não altera produção — vive apenas no clone de homolog.
 */
(function () {
  'use strict';

  let _carregado = false;
  let _clientes = [];
  let _filtro = 'todos';
  let _busca = '';
  let _modal = null;

  function fmtData(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d)) return esc(String(s));
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
  }

  function fmtTelefone(t) {
    const d = String(t || '').replace(/\D/g, '');
    if (d.length === 11) return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    if (d.length === 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return esc(String(t || '—'));
  }

  function aplicarStats() {
    const naoAdmin = _clientes.filter((c) => !Number(c.admin));
    const total = naoAdmin.length;
    const ativos = naoAdmin.filter((c) => Number(c.ativo)).length;
    const inativos = total - ativos;
    const admins = _clientes.filter((c) => Number(c.admin)).length;
    setText('lteCliStatTotal', total);
    setText('lteCliStatAtivos', ativos);
    setText('lteCliStatInativos', inativos);
    setText('lteCliStatAdmins', admins);
  }

  function setText(id, v) {
    const el = document.getElementById(id);
    if (el) el.textContent = v;
  }

  function painelModoFromCliente(c) {
    if (!c || !Number(c.admin)) return 'full';
    const raw = c.admin_painel_tabs;
    if (raw == null || raw === '') return 'full';
    try {
      const a = typeof raw === 'string' ? JSON.parse(raw) : raw;
      if (Array.isArray(a) && a.some((x) => String(x).toLowerCase() === 'whatsapp')) return 'whatsapp';
      if (Array.isArray(a) && a.some((x) => String(x).toLowerCase() === 'instagram')) return 'instagram';
    } catch (e) { /* ignore */ }
    return 'full';
  }

  function toggleAdminScopeRow() {
    const adm = document.getElementById('lteCliAdmin')?.checked;
    const row = document.getElementById('lteCliAdminScope');
    if (row) row.style.display = adm ? '' : 'none';
  }

  function setAdminScope(modo) {
    const v = modo === 'whatsapp' ? 'whatsapp' : (modo === 'instagram' ? 'instagram' : 'full');
    document.querySelectorAll('input[name="lteCliAdminScope"]').forEach((r) => {
      r.checked = r.value === v;
    });
  }

  function visiveis() {
    const q = _busca.trim().toLowerCase();
    return _clientes.filter((c) => {
      if (_filtro === 'ativos' && !Number(c.ativo)) return false;
      if (_filtro === 'inativos' && Number(c.ativo)) return false;
      if (_filtro === 'admins' && !Number(c.admin)) return false;
      if (!q) return true;
      return (
        String(c.nome || '').toLowerCase().includes(q) ||
        String(c.email || '').toLowerCase().includes(q) ||
        String(c.telefone || '').toLowerCase().includes(q) ||
        String(c.cidade || '').toLowerCase().includes(q)
      );
    });
  }

  function badgesEstado(c) {
    const out = [];
    out.push(Number(c.ativo)
      ? '<span class="badge text-bg-success">Ativo</span>'
      : '<span class="badge text-bg-secondary">Inativo</span>');
    if (Number(c.admin)) out.push('<span class="badge text-bg-primary">Admin</span>');
    if (Number(c.vendedor)) out.push('<span class="badge text-bg-info">Vendedor</span>');
    return out.join(' ');
  }

  function render() {
    const tbody = document.getElementById('lteCliTbody');
    if (!tbody) return;
    const rows = visiveis();
    document.getElementById('lteCliCount').textContent = `${rows.length} registro${rows.length === 1 ? '' : 's'}`;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum cliente encontrado</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((c) => {
      const cidade = c.cidade ? `${esc(c.cidade)}${c.estado ? '/' + esc(c.estado) : ''}` : '—';
      const toggleLabel = Number(c.ativo) ? 'Desativar' : 'Ativar';
      const toggleIcon = Number(c.ativo) ? 'bi-pause-circle' : 'bi-play-circle';
      const podeExcluir = !Number(c.admin);
      return `
      <tr>
        <td>
          <div class="fw-semibold" style="color:var(--txt)">${esc(c.nome || '—')}</div>
          <div class="small" style="color:var(--txt3)">${esc(c.email || '')}</div>
        </td>
        <td>${fmtTelefone(c.telefone)}</td>
        <td>${cidade}</td>
        <td>${badgesEstado(c)}</td>
        <td class="small" style="color:var(--txt2)">${fmtData(c.ultimo_login)}</td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-primary" title="Editar" onclick="LteClientes.editar(${c.id})"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-secondary" title="${toggleLabel}" onclick="LteClientes.toggleAtivo(${c.id})"><i class="bi ${toggleIcon}"></i></button>
          ${podeExcluir ? `<button class="btn btn-sm btn-outline-danger" title="Excluir" onclick="LteClientes.excluir(${c.id})"><i class="bi bi-trash"></i></button>` : ''}
        </td>
      </tr>`;
    }).join('');
  }

  async function carregar() {
    const tbody = document.getElementById('lteCliTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>';
    const d = await api('admin_clientes');
    if (d.error) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`;
      return;
    }
    _clientes = d.clientes || [];
    aplicarStats();
    render();
  }

  function setFiltro(f, btn) {
    _filtro = f;
    document.querySelectorAll('#lteCliFiltros .nav-link').forEach((a) => a.classList.remove('active'));
    if (btn) btn.classList.add('active');
    render();
  }

  // ── Modal criar/editar ───────────────────────────────────────────────
  function getModal() {
    if (!_modal) _modal = new bootstrap.Modal(document.getElementById('lteCliModal'));
    return _modal;
  }

  function preencherForm(c) {
    const v = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
    const ck = (id, val) => { const el = document.getElementById(id); if (el) el.checked = !!Number(val); };
    v('lteCliId', c.id || 0);
    v('lteCliNome', c.nome);
    v('lteCliEmail', c.email);
    v('lteCliSenha', '');
    v('lteCliTelefone', c.telefone);
    v('lteCliCep', c.cep);
    v('lteCliLogradouro', c.logradouro);
    v('lteCliNumero', c.numero);
    v('lteCliComplemento', c.complemento);
    v('lteCliBairro', c.bairro);
    v('lteCliCidade', c.cidade);
    v('lteCliEstado', c.estado);
    ck('lteCliAtivo', c.ativo ?? 1);
    ck('lteCliAdmin', c.admin);
    ck('lteCliVendedor', c.vendedor);
    toggleAdminScopeRow();
    if (Number(c.admin)) setAdminScope(painelModoFromCliente(c));
    else setAdminScope('full');
  }

  function novo() {
    const ed = document.getElementById('lteCliEmail');
    if (ed) ed.disabled = false;
    document.getElementById('lteCliModalTitle').textContent = 'Novo cliente';
    document.getElementById('lteCliAtivoWrap').style.display = 'none';
    document.getElementById('lteCliSenhaHelp').textContent = 'Mínimo 8 caracteres.';
    preencherForm({ ativo: 1 });
    document.getElementById('lteCliErro').style.display = 'none';
    getModal().show();
  }

  function novoAdmin() {
    novo();
    document.getElementById('lteCliModalTitle').textContent = 'Novo administrador';
    document.getElementById('lteCliAdmin').checked = true;
    document.getElementById('lteCliVendedor').checked = false;
    toggleAdminScopeRow();
    setAdminScope('full');
  }

  async function editar(id) {
    if (!_clientes.length) await carregar();
    const c = _clientes.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    const ed = document.getElementById('lteCliEmail');
    if (ed) ed.disabled = true;
    document.getElementById('lteCliModalTitle').textContent = Number(c.admin) ? 'Editar administrador' : 'Editar cliente';
    document.getElementById('lteCliAtivoWrap').style.display = '';
    document.getElementById('lteCliSenhaHelp').textContent = 'Deixe vazio para manter a senha atual.';
    preencherForm(c);
    document.getElementById('lteCliErro').style.display = 'none';
    getModal().show();
  }

  function val(id) { return (document.getElementById(id)?.value || '').trim(); }
  function chk(id) { return document.getElementById(id)?.checked ? 1 : 0; }

  function erro(msg) {
    const e = document.getElementById('lteCliErro');
    e.textContent = msg;
    e.style.display = '';
  }

  async function salvar() {
    const id = parseInt(val('lteCliId'), 10) || 0;
    const body = {
      nome: val('lteCliNome'),
      telefone: val('lteCliTelefone'),
      cep: val('lteCliCep'),
      logradouro: val('lteCliLogradouro'),
      numero: val('lteCliNumero'),
      complemento: val('lteCliComplemento'),
      bairro: val('lteCliBairro'),
      cidade: val('lteCliCidade'),
      estado: val('lteCliEstado'),
      admin: chk('lteCliAdmin'),
      vendedor: chk('lteCliVendedor'),
    };
    if (chk('lteCliAdmin')) {
      const sc = document.querySelector('input[name="lteCliAdminScope"]:checked');
      const scope = sc?.value || 'full';
      body.admin_painel_modo = scope === 'whatsapp' ? 'whatsapp' : (scope === 'instagram' ? 'instagram' : 'full');
    }
    const senha = val('lteCliSenha');
    if (senha) body.senha = senha;

    let d;
    if (id) {
      body.id = id;
      body.ativo = chk('lteCliAtivo');
      d = await post('admin_editar_cliente', body);
    } else {
      body.email = val('lteCliEmail');
      if (!body.nome || !body.email || !senha) return erro('Nome, email e senha são obrigatórios.');
      d = await post('admin_criar_cliente', body);
    }
    if (d.error) return erro(d.error);
    getModal().hide();
    toast(id ? 'Cliente atualizado' : 'Cliente criado', 'ok');
    carregar();
    if (window.LteAdmins?.refresh) LteAdmins.refresh();
  }

  async function toggleAtivo(id) {
    if (!_clientes.length) await carregar();
    const c = _clientes.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    const d = await post('admin_editar_cliente', { id, ativo: Number(c.ativo) ? 0 : 1 });
    if (d.error) return toast(d.error, 'err');
    toast(Number(c.ativo) ? 'Cliente desativado' : 'Cliente ativado', 'ok');
    carregar();
    if (window.LteAdmins?.refresh) LteAdmins.refresh();
  }

  async function excluir(id) {
    const c = _clientes.find((x) => Number(x.id) === Number(id));
    if (!c) return;
    if (!confirm(`Excluir o cliente "${c.nome}"? Esta ação não pode ser desfeita.`)) return;
    const d = await post('admin_excluir_cliente', { id });
    if (d.error) return toast(d.error, 'err');
    toast('Cliente excluído', 'ok');
    carregar();
  }

  async function buscarCep() {
    const cep = val('lteCliCep').replace(/\D/g, '');
    if (cep.length !== 8) return;
    const d = await api('buscar_cep&cep=' + cep);
    if (d.error || !d.ok) return;
    const set = (id, v) => { const el = document.getElementById(id); if (el && v) el.value = v; };
    set('lteCliLogradouro', d.logradouro);
    set('lteCliBairro', d.bairro);
    set('lteCliCidade', d.localidade);
    set('lteCliEstado', d.uf);
    document.getElementById('lteCliNumero')?.focus();
  }

  function init() {
    if (_carregado) { carregar(); return; }
    _carregado = true;
    const busca = document.getElementById('lteCliBusca');
    if (busca) busca.addEventListener('input', (e) => { _busca = e.target.value; render(); });
    const cep = document.getElementById('lteCliCep');
    if (cep) cep.addEventListener('blur', buscarCep);
    const btnSalvar = document.getElementById('lteCliSalvar');
    if (btnSalvar) btnSalvar.addEventListener('click', salvar);
    const chkAdmin = document.getElementById('lteCliAdmin');
    if (chkAdmin) chkAdmin.addEventListener('change', toggleAdminScopeRow);
    carregar();
  }

  window.LteClientes = { init, novo, novoAdmin, editar, toggleAtivo, excluir, setFiltro };
})();
