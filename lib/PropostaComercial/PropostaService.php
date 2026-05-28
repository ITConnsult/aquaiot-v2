<?php
/**
 * AquaIOT — Proposta comercial: consultas, envio e fluxo público (cliente).
 */
declare(strict_types=1);

class PropostaService
{
    public function __construct(private PDO $pdo) {}

    /** Vendedor/consultor: prioriza o cadastrado no orçamento vinculado. */
    public static function vendedorIdEfetivo(array $prop): int
    {
        return (int)($prop['orc_vendedor_id'] ?? $prop['vendedor_id'] ?? 0);
    }

    public function porToken(string $token): ?array
    {
        if (strlen($token) !== 64 || !preg_match('/^[0-9a-f]+$/', $token)) {
            return null;
        }
        $st = $this->pdo->prepare(
            'SELECT p.*, t.codigo AS tipo_codigo, t.nome AS tipo_nome, t.descricao AS tipo_descricao,
                    o.id AS orc_id, o.numero, o.cliente_nome, o.cliente_contato, o.cliente_telefone,
                    o.cliente_endereco, o.status AS orc_status, o.validade AS orc_validade,
                    o.dias_execucao, o.dias_disponibilidade_equipamentos,
                    o.despesa_deslocamento, o.desconto_pct, o.desconto_valor,
                    o.mensalidade_proposta, o.vendedor_id AS orc_vendedor_id,
                    o.obs_cliente, o.condicao_pagamento, o.aprovado_em AS orc_aprovado_em,
                    o.nome_assinante AS orc_nome_assinante, o.token_aprovacao,
                    v.nome AS vendedor_nome
             FROM prop_propostas p
             INNER JOIN orc_orcamentos o ON o.id = p.orcamento_id
             INNER JOIN prop_tipos_solucao t ON t.id = p.tipo_solucao_id
             LEFT JOIN aq_clientes v ON v.id = COALESCE(o.vendedor_id, p.vendedor_id)
             WHERE p.token = ? LIMIT 1'
        );
        $st->execute([$token]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function porId(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT p.*, t.codigo AS tipo_codigo, t.nome AS tipo_nome,
                    o.numero, o.cliente_nome, o.status AS orc_status, o.vendedor_id AS orc_vendedor_id,
                    v.nome AS vendedor_nome
             FROM prop_propostas p
             INNER JOIN orc_orcamentos o ON o.id = p.orcamento_id
             INNER JOIN prop_tipos_solucao t ON t.id = p.tipo_solucao_id
             LEFT JOIN aq_clientes v ON v.id = COALESCE(o.vendedor_id, p.vendedor_id)
             WHERE p.id = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return list<array> */
    public function listar(?int $vendedorId, ?string $status, int $limit = 100): array
    {
        $where = ['1=1'];
        $params = [];
        if ($vendedorId) {
            $where[] = 'COALESCE(o.vendedor_id, p.vendedor_id) = ?';
            $params[] = $vendedorId;
        }
        if ($status !== null && $status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $sql = 'SELECT p.id, p.orcamento_id, p.token, p.status, p.validade, p.enviado_em,
                       p.visualizado_em, p.visualizacoes, p.aprovado_em, p.nome_assinante,
                       p.tera_assembleia, p.data_assembleia, p.pdf_baixado_em,
                       p.unidades, p.criado_em,
                       o.numero, o.cliente_nome, o.status AS orc_status,
                       t.codigo AS tipo_codigo, t.nome AS tipo_nome,
                       v.nome AS vendedor_nome
                FROM prop_propostas p
                INNER JOIN orc_orcamentos o ON o.id = p.orcamento_id
                INNER JOIN prop_tipos_solucao t ON t.id = p.tipo_solucao_id
                LEFT JOIN aq_clientes v ON v.id = COALESCE(o.vendedor_id, p.vendedor_id)
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.criado_em DESC LIMIT ' . max(1, min(200, $limit));
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $tot = $this->calcularTotaisOrcamento((int)$row['orcamento_id']);
            $row['total'] = $tot['total'] ?? 0;
        }
        unset($row);
        return $rows;
    }

    public function calcularEstadoPublico(array $prop): string
    {
        if ($prop['status'] === 'aprovado' || $prop['orc_status'] === 'aprovado') {
            return 'aprovado';
        }
        if (in_array($prop['status'], ['cancelado'], true) || in_array($prop['orc_status'], ['cancelado', 'reprovado'], true)) {
            return 'encerrado';
        }
        $validade = $this->validadeExibicao($prop);
        if ($validade && $validade < date('Y-m-d') && in_array($prop['status'], ['enviado', 'visualizado'], true)) {
            return 'expirado';
        }
        if ($prop['status'] === 'expirado') {
            return 'expirado';
        }
        if (!in_array($prop['status'], ['enviado', 'visualizado', 'rascunho', 'revisao'], true)) {
            return 'indisponivel';
        }
        if (in_array($prop['status'], ['rascunho', 'revisao'], true)) {
            return 'rascunho';
        }
        return 'disponivel';
    }

    public function registrarVisualizacao(int $propId, string $ip): void
    {
        $st = $this->pdo->prepare('SELECT visualizado_em, visualizacoes FROM prop_propostas WHERE id = ?');
        $st->execute([$propId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return;
        }
        if (!$row['visualizado_em']) {
            $this->pdo->prepare(
                "UPDATE prop_propostas SET visualizado_em = NOW(), visualizacoes = visualizacoes + 1,
                 ip_primeira_visualizacao = ?, status = IF(status = 'enviado', 'visualizado', status)
                 WHERE id = ?"
            )->execute([$ip, $propId]);
        } else {
            $this->pdo->prepare('UPDATE prop_propostas SET visualizacoes = visualizacoes + 1 WHERE id = ?')
                ->execute([$propId]);
        }
    }

    /** @return array{itens: list<array>, totais: array} */
    public function dadosInvestimento(int $orcId): array
    {
        $st = $this->pdo->prepare(
            'SELECT tipo, descricao, quantidade, valor_unitario, desconto_item_pct
             FROM orc_itens WHERE orcamento_id = ? ORDER BY id ASC'
        );
        $st->execute([$orcId]);
        $itens = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($itens as &$it) {
            $it['total_item'] = round(
                (float)$it['quantidade'] * (float)$it['valor_unitario'] * (1 - (float)$it['desconto_item_pct'] / 100),
                2
            );
        }
        unset($it);

        $orc = $this->pdo->prepare(
            'SELECT despesa_deslocamento, desconto_pct, desconto_valor FROM orc_orcamentos WHERE id = ?'
        );
        $orc->execute([$orcId]);
        $o = $orc->fetch(PDO::FETCH_ASSOC) ?: [];

        $subtotal = array_sum(array_column($itens, 'total_item'));
        $subtotal += (float)($o['despesa_deslocamento'] ?? 0);
        $desconto = max(
            (float)($o['desconto_valor'] ?? 0),
            round($subtotal * (float)($o['desconto_pct'] ?? 0) / 100, 2)
        );
        $total = round(max(0, $subtotal - $desconto), 2);

        return [
            'itens'  => $itens,
            'totais' => [
                'subtotal'             => round($subtotal, 2),
                'desconto'             => round($desconto, 2),
                'desconto_pct'         => (float)($o['desconto_pct'] ?? 0),
                'desconto_valor'       => (float)($o['desconto_valor'] ?? 0),
                'despesa_deslocamento' => (float)($o['despesa_deslocamento'] ?? 0),
                'total'                => $total,
            ],
        ];
    }

    public function calcularTotaisOrcamento(int $orcId): array
    {
        return $this->dadosInvestimento($orcId)['totais'];
    }

    /** Validade e condições vêm do orçamento (fonte editável no admin). */
    public function validadeExibicao(array $prop): ?string
    {
        $orc = trim((string)($prop['orc_validade'] ?? ''));
        if ($orc !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $orc)) {
            return $orc;
        }
        $p = trim((string)($prop['validade'] ?? ''));
        return $p !== '' ? $p : null;
    }

    public function mensalidadeExibicao(array $prop): float
    {
        return max(0, (float)($prop['mensalidade_proposta'] ?? 0));
    }

    /** @return array{validade: ?string, condicao_pagamento: string, dias_execucao: int, dias_disponibilidade_equipamentos: int, desconto_pct: float, desconto_valor: float, mensalidade_proposta: float, cliente_endereco: string} */
    public function dadosComerciais(array $prop): array
    {
        return [
            'validade'                         => $this->validadeExibicao($prop),
            'condicao_pagamento'               => trim((string)($prop['condicao_pagamento'] ?? '')),
            'dias_execucao'                    => (int)($prop['dias_execucao'] ?? 0),
            'dias_disponibilidade_equipamentos'=> (int)($prop['dias_disponibilidade_equipamentos'] ?? 0),
            'desconto_pct'                     => (float)($prop['desconto_pct'] ?? 0),
            'desconto_valor'                   => (float)($prop['desconto_valor'] ?? 0),
            'mensalidade_proposta'             => $this->mensalidadeExibicao($prop),
            'cliente_endereco'                 => trim((string)($prop['cliente_endereco'] ?? '')),
        ];
    }

    public function sincronizarValidadeProposta(int $orcamentoId, string $validade): void
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $validade)) {
            return;
        }
        $this->pdo->prepare(
            'UPDATE prop_propostas SET validade = ?, atualizado_em = NOW() WHERE orcamento_id = ?'
        )->execute([$validade, $orcamentoId]);
    }

