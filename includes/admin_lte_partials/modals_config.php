<div class="modal fade lte-modal" id="modalConfig" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-gear"></i></span>
          <div><h5 class="modal-title mb-0">⚙️ Editar Configuração — <span id="cfgSisNome" style="color:var(--cyan)">...</span></h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<!-- Tabs -->
    <ul class="nav nav-pills nav-sm flex-wrap gap-1 mb-3 lte-cfg-nav" role="tablist">
      <li class="nav-item"><button type="button" class="nav-link cfg-tab-btn active" onclick="switchCfgTab('reservatorios',this)">🏗️ Reservatórios</button></li>
      <li class="nav-item"><button type="button" class="nav-link cfg-tab-btn" onclick="switchCfgTab('bombas',this)">⚙️ Bombas</button></li>
      <li class="nav-item"><button type="button" class="nav-link cfg-tab-btn" onclick="switchCfgTab('calibracao',this)">🎯 Calibração</button></li>
      <li class="nav-item"><button type="button" class="nav-link cfg-tab-btn" onclick="switchCfgTab('manutencao_cfg',this)">🔧 Manutenção</button></li>
    </ul>

    <!-- Tab: Reservatórios -->
    <div class="cfg-tab-content" id="cfgtab-reservatorios">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem">
        <div>
          <div class="lte-form-section-title">🏗️ Reservatório Superior</div>
          <div class="row g-3" style="grid-template-columns:1fr 1fr">
            <div class="mb-3"><label class="form-label">Nível Máx (%)</label><input class="form-control form-control-sm" id="cfg_sup_max" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Nível Mín (%)</label><input class="form-control form-control-sm" id="cfg_sup_min" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Alarme (%)</label><input class="form-control form-control-sm" id="cfg_sup_alarme" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Tipo (0=Caixa 1=Cil.)</label><input class="form-control form-control-sm" id="cfg_sup_tipo" type="number" min="0" max="1"></div>
            <div class="mb-3"><label class="form-label">Raio/Lado A (cm)</label><input class="form-control form-control-sm" id="cfg_sup_raio" type="number" min="0"></div>
            <div class="mb-3"><label class="form-label">Lado B (cm)</label><input class="form-control form-control-sm" id="cfg_sup_ladob" type="number" min="0"></div>
            <div class="mb-3"><label class="form-label">Profundidade (cm)</label><input class="form-control form-control-sm" id="cfg_sup_prof" type="number" min="0"></div>
          </div>
        </div>
        <div>
          <div class="lte-form-section-title">🏗️ Reservatório Inferior</div>
          <div class="row g-3" style="grid-template-columns:1fr 1fr">
            <div class="mb-3"><label class="form-label">Nível Máx (%)</label><input class="form-control form-control-sm" id="cfg_inf_max" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Nível Mín (%)</label><input class="form-control form-control-sm" id="cfg_inf_min" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Alarme (%)</label><input class="form-control form-control-sm" id="cfg_inf_alarme" type="number" min="0" max="100"></div>
            <div class="mb-3"><label class="form-label">Tipo (0=Caixa 1=Cil.)</label><input class="form-control form-control-sm" id="cfg_inf_tipo" type="number" min="0" max="1"></div>
            <div class="mb-3"><label class="form-label">Raio/Lado A (cm)</label><input class="form-control form-control-sm" id="cfg_inf_raio" type="number" min="0"></div>
            <div class="mb-3"><label class="form-label">Lado B (cm)</label><input class="form-control form-control-sm" id="cfg_inf_ladob" type="number" min="0"></div>
            <div class="mb-3"><label class="form-label">Profundidade (cm)</label><input class="form-control form-control-sm" id="cfg_inf_prof" type="number" min="0"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tab: Bombas & Sistema -->
    <div class="cfg-tab-content" id="cfgtab-bombas" style="display:none">
      <div class="lte-form-section-title">⚙️ Bombas Habilitadas</div>
      <div class="row g-3">
        <div class="mb-3"><label class="form-label">Bomba 1</label><select class="form-select form-select-sm" id="cfg_bomba1"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="mb-3"><label class="form-label">Bomba 2</label><select class="form-select form-select-sm" id="cfg_bomba2"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="mb-3"><label class="form-label">Bomba 3</label><select class="form-select form-select-sm" id="cfg_bomba3"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="mb-3"><label class="form-label">Intervalo envio status (min)</label><input class="form-control form-control-sm" id="cfg_intervalo" type="number" min="1" max="60"></div>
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
            <input class="form-control form-control-sm" id="calib_sup_ptzero" type="number" placeholder="10" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input class="form-control form-control-sm" id="calib_sup_zero" type="number" placeholder="865" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('sup','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input class="form-control form-control-sm" id="calib_sup_pt" type="number" placeholder="27" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input class="form-control form-control-sm" id="calib_sup_val" type="number" placeholder="995" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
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
            <input class="form-control form-control-sm" id="calib_inf_ptzero" type="number" placeholder="15" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input class="form-control form-control-sm" id="calib_inf_zero" type="number" placeholder="685" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('inf','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input class="form-control form-control-sm" id="calib_inf_pt" type="number" placeholder="55" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input class="form-control form-control-sm" id="calib_inf_val" type="number" placeholder="1226" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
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
      <div class="row g-3" style="grid-template-columns:1fr 1fr">
        <div class="mb-3"><label class="form-label">Período Bomba 1 (meses)</label><input class="form-control form-control-sm" id="cfg_manut_b1" type="number" min="0" placeholder="0"></div>
        <div class="mb-3"><label class="form-label">Período Bomba 2 (meses)</label><input class="form-control form-control-sm" id="cfg_manut_b2" type="number" min="0" placeholder="0"></div>
        <div class="mb-3"><label class="form-label">Período Bomba 3 (meses)</label><input class="form-control form-control-sm" id="cfg_manut_b3" type="number" min="0" placeholder="0"></div>
        <div class="mb-3"><label class="form-label">Período Bomba 4 (meses)</label><input class="form-control form-control-sm" id="cfg_manut_b4" type="number" min="0" placeholder="0"></div>
        <div class="mb-3"><label class="form-label">Período Caixa d'Água (meses)</label><input class="form-control form-control-sm" id="cfg_manut_cx" type="number" min="0" placeholder="0"></div>
      </div>
    </div>

    </div>

      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="previewConfig()" title="Visualizar o JSON exato que será enviado ao dispositivo antes de salvar"><i class="bi bi-code-slash me-1"></i>Preview JSON</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarConfig" onclick="salvarConfig()"><i class="bi bi-check-lg me-1"></i>Salvar configuração</button>
      </div>
      <input type="hidden" id="cfg_codigo">
      <input type="hidden" id="cfg_full_json">
      <input type="hidden" id="cfg_calib_json">
    </div>
  </div>
</div>


<!-- MODAL PREVIEW JSON -->
<div class="modal fade lte-modal" id="modalPreviewJson" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-code-slash"></i></span>
          <div><h5 class="modal-title mb-0">Preview do payload</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div style="margin-bottom:.8rem;padding:.6rem .9rem;background:rgba(255,170,0,.08);border:1px solid rgba(255,170,0,.25);border-radius:8px;font-size:.78rem;color:var(--amber,#ffa500)">
      ⚠️ Verifique o JSON abaixo antes de confirmar. Este é o payload <strong>exato</strong> que será enviado ao Monitron via <code>/config/update</code>. A calibração deve sempre estar presente.
    </div>
    <div style="position:relative">
      <pre id="previewJsonContent" style="background:var(--bg2,#0d1b2a);border:1px solid var(--bdr,#1a3a5c);border-radius:8px;padding:1rem;font-size:.72rem;line-height:1.5;overflow:auto;max-height:55vh;color:var(--cyan,#00cfff);white-space:pre-wrap;word-break:break-all"></pre>
      <button onclick="copiarPreviewJson()" style="position:absolute;top:.5rem;right:.5rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);color:var(--cyan,#00cfff);border-radius:6px;padding:.25rem .6rem;font-size:.72rem;cursor:pointer" title="Copiar JSON">📋 Copiar</button>
    </div>
    <div id="previewJsonValidacao" style="margin-top:.6rem;font-size:.78rem"></div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button class="btn btn-danger" onclick="_payloadConfirmado=null;closeModal('modalPreviewJson')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnConfirmarEnvio" onclick="confirmarEnvioConfig()">✅ Confirmar e Salvar</button>
    </div>
    </div>
  </div>
</div>


<!-- MODAL BACKUP -->
<div class="modal fade lte-modal" id="modalBackup" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-archive"></i></span>
          <div><h5 class="modal-title mb-0">💾 Salvar Backup — <span id="backupSisNome" style="color:var(--cyan)">...</span></h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label" for="backup_nome">Nome do backup *</label>
          <input class="form-control form-control-sm" id="backup_nome" placeholder="Ex: Configuração inicial, Pré-ajuste bomba...">
          <div class="form-text">Escolha um nome para identificar este backup.</div>
        </div>
        <input type="hidden" id="backup_codigo">
        <input type="hidden" id="backup_sis_nome">
        <input type="hidden" id="backup_local_nome">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarBackup" onclick="salvarBackup()"><i class="bi bi-archive me-1"></i>Salvar backup</button>
      </div>
    </div>
  </div>
</div>


<!-- MODAL RESTORE -->
<div class="modal fade lte-modal" id="modalRestore" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
          <div><h5 class="modal-title mb-0">♻️ Restaurar Backup — <span id="restoreSisNome" style="color:var(--cyan)">...</span></h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="small text-secondary mb-3">Selecione um backup para restaurar a configuração do sistema:</p>
        <div id="restoreList" class="lte-restore-list">
          <div class="empty"><span class="spinner"></span> Carregando...</div>
        </div>
        <input type="hidden" id="restore_codigo">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>


<!-- MODAL ALERTAS CONFIGURÁVEIS — conteúdo movido para modalSistemaConfig -->
