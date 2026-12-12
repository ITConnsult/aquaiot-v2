<!-- Fecha .main; toasts e modais (irmãos de .main) -->
</div><!-- /main -->

<div class="toast" id="toastContainer"></div>

<!-- MODAL EDITAR CONFIGURAÇÃO -->
<div class="modal-bg" id="modalConfig">
  <div class="modal" style="max-width:780px">
    <h3>⚙️ Editar Configuração — <span id="cfgSisNome" style="color:var(--cyan)">...</span></h3>
    <!-- Tabs -->
    <div style="display:flex;gap:.3rem;margin-bottom:1.2rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
      <button class="cfg-tab-btn active" onclick="switchCfgTab('reservatorios',this)">🏗️ Reservatórios</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('bombas',this)">⚙️ Bombas</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('calibracao',this)">🎯 Calibração</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('manutencao_cfg',this)">🔧 Manutenção</button>
    </div>

    <!-- Tab: Reservatórios -->
    <div class="cfg-tab-content" id="cfgtab-reservatorios">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem">
        <div>
          <div class="form-section-title">🏗️ Reservatório Superior</div>
          <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div class="form-group"><label>Nível Máx (%)</label><input id="cfg_sup_max" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Nível Mín (%)</label><input id="cfg_sup_min" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Alarme (%)</label><input id="cfg_sup_alarme" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Tipo (0=Caixa 1=Cil.)</label><input id="cfg_sup_tipo" type="number" min="0" max="1"></div>
            <div class="form-group"><label>Raio/Lado A (cm)</label><input id="cfg_sup_raio" type="number" min="0"></div>
            <div class="form-group"><label>Lado B (cm)</label><input id="cfg_sup_ladob" type="number" min="0"></div>
            <div class="form-group"><label>Profundidade (cm)</label><input id="cfg_sup_prof" type="number" min="0"></div>
          </div>
        </div>
        <div>
          <div class="form-section-title">🏗️ Reservatório Inferior</div>
          <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div class="form-group"><label>Nível Máx (%)</label><input id="cfg_inf_max" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Nível Mín (%)</label><input id="cfg_inf_min" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Alarme (%)</label><input id="cfg_inf_alarme" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Tipo (0=Caixa 1=Cil.)</label><input id="cfg_inf_tipo" type="number" min="0" max="1"></div>
            <div class="form-group"><label>Raio/Lado A (cm)</label><input id="cfg_inf_raio" type="number" min="0"></div>
            <div class="form-group"><label>Lado B (cm)</label><input id="cfg_inf_ladob" type="number" min="0"></div>
            <div class="form-group"><label>Profundidade (cm)</label><input id="cfg_inf_prof" type="number" min="0"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tab: Bombas & Sistema -->
    <div class="cfg-tab-content" id="cfgtab-bombas" style="display:none">
      <div class="form-section-title">⚙️ Bombas Habilitadas</div>
      <div class="form-grid">
        <div class="form-group"><label>Bomba 1</label><select id="cfg_bomba1"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Bomba 2</label><select id="cfg_bomba2"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Bomba 3</label><select id="cfg_bomba3"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Intervalo envio status (min)</label><input id="cfg_intervalo" type="number" min="1" max="60"></div>
      </div>
      <div class="form-section-title" style="margin-top:1rem">🔄 Zerar Contadores</div>
      <div style="font-size:.73rem;color:var(--txt3);margin-bottom:.7rem">Use ao trocar ou reparar uma bomba para reiniciar horas e acionamentos no dispositivo. Ação imediata e irreversível.</div>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(1)">🔄 Zerar Bomba 1</button>
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(2)">🔄 Zerar Bomba 2</button>
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(3)">🔄 Zerar Bomba 3</button>
      </div>
    </div>

    <!-- Tab: Calibração -->
    <div class="cfg-tab-content" id="cfgtab-calibracao" style="display:none">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
        <!-- Superior -->
        <div class="config-card" style="padding:1rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.9rem">
            <h3 style="margin:0">🏗️ Superior</h3>
            <span id="calib_sup_live" style="font-size:.7rem;color:var(--cyan);background:rgba(0,212,255,.1);border-radius:4px;padding:.1rem .4rem"></span>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 1 - Vazio (cm)</span>
            <input id="calib_sup_ptzero" type="number" placeholder="10" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_sup_zero" type="number" placeholder="865" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('sup','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input id="calib_sup_pt" type="number" placeholder="27" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_sup_val" type="number" placeholder="995" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('sup','val')" id="btnCapSup" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
        </div>
        <!-- Inferior -->
        <div class="config-card" style="padding:1rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.9rem">
            <h3 style="margin:0">🏗️ Inferior</h3>
            <span id="calib_inf_live" style="font-size:.7rem;color:var(--cyan);background:rgba(0,212,255,.1);border-radius:4px;padding:.1rem .4rem"></span>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 1 - Vazio (cm)</span>
            <input id="calib_inf_ptzero" type="number" placeholder="15" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_inf_zero" type="number" placeholder="685" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('inf','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input id="calib_inf_pt" type="number" placeholder="55" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_inf_val" type="number" placeholder="1226" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('inf','val')" id="btnCapInf" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
        </div>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.9rem">
        <button class="btn btn-outline" id="btnCapturarAnalogica" type="button" onclick="capturarAnalogica()" style="font-size:.78rem;color:var(--txt2)">📡 Capturar ambos</button>
        <button class="btn btn-outline" style="color:var(--cyan);border-color:rgba(0,212,255,.3)" id="btnSalvarCalib" onclick="salvarCalibracao()">🎯 Salvar Calibração</button>
      </div>
    </div>

    <!-- Tab: Manutenção (períodos) -->
    <div class="cfg-tab-content" id="cfgtab-manutencao_cfg" style="display:none">
      <p style="font-size:.78rem;color:var(--txt3);margin-bottom:1rem">Períodos de manutenção preventiva em meses. Use <strong>0</strong> para desativar o alerta da respectiva bomba ou caixa d'água.</p>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="form-group"><label>Período Bomba 1 (meses)</label><input id="cfg_manut_b1" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 2 (meses)</label><input id="cfg_manut_b2" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 3 (meses)</label><input id="cfg_manut_b3" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 4 (meses)</label><input id="cfg_manut_b4" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Caixa d'Água (meses)</label><input id="cfg_manut_cx" type="number" min="0" placeholder="0"></div>
      </div>
    </div>

    <div style="display:flex;gap:.6rem;margin-top:1.5rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalConfig')">Cancelar</button>
      <button class="btn btn-outline" onclick="previewConfig()" title="Visualizar o JSON exato que será enviado ao dispositivo antes de salvar">🔍 Preview JSON</button>
      <button class="btn btn-primary" id="btnSalvarConfig" onclick="salvarConfig()">💾 Salvar Configuração</button>
    </div>
    <input type="hidden" id="cfg_codigo">
    <input type="hidden" id="cfg_full_json">
    <input type="hidden" id="cfg_calib_json">
  </div>
</div>

<!-- MODAL PREVIEW JSON -->
<div class="modal-bg" id="modalPreviewJson">
  <div class="modal" style="max-width:700px;width:95vw">
    <div class="modal-header">
      <h3>🔍 Preview do Payload — Enviado ao Dispositivo</h3>
      <button class="modal-close" onclick="closeModal('modalPreviewJson')">✕</button>
    </div>
    <div style="margin-bottom:.8rem;padding:.6rem .9rem;background:rgba(255,170,0,.08);border:1px solid rgba(255,170,0,.25);border-radius:8px;font-size:.78rem;color:var(--amber,#ffa500)">
      ⚠️ Verifique o JSON abaixo antes de confirmar. Este é o payload <strong>exato</strong> que será enviado ao Monitron via <code>/config/update</code>. A calibração deve sempre estar presente.
    </div>
    <div style="position:relative">
      <pre id="previewJsonContent" style="background:var(--bg2,#0d1b2a);border:1px solid var(--bdr,#1a3a5c);border-radius:8px;padding:1rem;font-size:.72rem;line-height:1.5;overflow:auto;max-height:55vh;color:var(--cyan,#00cfff);white-space:pre-wrap;word-break:break-all"></pre>
      <button onclick="copiarPreviewJson()" style="position:absolute;top:.5rem;right:.5rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);color:var(--cyan,#00cfff);border-radius:6px;padding:.25rem .6rem;font-size:.72rem;cursor:pointer" title="Copiar JSON">📋 Copiar</button>
    </div>
    <div id="previewJsonValidacao" style="margin-top:.6rem;font-size:.78rem"></div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="_payloadConfirmado=null;closeModal('modalPreviewJson')">Cancelar</button>
      <button class="btn btn-primary" id="btnConfirmarEnvio" onclick="confirmarEnvioConfig()">✅ Confirmar e Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL BACKUP -->
<div class="modal-bg" id="modalBackup">
  <div class="modal" style="max-width:420px">
    <h3>💾 Salvar Backup — <span id="backupSisNome" style="color:var(--cyan)">...</span></h3>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Nome do backup *</label>
      <input id="backup_nome" placeholder="Ex: Configuração inicial, Pré-ajuste bomba...">
      <span style="font-size:.72rem;color:var(--txt3);margin-top:.3rem;display:block">Escolha um nome para identificar este backup.</span>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalBackup')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarBackup" onclick="salvarBackup()">💾 Salvar Backup</button>
    </div>
    <input type="hidden" id="backup_codigo">
    <input type="hidden" id="backup_sis_nome">
    <input type="hidden" id="backup_local_nome">
  </div>
</div>

<!-- MODAL RESTORE -->
<div class="modal-bg" id="modalRestore">
  <div class="modal" style="max-width:500px">
    <h3>♻️ Restaurar Backup — <span id="restoreSisNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem">Selecione um backup para restaurar a configuração do sistema:</p>
    <div id="restoreList" style="max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:.4rem">
      <div class="empty"><span class="spinner"></span> Carregando...</div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalRestore')">Fechar</button>
    </div>
    <input type="hidden" id="restore_codigo">
  </div>
</div>

<!-- MODAL ALERTAS CONFIGURÁVEIS — conteúdo movido para modalSistemaConfig -->
<div class="modal-bg" id="modalAlertas">
  <div>

    <!-- LINHA 1: Níveis + Autonomia Hídrica -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.7rem;margin-bottom:.7rem">

      <!-- Reservatório Superior -->
      <div style="background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.14);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.55rem">▲ RESERV. SUPERIOR</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
            <input type="number" id="al_sup_warn" min="1" max="99" value="25" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
            <input type="number" id="al_sup_crit" min="1" max="99" value="15" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.45rem">Push + toast ao cruzar cada threshold (cooldown 30 min)</div>
      </div>

      <!-- Reservatório Inferior -->
      <div style="background:rgba(0,80,200,.05);border:1px solid rgba(0,80,200,.18);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#5599ff;margin-bottom:.55rem">▼ RESERV. INFERIOR</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
            <input type="number" id="al_inf_warn" min="1" max="99" value="25" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
            <input type="number" id="al_inf_crit" min="1" max="99" value="15" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.45rem">Push + toast ao cruzar cada threshold (cooldown 30 min)</div>
      </div>

      <!-- Autonomia Hídrica (R3) -->
      <div style="background:rgba(0,217,126,.04);border:1px solid rgba(0,217,126,.18);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#00d97e;margin-bottom:.55rem">💧 AUTONOMIA HÍDRICA</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Superior (m³)</label>
            <input type="number" id="al_cap_sup" step="0.1" min="0" placeholder="Ex: 50" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Inferior (m³)</label>
            <input type="number" id="al_cap_inf" step="0.1" min="0" placeholder="Ex: 30" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="margin-bottom:.5rem">
          <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Consumo diário estimado (m³/dia) <span style="color:var(--txt3);font-weight:400;font-style:italic">— usado quando não há hidrômetro</span></label>
          <input type="number" id="al_consumo_diario" step="0.1" min="0" placeholder="Ex: 2.5" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Alerta Atenção (h)</label>
            <input type="number" id="al_aut_aviso" step="1" min="1" max="720" placeholder="12" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Alerta Crítico (h)</label>
            <input type="number" id="al_aut_critico" step="1" min="1" max="720" placeholder="6" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <button type="button" onclick="calcCapacidadeDoHardware()" style="width:100%;font-size:.7rem;padding:.3rem .5rem;background:rgba(0,217,126,.08);border:1px solid rgba(0,217,126,.3);border-radius:6px;color:#00d97e;cursor:pointer">⚙️ Calcular capacidade do hardware</button>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.35rem">Consumo do hidrômetro tem prioridade sobre o estimado quando disponível</div>
      </div>
    </div>

    <!-- LINHA 2: Vazamentos + Bomba + WAN + Dados parados -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.7rem;margin-bottom:.7rem">

      <!-- Consumo noturno -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">🌙 Noturno</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_vaz_not_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Acima de (L/h)</label>
        <input type="number" id="al_vaz_not_lh" min="1" max="9999" value="20" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">00h–05h · indica vazamento</div>
      </div>

      <!-- Consumo diário -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">📈 Consumo Diário</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_vaz_dia_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">× média histórica</label>
        <input type="number" id="al_vaz_dia_fator" min="1.1" max="10" step="0.1" value="2.0" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">Vs. média dos últimos 3 meses</div>
      </div>

      <!-- Falha de bomba -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
          <span style="font-size:.72rem;font-weight:700">⚙️ Falha de Bomba</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_bomba_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.3rem">Push ao detectar falha elétrica · cooldown 60 min</div>
      </div>

      <!-- Dados parados -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
          <span style="font-size:.72rem;font-weight:700">🔄 Dados Parados</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_dados_parados_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.3rem">API sem retorno ou níveis sem variar por 1h · cooldown 2h</div>
      </div>
    </div>

    <!-- LINHA 3: WAN + Modo Manutenção lado a lado -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:1rem">

      <!-- WAN offline -->
      <div id="al_wan_section" style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">📡 Internet Offline (Mikrotik)</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_wan_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="display:flex;align-items:center;gap:.6rem">
          <div style="flex:1">
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Alerta após (min offline)</label>
            <input type="number" id="al_wan_min" min="1" max="120" value="10" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div style="font-size:.62rem;color:var(--txt3);padding-top:.9rem">Cooldown 2h · só dispara se sensor ativo</div>
        </div>
      </div>

      <!-- Modo Manutenção -->
      <div style="background:rgba(255,170,0,.05);border:1px solid rgba(255,170,0,.2);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700;color:#ffa500">🔧 Modo Manutenção</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_manut_ativo" style="accent-color:#ffa500;width:14px;height:14px"> Ativo
          </label>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Início</label>
            <input type="datetime-local" id="al_manut_inicio" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Fim</label>
            <input type="datetime-local" id="al_manut_fim" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">Suprime todos os alertas durante a janela definida</div>
      </div>
    </div>

    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalAlertas')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarAlertas" onclick="salvarAlertas()">🔔 Salvar Alertas</button>
    </div>
    <input type="hidden" id="alertas_codigo">
  </div>
