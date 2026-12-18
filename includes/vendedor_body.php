<!-- Corpo HTML: Portal do Vendedor -->
<div class="topbar">
  <div class="tb-logo"><span>Aqua</span>IOT</div>
  <span style="font-size:.75rem;color:var(--txt3)">Portal do Vendedor</span>
  <div class="tb-spacer"></div>
  <div class="tb-user">
    <div class="tb-avatar" id="vAvatar">V</div>
    <span id="vNome">...</span>
  </div>
  <?php $contaHidroClasse = 'tb-btn-outline'; $contaHidroEstilo = 'margin-right:.4rem'; include __DIR__ . '/conta_hidro_botao.php'; ?>
  <button class="tb-btn-outline" onclick="logout()">Sair</button>
</div>

<div class="content">
  <!-- Sub-tabs -->
  <div class="sub-tabs">
    <button class="sub-tab active" id="vTab-dashboard" onclick="switchVTab('dashboard')">📊 Dashboard</button>
    <button class="sub-tab" id="vTab-orcamentos" onclick="switchVTab('orcamentos')">📋 Meus Orçamentos</button>
    <button class="sub-tab" id="vTab-comissoes" onclick="switchVTab('comissoes')">💰 Minhas Comissões</button>
  </div>

  <!-- ── DASHBOARD ── -->
  <div id="vPane-dashboard">
    <div style="display:flex;gap:.6rem;align-items:center;margin-bottom:1rem">
      <input type="month" id="vDashMes" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <button class="btn btn-primary" onclick="loadVDash()">Carregar</button>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card"><div class="kpi-label">Receita Aprovada</div><div class="kpi-val cyan" id="vKpiReceita">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Enviados</div><div class="kpi-val" style="color:var(--txt)" id="vKpiEnviados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Aprovados</div><div class="kpi-val green" id="vKpiAprovados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Reprovados</div><div class="kpi-val red" id="vKpiReprovados">—</div></div>
      <div class="kpi-card"><div class="kpi-label">Comissões Pendentes</div><div class="kpi-val amber" id="vKpiComissoes">—</div></div>
    </div>

    <!-- Meta do mês -->
    <div class="panel" id="vMetaPanel" style="display:none">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.6rem">🎯 Meta do Mês</div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
        <span id="vMetaLabel" style="font-size:.85rem"></span>
        <span id="vMetaBadge"></span>
      </div>
      <div class="meta-bar-wrap"><div class="meta-bar" id="vMetaBar" style="width:0%"></div></div>
      <div style="font-size:.72rem;color:var(--txt3);margin-top:.35rem" id="vMetaSub"></div>
    </div>
  </div>

  <!-- ── MEUS ORÇAMENTOS ── -->
  <div id="vPane-orcamentos" style="display:none">
    <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
      <select id="vOrcFiltroStatus" onchange="loadVOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">Todos os status</option>
        <option value="rascunho">Rascunho</option>
        <option value="enviado">Enviado</option>
        <option value="aprovado">Aprovado</option>
        <option value="reprovado">Reprovado</option>
        <option value="expirado">Expirado</option>
      </select>
      <input type="month" id="vOrcFiltroMes" onchange="loadVOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <div style="flex:1"></div>
      <button class="btn btn-primary" onclick="vNovoOrcamento()">+ Novo Orçamento</button>
    </div>
    <div class="panel">
      <div id="vTabelaOrcamentos"><div class="empty"><span class="spinner"></span></div></div>
    </div>
  </div>

  <!-- ── MINHAS COMISSÕES ── -->
  <div id="vPane-comissoes" style="display:none">
    <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap">
      <select id="vComFiltroStatus" onchange="loadVComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">Todos os status</option>
        <option value="pendente">Pendente</option>
        <option value="aprovada">Aprovada</option>
        <option value="paga">Paga</option>
      </select>
      <input type="month" id="vComFiltroMes" onchange="loadVComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
    </div>
    <div class="panel">
      <div id="vTabelaComissoes"><div class="empty"><span class="spinner"></span></div></div>
    </div>
  </div>
</div><!-- /content -->

