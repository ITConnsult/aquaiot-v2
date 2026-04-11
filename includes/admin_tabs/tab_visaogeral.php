    <!-- TAB: VISÃO GERAL -->
    <div class="tab-content active" id="tab-visaogeral">
      <div class="page-header">
        <div>
          <div class="page-title">Painel Administrativo</div>
          <div class="page-sub">Gerencie clientes e defina quais sistemas cada um pode visualizar</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-outline" onclick="switchTab('sistemas')">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>
            Sistemas
          </button>
          <button class="btn btn-primary" onclick="openNovoCliente()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo cliente
          </button>
        </div>
      </div>
      <div class="kpi-strip">
        <div class="kpi-card blue">
          <div class="kpi-label">Clientes</div>
          <div class="kpi-val blue" id="statClientes">—</div>
          <div class="kpi-delta">Total cadastrado</div>
        </div>
        <div class="kpi-card green">
          <div class="kpi-label">Clientes Ativos</div>
          <div class="kpi-val green" id="statAtivos">—</div>
          <div class="kpi-delta" id="statAtivosPercent">—% de ativação</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Sistemas Monitron</div>
          <div class="kpi-val amber" id="statSistemas">—</div>
          <div class="kpi-delta">Dispositivos na API</div>
        </div>
        <div class="kpi-card purple">
          <div class="kpi-label">Administradores</div>
          <div class="kpi-val purple" id="statAdmins">—</div>
          <div class="kpi-delta">Com acesso total</div>
        </div>
      </div>

      <!-- KPIs Contratos -->
      <div class="kpi-strip" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem">
        <div class="kpi-card green">
          <div class="kpi-label">Contratos Ativos</div>
          <div class="kpi-val green" id="statCondAtivos">—</div>
          <div class="kpi-delta" id="statCondAtivosDelta">Comodatos vigentes</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">A Vencer em 30 dias</div>
          <div class="kpi-val amber" id="statCondAVencer">—</div>
          <div class="kpi-delta">Requer atenção</div>
        </div>
        <div class="kpi-card red">
          <div class="kpi-label">Contratos Vencidos</div>
          <div class="kpi-val red" id="statCondVencidos">—</div>
          <div class="kpi-delta">Comodatos expirados</div>
        </div>
      </div>

      <!-- ── Status dos Condomínios (A1) ── -->
      <div class="panel" style="margin-bottom:1rem">
        <div class="panel-hdr">
          <span class="panel-title">Status dos Condomínios</span>
          <span class="panel-badge" id="condOvBadge">—</span>
          <div style="flex:1"></div>
          <span id="condOvRefreshInfo" style="font-size:.68rem;color:var(--txt3)">—</span>
          <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem;margin-left:.5rem" onclick="loadCondOv(true)">↺ Agora</button>
        </div>
        <div id="condOvGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.75rem;padding:.75rem"></div>
      </div>

      <!-- Grid 2 colunas -->
      <div class="vg-grid">

        <!-- Coluna esquerda: tabela de clientes -->
        <div class="panel">
          <div class="panel-hdr">
            <span class="panel-title">Clientes</span>
            <span class="panel-badge" id="badgeClientesVG">0 registros</span>
            <div style="flex:1"></div>
            <button class="btn btn-primary" style="padding:.3rem .72rem;font-size:.72rem" onclick="openNovoCliente()">
              <svg width="10" height="10" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
              Novo
            </button>
          </div>
          <div class="filter-bar">
            <button class="filter-tab active vg-filter-tab" data-filter="todos" onclick="setClienteFilter('todos')">Todos</button>
            <button class="filter-tab vg-filter-tab" data-filter="ativos" onclick="setClienteFilter('ativos')">Ativos</button>
            <button class="filter-tab vg-filter-tab" data-filter="inativos" onclick="setClienteFilter('inativos')">Inativos</button>
          </div>
          <div id="tabelaClientesVG"><div class="panel-loading" role="status" aria-live="polite"><span class="spinner" aria-hidden="true"></span><span class="panel-loading-text">A carregar clientes…</span></div></div>
        </div>

        <!-- Coluna direita -->
        <div class="vg-right">

          <!-- Sistemas Monitron -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">Sistemas Monitron</span>
              <span class="panel-badge" id="badgeSistemasVG">0 ativos</span>
            </div>
            <div id="sistemasVGContent"><div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div></div>
          </div>

          <!-- Atividade Recente -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">Atividade Recente</span>
              <span class="panel-badge" style="background:rgba(0,217,126,.1);color:var(--green);border-color:rgba(0,217,126,.2)">ao vivo</span>
            </div>
            <div id="atividadeVGContent"><div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div></div>
          </div>

          <!-- Alertas de Contratos -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">⚠️ Alertas de Contratos</span>
              <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="switchTab('contratos')">Ver todos</button>
            </div>
            <div id="contratosAlertasVG"><div class="empty" style="padding:1.2rem 0"><span class="spinner"></span></div></div>
          </div>

        </div>
      </div>
    </div>
