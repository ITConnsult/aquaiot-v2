<?php

require_once dirname(__DIR__) . '/ClaudeAnthropicHttp.php';
require_once __DIR__ . '/IgPostService.php';

/**
 * Imagem do post gerada por IA:
 *  1. Claude escreve a cena (em inglês, para o modelo de imagem) e um título curto em português;
 *  2. Gemini (Google AI Studio) gera a foto, sem texto;
 *  3. o sistema aplica a moldura da marca (título em Montserrat, faixa azul-marinho, logo).
 *
 * O texto vai na moldura, não na imagem gerada: modelos de imagem erram acentos em português.
 */
class IgImageAi
{
    public const DEFAULT_MODEL = 'gemini-3.1-flash-image';

    /** Custo estimado por imagem em US$ (tabela do Google, pode mudar). Só para o histórico do post. */
    private const COST_USD = [
        'gemini-3.1-flash-image'     => 0.067,
        'gemini-3.1-flash-lite-image'=> 0.03,
        'gemini-2.5-flash-image'     => 0.039,
        'gemini-3-pro-image'         => 0.134,
    ];

    /** Formato do feed e do carrossel do Instagram (retrato 4:5). */
    public const WIDTH  = 1080;
    public const HEIGHT = 1350;

    private const NAVY = [11, 26, 46];
    private const CYAN = [0, 212, 255];

    public static function configured(): bool
    {
        return trim((string) ($_ENV['GEMINI_API_KEY'] ?? '')) !== '';
    }

    public static function model(): string
    {
        $m = trim((string) ($_ENV['GEMINI_IMAGE_MODEL'] ?? ''));

        return preg_match('/^[a-z0-9.\-]+$/', $m) ? $m : self::DEFAULT_MODEL;
    }

    public static function estimatedCostUsd(): float
    {
        return self::COST_USD[self::model()] ?? 0.07;
    }

    /**
     * Claude: cena para o modelo de imagem + título curto para a moldura.
     *
     * @return array{ok: bool, prompt?: string, titulo?: string, error?: string}
     */
    public static function criarPrompt(string $briefing, ?string $publico, ?string $legenda, ?string $slide = null, ?string $catalogoTelas = null): array
    {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }
        $briefing = trim($briefing);
        if ($briefing === '' && trim((string) $legenda) === '') {
            return ['ok' => false, 'error' => 'Informe o briefing ou a legenda antes de gerar a imagem'];
        }

        $comTelas = trim((string) $catalogoTelas) !== '';
        $texto = 'Você é diretor de arte da AquaIOT (telemetria de água e medição individual para condomínios no Brasil). '
            . 'Crie a imagem de um post de Instagram. Responda APENAS JSON: '
            . ($comTelas ? '{"prompt":"...","titulo":"...","tela":id_ou_null}. ' : '{"prompt":"...","titulo":"..."}. ')
            . ($comTelas
                ? 'Telas e fotos REAIS da AquaIOT disponíveis (id: título — descrição (tipo)):' . "\n" . trim((string) $catalogoTelas) . "\n"
                  . 'Se uma delas combina com o assunto do post, informe o id em "tela"; ela será enviada como imagem de referência. '
                  . 'Se for uma TELA, descreva uma cena em que uma pessoa usa o aparelho certo mostrando ESSA tela, bem visível e de frente '
                  . '(deve aparecer exatamente como é): "tela de computador" SÓ em notebook ou monitor (NUNCA em celular); "tela de celular" SÓ em celular. '
                  . 'Se for uma "foto real de instalação", descreva uma cena que reproduz fielmente o equipamento e o ambiente da foto '
                  . '(mesmo aparelho, mesma cor e formato), com luz e enquadramento melhores; prefira a foto quando o assunto é instalação, '
                  . 'medidor, reservatório, bomba ou o equipamento. Se nenhuma combinar, "tela": null. '
                : '')
            . 'Campo "prompt", EM INGLÊS, para um modelo de geração de imagem: uma cena fotográfica realista e específica '
            . '(lugar, pessoas ou objetos, ação, luz, enquadramento, lente). Contexto brasileiro: condomínio residencial, '
            . 'casa de máquinas, hidrômetros, síndico ou administradora usando celular ou notebook, reunião de condomínio. '
            . 'Paleta com azul-marinho profundo (#0b1a2e) e acentos ciano (#00d4ff), luz natural, aparência premium e limpa. '
            . 'Deixe o terço inferior da imagem mais calmo (sem detalhes importantes), pois receberá um título. '
            . 'Proibido na imagem: qualquer texto, letras, números, logotipos, marcas reais, marca d\'água, telas com texto legível. '
            . 'Pessoas: brasileiras, naturais, sem rosto em close de pessoa famosa. Máximo 90 palavras. '
            . 'Campo "titulo", em português do Brasil: gancho de no máximo 6 palavras para sobrepor na imagem, '
            . 'sem emoji, sem hashtag, sem ponto final. '
            . 'Briefing: ' . $briefing
            . (trim((string) $publico) !== '' ? ' | Público: ' . trim((string) $publico) : '')
            . (trim((string) $legenda) !== '' ? ' | Legenda do post: ' . mb_substr(trim((string) $legenda), 0, 1200) : '')
            . ($slide !== null && trim($slide) !== '' ? ' | Esta imagem é um slide do carrossel sobre: ' . trim($slide) : '');

