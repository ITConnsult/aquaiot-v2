<?php
declare(strict_types=1);

return [
    'financeiro' => [
        'fin_dashboard', 'fin_cobrancas_listar', 'fin_gerar_mes', 'fin_registrar_pagamento',
        'fin_cancelar', 'fin_reabrir', 'fin_atualizar_atraso', 'fin_atualizar_vencimento',
        'fin_historico_condominio', 'fin_custos_listar', 'fin_custo_salvar', 'fin_custo_pagar',
        'fin_custo_excluir', 'fin_servicos_listar', 'fin_servico_salvar', 'fin_servico_pagar',
        'fin_servico_excluir', 'fin_condominios_listar', 'fin_sistemas_listar', 'fin_lucratividade',
        'fin_servicos_abertos', 'fin_gateway_status', 'fin_gateway_asaas_criar',
    ],
    'fin_empresa' => [
        'fe_meta', 'fe_aliquota_salvar',
        'fe_receitas_listar', 'fe_receita_salvar', 'fe_receita_excluir',
        'fe_recorrentes_listar', 'fe_recorrente_salvar', 'fe_recorrente_excluir', 'fe_recorrentes_gerar',
        'fe_caixa_listar', 'fe_caixa_get', 'fe_caixa_salvar', 'fe_caixa_excluir',
        'fe_resumo',
    ],
    'orcamento' => [
        'orc_produtos_listar', 'orc_produto_salvar', 'orc_produto_excluir',
        'orc_servicos_listar', 'orc_servico_salvar', 'orc_servico_excluir',
        'orc_kits_listar', 'orc_kit_salvar', 'orc_kit_excluir',
        'orc_orcamentos_listar', 'orc_orcamento_get', 'orc_orcamento_salvar',
        'orc_orcamento_excluir', 'orc_orcamento_enviar', 'orc_orcamento_status',
        'orc_itens_salvar', 'orc_comissoes_listar', 'orc_comissao_pagar',
        'orc_metas_listar', 'orc_meta_salvar', 'orc_meta_excluir',
        'orc_dashboard', 'orc_condominios_listar', 'orc_vendedores_listar',
        'orc_aprovacao_get', 'orc_aprovacao_confirmar',
        'orc_export_csv', 'orc_converter_lead',
        'orc_condicoes_pag_get', 'orc_condicoes_pag_save',
    ],
    'proposta_comercial' => [
        'prop_tipos_listar', 'prop_composicao_get', 'prop_compor_preview',
        'prop_item_catalogo_salvar', 'prop_item_criar', 'prop_item_excluir',
        'prop_mao_obra_salvar', 'prop_despesa_salvar',
        'prop_textos_narrativa_get', 'prop_textos_narrativa_salvar',
        'prop_criar_rascunho',
        'prop_listar', 'prop_get', 'prop_enviar',
        'prop_aprovacao_get', 'prop_aprovar', 'prop_registrar_pdf',
    ],
];