    /** Atualiza placeholders de validade nas secções em cache. */
    public function atualizarValidadeNasSecoes(array $secoes, array $prop): array
    {
        $val = $this->validadeExibicao($prop);
        if (!$val) {
            return $secoes;
        }
        $fmt = $val;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
            $fmt = "{$m[3]}/{$m[2]}/{$m[1]}";
        }
        foreach ($secoes as &$sec) {
            if (!is_array($sec)) {
                continue;
            }
            if (isset($sec['html']) && is_string($sec['html'])) {
                $sec['html'] = preg_replace(
                    '/\d{2}\/\d{2}\/\d{4}/',
                    $fmt,
                    $sec['html'],
                    1
                );
            }
        }
        unset($sec);
        return $secoes;
    }

    /** Secções narrativas (snapshot em secoes_json ou geração a partir do tipo). */
    public function secoesParaExibicao(array $prop): array
    {
        if (!empty($prop['secoes_json'])) {
            $decoded = json_decode((string)$prop['secoes_json'], true);
            if (is_array($decoded)) {
                if (isset($decoded['secoes']) && is_array($decoded['secoes']) && $decoded['secoes'] !== []) {
                    return $decoded['secoes'];
                }
                if (array_is_list($decoded) && $decoded !== []) {
                    return $this->atualizarValidadeNasSecoes($decoded, $prop);
                }
            }
        }
        return $this->gerarSecoesNarrativa($prop);
    }

    /** @return list<array{id:string,titulo:string,html:string}> */
    public function gerarSecoesNarrativa(array $prop): array
    {
        require_once dirname(__DIR__) . '/PropostaComercial/PropostaNarrativaBuilder.php';
        $tipo = [
            'codigo'                => $prop['tipo_codigo'] ?? '',
            'nome'                  => $prop['tipo_nome'] ?? '',
            'textos_narrativa_json' => $prop['textos_narrativa_json'] ?? null,
        ];
        if (empty($tipo['textos_narrativa_json']) && !empty($prop['tipo_solucao_id'])) {
            $st = $this->pdo->prepare('SELECT textos_narrativa_json FROM prop_tipos_solucao WHERE id = ?');
            $st->execute([(int)$prop['tipo_solucao_id']]);
            $tipo['textos_narrativa_json'] = $st->fetchColumn() ?: null;
        }
        $builder = new PropostaNarrativaBuilder();
        return $builder->build($prop, $tipo);
    }

    public function persistirSecoesNarrativa(int $propId): void
    {
        $prop = $this->porId($propId);
        if (!$prop) {
            return;
        }
        $full = $this->porToken((string)($prop['token'] ?? ''));
        if (!$full && !empty($prop['orcamento_id'])) {
            $st = $this->pdo->prepare(
                'SELECT p.*, t.codigo AS tipo_codigo, t.nome AS tipo_nome,
                        o.cliente_nome, o.cliente_contato, o.mensalidade_proposta,
                        o.vendedor_id AS orc_vendedor_id, v.nome AS vendedor_nome
                 FROM prop_propostas p
                 INNER JOIN prop_tipos_solucao t ON t.id = p.tipo_solucao_id
                 INNER JOIN orc_orcamentos o ON o.id = p.orcamento_id
                 LEFT JOIN aq_clientes v ON v.id = COALESCE(o.vendedor_id, p.vendedor_id)
                 WHERE p.id = ?'
            );
            $st->execute([$propId]);
            $full = $st->fetch(PDO::FETCH_ASSOC) ?: $prop;
        }
        $secoes = $this->gerarSecoesNarrativa($full ?: $prop);
        $this->pdo->prepare('UPDATE prop_propostas SET secoes_json = ? WHERE id = ?')
            ->execute([json_encode(['secoes' => $secoes], JSON_UNESCAPED_UNICODE), $propId]);
    }

    public function linkPublico(string $token): string
    {
        return APP_URL . '/aquaiot-v2/proposta.php?t=' . $token;
    }
}