</div>

<!-- ── MODAL ORÇAMENTO (criar/editar) ─────────────────────────────────── -->
<div class="modal-bg" id="modalOrc">
  <div class="modal" style="max-width:720px">
    <h3 id="orcModalTitulo">Novo Orçamento</h3>

    <div class="form-grid form-grid-3">
      <div class="form-group" style="margin:0">
        <label>Cliente / Lead *</label>
        <input type="text" id="orcClienteNome" placeholder="Nome do cliente ou condomínio">
      </div>
      <div class="form-group" style="margin:0">
        <label>E-mail</label>
        <input type="text" id="orcClienteContato" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="orcClienteTelefone" placeholder="(00) 00000-0000">
      </div>
    </div>

    <div class="form-group form-group--mt" style="margin-bottom:0">
      <label>Endereço completo</label>
      <input type="text" id="orcClienteEndereco" placeholder="Rua, número, bairro, cidade - UF">
    </div>

    <div class="form-grid form-group--mt">
      <div class="form-group" style="margin:0">
        <label>Condomínio existente</label>
        <select id="orcCondominioId"><option value="">— Nenhum (lead) —</option></select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Vendedor</label>
        <select id="orcVendedorId"><option value="">— Sem vendedor —</option></select>
      </div>
    </div>

    <div class="orc-modal-grid-4">
      <div class="form-group" style="margin:0">
        <label>Mensalidade proposta (R$)</label>
        <input type="text" id="orcMensalidadeProposta" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Validade</label>
        <input type="text" id="orcValidade" class="orc-date-br" placeholder="DD-MM-AAAA" inputmode="numeric" maxlength="10" autocomplete="off">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desp. deslocamento (R$)<span class="orc-admin-tag">ADMIN</span></label>
        <input type="text" id="orcDespDesloc" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Dias de execução<span class="orc-admin-tag">ADMIN</span></label>
        <input type="number" id="orcDiasExec" min="1" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Disponibilidade equipamentos (dias)</label>
        <input type="number" id="orcDiasDispEquip" min="1" placeholder="Ex.: 15">
      </div>
    </div>

    <div class="orc-modal-grid-pay">
      <div class="form-group" style="margin:0">
        <label>Desconto (%)</label>
        <input type="text" id="orcDescontoPct" placeholder="0" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (R$)</label>
        <input type="text" id="orcDescontoVal" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Condição de pagamento</label>
        <select id="orcCondicao"><option value="">— Selecione —</option></select>
      </div>
    </div>

    <section class="orc-itens-panel">
      <div class="orc-itens-panel__title">Itens do orçamento</div>
      <div class="orc-itens-toolbar">
        <div class="orc-itens-toolbar__row">
          <select id="orcAddKitSel" class="orc-field-select"><option value="">— Kit —</option></select>
          <button type="button" onclick="orcAdicionarKit()" class="btn btn-primary">+ Kit</button>
        </div>
        <div class="orc-itens-toolbar__row">
          <select id="orcAddProdSel" class="orc-field-select"><option value="">— Produto —</option></select>
          <button type="button" onclick="orcAdicionarProduto()" class="btn">+ Produto</button>
        </div>
        <div class="orc-itens-toolbar__row">
          <select id="orcAddServSel" class="orc-field-select"><option value="">— Serviço —</option></select>
          <button type="button" onclick="orcAdicionarServico()" class="btn">+ Serviço</button>
        </div>
      </div>
      <div id="orcItensModalWrap" class="orc-itens-table-wrap">
        <div class="empty" style="padding:.5rem 0;font-size:.78rem;color:var(--txt3)">Nenhum item. Use os botões acima para montar o orçamento.</div>
      </div>
      <div id="orcItensModalTotal" class="orc-itens-total"></div>
    </section>

    <div class="form-grid form-group--mt">
      <div class="form-group" style="margin:0">
        <label>Observações internas</label>
        <textarea id="orcObsInterna" rows="3" placeholder="Visível apenas para a equipe..."></textarea>
      </div>
      <div class="form-group" style="margin:0">
        <label>Observações ao cliente</label>
        <textarea id="orcObsCliente" rows="3" placeholder="Aparece na proposta enviada ao cliente..."></textarea>
      </div>
    </div>

    <input type="hidden" id="orc_id">
    <div class="modal-footer">
      <button type="button" class="btn btn-danger" onclick="closeModal('modalOrc')">Cancelar</button>
      <button type="button" class="btn btn-primary" id="btnSalvarOrc" onclick="salvarOrcamento()">Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL ITENS DO ORÇAMENTO ─────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcItens">
  <div class="modal" style="max-width:780px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3>📋 Itens — <span id="orcItensNumero" style="color:var(--cyan)">ORC-—</span></h3>
      <button class="btn btn-primary" onclick="orcAbrirAddItem()">+ Adicionar Item</button>
    </div>
    <div id="orcItensTabela"><div class="empty"><span class="spinner"></span></div></div>
    <div style="margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--rim);text-align:right;font-size:.82rem" id="orcItensTotais"></div>
    <div id="orcHistoricoWrap" style="display:none;margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--rim)">
      <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:.5rem">📋 Histórico</div>
      <div id="orcHistoricoLista"></div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcItens')">Fechar</button>
      <button class="btn btn-success" id="btnOrcEnviar" onclick="enviarOrcamento()">📧 Enviar Proposta</button>
    </div>
    <input type="hidden" id="orcItens_orcId">
  </div>
</div>

<!-- ── MODAL ADD/EDIT ITEM ─────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcItem">
  <div class="modal" style="max-width:520px">
    <h3 id="orcItemTitulo">Adicionar Item</h3>
    <div class="form-group">
      <label>Tipo</label>
      <select id="orcItemTipo" onchange="orcItemTipoChange()">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
        <option value="personalizado">Personalizado</option>
      </select>
    </div>
    <div class="form-group" id="orcItemProdWrap">
      <label>Produto</label>
      <select id="orcItemProdId" onchange="orcItemProdChange()">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group" id="orcItemServWrap" style="display:none">
      <label>Serviço</label>
      <select id="orcItemServId" onchange="orcItemServChange()">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Descrição *</label>
      <input type="text" id="orcItemDesc" placeholder="Descrição do item">
    </div>
    <div class="form-grid form-grid-3">
      <div class="form-group" style="margin:0">
        <label>Quantidade</label>
        <input type="number" id="orcItemQtd" min="0.001" step="0.001" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Valor unitário (R$)</label>
        <input type="text" id="orcItemValUnit" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto item (%)</label>
        <input type="text" id="orcItemDescPct" placeholder="0" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcItem_id">
    <div class="modal-footer">
      <button type="button" class="btn btn-danger" onclick="closeModal('modalOrcItem')">Cancelar</button>
      <button type="button" class="btn btn-primary" id="btnSalvarOrcItem" onclick="salvarOrcItem()">Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL PRODUTO ───────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcProduto">
  <div class="modal" style="max-width:540px">
    <h3 id="orcProdTitulo">Novo Produto</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>SKU</label>
        <input type="text" id="orcProdSku" placeholder="Ex: SEN-001">
      </div>
      <div class="form-group" style="margin:0">
        <label>Categoria</label>
        <select id="orcProdCat" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="hardware">Hardware</option>
          <option value="sensor">Sensor</option>
          <option value="acessorio">Acessório</option>
          <option value="insumo">Insumo</option>
          <option value="software">Software</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcProdNome" placeholder="Nome do produto">
    </div>
    <div class="form-group">
      <label>Fornecedor</label>
      <input type="text" id="orcProdFornec" placeholder="Nome do fornecedor">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Custo unit. (R$)</label>
        <input type="text" id="orcProdCusto" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Preço venda (R$)</label>
        <input type="text" id="orcProdPreco" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Margem mín. (%)</label>
        <input type="number" id="orcProdMargem" min="0" max="100" value="20">
      </div>
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcProdDesc" rows="2" placeholder="Descrição técnica..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="orcProd_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcProduto')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcProd" onclick="salvarOrcProduto()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL SERVIÇO ───────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcServico">
  <div class="modal" style="max-width:480px">
    <h3 id="orcServTitulo">Novo Serviço</h3>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcServNome" placeholder="Nome do serviço">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Categoria</label>
        <select id="orcServCat" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="instalacao">Instalação</option>
          <option value="manutencao">Manutenção</option>
          <option value="calibracao">Calibração</option>
          <option value="treinamento">Treinamento</option>
          <option value="visita">Visita</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Unidade</label>
        <select id="orcServUnid" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="visita">Visita</option>
          <option value="hora">Hora</option>
          <option value="dia">Dia</option>
          <option value="unidade">Unidade</option>
        </select>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Valor unitário (R$)</label>
        <input type="text" id="orcServValor" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Custo interno (R$)</label>
        <input type="text" id="orcServCusto" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcServDesc" rows="2" placeholder="Descrição do serviço..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="orcServ_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcServico')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcServ" onclick="salvarOrcServico()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL KIT ───────────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcKit">
  <div class="modal" style="max-width:540px">
    <h3 id="orcKitTitulo">Novo Kit</h3>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcKitNome" placeholder="Nome do kit">
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcKitDesc" rows="2" placeholder="Descrição do kit..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="orcKitMensalidade" placeholder="0,00" inputmode="decimal" title="Mensalidade sugerida para este kit — copiada automaticamente ao orçamento">
      </div>
      <div class="form-group" style="margin:0">
        <label>Comissão fixa (R$)</label>
        <input type="text" id="orcKitComissao" placeholder="0,00" inputmode="decimal">
      </div>
    </div>

    <div style="margin-top:.6rem;margin-bottom:.4rem;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3)">Itens do Kit</div>
    <div id="orcKitItensList" style="max-height:200px;overflow-y:auto;border:1px solid var(--rim);border-radius:7px;padding:.5rem"></div>
    <div style="display:grid;grid-template-columns:auto 1fr auto auto;gap:.5rem;margin-top:.6rem;align-items:center">
      <select id="orcKitItemTipo" onchange="orcKitItemTipoChange()" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
      </select>
      <select id="orcKitItemRef" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">— Selecione —</option>
      </select>
      <input type="number" id="orcKitItemQtd" min="0.001" step="0.001" value="1" style="width:70px;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .5rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <button type="button" class="btn btn-primary" style="padding:.4rem .8rem;font-size:.78rem" onclick="orcKitAddItem()">+</button>
    </div>

    <input type="hidden" id="orcKit_id">
    <input type="hidden" id="orcKitItensData" value="[]">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcKit')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcKit" onclick="salvarOrcKit()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL PAGAR COMISSÃO ────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcPagarCom">
  <div class="modal" style="max-width:400px">
    <h3>💰 Pagar Comissão</h3>
    <p id="orcPagarComInfo" style="font-size:.85rem;color:var(--txt2);margin-bottom:1rem"></p>
    <div class="form-group">
      <label>Data de pagamento *</label>
      <input type="text" id="orcPagarComData" class="orc-date-br" placeholder="DD-MM-AAAA" inputmode="numeric" maxlength="10" autocomplete="off">
    </div>
    <div class="form-group">
      <label>Observação</label>
      <input type="text" id="orcPagarComObs" placeholder="Banco, comprovante, etc.">
    </div>
    <input type="hidden" id="orcPagarCom_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcPagarCom')">Cancelar</button>
      <button class="btn btn-success" id="btnConfPagarCom" onclick="confirmarPagarCom()">✅ Confirmar Pagamento</button>
    </div>
  </div>
</div>

