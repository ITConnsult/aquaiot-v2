<?php
/**
 * Helpers partilhados pelo cron de alertas e testes (normalização JSON Monitron).
 */
declare(strict_types=1);

/**
 * Converte resposta da API Monitron (status_sistema / níveis em várias chaves)
 * para o formato interno esperado pelo cron_alertas (nivel_superior, etc.).
 */
function cron_alertas_normaliza_monitron_status(?array $api): ?array
{
    if ($api === null || !is_array($api)) {
        return null;
    }
    $ss = $api['status_sistema'] ?? [];
    if (!is_array($ss)) {
        $ss = [];
    }
    $nSup = $ss['nivelPrcTanqueSuperior'] ?? $ss['nivelPrc'] ?? $ss['nivel_sup'] ?? null;
    $nInf = $ss['nivelPrcTanqueInferior'] ?? $ss['nivelPrcInf'] ?? $ss['nivel_inf'] ?? null;
    $ea1  = $ss['EntradaAnalogica1'] ?? $ss['entradaAnalogica1'] ?? null;
    $ea2  = $ss['EntradaAnalogica2'] ?? $ss['entradaAnalogica2'] ?? null;
    $hidro = $ss['hidrometro1'] ?? $ss['Hidrometro1'] ?? null;
    $saidas = $ss['saidasDigitais'] ?? '[]';
    if (is_array($saidas)) {
        $saidas = json_encode($saidas, JSON_UNESCAPED_UNICODE);
    }

    return array_merge($api, [
        'nivel_superior'    => is_numeric($nSup) ? (float) $nSup : null,
        'nivel_inferior'    => is_numeric($nInf) ? (float) $nInf : null,
        'entradaAnalogica1' => is_numeric($ea1) ? (float) $ea1 : null,
        'entradaAnalogica2' => is_numeric($ea2) ? (float) $ea2 : null,
        'hidrometro1'       => is_numeric($hidro) ? (float) $hidro : null,
        'saidasDigitais'    => $saidas,
    ]);
}

/**
 * MCX/MDR: leitura bruta ai01 quando a altura interpolada coincide com o topo físico
 * do reservatório (`reservatorio_altura` em cm). Mesma reta cal_altura1/cal_valor1 ↔ cal_altura2/cal_valor2 que o cron usa para %.
 *
 * Transbordo: leitura atual > este valor ≈ “acima do topo calibrado” (paralelo a ValorEntradaAnalogica do Monitron).
 */
function cron_alertas_mcx_ai01_leitura_no_topo_reservatorio(array $mcx): ?float
{
    $v1 = $mcx['cal_valor1'] ?? null;
    $v2 = $mcx['cal_valor2'] ?? null;
    $R  = isset($mcx['reservatorio_altura']) ? (float) $mcx['reservatorio_altura'] : 0.0;
    if ($v1 === null || $v2 === null || $R <= 0.0) {
        return null;
    }
    $fv1 = (float) $v1;
    $fv2 = (float) $v2;
    if (abs($fv2 - $fv1) < 1e-9) {
        return null;
    }
    $fa1 = isset($mcx['cal_altura1']) ? (float) $mcx['cal_altura1'] : 0.0;
    $fa2 = isset($mcx['cal_altura2']) ? (float) $mcx['cal_altura2'] : 0.0;
    $denA = $fa2 - $fa1;
    if (abs($denA) < 1e-9) {
        return null;
    }

    return $fv1 + ($R - $fa1) * ($fv2 - $fv1) / $denA;
}
