<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/ClaudeAnthropicHttp.php';
require_once dirname(__DIR__) . '/ClaudeJsonParser.php';
require_once dirname(__DIR__) . '/Instagram/InstagramContentGenerator.php';
/*
 * Raiz do site (pasta com public/blog, includes e image). Produção: aquaiot-v2 fica em public_html/;
 * homolog: em public_html/public/ (onde includes e image são links para a produção — não usar).
 */
if (! defined('AQUAIOT_SITE_ROOT')) {
    define('AQUAIOT_SITE_ROOT', is_dir(dirname(__DIR__, 3) . '/public/blog') ? dirname(__DIR__, 3) : dirname(__DIR__, 4));
}
require_once AQUAIOT_SITE_ROOT . '/includes/blog_sitemap.php';

class BlogContentGenerator
{
    /** @var array<string, string> */
    public const TOM_PRESETS = InstagramContentGenerator::TOM_PRESETS;

    /** @var list<string> */
    private const VARIACAO_ANGULOS = [
        'Ângulo: educativo para síndicos — problema, impacto e solução prática.',
        'Ângulo: assembleia e rateio — conflitos, dados e transparência para moradores.',
        'Ângulo: tecnologia e monitoramento — como IoT/AquaIOT ajuda sem exagerar promessas.',
    ];

    /**
     * Gera 3 variações em chamadas separadas (evita JSON truncado).
     *
     * @return array{ok:bool,sugestoes?:list<array<string,mixed>>,error?:string}
     */
    public static function gerar(
        string $briefing,
        ?string $tomExtra = null,
        ?string $publico = null,
        ?string $cta = null
    ): array {
        $briefing = trim($briefing);
        if ($briefing === '') {
            return ['ok' => false, 'error' => 'Briefing vazio'];
        }

        $out = [];
        $errors = [];
        for ($i = 0; $i < 3; $i++) {
            $one = self::gerarVariacao(
                $briefing,
                $tomExtra,
                $publico,
                $cta,
                $i + 1,
                self::VARIACAO_ANGULOS[$i] ?? ''
            );
            if ($one['ok'] && ! empty($one['sugestao'])) {
                $out[] = $one['sugestao'];
                continue;
            }
            $errors[] = $one['error'] ?? ('Variação ' . ($i + 1) . ' falhou');
        }

        if ($out === []) {
            return ['ok' => false, 'error' => $errors[0] ?? 'Falha na IA'];
        }

        return ['ok' => true, 'sugestoes' => $out];
    }

    /**
     * @return array{ok:bool,sugestao?:array<string,mixed>,error?:string}
     */
    public static function gerarVariacao(
        string $briefing,
        ?string $tomExtra,
        ?string $publico,
        ?string $cta,
        int $numero,
        string $anguloExtra = ''
    ): array {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }

        $tom = InstagramContentGenerator::resolverTom($tomExtra);
        $publico = trim((string) $publico);
        $cta     = trim((string) $cta);

        $ctx = '';
        if ($publico !== '') {
            $ctx .= ' Público-alvo: ' . $publico . '.';
        }
        if ($cta !== '') {
            $ctx .= ' CTA no final do artigo (parágrafo de fechamento): ' . $cta . '.';
        }
        if ($anguloExtra !== '') {
            $ctx .= ' ' . $anguloExtra;
        }

        $existentes = self::artigosExistentes();
        $listaExistentes = implode("\n", array_map(static fn(array $a): string => '/blog/' . $a['slug'] . '/ — ' . $a['title'], $existentes));

