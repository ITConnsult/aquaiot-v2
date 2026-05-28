<?php
declare(strict_types=1);

/**
 * Leitura da composição de soluções (prop_*).
 */
final class PropostaSolucaoRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function tipoPorCodigo(string $codigo): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT id, codigo, nome, descricao, kit_id, notas_ia, textos_narrativa_json
             FROM prop_tipos_solucao WHERE codigo = ? AND ativo = 1 LIMIT 1'
        );
        $st->execute([$codigo]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function listarTipos(): array
    {
        return $this->pdo->query(
            'SELECT id, codigo, nome, descricao, kit_id, ordem FROM prop_tipos_solucao WHERE ativo = 1 ORDER BY ordem ASC, nome ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array> */
    public function gruposPorTipo(int $tipoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, codigo, titulo, modo, ajuda, ordem FROM prop_solucao_grupos WHERE tipo_solucao_id = ? ORDER BY ordem ASC'
        );
        $st->execute([$tipoId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array> */
    public function itensPorTipo(int $tipoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT i.*, g.codigo AS grupo_codigo, g.modo AS grupo_modo, g.titulo AS grupo_titulo,
                    p.nome AS produto_nome, p.preco_venda AS produto_preco, p.custo_unitario AS produto_custo,
                    s.nome AS servico_nome, s.valor_unitario AS servico_preco, s.custo_interno AS servico_custo
             FROM prop_solucao_itens i
             LEFT JOIN prop_solucao_grupos g ON g.id = i.grupo_id
             LEFT JOIN orc_produtos p ON p.id = i.produto_id
             LEFT JOIN orc_servicos s ON s.id = i.servico_id
             WHERE i.tipo_solucao_id = ? AND i.ativo = 1
             ORDER BY i.ordem ASC, i.id ASC'
        );
        $st->execute([$tipoId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, array> keyed by complexidade */
    public function maoObraPorTipo(int $tipoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT m.*, s.nome AS servico_nome, s.valor_unitario AS servico_preco, s.custo_interno AS servico_custo
             FROM prop_solucao_mao_obra m
             LEFT JOIN orc_servicos s ON s.id = m.servico_id
             WHERE m.tipo_solucao_id = ?'
        );
        $st->execute([$tipoId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[$row['complexidade']] = $row;
        }
        return $out;
    }

    /** @return list<array> Uma entrada por codigo (específica do tipo prevalece sobre global). */
    public function despesasPorTipo(?int $tipoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, codigo, nome, valor_padrao, obrigatorio, ordem, tipo_solucao_id
             FROM prop_solucao_despesas
             WHERE ativo = 1 AND (tipo_solucao_id IS NULL OR tipo_solucao_id = ?)
             ORDER BY (tipo_solucao_id IS NULL) ASC, ordem ASC'
        );
        $st->execute([$tipoId]);
        $byCodigo = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cod = (string)$row['codigo'];
            if (!isset($byCodigo[$cod]) || ($row['tipo_solucao_id'] !== null && $byCodigo[$cod]['tipo_solucao_id'] === null)) {
                $byCodigo[$cod] = $row;
            }
        }
        return array_values($byCodigo);
    }

    public function textosNarrativaPorTipo(int $tipoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT textos_narrativa_json FROM prop_tipos_solucao WHERE id = ? LIMIT 1'
        );
        $st->execute([$tipoId]);
        $raw = $st->fetchColumn();
        if (!$raw) {
            return [];
        }
        $decoded = json_decode((string)$raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function salvarTextosNarrativa(int $tipoId, array $textos): void
    {
        $this->pdo->prepare(
            'UPDATE prop_tipos_solucao SET textos_narrativa_json = ? WHERE id = ?'
        )->execute([
            json_encode($textos, JSON_UNESCAPED_UNICODE),
            $tipoId,
        ]);
    }

    /** Composição completa para admin / IA */
    public function composicaoAdmin(int $tipoId): array
    {
        return [
            'grupos'   => $this->gruposPorTipo($tipoId),
            'itens'    => $this->itensPorTipo($tipoId),
            'mao_obra' => array_values($this->maoObraPorTipo($tipoId)),
            'despesas' => $this->despesasPorTipo($tipoId),
        ];
    }

    /** @return list<array> conhecimento filtrado por tags */
    public function conhecimentoParaTags(array $tags): array
    {
        if ($tags === []) {
            $st = $this->pdo->query(
                'SELECT categoria, titulo, corpo, tags FROM prop_conhecimento_itens WHERE ativo = 1 ORDER BY ordem ASC LIMIT 40'
            );
            return $st->fetchAll(PDO::FETCH_ASSOC);
        }
        $rows = $this->pdo->query(
            'SELECT categoria, titulo, corpo, tags FROM prop_conhecimento_itens WHERE ativo = 1 ORDER BY ordem ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $rowTags = array_filter(array_map('trim', explode(',', (string)($row['tags'] ?? ''))));
            if ($rowTags === [] || array_intersect($tags, $rowTags)) {
                $out[] = $row;
            }
        }
        return array_slice($out, 0, 40);
    }
}
