/**
 * AquaIOT — Blog landing (admin)
 */
let blogPostsCache = [];
let blogSugestoesCache = [];
let blogInited = false;
let blogGenerating = false;

const BLOG_ESTADO_LABEL = {
  rascunho: 'Rascunho',
  sugestoes_ia: 'Sugestões IA',
  em_revisao: 'Em revisão',
  aprovado: 'Aprovado',
  publicado: 'Publicado',
  falha: 'Falha',
};

const BLOG_ESTADOS_EDITAVEIS = ['rascunho', 'sugestoes_ia', 'em_revisao'];

const BLOG_IDEIAS_BRIEFING = [
  { label: 'Individualização com um hidrômetro', texto: 'Individualização de consumo quando o condomínio só tem um hidrômetro geral. Rateio, assembleia e solução com medição por unidade.' },
  { label: 'Assembleia com dados de água', texto: 'Como síndicos e administradoras apresentam consumo de água com dados na assembleia do condomínio.' },
  { label: 'Checklist hídrico mensal', texto: 'Checklist mensal de gestão hídrica para síndicos: reservatórios, bombas, rede interna e documentos.' },
  { label: 'Fatura cobrada errada', texto: 'Como identificar se a fatura de água da concessionária está cobrada a mais e o que fazer.' },
  { label: 'Vazamento antes da conta', texto: 'Como detectar vazamento oculto em condomínio antes da conta chegar alta.' },
  { label: 'Bomba d\'água — custos', texto: 'Custos de bomba d\'água em condomínio, causas de quebra prematura e monitoramento preventivo.' },
  { label: 'Falta d\'água recorrente', texto: 'Causas de falta d\'água em condomínios, responsabilidades e monitoramento de reservatório.' },
  { label: 'Monitorar reservatório', texto: 'Monitoramento de reservatório sem subir no telhado: sensores, alertas e painel para síndicos.' },
  { label: 'IoT e condomínio inteligente', texto: 'IoT aplicado à gestão hídrica em condomínios: mitos, benefícios e casos de uso AquaIOT.' },
  { label: 'Autonomia hídrica', texto: 'O que é autonomia hídrica do condomínio, como calcular e por que importa para síndicos.' },
];

function blogPostEstadoAtual() {
  return document.getElementById('blogPostEstado')?.value || 'rascunho';
}

function blogSetPostEstado(estado) {
  const el = document.getElementById('blogPostEstado');
  if (el) el.value = estado || 'rascunho';
}

function blogSetGenerating(on, msg) {
  blogGenerating = !!on;
  const card = document.getElementById('blogEditorCard');
  const overlay = document.getElementById('blogGeneratingOverlay');
  const msgEl = document.getElementById('blogGeneratingMsg');
  if (card) card.classList.toggle('ig-is-publishing', !!on);
  if (overlay) overlay.style.display = on ? 'flex' : 'none';
  if (msgEl && msg) msgEl.textContent = msg;
  document.querySelectorAll('.blog-ia-action').forEach((btn) => { btn.disabled = !!on; });
}

function blogBriefingPayload() {
  return {
    briefing: document.getElementById('blogBriefing')?.value.trim() || '',
    briefing_publico: document.getElementById('blogBriefingPublico')?.value.trim() || '',
    briefing_tom: document.getElementById('blogBriefingTom')?.value.trim() || '',
    briefing_cta: document.getElementById('blogBriefingCta')?.value.trim() || '',
  };
}

function blogPreencherIdeiasSelect() {
  const sel = document.getElementById('blogIdeiaPronta');
  if (!sel || sel.options.length > 1) return;
  BLOG_IDEIAS_BRIEFING.forEach((item, i) => {
    const o = document.createElement('option');
    o.value = String(i);
    o.textContent = item.label;
    sel.appendChild(o);
  });
}

function blogAplicarIdeiaPronta() {
  const sel = document.getElementById('blogIdeiaPronta');
  if (!sel || sel.value === '') return;
  const item = BLOG_IDEIAS_BRIEFING[parseInt(sel.value, 10)];
  if (item) document.getElementById('blogBriefing').value = item.texto;
}