<!-- ── MODAL META VENDEDOR ─────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcMeta">
  <div class="modal" style="max-width:420px">
    <h3 id="orcMetaTitulo">Nova Meta</h3>
    <div class="form-group">
      <label>Vendedor</label>
      <select id="orcMetaVendedor" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Global (todos) —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Mês de referência (YYYY-MM) *</label>
      <input type="month" id="orcMetaMes">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Meta (qtd. orçamentos)</label>
        <input type="number" id="orcMetaQtd" min="1" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Bônus (R$)</label>
        <input type="text" id="orcMetaBonus" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcMeta_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcMeta')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcMeta" onclick="salvarOrcMeta()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL REGISTRO DE MANUTENÇÃO (S3/A5) -->
<!-- Modal: Tipo de Manutenção (M1) -->
<div class="modal-bg" id="modalManutTipo">
  <div class="modal" style="max-width:460px">
    <h3 id="modalManutTipoTitulo">📋 Tipo de Manutenção</h3>
    <input type="hidden" id="mtId">
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group" style="grid-column:1/-1">
        <label>Nome *</label>
        <input type="text" id="mtNome" placeholder="Ex: Limpeza de Caixa d'Água">
      </div>
      <div class="form-group">
        <label>Slug (identificador)</label>
        <input type="text" id="mtSlug" placeholder="limpeza_caixa">
      </div>
      <div class="form-group">
        <label>Intervalo (meses)</label>
        <input type="number" id="mtIntervalo" min="1" max="120" placeholder="6">
      </div>
      <div class="form-group">
        <label>Custo Padrão (R$)</label>
        <input type="number" id="mtCusto" step="0.01" min="0" placeholder="0.00">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
        <label style="margin:0"><input type="checkbox" id="mtAtivo" checked> Ativo</label>
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Descrição</label>
        <textarea id="mtDescricao" rows="2" style="resize:vertical"></textarea>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.8rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutTipo')">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarManutTipo()">Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: Contrato de Manutenção (M1) -->
<div class="modal-bg" id="modalManutContrato">
  <div class="modal" style="max-width:480px">
    <h3 id="modalManutContratoTitulo">📅 Plano de Manutenção</h3>
    <input type="hidden" id="mcId">
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group" style="grid-column:1/-1">
        <label>Condomínio *</label>
        <select id="mcCondId" style="background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;width:100%;outline:none"></select>
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Tipo de Manutenção *</label>
        <select id="mcTipoId" style="background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;width:100%;outline:none"></select>
      </div>
      <div class="form-group">
        <label>Próxima Data</label>
        <input type="date" id="mcProxima">
      </div>
      <div class="form-group">
        <label>Custo Personalizado (R$)</label>
        <input type="number" id="mcCusto" step="0.01" min="0" placeholder="Usar padrão do tipo">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.8rem">
        <label style="margin:0"><input type="checkbox" id="mcAutoLancar" checked> Lançamento automático</label>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.8rem">
        <label style="margin:0"><input type="checkbox" id="mcAtivo" checked> Ativo</label>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.8rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutContrato')">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarManutContrato()">Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: Executar Manutenção Agendada -->
<div class="modal-bg" id="modalManutExecutar">
  <div class="modal" style="max-width:400px">
    <h3>✅ Executar Manutenção</h3>
    <input type="hidden" id="meId">
    <div id="meInfo" style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem;background:var(--bg3);padding:.7rem;border-radius:7px"></div>
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group">
        <label>Data de realização *</label>
        <input type="date" id="meData">
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Observação</label>
        <input type="text" id="meObs" placeholder="Opcional">
      </div>
    </div>
    <div style="font-size:.72rem;color:var(--txt3);margin-bottom:.8rem">Ao confirmar: cria registro no histórico, lança custo financeiro e calcula próxima data.</div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutExecutar')">Cancelar</button>
      <button class="btn btn-primary" onclick="confirmarManutExecutar()">Confirmar</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="modalManutNova">
  <div class="modal" style="max-width:540px">
    <h3 id="modalManutNovaTitulo">🔧 Registrar Manutenção</h3>
    <div class="form-grid">
      <div class="form-group">
        <label>Sistema *</label>
        <select id="mnSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></select>
      </div>
      <div class="form-group">
        <label>Tipo *</label>
        <select id="mnTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
          <option value="corretiva">Corretiva</option>
          <option value="preventiva">Preventiva</option>
          <option value="inspecao">Inspeção</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="grid-column:1/-1"><label>Equipamento *</label><input id="mnEquipamento" placeholder="Ex.: Bomba 1, Sensor de nível superior..."></div>
      <div class="form-group" style="grid-column:1/-1"><label>Descrição</label><textarea id="mnDescricao" rows="2" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;resize:vertical;outline:none"></textarea></div>
      <div class="form-group"><label>Técnico responsável</label><input id="mnTecnico" placeholder="Nome do técnico"></div>
      <div class="form-group">
        <label>Fornecedor</label>
        <select id="mnFornecedor" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"><option value="">— Nenhum —</option></select>
      </div>
      <div class="form-group"><label>Custo (R$)</label><input id="mnCusto" type="number" step="0.01" min="0" placeholder="0,00"></div>
      <div class="form-group"><label>Data início *</label><input id="mnDataInicio" type="date"></div>
      <div class="form-group"><label>Data fim</label><input id="mnDataFim" type="date"></div>
      <div class="form-group"><label>Próxima prevista</label><input id="mnProxima" type="date"></div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Foto (JPG/PNG, máx 8 MB)</label>
        <div id="mnFotoAtual" style="display:none;margin-bottom:.4rem;font-size:.75rem;color:var(--cyan)"></div>
        <input type="file" id="mnFotoFile" accept=".jpg,.jpeg,.png,.webp"
          style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.4rem .6rem;color:var(--txt);font-size:.8rem;width:100%;cursor:pointer">
      </div>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalManutNova')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarManutNova" onclick="salvarManutNova()">💾 Salvar</button>
    </div>
    <input type="hidden" id="mnId">
  </div>
</div>

<!-- MODAL FORNECEDOR (A8) -->
<div class="modal-bg" id="modalFornecedor">
  <div class="modal" style="max-width:480px">
    <h3 id="modalFornecedorTitulo">🏭 Fornecedor / Técnico</h3>
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1"><label>Nome *</label><input id="fNome" placeholder="Empresa ou nome do técnico"></div>
      <div class="form-group">
        <label>Tipo *</label>
        <select id="fTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
          <option value="empresa">Empresa</option>
          <option value="tecnico">Técnico (CLT)</option>
          <option value="autonomo">Autônomo</option>
        </select>
      </div>
      <div class="form-group"><label>CNPJ / CPF</label><input id="fCnpj" placeholder="Opcional"></div>
      <div class="form-group"><label>Especialidade</label><input id="fEspec" placeholder="Ex.: Hidráulica, Elétrica..."></div>
      <div class="form-group"><label>Telefone</label><input id="fTel" placeholder="(48) 99999-9999"></div>
      <div class="form-group"><label>E-mail</label><input id="fEmail" type="email" placeholder="contato@empresa.com"></div>
      <div class="form-group" style="grid-column:1/-1"><label>Observações</label><textarea id="fObs" rows="2" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;resize:vertical;outline:none"></textarea></div>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalFornecedor')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarFornecedor" onclick="salvarFornecedor()">💾 Salvar</button>
    </div>
    <input type="hidden" id="fId">
  </div>
</div>

<!-- MODAL LEITURA MANUAL HIDRÔMETRO (S5) -->
<div class="modal-bg" id="modalHidroManual">
  <div class="modal" style="max-width:420px">
    <h3>💧 Leitura Manual do Hidrômetro</h3>
    <p style="color:var(--txt2);font-size:.82rem;margin-bottom:1rem">Use quando o sensor está inativo. A leitura será registrada no histórico.</p>
    <div class="form-group"><label>Leitura (m³) *</label><input id="hmLeitura" type="number" step="0.001" min="0" placeholder="Ex.: 1234.567"></div>
    <div class="form-group"><label>Data e hora *</label><input id="hmData" type="datetime-local"></div>
    <div class="form-group"><label>Observação</label><input id="hmObs" placeholder="Ex.: Sensor inativo, leitura presencial"></div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalHidroManual')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarHidroManual" onclick="salvarHidroManual()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL CONVERTER LEAD EM CONDOMÍNIO -->
<div class="modal-bg" id="modalOrcConverterLead">
  <div class="modal" style="max-width:440px">
    <h3>🏢 Converter Lead em Condomínio</h3>
    <p style="color:var(--txt2);font-size:.82rem;margin-bottom:1.1rem">
      Cria um novo condomínio com os dados deste orçamento e vincula automaticamente.
    </p>
    <div class="form-group">
      <label>Nome do Condomínio *</label>
      <input id="leadCondNome" placeholder="Ex.: Residencial Park Aqua" required>
    </div>
    <div class="form-group">
      <label>Tipo</label>
      <select id="leadCondTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
        <option value="residencial">Residencial</option>
        <option value="comercial">Comercial</option>
        <option value="misto">Misto</option>
        <option value="industrial">Industrial</option>
      </select>
    </div>
    <p style="color:var(--txt3);font-size:.75rem;margin-top:.2rem">
      A mensalidade será preenchida automaticamente com o valor total do orçamento. Você pode ajustá-la depois em Contratos.
    </p>
    <div style="display:flex;gap:.6rem;margin-top:1.4rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalOrcConverterLead')">Cancelar</button>
      <button class="btn btn-primary" id="btnConverterLead" onclick="confirmarConverterLead()">🏢 Criar Condomínio</button>
    </div>
    <input type="hidden" id="leadOrcId">
  </div>
</div>

<!-- MODAL RENOMEAR -->
<div class="modal-bg" id="modalRenomear">
  <div class="modal" style="max-width:420px">
    <h3 id="renomearTitulo">✏�� Renomear</h3>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label id="renomearLabel">Novo nome</label>
      <input id="renomear_nome" placeholder="Digite o novo nome...">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalRenomear')">Cancelar</button>
      <button class="btn btn-primary" id="btnRenomear" onclick="confirmarRenomear()">✅ Confirmar</button>
    </div>
    <input type="hidden" id="renomear_tipo">
    <input type="hidden" id="renomear_codigo">
  </div>
</div>

<!-- MODAL ALIAS SISTEMA -->
<div class="modal-bg" id="modalAlias">
  <div class="modal" style="max-width:420px">
    <h3>🏷️ Alias — <span id="aliasNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.8rem;color:var(--txt2);margin-bottom:1rem">Nome exibido no dashboard em vez do nome original. Deixe vazio para usar o nome padrão.</p>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Alias (apelido)</label>
      <input id="aliasInput" placeholder="ex: Res. Bloco A — Torre 1" maxlength="120">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalAlias')">Cancelar</button>
      <button class="btn btn-outline" onclick="document.getElementById('aliasInput').value='';salvarAlias()">🗑️ Limpar</button>
      <button class="btn btn-success" id="btnSalvarAlias" onclick="salvarAlias()">💾 Salvar</button>
    </div>
    <input type="hidden" id="aliasCodigo">
  </div>
</div>

<!-- MODAL NOVA MANUTENÇÃO -->
<div class="modal-bg" id="modalManut">
  <div class="modal" style="max-width:440px">
    <h3>🔧 Configurar Manutenção — <span id="manutSisNome" style="color:var(--cyan)">...</span></h3>
    <div class="form-group" style="margin-bottom:.8rem">
      <label>Tipo de Manutenção</label>
      <select id="manut_tipo" onchange="document.getElementById('manut_tipo_custom_wrap').style.display=this.value==='__custom'?'block':'none'">
        <option value="">— Selecione —</option>
      </select>
      <div id="manut_tipo_custom_wrap" style="display:none;margin-top:.5rem">
        <input id="manut_tipo_custom" type="number" min="1" placeholder="Código numérico do tipo Monitron...">
        <span style="font-size:.72rem;color:var(--txt3);display:block;margin-top:.3rem">Informe o código numérico fornecido pela Monitron.</span>
      </div>
    </div>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Período (meses)</label>
      <input id="manut_periodo" type="number" min="1" max="120" placeholder="Ex: 6">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalManut')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarManut" onclick="salvarManutencao()">💾 Configurar</button>
    </div>
    <input type="hidden" id="manut_codigo">
  </div>
</div>

