<?php
/**
 * Garante colunas usadas na proposta pública (sem depender do bootstrap da API).
 */
declare(strict_types=1);

function proposta_schema_coluna_existe(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    return (bool)$st->fetchColumn();
}

function proposta_public_ensure_colunas(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (!proposta_schema_coluna_existe($pdo, 'prop_propostas', 'dia_vencimento_mensalidade')) {
        try {
            $pdo->exec(
                'ALTER TABLE prop_propostas
                 ADD COLUMN dia_vencimento_mensalidade TINYINT UNSIGNED DEFAULT NULL
                 COMMENT "Dia vencimento mensalidade (5,10,15)" AFTER assinante_telefone'
            );
        } catch (Throwable $e) {
            error_log('[proposta_public_ensure_colunas] dia_vencimento prop: ' . $e->getMessage());
        }
    }
    if (!proposta_schema_coluna_existe($pdo, 'orc_orcamentos', 'dia_vencimento_mensalidade')) {
        try {
            $pdo->exec(
                'ALTER TABLE orc_orcamentos
                 ADD COLUMN dia_vencimento_mensalidade TINYINT UNSIGNED DEFAULT NULL
                 COMMENT "Dia vencimento mensalidade (5,10,15)" AFTER mensalidade_proposta'
            );
        } catch (Throwable $e) {
            error_log('[proposta_public_ensure_colunas] dia_vencimento orc: ' . $e->getMessage());
        }
    }
    if (!proposta_schema_coluna_existe($pdo, 'orc_orcamentos', 'dias_disponibilidade_equipamentos')) {
        try {
            $pdo->exec(
                'ALTER TABLE orc_orcamentos
                 ADD COLUMN dias_disponibilidade_equipamentos SMALLINT UNSIGNED DEFAULT NULL
                 COMMENT "Prazo disponibilidade equipamentos (dias)" AFTER dias_execucao'
            );
        } catch (Throwable $e) {
            error_log('[proposta_public_ensure_colunas] dias_disponibilidade_equipamentos: ' . $e->getMessage());
        }
    }
    if (!proposta_schema_coluna_existe($pdo, 'prop_propostas', 'tera_assembleia')) {
        try {
            $pdo->exec(
                'ALTER TABLE prop_propostas
                 ADD COLUMN tera_assembleia TINYINT(1) DEFAULT NULL COMMENT "1=sim, 0=não" AFTER dia_vencimento_mensalidade,
                 ADD COLUMN data_assembleia DATE DEFAULT NULL COMMENT "Data prevista assembleia" AFTER tera_assembleia'
            );
        } catch (Throwable $e) {
            error_log('[proposta_public_ensure_colunas] assembleia: ' . $e->getMessage());
        }
    }
    if (!proposta_schema_coluna_existe($pdo, 'prop_propostas', 'pdf_baixado_em')) {
        try {
            $pdo->exec(
                'ALTER TABLE prop_propostas
                 ADD COLUMN pdf_baixado_em DATETIME DEFAULT NULL
                 COMMENT "Último registro de download PDF pelo cliente" AFTER data_assembleia'
            );
        } catch (Throwable $e) {
            error_log('[proposta_public_ensure_colunas] pdf_baixado_em: ' . $e->getMessage());
        }
    }
}
