<?php

require_once dirname(__DIR__) . '/ClaudeAnthropicHttp.php';
require_once __DIR__ . '/IgPostService.php';
require_once __DIR__ . '/IgImageAi.php';
require_once __DIR__ . '/IgAcervo.php';

/**
 * Reels gerado por IA:
 *  1. Claude escreve a cena do vídeo (em inglês) e um título curto em português;
 *  2. Google Gemini Omni Flash gera o vídeo vertical em segundo plano (Interactions API);
 *  3. ffmpeg aplica a marca: título nos primeiros segundos, a tela real do acervo (opcional) antes do fim
 *     e a tela final com logo e site.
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

    /** Palavras por segundo da voz de narração (medido: ~2,4 p/s no gemini-3.8-flash-tts; margem de segurança). */
    public const PALAVRAS_POR_SEGUNDO = 2.1;

    /** Duração máxima da fala, deixando a tela final (2,5 s) dentro dos 15 s do vídeo. */
    public const NARRACAO_MAX_SEG = 12.5;

    /** Quanto tempo a tela real fica no vídeo, antes da tela final. */
    public const TELA_SEG = 3.0;

    /** Fim do título do início do vídeo (fade-out termina em 3,5 s). */
    private const TITULO_FIM = 3.6;

    /** A tela final (logo + site) entra 2,2 s antes do fim. */
    private const FINAL_SEG = 2.2;

    /**
     * Claude: cena do vídeo + título (+ roteiro da narração, se $narracao).
     * $catalogoTelas: telas/fotos reais do acervo; o Claude escolhe uma para o final do vídeo e a narração a apresenta.
     *
     * @return array{ok: bool, prompt?: string, titulo?: string, narracao?: string, tela_id?: ?int, error?: string}
     */
    public static function criarPrompt(string $briefing, ?string $publico, ?string $legenda, int $segundos, bool $narracao = false, ?string $catalogoTelas = null): array
    {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }
        if (trim($briefing) === '' && trim((string) $legenda) === '') {
            return ['ok' => false, 'error' => 'Informe o briefing ou a legenda antes de gerar o vídeo'];
        }

        $maxPalavras = (int) floor(self::NARRACAO_MAX_SEG * self::PALAVRAS_POR_SEGUNDO);
        $comTelas = trim((string) $catalogoTelas) !== '';
        $campos = '"prompt":"...","titulo":"..."' . ($narracao ? ',"narracao":"..."' : '') . ($comTelas ? ',"tela":id_ou_null' : '');
        $texto = 'Você é diretor de vídeo da AquaIOT (telemetria de água e medição individual para condomínios no Brasil). '
            . ($narracao
                ? 'Crie um Reels vertical de 10 a 15 segundos COM NARRAÇÃO. '
                : "Crie um Reels vertical de {$segundos} segundos. ")
            . 'Responda APENAS JSON: {' . $campos . '}. '
            . ($comTelas
                ? 'Telas e fotos REAIS da AquaIOT disponíveis (id: título — descrição (tipo)):' . "\n" . trim((string) $catalogoTelas) . "\n"
                  . 'Os últimos 3 segundos antes da tela final do vídeo mostram UMA delas, como prova real do produto. '
                  . 'Escolha a que melhor combina com o assunto e informe o id em "tela" (null se nenhuma combinar). '
                  . ($narracao
                      ? 'A narração deve terminar apresentando essa tela ou foto em uma frase curta, logo antes da chamada '
                        . '(ex.: "Olha o rateio pronto no painel." ou "Assim fica o medidor instalado."). '
                      : '')
                : '')
            . 'Campo "prompt", EM INGLÊS, para um modelo de geração de vídeo: descreva 1 a 3 planos contínuos com movimento de câmera '
            . '(dolly, travelling, close-up), ação, luz e som. Primeiro segundo forte para prender a atenção. '
            . 'Contexto brasileiro: condomínio residencial, casa de máquinas, hidrômetro, síndico ou administradora com celular ou notebook. '
            . 'Se aparecer o equipamento AquaIOT, é UM único gateway pequeno branco com um LED ciano. '
            . 'Paleta com azul-marinho profundo e acentos ciano, aparência premium. '
            . ($narracao
                ? 'Áudio do vídeo: só som ambiente e trilha eletrônica suave e BAIXA, SEM fala (a narração é gravada à parte). As imagens acompanham a narração, na mesma ordem. '
                : 'Áudio: som ambiente e trilha eletrônica suave; SEM fala, SEM narração. ')
            . 'Proibido: texto, letras, números legíveis, logotipos, marcas reais, telas com texto legível. '
            . 'Máximo 110 palavras. '
            . 'Campo "titulo", em português do Brasil: gancho de no máximo 6 palavras, sem emoji, sem hashtag, sem ponto final. '
            . ($narracao
                ? "Campo \"narracao\", em português do Brasil, para ser FALADO por um locutor: no máximo {$maxPalavras} palavras, "
                  . 'frases curtas e naturais de falar; a 1ª frase prende a atenção (dor ou pergunta); cite AquaIOT uma única vez; '
                  . 'termine com chamada curta (ex.: "Fale com a AquaIOT."). Sem emoji, sem hashtag, sem siglas difíceis de pronunciar, números por extenso. '
                : '')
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

        $out = ['ok' => true, 'prompt' => mb_substr($prompt, 0, 2000), 'titulo' => IgImageAi::limparTitulo((string) ($json['titulo'] ?? ''))];
        if ($comTelas) {
            $out['tela_id'] = is_numeric($json['tela'] ?? null) ? (int) $json['tela'] : null;
        }
        if ($narracao) {
            $out['narracao'] = self::limparNarracao((string) ($json['narracao'] ?? ''));
        }

        return $out;
    }

    public static function limparNarracao(string $t): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', strip_tags($t)) ?? '');
        $t = preg_replace('/[#*_~`]+/u', '', $t) ?? $t;

        return mb_substr($t, 0, 400);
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
     * Quando a tela real aparece: os TELA_SEG segundos antes da tela final, sem cobrir o título do início.
     * Devolve null se o vídeo é curto demais para ela (menos de 1,5 s livres).
     *
     * @return array{0: float, 1: float}|null [início, fim]
     */
    public static function janelaTela(float $dur, bool $temTitulo): ?array
    {
        $fim = $dur - self::FINAL_SEG;
        $ini = max($temTitulo ? self::TITULO_FIM : 0.5, $fim - self::TELA_SEG);

        return $fim - $ini >= 1.5 ? [round($ini, 2), round($fim, 2)] : null;
    }

    /**
     * Aplica título (início), tela real do acervo (antes do fim, opcional) e tela final (logo + site).
     * Sem ffmpeg ou se falhar, devolve o original.
     */
    public static function aplicarMarca(string $mp4, string $titulo, ?string $narracaoWav = null, ?string $narracaoTexto = null, ?int $telaId = null): string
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
            // Tela real do acervo: entra com fade nos segundos antes da tela final (a legenda fica por cima).
            $janela = $telaId ? self::janelaTela($dur, $titulo !== '') : null;
            if ($janela) {
                try {
                    imagepng(IgAcervo::quadroReels($telaId, $w, $h), "$tmp/tela.png");
                    $inputs = array_merge($inputs, ['-loop', '1', '-t', (string) $dur, '-i', "$tmp/tela.png"]);
                    $filters[] = "[$n:v]format=rgba,fade=in:st={$janela[0]}:d=0.35:alpha=1[tl]";
                    $filters[] = "{$last}[tl]overlay=0:0:shortest=1[v$n]";
                    $last = "[v$n]";
                    $n++;
                } catch (Throwable $e) {
                    error_log('[AquaIOT] ig_video_ai tela real: ' . $e->getMessage());
                }
            }
            // Narração: legenda na tela (ASS) + voz misturada ao som do vídeo, mais baixo.
            $temNarracao = $narracaoWav !== null && is_file($narracaoWav) && trim((string) $narracaoTexto) !== '';
            $audioMap = ['-map', '0:a?'];
            if ($temNarracao) {
                $narrDur = self::duracaoAudio($narracaoWav);
                file_put_contents("$tmp/leg.ass", self::legendaAss($w, $h, (string) $narracaoTexto, self::ATRASO_NARRACAO, $narrDur));
                $filters[] = "{$last}ass=$tmp/leg.ass:fontsdir=" . __DIR__ . "/fonts[vleg]";
                $last = '[vleg]';
            }
            $fim = max(0.5, $dur - self::FINAL_SEG);
            imagepng(self::quadroFinal($w, $h), "$tmp/final.png");
            $inputs = array_merge($inputs, ['-loop', '1', '-t', (string) $dur, '-i', "$tmp/final.png"]);
            $filters[] = "[$n:v]format=rgba,fade=in:st=" . round($fim, 2) . ":d=0.5:alpha=1[f]";
            $filters[] = "{$last}[f]overlay=0:0:shortest=1,format=yuv420p[out]";
            $n++;
            if ($temNarracao) {
                $inputs = array_merge($inputs, ['-i', $narracaoWav]);
                $ms = (int) round(self::ATRASO_NARRACAO * 1000);
                $filters[] = "[$n:a]adelay={$ms}|{$ms},volume=1.15,apad[vo]";
                $filters[] = self::temAudio("$tmp/in.mp4")
                    ? "[0:a]volume=0.22[bg];[bg][vo]amix=inputs=2:duration=first:dropout_transition=0:normalize=0[aout]"
                    : "[vo]atrim=0:" . round($dur, 2) . "[aout]";
                $audioMap = ['-map', '[aout]'];
            }

            $cmd = array_merge(['/usr/bin/ffmpeg', '-v', 'error', '-y'], $inputs, [
                '-filter_complex', implode(';', $filters),
                '-map', '[out]'], $audioMap, ['-t', (string) round($dur, 3),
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

    // ── Narração (voz) ───────────────────────────────────────────────────────────

    public const DEFAULT_TTS_MODEL = 'gemini-3.8-flash-tts';

    /** Vozes do Google usadas para a narração. */
    public const VOZES = ['masculina' => 'Charon', 'feminina' => 'Kore'];

    /** A fala começa um pouco depois do início do vídeo. */
    public const ATRASO_NARRACAO = 0.4;

    /** Como a voz deve pronunciar a marca (a legenda continua escrevendo AquaIOT). .env: IG_TTS_MARCA */
    public const MARCA_PRONUNCIA_PADRAO = 'Áqua I O T';

    public static function textoParaFala(string $texto): string
    {
        $pron = trim((string) ($_ENV['IG_TTS_MARCA'] ?? '')) ?: self::MARCA_PRONUNCIA_PADRAO;

        return preg_replace('/aqua\s*-?\s*iot/iu', $pron, $texto) ?? $texto;
    }

    public static function ttsModel(): string
    {
        $m = trim((string) ($_ENV['GEMINI_TTS_MODEL'] ?? ''));

        return preg_match('/^[a-z0-9.\-]+$/', $m) ? $m : self::DEFAULT_TTS_MODEL;
    }

    /** Duração do vídeo para caber a narração + a tela final (2,5 s), entre 6 e 15 s. */
    public static function duracaoParaNarracao(float $narrSeg): int
    {
        return max(6, min(15, (int) ceil($narrSeg + self::ATRASO_NARRACAO + 2.5)));
    }

    /**
     * Gera a voz da narração (WAV mono), sem silêncio nas pontas e acelerada até 1,2× se passar do limite.
     *
     * @return array{ok: bool, wav?: string, segundos?: float, error?: string}
     */
    public static function gerarNarracao(string $texto, string $voz = 'masculina'): array
    {
        $texto = self::limparNarracao($texto);
        if ($texto === '') {
            return ['ok' => false, 'error' => 'Narração vazia'];
        }
        if (! self::ffmpegDisponivel()) {
            return ['ok' => false, 'error' => 'ffmpeg indisponível no servidor'];
        }
        $nomeVoz = self::VOZES[$voz] ?? self::VOZES['masculina'];
        [$code, $j, $err] = self::http('POST', 'https://generativelanguage.googleapis.com/v1beta/models/' . self::ttsModel() . ':generateContent', [
            // Só o texto da fala: o modelo lê em voz alta qualquer instrução que vier junto.
            'contents'         => [['parts' => [['text' => self::textoParaFala($texto)]]]],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig'       => ['languageCode' => 'pt-BR', 'voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $nomeVoz]]],
            ],
        ], 90);
        if ($err !== '' || $code !== 200) {
            return ['ok' => false, 'error' => 'Voz: ' . self::mensagemErro($code, $j, $err)];
        }
        $part = $j['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
        $bytes = is_array($part) ? base64_decode((string) ($part['data'] ?? ''), true) : false;
        if (! $bytes) {
            return ['ok' => false, 'error' => 'O Google não devolveu o áudio da narração'];
        }
        $mime = strtolower((string) ($part['mimeType'] ?? ''));

        $tmp = self::tmpDir() . '/ign_' . bin2hex(random_bytes(6));
        @mkdir($tmp, 0700);
        try {
            // PCM cru (L16) vem sem cabeçalho: informa o formato ao ffmpeg.
            $in = ['-i', "$tmp/in.wav"];
            if (str_contains($mime, 'l16') || str_contains($mime, 'pcm')) {
                $rate = preg_match('/rate=(\d+)/', $mime, $m) ? $m[1] : '24000';
                $in = ['-f', 's16le', '-ar', $rate, '-ac', '1', '-i', "$tmp/in.wav"];
            }
            file_put_contents("$tmp/in.wav", $bytes);
            $semSilencio = 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse';
            $r = self::run(array_merge(['/usr/bin/ffmpeg', '-v', 'error', '-y'], $in, ['-af', $semSilencio, '-ac', '1', '-ar', '24000', "$tmp/a.wav"]), 60);
            if ($r['code'] !== 0) {
                return ['ok' => false, 'error' => 'Falha ao tratar o áudio da narração'];
            }
            $seg = self::duracaoAudio("$tmp/a.wav");
            if ($seg > self::NARRACAO_MAX_SEG) {
                $fator = $seg / self::NARRACAO_MAX_SEG;
                if ($fator > 1.2) {
                    return ['ok' => false, 'error' => sprintf('A narração ficou com %.0f s; o máximo é %.0f s. Encurte o texto.', $seg, self::NARRACAO_MAX_SEG)];
                }
                self::run(['/usr/bin/ffmpeg', '-v', 'error', '-y', '-i', "$tmp/a.wav", '-af', 'atempo=' . round($fator, 3), "$tmp/b.wav"], 60);
                rename("$tmp/b.wav", "$tmp/a.wav");
                $seg = self::duracaoAudio("$tmp/a.wav");
            }

            return ['ok' => true, 'wav' => (string) file_get_contents("$tmp/a.wav"), 'segundos' => round($seg, 2)];
        } finally {
            foreach (glob("$tmp/*") ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tmp);
        }
    }

    /** Guarda a narração até o vídeo ficar pronto (pasta fora do público). Limpa as de mais de 3 dias. */
    public static function salvarNarracao(int $postId, string $wav): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/ig_narracao';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        foreach (glob($dir . '/*.wav') ?: [] as $old) {
            if (@filemtime($old) < time() - 3 * 86400) {
                @unlink($old);
            }
        }
        $name = $postId . '_' . bin2hex(random_bytes(8)) . '.wav';
        file_put_contents($dir . '/' . $name, $wav);

        return $name;
    }

    public static function caminhoNarracao(?string $name): ?string
    {
        if ($name === null || preg_match('/^\d+_[a-f0-9]{16}\.wav$/', $name) !== 1) {
            return null;
        }
        $path = dirname(__DIR__, 2) . '/storage/ig_narracao/' . $name;

        return is_file($path) ? $path : null;
    }

    public static function duracaoAudio(string $path): float
    {
        $out = self::run(['/usr/bin/ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $path]);

        return (float) trim($out['stdout']);
    }

    private static function temAudio(string $mp4): bool
    {
        $out = self::run(['/usr/bin/ffprobe', '-v', 'error', '-select_streams', 'a', '-show_entries', 'stream=index', '-of', 'csv=p=0', $mp4]);

        return trim($out['stdout']) !== '';
    }

    /**
     * Divide a narração em blocos curtos (até 4 palavras, quebrando na pontuação).
     *
     * @return list<string>
     */
    public static function blocosLegenda(string $texto): array
    {
        $blocos = [];
        // Frases (ou trechos entre vírgulas longos) e, dentro delas, blocos equilibrados de até 4 palavras.
        foreach (preg_split('/(?<=[.!?;])\s+/u', trim($texto)) ?: [] as $frase) {
            $palavras = array_values(array_filter(preg_split('/\s+/u', $frase) ?: [], fn ($p) => $p !== ''));
            $n = count($palavras);
            if ($n === 0) {
                continue;
            }
            $partes = (int) ceil($n / 4);
            $tam = (int) ceil($n / $partes);
            for ($i = 0; $i < $n; $i += $tam) {
                $blocos[] = implode(' ', array_slice($palavras, $i, $tam));
            }
        }

        return $blocos;
    }

    /** Legenda ASS sincronizada pela proporção de letras de cada bloco ao longo da fala. */
    public static function legendaAss(int $w, int $h, string $texto, float $inicio, float $duracao): string
    {
        $blocos = self::blocosLegenda($texto);
        $pesos = array_map(fn ($b) => mb_strlen($b) + 3, $blocos);
        $total = max(1, array_sum($pesos));
        $fs = (int) round($w * 0.074);
        $mv = (int) round($h * 0.27);
        $ass = "[Script Info]\nScriptType: v4.00+\nPlayResX: $w\nPlayResY: $h\nWrapStyle: 0\n\n"
            . "[V4+ Styles]\nFormat: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n"
            . "Style: Leg,Montserrat ExtraBold,$fs,&H00FFFFFF,&H00FFFFFF,&H332E1A0B,&H00000000,0,0,0,0,100,100,0,0,3," . max(6, (int) round($fs * 0.28)) . ",0,2,40,40,$mv,1\n\n"
            . "[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n";
        $t = $inicio;
        foreach ($blocos as $i => $b) {
            $d = $duracao * $pesos[$i] / $total;
            $txt = str_replace(['\\', '{', '}'], ['', '(', ')'], $b);
            $ass .= 'Dialogue: 0,' . self::tempoAss($t) . ',' . self::tempoAss($t + $d) . ",Leg,,0,0,0,,$txt\n";
            $t += $d;
        }

        return $ass;
    }

    private static function tempoAss(float $s): string
    {
        $cs = (int) round($s * 100);

        return sprintf('%d:%02d:%02d.%02d', intdiv($cs, 360000), intdiv($cs, 6000) % 60, intdiv($cs, 100) % 60, $cs % 100);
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
