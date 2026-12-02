<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Instagram/IgAutopilot.php';

/** Piloto automático: agenda, formato, escolha de assunto e assunto dos posts antigos. */
final class IgAutopilotTest extends TestCase
{
    private static function cfg(array $c = []): array
    {
        return IgAutopilot::normalizar($c + IgAutopilot::CONFIG_PADRAO);
    }

    public function testSlotsAreTuesdayAndThursdayAtNineWithinWindow(): void
    {
        $agora = new DateTimeImmutable('2026-12-01 10:00'); // terça, depois das 9h
        $slots = IgAutopilot::slots(self::cfg(), $agora, $agora->modify('+7 days'));

        $this->assertSame(['2026-12-03 09:00', '2026-12-08 09:00'], array_map(fn ($s) => $s->format('Y-m-d H:i'), $slots));
    }

    public function testOnlySlotsInsideTheNext24hArePrepared(): void
    {
        $agora = new DateTimeImmutable('2026-12-02 08:00'); // quarta: quinta 9h está a 25h
        $this->assertCount(0, IgAutopilot::slots(self::cfg(), $agora, $agora->modify('+24 hours')));

        $agora = new DateTimeImmutable('2026-12-02 09:30'); // quinta 9h está a 23h30 → prepara
        $this->assertCount(1, IgAutopilot::slots(self::cfg(), $agora, $agora->modify('+24 hours')));
    }

    public function testFormatFollowsTheDay(): void
    {
        $cfg = self::cfg();
        $this->assertSame('feed', IgAutopilot::formatoDoSlot($cfg, new DateTimeImmutable('2026-12-08 09:00'))); // terça
        $this->assertSame('reels', IgAutopilot::formatoDoSlot($cfg, new DateTimeImmutable('2026-12-03 09:00'))); // quinta
    }

    public function testConfigIsNormalized(): void
    {
        $c = self::cfg(['dias' => ['4', 2, 9, 2], 'hora' => 3, 'modo' => 'qualquer', 'email' => 'invalido', 'formatos' => ['4' => 'reels', '2' => 'xyz']]);

        $this->assertSame([2, 4], $c['dias']);
        $this->assertSame(6, $c['hora']);
        $this->assertSame('avisar', $c['modo']);
        $this->assertSame('', $c['email']);
        $this->assertSame(['2' => 'feed', '4' => 'reels'], $c['formatos']);
    }

    public function testEvenPostTestsLeastUsedTopicAndOddRepeatsTheWinner(): void
    {
        $usos = array_fill_keys(array_keys(IgAutopilot::TEMAS), 3);
        $usos['checklist_mensal'] = 0;
        $ranking = [['tema' => 'rateio_justo', 'score_medio' => 94.0], ['tema' => 'medicao_60s', 'score_medio' => 15.0]];

        $this->assertSame(['tema' => 'checklist_mensal', 'estrategia' => 'testar'], IgAutopilot::escolherTema(0, $usos, [], $ranking));
        $this->assertSame(['tema' => 'rateio_justo', 'estrategia' => 'repetir'], IgAutopilot::escolherTema(1, $usos, [], $ranking));
    }

    public function testWinnerUsedInLastThreeWeeksIsNotRepeatedYet(): void
    {
        $ranking = [['tema' => 'rateio_justo', 'score_medio' => 94.0], ['tema' => 'medicao_60s', 'score_medio' => 15.0]];

        $r = IgAutopilot::escolherTema(1, [], ['rateio_justo'], $ranking);

        $this->assertSame(['tema' => 'medicao_60s', 'estrategia' => 'repetir'], $r);
    }

    public function testWithoutMetricsItKeepsTesting(): void
    {
        $this->assertSame('testar', IgAutopilot::escolherTema(1, [], [], [])['estrategia']);
    }

    public function testLegacyPostsGetTopicFromText(): void
    {
        $this->assertSame('rateio_justo', IgAutopilot::temaDeTexto('Dividir a conta de água igualmente no condomínio pode ser injusto'));
        $this->assertSame('sustentabilidade', IgAutopilot::temaDeTexto('Sustentabilidade: água como recurso estratégico'));
        $this->assertNull(IgAutopilot::temaDeTexto('Feliz Natal'));
    }

    public function testRealPhotoBecomesThePostOnlyForEquipmentTopics(): void
    {
        $foto = ['id' => 3, 'tipo' => 'foto'];
        $tela = ['id' => 1, 'tipo' => 'tela'];

        $this->assertTrue(IgAutopilot::usarFotoDireto('reservatorio_bomba', $foto));
        $this->assertFalse(IgAutopilot::usarFotoDireto('rateio_justo', $foto), 'outros assuntos: foto só como referência');
        $this->assertFalse(IgAutopilot::usarFotoDireto('reservatorio_bomba', $tela));
        $this->assertFalse(IgAutopilot::usarFotoDireto('reservatorio_bomba', null));
    }
}
