<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Blog/BlogAutopilot.php';

/** Piloto do blog: melhoria no 1º horário, só assunto inédito nos demais e publicação só com aprovação. */
final class BlogAutopilotTest extends TestCase
{
    private string $raiz;

    protected function setUp(): void
    {
        $this->raiz = sys_get_temp_dir() . '/blogauto_' . bin2hex(random_bytes(4));
        foreach (['falta-dagua', 'bomba', 'antigo'] as $s) {
            mkdir("{$this->raiz}/blog/{$s}", 0777, true);
            file_put_contents("{$this->raiz}/blog/{$s}/index.php", "<?php\n\$meta = ['title' => 'Título', 'seo_title' => 'Título d\\'água', 'description' => 'Desc'];\nob_start();\n?>\n<h2>Seção</h2><p>Texto &amp; mais</p>\n<?php\n\$content = ob_get_clean();\n");
        }
        file_put_contents("{$this->raiz}/blog/antigo/index.php", aquaiot_blog_redirect_php('bomba'));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->raiz));
    }

    private static function linha(string $url, int $imp): array
    {
        return ['chave' => $url, 'cliques' => 1, 'impressoes' => $imp, 'posicao' => 7.0];
    }

    public function testDefaultModeNeedsApproval(): void
    {
        $this->assertSame('aprovar', BlogAutopilot::CONFIG_PADRAO['modo']);
    }

    public function testFirstSlotImprovesAndTheOthersCreate(): void
    {
        $s = BlogAutopilot::slots(BlogAutopilot::CONFIG_PADRAO, new DateTimeImmutable('2027-01-01 00:00'), new DateTimeImmutable('2027-01-31 23:00'));

        $this->assertSame(['melhoria', 'teste'], array_column($s, 'estrategia'));
        $this->assertSame('2027-01-05 09:00', $s[0]['quando']->format('Y-m-d H:i'));
    }

    public function testImprovementPicksTheMostSeenPageNotRecentlyReviewed(): void
    {
        $l = [
            self::linha('https://aquaiot.com.br/', 9000),
            self::linha('https://aquaiot.com.br/blog/antigo/', 8000),
            self::linha('https://aquaiot.com.br/blog/nao-existe/', 7000),
            self::linha('https://aquaiot.com.br/blog/bomba/', 300),
            self::linha('https://aquaiot.com.br/blog/falta-dagua/', 2000),
        ];

        $this->assertSame('/blog/falta-dagua/', BlogMelhoria::escolher($l, [], $this->raiz)['pagina']);
        $this->assertSame('/blog/bomba/', BlogMelhoria::escolher($l, ['/blog/falta-dagua/'], $this->raiz)['pagina']);
        $this->assertNull(BlogMelhoria::escolher($l, ['/blog/falta-dagua/', '/blog/bomba/'], $this->raiz));
        $this->assertNull(BlogMelhoria::escolher([self::linha('https://aquaiot.com.br/blog/bomba/', 5)], [], $this->raiz), 'poucas impressões');
    }

    public function testReadsTheCurrentTitleAndText(): void
    {
        $p = BlogMelhoria::lerPagina("{$this->raiz}/blog/bomba/index.php");

        $this->assertSame("Título d'água", $p['titulo']);
        $this->assertSame("## Seção\nTexto & mais", $p['texto']);
    }

    public function testNewTopicSkipsUsedAndRepeatedOnes(): void
    {
        $chaves = array_keys(BlogAutopilot::TEMAS_TESTE);
        $vistos = 0;
        $repetido = static function () use (&$vistos): ?array {
            return $vistos++ === 0 ? ['endereco' => '/blog/x/', 'titulo' => 'x', 'motivo' => ''] : null;
        };

        $this->assertSame($chaves[2], BlogAutopilot::temaNovo($repetido, [$chaves[0]])['tema']);
        $this->assertNull(BlogAutopilot::temaNovo(static fn () => null, $chaves), 'lista esgotada não repete assunto');
    }

    public function testImprovementTitleMustNotMatchAnotherPage(): void
    {
        $outras = ['/solucoes/monitoramento-de-reservatorio/' => "Monitoramento de caixa d'água para condomínios"];

        $this->assertTrue(BlogMelhoria::tituloRepetido("Monitoramento da Caixa d'Água no Condomínio | AquaIOT", $outras));
        $this->assertFalse(BlogMelhoria::tituloRepetido("Como monitorar a caixa d'água sem subir no telhado", $outras));
    }
}
