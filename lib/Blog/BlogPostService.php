<?php

declare(strict_types=1);

require_once __DIR__ . '/BlogContentGenerator.php';
require_once dirname(__DIR__) . '/Seo/GoogleSearchConsoleNotifier.php';
require_once AQUAIOT_SITE_ROOT . '/includes/site_sitemap.php';
require_once __DIR__ . '/BlogCover.php';

class BlogPostService
{
    public const ESTADOS_EDITAVEIS = ['rascunho', 'sugestoes_ia', 'em_revisao', 'aprovado', 'falha'];
    public const ESTADOS_PUBLICAVEIS = ['aprovado', 'falha'];

    public static function blogRootDir(): string
    {
        return AQUAIOT_SITE_ROOT . '/public/blog';
    }

    public static function blogLog(int $postId, string $evento, ?array $payload = null): void
    {
        try {
            db()->prepare('INSERT INTO blog_post_log (post_id, evento, payload_json) VALUES (?,?,?)')
                ->execute([$postId, $evento, $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null]);
        } catch (Throwable $e) {
            error_log('[blog_post_log] ' . $e->getMessage());
        }
    }

    /** @return array<string,mixed>|null */
    public static function getPost(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM blog_posts WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function slugDisponivel(string $slug, int $excludeId = 0): bool
    {
        $slug = BlogContentGenerator::slugify($slug);
        if ($slug === '') {
            return false;
        }
        $st = db()->prepare('SELECT id FROM blog_posts WHERE slug = ? AND id != ? LIMIT 1');
        $st->execute([$slug, $excludeId]);
        if ($st->fetchColumn()) {
            return false;
        }
        // Pasta já existente: só serve para o próprio artigo que a publicou. Sem isto, um artigo novo com o
        // mesmo endereço apagaria um artigo fixo do site (que não está em blog_posts) ou um redirecionamento.
        if (is_dir(self::blogRootDir() . '/' . $slug)) {
            $dono = $excludeId > 0 ? self::slugDaUrl((string) (self::getPost($excludeId)['publicado_url'] ?? '')) : null;

            return $dono === $slug;
        }

        return true;
    }

    public static function slugUnico(string $base, int $excludeId = 0): string
    {
        $slug = BlogContentGenerator::slugify($base);
        if ($slug === '') {
            $slug = 'artigo';
        }
        $candidate = $slug;
        $n         = 2;
        while (! self::slugDisponivel($candidate, $excludeId)) {
            $candidate = $slug . '-' . $n;
            $n++;
            if ($n > 50) {
                break;
            }
        }

        return $candidate;
    }

    /**
     * @param array<string,mixed> $post
     * @return list<array{q:string,a:string}>
     */
    public static function decodeFaq(array $post): array
    {
        $raw = $post['faq_json'] ?? null;
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = $raw;
        }

        return BlogContentGenerator::sanitizeFaq($decoded);
    }

