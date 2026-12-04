<!-- Modal: teste de conectividade -->
<div class="modal fade lte-modal lte-rede-submodal" id="modalRedeTeste" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-plug"></i></span>
          <div>
            <h5 class="modal-title mb-0">Teste de conectividade</h5>
            <div class="small" style="color:var(--txt3)" id="redeTesteNome">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="lte-rede-panel__hint mb-3">
          Verifica ping via VPN, resposta SNMP e status da interface WAN configurada.
          <i class="bi bi-question-circle lte-help" title="O teste consulta o MikroTik pelo IP VPN: primeiro faz ping (latência/perda), depois SNMP (uptime, CPU) e lê o estado da interface WAN informada no cadastro."></i>
        </p>
        <div id="redeTesteBody" class="lte-rede-test-body"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     MODAL — Cadastro/Edição de Dispositivo de Rede (AdminLTE)
════════════════════════════════════════════════════════════════════════ -->
<div class="modal fade lte-modal" id="modalRede" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-router"></i></span>
          <div>
            <h5 class="modal-title mb-0" id="modalRedeTitulo">Dispositivo de rede</h5>
            <div class="small" style="color:var(--txt3)" id="modalRedeSub">MikroTik — monitoramento SNMP via VPN</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="redeId">

        <div class="lte-sec"><i class="bi bi-link-45deg"></i> Vínculo &amp; identificação</div>
        <div class="lte-rede-block">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Sistemas vinculados <i class="bi bi-question-circle lte-help" title="Condomínios/sistemas Monitron cujos alertas de WAN e métricas de rede serão monitorados por este MikroTik. Um sistema só pode estar vinculado a um dispositivo por vez."></i></label>
              <div class="lte-rede-sis-list" id="redeSistemasLista">
                <span class="lte-rede-sis-empty">Carregando sistemas…</span>
              </div>
              <div class="form-text">Marque os sistemas que este roteador atende.</div>
            </div>
            <div class="col-12">
              <label class="form-label" for="redeNome">Nome do dispositivo <i class="bi bi-question-circle lte-help" title="Identificação amigável exibida no painel de rede (ex.: nome do condomínio ou local do equipamento)."></i></label>
              <div class="input-group lte-rede-nome-group">
                <span class="input-group-text"><i class="bi bi-hdd-network"></i></span>
                <input id="redeNome" type="text" class="form-control" placeholder="Ex: MikroTik Condomínio Villas Boas">
                <label class="input-group-text lte-rede-ativo-addon" for="redeAtivo" title="Monitoramento ativo: quando desligado, o dispositivo deixa de ser consultado via SNMP e não dispara alertas de WAN offline.">
                  <span class="lte-rede-ativo-addon__lbl">Ativo</span>
                  <span class="form-check form-switch lte-rede-ativo-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="redeAtivo" checked aria-label="Monitoramento ativo">
                  </span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="lte-sec"><i class="bi bi-broadcast"></i> Monitoramento SNMP / VPN</div>
        <div class="lte-rede-block lte-rede-snmp-row">
          <div class="row g-3 mb-0">
          <div class="col-md-6">
            <label class="form-label">IP VPN <i class="bi bi-question-circle lte-help" title="Endereço IP do MikroTik na rede VPN AquaIOT (WireGuard/OpenVPN). Usado para consultas SNMP, testes de ping e alertas de conectividade."></i></label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
              <input id="redeIpVpn" type="text" class="form-control font-monospace" placeholder="10.8.0.x">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Interface WAN <i class="bi bi-question-circle lte-help" title="Nome da interface RouterOS conectada à internet (ex.: ether1, sfp1, pppoe-out1). Usada para status online/offline e throughput da WAN."></i></label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-ethernet"></i></span>
              <input id="redeWanInterface" type="text" class="form-control font-monospace" placeholder="ether1">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Community SNMP <i class="bi bi-question-circle lte-help" title="String de autenticação SNMP v2c configurada no MikroTik (IP → SNMP). Deve coincidir exatamente com a community habilitada no roteador."></i></label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-key"></i></span>
              <input id="redeSnmpCommunity" type="text" class="form-control font-monospace" placeholder="public">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Porta SNMP <i class="bi bi-question-circle lte-help" title="Porta UDP do serviço SNMP no roteador. Padrão: 161. Altere apenas se o MikroTik usar porta customizada."></i></label>
            <input id="redeSnmpPort" type="number" class="form-control font-monospace" placeholder="161">
          </div>
          </div>
        </div>

        <details class="lte-rede-panel lte-rede-panel--spaced" id="redeDetalhesAcesso">
          <summary><i class="bi bi-journal-text me-1"></i> Informações de acesso do cliente</summary>
          <div class="lte-rede-panel__body">
            <p class="lte-rede-panel__hint">Anotações internas para suporte e manutenção. <strong>Não são usadas</strong> pelo monitoramento automático.</p>

            <div class="lte-sec"><i class="bi bi-pc-display"></i> Acesso remoto (Winbox / WebFig)</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">IP de acesso <i class="bi bi-question-circle lte-help" title="IP ou hostname para acesso remoto ao MikroTik (Winbox/WebFig). Referência para a equipe de suporte."></i></label>
                <input id="redeAcessoIp" type="text" class="form-control font-monospace" placeholder="192.168.1.1" autocomplete="off">
              </div>
              <div class="col-md-6">
                <label class="form-label">Porta <i class="bi bi-question-circle lte-help" title="Porta de acesso: Winbox usa 8291; WebFig usa 80 (HTTP) ou 443 (HTTPS)."></i></label>
                <input id="redeAcessoPorta" type="text" class="form-control font-monospace" placeholder="8291 / 80">
              </div>
              <div class="col-md-6">
                <label class="form-label">Usuário <i class="bi bi-question-circle lte-help" title="Usuário administrador anotado para acesso manual ao roteador."></i></label>
                <input id="redeAcessoUser" type="text" class="form-control" placeholder="admin" autocomplete="off">
              </div>
              <div class="col-md-6">
                <label class="form-label">Senha <i class="bi bi-question-circle lte-help" title="Senha de acesso anotada para referência da equipe. Armazenada apenas para consulta interna."></i></label>
                <input id="redeAcessoPass" type="text" class="form-control" placeholder="••••••••" autocomplete="off">
              </div>
            </div>

            <div class="lte-sec"><i class="bi bi-wifi"></i> Rede IoT (sensores Monitron)</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">SSID IoT <i class="bi bi-question-circle lte-help" title="Nome da rede Wi-Fi dedicada aos sensores Monitron instalados no condomínio."></i></label>
                <input id="redeIotSsid" type="text" class="form-control" placeholder="AquaIOT_IoT">
              </div>
              <div class="col-md-6">
                <label class="form-label">Senha IoT <i class="bi bi-question-circle lte-help" title="Senha da rede IoT — anotação interna para instalações e suporte."></i></label>
                <input id="redeIotPass" type="text" class="form-control" placeholder="senha da rede IoT" autocomplete="off">
              </div>
            </div>

            <div class="lte-sec"><i class="bi bi-house-wifi"></i> WiFi do condomínio</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">SSID <i class="bi bi-question-circle lte-help" title="Nome da rede Wi-Fi principal do condomínio (referência para visitas técnicas)."></i></label>
                <input id="redeWifiSsid" type="text" class="form-control" placeholder="Nome da rede WiFi">
              </div>
              <div class="col-md-6">
                <label class="form-label">Senha <i class="bi bi-question-circle lte-help" title="Senha do Wi-Fi do condomínio — anotação interna."></i></label>
                <input id="redeWifiPass" type="text" class="form-control" placeholder="senha do WiFi" autocomplete="off">
              </div>
              <div class="col-12">
                <label class="form-label">Observações / acesso físico <i class="bi bi-question-circle lte-help" title="Localização do rack, contato do zelador, CPE na cobertura, restrições de horário, etc."></i></label>
                <textarea id="redeObsGeral" rows="3" class="form-control" placeholder="Ex: Rack no subsolo sala elétrica, chave com zelador. CPE na cobertura…"></textarea>
              </div>
            </div>
          </div>
        </details>

        <details class="lte-rede-panel mt-3">
          <summary><i class="bi bi-cloud-arrow-down me-1"></i> RouterOS REST API — backup/restore <span class="badge text-bg-secondary ms-1" style="font-size:.62rem">opcional</span></summary>
          <div class="lte-rede-panel__body">
            <p class="lte-rede-panel__hint">Necessário para criar e restaurar backups de configuração via REST API. Use um usuário com permissão <em>read</em> (backup) ou <em>write</em> (restauração).</p>
            <div class="row g-3">
              <div class="col-md-5">
                <label class="form-label">Usuário API <i class="bi bi-question-circle lte-help" title="Usuário RouterOS com acesso à REST API (Services → www ou www-ssl habilitado)."></i></label>
                <input id="redeRosUser" type="text" class="form-control" placeholder="admin" autocomplete="off">
              </div>
              <div class="col-md-5">
                <label class="form-label">Senha API <i class="bi bi-question-circle lte-help" title="Senha do usuário REST. Ao editar, deixe em branco para manter a senha atual."></i> <span id="redeRosPassHint" class="text-muted fw-normal" style="font-size:.68rem;display:none">(em branco = manter)</span></label>
                <input id="redeRosPass" type="password" class="form-control" placeholder="••••••••" autocomplete="new-password">
              </div>
              <div class="col-md-2">
                <label class="form-label">Porta HTTP <i class="bi bi-question-circle lte-help" title="Porta do serviço www/www-ssl no MikroTik para chamadas REST (padrão 80 ou 443)."></i></label>
                <input id="redeRosPort" type="number" class="form-control" placeholder="80" value="80">
              </div>
            </div>
          </div>
        </details>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" onclick="salvarDispositivo()"><i class="bi bi-check-lg me-1"></i>Salvar dispositivo</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal: lista de backups do dispositivo -->
