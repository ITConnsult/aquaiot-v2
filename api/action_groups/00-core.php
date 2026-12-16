<?php
declare(strict_types=1);

return [
    'auth' => [
        'login', 'logout', 'me', 'meus_sistemas', 'cliente_trocar_senha', 'meu_perfil_get', 'meu_perfil_salvar', 'login_2fa', '2fa_status', '2fa_iniciar', '2fa_confirmar', '2fa_recuperacao', '2fa_desativar',
        'cliente_whatsapp_get', 'cliente_whatsapp_save',
        'cliente_branding',
        'esqueci_senha', 'verificar_token_reset', 'redefinir_senha',
        'conta_passkey_opcoes', 'conta_passkey_login', 'conta_ir_hidro',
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
    'push' => [
        'push_subscribe', 'push_unsubscribe', 'push_status', 'push_test',
    ],
    'dashboard_layout' => [
        'dashboard_layout_save', 'dashboard_layout_load', 'dashboard_layout_reset',
        'dashboard_layout_list', 'dashboard_layout_delete',
    ],
];
