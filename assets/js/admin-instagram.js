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

/** Biblioteca inicial — ver deploy/INSTAGRAM-CRESCIMENTO-VISIBILIDADE-IA.md §9 */
const IG_IDEIAS_BRIEFING = [
  { label: '5 sinais de vazamento oculto', texto: 'Cinco sinais de vazamento oculto em condomínio que o síndico costuma ignorar. Tom consultivo. CTA: salvar e enviar ao síndico.' },
  { label: 'Rateio tradicional e conflitos', texto: 'Por que o rateio tradicional de água gera conflito entre moradores. Sem citar preços.' },
  { label: 'Medição individual em 60s', texto: 'O que é medição individual de água em condomínio, explicado em linguagem simples em 60 segundos de leitura.' },
  { label: 'Conta alta no verão', texto: 'Conta de água alta no verão: o que o síndico pode verificar antes de culpar os moradores.' },
  { label: 'IoT no condomínio — mitos', texto: 'IoT no condomínio: três mitos e três verdades sobre monitoramento de água.' },
  { label: 'Alerta de consumo anormal', texto: 'Como um alerta de consumo anormal no painel evita desperdício e surpresa na fatura.' },
  { label: 'Perguntas ao síndico', texto: 'Sete perguntas que todo síndico deve fazer à administradora sobre água e medição.' },
  { label: 'Hidrômetro condomínio vs unidade', texto: 'Diferença entre hidrômetro do condomínio e da unidade — e por que ambos importam.' },
  { label: 'Água e condomínio inteligente', texto: 'Sustentabilidade: água como recurso estratégico no condomínio inteligente.' },
  { label: 'Bastidor instalação', texto: 'Bastidor: o que acontece numa instalação de medidores (sem expor cliente real).' },
  { label: 'Checklist mensal síndico', texto: 'Checklist mensal do síndico para a rede hidráulica do condomínio.' },
  { label: 'Visibilidade do consumo', texto: 'Antes e depois da visibilidade de consumo por unidade (dados ilustrativos, sem nomes).' },

  // Individualização para quem gere vários condomínios. Além do texto, ajustam público, tom e CTA.
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Rateio de água sem planilha',
    texto: 'Para administradoras: como a individualização acaba com a leitura manual de hidrômetros e a planilha de rateio todo mês. O extrato por apartamento sai pronto (água, esgoto e rateio da área comum) e a IA lê a conta da concessionária. Foque no tempo que a equipe ganha. Sem citar preços.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'profissional',
    cta: 'Convide a visitar o link na bio para demonstração',
  },
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Fim da briga da conta de água',
    texto: 'Para síndicos profissionais: como a medição individual acaba com a discussão de “quem gasta mais” em assembleia. Cada morador vê o próprio consumo no app e pode contestar pelo app, com histórico registrado. Menos atrito para quem cuida de vários prédios.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'storytelling',
    cta: 'Peça para comentar uma palavra-chave para engajamento',
  },
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Um painel para todos os condomínios',
    texto: 'Para quem administra vários condomínios: um só login com todos os prédios da carteira, extrato por apartamento em PDF, relatórios em Excel e arquivo CSV pronto para importar no sistema de boleto. Formato carrossel, um recurso por slide.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'didatico',
    cta: 'Convide a visitar o link na bio para demonstração',
  },
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Diferencial para captar condomínios',
    texto: 'Para administradoras: individualização com telemetria (vazamento, reservatórios e bombas monitorados 24h) como diferencial para captar e manter condomínios na carteira. O síndico liga menos com emergência. Tom consultivo, sem parecer anúncio.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'profissional',
    cta: 'Convide a chamar no WhatsApp para conhecer a parceria',
  },
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Parceria com comissão recorrente',
    texto: 'Convite para administradoras e síndicos profissionais conhecerem a parceria AquaIOT: indicação com comissão recorrente enquanto o condomínio for cliente, sem custo de operação; instalação, suporte e atendimento ao morador ficam com a equipe AquaIOT. Não cite percentuais nem preços.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'profissional',
    cta: 'Convide a chamar no WhatsApp para conhecer a parceria',
  },
  {
    grupo: 'Individualização — administradoras e síndicos profissionais',
    label: 'Da visita ao primeiro extrato',
    texto: 'Como é a implantação da individualização num condomínio: visita técnica, proposta aprovada, equipamentos em até 20 dias úteis, instalação com aceite do condomínio e primeiro extrato automático no mês seguinte. A mensalidade só começa no aceite. Didático, formato carrossel.',
    publico: 'Administradoras de condomínios e síndicos profissionais',
    tom: 'didatico',
    cta: 'Peça para salvar o post e enviar ao síndico',
  },
];

let igScoreTimer = null;
let igLastScore = { score: 0, nivel: 'fraco' };
let igCarouselSlides = [];
let igCarouselSchema = false;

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

function igBriefingPayload() {
  return {
    briefing: document.getElementById('igBriefing')?.value.trim() || '',
    briefing_publico: document.getElementById('igBriefingPublico')?.value.trim() || '',
    briefing_tom: document.getElementById('igBriefingTom')?.value.trim() || '',
    briefing_cta: document.getElementById('igBriefingCta')?.value.trim() || '',
  };
}

function igPreencherIdeiasSelect() {
  const sel = document.getElementById('igIdeiaPronta');
  if (!sel || sel.options.length > 1) return;
  const grupos = {};
  IG_IDEIAS_BRIEFING.forEach((item, i) => {
    const nome = item.grupo || 'Síndico e moradores';
    if (!grupos[nome]) {
      grupos[nome] = document.createElement('optgroup');
      grupos[nome].label = nome;
      sel.appendChild(grupos[nome]);
    }
    const o = document.createElement('option');
    o.value = String(i);
    o.textContent = item.label;
    grupos[nome].appendChild(o);
  });
}

function igAplicarIdeiaPronta() {
  const sel = document.getElementById('igIdeiaPronta');
  if (!sel || sel.value === '') return;
  const item = IG_IDEIAS_BRIEFING[parseInt(sel.value, 10)];
  if (!item) return;
  document.getElementById('igBriefing').value = item.texto;
  // Ideia com público/tom/CTA próprios: ajusta os seletores (só se a opção existir).
  [['igBriefingPublico', item.publico], ['igBriefingTom', item.tom], ['igBriefingCta', item.cta]].forEach(([id, valor]) => {
    const el = document.getElementById(id);
    if (el && valor && Array.from(el.options).some((o) => o.value === valor)) el.value = valor;
  });
}

