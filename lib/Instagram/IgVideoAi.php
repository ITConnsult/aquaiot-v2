<?php

require_once dirname(__DIR__) . '/ClaudeAnthropicHttp.php';
require_once __DIR__ . '/IgPostService.php';
require_once __DIR__ . '/IgImageAi.php';

/**
 * Reels gerado por IA:
 *  1. Claude escreve a cena do vídeo (em inglês) e um título curto em português;
 *  2. Google Gemini Omni Flash gera o vídeo vertical em segundo plano (Interactions API);
 *  3. ffmpeg aplica a marca: título nos primeiros segundos e tela final com logo e site.
 *
 * O andamento fica no histórico do post (ig_post_log): video_ia_iniciado → video_ia_pronto | video_ia_falhou.
 * Assim a geração continua se a página for fechada e é retomada ao abrir o post.
 */
class IgVideoAi
{
    public const DEFAULT_MODEL = 'gemini-omni-1.2-flash';

    private const API = 'https://generativelanguage.googleapis.com/v1beta/interactions';

    /** US$ por segundo (tabela do Google, pode mudar). Só para estimativa e histórico. */
    private const USD_POR_SEGUNDO = ['720p' => 0.07, '1080p' => 0.104];

    /** Geração parada há mais que isso é dada como perdida (o Google costuma levar < 2 min). */
    private const EXPIRA_SEG = 1800;

    public static function configured(): bool
    {
        return IgImageAi::configured();
    }

    public static function model(): string
    {
        $m = trim((string) ($_ENV['GEMINI_VIDEO_MODEL'] ?? ''));

        return preg_match('/^[a-z0-9.\-]+$/', $m) ? $m : self::DEFAULT_MODEL;
    }

    public static function duracao(mixed $s): int
    {
        return max(5, min(15, (int) $s ?: 8));
    }

    public static function resolucao(mixed $r): string
    {
        return $r === '1080p' ? '1080p' : '720p';
    }

    public static function custoUsd(int $segundos, string $resolucao): float
    {
        return round($segundos * (self::USD_POR_SEGUNDO[$resolucao] ?? 0.07), 2);
    }

    /**
     * Claude: cena do vídeo + título.
     *
     * @return array{ok: bool, prompt?: string, titulo?: string, error?: string}
     */
    public static function criarPrompt(string $briefing, ?string $publico, ?string $legenda, int $segundos): array
    {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }
        if (trim($briefing) === '' && trim((string) $legenda) === '') {
            return ['ok' => false, 'error' => 'Informe o briefing ou a legenda antes de gerar o vídeo'];
        }

        $texto = 'Você é diretor de vídeo da AquaIOT (telemetria de água e medição individual para condomínios no Brasil). '
            . "Crie um Reels vertical de {$segundos} segundos. Responda APENAS JSON: {\"prompt\":\"...\",\"titulo\":\"...\"}. "
            . 'Campo "prompt", EM INGLÊS, para um modelo de geração de vídeo: descreva 1 a 3 planos contínuos com movimento de câmera '
            . '(dolly, travelling, close-up), ação, luz e som. Primeiro segundo forte para prender a atenção. '
            . 'Contexto brasileiro: condomínio residencial, casa de máquinas, hidrômetro, síndico ou administradora com celular ou notebook. '
            . 'Se aparecer o equipamento AquaIOT, é UM único gateway pequeno branco com um LED ciano. '
            . 'Paleta com azul-marinho profundo e acentos ciano, aparência premium. '
            . 'Áudio: som ambiente e trilha eletrônica suave; SEM fala, SEM narração. '
            . 'Proibido: texto, letras, números legíveis, logotipos, marcas reais, telas com texto legível. '
            . 'Máximo 110 palavras. '
            . 'Campo "titulo", em português do Brasil: gancho de no máximo 6 palavras, sem emoji, sem hashtag, sem ponto final. '
            . 'Briefing: ' . trim($briefing)
            . (trim((string) $publico) !== '' ? ' | Público: ' . trim((string) $publico) : '')
            . (trim((string) $legenda) !== '' ? ' | Legenda do post: ' . mb_substr(trim((string) $legenda), 0, 1200) : '');

