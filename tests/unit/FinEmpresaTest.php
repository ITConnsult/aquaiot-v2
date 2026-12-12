<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Financeiro/FinEmpresa.php';

final class FinEmpresaTest extends TestCase
{
    public function testDataNoMesLimitaAoUltimoDia(): void
    {
        $this->assertSame('2027-02-28', FinEmpresa::dataNoMes('2027-02', 31));
        $this->assertSame('2028-02-29', FinEmpresa::dataNoMes('2028-02', 30));
        $this->assertSame('2026-12-10', FinEmpresa::dataNoMes('2026-12', 10));
        $this->assertSame('2026-12-01', FinEmpresa::dataNoMes('2026-12', 0));
    }

    public function testRecorrenteValeDentroDaVigencia(): void
    {
        $r = ['ativo' => 1, 'inicio' => '2026-12', 'fim' => null];
        $this->assertFalse(FinEmpresa::recorrenteVale($r, '2026-11'));
        $this->assertTrue(FinEmpresa::recorrenteVale($r, '2026-12'));
        $this->assertTrue(FinEmpresa::recorrenteVale($r, '2030-01'));

        $r['fim'] = '2027-03';
        $this->assertTrue(FinEmpresa::recorrenteVale($r, '2027-03'));
        $this->assertFalse(FinEmpresa::recorrenteVale($r, '2027-04'));

        $r['ativo'] = 0;
        $this->assertFalse(FinEmpresa::recorrenteVale($r, '2027-01'));
    }

    public function testSentidoCaixaFixoPorCategoria(): void
    {
        $this->assertSame('entrada', FinEmpresa::sentidoCaixa('aporte_socio', 'saida'));
        $this->assertSame('saida', FinEmpresa::sentidoCaixa('distribuicao_lucro', 'entrada'));
        $this->assertSame('saida', FinEmpresa::sentidoCaixa('ajuste', 'saida'));
        $this->assertNull(FinEmpresa::sentidoCaixa('ajuste', ''));
    }

    public function testResultadoEstimaImpostoQuandoNaoLancado(): void
    {
        $r = FinEmpresa::resultado(['Mensalidades' => 1000.0, 'Síndico' => 1061.0], [1621.0, 323.5], 0.0, 6.0);
        $this->assertSame(2061.0, $r['receita_bruta']);
        $this->assertTrue($r['imposto_estimado']);
        $this->assertSame(123.66, $r['imposto']);
        $this->assertSame(1944.5, $r['custos']);
        $this->assertSame(-7.16, $r['resultado']);
    }

    public function testResultadoUsaImpostoLancado(): void
    {
        $r = FinEmpresa::resultado(['x' => 1000.0], [200.0], 55.4, 6.0);
        $this->assertFalse($r['imposto_estimado']);
        $this->assertSame(55.4, $r['imposto']);
        $this->assertSame(744.6, $r['resultado']);
        $this->assertSame(74.5, $r['margem']);
    }

    public function testResultadoSemReceitaNaoTemMargem(): void
    {
        $this->assertNull(FinEmpresa::resultado([], [10.0], 0.0, 6.0)['margem']);
    }

    public function testSaldoDeMovimentos(): void
    {
        $this->assertSame(150.5, FinEmpresa::saldoDe([
            ['tipo' => 'entrada', 'valor' => 200.0],
            ['tipo' => 'saida', 'valor' => 60.0],
            ['tipo' => 'entrada', 'valor' => 10.5],
        ]));
    }

    public function testValidacoesDeData(): void
    {
        $this->assertTrue(FinEmpresa::competenciaValida('2026-12'));
        $this->assertFalse(FinEmpresa::competenciaValida('2026-13'));
        $this->assertTrue(FinEmpresa::dataValida('2028-02-29'));
        $this->assertFalse(FinEmpresa::dataValida('2027-02-29'));
    }

