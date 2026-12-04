#!/usr/bin/env php
<?php
/**
 * QA smoke — abas do admin_lte.php (piloto homolog).
 *
 * Uso (CLI no servidor homolog):
 *   php tests/AdminLteTabsSmoke.php
 *
 * Saída: relatório em STDOUT; exit 0 = OK, 1 = falhas.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Executar apenas em CLI.\n");
    exit(1);
}

$root = dirname(__DIR__);
$adminLte = $root . '/admin_lte.php';
$assetsJs = $root . '/assets/js';

$failures = [];
$warnings = [];
$ok = 0;

function qa_ok(string $msg): void
{
    global $ok;
    $ok++;
    fwrite(STDOUT, "  OK  — {$msg}\n");
}

function qa_warn(string $msg): void
{
    global $warnings;
    $warnings[] = $msg;
    fwrite(STDOUT, "  WARN — {$msg}\n");
}

function qa_fail(string $msg): void
{
    global $failures;
    $failures[] = $msg;
    fwrite(STDOUT, "  FAIL — {$msg}\n");
}

/** @var array<string, array{method:string, action:string, params?:array, expect?:callable, note?:string}> */
$TAB_APIS = [
    'visaogeral' => [
        ['method' => 'GET', 'action' => 'admin_clientes', 'expect' => fn ($b) => isset($b['clientes'])],
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
        ['method' => 'GET', 'action' => 'admin_status_all', 'expect' => fn ($b) => isset($b['status'])],
        ['method' => 'GET', 'action' => 'admin_condominios_overview', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'monitron_status', 'note' => 'degraded OK'],
        ['method' => 'GET', 'action' => 'admin_cond_stats', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'admin_monitron_api_health', 'note' => 'health card'],
        ['method' => 'GET', 'action' => 'admin_mqtt_ingest_health', 'note' => 'health card'],
        ['method' => 'GET', 'action' => 'fin_dashboard', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'chamado_stats', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'orc_dashboard', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'admin_calendario_vencimentos', 'expect' => fn ($b) => !isset($b['error'])],
    ],
    'clientes' => [
        ['method' => 'GET', 'action' => 'admin_clientes', 'expect' => fn ($b) => isset($b['clientes'])],
    ],
    'admins' => [
        ['method' => 'GET', 'action' => 'admin_clientes', 'expect' => fn ($b) => isset($b['clientes'])],
    ],
    'contratos' => [
        ['method' => 'GET', 'action' => 'admin_cond_stats', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'admin_cond_listar', 'expect' => fn ($b) => isset($b['condominios'])],
        ['method' => 'GET', 'action' => 'admin_planos_listar', 'expect' => fn ($b) => isset($b['planos'])],
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
    ],
    'chamados' => [
        ['method' => 'GET', 'action' => 'chamado_stats', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'POST', 'action' => 'chamado_listar', 'params' => [], 'expect' => fn ($b) => isset($b['chamados'])],
    ],
    'whatsapp' => [
        ['method' => 'GET', 'action' => 'admin_clientes', 'expect' => fn ($b) => isset($b['clientes'])],
        ['method' => 'GET', 'action' => 'wa_inbox_stats', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'wa_inbox_threads', 'params' => ['limit' => 80], 'expect' => fn ($b) => isset($b['threads'])],
        ['method' => 'GET', 'action' => 'wa_inbox_regras_get', 'expect' => fn ($b) => isset($b['regras'])],
    ],
    'financeiro' => [
        ['method' => 'GET', 'action' => 'fin_dashboard', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'POST', 'action' => 'fin_cobrancas_listar', 'params' => ['competencia' => date('Y-m')], 'expect' => fn ($b) => isset($b['cobrancas'])],
    ],
    'orcamento' => [
        ['method' => 'GET', 'action' => 'orc_vendedores_listar', 'expect' => fn ($b) => isset($b['vendedores'])],
        ['method' => 'GET', 'action' => 'orc_condominios_listar', 'expect' => fn ($b) => isset($b['condominios'])],
        ['method' => 'GET', 'action' => 'orc_kits_listar', 'expect' => fn ($b) => isset($b['kits'])],
        ['method' => 'GET', 'action' => 'orc_produtos_listar', 'expect' => fn ($b) => isset($b['produtos'])],
        ['method' => 'GET', 'action' => 'orc_servicos_listar', 'expect' => fn ($b) => isset($b['servicos'])],
        ['method' => 'GET', 'action' => 'orc_condicoes_pag_get', 'expect' => fn ($b) => isset($b['condicoes'])],
        ['method' => 'GET', 'action' => 'orc_orcamentos_listar', 'expect' => fn ($b) => isset($b['orcamentos'])],
    ],
    'instagram' => [
        ['method' => 'GET', 'action' => 'ig_conta_status', 'expect' => fn ($b) => !isset($b['error'])],
        ['method' => 'GET', 'action' => 'ig_insights_resumo', 'note' => 'pode falhar sem conta Meta'],
        ['method' => 'GET', 'action' => 'ig_post_listar', 'expect' => fn ($b) => isset($b['posts'])],
    ],
    'blog' => [
        ['method' => 'GET', 'action' => 'blog_post_listar', 'expect' => fn ($b) => isset($b['posts'])],
    ],
    'sistemas' => [
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
    ],
    'config' => [
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
        ['method' => 'GET', 'action' => 'io_config_get', 'expect' => fn ($b) => !isset($b['error'])],
    ],
    'manutencao' => [
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
        ['method' => 'GET', 'action' => 'admin_cond_listar', 'expect' => fn ($b) => isset($b['condominios'])],
    ],
    'historico' => [
        ['method' => 'GET', 'action' => 'admin_sistemas_monitron', 'expect' => fn ($b) => isset($b['sistemas'])],
        ['method' => 'GET', 'action' => 'io_config_get', 'expect' => fn ($b) => !isset($b['error'])],
    ],
    'rede' => [
        ['method' => 'GET', 'action' => 'rede_dispositivos_listar', 'expect' => fn ($b) => isset($b['dispositivos'])],
    ],
    'planos' => [
        ['method' => 'GET', 'action' => 'admin_planos_listar', 'expect' => fn ($b) => isset($b['planos'])],
    ],
    'perfis' => [
        ['method' => 'GET', 'action' => 'admin_perfis_listar', 'expect' => fn ($b) => isset($b['perfis'])],
    ],
    'auditoria' => [
        ['method' => 'GET', 'action' => 'admin_auditoria', 'params' => ['limit' => 20, 'offset' => 0, 'filtro' => ''], 'expect' => fn ($b) => isset($b['logs'])],
    ],
    'seguranca' => [
        ['method' => 'GET', 'action' => 'admin_rl_list', 'expect' => fn ($b) => !isset($b['error'])],
    ],
];

