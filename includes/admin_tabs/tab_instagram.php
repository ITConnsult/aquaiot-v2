<div class="tab-content" id="tab-instagram">
  <div class="page-header">
    <div>
      <div class="page-title">Instagram Marketing</div>
      <div class="page-sub">Feed com 1 imagem · sugestões IA · aprovação humana antes de publicar</div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <button class="btn btn-secondary" type="button" onclick="igLoadPosts()">↺ Atualizar</button>
      <button class="btn btn-primary" type="button" onclick="igNovoPost()">＋ Novo post</button>
    </div>
  </div>

  <div id="igContaCard" class="card" style="margin-bottom:1rem;padding:1rem 1.2rem">
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between">
      <div>
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan);opacity:.85">Conta Instagram Business</div>
        <div id="igContaStatus" style="margin-top:.35rem;font-size:.88rem;color:var(--txt2)">Carregando…</div>
      </div>
      <button class="btn btn-success" type="button" id="igBtnConectar" onclick="igConectarMeta()" style="display:none">Conectar Meta</button>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:minmax(280px,360px) minmax(0,1fr);gap:1rem;align-items:start">
    <div class="card" style="padding:.85rem">
      <div style="font-size:.75rem;font-weight:700;color:var(--txt2);margin-bottom:.6rem">Posts</div>
      <select id="igFiltroEstado" onchange="igLoadPosts()" style="width:100%;margin-bottom:.6rem;padding:.45rem .6rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;color:var(--txt);font-size:.8rem">
        <option value="">Todos os estados</option>
        <option value="rascunho">Rascunho</option>
        <option value="sugestoes_ia">Sugestões IA</option>
        <option value="em_revisao">Em revisão</option>
        <option value="agendado">Agendado</option>
        <option value="aprovado">Aprovado</option>
        <option value="publicado">Publicado</option>
        <option value="falha">Falha</option>
      </select>
      <div id="igPostsList" style="display:flex;flex-direction:column;gap:.45rem;max-height:70vh;overflow:auto">
        <div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div>
      </div>
    </div>

    <div class="card" id="igEditorCard" style="padding:1rem 1.15rem;display:none;position:relative">
      <input type="hidden" id="igPostId" value="0">
      <input type="hidden" id="igPostEstado" value="rascunho">
      <div id="igPublishingOverlay" class="ig-publishing-overlay" style="display:none" aria-live="polite" aria-busy="true">
        <span class="spinner" style="width:32px;height:32px;border-width:3px"></span>
        <p id="igPublishingMsg" style="margin:.75rem 0 .25rem;font-size:.88rem;font-weight:600;color:var(--txt)">A publicar no Instagram…</p>
        <p style="margin:0;font-size:.72rem;color:var(--txt3);max-width:280px;text-align:center;line-height:1.45">A Meta pode levar alguns minutos a processar a imagem. Não feche esta página.</p>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;margin-bottom:.75rem">
        <div>
          <div style="font-size:.95rem;font-weight:700" id="igEditorTitulo">Novo post</div>
          <div id="igEditorEstado" style="font-size:.72rem;color:var(--txt3);margin-top:.2rem"></div>
          <div id="igPublicadoBox" style="display:none;margin-top:.35rem;font-size:.72rem"></div>
        </div>
        <button class="btn btn-secondary btn-sm" type="button" onclick="igFecharEditor()">Fechar</button>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
        <div>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Briefing / tema</label>
          <textarea id="igBriefing" rows="3" placeholder="Ex.: Dica de economia de água em condomínios no verão"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.82rem"></textarea>
          <button class="btn btn-primary btn-sm" type="button" style="margin-top:.5rem" onclick="igGerarSugestoes()">✨ Gerar sugestões com IA</button>

          <div id="igSugestoesBox" style="margin-top:.85rem;display:none">
            <div style="font-size:.72rem;font-weight:700;color:var(--cyan);margin-bottom:.45rem">Sugestões</div>
            <div id="igSugestoesList" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>

          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin:.85rem 0 .3rem">Legenda</label>
          <textarea id="igLegenda" rows="8" placeholder="Use linhas em branco entre parágrafos. Benefícios: um por linha com ✅"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.82rem;line-height:1.5;font-family:inherit"></textarea>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin:.55rem 0 .3rem">Hashtags</label>
          <input type="text" id="igHashtags" placeholder="#aquaiot #condominio"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem;color:var(--txt);font-size:.82rem">

          <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem">
            <button class="btn btn-secondary btn-sm" type="button" onclick="igSalvarRascunho()">💾 Salvar rascunho</button>
            <button class="btn btn-success btn-sm ig-publish-action" type="button" id="igBtnAprovar" onclick="igAprovar()">✅ Aprovar / agendar</button>
            <button class="btn btn-danger btn-sm ig-publish-action" type="button" id="igBtnRejeitar" onclick="igRejeitar()">✕ Rejeitar</button>
          </div>
          <div style="margin-top:.65rem">
            <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Publicar em (opcional — vazio = fila imediata após aprovar)</label>
            <input type="datetime-local" id="igPublishAt" class="ig-publish-action"
              style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.82rem">
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.65rem">
            <button class="btn btn-primary btn-sm ig-publish-action" type="button" id="igBtnPublicar" onclick="igPublicarAgora()">🚀 Publicar agora</button>
            <button class="btn btn-secondary btn-sm ig-publish-action" type="button" id="igBtnRetry" style="display:none" onclick="igRetry()">↻ Tentar novamente</button>
          </div>
          <div id="igErroBox" style="display:none;margin-top:.65rem;padding:.55rem .75rem;background:rgba(255,80,80,.08);border:1px solid rgba(255,80,80,.25);border-radius:8px;font-size:.78rem;color:#f88"></div>
        </div>

        <div>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Imagem do feed</label>
          <input type="file" id="igImagemFile" accept="image/jpeg,image/png,image/webp" onchange="igUploadImagem()" style="font-size:.78rem;margin-bottom:.5rem">
          <div id="igPreviewFeed" class="ig-preview-feed">
            <div class="ig-preview-header">
              <span class="ig-preview-avatar"></span>
              <span class="ig-preview-user">aquaiot</span>
            </div>
            <div id="igPreviewImg" class="ig-preview-img">
              <span style="color:var(--txt3);font-size:.8rem">Sem imagem</span>
            </div>
            <div id="igPreviewCaption" class="ig-preview-caption">Legenda aparecerá aqui…</div>
          </div>
        </div>
      </div>
    </div>

    <div class="card" id="igEditorPlaceholder" style="padding:2rem;text-align:center;color:var(--txt3);font-size:.85rem">
      Selecione um post na lista ou crie um novo.
    </div>
  </div>
</div>
