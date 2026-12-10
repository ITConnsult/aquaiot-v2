<?php
declare(strict_types=1);

require_once __DIR__ . '/BlogContentGenerator.php';
require_once __DIR__ . '/BlogPostService.php';

/**
 * Melhoria mensal de um artigo que já aparece no Google (1º horário do piloto do blog).
 *
 * Em vez de escrever outro artigo sobre o mesmo assunto (que concorreria com o primeiro), escolhe a
 * página com mais impressões que ainda não foi revisada e manda por e-mail: título e descrição novos,
 * seções para acrescentar e o que só a AquaIOT pode incluir. Nada é alterado no site sozinho.
 */
class BlogMelhoria
{
    /** Uma página só volta a ser sugerida depois desse prazo (tempo de o Google mostrar o efeito). */
    public const INTERVALO_DIAS = 120;

    public const MIN_IMPRESSOES = 20;

    private const MAX_TENTATIVAS = 3;

    public static function ensureSchema(): void
    {
        db()->exec("CREATE TABLE IF NOT EXISTS blog_melhorias (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quando DATETIME NULL,
            pagina VARCHAR(190) NULL,
            estado VARCHAR(12) NOT NULL DEFAULT 'falha',
            tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
            sugestao_json MEDIUMTEXT NULL,
            erro_msg VARCHAR(500) NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_quando (quando),
            KEY ix_pagina (pagina)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /** @return list<string> páginas revisadas (pelo piloto ou à mão) dentro do intervalo */
    public static function paginasRecentes(): array
    {
        return db()->query("SELECT DISTINCT pagina FROM blog_melhorias WHERE pagina IS NOT NULL AND estado IN ('enviada','manual')
            AND criado_em > NOW() - INTERVAL " . self::INTERVALO_DIAS . ' DAY')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Página do blog/soluções com mais impressões que não foi revisada há pouco tempo e não virou 301.
     *
     * @param  list<array{chave:string,cliques:int,impressoes:int,posicao:float}> $linhas Search Console, por página
     * @param  list<string> $recentes
     * @return array{pagina:string,cliques:int,impressoes:int,posicao:float}|null
     */
    public static function escolher(array $linhas, array $recentes, ?string $raizPublica = null): ?array
    {
        $raizPublica ??= AQUAIOT_SITE_ROOT . '/public';
        usort($linhas, static fn ($a, $b) => $b['impressoes'] <=> $a['impressoes']);
        foreach ($linhas as $l) {
            if (! preg_match('#^https://aquaiot\.com\.br(/(?:blog|solucoes)/[a-z0-9-]+/)$#', $l['chave'], $m) || $l['impressoes'] < self::MIN_IMPRESSOES) {
                continue;
            }
            $arquivo = $raizPublica . $m[1] . 'index.php';
            if (in_array($m[1], $recentes, true) || ! is_file($arquivo) || aquaiot_blog_is_redirect($arquivo)) {
                continue;
            }

            return ['pagina' => $m[1], 'cliques' => $l['cliques'], 'impressoes' => $l['impressoes'], 'posicao' => $l['posicao']];
        }

        return null;
    }

    /**
     * Título, descrição e texto atuais da página, lidos do arquivo.
     *
     * @return array{titulo:string,descricao:string,texto:string}
     */
    public static function lerPagina(string $arquivo): array
    {
        $src = (string) file_get_contents($arquivo);
        $corpo = preg_replace('/<\?(?:php|=).*?\?>/s', ' ', $src) ?? '';
        $corpo = preg_replace('/<\?php.*$/s', ' ', $corpo) ?? '';
        $corpo = preg_replace('#<h([23])[^>]*>(.*?)</h\1>#is', "\n## $2\n", $corpo) ?? '';
        $texto = html_entity_decode(strip_tags($corpo), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'titulo'    => BlogPostService::extractArticleMetaField($src, 'seo_title') ?? BlogPostService::extractArticleMetaField($src, 'title') ?? '',
            'descricao' => BlogPostService::extractArticleMetaField($src, 'description') ?? '',
            'texto'     => trim(preg_replace('/[ \t]+/', ' ', preg_replace('/\s*\n\s*/', "\n", $texto) ?? '') ?? ''),
        ];
    }

    /**
     * Prepara e envia a melhoria do horário (uma por horário; falha tenta de novo até 3 vezes).
     *
     * @param  callable(string,int,array,int):array $searchConsole
     * @param  callable(string,string):bool $enviar assunto e HTML
     * @return array{ok:bool,ja_existia?:bool,error?:string}
     */
    public static function prepararSlot(DateTimeImmutable $quando, callable $searchConsole, callable $enviar, ?callable $log = null): array
    {
        $log ??= static function (string $m): void {};
        self::ensureSchema();
        $pdo = db();
        $q = $quando->format('Y-m-d H:i:s');
        $st = $pdo->prepare('SELECT estado, tentativas FROM blog_melhorias WHERE quando=?');
        $st->execute([$q]);
        $atual = $st->fetch(PDO::FETCH_ASSOC) ?: ['estado' => '', 'tentativas' => 0];
        if (in_array($atual['estado'], ['enviada', 'nada'], true) || (int) $atual['tentativas'] >= self::MAX_TENTATIVAS) {
            return ['ok' => true, 'ja_existia' => true];
        }
        $gravar = static function (string $estado, ?string $pagina, ?array $sug, ?string $erro) use ($pdo, $q): void {
            $pdo->prepare('INSERT INTO blog_melhorias (quando, pagina, estado, tentativas, sugestao_json, erro_msg) VALUES (?,?,?,1,?,?)
                ON DUPLICATE KEY UPDATE pagina=VALUES(pagina), estado=VALUES(estado), tentativas=tentativas+1,
                sugestao_json=VALUES(sugestao_json), erro_msg=VALUES(erro_msg)')
                ->execute([$q, $pagina, $estado, $sug ? json_encode($sug, JSON_UNESCAPED_UNICODE) : null, $erro !== null ? mb_substr($erro, 0, 500) : null]);
        };
        $falhar = static function (?string $pagina, string $erro) use ($gravar, $atual, $enviar): array {
            $gravar('falha', $pagina, null, $erro);
            if ((int) $atual['tentativas'] + 1 >= self::MAX_TENTATIVAS) {
                $enviar('Blog: sugestão de melhoria FALHOU', '<p>Não foi possível preparar a sugestão de melhoria deste mês: ' . htmlspecialchars($erro) . ' (3 tentativas).</p>');
            }

            return ['ok' => false, 'error' => $erro];
        };

        $linhas = $searchConsole('page', 90, [], 100);
        if ($linhas === []) {
            return $falhar(null, 'Search Console sem dados');
        }
        $alvo = self::escolher($linhas, self::paginasRecentes());
        if ($alvo === null) {
            $gravar('nada', null, null, null);
            $log('Melhoria: nenhuma página para revisar neste mês');

            return ['ok' => true];
        }
        $buscas = $searchConsole('query', 90, [['dimension' => 'page', 'operator' => 'equals', 'expression' => 'https://aquaiot.com.br' . $alvo['pagina']]], 25);
        usort($buscas, static fn ($a, $b) => $b['impressoes'] <=> $a['impressoes']);
        $pagina = self::lerPagina(AQUAIOT_SITE_ROOT . '/public' . $alvo['pagina'] . 'index.php');
        $r = self::gerar($alvo, $buscas, $pagina);
        if (! $r['ok']) {
            return $falhar($alvo['pagina'], $r['error']);
        }
        if (! $enviar('Blog: melhoria sugerida para ' . $alvo['pagina'], self::emailHtml($alvo, $pagina, $r['dados']))) {
            return $falhar($alvo['pagina'], 'E-mail não enviado');
        }
        $gravar('enviada', $alvo['pagina'], $r['dados'], null);
        $log('Melhoria enviada por e-mail: ' . $alvo['pagina']);

        return ['ok' => true];
    }

    /** Endereço e título das outras páginas do blog e das soluções (para a sugestão não concorrer com elas). @return array<string,string> */
    private static function outrasPaginas(string $pagina): array
    {
        $out = [];
        foreach (array_merge(glob(AQUAIOT_SITE_ROOT . '/public/solucoes/*/index.php') ?: [], glob(AQUAIOT_SITE_ROOT . '/public/blog/*/index.php') ?: []) as $f) {
            $end = '/' . basename(dirname($f, 2)) . '/' . basename(dirname($f)) . '/';
            if ($end !== $pagina && ! aquaiot_blog_is_redirect($f)) {
                $out[$end] = self::lerPagina($f)['titulo'];
            }
        }

        return $out;
    }

    /** O título tem as mesmas palavras do de outra página? (ignora maiúsculas, acentos, ordem e a marca) @param array<string,string> $outras */
    public static function tituloRepetido(string $titulo, array $outras): bool
    {
        $chave = static function (string $t): array {
            $p = array_diff(explode('-', BlogContentGenerator::slugify($t)), ['de', 'da', 'do', 'das', 'dos', 'em', 'no', 'na', 'para', 'o', 'a', 'd', 'e', 'com', 'aquaiot', 'blog', '']);
            $p = array_values(array_unique(array_map(static fn (string $x): string => rtrim($x, 's'), $p)));
            sort($p);

            return $p;
        };
        $novo = $chave($titulo);
        foreach ($outras as $t) {
            if ($chave($t) === $novo) {
                return true;
            }
        }

        return false;
    }

    /** @return array{ok:bool,dados?:array<string,mixed>,error?:string} */
    public static function gerar(array $alvo, array $buscas, array $pagina): array
    {
        $outras = self::outrasPaginas($alvo['pagina']);
        $termos = implode("\n", array_map(static fn (array $b): string => '- "' . $b['chave'] . '" (' . $b['impressoes'] . ' impressões, posição ' . $b['posicao'] . ')', array_slice($buscas, 0, 15)));
        $prompt = 'Você é editor SEO da AquaIOT (monitoramento de água para condomínios). Sugira melhorias para uma página que JÁ aparece no Google. '
            . 'Não escreva outro artigo: melhore este. Entregue pela ferramenta salvar_melhoria.' . "\n"
            . 'Regras: português do Brasil, texto direto para síndicos. titulo_seo com no máximo 60 caracteres e meta_desc com no máximo 155; '
            . 'os dois só podem prometer o que a página (já com as suas seções novas) responde. '
            . 'secoes: de 1 a 3 trechos para ACRESCENTAR, que respondam às buscas reais ainda sem resposta no texto; não repita o que já está lá. '
            . 'Não invente estatísticas, preços, tarifas, leis, obrigações, prazos, clientes nem recursos da AquaIOT que não estejam no texto atual. '
            . 'Toda frase sobre como o sistema da AquaIOT funciona (ou sobre concorrentes) que não esteja escrita no texto atual deve vir como [CONFIRMAR: o que a equipe precisa responder], nunca como afirmação. '
            . 'O título e o foco NÃO podem coincidir com os de outra página do site (lista abaixo): cada página disputa uma busca diferente. '
            . 'Se a busca principal já for de outra página, escolha o ângulo próprio desta (ex.: como fazer, dúvida, comparação). Só a primeira palavra e os nomes próprios com maiúscula. '
            . 'conteudo_proprio: em até 3 frases, o que só a equipe da AquaIOT pode acrescentar aqui (foto de instalação, caso real autorizado, número medido), como pedido e sem inventar o dado nem sugerir nomes fictícios.' . "\n\n"
            . 'Outras páginas do site:' . "\n" . implode("\n", array_map(static fn ($k, $t): string => $k . ' — ' . $t, array_keys($outras), $outras)) . "\n\n"
            . 'Página: ' . $alvo['pagina'] . "\n" . 'Últimos 90 dias: ' . $alvo['impressoes'] . ' impressões, ' . $alvo['cliques'] . ' cliques, posição média ' . $alvo['posicao'] . "\n"
            . 'Buscas reais:' . "\n" . ($termos !== '' ? $termos : '(o Google não informou)') . "\n\n"
            . 'Título atual: ' . $pagina['titulo'] . "\n" . 'Descrição atual: ' . $pagina['descricao'] . "\n\n"
            . "<texto_atual>\n" . mb_substr($pagina['texto'], 0, 16000) . "\n</texto_atual>";
        $txt = static fn (string $d): array => ['type' => 'string', 'description' => $d];
        $ferramenta = [
            'name' => 'salvar_melhoria',
            'description' => 'Salva as melhorias sugeridas para a página.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'diagnostico' => $txt('Em 1 ou 2 frases, por que a página recebe poucos cliques'),
                    'titulo_seo' => $txt('Título para o Google, até 60 caracteres'),
                    'meta_desc' => $txt('Descrição para o Google, até 155 caracteres'),
                    'secoes' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                        'titulo' => $txt('Título da seção (h2)'),
                        'html' => $txt('Texto em HTML simples (p, ul, li, strong)'),
                        'onde' => $txt('Depois de qual seção atual entra'),
                    ], 'required' => ['titulo', 'html', 'onde'], 'additionalProperties' => false]],
                    'conteudo_proprio' => $txt('O que a equipe deve acrescentar'),
                ],
                'required' => ['diagnostico', 'titulo_seo', 'meta_desc', 'secoes', 'conteudo_proprio'],
                'additionalProperties' => false,
            ],
        ];
        $d = [];
        // Título acima do limite (cortado no Google) ou igual ao de outra página: pede a correção até 2 vezes.
        for ($i = 0; $i < 3; $i++) {
            $r = BlogContentGenerator::chamarFerramenta($prompt, $ferramenta, 5000, 'blog_melhoria');
            if (! $r['ok']) {
                return $r;
            }
            $d = $r['dados'];
            if (trim((string) ($d['titulo_seo'] ?? '')) === '' || trim((string) ($d['meta_desc'] ?? '')) === '') {
                return ['ok' => false, 'error' => 'Sugestão incompleta'];
            }
            $repete = self::tituloRepetido((string) $d['titulo_seo'], $outras);
            if (! $repete && mb_strlen((string) $d['titulo_seo']) <= 60 && mb_strlen((string) $d['meta_desc']) <= 155) {
                break;
            }
            if ($repete && $i === 2) {
                return ['ok' => false, 'error' => 'A IA repetiu o título de outra página'];
            }
            $prompt .= "\n\n" . ($repete ? 'O título "' . $d['titulo_seo'] . '" já é de outra página do site: use outro foco. ' : '') . 'Tentativa anterior: título com ' . mb_strlen((string) $d['titulo_seo']) . ' e descrição com ' . mb_strlen((string) $d['meta_desc'])
                . ' caracteres ("' . $d['meta_desc'] . '"). Refaça com título de até 55 e descrição de até 140.';
        }

        return ['ok' => true, 'dados' => $d];
    }

