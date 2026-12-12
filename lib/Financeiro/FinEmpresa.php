<?php

declare(strict_types=1);

/**
 * AquaIOT — Financeiro da empresa: custos sem condomínio, outras receitas, lançamentos recorrentes,
 * caixa (regime de caixa) e resumo do mês (regime de competência).
 *
 * As cobranças, custos e OS por condomínio continuam em fin_cobrancas / fin_custos / fin_servicos;
 * aqui fica o que é da empresa como um todo e as contas que juntam tudo.
 */
final class FinEmpresa
{
    /** Custos: as seis primeiras são as operacionais (por condomínio) que já existiam. */
    public const CATEGORIAS_CUSTO = [
        'manutencao'     => 'Manutenção',
        'pecas'          => 'Peças',
        'energia'        => 'Energia',
        'transporte'     => 'Transporte',
        'mao_obra'       => 'Mão de obra',
        'pro_labore'     => 'Pró-labore',
        'contabilidade'  => 'Contabilidade',
        'tecnologia'     => 'Tecnologia e hospedagem',
        'impostos'       => 'Impostos (DAS/INSS)',
        'bancario'       => 'Banco e tarifas',
        'telefonia'      => 'Telefone e internet',
        'marketing'      => 'Marketing',
        'equipamentos'   => 'Compra de equipamentos',
        'administrativo' => 'Administrativo',
        'outros'         => 'Outros',
    ];

    public const CATEGORIAS_RECEITA = [
        'sindico'       => 'Síndico profissional',
        'hospedagem'    => 'Hospedagem de site',
        'kit_basico'    => 'Mensalidade kit nível básico',
        'kit_medio'     => 'Mensalidade kit médio',
        'kit_completo'  => 'Mensalidade kit completo',
        'monitoramento' => 'Mensalidade de monitoramento (avulsa)',
        'venda_produto' => 'Venda de produto',
        'instalacao'    => 'Instalação',
        'servico'       => 'Serviço técnico',
        'outros'        => 'Outros',
    ];

    /** Movimentos de caixa que não são receita nem custo. */
    public const CATEGORIAS_CAIXA = [
        'saldo_inicial'      => 'Saldo inicial',
        'aporte_socio'       => 'Aporte de sócio',
        'emprestimo_socio'   => 'Empréstimo de sócio',
        'devolucao_socio'    => 'Devolução de empréstimo ao sócio',
        'distribuicao_lucro' => 'Distribuição de lucro',
        'ajuste'             => 'Ajuste',
        'outros'             => 'Outros',
    ];

    /** Sentido fixo de algumas categorias de caixa (as demais o usuário escolhe). */
    public const CAIXA_SENTIDO = [
        'saldo_inicial'      => 'entrada',
        'aporte_socio'       => 'entrada',
        'emprestimo_socio'   => 'entrada',
        'devolucao_socio'    => 'saida',
        'distribuicao_lucro' => 'saida',
    ];

    public const ALIQUOTA_PADRAO = 6.0;

    private static bool $schemaOk = false;