function blogInit() {
  if (blogInited) {
    blogLoadPosts();
    return;
  }
  blogInited = true;
  blogPreencherIdeiasSelect();
  ['blogTitulo', 'blogMetaDesc', 'blogCorpoHtml', 'blogEmoji', 'blogSlug'].forEach((id) => {
    document.getElementById(id)?.addEventListener('input', blogAtualizarPreviewLocal);
  });
  if ((location.hash || '').startsWith('#blog')) switchTab('blog');
  blogLoadPosts();
}

async function blogLoadPosts() {
  const list = document.getElementById('blogPostsList');
  if (!list) return;
  list.innerHTML = '<div class="empty" style="padding:1rem 0"><span class="spinner"></span></div>';
  const estado = document.getElementById('blogFiltroEstado')?.value || '';
  const q = estado ? '&estado=' + encodeURIComponent(estado) : '';
  const d = await api('blog_post_listar' + q);
  if (d.error) {
    list.innerHTML = `<div class="empty">${esc(d.error)}</div>`;
    return;
  }
  blogPostsCache = d.posts || [];
  if (!blogPostsCache.length) {
    list.innerHTML = '<div class="empty" style="padding:1rem 0">Nenhum artigo</div>';
    return;
  }
  list.innerHTML = blogPostsCache.map((p) => {
    const dt = p.publicado_em || p.publish_at || p.criado_em || '';
    const emoji = p.emoji || '📝';
    const titulo = p.titulo || p.briefing || 'Sem título';
    const link = p.estado === 'publicado' && p.publicado_url
      ? `<a href="${esc(p.publicado_url)}" target="_blank" rel="noopener" onclick="event.stopPropagation()" style="font-size:.62rem;color:var(--cyan);margin-top:.15rem;display:inline-block">Ver no site ↗</a>`
      : '';
    return `<button type="button" class="ig-post-row" onclick="blogAbrirPost(${p.id})" style="display:flex;gap:.55rem;align-items:center;width:100%;text-align:left;padding:.5rem .55rem;background:rgba(255,255,255,.03);border:1px solid var(--rim);border-radius:8px;cursor:pointer;color:inherit;font:inherit">
      <div style="width:40px;height:40px;background:var(--bg3);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1.2rem">${emoji}</div>
      <div style="min-width:0;flex:1">
        <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(String(titulo).slice(0, 70))}</div>
        <div style="font-size:.65rem;color:var(--txt3);margin-top:.15rem">${esc(BLOG_ESTADO_LABEL[p.estado] || p.estado)} · ${esc(String(dt).slice(0, 16))}</div>
        ${link}
      </div>
    </button>`;
  }).join('');
}

function blogNovoArtigo() {
  blogSetGenerating(false);
  document.getElementById('blogPostId').value = '0';
  blogSetPostEstado('rascunho');
  document.getElementById('blogBriefing').value = '';
  document.getElementById('blogIdeiaPronta').value = '';
  document.getElementById('blogBriefingPublico').value = '';
  document.getElementById('blogBriefingTom').value = 'profissional';
  document.getElementById('blogBriefingCta').value = '';
  document.getElementById('blogTitulo').value = '';
  document.getElementById('blogSlug').value = '';
  document.getElementById('blogMetaDesc').value = '';
  document.getElementById('blogEmoji').value = '💧';
  document.getElementById('blogCorpoHtml').value = '';
  document.getElementById('blogErroBox').style.display = 'none';
  document.getElementById('blogSugestoesBox').style.display = 'none';
  document.getElementById('blogEditorTitulo').textContent = 'Novo artigo';
  document.getElementById('blogEditorEstado').textContent = 'Rascunho';
  document.getElementById('blogPublicadoBox').style.display = 'none';
  document.getElementById('blogBtnExcluir').style.display = 'none';
  blogAtualizarBotoesPost(null);
  blogAtualizarPreviewLocal();
  document.getElementById('blogEditorCard').style.display = '';
  document.getElementById('blogEditorPlaceholder').style.display = 'none';
}

function blogFecharEditor() {
  blogSetGenerating(false);
  document.getElementById('blogEditorCard').style.display = 'none';
  document.getElementById('blogEditorPlaceholder').style.display = '';
}

