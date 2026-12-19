<?php

declare(strict_types=1);

/**
 * AquaIOT Partner API v1 — M2M (API Key), sem sessão/CSRF.
 *
 * Base: /aquaiot-v2/api/v1/
 * Auth: Authorization: Bearer aq_live_… | X-API-Key
 *
 * Spec: deploy/pendente/API-PARCEIROS-EQUIPAMENTOS.md
 */
require_once dirname(__DIR__, 2) . '/config.php';

$enabled = strtolower(trim((string) ($_ENV['PARTNER_API_ENABLED'] ?? '1')));
if (in_array($enabled, ['0', 'false', 'off', 'no'], true)) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode(['error' => ['code' => 'DISABLED', 'message' => 'Partner API desactivada']]);
    exit;
}

require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerHttp.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerAuth.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerScope.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerRateLimit.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerApiLog.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerTelemetry.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerWebhook.php';
require_once dirname(__DIR__, 2) . '/lib/Partner/PartnerCors.php';
require_once dirname(__DIR__, 2) . '/lib/ContaAquaIot.php';

header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    PartnerCors::applyForOptions();
    http_response_code(204);
    exit;
}

$t0 = microtime(true);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$path = partner_v1_path();
$inputBody = partner_v1_json_body();

$auth = null;
$parceiro = null;
$apiKey = null;
$sistemaCodigo = null;
$acao = null;
$httpOut = 200;
$erroCodigo = null;

