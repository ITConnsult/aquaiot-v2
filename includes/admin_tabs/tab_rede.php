    <div class="tab-content" id="tab-rede">
      <div class="page-header">
        <div>
          <div class="page-title">Monitoramento de Rede</div>
          <div class="page-sub">MikroTik via SNMP/VPN &mdash; status e métricas por condomínio</div>
        </div>
        <button class="btn btn-primary" onclick="openModalRede(0)">+ Adicionar dispositivo</button>
      </div>

      <!-- Grid de cards de dispositivos -->
      <div id="redeGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1rem;margin-bottom:1.5rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0">Carregando...</div>
      </div>
    </div>

    <!-- ── ABA CONTRATOS ──────────────────────────────────────────────────── -->