    /**
     * @return array{ok:bool,error?:string,url?:string}
     */
    public static function publicar(int $postId): array
    {
        $post = self::getPost($postId);
        if (! $post) {
            return ['ok' => false, 'error' => 'Artigo não encontrado'];
        }
        if (! in_array($post['estado'], self::ESTADOS_PUBLICAVEIS, true)) {
            return ['ok' => false, 'error' => 'Estado inválido para publicação: ' . $post['estado']];
        }
        $titulo = trim((string) ($post['titulo'] ?? ''));
        $slug   = BlogContentGenerator::slugify((string) ($post['slug'] ?? ''));
        $html   = trim((string) ($post['corpo_html'] ?? ''));
        if ($titulo === '' || $slug === '' || $html === '') {
            return ['ok' => false, 'error' => 'Título, slug e corpo são obrigatórios'];
        }
        if (! self::slugDisponivel($slug, $postId)) {
            return ['ok' => false, 'error' => 'Slug já em uso: ' . $slug];
        }

        $dateYmd  = date('Y-m-d');
        if (! empty($post['publish_at'])) {
            $ts = strtotime((string) $post['publish_at']);
            if ($ts) {
                $dateYmd = date('Y-m-d', $ts);
            }
        }
        $dateFmt = BlogContentGenerator::formatDatePt($dateYmd);
        $faq     = self::decodeFaq($post);
        $related = self::relatedArticles($slug, 3);

        try {
            self::writeArticleFile($post, $dateYmd, $dateFmt, $faq, $related);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'Falha ao gravar arquivos: ' . $e->getMessage()];
        }
        // Republicado com outro slug: o endereço antigo vira 301 para o novo (sem página duplicada no Google).
        $slugAntigo = self::slugDaUrl((string) ($post['publicado_url'] ?? ''));
        if ($slugAntigo !== null && $slugAntigo !== $slug) {
            self::redirecionarSlug($slugAntigo, $slug);
        }
        // Capa com IA (topo do artigo, lista do blog, compartilhamento e Google Imagens). Falha não impede publicar.
        if (! BlogCover::existe($slug)) {
            @set_time_limit(180);
            try {
                $capa = BlogCover::gerar($slug, $titulo, (string) ($post['meta_desc'] ?? ''));
                self::blogLog($postId, $capa['ok'] ? 'capa_gerada' : 'capa_falhou', $capa);
            } catch (Throwable $e) {
                self::blogLog($postId, 'capa_falhou', ['error' => $e->getMessage()]);
            }
        }

        $url = rtrim(APP_URL, '/') . '/blog/' . $slug . '/';
        db()->prepare("
            UPDATE blog_posts SET estado='publicado', publicado_em=NOW(), publicado_url=?, erro_msg=NULL, atualizado_em=NOW()
            WHERE id=?
        ")->execute([$url, $postId]);
        self::blogLog($postId, 'publicado', ['url' => $url, 'slug' => $slug]);

        try {
            self::regenerarIndice();
        } catch (Throwable $e) {
            error_log('[blog_regenerarIndice] ' . $e->getMessage());
        }

        // O nginx entrega o sitemap.xml estático: regrava antes de avisar o Google.
        $sm = aquaiot_site_sitemap_write();
        self::blogLog($postId, 'sitemap', ['ok' => $sm['ok'], 'urls' => $sm['urls'], 'changed' => $sm['changed']] + (isset($sm['error']) ? ['error' => $sm['error']] : []));

        $gsc = GoogleSearchConsoleNotifier::notifyBlogPublished($url);
        if ($gsc['configured'] ?? false) {
            self::blogLog($postId, 'gsc_notify', $gsc);
        }

        return ['ok' => true, 'url' => $url, 'gsc' => $gsc];
    }