        $r = aquaiot_anthropic_post_messages([
            'model'      => 'claude-sonnet-4-6',
            'max_tokens' => 700,
            'messages'   => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $texto]]]],
        ], [
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'content-type: application/json',
        ], 45, 'ig_video_prompt');
        if ($r['err'] !== '' || $r['code'] !== 200) {
            return ['ok' => false, 'error' => 'Falha na IA de texto (HTTP ' . $r['code'] . ')'];
        }
        $json = aquaiot_claude_json_from_assistant_text(aquaiot_claude_first_content_text($r['raw']));
        $prompt = is_array($json) ? trim((string) ($json['prompt'] ?? '')) : '';
        if ($prompt === '') {
            return ['ok' => false, 'error' => 'A IA não devolveu a descrição do vídeo'];
        }

        return ['ok' => true, 'prompt' => mb_substr($prompt, 0, 2000), 'titulo' => IgImageAi::limparTitulo((string) ($json['titulo'] ?? ''))];
    }

    /** @return array{0:int,1:?array,2:string} [http, json, erro curl] */
    private static function http(string $method, string $url, ?array $body = null, int $timeout = 60): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => [
                'x-goog-api-key: ' . trim((string) ($_ENV['GEMINI_API_KEY'] ?? '')),
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        $j = is_string($raw) ? json_decode($raw, true) : null;

        return [$code, is_array($j) ? $j : null, $err];
    }

    /**
     * Inicia a geração em segundo plano no Google.
     *
     * @return array{ok: bool, id?: string, error?: string}
     */
    public static function iniciar(string $prompt, int $segundos, string $resolucao): array
    {
        if (! self::configured()) {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY não configurada no .env'];
        }
        [$code, $j, $err] = self::http('POST', self::API, [
            'model'           => self::model(),
            'background'      => true,
            'store'           => true,
            'input'           => trim($prompt) . ' No speech, no narration. Absolutely no text, letters, logos or watermarks.',
            'response_format' => [
                'type'         => 'video',
                'aspect_ratio' => '9:16',
                'duration'     => $segundos . 's',
                'resolution'   => $resolucao,
            ],
        ]);
        if ($err !== '' || $code !== 200 || empty($j['id'])) {
            return ['ok' => false, 'error' => self::mensagemErro($code, $j, $err)];
        }

        return ['ok' => true, 'id' => (string) $j['id']];
    }

    /**
     * Consulta a geração. Quando pronta, devolve os bytes do MP4.
     *
     * @return array{status: string, bytes?: string, error?: string}  status: in_progress | completed | failed
     */
    public static function consultar(string $id): array
    {
        [$code, $j, $err] = self::http('GET', self::API . '/' . rawurlencode($id), null, 120);
        if ($err !== '' || $code !== 200 || $j === null) {
            // Erro temporário de rede ou do Google: continua aguardando.
            return ['status' => 'in_progress'];
        }

        return self::lerInteracao($j);
    }

    /**
     * @param  array<string, mixed>  $j
     * @return array{status: string, bytes?: string, error?: string}
     */
    public static function lerInteracao(array $j): array
    {
        $status = (string) ($j['status'] ?? '');
        if ($status === 'in_progress' || $status === '') {
            return ['status' => 'in_progress'];
        }
        if ($status === 'completed') {
            foreach (($j['steps'] ?? []) as $step) {
                foreach (($step['content'] ?? []) as $c) {
                    if (($c['type'] ?? '') === 'video' && ! empty($c['data'])) {
                        $bytes = base64_decode((string) $c['data'], true);
                        if ($bytes !== false && $bytes !== '') {
                            return ['status' => 'completed', 'bytes' => $bytes];
                        }
                    }
                }
            }

            return ['status' => 'failed', 'error' => 'O Google terminou sem devolver vídeo (provável bloqueio pelo filtro de conteúdo). Ajuste a cena e tente de novo.'];
        }

        $msg = (string) ($j['error']['message'] ?? $j['status_details'] ?? '');

        return ['status' => 'failed', 'error' => 'A geração do vídeo falhou (' . $status . ')' . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : '') . '.'];
    }

    private static function mensagemErro(int $code, ?array $j, string $err): string
    {
        if ($err !== '') {
            return 'Sem resposta do Google (' . $err . ')';
        }
        $msg = (string) ($j['error']['message'] ?? 'HTTP ' . $code);
        error_log('[AquaIOT] ig_video_ai HTTP ' . $code . ': ' . mb_substr($msg, 0, 300));
        if ($code === 429 && str_contains($msg, 'free_tier')) {
            return 'A chave do Google está no plano gratuito, que não gera vídeo. Ative o faturamento no AI Studio.';
        }
        if ($code === 429) {
            return 'Limite de uso do Google atingido. Tente de novo em alguns minutos.';
        }

        return 'Google recusou a geração: ' . mb_substr($msg, 0, 200);
    }

    // ── Andamento no histórico do post ───────────────────────────────────────────

    /**
     * Última geração do post: null (nenhuma) ou o evento mais recente com o payload.
     *
     * @return array{evento: string, payload: array<string, mixed>, criado_em: string}|null
     */
    public static function ultimaGeracao(int $postId): ?array
    {
        $st = db()->prepare("SELECT evento, payload_json, criado_em FROM ig_post_log
            WHERE post_id = ? AND evento IN ('video_ia_iniciado','video_ia_pronto','video_ia_falhou')
            ORDER BY id DESC LIMIT 1");
        $st->execute([$postId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (! $r) {
            return null;
        }

        return ['evento' => (string) $r['evento'], 'payload' => (array) json_decode((string) $r['payload_json'], true), 'criado_em' => (string) $r['criado_em']];
    }

    public static function emAndamento(int $postId): ?array
    {
        $u = self::ultimaGeracao($postId);
        if (! $u || $u['evento'] !== 'video_ia_iniciado') {
            return null;
        }
        if (strtotime($u['criado_em']) < time() - self::EXPIRA_SEG) {
            IgPostService::igLog($postId, 'video_ia_falhou', ['id' => $u['payload']['id'] ?? null, 'erro' => 'expirou']);

            return null;
        }

        return $u;
    }

    // ── Marca no vídeo (ffmpeg) ──────────────────────────────────────────────────

    /**
     * O pool PHP do site tem open_basedir sem /usr/bin (is_executable daria falso), mas
     * proc_open não depende dele: testa rodando o ffprobe uma vez.
     */
    public static function ffmpegDisponivel(): bool
    {
        static $ok = null;
        if ($ok === null) {
            $ok = function_exists('proc_open') && self::run(['/usr/bin/ffprobe', '-version'], 10)['code'] === 0;
        }

        return $ok;
    }

    /** Pasta temporária dentro do open_basedir (upload_tmp_dir do pool), senão a do sistema. */
    private static function tmpDir(): string
    {
        $base = (string) ini_get('upload_tmp_dir');
        if ($base === '' || ! @is_dir($base) || ! @is_writable($base)) {
            $base = sys_get_temp_dir();
        }

        return rtrim($base, '/');
    }

    /** @return array{0:int,1:int,2:float} largura, altura, duração */
    public static function dimensoes(string $mp4Path): array
    {
        $out = self::run(['/usr/bin/ffprobe', '-v', 'error', '-select_streams', 'v:0',
            '-show_entries', 'stream=width,height:format=duration', '-of', 'json', $mp4Path]);
        $j = json_decode($out['stdout'], true);

        return [
            (int) ($j['streams'][0]['width'] ?? 0),
            (int) ($j['streams'][0]['height'] ?? 0),
            (float) ($j['format']['duration'] ?? 0),
        ];
    }

    /**
     * Aplica título (início) e tela final (logo + site). Sem ffmpeg ou se falhar, devolve o original.
     */
    public static function aplicarMarca(string $mp4, string $titulo): string
    {
        if (! self::ffmpegDisponivel()) {
            return $mp4;
        }
        $tmp = self::tmpDir() . '/igv_' . bin2hex(random_bytes(6));
        @mkdir($tmp, 0700);
        try {
            file_put_contents("$tmp/in.mp4", $mp4);
            [$w, $h, $dur] = self::dimensoes("$tmp/in.mp4");
            if ($w < 100 || $h < 100 || $dur < 3) {
                return $mp4;
            }
            $titulo = IgImageAi::limparTitulo($titulo);
            $inputs = ['-i', "$tmp/in.mp4"];
            $filters = [];
            $last = '[0:v]';
            $n = 1;
            if ($titulo !== '') {
                imagepng(self::quadroTitulo($w, $h, $titulo), "$tmp/titulo.png");
                $inputs = array_merge($inputs, ['-loop', '1', '-t', (string) $dur, '-i', "$tmp/titulo.png"]);
                $filters[] = "[$n:v]format=rgba,fade=in:st=0.2:d=0.4:alpha=1,fade=out:st=3.0:d=0.5:alpha=1[t]";
                $filters[] = "{$last}[t]overlay=0:0:shortest=1[v$n]";
                $last = "[v$n]";
                $n++;
            }
            $fim = max(0.5, $dur - 2.2);
            imagepng(self::quadroFinal($w, $h), "$tmp/final.png");
            $inputs = array_merge($inputs, ['-loop', '1', '-t', (string) $dur, '-i', "$tmp/final.png"]);
            $filters[] = "[$n:v]format=rgba,fade=in:st=" . round($fim, 2) . ":d=0.5:alpha=1[f]";
            $filters[] = "{$last}[f]overlay=0:0:shortest=1,format=yuv420p[out]";

            $cmd = array_merge(['/usr/bin/ffmpeg', '-v', 'error', '-y'], $inputs, [
                '-filter_complex', implode(';', $filters),
                '-map', '[out]', '-map', '0:a?',
                '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20',
                '-c:a', 'aac', '-b:a', '128k',
                '-movflags', '+faststart',
                "$tmp/out.mp4",
            ]);
            $r = self::run($cmd, 120);
            if ($r['code'] !== 0 || ! is_file("$tmp/out.mp4") || filesize("$tmp/out.mp4") < 1000) {
                error_log('[AquaIOT] ig_video_ai ffmpeg: ' . mb_substr($r['stderr'], 0, 500));

                return $mp4;
            }

            return (string) file_get_contents("$tmp/out.mp4");
        } finally {
            foreach (glob("$tmp/*") ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tmp);
        }
    }

    /** Título na área segura do Reels (acima do meio, longe da legenda e dos botões). */
    public static function quadroTitulo(int $w, int $h, string $titulo): \GdImage
    {
        $img = self::transparente($w, $h);
        $font = __DIR__ . '/fonts/Montserrat-ExtraBold.ttf';
        $pad = (int) round($w * 0.08);
        $size = (int) round($w * 0.072);
        $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $w - 2 * $pad);
        while (count($lines) > 3 && $size > 20) {
            $size -= 2;
            $lines = IgImageAi::quebrarLinhas($titulo, $font, $size, $w - 2 * $pad);
        }
        $lineH = (int) round($size * 1.22);
        $boxTop = (int) round($h * 0.20);
        $boxH = count($lines) * $lineH + (int) round($size * 1.75);
        // Faixa azul-marinho translúcida atrás do título.
        imagefilledrectangle($img, 0, $boxTop, $w, $boxTop + $boxH, imagecolorallocatealpha($img, 11, 26, 46, 40));
        imagefilledrectangle($img, $pad, $boxTop + (int) round($size * 0.35), $pad + (int) round($w * 0.09), $boxTop + (int) round($size * 0.35) + max(4, (int) round($w * 0.007)), imagecolorallocate($img, 0, 212, 255));
        // Espaço entre a barra e o topo das letras acentuadas (Á, Ê…).
        $y = $boxTop + (int) round($size * 0.95) + $size;
        $white = imagecolorallocate($img, 240, 244, 255);
        foreach ($lines as $line) {
            imagettftext($img, $size, 0, $pad, $y, $white, $font, $line);
            $y += $lineH;
        }

        return $img;
    }

    /** Tela final: fundo azul-marinho, logo, AquaIOT e site. */
    public static function quadroFinal(int $w, int $h): \GdImage
    {
        $img = self::transparente($w, $h);
        imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocatealpha($img, 11, 26, 46, 18));
        $logoSize = (int) round($w * 0.26);
        $cx = (int) ($w / 2);
        $top = (int) round($h * 0.36);
        $logo = @imagecreatefrompng(dirname(__DIR__, 2) . '/icons/icon-512.png');
        if ($logo) {
            imagecopyresampled($img, $logo, $cx - (int) ($logoSize / 2), $top, 0, 0, $logoSize, $logoSize, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
        }
        $bold = __DIR__ . '/fonts/Montserrat-ExtraBold.ttf';
        $semi = __DIR__ . '/fonts/Montserrat-SemiBold.ttf';
        $s1 = (int) round($w * 0.085);
        $s2 = (int) round($w * 0.042);
        $y = $top + $logoSize + (int) round($s1 * 1.7);
        imagettftext($img, $s1, 0, $cx - (int) (IgImageAi::larguraTexto('AquaIOT', $bold, $s1) / 2), $y, imagecolorallocate($img, 240, 244, 255), $bold, 'AquaIOT');
        $y += (int) round($s2 * 2.2);
        imagettftext($img, $s2, 0, $cx - (int) (IgImageAi::larguraTexto('aquaiot.com.br', $semi, $s2) / 2), $y, imagecolorallocate($img, 0, 212, 255), $semi, 'aquaiot.com.br');

        return $img;
    }

    private static function transparente(int $w, int $h): \GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);

        return $img;
    }

    /** @param list<string> $cmd  @return array{code:int, stdout:string, stderr:string} */
    private static function run(array $cmd, int $timeout = 30): array
    {
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($p)) {
            return ['code' => -1, 'stdout' => '', 'stderr' => 'proc_open falhou'];
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = $errOut = '';
        $start = time();
        while (true) {
            $out .= (string) stream_get_contents($pipes[1]);
            $errOut .= (string) stream_get_contents($pipes[2]);
            $s = proc_get_status($p);
            if (! $s['running']) {
                $out .= (string) stream_get_contents($pipes[1]);
                $errOut .= (string) stream_get_contents($pipes[2]);
                break;
            }
            if (time() - $start > $timeout) {
                proc_terminate($p, 9);
                $errOut .= ' [timeout]';
                break;
            }
            usleep(100000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($p);

        return ['code' => $s['exitcode'] ?? -1, 'stdout' => $out, 'stderr' => $errOut];
    }

    // ── Candidatas ───────────────────────────────────────────────────────────────

    public static function salvarCandidata(int $postId, string $mp4): string
    {
        $dir = IgPostService::pubIgDir();
        foreach (glob($dir . '/cand_*.mp4') ?: [] as $old) {
            if (@filemtime($old) < time() - 86400) {
                @unlink($old);
            }
        }
        $name = 'cand_' . $postId . '_' . bin2hex(random_bytes(8)) . '.mp4';
        if (file_put_contents($dir . '/' . $name, $mp4) === false) {
            throw new RuntimeException('Falha ao guardar o vídeo gerado');
        }

        return $name;
    }

    public static function candidataValida(int $postId, string $name): bool
    {
        return preg_match('/^cand_' . $postId . '_[a-f0-9]{16}\.mp4$/', $name) === 1
            && is_file(IgPostService::pubIgDir() . '/' . $name);
    }

    public static function promover(int $postId, string $name): string
    {
        $dir = IgPostService::pubIgDir();
        $final = $postId . '_ria' . bin2hex(random_bytes(7)) . '.mp4';
        if (! rename($dir . '/' . $name, $dir . '/' . $final)) {
            throw new RuntimeException('Falha ao aplicar o vídeo');
        }

        return $final;
    }
}