<!-- MODAL CLIENTE -->
<div class="modal-bg" id="modalCliente">
  <div class="modal" style="max-width:560px">
    <h3 id="modalTitulo">Novo Cliente</h3>
    <div class="form-grid">
      <div class="form-group"><label>Nome completo *</label><input id="fc_nome" placeholder="João Silva" required></div>
      <div class="form-group"><label>Telefone *</label><input id="fc_tel" placeholder="(48) 99999-9999" required></div>
      <div class="form-group" id="fc_whatsapp_row" style="grid-column:1/-1">
        <label>WhatsApp (alertas operacionais)</label>
        <input id="fc_whatsapp" type="tel" placeholder="5511999999999 (DDI + dígitos; vazio = desativar)" inputmode="numeric" autocomplete="tel">
        <span style="font-size:.72rem;color:var(--txt3);display:block;margin-top:.35rem">Só dígitos, com DDI. Ao guardar número válido, os alertas por WhatsApp ficam ativos; em branco remove o número e desativa.</span>
      </div>
      <div class="form-group"><label>Email *</label><input id="fc_email" type="email" placeholder="joao@email.com" required></div>
      <div class="form-group">
        <label>Senha * <span id="fc_senha_hint" style="color:var(--txt3);display:none">(em branco = não alterar)</span></label>
        <input id="fc_senha" type="password" placeholder="Mín. 8 caracteres">
      </div>
    </div>

    <div class="form-section-title" style="margin-top:.9rem">📍 Endereço</div>
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1;display:grid;grid-template-columns:140px 1fr;gap:.8rem">
        <div class="form-group" style="margin:0">
          <label>CEP *</label>
          <div style="position:relative">
            <input id="fc_cep" placeholder="00000-000" maxlength="9" required style="padding-right:2rem">
            <span id="fc_cep_spin" style="position:absolute;right:.6rem;top:50%;transform:translateY(-50%);display:none;width:12px;height:12px;border:2px solid rgba(255,255,255,.2);border-top-color:var(--cyan);border-radius:50%;animation:spin .7s linear infinite"></span>
          </div>
        </div>
        <div class="form-group" style="margin:0"><label>Logradouro *</label><input id="fc_logradouro" placeholder="Rua, Av., Travessa..." required></div>
      </div>
      <div class="form-group"><label>Número *</label><input id="fc_numero" placeholder="123" required></div>
      <div class="form-group"><label>Complemento</label><input id="fc_complemento" placeholder="Apto, Bloco..."></div>
      <div class="form-group"><label>Bairro *</label><input id="fc_bairro" placeholder="Centro" required></div>
      <div class="form-group" style="display:grid;grid-template-columns:1fr 72px;gap:.6rem">
        <div class="form-group" style="margin:0"><label>Cidade *</label><input id="fc_cidade" placeholder="Florianópolis" required></div>
        <div class="form-group" style="margin:0"><label>UF *</label><input id="fc_estado" placeholder="SC" maxlength="2" style="text-transform:uppercase" required></div>
      </div>
    </div>

    <div class="form-group" style="margin-top:.8rem;display:flex;flex-direction:column;gap:.5rem">
      <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;text-transform:none;letter-spacing:0">
        <input type="checkbox" id="fc_admin" style="width:15px;height:15px;accent-color:var(--cyan)" onchange="fcAdminToggleScopeRow()">
        <span>Conta administrador</span>
        <span style="color:var(--txt3);font-size:.75rem">(painel interno AquaIOT)</span>
      </label>
      <div id="fc_admin_scope_row" style="display:none;margin:.35rem 0 0;padding:.55rem .75rem;background:rgba(0,180,255,.06);border:1px solid var(--rim);border-radius:8px">
        <div style="font-size:.72rem;font-weight:600;color:var(--txt2);margin-bottom:.45rem">Âmbito do painel</div>
        <label class="fc-scope-lbl"><input type="radio" name="fc_admin_scope" value="full" checked> Todas as abas (administração completa)</label>
        <label class="fc-scope-lbl"><input type="radio" name="fc_admin_scope" value="whatsapp"> Apenas WhatsApp Inbox</label>
        <label class="fc-scope-lbl"><input type="radio" name="fc_admin_scope" value="instagram"> Apenas Instagram Marketing</label>
      </div>
      <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;text-transform:none;letter-spacing:0;margin-top:.45rem">
        <input type="checkbox" id="fc_vendedor" style="width:15px;height:15px;accent-color:var(--amber)">
        <span>Vendedor</span>
        <span style="color:var(--txt3);font-size:.75rem">(acesso ao módulo de orçamentos)</span>
      </label>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.5rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalCliente')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarCliente" onclick="salvarCliente()">💾 Salvar</button>
    </div>
    <input type="hidden" id="fc_id">
  </div>
</div>

<!-- MODAL PERMISSÕES -->
<!-- ── MODAL CONDOMÍNIO (criar/editar) ──────────────────────────────────── -->
<div class="modal-bg" id="modalCond">
  <div class="modal" style="max-width:540px">
    <h3 id="condModalTitulo">Novo Condomínio</h3>

    <div class="form-group">
      <label>Nome do Condomínio *</label>
      <input type="text" id="condNome" placeholder="Ex: Residencial Jardins">
    </div>
    <div class="form-group">
      <label>Endereço / Localização</label>
      <input type="text" id="condLocal" placeholder="Ex: Rua das Flores, 123 — Centro">
    </div>
    <div class="form-group">
      <label>Tipo de Contrato</label>
      <select id="condTipo" onchange="condToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="comodato">Comodato</option>
        <option value="compra">Compra</option>
      </select>
    </div>

    <div id="condComodatoFields">
      <div class="form-group">
        <label>Tempo de Comodato</label>
        <select id="condTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="1">1 ano</option>
          <option value="2" selected>2 anos</option>
          <option value="3">3 anos</option>
          <option value="4">4 anos</option>
          <option value="5">5 anos</option>
        </select>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="condDataInst">
      </div>
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="condMensalidade" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Unidades</label>
        <input type="number" id="condNumUnidades" min="0" placeholder="0" title="Número de unidades do condomínio (usado para calcular custo por unidade)">
      </div>
    </div>

    <div class="form-group">
      <label style="display:flex;align-items:center;justify-content:space-between">
        <span>Índice de Reajuste Anual</span>
        <button type="button" onclick="buscarReajuste()" id="btnIgpm"
          style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:5px;padding:.2rem .6rem;color:var(--cyan);font-size:.7rem;cursor:pointer;font-family:'Inter',sans-serif;transition:background .15s"
          onmouseover="this.style.background='rgba(0,207,255,.2)'" onmouseout="this.style.background='rgba(0,207,255,.1)'">
          📊 Buscar Reajuste
        </button>
      </label>
      <select id="condReajuste" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Sem reajuste —</option>
        <option value="igpm">IGP-M / FGV (conforme contrato)</option>
        <option value="ipca">IPCA / IBGE</option>
        <option value="inpc">INPC / IBGE</option>
        <option value="nenhum">Fixo / Sem reajuste</option>
      </select>
      <div id="condIgpmInfo" style="display:none;margin-top:.5rem;background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.6rem .8rem;font-size:.75rem"></div>
    </div>

    <div class="form-group">
      <label>Plano de Servico</label>
      <select id="condPlanoId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Sem plano definido —</option>
      </select>
    </div>

    <div class="form-group">
      <label>Contrato (PDF ou imagem)</label>
      <div id="condContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
      <input type="file" id="condContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
        style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
      <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG • máx 10 MB</div>
    </div>

    <input type="hidden" id="cond_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem">
      <button class="btn btn-danger" onclick="closeModal('modalCond')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarCond" onclick="salvarCond()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL DETALHES DO CONDOMÍNIO (Responsáveis + Bombas) ─────────────── -->
<div class="modal-bg" id="modalCondDetalhes">
  <div class="modal" style="max-width:700px;width:95vw;max-height:88vh;display:flex;flex-direction:column">
    <div class="modal-header">
      <h3>🏢 <span id="condDetNome" style="color:var(--cyan)">...</span></h3>
      <button class="modal-close" onclick="closeModal('modalCondDetalhes')">✕</button>
    </div>
    <!-- Sub-abas -->
    <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:.8rem;flex-shrink:0">
      <button class="sub-tab active" id="detTab-resp"   onclick="switchDetTab('resp')">👥 Responsáveis</button>
      <button class="sub-tab"       id="detTab-bombas" onclick="switchDetTab('bombas')">⚙️ Bombas</button>
    </div>
    <div style="overflow-y:auto;flex:1">
      <!-- Painel Responsáveis -->
      <div id="detPane-resp">
        <div style="display:flex;justify-content:flex-end;margin-bottom:.6rem">
          <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalResp(0)">+ Responsável</button>
        </div>
        <div id="detRespList"><div class="empty"><span class="spinner"></span></div></div>
      </div>
      <!-- Painel Bombas -->
      <div id="detPane-bombas" style="display:none">
        <div style="display:flex;justify-content:flex-end;margin-bottom:.6rem">
          <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalBomba(0)">+ Bomba</button>
        </div>
        <div id="detBombaList"><div class="empty"><span class="spinner"></span></div></div>
      </div>
    </div>
    <input type="hidden" id="detCondId">
  </div>
</div>

<!-- ── MODAL RESPONSÁVEL ──────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalResp">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <h3 id="respModalTitulo">Responsável</h3>
      <button class="modal-close" onclick="closeModal('modalResp')">✕</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Cargo *</label>
        <select id="respCargo" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="sindico">Síndico</option>
          <option value="vice_sindico">Vice-síndico</option>
          <option value="conselheiro">Conselheiro</option>
          <option value="zelador">Zelador</option>
          <option value="administradora">Administradora</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Nome *</label>
        <input type="text" id="respNome" placeholder="Nome completo">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="respTelefone" placeholder="(48) 99999-9999">
      </div>
      <div class="form-group" style="margin:0">
        <label>CPF</label>
        <input type="text" id="respCpf" placeholder="000.000.000-00">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>E-mail</label>
        <input type="email" id="respEmail" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Início do mandato</label>
        <input type="date" id="respMandatoInicio">
      </div>
      <div class="form-group" style="margin:0">
        <label>Fim do mandato</label>
        <input type="date" id="respMandatoFim">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Observações</label>
        <textarea id="respObs" rows="2" placeholder="Informações adicionais..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;resize:vertical;outline:none"></textarea>
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalResp')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarResp" onclick="salvarResp()">💾 Salvar</button>
    </div>
    <input type="hidden" id="resp_id">
  </div>
</div>

<!-- ── MODAL BOMBA ────────────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalBomba">
  <div class="modal" style="max-width:560px;width:95vw">
    <div class="modal-header">
      <h3 id="bombaModalTitulo">Bomba</h3>
      <button class="modal-close" onclick="closeModal('modalBomba')">✕</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
      <div class="form-group" style="margin:0">
        <label>Posição (B1, B2...)</label>
        <input type="number" id="bombaPosicao" min="1" max="8" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Sistema Monitron</label>
        <select id="bombaSistema" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.82rem">
          <option value="">— Nenhum —</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Descrição</label>
        <input type="text" id="bombaDescricao" placeholder="Ex: Bomba de recalque principal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Marca</label>
        <input type="text" id="bombaMarca" placeholder="Ex: WEG">
      </div>
      <div class="form-group" style="margin:0">
        <label>Modelo</label>
        <input type="text" id="bombaModelo" placeholder="Ex: BC-91S">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Número de Série</label>
        <input type="text" id="bombaNumSerie" placeholder="Número de série da plaqueta">
      </div>
      <div class="form-group" style="margin:0">
        <label>Potência (CV)</label>
        <input type="number" id="bombaPotencia" step="0.25" min="0" placeholder="Ex: 1.5">
      </div>
      <div class="form-group" style="margin:0">
        <label>Corrente nominal (A)</label>
        <input type="number" id="bombaCorrente" step="0.1" min="0" placeholder="Ex: 4.2">
      </div>
      <div class="form-group" style="margin:0">
        <label>Tensão (V)</label>
        <select id="bombaTensao" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.82rem">
          <option value="">—</option>
          <option value="110">110 V</option>
          <option value="220">220 V</option>
          <option value="380">380 V</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Ano de Fabricação</label>
        <input type="number" id="bombaAnoFab" min="1990" max="2099" placeholder="Ex: 2022">
      </div>
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="bombaDataInst">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Foto (JPG/PNG, máx 8 MB)</label>
        <div id="bombaFotoAtual" style="display:none;margin-bottom:.4rem"></div>
        <input type="file" id="bombaFotoFile" accept=".jpg,.jpeg,.png,.webp"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem .6rem;color:var(--txt);font-size:.8rem;cursor:pointer">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Observações</label>
        <textarea id="bombaObs" rows="2" placeholder="Condições, histórico, observações técnicas..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;resize:vertical;outline:none"></textarea>
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalBomba')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarBomba" onclick="salvarBomba()">💾 Salvar</button>
    </div>
    <input type="hidden" id="bomba_id">
  </div>
</div>

<!-- ── MODAL SISTEMAS DO CONDOMÍNIO ──────────────────────────────────────── -->
<div class="modal-bg" id="modalCondSistemas">
  <div class="modal" style="max-width:480px">
    <h3>🖥️ Sistemas de <span id="condSisNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:.8rem">Marque os equipamentos vinculados a este condomínio.</p>
    <input type="text" id="condSisBusca" placeholder="🔍 Buscar sistema..." oninput="renderCondSistemas(this.value)"
      style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;margin-bottom:.8rem;outline:none;font-size:.85rem">
    <div class="sistemas-list" id="condSisList" style="max-height:320px;overflow-y:auto"><div class="empty"><span class="spinner"></span></div></div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1.2rem;flex-wrap:wrap;gap:.5rem">
      <span style="font-size:.78rem;color:var(--txt2)" id="condSisCount">0 selecionados</span>
      <div style="display:flex;gap:.6rem">
        <button class="btn btn-danger" onclick="closeModal('modalCondSistemas')">Cancelar</button>
        <button class="btn btn-success" id="btnSalvarCondSis" onclick="salvarCondSistemas()">✅ Salvar</button>
      </div>
    </div>
    <input type="hidden" id="cond_sis_id">
  </div>
