<div class="tab-content" id="tab-instagram">
  <div class="page-header">
    <div>
      <div class="page-title">Instagram Marketing</div>
      <div class="page-sub">Feed · carrossel · IA · métricas · aprovação humana</div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <a class="btn btn-secondary btn-sm" href="ig_relatorio_instagram.php?meses=1" target="_blank" rel="noopener">📊 Relatório mensal</a>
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

  <div id="igClaudeCard" class="card" style="margin-bottom:1rem;padding:1rem 1.2rem;display:none">
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-start;justify-content:space-between">
      <div style="flex:1;min-width:220px">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan);opacity:.85">Créditos IA (Claude)</div>
        <div id="igClaudeStatus" style="margin-top:.35rem;font-size:.88rem;color:var(--txt2)">Carregando…</div>
        <div id="igClaudeNote" style="margin-top:.45rem;font-size:.68rem;color:var(--txt3);line-height:1.45;max-width:52rem"></div>
      </div>
      <a id="igClaudeBillingLink" class="btn btn-secondary btn-sm" href="https://console.anthropic.com/settings/billing" target="_blank" rel="noopener noreferrer" style="display:none">Abrir billing Anthropic ↗</a>
    </div>
  </div>

  <div id="igInsightsCard" class="card ig-insights-card" style="margin-bottom:1rem;padding:1rem 1.2rem;display:none">
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-start;justify-content:space-between;margin-bottom:.75rem">
      <div>
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan)">Desempenho (últimos 90 dias)</div>
        <div id="igInsightsSub" style="font-size:.7rem;color:var(--txt3);margin-top:.25rem">Carregando métricas…</div>
      </div>
      <button class="btn btn-secondary btn-sm" type="button" onclick="igSyncInsightsAll()">↻ Atualizar métricas Meta</button>
    </div>
    <div class="ig-metrics-grid" id="igMetricsGrid"></div>
    <div id="igMelhorPost" style="margin-top:.65rem;font-size:.72rem;color:var(--txt2);display:none"></div>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.65rem;padding-top:.65rem;border-top:1px solid var(--rim)">
      <button class="btn btn-secondary btn-sm" type="button" onclick="igGerarPautaMetricas()">✨ Pauta IA (melhores posts)</button>
      <span id="igHorarioHint" style="font-size:.68rem;color:var(--txt3);align-self:center;flex:1;min-width:200px"></span>
    </div>
  </div>

  <div id="igAutopilotCard" class="card" style="margin-bottom:1rem;padding:1rem 1.2rem">
    <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between">
      <div>
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan)">Piloto automático</div>
        <div id="igApResumo" style="font-size:.78rem;color:var(--txt2);margin-top:.25rem">Carregando…</div>
      </div>
      <div style="display:flex;gap:.4rem;flex-wrap:wrap">
        <button class="btn btn-secondary btn-sm" type="button" onclick="igApToggleConfig()">⚙ Configurar</button>
        <button class="btn btn-secondary btn-sm" type="button" id="igApPrepararBtn" onclick="igApPrepararAgora()" title="Prepara já o post do próximo horário (para conferir antes)">Preparar próximo agora</button>
      </div>
    </div>

    <div id="igApConfig" style="display:none;margin-top:.8rem;padding-top:.8rem;border-top:1px solid var(--rim)">
      <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;font-weight:600;margin-bottom:.6rem">
        <input type="checkbox" id="igApAtivo"> Ligado (posta sozinho nos dias e horário abaixo)
      </label>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem">
        <div>
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin-bottom:.3rem">Dias e formato</div>
          <div id="igApDias" style="display:flex;flex-direction:column;gap:.25rem;font-size:.78rem"></div>
        </div>
        <div>
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin-bottom:.3rem">Horário</div>
          <select id="igApHora" class="ig-field-select ig-field-select--sm"></select>
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin:.6rem 0 .3rem">Revisão</div>
          <select id="igApModo" class="ig-field-select ig-field-select--sm">
            <option value="avisar">Publica sozinho e avisa 24h antes (posso cancelar)</option>
            <option value="aprovar">Só publica se eu aprovar</option>
            <option value="silencioso">Publica sozinho, sem aviso</option>
          </select>
        </div>
        <div>
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin-bottom:.3rem">E-mail para avisos e relatório</div>
          <input type="email" id="igApEmail" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem;color:var(--txt);font-size:.78rem">
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin:.6rem 0 .3rem">Voz da narração dos Reels</div>
          <select id="igApVoz" class="ig-field-select ig-field-select--sm" style="margin-bottom:.1rem">
            <option value="masculina">Masculina</option>
            <option value="feminina">Feminina</option>
          </select>
          <div style="font-size:.68rem;font-weight:600;color:var(--txt2);margin:.6rem 0 .3rem">Relatório de assuntos</div>
          <select id="igApRelatorio" class="ig-field-select ig-field-select--sm">
            <option value="mensal">Mensal (todo dia 1)</option>
            <option value="semanal">Semanal (toda segunda)</option>
            <option value="nenhum">Só no painel</option>
          </select>
        </div>
      </div>
      <button class="btn btn-primary btn-sm" type="button" style="margin-top:.75rem" onclick="igApSalvar()">Salvar</button>
      <div style="font-size:.66rem;color:var(--txt3);margin-top:.45rem;line-height:1.5">
        O post é preparado 24h antes (legenda pelo Claude, imagem ou Reels pelo Google, com a moldura AquaIOT) e fica agendado na lista de posts, onde dá para editar ou cancelar.
        Os assuntos alternam entre <b>testar</b> um assunto pouco usado e <b>repetir</b> o de melhor resultado com ângulo novo.
        Custo estimado: US$ 0,07 por imagem e US$ 0,56 por Reels de 8 s.
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;margin-top:.8rem">
      <div>
        <div style="font-size:.68rem;font-weight:700;color:var(--txt2);margin-bottom:.35rem">Próximos posts automáticos</div>
        <div id="igApProximos" style="display:flex;flex-direction:column;gap:.3rem;font-size:.76rem"></div>
      </div>
      <div>
        <div style="font-size:.68rem;font-weight:700;color:var(--txt2);margin-bottom:.35rem">Assuntos que mais funcionaram (12 meses)</div>
        <div id="igApRanking" style="font-size:.74rem"></div>
      </div>
    </div>
  </div>

  <div id="igAcervoCard" class="card" style="margin-bottom:1rem;padding:1rem 1.2rem">
    <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between">
      <div>
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan)">Telas e fotos reais</div>
        <div style="font-size:.74rem;color:var(--txt2);margin-top:.25rem">Prints do app e do painel e fotos de instalações. A IA usa nas imagens, elas aparecem no final dos Reels e dá para fazer post direto com elas, sem IA. Prints só de contas de demonstração.</div>
      </div>
      <button class="btn btn-secondary btn-sm" type="button" onclick="igAcervoToggleForm()">＋ Adicionar</button>
    </div>
    <div id="igAcervoForm" style="display:none;margin-top:.75rem;padding:.75rem;border:1px dashed var(--rim);border-radius:8px">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.55rem">
        <select id="igAcervoTipo" class="ig-field-select ig-field-select--sm" onchange="igAcervoTipoUi()">
          <option value="tela">Tela do sistema (print)</option>
          <option value="foto">Foto real de instalação</option>
        </select>
        <input type="file" id="igAcervoArquivo" accept="image/png,image/jpeg,image/webp" class="ig-field-file">
        <input type="text" id="igAcervoTitulo" maxlength="120" placeholder="Título (ex.: Extrato por apartamento)"
          style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.78rem">
        <select id="igAcervoSistema" class="ig-field-select ig-field-select--sm"></select>
      </div>
      <textarea id="igAcervoDescricao" rows="2" maxlength="500" placeholder="O que a tela mostra (a IA usa isto para escolher a tela certa para cada post)"
        style="width:100%;margin-top:.5rem;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.76rem"></textarea>
      <div id="igAcervoFotoAviso" style="display:none;font-size:.66rem;color:var(--txt3);margin-top:.35rem;line-height:1.45">Confira antes: sem moradores identificáveis, placas de carro, números de apartamento ou documentos legíveis. A localização (GPS) da foto é apagada no envio.</div>
      <button class="btn btn-primary btn-sm" type="button" style="margin-top:.45rem" onclick="igAcervoEnviar()">Enviar</button>
    </div>
    <div id="igAcervoGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:.6rem;margin-top:.75rem"></div>
  </div>

  <div style="display:grid;grid-template-columns:minmax(280px,360px) minmax(0,1fr);gap:1rem;align-items:start">
    <div class="card" style="padding:.85rem">
      <div style="font-size:.75rem;font-weight:700;color:var(--txt2);margin-bottom:.6rem">Posts</div>
      <select id="igFiltroEstado" onchange="igLoadPosts()">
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

      <div class="ig-editor-layout">
        <div class="ig-editor-main">
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Ideia pronta (opcional)</label>
          <select id="igIdeiaPronta" class="ig-field-select ig-field-select--mb" onchange="igAplicarIdeiaPronta()">
            <option value="">— Escolher tema da biblioteca —</option>
          </select>
          <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Briefing / tema</label>
          <textarea id="igBriefing" rows="3" placeholder="Ex.: Dica de economia de água em condomínios no verão"
            style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem;color:var(--txt);font-size:.82rem"></textarea>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.55rem">
            <div>
              <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Público</label>
              <select id="igBriefingPublico" class="ig-field-select ig-field-select--sm">
                <option value="">— Padrão —</option>
                <option value="Síndicos de condomínios residenciais">Síndicos</option>
                <option value="Administradoras de condomínios">Administradoras</option>
                <option value="Administradoras de condomínios e síndicos profissionais">Administradoras e síndicos profissionais</option>
                <option value="Moradores conscientes e conselho fiscal">Moradores</option>
                <option value="Engenheiros e gestores de facilities">Facilities / engenharia</option>
              </select>
            </div>
            <div>
              <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Tom</label>
              <select id="igBriefingTom" class="ig-field-select ig-field-select--sm">
                <option value="profissional">Profissional</option>
                <option value="urgente">Urgente</option>
                <option value="didatico">Didático</option>
                <option value="storytelling">Storytelling</option>
              </select>
            </div>
          </div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin:.5rem 0 .25rem">CTA desejado</label>
          <select id="igBriefingCta" class="ig-field-select ig-field-select--sm">
            <option value="">— Padrão (salvar ou comentar) —</option>
            <option value="Peça para salvar o post e enviar ao síndico">Salvar e enviar ao síndico</option>
            <option value="Peça para comentar uma palavra-chave para engajamento">Comentar palavra-chave</option>
            <option value="Peça para marcar o síndico nos comentários">Marcar o síndico</option>
            <option value="Convide a visitar o link na bio para demonstração">Link na bio / demonstração</option>
            <option value="Convide a chamar no WhatsApp para conhecer a parceria">WhatsApp / conhecer a parceria</option>
          </select>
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

          <div id="igScoreBox" style="display:none;margin-top:.65rem;padding:.55rem .7rem;border-radius:8px;border:1px solid var(--rim);background:rgba(0,180,255,.04)">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.35rem">
              <span style="font-size:.72rem;font-weight:700;color:var(--cyan)">Qualidade da legenda</span>
              <span id="igScoreValor" style="font-size:.78rem;font-weight:700">—</span>
            </div>
            <div style="height:6px;background:rgba(255,255,255,.08);border-radius:4px;overflow:hidden">
              <div id="igScoreBar" style="height:100%;width:0;background:var(--cyan);transition:width .25s"></div>
            </div>
            <ul id="igScoreDicas" style="margin:.45rem 0 0;padding-left:1.1rem;font-size:.68rem;color:var(--txt3);line-height:1.45"></ul>
          </div>

          <div class="ig-editor-actions">
            <button class="btn btn-secondary btn-sm" type="button" onclick="igSalvarRascunho()">💾 Salvar rascunho</button>
            <button class="btn btn-success btn-sm ig-publish-action" type="button" id="igBtnAprovar" onclick="igAprovar()">✅ Aprovar / agendar</button>
            <button class="btn btn-danger btn-sm ig-publish-action" type="button" id="igBtnRejeitar" onclick="igRejeitar()">✕ Rejeitar</button>
            <button class="btn btn-danger btn-sm" type="button" id="igBtnExcluir" style="display:none" onclick="igExcluirPost()">🗑 Excluir post</button>
          </div>
          <div style="margin-top:.65rem">
            <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Publicar em (opcional — vazio = fila imediata após aprovar)</label>
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
              <input type="datetime-local" id="igPublishAt" class="ig-publish-action ig-field-input" style="flex:1;min-width:200px">
              <button class="btn btn-secondary btn-sm ig-publish-action" type="button" onclick="igAplicarHorarioSugerido()">🕐 Horário sugerido</button>
            </div>
            <div id="igHorarioMsg" style="font-size:.65rem;color:var(--txt3);margin-top:.35rem"></div>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.65rem">
            <button class="btn btn-primary btn-sm ig-publish-action" type="button" id="igBtnPublicar" onclick="igPublicarAgora()">🚀 Publicar agora</button>
            <button class="btn btn-secondary btn-sm ig-publish-action" type="button" id="igBtnRetry" style="display:none" onclick="igRetry()">↻ Tentar novamente</button>
          </div>
          <div id="igErroBox" style="display:none;margin-top:.65rem;padding:.55rem .75rem;background:rgba(255,80,80,.08);border:1px solid rgba(255,80,80,.25);border-radius:8px;font-size:.78rem;color:#f88"></div>

          <div id="igPostMetricsBox" class="ig-post-metrics-panel" style="display:none">
            <div class="ig-post-metrics-panel__head">
              <span class="ig-post-metrics-panel__title">Métricas deste post</span>
              <button class="btn btn-secondary btn-sm" type="button" onclick="igSyncInsightsPost()">↻ Atualizar</button>
            </div>
            <div class="ig-metrics-grid ig-metrics-grid--post" id="igPostMetricsGrid"></div>
            <div id="igPostInsightsMeta" class="ig-post-metrics-panel__meta"></div>
          </div>
        </div>

        <aside class="ig-editor-aside" aria-label="Mídia e pré-visualização">
          <div class="ig-editor-media">
            <div class="ig-editor-media__title">Mídia</div>
            <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Formato</label>
            <select id="igMediaType" class="ig-field-select ig-field-select--sm" onchange="igOnMediaTypeChange()" style="margin-bottom:.55rem">
              <option value="feed">Feed — 1 imagem</option>
              <option value="carousel">Carrossel — 2 a 10 imagens</option>
              <option value="reels">Reels — vídeo MP4</option>
            </select>
            <div id="igFeedUpload">
              <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Imagem do feed</label>
              <input type="file" id="igImagemFile" class="ig-field-file" accept="image/jpeg,image/png,image/webp" onchange="igUploadImagem()">
            </div>
            <div id="igCarouselUpload" style="display:none">
              <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Slides do carrossel</label>
              <input type="file" id="igCarouselFile" class="ig-field-file" accept="image/jpeg,image/png,image/webp" onchange="igUploadSlide()">
              <div id="igCarouselSlides" class="ig-carousel-slides"></div>
              <div style="font-size:.65rem;color:var(--txt3);margin-top:.35rem">Mínimo 2 imagens · ordem = ordem de upload</div>
            </div>
            <div id="igIaImagemBox" class="ig-ia-box" style="margin-top:.6rem;padding-top:.6rem;border-top:1px dashed var(--rim)">
              <button type="button" class="btn btn-secondary btn-sm" id="igIaImagemBtn" onclick="igIaImagemAbrir()" style="width:100%">🎨 Gerar imagem com IA</button>
              <div id="igIaImagemPainel" style="display:none;margin-top:.55rem">
                <div id="igIaSlideWrap" style="display:none">
                  <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Assunto deste slide (opcional)</label>
                  <input type="text" id="igIaSlide" maxlength="200" placeholder="Ex.: extrato por apartamento em PDF"
                    style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem;color:var(--txt);font-size:.75rem;margin-bottom:.45rem">
                </div>
                <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Tela ou foto real</label>
                <select id="igIaTela" class="ig-field-select ig-field-select--sm" style="margin-bottom:.45rem" onchange="igIaTelaMudou()">
                  <option value="auto">Automático (a IA escolhe se combinar)</option>
                  <option value="nenhuma">Nenhuma</option>
                </select>
                <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Cena (escrita pela IA, pode editar)</label>
                <textarea id="igIaPrompt" rows="5" maxlength="2000" placeholder="A IA descreve a cena a partir do briefing e da legenda…"
                  style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.72rem;line-height:1.45"></textarea>
                <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin:.4rem 0 .25rem">Título sobre a imagem</label>
                <input type="text" id="igIaTitulo" maxlength="60" placeholder="Até 6 palavras"
                  style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem;color:var(--txt);font-size:.75rem">
                <label style="display:flex;align-items:center;gap:.35rem;font-size:.7rem;color:var(--txt2);margin:.45rem 0">
                  <input type="checkbox" id="igIaMoldura" checked> Moldura AquaIOT (título, logo e site)
                </label>
                <div style="display:flex;gap:.35rem">
                  <button type="button" class="btn btn-secondary btn-sm" id="igIaPromptBtn" onclick="igIaImagemPrompt()" style="flex:1">↻ Nova cena</button>
                  <button type="button" class="btn btn-primary btn-sm" id="igIaGerarBtn" onclick="igIaImagemGerar()" style="flex:1">Gerar 2 opções</button>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" id="igIaTelaPostBtn" onclick="igIaPostTelaReal()" style="width:100%;margin-top:.35rem">📱 Post com a tela ou foto real (sem IA, grátis)</button>
                <div id="igIaCandidatas" style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-top:.55rem"></div>
                <div style="font-size:.62rem;color:var(--txt3);margin-top:.35rem;line-height:1.4">Google Gemini · cerca de US$ 0,07 por imagem · opções não usadas somem em 1 dia</div>
              </div>
            </div>
            <div id="igReelsUpload" style="display:none">
              <label style="font-size:.72rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.3rem">Vídeo do Reels</label>
              <input type="file" id="igVideoFile" class="ig-field-file" accept="video/mp4,video/quicktime,.mp4,.mov" onchange="igUploadVideo()">
              <div id="igVideoInfo" style="font-size:.65rem;color:var(--txt3);margin-top:.35rem;line-height:1.45">
                MP4 ou MOV · 9:16 · 5–90 s · máx. 100 MB
              </div>
              <div id="igIaVideoBox" style="margin-top:.6rem;padding-top:.6rem;border-top:1px dashed var(--rim)">
                <button type="button" class="btn btn-secondary btn-sm" onclick="igIaVideoAbrir()" style="width:100%">🎬 Gerar Reels com IA</button>
                <div id="igIaVideoPainel" style="display:none;margin-top:.55rem">
                  <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Tela ou foto real no final</label>
                  <select id="igIaVideoTela" class="ig-field-select ig-field-select--sm" style="margin-bottom:.45rem">
                    <option value="auto">Automático (a IA escolhe e a narração apresenta)</option>
                    <option value="nenhuma">Nenhuma</option>
                  </select>
                  <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.25rem">Cena do vídeo (escrita pela IA, pode editar)</label>
                  <textarea id="igIaVideoPrompt" rows="6" maxlength="2000" placeholder="A IA descreve os planos, o movimento de câmera e o som…"
                    style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.72rem;line-height:1.45"></textarea>
                  <label style="display:flex;align-items:center;gap:.35rem;font-size:.7rem;color:var(--txt2);margin:.45rem 0 .25rem">
                    <input type="checkbox" id="igIaVideoNarrar" checked onchange="igIaVideoNarrarUi()"> Narração em português + legenda na tela
                  </label>
                  <div id="igIaVideoNarrBox">
                    <textarea id="igIaVideoNarracao" rows="3" maxlength="400" placeholder="O que a voz fala (a legenda na tela acompanha)…"
                      style="width:100%;resize:vertical;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem;color:var(--txt);font-size:.75rem;line-height:1.45"></textarea>
                    <select id="igIaVideoVoz" class="ig-field-select ig-field-select--sm" style="margin-top:.3rem">
                      <option value="masculina">Voz masculina</option>
                      <option value="feminina">Voz feminina</option>
                    </select>
                    <div style="font-size:.62rem;color:var(--txt3);margin-top:.2rem">A duração do vídeo segue a narração (até 15 s).</div>
                  </div>
                  <label style="font-size:.68rem;font-weight:600;color:var(--txt2);display:block;margin:.4rem 0 .25rem">Título no início do vídeo</label>
                  <input type="text" id="igIaVideoTitulo" maxlength="60" placeholder="Até 6 palavras (vazio = sem título)"
                    style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem;color:var(--txt);font-size:.75rem">
                  <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-top:.4rem">
                    <select id="igIaVideoSegundos" class="ig-field-select ig-field-select--sm" onchange="igIaVideoCusto()" style="display:none">
                      <option value="6">6 segundos</option>
                      <option value="8" selected>8 segundos</option>
                      <option value="10">10 segundos</option>
                      <option value="15">15 segundos</option>
                    </select>
                    <select id="igIaVideoResolucao" class="ig-field-select ig-field-select--sm" onchange="igIaVideoCusto()">
                      <option value="720p" selected>720p</option>
                      <option value="1080p">1080p</option>
                    </select>
                  </div>
                  <div style="display:flex;gap:.35rem;margin-top:.45rem">
                    <button type="button" class="btn btn-secondary btn-sm" id="igIaVideoPromptBtn" onclick="igIaVideoPromptGerar()" style="flex:1">↻ Nova cena</button>
                    <button type="button" class="btn btn-primary btn-sm" id="igIaVideoGerarBtn" onclick="igIaVideoGerar()" style="flex:1">Gerar vídeo</button>
                  </div>
                  <div id="igIaVideoCusto" style="font-size:.62rem;color:var(--txt3);margin-top:.35rem"></div>
                  <div id="igIaVideoStatus" style="font-size:.72rem;color:var(--txt2);margin-top:.45rem"></div>
                  <div id="igIaVideoResultado" style="margin-top:.45rem"></div>
                </div>
              </div>
            </div>
          </div>
          <div class="ig-preview-wrap">
            <div class="ig-preview-wrap__label">Pré-visualização</div>
            <div id="igPreviewFeed" class="ig-preview-feed">
              <div class="ig-preview-header">
                <span class="ig-preview-avatar"></span>
                <span class="ig-preview-user">aquaiot</span>
              </div>
              <div id="igPreviewImg" class="ig-preview-img">
                <span class="ig-preview-placeholder">Sem imagem</span>
              </div>
              <div id="igPreviewCaption" class="ig-preview-caption">Legenda aparecerá aqui…</div>
            </div>
          </div>
        </aside>
      </div>
    </div>

    <div class="card" id="igEditorPlaceholder" style="padding:2rem;text-align:center;color:var(--txt3);font-size:.85rem">
      Selecione um post na lista ou crie um novo.
    </div>
  </div>
</div>