<!-- ── MODAL ORÇAMENTO ─────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalOrc">
  <div class="modal" style="max-width:660px">
    <h3 id="vOrcModalTitulo">Novo Orçamento</h3>

    <!-- Nome + E-mail + Telefone -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Cliente / Lead *</label>
        <input type="text" id="vOrcClienteNome" placeholder="Nome do cliente">
      </div>
      <div class="form-group" style="margin:0">
        <label>E-mail</label>
        <input type="text" id="vOrcClienteContato" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="vOrcClienteTelefone" placeholder="(00) 00000-0000">
      </div>
    </div>

    <!-- Endereço -->
    <div class="form-group" style="margin-top:.7rem">
      <label>Endereço completo</label>
      <input type="text" id="vOrcClienteEndereco" placeholder="Rua, número, bairro, cidade - UF">
    </div>

    <!-- Condomínio + Validade + Desconto + Condição -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Condomínio existente</label>
        <select id="vOrcCondId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Nenhum (lead) —</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Validade</label>
        <input type="text" id="vOrcValidade" class="orc-date-br" placeholder="DD-MM-AAAA" inputmode="numeric" maxlength="10" autocomplete="off">
      </div>
      <div class="form-group" style="margin:0">
        <label>Disponib. equipamentos (dias)</label>
        <input type="number" id="vOrcDiasDispEquip" min="1" placeholder="Ex.: 15">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (% — máx. 10%)</label>
        <input type="text" id="vOrcDescontoPct" placeholder="0" inputmode="decimal" oninput="vOrcValidarDesconto(this)">
        <p id="vOrcDescontoAviso" style="display:none;font-size:.7rem;color:var(--amber);margin-top:.25rem">⚠ Desconto acima de 10% afeta sua comissão. O admin pode liberar descontos maiores.</p>
      </div>
      <div class="form-group" style="margin:0">
        <label>Condição de Pagamento</label>
        <select id="vOrcCondicao" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Selecione —</option>
        </select>
      </div>
    </div>

    <!-- Seção de Itens do Orçamento -->
    <div style="margin-top:.9rem;border:1px solid rgba(0,180,255,.15);border-radius:8px;padding:.75rem;background:rgba(0,180,255,.02)">
      <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.6rem">📦 ITENS DO ORÇAMENTO</div>
      <div style="display:grid;grid-template-columns:1fr auto 1fr auto 1fr auto;gap:.4rem;align-items:center;margin-bottom:.65rem">
        <select id="vOrcAddKitSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Kit —</option></select>
        <button type="button" onclick="vOrcAdicionarKit()" class="btn btn-primary" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Kit</button>
        <select id="vOrcAddProdSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Produto —</option></select>
        <button type="button" onclick="vOrcAdicionarProduto()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Produto</button>
        <select id="vOrcAddServSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Serviço —</option></select>
        <button type="button" onclick="vOrcAdicionarServico()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Serviço</button>
      </div>
      <div id="vOrcItensModalWrap" style="max-height:190px;overflow-y:auto">
        <div style="font-size:.78rem;color:var(--txt3);padding:.4rem 0">Nenhum item. Use os botões acima para montar o orçamento.</div>
      </div>
      <div id="vOrcItensModalTotal" style="text-align:right;font-size:.85rem;margin-top:.5rem;padding-top:.45rem;border-top:1px solid rgba(255,255,255,.07)"></div>
    </div>

    <div class="form-group" style="margin-top:.7rem">
      <label>Observações ao cliente</label>
      <textarea id="vOrcObsCliente" rows="3" placeholder="Texto visível ao cliente na proposta..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="vOrc_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalOrc')">Cancelar</button>
      <button class="btn btn-primary" id="vBtnSalvarOrc" onclick="vSalvarOrcamento()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL ITENS ─────────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalItens">
  <div class="modal" style="max-width:760px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3>📋 Itens — <span id="vItensNumero" style="color:var(--cyan)">—</span></h3>
      <button class="btn btn-primary" onclick="vAbrirAddItem()">+ Item</button>
    </div>
    <div id="vItensTabela"><div class="empty"><span class="spinner"></span></div></div>
    <div style="margin-top:.8rem;padding-top:.6rem;border-top:1px solid var(--rim);text-align:right" id="vItensTotais"></div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalItens')">Fechar</button>
      <button class="btn btn-success" id="vBtnEnviar" onclick="vEnviarOrcamento()">📧 Enviar Proposta</button>
    </div>
    <input type="hidden" id="vItens_orcId">
  </div>
</div>

<!-- ── MODAL ADD ITEM ──────────────────────────────────────────────────── -->
<div class="modal-bg" id="vModalItem">
  <div class="modal" style="max-width:500px">
    <h3>Adicionar Item</h3>
    <div class="form-group">
      <label>Tipo</label>
      <select id="vItemTipo" onchange="vItemTipoChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
        <option value="personalizado">Personalizado</option>
      </select>
    </div>
    <div class="form-group" id="vItemProdWrap">
      <label>Produto</label>
      <select id="vItemProdId" onchange="vItemProdChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group" id="vItemServWrap" style="display:none">
      <label>Serviço</label>
      <select id="vItemServId" onchange="vItemServChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Descrição *</label>
      <input type="text" id="vItemDesc" placeholder="Descrição do item">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Quantidade</label>
        <input type="number" id="vItemQtd" min="0.001" step="0.001" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Valor unit. (R$)</label>
        <input type="text" id="vItemValUnit" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (%)</label>
        <input type="text" id="vItemDescPct" placeholder="0" inputmode="decimal">
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="vCloseModal('vModalItem')">Cancelar</button>
      <button class="btn btn-primary" id="vBtnSalvarItem" onclick="vSalvarItem()">💾 Salvar</button>
    </div>
  </div>
</div>

<div class="toast" id="toastContainer"></div>
