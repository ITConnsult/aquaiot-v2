    <!-- TAB: VISÃO GERAL -->
    <div class="tab-content active" id="tab-visaogeral">

      <!-- Cabeçalho -->
      <div class="page-header" id="vgHeader">
        <div>
          <div class="page-title">Painel Administrativo</div>
          <div class="page-sub">Gerencie clientes e defina quais sistemas cada um pode visualizar</div>
        </div>
        <div class="header-actions" id="vgHeaderActions">
          <button class="btn btn-outline" onclick="switchTab('sistemas')">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>
            Sistemas
          </button>
          <!-- Seletor de visualizações -->
          <div id="vgViewSelector" style="display:flex;align-items:center;gap:.35rem">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" style="color:var(--txt3);flex-shrink:0"><rect x="1" y="1" width="6" height="6" rx="1"/><rect x="9" y="1" width="6" height="6" rx="1"/><rect x="1" y="9" width="6" height="6" rx="1"/><rect x="9" y="9" width="6" height="6" rx="1"/></svg>
            <select id="vgViewSelect" onchange="vgSwitchView(this.value)" style="background:var(--card);border:1px solid var(--rim);color:var(--txt);border-radius:7px;padding:.28rem .55rem;font-size:.78rem;cursor:pointer;max-width:140px">
              <option value="_default">Padrão</option>
            </select>
            <button class="btn btn-outline" style="padding:.28rem .5rem;font-size:.75rem" onclick="vgSaveCurrentAsNew()" title="Salvar visualização atual com novo nome">
              <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            </button>
            <button class="btn btn-outline" id="btnVgDeleteView" style="padding:.28rem .5rem;font-size:.75rem;display:none" onclick="vgDeleteCurrentView()" title="Excluir esta visualização">
              <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 13 6"/><path d="M6 6V4a1 1 0 011-1h2a1 1 0 011 1v2m2 0l-.5 9a1 1 0 01-1 1H5.5a1 1 0 01-1-1L4 6"/></svg>
            </button>
          </div>
          <button class="btn btn-outline" id="btnVgPersonalizar" onclick="vgEditStart()">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11.5 2.5a2.121 2.121 0 013 3L5 15l-4 1 1-4 9.5-9.5z"/></svg>
            Personalizar
          </button>
          <button class="btn btn-primary" onclick="openNovoCliente()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo cliente
          </button>
        </div>
        <!-- Barra de edição (oculta por padrão) -->
        <div id="vgEditBar" style="display:none;width:100%;margin-top:.75rem;padding:.6rem 1rem;background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.25);border-radius:10px;align-items:center;gap:.75rem;flex-wrap:wrap">
          <span style="font-size:.8rem;font-weight:600;color:var(--cyan)">
            <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:.3rem"><path d="M2 5h12M2 8h12M2 11h12"/></svg>
            Modo edição — arraste e redimensione os cards
          </span>
          <div style="flex:1"></div>
          <button class="btn btn-outline" style="padding:.3rem .7rem;font-size:.75rem" onclick="vgToggleCardPanel()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="1" width="6" height="6" rx="1"/><rect x="9" y="1" width="6" height="6" rx="1"/><rect x="1" y="9" width="6" height="6" rx="1"/><rect x="9" y="9" width="6" height="6" rx="1"/></svg>
            Cards
          </button>
          <button class="btn btn-outline" style="padding:.3rem .7rem;font-size:.75rem" onclick="vgEditReset()">↺ Resetar padrão</button>
          <button class="btn btn-outline" style="padding:.3rem .7rem;font-size:.75rem" onclick="vgEditCancel()">Cancelar</button>
          <button class="btn btn-outline" style="padding:.3rem .7rem;font-size:.75rem" onclick="vgSaveCurrentAsNew()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v12M2 8h12"/></svg>
            Salvar como...
          </button>
          <button class="btn btn-primary" style="padding:.3rem .85rem;font-size:.75rem" onclick="vgEditSave()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M13 2H4L2 4v10h12V4l-1-2zM5 2v4h6V2M5 14v-5h6v5"/></svg>
            <span id="vgSaveBtnLabel">Salvar</span>
          </button>
        </div>
      </div>

      <!-- Painel de seleção de cards (oculto por padrão) -->
      <div id="vgCardPanel" style="display:none;margin-bottom:.75rem;padding:.75rem 1rem;background:var(--card);border:1px solid var(--rim);border-radius:10px">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt3);margin-bottom:.6rem">Visibilidade dos cards</div>
        <div id="vgCardToggles" style="display:flex;flex-wrap:wrap;gap:.5rem"></div>
      </div>

      <!-- Pool de cards ocultos (fora do grid) -->
      <div id="vgCardPool" style="display:none"></div>

      <!-- GRID GRIDSTACK — cards pré-renderizados com posições padrão -->
      <div class="grid-stack" id="vgGrid">

        <!-- KPI: Clientes -->
        <div class="grid-stack-item" gs-id="kpi-clientes" gs-x="0" gs-y="0" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-clientes" style="height:100%">
              <div class="kpi-card blue" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Clientes</div>
                <div class="kpi-val blue" id="statClientes">—</div>
                <div class="kpi-delta">Total cadastrado (sem admin)</div>
                <div class="kpi-sub" id="vgKpiCliSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: Clientes Ativos -->
        <div class="grid-stack-item" gs-id="kpi-ativos" gs-x="3" gs-y="0" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-ativos" style="height:100%">
              <div class="kpi-card green" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Clientes Ativos</div>
                <div class="kpi-val green" id="statAtivos">—</div>
                <div class="kpi-delta" id="statAtivosPercent">—% de ativação</div>
                <div class="kpi-sub" id="vgKpiAtvSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: Sistemas Monitron -->
        <div class="grid-stack-item" gs-id="kpi-sistemas" gs-x="6" gs-y="0" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-sistemas" style="height:100%">
              <div class="kpi-card amber" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Sistemas Monitron</div>
                <div class="kpi-val amber" id="statSistemas">—</div>
                <div class="kpi-delta">Dispositivos na API</div>
                <div class="kpi-sub" id="vgKpiSisSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: Administradores -->
        <div class="grid-stack-item" gs-id="kpi-admins" gs-x="9" gs-y="0" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-admins" style="height:100%">
              <div class="kpi-card purple" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Administradores</div>
                <div class="kpi-val purple" id="statAdmins">—</div>
                <div class="kpi-delta">Com acesso total ao painel</div>
                <div class="kpi-sub" id="vgKpiAdmSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: Contratos Ativos -->
        <div class="grid-stack-item" gs-id="kpi-cond-ativos" gs-x="0" gs-y="3" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-cond-ativos" style="height:100%">
              <div class="kpi-card green" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Contratos Ativos</div>
                <div class="kpi-val green" id="statCondAtivos">—</div>
                <div class="kpi-delta" id="statCondAtivosDelta">Comodatos vigentes</div>
                <div class="kpi-sub" id="vgKpiCondAtivosSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: A Vencer 30d -->
        <div class="grid-stack-item" gs-id="kpi-cond-avencer" gs-x="4" gs-y="3" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-cond-avencer" style="height:100%">
              <div class="kpi-card amber" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">A Vencer em 30 dias</div>
                <div class="kpi-val amber" id="statCondAVencer">—</div>
                <div class="kpi-delta">Comodato · janela 30 dias</div>
                <div class="kpi-sub" id="vgKpiCondAvencerSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI: Contratos Vencidos -->
        <div class="grid-stack-item" gs-id="kpi-cond-vencidos" gs-x="8" gs-y="3" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-cond-vencidos" style="height:100%">
              <div class="kpi-card red" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Contratos Vencidos</div>
                <div class="kpi-val red" id="statCondVencidos">—</div>
                <div class="kpi-delta">Comodatos expirados</div>
                <div class="kpi-sub" id="vgKpiCondVencSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Status dos Condomínios -->
        <div class="grid-stack-item" gs-id="cond-status" gs-x="0" gs-y="6" gs-w="12" gs-h="8">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="cond-status" style="height:100%">
              <div class="panel" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">Status dos Condomínios</span>
                  <span class="panel-badge" id="condOvBadge">—</span>
                  <span id="vgCondOvHdrMeta" style="font-size:.62rem;color:var(--txt3);max-width:42%;text-align:right;line-height:1.25">—</span>
                  <div style="flex:1"></div>
                  <span id="condOvRefreshInfo" style="font-size:.68rem;color:var(--txt3)">—</span>
                  <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem;margin-left:.5rem" onclick="loadCondOv(true)">↺ Agora</button>
                </div>
                <div id="condOvGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.75rem;padding:.75rem;flex:1;overflow-y:auto"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Atividade Recente -->
        <div class="grid-stack-item" gs-id="atividade" gs-x="0" gs-y="14" gs-w="7" gs-h="8">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="atividade" style="height:100%">
              <div class="panel" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">Atividade Recente</span>
                  <span class="panel-badge" style="background:rgba(0,217,126,.1);color:var(--green);border-color:rgba(0,217,126,.2)">ao vivo</span>
                </div>
                <div id="atividadeVGContent" style="flex:1;overflow-y:auto"><div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Alertas de Contratos -->
        <div class="grid-stack-item" gs-id="contratos-alertas" gs-x="7" gs-y="14" gs-w="5" gs-h="8">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="contratos-alertas" style="height:100%">
              <div class="panel" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">⚠️ Alertas de Contratos</span>
                  <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="switchTab('contratos')">Ver todos</button>
                </div>
                <div id="contratosAlertasVG" style="flex:1;overflow-y:auto"><div class="empty" style="padding:1.2rem 0"><span class="spinner"></span></div></div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── LINHA FINANCEIRA ─────────────────────────────────── -->

        <!-- Receita do Mês -->
        <div class="grid-stack-item" gs-id="fin-receita" gs-x="0" gs-y="22" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="fin-receita" style="height:100%">
              <div class="kpi-card green" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Receita do Mês</div>
                <div class="kpi-val green" id="finVgReceita" style="font-size:1.05rem">—</div>
                <div class="kpi-delta">Cobranças pagas (competência)</div>
                <div class="kpi-sub" id="finVgReceitaSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- A Receber -->
        <div class="grid-stack-item" gs-id="fin-areceber" gs-x="3" gs-y="22" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="fin-areceber" style="height:100%">
              <div class="kpi-card amber" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">A Receber</div>
                <div class="kpi-val amber" id="finVgAreceber" style="font-size:1.05rem">—</div>
                <div class="kpi-delta">Pendente + vencido</div>
                <div class="kpi-sub" id="finVgAreceberSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Em Atraso -->
        <div class="grid-stack-item" gs-id="fin-atrasado" gs-x="6" gs-y="22" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="fin-atrasado" style="height:100%">
              <div class="kpi-card red" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Em Atraso</div>
                <div class="kpi-val red" id="finVgAtrasado" style="font-size:1.05rem">—</div>
                <div class="kpi-delta" id="finVgAtrasadoQt">Cobranças vencidas</div>
                <div class="kpi-sub" id="finVgAtrasadoSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Custos do Mês -->
        <div class="grid-stack-item" gs-id="fin-custos" gs-x="9" gs-y="22" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="fin-custos" style="height:100%">
              <div class="kpi-card purple" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Custos do Mês</div>
                <div class="kpi-val purple" id="finVgCustos" style="font-size:1.05rem">—</div>
                <div class="kpi-delta">Despesas registradas</div>
                <div class="kpi-sub" id="finVgCustosSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── LINHA OPERACIONAL ─────────────────────────────────── -->

        <!-- Chamados Abertos -->
        <div class="grid-stack-item" gs-id="kpi-chamados" gs-x="0" gs-y="25" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-chamados" style="height:100%">
              <div class="kpi-card amber" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Chamados Abertos</div>
                <div class="kpi-val amber" id="chamVgAbertos">—</div>
                <div class="kpi-delta">Aberto + em andamento</div>
                <div class="kpi-sub" id="chamVgSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Chamados Urgentes -->
        <div class="grid-stack-item" gs-id="kpi-chamados-urg" gs-x="3" gs-y="25" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-chamados-urg" style="height:100%">
              <div class="kpi-card red" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Chamados Urgentes</div>
                <div class="kpi-val red" id="chamVgUrgentes">—</div>
                <div class="kpi-delta">Prioridade crítica (abertos)</div>
                <div class="kpi-sub" id="chamVgUrgSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Orçamentos Aprovados -->
        <div class="grid-stack-item" gs-id="kpi-orc" gs-x="6" gs-y="25" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-orc" style="height:100%">
              <div class="kpi-card blue" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Orçamentos Aprovados</div>
                <div class="kpi-val blue" id="orcVgAprovados">—</div>
                <div class="kpi-delta" id="orcVgReceita">Receita: —</div>
                <div class="kpi-sub" id="orcVgSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- O.S. Abertas -->
        <div class="grid-stack-item" gs-id="kpi-fin-servicos" gs-x="9" gs-y="25" gs-w="3" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-fin-servicos" style="height:100%">
              <div class="kpi-card amber" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">O.S. Abertas</div>
                <div class="kpi-val amber" id="finVgServicos">—</div>
                <div class="kpi-delta">Ordens de serviço (mês)</div>
                <div class="kpi-sub" id="finVgServicosSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── LINHA STATUS GERAL ─────────────────────────────────── -->

        <!-- Clientes Inativos -->
        <div class="grid-stack-item" gs-id="kpi-inativos" gs-x="0" gs-y="28" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-inativos" style="height:100%">
              <div class="kpi-card red" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Clientes Inativos</div>
                <div class="kpi-val red" id="statInativos">—</div>
                <div class="kpi-delta">Conta suspensa / desativada</div>
                <div class="kpi-sub" id="vgKpiInatSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Alertas Pendentes -->
        <div class="grid-stack-item" gs-id="kpi-alertas" gs-x="4" gs-y="28" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-alertas" style="height:100%">
              <div class="kpi-card red" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Alertas Pendentes</div>
                <div class="kpi-val red" id="statAlertasPendentes">—</div>
                <div class="kpi-delta">Soma alertas nos condomínios</div>
                <div class="kpi-sub" id="vgKpiAlertasSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Sistemas Online -->
        <div class="grid-stack-item" gs-id="kpi-sistemas-status" gs-x="8" gs-y="28" gs-w="4" gs-h="3">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="kpi-sistemas-status" style="height:100%">
              <div class="kpi-card green" style="height:100%;box-sizing:border-box">
                <div class="kpi-label">Sistemas Online</div>
                <div class="kpi-val green" id="statSistemasOnline">—</div>
                <div class="kpi-delta" id="statSistemasOffline">— offline · —% up</div>
                <div class="kpi-sub" id="vgKpiSisStatusSub">—</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── CALENDÁRIO DE VENCIMENTOS ─────────────────────────── -->

        <!-- Calendário de Vencimentos -->
        <div class="grid-stack-item" gs-id="calendario-vencimentos" gs-x="0" gs-y="31" gs-w="12" gs-h="10">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="calendario-vencimentos" style="height:100%">
              <div class="panel" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">📅 Calendário de Vencimentos</span>
                  <span class="panel-badge" style="background:rgba(0,207,255,.08);color:var(--cyan);border-color:rgba(0,207,255,.2)">90 dias</span>
                  <div style="flex:1"></div>
                  <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="loadVgCalendario()">↺ Agora</button>
                </div>
                <div id="calendarioVGContent" style="flex:1;overflow-y:auto;padding:.5rem .75rem">
                  <div class="empty" style="padding:1rem 0"><span class="spinner"></span></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Monitoramento de Rede (MikroTik) — mesmo dado da aba Rede -->
        <div class="grid-stack-item" gs-id="rede-dispositivos" gs-x="0" gs-y="41" gs-w="12" gs-h="8">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="rede-dispositivos" style="height:100%">
              <div class="panel" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">🌐 Monitoramento de Rede</span>
                  <span class="panel-badge" style="background:rgba(0,207,255,.08);color:var(--cyan);border-color:rgba(0,207,255,.2)">MikroTik</span>
                  <div style="flex:1"></div>
                  <button type="button" class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="switchTab('rede')">Aba Rede</button>
                  <button type="button" class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="loadRede()">↺ Atualizar</button>
                </div>
                <div id="redeVgGrid" style="flex:1;min-height:0;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.65rem;padding:.5rem .6rem">
                  <div class="empty" style="grid-column:1/-1;padding:1rem 0"><span class="spinner"></span></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- API Monitron — disponibilidade e quedas -->
        <div class="grid-stack-item" gs-id="monitron-api" gs-x="0" gs-y="49" gs-w="12" gs-h="7">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="monitron-api" style="height:100%">
              <div class="panel" id="monitronApiCardRoot" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">📡 API Monitron</span>
                  <span class="panel-badge" id="monApiBadge" style="background:rgba(148,163,184,.12);color:var(--txt2);border-color:var(--rim)">—</span>
                  <div style="flex:1"></div>
                  <span id="monApiMeta" style="font-size:.62rem;color:var(--txt3);max-width:38%;text-align:right;line-height:1.25">—</span>
                  <button type="button" class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="loadMonitronApiCard()">↺ Testar</button>
                </div>
                <div style="padding:.55rem .75rem .4rem;border-bottom:1px solid var(--rim);display:flex;flex-wrap:wrap;gap:.65rem;align-items:baseline">
                  <div style="font-size:.85rem;font-weight:700;color:var(--txt)" id="monApiStatusLine">—</div>
                  <div style="font-size:.72rem;color:var(--txt2)" id="monApiLatencyLine"></div>
                </div>
                <div style="padding:.45rem .75rem 0;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3)">Quedas recentes</div>
                <div id="monApiOutagesList" style="flex:1;min-height:0;overflow-y:auto;padding:.4rem .75rem .65rem;font-size:.72rem;color:var(--txt2)">
                  <div class="empty" style="padding:.8rem 0"><span class="spinner"></span></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- MQTT / MCX — atraso de leituras + heartbeat do coletor -->
        <div class="grid-stack-item" gs-id="mqtt-ingest" gs-x="0" gs-y="56" gs-w="12" gs-h="5">
          <div class="grid-stack-item-content">
            <div class="vg-card-wrap" data-card-id="mqtt-ingest" style="height:100%">
              <div class="panel" id="mqttIngestCardRoot" style="height:100%;box-sizing:border-box;display:flex;flex-direction:column">
                <div class="panel-hdr">
                  <span class="panel-title">📶 MQTT / MCX</span>
                  <span class="panel-badge" id="mqttIngestBadge" style="background:rgba(148,163,184,.12);color:var(--txt2);border-color:var(--rim)">—</span>
                  <div style="flex:1"></div>
                  <span id="mqttIngestMeta" style="font-size:.62rem;color:var(--txt3);max-width:42%;text-align:right;line-height:1.25">—</span>
                  <button type="button" class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="loadMqttIngestCard()">↺ Atualizar</button>
                </div>
                <div style="padding:.55rem .75rem .35rem;border-bottom:1px solid var(--rim);font-size:.78rem;color:var(--txt2);line-height:1.35" id="mqttIngestSummary">—</div>
                <div style="padding:.45rem .75rem .6rem;font-size:.72rem;color:var(--txt3);display:flex;flex-wrap:wrap;gap:.65rem 1rem">
                  <span>Última leitura (BD): <strong id="mqttIngestLast" style="color:var(--txt);font-family:'JetBrains Mono',monospace">—</strong></span>
                  <span>Idade dados: <strong id="mqttIngestAge" style="color:var(--txt)">—</strong></span>
                  <span>Heartbeat coletor: <strong id="mqttIngestHb" style="color:var(--txt)">—</strong></span>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /vgGrid -->

    </div><!-- /tab-visaogeral -->
