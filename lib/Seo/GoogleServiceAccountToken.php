<?php

declare(strict_types=1);

/**
 * OAuth2 access token para Google APIs via service account (JWT bearer).
 */
class GoogleServiceAccountToken
{
    /** @var array<string, array{token:string,exp:int}> */
    private static array $cache = [];

    public static function isConfigured(): bool
    {
        return self::credentialsPath() !== null;
    }

    public static function credentialsPath(): ?string
    {
        $raw = trim((string) ($_ENV['GSC_SERVICE_ACCOUNT_JSON'] ?? ''));
        if ($raw === '') {
            return null;
        }
        if ($raw[0] === '{') {
            return null;
        }
        $candidates = [$raw];
        if ($raw[0] !== '/') {
            $candidates[] = dirname(__DIR__, 2) . '/private/' . ltrim($raw, '/');
            $candidates[] = dirname(__DIR__, 3) . '/private/' . ltrim($raw, '/');
        }
        foreach ($candidates as $path) {
            if (is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @param list<string> $scopes
     */
    public static function getAccessToken(array $scopes): ?string
    {
        $path = self::credentialsPath();
        if ($path === null) {
            return null;
        }
        sort($scopes);
        $cacheKey = $path . '|' . implode(',', $scopes);
        if (isset(self::$cache[$cacheKey]) && self::$cache[$cacheKey]['exp'] > time() + 60) {
            return self::$cache[$cacheKey]['token'];
        }

        $json = json_decode((string) file_get_contents($path), true);
        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            error_log('[GSC] JSON de service account inválido');

            return null;
        }

        $now = time();
        $jwt = self::buildJwt(
            (string) $json['client_email'],
            (string) $json['private_key'],
            implode(' ', $scopes),
            $now
        );
        if ($jwt === null) {
            return null;
        }

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || ! is_string($resp)) {
            error_log('[GSC] Falha ao obter token HTTP ' . $code);

            return null;
        }
        $data = json_decode($resp, true);
        if (! is_array($data) || empty($data['access_token'])) {
            error_log('[GSC] Resposta token inválida');

            return null;
        }
        $token = (string) $data['access_token'];
        $exp   = $now + (int) ($data['expires_in'] ?? 3600);
        self::$cache[$cacheKey] = ['token' => $token, 'exp' => $exp];

        return $token;
    }

    private static function buildJwt(string $email, string $privateKey, string $scope, int $now): ?string
    {
        $header  = self::b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $payload = self::b64url(json_encode([
            'iss'   => $email,
            'scope' => $scope,
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ], JSON_UNESCAPED_SLASHES));
        $input   = $header . '.' . $payload;
        $sig     = '';
        $ok      = openssl_sign($input, $sig, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $ok) {
            error_log('[GSC] openssl_sign falhou');

            return null;
        }

        return $input . '.' . self::b64url($sig);
    }

    private static function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