/** @var array<string, string> */
$TAB_JS = [
    'visaogeral' => 'admin-lte-visaogeral.js',
    'clientes' => 'admin-lte-clientes.js',
    'admins' => 'admin-lte-admins.js',
    'contratos' => 'admin-lte-contratos.js',
    'chamados' => 'admin-lte-chamados.js',
    'whatsapp' => 'admin-lte-whatsapp.js',
    'financeiro' => 'admin-lte-fin.js',
    'orcamento' => 'admin-lte-orc.js',
    'instagram' => 'admin-lte-instagram.js',
    'blog' => 'admin-blog.js',
    'sistemas' => 'admin-lte-sistemas.js',
    'config' => 'admin-lte-config.js',
    'manutencao' => 'admin-lte-manutencao.js',
    'historico' => 'admin-lte-historico.js',
    'rede' => 'admin-lte-rede.js',
    'planos' => 'admin-lte-sistema.js',
    'perfis' => 'admin-lte-sistema.js',
    'auditoria' => 'admin-lte-sistema.js',
    'seguranca' => 'admin-lte-sistema.js',
];

/** @var array<string, string> */
$TAB_LTE_GLOBAL = [
    'visaogeral' => 'LteVg',
    'clientes' => 'LteClientes',
    'admins' => 'LteAdmins',
    'contratos' => 'LteCon',
    'chamados' => 'LteCham',
    'whatsapp' => 'LteWa',
    'financeiro' => 'LteFin',
    'orcamento' => 'LteOrc',
    'instagram' => 'LteIg',
    'blog' => 'blogLoadPosts',
    'sistemas' => 'LteSis',
    'config' => 'LteCfg',
    'manutencao' => 'LteManut',
    'historico' => 'LteHist',
    'rede' => 'LteRede',
    'planos' => 'LteSis.initPlanos',
    'perfis' => 'LteSis.initPerfis',
    'auditoria' => 'LteSis.initAuditoria',
    'seguranca' => 'LteSis.initSeguranca',
];

