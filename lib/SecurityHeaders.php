<?php
declare(strict_types=1);

/**
 * CSP Report-Only (deploy/pendente/D2-CSP-STAGING.md): não bloqueia; regista violações no browser.
 * Ativo quando APP_ENV é staging/homolog ou CSP_REPORT_ONLY=1 no .env.
 * Não envia em rotas sob /api/ (JSON).
 */
function aquaiot_csp_report_only_enabled(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }
    $flag = strtolower(trim((string) ($_ENV['CSP_REPORT_ONLY'] ?? '')));
    if ($flag === '1' || $flag === 'true' || $flag === 'yes') {
        return true;
    }

    return in_array(defined('APP_ENV') ? APP_ENV : '', ['staging', 'homolog'], true);
}

function aquaiot_csp_skip_for_current_script(): bool
{
    $sf = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (str_contains($sf, '/api/')) {
        return true;
    }

    return false;
}

/** Diretiva única (sem report-uri; usar DevTools / extensão até haver endpoint). */
function aquaiot_csp_report_only_value(): string
{
    return implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' data: https://fonts.gstatic.com",
        "img-src 'self' data: https:",
        "connect-src 'self' https://clientapi.monitron.tron-ce.com.br",
        "frame-ancestors 'self'",
        "base-uri 'self'",
        "form-action 'self'",
    ]);
}

function aquaiot_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    if (! aquaiot_csp_report_only_enabled() || aquaiot_csp_skip_for_current_script()) {
        return;
    }
    header('Content-Security-Policy-Report-Only: ' . aquaiot_csp_report_only_value());
}
