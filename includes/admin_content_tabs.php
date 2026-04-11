<!-- Área principal: abas do painel admin (dentro de .main) -->
  <div class="content">

    <!-- TOKEN BANNER -->
    <div id="bannerTokenActive" style="display:none" class="token-banner">
      <span style="font-size:1.2rem;flex-shrink:0">⚠️</span>
      <div>
        <strong style="color:var(--amber);font-size:.88rem">TOKEN_ACTIVE — Token Monitron já existente</strong>
        <p id="bannerTokenMsg" style="font-size:.78rem;color:var(--txt2);margin-top:.2rem"></p>
        <p id="bannerTokenTime" style="font-size:.72rem;color:var(--txt3);margin-top:.1rem"></p>
      </div>
    </div>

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
          <div id="tabelaClientesVG"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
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
        <div id="tabelaClientes"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: ADMINS -->
    <div class="tab-content" id="tab-admins">
      <div class="page-header">
        <div>
          <div class="page-title">Administradores</div>
          <div class="page-sub">Contas com acesso total ao painel administrativo</div>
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
        <div id="tabelaAdmins"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: SISTEMAS -->
    <div class="tab-content" id="tab-sistemas">
      <div class="page-header">
        <div>
          <div class="page-title">Sistemas Monitron</div>
          <div class="page-sub">Dispositivos cadastrados na API Monitron</div>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Sistemas na API</span>
          <span class="panel-badge" id="badgeSistemas">0 sistemas</span>
        </div>
        <div id="tabelaSistemas"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: CONFIGURAÇÃO -->
    <div class="tab-content" id="tab-config">
      <div class="page-header">
        <div>
          <div class="page-title">Configuração</div>
          <div class="page-sub">Edite parâmetros dos reservatórios e bombas de cada sistema</div>
        </div>
      </div>
      <!-- Sub-tabs -->
      <div style="display:flex;gap:.3rem;margin-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
        <button class="cfg-tab-btn active" id="cfgsubtab-btn-sistema" onclick="switchConfigSubTab('sistema',this)">⚙️ Configuração do Sistema</button>
        <button class="cfg-tab-btn" id="cfgsubtab-btn-labels" onclick="switchConfigSubTab('labels',this)">🏷️ Labels I/O</button>
      </div>

      <!-- Sub-tab: Configuração do Sistema -->
      <div id="cfgsubtab-sistema">
        <div class="panel">
          <div class="panel-hdr"><span class="panel-title">Configuração do Sistema</span></div>
          <div class="sys-select-bar">
            <label>Sistema:</label>
            <select id="configSysSelect" onchange="loadConfig(this.value)">
              <option value="">— Selecione um sistema —</option>
            </select>
          </div>
          <div id="configContent" style="padding:0 1.1rem 1.1rem"><div class="empty" style="padding:2rem 0">Selecione um sistema para ver a configuração.</div></div>
        </div>
      </div>

      <!-- Sub-tab: Labels I/O -->
      <div id="cfgsubtab-labels" style="display:none">
        <div class="panel">
          <div class="panel-hdr">
            <span class="panel-title">Labels de Entradas/Saídas Digitais</span>
            <span class="panel-badge">Global</span>
          </div>
          <div style="padding:.9rem 1.1rem;font-size:.78rem;color:var(--txt2);border-bottom:1px solid rgba(0,180,255,.06)">
            Configure os nomes exibidos no dashboard, histórico e relatórios para cada entrada/saída digital.
            Defina o que significa o <strong style="color:var(--txt)">Valor 0</strong> e o <strong style="color:var(--txt)">Valor 1</strong> de cada entrada, e qual estado representa <span style="color:var(--red)">falha</span> no dashboard.
          </div>
          <div id="ioConfigEditor" style="padding:.9rem 1.1rem">
            <div class="empty"><span class="spinner"></span> Carregando...</div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB: MANUTENÇÃO -->
    <div class="tab-content" id="tab-manutencao">
      <div class="page-header">
        <div>
          <div class="page-title">Manutenção</div>
          <div class="page-sub">Histórico, fornecedores, leituras manuais e agenda dos sistemas</div>
        </div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap">
          <button class="btn btn-primary" onclick="openModalManutNova()">+ Registro</button>
          <button class="btn" onclick="openModalFornecedor()">+ Fornecedor</button>
        </div>
      </div>

      <!-- SUB-ABAS -->
      <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1rem;padding-bottom:.4rem;flex-wrap:wrap">
        <button class="sub-tab active" id="mTab-historico"   onclick="switchMTab('historico')">📋 Histórico</button>
        <button class="sub-tab"       id="mTab-planos"       onclick="switchMTab('planos')">📅 Planos</button>
        <button class="sub-tab"       id="mTab-agenda"       onclick="switchMTab('agenda')">🔧 Agenda Monitron</button>
        <button class="sub-tab"       id="mTab-fornecedores" onclick="switchMTab('fornecedores')">🏭 Fornecedores</button>
        <button class="sub-tab"       id="mTab-hidro"        onclick="switchMTab('hidro')">💧 Leitura Manual</button>
        <button class="sub-tab"       id="mTab-csv"          onclick="switchMTab('csv')">⬇ Exportar</button>
      </div>

      <!-- PLANOS DE MANUTENÇÃO (M1) -->
      <div id="mPane-planos" style="display:none">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
          <div>
            <div style="font-weight:700;font-size:.88rem">Planos de Manutenção por Condomínio</div>
            <div style="font-size:.72rem;color:var(--txt3)">Limpeza de caixa, troca de boia, manutenção de bombas e inspeções periódicas</div>
          </div>
          <div style="display:flex;gap:.5rem">
            <button class="btn btn-outline" style="font-size:.78rem" onclick="openModalManutTipo(0)">+ Tipo</button>
            <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalManutContrato(0)">+ Plano</button>
          </div>
        </div>

        <!-- Tipos cadastrados -->
        <div class="panel" style="margin-bottom:1rem">
          <div style="padding:.7rem 1rem;border-bottom:1px solid var(--rim);font-size:.78rem;font-weight:700;color:var(--txt2);letter-spacing:.04em;text-transform:uppercase">Tipos de Manutenção</div>
          <div id="tabelaManutTipos" style="padding:.5rem 0"><div class="empty"><span class="spinner"></span></div></div>
        </div>

        <!-- Contratos / agenda -->
        <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.7rem;flex-wrap:wrap">
          <select id="planosFiltroCond" onchange="loadManutContratos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
            <option value="">— Todos os condomínios —</option>
          </select>
          <button class="btn btn-outline" style="font-size:.78rem" onclick="loadManutContratos()">🔄 Atualizar</button>
        </div>
        <div class="panel">
          <div id="tabelaManutContratos"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- HISTÓRICO DE MANUTENÇÕES (S3/A5) -->
      <div id="mPane-historico">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="manutFiltroSistema" onchange="loadHistoricoManut()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">— Todos os sistemas —</option>
          </select>
          <select id="manutFiltroTipo" onchange="loadHistoricoManut()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os tipos</option>
            <option value="corretiva">Corretiva</option>
            <option value="preventiva">Preventiva</option>
            <option value="inspecao">Inspeção</option>
            <option value="outro">Outro</option>
          </select>
        </div>
        <div class="panel" id="manutHistoricoTabela"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
      </div>

      <!-- AGENDA MONITRON (existente) -->
      <div id="mPane-agenda" style="display:none">
        <div class="panel">
          <div class="panel-hdr"><span class="panel-title">Agenda de Manutenção — Monitron</span></div>
          <div class="sys-select-bar">
            <label>Sistema:</label>
            <select id="manutSysSelect" onchange="loadManutencao(this.value)">
              <option value="">— Selecione um sistema —</option>
            </select>
          </div>
          <div id="manutContent" style="padding:0 1.1rem 1.1rem"><div class="empty" style="padding:2rem 0">Selecione um sistema.</div></div>
        </div>
      </div>

      <!-- FORNECEDORES (A8) -->
      <div id="mPane-fornecedores" style="display:none">
        <div class="panel" id="fornecedoresTabela"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
      </div>

      <!-- LEITURA MANUAL HIDRÔMETRO (S5) -->
      <div id="mPane-hidro" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;align-items:center">
          <select id="hidroManualSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">— Selecione um sistema —</option>
          </select>
          <button class="btn btn-primary" onclick="openModalHidroManual()">+ Leitura Manual</button>
          <button class="btn" onclick="loadHidroManual()">Atualizar</button>
        </div>
        <div class="panel" id="hidroManualTabela"><div class="empty" style="padding:2rem 0">Selecione um sistema.</div></div>
      </div>

      <!-- EXPORTAR CSV (S9 + A9) -->
      <div id="mPane-csv" style="display:none">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="panel">
            <div class="panel-title" style="margin-bottom:1rem">📊 Histórico por Sistema</div>
            <div class="form-group">
              <label>Sistema</label>
              <select id="csvSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
                <option value="">— Selecione —</option>
              </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
              <div class="form-group"><label>De</label><input type="month" id="csvDe" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
              <div class="form-group"><label>Até</label><input type="month" id="csvAte" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
            </div>
            <button class="btn btn-primary" style="margin-top:.5rem" onclick="exportHistoricoCsv()">⬇ Baixar CSV</button>
          </div>
          <div class="panel">
            <div class="panel-title" style="margin-bottom:1rem">📈 Consolidado Multi-condomínio</div>
            <p style="font-size:.8rem;color:var(--txt2);margin-bottom:1rem">Exporta resumo mensal de todos os sistemas no período selecionado.</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
              <div class="form-group"><label>De</label><input type="month" id="csvConsDe" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
              <div class="form-group"><label>Até</label><input type="month" id="csvConsAte" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
            </div>
            <button class="btn btn-primary" style="margin-top:.5rem" onclick="exportConsolidadoCsv()">⬇ Baixar CSV Consolidado</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ HISTÓRICO ══ -->
    <div class="tab-content" id="tab-historico">
      <div class="page-header">
        <div>
          <div class="page-title">Histórico</div>
          <div class="page-sub">Série temporal de níveis e registro de alertas disparados</div>
        </div>
      </div>

      <!-- SUB-TABS -->
      <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem">
        <button class="sub-tab active" id="hTab-nivel"   onclick="switchHTab('nivel')">📈 Nível</button>
        <button class="sub-tab"        id="hTab-alertas" onclick="switchHTab('alertas')">🚨 Alertas Disparados</button>
      </div>

      <!-- PAINEL NÍVEL -->
      <div id="hPane-nivel">

      <!-- FILTROS -->
      <div class="panel" style="margin-bottom:.8rem">
        <!-- Atalhos de período -->
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.75rem">
          <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt3);align-self:center;margin-right:.2rem">Período:</span>
          <button onclick="setPeriodo('hoje')"   class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Hoje</button>
          <button onclick="setPeriodo('ontem')"  class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Ontem</button>
          <button onclick="setPeriodo('7dias')"  class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">7 dias</button>
          <button onclick="setPeriodo('mes')"    class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Este mês</button>
        </div>
        <!-- Controles -->
        <div style="display:flex;flex-wrap:wrap;gap:.8rem;align-items:flex-end">
          <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:180px">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Sistema</label>
            <select id="histSysSelect" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
              <option value="">— Selecione —</option>
            </select>
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Data início</label>
            <input type="datetime-local" id="histDtIni" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Data fim</label>
            <input type="datetime-local" id="histDtFim" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Resolução</label>
            <select id="histResolucao" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
              <option value="auto">Auto</option>
              <option value="5">5 min</option>
              <option value="15">15 min</option>
              <option value="60">1 hora</option>
            </select>
          </div>
          <button class="btn btn-primary" onclick="buscarHistorico()" id="btnBuscarHist" style="height:36px;align-self:flex-end">Buscar</button>
          <button class="btn btn-outline" onclick="limparCacheHistorico()" title="Forçar nova busca na API Monitron" style="height:36px;align-self:flex-end;font-size:.75rem;opacity:.7">↺ Limpar cache</button>
          <button class="btn btn-outline" onclick="exportCSV()" id="btnExportCSV" style="height:36px;align-self:flex-end;display:none">↓ CSV</button>
          <div style="align-self:flex-end;font-size:.72rem;color:var(--txt3)" id="histInfo">—</div>
        </div>
      </div>

      <!-- KPIs RESUMO -->
      <div id="histKpis" style="display:none;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:.6rem;margin-bottom:.8rem"></div>

      <!-- GRÁFICO NÍVEL % -->
      <div class="panel" id="histChartPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Nível dos Reservatórios (%)</span>
          <span id="histAnomaliasBadge" style="display:none;font-size:.65rem;background:rgba(255,80,80,.15);color:#ff6b6b;border:1px solid rgba(255,80,80,.3);border-radius:5px;padding:.15rem .5rem;margin-left:.6rem"></span>
        </div>
        <div style="position:relative;height:220px"><canvas id="histChartNivel"></canvas></div>
      </div>

      <!-- GRÁFICO VOLUME -->
      <div class="panel" id="histChartVol" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Volume dos Reservatórios (L)</span>
        </div>
        <div style="position:relative;height:190px"><canvas id="histChartVolume"></canvas></div>
      </div>

      <!-- GRÁFICO HIDRÔMETRO -->
      <div class="panel" id="histChartHidPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Hidrômetro (L)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartHid"></canvas></div>
      </div>

      <!-- GRÁFICO BOMBAS -->
      <div class="panel" id="histChartBombasPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Estado das Bombas (Ligada/Desligada)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartBombas"></canvas></div>
      </div>

      <!-- GRÁFICO VAZÃO -->
      <div class="panel" id="histChartVazaoPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Vazão Hidrômetro (L/dia)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartVazao"></canvas></div>
      </div>

      <!-- REDE -->
      <div class="panel" id="histChartRedePanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">🌐 Internet — WAN &amp; Latência</span>
          <span id="histRedeBadge" style="display:none;margin-left:.6rem;font-size:.65rem;padding:.1rem .5rem;border-radius:10px;background:rgba(255,68,68,.15);color:#ff4444;font-weight:700"></span>
        </div>
        <div style="position:relative;height:160px"><canvas id="histChartRede"></canvas></div>
      </div>

      <!-- ENTRADAS DIGITAIS -->
      <div class="panel" id="histEntradasPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.8rem">
          <span class="panel-title">Entradas Digitais</span>
          <span style="font-size:.68rem;color:var(--txt3);margin-left:.5rem">Estado ao final do período · badge = nº de variações</span>
        </div>
        <div id="histEntradasGrid"></div>
      </div>

      <!-- ESTADO VAZIO -->
      <div id="histEmpty" class="panel" style="text-align:center;padding:3rem;color:var(--txt3);font-size:.85rem">
        Selecione um sistema e período para carregar o histórico.
      </div>

      </div><!-- /hPane-nivel -->

      <!-- PAINEL ALERTAS DISPARADOS -->
      <div id="hPane-alertas" style="display:none">

        <!-- KPIs -->
        <div id="hAlertKpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.6rem;margin-bottom:.8rem"></div>

        <!-- FILTROS -->
        <div class="panel" style="margin-bottom:.8rem">
          <div style="display:flex;flex-wrap:wrap;gap:.8rem;align-items:flex-end">
            <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:180px">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Sistema</label>
              <select id="hAlertSys" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
                <option value="0">— Todos —</option>
              </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:160px">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Tipo</label>
              <select id="hAlertTipo" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
                <option value="todos">— Todos —</option>
                <option value="sup_critico">Sup Crítico</option>
                <option value="sup_aviso">Sup Aviso</option>
                <option value="inf_critico">Inf Crítico</option>
                <option value="inf_aviso">Inf Aviso</option>
                <option value="sup_transbordo">Sup Transbordo</option>
                <option value="inf_transbordo">Inf Transbordo</option>
                <option value="vazamento_noturno">Vazamento Noturno</option>
                <option value="consumo_anomalo_diario">Consumo Anômalo</option>
                <option value="dados_sem_retorno">Sem Retorno</option>
                <option value="dados_congelados">Dados Congelados</option>
                <option value="wan_offline">WAN Offline</option>
                <option value="bomba0_falha,bomba1_falha,bomba2_falha">Bomba Falha</option>
                <option value="bomba0_surto,bomba1_surto,bomba2_surto">Bomba Surto</option>
              </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">De</label>
              <input type="date" id="hAlertDtIni" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Até</label>
              <input type="date" id="hAlertDtFim" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem;justify-content:flex-end">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">&nbsp;</label>
              <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.8rem;color:var(--txt2)">
                <input type="checkbox" id="hAlertNaoVis" style="accent-color:var(--cyan)"> Não visualizados
              </label>
            </div>
            <button class="btn btn-primary" onclick="buscarAlertasHistorico()" style="height:36px;align-self:flex-end">Buscar</button>
            <button class="btn btn-outline" id="btnHAlertCSV" onclick="exportarAlertasCSV()" style="height:36px;align-self:flex-end;display:none">↓ CSV</button>
          </div>
        </div>

        <!-- TABELA -->
        <div class="panel" style="overflow-x:auto">
          <div id="hAlertTable"><div class="empty" style="padding:2rem;text-align:center;color:var(--txt3);font-size:.85rem">Use os filtros acima para buscar alertas disparados.</div></div>
        </div>

      </div><!-- /hPane-alertas -->

    </div>

    <!-- ══ SEGURANÇA ══ -->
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
    <div class="tab-content" id="tab-rede">
      <div class="page-header">
        <div>
          <div class="page-title">Monitoramento de Rede</div>
          <div class="page-sub">MikroTik via SNMP/VPN &mdash; status e métricas por condomínio</div>
        </div>
        <button class="btn btn-primary" onclick="openModalRede(0)">+ Adicionar dispositivo</button>
      </div>

      <!-- Grid de cards de dispositivos -->
      <div id="redeGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1rem;margin-bottom:1.5rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0">Carregando...</div>
      </div>
    </div>

    <!-- ── ABA CONTRATOS ──────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-contratos">
      <div class="page-header">
        <div>
          <div class="page-title">Contratos / Condomínios</div>
          <div class="page-sub">Gerencie condomínios, contratos e equipamentos vinculados</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeContratos">— condomínios</span>
          <button class="btn btn-primary" onclick="openCond(0)">＋ Novo Condomínio</button>
        </div>
      </div>
      <div class="panel">
        <div id="tabelaContratos"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
      </div>

      <!-- Calendário de Vencimentos (A7) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
          <div>
            <div style="font-weight:700;font-size:.9rem">📅 Calendário de Vencimentos</div>
            <div style="font-size:.72rem;color:var(--txt3)">Contratos, manutenções e cobranças nos próximos 90 dias</div>
          </div>
          <button class="btn btn-outline" style="font-size:.78rem" onclick="loadCalendarioVenc()">🔄 Atualizar</button>
        </div>
        <div id="calendarioVencContent"><div style="font-size:.8rem;color:var(--txt3);padding:.5rem 0">Clique em Atualizar para carregar.</div></div>
      </div>

      <!-- Reajuste em Lote (A11) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="font-weight:700;font-size:.9rem;margin-bottom:.3rem">📈 Reajuste em Lote</div>
        <div style="font-size:.72rem;color:var(--txt3);margin-bottom:1rem">Aplique um percentual de reajuste à mensalidade de múltiplos condomínios de uma vez</div>
        <div style="display:flex;gap:.8rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem">
          <div class="form-group" style="margin:0;min-width:180px">
            <label style="font-size:.75rem">Percentual de Reajuste (%)</label>
            <input type="number" id="reajustePerc" step="0.01" min="-50" max="200" placeholder="Ex: 5.50" style="font-size:.85rem">
          </div>
          <button class="btn btn-outline" onclick="previewReajuste()">🔍 Preview</button>
          <button class="btn btn-primary" id="btnAplicarReajuste" onclick="aplicarReajuste()" disabled>✅ Aplicar</button>
        </div>
        <div id="reajusteListaContratos" style="margin-bottom:.8rem;font-size:.8rem;color:var(--txt3)">Carregue os contratos acima para selecionar.</div>
        <div id="reajustePreviewResult" style="display:none;background:var(--bg3);border:1px solid var(--rim);border-radius:8px;padding:.8rem;font-size:.8rem;margin-top:.5rem"></div>
      </div>
    </div>

    <!-- ── ABA CHAMADOS (A6 + A10 SLA) ──────────────────────────────────── -->
    <div class="tab-content" id="tab-chamados">
      <div class="page-header">
        <div>
          <div class="page-title">Chamados</div>
          <div class="page-sub">Suporte interno entre síndico e administradora</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeChamados">—</span>
        </div>
      </div>

      <!-- KPIs SLA (A10) -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.8rem;margin-bottom:1.2rem" id="chamadosKpis">
        <div class="kpi-card"><div class="kpi-label">Abertos</div><div class="kpi-val" id="kpiChamAberto">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Em andamento</div><div class="kpi-val" id="kpiChamAndamento">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Aguardando</div><div class="kpi-val" id="kpiChamAguardando">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Urgentes</div><div class="kpi-val" id="kpiChamUrgente" style="color:var(--red)">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Tempo Médio (h)</div><div class="kpi-val" id="kpiChamTempo">—</div></div>
      </div>

      <!-- Filtros -->
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:1rem">
        <select id="chamFiltroStatus" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Todos os status</option>
          <option value="aberto">Aberto</option>
          <option value="em_andamento">Em andamento</option>
          <option value="aguardando">Aguardando</option>
          <option value="resolvido">Resolvido</option>
          <option value="fechado">Fechado</option>
        </select>
        <select id="chamFiltroPrioridade" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Toda prioridade</option>
          <option value="urgente">Urgente</option>
          <option value="alta">Alta</option>
          <option value="media">Média</option>
          <option value="baixa">Baixa</option>
        </select>
        <button class="btn btn-outline" style="font-size:.78rem" onclick="loadChamados()">🔄 Atualizar</button>
      </div>

      <!-- Lista de chamados -->
      <div class="panel">
        <div id="tabelaChamados"><div class="empty"><span class="spinner"></span></div></div>
      </div>
    </div>

    <!-- Modal: thread do chamado -->
    <div class="modal-bg" id="modalChamado" onclick="if(event.target===this)closeModal('modalChamado')">
      <div class="modal" style="max-width:640px;max-height:88vh;display:flex;flex-direction:column">
        <div class="modal-header">
          <span id="chamModalTitulo">Chamado</span>
          <button class="modal-close" onclick="closeModal('modalChamado')">✕</button>
        </div>
        <div style="padding:.6rem 1.2rem;border-bottom:1px solid var(--rim);display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
          <span id="chamModalBadgeStatus" class="badge"></span>
          <span id="chamModalBadgePrio" class="badge"></span>
          <span id="chamModalCond" style="font-size:.75rem;color:var(--txt3)"></span>
          <div style="flex:1"></div>
          <select id="chamModalNovoStatus" style="background:var(--bg3);border:1px solid var(--rim);border-radius:6px;padding:.28rem .6rem;color:var(--txt);font-size:.75rem;outline:none;font-family:'Inter',sans-serif">
            <option value="aberto">Aberto</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando">Aguardando resposta</option>
            <option value="resolvido">Resolvido</option>
            <option value="fechado">Fechado</option>
          </select>
          <button class="btn btn-outline" style="font-size:.74rem;padding:.28rem .7rem" onclick="chamSalvarStatus()">Salvar status</button>
        </div>
        <div id="chamMsgs" style="flex:1;overflow-y:auto;padding:1rem 1.2rem;display:flex;flex-direction:column;gap:.7rem"></div>
        <div style="padding:.8rem 1.2rem;border-top:1px solid var(--rim);display:flex;gap:.5rem">
          <textarea id="chamResposta" rows="2" placeholder="Digite sua resposta…" style="flex:1;background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-size:.82rem;resize:none;font-family:'Inter',sans-serif;outline:none"></textarea>
          <button class="btn btn-primary" style="align-self:flex-end" onclick="chamResponder()">Enviar</button>
        </div>
      </div>
    </div>

    <!-- ── ABA FINANCEIRO ─────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-financeiro">
      <div class="page-header">
        <div>
          <div class="page-title">Financeiro</div>
          <div class="page-sub">Cobranças, custos e serviços por condomínio</div>
        </div>
      </div>

      <!-- KPI Cards -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.9rem;margin-bottom:1.2rem">
        <div class="kpi-card green">
          <div class="kpi-label">Recebido (mês)</div>
          <div class="kpi-val green sm" id="finKpiRecebido">—</div>
        </div>
        <div class="kpi-card blue">
          <div class="kpi-label">A receber</div>
          <div class="kpi-val blue sm" id="finKpiAreceber">—</div>
        </div>
        <div class="kpi-card red">
          <div class="kpi-label">Em atraso</div>
          <div class="kpi-val red sm" id="finKpiAtrasado">—</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Custos (mês)</div>
          <div class="kpi-val amber sm" id="finKpiCustos">—</div>
        </div>
        <div class="kpi-card purple">
          <div class="kpi-label">OS abertas</div>
          <div class="kpi-val purple" id="finKpiServicos">—</div>
        </div>
      </div>

      <!-- Sub-abas -->
      <div style="display:flex;gap:.3rem;margin-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
        <button class="cfg-tab-btn active" id="finSubBtnCob"  onclick="switchFinSub('cobrancas')">💳 Cobranças</button>
        <button class="cfg-tab-btn"        id="finSubBtnCust" onclick="switchFinSub('custos')">📉 Custos</button>
        <button class="cfg-tab-btn"        id="finSubBtnServ" onclick="switchFinSub('servicos')">🔧 Serviços</button>
        <button class="cfg-tab-btn"        id="finSubBtnLucr" onclick="switchFinSub('lucratividade')">📊 Lucratividade</button>
      </div>

      <!-- Sub: Cobranças -->
      <div id="finSubCob">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <span style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.3rem">
            Competência:
            <button type="button" onclick="finNavMes(-1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Mês anterior">‹</button>
            <input type="month" id="finCompetencia" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCobrancas()">
            <button type="button" onclick="finNavMes(1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Próximo mês">›</button>
          </span>
          <button class="btn btn-outline" onclick="finAtualizarAtraso()" style="font-size:.75rem">⏰ Atualizar atrasos</button>
          <button class="btn btn-primary" onclick="finGerarMes()" id="btnFinGerar">＋ Gerar mês</button>
        </div>
        <div class="panel">
          <div id="finTabela"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Custos -->
      <div id="finSubCust" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finCustPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCustos()">
          </label>
          <select id="finCustCondFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCustos()">
            <option value="">Todos os condomínios</option>
          </select>
          <button class="btn btn-primary" onclick="abrirFinCusto(0)">＋ Novo custo</button>
        </div>
        <div class="panel">
          <div id="finTabelaCust"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Serviços -->
      <div id="finSubServ" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finServPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
          </label>
          <select id="finServCondFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
            <option value="">Todos os condomínios</option>
          </select>
          <select id="finServStatusFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
            <option value="">Todos os status</option>
            <option value="agendado">Agendado</option>
            <option value="em_andamento">Em andamento</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
          </select>
          <button class="btn btn-primary" onclick="abrirFinServico(0)">＋ Nova OS</button>
        </div>
        <div class="panel">
          <div id="finTabelaServ"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Lucratividade -->
      <div id="finSubLucr" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Tipo:
            <select id="finLucrTipo" onchange="finLucrTipoChange()" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem">
              <option value="mes">Mensal</option>
              <option value="ano">Anual</option>
            </select>
          </label>
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finLucrMes" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem">
            <input type="number" id="finLucrAno" style="display:none;background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem;width:5rem" min="2020" max="2099">
          </label>
          <button class="btn btn-primary" onclick="loadFinLucratividade()">Calcular</button>
        </div>
        <div class="panel">
          <div id="finTabelaLucr"><div class="empty" style="padding:2rem 0"><span class="spinner" style="display:none"></span><span style="color:var(--txt3);font-size:.85rem">Selecione o período e clique em Calcular</span></div></div>
        </div>
      </div>
    </div>

    <!-- ── ABA ORÇAMENTO ─────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-orcamento">
      <div class="page-header">
        <div>
          <div class="page-title">Orçamentos</div>
          <div class="page-sub">Catálogo, propostas comerciais, comissões e metas de vendas</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="orcNovoOrcamento()">+ Novo Orçamento</button>
        </div>
      </div>

      <!-- Sub-tabs -->
      <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1.2rem;flex-wrap:wrap;padding-bottom:.4rem">
        <button class="fin-sub active" id="orcSub-orcamentos" onclick="switchOrcSub('orcamentos')">📋 Orçamentos</button>
        <button class="fin-sub" id="orcSub-catalogo" onclick="switchOrcSub('catalogo')">📦 Catálogo</button>
        <button class="fin-sub" id="orcSub-comissoes" onclick="switchOrcSub('comissoes')">💰 Comissões</button>
        <button class="fin-sub" id="orcSub-metas" onclick="switchOrcSub('metas')">🎯 Metas</button>
        <button class="fin-sub" id="orcSub-dashboard" onclick="switchOrcSub('dashboard')">📊 Dashboard</button>
      </div>

      <!-- ── ORÇAMENTOS ── -->
      <div id="orcPane-orcamentos">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcFiltroStatus" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="rascunho">Rascunho</option>
            <option value="enviado">Enviado</option>
            <option value="aprovado">Aprovado</option>
            <option value="reprovado">Reprovado</option>
            <option value="cancelado">Cancelado</option>
            <option value="expirado">Expirado</option>
          </select>
          <select id="orcFiltroVendedor" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <input type="month" id="orcFiltroMes" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('orcamentos')" title="Exportar CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaOrcamentos"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── CATÁLOGO ── -->
      <div id="orcPane-catalogo" style="display:none">
        <!-- Sub-tabs catálogo -->
        <div style="display:flex;gap:.3rem;margin-bottom:1rem">
          <button class="fin-sub active" id="orcCatSub-produtos" onclick="switchOrcCatSub('produtos')" style="font-size:.74rem">Produtos</button>
          <button class="fin-sub" id="orcCatSub-servicos" onclick="switchOrcCatSub('servicos')" style="font-size:.74rem">Serviços</button>
          <button class="fin-sub" id="orcCatSub-kits" onclick="switchOrcCatSub('kits')" style="font-size:.74rem">Kits</button>
          <button class="fin-sub" id="orcCatSub-condicoes" onclick="switchOrcCatSub('condicoes')" style="font-size:.74rem">💳 Cond. Pagamento</button>
        </div>

        <div id="orcCatPane-produtos">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirProduto()">+ Produto</button>
          </div>
          <div class="panel">
            <div id="orcTabelaProdutos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-servicos" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirServico()">+ Serviço</button>
          </div>
          <div class="panel">
            <div id="orcTabelaServicos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-kits" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirKit()">+ Kit</button>
          </div>
          <div class="panel">
            <div id="orcTabelaKits"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-condicoes" style="display:none">
          <div class="panel" style="padding:1rem">
            <p style="font-size:.78rem;color:var(--txt2);margin-bottom:.8rem">Lista de condições de pagamento que aparece como opções no formulário de orçamento. Uma por linha.</p>
            <textarea id="orcCondicoesEdit" rows="10" placeholder="Uma condição por linha..." style="width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:7px;padding:.6rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.84rem;resize:vertical;outline:none;line-height:1.7"></textarea>
            <div style="display:flex;justify-content:flex-end;margin-top:.7rem">
              <button class="btn btn-primary" onclick="salvarCondicoesPag()">💾 Salvar condições</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ── COMISSÕES ── -->
      <div id="orcPane-comissoes" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcComFiltroVendedor" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <select id="orcComFiltroStatus" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="pendente">Pendente</option>
            <option value="aprovada">Aprovada</option>
            <option value="paga">Paga</option>
            <option value="cancelada">Cancelada</option>
          </select>
          <input type="month" id="orcComFiltroMes" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('comissoes')" title="Exportar CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaComissoes"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── METAS ── -->
      <div id="orcPane-metas" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;align-items:center">
          <input type="month" id="orcMetaFiltroMes" onchange="loadOrcMetas()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn btn-primary" onclick="orcAbrirMeta()">+ Nova Meta</button>
        </div>
        <div class="panel">
          <div id="orcTabelaMetas"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── DASHBOARD ── -->
      <div id="orcPane-dashboard" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:1rem;align-items:center">
          <input type="month" id="orcDashMes" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <button class="btn btn-primary" onclick="loadOrcDashboard()">Carregar</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.9rem;margin-bottom:1.2rem">
          <div class="kpi-card green"><div class="kpi-label">Receita Aprovada</div><div class="kpi-val green sm" id="orcKpiReceita">—</div></div>
          <div class="kpi-card blue"><div class="kpi-label">Orçamentos Enviados</div><div class="kpi-val blue sm" id="orcKpiEnviados">—</div></div>
          <div class="kpi-card amber"><div class="kpi-label">Aprovados</div><div class="kpi-val amber sm" id="orcKpiAprovados">—</div></div>
          <div class="kpi-card red"><div class="kpi-label">Reprovados / Exp.</div><div class="kpi-val red sm" id="orcKpiReprovados">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Margem Média</div><div class="kpi-val sm" id="orcKpiMargem" style="color:var(--cyan)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Taxa de Conversão</div><div class="kpi-val sm" id="orcKpiConversao" style="color:var(--green)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Comissões (pend.)</div><div class="kpi-val sm" id="orcKpiComissoes" style="color:var(--amber)">—</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.9rem">
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Por Vendedor</div>
            <div id="orcDashPorVendedor"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">Selecione o período e clique em Carregar</span></div></div>
          </div>
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Ranking de Kits</div>
            <div id="orcDashRankingKits"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">—</span></div></div>
          </div>
        </div>
      </div>
    </div><!-- /tab-orcamento -->

  </div><!-- /content -->
