<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Instagram/IgAcervo.php';

/** Post "tela real": print dentro de celular (retrato) ou notebook (paisagem), no formato do feed. */
final class IgAcervoTest extends TestCase
{
    private static function print(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 0)); // vermelho puro: fácil de achar no resultado
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }

    /** @return array{0:int,1:int} pixels vermelhos (a tela) e altura ocupada */
    private static function areaDaTela(string $jpeg): array
    {
        $im = imagecreatefromstring($jpeg);
        $n = 0;
        $minY = PHP_INT_MAX;
        $maxY = 0;
        for ($y = 0; $y < imagesy($im); $y += 4) {
            for ($x = 0; $x < imagesx($im); $x += 4) {
                $c = imagecolorat($im, $x, $y);
                if ((($c >> 16) & 255) > 200 && (($c >> 8) & 255) < 60 && ($c & 255) < 60) {
                    $n++;
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        }

        return [$n, $maxY - $minY];
    }

    public function testPortraitScreenGoesInsideATallPhone(): void
    {
        $jpeg = IgAcervo::mockupDeBytes(self::print(780, 1688), 'Seu extrato no celular');
        $info = getimagesizefromstring($jpeg);
        [$pixels, $altura] = self::areaDaTela($jpeg);

        $this->assertSame([1080, 1350], [$info[0], $info[1]]);
        $this->assertGreaterThan(0, $pixels, 'a tela aparece');
        $this->assertGreaterThan(800, $altura, 'celular ocupa a maior parte da altura');
    }

    public function testLandscapeScreenGoesInsideALaptop(): void
    {
        $jpeg = IgAcervo::mockupDeBytes(self::print(1600, 850), 'Painel de monitoramento');
        [$pixels, $altura] = self::areaDaTela($jpeg);

        $this->assertGreaterThan(0, $pixels);
        $this->assertLessThan(600, $altura, 'notebook: tela larga e baixa');
    }

    public function testReelsFrameKeepsScreenAboveTheCaptionBand(): void
    {
        $im = IgAcervo::quadroReelsDeBytes(self::print(780, 1688), 'Seu extrato no celular', false, 720, 1280);
        ob_start();
        imagejpeg($im, null, 92);
        [$pixels, $altura] = self::areaDaTela((string) ob_get_clean());
        $redMaxY = 0;
        for ($y = 0; $y < 1280; $y += 4) {
            $c = imagecolorat($im, 360, $y);
            if ((($c >> 16) & 255) > 200 && (($c >> 8) & 255) < 60) {
                $redMaxY = $y;
            }
        }

        $this->assertSame([720, 1280], [imagesx($im), imagesy($im)]);
        $this->assertGreaterThan(0, $pixels);
        $this->assertGreaterThan(350, $altura, 'celular com bom tamanho');
        $this->assertLessThan((int) (1280 * 0.61), $redMaxY, 'acima da faixa da legenda');
    }

    public function testReelsFramePhotoFillsACard(): void
    {
        $im = IgAcervo::quadroReelsDeBytes(self::print(1600, 1200), 'Gateway na casa de máquinas', true, 1080, 1920);
        $c = imagecolorat($im, 540, (int) (1920 * 0.45));

        $this->assertGreaterThan(200, ($c >> 16) & 255, 'a foto ocupa o centro do quadro');
    }

    public function testInvalidImageIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        IgAcervo::mockupDeBytes('não é imagem', 'x');
    }
}
