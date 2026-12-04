<?php
// ============================================================
// AquaIOT — Configuração Central
// Credenciais lidas do .env (ficheiro local, nunca versionado)
// ============================================================

require_once __DIR__ . '/lib/ConfigEnvLoader.php';

// ── CARREGAR .ENV ─────────────────────────────────────────────
// Ordem: pasta do próprio app → irmão (ex.: public_html/private/) → avô (homolog: .../public/aquaiot-v2 → public_html/private/).
// Em produção com open_basedir só em public_html, o .env tem de estar dentro de public_html (ex.: public_html/private/.env).
// @ evita aviso open_basedir se algum caminho estiver fora do allowed list.
$_envCandidates = [
    __DIR__ . '/private/.env',
    dirname(__DIR__) . '/private/.env',
];
if (basename(dirname(__DIR__)) === 'public') {
    $_envCandidates[] = dirname(__DIR__, 2) . '/private/.env';
}
aquaiot_load_env_from_candidates($_envCandidates);
unset($_envCandidates);

// ── BANCO DE DADOS ────────────────────────────────────────────
define('DB_HOST',    $_ENV['DB_HOST']    ?? 'localhost');
define('DB_NAME',    $_ENV['DB_NAME']    ?? '');
define('DB_USER',    $_ENV['DB_USER']    ?? '');
define('DB_PASS',    $_ENV['DB_PASS']    ?? '');
define('DB_CHARSET', 'utf8mb4');

// ── API MONITRON ───────────────────────────────────────────────
define('MONITRON_BASE',  'https://clientapi.monitron.tron-ce.com.br');
define('MONITRON_EMAIL', $_ENV['MONITRON_EMAIL'] ?? '');
define('MONITRON_SENHA', $_ENV['MONITRON_SENHA'] ?? '');

// ── CLAUDE IA ─────────────────────────────────────────────────
define('CLAUDE_API_KEY', $_ENV['CLAUDE_API_KEY'] ?? '');

// ── SEGURANÇA ─────────────────────────────────────────────────
define('APP_KEY',          $_ENV['APP_KEY']  ?? '');
define('SESSION_LIFETIME', 60 * 60 * 8);    // 8 horas

// ── AMBIENTE ──────────────────────────────────────────────────
define('APP_URL',   $_ENV['APP_URL']   ?? 'https://aquaiot.com.br');
define('APP_ENV',   $_ENV['APP_ENV']   ?? 'production');
define('MAIL_FROM', $_ENV['MAIL_FROM'] ?? 'noreply@aquaiot.com.br');

/** Fallback (min) quando política e cron não fixam cooldown por tipo. 0 = sem espera só nesses casos; não anula CD em aq_alertas_politica. */
define('CRON_ALERTAS_COOLDOWN_MIN', max(0, (int)($_ENV['CRON_ALERTAS_COOLDOWN_MIN'] ?? 30)));

// ── PWA — WEB PUSH (VAPID) ────────────────────────────────────
define('VAPID_PUBLIC_KEY',  $_ENV['VAPID_PUBLIC_KEY']  ?? '');
define('VAPID_PRIVATE_KEY', $_ENV['VAPID_PRIVATE_KEY'] ?? '');

// ── WHATSAPP (Z-API / futuro Meta) — preferir .env; override opcional em aq_config ──
define('WHATSAPP_PROVIDER', strtolower(trim((string)($_ENV['WHATSAPP_PROVIDER'] ?? 'none')))); // none | zapi | meta
define('ZAPI_BASE_URL', rtrim((string)($_ENV['ZAPI_BASE_URL'] ?? 'https://api.z-api.io'), '/'));
define('ZAPI_INSTANCE_ID', (string)($_ENV['ZAPI_INSTANCE_ID'] ?? ''));
define('ZAPI_INSTANCE_TOKEN', (string)($_ENV['ZAPI_INSTANCE_TOKEN'] ?? ''));
define('ZAPI_CLIENT_TOKEN', (string)($_ENV['ZAPI_CLIENT_TOKEN'] ?? ''));
define('ZAPI_WEBHOOK_SECRET', (string)($_ENV['ZAPI_WEBHOOK_SECRET'] ?? ''));

// ── META / INSTAGRAM (Marketing admin) ───────────────────────────────────────
define('META_APP_ID', (string)($_ENV['META_APP_ID'] ?? ''));
define('META_APP_SECRET', (string)($_ENV['META_APP_SECRET'] ?? ''));

// ── STORAGE (dentro do public_html, acesso web bloqueado via .htaccess) ──────
define('STORAGE_PATH', __DIR__ . '/storage');

// ── MÓDULO ORÇAMENTO ──────────────────────────────────────────────────────────
// sistema_codigo reservado para o módulo interno de orçamentos/vendas
define('SISTEMA_ORC', 9001);

// Conta demo@demo.com: único sistema que o portal lista e autoriza (override: AQUAIOT_DEMO_SISTEMA_CODIGO no .env)
define('AQUAIOT_DEMO_SISTEMA_CODIGO', (int)($_ENV['AQUAIOT_DEMO_SISTEMA_CODIGO'] ?? 817));

if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
}