    public static function schema(PDO $pdo): void
    {
        if (self::$schemaOk) {
            return;
        }

        // Custos passam a aceitar despesa da empresa (sem condomínio) e as novas categorias.
        $cols = array_column($pdo->query('SHOW COLUMNS FROM fin_custos')->fetchAll(PDO::FETCH_ASSOC), null, 'Field');
        if (($cols['condominio_id']['Null'] ?? 'YES') === 'NO' || str_starts_with((string) ($cols['categoria']['Type'] ?? ''), 'enum')) {
            $pdo->exec("ALTER TABLE fin_custos
                MODIFY condominio_id INT UNSIGNED NULL,
                MODIFY categoria VARCHAR(30) NOT NULL DEFAULT 'outros'");
        }
        if (! isset($cols['recorrente_id'])) {
            $pdo->exec('ALTER TABLE fin_custos
                ADD COLUMN recorrente_id INT UNSIGNED NULL,
                ADD COLUMN competencia CHAR(7) NULL,
                ADD UNIQUE KEY uq_custo_rec_comp (recorrente_id, competencia)');
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS fin_receitas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            data DATE NOT NULL,
            categoria VARCHAR(30) NOT NULL DEFAULT 'outros',
            cliente VARCHAR(150) NULL,
            condominio_id INT UNSIGNED NULL,
            descricao VARCHAR(300) NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pendente',
            recebido_em DATE NULL,
            valor_recebido DECIMAL(10,2) NULL,
            forma_pagamento VARCHAR(50) NULL,
            nota_fiscal VARCHAR(100) NULL,
            recorrente_id INT UNSIGNED NULL,
            competencia CHAR(7) NULL,
            observacao TEXT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_receita_rec_comp (recorrente_id, competencia),
            KEY ix_data (data),
            KEY ix_recebido (recebido_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fin_recorrentes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tipo VARCHAR(10) NOT NULL,
            categoria VARCHAR(30) NOT NULL DEFAULT 'outros',
            descricao VARCHAR(300) NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            dia TINYINT UNSIGNED NOT NULL DEFAULT 10,
            cliente VARCHAR(150) NULL,
            fornecedor VARCHAR(200) NULL,
            condominio_id INT UNSIGNED NULL,
            inicio CHAR(7) NOT NULL,
            fim CHAR(7) NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            observacao TEXT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fin_caixa (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            data DATE NOT NULL,
            tipo VARCHAR(10) NOT NULL,
            categoria VARCHAR(30) NOT NULL DEFAULT 'outros',
            descricao VARCHAR(300) NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            observacao TEXT NULL,
            criado_por VARCHAR(80) NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY ix_data (data)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fin_config (
            chave VARCHAR(50) PRIMARY KEY,
            valor VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $temFds = $pdo->query("SHOW COLUMNS FROM fin_recorrentes LIKE 'antecipa_fds'")->fetch();
        if (! $temFds) {
            $pdo->exec('ALTER TABLE fin_recorrentes ADD COLUMN antecipa_fds TINYINT(1) NOT NULL DEFAULT 1');
        }
        // Rateio: custo da empresa dividido entre condomínios (NULL = custo geral; 'todos' = igual entre os cobrados no mês;
        // ou 'ids:1,2,5' = igual entre esses condomínios, se cobrados no mês)
        foreach (['fin_custos', 'fin_recorrentes'] as $t) {
            $col = $pdo->query("SHOW COLUMNS FROM {$t} LIKE 'rateio'")->fetch(PDO::FETCH_ASSOC);
            if (! $col) {
                $pdo->exec("ALTER TABLE {$t} ADD COLUMN rateio VARCHAR(255) NULL DEFAULT NULL");
            } elseif (stripos((string) $col['Type'], 'varchar(255)') === false) {
                $pdo->exec("ALTER TABLE {$t} MODIFY COLUMN rateio VARCHAR(255) NULL DEFAULT NULL");
            }
        }

        self::$schemaOk = true;
    }

    /** Cancelamento de contrato: data e último mês (competência) que ainda é cobrado. */
    public static function schemaContratos(PDO $pdo): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $tem = $pdo->query("SHOW COLUMNS FROM aq_condominios LIKE 'contrato_cancelado_em'")->fetch();
        if (! $tem) {
            $pdo->exec('ALTER TABLE aq_condominios
                ADD COLUMN contrato_cancelado_em DATE NULL,
                ADD COLUMN contrato_ultima_competencia CHAR(7) NULL,
                ADD COLUMN contrato_cancel_motivo VARCHAR(500) NULL');
        }
        $ok = true;
    }

    /** O condomínio é cobrado nessa competência? (tem mensalidade e o contrato não acabou antes) */
    public static function cobraNaCompetencia(array $cond, string $competencia): bool
    {
        if ((float) ($cond['mensalidade'] ?? 0) <= 0) {
            return false;
        }
        $ultima = $cond['contrato_ultima_competencia'] ?? null;

        return $ultima === null || $ultima === '' || strcmp($competencia, (string) $ultima) <= 0;
    }

    /** Competência anterior à data (ex.: 2027-01-01 → 2026-12). */
    public static function competenciaAnterior(string $data): string
    {
        return date('Y-m', strtotime(substr($data, 0, 7) . '-01 -1 month'));
    }

    /** Vencimento da mensalidade: dia $dia do mês seguinte à competência. */
    public static function vencimentoCobranca(string $competencia, int $dia = 10): string
    {
        return self::dataNoMes(date('Y-m', strtotime($competencia . '-01 +1 month')), $dia);
    }

    /**
     * Gera as mensalidades da competência (idempotente) para os condomínios cobrados nela.
     *
     * @return array{criadas:int,ignoradas:int,vencimento:string}
     */
    public static function gerarCobrancas(PDO $pdo, string $competencia, int $diaVenc = 10): array
    {
        self::schemaContratos($pdo);
        $venc = self::vencimentoCobranca($competencia, $diaVenc);
        $ins = $pdo->prepare("INSERT IGNORE INTO fin_cobrancas (condominio_id, competencia, valor, vencimento, status) VALUES (?,?,?,?,'pendente')");
        $criadas = 0;
        $ignoradas = 0;
        foreach ($pdo->query('SELECT id, mensalidade, contrato_ultima_competencia FROM aq_condominios WHERE mensalidade > 0')->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if (! self::cobraNaCompetencia($c, $competencia)) {
                continue;
            }
            $ins->execute([$c['id'], $competencia, $c['mensalidade'], $venc]);
            $ins->rowCount() > 0 ? $criadas++ : $ignoradas++;
        }

        return ['criadas' => $criadas, 'ignoradas' => $ignoradas, 'vencimento' => $venc];
    }

    /**
     * Cria os lançamentos dos recorrentes na competência (idempotente).
     *
     * @return array{criados:int,existentes:int}
     */
    public static function gerarRecorrentes(PDO $pdo, string $comp): array
    {
        self::schema($pdo);
        $insCusto = $pdo->prepare("INSERT IGNORE INTO fin_custos (condominio_id, data, categoria, descricao, valor, fornecedor,
            status_pagamento, recorrente_id, competencia, observacao, rateio) VALUES (?,?,?,?,?,?,'pendente',?,?,?,?)");
        $insReceita = $pdo->prepare("INSERT IGNORE INTO fin_receitas (data, categoria, cliente, condominio_id, descricao, valor,
            status, recorrente_id, competencia, observacao) VALUES (?,?,?,?,?,?,'pendente',?,?,?)");
        $criados = 0;
        $existentes = 0;
        foreach ($pdo->query('SELECT * FROM fin_recorrentes')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (! self::recorrenteVale($r, $comp)) {
                continue;
            }
            $data = self::dataNoMes($comp, (int) $r['dia']);
            if ((int) ($r['antecipa_fds'] ?? 1) === 1) {
                $data = self::diaUtilAnterior($data);
            }
            if ($r['tipo'] === 'custo') {
                $insCusto->execute([$r['condominio_id'], $data, $r['categoria'], $r['descricao'], $r['valor'], $r['fornecedor'],
                    $r['id'], $comp, $r['observacao'], self::rateio($r['rateio'] ?? null, $r['condominio_id'])]);
                $insCusto->rowCount() > 0 ? $criados++ : $existentes++;
            } else {
                $insReceita->execute([$data, $r['categoria'], $r['cliente'], $r['condominio_id'], $r['descricao'], $r['valor'],
                    $r['id'], $comp, $r['observacao']]);
                $insReceita->rowCount() > 0 ? $criados++ : $existentes++;
            }
        }

        return ['criados' => $criados, 'existentes' => $existentes];
    }

    /**
     * Normaliza o rateio: só custo da empresa (sem condomínio) pode ser rateado.
     * Aceita 'todos', 'ids:1,2' ou uma lista de ids; devolve 'todos', 'ids:…' (ordenado) ou null.
     */
    public static function rateio(mixed $valor, mixed $condominioId): ?string
    {
        if ((int) $condominioId !== 0) {
            return null;
        }
        if ($valor === 'todos') {
            return 'todos';
        }
        $ids = self::rateioIds(is_array($valor) ? 'ids:' . implode(',', $valor) : (string) $valor);
        if ($ids === null) {
            return null;
        }

        return $ids === [] ? null : 'ids:' . implode(',', $ids);
    }

    /** Ids de um rateio 'ids:…' (ordenados, sem repetição); null se não for desse tipo. */
    public static function rateioIds(?string $rateio): ?array
    {
        if ($rateio === null || ! str_starts_with($rateio, 'ids:')) {
            return null;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', substr($rateio, 4))), static fn (int $i): bool => $i > 0)));
        sort($ids);

        return array_slice($ids, 0, 40);
    }

    /**
     * Divide cada custo rateado igualmente entre os condomínios cobrados no mês do custo
     * (todos, ou só os escolhidos no rateio 'ids:…').
     *
     * @param list<array{valor:float|string,mes:string,rateio?:?string}> $custos
     * @param array<string,list<int>> $condsPorMes mês => ids de condomínio cobrados
     * @return array{por_condominio:array<int,float>,sem_destino:float}
     */
    public static function distribuirRateio(array $custos, array $condsPorMes): array
    {
        $por = [];
        $sem = 0.0;
        foreach ($custos as $c) {
            $ids = array_values(array_unique(array_map('intval', $condsPorMes[$c['mes']] ?? [])));
            $escolhidos = self::rateioIds($c['rateio'] ?? null);
            if ($escolhidos !== null) {
                $ids = array_values(array_intersect($ids, $escolhidos));
            }
            $v = (float) $c['valor'];
            if ($ids === []) {
                $sem += $v;
                continue;
            }
            sort($ids);
            $parte = floor($v / count($ids) * 100) / 100;
            $resto = round($v - $parte * count($ids), 2); // centavos que sobram vão para o primeiro
            foreach ($ids as $i => $id) {
                $por[$id] = round(($por[$id] ?? 0) + $parte + ($i === 0 ? $resto : 0), 2);
            }
        }

        return ['por_condominio' => $por, 'sem_destino' => round($sem, 2)];
    }

    public static function competenciaValida(string $c): bool
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $c);
    }

    public static function dataValida(string $d): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Data do lançamento recorrente no mês: o dia escolhido, limitado ao último dia do mês. */
    /** Sábado ou domingo → sexta-feira anterior (feriados não são considerados). */
    public static function diaUtilAnterior(string $data): string
    {
        $ts = strtotime($data . ' 12:00');
        $dow = (int) date('N', $ts); // 6 = sábado, 7 = domingo
        if ($dow >= 6) {
            $ts = strtotime('-' . ($dow - 5) . ' days', $ts);
        }

        return date('Y-m-d', $ts);
    }

    public static function dataNoMes(string $competencia, int $dia): string
    {
        [$ano, $mes] = array_map('intval', explode('-', $competencia));
        $ultimo = (int) date('t', mktime(0, 0, 0, $mes, 1, $ano));
        $dia = max(1, min($dia, $ultimo));

        return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
    }

    /** O recorrente vale para a competência? (início ≤ mês ≤ fim, e ativo) */
    public static function recorrenteVale(array $r, string $competencia): bool
    {
        if (empty($r['ativo'])) {
            return false;
        }
        if (strcmp((string) $r['inicio'], $competencia) > 0) {
            return false;
        }
        $fim = $r['fim'] ?? null;

        return $fim === null || $fim === '' || strcmp((string) $fim, $competencia) >= 0;
    }

    /** Sentido do movimento de caixa: fixo pela categoria quando ela tem um, senão o informado. */
    public static function sentidoCaixa(string $categoria, string $tipoInformado): ?string
    {
        if (isset(self::CAIXA_SENTIDO[$categoria])) {
            return self::CAIXA_SENTIDO[$categoria];
        }

        return in_array($tipoInformado, ['entrada', 'saida'], true) ? $tipoInformado : null;
    }

    /**
     * Resultado do mês (competência).
     *
     * @param  array<string,float>  $receitas  rótulo => valor
     * @param  array<string,float>  $custos  categoria => valor (sem impostos)
     * @param  float  $impostosLancados  custos da categoria "impostos" no mês
     * @param  float  $aliquota  % do Simples usada quando nenhum imposto foi lançado
     * @return array{receita_bruta:float,imposto:float,imposto_estimado:bool,custos:float,resultado:float,margem:?float}
     */
    public static function resultado(array $receitas, array $custos, float $impostosLancados, float $aliquota): array
    {
        $receita = round(array_sum($receitas), 2);
        $estimado = $impostosLancados <= 0;
        $imposto = $estimado ? round($receita * $aliquota / 100, 2) : round($impostosLancados, 2);
        $totalCustos = round(array_sum($custos), 2);
        $resultado = round($receita - $imposto - $totalCustos, 2);

        return [
            'receita_bruta'    => $receita,
            'imposto'          => $imposto,
            'imposto_estimado' => $estimado,
            'custos'           => $totalCustos,
            'resultado'        => $resultado,
            'margem'           => $receita > 0 ? round($resultado / $receita * 100, 1) : null,
        ];
    }

    public static function aliquota(PDO $pdo): float
    {
        $v = $pdo->query("SELECT valor FROM fin_config WHERE chave = 'aliquota_simples'")->fetchColumn();

        return $v === false ? self::ALIQUOTA_PADRAO : (float) $v;
    }

    /**
     * Movimentos de caixa (entradas e saídas efetivas) entre duas datas, inclusive.
     * Junta: mensalidades pagas, OS pagas, outras receitas recebidas, custos pagos e lançamentos manuais.
     *
     * @return list<array{data:string,tipo:string,origem:string,descricao:string,valor:float,id:int}>
     */
    public static function movimentos(PDO $pdo, string $de, string $ate): array
    {
        // Consultas separadas (e não UNION): as tabelas antigas e novas têm collations diferentes.
        $fontes = [
            ['entrada', 'mensalidade', "SELECT fc.id, fc.pago_em AS data, COALESCE(fc.valor_pago, fc.valor) AS valor,
                CONCAT('Mensalidade ', COALESCE(c.nome, ''), ' (', fc.competencia, ')') AS descricao
                FROM fin_cobrancas fc LEFT JOIN aq_condominios c ON c.id = fc.condominio_id
                WHERE fc.status = 'pago' AND fc.pago_em BETWEEN ? AND ?"],
            ['entrada', 'os', "SELECT fs.id, fs.pago_em AS data, COALESCE(fs.valor_pago, fs.valor) AS valor,
                CONCAT('OS ', COALESCE(c.nome, ''), ': ', LEFT(fs.descricao, 80)) AS descricao
                FROM fin_servicos fs LEFT JOIN aq_condominios c ON c.id = fs.condominio_id
                WHERE fs.status_pagamento = 'pago' AND fs.pago_em BETWEEN ? AND ?"],
            ['entrada', 'receita', "SELECT r.id, r.recebido_em AS data, COALESCE(r.valor_recebido, r.valor) AS valor,
                CONCAT(r.descricao, IF(r.cliente IS NULL OR r.cliente = '', '', CONCAT(' — ', r.cliente))) AS descricao
                FROM fin_receitas r WHERE r.status = 'recebido' AND r.recebido_em BETWEEN ? AND ?"],
            ['saida', 'custo', "SELECT cu.id, cu.pago_em AS data, COALESCE(cu.valor_pago, cu.valor) AS valor,
                cu.descricao, c.nome AS condominio
                FROM fin_custos cu LEFT JOIN aq_condominios c ON c.id = cu.condominio_id
                WHERE cu.status_pagamento = 'pago' AND cu.pago_em BETWEEN ? AND ?"],
            [null, 'caixa', 'SELECT x.id, x.data, x.valor, x.descricao, x.tipo FROM fin_caixa x WHERE x.data BETWEEN ? AND ?'],
        ];
        $out = [];
        foreach ($fontes as [$tipo, $origem, $sql]) {
            $st = $pdo->prepare($sql);
            $st->execute([$de, $ate]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $desc = (string) $r['descricao'];
                if ($origem === 'custo' && ! empty($r['condominio'])) {
                    $desc .= ' — ' . $r['condominio'];
                }
                $out[] = [
                    'data'      => (string) $r['data'],
                    'tipo'      => $tipo ?? (string) $r['tipo'],
                    'origem'    => $origem,
                    'descricao' => $desc,
                    'valor'     => round((float) $r['valor'], 2),
                    'id'        => (int) $r['id'],
                ];
            }
        }
        usort($out, static fn (array $a, array $b): int => [$a['data'], $a['tipo'], $a['id']] <=> [$b['data'], $b['tipo'], $b['id']]);

        return $out;
    }

    /**
     * Data a partir da qual o caixa é contado: o último "saldo inicial" lançado até $ate.
     * Antes dele (ex.: recebimentos de antes da conta da empresa) não entra no saldo.
     */
    public static function inicioCaixa(PDO $pdo, string $ate): string
    {
        $st = $pdo->prepare("SELECT MAX(data) FROM fin_caixa WHERE categoria = 'saldo_inicial' AND data <= ?");
        $st->execute([$ate]);

        return (string) ($st->fetchColumn() ?: '1900-01-01');
    }

    /**
     * Saldo antes do mês e movimentos do mês, contando a partir do saldo inicial.
     *
     * @return array{anterior:float,movimentos:list<array>,inicio:string}
     */
    public static function caixaDoMes(PDO $pdo, string $competencia): array
    {
        $de = $competencia . '-01';
        $ate = date('Y-m-t', strtotime($de));
        $inicio = self::inicioCaixa($pdo, $ate);
        $vespera = date('Y-m-d', strtotime($de . ' -1 day'));
        $anterior = strcmp($inicio, $vespera) <= 0 ? self::saldoDe(self::movimentos($pdo, $inicio, $vespera)) : 0.0;
        $movs = self::movimentos($pdo, max($de, $inicio), $ate);

        return ['anterior' => $anterior, 'movimentos' => $movs, 'inicio' => $inicio];
    }

    /** @param list<array{tipo:string,valor:float}> $movimentos */
    public static function saldoDe(array $movimentos): float
    {
        $s = 0.0;
        foreach ($movimentos as $m) {
            $s += $m['tipo'] === 'entrada' ? $m['valor'] : -$m['valor'];
        }

        return round($s, 2);
    }
}
