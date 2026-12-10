<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../includes/site_sitemap.php';
require_once __DIR__ . '/../../lib/Blog/BlogContentGenerator.php';

/** Blog: sitemap com todos os artigos, endereço antigo em 301 fora do sitemap e links internos seguros. */
final class BlogSeoTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/blogseo_' . bin2hex(random_bytes(4));
        foreach (['artigo-novo', 'artigo-antigo'] as $d) {
            mkdir("{$this->root}/public/blog/{$d}", 0777, true);
        }
        file_put_contents("{$this->root}/public/blog/index.php", '<?php');
        file_put_contents("{$this->root}/public/blog/artigo-novo/index.php", "<?php\n\$meta = ['title' => 'Novo', 'date' => '2026-11-20'];");
        file_put_contents("{$this->root}/public/blog/artigo-antigo/index.php", aquaiot_blog_redirect_php('artigo-novo'));
        mkdir("{$this->root}/image/blog", 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testRedirectFolderStaysOutOfTheSitemap(): void
    {
        $paths = array_column(aquaiot_blog_sitemap_entries($this->root . '/public/blog'), 'path');

        $this->assertSame(['/blog/', '/blog/artigo-novo/'], $paths);
        $this->assertStringContainsString("Location: /blog/artigo-novo/', true, 301", aquaiot_blog_redirect_php('artigo-novo'));
    }

    public function testSitemapListsArticlesWithLastmodFromTheArticleDate(): void
    {
        $e = aquaiot_blog_sitemap_entries($this->root . '/public/blog');
        $xml = aquaiot_site_sitemap_xml(aquaiot_site_sitemap_apply_lastmod($e, $this->root), 'https://aquaiot.com.br');

        $this->assertStringContainsString('<loc>https://aquaiot.com.br/blog/artigo-novo/</loc>', $xml);
        $this->assertStringContainsString('<lastmod>2026-11-20</lastmod>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'XML válido');
    }

    public function testSitemapFileIsWrittenAndOnlyRewrittenWhenItChanges(): void
    {
        $r1 = aquaiot_site_sitemap_write($this->root);
        $r2 = aquaiot_site_sitemap_write($this->root);

        $this->assertTrue($r1['ok'] && $r1['changed']);
        $this->assertFalse($r2['changed']);
        $this->assertStringContainsString('/blog/artigo-novo/', (string) file_get_contents($this->root . '/sitemap.xml'));
    }

    public function testInternalLinksKeepOnlySiteAddresses(): void
    {
        $html = BlogContentGenerator::sanitizeLinks('<a href="/blog/bomba-dagua-condominio/" target="_blank">a</a> <a href="https://x.com">b</a> <a href="/">c</a> <a href="javascript:alert(1)">d</a> <a href="/solucoes/monitoramento-de-reservatorio/">e</a>');

        $this->assertSame('<a href="/blog/bomba-dagua-condominio/">a</a> <a>b</a> <a href="/">c</a> <a>d</a> <a href="/solucoes/monitoramento-de-reservatorio/">e</a>', $html);
    }
}
