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

    public function testCategoriasAntigasDeCustoContinuamValidas(): void
    {
        foreach (['manutencao', 'pecas', 'energia', 'transporte', 'mao_obra', 'outros'] as $c) {
            $this->assertArrayHasKey($c, FinEmpresa::CATEGORIAS_CUSTO);
        }
    }
}
