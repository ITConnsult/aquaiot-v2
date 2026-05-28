<?php

require_once __DIR__ . '/WhatsAppProviderInterface.php';
require_once __DIR__ . '/WhatsAppNullAdapter.php';
require_once __DIR__ . '/WhatsAppZApiAdapter.php';
require_once __DIR__ . '/WhatsAppConfig.php';

final class WhatsAppProviderFactory
{
    public static function fromPdo(PDO $pdo): WhatsAppProviderInterface
    {
        $cfg = WhatsAppConfig::resolve($pdo);

        if ($cfg['provider'] === 'zapi' && WhatsAppConfig::zapiCredenciaisOk($cfg)) {
            return new WhatsAppZApiAdapter(
                $cfg['zapi_base_url'],
                $cfg['zapi_instance_id'],
                $cfg['zapi_instance_token'],
                $cfg['zapi_client_token']
            );
        }

        if ($cfg['provider'] === 'meta') {
            return new WhatsAppNullAdapter('meta_not_implemented');
        }

        if ($cfg['provider'] === 'zapi') {
            return new WhatsAppNullAdapter('zapi_incomplete_credentials');
        }

        return new WhatsAppNullAdapter('disabled');
    }
}
