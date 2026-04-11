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

