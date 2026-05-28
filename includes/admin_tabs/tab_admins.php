    <div class="tab-content" id="tab-admins">
      <div class="page-header">
        <div>
          <div class="page-title">Administradores</div>
          <div class="page-sub">Contas administradoras — acesso total ou apenas WhatsApp Inbox (definido ao criar/editar)</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="openNovoCliente();document.getElementById('fc_admin').checked=true">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo administrador
          </button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Administradores cadastrados</span>
          <span class="panel-badge" id="badgeAdmins">0 registros</span>
        </div>
        <div id="tabelaAdmins"><div class="panel-loading" role="status" aria-live="polite"><span class="spinner" aria-hidden="true"></span><span class="panel-loading-text">A carregar administradores…</span></div></div>
      </div>
    </div>
