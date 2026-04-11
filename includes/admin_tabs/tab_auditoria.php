    <div class="tab-content" id="tab-auditoria">
      <div class="page-header">
        <div>
          <div class="page-title">Log de Auditoria</div>
          <div class="page-sub">Histórico de ações administrativas</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <input id="auditFiltro" type="text" placeholder="Filtrar..." style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none;width:200px">
          <button class="btn btn-secondary" onclick="loadAuditoria()">↺ Atualizar</button>
        </div>
      </div>
      <div class="panel">
        <div id="auditoriaGrid"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
        <div id="auditoriaNav" style="display:flex;align-items:center;gap:.7rem;margin-top:.8rem;font-size:.75rem;color:var(--txt3)"></div>
      </div>
    </div>

    <!-- ── ABA REDE ───────────────────────────────────────────────────────── -->
