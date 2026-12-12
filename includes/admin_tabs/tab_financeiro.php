    <div class="tab-content" id="tab-financeiro">
      <div class="page-header">
        <div>
          <div class="page-title">Financeiro</div>
          <div class="page-sub">Receitas, custos, caixa e resultado da AquaIoT e dos condomínios</div>
        </div>
      </div>

      <!-- KPI Cards (mês corrente, pelo dinheiro que entrou/saiu) -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.9rem;margin-bottom:1.2rem">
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

      <!-- Sub-abas -->
      <div style="display:flex;gap:.3rem;margin-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
        <button class="cfg-tab-btn active" id="finSubBtnCob"  onclick="switchFinSub('cobrancas')">💳 Cobranças</button>
        <button class="cfg-tab-btn"        id="finSubBtnCust" onclick="switchFinSub('custos')">📉 Custos</button>
        <button class="cfg-tab-btn"        id="finSubBtnServ" onclick="switchFinSub('servicos')">🔧 Serviços</button>
        <button class="cfg-tab-btn"        id="finSubBtnLucr" onclick="switchFinSub('lucratividade')">📊 Lucratividade</button>
        <button class="cfg-tab-btn"        id="finSubBtnRec"  onclick="switchFinSub('receitas')">💰 Outras receitas</button>
        <button class="cfg-tab-btn"        id="finSubBtnRecor" onclick="switchFinSub('recorrentes')">🔁 Recorrentes</button>
        <button class="cfg-tab-btn"        id="finSubBtnCaixa" onclick="switchFinSub('caixa')">🏦 Caixa</button>
        <button class="cfg-tab-btn"        id="finSubBtnResumo" onclick="switchFinSub('resumo')">📋 Resumo do mês</button>
      </div>

      <!-- Sub: Cobranças -->
      <div id="finSubCob">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <span style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.3rem">
            Mês de uso:
            <button type="button" onclick="finNavMes(-1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Mês anterior">‹</button>
            <input type="month" id="finCompetencia" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCobrancas()">
            <button type="button" onclick="finNavMes(1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Próximo mês">›</button>
          </span>
          <button class="btn btn-outline" onclick="finAtualizarAtraso()" style="font-size:.75rem">⏰ Atualizar atrasos</button>
          <button class="btn btn-primary" onclick="finGerarMes()" id="btnFinGerar">＋ Gerar mês</button>
          <span id="finCobRegra" style="font-size:.72rem;color:var(--txt3)"></span>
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
            <option value="">Todos (empresa e condomínios)</option>
            <option value="empresa">Só custos da empresa</option>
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

      <!-- Sub: Outras receitas -->
      <div id="finSubRec" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Mês:
            <input type="month" id="feRecPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="feLoadReceitas()">
          </label>
          <button class="btn btn-primary" onclick="feAbrirReceita(null)">＋ Nova receita</button>
        </div>
        <div style="font-size:.75rem;color:var(--txt3);margin-bottom:.6rem">Receitas fora das mensalidades de condomínio: síndico, hospedagem de sites, kits por cliente, vendas e instalações.</div>
        <div class="panel"><div id="feTabelaRec"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Recorrentes -->
      <div id="finSubRecor" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <button class="btn btn-primary" onclick="feAbrirRecorrente(null)">＋ Novo recorrente</button>
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem;margin-left:auto">
            Gerar lançamentos de:
            <input type="month" id="feRecorComp" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem">
          </label>
          <button class="btn btn-outline" onclick="feGerarRecorrentes()">⚙ Gerar mês</button>
        </div>
        <div style="font-size:.75rem;color:var(--txt3);margin-bottom:.6rem">Custos e receitas que se repetem todo mês (pró-labore, contabilidade, servidor, síndico, hospedagem…). "Gerar mês" cria os lançamentos do mês como pendentes; pode clicar de novo sem duplicar.</div>
        <div class="panel"><div id="feTabelaRecor"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Caixa -->
      <div id="finSubCaixa" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Mês:
            <input type="month" id="feCaixaPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="feLoadCaixa()">
          </label>
          <button class="btn btn-primary" onclick="feAbrirCaixa(null)">＋ Lançamento de caixa</button>
        </div>
        <div style="font-size:.75rem;color:var(--txt3);margin-bottom:.6rem">Entradas e saídas pela data do pagamento: mensalidades e OS pagas, receitas recebidas, custos pagos e lançamentos de caixa (saldo inicial, aporte ou empréstimo de sócio, distribuição de lucro).</div>
        <div id="feCaixaKpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.7rem;margin-bottom:.8rem"></div>
        <div class="panel"><div id="feTabelaCaixa"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Sub: Resumo do mês -->
      <div id="finSubResumo" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Mês:
            <input type="month" id="feResumoPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="feLoadResumo()">
          </label>
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem;margin-left:auto">
            Alíquota do Simples (%):
            <input type="number" id="feAliquota" step="0.01" min="0" max="40" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem;width:5.5rem">
          </label>
          <button class="btn btn-outline" onclick="feSalvarAliquota()">Salvar alíquota</button>
        </div>
        <div id="feResumo"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
      </div>
    </div>

    <!-- ── ABA ORÇAMENTO ─────────────────────────────────────────────────── -->
