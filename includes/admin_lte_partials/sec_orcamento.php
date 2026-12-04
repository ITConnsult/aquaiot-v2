<?php /* Orçamento — piloto AdminLTE (mesmos IDs do tab legado) */ ?>
<div class="tab-content active lte-orc" id="tab-orcamento">

  <ul class="nav nav-pills nav-sm lte-orc-nav flex-wrap gap-1 mb-3" role="tablist">
    <li class="nav-item"><button type="button" class="nav-link fin-sub active" id="orcSub-orcamentos" onclick="switchOrcSub('orcamentos')"><i class="bi bi-file-earmark-text me-1"></i>Orçamentos</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-catalogo" onclick="switchOrcSub('catalogo')"><i class="bi bi-box-seam me-1"></i>Catálogo</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-comissoes" onclick="switchOrcSub('comissoes')"><i class="bi bi-cash-coin me-1"></i>Comissões</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-metas" onclick="switchOrcSub('metas')"><i class="bi bi-bullseye me-1"></i>Metas</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-dashboard" onclick="switchOrcSub('dashboard')"><i class="bi bi-bar-chart-line me-1"></i>Dashboard</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-proposta" onclick="switchOrcSub('proposta')"><i class="bi bi-stars me-1"></i>Proposta IA</button></li>
    <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcSub-composicao" onclick="switchOrcSub('composicao')"><i class="bi bi-puzzle me-1"></i>Composição</button></li>
  </ul>

  <!-- ── ORÇAMENTOS ── -->
  <div id="orcPane-orcamentos">
    <div class="lte-toolbar mb-3">
      <div class="lte-toolbar__row">
        <div class="lte-toolbar__filters">
          <select id="orcFiltroStatus" class="form-select form-select-sm" style="width:auto;min-width:150px" onchange="loadOrcamentos()">
            <option value="">Status: todos</option>
            <option value="rascunho">Rascunho</option>
            <option value="enviado">Enviado</option>
            <option value="aprovado">Aprovado</option>
            <option value="reprovado">Reprovado</option>
            <option value="cancelado">Cancelado</option>
            <option value="expirado">Expirado</option>
          </select>
          <select id="orcFiltroVendedor" class="form-select form-select-sm" style="width:auto;min-width:160px" onchange="loadOrcamentos()">
            <option value="">Vendedor: todos</option>
          </select>
          <div class="input-group input-group-sm" style="width:auto">
            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
            <input type="month" id="orcFiltroMes" class="form-control" style="width:150px" onchange="loadOrcamentos()">
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="orcExportCsv('orcamentos')" title="Exportar CSV"><i class="bi bi-download me-1"></i>CSV</button>
        </div>
      </div>
    </div>
    <div class="card lte-panel">
      <div class="lte-panel__body p-0">
        <div class="lte-table-wrap" id="orcTabelaOrcamentos"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div>
      </div>
    </div>
  </div>

  <!-- ── CATÁLOGO ── -->
  <div id="orcPane-catalogo" style="display:none">
    <ul class="nav nav-pills nav-sm lte-orc-subnav flex-wrap gap-1 mb-3">
      <li class="nav-item"><button type="button" class="nav-link fin-sub active" id="orcCatSub-produtos" onclick="switchOrcCatSub('produtos')"><i class="bi bi-box me-1"></i>Produtos</button></li>
      <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcCatSub-servicos" onclick="switchOrcCatSub('servicos')"><i class="bi bi-tools me-1"></i>Serviços</button></li>
      <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcCatSub-kits" onclick="switchOrcCatSub('kits')"><i class="bi bi-collection me-1"></i>Kits</button></li>
      <li class="nav-item"><button type="button" class="nav-link fin-sub" id="orcCatSub-condicoes" onclick="switchOrcCatSub('condicoes')"><i class="bi bi-credit-card me-1"></i>Cond. pagamento</button></li>
    </ul>

    <div id="orcCatPane-produtos">
      <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-primary" onclick="orcAbrirProduto()"><i class="bi bi-plus-lg me-1"></i>Produto</button></div>
      <div class="card lte-panel"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="orcTabelaProdutos"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div></div>
    </div>
    <div id="orcCatPane-servicos" style="display:none">
      <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-primary" onclick="orcAbrirServico()"><i class="bi bi-plus-lg me-1"></i>Serviço</button></div>
      <div class="card lte-panel"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="orcTabelaServicos"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div></div>
    </div>
    <div id="orcCatPane-kits" style="display:none">
      <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-primary" onclick="orcAbrirKit()"><i class="bi bi-plus-lg me-1"></i>Kit</button></div>
      <div class="card lte-panel"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="orcTabelaKits"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div></div>
    </div>
    <div id="orcCatPane-condicoes" style="display:none">
      <div class="card lte-panel">
        <div class="lte-panel__body lte-panel__body--pad">
          <p class="small text-secondary mb-3">Condições de pagamento disponíveis no formulário de orçamento — uma por linha.</p>
          <textarea id="orcCondicoesEdit" rows="10" class="form-control form-control-sm" placeholder="Uma condição por linha…"></textarea>
          <div class="d-flex justify-content-end mt-3">
            <button type="button" class="btn btn-sm btn-primary" onclick="salvarCondicoesPag()"><i class="bi bi-check-lg me-1"></i>Salvar condições</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── COMISSÕES ── -->
  <div id="orcPane-comissoes" style="display:none">
    <div class="lte-toolbar mb-3">
      <div class="lte-toolbar__row">
        <div class="lte-toolbar__filters">
          <select id="orcComFiltroVendedor" class="form-select form-select-sm" style="width:auto;min-width:160px" onchange="loadOrcComissoes()"><option value="">Vendedor: todos</option></select>
          <select id="orcComFiltroStatus" class="form-select form-select-sm" style="width:auto;min-width:150px" onchange="loadOrcComissoes()">
            <option value="">Status: todos</option>
            <option value="pendente">Pendente</option>
            <option value="aprovada">Aprovada</option>
            <option value="paga">Paga</option>
            <option value="cancelada">Cancelada</option>
          </select>
          <div class="input-group input-group-sm" style="width:auto">
            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
            <input type="month" id="orcComFiltroMes" class="form-control" style="width:150px" onchange="loadOrcComissoes()">
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="orcExportCsv('comissoes')"><i class="bi bi-download me-1"></i>CSV</button>
        </div>
      </div>
    </div>
    <div class="card lte-panel"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="orcTabelaComissoes"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div></div>
  </div>

  <!-- ── METAS ── -->
  <div id="orcPane-metas" style="display:none">
    <div class="lte-toolbar mb-3">
      <div class="lte-toolbar__row">
        <div class="lte-toolbar__filters">
          <div class="input-group input-group-sm" style="width:auto">
            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
            <input type="month" id="orcMetaFiltroMes" class="form-control" style="width:150px" onchange="loadOrcMetas()">
          </div>
        </div>
        <button type="button" class="btn btn-sm btn-primary" onclick="orcAbrirMeta()"><i class="bi bi-plus-lg me-1"></i>Nova meta</button>
      </div>
    </div>
    <div class="card lte-panel"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="orcTabelaMetas"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div></div>
  </div>

  <!-- ── DASHBOARD ── -->
  <div id="orcPane-dashboard" style="display:none">
    <div class="lte-toolbar mb-3">
      <div class="lte-toolbar__row">
        <div class="lte-toolbar__filters">
          <div class="input-group input-group-sm" style="width:auto">
            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
            <input type="month" id="orcDashMes" class="form-control" style="width:150px">
          </div>
          <button type="button" class="btn btn-sm btn-primary" onclick="loadOrcDashboard()"><i class="bi bi-arrow-repeat me-1"></i>Carregar</button>
        </div>
      </div>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-currency-dollar"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiReceita">—</div><div class="lte-kpi__label">Receita aprovada</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--primary"><div class="lte-kpi__icon"><i class="bi bi-send"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiEnviados">—</div><div class="lte-kpi__label">Enviados</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--info"><div class="lte-kpi__icon"><i class="bi bi-check2-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiAprovados">—</div><div class="lte-kpi__label">Aprovados</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--danger"><div class="lte-kpi__icon"><i class="bi bi-x-circle"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiReprovados">—</div><div class="lte-kpi__label">Reprov. / exp.</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi"><div class="lte-kpi__icon"><i class="bi bi-percent"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiMargem">—</div><div class="lte-kpi__label">Margem média</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--success"><div class="lte-kpi__icon"><i class="bi bi-graph-up"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiConversao">—</div><div class="lte-kpi__label">Conversão</div></div></div></div>
      <div class="col-lg-3 col-6"><div class="lte-kpi lte-kpi--warning"><div class="lte-kpi__icon"><i class="bi bi-wallet2"></i></div><div class="lte-kpi__body"><div class="lte-kpi__value" id="orcKpiComissoes">—</div><div class="lte-kpi__label">Comissões pend.</div></div></div></div>
    </div>
    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card lte-panel h-100">
          <div class="lte-panel__hdr"><span class="lte-panel__icon"><i class="bi bi-people"></i></span><div><div class="lte-panel__title">Por vendedor</div></div></div>
          <div class="lte-panel__body lte-panel__body--pad" id="orcDashPorVendedor"><div class="text-center py-4 small text-secondary">Selecione o período e clique em Carregar</div></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card lte-panel h-100">
          <div class="lte-panel__hdr"><span class="lte-panel__icon"><i class="bi bi-trophy"></i></span><div><div class="lte-panel__title">Ranking de kits</div></div></div>
          <div class="lte-panel__body lte-panel__body--pad" id="orcDashRankingKits"><div class="text-center py-4 small text-secondary">—</div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── PROPOSTA IA ── -->
  <div id="orcPane-proposta" style="display:none">
    <div class="card lte-panel mb-3">
      <div class="lte-panel__hdr">
        <span class="lte-panel__icon"><i class="bi bi-stars"></i></span>
        <div><div class="lte-panel__title">Gerar proposta comercial</div><div class="lte-panel__sub">Composição automática por tipo de solução</div></div>
      </div>
      <div class="lte-panel__body lte-panel__body--pad">
        <div class="row g-3 lte-orc-form">
          <div class="col-md-4"><label class="form-label">Tipo de solução</label><select id="propTipoSolucao" class="form-select form-select-sm orc-field-select"></select></div>
          <div class="col-md-4"><label class="form-label">Condomínio</label><select id="propCondominioId" class="form-select form-select-sm orc-field-select"></select></div>
          <div class="col-md-4"><label class="form-label">Nome do cliente</label><input id="propClienteNome" type="text" class="form-control form-control-sm orc-field-input"></div>
          <div class="col-md-4"><label class="form-label">E-mail</label><input id="propClienteEmail" type="email" class="form-control form-control-sm orc-field-input" placeholder="para envio da proposta"></div>
          <div class="col-md-4"><label class="form-label">Telefone</label><input id="propClienteTelefone" type="tel" class="form-control form-control-sm orc-field-input" placeholder="(00) 00000-0000"></div>
          <div class="col-md-2"><label class="form-label">Unidades</label><input id="propUnidades" type="number" min="0" value="0" class="form-control form-control-sm orc-field-input"></div>
          <div class="col-md-2"><label class="form-label">Torres</label><input id="propTorres" type="number" min="1" value="1" class="form-control form-control-sm orc-field-input"></div>
          <div class="col-md-4"><label class="form-label">Complexidade</label><select id="propComplexidade" class="form-select form-select-sm orc-field-select"><option value="simples">Simples</option><option value="media" selected>Média</option><option value="alta">Alta</option></select></div>
          <div class="col-md-4"><label class="form-label">Mensalidade (R$/mês)</label><input id="propMensalidadeProposta" type="text" class="form-control form-control-sm orc-field-input" placeholder="monitoramento" inputmode="decimal"></div>
        </div>
        <div id="propCamposIndiv" class="lte-orc-block mt-3" style="display:none">
          <div class="lte-sec mb-2"><i class="bi bi-broadcast"></i> Medição e infraestrutura RF</div>
          <div class="form-check mb-1"><input class="form-check-input" type="radio" name="propMedidor" id="propMedNao" value="nao" checked><label class="form-check-label small" for="propMedNao">Sem hidrômetro compatível (hidrômetro + sensor)</label></div>
          <div class="form-check mb-3"><input class="form-check-input" type="radio" name="propMedidor" id="propMedSim" value="sim"><label class="form-check-label small" for="propMedSim">Com hidrômetro compatível (só sensor)</label></div>
          <div class="row g-2">
            <div class="col-md-4"><label class="form-label">Gateways</label><input id="propGateways" type="number" min="1" value="1" class="form-control form-control-sm orc-field-input"></div>
            <div class="col-md-4"><label class="form-label">Andares / torre</label><input id="propAndares" type="number" min="1" value="1" class="form-control form-control-sm orc-field-input"></div>
            <div class="col-md-4"><label class="form-label">Relógios / andar</label><input id="propMedidoresAndar" type="number" min="0" value="0" placeholder="auto" class="form-control form-control-sm orc-field-input"></div>
          </div>
          <p class="form-text mt-2 mb-0">Transmissor: até 4 relógios por aparelho (~30 m).</p>
        </div>
        <div id="propDespesasBox" class="mt-3"></div>
        <div class="d-flex flex-wrap gap-3 my-3">
          <div class="form-check"><input class="form-check-input" type="checkbox" id="propTomFormal" checked><label class="form-check-label small" for="propTomFormal">Tom formal (assembleia)</label></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" id="propTomWhatsapp"><label class="form-check-label small" for="propTomWhatsapp">Resumo WhatsApp</label></div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="propPreviewComposicao()"><i class="bi bi-eye me-1"></i>Pré-visualizar</button>
          <button type="button" class="btn btn-sm btn-primary" onclick="propCriarRascunho()"><i class="bi bi-magic me-1"></i>Gerar rascunho</button>
        </div>
      </div>
    </div>
    <div class="card lte-panel mb-3"><div class="lte-panel__body p-0"><div class="lte-table-wrap" id="propPreviewTabela"><div class="empty p-4 text-center small text-secondary">Pré-visualize a composição</div></div></div></div>
    <div class="card lte-panel">
      <div class="lte-panel__hdr lte-panel__hdr--row">
        <span class="lte-panel__icon"><i class="bi bi-list-ul"></i></span>
        <div class="lte-panel__title">Propostas geradas</div>
        <select id="propListaFiltroStatus" class="form-select form-select-sm ms-auto" style="width:auto;min-width:10rem" onchange="propLoadLista()">
          <option value="">Todos os status</option>
          <option value="rascunho">Rascunho</option>
          <option value="enviado">Enviado</option>
          <option value="visualizado">Visualizado</option>
          <option value="aprovado">Aprovado</option>
          <option value="expirado">Expirado</option>
        </select>
      </div>
      <div class="lte-panel__body p-0"><div class="lte-table-wrap" id="propListaPropostas"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div>
    </div>
  </div>

  <!-- ── COMPOSIÇÃO ── -->
  <div id="orcPane-composicao" style="display:none">
    <div class="lte-toolbar mb-3">
      <div class="lte-toolbar__row">
        <select id="propCompTipo" class="form-select form-select-sm orc-field-select--wide" style="max-width:320px" onchange="propOnCompTipoChange()"></select>
        <button type="button" class="btn btn-sm btn-primary ms-auto" id="propBtnNovoItem" onclick="propAbrirNovoItem()"><i class="bi bi-plus-lg me-1"></i>Novo item</button>
      </div>
    </div>
    <ul class="nav nav-pills nav-sm lte-orc-subnav flex-wrap gap-1 mb-3">
      <li class="nav-item"><button type="button" class="nav-link fin-sub active" id="propCompSub-itens" onclick="propSwitchCompSub('itens')">Itens e mão de obra</button></li>
      <li class="nav-item"><button type="button" class="nav-link fin-sub" id="propCompSub-textos" onclick="propSwitchCompSub('textos')">Textos da proposta</button></li>
    </ul>
    <div class="card lte-panel prop-comp-panel" id="propCompPanelItens">
      <div class="lte-panel__body p-0"><div class="lte-table-wrap" id="propComposicaoAdmin"><div class="empty p-4 text-center"><span class="spinner-border spinner-border-sm"></span></div></div></div>
    </div>
    <div class="card lte-panel prop-comp-panel" id="propCompPanelTextos" style="display:none">
      <div class="lte-panel__body lte-panel__body--pad" id="propComposicaoTextos"></div>
    </div>
  </div>

</div>
