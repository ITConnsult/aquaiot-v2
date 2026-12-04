<?php

declare(strict_types=1);

/** Rate limit MySQL (aq_config) — chaves partner:*. */
class PartnerRateLimit
{
    /** @param array<string,mixed> $parceiro @param array<string,mixed> $apiKey */
    public static function check(array $parceiro, array $apiKey, ?int $sistemaCodigo = null): void
    {
        $defaultRpm = (int) ($_ENV['PARTNER_DEFAULT_RATE_RPM'] ?? 120);
        $keyRpm     = $apiKey['rate_limit_rpm'] ?? null;
        $rpm        = $keyRpm !== null ? (int) $keyRpm : $defaultRpm;
        $partnerRpm = (int) ($parceiro['rate_limit_rpm'] ?? 600);
        $ip         = PartnerAuth::clientIp();

        self::rl('partner_key_' . (int) $apiKey['id'], $rpm, 60, $ip);
        self::rl('partner_org_' . (int) $parceiro['id'], $partnerRpm, 60, $ip);
        if ($sistemaCodigo !== null && $sistemaCodigo > 0) {
            self::rl('partner_sys_' . (int) $parceiro['id'] . '_' . $sistemaCodigo, 30, 60, $ip);
        }
    }

    private static function rl(string $key, int $max, int $windowSec, string $ip): void
    {
        if (function_exists('rl_check')) {
            rl_check($key, $max, $windowSec, $ip);

            return;
        }
        // Fallback local (v1 router não carrega api/index.php helpers)
        $pdo = db();
        $ck  = 'rl_' . $key;
        $now = time();
        $stmt = $pdo->prepare('SELECT token, expira_em FROM aq_config WHERE chave = ? LIMIT 1');
        $stmt->execute([$ck]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && strtotime((string) $row['expira_em']) > $now) {
            $data = json_decode((string) $row['token'], true) ?? ['n' => 0];
            if (($data['n'] ?? 0) >= $max) {
                $wait = strtotime((string) $row['expira_em']) - $now;
                header('Retry-After: ' . max(1, $wait));
                PartnerHttp::error('RATE_LIMITED', 'Muitas pedidos. Aguarde e tente novamente.', 429, [
                    'retry_after_sec' => max(1, $wait),
                ]);
            }
            $data['n'] = (int) ($data['n'] ?? 0) + 1;
            $pdo->prepare('UPDATE aq_config SET token = ? WHERE chave = ?')
                ->execute([json_encode($data), $ck]);
        } else {
            $expira = date('Y-m-d H:i:s', $now + $windowSec);
            $payload = ['n' => 1, 'ip' => $ip];
            $pdo->prepare('INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE token=VALUES(token), expira_em=VALUES(expira_em)')
                ->execute([$ck, json_encode($payload), $expira]);
        }
    }
}
