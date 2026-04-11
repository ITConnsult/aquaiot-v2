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
