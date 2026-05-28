<?php

/**
 * Lê configuração WhatsApp: constantes (.env via config.php) com override opcional em aq_config.
 *
 * Chaves opcionais em aq_config (coluna token = valor): whatsapp_provider, zapi_base_url,
 * zapi_instance_id, zapi_instance_token, zapi_client_token
 */
final class WhatsAppConfig
{
    private static function aqToken(PDO $pdo, string $chave): ?string
    {
        $st = $pdo->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
        $st->execute([$chave]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $v = trim((string)$row['token']);

        return $v === '' ? null : $v;
    }

    /**
     * A Z-API monta paths em /instances/... no host; qualquer path extra no BASE_URL
     * (ex. https://api.z-api.io/v1) faz o pedido cair noutro recurso → NOT_FOUND / JAX-RS.
     */
    private static function normalizeZapiBaseUrl(string $raw): string
    {
        $raw = rtrim(trim($raw), '/');
        if ($raw === '') {
            return 'https://api.z-api.io';
        }
        $p = parse_url($raw);
        if (empty($p['host'])) {
            return $raw;
        }
        $scheme = (($p['scheme'] ?? 'https') === 'http') ? 'http' : 'https';
        $host   = (string)$p['host'];
        $port   = isset($p['port']) ? ':' . (int)$p['port'] : '';

        return "{$scheme}://{$host}{$port}";
    }

    /**
     * @return array{
     *   provider:string,
     *   zapi_base_url:string,
     *   zapi_instance_id:string,
     *   zapi_instance_token:string,
     *   zapi_client_token:string
     * }
     */
    public static function resolve(PDO $pdo): array
    {
        $provider = strtolower(trim(WHATSAPP_PROVIDER));
        $base      = rtrim(ZAPI_BASE_URL, '/');
        $inst      = ZAPI_INSTANCE_ID;
        $tok       = ZAPI_INSTANCE_TOKEN;
        $client    = ZAPI_CLIENT_TOKEN;

        $pDb = self::aqToken($pdo, 'whatsapp_provider');
        if ($pDb !== null) {
            $provider = strtolower(trim($pDb));
        }
        foreach (
            [
                'zapi_base_url'       => &$base,
                'zapi_instance_id'    => &$inst,
                'zapi_instance_token' => &$tok,
                'zapi_client_token'   => &$client,
            ] as $key => &$ref
        ) {
            $v = self::aqToken($pdo, $key);
            if ($v !== null) {
                $ref = $key === 'zapi_base_url' ? rtrim($v, '/') : $v;
            }
        }

        if (!in_array($provider, ['none', 'zapi', 'meta'], true)) {
            $provider = 'none';
        }

        if ($provider === 'zapi') {
            $base = self::normalizeZapiBaseUrl($base);
        }

        return [
            'provider'            => $provider,
            'zapi_base_url'       => $base,
            'zapi_instance_id'    => $inst,
            'zapi_instance_token' => $tok,
            'zapi_client_token'   => $client,
        ];
    }

    public static function zapiCredenciaisOk(array $cfg): bool
    {
        return $cfg['provider'] === 'zapi'
            && $cfg['zapi_instance_id'] !== ''
            && $cfg['zapi_instance_token'] !== '';
    }
}
