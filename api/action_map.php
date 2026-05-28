<?php
/**
 * Mapa único: nome da ação (?action=) → ficheiro em actions/{nome}.php (sem extensão).
 *
 * Janela 60 dias: os grupos foram modularizados em `api/action_groups/*.php`
 * para facilitar manutenção por contexto/domínio.
 */
declare(strict_types=1);

$groups = [];
$groupFiles = glob(__DIR__ . '/action_groups/*.php') ?: [];
sort($groupFiles, SORT_STRING);

foreach ($groupFiles as $filePath) {
    $chunk = require $filePath;
    if (!is_array($chunk)) {
        throw new LogicException('Invalid action group file: ' . basename($filePath));
    }
    foreach ($chunk as $module => $actions) {
        if (isset($groups[$module])) {
            throw new LogicException('Duplicate action group module: ' . $module);
        }
        if (!is_array($actions)) {
            throw new LogicException('Invalid actions list for module: ' . $module);
        }
        $groups[$module] = $actions;
    }
}

$map = [];
foreach ($groups as $file => $actions) {
    foreach ($actions as $a) {
        if (isset($map[$a])) {
            throw new LogicException('Duplicate API route action: ' . $a);
        }
        $map[$a] = $file;
    }
}

return $map;
