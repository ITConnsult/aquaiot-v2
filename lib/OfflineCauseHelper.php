<?php
declare(strict_types=1);

/**
 * Verifica se a internet do condomínio estava offline no momento em que o
 * sensor Monitron ficou offline. Usado no dashboard para exibir a causa provável.
 *
 * @param int    $clienteId  ID do cliente/condomínio (aq_clientes.id)
 * @param string $timestamp  Timestamp em que o sensor ficou offline (Y-m-d H:i:s)
 * @return string 'internet_down' | 'internet_ok' | 'sem_dados'
 */
function aquaiot_verificar_causa_offline(PDO $pdo, int $clienteId, string $timestamp): string
{
    $devSt = $pdo->prepare(
        'SELECT id FROM rede_dispositivos WHERE cliente_id = ? AND ativo = 1 LIMIT 1'
    );
    $devSt->execute([$clienteId]);
    $dev = $devSt->fetch(PDO::FETCH_ASSOC);

    if (!$dev) {
        return 'sem_dados';
    }

    $st = $pdo->prepare('
        SELECT wan_status
        FROM rede_metricas
        WHERE dispositivo_id = ?
          AND coletado_em BETWEEN
              DATE_SUB(?, INTERVAL 5 MINUTE) AND
              DATE_ADD(?, INTERVAL 5 MINUTE)
        ORDER BY coletado_em
    ');
    $st->execute([$dev['id'], $timestamp, $timestamp]);
    $metricas = $st->fetchAll(PDO::FETCH_COLUMN);

    if (empty($metricas)) {
        return 'sem_dados';
    }

    foreach ($metricas as $status) {
        if ((int) $status === 0) {
            return 'internet_down';
        }
    }

    return 'internet_ok';
}
