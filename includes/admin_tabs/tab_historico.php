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
                <option value="sup_aviso">Sup abaixo do mínimo</option>
                <option value="sup_ultrapassagem">Sup acima de 100%</option>
                <option value="inf_critico">Inf Crítico</option>
                <option value="inf_aviso">Inf abaixo do mínimo</option>
                <option value="inf_ultrapassagem">Inf acima de 100%</option>
                <option value="sup_transbordo">Sup Transbordo</option>
                <option value="inf_transbordo">Inf Transbordo</option>
                <option value="vazamento_noturno">Vazamento Noturno</option>
                <option value="consumo_anomalo_diario">Consumo Anômalo</option>
                <option value="dados_sem_retorno">Sem Retorno</option>
                <option value="dados_congelados">Dados Congelados</option>
                <option value="wan_offline">WAN Offline</option>
                <option value="bomba0_falha,bomba1_falha,bomba2_falha,bomba3_falha,bomba4_falha,bomba5_falha">Bomba Falha</option>
                <option value="bomba0_surto,bomba1_surto,bomba2_surto,bomba3_surto,bomba4_surto,bomba5_surto">Bomba Surto</option>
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