try {
    if (!in_array($method, ['GET', 'POST', 'PATCH', 'DELETE'], true)) {
        PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método não suportado', 405);
    }

    $auth = PartnerAuth::authenticateFromRequest();
    $parceiro = $auth['parceiro'];
    $apiKey = $auth['api_key'];
    PartnerCors::applyForPartner($parceiro, (string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

    // App AquaIoT (parceiro interno hidro-v3): todo sistema ativo da AquaIOT fica liberado
    // automaticamente. INSERT IGNORE não reativa sistema revogado manualmente.
    if (($parceiro['slug'] ?? '') === 'hidro-v3') {
        db()->prepare("
            INSERT IGNORE INTO aq_parceiro_sistemas (parceiro_id, sistema_codigo, alias, sandbox, ativo, concedido_em)
            SELECT ?, cs.sistema_codigo, cs.alias, 0, 1, NOW()
            FROM aq_condominio_sistemas cs
            WHERE cs.ativo = 1
        ")->execute([(int) $parceiro['id']]);
    }

    // /me
    if ($path === '/me' || $path === '/') {
        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
        }
        PartnerRateLimit::check($parceiro, $apiKey);
        $acao = 'me';
        $payload = [
            'parceiro' => [
                'id'       => $parceiro['id'],
                'slug'     => $parceiro['slug'],
                'nome'     => $parceiro['nome'],
                'ambiente' => $parceiro['ambiente'],
            ],
            'api_key' => [
                'id'       => $apiKey['id'],
                'nome'     => $apiKey['nome'],
                'ambiente' => $apiKey['ambiente'],
                'prefix'   => $apiKey['key_prefix'],
            ],
            'acoes'   => PartnerScope::allowedActions($parceiro),
            'limits'  => [
                'rate_limit_rpm_key'     => $apiKey['rate_limit_rpm'] ?? (int) ($_ENV['PARTNER_DEFAULT_RATE_RPM'] ?? 120),
                'rate_limit_rpm_partner' => $parceiro['rate_limit_rpm'],
            ],
            'webhook_events' => PartnerWebhook::EVENTS,
        ];
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok($payload);
    }

    // /webhooks
    if ($path === '/webhooks' || preg_match('#^/webhooks/(\d+)$#', $path, $whm)) {
        PartnerScope::assertAction($parceiro, 'webhooks_manage');
        PartnerRateLimit::check($parceiro, $apiKey);
        $wid = isset($whm[1]) ? (int) $whm[1] : 0;

        if ($path === '/webhooks' && $method === 'GET') {
            $acao = 'webhooks_list';
            $list = PartnerWebhook::listForPartner((int) $parceiro['id'], true);
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['webhooks' => $list, 'events' => PartnerWebhook::EVENTS]);
        }

        if ($path === '/webhooks' && $method === 'POST') {
            $acao = 'webhooks_create';
            $url = trim((string) ($inputBody['url'] ?? ''));
            $eventos = $inputBody['eventos'] ?? $inputBody['events'] ?? [];
            if (!is_array($eventos)) {
                $eventos = [];
            }
            try {
                $created = PartnerWebhook::create((int) $parceiro['id'], $url, $eventos);
            } catch (InvalidArgumentException $e) {
                PartnerHttp::error('VALIDATION', $e->getMessage(), 400);
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 201, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok([
                'webhook' => [
                    'id'      => $created['id'],
                    'url'     => $created['url'],
                    'eventos' => $created['eventos'],
                ],
                'secret' => $created['secret'],
                'aviso'  => 'Guarde o secret agora — não será mostrado novamente.',
            ], 201);
        }

        if ($wid > 0 && $method === 'DELETE') {
            $acao = 'webhooks_delete';
            $ok = PartnerWebhook::delete((int) $parceiro['id'], $wid);
            if (!$ok) {
                PartnerHttp::error('NOT_FOUND', 'Webhook não encontrado', 404);
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['deleted' => true, 'id' => $wid]);
        }

        PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método/rota de webhook inválidos', 405);
    }

    // /accounts/verify — confere e-mail/senha de uma conta AquaIOT para o login do app AquaIoT
    // (chamado pela Hidro-v3, servidor a servidor). Devolve só os sistemas que o parceiro também acessa.
    if ($path === '/accounts/verify') {
        if ($method !== 'POST') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use POST', 405);
        }
        $acao = 'accounts_verify';
        PartnerScope::assertAction($parceiro, $acao);
        PartnerRateLimit::check($parceiro, $apiKey);
        $email = strtolower(trim((string) ($inputBody['email'] ?? '')));
        $senha = (string) ($inputBody['password'] ?? '');
        if ($email === '' || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 401, (int) round((microtime(true) - $t0) * 1000), 'INVALID_CREDENTIALS');
            PartnerHttp::error('INVALID_CREDENTIALS', 'E-mail ou senha incorretos', 401);
        }
        TwoFactor::ensureSchema(db());
        $st = db()->prepare('SELECT id, nome, email, senha_hash, admin, ativo, totp_ativo FROM aq_clientes WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $cli = $st->fetch(PDO::FETCH_ASSOC);
        // Conta AquaIoT: a senha que vale é a do Hidro (a antiga do portal não entra pelo app).
        if (!$cli || ContaAquaIot::vinculada(db(), (int) $cli['id']) || !password_verify($senha, (string) $cli['senha_hash'])) {
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 401, (int) round((microtime(true) - $t0) * 1000), 'INVALID_CREDENTIALS');
            PartnerHttp::error('INVALID_CREDENTIALS', 'E-mail ou senha incorretos', 401);
        }
        if (!(int) $cli['ativo']) {
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 403, (int) round((microtime(true) - $t0) * 1000), 'ACCOUNT_DISABLED');
            PartnerHttp::error('ACCOUNT_DISABLED', 'Conta desativada. Entre em contato com a AquaIOT.', 403);
        }
        // 2FA ativo no portal: o app também precisa do código (do autenticador ou de recuperação).
        if (!empty($cli['totp_ativo'])) {
            $codigo = trim((string) ($inputBody['code'] ?? ''));
            if ($codigo === '') {
                PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 401, (int) round((microtime(true) - $t0) * 1000), 'TWO_FACTOR_REQUIRED');
                PartnerHttp::error('TWO_FACTOR_REQUIRED', 'Digite o código de 6 dígitos do seu app autenticador.', 401);
            }
            $r2fa = TwoFactor::conferirUsuario(db(), (int) $cli['id'], $codigo);
            if (!$r2fa['ok']) {
                if (function_exists('audit_log')) {
                    audit_log(['id' => (int) $cli['id'], 'nome' => (string) $cli['nome']], 'login_2fa_falhou', 'cliente', (string) $cli['id'], (string) $cli['nome'], ['via' => 'app AquaIoT (Hidro-v3)']);
                }
                PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 401, (int) round((microtime(true) - $t0) * 1000), 'TWO_FACTOR_INVALID');
                PartnerHttp::error('TWO_FACTOR_INVALID', 'Código inválido ou já usado. Espere o próximo código do autenticador e tente de novo.', 401);
            }
        }
        db()->prepare('UPDATE aq_clientes SET ultimo_login = NOW() WHERE id = ?')->execute([(int) $cli['id']]);
        if (function_exists('audit_log')) {
            audit_log(['id' => (int) $cli['id'], 'nome' => (string) $cli['nome']], 'login_success_app', 'cliente', (string) $cli['id'], (string) $cli['nome'], ['via' => 'app AquaIoT (Hidro-v3)']);
        }
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok(['account' => partner_v1_account_payload($cli, $parceiro)]);
    }

    // /accounts/{id} — revalidação periódica (conta ativa? quais sistemas?)
    if (preg_match('#^/accounts/(\d+)$#', $path, $am)) {
        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
        }
        $acao = 'accounts_verify';
        PartnerScope::assertAction($parceiro, $acao);
        PartnerRateLimit::check($parceiro, $apiKey);
        $st = db()->prepare('SELECT id, nome, email, admin, ativo FROM aq_clientes WHERE id = ? LIMIT 1');
        $st->execute([(int) $am[1]]);
        $cli = $st->fetch(PDO::FETCH_ASSOC);
        if (!$cli) {
            PartnerHttp::error('NOT_FOUND', 'Conta não encontrada', 404);
        }
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, '/accounts/{id}', null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok(['account' => partner_v1_account_payload($cli, $parceiro)]);
    }

    // /sso/tickets — Conta AquaIoT: passe de uso único para abrir o portal já logado (pedido pelo Hidro,
    // servidor a servidor, depois que a pessoa entrou lá). Confere conta, e-mail e situação aqui de novo.
    if ($path === '/sso/tickets') {
        if ($method !== 'POST') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use POST', 405);
        }
        $acao = 'sso_ticket';
        PartnerScope::assertAction($parceiro, $acao);
        PartnerRateLimit::check($parceiro, $apiKey);
        $clienteId = (int) ($inputBody['cliente_id'] ?? 0);
        $email = strtolower(trim((string) ($inputBody['email'] ?? '')));
        $hidroUserId = isset($inputBody['hidro_user_id']) ? (int) $inputBody['hidro_user_id'] : null;
        $mfa = ($inputBody['mfa'] ?? false) === true;
        $hidro = array_key_exists('hidro', $inputBody) ? ($inputBody['hidro'] === true) : null;
        $st = db()->prepare('SELECT id, nome, email, ativo FROM aq_clientes WHERE id = ? LIMIT 1');
        $st->execute([$clienteId]);
        $cli = $st->fetch(PDO::FETCH_ASSOC);
        $falha = null;
        if (!$cli) {
            $falha = ['NOT_FOUND', 'Conta não encontrada', 404];
        } elseif ($email === '' || strtolower(trim((string) $cli['email'])) !== $email) {
            $falha = ['EMAIL_MISMATCH', 'O e-mail não confere com a conta', 409];
        } elseif (!(int) $cli['ativo']) {
            $falha = ['ACCOUNT_DISABLED', 'Conta desativada. Entre em contato com a AquaIOT.', 403];
        }
        if ($falha !== null) {
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, $falha[2], (int) round((microtime(true) - $t0) * 1000), $falha[0]);
            PartnerHttp::error($falha[0], $falha[1], $falha[2]);
        }
        $url = ContaAquaIot::emitir(db(), (int) $cli['id'], $hidroUserId, $mfa, $hidro);
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 201, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok(['url' => $url, 'expira_em_segundos' => ContaAquaIot::TTL], 201);
    }

    // /auditoria/* — trilha de auditoria do portal, consultada pelo Hidro (selo diário, alertas e prazo de guarda).
    if (str_starts_with($path, '/auditoria/')) {
        $acao = 'auditoria';
        PartnerScope::assertAction($parceiro, $acao);
        PartnerRateLimit::check($parceiro, $apiKey);
        $pdoAud = db();
        if ($path === '/auditoria/selo' && $method === 'GET') {
            $out = aquaiot_audit_verificar($pdoAud);
        } elseif ($path === '/auditoria/alertas' && $method === 'GET') {
            $out = aquaiot_audit_alertas($pdoAud, (int) ($_GET['desde_id'] ?? 0));
        } elseif ($path === '/auditoria/expurgo' && $method === 'POST') {
            $out = aquaiot_audit_expurgar($pdoAud, (int) ($inputBody['anos'] ?? 2), (int) ($inputBody['anos_financeiro'] ?? 5));
        } else {
            PartnerHttp::error('NOT_FOUND', 'Rota de auditoria desconhecida', 404);
        }
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok($out);
    }

    // /systems
    if ($path === '/systems') {
        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
        }
        PartnerRateLimit::check($parceiro, $apiKey);
        $acao = 'systems';
        $sandboxKey = ($apiKey['ambiente'] ?? '') === 'sandbox';
        $systems = PartnerScope::listSystems($parceiro, $sandboxKey);
        PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, null, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
        PartnerHttp::ok(['systems' => $systems]);
    }

    // /systems/{codigo}[/...]
    if (preg_match('#^/systems/(\d+)(/([a-z0-9_-]+))?$#', $path, $m)) {
        $sistemaCodigo = (int) $m[1];
        $sub = $m[3] ?? '';
        PartnerScope::assertSystemAccess($parceiro, $apiKey, $sistemaCodigo);
        PartnerRateLimit::check($parceiro, $apiKey, $sistemaCodigo);

        if ($sub === '') {
            if ($method !== 'GET') {
                PartnerHttp::error('METHOD_NOT_ALLOWED', 'Use GET', 405);
            }
            $acao = 'systems_meta';
            $systems = PartnerScope::listSystems($parceiro, ($apiKey['ambiente'] ?? '') === 'sandbox');
            $one = null;
            foreach ($systems as $s) {
                if ((int) $s['codigo'] === $sistemaCodigo) {
                    $one = $s;
                    break;
                }
            }
            PartnerApiLog::write((int) $parceiro['id'], (int) $apiKey['id'], $method, $path, $sistemaCodigo, $acao, 200, (int) round((microtime(true) - $t0) * 1000));
            PartnerHttp::ok(['system' => $one]);
        }

        // F2 escrita: PATCH /systems/{codigo}/config
        if ($sub === 'config' && $method === 'PATCH') {
            $acao = 'sistema_config_patch';
            PartnerScope::assertAction($parceiro, $acao);
            $result = PartnerTelemetry::configPatch($sistemaCodigo, $inputBody, $parceiro);
            $httpOut = $result['http'];
            PartnerApiLog::write(
                (int) $parceiro['id'],
                (int) $apiKey['id'],
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                $httpOut,
                (int) round((microtime(true) - $t0) * 1000),
                $result['ok'] ? null : 'VALIDATION'
            );
            if (!$result['ok']) {
                PartnerHttp::error('VALIDATION', (string) ($result['data']['error'] ?? 'PATCH inválido'), $httpOut, $result['data']);
            }
            PartnerHttp::ok(array_merge(['sistema_codigo' => $sistemaCodigo], $result['data']));
        }

        if ($method !== 'GET') {
            PartnerHttp::error('METHOD_NOT_ALLOWED', 'Método não suportado nesta rota', 405);
        }

        $map = [
            'status'     => 'status',
            'dashboard'  => 'dashboard',
            'nivel'      => 'nivel',
            'consumo'    => 'consumo',
            'eventos'    => 'eventos',
            'alertas'    => 'alertas_get',
            'autonomia'  => 'autonomia_get',
            'config'     => 'sistema_config',
            'io-config'  => 'io_config_get',
        ];
        if (!isset($map[$sub])) {
            PartnerHttp::error('NOT_FOUND', 'Endpoint desconhecido', 404);
        }
        $acao = $map[$sub];
        PartnerScope::assertAction($parceiro, $acao);

        $result = match ($sub) {
            'status'    => PartnerTelemetry::status($sistemaCodigo),
            'dashboard' => PartnerTelemetry::dashboard($sistemaCodigo),
            'nivel'     => PartnerTelemetry::nivel($sistemaCodigo),
            'consumo'   => PartnerTelemetry::consumo($sistemaCodigo, (string) ($_GET['tipo'] ?? 'sup')),
            'eventos'   => PartnerTelemetry::eventos($sistemaCodigo),
            'alertas'   => PartnerTelemetry::alertas($sistemaCodigo),
            'autonomia' => PartnerTelemetry::autonomia($sistemaCodigo),
            'config'    => PartnerTelemetry::configGet($sistemaCodigo),
            'io-config' => PartnerTelemetry::ioConfigGet($sistemaCodigo),
            default     => ['ok' => false, 'http' => 404, 'data' => ['error' => 'N/A']],
        };

        $httpOut = $result['http'];
        if (!$result['ok']) {
            $erroCodigo = 'UPSTREAM';
            PartnerApiLog::write(
                (int) $parceiro['id'],
                (int) $apiKey['id'],
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                $httpOut,
                (int) round((microtime(true) - $t0) * 1000),
                $erroCodigo
            );
            PartnerHttp::error('UPSTREAM_ERROR', (string) ($result['data']['error'] ?? 'Falha upstream'), $httpOut);
        }
        PartnerApiLog::write(
            (int) $parceiro['id'],
            (int) $apiKey['id'],
            $method,
            $path,
            $sistemaCodigo,
            $acao,
            200,
            (int) round((microtime(true) - $t0) * 1000)
        );
        PartnerHttp::ok(array_merge(['sistema_codigo' => $sistemaCodigo], $result['data']));
    }

    PartnerHttp::error('NOT_FOUND', 'Rota não encontrada: ' . $path, 404);
} catch (Throwable $e) {
    if (!str_starts_with($e->getMessage(), 'PartnerHttp:')) {
        error_log('[Partner API v1] ' . $e->getMessage());
        if ($parceiro) {
            PartnerApiLog::write(
                (int) $parceiro['id'],
                $apiKey ? (int) $apiKey['id'] : null,
                $method,
                $path,
                $sistemaCodigo,
                $acao,
                500,
                (int) round((microtime(true) - $t0) * 1000),
                'INTERNAL'
            );
        }
        PartnerHttp::error('INTERNAL', 'Erro interno', 500);
    }
}