    public function testCobrancaRespeitaContratoCancelado(): void
    {
        $ativo = ['mensalidade' => '190.00', 'contrato_ultima_competencia' => null];
        $cancelado = ['mensalidade' => '368.00', 'contrato_ultima_competencia' => '2026-09'];
        $this->assertTrue(FinEmpresa::cobraNaCompetencia($ativo, '2027-01'));
        $this->assertTrue(FinEmpresa::cobraNaCompetencia($cancelado, '2026-09'));
        $this->assertFalse(FinEmpresa::cobraNaCompetencia($cancelado, '2026-10'));
        $this->assertFalse(FinEmpresa::cobraNaCompetencia(['mensalidade' => 0], '2026-10'));
    }

    public function testCompetenciaEVencimentoDaMensalidade(): void
    {
        $this->assertSame('2026-12', FinEmpresa::competenciaAnterior('2027-01-01'));
        $this->assertSame('2027-02', FinEmpresa::competenciaAnterior('2027-03-31'));
        $this->assertSame('2027-01-10', FinEmpresa::vencimentoCobranca('2026-12'));
        $this->assertSame('2026-12-10', FinEmpresa::vencimentoCobranca('2026-11', 10));
    }

    public function testDiaUtilAnteriorAntecipaFimDeSemana(): void
    {
        $this->assertSame('2026-12-18', FinEmpresa::diaUtilAnterior('2026-12-20')); // domingo
        $this->assertSame('2027-02-26', FinEmpresa::diaUtilAnterior('2027-02-27')); // sábado
        $this->assertSame('2027-01-29', FinEmpresa::diaUtilAnterior('2027-01-29')); // sexta
        $this->assertSame('2026-02-27', FinEmpresa::diaUtilAnterior(FinEmpresa::dataNoMes('2026-02', 29)));
    }

    public function testCategoriasAntigasDeCustoContinuamValidas(): void
    {
        foreach (['manutencao', 'pecas', 'energia', 'transporte', 'mao_obra', 'outros'] as $c) {
            $this->assertArrayHasKey($c, FinEmpresa::CATEGORIAS_CUSTO);
        }
    }

    public function testDistribuirRateio(): void
    {
        $r = FinEmpresa::distribuirRateio(
            [['valor' => '100.00', 'mes' => '2026-12'], ['valor' => 100, 'mes' => '2026-05'], ['valor' => 10, 'mes' => '2026-01']],
            ['2026-12' => [5, 2], '2026-05' => [1, 2, 5], '2026-01' => []]
        );
        // dez: 50 + 50; mai: 33,34 (primeiro leva o centavo) + 33,33 + 33,33; jan: sem condomínio cobrado
        $this->assertSame([2 => 83.33, 5 => 83.33, 1 => 33.34], $r['por_condominio']);
        $this->assertSame(10.0, $r['sem_destino']);
        $this->assertSame(200.0, round(array_sum($r['por_condominio']), 2));
    }

    public function testRateioSoParaCustoDaEmpresa(): void
    {
        $this->assertSame('todos', FinEmpresa::rateio('todos', null));
        $this->assertSame('todos', FinEmpresa::rateio('todos', ''));
        $this->assertNull(FinEmpresa::rateio('todos', 5));
        $this->assertNull(FinEmpresa::rateio('', null));
    }

    public function testRateioSoEntreEscolhidos(): void
    {
        // Tron: jan-set R$ 150 entre Inês(1), Chalé(2), Vilas Boas(5); out em diante R$ 100 (Inês saiu).
        // Condomínio 9 (só hidrômetro) é cobrado mas não entra.
        $r = FinEmpresa::distribuirRateio(
            [['valor' => 150, 'mes' => '2026-09', 'rateio' => 'ids:1,2,5'], ['valor' => 100, 'mes' => '2026-10', 'rateio' => 'ids:1,2,5']],
            ['2026-09' => [1, 2, 5, 9], '2026-10' => [2, 5, 9]]
        );
        $this->assertSame([1 => 50.0, 2 => 100.0, 5 => 100.0], $r['por_condominio']);
        $this->assertSame(0.0, $r['sem_destino']);
        $this->assertSame('ids:2,5', FinEmpresa::rateio(['5', '2', '2', 'x'], null));
        $this->assertSame('ids:1,2', FinEmpresa::rateio('ids:2,1', 0));
        $this->assertNull(FinEmpresa::rateio('ids:', null));
        $this->assertNull(FinEmpresa::rateio(['3'], 7));
    }
}
