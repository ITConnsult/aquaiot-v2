<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Instagram/IgVideoAi.php';

/** Reels por IA: resposta do Google, limites, marca no vídeo e nomes de arquivo seguros. */
final class IgVideoAiTest extends TestCase
{
    public function testCompletedInteractionReturnsVideoBytes(): void
    {
        $r = IgVideoAi::lerInteracao(['status' => 'completed', 'steps' => [
            ['type' => 'user_input', 'content' => [['type' => 'text', 'text' => 'x']]],
            ['type' => 'model_output', 'content' => [['type' => 'video', 'mime_type' => 'video/mp4', 'data' => base64_encode('MP4DATA')]]],
        ]]);

        $this->assertSame('completed', $r['status']);
        $this->assertSame('MP4DATA', $r['bytes']);
    }

    public function testCompletedWithoutVideoIsTreatedAsBlocked(): void
    {
        $r = IgVideoAi::lerInteracao(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'não posso']]]]]);

        $this->assertSame('failed', $r['status']);
        $this->assertStringContainsString('filtro', $r['error']);
    }

    public function testInProgressAndFailedStatuses(): void
    {
        $this->assertSame('in_progress', IgVideoAi::lerInteracao(['status' => 'in_progress'])['status']);
        $f = IgVideoAi::lerInteracao(['status' => 'failed', 'error' => ['message' => 'quota']]);
        $this->assertSame('failed', $f['status']);
        $this->assertStringContainsString('quota', $f['error']);
    }

    public function testDurationAndResolutionAreClamped(): void
    {
        $this->assertSame(5, IgVideoAi::duracao(2));
        $this->assertSame(15, IgVideoAi::duracao(60));
        $this->assertSame(8, IgVideoAi::duracao('abc'));
        $this->assertSame('720p', IgVideoAi::resolucao('4k'));
        $this->assertSame('1080p', IgVideoAi::resolucao('1080p'));
        $this->assertSame(0.56, IgVideoAi::custoUsd(8, '720p'));
    }

    public function testOverlaysMatchVideoSize(): void
    {
        foreach ([[720, 1280], [1080, 1920]] as [$w, $h]) {
            $this->assertSame([$w, $h], [imagesx(IgVideoAi::quadroTitulo($w, $h, 'Água sob controle 24h')), imagesy(IgVideoAi::quadroFinal($w, $h))]);
        }
    }

    public function testBrandingKeepsVerticalMp4WithAudio(): void
    {
        if (! IgVideoAi::ffmpegDisponivel()) {
            $this->markTestSkipped('ffmpeg indisponível');
        }
        $src = tempnam(sys_get_temp_dir(), 'igv') . '.mp4';
        exec('/usr/bin/ffmpeg -v error -y -f lavfi -i color=c=navy:s=720x1280:d=4:r=24 -f lavfi -i sine=d=4 -shortest -c:v libx264 -c:a aac '
            . escapeshellarg($src), $o, $code);
        $this->assertSame(0, $code, 'gerar vídeo sintético');

        $orig = (string) file_get_contents($src);
        $out = IgVideoAi::aplicarMarca($orig, 'Rateio de água sem planilha');
        $dst = tempnam(sys_get_temp_dir(), 'igv') . '.mp4';
        file_put_contents($dst, $out);
        [$w, $h, $dur] = IgVideoAi::dimensoes($dst);
        exec('/usr/bin/ffprobe -v error -select_streams a -show_entries stream=codec_name -of csv=p=0 ' . escapeshellarg($dst), $audio);
        @unlink($src);
        @unlink($dst);

        $this->assertNotSame(md5($orig), md5($out), 'marca aplicada');
        $this->assertSame([720, 1280], [$w, $h]);
        $this->assertEqualsWithDelta(4.0, $dur, 0.2);
        $this->assertSame(['aac'], $audio);
    }

    public function testCandidateNameCannotEscapeOrBelongToAnotherPost(): void
    {
        $this->assertFalse(IgVideoAi::candidataValida(7, '../../config.php'));
        $this->assertFalse(IgVideoAi::candidataValida(7, 'cand_8_0123456789abcdef.mp4'));
        $this->assertFalse(IgVideoAi::candidataValida(7, 'cand_7_0123456789abcdef.jpg'));

        $name = IgVideoAi::salvarCandidata(7, 'mp4');
        try {
            $this->assertTrue(IgVideoAi::candidataValida(7, $name));
        } finally {
            @unlink(IgPostService::pubIgDir() . '/' . $name);
        }
    }
}
