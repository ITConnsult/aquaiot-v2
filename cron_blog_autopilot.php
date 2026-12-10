#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: piloto automático do blog (1 melhoria e 1 artigo novo por mês).
 * Prepara 24h antes e avisa por e-mail; o artigo só sai depois de aprovado no painel. Envia o relatório do Google todo dia 1.
 * Crontab: de hora em hora, com flock (ver crontab do usuário itconn13).
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Blog/BlogAutopilot.php';

$log = static function (string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

try {
    BlogAutopilot::tick($log);
} catch (Throwable $e) {
    $log('ERRO: ' . $e->getMessage());
    exit(1);
}
