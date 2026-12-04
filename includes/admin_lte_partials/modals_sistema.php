<?php /* Modais Planos + Perfis — piloto AdminLTE (Bootstrap) */ ?>
<div class="modal fade lte-modal" id="modalPlano" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-box-seam"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="planoModalTitulo">Novo plano</h5>
            <div class="small" style="color:var(--txt3)">Features e nível de serviço</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="planoId">
        <div class="row g-3 align-items-end">
          <div class="col">
            <label class="form-label">Nome do plano *</label>
            <input type="text" id="planoNome" class="form-control form-control-sm" placeholder="Ex: Gold" maxlength="80">
          </div>
          <div class="col-auto">
            <label class="form-label">Cor</label>
            <input type="color" id="planoCor" value="#00b4ff" class="form-control form-control-color" style="width:3rem;height:2.2rem;padding:.2rem">
          </div>
        </div>
        <div class="row g-3 align-items-end mt-1">
          <div class="col">
            <label class="form-label">Descrição</label>
            <input type="text" id="planoDesc" class="form-control form-control-sm" placeholder="Breve descrição" maxlength="500">
          </div>
          <div class="col-auto" style="width:5rem">
            <label class="form-label">Ordem</label>
            <input type="number" id="planoOrdem" value="99" min="1" max="99" class="form-control form-control-sm text-center">
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label">Features incluídas</label>
          <div id="planoFeaturesGrid" class="lte-sis-features"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" onclick="salvarPlano()"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade lte-modal" id="modalPerfil" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-shield-lock"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="perfilModalTitulo">Novo perfil</h5>
            <div class="small" style="color:var(--txt3)">Permissões de administrador</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="perfilId">
        <div class="mb-3">
          <label class="form-label">Nome do perfil *</label>
          <input type="text" id="perfilNome" class="form-control form-control-sm" placeholder="Ex: Gestor Financeiro" maxlength="60">
        </div>
        <div class="mb-3">
          <label class="form-label">Descrição</label>
          <input type="text" id="perfilDesc" class="form-control form-control-sm" placeholder="Breve descrição" maxlength="200">
        </div>
        <div>
          <label class="form-label">Funcionalidades permitidas</label>
          <div id="perfilAcoesGrid" class="lte-sis-features"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarPerfil" onclick="salvarPerfil()"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>
