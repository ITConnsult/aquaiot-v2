    <div class="tab-content" id="tab-financeiro">
      <div class="page-header">
        <div>
          <div class="page-title">Financeiro</div>
          <div class="page-sub">Receitas, custos, caixa e resultado da AquaIoT e dos condomínios</div>
        </div>
      </div>

      <!-- KPIs do mês corrente, pelo dinheiro que entrou/saiu -->
      <div class="fin-kpis">
        <div class="kpi-card green">
          <div class="kpi-label">Recebido no mês</div>
          <div class="kpi-val green sm" id="finKpiRecebido">—</div>
          <div class="kpi-sub" id="finKpiRecebidoSub"></div>
        </div>
        <div class="kpi-card blue">
          <div class="kpi-label">A receber</div>
          <div class="kpi-val blue sm" id="finKpiAreceber">—</div>
          <div class="kpi-sub" id="finKpiAreceberSub"></div>
        </div>
        <div class="kpi-card red">
          <div class="kpi-label">Em atraso</div>
          <div class="kpi-val red sm" id="finKpiAtrasado">—</div>
          <div class="kpi-sub" id="finKpiAtrasadoSub"></div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Custos do mês</div>
          <div class="kpi-val amber sm" id="finKpiCustos">—</div>
          <div class="kpi-sub" id="finKpiCustosSub"></div>
        </div>
        <div class="kpi-card cyan">
          <div class="kpi-label">Saldo do mês</div>
          <div class="kpi-val sm" id="finKpiSaldo">—</div>
          <div class="kpi-sub">Recebido − custos pagos</div>
        </div>
        <div class="kpi-card purple">
          <div class="kpi-label">OS abertas</div>
          <div class="kpi-val purple sm" id="finKpiServicos">—</div>
          <div class="kpi-sub">Agendadas ou em andamento</div>
        </div>
      </div>

      <!-- Sub-abas: entradas · saídas · análise -->
      <div class="fin-tabs">
        <button class="cfg-tab-btn active" id="finSubBtnCob"    onclick="switchFinSub('cobrancas')">💳 Cobranças</button>
        <button class="cfg-tab-btn"        id="finSubBtnRec"    onclick="switchFinSub('receitas')">💰 Outras receitas</button>
        <span class="fin-tabs-sep"></span>
        <button class="cfg-tab-btn"        id="finSubBtnCust"   onclick="switchFinSub('custos')">📉 Custos</button>
        <button class="cfg-tab-btn"        id="finSubBtnRecor"  onclick="switchFinSub('recorrentes')">🔁 Recorrentes</button>
        <button class="cfg-tab-btn"        id="finSubBtnServ"   onclick="switchFinSub('servicos')">🔧 Ordens de serviço</button>
        <span class="fin-tabs-sep"></span>
        <button class="cfg-tab-btn"        id="finSubBtnCaixa"  onclick="switchFinSub('caixa')">🏦 Caixa</button>
        <button class="cfg-tab-btn"        id="finSubBtnResumo" onclick="switchFinSub('resumo')">📋 Resumo do mês</button>
        <button class="cfg-tab-btn"        id="finSubBtnLucr"   onclick="switchFinSub('lucratividade')">📊 Lucratividade</button>
      </div>

      <!-- Sub: Cobranças -->
      <div id="finSubCob">
        <div class="fin-toolbar">
          <span class="fin-field">Mês de uso
            <span class="fin-month">
              <button type="button" onclick="finNavMes(-1)" title="Mês anterior">‹</button>
              <input type="month" id="finCompetencia" onchange="loadFinCobrancas()">
              <button type="button" onclick="finNavMes(1)" title="Próximo mês">›</button>
            </span>
          </span>
          <span class="fin-spacer"></span>
          <button class="btn btn-outline" onclick="finAtualizarAtraso()">⏰ Atualizar atrasos</button>
          <button class="btn btn-primary" onclick="finGerarMes()" id="btnFinGerar">＋ Gerar mês</button>
        </div>
        <p class="fin-hint" id="finCobRegra"></p>
        <div class="fin-card"><div id="finTabela"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Outras receitas -->
      <div id="finSubRec" style="display:none">
        <div class="fin-toolbar">
          <span class="fin-field">Mês
            <span class="fin-month">
              <button type="button" onclick="finNavInput('feRecPeriodo',-1,feLoadReceitas)" title="Mês anterior">‹</button>
              <input type="month" id="feRecPeriodo" onchange="feLoadReceitas()">
              <button type="button" onclick="finNavInput('feRecPeriodo',1,feLoadReceitas)" title="Próximo mês">›</button>
            </span>
          </span>
          <span class="fin-spacer"></span>
          <button class="btn btn-primary" onclick="feAbrirReceita(null)">＋ Nova receita</button>
        </div>
        <p class="fin-hint">Receitas fora das mensalidades de condomínio: síndico, hospedagem, suporte, kits, vendas e instalações.</p>
        <div class="fin-card"><div id="feTabelaRec"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Custos -->
      <div id="finSubCust" style="display:none">
        <div class="fin-toolbar">
          <span class="fin-field">Mês
            <span class="fin-month">
              <button type="button" onclick="finNavInput('finCustPeriodo',-1,loadFinCustos)" title="Mês anterior">‹</button>
              <input type="month" id="finCustPeriodo" onchange="loadFinCustos()">
              <button type="button" onclick="finNavInput('finCustPeriodo',1,loadFinCustos)" title="Próximo mês">›</button>
            </span>
          </span>
          <select id="finCustCondFiltro" onchange="loadFinCustos()">
            <option value="">Todos (empresa e condomínios)</option>
            <option value="empresa">Só custos da empresa</option>
          </select>
          <span class="fin-spacer"></span>
          <button class="btn btn-primary" onclick="abrirFinCusto(0)">＋ Novo custo</button>
        </div>
        <p class="fin-hint">Custos pela data de vencimento. Os recorrentes (servidor, e-mail, Tron…) entram sozinhos todo dia 1º como "a pagar".</p>
        <div class="fin-card"><div id="finTabelaCust"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Recorrentes -->
      <div id="finSubRecor" style="display:none">
        <div class="fin-toolbar">
          <button class="btn btn-primary" onclick="feAbrirRecorrente(null)">＋ Novo recorrente</button>
          <span class="fin-spacer"></span>
          <span class="fin-field">Gerar lançamentos de <input type="month" id="feRecorComp"></span>
          <button class="btn btn-outline" onclick="feGerarRecorrentes()">⚙ Gerar mês</button>
        </div>
        <p class="fin-hint">Custos e receitas que se repetem todo mês. O sistema gera os lançamentos sozinho no dia 1º; "Gerar mês" serve para adiantar e nunca duplica. <b>*</b> = se o dia cair no fim de semana, antecipa para sexta.</p>
        <div class="fin-card"><div id="feTabelaRecor"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Ordens de serviço -->
      <div id="finSubServ" style="display:none">
        <div class="fin-toolbar">
          <span class="fin-field">Mês
            <span class="fin-month">
              <button type="button" onclick="finNavInput('finServPeriodo',-1,loadFinServicos)" title="Mês anterior">‹</button>
              <input type="month" id="finServPeriodo" onchange="loadFinServicos()">
              <button type="button" onclick="finNavInput('finServPeriodo',1,loadFinServicos)" title="Próximo mês">›</button>
            </span>
          </span>
          <select id="finServCondFiltro" onchange="loadFinServicos()">
            <option value="">Todos os condomínios</option>
          </select>
          <select id="finServStatusFiltro" onchange="loadFinServicos()">
            <option value="">Todos os status</option>
            <option value="agendado">Agendado</option>
            <option value="em_andamento">Em andamento</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
          </select>
          <span class="fin-spacer"></span>
          <button class="btn btn-primary" onclick="abrirFinServico(0)">＋ Nova OS</button>
        </div>
        <p class="fin-hint">Serviços avulsos cobrados dos condomínios (manutenção, instalação, vistoria). O valor pago entra no caixa.</p>
        <div class="fin-card"><div id="finTabelaServ"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Caixa -->
      <div id="finSubCaixa" style="display:none">
        <div class="fin-toolbar">
          <span class="fin-field">Mês
            <span class="fin-month">
              <button type="button" onclick="finNavInput('feCaixaPeriodo',-1,feLoadCaixa)" title="Mês anterior">‹</button>
              <input type="month" id="feCaixaPeriodo" onchange="feLoadCaixa()">
              <button type="button" onclick="finNavInput('feCaixaPeriodo',1,feLoadCaixa)" title="Próximo mês">›</button>
            </span>
          </span>
          <span class="fin-spacer"></span>
          <button class="btn btn-primary" onclick="feAbrirCaixa(null)">＋ Lançamento de caixa</button>
        </div>
        <p class="fin-hint">Tudo o que entrou e saiu da conta, pela data do pagamento. Aportes, empréstimos de sócio, distribuição de lucro e o saldo inicial são lançados aqui.</p>
        <div id="feCaixaKpis" class="fin-kpis"></div>
        <div class="fin-card"><div id="feTabelaCaixa"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Resumo do mês -->
      <div id="finSubResumo" style="display:none">
        <div class="fin-toolbar">
          <span class="fin-field">Mês
            <span class="fin-month">
              <button type="button" onclick="finNavInput('feResumoPeriodo',-1,feLoadResumo)" title="Mês anterior">‹</button>
              <input type="month" id="feResumoPeriodo" onchange="feLoadResumo()">
              <button type="button" onclick="finNavInput('feResumoPeriodo',1,feLoadResumo)" title="Próximo mês">›</button>
            </span>
          </span>
          <span class="fin-spacer"></span>
          <span class="fin-field">Alíquota do Simples (%) <input type="number" id="feAliquota" step="0.01" min="0" max="40"></span>
          <button class="btn btn-outline" onclick="feSalvarAliquota()">Salvar alíquota</button>
        </div>
        <div id="feResumo"><div class="fin-empty"><span class="spinner"></span></div></div>
      </div>

      <!-- Sub: Lucratividade -->
      <div id="finSubLucr" style="display:none">
        <div class="fin-toolbar">
          <select id="finLucrTipo" onchange="finLucrTipoChange();loadFinLucratividade()">
            <option value="mes">Mensal</option>
            <option value="ano">Anual</option>
          </select>
          <span class="fin-month" id="finLucrMesBox">
            <button type="button" onclick="finNavInput('finLucrMes',-1,loadFinLucratividade)" title="Mês anterior">‹</button>
            <input type="month" id="finLucrMes" onchange="loadFinLucratividade()">
            <button type="button" onclick="finNavInput('finLucrMes',1,loadFinLucratividade)" title="Próximo mês">›</button>
          </span>
          <input type="number" id="finLucrAno" style="display:none" min="2020" max="2099" onchange="loadFinLucratividade()">
        </div>
        <p class="fin-hint">Receita do mês de uso (paga ou não) contra os custos do mesmo mês. Custos da empresa marcados com "ratear" são divididos entre os condomínios.</p>
        <div class="fin-card"><div id="finTabelaLucr"><div class="fin-empty"><span class="spinner"></span></div></div></div>
      </div>
    </div>

    <!-- ── ABA ORÇAMENTO ─────────────────────────────────────────────────── -->
