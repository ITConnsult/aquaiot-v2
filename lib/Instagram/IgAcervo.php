<?php

require_once __DIR__ . '/IgPostService.php';
require_once __DIR__ . '/IgImageAi.php';

/**
 * Acervo de telas reais do sistema (prints do app e do painel) e fotos reais de instalação, usado nos posts:
 *  - post "tela real": o print dentro de um celular (print em pé) ou notebook (print deitado),
 *    com título e a moldura da marca — sem IA, sem risco de tela inventada;
 *  - post "foto real": a foto recortada no formato do feed, com título e moldura;
 *  - referência para a imagem com IA: o celular/notebook da cena mostra a tela real,
 *    ou a cena reproduz o equipamento da foto;
 *  - final dos Reels: a tela (ou foto) aparece nos últimos segundos, antes da tela da marca.
 *
 * Use só prints de contas de demonstração (sem dados de clientes) e fotos sem moradores ou placas legíveis.
 */
class IgAcervo
{
    public const SISTEMAS = ['app' => 'App AquaIOT', 'painel' => 'Painel AquaIOT', 'hidro' => 'Hidro (individualização)', 'outro' => 'Outro'];

    public const TIPOS = ['tela' => 'Tela do sistema', 'foto' => 'Foto real (instalação)'];

    private const MAX_BYTES = 8 * 1024 * 1024;

    public static function ensureSchema(): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        db()->exec("CREATE TABLE IF NOT EXISTS ig_acervo (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            titulo VARCHAR(120) NOT NULL,
            descricao VARCHAR(500) NOT NULL DEFAULT '',
            sistema VARCHAR(16) NOT NULL DEFAULT 'app',
            arquivo VARCHAR(120) NOT NULL,
            largura SMALLINT UNSIGNED NOT NULL,
            altura SMALLINT UNSIGNED NOT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (! db()->query("SHOW COLUMNS FROM ig_acervo LIKE 'tipo'")->fetch()) {
            db()->exec("ALTER TABLE ig_acervo ADD COLUMN tipo VARCHAR(8) NOT NULL DEFAULT 'tela' AFTER sistema");
        }
        $ok = true;
    }

    public static function dir(): string
    {
        $d = IgPostService::pubIgDir() . '/acervo';
        if (! is_dir($d)) {
            mkdir($d, 0755, true);
        }

        return $d;
    }

    public static function url(string $arquivo): string
    {
        return rtrim(APP_URL, '/') . '/aquaiot-v2/pub/ig/acervo/' . rawurlencode(basename($arquivo));
    }