</div>

<!-- ── MODAL MCX/MDR CONFIG ──────────────────────────────────────────────── -->
<div class="modal-bg" id="modalMcxConfig">
  <div class="modal" style="max-width:460px">
    <h3>⚙️ Config MCX/MDR — <span id="mcxConfigNome" style="color:var(--cyan)">...</span></h3>

    <!-- Badges informativas (readonly) -->
    <div style="display:flex;gap:.6rem;margin-bottom:1.2rem;align-items:center;flex-wrap:wrap">
      <span style="font-size:.72rem;color:var(--txt3)">Hardware:</span>
      <span id="mcxHwBadge" class="status-chip sc-admin" style="font-size:.7rem;padding:.2rem .6rem">—</span>
      <span style="font-size:.72rem;color:var(--txt3);margin-left:.6rem">Device ID (MAC):</span>
      <code id="mcxDeviceId" style="font-size:.72rem;color:var(--cyan);background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:5px;padding:.15rem .45rem">—</code>
      <span style="font-size:.72rem;color:var(--txt3);margin-left:.6rem">Valor lido atual:</span>
      <code id="mcxValorAtual" style="font-size:.72rem;color:var(--amber);background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:5px;padding:.15rem .45rem">—</code>
      <button onclick="refreshMcxValorAtual()" title="Atualizar leitura" style="background:none;border:none;cursor:pointer;color:var(--txt3);font-size:.85rem;padding:0 .2rem;line-height:1" id="btnRefreshAi01">↺</button>
    </div>

    <!-- Reservatório -->
    <div class="form-group">
      <label>Reservatório monitorado pela entrada analógica (AI01)</label>
      <select id="mcxReservatorio" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="superior">Superior</option>
        <option value="inferior">Inferior</option>
      </select>
    </div>

    <!-- Label -->
    <div class="form-group">
      <label>Rótulo do sensor</label>
      <input type="text" id="mcxLabelAi01" placeholder="ex: Nível Reservatório Superior"
        style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
    </div>

    <!-- Forma e dimensões do reservatório -->
    <div class="form-group">
      <label>Forma do reservatório</label>
      <div style="display:flex;gap:1.2rem;margin-bottom:.7rem">
        <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
          <input type="radio" name="mcxForma" id="mcxFormaRetangular" value="retangular" onchange="toggleMcxForma()" checked> Retangular
        </label>
        <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
          <input type="radio" name="mcxForma" id="mcxFormaCilindrico" value="cilindrico" onchange="toggleMcxForma()"> Cilíndrico
        </label>
      </div>
      <div id="mcxDimsRetangular" style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado A (cm)</label>
          <input type="number" id="mcxLadoA" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado B (cm)</label>
          <input type="number" id="mcxLadoB" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div id="mcxDimsCilindrico" style="display:none">
        <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Raio (cm)</label>
        <input type="number" id="mcxRaio" placeholder="ex: 50" step="0.1" min="0"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
    </div>

    <!-- Calibração dois pontos -->
    <div class="form-group">
      <label>Calibração (dois pontos)</label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:.5rem">
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 1 (cm)</label>
          <input type="number" id="mcxCalAltura1" placeholder="ex: 10" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 1 (raw)</label>
          <input type="number" id="mcxCalValor1" placeholder="ex: 1960" step="1"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 2 (cm)</label>
          <input type="number" id="mcxCalAltura2" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 2 (raw)</label>
          <input type="number" id="mcxCalValor2" placeholder="ex: 2734" step="1"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div>
        <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura total do reservatório (cm)</label>
        <input type="number" id="mcxReservatorioAltura" placeholder="ex: 100" step="0.1" min="1"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <p style="font-size:.72rem;color:var(--txt3);margin-top:.5rem">Meça a altura da sonda em dois pontos conhecidos e informe o valor bruto lido pelo sensor em cada ponto.</p>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalMcxConfig')">Cancelar</button>
      <button class="btn btn-success" id="btnSalvarMcx" onclick="salvarMcxConfig()">💾 Salvar</button>
    </div>
    <input type="hidden" id="mcxConfigCodigo">
  </div>
</div>

<!-- ── MODAL FICHA EQUIPAMENTO ──────────────────────────────────────────── -->
<div class="modal-bg" id="modalFicha">
  <div class="modal" style="max-width:520px">
    <h3>📋 Ficha de <span id="fichaNome" style="color:var(--cyan)">...</span></h3>

    <div class="form-group">
      <label>Tipo de Contrato</label>
      <select id="fichaTipo" onchange="fichaToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="comodato">Comodato</option>
        <option value="compra">Compra</option>
      </select>
    </div>

    <div class="form-group">
      <label>Localização / Endereço</label>
      <input type="text" id="fichaLocal" placeholder="Ex: Rua das Flores, 123 — Bairro">
    </div>

    <div id="fichaComodatoFields">
      <div class="form-group">
        <label>Tempo de Comodato</label>
        <select id="fichaTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="1">1 ano</option>
          <option value="2" selected>2 anos</option>
          <option value="3">3 anos</option>
          <option value="4">4 anos</option>
          <option value="5">5 anos</option>
        </select>
      </div>
      <div class="form-group">
        <label>Contrato (PDF ou imagem)</label>
        <div id="fichaContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
        <input type="file" id="fichaContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG • máx 10 MB</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="fichaDataInst">
      </div>
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="fichaMensalidade" placeholder="0,00" inputmode="decimal">
      </div>
    </div>

    <input type="hidden" id="ficha_codigo">

    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem">
      <button class="btn btn-danger" onclick="closeModal('modalFicha')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarFicha" onclick="salvarFicha()">💾 Salvar Ficha</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="modalPerm">
  <div class="modal">
    <h3>🔑 Acesso de <span id="permNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:.8rem">Marque os sistemas que este cliente pode visualizar:</p>
    <input type="text" id="permBusca" placeholder="🔍 Buscar sistema..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;margin-bottom:.8rem;outline:none;font-size:.85rem" oninput="renderSistemas(this.value)">
    <div class="sistemas-list" id="sistemasList"><div class="empty"><span class="spinner"></span></div></div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1.2rem;flex-wrap:wrap;gap:.5rem">
      <span style="font-size:.78rem;color:var(--txt2)" id="permCount">0 selecionados</span>
      <div style="display:flex;gap:.6rem">
        <button class="btn btn-danger" onclick="closeModal('modalPerm')">Cancelar</button>
        <button class="btn btn-success" id="btnSalvarPerm" onclick="salvarPermissoes()">✅ Salvar</button>
      </div>
    </div>
    <input type="hidden" id="perm_cid">
  </div>
</div>

