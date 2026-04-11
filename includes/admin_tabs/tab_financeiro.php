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
