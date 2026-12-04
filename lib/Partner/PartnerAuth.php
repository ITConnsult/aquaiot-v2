<?php

declare(strict_types=1);

/**
 * Autenticação M2M por API Key (Bearer / X-API-Key).
 * Prefixo: aq_live_ | aq_test_
 */
class PartnerAuth
{
    /**
     * @return array{
     *   parceiro: array<string,mixed>,
     *   api_key: array<string,mixed>,
     *   key_plain_prefix: string
     * }
     */
    public static function authenticateFromRequest(): array
    {
        $raw = self::extractBearerToken();
        if ($raw === '') {
            self::fail('UNAUTHORIZED', 'API key em falta (Authorization: Bearer ou X-API-Key)', 401);
        }
        if (!preg_match('/^(aq_live_|aq_test_)[A-Za-z0-9_-]{16,}$/', $raw)) {
            self::fail('UNAUTHORIZED', 'Formato de API key inválido', 401);
        }

        $hash = hash('sha256', $raw);
        $pdo  = db();
        $st   = $pdo->prepare("
            SELECT k.*, p.slug AS parceiro_slug, p.nome AS parceiro_nome, p.ambiente AS parceiro_ambiente,
                   p.rate_limit_rpm AS parceiro_rpm, p.ativo AS parceiro_ativo, p.perfil_id
            FROM aq_parceiro_api_keys k
            INNER JOIN aq_parceiros p ON p.id = k.parceiro_id
            WHERE k.key_hash = ?
            LIMIT 1
        ");
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            self::fail('UNAUTHORIZED', 'API key inválida', 401);
        }
        if (!empty($row['revogado_em'])) {
            self::fail('UNAUTHORIZED', 'API key revogada', 401);
        }
        if (!empty($row['expira_em']) && strtotime((string) $row['expira_em']) < time()) {
            self::fail('UNAUTHORIZED', 'API key expirada', 401);
        }
        if (!(int) $row['parceiro_ativo']) {
            self::fail('FORBIDDEN', 'Parceiro inactivo', 403);
        }

        $keyAmbiente = (string) ($row['ambiente'] ?? 'live');
        $expectedPrefix = $keyAmbiente === 'sandbox' ? 'aq_test_' : 'aq_live_';
        if (!str_starts_with($raw, $expectedPrefix)) {
            self::fail('UNAUTHORIZED', 'Prefixo da key não corresponde ao ambiente da chave', 401);
        }

        $pdo->prepare('UPDATE aq_parceiro_api_keys SET ultimo_uso_em = NOW(), ultimo_ip = ? WHERE id = ?')
            ->execute([self::clientIp(), (int) $row['id']]);

        $parceiro = [
            'id'             => (int) $row['parceiro_id'],
            'slug'           => (string) $row['parceiro_slug'],
            'nome'           => (string) $row['parceiro_nome'],
            'ambiente'       => (string) $row['parceiro_ambiente'],
            'rate_limit_rpm' => (int) $row['parceiro_rpm'],
            'perfil_id'      => $row['perfil_id'] !== null ? (int) $row['perfil_id'] : null,
        ];
        $apiKey = [
            'id'             => (int) $row['id'],
            'nome'           => (string) $row['nome'],
            'ambiente'       => $keyAmbiente,
            'rate_limit_rpm' => $row['rate_limit_rpm'] !== null ? (int) $row['rate_limit_rpm'] : null,
            'key_prefix'     => (string) $row['key_prefix'],
        ];

        return [
            'parceiro'         => $parceiro,
            'api_key'          => $apiKey,
            'key_plain_prefix' => substr($raw, 0, 12),
        ];
    }

    /** Gera chave e devolve [plain, prefix, hash]. */
    public static function generateKey(string $ambiente = 'live'): array
    {
        $prefix = $ambiente === 'sandbox' ? 'aq_test_' : 'aq_live_';
        $plain  = $prefix . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $visible = substr($plain, 0, 16);

        return [
            'plain'  => $plain,
            'prefix' => $visible,
            'hash'   => hash('sha256', $plain),
        ];
    }

    private static function extractBearerToken(): string
    {
        $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $auth, $m)) {
            return trim($m[1]);
        }
        $x = trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));

        return $x;
    }

    public static function clientIp(): string
    {
        if (function_exists('aquaiot_request_real_ip')) {
            return aquaiot_request_real_ip();
        }

        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /** @return never */
    private static function fail(string $code, string $message, int $http): void
    {
        PartnerHttp::error($code, $message, $http);
    }
}
