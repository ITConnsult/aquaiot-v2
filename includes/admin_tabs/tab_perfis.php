    <div class="tab-content" id="tab-perfis">
      <div class="page-header">
        <div>
          <div class="page-title">Perfis de Acesso</div>
          <div class="page-sub">Defina quais funcionalidades cada perfil pode acessar no sistema</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <button class="btn btn-secondary" onclick="loadPerfis()">↺ Atualizar</button>
          <button class="btn btn-primary" onclick="openPerfil(0)">＋ Novo Perfil</button>
        </div>
      </div>

      <!-- Grid de cards de perfis -->
      <div id="perfisGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span> Carregando...</div>
      </div>

      <!-- Legenda do catálogo -->
      <div style="margin-top:1.5rem;padding:1rem 1.2rem;background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.08);border-radius:10px">
        <div style="font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--cyan);opacity:.8;margin-bottom:.7rem">Funcionalidades disponíveis</div>
        <div id="catalogoFuncs" style="display:flex;flex-wrap:wrap;gap:.4rem"></div>
      </div>
    </div>

    <!-- Modal: editar/criar perfil -->
    <div class="modal-bg" id="modalPerfil">
      <div class="modal" style="max-width:560px;width:95%">
        <div class="modal-header">
          <div class="modal-title" id="perfilModalTitulo">Novo Perfil</div>
          <button class="modal-close" onclick="closeModal('modalPerfil')">✕</button>
        </div>
        <input type="hidden" id="perfilId">
        <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:1rem">
          <div>
            <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Nome do Perfil *</label>
            <input type="text" id="perfilNome" placeholder="Ex: Gestor Financeiro" maxlength="60"
              style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Descrição</label>
            <input type="text" id="perfilDesc" placeholder="Breve descrição do perfil" maxlength="200"
              style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:700;color:var(--txt2);display:block;margin-bottom:.5rem">Funcionalidades permitidas</label>
            <div id="perfilAcoesGrid" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>
        </div>
        <div style="padding:.9rem 1.4rem;border-top:1px solid rgba(0,180,255,.07);display:flex;justify-content:flex-end;gap:.7rem">
          <button class="btn btn-secondary" onclick="closeModal('modalPerfil')">Cancelar</button>
          <button class="btn btn-success" id="btnSalvarPerfil" onclick="salvarPerfil()">✅ Salvar</button>
        </div>
      </div>
    </div>

    <!-- ════════════════════════════════════════════════
         AUDITORIA
    ════════════════════════════════════════════════ -->