function aq_invoke_admin_action(string $root, string $method, string $action, array $params = []): array
{
    $helper = $root . '/tests/AdminLteInvokeOne.php';
    $payload = json_encode(['method' => $method, 'action' => $action, 'params' => $params], JSON_UNESCAPED_UNICODE);
    $cmd = 'php ' . escapeshellarg($helper) . ' ' . escapeshellarg($payload);
    $raw = shell_exec($cmd);
    if (!is_string($raw) || $raw === '') {
        return ['code' => 500, 'body' => ['error' => 'AdminLteInvokeOne sem saída']];
    }
    $decoded = json_decode(trim($raw), true);
    if (!is_array($decoded)) {
        return ['code' => 500, 'body' => ['error' => 'Resposta inválida: ' . substr($raw, 0, 120)]];
    }
    return [
        'code' => (int) ($decoded['code'] ?? 500),
        'body' => is_array($decoded['body'] ?? null) ? $decoded['body'] : ['error' => 'body inválido'],
    ];
}

// ── 1. Estrutura HTML ─────────────────────────────────────────────────────
fwrite(STDOUT, "\n=== 1. Secções HTML (admin_lte.php) ===\n");
$html = is_readable($adminLte) ? (string) file_get_contents($adminLte) : '';
$partialsDir = $root . '/includes/admin_lte_partials';
$partialHtml = '';
if (is_dir($partialsDir)) {
    foreach (glob($partialsDir . '/*.php') ?: [] as $pf) {
        $partialHtml .= (string) file_get_contents($pf);
    }
}
$htmlAll = $html . $partialHtml;
if ($html === '') {
    qa_fail('admin_lte.php ilegível');
} else {
    qa_ok('admin_lte.php legível (' . number_format(strlen($html)) . ' bytes)');
}
foreach (array_keys($TAB_APIS) as $tab) {
    $id = 'sec-' . $tab;
    if (str_contains($htmlAll, 'id="' . $id . '"')) {
        qa_ok("secção #{$id}");
    } else {
        qa_fail("secção #{$id} ausente");
    }
}
if (str_contains($html, "switchTab('")) {
    qa_ok('switchTab() presente');
} else {
    qa_fail('switchTab() ausente');
}

// ── 2. JS assets ──────────────────────────────────────────────────────────
fwrite(STDOUT, "\n=== 2. Assets JS ===\n");
$node = trim((string) shell_exec('command -v node 2>/dev/null') ?: '');
$checkedJs = [];
foreach ($TAB_JS as $tab => $file) {
    if (isset($checkedJs[$file])) {
        continue;
    }
    $checkedJs[$file] = true;
    $path = $assetsJs . '/' . $file;
    if (!is_readable($path)) {
        qa_fail("JS {$file} (aba {$tab}) não encontrado");
        continue;
    }
    if ($node !== '') {
        $out = [];
        $rc = 0;
        exec($node . ' --check ' . escapeshellarg($path) . ' 2>&1', $out, $rc);
        if ($rc === 0) {
            qa_ok("syntax {$file}");
        } else {
            qa_fail("syntax {$file}: " . implode(' ', $out));
        }
    } else {
        qa_warn("node ausente — skip syntax {$file}");
    }
}
foreach (['admin-visaogeral-core.js', 'admin-instagram.js', 'admin-whatsapp-inbox.js', 'admin-rede.js', 'admin-vg-layout.js'] as $extra) {
    $path = $assetsJs . '/' . $extra;
    if (!is_readable($path)) {
        qa_fail("JS legado {$extra} ausente");
        continue;
    }
    if ($node !== '') {
        exec($node . ' --check ' . escapeshellarg($path) . ' 2>&1', $out, $rc);
        if ($rc === 0) {
            qa_ok("syntax {$extra}");
        } else {
            qa_fail("syntax {$extra}");
        }
    }
}