async function blogAbrirPost(id) {
  const d = await api('blog_post_get&id=' + id);
  if (d.error) return toast(d.error, 'err');
  const p = d.post;
  document.getElementById('blogPostId').value = p.id;
  document.getElementById('blogBriefing').value = p.briefing || '';
  document.getElementById('blogBriefingPublico').value = p.briefing_publico || '';
  document.getElementById('blogBriefingTom').value = p.briefing_tom || 'profissional';
  document.getElementById('blogBriefingCta').value = p.briefing_cta || '';
  document.getElementById('blogTitulo').value = p.titulo || '';
  document.getElementById('blogSlug').value = p.slug || '';
  document.getElementById('blogMetaDesc').value = p.meta_desc || '';
  document.getElementById('blogEmoji').value = p.emoji || '💧';
  document.getElementById('blogCorpoHtml').value = p.corpo_html || '';
  document.getElementById('blogEditorTitulo').textContent = 'Artigo #' + p.id;
  document.getElementById('blogEditorEstado').textContent = BLOG_ESTADO_LABEL[p.estado] || p.estado;
  blogSetPostEstado(p.estado);
  const pubBox = document.getElementById('blogPublicadoBox');
  if (p.estado === 'publicado' && p.publicado_url) {
    pubBox.style.display = '';
    const when = p.publicado_em ? ` · ${esc(String(p.publicado_em).slice(0, 16))}` : '';
    pubBox.innerHTML = `<a href="${esc(p.publicado_url)}" target="_blank" rel="noopener" style="color:var(--cyan);font-weight:600">Ver no site ↗</a><span style="color:var(--txt3)">${when}</span>
      <div style="display:flex;gap:.5rem;align-items:center;margin-top:.4rem">
        ${p.capa_url ? `<img src="${esc(p.capa_url)}" alt="Capa" style="width:120px;aspect-ratio:16/9;object-fit:cover;border-radius:6px;border:1px solid var(--rim)">` : '<span style="color:var(--txt3)">Sem capa</span>'}
        <button type="button" class="btn btn-secondary btn-sm" id="blogBtnCapa" onclick="blogGerarCapa(${p.id})">🖼 ${p.capa_url ? 'Nova capa com IA' : 'Gerar capa com IA'}</button>
      </div>`;
  } else {
    pubBox.style.display = 'none';
    pubBox.innerHTML = '';
  }
  const errBox = document.getElementById('blogErroBox');
  if (p.erro_msg) {
    errBox.textContent = p.erro_msg;
    errBox.style.display = '';
  } else {
    errBox.style.display = 'none';
  }
  blogSugestoesCache = p.sugestoes || [];
  blogRenderSugestoes();
  blogAtualizarPreviewLocal();
  blogAtualizarBotoesPost(p);
  document.getElementById('blogEditorCard').style.display = '';
  document.getElementById('blogEditorPlaceholder').style.display = 'none';
}

