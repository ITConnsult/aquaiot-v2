    <!-- TAB: CLIENTES -->
    <div class="tab-content" id="tab-clientes">
      <div class="page-header">
        <div>
          <div class="page-title">Clientes</div>
          <div class="page-sub">Gerencie contas de clientes e suas permissões de acesso</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="openNovoCliente()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo cliente
          </button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Todos os clientes</span>
          <span class="panel-badge" id="badgeClientes">0 registros</span>
        </div>
        <div class="filter-bar">
          <button class="filter-tab active cli-filter-tab" data-filter="todos" onclick="setClienteFilter('todos')">Todos</button>
          <button class="filter-tab cli-filter-tab" data-filter="ativos" onclick="setClienteFilter('ativos')">Ativos</button>
          <button class="filter-tab cli-filter-tab" data-filter="inativos" onclick="setClienteFilter('inativos')">Inativos</button>
        </div>
        <div id="tabelaClientes"><div class="panel-loading" role="status" aria-live="polite"><span class="spinner" aria-hidden="true"></span><span class="panel-loading-text">A carregar clientes…</span></div></div>
      </div>
    </div>
