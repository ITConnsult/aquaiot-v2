<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/lib/Blog/BlogContentGenerator.php';

@set_time_limit(600);
$brief = 'Individualização de consumo quando o condomínio só tem um hidrômetro geral.';
$t0 = microtime(true);
$r = BlogContentGenerator::gerar($brief, 'profissional', null, null);
echo 'elapsed=' . round(microtime(true) - $t0, 1) . 's ok=' . ($r['ok'] ? 'yes' : 'no') . PHP_EOL;
if (!$r['ok']) {
    echo 'error=' . ($r['error'] ?? '?') . PHP_EOL;
    exit(1);
}
echo 'count=' . count($r['sugestoes']) . PHP_EOL;
foreach ($r['sugestoes'] as $i => $s) {
    echo ($i + 1) . '. ' . ($s['titulo'] ?? '') . PHP_EOL;
}
