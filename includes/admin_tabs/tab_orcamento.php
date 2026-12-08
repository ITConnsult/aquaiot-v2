    <div class="tab-content" id="tab-orcamento">
      <div class="page-header">
        <div>
          <div class="page-title">Orçamentos</div>
          <div class="page-sub">Catálogo, propostas comerciais, comissões e metas de vendas</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="orcNovoOrcamento()">+ Novo Orçamento</button>
        </div>
      </div>

      <!-- Sub-tabs -->
      <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1.2rem;flex-wrap:wrap;padding-bottom:.4rem">
        <button class="fin-sub" id="orcSub-pedidos" onclick="switchOrcSub('pedidos')">🌐 Pedidos do site <span id="spBadgeSub" class="sp-badge" style="display:none"></span></button>
        <button class="fin-sub active" id="orcSub-orcamentos" onclick="switchOrcSub('orcamentos')">📋 Orçamentos</button>
        <button class="fin-sub" id="orcSub-catalogo" onclick="switchOrcSub('catalogo')">📦 Catálogo</button>
        <button class="fin-sub" id="orcSub-comissoes" onclick="switchOrcSub('comissoes')">💰 Comissões</button>
        <button class="fin-sub" id="orcSub-metas" onclick="switchOrcSub('metas')">🎯 Metas</button>
        <button class="fin-sub" id="orcSub-dashboard" onclick="switchOrcSub('dashboard')">📊 Dashboard</button>
        <button class="fin-sub" id="orcSub-proposta" onclick="switchOrcSub('proposta')">✨ Proposta IA</button>
        <button class="fin-sub" id="orcSub-composicao" onclick="switchOrcSub('composicao')">🧩 Composição</button>
      </div>

      <!-- ── PEDIDOS DO SITE (orçamento rápido em aquaiot.com.br/orcamento/) ── -->
      <div id="orcPane-pedidos" style="display:none">
        <div class="sp-resumo" id="spResumo"></div>
        <div style="display:flex;gap:.6rem;margin:.9rem 0 .8rem;flex-wrap:wrap;align-items:center">
          <input type="month" id="spFiltroMes" onchange="spCarregar()" class="sp-inp">
          <select id="spFiltroStatus" onchange="spCarregar()" class="sp-inp"><option value="">Todos os status</option></select>
          <select id="spFiltroServico" onchange="spCarregar()" class="sp-inp">
            <option value="">Todos os serviços</option>
            <option value="agua">Água</option>
            <option value="gas">Gás</option>
            <option value="reservatorio">Reservatório</option>
            <option value="bombas">Bombas</option>
          </select>
          <input type="search" id="spBusca" placeholder="Buscar nome, condomínio, cidade…" oninput="spBuscaDebounce()" class="sp-inp" style="min-width:220px">
          <div style="flex:1"></div>
          <button type="button" class="btn btn-outline" style="padding:.35rem .7rem;font-size:.75rem" onclick="document.getElementById('spFiltroMes').value='';spCarregar()">Todos os meses</button>
          <a class="btn btn-outline" style="padding:.35rem .7rem;font-size:.75rem;text-decoration:none" href="/orcamento/" target="_blank" rel="noopener">Abrir página ↗</a>
        </div>
        <div class="panel"><div id="spTabela"><div class="empty"><span class="spinner"></span></div></div></div>
      </div>

      <!-- Detalhe do pedido -->
      <div class="modal-bg" id="modalSitePedido">
        <div class="modal" style="max-width:640px;width:95vw">
          <div class="modal-header">
            <h3 id="spModalTitulo">Pedido</h3>
            <button class="modal-close" onclick="closeModal('modalSitePedido')">✕</button>
          </div>
          <div id="spModalCorpo"></div>
        </div>
      </div>

      <!-- ── ORÇAMENTOS ── -->
      <div id="orcPane-orcamentos">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcFiltroStatus" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="rascunho">Rascunho</option>
            <option value="enviado">Enviado</option>
            <option value="aprovado">Aprovado</option>
            <option value="reprovado">Reprovado</option>
            <option value="cancelado">Cancelado</option>
            <option value="expirado">Expirado</option>
          </select>
          <select id="orcFiltroVendedor" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <input type="month" id="orcFiltroMes" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button type="button" class="btn btn-outline" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('orcamentos')" title="Exportar lista de orçamentos em CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaOrcamentos"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── CATÁLOGO ── -->
      <div id="orcPane-catalogo" style="display:none">
        <!-- Sub-tabs catálogo -->
        <div style="display:flex;gap:.3rem;margin-bottom:1rem">
          <button class="fin-sub active" id="orcCatSub-produtos" onclick="switchOrcCatSub('produtos')" style="font-size:.74rem">Produtos</button>
          <button class="fin-sub" id="orcCatSub-servicos" onclick="switchOrcCatSub('servicos')" style="font-size:.74rem">Serviços</button>
          <button class="fin-sub" id="orcCatSub-kits" onclick="switchOrcCatSub('kits')" style="font-size:.74rem">Kits</button>
          <button class="fin-sub" id="orcCatSub-condicoes" onclick="switchOrcCatSub('condicoes')" style="font-size:.74rem">💳 Cond. Pagamento</button>
        </div>

        <div id="orcCatPane-produtos">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirProduto()">+ Produto</button>
          </div>
          <div class="panel">
            <div id="orcTabelaProdutos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-servicos" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirServico()">+ Serviço</button>
          </div>
          <div class="panel">
            <div id="orcTabelaServicos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-kits" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirKit()">+ Kit</button>
          </div>
          <div class="panel">
            <div id="orcTabelaKits"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-condicoes" style="display:none">
          <div class="panel" style="padding:1rem">
            <p style="font-size:.78rem;color:var(--txt2);margin-bottom:.8rem">Lista de condições de pagamento que aparece como opções no formulário de orçamento. Uma por linha.</p>
            <textarea id="orcCondicoesEdit" rows="10" placeholder="Uma condição por linha..." style="width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:7px;padding:.6rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.84rem;resize:vertical;outline:none;line-height:1.7"></textarea>
            <div style="display:flex;justify-content:flex-end;margin-top:.7rem">
              <button class="btn btn-primary" onclick="salvarCondicoesPag()">💾 Salvar condições</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ── COMISSÕES ── -->
      <div id="orcPane-comissoes" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcComFiltroVendedor" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <select id="orcComFiltroStatus" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="pendente">Pendente</option>
            <option value="aprovada">Aprovada</option>
            <option value="paga">Paga</option>
            <option value="cancelada">Cancelada</option>
          </select>
          <input type="month" id="orcComFiltroMes" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('comissoes')" title="Exportar CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaComissoes"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── METAS ── -->
      <div id="orcPane-metas" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;align-items:center">
          <input type="month" id="orcMetaFiltroMes" onchange="loadOrcMetas()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn btn-primary" onclick="orcAbrirMeta()">+ Nova Meta</button>
        </div>
        <div class="panel">
          <div id="orcTabelaMetas"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── DASHBOARD ── -->
      <div id="orcPane-dashboard" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:1rem;align-items:center">
          <input type="month" id="orcDashMes" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <button class="btn btn-primary" onclick="loadOrcDashboard()">Carregar</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.9rem;margin-bottom:1.2rem">
          <div class="kpi-card green"><div class="kpi-label">Receita Aprovada</div><div class="kpi-val green sm" id="orcKpiReceita">—</div></div>
          <div class="kpi-card blue"><div class="kpi-label">Orçamentos Enviados</div><div class="kpi-val blue sm" id="orcKpiEnviados">—</div></div>
          <div class="kpi-card amber"><div class="kpi-label">Aprovados</div><div class="kpi-val amber sm" id="orcKpiAprovados">—</div></div>
          <div class="kpi-card red"><div class="kpi-label">Reprovados / Exp.</div><div class="kpi-val red sm" id="orcKpiReprovados">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Margem Média</div><div class="kpi-val sm" id="orcKpiMargem" style="color:var(--cyan)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Taxa de Conversão</div><div class="kpi-val sm" id="orcKpiConversao" style="color:var(--green)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Comissões (pend.)</div><div class="kpi-val sm" id="orcKpiComissoes" style="color:var(--amber)">—</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.9rem">
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Por Vendedor</div>
            <div id="orcDashPorVendedor"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">Selecione o período e clique em Carregar</span></div></div>
          </div>
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Ranking de Kits</div>
            <div id="orcDashRankingKits"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">—</span></div></div>
          </div>
        </div>
      </div>
      <div id="orcPane-proposta" style="display:none">
        <div class="panel" style="padding:1rem;margin-bottom:1rem">
          <p style="font-size:.78rem;color:var(--txt2);margin-bottom:1rem">Composição por tipo de solução.</p>
          <div class="prop-field-grid">
            <label class="prop-field-label">Tipo de solução<select id="propTipoSolucao" class="orc-field-select"></select></label>
            <label class="prop-field-label">Condomínio<select id="propCondominioId" class="orc-field-select"></select></label>
            <label class="prop-field-label">Nome do cliente<input id="propClienteNome" type="text" class="orc-field-input"></label>
            <label class="prop-field-label">E-mail do cliente<input id="propClienteEmail" type="email" class="orc-field-input" placeholder="para envio da proposta"></label>
            <label class="prop-field-label">Telefone<input id="propClienteTelefone" type="tel" class="orc-field-input" placeholder="(00) 00000-0000"></label>
            <label class="prop-field-label">Unidades<input id="propUnidades" type="number" min="0" value="0" class="orc-field-input"></label>
            <label class="prop-field-label">Torres<input id="propTorres" type="number" min="1" value="1" class="orc-field-input"></label>
            <label class="prop-field-label">Complexidade<select id="propComplexidade" class="orc-field-select"><option value="simples">Simples</option><option value="media" selected>Média</option><option value="alta">Alta</option></select></label>
            <label class="prop-field-label">Mensalidade (R$/mês)<input id="propMensalidadeProposta" type="text" class="orc-field-input" placeholder="monitoramento da plataforma" inputmode="decimal"></label>
          </div>
          <div id="propCamposIndiv" style="display:none;margin-bottom:1rem;padding:.75rem;border:1px solid var(--rim);border-radius:8px">
            <div style="font-size:.72rem;font-weight:700;color:var(--cyan);margin-bottom:.5rem">Medição e infraestrutura RF</div>
            <label style="font-size:.78rem;display:flex;gap:.5rem;margin-bottom:.35rem"><input type="radio" name="propMedidor" value="nao" checked> Sem hidrômetro compatível (hidrômetro + sensor)</label>
            <label style="font-size:.78rem;display:flex;gap:.5rem;margin-bottom:.75rem"><input type="radio" name="propMedidor" value="sim"> Com hidrômetro compatível (só sensor)</label>
            <div class="prop-field-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.6rem;margin-bottom:0">
              <label class="prop-field-label">Gateways <span style="font-weight:400">(mín. 1)</span><input id="propGateways" type="number" min="1" value="1" class="orc-field-input"></label>
              <label class="prop-field-label">Andares por torre<input id="propAndares" type="number" min="1" value="1" class="orc-field-input"></label>
              <label class="prop-field-label">Relógios/andar <span style="font-weight:400">(opc.)</span><input id="propMedidoresAndar" type="number" min="0" value="0" placeholder="auto" class="orc-field-input"></label>
            </div>
            <p style="font-size:.68rem;color:var(--txt3);margin-top:.5rem;line-height:1.45">Transmissor obrigatório: até 4 relógios por aparelho (~30 m). Ex.: 5 andares × 3 relógios = 5 transmissores.</p>
          </div>
          <div id="propDespesasBox" style="margin-bottom:1rem"></div>
          <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-bottom:.85rem;font-size:.78rem">
            <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer"><input type="checkbox" id="propTomFormal" checked> Tom formal (assembleia)</label>
            <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer"><input type="checkbox" id="propTomWhatsapp"> Resumo WhatsApp (futuro IA)</label>
          </div>
          <button class="btn" type="button" onclick="propPreviewComposicao()">Pré-visualizar</button>
          <button class="btn btn-primary" type="button" onclick="propCriarRascunho()">Gerar rascunho</button>
        </div>
        <div class="panel"><div id="propPreviewTabela"><div class="empty" style="color:var(--txt3)">Pré-visualize a composição</div></div></div>
        <div class="panel" style="margin-top:1rem;padding:1rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;flex-wrap:wrap;gap:.5rem">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3)">Propostas geradas</div>
            <select id="propListaFiltroStatus" class="orc-field-select" style="width:auto;min-width:10rem" onchange="propLoadLista()">
              <option value="">Todos os status</option>
              <option value="rascunho">Rascunho</option>
              <option value="enviado">Enviado</option>
              <option value="visualizado">Visualizado</option>
              <option value="aprovado">Aprovado</option>
              <option value="expirado">Expirado</option>
            </select>
          </div>
          <div id="propListaPropostas"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>
      <div id="orcPane-composicao" style="display:none">
        <div class="orc-toolbar prop-comp-toolbar">
          <select id="propCompTipo" class="orc-field-select orc-field-select--wide" onchange="propOnCompTipoChange()"></select>
          <button type="button" class="btn btn-primary" id="propBtnNovoItem" onclick="propAbrirNovoItem()">+ Novo item</button>
        </div>
        <div class="fin-sub prop-comp-subtabs">
          <button type="button" class="fin-sub active" id="propCompSub-itens" onclick="propSwitchCompSub('itens')">Itens e mão de obra</button>
          <button type="button" class="fin-sub" id="propCompSub-textos" onclick="propSwitchCompSub('textos')">Textos da proposta</button>
        </div>
        <div class="panel prop-comp-panel" id="propCompPanelItens">
          <div id="propComposicaoAdmin"><div class="empty"><span class="spinner"></span></div></div>
        </div>
        <div class="panel prop-comp-panel" id="propCompPanelTextos" style="display:none">
          <div id="propComposicaoTextos"></div>
        </div>
      </div>
    </div><!-- /tab-orcamento -->
