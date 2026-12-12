<?php

declare(strict_types=1);

/**
 * AquaIOT — rotina diária do Financeiro (cron, CLI).
 *
 * Todo dia: marca como "atrasado" as mensalidades pendentes com vencimento passado.
 * Uma vez por mês (no primeiro dia em que roda no mês):
 *   - gera as mensalidades dos condomínios da competência anterior (vencimento dia 10 do mês atual),
 *     respeitando contratos cancelados;
 *   - gera os lançamentos dos custos e receitas recorrentes do mês atual.
 * Tudo é idempotente; a marca em fin_config evita recriar no mesmo mês o que alguém excluiu à mão.
 *
 * Uso: php8.4 cron_financeiro.php [--forcar]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Financeiro/FinEmpresa.php';

$pdo = db();
FinEmpresa::schema($pdo);
FinEmpresa::schemaContratos($pdo);
$forcar = in_array('--forcar', $argv, true);
$log = static fn (string $m) => print(date('Y-m-d H:i:s') . " $m\n");

$atrasadas = $pdo->exec("UPDATE fin_cobrancas SET status = 'atrasado' WHERE status = 'pendente' AND vencimento IS NOT NULL AND vencimento < CURDATE()");
if ($atrasadas > 0) {
    $log("$atrasadas mensalidade(s) marcada(s) como atrasada(s)");
}

$mes = date('Y-m');
$marca = 'auto_mensal_' . $mes;
$feito = $pdo->prepare('SELECT valor FROM fin_config WHERE chave = ?');
$feito->execute([$marca]);
if ($feito->fetchColumn() !== false && ! $forcar) {
    exit(0);
}

$compCobranca = FinEmpresa::competenciaAnterior(date('Y-m-d'));
$cob = FinEmpresa::gerarCobrancas($pdo, $compCobranca);
$rec = FinEmpresa::gerarRecorrentes($pdo, $mes);

$resumo = "mensalidades $compCobranca: {$cob['criadas']} criada(s), {$cob['ignoradas']} já existia(m), vencimento {$cob['vencimento']}"
    . " | recorrentes $mes: {$rec['criados']} criado(s), {$rec['existentes']} já existia(m)";
$pdo->prepare('INSERT INTO fin_config (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
    ->execute([$marca, mb_substr(date('c') . ' ' . $resumo, 0, 255)]);
aquaiot_audit_log($pdo, ['id' => 0, 'nome' => 'cron_financeiro', 'admin' => true], 'fin_geracao_mensal', 'financeiro', $mes, '',
    ['cobrancas' => $cob, 'recorrentes' => $rec]);
$log($resumo);
