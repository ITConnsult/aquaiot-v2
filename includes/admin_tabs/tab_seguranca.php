    <div class="tab-content" id="tab-seguranca">
      <div class="page-header">
        <div>
          <div class="page-title">Segurança</div>
          <div class="page-sub">IPs bloqueados por excesso de tentativas de login</div>
        </div>
        <div style="display:flex;gap:.6rem">
          <button class="btn btn-secondary" onclick="loadBloqueios()">↺ Atualizar</button>
          <button class="btn btn-danger" onclick="desbloquearTodos()">Desbloquear Todos</button>
        </div>
      </div>
      <div class="panel">
        <div id="bloqueiosGrid">
          <div class="empty" style="padding:2rem 0">Carregando...</div>
        </div>
      </div>
    </div>

    <!-- ════════════════════════════════════════════════
         PERFIS DE ACESSO
    ════════════════════════════════════════════════ -->
    <!-- ── TAB PLANOS ─────────────────────────────────────────────────────── -->
