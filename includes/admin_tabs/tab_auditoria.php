    <div class="tab-content" id="tab-auditoria">
      <div class="page-header">
        <div>
          <div class="page-title">Log de Auditoria</div>
          <div class="page-sub">Quem fez o quê, quando e de onde — clique numa linha para ver o antes/depois</div>
        </div>
        <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
          <input id="auditFiltro" type="text" placeholder="Pessoa, ação ou alvo..." style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none;width:190px">
          <select id="auditResultado" onchange="loadAuditoria(0)" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os resultados</option>
            <option value="ok">OK</option>
            <option value="falhou">Falhou</option>
            <option value="negado">Negado</option>
          </select>
          <input id="auditDe" type="date" onchange="loadAuditoria(0)" title="De" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <input id="auditAte" type="date" onchange="loadAuditoria(0)" title="Até" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <button class="btn btn-secondary" onclick="loadAuditoria()">↺ Atualizar</button>
        </div>
      </div>
      <div class="panel">
        <div id="auditoriaGrid"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
        <div id="auditoriaNav" style="display:flex;align-items:center;gap:.7rem;margin-top:.8rem;font-size:.75rem;color:var(--txt3)"></div>
      </div>
    </div>

    <!-- ── ABA REDE ───────────────────────────────────────────────────────── -->
