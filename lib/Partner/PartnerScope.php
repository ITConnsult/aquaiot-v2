<?php

declare(strict_types=1);

/** Scope: sistemas vinculados + ações do parceiro. */
class PartnerScope
{
    /** @param array<string,mixed> $parceiro */
    public static function listSystems(array $parceiro, bool $sandboxKey): array
    {
        $pdo = db();
        $sql = "
            SELECT ps.sistema_codigo, ps.alias AS parceiro_alias, ps.sandbox,
                   cs.alias AS sistema_alias, cs.tipo_hardware, cs.ativo AS sistema_ativo,
                   c.nome AS condominio_nome
            FROM aq_parceiro_sistemas ps
            LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = ps.sistema_codigo
            LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
            WHERE ps.parceiro_id = ? AND ps.ativo = 1 AND ps.revogado_em IS NULL
        ";
        $params = [(int) $parceiro['id']];
        if ($sandboxKey || ($parceiro['ambiente'] ?? '') === 'sandbox') {
            $sql .= ' AND ps.sandbox = 1';
        }
        $sql .= ' ORDER BY ps.sistema_codigo';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $r): array {
            return [
                'codigo'          => (int) $r['sistema_codigo'],
                'alias'           => $r['parceiro_alias'] ?: ($r['sistema_alias'] ?? null),
                'tipo_hardware'   => $r['tipo_hardware'] ?? null,
                'condominio_nome' => $r['condominio_nome'] ?? null,
                'sandbox'         => (bool) (int) $r['sandbox'],
                'ativo'           => (bool) (int) ($r['sistema_ativo'] ?? 1),
            ];
        }, $rows);
    }

    /** @param array<string,mixed> $parceiro @param array<string,mixed> $apiKey */
    public static function assertSystemAccess(array $parceiro, array $apiKey, int $codigo): void
    {
        if ($codigo <= 0) {
            PartnerHttp::error('INVALID_SYSTEM', 'Código de sistema inválido', 400);
        }
        $pdo = db();
        $st  = $pdo->prepare("
            SELECT sandbox FROM aq_parceiro_sistemas
            WHERE parceiro_id = ? AND sistema_codigo = ? AND ativo = 1 AND revogado_em IS NULL
            LIMIT 1
        ");
        $st->execute([(int) $parceiro['id'], $codigo]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            PartnerHttp::error('FORBIDDEN_SYSTEM', 'Equipamento não autorizado para este parceiro', 403);
        }
        $sandboxKey = ($apiKey['ambiente'] ?? '') === 'sandbox';
        if ($sandboxKey && !(int) $row['sandbox']) {
            PartnerHttp::error('FORBIDDEN_SYSTEM', 'Key sandbox só acede equipamentos marcados sandbox', 403);
        }
        if (($parceiro['ambiente'] ?? '') === 'sandbox' && !(int) $row['sandbox']) {
            PartnerHttp::error('FORBIDDEN_SYSTEM', 'Parceiro sandbox só acede equipamentos sandbox', 403);
        }
    }

    /** @param array<string,mixed> $parceiro @return list<string> */
    public static function allowedActions(array $parceiro): array
    {
        $pdo = db();
        $pid = (int) $parceiro['id'];
        $st  = $pdo->prepare('SELECT acao FROM aq_parceiro_acoes WHERE parceiro_id = ?');
        $st->execute([$pid]);
        $custom = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if ($custom) {
            return array_values(array_unique(array_map('strval', $custom)));
        }
        $perfilId = $parceiro['perfil_id'] ?? null;
        if (!$perfilId) {
            // default: leitura_basica
            $perfilId = 1;
        }
        $st2 = $pdo->prepare('SELECT acao FROM aq_parceiro_perfil_acoes WHERE perfil_id = ?');
        $st2->execute([(int) $perfilId]);

        return array_values(array_unique(array_map('strval', $st2->fetchAll(PDO::FETCH_COLUMN) ?: [])));
    }

    /** @param array<string,mixed> $parceiro */
    public static function assertAction(array $parceiro, string $acao): void
    {
        $allowed = self::allowedActions($parceiro);
        if (!in_array($acao, $allowed, true)) {
            PartnerHttp::error('FORBIDDEN_ACTION', "Ação '{$acao}' não permitida para este parceiro", 403);
        }
    }
}