        $prompt = 'Você é redator SEO da AquaIOT (monitoramento de água e IoT para condomínios). '
            . 'Variação ' . $numero . ' de 3 — título e abordagem DIFERENTES das outras variações. '
            . 'Tom: ' . $tom . '.' . $ctx . ' '
            . 'Entregue o artigo chamando a ferramenta salvar_artigo (não escreva o artigo fora dela). '
            . 'Regras: português do Brasil; slug minúsculas com hífens sem acentos, curto (3 a 6 palavras, só a palavra-chave); '
            . 'meta_desc de 140 a 158 chars com a palavra-chave e um benefício claro; titulo até 60 chars (não é cortado no Google) '
            . 'com a palavra-chave principal no início; '
            . 'escolha UMA palavra-chave principal que síndicos e administradoras realmente buscam no Google '
            . '(ex.: "individualização de água em condomínio", "vazamento oculto em condomínio") e use-a no título, '
            . 'na primeira frase, em pelo menos um h2 e no slug, sem repetir de forma forçada; '
            . 'corpo_html: HTML simples (<p>, <h2>, <h3>, <ul><li>, <strong>, <a>), 900–1200 palavras, 4–6 seções h2 em forma de pergunta ou benefício, '
            . 'parágrafos curtos, ao menos uma lista e um exemplo numérico apresentado como hipotético, sem citar preços; '
            . ($listaExistentes !== ''
                ? 'Artigos JÁ publicados no blog (endereço — título):' . "\n" . $listaExistentes . "\n"
                  . 'NÃO repita o tema principal de nenhum deles (escolha outro ângulo ou outra palavra-chave). '
                  . 'Inclua de 2 a 3 links internos no corpo para os artigos mais relacionados, com <a href="/blog/slug/">texto âncora descritivo</a> '
                  . '(nunca "clique aqui"), usando só endereços da lista. '
                : '')
            . 'Inclua no corpo um link para a página de solução mais ligada ao assunto, com texto âncora descritivo. Opções: '
            . '/solucoes/individualizacao-de-agua-em-condominio/, /solucoes/medidor-de-agua-individual-nb-iot/, /solucoes/monitoramento-de-reservatorio/, '
            . '/solucoes/monitoramento-de-bombas-dagua/, /solucoes/analise-de-conta-de-agua-com-ia/. '
            . 'Inclua um link para a página inicial <a href="/">AquaIOT</a> no parágrafo final. '
            . 'faq: 3 perguntas que as pessoas digitam no Google, com respostas diretas de 2 a 3 frases; '
            . 'menção natural à AquaIOT; sem preços inventados; sem <h1>. Briefing: ' . $briefing;

        // Resposta estruturada por ferramenta: o HTML do corpo (com aspas nos links) não quebra mais o JSON.
        $payload = [
            'model'       => 'claude-sonnet-4-6',
            'max_tokens'  => 8000,
            'tools'       => [self::ferramentaArtigo()],
            'tool_choice' => ['type' => 'tool', 'name' => 'salvar_artigo'],
            'messages'    => [[
                'role'    => 'user',
                'content' => [['type' => 'text', 'text' => $prompt]],
            ]],
        ];

        $headers = [
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'content-type: application/json',
        ];

        $r = aquaiot_anthropic_post_messages($payload, $headers, 120, 'blog_content_generator');
        if ($r['err'] !== '' || $r['code'] !== 200) {
            return ['ok' => false, 'error' => 'Falha na IA (HTTP ' . $r['code'] . ')'];
        }

        $resp = json_decode((string) $r['raw'], true);
        $stop = (string) ($resp['stop_reason'] ?? '');
        $json = null;
        foreach ((array) ($resp['content'] ?? []) as $bloco) {
            if (($bloco['type'] ?? '') === 'tool_use' && ($bloco['name'] ?? '') === 'salvar_artigo' && is_array($bloco['input'] ?? null)) {
                $json = $bloco['input'];
                break;
            }
        }
        if ($json === null) {
            // Resposta antiga em texto (sem a ferramenta): tenta o leitor de JSON.
            $json = aquaiot_claude_json_from_assistant_text(aquaiot_claude_first_content_text((string) $r['raw']));
        }
        if (! is_array($json) || $stop === 'max_tokens') {
            error_log('[blog_content_generator] resposta inválida var=' . $numero . ' stop=' . $stop);
            return ['ok' => false, 'error' => $stop === 'max_tokens'
                ? 'A IA não terminou o artigo (limite de tamanho). Tente de novo.'
                : 'Formato de resposta da IA inválido (variação ' . $numero . ')'];
        }

        $item = self::sanitizeSugestao($json);
        if ($item === null) {
            return ['ok' => false, 'error' => 'Sugestão ' . $numero . ' incompleta'];
        }

