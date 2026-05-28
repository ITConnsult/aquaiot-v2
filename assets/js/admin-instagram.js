/**
 * AquaIOT — Instagram Marketing (admin)
 */
let igPostsCache = [];
let igSugestoesCache = [];
let igInited = false;
let igLastOAuthErr = '';

const IG_ESTADO_LABEL = {
  rascunho: 'Rascunho',
  sugestoes_ia: 'Sugestões IA',
  em_revisao: 'Em revisão',
  aprovado: 'Aprovado',
  agendado: 'Agendado',
  publicando: 'Publicando',
  publicado: 'Publicado',
  falha: 'Falha',
};

const IG_ESTADOS_EDITAVEIS = ['rascunho', 'sugestoes_ia', 'em_revisao'];

function igPostEstadoAtual() {
  return document.getElementById('igPostEstado')?.value || 'rascunho';
}

function igSetPostEstado(estado) {
  const el = document.getElementById('igPostEstado');
  if (el) el.value = estado || 'rascunho';
}

function igSetPublishing(on, msg) {
  const card = document.getElementById('igEditorCard');
  const overlay = document.getElementById('igPublishingOverlay');
  const msgEl = document.getElementById('igPublishingMsg');
  if (card) card.classList.toggle('ig-is-publishing', !!on);
  if (overlay) overlay.style.display = on ? 'flex' : 'none';
  if (msgEl && msg) msgEl.textContent = msg;
  document.querySelectorAll('.ig-publish-action').forEach((btn) => { btn.disabled = !!on; });
}

async function igSalvarSeEditavel() {
  if (!IG_ESTADOS_EDITAVEIS.includes(igPostEstadoAtual())) return true;
  const r = await post('ig_post_salvar', {
    id: parseInt(document.getElementById('igPostId').value, 10) || 0,
    briefing: document.getElementById('igBriefing').value.trim(),
    legenda: document.getElementById('igLegenda').value.trim(),
    hashtags: document.getElementById('igHashtags').value.trim(),
  });
  if (r.error) {
    toast(r.error, 'err');
    return false;
  }
  if (r.id) document.getElementById('igPostId').value = r.id;
  if (r.ok && document.getElementById('igLegenda').value.trim()) igSetPostEstado('em_revisao');
  return true;
}