function blogRenderSugestoes() {
  const box = document.getElementById('blogSugestoesBox');
  const list = document.getElementById('blogSugestoesList');
  if (!box || !list) return;
  if (!blogSugestoesCache.length) {
    box.style.display = 'none';
    list.innerHTML = '';
    return;
  }
  box.style.display = 'block';
  list.innerHTML = blogSugestoesCache.map((s) => {
    const escolhida = s.escolhida === '1' || s.escolhida === 1;
    const excerpt = s.excerpt || s.meta_desc || '';
    return `<div class="blog-sugestao-card" style="padding:.65rem .75rem;border:1px solid ${escolhida ? 'var(--cyan)' : 'var(--rim)'};border-radius:8px;background:rgba(0,180,255,.06)">
      <div style="display:flex;gap:.45rem;align-items:flex-start;margin-bottom:.35rem">
        <span style="font-size:1.1rem;line-height:1">${esc(s.emoji || '📝')}</span>
        <div style="min-width:0;flex:1">
          <div style="font-size:.8rem;font-weight:700;line-height:1.35">${esc(s.titulo)}</div>
          <div style="font-size:.65rem;color:var(--txt3);margin-top:.2rem">/${esc(s.slug)} · ${esc(s.readtime || '')}</div>
        </div>
      </div>
      ${excerpt ? `<div style="font-size:.72rem;color:var(--txt2);line-height:1.45;margin-bottom:.45rem;max-height:4.5em;overflow:hidden">${esc(excerpt)}</div>` : ''}
      <button class="btn btn-primary btn-sm" type="button" onclick="blogEscolherSugestao(${s.id})">${escolhida ? '✓ Selecionada' : 'Usar esta versão'}</button>
    </div>`;
  }).join('');
  box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function blogAtualizarPreviewLocal() {
  const titulo = document.getElementById('blogTitulo')?.value.trim() || 'Título do artigo';
  const meta = document.getElementById('blogMetaDesc')?.value.trim() || 'Meta description';
  const emoji = document.getElementById('blogEmoji')?.value.trim() || '💧';
  const html = document.getElementById('blogCorpoHtml')?.value.trim() || '<p style="color:var(--txt3)">Corpo do artigo…</p>';
  const tEl = document.getElementById('blogPreviewTitulo');
  const mEl = document.getElementById('blogPreviewMeta');
  const eEl = document.getElementById('blogPreviewEmoji');
  const bEl = document.getElementById('blogPreviewBody');
  if (tEl) tEl.textContent = titulo;
  if (mEl) mEl.textContent = meta;
  if (eEl) eEl.textContent = emoji;
  if (bEl) bEl.innerHTML = html;
}

function blogAtualizarBotoesPost(p) {
  const estado = p ? p.estado : blogPostEstadoAtual();
  const editavel = !p || BLOG_ESTADOS_EDITAVEIS.includes(estado);
  document.querySelectorAll('#blogEditorCard textarea, #blogEditorCard input:not([type=hidden])').forEach((el) => {
    if (el.id !== 'blogFiltroEstado') el.disabled = !editavel && estado === 'publicado';
  });
  const pubActions = document.querySelectorAll('.blog-publish-action');
  pubActions.forEach((btn) => {
    btn.style.display = estado === 'publicado' ? 'none' : '';
    btn.disabled = estado === 'publicado';
  });
  const excluir = document.getElementById('blogBtnExcluir');
  if (excluir) excluir.style.display = p && p.id && estado !== 'publicado' ? '' : 'none';
}

async function blogEnsurePostId() {
  let id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  if (id > 0) return id;
  const payload = Object.assign({ titulo: '', corpo_html: '' }, blogBriefingPayload());
  const d = await post('blog_post_salvar', payload);
  if (d.error) { toast(d.error, 'err'); return 0; }
  id = d.id;
  document.getElementById('blogPostId').value = String(id);
  document.getElementById('blogEditorTitulo').textContent = 'Artigo #' + id;
  return id;
}

async function blogSalvarRascunho() {
  const id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  const payload = Object.assign({
    id,
    titulo: document.getElementById('blogTitulo')?.value.trim() || '',
    slug: document.getElementById('blogSlug')?.value.trim() || '',
    meta_desc: document.getElementById('blogMetaDesc')?.value.trim() || '',
    emoji: document.getElementById('blogEmoji')?.value.trim() || '',
    corpo_html: document.getElementById('blogCorpoHtml')?.value.trim() || '',
  }, blogBriefingPayload());
  const d = await post('blog_post_salvar', payload);
  if (d.error) return toast(d.error, 'err');
  if (id <= 0) document.getElementById('blogPostId').value = String(d.id);
  toast('Rascunho salvo', 'ok');
  blogLoadPosts();
}

async function blogGerarSugestoes(forcar = false) {
  if (blogGenerating) return;
  blogAplicarIdeiaPronta();
  const briefing = document.getElementById('blogBriefing')?.value.trim() || '';
  if (!briefing) return toast('Informe um briefing/tema ou escolha uma ideia pronta', 'err');
  const id = await blogEnsurePostId();
  if (!id) return;
  blogSetGenerating(true, 'Gerando 3 versões com IA…');
  try {
    const payload = Object.assign({ id, forcar: forcar === true }, blogBriefingPayload());
    const d = await post('blog_post_gerar_sugestoes', payload);
    if (d.repetido) {
      blogSetGenerating(false);
      const r = d.repetido;
      if (confirm('O blog já tem um artigo sobre esse assunto:\n\n' + r.titulo + '\n' + r.endereco + '\n\nDois artigos iguais disputam a mesma busca no Google. O melhor é mudar o tema ou melhorar o artigo que já existe.\n\nGerar mesmo assim?')) {
        return await blogGerarSugestoes(true);
      }
      return;
    }
    if (d.error) return toast(d.error, 'err');
    const n = (d.sugestoes || []).length || d.count || 0;
    if (!n) return toast('A IA não retornou sugestões utilizáveis. Tente de novo.', 'err');
    blogSugestoesCache = d.sugestoes || [];
    blogSetPostEstado('sugestoes_ia');
    document.getElementById('blogEditorEstado').textContent = BLOG_ESTADO_LABEL.sugestoes_ia;
    blogRenderSugestoes();
    toast(`${n} sugestão${n !== 1 ? 'ões' : ''} gerada${n !== 1 ? 's' : ''}`, 'ok');
    blogLoadPosts();
    await blogAbrirPost(id);
  } catch (e) {
    console.error('blogGerarSugestoes', e);
    toast('Erro de rede ou tempo esgotado. A geração leva 2–4 min — use Atualizar na lista antes de tentar de novo.', 'err');
  } finally {
    blogSetGenerating(false);
  }
}

async function blogEscolherSugestao(sugId) {
  const postId = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  const d = await post('blog_post_escolher_sugestao', { post_id: postId, sugestao_id: sugId });
  if (d.error) return toast(d.error, 'err');
  await blogAbrirPost(postId);
  toast('Sugestão aplicada — revise e aprove', 'ok');
}

async function blogAprovar() {
  const id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  if (!id) return toast('Salve o artigo primeiro', 'err');
  await blogSalvarRascunho();
  const d = await post('blog_post_aprovar', { id });
  if (d.error) return toast(d.error, 'err');
  if (d.slug) document.getElementById('blogSlug').value = d.slug;
  blogSetPostEstado('aprovado');
  document.getElementById('blogEditorEstado').textContent = BLOG_ESTADO_LABEL.aprovado;
  toast('Artigo aprovado — pronto para publicar', 'ok');
  blogLoadPosts();
}

async function blogRejeitar() {
  const id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  if (!id) return;
  const d = await post('blog_post_rejeitar', { id, motivo: 'Revisão solicitada' });
  if (d.error) return toast(d.error, 'err');
  blogSetPostEstado('rascunho');
  document.getElementById('blogEditorEstado').textContent = BLOG_ESTADO_LABEL.rascunho;
  toast('Voltou para rascunho', 'ok');
  blogLoadPosts();
}

async function blogPublicarAgora() {
  const id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  if (!id) return toast('Salve o artigo primeiro', 'err');
  await blogSalvarRascunho();
  if (!confirm('Publicar este artigo no blog aquaiot.com.br/blog?')) return;
  toast('Publicando…', 'info');
  const d = await post('blog_post_publicar_agora', { id });
  if (d.error) {
    const errBox = document.getElementById('blogErroBox');
    if (errBox) { errBox.textContent = d.error; errBox.style.display = ''; }
    return toast(d.error, 'err');
  }
  toast('Publicado!', 'ok');
  if (d.gsc && d.gsc.configured) {
    const gscOk = d.gsc.ok || d.gsc.sitemap?.ok || d.gsc.indexing?.ok;
    if (gscOk) toast('Google Search Console notificado', 'ok');
    else toast('Publicado, mas ping GSC falhou — verifique credenciais no .env', 'err');
  } else {
    toast('GSC não configurado (credenciais ausentes)', 'info');
  }
  await blogAbrirPost(id);
  blogLoadPosts();
  if (d.url) window.open(d.url, '_blank');
}

async function blogExcluirPost() {
  const id = parseInt(document.getElementById('blogPostId')?.value || '0', 10);
  if (!id || !confirm('Excluir este artigo?')) return;
  const d = await post('blog_post_excluir', { id });
  if (d.error) return toast(d.error, 'err');
  toast('Artigo excluído', 'ok');
  blogFecharEditor();
  blogLoadPosts();
}

/** Capa com IA do artigo publicado (topo do artigo, lista do blog, WhatsApp/LinkedIn e Google Imagens). */
async function blogGerarCapa(id) {
  if (!confirm('Gerar uma nova capa com IA? Custa cerca de US$ 0,07 no Google e substitui a capa atual no site.')) return;
  const btn = document.getElementById('blogBtnCapa');
  if (btn) { btn.disabled = true; btn.textContent = 'Gerando capa…'; }
  const d = await post('blog_post_capa', { id });
  if (btn) btn.disabled = false;
  if (d.error) {
    if (btn) btn.textContent = '🖼 Gerar capa com IA';
    return toast(d.error, 'err');
  }
  toast('Capa aplicada no site', 'ok');
  blogAbrirPost(id);
}

