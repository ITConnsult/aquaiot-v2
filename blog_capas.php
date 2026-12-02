#!/usr/bin/env php
<?php
/**
 * AquaIOT — Capas com IA para os artigos do blog que ainda não têm.
 *   php8.4 blog_capas.php            → lista os artigos sem capa (não gera nada)
 *   php8.4 blog_capas.php --gerar    → gera as que faltam (≈ US$ 0,07 cada no Google) e regrava o sitemap
 *   php8.4 blog_capas.php --gerar slug-do-artigo   → só aquele artigo (substitui a capa)
 *   --todas   → refaz também as que já têm capa
 *   --celular → só telas de celular do acervo como referência (varia as cenas)
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Blog/BlogCover.php';

$gerar = in_array('--gerar', $argv, true);
$todas = in_array('--todas', $argv, true);
$catalogo = null;
if (in_array('--celular', $argv, true)) {
    $catalogo = implode("\n", array_map('IgAcervo::linhaCatalogo', array_filter(IgAcervo::listar(true),
        static fn(array $t): bool => $t['tipo'] === 'tela' && $t['formato'] === 'retrato')));
}
$so = null;
foreach (array_slice($argv, 1) as $a) {
    if (! str_starts_with($a, '--')) {
        $so = BlogContentGenerator::slugify($a);
    }
}

$lista = array_values(array_filter(BlogContentGenerator::artigosExistentes(),
    static fn(array $a): bool => $so !== null ? $a['slug'] === $so : ($todas || ! BlogCover::existe($a['slug']))));
if ($lista === []) {
    echo $so !== null ? "Artigo não encontrado: {$so}\n" : "Todos os artigos já têm capa.\n";
    exit(0);
}
foreach ($lista as $a) {
    if (! $gerar) {
        echo "sem capa: {$a['slug']}\n";
        continue;
    }
    $src = (string) @file_get_contents(dirname(__DIR__) . '/public/blog/' . $a['slug'] . '/index.php', false, null, 0, 4000);
    $desc = preg_match("/'description'\\s*=>\\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $m) ? stripslashes($m[1]) : '';
    $r = BlogCover::gerar($a['slug'], $a['title'], $desc, $catalogo);
    echo ($r['ok'] ? 'ok   ' : 'ERRO ') . $a['slug'] . ($r['ok'] ? ($r['tela_id'] ? ' (com tela real #' . $r['tela_id'] . ')' : '') : ': ' . ($r['error'] ?? '')) . "\n";
}
if ($gerar) {
    $s = aquaiot_site_sitemap_write();
    echo "sitemap: {$s['urls']} URLs" . ($s['changed'] ? ' (atualizado)' : '') . "\n";
} else {
    printf("\n%d artigo(s) sem capa · custo estimado US$ %.2f · rode com --gerar\n", count($lista), count($lista) * IgImageAi::estimatedCostUsd());
}