<div class="modal fade lte-modal lte-rede-submodal" id="modalBackups" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2 me-auto min-w-0">
          <span class="lte-modal-icon"><i class="bi bi-cloud-arrow-down"></i></span>
          <div class="min-w-0">
            <h5 class="modal-title mb-0">Backups RouterOS</h5>
            <div class="small text-truncate" style="color:var(--txt3)" id="bkpDispNome">—</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <p class="lte-rede-panel__hint mb-0">
            Snapshots da configuração MikroTik via REST API.
            <i class="bi bi-question-circle lte-help" title="Requer credenciais REST API no cadastro do dispositivo. Cada backup armazena seções selecionadas (DNS, SNMP, rotas, etc.) para consulta ou restauração parcial."></i>
          </p>
          <button type="button" class="btn btn-sm btn-primary flex-shrink-0" id="btnCriarBackup" onclick="criarBackup()">
            <i class="bi bi-plus-lg me-1"></i>Criar backup
          </button>
        </div>
        <div id="bkpBody"></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: detalhes / restauração de backup -->
<div class="modal fade lte-modal lte-rede-submodal" id="modalBkpDetalhe" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2 min-w-0">
          <span class="lte-modal-icon"><i class="bi bi-file-earmark-code"></i></span>
          <div class="min-w-0">
            <h5 class="modal-title mb-0 text-truncate" id="bkpDetalheTitulo">Detalhes do backup</h5>
            <div class="small" style="color:var(--txt3)">Conteúdo coletado e opções de restauração</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body" id="bkpDetalheBody"></div>
      <div class="modal-footer" id="bkpDetalheFooter">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>
