/**
 * WhatsApp Inbox — módulo compartilhado (admin.php + piloto AdminLTE).
 */
'use strict';

let clientes = [];

function formatCep(v) {
  const d = String(v || '').replace(/\D/g, '').slice(0, 8);
  if (d.length <= 5) return d;
  return d.slice(0, 5) + '-' + d.slice(5);
}

async function loadClientes() {
  const d = await api('admin_clientes');
  clientes = d.clientes || [];
}

function waInboxTabVisible() {
  const sec = document.getElementById('sec-whatsapp');
  if (sec && sec.style.display !== 'none') return true;
  const tab = document.getElementById('tab-whatsapp');
  return !!(tab && tab.classList.contains('active'));
}

function waInboxLteMode() {
  return !!document.getElementById('sec-whatsapp');
}

function waInboxEmptyHtml(icon, title, hint, compact, center) {
  if (waInboxLteMode()) {
    let cls = compact ? ' lte-wa-empty--compact' : '';
    if (center) cls += ' lte-wa-empty--center';
    const iconCls = icon === 'chat-left-text' || icon === 'chat-dots' ? ' lte-wa-empty__icon--wa' : '';
    return `<div class="lte-wa-empty${cls}"><div class="lte-wa-empty__icon${iconCls}"><i class="bi bi-${icon}"></i></div>${title ? `<div class="lte-wa-empty__title">${title}</div>` : ''}${hint ? `<div class="lte-wa-empty__hint">${hint}</div>` : ''}</div>`;
  }
  return `<div class="empty-state"><div class="empty-icon">${icon === 'inbox' ? '📭' : '💬'}</div><div class="empty-text">${title || '—'}</div>${hint ? `<div class="empty-sub">${hint}</div>` : ''}</div>`;
}

function waInboxLoadingHtml() {
  if (waInboxLteMode()) {
    return '<div class="lte-wa-empty lte-wa-empty--compact"><div class="lte-wa-empty__icon"><span class="spinner-border spinner-border-sm text-success"></span></div></div>';
  }
  return '<div class="empty" style="padding:1rem"><span class="spinner"></span></div>';
}

function waInboxErrorHtml(msg) {
  if (waInboxLteMode()) {
    return `<div class="lte-wa-empty lte-wa-empty--compact"><div class="lte-wa-empty__icon" style="background:rgba(240,68,90,.12);border-color:rgba(240,68,90,.3);color:#ff8ca0"><i class="bi bi-exclamation-triangle"></i></div><div class="lte-wa-empty__title">Erro</div><div class="lte-wa-empty__hint">${esc(msg)}</div></div>`;
  }
  return `<div class="empty" style="padding:1rem">${esc(msg)}</div>`;
}

// ── WhatsApp Inbox (MVP) ─────────────────────────────────────────────────────
const WA_INBOX_QUICK_REPLIES = {
  welcome: 'Olá! Recebemos sua mensagem e vamos te atender agora.',
  details: 'Pode me enviar mais detalhes (condomínio, bloco e problema)?',
  checking: 'Perfeito. Vou verificar internamente e retorno em instantes.',
  done: 'Chamado concluído por aqui. Se precisar, estou à disposição!',
  thanks: 'Obrigado pelo contato!',
  schedule: 'Combinado — retorno com uma atualização em breve.',
  doc: 'Pode enviar uma foto ou documento (quando possível) para eu analisar melhor?',
  urgent: 'Entendido — estou tratando com prioridade.',
};

const WA_INBOX_QUICK_PRESETS = [
  ['welcome', 'Boas-vindas'],
  ['details', 'Pedir detalhes'],
  ['checking', 'Em verificação'],
  ['done', 'Concluir atendimento'],
  ['thanks', 'Agradecer contato'],
  ['schedule', 'Agendar retorno'],
  ['doc', 'Pedir foto/documento'],
  ['urgent', 'Prioridade / urgência'],
];

function waInboxQuickMap() {
  const m = { ...WA_INBOX_QUICK_REPLIES };
  for (const s of waInboxState.regrasSnippets || []) {
    if (s && s.key && s.text) {
      m[`sn_${s.key}`] = s.text;
    }
  }
  return m;
}

function waInboxRebuildQuickSelect() {
  const sel = document.getElementById('waQuickSelect');
  if (!sel) return;
  const m = waInboxQuickMap();
  let h = '<option value="">Respostas rápidas…</option>';
  for (const [k, lab] of WA_INBOX_QUICK_PRESETS) {
    if (m[k]) h += `<option value="${k}">${lab}</option>`;
  }
  for (const s of waInboxState.regrasSnippets || []) {
    if (s && s.key && s.text) {
      h += `<option value="sn_${s.key}">${esc(s.label || s.key)}</option>`;
    }
  }
  sel.innerHTML = h;
}

function waInboxQuickFromSelect(sel) {
  if (!sel) return;
  const k = sel.value;
  if (!k) return;
  const text = waInboxQuickMap()[k];
  if (text) waInboxQuickApply(text);
  sel.value = '';
}

function waInboxQuickApplyKey(key) {
  const text = waInboxQuickMap()[key];
  if (text) waInboxQuickApply(text);
}

let waInboxState = {
  loaded: false,
  loading: false,
  clientePanelLoading: false,
  pendingMediaFile: null,
  threads: [],
  selectedId: 0,
  selectedThread: null,
  refreshTimer: null,
  debounceTimer: null,
  lastRefreshAt: null,
  waSistemasAll: [],
  vinculoCtxDisponivel: false,
  regrasSnippets: [],
  regrasHorarioAberto: null,
};

function waInboxStatusLabel(s) {
  const m = {
    nova: 'Nova',
    em_andamento: 'Em andamento',
    aguardando_cliente: 'Aguardando cliente',
    resolvida: 'Resolvida',
    arquivada: 'Arquivada',
  };
  return m[s] || s || '—';
}

