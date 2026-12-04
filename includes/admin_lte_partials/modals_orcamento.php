<?php /* Modais Orçamento — piloto AdminLTE */ ?>

<div class="modal fade lte-modal" id="modalOrc" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-receipt"></i></span>
          <div><h5 class="modal-title mb-0" id="orcModalTitulo">Novo Orçamento</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="orcClienteNome">Cliente / Lead *</label>
            <input type="text" id="orcClienteNome" class="form-control form-control-sm" placeholder="Nome do cliente ou condomínio">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="orcClienteContato">E-mail</label>
            <input type="text" id="orcClienteContato" class="form-control form-control-sm" placeholder="email@exemplo.com">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="orcClienteTelefone">Telefone</label>
            <input type="text" id="orcClienteTelefone" class="form-control form-control-sm" placeholder="(00) 00000-0000">
          </div>
          <div class="col-12">
            <label class="form-label" for="orcClienteEndereco">Endereço completo</label>
            <input type="text" id="orcClienteEndereco" class="form-control form-control-sm" placeholder="Rua, número, bairro, cidade - UF">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="orcCondominioId">Condomínio existente</label>
            <select id="orcCondominioId" class="form-select form-select-sm orc-field-select"><option value="">— Nenhum (lead) —</option></select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="orcVendedorId">Vendedor</label>
            <select id="orcVendedorId" class="form-select form-select-sm orc-field-select"><option value="">— Sem vendedor —</option></select>
          </div>
        </div>

        <div class="row g-3 mt-1">
          <div class="col-md-4 col-sm-6">
            <label class="form-label" for="orcMensalidadeProposta">Mensalidade proposta (R$)</label>
            <input type="text" id="orcMensalidadeProposta" class="form-control form-control-sm" placeholder="0,00" inputmode="decimal">
          </div>
          <div class="col-md-4 col-sm-6">
            <label class="form-label" for="orcValidade">Validade</label>
            <input type="text" id="orcValidade" class="form-control form-control-sm orc-date-br" placeholder="DD-MM-AAAA" inputmode="numeric" maxlength="10" autocomplete="off">
          </div>
          <div class="col-md-4 col-sm-6">
            <label class="form-label" for="orcDespDesloc">Desp. deslocamento (R$) <span class="orc-admin-tag">ADMIN</span></label>
            <input type="text" id="orcDespDesloc" class="form-control form-control-sm" placeholder="0,00" inputmode="decimal">
          </div>
          <div class="col-md-4 col-sm-6">
            <label class="form-label" for="orcDiasExec">Dias de execução <span class="orc-admin-tag">ADMIN</span></label>
            <input type="number" id="orcDiasExec" class="form-control form-control-sm" min="1" value="1">
          </div>
          <div class="col-md-4 col-sm-6">
            <label class="form-label" for="orcDiasDispEquip">Disponibilidade equipamentos (dias)</label>
            <input type="number" id="orcDiasDispEquip" class="form-control form-control-sm" min="1" placeholder="Ex.: 15">
          </div>
        </div>

        <div class="row g-3 mt-1">
          <div class="col-md-4">
            <label class="form-label" for="orcDescontoPct">Desconto (%)</label>
            <input type="text" id="orcDescontoPct" class="form-control form-control-sm" placeholder="0" inputmode="decimal">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="orcDescontoVal">Desconto (R$)</label>
            <input type="text" id="orcDescontoVal" class="form-control form-control-sm" placeholder="0,00" inputmode="decimal">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="orcCondicao">Condição de pagamento</label>
            <select id="orcCondicao" class="form-select form-select-sm orc-field-select"><option value="">— Selecione —</option></select>
          </div>
        </div>

        <section class="orc-itens-panel mt-3">
          <div class="orc-itens-panel__title">Itens do orçamento</div>
          <div class="orc-itens-toolbar">
            <div class="orc-itens-toolbar__row">
              <select id="orcAddKitSel" class="form-select form-select-sm orc-field-select"><option value="">— Kit —</option></select>
              <button type="button" onclick="orcAdicionarKit()" class="btn btn-primary btn-sm">+ Kit</button>
            </div>
            <div class="orc-itens-toolbar__row">
              <select id="orcAddProdSel" class="form-select form-select-sm orc-field-select"><option value="">— Produto —</option></select>
              <button type="button" onclick="orcAdicionarProduto()" class="btn btn-sm btn-outline-secondary">+ Produto</button>
            </div>
            <div class="orc-itens-toolbar__row">
              <select id="orcAddServSel" class="form-select form-select-sm orc-field-select"><option value="">— Serviço —</option></select>
              <button type="button" onclick="orcAdicionarServico()" class="btn btn-sm btn-outline-secondary">+ Serviço</button>
            </div>
          </div>
          <div id="orcItensModalWrap" class="orc-itens-table-wrap">
            <div class="empty" style="padding:.5rem 0;font-size:.78rem;color:var(--txt3)">Nenhum item. Use os botões acima para montar o orçamento.</div>
          </div>
          <div id="orcItensModalTotal" class="orc-itens-total"></div>
        </section>

        <div class="row g-3 mt-2">
          <div class="col-md-6">
            <label class="form-label" for="orcObsInterna">Observações internas</label>
            <textarea id="orcObsInterna" class="form-control form-control-sm" rows="3" placeholder="Visível apenas para a equipe..."></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="orcObsCliente">Observações ao cliente</label>
            <textarea id="orcObsCliente" class="form-control form-control-sm" rows="3" placeholder="Aparece na proposta enviada ao cliente..."></textarea>
          </div>
        </div>

        <input type="hidden" id="orc_id">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarOrc" onclick="salvarOrcamento()"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcItens" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-list-ul"></i></span>
          <div><h5 class="modal-title mb-0">📋 Itens — <span id="orcItensNumero" style="color:var(--cyan)">ORC-—</span></h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-end mb-3">
          <button type="button" class="btn btn-sm btn-primary" onclick="orcAbrirAddItem()"><i class="bi bi-plus-lg me-1"></i>Adicionar item</button>
        </div>
        <div id="orcItensTabela"><div class="empty"><span class="spinner"></span></div></div>
        <div class="text-end small mt-3 pt-2 border-top" style="border-color:var(--rim)!important" id="orcItensTotais"></div>
        <div id="orcHistoricoWrap" class="mt-3 pt-2 border-top" style="display:none;border-color:var(--rim)!important">
          <div class="small fw-bold text-uppercase text-secondary mb-2" style="letter-spacing:.07em;font-size:.7rem">Histórico</div>
          <div id="orcHistoricoLista"></div>
        </div>
        <input type="hidden" id="orcItens_orcId">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-sm btn-success" id="btnOrcEnviar" onclick="enviarOrcamento()"><i class="bi bi-envelope me-1"></i>Enviar proposta</button>
      </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcItem" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-plus-circle"></i></span>
          <div><h5 class="modal-title mb-0" id="orcItemTitulo">Adicionar Item</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="mb-3">
      <label class="form-label">Tipo</label>
      <select class="form-select form-select-sm" id="orcItemTipo" onchange="orcItemTipoChange()">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
        <option value="personalizado">Personalizado</option>
      </select>
    </div>
    <div class="mb-3" id="orcItemProdWrap">
      <label class="form-label">Produto</label>
      <select class="form-select form-select-sm" id="orcItemProdId" onchange="orcItemProdChange()">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="mb-3" id="orcItemServWrap" style="display:none">
      <label class="form-label">Serviço</label>
      <select class="form-select form-select-sm" id="orcItemServId" onchange="orcItemServChange()">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Descrição *</label>
      <input class="form-control form-control-sm" type="text" id="orcItemDesc" placeholder="Descrição do item">
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Quantidade</label>
        <input class="form-control form-control-sm" type="number" id="orcItemQtd" min="0.001" step="0.001" value="1">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Valor unitário (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcItemValUnit" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Desconto item (%)</label>
        <input class="form-control form-control-sm" type="text" id="orcItemDescPct" placeholder="0" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcItem_id">
      </div>
      <div class="modal-footer">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcItem')">Cancelar</button>
      <button type="button" class="btn btn-sm btn-primary" id="btnSalvarOrcItem" onclick="salvarOrcItem()">Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcProduto" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-box"></i></span>
          <div><h5 class="modal-title mb-0" id="orcProdTitulo">Novo Produto</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">SKU</label>
        <input class="form-control form-control-sm" type="text" id="orcProdSku" placeholder="Ex: SEN-001">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Categoria</label>
        <select class="form-select form-select-sm" id="orcProdCat" >
          <option value="hardware">Hardware</option>
          <option value="sensor">Sensor</option>
          <option value="acessorio">Acessório</option>
          <option value="insumo">Insumo</option>
          <option value="software">Software</option>
        </select>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Nome *</label>
      <input class="form-control form-control-sm" type="text" id="orcProdNome" placeholder="Nome do produto">
    </div>
    <div class="mb-3">
      <label class="form-label">Fornecedor</label>
      <input class="form-control form-control-sm" type="text" id="orcProdFornec" placeholder="Nome do fornecedor">
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Custo unit. (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcProdCusto" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Preço venda (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcProdPreco" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Margem mín. (%)</label>
        <input class="form-control form-control-sm" type="number" id="orcProdMargem" min="0" max="100" value="20">
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Descrição</label>
      <textarea class="form-control form-control-sm" id="orcProdDesc" rows="2" placeholder="Descrição técnica..." ></textarea>
    </div>
    <input type="hidden" id="orcProd_id">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcProduto')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnSalvarOrcProd" onclick="salvarOrcProduto()">💾 Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcServico" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-tools"></i></span>
          <div><h5 class="modal-title mb-0" id="orcServTitulo">Novo Serviço</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="mb-3">
      <label class="form-label">Nome *</label>
      <input class="form-control form-control-sm" type="text" id="orcServNome" placeholder="Nome do serviço">
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Categoria</label>
        <select class="form-select form-select-sm" id="orcServCat" >
          <option value="instalacao">Instalação</option>
          <option value="manutencao">Manutenção</option>
          <option value="calibracao">Calibração</option>
          <option value="treinamento">Treinamento</option>
          <option value="visita">Visita</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Unidade</label>
        <select class="form-select form-select-sm" id="orcServUnid" >
          <option value="visita">Visita</option>
          <option value="hora">Hora</option>
          <option value="dia">Dia</option>
          <option value="unidade">Unidade</option>
        </select>
      </div>
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Valor unitário (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcServValor" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Custo interno (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcServCusto" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Descrição</label>
      <textarea class="form-control form-control-sm" id="orcServDesc" rows="2" placeholder="Descrição do serviço..." ></textarea>
    </div>
    <input type="hidden" id="orcServ_id">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcServico')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnSalvarOrcServ" onclick="salvarOrcServico()">💾 Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcKit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-collection"></i></span>
          <div><h5 class="modal-title mb-0" id="orcKitTitulo">Novo Kit</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="mb-3">
      <label class="form-label">Nome *</label>
      <input class="form-control form-control-sm" type="text" id="orcKitNome" placeholder="Nome do kit">
    </div>
    <div class="mb-3">
      <label class="form-label">Descrição</label>
      <textarea class="form-control form-control-sm" id="orcKitDesc" rows="2" placeholder="Descrição do kit..." ></textarea>
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Mensalidade (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcKitMensalidade" placeholder="0,00" inputmode="decimal" title="Mensalidade sugerida para este kit — copiada automaticamente ao orçamento">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Comissão fixa (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcKitComissao" placeholder="0,00" inputmode="decimal">
      </div>
    </div>

    <div style="margin-top:.6rem;margin-bottom:.4rem;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3)">Itens do Kit</div>
    <div id="orcKitItensList" style="max-height:200px;overflow-y:auto;border:1px solid var(--rim);border-radius:7px;padding:.5rem"></div>
    <div style="display:grid;grid-template-columns:auto 1fr auto auto;gap:.5rem;margin-top:.6rem;align-items:center">
      <select class="form-select form-select-sm" id="orcKitItemTipo" onchange="orcKitItemTipoChange()" >
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
      </select>
      <select class="form-select form-select-sm" id="orcKitItemRef" >
        <option value="">— Selecione —</option>
      </select>
      <input class="form-control form-control-sm" type="number" id="orcKitItemQtd" min="0.001" step="0.001" value="1" style="width:70px;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .5rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <button type="button" class="btn btn-sm btn-primary" style="padding:.4rem .8rem;font-size:.78rem" onclick="orcKitAddItem()">+</button>
    </div>

    <input type="hidden" id="orcKit_id">
    <input type="hidden" id="orcKitItensData" value="[]">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcKit')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnSalvarOrcKit" onclick="salvarOrcKit()">💾 Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcPagarCom" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-cash-coin"></i></span>
          <div><h5 class="modal-title mb-0">💰 Pagar Comissão</h5><div class="small" style="color:var(--txt3)">Pagar comissão</div></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<p id="orcPagarComInfo" style="font-size:.85rem;color:var(--txt2);margin-bottom:1rem"></p>
    <div class="mb-3">
      <label class="form-label">Data de pagamento *</label>
      <input type="text" id="orcPagarComData" class="form-control form-control-sm orc-date-br" placeholder="DD-MM-AAAA" inputmode="numeric" maxlength="10" autocomplete="off">
    </div>
    <div class="mb-3">
      <label class="form-label">Observação</label>
      <input class="form-control form-control-sm" type="text" id="orcPagarComObs" placeholder="Banco, comprovante, etc.">
    </div>
    <input type="hidden" id="orcPagarCom_id">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcPagarCom')">Cancelar</button>
      <button class="btn btn-sm btn-success" id="btnConfPagarCom" onclick="confirmarPagarCom()">✅ Confirmar Pagamento</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcMeta" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-bullseye"></i></span>
          <div><h5 class="modal-title mb-0" id="orcMetaTitulo">Nova Meta</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="mb-3">
      <label class="form-label">Vendedor</label>
      <select class="form-select form-select-sm" id="orcMetaVendedor" >
        <option value="">— Global (todos) —</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Mês de referência (YYYY-MM) *</label>
      <input class="form-control form-control-sm" type="month" id="orcMetaMes">
    </div>
    <div class="row g-3">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Meta (qtd. orçamentos)</label>
        <input class="form-control form-control-sm" type="number" id="orcMetaQtd" min="1" value="1">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Bônus (R$)</label>
        <input class="form-control form-control-sm" type="text" id="orcMetaBonus" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcMeta_id">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalOrcMeta')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnSalvarOrcMeta" onclick="salvarOrcMeta()">💾 Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalManutTipo" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-wrench"></i></span>
          <div><h5 class="modal-title mb-0" id="modalManutTipoTitulo">📋 Tipo de Manutenção</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<input type="hidden" id="mtId">
    <div class="row g-3" style="grid-template-columns:1fr 1fr">
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Nome *</label>
        <input class="form-control form-control-sm" type="text" id="mtNome" placeholder="Ex: Limpeza de Caixa d'Água">
      </div>
      <div class="mb-3">
        <label class="form-label">Slug (identificador)</label>
        <input class="form-control form-control-sm" type="text" id="mtSlug" placeholder="limpeza_caixa">
      </div>
      <div class="mb-3">
        <label class="form-label">Intervalo (meses)</label>
        <input class="form-control form-control-sm" type="number" id="mtIntervalo" min="1" max="120" placeholder="6">
      </div>
      <div class="mb-3">
        <label class="form-label">Custo Padrão (R$)</label>
        <input class="form-control form-control-sm" type="number" id="mtCusto" step="0.01" min="0" placeholder="0.00">
      </div>
      <div class="mb-3" style="display:flex;align-items:center;gap:.5rem">
        <label class="form-label" style="margin:0"><input class="form-control form-control-sm" type="checkbox" id="mtAtivo" checked> Ativo</label>
      </div>
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Descrição</label>
        <textarea class="form-control form-control-sm" id="mtDescricao" rows="2" ></textarea>
      </div>
    </div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalManutTipo')">Cancelar</button>
      <button class="btn btn-sm btn-primary" onclick="salvarManutTipo()">Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalManutContrato" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-calendar-check"></i></span>
          <div><h5 class="modal-title mb-0" id="modalManutContratoTitulo">📅 Plano de Manutenção</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<input type="hidden" id="mcId">
    <div class="row g-3" style="grid-template-columns:1fr 1fr">
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Condomínio *</label>
        <select class="form-select form-select-sm" id="mcCondId" ></select>
      </div>
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Tipo de Manutenção *</label>
        <select class="form-select form-select-sm" id="mcTipoId" ></select>
      </div>
      <div class="mb-3">
        <label class="form-label">Próxima Data</label>
        <input class="form-control form-control-sm" type="date" id="mcProxima">
      </div>
      <div class="mb-3">
        <label class="form-label">Custo Personalizado (R$)</label>
        <input class="form-control form-control-sm" type="number" id="mcCusto" step="0.01" min="0" placeholder="Usar padrão do tipo">
      </div>
      <div class="mb-3" style="display:flex;align-items:center;gap:.8rem">
        <label class="form-label" style="margin:0"><input class="form-control form-control-sm" type="checkbox" id="mcAutoLancar" checked> Lançamento automático</label>
      </div>
      <div class="mb-3" style="display:flex;align-items:center;gap:.8rem">
        <label class="form-label" style="margin:0"><input class="form-control form-control-sm" type="checkbox" id="mcAtivo" checked> Ativo</label>
      </div>
    </div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalManutContrato')">Cancelar</button>
      <button class="btn btn-sm btn-primary" onclick="salvarManutContrato()">Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalManutExecutar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-check2-circle"></i></span>
          <div><h5 class="modal-title mb-0">✅ Executar Manutenção</h5><div class="small" style="color:var(--txt3)">Executar manutenção</div></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<input type="hidden" id="meId">
    <div id="meInfo" style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem;background:var(--bg3);padding:.7rem;border-radius:7px"></div>
    <div class="row g-3" style="grid-template-columns:1fr 1fr">
      <div class="mb-3">
        <label class="form-label">Data de realização *</label>
        <input class="form-control form-control-sm" type="date" id="meData">
      </div>
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Observação</label>
        <input class="form-control form-control-sm" type="text" id="meObs" placeholder="Opcional">
      </div>
    </div>
    <div style="font-size:.72rem;color:var(--txt3);margin-bottom:.8rem">Ao confirmar: cria registro no histórico, lança custo financeiro e calcula próxima data.</div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalManutExecutar')">Cancelar</button>
      <button class="btn btn-sm btn-primary" onclick="confirmarManutExecutar()">Confirmar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalManutNova" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-tools"></i></span>
          <div><h5 class="modal-title mb-0" id="modalManutNovaTitulo">🔧 Registrar Manutenção</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="row g-3">
      <div class="mb-3">
        <label class="form-label">Sistema *</label>
        <select class="form-select form-select-sm" id="mnSistema" ></select>
      </div>
      <div class="mb-3">
        <label class="form-label">Tipo *</label>
        <select class="form-select form-select-sm" id="mnTipo" >
          <option value="corretiva">Corretiva</option>
          <option value="preventiva">Preventiva</option>
          <option value="inspecao">Inspeção</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="mb-3" style="grid-column:1/-1"><label class="form-label">Equipamento *</label><input class="form-control form-control-sm" id="mnEquipamento" placeholder="Ex.: Bomba 1, Sensor de nível superior..."></div>
      <div class="mb-3" style="grid-column:1/-1"><label class="form-label">Descrição</label><textarea class="form-control form-control-sm" id="mnDescricao" rows="2" ></textarea></div>
      <div class="mb-3"><label class="form-label">Técnico responsável</label><input class="form-control form-control-sm" id="mnTecnico" placeholder="Nome do técnico"></div>
      <div class="mb-3">
        <label class="form-label">Fornecedor</label>
        <select class="form-select form-select-sm" id="mnFornecedor" ><option value="">— Nenhum —</option></select>
      </div>
      <div class="mb-3"><label class="form-label">Custo (R$)</label><input class="form-control form-control-sm" id="mnCusto" type="number" step="0.01" min="0" placeholder="0,00"></div>
      <div class="mb-3"><label class="form-label">Data início *</label><input class="form-control form-control-sm" id="mnDataInicio" type="date"></div>
      <div class="mb-3"><label class="form-label">Data fim</label><input class="form-control form-control-sm" id="mnDataFim" type="date"></div>
      <div class="mb-3"><label class="form-label">Próxima prevista</label><input class="form-control form-control-sm" id="mnProxima" type="date"></div>
      <div class="mb-3" style="grid-column:1/-1">
        <label class="form-label">Foto (JPG/PNG, máx 8 MB)</label>
        <div id="mnFotoAtual" style="display:none;margin-bottom:.4rem;font-size:.75rem;color:var(--cyan)"></div>
        <input class="form-control form-control-sm" type="file" id="mnFotoFile" accept=".jpg,.jpeg,.png,.webp"
          style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.4rem .6rem;color:var(--txt);font-size:.8rem;width:100%;cursor:pointer">
      </div>
    </div>
        <input type="hidden" id="mnId">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarManutNova" onclick="salvarManutNova()"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalFornecedor" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-building"></i></span>
          <div><h5 class="modal-title mb-0" id="modalFornecedorTitulo">🏭 Fornecedor / Técnico</h5></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div class="row g-3">
      <div class="mb-3" style="grid-column:1/-1"><label class="form-label">Nome *</label><input class="form-control form-control-sm" id="fNome" placeholder="Empresa ou nome do técnico"></div>
      <div class="mb-3">
        <label class="form-label">Tipo *</label>
        <select class="form-select form-select-sm" id="fTipo" >
          <option value="empresa">Empresa</option>
          <option value="tecnico">Técnico (CLT)</option>
          <option value="autonomo">Autônomo</option>
        </select>
      </div>
      <div class="mb-3"><label class="form-label">CNPJ / CPF</label><input class="form-control form-control-sm" id="fCnpj" placeholder="Opcional"></div>
      <div class="mb-3"><label class="form-label">Especialidade</label><input class="form-control form-control-sm" id="fEspec" placeholder="Ex.: Hidráulica, Elétrica..."></div>
      <div class="mb-3"><label class="form-label">Telefone</label><input class="form-control form-control-sm" id="fTel" placeholder="(48) 99999-9999"></div>
      <div class="mb-3"><label class="form-label">E-mail</label><input class="form-control form-control-sm" id="fEmail" type="email" placeholder="contato@empresa.com"></div>
      <div class="mb-3" style="grid-column:1/-1"><label class="form-label">Observações</label><textarea class="form-control form-control-sm" id="fObs" rows="2" ></textarea></div>
    </div>
        <input type="hidden" id="fId">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnSalvarFornecedor" onclick="salvarFornecedor()"><i class="bi bi-check-lg me-1"></i>Salvar</button>
      </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalHidroManual" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-droplet"></i></span>
          <div><h5 class="modal-title mb-0">💧 Leitura Manual do Hidrômetro</h5><div class="small" style="color:var(--txt3)">Leitura manual do hidrômetro</div></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<p style="color:var(--txt2);font-size:.82rem;margin-bottom:1rem">Use quando o sensor está inativo. A leitura será registrada no histórico.</p>
    <div class="mb-3"><label class="form-label">Leitura (m³) *</label><input class="form-control form-control-sm" id="hmLeitura" type="number" step="0.001" min="0" placeholder="Ex.: 1234.567"></div>
    <div class="mb-3"><label class="form-label">Data e hora *</label><input class="form-control form-control-sm" id="hmData" type="datetime-local"></div>
    <div class="mb-3"><label class="form-label">Observação</label><input class="form-control form-control-sm" id="hmObs" placeholder="Ex.: Sensor inativo, leitura presencial"></div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalHidroManual')">Cancelar</button>
      <button class="btn btn-sm btn-primary" id="btnSalvarHidroManual" onclick="salvarHidroManual()">💾 Salvar</button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalOrcConverterLead" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-building-add"></i></span>
          <div><h5 class="modal-title mb-0">🏢 Converter Lead em Condomínio</h5><div class="small" style="color:var(--txt3)">Converter lead em condomínio</div></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
    <p class="small text-secondary mb-3">
      Cria um novo condomínio com os dados deste orçamento e vincula automaticamente.
    </p>
    <div class="mb-3">
      <label class="form-label" for="leadCondNome">Nome do Condomínio *</label>
      <input class="form-control form-control-sm" id="leadCondNome" placeholder="Ex.: Residencial Park Aqua" required>
    </div>
    <div class="mb-3">
      <label class="form-label" for="leadCondTipo">Tipo</label>
      <select class="form-select form-select-sm" id="leadCondTipo">
        <option value="residencial">Residencial</option>
        <option value="comercial">Comercial</option>
        <option value="misto">Misto</option>
        <option value="industrial">Industrial</option>
      </select>
    </div>
    <p class="form-text">
      A mensalidade será preenchida automaticamente com o valor total do orçamento. Você pode ajustá-la depois em Contratos.
    </p>
        <input type="hidden" id="leadOrcId">
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnConverterLead" onclick="confirmarConverterLead()"><i class="bi bi-building-add me-1"></i>Criar condomínio</button>
      </div>
    </div>
  </div>
</div>


<div class="modal fade lte-modal" id="modalPropItem" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi bi-puzzle"></i></span>
          <div><h5 class="modal-title mb-0">Novo item de composição</h5><div class="small" style="color:var(--txt3)">Novo item de composição</div></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
<div style="display:grid;gap:.65rem;font-size:.85rem">
      <div class="mb-3" style="margin:0">
        <label class="form-label">Código interno <span style="color:var(--txt3);font-weight:400">(a-z, _, sem espaços)</span></label>
        <input class="form-control form-control-sm" type="text" id="propNewCodigo" placeholder="ex: sensor_nivel">
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Nome na proposta</label>
        <input class="form-control form-control-sm" type="text" id="propNewNome" placeholder="Ex.: Sensor de nível">
      </div>
      <div class="row g-3">
        <div class="mb-3" style="margin:0">
          <label class="form-label">Tipo de linha</label>
          <select class="form-select form-select-sm" id="propNewTipoLinha"><option value="produto">Produto</option><option value="servico">Serviço</option><option value="despesa">Despesa</option></select>
        </div>
        <div class="mb-3" style="margin:0">
          <label class="form-label">Obrigatoriedade</label>
          <select class="form-select form-select-sm" id="propNewObrig"><option value="obrigatorio">Obrigatório</option><option value="opcional">Opcional</option><option value="condicional">Condicional</option></select>
        </div>
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Condição / regra de quantidade</label>
        <select class="form-select form-select-sm" id="propNewCond">
          <option value="sempre">Sempre (qtd fixa)</option>
          <option value="se_nao_possui_medidor_compativel">Se não tem hidrômetro compatível</option>
          <option value="se_possui_medidor_compativel">Se tem hidrômetro compatível</option>
          <option value="por_unidade">Quantidade = unidades</option>
          <option value="por_torre">Quantidade = torres</option>
          <option value="por_complexidade_mao_obra">Mão de obra por complexidade</option>
        </select>
      </div>
      <div class="mb-3" style="margin:0">
        <label class="form-label">Grupo (opcional)</label>
        <select class="form-select form-select-sm" id="propNewGrupo"><option value="">— Sem grupo —</option></select>
      </div>
    </div>
      </div>
      <div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal('modalPropItem')">Cancelar</button>
      <button type="button" class="btn btn-sm btn-primary" onclick="propSalvarNovoItem()">Criar item</button>
    </div>
    </div>
  </div>
</div>