<!-- ── MODAL CONFIGURAR SISTEMA (abas: Geral / Alertas / Política & padrões / MCX / Ficha) ────── -->
<div class="modal-bg" id="modalSistemaConfig">
  <div class="modal" style="max-width:620px;padding:1.4rem 1.5rem 1.5rem">

    <!-- Header -->
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:1rem">
      <div>
        <div style="font-size:1rem;font-weight:700;color:var(--txt)">⚙️ <span id="scSisNome" style="color:var(--cyan)">...</span></div>
        <div id="scHwInfo" style="display:none;margin-top:.35rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
          <span style="font-size:.7rem;color:var(--txt3)">HW:</span>
          <span id="scHwBadge" class="status-chip sc-admin" style="font-size:.68rem;padding:.18rem .5rem">—</span>
          <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">MAC:</span>
          <code id="scDeviceId" style="font-size:.7rem;color:var(--cyan);background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:4px;padding:.1rem .4rem">—</code>
          <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">Lido:</span>
          <code id="sc_mcxValorAtual" style="font-size:.7rem;color:var(--amber);background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:4px;padding:.1rem .4rem">—</code>
          <button onclick="scRefreshMcxValor()" id="scBtnRefreshAi01" title="Atualizar leitura" style="background:none;border:none;cursor:pointer;color:var(--txt3);font-size:.9rem;padding:0 .2rem;line-height:1">↺</button>
        </div>
      </div>
      <button class="modal-close" onclick="closeModal('modalSistemaConfig')">✕</button>
    </div>

    <!-- Tab bar -->
    <div style="display:flex;border-bottom:1px solid var(--rim);margin-bottom:1.1rem;flex-wrap:wrap;gap:.15rem .35rem">
      <button class="sc-tab active" id="scTabGeral"    onclick="scSwitchTab('geral')">Geral</button>
      <button class="sc-tab"        id="scTabAlertas"  onclick="scSwitchTab('alertas')">Alertas</button>
      <button class="sc-tab"        id="scTabPolitica" onclick="scSwitchTab('politica')">Política &amp; padrões</button>
      <button class="sc-tab"        id="scTabMcx"      onclick="scSwitchTab('mcx')" style="display:none">MCX/MDR</button>
      <button class="sc-tab"        id="scTabFicha"    onclick="scSwitchTab('ficha')">Ficha</button>
    </div>

    <!-- ── TAB GERAL ──────────────────────────────────────────────────── -->
    <div id="scPaneGeral">
      <!-- Alias -->
      <div class="form-group" style="margin-bottom:.7rem">
        <label>Alias (nome exibido no dashboard)</label>
        <input id="sc_aliasInput" placeholder="Deixe vazio para usar o nome original" maxlength="120"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <span style="font-size:.72rem;color:var(--txt3)">Define o apelido do sistema no dashboard do cliente.</span>
      </div>
      <div style="display:flex;gap:.5rem;justify-content:flex-end;margin-bottom:1rem">
        <button class="btn btn-outline" onclick="document.getElementById('sc_aliasInput').value=''">🗑 Limpar</button>
        <button class="btn btn-success" id="scBtnSalvarAlias" onclick="scSalvarAlias()">💾 Salvar Alias</button>
      </div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:.8rem 0">

      <!-- Ativo -->
      <div style="display:flex;align-items:center;justify-content:space-between;padding:.5rem 0">
        <div>
          <div style="font-size:.85rem;font-weight:600">Sistema Ativo</div>
          <div style="font-size:.73rem;color:var(--txt3);margin-top:.15rem">Sistemas inativos não aparecem nos dashboards dos clientes</div>
        </div>
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;flex-shrink:0">
          <input type="checkbox" id="scAtivo" style="width:16px;height:16px;accent-color:var(--cyan)">
          <span style="font-size:.82rem;color:var(--txt2)">Ativo</span>
        </label>
      </div>
      <div style="display:flex;justify-content:flex-end;margin-bottom:1rem">
        <button class="btn btn-primary" id="scBtnSalvarAtivo" onclick="scSalvarAtivo()">💾 Salvar</button>
      </div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:.8rem 0">

      <!-- Renomear -->
      <div class="form-group" style="margin-top:.5rem;margin-bottom:.7rem">
        <label>Renomear sistema no Monitron</label>
        <input id="scRenomearNome" placeholder="Novo nome do sistema"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <div style="display:flex;justify-content:flex-end">
        <button class="btn btn-outline" id="scBtnRenomear" onclick="scSalvarRenomear()">✅ Renomear</button>
      </div>
    </div>

    <!-- ── TAB ALERTAS ────────────────────────────────────────────────── -->
    <div id="scPaneAlertas" style="display:none;max-height:60vh;overflow-y:auto;padding-right:.2rem">

      <div style="font-size:.62rem;color:var(--txt2);background:rgba(0,180,255,.06);border:1px solid rgba(0,180,255,.2);border-radius:8px;padding:.55rem .65rem;margin-bottom:.65rem;line-height:1.45">
        <strong style="display:block;margin-bottom:.25rem;font-size:.68rem">Limiares e regras deste sistema</strong>
        <span style="color:var(--txt3)">Abaixo: <strong>limiares e toggles</strong> deste sistema (gravar com “Salvar Alertas”). <strong>Política por tipo</strong> (cooldown entre disparos, push/WhatsApp e templates) e <strong>padrões globais</strong> da plataforma ficam na aba <strong>Política &amp; padrões</strong>. O valor <code>CRON_ALERTAS_COOLDOWN_MIN</code> no <code>.env</code> só influencia o fallback quando a política deixa o CD em branco; <strong>não substitui</strong> o CD por tipo na grelha.</span>
      </div>

      <!-- Linha 1: Nível Superior + Inferior + Autonomia -->
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;margin-bottom:.65rem;align-items:start">
        <div style="background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.14);border-radius:8px;padding:.55rem .6rem;align-self:start">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.35rem;min-height:2.35em;display:flex;align-items:center">▲ RESERV. SUPERIOR</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;align-items:end">
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem;line-height:1.15;min-height:2.35em">⚠️ Atenção (%)</label>
              <input type="number" id="sc_al_sup_warn" min="1" max="99" value="25" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none;box-sizing:border-box;height:2.05rem"></div>
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem;line-height:1.15;min-height:2.35em">🚨 Crítico (%)</label>
              <input type="number" id="sc_al_sup_crit" min="1" max="99" value="15" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none;box-sizing:border-box;height:2.05rem"></div>
          </div>
        </div>
        <div style="background:rgba(0,80,200,.05);border:1px solid rgba(0,80,200,.18);border-radius:8px;padding:.55rem .6rem;align-self:start">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#5599ff;margin-bottom:.35rem;min-height:2.35em;display:flex;align-items:center">▼ RESERV. INFERIOR</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;align-items:end">
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem;line-height:1.15;min-height:2.35em">⚠️ Atenção (%)</label>
              <input type="number" id="sc_al_inf_warn" min="1" max="99" value="25" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none;box-sizing:border-box;height:2.05rem"></div>
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem;line-height:1.15;min-height:2.35em">🚨 Crítico (%)</label>
              <input type="number" id="sc_al_inf_crit" min="1" max="99" value="15" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none;box-sizing:border-box;height:2.05rem"></div>
          </div>
        </div>
        <div style="background:rgba(0,217,126,.04);border:1px solid rgba(0,217,126,.18);border-radius:8px;padding:.7rem">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#00d97e;margin-bottom:.5rem">💧 AUTONOMIA</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-bottom:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Sup (m³)</label>
              <input type="number" id="sc_al_cap_sup" step="0.1" min="0" placeholder="Ex: 50" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Inf (m³)</label>
              <input type="number" id="sc_al_cap_inf" step="0.1" min="0" placeholder="Ex: 30" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
          <div style="margin-bottom:.4rem">
            <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Consumo diário est. (m³/dia)</label>
            <input type="number" id="sc_al_consumo_diario" step="0.1" min="0" placeholder="Ex: 2.5" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Aviso (h)</label>
              <input type="number" id="sc_al_aut_aviso" step="1" min="1" max="720" placeholder="12" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (h)</label>
              <input type="number" id="sc_al_aut_critico" step="1" min="1" max="720" placeholder="6" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
      </div>

      <!-- Linha 2: Noturno + Diário + Bomba + Dados parados -->
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.65rem;margin-bottom:.65rem">
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">🌙 Noturno</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_vaz_not_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Acima de (L/h)</label>
          <input type="number" id="sc_al_vaz_not_lh" min="1" max="9999" value="20" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">📈 Cons. Diário</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_vaz_dia_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">× média histórica</label>
          <input type="number" id="sc_al_vaz_dia_fator" min="1.1" max="10" step="0.1" value="2.0" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
            <span style="font-size:.7rem;font-weight:700">⚙️ Falha Bomba</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_bomba_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <div style="font-size:.6rem;color:var(--txt3)">Push ao detectar falha elétrica</div>
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
            <span style="font-size:.7rem;font-weight:700">🔄 Dados Parados</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_dados_parados_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <div style="font-size:.6rem;color:var(--txt3)">API sem retorno · cooldown 2h</div>
        </div>
      </div>

      <!-- Linha 3: WAN + Manutenção -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-bottom:.9rem">
        <div id="sc_al_wan_section" style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">📡 Internet (Mikrotik)</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_wan_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Alerta após (min offline)</label>
          <input type="number" id="sc_al_wan_min" min="1" max="120" value="10" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:rgba(255,170,0,.05);border:1px solid rgba(255,170,0,.2);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700;color:#ffa500">🔧 Modo Manutenção</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_manut_ativo" style="accent-color:#ffa500;width:14px;height:14px"> Ativo</label>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Início</label>
              <input type="datetime-local" id="sc_al_manut_inicio" style="width:100%;font-size:.76rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Fim</label>
              <input type="datetime-local" id="sc_al_manut_fim" style="width:100%;font-size:.76rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;margin-top:.75rem">
        <button class="btn btn-primary" id="scBtnSalvarAlertas" onclick="scSalvarAlertas()">🔔 Salvar Alertas</button>
      </div>
    </div>

    <!-- ── TAB POLÍTICA & PADRÕES ───────────────────────────────────────── -->
    <div id="scPanePolitica" style="display:none;max-height:60vh;overflow-y:auto;padding-right:.2rem">

      <div style="font-size:.62rem;color:var(--txt2);background:rgba(0,180,255,.06);border:1px solid rgba(0,180,255,.2);border-radius:8px;padding:.55rem .65rem;margin-bottom:.65rem;line-height:1.45">
        <strong style="display:block;margin-bottom:.25rem;font-size:.68rem">Política por tipo e padrões globais</strong>
        <span style="color:var(--txt3)"><strong>Política por tipo</strong> controla o intervalo entre <em>disparos</em> do mesmo tipo (cron/coletor) e quais canais (push/WhatsApp) estão ligados para cada tipo. <strong>Padrões globais</strong> são fallback de cooldown e % de níveis quando não há override — afetam toda a instalação.</span>
      </div>

      <!-- Política por tipo -->
      <div id="sc_al_politicas_section" style="display:none;margin-bottom:.45rem;border:1px solid var(--rim);border-radius:8px;padding:.6rem .65rem;background:rgba(0,180,255,.03)">
        <div style="font-size:.72rem;font-weight:700;margin-bottom:.25rem">Política por tipo (este sistema)</div>
        <div style="font-size:.58rem;color:var(--txt3);margin-bottom:.45rem"><strong>CD (min)</strong> = tempo mínimo entre dois registos do mesmo tipo (cron + coletor). Vazio = usar legado do script ou cooldown global. <strong>Push / WA</strong> ligam ou cortam só esse canal. “Herdar global” apaga o override e volta ao modelo <code>sistema_codigo=0</code>. <strong>Título / Corpo</strong> (opcional): placeholders <code>{nome}</code> <code>{codigo}</code> <code>{valor}</code>; WAN <code>{offline_min}</code>; sem API <code>{h}</code>; congelados <code>{h}</code> <code>{txt_sup}</code> <code>{txt_inf}</code>; níveis <code>{sup}</code> <code>{inf}</code> <code>{sup_warn}</code> <code>{sup_crit}</code> <code>{inf_warn}</code> <code>{inf_crit}</code>; transbordo <code>{ea1}</code> <code>{ea2}</code> <code>{ea_max_sup}</code> <code>{ea_max_inf}</code> <code>{pct_txt}</code>; vazamento <code>{vazao_lh}</code> <code>{limite_lh}</code>; consumo diário <code>{consumo_hoje}</code> <code>{media_diaria}</code> <code>{fator}</code>; bomba <code>{bomba_nome}</code> <code>{indice}</code>. Vazio = texto padrão do sistema.</div>
        <div style="overflow-x:auto;max-height:340px;overflow-y:auto;margin-bottom:.5rem">
          <table style="width:100%;border-collapse:collapse;font-size:.62rem">
            <thead>
              <tr style="text-align:left;color:var(--txt3)">
                <th style="padding:.25rem .35rem">Tipo</th>
                <th style="padding:.25rem .35rem">Ativo</th>
                <th style="padding:.25rem .35rem">CD (min)</th>
                <th style="padding:.25rem .35rem">Push</th>
                <th style="padding:.25rem .35rem">WA</th>
                <th style="padding:.25rem .35rem">Herdar</th>
              </tr>
            </thead>
            <tbody id="sc_al_pol_tbody"></tbody>
          </table>
        </div>
        <button type="button" class="btn btn-outline" id="scBtnSalvarPoliticas" onclick="scSalvarPoliticasAlertas()">Salvar políticas deste sistema</button>
      </div>

      <details id="sc_al_details_defaults" style="margin-top:.85rem;margin-bottom:.45rem;border:1px solid var(--rim);border-radius:8px;padding:.55rem .65rem;background:rgba(255,255,255,.02)">
        <summary style="cursor:pointer;font-size:.72rem;font-weight:600;color:var(--txt2);user-select:none">Padrões globais da plataforma</summary>
        <div style="font-size:.58rem;color:var(--txt3);margin:.35rem 0 .5rem">Cooldown quando a política deixa o intervalo em branco. Os % abaixo aplicam-se quando o sistema não tem linha em <code>aq_alertas</code> ou os níveis vêm vazios; valores preenchidos em “Salvar Alertas” têm prioridade. Afeta toda a instalação.</div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.45rem;margin-bottom:.5rem">
          <div><label style="font-size:.6rem;color:var(--txt3)">Cooldown padrão (min)</label>
            <input type="number" id="sc_al_def_cd" min="0" max="10080" value="30" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .45rem;color:var(--txt);outline:none"></div>
          <div><label style="font-size:.6rem;color:var(--txt3)">Sup. aviso %</label>
            <input type="number" id="sc_al_def_sup_warn" min="1" max="99" value="25" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .45rem;color:var(--txt);outline:none"></div>
          <div><label style="font-size:.6rem;color:var(--txt3)">Sup. crítico %</label>
            <input type="number" id="sc_al_def_sup_crit" min="1" max="99" value="15" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .45rem;color:var(--txt);outline:none"></div>
          <div><label style="font-size:.6rem;color:var(--txt3)">Inf. aviso %</label>
            <input type="number" id="sc_al_def_inf_warn" min="1" max="99" value="25" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .45rem;color:var(--txt);outline:none"></div>
          <div><label style="font-size:.6rem;color:var(--txt3)">Inf. crítico %</label>
            <input type="number" id="sc_al_def_inf_crit" min="1" max="99" value="15" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .45rem;color:var(--txt);outline:none"></div>
        </div>
        <button type="button" class="btn btn-outline" id="scBtnSalvarAlertasDefaults" onclick="scSalvarAlertasDefaultsGlobais()">Salvar padrões globais</button>
      </details>
    </div>

    <!-- ── TAB MCX/MDR ────────────────────────────────────────────────── -->
    <div id="scPaneMcx" style="display:none">
      <!-- Reservatório monitorado -->
      <div class="form-group">
        <label>Reservatório monitorado (AI01)</label>
        <select id="sc_mcxReservatorio" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="superior">Superior</option>
          <option value="inferior">Inferior</option>
        </select>
      </div>
      <div class="form-group">
        <label>Rótulo do sensor</label>
        <input type="text" id="sc_mcxLabelAi01" placeholder="ex: Nível Reservatório Superior"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <!-- Forma do reservatório -->
      <div class="form-group">
        <label>Forma do reservatório</label>
        <div style="display:flex;gap:1.2rem;margin-bottom:.7rem">
          <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
            <input type="radio" name="sc_mcxForma" id="sc_mcxFormaRetangular" value="retangular" onchange="scToggleMcxForma()" checked> Retangular
          </label>
          <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
            <input type="radio" name="sc_mcxForma" id="sc_mcxFormaCilindrico" value="cilindrico" onchange="scToggleMcxForma()"> Cilíndrico
          </label>
        </div>
        <div id="sc_mcxDimsRetangular" style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado A (cm)</label>
            <input type="number" id="sc_mcxLadoA" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado B (cm)</label>
            <input type="number" id="sc_mcxLadoB" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
        </div>
        <div id="sc_mcxDimsCilindrico" style="display:none">
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Raio (cm)</label>
          <input type="number" id="sc_mcxRaio" placeholder="ex: 50" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <!-- Calibração -->
      <div class="form-group">
        <label>Calibração (dois pontos)</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 1 (cm)</label>
            <input type="number" id="sc_mcxCalAltura1" placeholder="ex: 10" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 1 (raw)</label>
            <input type="number" id="sc_mcxCalValor1" placeholder="ex: 1960" step="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 2 (cm)</label>
            <input type="number" id="sc_mcxCalAltura2" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 2 (raw)</label>
            <input type="number" id="sc_mcxCalValor2" placeholder="ex: 2734" step="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura total do reservatório (cm)</label>
          <input type="number" id="sc_mcxReservatorioAltura" placeholder="ex: 100" step="0.1" min="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <p style="font-size:.7rem;color:var(--txt3);margin-top:.45rem">Meça em dois pontos conhecidos e informe o valor bruto lido pelo sensor em cada um.</p>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1rem">
        <button class="btn btn-success" id="scBtnSalvarMcx" onclick="scSalvarMcxConfig()">💾 Salvar MCX</button>
      </div>
    </div>

    <!-- ── TAB FICHA ──────────────────────────────────────────────────── -->
    <div id="scPaneFicha" style="display:none">
      <div class="form-group">
        <label>Tipo de Contrato</label>
        <select id="sc_fichaTipo" onchange="scFichaToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="comodato">Comodato</option>
          <option value="compra">Compra</option>
        </select>
      </div>
      <div class="form-group">
        <label>Localização / Endereço</label>
        <input type="text" id="sc_fichaLocal" placeholder="Ex: Rua das Flores, 123 — Bairro"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <div id="sc_fichaComodatoFields">
        <div class="form-group">
          <label>Tempo de Comodato</label>
          <select id="sc_fichaTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
            <option value="1">1 ano</option>
            <option value="2" selected>2 anos</option>
            <option value="3">3 anos</option>
            <option value="4">4 anos</option>
            <option value="5">5 anos</option>
          </select>
        </div>
        <div class="form-group">
          <label>Contrato (PDF ou imagem)</label>
          <div id="sc_fichaContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
          <input type="file" id="sc_fichaContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
          <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG · máx 10 MB</div>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group" style="margin:0">
          <label>Data de Instalação</label>
          <input type="date" id="sc_fichaDataInst"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div class="form-group" style="margin:0">
          <label>Mensalidade (R$)</label>
          <input type="text" id="sc_fichaMensalidade" placeholder="0,00" inputmode="decimal"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
        <button class="btn btn-primary" id="scBtnSalvarFicha" onclick="scSalvarFicha()">💾 Salvar Ficha</button>
      </div>
    </div>

    <input type="hidden" id="sc_codigo">
  </div>
