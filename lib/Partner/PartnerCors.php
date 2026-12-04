<?php

declare(strict_types=1);

/**
 * CORS por origem cadastrada em aq_parceiro_origens_cors (F3).
 */
class PartnerCors
{
    public static function applyForOptions(): void
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '') {
            return;
        }
        if (self::originKnown($origin)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
            header('Access-Control-Max-Age: 86400');
        }
    }

    /** @param array<string,mixed> $parceiro */
    public static function applyForPartner(array $parceiro, string $origin): void
    {
        if ($origin === '') {
            return;
        }
        $pid = (int) ($parceiro['id'] ?? 0);
        if ($pid <= 0) {
            return;
        }
        $st = db()->prepare('SELECT 1 FROM aq_parceiro_origens_cors WHERE parceiro_id = ? AND origem = ? AND ativo = 1 LIMIT 1');
        $st->execute([$pid, $origin]);
        if ($st->fetchColumn()) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
        }
    }

    public static function originKnown(string $origin): bool
    {
        static $cache = null;
        if ($cache === null) {
            try {
                $cache = db()->query('SELECT DISTINCT origem FROM aq_parceiro_origens_cors WHERE ativo = 1')
                    ->fetchAll(PDO::FETCH_COLUMN) ?: [];
            } catch (Throwable $e) {
                $cache = [];
            }
        }

        return in_array($origin, $cache, true);
    }
}
