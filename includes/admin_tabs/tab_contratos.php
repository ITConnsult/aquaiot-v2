    <div class="tab-content" id="tab-contratos">
      <div class="page-header">
        <div>
          <div class="page-title">Contratos / Condomínios</div>
          <div class="page-sub">Gerencie condomínios, contratos e equipamentos vinculados</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeContratos">— condomínios</span>
          <button class="btn btn-primary" onclick="openCond(0)">＋ Novo Condomínio</button>
        </div>
      </div>
      <div class="panel">
        <div id="tabelaContratos"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
      </div>

      <!-- Calendário de Vencimentos (A7) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
          <div>
            <div style="font-weight:700;font-size:.9rem">📅 Calendário de Vencimentos</div>
            <div style="font-size:.72rem;color:var(--txt3)">Contratos, manutenções e cobranças nos próximos 90 dias</div>
          </div>
          <button class="btn btn-outline" style="font-size:.78rem" onclick="loadCalendarioVenc()">🔄 Atualizar</button>
        </div>
        <div id="calendarioVencContent"><div style="font-size:.8rem;color:var(--txt3);padding:.5rem 0">Clique em Atualizar para carregar.</div></div>
      </div>

      <!-- Reajuste em Lote (A11) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="font-weight:700;font-size:.9rem;margin-bottom:.3rem">📈 Reajuste em Lote</div>
        <div style="font-size:.72rem;color:var(--txt3);margin-bottom:1rem">Aplique um percentual de reajuste à mensalidade de múltiplos condomínios de uma vez</div>
        <div style="display:flex;gap:.8rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem">
          <div class="form-group" style="margin:0;min-width:180px">
            <label style="font-size:.75rem">Percentual de Reajuste (%)</label>
            <input type="number" id="reajustePerc" step="0.01" min="-50" max="200" placeholder="Ex: 5.50" style="font-size:.85rem">
          </div>
          <button class="btn btn-outline" onclick="previewReajuste()">🔍 Preview</button>
          <button class="btn btn-primary" id="btnAplicarReajuste" onclick="aplicarReajuste()" disabled>✅ Aplicar</button>
        </div>
        <div id="reajusteListaContratos" style="margin-bottom:.8rem;font-size:.8rem;color:var(--txt3)">Carregue os contratos acima para selecionar.</div>
        <div id="reajustePreviewResult" style="display:none;background:var(--bg3);border:1px solid var(--rim);border-radius:8px;padding:.8rem;font-size:.8rem;margin-top:.5rem"></div>
      </div>
    </div>

    <!-- ── ABA CHAMADOS (A6 + A10 SLA) ──────────────────────────────────── -->
