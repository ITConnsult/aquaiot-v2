/**
 * Piloto AdminLTE 4 — aba Administradores.
 * Lista contas com flag admin; CRUD via modal compartilhado (LteClientes).
 */
(function () {
  'use strict';

  let _carregado = false;
  let _admins = [];
  let _filtro = 'todos';
  let _busca = '';

  const $ = (id) => document.getElementById(id);
  function setText(id, v) { const el = $(id); if (el) el.textContent = v; }

  function fmtData(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d)) return String(s).substring(0, 16).replace('T', ' ');
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' })
      + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  }

  function fmtTelefone(t) {
    const d = String(t || '').replace(/\D/g, '');
    if (d.length === 11) return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    if (d.length === 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return esc(String(t || '—'));
  }

  function painelModo(c) {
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

  function scopeBadge(c) {
    const m = painelModo(c);
    if (m === 'whatsapp') return '<span class="badge text-bg-success ms-1" style="font-size:.62rem">Só WhatsApp</span>';
    if (m === 'instagram') return '<span class="badge text-bg-info ms-1" style="font-size:.62rem">Só Instagram</span>';
    return '';
  }

  function aplicarStats() {
    const total = _admins.length;
    const ativos = _admins.filter((c) => Number(c.ativo)).length;
    const inativos = total - ativos;
    const waOnly = _admins.filter((c) => painelModo(c) === 'whatsapp').length;
    setText('lteAdmStatTotal', total);
    setText('lteAdmStatAtivos', ativos);
    setText('lteAdmStatInativos', inativos);
    setText('lteAdmStatWa', waOnly);
  }

  function visiveis() {
    const q = _busca.trim().toLowerCase();
    return _admins.filter((c) => {
      if (_filtro === 'ativos' && !Number(c.ativo)) return false;
      if (_filtro === 'inativos' && Number(c.ativo)) return false;
      if (_filtro === 'whatsapp' && painelModo(c) !== 'whatsapp') return false;
      if (_filtro === 'instagram' && painelModo(c) !== 'instagram') return false;
      if (!q) return true;
      return (
        String(c.nome || '').toLowerCase().includes(q) ||
        String(c.email || '').toLowerCase().includes(q) ||
        String(c.telefone || '').toLowerCase().includes(q) ||
        String(c.telefone_whatsapp || '').toLowerCase().includes(q)
      );
    });
  }

  function render() {
    const tbody = $('lteAdmTbody');
    if (!tbody) return;
    const rows = visiveis();
    setText('lteAdmCount', `${rows.length} registro${rows.length === 1 ? '' : 's'}`);
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum administrador encontrado</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((c) => {
      const waAlert = Number(c.alertas_whatsapp) && c.telefone_whatsapp
        ? fmtTelefone(c.telefone_whatsapp)
        : '—';
      const toggleLabel = Number(c.ativo) ? 'Desativar' : 'Ativar';
      const toggleIcon = Number(c.ativo) ? 'bi-pause-circle' : 'bi-play-circle';
      return `
      <tr>
        <td>
          <div class="fw-semibold" style="color:var(--txt)">${esc(c.nome || '—')}
            <span class="badge text-bg-primary ms-1" style="font-size:.62rem">ADMIN</span>${scopeBadge(c)}
          </div>
          <div class="small" style="color:var(--txt3)">${esc(c.email || '')}</div>
        </td>
        <td class="small" style="color:var(--txt2);font-family:'JetBrains Mono',monospace">${fmtTelefone(c.telefone)}</td>
        <td class="small" style="color:var(--txt2);font-family:'JetBrains Mono',monospace">${waAlert}</td>
        <td>${Number(c.ativo)
          ? '<span class="badge text-bg-success">Ativo</span>'
          : '<span class="badge text-bg-secondary">Inativo</span>'}</td>
        <td class="small" style="color:var(--txt2)">${fmtData(c.ultimo_login)}</td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-primary" title="Editar" onclick="LteAdmins.editar(${c.id})"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-secondary" title="${toggleLabel}" onclick="LteAdmins.toggleAtivo(${c.id})"><i class="bi ${toggleIcon}"></i></button>
        </td>
      </tr>`;
    }).join('');
  }

  async function carregar() {
    const tbody = $('lteAdmTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>';
    const d = await api('admin_clientes');
    if (d.error) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`;
      return;
    }
    _admins = (d.clientes || []).filter((c) => Number(c.admin));
    aplicarStats();
    render();
  }

  function setFiltro(f, btn) {
    _filtro = f;
    document.querySelectorAll('#lteAdmFiltros .nav-link').forEach((a) => a.classList.remove('active'));
    if (btn) btn.classList.add('active');
    render();
  }

  function novo() {
    if (window.LteClientes?.novoAdmin) LteClientes.novoAdmin();
  }

  function editar(id) {
    if (window.LteClientes?.editar) LteClientes.editar(id);
  }

  async function toggleAtivo(id) {
    if (window.LteClientes?.toggleAtivo) {
      await LteClientes.toggleAtivo(id);
      carregar();
    }
  }

  function init() {
    if (_carregado) { carregar(); return; }
    _carregado = true;
    const busca = $('lteAdmBusca');
    if (busca) busca.addEventListener('input', (e) => { _busca = e.target.value; render(); });
    carregar();
  }

  window.LteAdmins = { init, setFiltro, novo, editar, toggleAtivo, refresh: carregar };
})();
