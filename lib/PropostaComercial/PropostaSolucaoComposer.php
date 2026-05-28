<?php
declare(strict_types=1);

require_once __DIR__ . '/PropostaSolucaoRepository.php';

/**
 * Monta linhas de orçamento (orc_itens) a partir da composição prop_* + contexto do wizard.
 */
final class PropostaSolucaoComposer
{
    /** Relógios (medidores) atendidos por um transmissor na mesma planta. */
    private const TRANSMISSOR_CAPACIDADE_RELOGIOS = 4;

    public function __construct(private PropostaSolucaoRepository $repo)
    {
    }

    /**
     * @param array{
     *   unidades?: int,
     *   torres?: int,
     *   reservatorios?: int,
     *   possui_hidrometro_compativel?: bool|null,
     *   complexidade_mao_obra?: string,
     *   escolhas?: array<string, string>,
     *   incluir_despesas?: list<string>,
     *   incluir_opcionais?: list<string>,
     *   gateways?: int,
     *   andares?: int,
     *   medidores_por_andar?: int
     * } $ctx
     * @return array{
     *   linhas: list<array>,
     *   contexto_ia: array,
     *   avisos: list<string>,
     *   subtotal_estimado: float
     * }
     */
    public function compor(string $tipoCodigo, array $ctx): array
    {
        $tipo = $this->repo->tipoPorCodigo($tipoCodigo);
        if (!$tipo) {
            throw new InvalidArgumentException('Tipo de solução inválido: ' . $tipoCodigo);
        }

        $tipoId = (int)$tipo['id'];
        $unidades = max(0, (int)($ctx['unidades'] ?? 0));
        $torres = max(1, (int)($ctx['torres'] ?? 1));
        $reservatorios = max(0, (int)($ctx['reservatorios'] ?? 0));
        $possuiMedidor = $ctx['possui_hidrometro_compativel'] ?? null;
        $complexidade = $this->normalizarComplexidade($ctx['complexidade_mao_obra'] ?? 'media');
        $escolhas = is_array($ctx['escolhas'] ?? null) ? $ctx['escolhas'] : [];
        $incluirDespesas = array_flip($ctx['incluir_despesas'] ?? []);
        $incluirOpcionais = array_flip($ctx['incluir_opcionais'] ?? []);

        $grupos = [];
        foreach ($this->repo->gruposPorTipo($tipoId) as $g) {
            $grupos[$g['codigo']] = $g;
        }

        $itensPorGrupo = [];
        $itensSemGrupo = [];
        foreach ($this->repo->itensPorTipo($tipoId) as $it) {
            $gc = $it['grupo_codigo'] ?? null;
            if ($gc) {
                $itensPorGrupo[$gc][] = $it;
            } else {
                $itensSemGrupo[] = $it;
            }
        }

        $maoObra = $this->repo->maoObraPorTipo($tipoId);
        $linhas = [];
        $avisos = [];
        $selecionadosGrupo = [];

        foreach ($grupos as $codGrupo => $grupo) {
            $lista = $itensPorGrupo[$codGrupo] ?? [];
            if ($lista === []) {
                continue;
            }
            $modo = $grupo['modo'];
            if ($modo === 'escolha_unica') {
                $pick = $escolhas[$codGrupo] ?? null;
                if ($pick) {
                    $selecionadosGrupo[$codGrupo] = $pick;
                } else {
                    $candidatos = array_values(array_filter($lista, fn($it) => $this->itemCondicaoOk($it, $possuiMedidor, $complexidade)));
                    if ($candidatos === []) {
                        $avisos[] = 'Grupo "' . $grupo['titulo'] . '" sem item aplicável; revise o questionário.';
                        continue;
                    }
                    $padrao = null;
                    foreach ($candidatos as $c) {
                        if ((int)($c['eh_padrao_escolha'] ?? 0) === 1) {
                            $padrao = $c['codigo'];
                            break;
                        }
                    }
                    $selecionadosGrupo[$codGrupo] = $padrao ?? $candidatos[0]['codigo'];
                }
                foreach ($lista as $it) {
                    if ($it['codigo'] !== $selecionadosGrupo[$codGrupo]) {
                        continue;
                    }
                    if (!$this->itemCondicaoOk($it, $possuiMedidor, $complexidade)) {
                        continue;
                    }
                    $linha = $this->itemParaLinha($it, $ctx, $maoObra, $complexidade, $avisos);
                    if ($linha) {
                        $linhas[] = $linha;
                    }
                }
            } elseif ($modo === 'opcionais') {
                foreach ($lista as $it) {
                    if (!isset($incluirOpcionais[$it['codigo']])) {
                        continue;
                    }
                    if (!$this->itemCondicaoOk($it, $possuiMedidor, $complexidade)) {
                        continue;
                    }
                    $linha = $this->itemParaLinha($it, $ctx, $maoObra, $complexidade, $avisos);
                    if ($linha) {
                        $linhas[] = $linha;
                    }
                }
            } else {
                foreach ($lista as $it) {
                    if ($it['obrigatoriedade'] === 'opcional' && !isset($incluirOpcionais[$it['codigo']])) {
                        continue;
                    }
                    if (!$this->itemCondicaoOk($it, $possuiMedidor, $complexidade)) {
                        continue;
                    }
                    $linha = $this->itemParaLinha($it, $ctx, $maoObra, $complexidade, $avisos);
                    if ($linha) {
                        $linhas[] = $linha;
                    }
                }
            }
        }

        foreach ($itensSemGrupo as $it) {
            if ($it['obrigatoriedade'] === 'opcional' && !isset($incluirOpcionais[$it['codigo']])) {
                continue;
            }
            if (!$this->itemCondicaoOk($it, $possuiMedidor, $complexidade)) {
                continue;
            }
            $linha = $this->itemParaLinha($it, $ctx, $maoObra, $complexidade, $avisos);
            if ($linha) {
                $linhas[] = $linha;
            }
        }

        foreach ($this->repo->despesasPorTipo($tipoId) as $desp) {
            $cod = $desp['codigo'];
            $obrig = (int)($desp['obrigatorio'] ?? 0) === 1;
            if (!$obrig && !isset($incluirDespesas[$cod])) {
                continue;
            }
            $valor = (float)$desp['valor_padrao'];
            $linhas[] = [
                'tipo'             => 'despesa',
                'produto_id'       => null,
                'servico_id'       => null,
                'descricao'        => $desp['nome'],
                'quantidade'       => 1,
                'valor_unitario'   => $valor,
                'custo_unitario'   => 0,
                'desconto_item_pct'=> 0,
                'codigo_template'  => 'despesa:' . $cod,
                'a_partir_de'      => false,
                'notas_ia'         => null,
            ];
        }

        if ($unidades <= 0 && $tipoCodigo === 'individualizacao') {
            $avisos[] = 'Informe o número de unidades para calcular a individualização.';
        }
        if ($tipoCodigo === 'individualizacao' && (int)($ctx['andares'] ?? 0) <= 0) {
            $avisos[] = 'Informe a quantidade de andares (por torre) para calcular os transmissores.';
        }

        $subtotal = 0.0;
        foreach ($linhas as $l) {
            $subtotal += (float)$l['valor_unitario'] * (float)$l['quantidade'];
        }

        $contextoIa = [
            'tipo'                      => $tipo,
            'unidades'                  => $unidades,
            'torres'                    => $torres,
            'reservatorios'             => $reservatorios,
            'possui_hidrometro_compativel'=> $possuiMedidor,
            'complexidade_mao_obra'     => $complexidade,
            'escolhas_grupo'            => $selecionadosGrupo,
            'gateways'                  => max(1, (int)($ctx['gateways'] ?? 1)),
            'andares'                   => (int)($ctx['andares'] ?? 0),
            'medidores_por_andar'       => (int)($ctx['medidores_por_andar'] ?? 0),
            'transmissores_calculados'  => $this->calcularQtdTransmissores($ctx),
            'linhas_resumo'             => array_map(static fn($l) => [
                'descricao' => $l['descricao'],
                'qtd'       => $l['quantidade'],
                'valor'     => $l['valor_unitario'],
                'a_partir'  => $l['a_partir_de'],
            ], $linhas),
            'conhecimento'              => $this->repo->conhecimentoParaTags([$tipoCodigo, 'geral']),
        ];

        return [
            'linhas'            => $linhas,
            'contexto_ia'       => $contextoIa,
            'avisos'            => $avisos,
            'subtotal_estimado' => round($subtotal, 2),
        ];
    }

