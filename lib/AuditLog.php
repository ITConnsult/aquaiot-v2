<?php
declare(strict_types=1);

/**
 * Registra ação administrativa na tabela de auditoria.
 * Falhas de auditoria não devem interromper a requisição principal.
 */
function aquaiot_audit_log(PDO $pdo, array $admin, string $acao, string $alvo_tipo = '', string $alvo_id = '', string $alvo_nome = '', array $detalhes = []): void
{
    try {
        $pdo->prepare('INSERT INTO aq_auditoria (admin_id, admin_nome, acao, alvo_tipo, alvo_id, alvo_nome, detalhes, ip)
            VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                $admin['id'],
                $admin['nome'],
                $acao,
                $alvo_tipo ?: null,
                $alvo_id   ?: null,
                $alvo_nome ?: null,
                $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
    } catch (Throwable $e) {
        // Não quebra fluxo da API por falha de auditoria
    }
}
