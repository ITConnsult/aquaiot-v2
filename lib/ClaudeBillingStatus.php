<?php

declare(strict_types=1);

/**
 * Estado de billing/créditos Claude para o painel admin.
 *
 * A Anthropic NÃO expõe saldo pré-pago em tempo real na API de mensagens (sk-ant-api…).
 * Opções suportadas aqui:
 *  - CLAUDE_PREPAID_BALANCE_USD no .env (saldo após última recarga, atualizado manualmente)
 *  - Rastreio local de tokens (cada resposta 200 da API)
 *  - CLAUDE_ADMIN_API_KEY (sk-ant-admin01…) → gasto MTD oficial via Cost Admin API
 */
class ClaudeBillingStatus
{
    private const CONFIG_USAGE = 'claude_usage_mtd_v1';
    private const CONFIG_BALANCE = 'claude_prepaid_balance_usd';

    /** @return array<string,mixed> */
    public static function getStatus(): array
    {
        $apiKey = defined('CLAUDE_API_KEY') ? trim((string) CLAUDE_API_KEY) : '';
        if ($apiKey === '') {
            return [
                'configured'       => false,
                'console_billing'  => 'https://console.anthropic.com/settings/billing',
                'message'          => 'Configure CLAUDE_API_KEY no .env para usar IA (Instagram, blog, faturas).',
            ];
        }

        $prepaid = self::prepaidBalanceUsd();
        $usage   = self::loadUsageMonth();
        $localUsd = self::estimateUsd(
            (int) ($usage['input_tokens'] ?? 0),
            (int) ($usage['output_tokens'] ?? 0)
        );

        $adminKey = trim((string) ($_ENV['CLAUDE_ADMIN_API_KEY'] ?? ''));
        $mtdOfficial = null;
        $mtdSource   = 'local_estimate';
        if ($adminKey !== '') {
            $fetched = self::fetchMtdCostUsd($adminKey);
            if ($fetched['ok']) {
                $mtdOfficial = $fetched['usd'];
                $mtdSource   = 'admin_api';
            }
        }

        $spentMtd = $mtdOfficial ?? $localUsd;
        $remaining = ($prepaid !== null && $prepaid > 0)
            ? max(0.0, round($prepaid - $spentMtd, 4))
            : null;

        $low = $remaining !== null && $prepaid > 0 && ($remaining / $prepaid) < 0.15;

        return [
            'configured'        => true,
            'prepaid_usd'       => $prepaid,
            'spent_mtd_usd'     => round($spentMtd, 4),
            'spent_local_usd'   => round($localUsd, 4),
            'spent_official_usd'=> $mtdOfficial !== null ? round($mtdOfficial, 4) : null,
            'remaining_usd'     => $remaining !== null ? round($remaining, 2) : null,
            'spent_source'      => $mtdSource,
            'usage_month'       => $usage['month'] ?? date('Y-m'),
            'tokens_mtd'        => [
                'input'  => (int) ($usage['input_tokens'] ?? 0),
                'output' => (int) ($usage['output_tokens'] ?? 0),
                'calls'  => (int) ($usage['calls'] ?? 0),
            ],
            'low_balance'       => $low,
            'console_billing'   => 'https://console.anthropic.com/settings/billing',
            'can_show_remaining'=> $remaining !== null,
            'note'              => self::buildNote($prepaid, $mtdSource, $adminKey !== ''),
        ];
    }

    public static function recordUsage(int $inputTokens, int $outputTokens, string $feature, string $model = ''): void
    {
        if ($inputTokens <= 0 && $outputTokens <= 0) {
            return;
        }
        $month = date('Y-m');
        $data  = self::loadUsageMonth();
        if (($data['month'] ?? '') !== $month) {
            $data = ['month' => $month, 'input_tokens' => 0, 'output_tokens' => 0, 'calls' => 0, 'features' => []];
        }
        $data['input_tokens']  = (int) ($data['input_tokens'] ?? 0) + $inputTokens;
        $data['output_tokens'] = (int) ($data['output_tokens'] ?? 0) + $outputTokens;
        $data['calls']         = (int) ($data['calls'] ?? 0) + 1;
        if ($feature !== '') {
            $data['features'][$feature] = (int) ($data['features'][$feature] ?? 0) + 1;
        }
        if ($model !== '') {
            $data['last_model'] = $model;
        }
        $data['updated_at'] = date('c');
        self::saveConfig(self::CONFIG_USAGE, $data);
    }

    /** Saldo pré-pago: .env CLAUDE_PREPAID_BALANCE_USD ou aq_config (editável no futuro). */
    public static function prepaidBalanceUsd(): ?float
    {
        $fromEnv = trim((string) ($_ENV['CLAUDE_PREPAID_BALANCE_USD'] ?? ''));
        if ($fromEnv !== '' && is_numeric($fromEnv)) {
            return max(0.0, (float) $fromEnv);
        }
        try {
            $st = db()->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
            $st->execute([self::CONFIG_BALANCE]);
            $raw = $st->fetchColumn();
            if ($raw !== false && $raw !== '' && is_numeric($raw)) {
                return max(0.0, (float) $raw);
            }
        } catch (Throwable $e) {
        }

        return null;
    }

