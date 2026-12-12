<?php
declare(strict_types=1);

return [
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
    'admin_seguranca' => [
        'admin_rl_list', 'admin_rl_unblock', 'admin_rl_unblock_all',
    ],
    'admin_auditoria' => [
        'admin_auditoria',
    ],
    'admin_contratos' => [
        'admin_condominios_overview', 'admin_ficha_get', 'admin_cond_listar', 'admin_cond_get',
        'admin_cond_salvar', 'admin_cond_excluir', 'admin_cond_cancelar', 'admin_cond_reativar', 'admin_cond_sistemas_salvar',
        'admin_cond_contrato_download', 'admin_cond_igpm', 'admin_cond_stats',
        'admin_planos_listar', 'admin_plano_salvar', 'admin_plano_excluir',
        'admin_resp_listar', 'admin_resp_salvar', 'admin_resp_excluir',
        'admin_bomba_listar', 'admin_bomba_salvar', 'admin_bomba_excluir',
        'admin_bomba_foto_download', 'admin_cond_relatorio', 'admin_bomba_qr',
    ],
];
