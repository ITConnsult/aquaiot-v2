<?php
/**
 * WAN offline a partir de rede_metricas — usado por cron_alertas e coletor_rede.
 */

require_once __DIR__ . '/AlertasPolitica.php';

/**
 * Minutos de queda WAN contínua no dispositivo, ou null se online / sem dados /
 * leitura considerada obsoleta (coletor parado).
 *
 * @param int $maxMinutosSemLeitura rejeita se a última métrica wan=0 for mais antiga que isso
 */
function aquaiot_wan_offline_minutos(PDO $pdo, int $dispositivoId, int $maxMinutosSemLeitura = 20): ?int
{
    $stOn = $pdo->prepare('
        SELECT MAX(coletado_em) AS ultimo_online
        FROM rede_metricas
        WHERE dispositivo_id = ? AND wan_status = 1
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
    ');
    $stOn->execute([$dispositivoId]);
    $ultimoOnline = $stOn->fetchColumn();

    $where = $ultimoOnline
        ? 'AND coletado_em > ?'
        : 'AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)';
    $sql = "
        SELECT TIMESTAMPDIFF(MINUTE, MIN(coletado_em), NOW()) AS offline_min,
               MAX(coletado_em) AS ultima_leitura
        FROM rede_metricas
        WHERE dispositivo_id = ? AND wan_status = 0
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
          {$where}
    ";
    $stOff = $pdo->prepare($sql);
    $params = $ultimoOnline ? [$dispositivoId, $ultimoOnline] : [$dispositivoId];
    $stOff->execute($params);
    $row = $stOff->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['offline_min'] === null) {
        return null;
    }

    $ultimaLeitura = $row['ultima_leitura'];
    if (!$ultimaLeitura) {
        return null;
    }
    $minutosDesdeUltima = (time() - strtotime($ultimaLeitura)) / 60;
    if ($minutosDesdeUltima > $maxMinutosSemLeitura) {
        return null;
    }

    return (int) $row['offline_min'];
}

function aquaiot_thresh_em_manutencao(?array $thresh): bool
{
    if (!$thresh || empty($thresh['manutencao_ativo'])) {
        return false;
    }
    $agora     = date('Y-m-d H:i:s');
    $manInicio = $thresh['manutencao_inicio'] ?? null;
    $manFim    = $thresh['manutencao_fim'] ?? null;

    return (!$manInicio && !$manFim)
        || ($manInicio && $manFim && $agora >= $manInicio && $agora <= $manFim)
        || ($manInicio && !$manFim && $agora >= $manInicio)
        || (!$manInicio && $manFim && $agora <= $manFim);
}

/**
 * Cooldown + política por tipo (mapa vazio = legado, só cooldown explícito).
 * Cooldown efetivo: aquaiot_cron_podisparar (política + legado + defaults); ver .env CRON_ALERTAS_COOLDOWN_MIN.
 */
function aquaiot_alertas_podisparar(PDO $pdo, int $sistemaCodigo, string $tipo, ?int $cooldownMin, array $polMap = []): bool
{
    return aquaiot_cron_podisparar($pdo, $sistemaCodigo, $tipo, $polMap, $cooldownMin);
}