async function igSalvarSeEditavel() {
  if (!IG_ESTADOS_EDITAVEIS.includes(igPostEstadoAtual())) return true;
  const r = await post('ig_post_salvar', {
    id: parseInt(document.getElementById('igPostId').value, 10) || 0,
    ...igBriefingPayload(),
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

function igFmtUsd(v) {
  const n = parseFloat(v);
  if (!Number.isFinite(n)) return '—';
  return 'US$ ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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
    igLoadClaudeIa();
    igLoadResumo();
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
  igPreencherIdeiasSelect();
  igLoadConta();
  igLoadClaudeIa();
  igLoadResumo();
  igLoadHorarioHint();
  igLoadPosts();
  ['igLegenda', 'igHashtags'].forEach((id) => {
    const el = document.getElementById(id);
    el?.addEventListener('input', () => {
      igAtualizarPreviewLocal();
      igAgendarAvaliacaoLegenda();
    });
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
  const insightsWarn = d.insights_permission === false && d.ligada
    ? `<div style="margin-top:.5rem;padding:.45rem .6rem;border-radius:6px;background:rgba(255,180,0,.1);border:1px solid rgba(255,180,0,.35);font-size:.72rem;color:var(--amber);line-height:1.45">`
      + `⚠ Métricas indisponíveis: falta <code style="font-size:.68rem">instagram_manage_insights</code> no token. `
      + `${esc(d.insights_hint || 'Adicione a permissão na Configuration do Meta e clique em Reconectar Meta.')}`
      + `</div>`
    : '';
  if (d.ligada && d.token_valido) {
    el.innerHTML = `<strong style="color:var(--green)">Conectado</strong> @${esc(d.username || 'conta')} · expira ${esc(d.token_expira || '—')}`
      + insightsWarn;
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

async function igLoadClaudeIa() {
  const card = document.getElementById('igClaudeCard');
  const el = document.getElementById('igClaudeStatus');
  const note = document.getElementById('igClaudeNote');
  const link = document.getElementById('igClaudeBillingLink');
  if (!el) return;

  const d = await api('ig_claude_ia_status').catch(() => null);
  if (card) card.style.display = '';

  if (!d || d.error) {
    el.innerHTML = `<span style="color:var(--amber)">${esc(d?.error || 'Não foi possível carregar o status da IA')}</span>`;
    if (note) note.textContent = '';
    if (link) link.style.display = 'none';
    return;
  }

  if (!d.configured) {
    el.innerHTML = `<span style="color:var(--amber)">${esc(d.message || 'Claude não configurado')}</span>`;
    if (note) note.textContent = '';
    if (link) link.style.display = 'none';
    return;
  }

  if (link && d.console_billing) {
    link.href = d.console_billing;
    link.style.display = '';
  }

  const tokens = d.tokens_mtd || {};
  const spentLbl = d.spent_source === 'admin_api' ? 'Gasto oficial no mês' : 'Gasto estimado no mês';
  let html = '';

  if (d.can_show_remaining && d.remaining_usd != null) {
    const color = d.low_balance ? 'var(--amber)' : 'var(--green)';
    html += `<div><strong style="color:${color}">Saldo estimado: ${igFmtUsd(d.remaining_usd)}</strong>`
      + ` <span style="color:var(--txt3);font-size:.78rem">de ${igFmtUsd(d.prepaid_usd)} pré-pago</span></div>`;
    html += `<div style="margin-top:.35rem;font-size:.78rem;color:var(--txt2)">${spentLbl}: <strong>${igFmtUsd(d.spent_mtd_usd)}</strong></div>`;
  } else {
    html += `<div>${spentLbl}: <strong>${igFmtUsd(d.spent_mtd_usd)}</strong></div>`;
    if (d.spent_official_usd != null && d.spent_local_usd != null && d.spent_source === 'admin_api') {
      html += `<div style="font-size:.72rem;color:var(--txt3);margin-top:.2rem">Estimativa local (tokens): ${igFmtUsd(d.spent_local_usd)}</div>`;
    }
  }

  html += `<div style="margin-top:.35rem;font-size:.72rem;color:var(--txt3)">`
    + `Tokens no mês: ${(tokens.input || 0).toLocaleString('pt-BR')} entrada · ${(tokens.output || 0).toLocaleString('pt-BR')} saída`
    + (tokens.calls ? ` · ${tokens.calls} chamadas` : '')
    + `</div>`;

  if (d.low_balance) {
    html += `<div style="margin-top:.5rem;padding:.45rem .6rem;border-radius:6px;background:rgba(255,180,0,.1);border:1px solid rgba(255,180,0,.35);font-size:.72rem;color:var(--amber)">`
      + '⚠ Saldo baixo — recarregue na Anthropic antes de gerar conteúdo em massa.'
      + `</div>`;
  }

  el.innerHTML = html;
  if (note) note.textContent = d.note || '';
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
    const tipo = p.media_type === 'carousel' ? ' · 📑 carrossel' : (p.media_type === 'reels' ? ' · 🎬 reels' : '');
    const metrics = p.estado === 'publicado' && p.insights_at
      ? `<div class="ig-post-metrics">Alcance <strong>${igFmtN(p.ig_reach)}</strong> · Saves <strong>${igFmtN(p.ig_saves)}</strong>${p.ig_views != null ? ` · Views <strong>${igFmtN(p.ig_views)}</strong>` : ''}${tipo}</div>`
      : (p.estado === 'publicado' ? `<div class="ig-post-metrics">Métricas pendentes${tipo}</div>` : '');
    return `<button type="button" class="ig-post-row" onclick="igAbrirPost(${p.id})" style="display:flex;gap:.55rem;align-items:center;width:100%;text-align:left;padding:.5rem .55rem;background:rgba(255,255,255,.03);border:1px solid var(--rim);border-radius:8px;cursor:pointer;color:inherit;font:inherit">
      ${thumb}
      <div style="min-width:0;flex:1">
        <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc((p.legenda || p.briefing || 'Sem título').slice(0, 60))}</div>
        <div style="font-size:.65rem;color:var(--txt3);margin-top:.15rem">${esc(IG_ESTADO_LABEL[p.estado] || p.estado)} · ${esc(String(dt).slice(0, 16))}</div>
        ${metrics}
        ${igLink}
      </div>
    </button>`;
  }).join('');
}

function igNovoPost() {
  igIaImagemReset();
  igIaVideoReset();
  document.getElementById('igPostId').value = '0';
  igSetPostEstado('rascunho');
  igSetPublishing(false);
  document.getElementById('igBriefing').value = '';
  const ideia = document.getElementById('igIdeiaPronta');
  if (ideia) ideia.value = '';
  document.getElementById('igBriefingPublico').value = '';
  document.getElementById('igBriefingTom').value = 'profissional';
  document.getElementById('igBriefingCta').value = '';
  document.getElementById('igLegenda').value = '';
  document.getElementById('igHashtags').value = '';
  igRenderScore(null);
  igRenderPostMetrics(null);
  igAtualizarBotoesPost(null);
  igCarouselSlides = [];
  if (document.getElementById('igMediaType')) document.getElementById('igMediaType').value = 'feed';
  igOnMediaTypeChange();
  document.getElementById('igPublishAt').value = '';
  const hMsg = document.getElementById('igHorarioMsg');
  if (hMsg) hMsg.textContent = '';
  document.getElementById('igErroBox').style.display = 'none';
  document.getElementById('igSugestoesBox').style.display = 'none';
  document.getElementById('igBtnRetry').style.display = 'none';
  document.getElementById('igEditorTitulo').textContent = 'Novo post';
  document.getElementById('igEditorEstado').textContent = 'Rascunho';
  const pubBox = document.getElementById('igPublicadoBox');
  if (pubBox) pubBox.style.display = 'none';
  igSyncPreviewLayout('feed');
  document.getElementById('igPreviewImg').innerHTML = '<span class="ig-preview-placeholder">Sem imagem</span>';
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
  if (String(p.id) !== document.getElementById('igPostId').value) {
    igIaImagemReset();
    igIaVideoReset();
  }
  document.getElementById('igPostId').value = p.id;
  document.getElementById('igBriefing').value = p.briefing || '';
  if (document.getElementById('igBriefingPublico')) {
    document.getElementById('igBriefingPublico').value = p.briefing_publico || '';
  }
  if (document.getElementById('igBriefingTom')) {
    document.getElementById('igBriefingTom').value = p.briefing_tom || 'profissional';
  }
  if (document.getElementById('igBriefingCta')) {
    document.getElementById('igBriefingCta').value = p.briefing_cta || '';
  }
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
  igCarouselSchema = !!d.carousel_schema;
  igCarouselSlides = p.carousel_slides || [];
  const mt = document.getElementById('igMediaType');
  if (mt) mt.value = ['carousel', 'reels'].includes(p.media_type) ? p.media_type : 'feed';
  igSyncPreviewLayout(p.media_type);
  igOnMediaTypeChange();
  igRenderCarouselSlides();
  if (p.media_type === 'reels' && p.video_url) {
    document.getElementById('igPreviewImg').innerHTML = `<video src="${esc(p.video_url)}" controls playsinline style="width:100%;height:100%;object-fit:cover"></video>`;
    const vi = document.getElementById('igVideoInfo');
    if (vi) vi.innerHTML = `Vídeo carregado · <a href="${esc(p.video_url)}" target="_blank" rel="noopener" style="color:var(--cyan)">abrir URL</a>`;
  } else if (p.media_type === 'carousel' && igCarouselSlides[0]?.imagem_url) {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(igCarouselSlides[0].imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
  } else if (p.imagem_url) {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(p.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
  } else {
    document.getElementById('igPreviewImg').innerHTML = '<span class="ig-preview-placeholder">Sem imagem</span>';
  }
  igAtualizarPreviewLocal();
  igAgendarAvaliacaoLegenda();
  igRenderPostMetrics(p);
  igAtualizarBotoesPost(p);
  document.getElementById('igEditorCard').style.display = '';
  document.getElementById('igEditorPlaceholder').style.display = 'none';
}

function igFmtN(n) {
  if (n === null || n === undefined || n === '') return '—';
  return Number(n).toLocaleString('pt-BR');
}

const IG_METRIC_DEFS = [
  { k: 'reach', lbl: 'Alcance', icon: '◎', field: ['reach', 'ig_reach'] },
  { k: 'views', lbl: 'Views', icon: '▶', field: ['views', 'ig_views'] },
  { k: 'saves', lbl: 'Saves', icon: '◇', field: ['saves', 'ig_saves'] },
  { k: 'likes', lbl: 'Curtidas', icon: '♥', field: ['likes', 'ig_likes'] },
  { k: 'comments', lbl: 'Coment.', icon: '◻', field: ['comments', 'ig_comments'] },
  { k: 'shares', lbl: 'Partilhas', icon: '↗', field: ['shares', 'ig_shares'], resumoOnly: true },
];

function igMetricValue(metrics, fields) {
  for (const f of fields) {
    if (metrics && metrics[f] !== null && metrics[f] !== undefined && metrics[f] !== '') {
      return metrics[f];
    }
  }
  return null;
}

function igMetricsTiles(metrics, postPanel) {
  const items = IG_METRIC_DEFS.filter((m) => !m.resumoOnly || !postPanel);
  return items.map((m) => {
    const v = igMetricValue(metrics, m.field);
    return `
    <div class="ig-metric-tile ig-metric-tile--${m.k}" title="${m.lbl}">
      <span class="ig-metric-icon" aria-hidden="true">${m.icon}</span>
      <span class="ig-metric-val">${igFmtN(v)}</span>
      <span class="ig-metric-lbl">${m.lbl}</span>
    </div>
  `;
  }).join('');
}

function igPodeExcluirPost(post) {
  const estado = post?.estado || igPostEstadoAtual();
  const id = parseInt(post?.id ?? document.getElementById('igPostId')?.value, 10) || 0;
  return id > 0 && estado !== 'publicado' && estado !== 'publicando';
}

function igAtualizarBotoesPost(post) {
  const btnDel = document.getElementById('igBtnExcluir');
  if (btnDel) btnDel.style.display = igPodeExcluirPost(post) ? '' : 'none';
}

async function igExcluirPost() {
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) return;
  const titulo = (document.getElementById('igBriefing')?.value || document.getElementById('igLegenda')?.value || '').slice(0, 50);
  if (!confirm(`Excluir o post #${id}${titulo ? ` (“${titulo}…”)` : ''}? Esta ação não pode ser desfeita.`)) return;
  const r = await post('ig_post_excluir', { id });
  if (r.error) return toast(r.error, 'err');
  toast('Post excluído', 'ok');
  igFecharEditor();
  igLoadPosts();
}

function igRenderPostMetrics(post) {
  const box = document.getElementById('igPostMetricsBox');
  const grid = document.getElementById('igPostMetricsGrid');
  const meta = document.getElementById('igPostInsightsMeta');
  if (!box || !grid) return;
  if (!post || post.estado !== 'publicado') {
    box.style.display = 'none';
    igAtualizarBotoesPost(post);
    return;
  }
  box.style.display = '';
  grid.innerHTML = igMetricsTiles(post, true);
  igAtualizarBotoesPost(post);
  if (meta) {
    if (post.insights_at) {
      meta.textContent = 'Atualizado em ' + String(post.insights_at).slice(0, 16).replace('T', ' ');
    } else if (post.insights_erro) {
      meta.innerHTML = '<span style="color:#f88">' + esc(post.insights_erro) + '</span> — reconecte Meta com permissão insights ou tente de novo.';
    } else {
      meta.textContent = 'Ainda sem dados da Meta (pode levar algumas horas após publicar).';
    }
  }
}

async function igLoadHorarioHint() {
  const el = document.getElementById('igHorarioHint');
  if (!el) return;
  const d = await api('ig_insights_sugerir_horario');
  if (d.mensagem) el.textContent = d.mensagem;
}

async function igAplicarHorarioSugerido() {
  const d = await api('ig_insights_sugerir_horario');
  const msg = document.getElementById('igHorarioMsg');
  if (d.error) return toast(d.error, 'err');
  if (!d.sugestao_datetime) {
    if (msg) msg.textContent = d.mensagem || '';
    return toast(d.mensagem || 'Sem dados de horário', 'warn');
  }
  const loc = new Date(d.sugestao_datetime.replace(' ', 'T'));
  if (!isNaN(loc)) {
    const pad = (n) => String(n).padStart(2, '0');
    document.getElementById('igPublishAt').value =
      `${loc.getFullYear()}-${pad(loc.getMonth() + 1)}-${pad(loc.getDate())}T${pad(loc.getHours())}:${pad(loc.getMinutes())}`;
  }
  if (msg) msg.textContent = d.mensagem || '';
  toast('Horário sugerido aplicado', 'ok');
}

async function igGerarPautaMetricas() {
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  }
  if (!id) return toast('Crie um rascunho primeiro', 'err');
  const tom = document.getElementById('igBriefingTom')?.value || '';
  const r = await post('ig_ia_pauta_metricas', { briefing_tom: tom });
  if (r.error) return toast(r.error, 'err');
  if (r.briefing) document.getElementById('igBriefing').value = r.briefing;
  toast('Pauta gerada com base nos melhores posts — use Gerar sugestões', 'ok');
}

function igSyncPreviewLayout(tipo) {
  const t = tipo || document.getElementById('igMediaType')?.value || 'feed';
  const prev = document.getElementById('igPreviewFeed');
  if (prev) prev.classList.toggle('ig-preview-feed--reels', t === 'reels');
}

async function igOnMediaTypeChange() {
  const tipo = document.getElementById('igMediaType')?.value || 'feed';
  igSyncPreviewLayout(tipo);
  const feed = document.getElementById('igFeedUpload');
  const car = document.getElementById('igCarouselUpload');
  const reels = document.getElementById('igReelsUpload');
  if (feed) feed.style.display = (tipo === 'feed') ? '' : 'none';
  if (car) car.style.display = tipo === 'carousel' ? '' : 'none';
  if (reels) reels.style.display = tipo === 'reels' ? '' : 'none';
  const iaBox = document.getElementById('igIaImagemBox');
  if (iaBox) iaBox.style.display = tipo === 'reels' ? 'none' : '';
  const iaSlide = document.getElementById('igIaSlideWrap');
  if (iaSlide) iaSlide.style.display = tipo === 'carousel' ? '' : 'none';
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  }
  if (id) await post('ig_post_set_media_type', { post_id: id, media_type: tipo });
}

function igRenderCarouselSlides() {
  const box = document.getElementById('igCarouselSlides');
  if (!box) return;
  if (!igCarouselSlides.length) {
    box.innerHTML = '<span style="font-size:.7rem;color:var(--txt3)">Nenhum slide</span>';
    return;
  }
  box.innerHTML = igCarouselSlides.map((s, i) => `
    <div style="position:relative;width:56px;height:56px;border-radius:6px;overflow:hidden;border:1px solid var(--rim)">
      <img src="${esc(s.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">
      <button type="button" onclick="igRemoveSlide(${s.id})" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border:none;border-radius:50%;background:rgba(0,0,0,.65);color:#fff;font-size:.65rem;cursor:pointer">×</button>
      <span style="position:absolute;bottom:2px;left:4px;font-size:.6rem;color:#fff;text-shadow:0 0 3px #000">${i + 1}</span>
    </div>
  `).join('');
}

async function igUploadSlide() {
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  }
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  const file = document.getElementById('igCarouselFile')?.files?.[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('post_id', String(id));
  fd.append('imagem', file);
  const r = await postMultipart('ig_post_upload_slide', fd);
  if (r.error) return toast(r.error, 'err');
  igCarouselSlides = r.slides || [];
  igRenderCarouselSlides();
  if (igCarouselSlides[0]?.imagem_url) {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(igCarouselSlides[0].imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
  }
  document.getElementById('igCarouselFile').value = '';
  toast(`Slide ${r.count || igCarouselSlides.length} adicionado`, 'ok');
  igLoadPosts();
}

async function igUploadVideo() {
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  }
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  const file = document.getElementById('igVideoFile')?.files?.[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('post_id', String(id));
  fd.append('video', file);
  toast('A enviar vídeo… pode demorar em ficheiros grandes', 'ok');
  const r = await postMultipart('ig_post_upload_video', fd);
  if (r.error) return toast(r.error, 'err');
  if (r.video_url) {
    document.getElementById('igPreviewImg').innerHTML = `<video src="${esc(r.video_url)}" controls playsinline style="width:100%;height:100%;object-fit:cover"></video>`;
    const vi = document.getElementById('igVideoInfo');
    if (vi) vi.innerHTML = `Vídeo pronto (${(file.size / 1024 / 1024).toFixed(1)} MB) · <a href="${esc(r.video_url)}" target="_blank" rel="noopener" style="color:var(--cyan)">URL pública</a>`;
  }
  document.getElementById('igVideoFile').value = '';
  toast('Vídeo enviado', 'ok');
  igLoadPosts();
}

async function igRemoveSlide(slideId) {
  const postId = parseInt(document.getElementById('igPostId').value, 10);
  const r = await post('ig_post_remove_slide', { post_id: postId, slide_id: slideId });
  if (r.error) return toast(r.error, 'err');
  igCarouselSlides = r.slides || [];
  igRenderCarouselSlides();
  igLoadPosts();
}

async function igLoadResumo() {
  igApLoad(); // piloto automático (cartão logo abaixo do desempenho)
  igAcervoLoad(); // telas reais do sistema
  const card = document.getElementById('igInsightsCard');
  const grid = document.getElementById('igMetricsGrid');
  const sub = document.getElementById('igInsightsSub');
  const melhor = document.getElementById('igMelhorPost');
  if (!card || !grid) return;
  const d = await api('ig_insights_resumo');
  if (d.error) {
    card.style.display = 'none';
    return;
  }
  const r = d.resumo || {};
  if ((r.posts_publicados || 0) === 0) {
    card.style.display = 'none';
    return;
  }
  card.style.display = '';
  if (sub) {
    sub.textContent = `${r.posts_com_metricas || 0} de ${r.posts_publicados || 0} posts com métricas · média alcance ${igFmtN(r.media_reach)}`;
  }
  grid.innerHTML = `
    ${igMetricsTiles({ reach: r.reach_total, views: r.views_total, saves: r.saves_total, likes: r.likes_total, comments: r.comments_total, shares: null })}
  `;
  if (melhor && r.melhor_post) {
    melhor.style.display = '';
    const mp = r.melhor_post;
    const link = mp.permalink
      ? `<a href="${esc(mp.permalink)}" target="_blank" rel="noopener noreferrer" style="color:var(--cyan)">Ver post ↗</a>`
      : '';
    melhor.innerHTML = `Melhor alcance: <strong>${igFmtN(mp.ig_reach)}</strong> · ${esc(mp.titulo)} ${link}`;
  } else if (melhor) {
    melhor.style.display = 'none';
  }
}

async function igSyncInsightsPost() {
  const id = parseInt(document.getElementById('igPostId').value, 10);
  if (!id) return;
  const r = await post('ig_insights_sync', { id, force: 1 });
  if (r.error) return toast(r.error, 'err');
  toast(r.cached ? 'Métricas em cache (atualizadas há menos de 1 h)' : 'Métricas atualizadas', 'ok');
  await igAbrirPost(id);
  igLoadPosts();
  igLoadResumo();
}

async function igSyncInsightsAll() {
  const st = await api('ig_conta_status');
  if (st.insights_permission === false) {
    return toast(st.insights_hint || 'Reconecte a Meta com permissão instagram_manage_insights', 'err');
  }
  const r = await post('ig_insights_sync', { limit: 20, force: 1 });
  if (r.error) return toast(r.error, 'err');
  const msg = r.synced !== undefined
    ? `Sincronizados: ${r.synced} ok, ${r.failed || 0} falha(s)`
    : 'Métricas atualizadas';
  toast(msg, r.failed ? 'warn' : 'ok');
  if (r.errors?.length) console.warn('ig insights', r.errors);
  igLoadPosts();
  igLoadResumo();
  const id = parseInt(document.getElementById('igPostId').value, 10);
  if (id) igAbrirPost(id);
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

function igRenderScore(data) {
  const box = document.getElementById('igScoreBox');
  const val = document.getElementById('igScoreValor');
  const bar = document.getElementById('igScoreBar');
  const list = document.getElementById('igScoreDicas');
  if (!box || !val || !bar || !list) return;
  if (!data || !document.getElementById('igLegenda')?.value.trim()) {
    box.style.display = 'none';
    return;
  }
  igLastScore = data;
  box.style.display = '';
  const pct = Math.round((data.score / (data.max || 100)) * 100);
  val.textContent = `${data.score}/${data.max || 100} · ${data.nivel === 'bom' ? 'Bom' : data.nivel === 'regular' ? 'Regular' : 'Fraco'}`;
  const cor = data.nivel === 'bom' ? 'var(--green)' : data.nivel === 'regular' ? 'var(--amber)' : '#f88';
  bar.style.width = pct + '%';
  bar.style.background = cor;
  val.style.color = cor;
  list.innerHTML = (data.dicas || []).map((d) => `<li>${esc(d)}</li>`).join('') || '<li style="list-style:none;margin-left:-1rem;color:var(--green)">Legenda pronta para aprovar.</li>';
}

function igAgendarAvaliacaoLegenda() {
  clearTimeout(igScoreTimer);
  igScoreTimer = setTimeout(igAvaliarLegenda, 450);
}

async function igAvaliarLegenda() {
  const leg = document.getElementById('igLegenda')?.value.trim() || '';
  if (!leg) {
    igRenderScore(null);
    return;
  }
  const r = await post('ig_post_avaliar_legenda', {
    legenda: leg,
    hashtags: document.getElementById('igHashtags')?.value.trim() || '',
  });
  if (r.error) return;
  igRenderScore(r);
}

async function igConfirmarSeScoreBaixo(acaoLabel) {
  await igAvaliarLegenda();
  if (igLastScore.score >= 55) return true;
  return confirm(
    `A legenda está com pontuação ${igLastScore.score}/100 (${igLastScore.nivel}).\n`
    + `Recomendamos melhorar antes de ${acaoLabel}.\n\nContinuar mesmo assim?`
  );
}

async function igSalvarRascunho() {
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  const body = {
    id,
    ...igBriefingPayload(),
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
  const r = await post('ig_post_gerar_sugestoes', { id, ...igBriefingPayload() });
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
  if (!(await igConfirmarSeScoreBaixo('aprovar'))) return;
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

async function igPollPublicacao(id, maxSec) {
  if (maxSec === undefined) {
    const mt = document.getElementById('igMediaType')?.value || 'feed';
    maxSec = mt === 'reels' ? 720 : 360;
  }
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
  if (!(await igConfirmarSeScoreBaixo('publicar'))) return;
  const isReels = document.getElementById('igMediaType')?.value === 'reels';
  igSetPublishing(true, isReels ? 'A publicar Reels… a Meta pode levar vários minutos' : 'A publicar no Instagram…');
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

// ── Imagem com IA: Claude descreve a cena, Google Gemini gera, sistema aplica a moldura ──
let igIaGerando = false;

function igIaImagemReset() {
  igIaTelaUsada = null;
  const sel = document.getElementById('igIaTela');
  if (sel) sel.value = 'auto';
  const painel = document.getElementById('igIaImagemPainel');
  if (painel) painel.style.display = 'none';
  ['igIaPrompt', 'igIaTitulo', 'igIaSlide'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  const cands = document.getElementById('igIaCandidatas');
  if (cands) cands.innerHTML = '';
}

function igIaBusy(btnId, on, txtOn) {
  const b = document.getElementById(btnId);
  if (!b) return;
  if (on) {
    b.dataset.txt = b.textContent;
    b.textContent = txtOn;
  } else if (b.dataset.txt) {
    b.textContent = b.dataset.txt;
  }
  b.disabled = !!on;
}

/** Garante o post salvo (com briefing e legenda atuais) e devolve o id. */
async function igIaPostId() {
  let id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) {
    await igSalvarRascunho();
    id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  } else if (!(await igSalvarSeEditavel())) {
    return 0;
  }
  return id;
}

async function igIaImagemAbrir() {
  const painel = document.getElementById('igIaImagemPainel');
  if (!painel) return;
  const aberto = painel.style.display !== 'none';
  painel.style.display = aberto ? 'none' : '';
  if (!aberto && !document.getElementById('igIaPrompt').value.trim()) {
    await igIaImagemPrompt();
  }
}

async function igIaImagemPrompt() {
  const legenda = document.getElementById('igLegenda').value.trim();
  const briefing = document.getElementById('igBriefing').value.trim();
  if (!briefing && !legenda) return toast('Escreva o briefing ou a legenda antes de gerar a imagem', 'err');
  const id = await igIaPostId();
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  igIaBusy('igIaPromptBtn', true, 'Escrevendo cena…');
  const r = await post('ig_ia_imagem_prompt', {
    post_id: id,
    tela: document.getElementById('igIaTela')?.value || 'auto',
    briefing,
    briefing_publico: document.getElementById('igBriefingPublico')?.value || '',
    legenda,
    slide: document.getElementById('igMediaType')?.value === 'carousel' ? (document.getElementById('igIaSlide')?.value || '') : '',
  });
  igIaBusy('igIaPromptBtn', false);
  if (r.error) return toast(r.error, 'err');
  document.getElementById('igIaPrompt').value = r.prompt || '';
  document.getElementById('igIaTitulo').value = r.titulo || '';
  igIaTelaUsada = r.tela_id || null;
  igIaTelaInfo();
}

async function igIaImagemGerar() {
  if (igIaGerando) return;
  const prompt = document.getElementById('igIaPrompt').value.trim();
  if (!prompt) return toast('Gere ou escreva a cena primeiro', 'err');
  const id = await igIaPostId();
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  igIaGerando = true;
  igIaBusy('igIaGerarBtn', true, 'Gerando… (até 30 s)');
  const box = document.getElementById('igIaCandidatas');
  const body = {
    post_id: id,
    prompt,
    titulo: document.getElementById('igIaTitulo').value.trim(),
    moldura: document.getElementById('igIaMoldura').checked,
    tela_id: igIaTelaUsada || 0,
  };
  const slots = [0, 1].map(() => {
    const el = document.createElement('div');
    el.className = 'ig-ia-cand';
    el.style.cssText = 'aspect-ratio:4/5;border:1px solid var(--rim);border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative';
    el.innerHTML = '<span class="spinner"></span>';
    box.prepend(el);
    return el;
  });
  let erro = '';
  await Promise.all(slots.map(async (el) => {
    const r = await post('ig_ia_imagem_gerar', body);
    if (r.error || !r.candidata) {
      erro = r.error || 'Falha ao gerar';
      el.remove();
      return;
    }
    igIaRenderCandidata(el, r.candidata, r.url);
  }));
  igIaGerando = false;
  igIaBusy('igIaGerarBtn', false);
  if (erro) toast(erro, 'err');
}

function igIaRenderCandidata(el, nome, url) {
  const carrossel = document.getElementById('igMediaType')?.value === 'carousel';
  el.innerHTML = `
    <img src="${esc(url)}" alt="Opção gerada por IA" style="width:100%;height:100%;object-fit:cover;cursor:zoom-in" onclick="window.open('${esc(url)}','_blank')">
    <button type="button" class="btn btn-primary btn-sm" style="position:absolute;left:4px;right:4px;bottom:4px;font-size:.65rem;padding:.25rem"
      onclick="igIaImagemUsar('${esc(nome)}', this)">${carrossel ? '+ Adicionar ao carrossel' : 'Usar esta'}</button>`;
}

async function igIaImagemUsar(nome, btn) {
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) return;
  const carrossel = document.getElementById('igMediaType')?.value === 'carousel';
  if (btn) btn.disabled = true;
  const r = await post('ig_ia_imagem_usar', { post_id: id, candidata: nome, destino: carrossel ? 'slide' : 'feed' });
  if (r.error) {
    if (btn) btn.disabled = false;
    return toast(r.error, 'err');
  }
  btn?.closest('.ig-ia-cand')?.remove();
  if (carrossel) {
    igCarouselSlides = r.slides || [];
    igRenderCarouselSlides();
    if (igCarouselSlides[0]?.imagem_url) {
      document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(igCarouselSlides[0].imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
    }
    toast(`Slide ${r.count || igCarouselSlides.length} adicionado`, 'ok');
  } else {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(r.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
    toast('Imagem aplicada ao post', 'ok');
  }
  igLoadPosts();
}

// ── Reels com IA: Claude descreve, Google Gemini Omni Flash gera em segundo plano, ffmpeg aplica a marca ──
let igIaVideoTimer = null;
const IG_IA_VIDEO_USD_S = { '720p': 0.07, '1080p': 0.104 };

function igIaVideoReset() {
  if (igIaVideoTimer) clearTimeout(igIaVideoTimer);
  igIaVideoTimer = null;
  const painel = document.getElementById('igIaVideoPainel');
  if (painel) painel.style.display = 'none';
  ['igIaVideoPrompt', 'igIaVideoTitulo', 'igIaVideoNarracao'].forEach((id) => { const el = document.getElementById(id); if (el) el.value = ''; });
  ['igIaVideoStatus', 'igIaVideoResultado'].forEach((id) => { const el = document.getElementById(id); if (el) el.innerHTML = ''; });
  igIaVideoBotao(false);
}

function igIaVideoNarrando() {
  return !!document.getElementById('igIaVideoNarrar')?.checked;
}

function igIaVideoNarrarUi() {
  const on = igIaVideoNarrando();
  const box = document.getElementById('igIaVideoNarrBox');
  if (box) box.style.display = on ? '' : 'none';
  const seg = document.getElementById('igIaVideoSegundos');
  if (seg) seg.style.display = on ? 'none' : '';
  igIaVideoCusto();
}

/** Duração estimada: com narração, pelas palavras (~2,4 por segundo + tela final), até 15 s. */
function igIaVideoSegundosEstimados() {
  if (!igIaVideoNarrando()) return parseInt(document.getElementById('igIaVideoSegundos')?.value || '8', 10);
  const palavras = (document.getElementById('igIaVideoNarracao')?.value || '').trim().split(/\s+/).filter(Boolean).length;
  return Math.max(6, Math.min(15, Math.ceil(palavras / 2.4 + 2.9)));
}

function igIaVideoCusto() {
  const s = igIaVideoSegundosEstimados();
  const r = document.getElementById('igIaVideoResolucao')?.value || '720p';
  const usd = (s * (IG_IA_VIDEO_USD_S[r] || 0.07)).toFixed(2);
  const el = document.getElementById('igIaVideoCusto');
  if (el) el.textContent = `Google Gemini Omni · ${s} s · estimativa US$ ${usd} por vídeo · leva cerca de 1 minuto`;
  return usd;
}

function igIaVideoBotao(gerando) {
  const b = document.getElementById('igIaVideoGerarBtn');
  if (!b) return;
  b.disabled = !!gerando;
  b.textContent = gerando ? 'Gerando…' : 'Gerar vídeo';
}

document.addEventListener('input', (e) => { if (e.target?.id === 'igIaVideoNarracao') igIaVideoCusto(); });

async function igIaVideoAbrir() {
  const painel = document.getElementById('igIaVideoPainel');
  if (!painel) return;
  const aberto = painel.style.display !== 'none';
  painel.style.display = aberto ? 'none' : '';
  if (aberto) return;
  igIaVideoCusto();
  // Retoma uma geração em andamento (ou já pronta) deste post.
  await igIaVideoConsultar(true);
  if (!document.getElementById('igIaVideoPrompt').value.trim() && !igIaVideoTimer
      && !document.getElementById('igIaVideoResultado').innerHTML.trim()) {
    await igIaVideoPromptGerar();
  }
}

async function igIaVideoPromptGerar() {
  const legenda = document.getElementById('igLegenda').value.trim();
  const briefing = document.getElementById('igBriefing').value.trim();
  if (!briefing && !legenda) return toast('Escreva o briefing ou a legenda antes de gerar o vídeo', 'err');
  const id = await igIaPostId();
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  igIaBusy('igIaVideoPromptBtn', true, 'Escrevendo cena…');
  const r = await post('ig_ia_video_prompt', {
    post_id: id, briefing, legenda,
    briefing_publico: document.getElementById('igBriefingPublico')?.value || '',
    segundos: document.getElementById('igIaVideoSegundos')?.value || 8,
    narracao: igIaVideoNarrando(),
    tela: document.getElementById('igIaVideoTela')?.value || 'auto',
  });
  igIaBusy('igIaVideoPromptBtn', false);
  if (r.error) return toast(r.error, 'err');
  // A IA escolheu a tela/foto do final: mostra no seletor (a narração já fala dela).
  const selTela = document.getElementById('igIaVideoTela');
  if (selTela && r.tela_id && Array.from(selTela.options).some((o) => o.value === String(r.tela_id))) selTela.value = String(r.tela_id);
  document.getElementById('igIaVideoPrompt').value = r.prompt || '';
  document.getElementById('igIaVideoTitulo').value = r.titulo || '';
  if (r.narracao !== undefined) document.getElementById('igIaVideoNarracao').value = r.narracao || '';
  igIaVideoCusto();
}

async function igIaVideoGerar() {
  const prompt = document.getElementById('igIaVideoPrompt').value.trim();
  if (!prompt) return toast('Gere ou escreva a cena primeiro', 'err');
  const narracao = igIaVideoNarrando() ? document.getElementById('igIaVideoNarracao').value.trim() : '';
  if (igIaVideoNarrando() && !narracao) return toast('Escreva a narração ou desmarque a opção de narração', 'err');
  const usd = igIaVideoCusto();
  if (!confirm(`Gerar o vídeo custa cerca de US$ ${usd} no Google. Continuar?`)) return;
  const id = await igIaPostId();
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  igIaVideoBotao(true);
  const r = await post('ig_ia_video_gerar', {
    post_id: id, prompt,
    titulo: document.getElementById('igIaVideoTitulo').value.trim(),
    segundos: document.getElementById('igIaVideoSegundos').value,
    resolucao: document.getElementById('igIaVideoResolucao').value,
    narracao_texto: narracao,
    voz: document.getElementById('igIaVideoVoz')?.value || 'masculina',
    tela_id: parseInt(document.getElementById('igIaVideoTela')?.value, 10) || 0,
  });
  if (r.error) {
    igIaVideoBotao(false);
    return toast(r.error, 'err');
  }
  document.getElementById('igIaVideoResultado').innerHTML = '';
  document.getElementById('igIaVideoStatus').innerHTML = '<span class="spinner"></span> Gerando no Google… pode continuar editando o post.';
  igIaVideoTimer = setTimeout(() => igIaVideoConsultar(false), 8000);
}

async function igIaVideoConsultar(silencioso) {
  igIaVideoTimer = null;
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) return;
  const r = await post('ig_ia_video_status', { post_id: id });
  if (String(id) !== document.getElementById('igPostId').value) return; // trocou de post
  const st = document.getElementById('igIaVideoStatus');
  if (r.error) {
    if (!silencioso) toast(r.error, 'err');
    igIaVideoBotao(false);
    return;
  }
  if (r.status === 'in_progress') {
    igIaVideoBotao(true);
    st.innerHTML = `<span class="spinner"></span> Gerando no Google… ${r.segundos ? r.segundos + ' s' : ''}`;
    igIaVideoTimer = setTimeout(() => igIaVideoConsultar(false), 8000);
    return;
  }
  igIaVideoBotao(false);
  if (r.status === 'failed') {
    st.textContent = '';
    if (!silencioso) toast(r.error || 'Falha ao gerar o vídeo', 'err');
    return;
  }
  if (r.status === 'completed' && r.url) {
    st.textContent = 'Vídeo pronto. Confira antes de usar:';
    document.getElementById('igIaVideoResultado').innerHTML = `
      <video src="${esc(r.url)}" controls playsinline style="width:100%;max-height:420px;border-radius:8px;background:#000"></video>
      <button type="button" class="btn btn-primary btn-sm" style="width:100%;margin-top:.35rem" onclick="igIaVideoUsar('${esc(r.candidata)}', this)">Usar este vídeo</button>`;
    if (!silencioso) toast('Vídeo gerado', 'ok');
    return;
  }
  st.textContent = '';
}

async function igIaVideoUsar(nome, btn) {
  const id = parseInt(document.getElementById('igPostId').value, 10) || 0;
  if (!id) return;
  if (btn) btn.disabled = true;
  const r = await post('ig_ia_video_usar', { post_id: id, candidata: nome });
  if (r.error) {
    if (btn) btn.disabled = false;
    return toast(r.error, 'err');
  }
  document.getElementById('igIaVideoResultado').innerHTML = '';
  document.getElementById('igIaVideoStatus').textContent = 'Vídeo aplicado ao post.';
  document.getElementById('igPreviewImg').innerHTML = `<video src="${esc(r.video_url)}" controls playsinline style="width:100%;height:100%;object-fit:cover"></video>`;
  toast('Vídeo aplicado ao Reels', 'ok');
  igLoadPosts();
}


// ── Piloto automático: posta sozinho nos dias/horário configurados e mostra o ranking de assuntos ──
const IG_AP_DIAS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
const IG_AP_ESTADO = { agendado: 'agendado', em_revisao: 'aguardando sua aprovação', aprovado: 'aprovado', publicado: 'publicado', rascunho: 'cancelado', falha: 'falhou', publicando: 'publicando' };

function igApRender(d) {
  const c = d.config || {};
  const resumo = document.getElementById('igApResumo');
  if (resumo) {
    resumo.innerHTML = c.ativo && (c.dias || []).length
      ? `<span style="color:var(--green)">● Ligado</span> · ${c.dias.map((x) => IG_AP_DIAS[x]).join(' e ')} às ${c.hora}h · ${d.posts_auto || 0} post(s) automático(s) até agora`
      : '<span style="color:var(--txt3)">● Desligado</span> · clique em Configurar para ligar';
  }
  const dias = document.getElementById('igApDias');
  if (dias) {
    dias.innerHTML = IG_AP_DIAS.map((nome, i) => {
      const on = (c.dias || []).includes(i);
      const fmt = (c.formatos || {})[String(i)] || 'feed';
      return `<label style="display:flex;align-items:center;gap:.4rem">
        <input type="checkbox" class="igApDia" value="${i}" ${on ? 'checked' : ''}> <span style="width:4.8rem">${nome}</span>
        <select class="igApFmt ig-field-select ig-field-select--sm" data-dia="${i}" style="width:auto;margin:0">
          <option value="feed" ${fmt === 'feed' ? 'selected' : ''}>Imagem</option>
          <option value="reels" ${fmt === 'reels' ? 'selected' : ''}>Reels</option>
        </select></label>`;
    }).join('');
  }
  const hora = document.getElementById('igApHora');
  if (hora && !hora.options.length) {
    for (let h = 6; h <= 22; h++) hora.add(new Option(`${String(h).padStart(2, '0')}:00`, String(h)));
  }
  if (hora) hora.value = String(c.hora || 9);
  const set = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
  set('igApModo', c.modo || 'avisar');
  set('igApEmail', c.email || '');
  set('igApRelatorio', c.relatorio || 'mensal');
  set('igApVoz', c.voz || 'masculina');
  const ativo = document.getElementById('igApAtivo');
  if (ativo) ativo.checked = !!c.ativo;

  const prox = document.getElementById('igApProximos');
  if (prox) {
    prox.innerHTML = (d.proximos || []).length ? d.proximos.map((s) => {
      const dt = new Date(s.quando.replace(' ', 'T'));
      const quando = `${IG_AP_DIAS[dt.getDay()].slice(0, 3)} ${dt.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' })} ${String(dt.getHours()).padStart(2, '0')}h`;
      const fmt = s.formato === 'reels' ? 'Reels' : 'Imagem';
      if (!s.post) return `<div style="color:var(--txt3)">${esc(quando)} · ${fmt} · preparado 24h antes</div>`;
      const midia = s.post.midia_pronta ? '' : ' · <span style="color:var(--amber)">mídia em geração</span>';
      return `<div><a href="#" onclick="igAbrirPost(${s.post.id});return false">${esc(quando)} · ${fmt} · <b>${esc(s.post.tema || '')}</b></a> · ${esc(IG_AP_ESTADO[s.post.estado] || s.post.estado)}${midia}</div>`;
    }).join('') : '<div style="color:var(--txt3)">Escolha os dias em Configurar.</div>';
  }

  const rk = document.getElementById('igApRanking');
  if (rk) {
    const r = d.ranking || [];
    rk.innerHTML = r.length ? `<table style="width:100%;border-collapse:collapse">
      <tr style="color:var(--txt3);font-size:.66rem"><th style="text-align:left">Assunto</th><th>Posts</th><th>Alcance</th><th>Salvos</th><th>Pontos</th></tr>
      ${r.slice(0, 6).map((x, i) => `<tr style="border-top:1px solid var(--rim)">
        <td style="padding:.2rem 0">${i === 0 ? '🏆 ' : ''}${x.melhor_permalink ? `<a href="${esc(x.melhor_permalink)}" target="_blank" rel="noopener">${esc(x.label)}</a>` : esc(x.label)}</td>
        <td style="text-align:center">${x.posts}</td><td style="text-align:center">${x.alcance_medio}</td>
        <td style="text-align:center">${x.salvos}</td><td style="text-align:center"><b>${x.score_medio}</b></td></tr>`).join('')}
      </table><div style="font-size:.62rem;color:var(--txt3);margin-top:.3rem">Pontos = alcance + salvos×5 + curtidas×2 + comentários×3 (média por post)</div>`
      : '<div style="color:var(--txt3)">Ainda sem posts com métricas.</div>';
  }
}

async function igApLoad() {
  const d = await api('ig_autopilot_get');
  if (d.error) {
    const r = document.getElementById('igApResumo');
    if (r) r.textContent = d.error;
    return;
  }
  igApRender(d);
}

function igApToggleConfig() {
  const el = document.getElementById('igApConfig');
  if (el) el.style.display = el.style.display === 'none' ? '' : 'none';
}

async function igApSalvar() {
  const dias = Array.from(document.querySelectorAll('.igApDia')).filter((x) => x.checked).map((x) => parseInt(x.value, 10));
  const formatos = {};
  document.querySelectorAll('.igApFmt').forEach((s) => { formatos[s.dataset.dia] = s.value; });
  const ativo = document.getElementById('igApAtivo').checked;
  if (ativo && !dias.length) return toast('Escolha ao menos um dia', 'err');
  const email = document.getElementById('igApEmail').value.trim();
  if (ativo && document.getElementById('igApModo').value !== 'silencioso' && !email) return toast('Informe o e-mail para os avisos', 'err');
  const d = await post('ig_autopilot_salvar', {
    ativo, dias, formatos, email,
    hora: parseInt(document.getElementById('igApHora').value, 10),
    modo: document.getElementById('igApModo').value,
    relatorio: document.getElementById('igApRelatorio').value,
    voz: document.getElementById('igApVoz')?.value || 'masculina',
  });
  if (d.error) return toast(d.error, 'err');
  igApRender(d);
  document.getElementById('igApConfig').style.display = 'none';
  toast(ativo ? 'Piloto automático ligado' : 'Configuração salva', 'ok');
}

async function igApPrepararAgora() {
  if (!confirm('Preparar agora o post do próximo horário? Ele gera legenda e mídia (custo do Google) e fica agendado para o horário.')) return;
  const b = document.getElementById('igApPrepararBtn');
  if (b) { b.disabled = true; b.textContent = 'Preparando… (até 1 min)'; }
  const d = await post('ig_autopilot_preparar_agora', {});
  if (b) { b.disabled = false; b.textContent = 'Preparar próximo agora'; }
  if (d.error) return toast(d.error, 'err');
  igApRender(d);
  igLoadPosts();
  toast('Post preparado e agendado', 'ok');
}


// ── Telas do sistema (acervo de prints reais) ──
var igAcervoTelas = [];
var igIaTelaUsada = null;

async function igAcervoLoad() {
  const d = await api('ig_acervo_listar');
  if (d.error) return;
  igAcervoRender(d);
}

function igAcervoRender(d) {
  igAcervoTelas = d.telas || [];
  const sis = d.sistemas || {};
  const rotulo = (t) => (t.tipo === 'foto' ? 'Foto real' : `${esc(sis[t.sistema] || t.sistema)} · ${t.formato}`);
  const selSis = document.getElementById('igAcervoSistema');
  if (selSis && !selSis.options.length) Object.entries(sis).forEach(([k, v]) => selSis.add(new Option(v, k)));
  const grid = document.getElementById('igAcervoGrid');
  if (grid) {
    grid.innerHTML = igAcervoTelas.length ? igAcervoTelas.map((t) => `
      <div style="border:1px solid var(--rim);border-radius:8px;padding:.45rem;display:flex;flex-direction:column;gap:.3rem;${t.ativo ? '' : 'opacity:.5'}">
        <a href="${esc(t.url)}" target="_blank" rel="noopener"><img src="${esc(t.url)}" alt="${esc(t.titulo)}" style="width:100%;height:120px;object-fit:contain;background:#0a0f18;border-radius:6px"></a>
        <input type="text" value="${esc(t.titulo)}" maxlength="120" data-campo="titulo" data-id="${t.id}" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem;color:var(--txt);font-size:.72rem;font-weight:600">
        <textarea rows="2" maxlength="500" data-campo="descricao" data-id="${t.id}" style="resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem;color:var(--txt2);font-size:.66rem">${esc(t.descricao)}</textarea>
        <div style="display:flex;gap:.3rem;align-items:center;font-size:.64rem;color:var(--txt3)">
          <label style="display:flex;gap:.2rem;align-items:center"><input type="checkbox" data-campo="ativo" data-id="${t.id}" ${t.ativo ? 'checked' : ''}> ativa</label>
          <span style="flex:1">${rotulo(t)}</span>
        </div>
        <div style="display:flex;gap:.3rem">
          <button type="button" class="btn btn-secondary btn-sm" style="flex:1;font-size:.64rem;padding:.2rem" onclick="igAcervoSalvar(${t.id})">Salvar</button>
          <button type="button" class="btn btn-secondary btn-sm" style="font-size:.64rem;padding:.2rem .4rem" onclick="igAcervoRemover(${t.id})" title="Remover">🗑</button>
        </div>
      </div>`).join('') : '<div style="color:var(--txt3);font-size:.74rem">Nada ainda. Adicione prints do app e do painel (conta demo) e fotos de instalações.</div>';
  }
  // Seletores de tela/foto no editor de imagem e no de Reels.
  const opcoes = igAcervoTelas.filter((t) => t.ativo)
    .map((t) => `<option value="${t.id}">${t.tipo === 'foto' ? '📷 ' : ''}${esc(t.titulo)}</option>`).join('');
  [['igIaTela', 'Automático (a IA escolhe se combinar)'], ['igIaVideoTela', 'Automático (a IA escolhe e a narração apresenta)']].forEach(([idSel, auto]) => {
    const sel = document.getElementById(idSel);
    if (!sel) return;
    const atual = sel.value;
    sel.innerHTML = `<option value="auto">${auto}</option><option value="nenhuma">Nenhuma</option>` + opcoes;
    if (Array.from(sel.options).some((o) => o.value === atual)) sel.value = atual;
  });
}

function igAcervoTipoUi() {
  const foto = document.getElementById('igAcervoTipo')?.value === 'foto';
  document.getElementById('igAcervoSistema').style.display = foto ? 'none' : '';
  document.getElementById('igAcervoFotoAviso').style.display = foto ? '' : 'none';
  document.getElementById('igAcervoTitulo').placeholder = foto ? 'Título (ex.: Gateway na casa de máquinas)' : 'Título (ex.: Extrato por apartamento)';
  document.getElementById('igAcervoDescricao').placeholder = foto
    ? 'O que a foto mostra (a IA usa isto para escolher a foto certa para cada post)'
    : 'O que a tela mostra (a IA usa isto para escolher a tela certa para cada post)';
}

function igAcervoToggleForm() {
  const f = document.getElementById('igAcervoForm');
  if (f) f.style.display = f.style.display === 'none' ? '' : 'none';
}

async function igAcervoEnviar() {
  const file = document.getElementById('igAcervoArquivo')?.files?.[0];
  const titulo = document.getElementById('igAcervoTitulo').value.trim();
  const tipo = document.getElementById('igAcervoTipo')?.value || 'tela';
  if (!file) return toast(tipo === 'foto' ? 'Escolha a foto' : 'Escolha a imagem da tela', 'err');
  if (!titulo) return toast('Dê um título', 'err');
  const fd = new FormData();
  fd.append('imagem', file);
  fd.append('tipo', tipo);
  fd.append('titulo', titulo);
  fd.append('descricao', document.getElementById('igAcervoDescricao').value.trim());
  fd.append('sistema', document.getElementById('igAcervoSistema').value);
  const r = await postMultipart('ig_acervo_upload', fd);
  if (r.error) return toast(r.error, 'err');
  ['igAcervoArquivo', 'igAcervoTitulo', 'igAcervoDescricao'].forEach((i) => { document.getElementById(i).value = ''; });
  igAcervoRender(r);
  toast(tipo === 'foto' ? 'Foto adicionada ao acervo' : 'Tela adicionada ao acervo', 'ok');
}

async function igAcervoSalvar(id) {
  const v = (campo) => document.querySelector(`[data-id="${id}"][data-campo="${campo}"]`);
  const t = igAcervoTelas.find((x) => x.id === id) || {};
  const r = await post('ig_acervo_salvar', {
    id, titulo: v('titulo').value.trim(), descricao: v('descricao').value.trim(), ativo: v('ativo').checked, sistema: t.sistema,
  });
  if (r.error) return toast(r.error, 'err');
  igAcervoRender(r);
  toast('Tela atualizada', 'ok');
}

async function igAcervoRemover(id) {
  if (!confirm('Remover esta tela do acervo?')) return;
  const r = await post('ig_acervo_remover', { id });
  if (r.error) return toast(r.error, 'err');
  igAcervoRender(r);
}

function igIaTelaMudou() {
  const v = document.getElementById('igIaTela')?.value || 'auto';
  igIaTelaUsada = /^\d+$/.test(v) ? parseInt(v, 10) : (v === 'nenhuma' ? null : igIaTelaUsada);
  igIaTelaInfo();
}

function igIaTelaInfo() {
  const btn = document.getElementById('igIaTelaPostBtn');
  const t = igAcervoTelas.find((x) => x.id === igIaTelaUsada);
  if (btn) {
    btn.textContent = !t ? '📱 Post com a tela ou foto real (sem IA, grátis)'
      : (t.tipo === 'foto' ? `📷 Post com a foto real: ${t.titulo} (sem IA)` : `📱 Post com a tela real: ${t.titulo} (sem IA)`);
  }
}

async function igIaPostTelaReal() {
  const telaId = igIaTelaUsada || parseInt(document.getElementById('igIaTela')?.value, 10) || 0;
  if (!telaId) return toast('Escolha a tela ou foto em "Tela ou foto real"', 'err');
  const id = await igIaPostId();
  if (!id) return toast('Salve o rascunho primeiro', 'err');
  const carrossel = document.getElementById('igMediaType')?.value === 'carousel';
  igIaBusy('igIaTelaPostBtn', true, 'Montando…');
  const r = await post('ig_acervo_post', {
    post_id: id, tela_id: telaId, titulo: document.getElementById('igIaTitulo').value.trim(), destino: carrossel ? 'slide' : 'feed',
  });
  igIaBusy('igIaTelaPostBtn', false);
  igIaTelaInfo();
  if (r.error) return toast(r.error, 'err');
  if (carrossel) {
    igCarouselSlides = r.slides || [];
    igRenderCarouselSlides();
    if (igCarouselSlides[0]?.imagem_url) {
      document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(igCarouselSlides[0].imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
    }
    toast(`Slide ${r.count || igCarouselSlides.length} adicionado`, 'ok');
  } else {
    document.getElementById('igPreviewImg').innerHTML = `<img src="${esc(r.imagem_url)}" alt="" style="width:100%;height:100%;object-fit:cover">`;
    toast('Post com a tela real aplicado', 'ok');
  }
  igLoadPosts();
}