        return ['ok' => true, 'sugestao' => $item];
    }

    /**
     * Chamada curta à IA com resposta obrigatória por uma ferramenta.
     *
     * @return array{ok:bool,dados?:array<string,mixed>,error?:string}
     */
    public static function chamarFerramenta(string $prompt, array $ferramenta, int $maxTokens, string $rotulo): array
    {
        $apiKey = CLAUDE_API_KEY;
        if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
            return ['ok' => false, 'error' => 'Claude API key não configurada'];
        }
        $r = aquaiot_anthropic_post_messages([
            'model'       => 'claude-sonnet-4-6',
            'max_tokens'  => $maxTokens,
            'tools'       => [$ferramenta],
            'tool_choice' => ['type' => 'tool', 'name' => $ferramenta['name']],
            'messages'    => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
        ], ['x-api-key: ' . $apiKey, 'anthropic-version: 2023-06-01', 'content-type: application/json'], 120, $rotulo);
        if ($r['err'] !== '' || $r['code'] !== 200) {
            return ['ok' => false, 'error' => 'Falha na IA (HTTP ' . $r['code'] . ')'];
        }
        $resp = json_decode((string) $r['raw'], true);
        if (($resp['stop_reason'] ?? '') === 'max_tokens') {
            return ['ok' => false, 'error' => 'A IA não terminou a resposta (limite de tamanho)'];
        }
        foreach ((array) ($resp['content'] ?? []) as $bloco) {
            if (($bloco['type'] ?? '') === 'tool_use' && is_array($bloco['input'] ?? null)) {
                return ['ok' => true, 'dados' => $bloco['input']];
            }
        }

        return ['ok' => false, 'error' => 'Formato de resposta da IA inválido'];
    }

    /**
     * Artigo do blog (publicado ou esperando aprovação) que já responde a mesma busca do briefing, ou null.
     * Se a verificação falhar devolve null: ela só evita repetição, não pode travar o painel.
     *
     * @return array{endereco:string,titulo:string,motivo:string}|null
     */
    public static function temaRepetido(string $briefing, int $excluirId = 0): ?array
    {
        $artigos = [];
        foreach (self::artigosExistentes() as $a) {
            $artigos['/blog/' . $a['slug'] . '/'] = $a['title'];
        }
        $st = db()->prepare("SELECT id, titulo FROM blog_posts WHERE estado IN ('em_revisao','aprovado') AND titulo IS NOT NULL AND id != ?");
        $st->execute([$excluirId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $artigos['rascunho-' . $p['id']] = $p['titulo'] . ' (esperando aprovação)';
        }
        if ($artigos === []) {
            return null;
        }
        $lista = implode("\n", array_map(static fn ($k, $t): string => $k . ' — ' . $t, array_keys($artigos), $artigos));
        $r = self::chamarFerramenta(
            'Artigos do blog da AquaIOT (endereço — título):' . "\n" . $lista . "\n\n"
            . 'Pauta proposta para um artigo novo:' . "\n<pauta>\n" . $briefing . "\n</pauta>\n\n"
            . 'A pauta repete algum artigo da lista? Repete quando a pessoa faria praticamente a MESMA busca no Google e um dos artigos já responderia. '
            . 'Assunto vizinho com outra dúvida principal NÃO é repetição (ex.: "limpeza da caixa d\'água" e "monitorar a caixa d\'água" são diferentes). '
            . 'Responda pela ferramenta registrar_analise.',
            [
                'name' => 'registrar_analise',
                'description' => 'Registra se a pauta repete um artigo existente.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'motivo' => ['type' => 'string', 'description' => 'Uma frase curta'],
                        'repetido' => ['type' => 'boolean'],
                        'endereco' => ['type' => 'string', 'description' => 'Endereço do artigo repetido, igual ao da lista; vazio se não repete'],
                    ],
                    'required' => ['motivo', 'repetido', 'endereco'],
                    'additionalProperties' => false,
                ],
            ],
            400,
            'blog_tema_repetido'
        );
        if (! $r['ok']) {
            error_log('[blog_tema_repetido] ' . $r['error']);

            return null;
        }
        $end = (string) ($r['dados']['endereco'] ?? '');

        return ! empty($r['dados']['repetido']) && isset($artigos[$end])
            ? ['endereco' => $end, 'titulo' => (string) $artigos[$end], 'motivo' => (string) ($r['dados']['motivo'] ?? '')]
            : null;
    }

    /** Ferramenta que recebe o artigo pronto (campos validados pelo esquema). */
    private static function ferramentaArtigo(): array
    {
        $txt = static fn (string $d): array => ['type' => 'string', 'description' => $d];

        return [
            'name' => 'salvar_artigo',
            'description' => 'Salva o artigo do blog da AquaIOT pronto para revisão e publicação.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'titulo' => $txt('Título até 60 caracteres, com a palavra-chave no início'),
                    'slug' => $txt('Slug curto em minúsculas com hífens, sem acentos'),
                    'meta_desc' => $txt('Meta description de 140 a 158 caracteres'),
                    'emoji' => $txt('Um emoji que represente o assunto'),
                    'readtime' => $txt('Tempo de leitura, ex.: "6 min"'),
                    'corpo_html' => $txt('Corpo do artigo em HTML simples (p, h2, h3, ul, li, strong, a), sem h1'),
                    'faq' => [
                        'type' => 'array',
                        'description' => '3 perguntas frequentes com respostas diretas',
                        'items' => [
                            'type' => 'object',
                            'properties' => ['q' => $txt('Pergunta'), 'a' => $txt('Resposta de 2 a 3 frases')],
                            'required' => ['q', 'a'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['titulo', 'slug', 'meta_desc', 'emoji', 'readtime', 'corpo_html', 'faq'],
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * Artigos publicados no site (pastas em public/blog), para links internos e para não repetir temas.
     *
     * @return list<array{slug:string,title:string}>
     */
    public static function artigosExistentes(): array
    {
        $out = [];
        foreach (aquaiot_blog_sitemap_entries(AQUAIOT_SITE_ROOT . '/public/blog') as $e) {
            if (! preg_match('#^/blog/([a-z0-9-]+)/$#', $e['path'], $m)) {
                continue;
            }
            $src = @file_get_contents(AQUAIOT_SITE_ROOT . '/public/blog/' . $m[1] . '/index.php', false, null, 0, 4000);
            $title = is_string($src) && preg_match("/'title'\s*=>\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $t)
                ? str_replace(["\\'", '\\\\'], ["'", '\\'], $t[1]) : str_replace('-', ' ', $m[1]);
            $out[] = ['slug' => $m[1], 'title' => $title];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $s
     * @return array<string,mixed>|null
     */
    public static function sanitizeSugestao(array $s): ?array
    {
        $titulo = self::sanitizeText((string) ($s['titulo'] ?? ''), 255);
        $slug   = self::slugify((string) ($s['slug'] ?? $titulo));
        $meta   = self::sanitizeText((string) ($s['meta_desc'] ?? ''), 320);
        $html   = self::sanitizeLinks(self::sanitizeHtml((string) ($s['corpo_html'] ?? '')));
        if ($titulo === '' || $slug === '' || $html === '') {
            return null;
        }
        $emoji = mb_substr(trim((string) ($s['emoji'] ?? '💧')), 0, 4);
        if ($emoji === '') {
            $emoji = '💧';
        }
        $readtime = self::sanitizeText((string) ($s['readtime'] ?? ''), 16);
        if ($readtime === '') {
            $readtime = self::estimateReadtime($html);
        }
        $faq = self::sanitizeFaq($s['faq'] ?? null);

        return [
            'titulo'     => $titulo,
            'slug'       => $slug,
            'meta_desc'  => $meta !== '' ? $meta : mb_substr(strip_tags($html), 0, 160),
            'emoji'      => $emoji,
            'readtime'   => $readtime,
            'corpo_html' => $html,
            'faq'        => $faq,
        ];
    }

    /**
     * Links internos: mantém só href relativos do próprio site (/blog/..., /solucoes/... ou /) e remove atributos estranhos.
     */
    public static function sanitizeLinks(string $html): string
    {
        return preg_replace_callback('/<a\b[^>]*>/i', static function (array $m): string {
            if (preg_match('/href\s*=\s*["\']([^"\']*)["\']/i', $m[0], $h) && preg_match('#^/((?:blog|solucoes)/[a-z0-9-]+/)?$#', $h[1])) {
                return '<a href="' . $h[1] . '">';
            }

            return '<a>';
        }, $html) ?? $html;
    }

    public static function slugify(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        $text = mb_strtolower($text, 'UTF-8');
        $map  = ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n'];
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return mb_substr($text, 0, 100);
    }

    public static function sanitizeText(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return mb_substr($text, 0, $max);
    }

    public static function sanitizeHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $html = strip_tags($html, '<p><h2><h3><ul><ol><li><strong><em><a><div><br>');
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $html) ?? $html;

        return trim($html);
    }

    /**
     * @param mixed $faq
     * @return list<array{q:string,a:string}>
     */
    public static function sanitizeFaq($faq): array
    {
        if (! is_array($faq)) {
            return [];
        }
        $out = [];
        foreach ($faq as $item) {
            if (! is_array($item)) {
                continue;
            }
            $q = self::sanitizeText((string) ($item['q'] ?? $item['pergunta'] ?? ''), 300);
            $a = self::sanitizeText((string) ($item['a'] ?? $item['resposta'] ?? ''), 800);
            if ($q !== '' && $a !== '') {
                $out[] = ['q' => $q, 'a' => $a];
            }
        }

        return array_slice($out, 0, 5);
    }

    public static function estimateReadtime(string $html): string
    {
        $words = str_word_count(strip_tags($html));
        $min   = max(3, (int) ceil($words / 200));

        return $min . ' min';
    }

    public static function formatDatePt(string $dateYmd): string
    {
        $months = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ];
        $ts = strtotime($dateYmd);
        if (! $ts) {
            return $dateYmd;
        }
        $d = (int) date('j', $ts);
        $m = (int) date('n', $ts);
        $y = date('Y', $ts);

        return $d . ' de ' . ($months[$m] ?? '') . ' de ' . $y;
    }
}
