    <div class="tab-content" id="tab-chamados">
      <div class="page-header">
        <div>
          <div class="page-title">Chamados</div>
          <div class="page-sub">Suporte interno entre síndico e administradora</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeChamados">—</span>
        </div>
      </div>

      <!-- KPIs SLA (A10) -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.8rem;margin-bottom:1.2rem" id="chamadosKpis">
        <div class="kpi-card"><div class="kpi-label">Abertos</div><div class="kpi-val" id="kpiChamAberto">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Em andamento</div><div class="kpi-val" id="kpiChamAndamento">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Aguardando</div><div class="kpi-val" id="kpiChamAguardando">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Urgentes</div><div class="kpi-val" id="kpiChamUrgente" style="color:var(--red)">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Tempo Médio (h)</div><div class="kpi-val" id="kpiChamTempo">—</div></div>
      </div>

      <!-- Filtros -->
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:1rem">
        <select id="chamFiltroStatus" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Todos os status</option>
          <option value="aberto">Aberto</option>
          <option value="em_andamento">Em andamento</option>
          <option value="aguardando">Aguardando</option>
          <option value="resolvido">Resolvido</option>
          <option value="fechado">Fechado</option>
        </select>
        <select id="chamFiltroPrioridade" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Toda prioridade</option>
          <option value="urgente">Urgente</option>
          <option value="alta">Alta</option>
          <option value="media">Média</option>
          <option value="baixa">Baixa</option>
        </select>
        <button class="btn btn-outline" style="font-size:.78rem" onclick="loadChamados()">🔄 Atualizar</button>
      </div>

      <!-- Lista de chamados -->
      <div class="panel">
        <div id="tabelaChamados"><div class="empty"><span class="spinner"></span></div></div>
      </div>
    </div>

    <!-- Modal: thread do chamado -->
    <div class="modal-bg" id="modalChamado" onclick="if(event.target===this)closeModal('modalChamado')">
      <div class="modal" style="max-width:640px;max-height:88vh;display:flex;flex-direction:column">
        <div class="modal-header">
          <span id="chamModalTitulo">Chamado</span>
          <button class="modal-close" onclick="closeModal('modalChamado')">✕</button>
        </div>
        <div style="padding:.6rem 1.2rem;border-bottom:1px solid var(--rim);display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
          <span id="chamModalBadgeStatus" class="badge"></span>
          <span id="chamModalBadgePrio" class="badge"></span>
          <span id="chamModalCond" style="font-size:.75rem;color:var(--txt3)"></span>
          <div style="flex:1"></div>
          <select id="chamModalNovoStatus" style="background:var(--bg3);border:1px solid var(--rim);border-radius:6px;padding:.28rem .6rem;color:var(--txt);font-size:.75rem;outline:none;font-family:'Inter',sans-serif">
            <option value="aberto">Aberto</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando">Aguardando resposta</option>
            <option value="resolvido">Resolvido</option>
            <option value="fechado">Fechado</option>
          </select>
          <button class="btn btn-outline" style="font-size:.74rem;padding:.28rem .7rem" onclick="chamSalvarStatus()">Salvar status</button>
        </div>
        <div id="chamMsgs" style="flex:1;overflow-y:auto;padding:1rem 1.2rem;display:flex;flex-direction:column;gap:.7rem"></div>
        <div style="padding:.8rem 1.2rem;border-top:1px solid var(--rim);display:flex;gap:.5rem">
          <textarea id="chamResposta" rows="2" placeholder="Digite sua resposta…" style="flex:1;background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-size:.82rem;resize:none;font-family:'Inter',sans-serif;outline:none"></textarea>
          <button class="btn btn-primary" style="align-self:flex-end" onclick="chamResponder()">Enviar</button>
        </div>
      </div>
    </div>

    <!-- ── ABA FINANCEIRO ─────────────────────────────────────────────────── -->