</div>
<!-- Modais que estavam entre <script> no admin.php: rede/backups, financeiro, QR bomba -->
<!-- ══════════════════════════════════════════════════════════════════════
     MODAL — Teste de Conectividade
════════════════════════════════════════════════════════════════════════ -->
<div id="modalRedeTeste" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:400px;margin:1rem;overflow:hidden">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <div>
        <div style="font-weight:700;font-size:.9rem">🔌 Teste de Conectividade</div>
        <div id="redeTesteNome" style="font-size:.75rem;color:var(--txt3);margin-top:.15rem"></div>
      </div>
      <button onclick="document.getElementById('modalRedeTeste').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="redeTesteBody" style="padding:1rem 1.4rem;min-height:120px"></div>
    <div style="padding:.75rem 1.4rem;border-top:1px solid var(--rim);display:flex;justify-content:flex-end">
      <button class="btn btn-outline" onclick="document.getElementById('modalRedeTeste').style.display='none'">Fechar</button>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     MODAL — Cadastro/Edição de Dispositivo de Rede
════════════════════════════════════════════════════════════════════════ -->
<div id="modalRede" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:480px;margin:1rem;overflow:hidden">
    <div style="padding:1.1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <span style="font-weight:700;font-size:.95rem" id="modalRedeTitulo">Dispositivo de Rede</span>
      <button onclick="closeModalRede()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer;line-height:1">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:.85rem">
      <input type="hidden" id="redeId">
      <div class="form-group">
        <label>Sistemas vinculados</label>
        <div id="redeSistemasLista" style="max-height:140px;overflow-y:auto;border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;background:var(--bg3);display:flex;flex-direction:column;gap:.4rem">
          <span style="color:var(--txt3);font-size:.8rem">Carregando sistemas...</span>
        </div>
      </div>
      <div class="form-group">
        <label>Nome do dispositivo</label>
        <input id="redeNome" type="text" placeholder="Ex: MikroTik Condomínio Villas Boas" class="form-input">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div class="form-group">
          <label>IP VPN</label>
          <input id="redeIpVpn" type="text" placeholder="10.8.0.x" class="form-input">
        </div>
        <div class="form-group">
          <label>Interface WAN</label>
          <input id="redeWanInterface" type="text" placeholder="ether1" class="form-input">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div class="form-group">
          <label>Community SNMP</label>
          <input id="redeSnmpCommunity" type="text" placeholder="public" class="form-input">
        </div>
        <div class="form-group">
          <label>Porta SNMP</label>
          <input id="redeSnmpPort" type="number" placeholder="161" class="form-input">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
          <input id="redeAtivo" type="checkbox" checked> Ativo
        </label>
      </div>
      <!-- Informações de acesso e credenciais do cliente -->
      <details id="redeDetalhesAcesso" style="border:1px solid var(--rim);border-radius:8px;overflow:hidden">
        <summary style="padding:.6rem .85rem;cursor:pointer;font-size:.8rem;font-weight:600;color:var(--txt2);background:var(--bg3);user-select:none">📋 Informações de Acesso do Cliente</summary>
        <div style="padding:.85rem;display:flex;flex-direction:column;gap:.7rem;background:var(--bg3)">
          <div style="font-size:.75rem;color:var(--txt3)">Dados de acesso para suporte e manutenção. Não são usados pelo sistema de monitoramento.</div>
          <!-- Acesso remoto ao Mikrotik -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem">Acesso Remoto (Winbox / WebFig)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>IP de Acesso</label>
              <input id="redeAcessoIp" type="text" placeholder="Ex: 192.168.1.1" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Porta</label>
              <input id="redeAcessoPorta" type="text" placeholder="8291 / 80" class="form-input">
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>Usuário</label>
              <input id="redeAcessoUser" type="text" placeholder="admin" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeAcessoPass" type="text" placeholder="••••••••" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- Rede IoT -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem;margin-top:.2rem">Rede IoT (sensores Monitron)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>SSID</label>
              <input id="redeIotSsid" type="text" placeholder="AquaIOT_IoT" class="form-input">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeIotPass" type="text" placeholder="senha da rede IoT" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- WiFi -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem;margin-top:.2rem">WiFi do Condomínio</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>SSID</label>
              <input id="redeWifiSsid" type="text" placeholder="Nome da rede WiFi" class="form-input">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeWifiPass" type="text" placeholder="senha do WiFi" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- Observações livres -->
          <div class="form-group" style="margin:0;margin-top:.2rem">
            <label>Observações / Acesso Físico</label>
            <textarea id="redeObsGeral" rows="3" placeholder="Ex: Rack no subsolo sala elétrica, chave com zelador. CPE na cobertura…" class="form-input" style="resize:vertical;font-family:inherit;font-size:.8rem"></textarea>
          </div>
        </div>
      </details>

      <!-- RouterOS REST API credentials (opcional) -->
      <details style="border:1px solid var(--rim);border-radius:8px;overflow:hidden">
        <summary style="padding:.6rem .85rem;cursor:pointer;font-size:.8rem;font-weight:600;color:var(--txt2);background:var(--bg3);user-select:none">🔐 RouterOS REST API — Backup/Restore (opcional)</summary>
        <div style="padding:.85rem;display:flex;flex-direction:column;gap:.7rem;background:var(--bg3)">
          <div style="font-size:.75rem;color:var(--txt3)">Necessário para criar backups via REST API. Utilize um usuário com permissão <em>read</em> (ou <em>write</em> para restauração).</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>Usuário</label>
              <input id="redeRosUser" type="text" placeholder="admin" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha <span id="redeRosPassHint" style="font-size:.7rem;color:var(--txt3);font-weight:400;display:none">(em branco = manter atual)</span></label>
              <input id="redeRosPass" type="password" placeholder="••••••••" class="form-input" autocomplete="new-password">
            </div>
          </div>
          <div class="form-group" style="margin:0;max-width:140px">
            <label>Porta HTTP</label>
            <input id="redeRosPort" type="number" placeholder="80" class="form-input" value="80">
          </div>
        </div>
      </details>
    </div>
    <div style="padding:.9rem 1.4rem;border-top:1px solid var(--rim);display:flex;justify-content:flex-end;gap:.6rem">
      <button class="btn btn-outline" onclick="closeModalRede()">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarDispositivo()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: lista de backups do dispositivo -->
<div id="modalBackups" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:90vh">
    <div style="padding:1.1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <div>
        <span style="font-weight:700;font-size:.95rem">💾 Backups</span>
        <span id="bkpDispNome" style="font-size:.8rem;color:var(--txt3);margin-left:.5rem"></span>
      </div>
      <div style="display:flex;gap:.5rem;align-items:center">
        <button id="btnCriarBackup" class="btn btn-primary" style="font-size:.78rem;padding:.3rem .75rem" onclick="criarBackup()">+ Criar backup</button>
        <button onclick="fecharBackups()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer;line-height:1">×</button>
      </div>
    </div>
    <div id="bkpBody" style="padding:1rem 1.2rem;overflow-y:auto;flex:1">
      <div style="text-align:center;padding:2rem;color:var(--txt3)">Carregando...</div>
    </div>
  </div>
</div>

<!-- Modal: detalhes de um backup -->
<div id="modalBkpDetalhe" style="display:none;position:fixed;inset:0;z-index:1002;background:rgba(0,0,0,.7);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:700px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:90vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span id="bkpDetalheTitulo" style="font-weight:700;font-size:.9rem">Detalhes do Backup</span>
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="bkpDetalheBody" style="padding:1rem 1.4rem;overflow-y:auto;flex:1;font-size:.8rem"></div>
  </div>
</div>


<!-- ── MODAL: Registrar Pagamento — Cobranças ────────────────────────── -->
<div id="modalFinPag" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:460px;margin:1rem;overflow:hidden">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <span style="font-weight:700;font-size:.9rem">💰 Registrar Pagamento</span>
      <button onclick="fecharFinPag()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem">
      <div style="font-size:.8rem;color:var(--txt3);margin-bottom:1rem" id="finPagDesc">—</div>
      <input type="hidden" id="finPagId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group">
          <label>Data do pagamento</label>
          <input type="date" id="finPagData">
        </div>
        <div class="form-group">
          <label>Valor pago (R$)</label>
          <input type="number" id="finPagValor" step="0.01" min="0" placeholder="Deixe vazio p/ valor contrato">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Forma de pagamento</label>
          <select id="finPagForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <input type="text" id="finPagObs" placeholder="Opcional">
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinPag()">Cancelar</button>
        <button class="btn btn-primary" onclick="confirmarFinPag()">Confirmar Pagamento</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Histórico de Cobranças ────────────────────────────────── -->
<div id="modalFinHist" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:85vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finHistTitulo">Histórico — Condomínio</span>
      <button onclick="document.getElementById('modalFinHist').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="finHistBody" style="padding:1rem 1.4rem;overflow-y:auto;flex:1;font-size:.8rem"></div>
  </div>
</div>

<!-- ── MODAL: Formulário de Custo ────────────────────────────────────── -->
<div id="modalFinCusto" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:560px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finCustoTitulo">📉 Novo Custo</span>
      <button onclick="fecharFinCusto()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <input type="hidden" id="finCustoId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group" style="grid-column:1/-1">
          <label>Condomínio <span style="font-size:.7rem;color:var(--txt3)">(deixe "AquaIoT" para custo da empresa)</span></label>
          <select id="finCustoCondominio" onchange="finCustoCarregarOS()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
          </select>
        </div>
        <div class="form-group" id="fgFinCustoRateio" style="grid-column:1/-1">
          <label style="display:flex;align-items:center;gap:.5rem;margin:0"><input type="checkbox" id="finCustoRateio" style="width:auto" onchange="finRateioToggle('finCustoRateio','finCustoRateioConds')"> Ratear entre condomínios</label>
          <div id="finCustoRateioConds" style="display:none;margin-top:.4rem"></div>
        </div>
        <div class="form-group">
          <label>Data <span style="color:var(--red)">*</span></label>
          <input type="date" id="finCustoData">
        </div>
        <div class="form-group">
          <label>Categoria</label>
          <select id="finCustoCategoria" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <optgroup label="Empresa">
              <option value="pro_labore">Pró-labore</option>
              <option value="contabilidade">Contabilidade</option>
              <option value="tecnologia">Tecnologia e hospedagem</option>
              <option value="impostos">Impostos (DAS/INSS)</option>
              <option value="bancario">Banco e tarifas</option>
              <option value="telefonia">Telefone e internet</option>
              <option value="marketing">Marketing</option>
              <option value="equipamentos">Compra de equipamentos</option>
              <option value="administrativo">Administrativo</option>
            </optgroup>
            <optgroup label="Operação (condomínios)">
              <option value="manutencao">Manutenção</option>
              <option value="pecas">Peças</option>
              <option value="energia">Energia</option>
              <option value="transporte">Transporte</option>
              <option value="mao_obra">Mão de obra</option>
            </optgroup>
            <option value="outros" selected>Outros</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Descrição <span style="color:var(--red)">*</span></label>
          <input type="text" id="finCustoDesc" placeholder="Ex: Troca de sensor de nível">
        </div>
        <div class="form-group">
          <label>Valor (R$) <span style="color:var(--red)">*</span></label>
          <input type="number" id="finCustoValor" step="0.01" min="0.01" placeholder="0,00">
        </div>
        <div class="form-group">
          <label>Fornecedor</label>
          <input type="text" id="finCustoFornec" placeholder="Nome / empresa">
        </div>
        <div class="form-group">
          <label>Nota Fiscal / Ref.</label>
          <input type="text" id="finCustoNF" placeholder="Número NF ou referência">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Vincular a OS <span style="font-size:.7rem;color:var(--txt3)">(opcional — carregado após selecionar condomínio)</span></label>
          <select id="finCustoServico" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Nenhuma OS —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status pagamento</label>
          <select id="finCustoStatusPag" onchange="finCustoTogglePag()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="pendente">Pendente</option>
            <option value="pago">Pago</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group" id="fgCustoPagoEm">
          <label>Data do pagamento</label>
          <input type="date" id="finCustoPagoEm">
        </div>
        <div class="form-group" id="fgCustoValorPago">
          <label>Valor pago (R$)</label>
          <input type="number" id="finCustoValorPago" step="0.01" min="0" placeholder="Deixe vazio p/ valor igual">
        </div>
        <div class="form-group" style="grid-column:1/-1" id="fgCustoForma">
          <label>Forma de pagamento</label>
          <select id="finCustoForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <textarea id="finCustoObs" rows="2" placeholder="Opcional" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinCusto()">Cancelar</button>
        <button class="btn btn-primary" onclick="salvarFinCusto()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: 💰 Nova receita ─────────────────────────────── -->