    private function normalizarComplexidade(string $c): string
    {
        return in_array($c, ['simples', 'media', 'alta'], true) ? $c : 'media';
    }

    private function itemCondicaoOk(array $it, ?bool $possuiMedidor, string $complexidade): bool
    {
        $cond = $it['condicao'] ?? 'sempre';
        return match ($cond) {
            'se_nao_possui_medidor_compativel' => $possuiMedidor === false,
            'se_possui_medidor_compativel'     => $possuiMedidor === true,
            'por_complexidade_mao_obra'        => true,
            default                            => true,
        };
    }

    /**
     * Transmissores por torre/andar: cada um cobre até 4 relógios no mesmo pavimento (~30 m).
     *
     * @return array{qtd: float, detalhe: string}
     */
    private function calcularQtdTransmissores(array $ctx): array
    {
        $torres   = max(1, (int)($ctx['torres'] ?? 1));
        $andares  = max(0, (int)($ctx['andares'] ?? 0));
        $unidades = max(0, (int)($ctx['unidades'] ?? 0));
        $mpa      = max(0, (int)($ctx['medidores_por_andar'] ?? 0));

        if ($andares <= 0) {
            return ['qtd' => 0.0, 'detalhe' => 'andares não informados'];
        }

        if ($mpa <= 0 && $unidades > 0) {
            $mpa = (int)ceil($unidades / ($andares * $torres));
        }
        if ($mpa <= 0) {
            $mpa = 1;
        }

        $porAndar = (int)ceil($mpa / self::TRANSMISSOR_CAPACIDADE_RELOGIOS);
        $qtd      = (float)($torres * $andares * $porAndar);
        $detalhe  = sprintf(
            '%d torre(s) × %d andar(es) × %d transmissor(es)/andar (%d relógio(s)/andar, até %d por transmissor)',
            $torres,
            $andares,
            $porAndar,
            $mpa,
            self::TRANSMISSOR_CAPACIDADE_RELOGIOS
        );

        return ['qtd' => max(1.0, $qtd), 'detalhe' => $detalhe];
    }

