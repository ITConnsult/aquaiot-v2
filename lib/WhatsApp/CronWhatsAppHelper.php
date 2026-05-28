<?php

require_once __DIR__ . '/WhatsAppAlertService.php';
require_once __DIR__ . '/WhatsAppConfig.php';

/**
 * Clientes ativos com ligação ao sistema: permissões, dono de rede MikroTik, ou subscrição push ao sistema.
 *
 * @return list<int>
 */
function aquaiot_cliente_ids_com_acesso_sistema(PDO $pdo, int $sistemaCodigo): array
{
    if ($sistemaCodigo <= 0) {
        return [];
    }
    $temRdCli = aquaiot_rede_dispositivo_tem_coluna_cliente_id($pdo);
    $unionRd  = $temRdCli
        ? ' UNION
            SELECT rd.cliente_id
            FROM rede_dispositivos_sistemas rds
            INNER JOIN rede_dispositivos rd ON rd.id = rds.dispositivo_id AND rd.ativo = 1
            WHERE rds.sistema_codigo = ? AND rd.cliente_id IS NOT NULL'
        : '';
    $sql = "
        SELECT DISTINCT u.cliente_id AS id
        FROM (
            SELECT p.cliente_id
            FROM aq_permissoes p
            WHERE p.sistema_codigo = ? AND p.cliente_id IS NOT NULL
            {$unionRd}
            UNION
            SELECT ps.cliente_id
            FROM aq_push_subscriptions ps
            WHERE ps.sistema_codigo = ? AND ps.cliente_id IS NOT NULL
        ) u
        INNER JOIN aq_clientes c ON c.id = u.cliente_id AND c.ativo = 1
    ";
    $st = $pdo->prepare($sql);
    $params = $temRdCli
        ? [$sistemaCodigo, $sistemaCodigo, $sistemaCodigo]
        : [$sistemaCodigo, $sistemaCodigo];
    $st->execute($params);
    $ids = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $ids[] = (int) $row['id'];
    }

    return array_values(array_unique(array_filter($ids)));
}

/**
 * Envia WhatsApp (Z-API) para um conjunto de clientes (ex.: só admins).
 * Não interrompe o cron em caso de falha.
 */
function aquaiot_cron_whatsapp_para_clientes(?callable $log, PDO $pdo, array $clienteIds, string $titulo, string $corpo): void
{
    $cfg = WhatsAppConfig::resolve($pdo);
    if (($cfg['provider'] ?? 'none') !== 'zapi' || !WhatsAppConfig::zapiCredenciaisOk($cfg)) {
        return;
    }
    $ids = array_values(array_unique(array_map('intval', $clienteIds)));
    if ($ids === []) {
        return;
    }
    try {
        $phones = WhatsAppAlertService::telefonesOptIn($pdo, $ids);
        if ($phones === []) {
            return;
        }
        $text = trim($titulo) !== '' ? ($titulo . "\n\n" . $corpo) : $corpo;
        $res  = WhatsAppAlertService::enviarTexto($pdo, $phones, $text, []);
        if (!empty($res['skipped'])) {
            return;
        }
        if (($res['falhas'] ?? 0) > 0 && $log) {
            $log(sprintf(
                '  [WhatsApp] ok=%d falhas=%d provider=%s',
                (int) ($res['ok'] ?? 0),
                (int) ($res['falhas'] ?? 0),
                $res['provider'] ?? '?'
            ));
        }
    } catch (Throwable $e) {
        if ($log) {
            $log('  [WhatsApp] ' . $e->getMessage());
        }
    }
}

/**
 * Alertas só para admins (contratos, manutenção global, etc.).
 */
function aquaiot_cron_whatsapp_para_admins(?callable $log, PDO $pdo, array $adminIds, string $titulo, string $corpo): void
{
    aquaiot_cron_whatsapp_para_clientes($log, $pdo, $adminIds, $titulo, $corpo);
}

/**
 * Alertas de um sistema: admins + clientes com acesso ao sistema (alinhado ao PWA enviarParaSistema).
 */
function aquaiot_cron_whatsapp_para_sistema(?callable $log, PDO $pdo, int $sistemaCodigo, array $adminIds, string $titulo, string $corpo): void
{
    $extra = aquaiot_cliente_ids_com_acesso_sistema($pdo, $sistemaCodigo);
    $ids   = array_values(array_unique(array_merge(
        array_map('intval', $adminIds),
        $extra
    )));
    aquaiot_cron_whatsapp_para_clientes($log, $pdo, $ids, $titulo, $corpo);
}
