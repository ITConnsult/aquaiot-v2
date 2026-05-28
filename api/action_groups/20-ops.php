<?php
declare(strict_types=1);

return [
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
    'rede' => [
        'rede_wan', 'rede_historico', 'rede_status', 'rede_sistemas_listar',
        'rede_dispositivos_listar', 'rede_dispositivo_salvar', 'rede_dispositivo_excluir',
        'rede_dispositivo_testar', 'rede_backup_criar', 'rede_backup_listar',
        'rede_backup_excluir', 'rede_backup_ver', 'rede_backup_restaurar',
    ],
    'whatsapp_inbox' => [
        'wa_inbox_threads', 'wa_inbox_messages', 'wa_inbox_send', 'wa_inbox_send_media', 'wa_inbox_conversation_update',
        'wa_inbox_stats', 'wa_inbox_regras_get', 'wa_inbox_regras_save',
        'wa_inbox_contato_cliente', 'wa_inbox_contato_link', 'wa_inbox_contato_criar_cliente',
        'wa_inbox_contato_unlink', 'wa_inbox_conversation_vinculo', 'wa_zapi_webhook',
    ],
];
