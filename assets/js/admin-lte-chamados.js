/**
 * Piloto AdminLTE 4 — aba Chamados migrada para componentes nativos.
 * Depende dos helpers globais de admin_lte.php: api, post, toast, esc.
 * Não altera produção — vive apenas no clone de homolog.
 */
(function () {
  'use strict';

  let _carregado = false;
  let _chamados = [];
  let _filtro = '';
  let _modal = null;
  let _atual = null;

  const STATUS = {
    aberto:       { txt: 'Aberto',       cls: 'text-bg-info' },
    em_andamento: { txt: 'Em andamento', cls: 'text-bg-warning' },
    aguardando:   { txt: 'Aguardando',   cls: 'text-bg-secondary' },
    resolvido:    { txt: 'Resolvido',    cls: 'text-bg-success' },
    fechado:      { txt: 'Fechado',      cls: 'text-bg-dark' },
  };
  const PRIO = {
    urgente: { txt: 'Urgente', cls: 'text-bg-danger' },
    alta:    { txt: 'Alta',    cls: 'text-bg-warning' },
    media:   { txt: 'Média',   cls: 'text-bg-info' },
    baixa:   { txt: 'Baixa',   cls: 'text-bg-secondary' },
  };

  function setText(id, v) { const el = document.getElementById(id); if (el) el.textContent = v; }

  function fmtDataHora(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d)) return esc(String(s));
    return d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' });
  }

  function badge(map, k) {
    const m = map[k] || { txt: esc(k || '—'), cls: 'text-bg-secondary' };
    return `<span class="badge ${m.cls}">${m.txt}</span>`;
  }

  function visiveis() {
    if (!_filtro) return _chamados;
    if (_filtro === 'resolvido') return _chamados.filter((c) => c.status === 'resolvido' || c.status === 'fechado');
    return _chamados.filter((c) => c.status === _filtro);
  }

  function render() {
    const tbody = document.getElementById('lteChamTbody');
    if (!tbody) return;
    const rows = visiveis();
    setText('lteChamCount', `${rows.length}`);
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color:var(--txt3)">Nenhum chamado</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((c) => `
      <tr style="cursor:pointer" onclick="LteCham.ver(${c.id})">
        <td>
          <div class="fw-semibold" style="color:var(--txt)">#${c.id} · ${esc(c.assunto || '—')}</div>
          <div class="small" style="color:var(--txt3)">${esc(c.condominio_nome || 'Sem condomínio')}${c.categoria ? ' · ' + esc(c.categoria) : ''}</div>
        </td>
        <td>${badge(PRIO, c.prioridade)}</td>
        <td>${badge(STATUS, c.status)}</td>
        <td class="small" style="color:var(--txt2)">${esc(c.criado_por_nome || '—')}</td>
        <td class="text-center"><span class="badge text-bg-dark"><i class="bi bi-chat-left-text me-1"></i>${c.total_msgs || 0}</span></td>
        <td class="small text-nowrap" style="color:var(--txt2)">${fmtDataHora(c.atualizado_em)}</td>
      </tr>`).join('');
  }

  async function carregarStats() {
    const d = await api('chamado_stats');
    if (d.error) return;
    setText('lteChamKpiAberto', d.aberto ?? 0);
    setText('lteChamKpiAndamento', d.em_andamento ?? 0);
    setText('lteChamKpiAguardando', d.aguardando ?? 0);
    setText('lteChamKpiUrgente', d.urgente ?? 0);
  }

  async function carregarLista() {
    const tbody = document.getElementById('lteChamTbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Carregando…</td></tr>';
    const d = await post('chamado_listar', {});
    if (d.error) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(d.error)}</td></tr>`;
      return;
    }
    _chamados = d.chamados || [];
    render();
  }

  function recarregar() { carregarStats(); carregarLista(); }

  function setFiltro(f, btn) {
    _filtro = f;
    document.querySelectorAll('#lteChamFiltros .nav-link').forEach((a) => a.classList.remove('active'));
    if (btn) btn.classList.add('active');
    render();
  }

  // ── Detalhe / conversa ───────────────────────────────────────────────
  function getModal() {
    if (!_modal) _modal = new bootstrap.Modal(document.getElementById('lteChamModal'));
    return _modal;
  }

  function renderThread(msgs) {
    const box = document.getElementById('lteChamThread');
    if (!msgs || !msgs.length) { box.innerHTML = '<div class="text-center py-3" style="color:var(--txt3)">Sem mensagens</div>'; return; }
    box.innerHTML = msgs.map((m) => `
      <div class="lte-chat__msg ${Number(m.is_admin) ? 'is-admin' : ''}">
        <div class="lte-chat__head"><span>${esc(m.autor_nome || (Number(m.is_admin) ? 'Equipe' : 'Cliente'))}</span><span>${fmtDataHora(m.criado_em)}</span></div>
        <div class="lte-chat__body">${esc(m.mensagem || '')}</div>
      </div>`).join('');
    box.scrollTop = box.scrollHeight;
  }

  async function ver(id) {
    const d = await api('chamado_get&id=' + id);
    if (d.error) return toast(d.error, 'err');
    const c = d.chamado;
    _atual = c;
    setText('lteChamTitulo', `#${c.id} · ${c.assunto}`);
    setText('lteChamSub', `${c.condominio_nome || 'Sem condomínio'} · aberto por ${c.criado_por_nome || '—'}`);
    document.getElementById('lteChamMeta').innerHTML =
      badge(PRIO, c.prioridade) + ' ' + badge(STATUS, c.status) +
      (c.categoria ? ` <span class="badge text-bg-dark">${esc(c.categoria)}</span>` : '') +
      ` <span class="badge text-bg-dark">Aberto ${fmtDataHora(c.criado_em)}</span>`;
    document.getElementById('lteChamStatus').value = c.status;
    document.getElementById('lteChamResposta').value = '';
    renderThread(c.mensagens);
    getModal().show();
  }

  async function responder() {
    if (!_atual) return;
    const txt = document.getElementById('lteChamResposta').value.trim();
    if (!txt) return;
    const d = await post('chamado_responder', { chamado_id: _atual.id, mensagem: txt });
    if (d.error) return toast(d.error, 'err');
    document.getElementById('lteChamResposta').value = '';
    toast('Resposta enviada', 'ok');
    const upd = await api('chamado_get&id=' + _atual.id);
    if (!upd.error) { _atual = upd.chamado; renderThread(_atual.mensagens); document.getElementById('lteChamStatus').value = _atual.status; }
    carregarLista();
    carregarStats();
  }

  async function salvarStatus() {
    if (!_atual) return;
    const status = document.getElementById('lteChamStatus').value;
    const d = await post('chamado_status', { chamado_id: _atual.id, status, responsavel_id: _atual.responsavel_id || 0 });
    if (d.error) return toast(d.error, 'err');
    _atual.status = status;
    toast('Status atualizado', 'ok');
    ver(_atual.id);
    carregarLista();
    carregarStats();
  }

  function init() {
    if (_carregado) { recarregar(); return; }
    _carregado = true;
    document.getElementById('lteChamResponder')?.addEventListener('click', responder);
    document.getElementById('lteChamSalvarStatus')?.addEventListener('click', salvarStatus);
    recarregar();
  }

  window.LteCham = { init, setFiltro, ver, responder, salvarStatus };
})();
