<?php

declare(strict_types=1);

require_once __DIR__ . '/BlogContentGenerator.php';
require_once dirname(__DIR__) . '/Instagram/IgImageAi.php';
require_once dirname(__DIR__) . '/Instagram/IgAcervo.php';
require_once dirname(__DIR__, 3) . '/includes/site_sitemap.php';

/**
 * Capa dos artigos do blog com IA (mesmo caminho das imagens do Instagram):
 * o Claude descreve a cena a partir do título/resumo (pode escolher uma tela ou foto real do acervo
 * como referência), o Google Gemini gera em 16:9 e o sistema recorta em 1200×675, sem texto na imagem.
 *
 * A capa fica em public_html/image/blog/{slug}.jpg e é usada no topo do artigo, na lista do blog,
 * no og:image (WhatsApp, LinkedIn, Facebook), no schema Article e no sitemap de imagens.
 */
class BlogCover
{
    public const W = 1200;
    public const H = 675;

    public static function dir(): string
    {
        $d = dirname(__DIR__, 3) . '/image/blog';
        if (! is_dir($d)) {
            mkdir($d, 0755, true);
        }

        return $d;
    }

    public static function existe(string $slug): bool
    {
        return aquaiot_blog_cover($slug) !== null;
    }

    /**
     * Gera e grava a capa do artigo (substitui a anterior).
     *
     * @return array{ok:bool, path?:string, tela_id?:?int, error?:string}
     */
    public static function gerar(string $slug, string $titulo, string $resumo, ?string $catalogo = null): array
    {
        $slug = BlogContentGenerator::slugify($slug);
        if ($slug === '' || trim($titulo) === '') {
            return ['ok' => false, 'error' => 'Artigo sem título ou slug'];
        }
        if (! IgImageAi::configured()) {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY não configurada no .env'];
        }
        $briefing = 'Imagem de capa (16:9, horizontal) de um artigo de blog. Título do artigo: ' . trim($titulo)
            . '. Resumo: ' . trim($resumo)
            . '. A imagem NÃO recebe título por cima: a composição pode usar o quadro inteiro.';
        $p = IgImageAi::criarPrompt($briefing, 'síndicos, síndicos profissionais e administradoras de condomínio', null, null, $catalogo ?? IgAcervo::catalogoTexto());
        if (! $p['ok']) {
            return $p;
        }
        $prompt = $p['prompt'] . ' Wide 16:9 horizontal composition for a blog header.';
        $telaId = $p['tela_id'] ?? null;
        $ref = $telaId ? IgAcervo::bytes((int) $telaId) : null;
        $g = IgImageAi::gerarImagem($prompt, $ref, '16:9');
        if (! $g['ok'] && $ref !== null) {
            $ref = null;
            $g = IgImageAi::gerarImagem($prompt, null, '16:9');
        }
        if (! $g['ok']) {
            return $g;
        }
        $jpeg = self::recortar($g['bytes']);
        foreach (glob(self::dir() . '/' . $slug . '.*') ?: [] as $old) {
            @unlink($old);
        }
        $file = self::dir() . '/' . $slug . '.jpg';
        if (file_put_contents($file, $jpeg) === false) {
            return ['ok' => false, 'error' => 'Falha ao gravar a capa'];
        }
        @chmod($file, 0644);

        return ['ok' => true, 'path' => '/image/blog/' . $slug . '.jpg', 'tela_id' => $ref !== null ? (int) $telaId : null];
    }

    /** Recorte "cover" centralizado em 1200×675, JPEG progressivo. */
    public static function recortar(string $bytes): string
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw new RuntimeException('Imagem gerada inválida');
        }
        $sw = imagesx($src);
        $sh = imagesy($src);
        $escala = max(self::W / $sw, self::H / $sh);
        $cw = (int) round(self::W / $escala);
        $ch = (int) round(self::H / $escala);
        $dst = imagecreatetruecolor(self::W, self::H);
        imagecopyresampled($dst, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), self::W, self::H, $cw, $ch);
        imagedestroy($src);
        imageinterlace($dst, true);
        ob_start();
        imagejpeg($dst, null, 84);
        imagedestroy($dst);

        return (string) ob_get_clean();
    }
}