    private function itemParaLinha(
        array $it,
        array $ctx,
        array $maoObra,
        string $complexidade,
        array &$avisos
    ): ?array {
        $unidades      = max(0, (int)($ctx['unidades'] ?? 0));
        $torres        = max(1, (int)($ctx['torres'] ?? 1));
        $reservatorios = max(0, (int)($ctx['reservatorios'] ?? 0));
        $codigo        = (string)($it['codigo'] ?? '');
        $cond = $it['condicao'] ?? 'sempre';
        if ($cond === 'por_complexidade_mao_obra') {
            $mo = $maoObra[$complexidade] ?? null;
            if (!$mo) {
                return null;
            }
            $valorUnit = $mo['valor_override'] !== null && $mo['valor_override'] !== ''
                ? (float)$mo['valor_override']
                : (float)($mo['servico_preco'] ?? 0);
            $custoUnit = (float)($mo['servico_custo'] ?? 0);
            $qty = $unidades > 0 ? (float)$unidades : 1.0;
            if ($unidades <= 0) {
                $avisos[] = 'Informe as unidades para calcular a mão de obra pela complexidade.';
            }
            $desc = $mo['descricao'] ?: $it['nome_exibicao'];
            $labels = ['simples' => 'simples', 'media' => 'média', 'alta' => 'alta'];
            $cxLabel = $labels[$complexidade] ?? $complexidade;
            if ($qty > 1) {
                $desc .= sprintf(' — complexidade %s × %d un.', $cxLabel, (int)$qty);
            } else {
                $desc .= sprintf(' — complexidade %s', $cxLabel);
            }
            return [
                'tipo'              => 'servico',
                'produto_id'        => null,
                'servico_id'        => $mo['servico_id'] ? (int)$mo['servico_id'] : null,
                'descricao'         => $desc,
                'quantidade'        => $qty,
                'valor_unitario'    => $valorUnit,
                'custo_unitario'    => $custoUnit,
                'desconto_item_pct' => 0,
                'codigo_template'   => $it['codigo'],
                'a_partir_de'       => false,
                'notas_ia'          => $it['notas_ia'],
            ];
        }

        $qtdTipo = $it['quantidade_tipo'] ?? 'fixo';
        $qty     = (float)($it['quantidade_padrao'] ?? 1);
        $detalheQtd = '';

        if ($codigo === 'gateway_individualizacao') {
            $qty = (float)max(1, (int)($ctx['gateways'] ?? 1));
            $detalheQtd = $qty > 1 ? sprintf(' (%d gateways)', (int)$qty) : '';
        } elseif ($codigo === 'transmissor_repetidor') {
            $calc = $this->calcularQtdTransmissores($ctx);
            $qty  = $calc['qtd'];
            if ($qty <= 0) {
                $avisos[] = 'Não foi possível calcular transmissores: informe andares e unidades (ou relógios por andar).';
                return null;
            }
            $detalheQtd = ' — ' . $calc['detalhe'];
        } elseif ($qtdTipo === 'por_unidade') {
            $qty = max(1, $unidades);
        } elseif ($qtdTipo === 'por_torre') {
            $qty = max(1, $torres);
        } elseif ($qtdTipo === 'por_reservatorio') {
            $qty = max(1, $reservatorios > 0 ? $reservatorios : 1);
        }

        $tipoLinha = $it['tipo_linha'] ?? 'produto';
        $nomeBase  = (string)$it['nome_exibicao'];
        $valor = null;
        $custo = 0.0;
        $prodId = null;
        $servId = null;

        if ($it['preco_venda_override'] !== null && $it['preco_venda_override'] !== '') {
            $valor = (float)$it['preco_venda_override'];
        } elseif ($tipoLinha === 'produto' && !empty($it['produto_id'])) {
            $valor = (float)($it['produto_preco'] ?? 0);
            $custo = (float)($it['produto_custo'] ?? 0);
            $prodId = (int)$it['produto_id'];
        } elseif ($tipoLinha === 'servico' && !empty($it['servico_id'])) {
            $valor = (float)($it['servico_preco'] ?? 0);
            $custo = (float)($it['servico_custo'] ?? 0);
            $servId = (int)$it['servico_id'];
        }

        if ($valor === null) {
            return [
                'tipo'              => $tipoLinha === 'servico' ? 'servico' : 'personalizado',
                'produto_id'        => $prodId,
                'servico_id'        => $servId,
                'descricao'         => $nomeBase . $detalheQtd . ' (ligar ao catálogo orc_*)',
                'quantidade'        => $qty,
                'valor_unitario'    => 0,
                'custo_unitario'    => 0,
                'desconto_item_pct' => 0,
                'codigo_template'   => $it['codigo'],
                'a_partir_de'       => (int)($it['exibir_a_partir_de'] ?? 0) === 1,
                'notas_ia'          => $it['notas_ia'],
            ];
        }

        return [
            'tipo'              => $tipoLinha === 'despesa' ? 'despesa' : ($tipoLinha === 'servico' ? 'servico' : 'produto'),
            'produto_id'        => $prodId,
            'servico_id'        => $servId,
            'descricao'         => $nomeBase . $detalheQtd,
            'quantidade'        => $qty,
            'valor_unitario'    => $valor,
            'custo_unitario'    => $custo,
            'desconto_item_pct' => 0,
            'codigo_template'   => $it['codigo'],
            'a_partir_de'       => (int)($it['exibir_a_partir_de'] ?? 0) === 1,
            'notas_ia'          => $it['notas_ia'],
        ];
    }
}