<div id="modalFeReceita" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:560px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="feRecTitulo">💰 Nova receita</span>
      <button onclick="feFechar('modalFeReceita')" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <input type="hidden" id="feRecId">
        <div class="form-group"><label>Data (competência) <span style="color:var(--red)">*</span></label><input type="date" id="feRecData"></div>
        <div class="form-group"><label>Tipo</label><select id="feRecCategoria" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"></select></div>
        <div class="form-group" style="grid-column:1/-1"><label>Descrição <span style="color:var(--red)">*</span></label><input type="text" id="feRecDesc" maxlength="300" placeholder="Ex: Síndico — dezembro"></div>
        <div class="form-group"><label>Cliente</label><input type="text" id="feRecCliente" maxlength="150" placeholder="Nome do cliente"></div>
        <div class="form-group"><label>Condomínio (opcional)</label><select id="feRecCond" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"></select></div>
        <div class="form-group"><label>Valor (R$) <span style="color:var(--red)">*</span></label><input type="number" id="feRecValor" step="0.01" min="0.01"></div>
        <div class="form-group"><label>Nota fiscal</label><input type="text" id="feRecNF" maxlength="100"></div>
        <div class="form-group"><label>Situação</label><select id="feRecStatus" onchange="feRecTogglePag()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"><option value="pendente">A receber</option><option value="recebido">Recebido</option><option value="cancelado">Cancelado</option></select></div>
        <div class="form-group" id="fgFeRecEm"><label>Recebido em</label><input type="date" id="feRecRecebidoEm"></div>
        <div class="form-group" id="fgFeRecValor"><label>Valor recebido (R$)</label><input type="number" id="feRecValorRecebido" step="0.01" min="0" placeholder="Vazio = valor cheio"></div>
        <div class="form-group" id="fgFeRecForma"><label>Forma</label><select id="feRecForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"><option value="">— Selecione —</option><option>PIX</option><option>Boleto</option><option>Transferência</option><option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option></select></div>
        <div class="form-group" style="grid-column:1/-1"><label>Observação</label><textarea id="feRecObs" rows="2" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="feFechar('modalFeReceita')">Cancelar</button>
        <button class="btn btn-primary" onclick="feSalvarReceita()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: 🔁 Novo recorrente ─────────────────────────────── -->
<div id="modalFeRecorrente" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:560px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="feRecorTitulo">🔁 Novo recorrente</span>
      <button onclick="feFechar('modalFeRecorrente')" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <input type="hidden" id="feRecorId">
        <div class="form-group"><label>É um</label><select id="feRecorTipo" onchange="feRecorTipoChange()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"><option value="custo">Custo</option><option value="receita">Receita</option></select></div>
        <div class="form-group"><label>Categoria</label><select id="feRecorCategoria" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"></select></div>
        <div class="form-group" style="grid-column:1/-1"><label>Descrição <span style="color:var(--red)">*</span></label><input type="text" id="feRecorDesc" maxlength="300" placeholder="Ex: Contabilidade ContaÁgil"></div>
        <div class="form-group"><label>Valor mensal (R$) <span style="color:var(--red)">*</span></label><input type="number" id="feRecorValor" step="0.01" min="0.01"></div>
        <div class="form-group"><label>Dia do vencimento</label><input type="number" id="feRecorDia" min="1" max="31" value="10"></div>
        <div class="form-group" id="fgFeRecorFornec"><label>Fornecedor</label><input type="text" id="feRecorFornec" maxlength="200"></div>
        <div class="form-group" id="fgFeRecorCliente" style="display:none"><label>Cliente</label><input type="text" id="feRecorCliente" maxlength="150"></div>
        <div class="form-group"><label>Condomínio (opcional)</label><select id="feRecorCond" onchange="feRecorRateioToggle()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"></select></div>
        <div class="form-group"><label>A partir de</label><input type="month" id="feRecorInicio"></div>
        <div class="form-group"><label>Até (opcional)</label><input type="month" id="feRecorFim"></div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem"><input type="checkbox" id="feRecorAtivo" checked style="width:auto"><label for="feRecorAtivo" style="margin:0">Ativo</label></div>
        <div class="form-group" id="fgFeRecorRateio" style="grid-column:1/-1">
          <label style="display:flex;align-items:center;gap:.5rem;margin:0"><input type="checkbox" id="feRecorRateio" style="width:auto" onchange="finRateioToggle('feRecorRateio','feRecorRateioConds')"> Ratear entre condomínios (custo por condomínio na Lucratividade)</label>
          <div id="feRecorRateioConds" style="display:none;margin-top:.4rem"></div>
        </div>
        <div class="form-group" style="grid-column:1/-1;display:flex;align-items:center;gap:.5rem"><input type="checkbox" id="feRecorFds" checked style="width:auto"><label for="feRecorFds" style="margin:0">Se o dia cair no sábado ou domingo, antecipar para a sexta-feira</label></div>
        <div class="form-group" style="grid-column:1/-1"><label>Observação</label><textarea id="feRecorObs" rows="2" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="feFechar('modalFeRecorrente')">Cancelar</button>
        <button class="btn btn-primary" onclick="feSalvarRecorrente()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: 🏦 Lançamento de caixa ─────────────────────────────── -->
<div id="modalFeCaixa" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:500px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="feCxTitulo">🏦 Lançamento de caixa</span>
      <button onclick="feFechar('modalFeCaixa')" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <input type="hidden" id="feCxId">
        <div class="form-group"><label>Data <span style="color:var(--red)">*</span></label><input type="date" id="feCxData"></div>
        <div class="form-group"><label>Tipo de lançamento</label><select id="feCxCategoria" onchange="feCxCategoriaChange()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"></select></div>
        <div class="form-group"><label>Entrada ou saída</label><select id="feCxTipo" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%"><option value="entrada">Entrada</option><option value="saida">Saída</option></select></div>
        <div class="form-group"><label>Valor (R$) <span style="color:var(--red)">*</span></label><input type="number" id="feCxValor" step="0.01" min="0.01"></div>
        <div class="form-group" style="grid-column:1/-1"><label>Descrição</label><input type="text" id="feCxDesc" maxlength="300" placeholder="Ex: Aporte do sócio para cobrir o mês"></div>
        <div class="form-group" style="grid-column:1/-1"><label>Observação</label><textarea id="feCxObs" rows="2" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical" placeholder="Ex: Pix da conta pessoal, comprovante enviado à contabilidade"></textarea></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="feFechar('modalFeCaixa')">Cancelar</button>
        <button class="btn btn-primary" onclick="feSalvarCaixa()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Cancelar contrato ─────────────────────────────── -->
<div id="modalCancelarContrato" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:480px;margin:1rem;overflow:hidden">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <span style="font-weight:700;font-size:.9rem">🚫 Cancelar contrato</span>
      <button onclick="document.getElementById('modalCancelarContrato').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem">
      <input type="hidden" id="cancContratoId">
      <div style="font-weight:600;margin-bottom:.4rem" id="cancContratoNome"></div>
      <div style="font-size:.75rem;color:var(--txt3);margin-bottom:.9rem">O cadastro, os equipamentos e o histórico continuam. Só param as cobranças depois do último mês cobrado.</div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group"><label>Data do cancelamento</label><input type="date" id="cancContratoData"></div>
        <div class="form-group"><label>Último mês cobrado</label><input type="month" id="cancContratoUltima"></div>
        <div class="form-group" style="grid-column:1/-1"><label>Motivo (opcional)</label><textarea id="cancContratoMotivo" rows="2" maxlength="500" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="document.getElementById('modalCancelarContrato').style.display='none'">Voltar</button>
        <button class="btn btn-primary" style="background:var(--red);border-color:var(--red)" onclick="confirmarCancelarContrato()">Cancelar contrato</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Formulário de Serviço / OS ─────────────────────────────── -->
<div id="modalFinServico" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finServTitulo">🔧 Nova Ordem de Serviço</span>
      <button onclick="fecharFinServico()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <input type="hidden" id="finServId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group">
          <label>Condomínio <span style="color:var(--red)">*</span></label>
          <select id="finServCondominio" onchange="finServCarregarSistemas()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Sistema</label>
          <select id="finServSistema" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Opcional —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Tipo</label>
          <select id="finServTipo" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="preventiva">Preventiva</option>
            <option value="corretiva">Corretiva</option>
            <option value="instalacao">Instalação</option>
            <option value="calibracao">Calibração</option>
            <option value="vistoria">Vistoria</option>
            <option value="outros" selected>Outros</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select id="finServStatus" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="agendado" selected>Agendado</option>
            <option value="em_andamento">Em andamento</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group">
          <label>Data abertura <span style="color:var(--red)">*</span></label>
          <input type="date" id="finServDataAb">
        </div>
        <div class="form-group">
          <label>Data execução</label>
          <input type="date" id="finServDataEx">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Técnico responsável</label>
          <input type="text" id="finServTecnico" placeholder="Nome do técnico">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Descrição / Problema <span style="color:var(--red)">*</span></label>
          <textarea id="finServDesc" rows="2" placeholder="Descreva o serviço ou problema relatado" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Solução / O que foi feito</label>
          <textarea id="finServSolucao" rows="2" placeholder="Descreva a solução aplicada (preencher ao concluir)" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
        <div class="form-group">
          <label>Valor do serviço (R$)</label>
          <input type="number" id="finServValor" step="0.01" min="0" placeholder="0,00 (opcional)">
        </div>
        <div class="form-group">
          <label>Status pagamento</label>
          <select id="finServStatusPag" onchange="finServTogglePag()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="pendente" selected>Pendente</option>
            <option value="pago">Pago</option>
            <option value="isento">Isento</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group" id="fgServPagoEm">
          <label>Data do pagamento</label>
          <input type="date" id="finServPagoEm">
        </div>
        <div class="form-group" id="fgServValorPago">
          <label>Valor pago (R$)</label>
          <input type="number" id="finServValorPago" step="0.01" min="0" placeholder="Deixe vazio p/ valor igual">
        </div>
        <div class="form-group" style="grid-column:1/-1" id="fgServForma">
          <label>Forma de pagamento</label>
          <select id="finServForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <textarea id="finServObs" rows="2" placeholder="Opcional" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinServico()">Cancelar</button>
        <button class="btn btn-primary" onclick="salvarFinServico()">Salvar</button>
      </div>
    </div>
  </div>
</div>


<!-- ── MODAL QR CODE BOMBA (R11) ──────────────────────────────────────────── -->
<div class="modal-bg" id="modalBombaQR">
  <div class="modal" style="max-width:380px;text-align:center">
    <div class="modal-header">
      <span id="qrModalTitulo">QR Code da Bomba</span>
      <button class="modal-close" onclick="closeModal('modalBombaQR')">✕</button>
    </div>
    <div style="font-size:.75rem;color:var(--txt2);margin-bottom:1rem">Escaneie para acessar a ficha completa do equipamento, incluindo dados técnicos e histórico de manutenções.</div>
    <div id="qrCodeWrap" style="display:flex;justify-content:center;align-items:center;min-height:200px">
      <span class="spinner"></span>
    </div>
    <div style="margin-top:.85rem;display:flex;gap:.5rem;justify-content:center">
      <button class="btn btn-outline" style="font-size:.75rem" onclick="copyQrUrl()">📋 Copiar Link</button>
      <button class="btn btn-outline" style="font-size:.75rem" onclick="printQR()">🖨 Imprimir</button>
      <button class="btn btn-danger" style="font-size:.75rem" onclick="closeModal('modalBombaQR')">Fechar</button>
    </div>
    <input type="hidden" id="qrUrl">
  </div>
</div>

<!-- Modal: novo item de composição (proposta comercial) -->
<div class="modal-bg" id="modalPropItem">
  <div class="modal" style="max-width:520px">
    <h3>Novo item de composição</h3>
    <div style="display:grid;gap:.65rem;font-size:.85rem">
      <div class="form-group" style="margin:0">
        <label>Código interno <span style="color:var(--txt3);font-weight:400">(a-z, _, sem espaços)</span></label>
        <input type="text" id="propNewCodigo" placeholder="ex: sensor_nivel">
      </div>
      <div class="form-group" style="margin:0">
        <label>Nome na proposta</label>
        <input type="text" id="propNewNome" placeholder="Ex.: Sensor de nível">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
        <div class="form-group" style="margin:0">
          <label>Tipo de linha</label>
          <select id="propNewTipoLinha"><option value="produto">Produto</option><option value="servico">Serviço</option><option value="despesa">Despesa</option></select>
        </div>
        <div class="form-group" style="margin:0">
          <label>Obrigatoriedade</label>
          <select id="propNewObrig"><option value="obrigatorio">Obrigatório</option><option value="opcional">Opcional</option><option value="condicional">Condicional</option></select>
        </div>
      </div>
      <div class="form-group" style="margin:0">
        <label>Condição / regra de quantidade</label>
        <select id="propNewCond">
          <option value="sempre">Sempre (qtd fixa)</option>
          <option value="se_nao_possui_medidor_compativel">Se não tem hidrômetro compatível</option>
          <option value="se_possui_medidor_compativel">Se tem hidrômetro compatível</option>
          <option value="por_unidade">Quantidade = unidades</option>
          <option value="por_torre">Quantidade = torres</option>
          <option value="por_complexidade_mao_obra">Mão de obra por complexidade</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Grupo (opcional)</label>
        <select id="propNewGrupo"><option value="">— Sem grupo —</option></select>
      </div>
    </div>
    <div style="display:flex;gap:.5rem;justify-content:flex-end;margin-top:1rem">
      <button type="button" class="btn btn-danger" onclick="closeModal('modalPropItem')">Cancelar</button>
      <button type="button" class="btn btn-primary" onclick="propSalvarNovoItem()">Criar item</button>
    </div>
  </div>
</div>