    public static function estimateUsd(int $inputTokens, int $outputTokens): float
    {
        $inPerM  = (float) ($_ENV['CLAUDE_PRICE_INPUT_PER_MTOK'] ?? 3.0);
        $outPerM = (float) ($_ENV['CLAUDE_PRICE_OUTPUT_PER_MTOK'] ?? 15.0);

        return ($inputTokens / 1_000_000) * $inPerM + ($outputTokens / 1_000_000) * $outPerM;
    }

    /** @return array{month:string,input_tokens:int,output_tokens:int,calls:int,features?:array<string,int>} */
    private static function loadUsageMonth(): array
    {
        try {
            $st = db()->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
            $st->execute([self::CONFIG_USAGE]);
            $raw = $st->fetchColumn();
            if ($raw !== false && $raw !== '') {
                $d = json_decode((string) $raw, true);
                if (is_array($d) && ($d['month'] ?? '') === date('Y-m')) {
                    return $d;
                }
            }
        } catch (Throwable $e) {
        }

        return ['month' => date('Y-m'), 'input_tokens' => 0, 'output_tokens' => 0, 'calls' => 0, 'features' => []];
    }

    /** @param array<string,mixed> $payload */
    private static function saveConfig(string $chave, array $payload): void
    {
        try {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
            db()->prepare('INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token)')
                ->execute([$chave, $json, '2099-12-31 23:59:59']);
        } catch (Throwable $e) {
            error_log('[ClaudeBillingStatus] save: ' . $e->getMessage());
        }
    }

    /** @return array{ok:bool,usd?:float,error?:string} */
    private static function fetchMtdCostUsd(string $adminKey): array
    {
        $start = gmdate('Y-m-01\T00:00:00\Z');
        $end   = gmdate('Y-m-d\TH:i:s\Z');
        $url   = 'https://api.anthropic.com/v1/organizations/cost_report?' . http_build_query([
            'starting_at' => $start,
            'ending_at'   => $end,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET        => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'x-api-key: ' . $adminKey,
                'anthropic-version: 2023-06-01',
                'Accept: application/json',
            ],
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $err !== '') {
            return ['ok' => false, 'error' => $err ?: 'curl falhou'];
        }
        if ($code !== 200) {
            return ['ok' => false, 'error' => 'HTTP ' . $code];
        }

        $body = json_decode((string) $raw, true);
        if (!is_array($body)) {
            return ['ok' => false, 'error' => 'JSON inválido'];
        }

        $totalCents = 0.0;
        foreach ($body['data'] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            // amount em centavos USD (string decimal)
            $amt = $row['amount'] ?? $row['cost_usd'] ?? null;
            if ($amt === null && isset($row['results'])) {
                foreach ((array) $row['results'] as $r) {
                    if (is_array($r) && isset($r['amount'])) {
                        $totalCents += (float) $r['amount'];
                    }
                }
                continue;
            }
            if ($amt !== null) {
                $totalCents += (float) $amt;
            }
        }

        return ['ok' => true, 'usd' => round($totalCents / 100, 4)];
    }

    private static function buildNote(?float $prepaid, string $spentSource, bool $hasAdminKey): string
    {
        if ($prepaid === null || $prepaid <= 0) {
            $parts = ['Defina CLAUDE_PREPAID_BALANCE_USD no .env (valor após a última recarga) para ver saldo estimado.'];
            if (!$hasAdminKey) {
                $parts[] = 'Opcional: CLAUDE_ADMIN_API_KEY para gasto oficial do mês (Console → Admin API keys).';
            }
            $parts[] = 'Saldo exacto só no Console Anthropic.';

            return implode(' ', $parts);
        }
        if ($spentSource === 'local_estimate') {
            return 'Gasto do mês estimado por tokens (preços em CLAUDE_PRICE_*_PER_MTOK). Atualize CLAUDE_PREPAID_BALANCE_USD após cada recarga.';
        }

        return 'Gasto do mês via Admin API Anthropic. Atualize CLAUDE_PREPAID_BALANCE_USD após cada recarga para o saldo restante ficar correcto.';
    }
}

/**
 * Regista uso a partir do corpo JSON de /v1/messages (200).
 */
function aquaiot_claude_record_usage_from_response(string $httpBody, string $feature): void
{
    if (!class_exists('ClaudeBillingStatus', false)) {
        require_once __DIR__ . '/ClaudeBillingStatus.php';
    }
    $j = json_decode($httpBody, true);
    if (!is_array($j) || empty($j['usage']) || !is_array($j['usage'])) {
        return;
    }
    ClaudeBillingStatus::recordUsage(
        (int) ($j['usage']['input_tokens'] ?? 0),
        (int) ($j['usage']['output_tokens'] ?? 0),
        $feature,
        (string) ($j['model'] ?? '')
    );
}
