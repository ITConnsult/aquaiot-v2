<?php
/**
 * Heartbeats de jobs CLI → tabela aq_config (chaves `hb_*`).
 * Monitor externo: ver `api/health.php` com HEALTHCHECK_SECRET.
 */
declare(strict_types=1);

/**
 * Grava/atualiza heartbeat do job (JSON em `token`, expiração longa).
 *
 * @param string $job Nome curto (ex.: mqtt_collector) — normalizado para chave segura
 * @param array<string, mixed>|null $meta Metadados opcionais (ex.: pid, hostname)
 */
function aquaiot_ops_heartbeat(string $job, ?array $meta = null): void
{
    $slug = preg_replace('/[^a-z0-9_]/i', '_', $job);
    if ($slug === '') {
        return;
    }
    $chave = 'hb_' . $slug;
    $payload = array_merge(
        ['at' => gmdate('c')],
        $meta ?? []
    );
    try {
        $pdo = db();
        $token = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $pdo->prepare(
            'INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 400 DAY))
             ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)'
        )->execute([$chave, $token]);
    } catch (Throwable $e) {
        error_log('[AquaIOT] aquaiot_ops_heartbeat falhou: ' . $e->getMessage());
    }
}

/**
 * Igual a {@see aquaiot_ops_heartbeat}, mas usa uma PDO já aberta (ex.: mqtt_collector com ligação
 * própria — evita depender de db() estático que pode estar inválido enquanto outra PDO insere).
 */
function aquaiot_ops_heartbeat_pdo(PDO $pdo, string $job, ?array $meta = null): void
{
    $slug = preg_replace('/[^a-z0-9_]/i', '_', $job);
    if ($slug === '') {
        return;
    }
    $chave   = 'hb_' . $slug;
    $payload = array_merge(
        ['at' => gmdate('c')],
        $meta ?? []
    );
    try {
        $token = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $pdo->prepare(
            'INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 400 DAY))
             ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)'
        )->execute([$chave, $token]);
    } catch (Throwable $e) {
        error_log('[AquaIOT] aquaiot_ops_heartbeat_pdo falhou: ' . $e->getMessage());
    }
}