/**
 * Conta AquaIOT para o app: dados básicos + sistemas visíveis (admin = todos os do parceiro;
 * cliente = os de aq_permissoes), sempre limitados aos sistemas liberados ao parceiro.
 *
 * @param array<string,mixed> $cli
 * @param array<string,mixed> $parceiro
 * @return array<string,mixed>
 */
function partner_v1_account_payload(array $cli, array $parceiro): array
{
    $pdo = db();
    if ((int) ($cli['admin'] ?? 0)) {
        $st = $pdo->prepare("
            SELECT ps.sistema_codigo AS codigo, COALESCE(ps.alias, cs.alias) AS nome, c.nome AS condominio_nome
            FROM aq_parceiro_sistemas ps
            LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = ps.sistema_codigo
            LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
            WHERE ps.parceiro_id = ? AND ps.ativo = 1 AND ps.revogado_em IS NULL AND (cs.ativo IS NULL OR cs.ativo = 1)
            ORDER BY nome
        ");
        $st->execute([(int) $parceiro['id']]);
    } else {
        $st = $pdo->prepare("
            SELECT p.sistema_codigo AS codigo, COALESCE(p.local_nome, p.sistema_nome, cs.alias) AS nome, c.nome AS condominio_nome
            FROM aq_permissoes p
            INNER JOIN aq_parceiro_sistemas ps ON ps.sistema_codigo = p.sistema_codigo AND ps.parceiro_id = ? AND ps.ativo = 1 AND ps.revogado_em IS NULL
            LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = p.sistema_codigo
            LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
            WHERE p.cliente_id = ? AND (cs.ativo IS NULL OR cs.ativo = 1)
            ORDER BY nome
        ");
        $st->execute([(int) $parceiro['id'], (int) $cli['id']]);
    }
    $sistemas = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        $sistemas[(int) $r['codigo']] = [
            'codigo' => (int) $r['codigo'],
            'nome' => $r['nome'] ?: ('Sistema ' . $r['codigo']),
            'condominio_nome' => $r['condominio_nome'] ?? null,
        ];
    }

    return [
        'id' => (int) $cli['id'],
        'nome' => (string) $cli['nome'],
        'email' => (string) $cli['email'],
        'admin' => (bool) (int) ($cli['admin'] ?? 0),
        'ativo' => (bool) (int) ($cli['ativo'] ?? 0),
        'sistemas' => array_values($sistemas),
    ];
}

/**
 * Extrai path relativo a /api/v1
 */
function partner_v1_path(): string
{
    // Override: ?__path=/me ou ?route=/systems/431/status
    // Nginx try_files pode passar route=$uri completo: /aquaiot-v2/api/v1/me
    if (!empty($_GET['__path'])) {
        return partner_v1_normalize_path((string) $_GET['__path']);
    }
    if (!empty($_GET['route'])) {
        return partner_v1_normalize_path((string) $_GET['route']);
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $uri = parse_url($uri, PHP_URL_PATH) ?: '/';

    return partner_v1_normalize_path($uri);
}

/** Normaliza URI absoluta ou relativa para path da API (/me, /systems/431, …). */
function partner_v1_normalize_path(string $p): string
{
    $p = trim($p);
    if ($p === '') {
        return '/';
    }
    if ($p[0] !== '/') {
        $p = '/' . $p;
    }
    // Strip prefixos comuns do vhost / rewrite Nginx
    if (preg_match('#^(?:/aquaiot-v2)?/api/v1(/.*)?$#', $p, $m)) {
        $p = $m[1] ?? '/';
        if ($p === '' || $p === null) {
            $p = '/';
        }
    }
    // index.php não é rota
    if ($p === '/index.php' || str_starts_with($p, '/index.php/')) {
        $p = substr($p, strlen('/index.php')) ?: '/';
    }
    if ($p === '' || $p[0] !== '/') {
        $p = '/' . ltrim($p, '/');
    }

    return $p === '' ? '/' : $p;
}

/** @return array<string,mixed> */
function partner_v1_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $dec = json_decode($raw, true);

    return is_array($dec) ? $dec : [];
}
