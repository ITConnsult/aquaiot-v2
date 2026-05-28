<?php
declare(strict_types=1);

require_once __DIR__ . '/MonthlyStatsMath.php';

/**
 * Resumo mensal a partir de mcx_leituras (MCX/MDR).
 */
function aquaiot_compute_resumo_mensal_mcx(PDO $pdo, int $sistema_codigo, string $competencia): array
{
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
        return ['error' => 'Competência inválida'];
    }
    [$year, $month] = explode('-', $competencia);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
    $dtini = sprintf('%04d-%02d-01 00:00:00', $year, $month);
    $dtfim = sprintf('%04d-%02d-%02d 23:59:59', $year, $month, $daysInMonth);

    $stmt = $pdo->prepare("
        SELECT l.coletado_em, l.ai01, l.di01, l.di02, l.di03,
               d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2,
               d.reservatorio_altura, d.ai01_reservatorio
        FROM mcx_leituras l
        JOIN mcx_dispositivos d ON d.device_id = l.device_id
        WHERE l.sistema_codigo = ?
          AND l.coletado_em >= ? AND l.coletado_em <= ?
          AND l.ai01 IS NOT NULL
        ORDER BY l.coletado_em ASC
    ");
    $stmt->execute([$sistema_codigo, $dtini, $dtfim]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        return ['error' => 'Sem dados MCX para ' . $competencia];
    }

    $r0    = $rows[0];
    $hasCal = $r0['cal_valor1'] !== null && $r0['cal_valor2'] !== null
           && (float) $r0['cal_valor2'] != (float) $r0['cal_valor1']
           && (float) $r0['reservatorio_altura'] > 0;

    $calcPct = function (float $raw) use ($r0): float {
        $h = (float) $r0['cal_altura1']
           + ($raw - (float) $r0['cal_valor1'])
           * ((float) $r0['cal_altura2'] - (float) $r0['cal_altura1'])
           / ((float) $r0['cal_valor2'] - (float) $r0['cal_valor1']);

        return max(0.0, min(100.0, round($h / (float) $r0['reservatorio_altura'] * 100, 2)));
    };

    $isSup   = ($r0['ai01_reservatorio'] !== 'inferior');
    $supVals = [];
    $infVals = [];
    $pumpMin = [0 => 0, 1 => 0, 2 => 0];
    $pumpAct = [0 => 0, 1 => 0, 2 => 0];
    $prevSt  = [0 => null, 1 => null, 2 => null];
    $prevTs  = null;
    $MAX_GAP = 900;

    foreach ($rows as $row) {
        if ($hasCal) {
            $pct = $calcPct((float) $row['ai01']);
            if ($isSup) {
                $supVals[] = $pct;
            } else {
                $infVals[] = $pct;
            }
        }

        $ts = strtotime($row['coletado_em']);
        $dis = [(int) ($row['di01'] ?? 0), (int) ($row['di02'] ?? 0), (int) ($row['di03'] ?? 0)];
        for ($p = 0; $p < 3; $p++) {
            $cur = $dis[$p];
            if ($prevSt[$p] === 0 && $cur === 1) {
                $pumpAct[$p]++;
            }
            if ($prevSt[$p] === 1 && $prevTs && $ts > $prevTs) {
                $pumpMin[$p] += (int) round(min($ts - $prevTs, $MAX_GAP) / 60);
            }
            $prevSt[$p] = $cur;
        }
        $prevTs = $ts;
    }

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
            nivel_sup_medio=VALUES(nivel_sup_medio), nivel_sup_min=VALUES(nivel_sup_min),
            nivel_sup_max=VALUES(nivel_sup_max),     nivel_inf_medio=VALUES(nivel_inf_medio),
            nivel_inf_min=VALUES(nivel_inf_min),     nivel_inf_max=VALUES(nivel_inf_max),
            tempo_bomba_1_min=VALUES(tempo_bomba_1_min), tempo_bomba_2_min=VALUES(tempo_bomba_2_min),
            tempo_bomba_3_min=VALUES(tempo_bomba_3_min), n_acionamentos_1=VALUES(n_acionamentos_1),
            n_acionamentos_2=VALUES(n_acionamentos_2),   n_acionamentos_3=VALUES(n_acionamentos_3),
            consumo_hidrometro_m3=VALUES(consumo_hidrometro_m3),
            pontos_dados=VALUES(pontos_dados), computed_em=NOW()
    ")->execute([
        $sistema_codigo, $competencia,
        aquaiot_stats_avg($supVals), aquaiot_stats_min($supVals), aquaiot_stats_max($supVals),
        aquaiot_stats_avg($infVals), aquaiot_stats_min($infVals), aquaiot_stats_max($infVals),
        $pumpMin[0], $pumpMin[1], $pumpMin[2],
        $pumpAct[0], $pumpAct[1], $pumpAct[2],
        null,
        count($rows),
    ]);

    return ['ok' => true, 'pontos_dados' => count($rows), 'consumo_hidrometro_m3' => null];
}