        $r = aquaiot_anthropic_post_messages([
            'model'      => 'claude-sonnet-4-6',
            'max_tokens' => 600,
            'messages'   => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $texto]]]],
        ], [
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'content-type: application/json',
        ], 45, 'ig_image_prompt');
        if ($r['err'] !== '' || $r['code'] !== 200) {
            return ['ok' => false, 'error' => 'Falha na IA de texto (HTTP ' . $r['code'] . ')'];
        }
        $json = aquaiot_claude_json_from_assistant_text(aquaiot_claude_first_content_text($r['raw']));
        $prompt = is_array($json) ? trim((string) ($json['prompt'] ?? '')) : '';
        if ($prompt === '') {
            return ['ok' => false, 'error' => 'A IA não devolveu a descrição da imagem'];
        }

        $tela = is_numeric($json['tela'] ?? null) ? (int) $json['tela'] : null;

        return ['ok' => true, 'prompt' => mb_substr($prompt, 0, 2000), 'titulo' => self::limparTitulo((string) ($json['titulo'] ?? '')), 'tela_id' => $tela];
    }

    public static function limparTitulo(string $t): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', strip_tags($t)) ?? '');
        $t = rtrim($t, " .\t");

        return mb_substr($t, 0, 60);
    }

    /**
     * Gemini: gera a imagem (sem texto). Devolve os bytes como vieram.
     *
     * @return array{ok: bool, bytes?: string, mime?: string, error?: string}
     */
    public static function gerarImagem(string $prompt, ?string $referencia = null, string $proporcao = '4:5'): array
    {
        if (! self::configured()) {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY não configurada no .env'];
        }
        $prompt = trim($prompt);
        if ($prompt === '') {
            return ['ok' => false, 'error' => 'Descrição da imagem vazia'];
        }
        $parts = [];
        if ($referencia !== null && $referencia !== '') {
            // Tela real do sistema: vai como imagem de referência e deve aparecer fiel no aparelho da cena.
            $info = @getimagesizefromstring($referencia);
            $parts[] = ['inlineData' => ['mimeType' => $info['mime'] ?? 'image/png', 'data' => base64_encode($referencia)]];
            $prompt .= ' The device screen must display exactly the provided reference image (the real app screen), undistorted, sharp and fully visible.'
                . ' No other text, letters, logos or watermarks anywhere except the content of that screen.';
        } else {
            $prompt .= ' Absolutely no text, letters, numbers, logos or watermarks anywhere in the image.';
        }
        $parts[] = ['text' => $prompt];

        $body = [
            'contents'         => [['parts' => $parts]],
            'generationConfig' => [
                'responseModalities' => ['IMAGE'],
                'imageConfig'        => ['aspectRatio' => in_array($proporcao, ['4:5', '16:9', '1:1', '9:16'], true) ? $proporcao : '4:5'],
            ],
        ];
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . self::model() . ':generateContent';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => [
                'x-goog-api-key: ' . trim((string) $_ENV['GEMINI_API_KEY']),
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 90,
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        return self::lerResposta(is_string($raw) ? $raw : '', $code, $err);
    }

    /**
     * @return array{ok: bool, bytes?: string, mime?: string, error?: string}
     */
    public static function lerResposta(string $raw, int $code, string $curlErr = ''): array
    {
        if ($curlErr !== '' || $raw === '') {
            return ['ok' => false, 'error' => 'Sem resposta do Google (' . ($curlErr ?: 'HTTP ' . $code) . ')'];
        }
        $j = json_decode($raw, true);
        if ($code !== 200 || isset($j['error'])) {
            $msg = (string) ($j['error']['message'] ?? 'HTTP ' . $code);
            error_log('[AquaIOT] ig_image_ai HTTP ' . $code . ': ' . mb_substr($msg, 0, 300));
            if ($code === 429 && str_contains($msg, 'free_tier')) {
                return ['ok' => false, 'error' => 'A chave do Google está no plano gratuito, que não gera imagens. No AI Studio, ative o faturamento (créditos) do projeto da chave.'];
            }
            if ($code === 429) {
                return ['ok' => false, 'error' => 'Limite de uso do Google atingido. Tente de novo em alguns minutos.'];
            }

            return ['ok' => false, 'error' => 'Google recusou a geração: ' . mb_substr($msg, 0, 200)];
        }
        foreach (($j['candidates'][0]['content']['parts'] ?? []) as $p) {
            if (isset($p['inlineData']['data'])) {
                $bytes = base64_decode((string) $p['inlineData']['data'], true);
                if ($bytes !== false && $bytes !== '') {
                    return ['ok' => true, 'bytes' => $bytes, 'mime' => (string) ($p['inlineData']['mimeType'] ?? 'image/png')];
                }
            }
        }
        $motivo = (string) ($j['candidates'][0]['finishReason'] ?? $j['promptFeedback']['blockReason'] ?? '');

        return ['ok' => false, 'error' => 'O Google não devolveu imagem' . ($motivo !== '' ? ' (' . $motivo . ')' : '') . '. Ajuste a descrição e tente de novo.'];
    }

    /**
     * Recorta para 1080×1350 e, com título, aplica a moldura da marca. Devolve JPEG.
     */
    public static function aplicarMarca(string $bytes, ?string $titulo, bool $moldura = true): string
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw new RuntimeException('Imagem gerada inválida');
        }
        $W = self::WIDTH;
        $H = self::HEIGHT;
        $dst = imagecreatetruecolor($W, $H);

        // Recorte "cover" centralizado.
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($W / $sw, $H / $sh);
        $cw = (int) round($W / $scale);
        $chh = (int) round($H / $scale);
        imagecopyresampled($dst, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $chh) / 2), $W, $H, $cw, $chh);
        imagedestroy($src);

        $titulo = self::limparTitulo((string) $titulo);
        if ($moldura) {
            self::desenharMoldura($dst, $titulo);
        }

        ob_start();
        imagejpeg($dst, null, 90);
        imagedestroy($dst);

        return (string) ob_get_clean();
    }

    private static function desenharMoldura(\GdImage $img, string $titulo): void
    {
        $W = self::WIDTH;
        $H = self::HEIGHT;
        [$nr, $ng, $nb] = self::NAVY;

        // Degradê azul-marinho no terço inferior (transparente → quase opaco).
        $gradTop = (int) ($H * 0.52);
        for ($y = $gradTop; $y < $H; $y++) {
            $t = ($y - $gradTop) / ($H - $gradTop);
            $alpha = (int) round(127 - min(1, $t * 1.6) * 115); // 127 = transparente (GD)
            imagefilledrectangle($img, 0, $y, $W, $y, imagecolorallocatealpha($img, $nr, $ng, $nb, max(0, $alpha)));
        }

        $font = __DIR__ . '/fonts/Montserrat-ExtraBold.ttf';
        $fontSemi = __DIR__ . '/fonts/Montserrat-SemiBold.ttf';
        $white = imagecolorallocate($img, 240, 244, 255);
        $cyan = imagecolorallocate($img, ...self::CYAN);
        $pad = 72;

        if ($titulo !== '') {
            $size = 62;
            $lines = self::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            while (count($lines) > 3 && $size > 44) {
                $size -= 4;
                $lines = self::quebrarLinhas($titulo, $font, $size, $W - 2 * $pad);
            }
            $lineH = (int) round($size * 1.22);
            $y = $H - 150 - (count($lines) - 1) * $lineH;
            // Barra ciano acima do título.
            imagefilledrectangle($img, $pad, $y - $size - 34, $pad + 96, $y - $size - 26, $cyan);
            foreach ($lines as $line) {
                imagettftext($img, $size, 0, $pad, $y, $white, $font, $line);
                $y += $lineH;
            }
        }

        // Assinatura: logo + AquaIOT no rodapé.
        $logoPath = dirname(__DIR__, 2) . '/icons/icon-192.png';
        $logo = is_readable($logoPath) ? @imagecreatefrompng($logoPath) : false;
        $baseY = $H - 64;
        $x = $pad;
        if ($logo) {
            imagealphablending($img, true);
            imagecopyresampled($img, $logo, $x, $baseY - 44, 0, 0, 52, 52, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
            $x += 66;
        }
        imagettftext($img, 26, 0, $x, $baseY, $white, $fontSemi, 'AquaIOT');
        imagettftext($img, 22, 0, $W - $pad - self::larguraTexto('aquaiot.com.br', $fontSemi, 22), $baseY, $cyan, $fontSemi, 'aquaiot.com.br');
    }

    /** @return list<string> */
    public static function quebrarLinhas(string $texto, string $font, int $size, int $maxW): array
    {
        $lines = [];
        $cur = '';
        foreach (preg_split('/\s+/u', $texto) ?: [] as $word) {
            $try = $cur === '' ? $word : $cur . ' ' . $word;
            if ($cur !== '' && self::larguraTexto($try, $font, $size) > $maxW) {
                $lines[] = $cur;
                $cur = $word;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }

        return $lines;
    }

    public static function larguraTexto(string $t, string $font, int $size): int
    {
        $b = imagettfbbox($size, 0, $font, $t);

        return (int) abs($b[2] - $b[0]);
    }

    /**
     * Guarda a imagem como candidata (ainda não está no post). Limpa candidatas com mais de 1 dia.
     */
    public static function salvarCandidata(int $postId, string $jpeg): string
    {
        $dir = IgPostService::pubIgDir();
        foreach (glob($dir . '/cand_*.jpg') ?: [] as $old) {
            if (@filemtime($old) < time() - 86400) {
                @unlink($old);
            }
        }
        $name = 'cand_' . $postId . '_' . bin2hex(random_bytes(8)) . '.jpg';
        if (file_put_contents($dir . '/' . $name, $jpeg) === false) {
            throw new RuntimeException('Falha ao guardar a imagem gerada');
        }

        return $name;
    }

    /** Nome de candidata válido para este post (evita caminho arbitrário). */
    public static function candidataValida(int $postId, string $name): bool
    {
        return preg_match('/^cand_' . $postId . '_[a-f0-9]{16}\.jpg$/', $name) === 1
            && is_file(IgPostService::pubIgDir() . '/' . $name);
    }

    /** Move a candidata para um nome definitivo do post. */
    public static function promover(int $postId, string $name): string
    {
        $dir = IgPostService::pubIgDir();
        $final = $postId . '_ia' . bin2hex(random_bytes(7)) . '.jpg';
        if (! rename($dir . '/' . $name, $dir . '/' . $final)) {
            throw new RuntimeException('Falha ao aplicar a imagem');
        }

        return $final;
    }
}
