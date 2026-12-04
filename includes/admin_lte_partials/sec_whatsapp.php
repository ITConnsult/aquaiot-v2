<?php /* corpo WhatsApp Inbox — piloto AdminLTE */ ?>
  <div class="wa-inbox-grid lte-wa-inbox-grid">
    <!-- ── Coluna 1: Fila ── -->
    <aside class="wa-sidebar panel lte-wa-panel lte-wa-panel--sidebar">
      <div class="lte-wa-col-tag"><span class="lte-wa-col-tag__n">1</span> Fila de conversas</div>
      <div class="wa-sidebar-head lte-wa-panel__hdr lte-wa-panel__hdr--compact">
        <div class="lte-wa-panel__title"><span class="lte-wa-panel__icon"><i class="bi bi-inbox"></i></span> Conversas</div>
        <div class="wa-head-sub" id="waHeadSub">Carregando…</div>
        <div class="wa-refresh-info" id="waLastRefresh">—</div>
      </div>
      <div class="wa-filters lte-wa-filters">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input id="waFilterQ" type="text" class="form-control" placeholder="Buscar…" oninput="waInboxDebouncedRefresh()">
        </div>
        <div class="wa-filter-row">
          <select id="waFilterStatus" class="form-select form-select-sm" onchange="waInboxRefresh()" title="Filtrar por status">
            <option value="">Status: todos</option>
            <option value="nova">Nova</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando_cliente">Aguardando cliente</option>
            <option value="resolvida">Resolvida</option>
            <option value="arquivada">Arquivada</option>
          </select>
          <select id="waFilterOwner" class="form-select form-select-sm" onchange="waInboxRefresh()" title="Filtrar por responsável">
            <option value="">Resp.: todos</option>
          </select>
        </div>
        <div class="lte-wa-unread-toggle">
          <div class="form-check form-switch mb-0">
            <input id="waFilterUnread" type="checkbox" class="form-check-input" role="switch" onchange="waInboxRefresh()">
            <label class="form-check-label" for="waFilterUnread"><i class="bi bi-envelope-exclamation me-1"></i>Só não lidas</label>
          </div>
        </div>
      </div>
      <div class="wa-thread-list lte-wa-thread-list" id="waThreadList">
        <div class="lte-wa-empty"><div class="lte-wa-empty__icon"><span class="spinner-border spinner-border-sm"></span></div></div>
      </div>
    </aside>

    <!-- ── Coluna 2: Atendimento (foco) ── -->
    <section class="wa-thread panel lte-wa-panel lte-wa-panel--thread lte-wa-panel--focus">
      <div class="lte-wa-col-tag lte-wa-col-tag--focus"><span class="lte-wa-col-tag__n">2</span> Atendimento</div>
      <div class="wa-thread-head lte-wa-thread-head">
        <div class="lte-wa-thread-head__contact">
          <div class="lte-wa-avatar"><i class="bi bi-person-fill"></i></div>
          <div class="lte-wa-thread-head__identity">
            <div class="wa-contact-name" id="waContactName">Selecione uma conversa</div>
            <div class="wa-contact-meta" id="waContactMeta">Escolha um contacto na fila à esquerda</div>
          </div>
        </div>
        <div class="lte-wa-conv-fields">
          <div class="lte-wa-field">
            <label for="waConversationOwner">Responsável</label>
            <select id="waConversationOwner" class="form-select form-select-sm" onchange="waInboxUpdateConversation()" disabled>
              <option value="">Sem responsável</option>
            </select>
          </div>
          <div class="lte-wa-field">
            <label for="waConversationStatus">Status</label>
            <select id="waConversationStatus" class="form-select form-select-sm" onchange="waInboxUpdateConversation()" disabled>
              <option value="nova">Nova</option>
              <option value="em_andamento">Em andamento</option>
              <option value="aguardando_cliente">Aguardando cliente</option>
              <option value="resolvida">Resolvida</option>
              <option value="arquivada">Arquivada</option>
            </select>
          </div>
          <div class="lte-wa-field lte-wa-field--grow">
            <label for="waConversationAssunto">Assunto interno</label>
            <input id="waConversationAssunto" type="text" class="form-control form-control-sm" maxlength="190" placeholder="Ex.: vazamento bloco B" disabled onblur="waInboxUpdateConversation()">
          </div>
        </div>
      </div>

      <div class="wa-messages lte-wa-messages" id="waMessages">
        <div class="wa-placeholder lte-wa-empty lte-wa-empty--center">
          <div class="lte-wa-empty__icon lte-wa-empty__icon--wa"><i class="bi bi-chat-left-text"></i></div>
          <div class="lte-wa-empty__title">Nenhuma conversa aberta</div>
          <div class="lte-wa-empty__hint">Clique numa conversa na coluna <strong>Fila</strong> para ver mensagens e responder.</div>
        </div>
      </div>

      <div class="wa-compose lte-wa-compose">
        <div class="lte-wa-compose__label"><i class="bi bi-reply me-1"></i> Responder</div>
        <div class="lte-wa-compose__tools">
          <select id="waQuickSelect" class="wa-quick-select form-select form-select-sm" disabled onchange="waInboxQuickFromSelect(this)">
            <option value="">Inserir resposta rápida…</option>
            <option value="welcome">Boas-vindas</option>
            <option value="details">Pedir detalhes</option>
            <option value="checking">Em verificação</option>
            <option value="done">Concluir atendimento</option>
            <option value="thanks">Agradecer contato</option>
            <option value="schedule">Agendar retorno</option>
            <option value="doc">Pedir foto/documento</option>
            <option value="urgent">Prioridade / urgência</option>
          </select>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="waMediaPickBtn" disabled title="JPEG, PNG, WebP ou PDF" onclick="document.getElementById('waMediaInput').click()"><i class="bi bi-paperclip"></i> Anexo</button>
        </div>
        <input type="file" id="waMediaInput" accept="image/jpeg,image/png,image/webp,application/pdf" style="display:none" onchange="waInboxOnMediaInput(this)">
        <div class="wa-compose-media lte-wa-compose-media" id="waComposeMediaRow" style="display:none">
          <span class="wa-media-chip badge text-bg-dark" id="waMediaChipText"></span>
          <button type="button" class="btn btn-sm btn-outline-danger" id="waMediaClearBtn" onclick="waInboxClearAttachment()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="lte-wa-compose__row">
          <textarea id="waComposeText" class="form-control lte-wa-compose-input" rows="2" maxlength="4000" placeholder="Escreva a mensagem…" disabled></textarea>
          <button class="btn btn-success lte-wa-send" id="waSendBtn" onclick="waInboxSend()" disabled title="Enviar (Enter)"><i class="bi bi-send"></i></button>
        </div>
        <div class="wa-compose-actions lte-wa-compose-actions">
          <span class="wa-compose-hint" id="waComposeHint"><i class="bi bi-info-circle me-1"></i>Selecione uma conversa para responder</span>
        </div>
      </div>
    </section>

    <!-- ── Coluna 3: Cliente ── -->
    <aside class="wa-client panel lte-wa-panel lte-wa-panel--client" id="waClientPanel">
      <div class="lte-wa-col-tag"><span class="lte-wa-col-tag__n">3</span> Dados do cliente</div>
      <div class="wa-client-head lte-wa-panel__hdr lte-wa-panel__hdr--row lte-wa-panel__hdr--compact">
        <div class="lte-wa-panel__title"><span class="lte-wa-panel__icon"><i class="bi bi-person-vcard"></i></span> Cliente</div>
        <span class="wa-client-badge lte-wa-client-badge" id="waClientBadge">—</span>
      </div>
      <div class="wa-client-body lte-wa-client-body" id="waClientBody">
        <div class="wa-client-placeholder lte-wa-empty lte-wa-empty--compact" id="waClientPlaceholder">
          <div class="lte-wa-empty__icon lte-wa-empty__icon--wa"><i class="bi bi-person-plus"></i></div>
          <div class="lte-wa-empty__hint">Ao selecionar uma conversa, consulte ou cadastre o contacto como cliente AquaIOT.</div>
        </div>
        <div class="wa-client-formwrap" id="waClientFormWrap" style="display:none">
          <div class="lte-wa-client-section">
            <div class="lte-wa-client-section__title">Vínculo</div>
            <div class="wa-client-link-row lte-wa-link-row">
              <select id="waClienteLinkSelect" class="form-select form-select-sm" disabled>
                <option value="">Vincular cliente existente…</option>
              </select>
              <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0" id="waClienteLinkBtn" disabled onclick="waInboxLinkCliente()">Vincular</button>
            </div>
          </div>
          <details class="lte-wa-client-section lte-wa-client-details" id="waClientCtxDetails">
            <summary class="lte-wa-client-section__title lte-wa-client-details__sum"><i class="bi bi-buildings me-1"></i> Condomínio / sistema</summary>
            <div class="wa-client-ctx lte-wa-ctx-block" id="waClientCtxRow">
              <select id="waVpcCondominio" class="form-select form-select-sm mb-2" disabled title="Condomínio da operação">
                <option value="">— Nenhum —</option>
              </select>
              <select id="waVpcSistema" class="form-select form-select-sm" disabled title="Sistema AquaIOT">
                <option value="">— Nenhum —</option>
              </select>
              <div class="d-flex gap-1 mt-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-primary" id="waVpcSaveBtn" disabled onclick="waInboxSaveVinculo()">Guardar vínculo</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="waVpcClearBtn" disabled onclick="waInboxClearVinculo()">Limpar</button>
              </div>
              <div id="waVpcHint" class="form-text mt-2">Requer cliente vinculado.</div>
            </div>
          </details>
          <input type="hidden" id="wc_id" value="">
          <details class="lte-wa-client-section lte-wa-client-details" open>
            <summary class="lte-wa-client-section__title lte-wa-client-details__sum"><i class="bi bi-pencil-square me-1"></i> Cadastro</summary>
            <div class="wa-client-form lte-wa-client-form">
              <label>Nome <span class="req">*</span></label>
              <input id="wc_nome" type="text" class="form-control form-control-sm" maxlength="160" disabled>
              <label>Email <span class="req">*</span></label>
              <input id="wc_email" type="email" class="form-control form-control-sm" maxlength="190" disabled>
              <label>Senha <span class="req" id="wc_senha_req">*</span></label>
              <input id="wc_senha" type="password" class="form-control form-control-sm" maxlength="120" placeholder="Nova conta" disabled>
              <label>Telefone <span class="req">*</span></label>
              <input id="wc_tel" type="text" class="form-control form-control-sm" maxlength="40" disabled>
              <label>WhatsApp (alertas)</label>
              <input id="wc_whatsapp" type="text" class="form-control form-control-sm" maxlength="24" disabled>
              <label>CEP <span class="req">*</span></label>
              <div class="wa-client-cep-row">
                <input id="wc_cep" type="text" class="form-control form-control-sm" maxlength="12" disabled>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="waCepBtn" disabled onclick="waInboxBuscarCep()">CEP</button>
              </div>
              <label>Logradouro <span class="req">*</span></label>
              <input id="wc_logradouro" type="text" class="form-control form-control-sm" maxlength="160" disabled>
              <label>Número <span class="req">*</span></label>
              <input id="wc_numero" type="text" class="form-control form-control-sm" maxlength="24" disabled>
              <label>Complemento</label>
              <input id="wc_complemento" type="text" class="form-control form-control-sm" maxlength="120" disabled>
              <label>Bairro <span class="req">*</span></label>
              <input id="wc_bairro" type="text" class="form-control form-control-sm" maxlength="120" disabled>
              <label>Cidade <span class="req">*</span></label>
              <input id="wc_cidade" type="text" class="form-control form-control-sm" maxlength="120" disabled>
              <label>UF <span class="req">*</span></label>
              <input id="wc_estado" type="text" class="form-control form-control-sm" maxlength="2" disabled>
            </div>
          </details>
          <div class="wa-client-actions lte-wa-client-actions">
            <button type="button" class="btn btn-sm btn-primary" id="waClienteSaveBtn" disabled onclick="waInboxSaveClientePanel()"><i class="bi bi-check-lg me-1"></i>Guardar</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="waClienteUnlinkBtn" disabled onclick="waInboxUnlinkCliente()">Desvincular</button>
          </div>
        </div>
      </div>
    </aside>
  </div>