    /** @return list<array<string,mixed>> */
    public static function listar(bool $soAtivos = false): array
    {
        self::ensureSchema();
        $rows = db()->query('SELECT * FROM ig_acervo' . ($soAtivos ? ' WHERE ativo=1' : '') . ' ORDER BY sistema, titulo')->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn (array $r): array => [
            'id' => (int) $r['id'], 'titulo' => $r['titulo'], 'descricao' => $r['descricao'], 'sistema' => $r['sistema'],
            'arquivo' => $r['arquivo'], 'url' => self::url($r['arquivo']), 'largura' => (int) $r['largura'], 'altura' => (int) $r['altura'],
            'formato' => (int) $r['largura'] > (int) $r['altura'] ? 'paisagem' : 'retrato', 'ativo' => (bool) $r['ativo'],
            'tipo' => isset(self::TIPOS[$r['tipo'] ?? '']) ? $r['tipo'] : 'tela',
        ], $rows);
    }

    public static function obter(int $id): ?array
    {
        foreach (self::listar() as $t) {
            if ($t['id'] === $id) {
                return $t;
            }
        }

        return null;
    }

    /**
     * Adiciona um print ou uma foto (bytes da imagem). Reduz imagens muito grandes para no máximo 2400 px.
     * Fotos: corrige a rotação do celular (EXIF) e são regravadas em JPEG, sem os metadados (GPS etc.).
     */
    public static function adicionar(string $bytes, string $titulo, string $descricao, string $sistema, string $tipo = 'tela'): array
    {
        $tipo = isset(self::TIPOS[$tipo]) ? $tipo : 'tela';
        self::ensureSchema();
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw new RuntimeException('Envie uma imagem de até 8 MB');
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Use PNG, JPEG ou WebP');
        }
        $titulo = trim(mb_substr(strip_tags($titulo), 0, 120));
        if ($titulo === '') {
            throw new RuntimeException($tipo === 'foto' ? 'Dê um título para a foto (ex.: Gateway na casa de máquinas)' : 'Dê um título para a tela (ex.: Extrato por apartamento)');
        }
        $img = imagecreatefromstring($bytes);
        if ($tipo === 'foto' && $info[2] === IMAGETYPE_JPEG) {
            $img = self::corrigirRotacao($img, $bytes);
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $max = 2400;
        if (max($w, $h) > $max) {
            $f = $max / max($w, $h);
            $nw = (int) round($w * $f);
            $nh = (int) round($h * $f);
            $r = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($r, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $r;
            [$w, $h] = [$nw, $nh];
        }
        if ($tipo === 'foto') {
            $nome = 'foto_' . bin2hex(random_bytes(8)) . '.jpg';
            imagejpeg($img, self::dir() . '/' . $nome, 90);
            $sistema = 'outro';
        } else {
            $nome = 'tela_' . bin2hex(random_bytes(8)) . '.png';
            imagepng($img, self::dir() . '/' . $nome, 6);
        }
        imagedestroy($img);
        db()->prepare('INSERT INTO ig_acervo (titulo, descricao, sistema, tipo, arquivo, largura, altura) VALUES (?,?,?,?,?,?,?)')
            ->execute([$titulo, trim(mb_substr(strip_tags($descricao), 0, 500)), isset(self::SISTEMAS[$sistema]) ? $sistema : 'outro', $tipo, $nome, $w, $h]);

        return self::obter((int) db()->lastInsertId());
    }

    /** Foto de celular: aplica a orientação gravada no EXIF (senão ela fica deitada ou de cabeça para baixo). */
    public static function corrigirRotacao(\GdImage $img, string $jpegBytes): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($jpegBytes));
        $angulo = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        if ($angulo === 0) {
            return $img;
        }
        $r = imagerotate($img, $angulo, 0);
        if ($r === false) {
            return $img;
        }
        imagedestroy($img);

        return $r;
    }

    public static function atualizar(int $id, array $c): void
    {
        self::ensureSchema();
        db()->prepare('UPDATE ig_acervo SET titulo=?, descricao=?, sistema=?, ativo=? WHERE id=?')->execute([
            trim(mb_substr(strip_tags((string) ($c['titulo'] ?? '')), 0, 120)) ?: 'Tela',
            trim(mb_substr(strip_tags((string) ($c['descricao'] ?? '')), 0, 500)),
            isset(self::SISTEMAS[$c['sistema'] ?? '']) ? $c['sistema'] : 'outro',
            empty($c['ativo']) ? 0 : 1,
            $id,
        ]);
    }

    public static function remover(int $id): void
    {
        $t = self::obter($id);
        if ($t) {
            @unlink(self::dir() . '/' . basename($t['arquivo']));
            db()->prepare('DELETE FROM ig_acervo WHERE id=?')->execute([$id]);
        }
    }

    public static function bytes(int $id): ?string
    {
        $t = self::obter($id);
        $p = $t ? self::dir() . '/' . basename($t['arquivo']) : null;

        return $p && is_file($p) ? (string) file_get_contents($p) : null;
    }

    /**
     * Lista curta das telas e fotos ativas para o Claude escolher (id: título — descrição (tipo)).
     * $soId: só aquele item (quando a pessoa já escolheu).
     */
    public static function catalogoTexto(?int $soId = null): string
    {
        $linhas = [];
        foreach (self::listar(true) as $t) {
            if ($soId !== null && $t['id'] !== $soId) {
                continue;
            }
            $linhas[] = self::linhaCatalogo($t);
        }

        return implode("\n", $linhas);
    }

    public static function linhaCatalogo(array $t): string
    {
        $tipo = $t['tipo'] === 'foto' ? 'foto real de instalação' : ($t['formato'] === 'paisagem' ? 'tela de computador' : 'tela de celular');

        return $t['id'] . ': ' . $t['titulo'] . ($t['descricao'] !== '' ? ' — ' . mb_substr($t['descricao'], 0, 160) : '') . ' (' . $tipo . ')';
    }

    // ── Post "tela real" ─────────────────────────────────────────────────────────

    /**
     * Imagem 1080×1350: título em cima, o print dentro de um celular (retrato) ou notebook (paisagem),
     * e a assinatura da marca embaixo. Devolve JPEG.
     */
    public static function mockup(int $id, string $titulo): string
    {
        $t = self::obter($id);
        $bytes = self::bytes($id);
        if ($t === null || $bytes === null) {
            throw new RuntimeException('Tela não encontrada no acervo');
        }
        if ($t['tipo'] === 'foto') {
            // Foto real: recorte no formato do feed + título e moldura da marca.
            return IgImageAi::aplicarMarca($bytes, $titulo, true);
        }

        return self::mockupDeBytes($bytes, $titulo);
    }

    public static function mockupDeBytes(string $bytes, string $titulo): string
    {
        $tela = @imagecreatefromstring($bytes);
        if (! $tela) {
            throw new RuntimeException('Imagem da tela inválida');
        }
        $W = IgImageAi::WIDTH;
        $H = IgImageAi::HEIGHT;
        $img = self::fundo($W, $H, 0.6);

        $font = __DIR__ . '/fonts/Montserrat-ExtraBold.ttf';
        $semi = __DIR__ . '/fonts/Montserrat-SemiBold.ttf';
        $white = imagecolorallocate($img, 240, 244, 255);
        $cyan = imagecolorallocate($img, 0, 212, 255);
        $pad = 72;

        // Título.
        $titulo = IgImageAi::limparTitulo($titulo);
        $topo = 96;
        if ($titulo !== '') {
            $size = 56;
            $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            while (count($lines) > 2 && $size > 40) {
                $size -= 4;
                $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            }
            imagefilledrectangle($img, $pad, $topo, $pad + 96, $topo + 8, $cyan);
            $y = $topo + 30 + $size;
            foreach ($lines as $l) {
                imagettftext($img, $size, 0, $pad, $y, $white, $font, $l);
                $y += (int) round($size * 1.22);
            }
            $topo = $y + 10;
        } else {
            $topo = 120;
        }

        // Área do aparelho: entre o título e a assinatura.
        $areaTop = $topo + 20;
        $areaBot = $H - 140;
        $tw = imagesx($tela);
        $th = imagesy($tela);
        if ($tw > $th) {
            self::desenharNotebook($img, $tela, $pad, $areaTop, $W - $pad, $areaBot);
        } else {
            self::desenharCelular($img, $tela, $areaTop, $areaBot);
        }
        imagedestroy($tela);

        // Assinatura.
        $logo = @imagecreatefrompng(dirname(__DIR__, 2) . '/icons/icon-192.png');
        $baseY = $H - 64;
        $x = $pad;
        if ($logo) {
            imagecopyresampled($img, $logo, $x, $baseY - 44, 0, 0, 52, 52, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
            $x += 66;
        }
        imagettftext($img, 26, 0, $x, $baseY, $white, $semi, 'AquaIOT');
        imagettftext($img, 22, 0, $W - $pad - IgImageAi::larguraTexto('aquaiot.com.br', $semi, 22), $baseY, $cyan, $semi, 'aquaiot.com.br');

        ob_start();
        imagejpeg($img, null, 92);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** Fundo: degradê azul-marinho com brilho ciano suave centrado em $glowY (fração da altura). */
    private static function fundo(int $W, int $H, float $glowY): \GdImage
    {
        $img = imagecreatetruecolor($W, $H);
        imagealphablending($img, true);
        for ($y = 0; $y < $H; $y++) {
            $t = $y / $H;
            imagefilledrectangle($img, 0, $y, $W, $y, imagecolorallocate($img, (int) (11 + 8 * $t), (int) (26 + 14 * $t), (int) (46 + 30 * $t)));
        }
        // Elipses concêntricas quase transparentes que se somam no centro.
        $glow = imagecolorallocatealpha($img, 0, 212, 255, 125);
        for ($i = 0; $i < 14; $i++) {
            $f = 1 - $i / 14;
            imagefilledellipse($img, (int) ($W * 0.5), (int) ($H * $glowY), (int) ($W * 1.3 * $f), (int) ($H * 0.7 * $f), $glow);
        }

        return $img;
    }

    // ── Final dos Reels ──────────────────────────────────────────────────────────

    /**
     * Quadro vertical (w×h do vídeo) com a tela real no celular/notebook, ou a foto em um cartão,
     * e o título pequeno em cima. Fica acima da faixa da legenda (que começa em ~62% da altura).
     */
    public static function quadroReels(int $id, int $w, int $h): \GdImage
    {
        $t = self::obter($id);
        $bytes = self::bytes($id);
        if ($t === null || $bytes === null) {
            throw new RuntimeException('Tela não encontrada no acervo');
        }

        return self::quadroReelsDeBytes($bytes, $t['titulo'], $t['tipo'] === 'foto', $w, $h);
    }

    public static function quadroReelsDeBytes(string $bytes, string $titulo, bool $foto, int $w, int $h): \GdImage
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw new RuntimeException('Imagem da tela inválida');
        }
        // Desenha em 1080×1920 (medidas do aparelho pensadas para essa largura) e reduz no fim.
        $W = 1080;
        $H = 1920;
        $img = self::fundo($W, $H, 0.4);
        $pad = 72;
        $font = __DIR__ . '/fonts/Montserrat-ExtraBold.ttf';
        $cyan = imagecolorallocate($img, 0, 212, 255);
        $white = imagecolorallocate($img, 240, 244, 255);

        // Selo + título da tela, abaixo da barra do Instagram.
        $y = (int) round($H * 0.115);
        $selo = $foto ? 'INSTALAÇÃO REAL' : 'TELA REAL DO SISTEMA';
        imagefilledrectangle($img, $pad, $y - 30, $pad + 70, $y - 24, $cyan);
        imagettftext($img, 26, 0, $pad, $y + 16, $cyan, $font, $selo);
        $titulo = IgImageAi::limparTitulo($titulo);
        $y += 30;
        if ($titulo !== '') {
            $size = 46;
            $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            while (count($lines) > 2 && $size > 34) {
                $size -= 4;
                $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            }
            foreach (array_slice($lines, 0, 2) as $l) {
                $y += (int) round($size * 1.25);
                imagettftext($img, $size, 0, $pad, $y, $white, $font, $l);
            }
        }
        $areaTop = $y + 44;
        $areaBot = (int) round($H * 0.60);

        if ($foto) {
            self::desenharCartaoFoto($img, $src, $pad, $areaTop, $W - $pad, $areaBot);
        } elseif (imagesx($src) > imagesy($src)) {
            self::desenharNotebook($img, $src, $pad, $areaTop, $W - $pad, $areaBot);
        } else {
            self::desenharCelular($img, $src, $areaTop, $areaBot);
        }
        imagedestroy($src);

        if ($w === $W && $h === $H) {
            return $img;
        }
        $out = imagecreatetruecolor($w, $h);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $w, $h, $W, $H);
        imagedestroy($img);

        return $out;
    }

    /** Foto recortada (cover) num cartão de cantos arredondados com borda clara. */
    private static function desenharCartaoFoto(\GdImage $img, \GdImage $foto, int $left, int $top, int $right, int $bot): void
    {
        $cw = $right - $left;
        $ch = $bot - $top;
        $fw = imagesx($foto);
        $fh = imagesy($foto);
        $escala = max($cw / $fw, $ch / $fh);
        $sw = (int) round($cw / $escala);
        $sh = (int) round($ch / $escala);
        $card = imagecreatetruecolor($cw, $ch);
        imagecopyresampled($card, $foto, 0, 0, (int) (($fw - $sw) / 2), (int) (($fh - $sh) / 2), $cw, $ch, $sw, $sh);
        $borda = imagecolorallocate($img, 58, 74, 98);
        self::retanguloArredondado($img, $left - 4, $top - 4, $right + 4, $bot + 4, 40, $borda);
        // Cantos: pinta com a cor do fundo naquele ponto (aproximação suficiente para o degradê suave).
        $c = imagecolorat($img, $left + 2, $top + 2);
        self::cantosArredondados($card, 36, imagecolorallocate($card, ($c >> 16) & 255, ($c >> 8) & 255, $c & 255));
        imagecopy($img, $card, $left, $top, 0, 0, $cw, $ch);
        imagedestroy($card);
    }

    private static function desenharCelular(\GdImage $img, \GdImage $tela, int $top, int $bot): void
    {
        $W = imagesx($img);
        $alturaMax = $bot - $top;
        $bezel = 18;
        $tw = imagesx($tela);
        $th = imagesy($tela);
        // Mostra no máximo uma proporção de celular alto (9:19,5); prints mais longos são cortados embaixo.
        $proporcao = max($th / $tw, 1.6);
        $proporcao = min($proporcao, 2.17);
        $sh = $alturaMax - 2 * $bezel;
        $sw = (int) round($sh / $proporcao);
        $x = (int) (($W - $sw) / 2);
        $raio = 56;
        $corpo = imagecolorallocate($img, 14, 20, 30);
        $borda = imagecolorallocate($img, 58, 74, 98);
        self::retanguloArredondado($img, $x - $bezel - 3, $top - 3, $x + $sw + $bezel + 3, $bot + 3, $raio + 3, $borda);
        self::retanguloArredondado($img, $x - $bezel, $top, $x + $sw + $bezel, $bot, $raio, $corpo);
        // Tela: corta a parte de cima do print na proporção do aparelho.
        $srcH = (int) min($th, round($tw * $sh / $sw));
        $scr = imagecreatetruecolor($sw, $sh);
        imagecopyresampled($scr, $tela, 0, 0, 0, 0, $sw, $sh, $tw, $srcH);
        self::cantosArredondados($scr, $raio - $bezel, $corpo);
        imagecopy($img, $scr, $x, $top + $bezel, 0, 0, $sw, $sh);
        imagedestroy($scr);
    }

    private static function desenharNotebook(\GdImage $img, \GdImage $tela, int $left, int $top, int $right, int $bot): void
    {
        $tw = imagesx($tela);
        $th = imagesy($tela);
        $bezel = 16;
        $larguraMax = $right - $left;
        $sw = $larguraMax - 2 * $bezel - 40;
        $sh = (int) round($sw * $th / $tw);
        $tampaH = $sh + 2 * $bezel + 10;
        $baseH = 26;
        $total = $tampaH + $baseH;
        $y = $top + (int) max(0, (($bot - $top) - $total) / 2);
        $x = (int) ((imagesx($img) - ($sw + 2 * $bezel)) / 2);
        $corpo = imagecolorallocate($img, 14, 20, 30);
        $borda = imagecolorallocate($img, 58, 74, 98);
        self::retanguloArredondado($img, $x - 3, $y - 3, $x + $sw + 2 * $bezel + 3, $y + $tampaH + 3, 24, $borda);
        self::retanguloArredondado($img, $x, $y, $x + $sw + 2 * $bezel, $y + $tampaH, 22, $corpo);
        imagecopyresampled($img, $tela, $x + $bezel, $y + $bezel, 0, 0, $sw, $sh, $tw, $th);
        // Base do notebook.
        $baseCor = imagecolorallocate($img, 92, 110, 136);
        $bx1 = $x - 50;
        $bx2 = $x + $sw + 2 * $bezel + 50;
        $by = $y + $tampaH;
        self::retanguloArredondado($img, $bx1, $by, $bx2, $by + $baseH, 12, $baseCor);
        imagefilledrectangle($img, (int) (($bx1 + $bx2) / 2) - 70, $by, (int) (($bx1 + $bx2) / 2) + 70, $by + 8, imagecolorallocate($img, 60, 74, 96));
    }

    private static function retanguloArredondado(\GdImage $img, int $x1, int $y1, int $x2, int $y2, int $r, int $cor): void
    {
        $r = max(1, min($r, (int) (($x2 - $x1) / 2), (int) (($y2 - $y1) / 2)));
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $cor);
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $cor);
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($img, $cx, $cy, 2 * $r, 2 * $r, $cor);
        }
    }

    /** Pinta os cantos da imagem com a cor do aparelho, simulando a tela arredondada. */
    private static function cantosArredondados(\GdImage $img, int $r, int $cor): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $rgb = imagecolorsforindex($img, $cor);
        $c = imagecolorallocate($img, $rgb['red'], $rgb['green'], $rgb['blue']);
        for ($y = 0; $y < $r; $y++) {
            for ($x = 0; $x < $r; $x++) {
                if (($r - $x) ** 2 + ($r - $y) ** 2 > $r * $r) {
                    imagesetpixel($img, $x, $y, $c);
                    imagesetpixel($img, $w - 1 - $x, $y, $c);
                    imagesetpixel($img, $x, $h - 1 - $y, $c);
                    imagesetpixel($img, $w - 1 - $x, $h - 1 - $y, $c);
                }
            }
        }
    }
}