// ── 3. Handlers switchTab ─────────────────────────────────────────────────
fwrite(STDOUT, "\n=== 3. Handlers switchTab / Lte* ===\n");
foreach ($TAB_LTE_GLOBAL as $tab => $handler) {
    $needle = match (true) {
        str_starts_with($handler, 'LteSis.') => "name === '{$tab}' && window.LteSis",
        $handler === 'blogLoadPosts' => "name === 'blog' && typeof blogLoadPosts",
        default => "name === '{$tab}' && window." . explode('.', $handler)[0],
    };
    if (str_contains($html, $needle)) {
        qa_ok("switchTab → {$tab} ({$handler})");
    } else {
        qa_fail("switchTab sem handler para {$tab}");
    }
}

// ── 4. API init por aba ─────────────────────────────────────────────────────
fwrite(STDOUT, "\n=== 4. API init (sessão admin simulada CLI) ===\n");
$configCodigo = null;
foreach ($TAB_APIS as $tab => $calls) {
    fwrite(STDOUT, "\n— Aba: {$tab} —\n");
    foreach ($calls as $call) {
        $action = $call['action'];
        if ($tab === 'config' && $action === 'admin_config_get' && $configCodigo === null) {
            $r = aq_invoke_admin_action($root, 'GET', 'admin_sistemas_monitron');
            $sistemas = $r['body']['sistemas'] ?? [];
            $configCodigo = $sistemas[0]['codigo'] ?? null;
            if ($configCodigo) {
                $action = 'admin_config_get&codigo=' . $configCodigo;
            } else {
                qa_warn('config: sem sistema para admin_config_get');
                continue;
            }
        }
        $method = $call['method'];
        $params = $call['params'] ?? [];
        $r = aq_invoke_admin_action($root, $method, $action, $params);
        $body = $r['body'];
        $code = $r['code'];
        $label = $method . ' ' . $action;

        if ($code >= 500) {
            qa_fail("{$label} HTTP {$code}: " . ($body['error'] ?? json_encode($body)));
            continue;
        }
        if ($code === 401 || $code === 403) {
            qa_fail("{$label} HTTP {$code}: " . ($body['error'] ?? ''));
            continue;
        }
        if (isset($body['error']) && empty($call['note'])) {
            qa_fail("{$label}: {$body['error']}");
            continue;
        }
        if (isset($body['error']) && !empty($call['note'])) {
            qa_warn("{$label}: {$body['error']} ({$call['note']})");
            continue;
        }
        $expect = $call['expect'] ?? null;
        if (is_callable($expect) && !$expect($body)) {
            qa_fail("{$label}: resposta inesperada " . json_encode(array_keys($body)));
            continue;
        }
        qa_ok($label);
    }
}

// Extra: admin_config_get quando há sistemas
if ($configCodigo === null) {
    $r = aq_invoke_admin_action($root, 'GET', 'admin_sistemas_monitron');
    $configCodigo = ($r['body']['sistemas'][0]['codigo'] ?? null);
}
if ($configCodigo) {
    fwrite(STDOUT, "\n— Extra config —\n");
    $r = aq_invoke_admin_action($root, 'GET', 'admin_config_get&codigo=' . $configCodigo);
    if (($r['code'] === 200) && !isset($r['body']['error'])) {
        qa_ok('GET admin_config_get&codigo=' . $configCodigo);
    } else {
        qa_fail('GET admin_config_get: ' . ($r['body']['error'] ?? 'HTTP ' . $r['code']));
    }
}

// ── Resumo ────────────────────────────────────────────────────────────────
fwrite(STDOUT, "\n=== Resumo ===\n");
fwrite(STDOUT, 'OK: ' . $ok . ' | WARN: ' . count($warnings) . ' | FAIL: ' . count($failures) . "\n");
if ($warnings) {
    fwrite(STDOUT, "\nAvisos:\n");
    foreach ($warnings as $w) {
        fwrite(STDOUT, "  • {$w}\n");
    }
}
if ($failures) {
    fwrite(STDOUT, "\nFalhas:\n");
    foreach ($failures as $f) {
        fwrite(STDOUT, "  • {$f}\n");
    }
    exit(1);
}
exit(0);
