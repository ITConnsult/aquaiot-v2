<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Instagram/IgImageAi.php';

/** Imagem por IA: resposta do Google, moldura da marca e nomes de arquivo seguros. */
final class IgImageAiTest extends TestCase
{
    private static function png(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 30, 90, 140));
        ob_start();
        imagepng($im);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    public function testReadsImageFromGeminiResponse(): void
    {
        $raw = json_encode(['candidates' => [['content' => ['parts' => [
            ['text' => 'aqui está'],
            ['inlineData' => ['mimeType' => 'image/png', 'data' => base64_encode(self::png(8, 10))]],
        ]]]]]);

        $r = IgImageAi::lerResposta($raw, 200);

        $this->assertTrue($r['ok']);
        $this->assertSame('image/png', $r['mime']);
        $this->assertNotFalse(@imagecreatefromstring($r['bytes']));
    }

    public function testFreeTierQuotaGivesActionableMessage(): void
    {
        $raw = json_encode(['error' => ['code' => 429, 'message' => 'Quota exceeded for metric: generativelanguage.googleapis.com/generate_content_free_tier_requests, limit: 0']]);

        $r = IgImageAi::lerResposta($raw, 429);

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('plano gratuito', $r['error']);
    }

    public function testBlockedPromptWithoutImageIsAnError(): void
    {
        $r = IgImageAi::lerResposta(json_encode(['candidates' => [['finishReason' => 'SAFETY', 'content' => ['parts' => []]]]]), 200);

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('SAFETY', $r['error']);
    }

    public function testBrandFrameOutputsInstagramPortraitJpeg(): void
    {
        foreach ([[896, 1152], [1024, 1024], [1600, 900]] as [$w, $h]) {
            $jpeg = IgImageAi::aplicarMarca(self::png($w, $h), 'Rateio de água sem planilha, todo mês');
            $info = getimagesizefromstring($jpeg);
            $this->assertSame([1080, 1350, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]], "origem {$w}x{$h}");
        }
    }

    public function testTitleIsCleanedAndCapped(): void
    {
        $this->assertSame('Água sem planilha', IgImageAi::limparTitulo("  <b>Água</b>   sem\nplanilha.  "));
        $this->assertLessThanOrEqual(60, mb_strlen(IgImageAi::limparTitulo(str_repeat('palavra ', 20))));
    }

    public function testCandidateNameCannotEscapeOrBelongToAnotherPost(): void
    {
        $this->assertFalse(IgImageAi::candidataValida(7, '../../config.php'));
        $this->assertFalse(IgImageAi::candidataValida(7, 'cand_8_0123456789abcdef.jpg'));
        $this->assertFalse(IgImageAi::candidataValida(7, 'cand_7_0123456789abcdef.jpg'), 'arquivo inexistente');

        $name = IgImageAi::salvarCandidata(7, 'jpeg');
        try {
            $this->assertTrue(IgImageAi::candidataValida(7, $name));
        } finally {
            @unlink(IgPostService::pubIgDir() . '/' . $name);
        }
    }
}