    public static function emailHtml(array $alvo, array $pagina, array $d): string
    {
        $e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $campo = static fn (string $rotulo, string $antes, string $novo): string => '<h3 style="margin:18px 0 4px">' . $rotulo . '</h3>'
            . '<p style="margin:0;color:#777;font-size:13px">Hoje (' . mb_strlen($antes) . '): ' . $e($antes) . '</p>'
            . '<p style="margin:4px 0;background:#f3f6fb;padding:10px;border-radius:8px"><b>Novo (' . mb_strlen($novo) . '):</b> ' . $e($novo) . '</p>';
        $secoes = '';
        foreach ((array) ($d['secoes'] ?? []) as $s) {
            if (! is_array($s)) {
                continue;
            }
            $secoes .= '<div style="background:#f3f6fb;padding:12px;border-radius:8px;margin:8px 0"><p style="margin:0;color:#777;font-size:13px">Entra depois de: ' . $e($s['onde'] ?? '') . '</p>'
                . '<h4 style="margin:6px 0">' . $e($s['titulo'] ?? '') . '</h4>' . BlogContentGenerator::sanitizeLinks(BlogContentGenerator::sanitizeHtml((string) ($s['html'] ?? ''))) . '</div>';
        }

        return '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:640px"><h2 style="margin:0 0 6px">Melhoria sugerida para um artigo que já aparece no Google</h2>'
            . '<p style="margin:0 0 8px"><a href="https://aquaiot.com.br' . $e($alvo['pagina']) . '">' . $e($alvo['pagina']) . '</a><br>'
            . $e($alvo['impressoes']) . ' impressões, ' . $e($alvo['cliques']) . ' cliques e posição média ' . $e(number_format((float) $alvo['posicao'], 1, ',', '')) . ' em 90 dias</p>'
            . '<p><b>Nada foi alterado no site.</b> Confira as sugestões antes de aplicar, principalmente o que fala do sistema. Os trechos com [CONFIRMAR] precisam da resposta de vocês.</p>'
            . '<p>' . $e($d['diagnostico'] ?? '') . '</p>'
            . $campo('Título no Google', $pagina['titulo'], (string) $d['titulo_seo'])
            . $campo('Descrição no Google', $pagina['descricao'], (string) $d['meta_desc'])
            . ($secoes !== '' ? '<h3 style="margin:18px 0 4px">Trechos para acrescentar</h3>' . $secoes : '')
            . '<h3 style="margin:18px 0 4px">O que só vocês podem incluir</h3><p>' . $e($d['conteudo_proprio'] ?? '') . '</p></div>';
    }
}