function waInboxFmtDate(v) {
  if (!v) return '—';
  const d = new Date(v.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return String(v).replace('T', ' ').slice(0, 16);
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  const mo = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}/${mo} ${hh}:${mm}`;
}

function waInboxFmtClock(d) {
  if (!(d instanceof Date) || Number.isNaN(d.getTime())) return '—';
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  const ss = String(d.getSeconds()).padStart(2, '0');
  return `${hh}:${mm}:${ss}`;
}

function waInboxRefreshInfo(syncOk = true) {
  const el = document.getElementById('waLastRefresh');
  const top = document.getElementById('waLastRefreshTop');
  const setText = (text) => {
    if (el) el.textContent = text;
    if (top) top.textContent = text;
  };
  if (!waInboxState.lastRefreshAt) {
    setText('Atualização: aguardando…');
    return;
  }
  const now = new Date();
  const diffSec = Math.max(0, Math.floor((now.getTime() - waInboxState.lastRefreshAt.getTime()) / 1000));
  const label = syncOk ? 'Atualização' : 'Última atualização';
  setText(`${label}: ${waInboxFmtClock(waInboxState.lastRefreshAt)} · há ${diffSec}s`);
}

function waInboxEscapeText(s) {
  return esc(String(s || '')).replace(/\n/g, '<br>');
}

function waInboxSetComposeEnabled(on) {
  const inp = document.getElementById('waComposeText');
  const btn = document.getElementById('waSendBtn');
  const owner = document.getElementById('waConversationOwner');
  const qsel = document.getElementById('waQuickSelect');
  const mediaBtn = document.getElementById('waMediaPickBtn');
  const mediaClear = document.getElementById('waMediaClearBtn');
  if (inp) inp.disabled = !on;
  if (btn) btn.disabled = !on;
  if (owner) owner.disabled = !on;
  if (qsel) qsel.disabled = !on;
  if (mediaBtn) mediaBtn.disabled = !on;
  if (mediaClear) mediaClear.disabled = !on;
  document.querySelectorAll('.wa-quick-chips .wa-quick-btn, .wa-quick-chips .lte-wa-chip').forEach((b) => { b.disabled = !on; });
  const hint = document.getElementById('waComposeHint');
  if (hint) {
    if (on) {
      hint.innerHTML = waInboxLteMode()
        ? '<i class="bi bi-keyboard me-1"></i>Enter envia · Shift+Enter nova linha · Anexo = legenda'
        : 'Enter envia texto · com 📎 Mídia, o texto vira legenda no WhatsApp · JPEG/PNG/WebP até 5 MB · PDF até 12 MB · Shift+Enter nova linha · J/K fila';
    } else {
      hint.innerHTML = waInboxLteMode()
        ? '<i class="bi bi-info-circle me-1"></i>Selecione uma conversa para responder'
        : 'Sem conversa selecionada';
    }
  }
}

function waInboxOnMediaInput(el) {
  const f = el?.files && el.files[0];
  if (!f) return;
  const ok = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
  if (!ok.includes(f.type)) {
    toast('Tipo não permitido. Use JPEG, PNG, WebP ou PDF.', 'err');
    el.value = '';
    return;
  }
  const max = f.type === 'application/pdf' ? 12 * 1024 * 1024 : 5 * 1024 * 1024;
  if (f.size > max) {
    toast('Ficheiro demasiado grande para este tipo.', 'err');
    el.value = '';
    return;
  }
  waInboxState.pendingMediaFile = f;
  waInboxUpdateMediaChip();
}

function waInboxClearAttachment() {
  waInboxState.pendingMediaFile = null;
  const el = document.getElementById('waMediaInput');
  if (el) el.value = '';
  waInboxUpdateMediaChip();
}

function waInboxUpdateMediaChip() {
  const row = document.getElementById('waComposeMediaRow');
  const chip = document.getElementById('waMediaChipText');
  const f = waInboxState.pendingMediaFile;
  if (!row || !chip) return;
  if (!f) {
    row.style.display = 'none';
    chip.textContent = '';
    return;
  }
  const kb = (f.size / 1024).toFixed(f.size > 102400 ? 0 : 1);
  chip.textContent = `${f.name} · ${kb} KB`;
  row.style.display = 'flex';
}

function waInboxMessageMediaHtml(m) {
  let blocks = '';
  let payload = null;
  try {
    payload = m.payload_json ? JSON.parse(m.payload_json) : null;
  } catch (e) {
    payload = null;
  }
  const mu = (m.media_url || '').trim();
  if (/^https?:\/\//i.test(mu)) {
    const pathPart = mu.split(/[?#]/)[0] || '';
    if (/\.(jpe?g|png|gif|webp)$/i.test(pathPart)) {
      blocks += `<a href="${esc(mu)}" target="_blank" rel="noopener noreferrer" class="wa-msg-img-wrap"><img class="wa-msg-img" src="${esc(mu)}" alt=""></a>`;
    } else {
      blocks += `<a class="wa-msg-doc-link" href="${esc(mu)}" target="_blank" rel="noopener noreferrer">📎 Abrir ficheiro</a>`;
    }
  }
  if (payload && payload.outbound) {
    const ob = payload.outbound;
    if (ob.kind === 'image') {
      blocks += '<div class="wa-msg-outbound-note">📷 Imagem enviada (pré-visualização indisponível)</div>';
    } else if (ob.kind === 'document') {
      const fn = esc(ob.orig_filename || 'documento.pdf');
      blocks += `<div class="wa-msg-outbound-note">📎 PDF enviado · ${fn}</div>`;
    }
  }
  return blocks;
}

function waInboxRenderThreads() {
  const list = document.getElementById('waThreadList');
  if (!list) return;
  const rows = waInboxState.threads || [];
  const badge = document.getElementById('waBadgeTotal');
  if (badge) badge.textContent = `${rows.length} conversa(s)`;
  const headSub = document.getElementById('waHeadSub');
  if (headSub) {
    const un = rows.reduce((acc, r) => acc + (parseInt(r.nao_lidas || 0, 10) || 0), 0);
    headSub.textContent = `${rows.length} conversa(s) · ${un} não lida(s)`;
  }
  if (!rows.length) {
    list.innerHTML = waInboxEmptyHtml('inbox', 'Sem conversas', 'Aguardando mensagens no webhook da Z-API.');
    return;
  }

  list.innerHTML = rows.map((r) => {
    const id = parseInt(r.id || 0, 10);
    const unread = parseInt(r.nao_lidas || 0, 10) || 0;
    const active = id === waInboxState.selectedId ? ' active' : '';
    const phone = r.telefone_e164 || '—';
    const name = r.nome_exibicao || `Contato ${phone}`;
    const preview = r.ultima_msg_preview || '';
    const status = r.status || 'nova';
    const ctxBits = [];
    if (r.condominio_nome) ctxBits.push(esc(String(r.condominio_nome)));
    if (r.sistema_codigo) ctxBits.push('Sistema #' + esc(String(r.sistema_codigo)));
    const ctxHtml = ctxBits.length ? `<div class="wa-thread-ctx">${ctxBits.join(' · ')}</div>` : '';
    const cliBadge = r.cliente_id ? '<span class="wa-pill wa-cli-pill" title="Cliente vinculado">Cliente</span>' : '';
    if (waInboxLteMode()) {
      return `<div class="wa-thread-item lte-wa-thread${active}" onclick="waInboxSelect(${id})">
        <div class="lte-wa-thread__top">
          <div class="wa-thread-name">${esc(name)}</div>
          <div class="wa-thread-time">${waInboxFmtDate(r.ultima_msg_em)}</div>
        </div>
        <div class="wa-thread-preview">${esc(preview || '—')}</div>
        <div class="lte-wa-thread__foot">
          <span class="wa-pill ${esc(status)}">${esc(waInboxStatusLabel(status))}</span>
          ${cliBadge}
          ${unread > 0 ? `<span class="wa-unread ms-auto">${unread}</span>` : ''}
        </div>
        ${ctxHtml}
      </div>`;
    }
    return `<div class="wa-thread-item${active}" onclick="waInboxSelect(${id})">
      <div class="wa-thread-top">
        <div class="wa-thread-name">${esc(name)}</div>
        <div class="wa-thread-time">${waInboxFmtDate(r.ultima_msg_em)}</div>
      </div>
      <div class="wa-thread-meta">
        <span class="wa-pill ${esc(status)}">${esc(waInboxStatusLabel(status))}</span>
        ${r.cliente_id ? `<span class="wa-pill wa-cli-pill" title="${esc(r.cliente_nome || 'Cliente vinculado')}">Cliente</span>` : ''}
        <span class="wa-thread-phone">${esc(phone)}</span>
        ${unread > 0 ? `<span class="wa-unread">${unread}</span>` : ''}
      </div>
      ${ctxHtml}
      <div class="wa-thread-preview">${esc(preview)}</div>
    </div>`;
  }).join('');
}

function waInboxSelectedIndex() {
  if (!waInboxState.selectedId) return -1;
  return waInboxState.threads.findIndex(t => parseInt(t.id || 0, 10) === waInboxState.selectedId);
}

function waInboxSelectRelative(delta) {
  if (!waInboxState.threads.length) return;
  const idx = waInboxSelectedIndex();
  const start = idx >= 0 ? idx : 0;
  let next = start + delta;
  if (next < 0) next = 0;
  if (next >= waInboxState.threads.length) next = waInboxState.threads.length - 1;
  const id = parseInt(waInboxState.threads[next]?.id || 0, 10);
  if (id > 0) waInboxSelect(id);
}

async function waInboxRefresh() {
  const list = document.getElementById('waThreadList');
  if (!list) return;
  waInboxState.loading = true;
  list.innerHTML = waInboxLoadingHtml();
  const q = document.getElementById('waFilterQ')?.value?.trim() || '';
  const status = document.getElementById('waFilterStatus')?.value || '';
  const owner = document.getElementById('waFilterOwner')?.value || '';
  const unreadOnly = document.getElementById('waFilterUnread')?.checked ? 1 : 0;
  const d = await api(
    `wa_inbox_threads&limit=120`
    + `${status ? `&status=${encodeURIComponent(status)}` : ''}`
    + `${owner ? `&owner_cliente_id=${encodeURIComponent(owner)}` : ''}`
    + `${unreadOnly ? '&only_unread=1' : ''}`
    + `${q ? `&q=${encodeURIComponent(q)}` : ''}`
  );
  waInboxState.loading = false;
  if (!d || d.error) {
    waInboxRefreshInfo(false);
    list.innerHTML = waInboxErrorHtml(d?.error || 'Erro ao carregar inbox');
    return;
  }
  waInboxState.lastRefreshAt = new Date();
  waInboxRefreshInfo(true);
  waInboxState.threads = d.threads || [];
  waInboxRenderThreads();
  waInboxRefreshStats();
  if (waInboxState.selectedId) {
    const exists = waInboxState.threads.some(t => parseInt(t.id || 0, 10) === waInboxState.selectedId);
    if (exists) {
      waInboxState.selectedThread = waInboxState.threads.find(t => parseInt(t.id || 0, 10) === waInboxState.selectedId) || null;
      waInboxBindSelectedMeta();
    } else {
      waInboxState.selectedId = 0;
      waInboxState.selectedThread = null;
      waInboxResetThreadPane();
    }
  } else if (waInboxState.threads.length) {
    waInboxSelect(parseInt(waInboxState.threads[0].id || 0, 10));
  }
}

function waInboxDebouncedRefresh() {
  clearTimeout(waInboxState.debounceTimer);
  waInboxState.debounceTimer = setTimeout(() => waInboxRefresh(), 260);
}

function waInboxBindSelectedMeta() {
  const t = waInboxState.selectedThread;
  const nameEl = document.getElementById('waContactName');
  const metaEl = document.getElementById('waContactMeta');
  const stSel = document.getElementById('waConversationStatus');
  const assunto = document.getElementById('waConversationAssunto');
  const ownerSel = document.getElementById('waConversationOwner');
  if (!t) return;
  if (nameEl) nameEl.textContent = t.nome_exibicao || `Contato ${t.telefone_e164 || ''}`;
  if (metaEl) metaEl.textContent = `${t.telefone_e164 || '—'} · Última mensagem: ${waInboxFmtDate(t.ultima_msg_em)}`;
  if (ownerSel) {
    waInboxPopulateOwners();
    ownerSel.value = t.owner_cliente_id ? String(t.owner_cliente_id) : '';
    ownerSel.disabled = false;
  }
  if (stSel) { stSel.disabled = false; stSel.value = t.status || 'nova'; }
  if (assunto) { assunto.disabled = false; assunto.value = t.assunto || ''; }
  waInboxSetComposeEnabled(true);
}

function waInboxResetThreadPane() {
  const msg = document.getElementById('waMessages');
  if (msg) {
    msg.innerHTML = waInboxEmptyHtml('chat-left-text', 'Nenhuma conversa aberta', 'Clique numa conversa na coluna <strong>Fila</strong> para ver mensagens e responder.', false, true);
  }
  const nameEl = document.getElementById('waContactName');
  const metaEl = document.getElementById('waContactMeta');
  const stSel = document.getElementById('waConversationStatus');
  const assunto = document.getElementById('waConversationAssunto');
  const ownerSel = document.getElementById('waConversationOwner');
  if (nameEl) nameEl.textContent = 'Selecione uma conversa';
  if (metaEl) metaEl.textContent = waInboxLteMode() ? 'Escolha um contacto na fila à esquerda' : '—';
  if (ownerSel) { ownerSel.disabled = true; ownerSel.value = ''; }
  if (stSel) { stSel.disabled = true; stSel.value = 'nova'; }
  if (assunto) { assunto.disabled = true; assunto.value = ''; }
  waInboxSetComposeEnabled(false);
  waInboxClearAttachment();
  waInboxClearClientePanel();
}

function waInboxClearClientePanel() {
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  const badge = document.getElementById('waClientBadge');
  if (ph) {
    ph.style.display = '';
    if (waInboxLteMode()) {
      ph.innerHTML = '<div class="lte-wa-empty__icon lte-wa-empty__icon--wa"><i class="bi bi-person-plus"></i></div><div class="lte-wa-empty__hint">Ao selecionar uma conversa, consulte ou cadastre o contacto como cliente AquaIOT.</div>';
      ph.className = 'wa-client-placeholder lte-wa-empty lte-wa-empty--compact';
    } else {
      ph.className = 'wa-client-placeholder';
      ph.textContent = 'Selecione uma conversa para consultar ou cadastrar o contacto como cliente.';
    }
  }
  if (wrap) wrap.style.display = 'none';
  if (badge) { badge.textContent = '—'; badge.classList.remove('ok'); }
  ['wc_id','wc_nome','wc_email','wc_senha','wc_tel','wc_whatsapp','wc_cep','wc_logradouro','wc_numero','wc_complemento','wc_bairro','wc_cidade','wc_estado'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) { el.value = ''; el.disabled = true; }
  });
  const linkSel = document.getElementById('waClienteLinkSelect');
  const linkBtn = document.getElementById('waClienteLinkBtn');
  const saveBtn = document.getElementById('waClienteSaveBtn');
  const unlinkBtn = document.getElementById('waClienteUnlinkBtn');
  const cepBtn = document.getElementById('waCepBtn');
  if (linkSel) { linkSel.disabled = true; linkSel.value = ''; }
  if (linkBtn) linkBtn.disabled = true;
  if (saveBtn) saveBtn.disabled = true;
  if (unlinkBtn) unlinkBtn.disabled = true;
  if (cepBtn) cepBtn.disabled = true;
  const sr = document.getElementById('wc_senha_req');
  if (sr) sr.style.display = '';
  waInboxState.waSistemasAll = [];
  waInboxState.vinculoCtxDisponivel = false;
  const ctxRow = document.getElementById('waClientCtxRow');
  const ctxDetails = document.getElementById('waClientCtxDetails');
  if (ctxRow) ctxRow.style.display = 'none';
  if (ctxDetails) ctxDetails.style.display = 'none';
  const vpcC = document.getElementById('waVpcCondominio');
  const vpcS = document.getElementById('waVpcSistema');
  if (vpcC) { vpcC.innerHTML = '<option value="">— Nenhum —</option>'; vpcC.disabled = true; vpcC.value = ''; }
  if (vpcS) { vpcS.innerHTML = '<option value="">— Nenhum —</option>'; vpcS.disabled = true; vpcS.value = ''; }
  const vpcSv = document.getElementById('waVpcSaveBtn');
  const vpcCl = document.getElementById('waVpcClearBtn');
  if (vpcSv) vpcSv.disabled = true;
  if (vpcCl) vpcCl.disabled = true;
}

function waInboxVpcOnCondominioChange(preferSistema) {
  const sisSel = document.getElementById('waVpcSistema');
  const condoSel = document.getElementById('waVpcCondominio');
  if (!sisSel) return;
  const condoId = parseInt(condoSel?.value || '0', 10);
  const prev = preferSistema != null && preferSistema !== ''
    ? String(preferSistema)
    : (sisSel.value || '');
  const all = waInboxState.waSistemasAll || [];
  const list = condoId > 0 ? all.filter(s => parseInt(String(s.condominio_id || 0), 10) === condoId) : all;
  sisSel.innerHTML = '<option value="">— Nenhum —</option>'
    + list.map(s => `<option value="${s.sistema_codigo}">${esc(s.label || ('#' + s.sistema_codigo))}</option>`).join('');
  const pick = prev && list.some(s => String(s.sistema_codigo) === prev) ? prev : '';
  sisSel.value = pick;
}

function waInboxFillVpcPanel(d) {
  const row = document.getElementById('waClientCtxRow');
  const ctxDetails = document.getElementById('waClientCtxDetails');
  const condoSel = document.getElementById('waVpcCondominio');
  const sisSel = document.getElementById('waVpcSistema');
  const saveBtn = document.getElementById('waVpcSaveBtn');
  const clearBtn = document.getElementById('waVpcClearBtn');
  const hint = document.getElementById('waVpcHint');
  const hasCliente = !!(d?.cliente && d.cliente.id);
  waInboxState.waSistemasAll = Array.isArray(d?.sistemas) ? d.sistemas : [];
  waInboxState.vinculoCtxDisponivel = !!d?.vinculo_ctx_disponivel;
  if (!row || !condoSel || !sisSel) return;
  if (!hasCliente) {
    if (ctxDetails) ctxDetails.style.display = 'none';
    return;
  }
  if (ctxDetails) ctxDetails.style.display = '';
  row.style.display = '';
  const condos = d.condominios || [];
  const curC = d.conversa && d.conversa.condominio_id != null ? String(d.conversa.condominio_id) : '';
  condoSel.innerHTML = '<option value="">— Nenhum —</option>'
    + condos.map(c => `<option value="${c.id}">${esc(c.nome || '')}</option>`).join('');
  condoSel.value = condos.some(x => String(x.id) === curC) ? curC : '';
  condoSel.disabled = false;
  const curS = d.contato && d.contato.sistema_codigo != null ? String(d.contato.sistema_codigo) : '';
  waInboxVpcOnCondominioChange(curS || undefined);
  sisSel.disabled = false;
  const ok = waInboxState.vinculoCtxDisponivel;
  if (saveBtn) saveBtn.disabled = !ok;
  if (clearBtn) clearBtn.disabled = !ok;
  if (hint) {
    hint.textContent = ok
      ? 'Os sistemas listados respeitam o condomínio escolhido.'
      : 'Execute no MySQL: deploy/sql/wa-inbox-conversa-vinculo.sql para gravar condomínio na conversa.';
  }
}

async function waInboxSaveVinculo() {
  const convId = waInboxState.selectedId;
  if (!convId || !waInboxState.vinculoCtxDisponivel) return;
  const c = parseInt(document.getElementById('waVpcCondominio')?.value || '0', 10);
  const s = parseInt(document.getElementById('waVpcSistema')?.value || '0', 10);
  const body = { conversation_id: convId };
  body.condominio_id = c > 0 ? c : '';
  body.sistema_codigo = s > 0 ? s : '';
  const r = await post('wa_inbox_conversation_vinculo', body);
  if (!r || r.error) {
    toast(r?.error || 'Erro ao guardar vínculo', 'err');
    return;
  }
  toast('Vínculo atualizado', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxClearVinculo() {
  const convId = waInboxState.selectedId;
  if (!convId || !waInboxState.vinculoCtxDisponivel) return;
  if (!confirm('Remover condomínio e sistema desta conversa?')) return;
  const r = await post('wa_inbox_conversation_vinculo', { conversation_id: convId, condominio_id: '', sistema_codigo: '' });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao limpar', 'err');
    return;
  }
  toast('Vínculo removido', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

function waInboxFillClienteLinkSelect() {
  const sel = document.getElementById('waClienteLinkSelect');
  if (!sel) return;
  const rows = (clientes || []).filter(c => !c.admin).slice().sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || ''), 'pt'));
  const cur = sel.value || '';
  sel.innerHTML = '<option value="">Vincular cliente existente…</option>'
    + rows.map(c => `<option value="${c.id}">${esc(c.nome || '')} · ${esc(c.email || '')}</option>`).join('');
  sel.value = cur;
}

function waInboxApplyClientePanel(d) {
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  const badge = document.getElementById('waClientBadge');
  const contato = d?.contato || {};
  const c = d?.cliente;
  waInboxFillClienteLinkSelect();
  if (ph) ph.style.display = 'none';
  if (wrap) wrap.style.display = '';
  if (badge) {
    if (c && c.id) {
      badge.textContent = 'Vinculado';
      badge.classList.add('ok');
    } else {
      badge.textContent = 'Sem cliente';
      badge.classList.remove('ok');
    }
  }
  const setv = (id, v, dis) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.value = v != null ? String(v) : '';
    el.disabled = !!dis;
  };
  const phone = contato.telefone_e164 || '';
  const nomeHint = contato.nome_exibicao || '';
  if (c && c.id) {
    setv('wc_id', c.id, true);
    setv('wc_nome', c.nome || '', false);
    setv('wc_email', c.email || '', true);
    setv('wc_senha', '', false);
    setv('wc_tel', c.telefone || '', false);
    const wa = (c.telefone_whatsapp != null && String(c.telefone_whatsapp) !== '') ? String(c.telefone_whatsapp) : '';
    setv('wc_whatsapp', wa, false);
    setv('wc_cep', c.cep ? formatCep(String(c.cep)) : '', false);
    setv('wc_logradouro', c.logradouro || '', false);
    setv('wc_numero', c.numero || '', false);
    setv('wc_complemento', c.complemento || '', false);
    setv('wc_bairro', c.bairro || '', false);
    setv('wc_cidade', c.cidade || '', false);
    setv('wc_estado', c.estado || '', false);
    const sr = document.getElementById('wc_senha_req');
    if (sr) sr.style.display = 'none';
  } else {
    setv('wc_id', '', true);
    setv('wc_nome', nomeHint, false);
    setv('wc_email', '', false);
    setv('wc_senha', '', false);
    setv('wc_tel', phone, false);
    setv('wc_whatsapp', phone.replace(/\D/g, '') || '', false);
    setv('wc_cep', '', false);
    setv('wc_logradouro', '', false);
    setv('wc_numero', '', false);
    setv('wc_complemento', '', false);
    setv('wc_bairro', '', false);
    setv('wc_cidade', '', false);
    setv('wc_estado', '', false);
    const sr = document.getElementById('wc_senha_req');
    if (sr) sr.style.display = '';
  }
  const linkSel = document.getElementById('waClienteLinkSelect');
  const linkBtn = document.getElementById('waClienteLinkBtn');
  const saveBtn = document.getElementById('waClienteSaveBtn');
  const unlinkBtn = document.getElementById('waClienteUnlinkBtn');
  const cepBtn = document.getElementById('waCepBtn');
  const hasCliente = !!(c && c.id);
  if (linkSel) linkSel.disabled = hasCliente;
  if (linkBtn) linkBtn.disabled = hasCliente;
  if (saveBtn) saveBtn.disabled = false;
  if (unlinkBtn) unlinkBtn.disabled = !hasCliente;
  if (cepBtn) cepBtn.disabled = false;
  waInboxFillVpcPanel(d);
}

async function waInboxFetchClientePanel(conversationId) {
  const id = parseInt(conversationId || 0, 10);
  if (!id) return;
  waInboxState.clientePanelLoading = true;
  const ph = document.getElementById('waClientPlaceholder');
  const wrap = document.getElementById('waClientFormWrap');
  if (ph && waInboxState.selectedId === id) {
    ph.style.display = '';
    ph.textContent = 'A carregar ficha do cliente…';
  }
  if (wrap) wrap.style.display = 'none';
  const d = await api(`wa_inbox_contato_cliente&conversation_id=${id}`);
  waInboxState.clientePanelLoading = false;
  if (waInboxState.selectedId !== id) return;
  if (!d || d.error) {
    if (ph) {
      ph.style.display = '';
      ph.textContent = d?.error || 'Erro ao carregar dados do cliente';
    }
    return;
  }
  waInboxApplyClientePanel(d);
}

async function waInboxSaveClientePanel() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  const get = i => document.getElementById(i)?.value.trim() || '';
  const cid = parseInt(get('wc_id') || '0', 10);
  const nome = get('wc_nome');
  const email = get('wc_email');
  const senha = get('wc_senha');
  const telefone = get('wc_tel');
  const cep = get('wc_cep').replace(/\D/g, '');
  const logradouro = get('wc_logradouro');
  const numero = get('wc_numero');
  const bairro = get('wc_bairro');
  const cidade = get('wc_cidade');
  const estado = get('wc_estado').toUpperCase();
  const complemento = get('wc_complemento');
  const telefone_whatsapp = get('wc_whatsapp');
  if (!nome || !telefone || !cep || !logradouro || !numero || !bairro || !cidade || !estado) {
    toast('Preencha todos os campos obrigatórios (*)', 'err');
    return;
  }
  if (!(cid > 0)) {
    if (!email) {
      toast('Email é obrigatório para novo cliente', 'err');
      return;
    }
    if (!senha || senha.length < 8) {
      toast('Senha com pelo menos 8 caracteres é obrigatória para novo cliente', 'err');
      return;
    }
  }
  const btn = document.getElementById('waClienteSaveBtn');
  if (btn) { btn.disabled = true; btn.textContent = 'A guardar…'; }
  try {
    if (cid > 0) {
      const body = {
        id: cid,
        nome,
        telefone,
        cep,
        logradouro,
        numero,
        complemento,
        bairro,
        cidade,
        estado,
        telefone_whatsapp,
      };
      if (senha) body.senha = senha;
      const r = await post('admin_editar_cliente', body);
      if (!r || r.error) {
        toast(r?.error || 'Erro ao atualizar cliente', 'err');
        return;
      }
      toast('Cliente atualizado', 'ok');
      await loadClientes();
      await waInboxFetchClientePanel(convId);
      await waInboxRefresh();
      return;
    }
    const r = await post('wa_inbox_contato_criar_cliente', {
      conversation_id: convId,
      nome,
      email,
      senha,
      telefone,
      cep,
      logradouro,
      numero,
      complemento,
      bairro,
      cidade,
      estado,
      telefone_whatsapp,
    });
    if (!r || r.error) {
      toast(r?.error || 'Erro ao criar cliente', 'err');
      return;
    }
    toast('Cliente criado e vinculado ao contacto', 'ok');
    await loadClientes();
    await waInboxFetchClientePanel(convId);
    await waInboxRefresh();
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Guardar cliente'; }
  }
}

async function waInboxLinkCliente() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  const sel = document.getElementById('waClienteLinkSelect');
  const clienteId = parseInt(sel?.value || '0', 10);
  if (!clienteId) {
    toast('Escolha um cliente na lista', 'err');
    return;
  }
  const r = await post('wa_inbox_contato_link', { conversation_id: convId, cliente_id: clienteId });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao vincular', 'err');
    return;
  }
  toast('Contacto vinculado ao cliente', 'ok');
  await loadClientes();
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxUnlinkCliente() {
  const convId = waInboxState.selectedId;
  if (!convId) return;
  if (!confirm('Desvincular este contacto WhatsApp do cliente na base de dados?')) return;
  const r = await post('wa_inbox_contato_unlink', { conversation_id: convId });
  if (!r || r.error) {
    toast(r?.error || 'Erro ao desvincular', 'err');
    return;
  }
  toast('Vínculo removido', 'ok');
  await waInboxFetchClientePanel(convId);
  await waInboxRefresh();
}

async function waInboxBuscarCep() {
  const raw = document.getElementById('wc_cep')?.value || '';
  const cep = raw.replace(/\D/g, '');
  if (cep.length !== 8) {
    toast('CEP com 8 dígitos', 'err');
    return;
  }
  const d = await api(`buscar_cep&cep=${cep}`);
  if (d.error) {
    toast(d.error, 'err');
    return;
  }
  const lg = document.getElementById('wc_logradouro');
  const br = document.getElementById('wc_bairro');
  const cd = document.getElementById('wc_cidade');
  const uf = document.getElementById('wc_estado');
  if (lg) lg.value = d.logradouro || '';
  if (br) br.value = d.bairro || '';
  if (cd) cd.value = d.localidade || '';
  if (uf) uf.value = d.uf || '';
  document.getElementById('wc_numero')?.focus();
}

async function waInboxSelect(conversationId) {
  const id = parseInt(conversationId || 0, 10);
  if (!id) return;
  const prevId = waInboxState.selectedId;
  waInboxState.selectedId = id;
  if (prevId !== id) waInboxClearAttachment();
  waInboxState.selectedThread = waInboxState.threads.find(t => parseInt(t.id || 0, 10) === id) || null;
  waInboxRenderThreads();
  waInboxBindSelectedMeta();
  waInboxFetchClientePanel(id);

  const box = document.getElementById('waMessages');
  if (box) box.innerHTML = waInboxLoadingHtml();
  const d = await api(`wa_inbox_messages&conversation_id=${id}&limit=200`);
  if (!d || d.error) {
    if (box) box.innerHTML = waInboxErrorHtml(d?.error || 'Erro ao carregar mensagens');
    return;
  }
  const rows = d.messages || [];
  if (!rows.length) {
    if (box) box.innerHTML = waInboxEmptyHtml('chat-dots', 'Sem mensagens', 'Esta conversa ainda não tem histórico.', false, true);
    return;
  }
  if (box) {
    box.innerHTML = rows.map((m) => {
      const dir = m.direcao === 'out' ? 'out' : 'in';
      const status = m.status ? `<span>${esc(m.status)}</span>` : '';
      const err = m.erro ? `<span class="wa-msg-failed">${esc(m.erro)}</span>` : '';
      const text = waInboxEscapeText(m.corpo || '');
      const mediaBlock = waInboxMessageMediaHtml(m);
      const author = dir === 'out' && m.autor_nome
        ? `<div class="wa-msg-author">${esc(m.autor_nome)}</div>`
        : '';
      const autoTag = dir === 'out' && m.origem === 'auto' ? '<span class="wa-msg-auto">regra</span> ' : '';
      return `<div class="wa-msg ${dir}">
        ${author}
        ${mediaBlock}
        <div class="wa-msg-text">${text}</div>
        <div class="wa-msg-meta">
          ${autoTag}<span>${waInboxFmtDate(m.criada_em || m.enviada_em)}</span>
          ${status}
          ${err}
        </div>
      </div>`;
    }).join('');
    box.scrollTop = box.scrollHeight;
  }
  const ta = document.getElementById('waComposeText');
  if (ta) ta.focus();
}

async function waInboxSend() {
  const id = waInboxState.selectedId;
  if (!id) return;
  const ta = document.getElementById('waComposeText');
  const btn = document.getElementById('waSendBtn');
  const text = ta?.value?.trim() || '';
  const file = waInboxState.pendingMediaFile;
  if (!file && !text) return;
  if (btn) { btn.disabled = true; btn.textContent = 'Enviando…'; }
  try {
    if (file) {
      const fd = new FormData();
      fd.append('conversation_id', String(id));
      fd.append('caption', text);
      fd.append('file', file, file.name);
      const r = await fetch('api/?action=wa_inbox_send_media', {
        method: 'POST',
        credentials: 'include',
        cache: 'no-store',
        headers: { 'X-CSRF-Token': _csrfToken },
        body: fd,
      });
      let j = {};
      try {
        j = await r.json();
      } catch (e) {
        j = {};
      }
      if (!r.ok || j.error || j.ok === false) {
        toast(j.error || 'Falha ao enviar mídia', 'err');
        return;
      }
      waInboxClearAttachment();
      if (ta) ta.value = '';
      toast('Mídia enviada', 'ok');
    } else {
      const d = await post('wa_inbox_send', { conversation_id: id, message: text });
      if (!d || d.error || d.ok === false) {
        toast(d?.error || 'Falha ao enviar mensagem', 'err');
        return;
      }
      if (ta) ta.value = '';
    }
    await waInboxSelect(id);
    await waInboxRefresh();
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Enviar'; }
  }
}

async function waInboxUpdateConversation() {
  const id = waInboxState.selectedId;
  if (!id) return;
  const status = document.getElementById('waConversationStatus')?.value || '';
  const assunto = document.getElementById('waConversationAssunto')?.value || '';
  const ownerRaw = document.getElementById('waConversationOwner')?.value || '';
  const owner = ownerRaw !== '' ? parseInt(ownerRaw, 10) : 0;
  const d = await post('wa_inbox_conversation_update', { conversation_id: id, status, assunto, owner_cliente_id: owner });
  if (!d || d.error) {
    toast(d?.error || 'Falha ao atualizar conversa', 'err');
    return;
  }
  await waInboxRefresh();
}

function waInboxPopulateOwners() {
  const rows = (clientes || []).filter(c => !!c.admin && !!c.ativo);
  const fill = (selId, defaultLabel, keepCurrent = true) => {
    const sel = document.getElementById(selId);
    if (!sel) return;
    const cur = keepCurrent ? (sel.value || '') : '';
    sel.innerHTML = `<option value="">${defaultLabel}</option>` + rows.map(r => `<option value="${r.id}">${esc(r.nome || ('Admin #' + r.id))}</option>`).join('');
    if (keepCurrent) sel.value = cur;
  };
  fill('waConversationOwner', 'Sem responsável');
  fill('waFilterOwner', 'Todos responsáveis');
}

async function waInboxRefreshStats() {
  const d = await api('wa_inbox_stats');
  if (!d || d.error) return;
  const s = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  s('waKpiAbertas', d.abertas ?? 0);
  s('waKpiNaoLidas', d.nao_lidas ?? 0);
  s('waKpiAguardando', d.aguardando_cliente ?? 0);
  s('waKpiSla', d.avg_first_response_h != null ? Number(d.avg_first_response_h).toFixed(2) : '—');
}

function waInboxQuickApply(text) {
  const ta = document.getElementById('waComposeText');
  if (!ta || ta.disabled) return;
  const t = (text || '').trim();
  if (!t) return;
  if (ta.value.trim() === '') ta.value = t;
  else ta.value = `${ta.value.trim()}\n${t}`;
  ta.focus();
}

function waInboxTrySendFromShortcut() {
  if (!waInboxTabVisible()) return false;
  if (!waInboxState.selectedId) return false;
  waInboxSend();
  return true;
}

function waInboxGlobalKeydown(ev) {
  if (!waInboxTabVisible()) return;
  const target = ev.target;
  const tag = target?.tagName?.toLowerCase?.() || '';
  const isInput = tag === 'input' || tag === 'textarea' || tag === 'select';

  // Ctrl/Cmd+Enter: enviar mesmo fora do textarea
  if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
    ev.preventDefault();
    waInboxTrySendFromShortcut();
    return;
  }

  // Alt+R: refresh manual rápido
  if (ev.altKey && (ev.key === 'r' || ev.key === 'R')) {
    ev.preventDefault();
    waInboxRefresh();
    return;
  }

  // J/K: navegação de fila (somente fora de campos)
  if (!isInput && !ev.ctrlKey && !ev.metaKey && !ev.altKey) {
    if (ev.key === 'j' || ev.key === 'J') {
      ev.preventDefault();
      waInboxSelectRelative(1);
      return;
    }
    if (ev.key === 'k' || ev.key === 'K') {
      ev.preventDefault();
      waInboxSelectRelative(-1);
      return;
    }
  }
}

function waInboxRefreshBadge() {
  api('wa_inbox_threads&limit=80').then((d) => {
    if (!d || d.error) return;
    const rows = d.threads || [];
    const unread = rows.reduce((acc, r) => acc + (parseInt(r.nao_lidas || 0, 10) || 0), 0);
    const badge = document.getElementById('sbBadgeWhatsapp');
    if (badge) {
      badge.style.display = unread > 0 ? '' : 'none';
      badge.textContent = unread > 99 ? '99+' : String(unread);
    }
  }).catch(() => {});
}

function waInboxRulesSnippetHtml() {
  return `<div class="wa-sn-block">
    <div class="wa-sn-fields">
      <input type="text" class="wa-sn-k" maxlength="32" placeholder="chave">
      <input type="text" class="wa-sn-l" maxlength="80" placeholder="rótulo no menu">
    </div>
    <textarea class="wa-sn-t" rows="2" maxlength="2000" placeholder="Texto ao aplicar"></textarea>
  </div>`;
}

function waInboxRulesAddSnippetRow(data) {
  const mount = document.getElementById('waRulesSnippetsMount');
  if (!mount) return;
  const wrap = document.createElement('div');
  wrap.innerHTML = waInboxRulesSnippetHtml().trim();
  const block = wrap.firstElementChild;
  mount.appendChild(block);
  if (data) {
    block.querySelector('.wa-sn-k').value = data.key || '';
    block.querySelector('.wa-sn-l').value = data.label || '';
    block.querySelector('.wa-sn-t').value = data.text || '';
  }
}

function waInboxRulesClearSnippetRows() {
  const mount = document.getElementById('waRulesSnippetsMount');
  if (mount) mount.innerHTML = '';
}

function waInboxGatherSnippets() {
  const out = [];
  document.querySelectorAll('#waRulesSnippetsMount .wa-sn-block').forEach((w) => {
    const k = (w.querySelector('.wa-sn-k')?.value || '').trim().toLowerCase().replace(/[^a-z0-9_]/g, '');
    const label = (w.querySelector('.wa-sn-l')?.value || '').trim();
    const text = (w.querySelector('.wa-sn-t')?.value || '').trim();
    if (!k && !text) return;
    if (!k || !text) return;
    out.push({ key: k, label: label || k, text });
  });
  return out;
}

function waInboxRulesApplyBadge() {
  const badges = [
    document.getElementById('waRulesHorarioBadge'),
    document.getElementById('waRulesHorarioBadgeModal'),
  ].filter(Boolean);
  if (!badges.length) return;
  const r = waInboxState.regrasHorarioAberto;
  const text = r === null ? '—' : (r ? 'Aberto' : 'Fechado');
  badges.forEach((el) => {
    el.textContent = text;
    el.classList.remove('wa-rules-badge--open', 'wa-rules-badge--closed');
    if (r === null) return;
    el.classList.toggle('wa-rules-badge--open', r);
    el.classList.toggle('wa-rules-badge--closed', !r);
  });
}

async function waInboxLoadRegras() {
  const d = await api('wa_inbox_regras_get');
  if (!d || d.error) return;
  const rg = d.regras || {};
  waInboxState.regrasSnippets = Array.isArray(rg.snippets) ? rg.snippets : [];
  waInboxState.regrasHorarioAberto = typeof d.horario_aberto_agora === 'boolean' ? d.horario_aberto_agora : null;
  waInboxRulesApplyBadge();
  const tzSel = document.getElementById('waRulesTz');
  if (tzSel) {
    const tzs = d.timezones || ['America/Sao_Paulo'];
    tzSel.innerHTML = tzs.map((z) => `<option value="${esc(z)}">${esc(z)}</option>`).join('');
    tzSel.value = rg.timezone || tzs[0];
  }
  const hEn = document.getElementById('waRulesHorarioEnabled');
  if (hEn) hEn.checked = !!rg.horario_enabled;
  const wk = document.getElementById('waRulesWeekdaysOnly');
  if (wk) wk.checked = rg.weekdays_only !== false;
  const ini = document.getElementById('waRulesIni');
  const fim = document.getElementById('waRulesFim');
  if (ini) ini.value = (rg.hora_inicio || '09:00').length === 5 ? rg.hora_inicio : '09:00';
  if (fim) fim.value = (rg.hora_fim || '18:00').length === 5 ? rg.hora_fim : '18:00';
  const out = document.getElementById('waRulesOutside');
  if (out) out.value = rg.outside_message || '';
  const cd = document.getElementById('waRulesCooldown');
  if (cd) cd.value = String(rg.outside_cooldown_min != null ? rg.outside_cooldown_min : 360);
  const we = document.getElementById('waRulesWelcomeEnabled');
  if (we) we.checked = !!rg.welcome_enabled;
  const wt = document.getElementById('waRulesWelcome');
  if (wt) wt.value = rg.welcome_message || '';
  waInboxRulesClearSnippetRows();
  const sn = waInboxState.regrasSnippets;
  if (sn.length) {
    sn.forEach((s) => waInboxRulesAddSnippetRow(s));
  } else {
    waInboxRulesAddSnippetRow(null);
  }
}

async function waInboxRulesSave() {
  const btn = document.getElementById('waRulesSaveBtn');
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>A guardar…';
  }
  try {
    const ini = (document.getElementById('waRulesIni')?.value || '09:00').slice(0, 5);
    const fim = (document.getElementById('waRulesFim')?.value || '18:00').slice(0, 5);
    const regras = {
      horario_enabled: !!document.getElementById('waRulesHorarioEnabled')?.checked,
      weekdays_only: !!document.getElementById('waRulesWeekdaysOnly')?.checked,
      timezone: document.getElementById('waRulesTz')?.value || 'America/Sao_Paulo',
      hora_inicio: ini,
      hora_fim: fim,
      outside_message: document.getElementById('waRulesOutside')?.value || '',
      outside_cooldown_min: parseInt(document.getElementById('waRulesCooldown')?.value || '360', 10),
      welcome_enabled: !!document.getElementById('waRulesWelcomeEnabled')?.checked,
      welcome_message: document.getElementById('waRulesWelcome')?.value || '',
      snippets: waInboxGatherSnippets(),
    };
    const r = await post('wa_inbox_regras_save', { regras });
    if (!r || r.error) {
      toast(r?.error || 'Erro ao guardar regras', 'err');
      return;
    }
    toast('Regras guardadas', 'ok');
    waInboxState.regrasSnippets = r.regras?.snippets || [];
    waInboxState.regrasHorarioAberto = typeof r.horario_aberto_agora === 'boolean' ? r.horario_aberto_agora : null;
    waInboxRulesApplyBadge();
    waInboxRebuildQuickSelect();
    if (window.LteWa?.closeRules) window.LteWa.closeRules();
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar regras';
    }
  }
}

async function waInboxEnsureLoaded() {
  if (waInboxState.loaded) return;
  waInboxState.loaded = true;
  if (!Array.isArray(clientes) || !clientes.length) {
    try {
      await loadClientes();
    } catch (e) {}
  }
  waInboxPopulateOwners();
  waInboxFillClienteLinkSelect();
  await waInboxLoadRegras();
  waInboxRebuildQuickSelect();
  waInboxRefreshInfo(false);
  waInboxRefresh();
  if (waInboxState.refreshTimer) clearInterval(waInboxState.refreshTimer);
  waInboxState.refreshTimer = setInterval(() => {
    if (waInboxTabVisible()) waInboxRefresh();
    else waInboxRefreshInfo(false);
  }, 15000);
  setInterval(() => {
    if (waInboxTabVisible()) waInboxRefreshInfo(true);
  }, 1000);
  const ta = document.getElementById('waComposeText');
  if (ta) {
    ta.addEventListener('keydown', (ev) => {
      if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
        ev.preventDefault();
        waInboxSend();
        return;
      }
      if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        waInboxSend();
      }
    });
  }
  if (!window.__waInboxKeybindAttached) {
    window.addEventListener('keydown', waInboxGlobalKeydown);
    window.__waInboxKeybindAttached = true;
  }
  const wcCep = document.getElementById('wc_cep');
  if (wcCep && !wcCep.dataset.waFmtBound) {
    wcCep.dataset.waFmtBound = '1';
    wcCep.addEventListener('input', function () {
      this.value = formatCep(this.value);
      if (this.value.replace(/\D/g, '').length === 8) waInboxBuscarCep();
    });
  }
  const waVpcC = document.getElementById('waVpcCondominio');
  if (waVpcC && !waVpcC.dataset.waBound) {
    waVpcC.dataset.waBound = '1';
    waVpcC.addEventListener('change', () => waInboxVpcOnCondominioChange());
  }
}
