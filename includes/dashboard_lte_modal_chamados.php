<!-- Modal Suporte / Chamados (Bootstrap) -->
<div class="modal fade lte-modal" id="modalChamados" tabindex="-1" aria-labelledby="modalChamadosLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalChamadosLabel"><i class="bi bi-chat-left-dots me-2" style="color:var(--cyan)"></i>Suporte / Chamados</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body p-0 d-flex flex-column" style="min-height:320px;max-height:70vh">
        <ul class="nav nav-pills gap-1 px-3 pt-2 pb-2 border-bottom" style="border-color:var(--rim)!important">
          <li class="nav-item"><button type="button" class="nav-link active" id="dashChamTab-lista" onclick="dashChamSwitchTab('lista')">Meus chamados</button></li>
          <li class="nav-item"><button type="button" class="nav-link" id="dashChamTab-novo" onclick="dashChamSwitchTab('novo')">+ Novo chamado</button></li>
        </ul>
        <div id="dashChamPane-lista" class="flex-grow-1 overflow-auto p-3">
          <div id="dashChamLista" class="d-flex flex-column gap-2"><div class="text-center py-3" style="color:var(--txt3)"><span class="spinner"></span></div></div>
        </div>
        <div id="dashChamPane-novo" class="d-none p-3 overflow-auto">
          <div class="d-flex flex-column gap-3">
            <div>
              <label class="form-label small" style="color:var(--txt3)">Assunto *</label>
              <input id="dashChamAssunto" type="text" class="form-control form-control-sm" placeholder="Descreva brevemente o problema">
            </div>
            <div class="row g-2">
              <div class="col-sm-6">
                <label class="form-label small" style="color:var(--txt3)">Categoria</label>
                <select id="dashChamCategoria" class="form-select form-select-sm">
                  <option value="suporte">Suporte técnico</option>
                  <option value="manutencao">Manutenção</option>
                  <option value="financeiro">Financeiro</option>
                  <option value="outros">Outros</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label small" style="color:var(--txt3)">Prioridade</label>
                <select id="dashChamPrioridade" class="form-select form-select-sm">
                  <option value="baixa">Baixa</option>
                  <option value="media" selected>Média</option>
                  <option value="alta">Alta</option>
                  <option value="urgente">Urgente</option>
                </select>
              </div>
            </div>
            <div>
              <label class="form-label small" style="color:var(--txt3)">Descrição *</label>
              <textarea id="dashChamMensagem" rows="4" class="form-control form-control-sm" placeholder="Descreva o problema em detalhes…"></textarea>
            </div>
            <div class="text-end">
              <button type="button" class="btn btn-primary btn-sm" onclick="dashChamEnviar()">Abrir chamado</button>
            </div>
          </div>
        </div>
        <div id="dashChamPane-thread" class="d-none flex-grow-1 d-flex flex-column overflow-hidden">
          <div class="px-3 py-2 border-bottom d-flex align-items-center gap-2" style="border-color:var(--rim)!important">
            <button type="button" class="btn btn-link btn-sm p-0" style="color:var(--cyan)" onclick="dashChamSwitchTab('lista')">← Voltar</button>
            <span id="dashChamThreadTitulo" class="small fw-semibold flex-grow-1"></span>
            <span id="dashChamThreadStatus" class="small" style="color:var(--txt3)"></span>
          </div>
          <div id="dashChamThreadMsgs" class="flex-grow-1 overflow-auto p-3 d-flex flex-column gap-2"></div>
          <div class="p-3 border-top d-flex gap-2" style="border-color:var(--rim)!important">
            <textarea id="dashChamThreadResp" rows="2" class="form-control form-control-sm flex-grow-1" placeholder="Sua resposta…"></textarea>
            <button type="button" class="btn btn-primary btn-sm align-self-end" onclick="dashChamResponder()">Enviar</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
