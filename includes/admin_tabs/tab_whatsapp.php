<div class="tab-content" id="tab-whatsapp">
  <div class="page-header">
    <div>
      <div class="page-title">WhatsApp Inbox</div>
      <div class="page-sub wa-page-sub-compact">Conversas, respostas e acompanhamento — composer fixo no painel direito.</div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <span class="page-badge" id="waBadgeTotal">—</span>
      <button class="btn btn-outline" style="font-size:.78rem" onclick="waInboxRefresh()">🔄 Atualizar</button>
    </div>
  </div>

  <div class="wa-kpis" id="waInboxKpis">
    <div class="kpi-card"><div class="kpi-label">Conversas abertas</div><div class="kpi-val" id="waKpiAbertas">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Não lidas</div><div class="kpi-val" id="waKpiNaoLidas" style="color:var(--red)">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Aguardando cliente</div><div class="kpi-val" id="waKpiAguardando">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Tempo 1ª resposta (h)</div><div class="kpi-val" id="waKpiSla">—</div></div>
  </div>

  <details class="wa-rules-details" id="waRulesDetails">
    <summary class="wa-rules-summary">
      <span class="wa-rules-summary-text">Regras automáticas <span class="wa-rules-summary-hint">horário · auto-respostas · snippets</span></span>
      <span class="wa-rules-summary-meta">
        <span class="panel-badge wa-rules-badge" id="waRulesHorarioBadge">—</span>
      </span>
    </summary>
    <div class="wa-rules-inner">
      <div class="wa-rules-grid">
        <label class="wa-rules-check wa-rules-span2">
          <input type="checkbox" id="waRulesHorarioEnabled"> Horário comercial + resposta automática fora do período
        </label>
        <label class="wa-rules-check">
          <input type="checkbox" id="waRulesWeekdaysOnly"> Só seg–sex
        </label>
        <div class="wa-rules-field">
          <label for="waRulesTz">Fuso horário</label>
          <select id="waRulesTz" class="wa-quick-select wa-rules-input-full"></select>
        </div>
        <div class="wa-rules-field wa-rules-span2 wa-rules-timepair">
          <div>
            <label for="waRulesIni">Início</label>
            <input id="waRulesIni" type="time" class="wa-rules-time wa-rules-input-full">
          </div>
          <div>
            <label for="waRulesFim">Fim</label>
            <input id="waRulesFim" type="time" class="wa-rules-time wa-rules-input-full">
          </div>
        </div>
        <div class="wa-rules-field wa-rules-span2">
          <label for="waRulesOutside">Mensagem fora de horas (Z-API)</label>
          <textarea id="waRulesOutside" rows="2" maxlength="4000" class="wa-rules-textarea"></textarea>
        </div>
        <div class="wa-rules-field">
          <label for="waRulesCooldown">Cooldown (min)</label>
          <input id="waRulesCooldown" type="number" min="5" max="10080" value="360" class="wa-rules-input-full wa-rules-num">
        </div>
        <p class="wa-rules-help wa-rules-span2">Entre duas respostas automáticas fora de horas na mesma conversa. A primeira mensagem (boas-vindas) ignora este intervalo.</p>
        <label class="wa-rules-check wa-rules-span2">
          <input type="checkbox" id="waRulesWelcomeEnabled"> Boas-vindas na 1.ª mensagem da conversa
        </label>
        <div class="wa-rules-field wa-rules-span2">
          <label for="waRulesWelcome">Texto das boas-vindas</label>
          <textarea id="waRulesWelcome" rows="2" maxlength="4000" class="wa-rules-textarea"></textarea>
        </div>
      </div>
      <div class="wa-rules-snippets-section">
        <div class="wa-rules-snippets-title">Snippets no composer</div>
        <div id="waRulesSnippetsMount" class="wa-rules-snippets-mount"></div>
        <button type="button" class="btn btn-outline wa-rules-add-snippet" onclick="waInboxRulesAddSnippetRow()">+ Linha</button>
      </div>
      <div class="wa-rules-actions">
        <button type="button" class="btn btn-primary" id="waRulesSaveBtn" onclick="waInboxRulesSave()">Guardar regras</button>
      </div>
    </div>
  </details>

  <div class="wa-inbox-grid">
    <aside class="wa-sidebar panel">
      <div class="wa-sidebar-head">
        <div class="wa-head-title">Conversas</div>
        <div class="wa-head-sub" id="waHeadSub">Carregando…</div>
        <div class="wa-refresh-info" id="waLastRefresh">Atualização: aguardando…</div>
        <div class="wa-head-shortcuts"><code>J/K</code> fila · <code>Enter</code> enviar · <code>Ctrl+Enter</code> enviar · <code>Alt+R</code> atualizar</div>
      </div>
      <div class="wa-filters">
        <input id="waFilterQ" type="text" placeholder="Buscar por nome, telefone ou assunto…" oninput="waInboxDebouncedRefresh()">
        <div class="wa-filter-row">
          <select id="waFilterStatus" onchange="waInboxRefresh()">
            <option value="">Todos os status</option>
            <option value="nova">Nova</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando_cliente">Aguardando cliente</option>
            <option value="resolvida">Resolvida</option>
            <option value="arquivada">Arquivada</option>
          </select>
          <select id="waFilterOwner" onchange="waInboxRefresh()">
            <option value="">Todos responsáveis</option>
          </select>
        </div>
        <label class="wa-unread-only">
          <input id="waFilterUnread" type="checkbox" onchange="waInboxRefresh()">
          Apenas não lidas
        </label>
      </div>
      <div class="wa-thread-list" id="waThreadList">
        <div class="empty"><span class="spinner"></span></div>
      </div>
    </aside>

    <section class="wa-thread panel">
      <div class="wa-thread-head">
        <div>
          <div class="wa-contact-name" id="waContactName">Selecione uma conversa</div>
          <div class="wa-contact-meta" id="waContactMeta">—</div>
        </div>
        <div class="wa-head-actions">
          <select id="waConversationOwner" onchange="waInboxUpdateConversation()" disabled>
            <option value="">Sem responsável</option>
          </select>
          <select id="waConversationStatus" onchange="waInboxUpdateConversation()" disabled>
            <option value="nova">Nova</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando_cliente">Aguardando cliente</option>
            <option value="resolvida">Resolvida</option>
            <option value="arquivada">Arquivada</option>
          </select>
          <input id="waConversationAssunto" type="text" maxlength="190" placeholder="Assunto interno da conversa" disabled onblur="waInboxUpdateConversation()">
        </div>
      </div>

      <div class="wa-messages" id="waMessages">
        <div class="wa-placeholder">
          <div class="wa-ph-icon">💬</div>
          <div class="wa-ph-title">Inbox pronto para atendimento</div>
          <div class="wa-ph-sub">Escolha uma conversa para visualizar e responder.</div>
        </div>
      </div>

      <div class="wa-compose">
        <div class="wa-quick-toolbar">
          <select id="waQuickSelect" class="wa-quick-select" disabled onchange="waInboxQuickFromSelect(this)">
            <option value="">Respostas rápidas…</option>
            <option value="welcome">Boas-vindas</option>
            <option value="details">Pedir detalhes</option>
            <option value="checking">Em verificação</option>
            <option value="done">Concluir atendimento</option>
            <option value="thanks">Agradecer contato</option>
            <option value="schedule">Agendar retorno</option>
            <option value="doc">Pedir foto/documento</option>
            <option value="urgent">Prioridade / urgência</option>
          </select>
          <div class="wa-quick-chips">
            <button type="button" class="wa-quick-btn" onclick="waInboxQuickApplyKey('welcome')">Boas-vindas</button>
            <button type="button" class="wa-quick-btn" onclick="waInboxQuickApplyKey('details')">Detalhes</button>
            <button type="button" class="wa-quick-btn" onclick="waInboxQuickApplyKey('checking')">Verificando</button>
            <button type="button" class="wa-quick-btn" onclick="waInboxQuickApplyKey('done')">Concluir</button>
            <button type="button" class="btn btn-outline wa-media-pick" id="waMediaPickBtn" disabled title="JPEG, PNG, WebP ou PDF" onclick="document.getElementById('waMediaInput').click()">📎 Mídia</button>
          </div>
        </div>
        <input type="file" id="waMediaInput" accept="image/jpeg,image/png,image/webp,application/pdf" style="display:none" onchange="waInboxOnMediaInput(this)">
        <div class="wa-compose-media" id="waComposeMediaRow" style="display:none">
          <span class="wa-media-chip" id="waMediaChipText"></span>
          <button type="button" class="btn btn-outline wa-media-clear" id="waMediaClearBtn" onclick="waInboxClearAttachment()">Remover</button>
        </div>
        <textarea id="waComposeText" rows="2" maxlength="4000" placeholder="Mensagem ao cliente ou legenda da mídia…" disabled></textarea>
        <div class="wa-compose-actions">
          <span class="wa-compose-hint" id="waComposeHint">Sem conversa selecionada</span>
          <button class="btn btn-primary" id="waSendBtn" onclick="waInboxSend()" disabled>Enviar</button>
        </div>
      </div>
    </section>

    <aside class="wa-client panel" id="waClientPanel">
      <div class="wa-client-head">
        <div class="wa-client-title">Cliente (BD)</div>
        <span class="wa-client-badge" id="waClientBadge">—</span>
      </div>
      <div class="wa-client-body" id="waClientBody">
        <div class="wa-client-placeholder" id="waClientPlaceholder">Selecione uma conversa para consultar ou cadastrar o contacto como cliente.</div>
        <div class="wa-client-formwrap" id="waClientFormWrap" style="display:none">
          <div class="wa-client-link-row">
            <select id="waClienteLinkSelect" class="wa-quick-select" disabled>
              <option value="">Vincular cliente existente…</option>
            </select>
            <button type="button" class="btn btn-outline" style="font-size:.68rem;padding:.28rem .55rem;white-space:nowrap" id="waClienteLinkBtn" disabled onclick="waInboxLinkCliente()">Vincular</button>
          </div>
          <div class="wa-client-ctx" id="waClientCtxRow" style="display:none;margin-top:.55rem;padding-top:.55rem;border-top:1px solid var(--rim)">
            <div style="font-size:.65rem;font-weight:600;color:var(--txt2);margin-bottom:.32rem">Condomínio / sistema</div>
            <select id="waVpcCondominio" class="wa-quick-select" disabled title="Condomínio da operação">
              <option value="">— Nenhum —</option>
            </select>
            <select id="waVpcSistema" class="wa-quick-select" style="margin-top:.35rem" disabled title="Sistema AquaIOT">
              <option value="">— Nenhum —</option>
            </select>
            <div style="display:flex;gap:.4rem;margin-top:.45rem;flex-wrap:wrap">
              <button type="button" class="btn btn-outline" style="font-size:.65rem;padding:.28rem .52rem" id="waVpcSaveBtn" disabled onclick="waInboxSaveVinculo()">Guardar vínculo</button>
              <button type="button" class="btn btn-outline" style="font-size:.65rem;padding:.28rem .52rem;color:var(--txt3)" id="waVpcClearBtn" disabled onclick="waInboxClearVinculo()">Limpar</button>
            </div>
            <div id="waVpcHint" style="font-size:.58rem;color:var(--txt3);margin-top:.38rem;line-height:1.38">Requer cliente vinculado. Os sistemas listados respeitam o condomínio escolhido.</div>
          </div>
          <input type="hidden" id="wc_id" value="">
          <div class="wa-client-form">
            <label>Nome <span class="req">*</span></label>
            <input id="wc_nome" type="text" maxlength="160" disabled>
            <label>Email <span class="req">*</span></label>
            <input id="wc_email" type="email" maxlength="190" disabled>
            <label>Senha <span class="req" id="wc_senha_req">*</span></label>
            <input id="wc_senha" type="password" maxlength="120" placeholder="Nova conta" disabled>
            <label>Telefone <span class="req">*</span></label>
            <input id="wc_tel" type="text" maxlength="40" disabled>
            <label>WhatsApp (alertas)</label>
            <input id="wc_whatsapp" type="text" maxlength="24" disabled>
            <label>CEP <span class="req">*</span></label>
            <div class="wa-client-cep-row">
              <input id="wc_cep" type="text" maxlength="12" disabled>
              <button type="button" class="btn btn-outline" style="font-size:.65rem" id="waCepBtn" disabled onclick="waInboxBuscarCep()">CEP</button>
            </div>
            <label>Logradouro <span class="req">*</span></label>
            <input id="wc_logradouro" type="text" maxlength="160" disabled>
            <label>Número <span class="req">*</span></label>
            <input id="wc_numero" type="text" maxlength="24" disabled>
            <label>Complemento</label>
            <input id="wc_complemento" type="text" maxlength="120" disabled>
            <label>Bairro <span class="req">*</span></label>
            <input id="wc_bairro" type="text" maxlength="120" disabled>
            <label>Cidade <span class="req">*</span></label>
            <input id="wc_cidade" type="text" maxlength="120" disabled>
            <label>UF <span class="req">*</span></label>
            <input id="wc_estado" type="text" maxlength="2" disabled>
          </div>
          <div class="wa-client-actions">
            <button type="button" class="btn btn-primary" id="waClienteSaveBtn" disabled onclick="waInboxSaveClientePanel()">Guardar cliente</button>
            <button type="button" class="btn btn-outline" style="font-size:.68rem;color:var(--txt3)" id="waClienteUnlinkBtn" disabled onclick="waInboxUnlinkCliente()">Desvincular</button>
          </div>
        </div>
      </div>
    </aside>
  </div>
</div>