function igOAuthParams() {
  const fromSearch = new URLSearchParams(location.search);
  if (fromSearch.get('oauth_ok') || fromSearch.get('oauth_err')) return fromSearch;
  const hash = (location.hash || '').replace(/^#/, '');
  const qi = hash.indexOf('?');
  if (qi >= 0) return new URLSearchParams(hash.slice(qi + 1));
  return fromSearch;
}

function igInit() {
  if (igInited) {
    igLoadConta();
    igLoadPosts();
    return;
  }
  igInited = true;
  const params = igOAuthParams();
  if (params.get('oauth_ok') === '1') toast('Conta Instagram conectada com sucesso', 'ok');
  if (params.get('oauth_err')) {
    igLastOAuthErr = decodeURIComponent(params.get('oauth_err'));
    toast(igLastOAuthErr, 'err');
  }
  if (params.get('oauth_ok') || params.get('oauth_err')) {
    history.replaceState(null, '', location.pathname + '#instagram');
  }
  if ((location.hash || '').startsWith('#instagram')) switchTab('instagram');
  igLoadConta();
  igLoadPosts();
  ['igLegenda', 'igHashtags'].forEach((id) => {
    document.getElementById(id)?.addEventListener('input', igAtualizarPreviewLocal);
  });
}

async function igLoadConta() {
  const el = document.getElementById('igContaStatus');
  const btn = document.getElementById('igBtnConectar');
  if (!el) return;
  const d = await api('ig_conta_status');
  if (d.error) {
    el.textContent = d.error;
    return;
  }
  if (!d.meta_config) {
    el.innerHTML = '<span style="color:var(--amber)">Configure META_APP_ID e META_APP_SECRET no .env</span>';
    if (btn) btn.style.display = 'none';
    return;
  }
  if (d.ligada && d.token_valido) {
    el.innerHTML = `<strong style="color:var(--green)">Conectado</strong> @${esc(d.username || 'conta')} · expira ${esc(d.token_expira || '—')}`;
    if (btn) { btn.textContent = 'Reconectar Meta'; btn.style.display = ''; }
  } else if (d.ligada) {
    el.innerHTML = `<span style="color:var(--amber)">Token expirando — reconecte</span> @${esc(d.username || '')}`;
    if (btn) { btn.textContent = 'Reconectar Meta'; btn.style.display = ''; }
  } else {
    if (igLastOAuthErr) {
      el.innerHTML = `<span style="color:#f88;line-height:1.45;display:block">${esc(igLastOAuthErr)}</span>`;
      igLastOAuthErr = '';
    } else {
      el.textContent = 'Nenhuma conta ligada. Conecte a página Facebook com Instagram Business.';
    }
    if (btn) { btn.textContent = 'Conectar Meta'; btn.style.display = ''; }
  }
}

async function igConectarMeta() {
  const d = await api('ig_oauth_start');
  if (d.error) return toast(d.error, 'err');
  if (d.url) location.href = d.url;
}

async function igLoadPosts() {
  const list = document.getElementById('igPostsList');
  if (!list) return;
  list.innerHTML = '<div class="empty" style="padding:1rem 0"><span class="spinner"></span></div>';
  const est = document.getElementById('igFiltroEstado')?.value || '';
  const q = est ? `ig_post_listar&estado=${encodeURIComponent(est)}` : 'ig_post_listar';
  const d = await api(q);
  if (d.error) {
    list.innerHTML = `<div class="empty">${esc(d.error)}</div>`;
    return;
  }
  igPostsCache = d.posts || [];
  if (!igPostsCache.length) {
    list.innerHTML = '<div class="empty" style="padding:1rem 0">Nenhum post</div>';
    return;
  }
  list.innerHTML = igPostsCache.map((p) => {
    const dt = p.publicado_em || p.publish_at || p.criado_em || '';
    const thumb = p.imagem_url
      ? `<img src="${esc(p.imagem_url)}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px">`
      : `<div style="width:40px;height:40px;background:var(--bg3);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1rem">📷</div>`;
    const igLink = p.estado === 'publicado' && p.ig_permalink
      ? `<a href="${esc(p.ig_permalink)}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" style="font-size:.62rem;color:var(--cyan);margin-top:.15rem;display:inline-block">Ver no Instagram ↗</a>`
      : '';
    return `<button type="button" class="ig-post-row" onclick="igAbrirPost(${p.id})" style="display:flex;gap:.55rem;align-items:center;width:100%;text-align:left;padding:.5rem .55rem;background:rgba(255,255,255,.03);border:1px solid var(--rim);border-radius:8px;cursor:pointer;color:inherit;font:inherit">
      ${thumb}
      <div style="min-width:0;flex:1">
        <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc((p.legenda || p.briefing || 'Sem título').slice(0, 60))}</div>
        <div style="font-size:.65rem;color:var(--txt3);margin-top:.15rem">${esc(IG_ESTADO_LABEL[p.estado] || p.estado)} · ${esc(String(dt).slice(0, 16))}</div>
        ${igLink}
      </div>
    </button>`;
  }).join('');
}

function igNovoPost() {
  document.getElementById('igPostId').value = '0';
  igSetPostEstado('rascunho');
  igSetPublishing(false);
  document.getElementById('igBriefing').value = '';
  document.getElementById('igLegenda').value = '';
  document.getElementById('igHashtags').value = '';
  document.getElementById('igPublishAt').value = '';
  document.getElementById('igErroBox').style.display = 'none';
  document.getElementById('igSugestoesBox').style.display = 'none';
  document.getElementById('igBtnRetry').style.display = 'none';
  document.getElementById('igEditorTitulo').textContent = 'Novo post';
  document.getElementById('igEditorEstado').textContent = 'Rascunho';
  const pubBox = document.getElementById('igPublicadoBox');
  if (pubBox) pubBox.style.display = 'none';
  document.getElementById('igPreviewImg').innerHTML = '<span style="color:var(--txt3);font-size:.8rem">Sem imagem</span>';
  document.getElementById('igPreviewCaption').textContent = 'Legenda aparecerá aqui…';
  document.getElementById('igEditorCard').style.display = '';
  document.getElementById('igEditorPlaceholder').style.display = 'none';
}

function igFecharEditor() {
  document.getElementById('igEditorCard').style.display = 'none';
  document.getElementById('igEditorPlaceholder').style.display = '';
}

async function igAbrirPost(id) {
  const d = await api('ig_post_get&id=' + id);
  if (d.error) return toast(d.error, 'err');
  const p = d.post;
  document.getElementById('igPostId').value = p.id;
  document.getElementById('igBriefing').value = p.briefing || '';
  document.getElementById('igLegenda').value = p.legenda || '';
  document.getElementById('igHashtags').value = p.hashtags || '';
  document.getElementById('igEditorTitulo').textContent = 'Post #' + p.id;
  document.getElementById('igEditorEstado').textContent = IG_ESTADO_LABEL[p.estado] || p.estado;
  igSetPostEstado(p.estado);
  igSetPublishing(false);
  const pubBox = document.getElementById('igPublicadoBox');
  if (pubBox) {
    if (p.estado === 'publicado' && p.ig_permalink) {
      pubBox.style.display = '';
      const when = p.publicado_em ? ` · ${esc(String(p.publicado_em).slice(0, 16))}` : '';
      pubBox.innerHTML = `<a href="${esc(p.ig_permalink)}" target="_blank" rel="noopener noreferrer" style="color:var(--cyan);font-weight:600">Ver no Instagram ↗</a><span style="color:var(--txt3)">${when}</span>`;
    } else {
      pubBox.style.display = 'none';
      pubBox.innerHTML = '';
    }
  }
  document.getElementById('igBtnRetry').style.display = p.estado === 'falha' ? '' : 'none';
  const errBox = document.getElementById('igErroBox');
  if (p.erro_msg) {
    errBox.textContent = p.erro_msg;
    errBox.style.display = '';
  } else {
    errBox.style.display = 'none';
  }
  if (p.publish_at) {
    const loc = new Date(p.publish_at.replace(' ', 'T'));
    if (!isNaN(loc)) {
      const pad = (n) => String(n).padStart(2, '0');
      document.getElementById('igPublishAt').value =
        `${loc.getFullYear()}-${pad(loc.getMonth() + 1)}-${pad(loc.getDate())}T${pad(loc.getHours())}:${pad(loc.getMinutes())}`;
    }
  }
  igSugestoesCache = p.sugestoes || [];
  igRenderSugestoes();
  if (p.imagem_url) {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(p.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
  }
  igAtualizarPreviewLocal();
  document.getElementById('igEditorCard').style.display = '';
  document.getElementById('igEditorPlaceholder').style.display = 'none';
}

function igRenderSugestoes() {
  const box = document.getElementById('igSugestoesBox');
  const list = document.getElementById('igSugestoesList');
  if (!box || !list) return;
  if (!igSugestoesCache.length) {
    box.style.display = 'none';
    return;
  }
  box.style.display = '';
  list.innerHTML = igSugestoesCache.map((s) => `
    <div style="padding:.55rem .65rem;border:1px solid var(--rim);border-radius:8px;background:rgba(0,180,255,.04)">
      <div style="font-size:.78rem;line-height:1.5;margin-bottom:.4rem;max-height:9em;overflow:hidden;white-space:pre-wrap">${esc(s.legenda)}</div>
      <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.45rem">${esc(s.hashtags || '')}</div>
      <button type="button" class="btn btn-primary btn-sm" onclick="igEscolherSugestao(${s.id})">Usar esta</button>
    </div>
  `).join('');
}

function igAtualizarPreviewLocal() {
  const leg = document.getElementById('igLegenda')?.value || '';
  const tags = document.getElementById('igHashtags')?.value || '';
  let cap = leg.trim();
  if (tags.trim()) cap += (cap ? '\n\n' : '') + tags.trim();
  const el = document.getElementById('igPreviewCaption');
  if (!el) return;
  el.textContent = cap.length > 125 ? cap.slice(0, 122) + '…' : (cap || 'Legenda aparecerá aqui…');
}

async function igSalvarRascunho() {
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  const body = {
    id,
    briefing: document.getElementById('igBriefing').value.trim(),
    legenda: document.getElementById('igLegenda').value.trim(),
    hashtags: document.getElementById('igHashtags').value.trim(),
  };
  const r = await post('ig_post_salvar', body);
  if (r.error) return toast(r.error, 'err');
  if (!id && r.id) document.getElementById('igPostId').value = r.id;
  toast('Rascunho salvo', 'ok');
  igLoadPosts();
}

async function igGerarSugestoes() {
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  }
  if (!id) return;
  const briefing = document.getElementById('igBriefing').value.trim();
  const r = await post('ig_post_gerar_sugestoes', { id, briefing });
  if (r.error) return toast(r.error, 'err');
  toast('Sugestões geradas', 'ok');
  igSugestoesCache = (r.sugestoes || []).map((s, i) => ({ id: 0, ordem: i + 1, ...s }));
  await igAbrirPost(id);
}

async function igEscolherSugestao(sugId) {
  const postId = parseInt(document.getElementById('igPostId').value, 10);
  const r = await post('ig_post_escolher_sugestao', { post_id: postId, sugestao_id: sugId });
  if (r.error) return toast(r.error, 'err');
  toast('Sugestão aplicada', 'ok');
  igAbrirPost(postId);
}

async function igUploadImagem() {
  const postId = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!postId) {
    await igSalvarRascunho();
  }
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) return toast('Salve o rascunho antes do upload', 'err');
  const file = document.getElementById('igImagemFile')?.files?.[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('post_id', String(id));
  fd.append('imagem', file);
  const r = await postMultipart('ig_post_upload_imagem', fd);
  if (r.error) return toast(r.error, 'err');
  if (r.imagem_url) {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(r.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
  }
  toast('Imagem enviada', 'ok');
  igLoadPosts();
}

async function igAprovar() {
  const id = parseInt(document.getElementById('igPostId').value, 10);
  if (!id) return toast('Salve o post primeiro', 'err');
  if (!(await igSalvarSeEditavel())) return;
  const publishAt = document.getElementById('igPublishAt').value;
  const body = { id };
  if (publishAt) body.publish_at = publishAt.replace('T', ' ') + ':00';
  const r = await post('ig_post_aprovar', body);
  if (r.error) return toast(r.error, 'err');
  toast('Post aprovado (' + (r.estado || '') + ')', 'ok');
  igAbrirPost(id);
  igLoadPosts();
}

async function igRejeitar() {
  const id = parseInt(document.getElementById('igPostId').value, 10);
  const motivo = prompt('Motivo da rejeição (opcional):') || '';
  const r = await post('ig_post_rejeitar', { id, motivo });
  if (r.error) return toast(r.error, 'err');
  toast('Post devolvido a rascunho', 'ok');
  igLoadPosts();
}

async function igPollPublicacao(id, maxSec = 360) {
  const start = Date.now();
  while ((Date.now() - start) / 1000 < maxSec) {
    await new Promise((r) => setTimeout(r, 4000));
    const d = await api('ig_post_get&id=' + id);
    if (d.error || !d.post) {
      return { ok: false, error: d.error || 'Não foi possível acompanhar a publicação' };
    }
    const st = d.post.estado;
    igSetPostEstado(st);
    document.getElementById('igEditorEstado').textContent = IG_ESTADO_LABEL[st] || st;
    if (st === 'publicado') return { ok: true };
    if (st === 'falha') {
      return { ok: false, error: d.post.erro_msg || 'Falha na publicação' };
    }
    if (st === 'publicando') {
      igSetPublishing(true, 'A Meta está a processar a imagem…');
    }
  }
  return { ok: false, error: 'Tempo esgotado à espera da publicação. Clique Atualizar na lista.' };
}

async function igPublicarAgora() {
  const id = parseInt(document.getElementById('igPostId').value, 10);
  if (!id) return toast('Salve o post primeiro', 'err');
  if (!confirm('Publicar agora no Instagram? Esta ação não pode ser desfeita.')) return;
  if (!(await igSalvarSeEditavel())) return;
  igSetPublishing(true, 'A publicar no Instagram…');
  try {
    const r = await post('ig_post_publicar_agora', { id });
    if (r.error) {
      toast(r.error, 'err');
      await igAbrirPost(id);
      return;
    }
    if (r.async) {
      const poll = await igPollPublicacao(id);
      if (!poll.ok) {
        toast(poll.error, 'err');
        await igAbrirPost(id);
        igLoadPosts();
        return;
      }
    }
    toast('Publicado no Instagram', 'ok');
    await igAbrirPost(id);
    igLoadPosts();
  } finally {
    igSetPublishing(false);
  }
}

async function igRetry() {
  const id = parseInt(document.getElementById('igPostId').value, 10);
  if (!id) return;
  igSetPublishing(true, 'A tentar publicar novamente…');
  try {
    const r = await post('ig_post_retry', { id });
    if (r.error) {
      toast(r.error, 'err');
      await igAbrirPost(id);
      return;
    }
    if (r.async) {
      const poll = await igPollPublicacao(id);
      if (!poll.ok) {
        toast(poll.error, 'err');
        await igAbrirPost(id);
        igLoadPosts();
        return;
      }
    }
    toast('Republicação concluída', 'ok');
    await igAbrirPost(id);
    igLoadPosts();
  } finally {
    igSetPublishing(false);
  }
}

/** POST multipart com CSRF (admin-main postMultipart se existir; senão fetch). */
async function postMultipart(action, formData) {
  if (typeof postMultipartAdmin === 'function') {
    return postMultipartAdmin(action, formData);
  }
  const res = await fetch('api/?action=' + action, {
    method: 'POST',
    headers: { 'X-CSRF-Token': typeof _csrfToken !== 'undefined' ? _csrfToken : '' },
    body: formData,
    credentials: 'same-origin',
  });
  return res.json();
}