require_once __DIR__ . '/lib/DbFactory.php';

// ── PDO CONNECTION ────────────────────────────────────────────
function db(): PDO {
    return aquaiot_db();
}

// ── SMTP ──────────────────────────────────────────────────────
define('SMTP_HOST',   $_ENV['SMTP_HOST']   ?? 'localhost');
define('SMTP_PORT',   (int)($_ENV['SMTP_PORT']   ?? 587));
define('SMTP_USER',   $_ENV['SMTP_USER']   ?? '');
define('SMTP_PASS',   $_ENV['SMTP_PASS']   ?? '');
define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? 'tls');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'AquaIOT');
require_once __DIR__ . '/lib/Mailer.php';
require_once __DIR__ . '/lib/MonthlyStatsMath.php';
require_once __DIR__ . '/lib/ClaudeAnalysis.php';

// ── EMAIL HELPER ──────────────────────────────────────────────
function sendMail(string $to, string $subject, string $htmlBody): bool {
    return aquaiot_send_mail($to, $subject, $htmlBody);
}

// ── CLAUDE API — ANÁLISE DE FATURA ───────────────────────────
function claude_analyze_bill(string $fileContent, string $mimeType): array {
    return aquaiot_claude_analyze_bill($fileContent, $mimeType);
}

// ── RESUMO MENSAL — agrega histórico do cache por competência ─
require_once __DIR__ . '/lib/OfflineCauseHelper.php';

/**
 * Verifica se a internet do condomínio estava offline no momento em que o
 * sensor Monitron ficou offline. Usado no dashboard para exibir a causa provável.
 *
 * @param int    $clienteId  ID do cliente/condomínio (aq_clientes.id)
 * @param string $timestamp  Timestamp em que o sensor ficou offline (Y-m-d H:i:s)
 * @return string 'internet_down' | 'internet_ok' | 'sem_dados'
 */
function verificarCausaOffline(PDO $pdo, int $clienteId, string $timestamp): string
{
    return aquaiot_verificar_causa_offline($pdo, $clienteId, $timestamp);
}

require_once __DIR__ . '/lib/ResumoMensalHistoricoCache.php';

function compute_resumo_mensal(PDO $pdo, int $sistema_codigo, string $competencia): array {
    return aquaiot_compute_resumo_mensal($pdo, $sistema_codigo, $competencia);
}

// ── RESUMO MENSAL MCX/MDR — calcula a partir de mcx_leituras ─────────────
require_once __DIR__ . '/lib/ResumoMensalMcx.php';

function compute_resumo_mensal_mcx(PDO $pdo, int $sistema_codigo, string $competencia): array {
    return aquaiot_compute_resumo_mensal_mcx($pdo, $sistema_codigo, $competencia);
}

// ── CLAUDE — ANÁLISE PROFUNDA (fatura + operacional + tendência) ──
function claude_analyze_deep(
    array $fatura,
    array $resumo,
    array $config,
    array $histFaturas,
    array $histResumos
): array {
    return aquaiot_claude_analyze_deep($fatura, $resumo, $config, $histFaturas, $histResumos);
}

// ── ANÁLISE IA: PADRÕES DE CONSUMO E SAÚDE DO SISTEMA ────────────────────────
function claude_analyze_consumo(array $resumos, array $faturas, array $config, array $mesAtualParcial): array
{
    return aquaiot_claude_analyze_consumo($resumos, $faturas, $config, $mesAtualParcial);
}

// ── MONITRON API HELPER ───────────────────────────────────────
require_once __DIR__ . '/lib/MonitronAuth.php';
require_once __DIR__ . '/lib/AuditLog.php';
require_once __DIR__ . '/lib/RedeSchema.php';

function monitron(string $method, string $path, array $body = [], string $token = '', int $retry = 1): array {
    if ($token === '' && $path !== '/autenticar') {
        return aquaiot_monitron_call(db(), $method, $path, $body);
    }
    $r = aquaiot_monitron_request($method, $path, $body, $token, $retry);
    if ($token !== '' && $path !== '/autenticar' && aquaiot_monitron_token_expired_response($r)) {
        aquaiot_monitron_invalidate_token(db());
        $newToken = monitron_token();
        if ($newToken !== '' && $newToken !== $token) {
            return aquaiot_monitron_request($method, $path, $body, $newToken, 0);
        }
    }
    return $r;
}

// Registra ação administrativa na tabela de auditoria.
function audit_log(array $admin, string $acao, string $alvo_tipo = '', string $alvo_id = '', string $alvo_nome = '', array $detalhes = []): void {
    aquaiot_audit_log(db(), $admin, $acao, $alvo_tipo, $alvo_id, $alvo_nome, $detalhes);
}

function monitron_token(): string {
    return aquaiot_monitron_token_http(db());
}

/**
 * Token Monitron para CLI/cron: mesma origem que monitron_token() (aq_config + lock),
 * mas sem http_response_code()/die() — devolve '' se não houver token utilizável.
 */
function monitron_token_cli(): string
{
    return aquaiot_monitron_token_cli(db());
}

require_once __DIR__ . '/lib/SecurityHeaders.php';
aquaiot_send_security_headers();