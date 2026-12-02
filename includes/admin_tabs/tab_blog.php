<div class="tab-content" id="tab-blog">
  <div class="page-header">
    <div>
      <div class="page-title">Blog — Landing Page</div>
      <div class="page-sub">Artigos SEO · IA · revisão · publicação no site</div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <a class="btn btn-secondary btn-sm" href="/blog/" target="_blank" rel="noopener">↗ Ver blog</a>
      <button class="btn btn-secondary" type="button" onclick="blogLoadPosts()">↺ Atualizar</button>
      <button class="btn btn-primary" type="button" onclick="blogNovoArtigo()">＋ Novo artigo</button>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:minmax(280px,360px) minmax(0,1fr);gap:1rem;align-items:start">
    <div class="card" style="padding:.85rem">
      <div style="font-size:.75rem;font-weight:700;color:var(--txt2);margin-bottom:.6rem">Artigos</div>
      <select id="blogFiltroEstado" onchange="blogLoadPosts()">
        <option value="">Todos os estados</option>
        <option value="rascunho">Rascunho</option>
        <option value="sugestoes_ia">Sugestões IA</option>
        <option value="em_revisao">Em revisão</option>
        <option value="aprovado">Aprovado</option>
        <option value="publicado">Publicado</option>
        <option value="falha">Falha</option>
      </select>
      <div id="blogPostsList" style="display:flex;flex-direction:column;gap:.45rem;max-height:70vh;overflow:auto;margin-top:.55rem">
        <div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div>
      </div>
    </div>

    <div class="card" id="blogEditorCard" style="padding:1rem 1.15rem;display:none;position:relative">
      <input type="hidden" id="blogPostId" value="0">
      <input type="hidden" id="blogPostEstado" value="rascunho">
      <div id="blogGeneratingOverlay" class="ig-publishing-overlay" style="display:none" aria-live="polite" aria-busy="true">
        <span class="spinner" style="width:36px;height:36px;border-width:3px"></span>
        <p id="blogGeneratingMsg" style="margin:.85rem 0 .25rem;font-size:.88rem;font-weight:600;color:var(--txt)">Gerando artigos com IA…</p>
        <p style="margin:0;font-size:.72rem;color:var(--txt3);max-width:300px;text-align:center;line-height:1.45">São 3 versões — pode levar de 2 a 4 minutos. Não feche nem clique de novo.</p>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;margin-bottom:.75rem">
        <div>
          <div style="font-size:.95rem;font-weight:700" id="blogEditorTitulo">Novo artigo</div>
          <div id="blogEditorEstado" style="font-size:.72rem;color:var(--txt3);margin-top:.2rem"></div>
          <div id="blogPublicadoBox" style="display:none;margin-top:.35rem;font-size:.72rem"></div>
        </div>
        <button class="btn btn-secondary btn-sm" type="button" onclick="blogFecharEditor()">Fechar</button>
      </div>

      <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,320px);gap:1rem;align-items:start">
        <div>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Ideia pronta (opcional)</label>
          <select id="blogIdeiaPronta" class="ig-field-select ig-field-select--mb" onchange="blogAplicarIdeiaPronta()">
            <option value="">— Escolher tema da biblioteca —</option>
          </select>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Briefing / tema</label>
          <textarea id="blogBriefing" rows="3" placeholder="Ex.: Como síndicos podem reduzir desperdício de água no verão"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.82rem"></textarea>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.55rem">
            <div>
              <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Público</label>
              <select id="blogBriefingPublico" class="ig-field-select ig-field-select--sm">
                <option value="">— Padrão —</option>
                <option value="Síndicos de condomínios residenciais">Síndicos</option>
                <option value="Administradoras de condomínios">Administradoras</option>
                <option value="Moradores e conselho fiscal">Moradores</option>
                <option value="Engenheiros e gestores de facilities">Facilities</option>
              </select>
            </div>
            <div>
              <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Tom</label>
              <select id="blogBriefingTom" class="ig-field-select ig-field-select--sm">
                <option value="profissional">Profissional</option>
                <option value="urgente">Urgente</option>
                <option value="didatico">Didático</option>
                <option value="storytelling">Storytelling</option>
              </select>
            </div>
          </div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin:.5rem 0 .25rem">CTA desejado</label>
          <select id="blogBriefingCta" class="ig-field-select ig-field-select--sm">
            <option value="">— Padrão (WhatsApp / demonstração) —</option>
            <option value="Convide a falar com a equipe AquaIOT pelo WhatsApp">WhatsApp comercial</option>
            <option value="Convide a solicitar uma demonstração gratuita do sistema">Demonstração gratuita</option>
            <option value="Peça para compartilhar o artigo com o síndico do condomínio">Compartilhar com síndico</option>
          </select>
          <button class="btn btn-primary btn-sm blog-ia-action" type="button" style="margin-top:.5rem" id="blogBtnGerarIa" onclick="blogGerarSugestoes()">✨ Gerar artigos com IA</button>

          <div id="blogSugestoesBox" style="margin-top:.85rem;display:none">
            <div style="font-size:.72rem;font-weight:700;color:var(--cyan);margin-bottom:.45rem">Sugestões da IA</div>
            <div id="blogSugestoesList" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>

          <div style="display:grid;grid-template-columns:1fr auto;gap:.5rem;margin-top:.85rem;align-items:end">
            <div>
              <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Título</label>
              <input type="text" id="blogTitulo" placeholder="Título do artigo"
                style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem;color:var(--txt);font-size:.82rem">
            </div>
            <div style="width:56px">
              <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Emoji</label>
              <input type="text" id="blogEmoji" maxlength="4" placeholder="💧"
                style="width:100%;text-align:center;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem;color:var(--txt);font-size:1rem">
            </div>
          </div>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin:.55rem 0 .3rem">Slug (URL)</label>
          <input type="text" id="blogSlug" placeholder="como-monitorar-reservatorio"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem;color:var(--txt);font-size:.82rem;font-family:monospace">
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin:.55rem 0 .3rem">Meta description (SEO)</label>
          <textarea id="blogMetaDesc" rows="2" maxlength="320"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.82rem"></textarea>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin:.55rem 0 .3rem">Corpo (HTML)</label>
          <textarea id="blogCorpoHtml" rows="14" placeholder="<p>Parágrafo...</p>&#10;<h2>Seção</h2>"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.78rem;line-height:1.45;font-family:ui-monospace,monospace"></textarea>

          <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.65rem">
            <button class="btn btn-secondary btn-sm" type="button" onclick="blogSalvarRascunho()">💾 Salvar rascunho</button>
            <button class="btn btn-success btn-sm blog-publish-action" type="button" id="blogBtnAprovar" onclick="blogAprovar()">✅ Aprovar</button>
            <button class="btn btn-danger btn-sm blog-publish-action" type="button" id="blogBtnRejeitar" onclick="blogRejeitar()">✕ Rejeitar</button>
            <button class="btn btn-danger btn-sm" type="button" id="blogBtnExcluir" style="display:none" onclick="blogExcluirPost()">🗑 Excluir</button>
          </div>
          <div style="margin-top:.65rem">
            <button class="btn btn-primary btn-sm blog-publish-action" type="button" id="blogBtnPublicar" onclick="blogPublicarAgora()">🚀 Publicar no site</button>
          </div>
          <div id="blogErroBox" style="display:none;margin-top:.65rem;padding:.55rem .75rem;background:rgba(255,80,80,.08);border:1px solid rgba(255,80,80,.25);border-radius:8px;font-size:.78rem;color:#f88"></div>
        </div>

        <aside>
          <div class="card" style="padding:.75rem;background:rgba(0,0,0,.15)">
            <div style="font-size:.72rem;font-weight:700;color:var(--cyan);margin-bottom:.5rem">Pré-visualização</div>
            <div id="blogPreviewEmoji" style="font-size:1.8rem;margin-bottom:.35rem">💧</div>
            <div id="blogPreviewTitulo" style="font-size:.88rem;font-weight:800;line-height:1.35;margin-bottom:.35rem">Título do artigo</div>
            <div id="blogPreviewMeta" style="font-size:.65rem;color:var(--txt3);margin-bottom:.55rem">Meta description</div>
            <div id="blogPreviewBody" class="blog-preview-body" style="font-size:.75rem;line-height:1.55;color:var(--txt2);max-height:420px;overflow:auto;border-top:1px solid var(--rim);padding-top:.55rem"></div>
          </div>
        </aside>
      </div>
    </div>

    <div class="card" id="blogEditorPlaceholder" style="padding:2rem;text-align:center;color:var(--txt3);min-height:280px;display:flex;align-items:center;justify-content:center">
      Selecione um artigo ou crie um novo para editar
    </div>
  </div>
</div>
