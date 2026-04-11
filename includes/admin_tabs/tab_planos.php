    <div class="tab-content" id="tab-planos">
      <div class="page-header">
        <div>
          <div class="page-title">Planos</div>
          <div class="page-sub">Configure os planos de serviço e as funcionalidades disponíveis em cada nível</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <button class="btn btn-secondary" onclick="loadPlanos()">↺ Atualizar</button>
          <button class="btn btn-primary" onclick="openPlano(0)">＋ Novo Plano</button>
        </div>
      </div>

      <div id="planosGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:1rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span> Carregando...</div>
      </div>

      <div style="margin-top:1.5rem;padding:1rem 1.2rem;background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.08);border-radius:10px">
        <div style="font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--cyan);opacity:.8;margin-bottom:.7rem">Features disponíveis no catálogo</div>
        <div id="planosCatalogo" style="display:flex;flex-wrap:wrap;gap:.4rem"></div>
      </div>
    </div>

    <!-- Modal: criar/editar plano -->
    <div class="modal-bg" id="modalPlano">
      <div class="modal" style="max-width:560px;width:95%">
        <div class="modal-header">
          <div class="modal-title" id="planoModalTitulo">Novo Plano</div>
          <button class="modal-close" onclick="closeModal('modalPlano')">&#x2715;</button>
        </div>
        <input type="hidden" id="planoId">
        <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:1rem">
          <div style="display:grid;grid-template-columns:1fr auto;gap:.8rem;align-items:end">
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Nome do Plano *</label>
              <input type="text" id="planoNome" placeholder="Ex: Gold" maxlength="80"
                style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
            </div>
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Cor</label>
              <input type="color" id="planoCor" value="#00b4ff"
                style="width:48px;height:36px;border:1px solid var(--rim);border-radius:7px;background:rgba(255,255,255,.05);cursor:pointer;padding:2px">
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr auto;gap:.8rem;align-items:end">
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Descricao</label>
              <input type="text" id="planoDesc" placeholder="Breve descricao do plano" maxlength="500"
                style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
            </div>
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Ordem</label>
              <input type="number" id="planoOrdem" value="99" min="1" max="99"
                style="width:60px;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none;text-align:center">
            </div>
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:700;color:var(--txt2);display:block;margin-bottom:.5rem">Features incluidas no plano</label>
            <div id="planoFeaturesGrid" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>
        </div>
        <div style="padding:.9rem 1.4rem;border-top:1px solid rgba(0,180,255,.07);display:flex;justify-content:flex-end;gap:.7rem">
          <button class="btn btn-secondary" onclick="closeModal('modalPlano')">Cancelar</button>
          <button class="btn btn-primary" onclick="salvarPlano()">Salvar</button>
        </div>
      </div>
    </div>

    <!-- ── TAB PERFIS ─────────────────────────────────────────────────────── -->
