<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/ClaudeAnthropicHttp.php';
require_once dirname(__DIR__) . '/ClaudeJsonParser.php';

class InstagramContentGenerator
{
    public const MAX_CAPTION = 2200;
    public const MAX_HASHTAGS = 30;

    /**
     * @return array{ok:bool,sugestoes?:list<array{legenda:string,hashtags:string}>,error?:string}
     */
    public static function gerar(string $briefing, ?string $tomExtra = null): array
    {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }

        $briefing = trim($briefing);
        if ($briefing === '') {
            return ['ok' => false, 'error' => 'Briefing vazio'];
        }

        $tom = $tomExtra ?: 'profissional, acessível, foco em gestão inteligente de água e tecnologia AquaIOT para condomínios';
        $prompt = 'Você é redator de marketing da AquaIOT (monitoramento de água e IoT para condomínios). '
            . 'Com base no briefing abaixo, gere EXATAMENTE 3 variações de post para Instagram FEED (1 imagem). '
            . 'Tom: ' . $tom . '. '
            . 'Responda APENAS JSON válido no formato: '
            . '{"sugestoes":[{"legenda":"texto","hashtags":"#tag1 #tag2"}, ...]} '
            . 'Regras da LEGENDA (campo legenda — sem hashtags): '
            . 'português do Brasil; sem markdown; máximo 900 caracteres; frases curtas; '
            . 'use quebras de linha \\n para separar blocos. Estrutura obrigatória: '
            . '(1) gancho de 1–2 linhas; linha em branco; '
            . '(2) explicação em 2–3 linhas curtas; linha em branco; '
            . '(3) benefícios — um por linha, prefixo ✅ (3 a 5 itens); linha em branco; '
            . '(4) 1 linha sobre AquaIOT/monitoramento; linha em branco; '
            . '(5) CTA de 1 linha (salvar post ou comentar). '
            . 'NÃO escreva parágrafo único longo. NÃO coloque hashtags dentro de legenda. '
            . 'Hashtags: campo separado, 8–12 tags relevantes, separadas por espaço. '
            . 'Não invente promoções ou preços. Briefing: ' . $briefing;

        $payload = [
            'model'      => 'claude-sonnet-4-6',
            'max_tokens' => 2500,
            'messages'   => [[
                'role'    => 'user',
                'content' => [['type' => 'text', 'text' => $prompt]],
            ]],
        ];

        $headers = [
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'content-type: application/json',
        ];

        $r = aquaiot_anthropic_post_messages($payload, $headers, 60, 'ig_content_generator');
        if ($r['err'] !== '' || $r['code'] !== 200) {
            return ['ok' => false, 'error' => 'Falha na IA (HTTP ' . $r['code'] . ')'];
        }

        $text = aquaiot_claude_first_content_text($r['raw']);
        $json = aquaiot_claude_json_from_assistant_text($text);
        if (! is_array($json) || empty($json['sugestoes']) || ! is_array($json['sugestoes'])) {
            return ['ok' => false, 'error' => 'Formato de resposta da IA inválido'];
        }

        $out = [];
        foreach (array_slice($json['sugestoes'], 0, 3) as $s) {
            if (! is_array($s)) {
                continue;
            }
            $leg = self::sanitizeCaption((string) ($s['legenda'] ?? ''));
            $tags = self::sanitizeHashtags((string) ($s['hashtags'] ?? ''));
            if ($leg === '') {
                continue;
            }
            $out[] = ['legenda' => $leg, 'hashtags' => $tags];
        }
        if ($out === []) {
            return ['ok' => false, 'error' => 'Nenhuma sugestão utilizável'];
        }

        return ['ok' => true, 'sugestoes' => $out];
    }

    public static function sanitizeCaption(string $s): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", trim($s));
        // Hashtags pertencem ao campo hashtags, não à legenda
        $s = preg_replace('/#[\p{L}\p{N}_]+/u', '', $s) ?? $s;

        $lines = explode("\n", $s);
        $out   = [];
        $prevEmpty = false;
        foreach ($lines as $line) {
            $line = trim(preg_replace('/[ \t]+/u', ' ', $line) ?? '');
            $empty = $line === '';
            if ($empty && $prevEmpty) {
                continue;
            }
            $out[] = $line;
            $prevEmpty = $empty;
        }
        $s = trim(implode("\n", $out));
        if (mb_strlen($s) > self::MAX_CAPTION) {
            $s = mb_substr($s, 0, self::MAX_CAPTION);
        }

        return $s;
    }

    public static function sanitizeHashtags(string $s): string
    {
        preg_match_all('/#[\p{L}\p{N}_]+/u', $s, $m);
        $tags = array_slice(array_unique($m[0] ?? []), 0, 12);

        return implode(' ', $tags);
    }

    public static function montarCaptionFinal(string $legenda, ?string $hashtags): string
    {
        $leg = self::sanitizeCaption($legenda);
        $tags = self::sanitizeHashtags((string) $hashtags);
        if ($tags === '') {
            return $leg;
        }

        return rtrim($leg) . "\n\n" . $tags;
    }
}
