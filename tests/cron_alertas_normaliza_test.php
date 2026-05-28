#!/usr/bin/env php
<?php
/**
 * Teste rápido (sem BD): normalização Monitron → formato interno do cron.
 * Executar: php tests/cron_alertas_normaliza_test.php
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/lib/MonitronCronHelpers.php';

$fixture = [
    'data_update'     => '01/01/2026 12:00:00',
    'status_sistema'  => [
        'nivelPrcTanqueSuperior'  => 42.5,
        'nivelPrcTanqueInferior'  => 30,
        'EntradaAnalogica1'       => 1.23,
        'EntradaAnalogica2'       => 4.56,
        'hidrometro1'             => 100,
        'saidasDigitais'          => [0, 1, 0],
    ],
];

$out = cron_alertas_normaliza_monitron_status($fixture);
assert($out !== null);
assert(abs($out['nivel_superior'] - 42.5) < 0.01);
assert(abs($out['nivel_inferior'] - 30.0) < 0.01);
assert(abs($out['entradaAnalogica1'] - 1.23) < 0.001);
assert(abs($out['entradaAnalogica2'] - 4.56) < 0.001);
assert(abs($out['hidrometro1'] - 100.0) < 0.001);
assert(is_string($out['saidasDigitais']) && str_contains($out['saidasDigitais'], '['));

$single = cron_alertas_normaliza_monitron_status(['status_sistema' => ['nivelPrcTanqueSuperior' => 10]]);
assert($single['nivel_superior'] === 10.0);
assert($single['nivel_inferior'] === null);

echo "OK: cron_alertas_normaliza_monitron_status (" . __FILE__ . ")\n";