    /**
     * @param list<array{q:string,a:string}> $faq
     * @param list<array{slug:string,title:string,desc:string}> $related
     * @param array<string,mixed> $post
     */
    public static function writeArticleFile(array $post, string $dateYmd, string $dateFmt, array $faq, array $related): void
    {
        $slug = BlogContentGenerator::slugify((string) $post['slug']);
        $dir  = self::blogRootDir() . '/' . $slug;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true)) {
            throw new RuntimeException('Não foi possível criar pasta do artigo');
        }

        $meta = [
            'title'       => (string) $post['titulo'],
            'description' => (string) ($post['meta_desc'] ?? ''),
            'slug'        => $slug,
            'date'        => $dateYmd,
            'date_fmt'    => $dateFmt,
            'readtime'    => (string) ($post['readtime'] ?? '6 min'),
            'related'     => $related,
        ];
        // " | Blog AquaIOT" só entra no <title> quando o total cabe em 60 caracteres.
        if (mb_strlen($meta['title'] . ' | Blog AquaIOT') > 60) {
            $meta['seo_title'] = $meta['title'];
        }
        if ($faq !== []) {
            $meta['faq'] = $faq;
        }

        $metaExport = var_export($meta, true);
        $body       = (string) $post['corpo_html'];
        $php        = "<?php\n\$meta = {$metaExport};\n\nob_start();\n?>\n{$body}\n<?php\n\$content = ob_get_clean();\nrequire_once dirname(__DIR__) . '/includes/layout.php';\n";

        $file = $dir . '/index.php';
        if (file_put_contents($file, $php) === false) {
            throw new RuntimeException('Falha ao gravar index.php');
        }
    }

    public static function slugDaUrl(string $url): ?string
    {
        return preg_match('#/blog/([a-z0-9-]+)/?$#', $url, $m) ? $m[1] : null;
    }

    /** Troca a página do slug antigo por um redirecionamento 301 para o novo. */
    public static function redirecionarSlug(string $antigo, string $novo): void
    {
        $antigo = BlogContentGenerator::slugify($antigo);
        $novo = BlogContentGenerator::slugify($novo);
        $idx = self::blogRootDir() . '/' . $antigo . '/index.php';
        if ($antigo === '' || $novo === '' || $antigo === $novo || ! is_file($idx)) {
            return;
        }
        file_put_contents($idx, aquaiot_blog_redirect_php($novo));
    }

    /** @return list<array{slug:string,title:string,desc:string}> */
    public static function relatedArticles(string $excludeSlug, int $limit = 3): array
    {
        $blogDir = self::blogRootDir();
        $out     = [];
        if (! is_dir($blogDir)) {
            return [];
        }
        foreach (scandir($blogDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === 'includes' || $entry === 'index.php') {
                continue;
            }
            if ($entry === $excludeSlug) {
                continue;
            }
            $idx = $blogDir . '/' . $entry . '/index.php';
            if (! is_file($idx) || aquaiot_blog_is_redirect($idx)) {
                continue;
            }
            $content = file_get_contents($idx);
            if ($content === false) {
                continue;
            }
            $title = self::extractArticleMetaField($content, 'title') ?? str_replace('-', ' ', $entry);
            $desc  = self::extractArticleMetaField($content, 'description') ?? '';
            $out[] = ['slug' => $entry, 'title' => $title, 'desc' => $desc];
        }
        shuffle($out);

        return array_slice($out, 0, $limit);
    }

    public static function extractArticleMetaField(string $content, string $field): ?string
    {
        $q = preg_quote($field, '/');
        $patterns = [
            "/'{$q}'\\s*=>\\s*'((?:[^'\\\\]|\\\\.)*)'/",
            '/"' . $q . '"\\s*=>\\s*"((?:[^"\\\\]|\\\\.)*)"/',
        ];
        foreach ($patterns as $pat) {
            if (preg_match($pat, $content, $m)) {
                return self::unescapePhpQuotedString($m[1]);
            }
        }

        return null;
    }

    private static function unescapePhpQuotedString(string $value): string
    {
        return str_replace(['\\\\', "\\'"], ['\\', "'"], $value);
    }

    public static function regenerarIndice(): void
    {
        $st = db()->query("
            SELECT slug, titulo, meta_desc, emoji, readtime, publicado_em, publish_at
            FROM blog_posts WHERE estado = 'publicado' ORDER BY COALESCE(publicado_em, publish_at, criado_em) DESC
        ");
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $items = [];
        foreach ($rows as $r) {
            $dt = $r['publicado_em'] ?? $r['publish_at'] ?? null;
            $dateFmt = $dt ? BlogContentGenerator::formatDatePt(date('Y-m-d', strtotime((string) $dt))) : '';
            $items[] = [
                'slug'     => (string) $r['slug'],
                'title'    => (string) $r['titulo'],
                'desc'     => (string) ($r['meta_desc'] ?? ''),
                'date_fmt' => $dateFmt,
                'readtime' => (string) ($r['readtime'] ?? '6 min'),
                'emoji'    => (string) ($r['emoji'] ?? '💧'),
            ];
        }
        $export = var_export($items, true);
        $file   = self::blogRootDir() . '/includes/artigos_publicados.php';
        $dir    = dirname($file);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($file, "<?php\n/** Gerado automaticamente pelo admin Blog — não editar manualmente */\nreturn {$export};\n");
    }

    public static function excluir(int $id): bool
    {
        $pdo = db();
        $pdo->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([$id]);

        return true;
    }
}
