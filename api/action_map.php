<?php
/**
 * Mapa único: nome da ação (?action=) → ficheiro em actions/{nome}.php (sem extensão).
 * Agrupado por módulo apenas para leitura; o array devolvido é plano.
 */
declare(strict_types=1);

$groups = [
    'auth' => [
        'login', 'logout', 'me', 'meus_sistemas', 'cliente_trocar_senha',
        'cliente_whatsapp_get', 'cliente_whatsapp_save',
        'esqueci_senha', 'verificar_token_reset', 'redefinir_senha',
    ],
    'client' => [
        'status', 'dashboard', 'consumo', 'consumo_mcx', 'eventos', 'sistema_config',
        'nivel', 'demo', 'io_config_get', 'alertas_get', 'autonomia_get',
    ],
    'historico' => [
        'nivel_historico', 'nivel_historico_cache_clear', 'consumo_volume', 'nivel_historico_mcx',
    ],
    'faturas' => [
        'fatura_upload', 'fatura_listar', 'fatura_download', 'resumo_mensal_computar',
        'fatura_analisar', 'resumo_mensal_listar', 'ia_consumo_analisar',
    ],
    'admin_clientes' => [
        'admin_clientes', 'admin_criar_cliente', 'admin_editar_cliente', 'admin_excluir_cliente',
        'buscar_cep',
    ],
    'admin_sistemas' => [
        'admin_sistemas_monitron', 'admin_locais', 'admin_permissoes', 'admin_salvar_permissoes',
        'admin_sistema_alterar', 'admin_local_alterar', 'admin_status_all', 'admin_sistema_status',
        'monitron_status', 'admin_monitron_api_health', 'admin_mqtt_ingest_health', 'admin_perfis_listar', 'admin_perfil_salvar', 'admin_perfil_excluir',
        'admin_scores_get', 'admin_sync_hardware', 'mcx_dispositivo_get', 'mcx_dispositivo_save',
        'admin_sistema_alias_save', 'admin_sistema_ativo_save',
    ],
    'admin_config' => [
        'admin_config_get', 'admin_config_update', 'admin_zerar_bomba', 'admin_calibracao_update',
        'admin_manutencao_get', 'admin_manutencao_configurar', 'admin_backup_salvar',
        'admin_backup_listar', 'admin_backup_restaurar', 'admin_backup_excluir',
        'admin_io_config_save', 'admin_alertas_get', 'admin_alertas_save', 'admin_alertas_defaults_save', 'admin_alertas_politicas_save', 'admin_alertas_historico',
    ],
    'push' => [
        'push_subscribe', 'push_unsubscribe', 'push_status', 'push_test',
    ],
    'dashboard_layout' => [
        'dashboard_layout_save', 'dashboard_layout_load', 'dashboard_layout_reset',
        'dashboard_layout_list', 'dashboard_layout_delete',
    ],
    'financeiro' => [
        'fin_dashboard', 'fin_cobrancas_listar', 'fin_gerar_mes', 'fin_registrar_pagamento',
        'fin_cancelar', 'fin_reabrir', 'fin_atualizar_atraso', 'fin_atualizar_vencimento',
        'fin_historico_condominio', 'fin_custos_listar', 'fin_custo_salvar', 'fin_custo_pagar',
        'fin_custo_excluir', 'fin_servicos_listar', 'fin_servico_salvar', 'fin_servico_pagar',
        'fin_servico_excluir',         'fin_condominios_listar', 'fin_sistemas_listar', 'fin_lucratividade',
        'fin_servicos_abertos', 'fin_gateway_status', 'fin_gateway_asaas_criar',
    ],
    'manutencoes' => [
        'admin_manutencoes_listar', 'admin_manutencao_salvar', 'admin_manutencao_excluir',
        'admin_manutencao_foto_download',
        'admin_fornecedores_listar', 'admin_fornecedor_salvar', 'admin_fornecedor_excluir',
        'admin_hidro_manual_listar', 'admin_hidro_manual_salvar', 'admin_hidro_manual_excluir',
        'admin_historico_csv', 'admin_consolidado_csv',
        'admin_calendario_vencimentos',
        'admin_reajuste_preview', 'admin_reajuste_aplicar',
        'admin_manut_tipos_listar', 'admin_manut_tipo_salvar', 'admin_manut_tipo_excluir',
        'admin_manut_contratos_listar', 'admin_manut_contrato_salvar',
        'admin_manut_contrato_excluir', 'admin_manut_contrato_executar',
    ],
    'chamados' => [
        'chamado_listar', 'chamado_get', 'chamado_abrir', 'chamado_responder',
        'chamado_status', 'chamado_fechar', 'chamado_stats',
        'chamado_alerta_visualizar',
    ],
    'admin_seguranca' => [
        'admin_rl_list', 'admin_rl_unblock', 'admin_rl_unblock_all',
    ],
    'admin_auditoria' => [
        'admin_auditoria',
    ],
    'admin_contratos' => [
        'admin_condominios_overview', 'admin_ficha_get', 'admin_cond_listar', 'admin_cond_get',
        'admin_cond_salvar', 'admin_cond_excluir', 'admin_cond_sistemas_salvar',
        'admin_cond_contrato_download', 'admin_cond_igpm', 'admin_cond_stats',
        'admin_planos_listar', 'admin_plano_salvar', 'admin_plano_excluir',
        'admin_resp_listar', 'admin_resp_salvar', 'admin_resp_excluir',
        'admin_bomba_listar', 'admin_bomba_salvar', 'admin_bomba_excluir',
        'admin_bomba_foto_download', 'admin_cond_relatorio', 'admin_bomba_qr',
    ],
    'rede' => [
        'rede_wan', 'rede_historico', 'rede_status', 'rede_sistemas_listar',
        'rede_dispositivos_listar', 'rede_dispositivo_salvar', 'rede_dispositivo_excluir',
        'rede_dispositivo_testar', 'rede_backup_criar', 'rede_backup_listar',
        'rede_backup_excluir', 'rede_backup_ver', 'rede_backup_restaurar',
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
];

$map = [];
foreach ($groups as $file => $actions) {
    foreach ($actions as $a) {
        if (isset($map[$a])) {
            throw new LogicException('Duplicate API route action: ' . $a);
        }
        $map[$a] = $file;
    }
}

return $map;
