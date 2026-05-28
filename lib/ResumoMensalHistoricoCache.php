<?php
declare(strict_types=1);

require_once __DIR__ . '/MonthlyStatsMath.php';

/** Resumo mensal a partir de aq_historico_cache (Monitron / portal clássico). */
function aquaiot_compute_resumo_mensal(PDO $pdo, int $sistema_codigo, string $competencia): array
{
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
        return ['error' => 'Competência inválida'];
    }
    [$year, $month] = explode('-', $competencia);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);

    $stmt = $pdo->prepare(
        'SELECT dados FROM aq_historico_cache
          WHERE codigo = ? AND DATE(dtini) = ? AND DATE(dtfim) = ?
            AND resolucao = 1 AND registros > 0
          ORDER BY registros DESC LIMIT 1'
    );

    $allRecords = [];
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dayStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $stmt->execute([$sistema_codigo, $dayStr, $dayStr]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (! $row) {
            continue;
        }
        $decoded = json_decode($row['dados'], true);
        foreach ($decoded['data'] ?? [] as $rec) {
            $allRecords[] = $rec;
        }
    }

    if (empty($allRecords)) {
        return ['error' => 'Sem dados de histórico para ' . $competencia];
    }

    usort($allRecords, fn ($a, $b) => strcmp($a['data_update'] ?? '', $b['data_update'] ?? ''));

    $supVals = [];
    $infVals = [];
    foreach ($allRecords as $rec) {
        $sup = $rec['status']['nivelPrcTanqueSuperior'] ?? null;
        $inf = $rec['status']['nivelPrcTanqueInferior'] ?? null;
        if (is_numeric($sup)) {
            $supVals[] = (float) $sup;
        }
        if (is_numeric($inf)) {
            $infVals[] = (float) $inf;
        }
    }

    $pumpMinutes     = [0 => 0, 1 => 0, 2 => 0];
    $pumpActivations = [0 => 0, 1 => 0, 2 => 0];
    $prevState       = [0 => null, 1 => null, 2 => null];
    $prevTs          = null;
    $MAX_GAP_SEC     = 900;

    foreach ($allRecords as $rec) {
        $ts = strtotime($rec['data_update'] ?? '');
        if (! $ts) {
            continue;
        }
        $saidas = $rec['status']['saidasDigitais'] ?? [];
        for ($p = 0; $p < 3; $p++) {
            $cur = ! empty($saidas[$p]) ? 1 : 0;
            if ($prevState[$p] === 0 && $cur === 1) {
                $pumpActivations[$p]++;
            }
            if ($prevState[$p] === 1 && $prevTs && $ts > $prevTs) {
                $pumpMinutes[$p] += (int) round(min($ts - $prevTs, $MAX_GAP_SEC) / 60);
            }
            $prevState[$p] = $cur;
        }
        $prevTs = $ts;
    }

    $firstH = $lastH = null;
    foreach ($allRecords as $rec) {
        $h = $rec['status']['hidrometro1'] ?? null;
        if (is_numeric($h) && (float) $h > 0) {
            if ($firstH === null) {
                $firstH = (float) $h;
            }
            $lastH = (float) $h;
        }
    }
    $consumoH = ($firstH !== null && $lastH >= $firstH) ? round($lastH - $firstH, 3) : null;

    $pdo->prepare("
        INSERT INTO aq_resumo_mensal
            (sistema_codigo, competencia,
             nivel_sup_medio, nivel_sup_min, nivel_sup_max,
             nivel_inf_medio, nivel_inf_min, nivel_inf_max,
             tempo_bomba_1_min, tempo_bomba_2_min, tempo_bomba_3_min,
             n_acionamentos_1, n_acionamentos_2, n_acionamentos_3,
             consumo_hidrometro_m3, pontos_dados, computed_em)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
            nivel_sup_medio       = VALUES(nivel_sup_medio),
            nivel_sup_min         = VALUES(nivel_sup_min),
            nivel_sup_max         = VALUES(nivel_sup_max),
            nivel_inf_medio       = VALUES(nivel_inf_medio),
            nivel_inf_min         = VALUES(nivel_inf_min),
            nivel_inf_max         = VALUES(nivel_inf_max),
            tempo_bomba_1_min     = VALUES(tempo_bomba_1_min),
            tempo_bomba_2_min     = VALUES(tempo_bomba_2_min),
            tempo_bomba_3_min     = VALUES(tempo_bomba_3_min),
            n_acionamentos_1      = VALUES(n_acionamentos_1),
            n_acionamentos_2      = VALUES(n_acionamentos_2),
            n_acionamentos_3      = VALUES(n_acionamentos_3),
            consumo_hidrometro_m3 = VALUES(consumo_hidrometro_m3),
            pontos_dados          = VALUES(pontos_dados),
            computed_em           = NOW()
    ")->execute([
        $sistema_codigo, $competencia,
        aquaiot_stats_avg($supVals), aquaiot_stats_min($supVals), aquaiot_stats_max($supVals),
        aquaiot_stats_avg($infVals), aquaiot_stats_min($infVals), aquaiot_stats_max($infVals),
        $pumpMinutes[0], $pumpMinutes[1], $pumpMinutes[2],
        $pumpActivations[0], $pumpActivations[1], $pumpActivations[2],
        $consumoH, count($allRecords),
    ]);

    return ['ok' => true, 'pontos_dados' => count($allRecords), 'consumo_hidrometro_m3' => $consumoH];
}
