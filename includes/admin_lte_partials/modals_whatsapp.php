<!-- Modal: Regras automáticas WhatsApp Inbox -->
<div class="modal fade lte-modal" id="modalWaRules" tabindex="-1" aria-labelledby="modalWaRulesTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon" style="background:linear-gradient(135deg,#128c7e,#25d366)"><i class="bi bi-robot"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="modalWaRulesTitle">Regras automáticas</h5>
            <div class="small" style="color:var(--txt2)">Horário comercial · auto-respostas · snippets no composer</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body lte-wa-rules-modal">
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
              <select id="waRulesTz" class="form-select form-select-sm wa-rules-input-full"></select>
            </div>
            <div class="wa-rules-field wa-rules-span2 wa-rules-timepair">
              <div>
                <label for="waRulesIni">Início</label>
                <input id="waRulesIni" type="time" class="form-control form-control-sm wa-rules-time wa-rules-input-full">
              </div>
              <div>
                <label for="waRulesFim">Fim</label>
                <input id="waRulesFim" type="time" class="form-control form-control-sm wa-rules-time wa-rules-input-full">
              </div>
            </div>
            <div class="wa-rules-field wa-rules-span2">
              <label for="waRulesOutside">Mensagem fora de horas (Z-API)</label>
              <textarea id="waRulesOutside" rows="2" maxlength="4000" class="form-control form-control-sm wa-rules-textarea"></textarea>
            </div>
            <div class="wa-rules-field">
              <label for="waRulesCooldown">Cooldown (min)</label>
              <input id="waRulesCooldown" type="number" min="5" max="10080" value="360" class="form-control form-control-sm wa-rules-input-full wa-rules-num">
            </div>
            <p class="wa-rules-help wa-rules-span2">Entre duas respostas automáticas fora de horas na mesma conversa. A primeira mensagem (boas-vindas) ignora este intervalo.</p>
            <label class="wa-rules-check wa-rules-span2">
              <input type="checkbox" id="waRulesWelcomeEnabled"> Boas-vindas na 1.ª mensagem da conversa
            </label>
            <div class="wa-rules-field wa-rules-span2">
              <label for="waRulesWelcome">Texto das boas-vindas</label>
              <textarea id="waRulesWelcome" rows="2" maxlength="4000" class="form-control form-control-sm wa-rules-textarea"></textarea>
            </div>
          </div>
          <div class="wa-rules-snippets-section">
            <div class="wa-rules-snippets-title"><i class="bi bi-lightning me-1"></i> Snippets no composer</div>
            <div id="waRulesSnippetsMount" class="wa-rules-snippets-mount"></div>
            <button type="button" class="btn btn-sm btn-outline-secondary wa-rules-add-snippet" onclick="waInboxRulesAddSnippetRow()"><i class="bi bi-plus-lg me-1"></i>Linha</button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <span class="lte-wa-rules-modal-badge panel-badge wa-rules-badge me-auto" id="waRulesHorarioBadgeModal">—</span>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary" id="waRulesSaveBtn" onclick="waInboxRulesSave()"><i class="bi bi-check-lg me-1"></i>Guardar regras</button>
      </div>
    </div>
  </div>
</div>
