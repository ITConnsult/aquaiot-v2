#!/usr/bin/env php
<?php
/**
 * Audita se todas as páginas públicas indexáveis estão no sitemap.
 * Uso: php scripts/sitemap_audit.php
 */
declare(strict_types=1);

$publicHtml = dirname(__DIR__, 2);
require_once $publicHtml . '/includes/site_sitemap.php';

$audit = aquaiot_site_sitemap_audit();

echo "Sitemap audit — AquaIOT\n";
echo str_repeat('-', 40) . "\n";
echo 'Total URLs no sitemap: ' . $audit['sitemap_count'] . "\n";
echo 'Artigos no blog (pastas): ' . $audit['blog_article_count'] . "\n";
echo 'Core: ' . implode(', ', $audit['core_paths']) . "\n\n";

if ($audit['missing_from_sitemap'] !== []) {
    echo "FALTANDO no sitemap:\n";
    foreach ($audit['missing_from_sitemap'] as $p) {
        echo "  - {$p}\n";
    }
    echo "\n";
}
if ($audit['extra_in_sitemap'] !== []) {
    echo "EXTRA no sitemap (sem pasta):\n";
    foreach ($audit['extra_in_sitemap'] as $p) {
        echo "  - {$p}\n";
    }
    echo "\n";
}

echo "URLs completas:\n";
foreach ($audit['sitemap_paths'] as $p) {
    echo "  {$p}\n";
}

echo "\n" . ($audit['ok'] ? "OK — sitemap cobre todo o blog publicado.\n" : "FALHA — corrigir entradas acima.\n");
exit($audit['ok'] ? 0 : 1);
