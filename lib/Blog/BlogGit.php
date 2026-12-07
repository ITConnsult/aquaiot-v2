<?php
declare(strict_types=1);

/**
 * Versiona o que a publicação do blog grava no site (artigos, capas, lista do blog e sitemap):
 * commit só desses caminhos e push para o mirror e o GitHub (o remoto já envia para os dois).
 *
 * Roda no cron do piloto (CLI), de hora em hora: pega também os artigos publicados à mão
 * pelo painel. Só age no repositório de produção (branch develop); nunca mexe em outros arquivos.
 */
class BlogGit
{
    /** Caminhos do repositório do site que a publicação do blog altera. */
    private const CAMINHOS = [
        'public_html/public/blog',
        'public_html/image/blog',
        'public_html/image/og_cache',
        'public_html/sitemap.xml',
    ];

    private const BRANCH = 'develop';

    /**
     * @return array{ok:bool, commit?:string, push?:bool, motivo?:string}
     */
    public static function sincronizar(?callable $log = null, ?string $raiz = null): array
    {
        $log ??= static function (string $m): void {};
        if (PHP_SAPI !== 'cli' || ! function_exists('proc_open')) {
            return ['ok' => false, 'motivo' => 'só roda no cron (CLI)'];
        }
        $raiz ??= dirname(AQUAIOT_SITE_ROOT); // $raiz só muda nos testes
        [$c, $topo] = self::git($raiz, ['rev-parse', '--show-toplevel']);
        if ($c !== 0 || rtrim($topo) !== $raiz) {
            return ['ok' => false, 'motivo' => 'repositório do site não encontrado'];
        }
        [, $branch] = self::git($raiz, ['branch', '--show-current']);
        if (trim($branch) !== self::BRANCH) {
            return ['ok' => false, 'motivo' => 'branch ' . trim($branch) . ' (só versiona em ' . self::BRANCH . ')'];
        }

        [, $status] = self::git($raiz, array_merge(['status', '--porcelain', '--'], self::CAMINHOS));
        if (trim($status) === '') {
            return self::pushPendente($raiz, $log);
        }

        self::git($raiz, array_merge(['add', '-A', '--'], self::CAMINHOS));
        $artigos = [];
        foreach (explode("\n", trim($status)) as $l) {
            // Artigo novo aparece como pasta ("?? .../blog/slug/"); editado, como ".../blog/slug/index.php".
            if (preg_match('#public_html/public/blog/([a-z0-9-]+)/(index\.php)?$#', trim($l), $m) && $m[1] !== 'includes') {
                $artigos[] = $m[1];
            }
        }
        $msg = 'Blog: publicação automática' . ($artigos !== [] ? ' (' . implode(', ', array_unique($artigos)) . ')' : ' (lista, capas e sitemap)')
            . "\n\nCommit feito pelo piloto do blog (aquaiot-v2/lib/Blog/BlogGit.php).";
        // "--" com os caminhos: o commit leva só os arquivos do blog, mesmo que haja outras mudanças no índice.
        [$c, $out] = self::git($raiz, array_merge(['commit', '-q', '-m', $msg, '--'], self::CAMINHOS));
        if ($c !== 0) {
            $log('Git: commit falhou: ' . trim($out));
            return ['ok' => false, 'motivo' => 'commit falhou'];
        }
        [, $hash] = self::git($raiz, ['rev-parse', '--short', 'HEAD']);
        $log('Git: commit ' . trim($hash) . ' (' . ($artigos !== [] ? implode(', ', $artigos) : 'arquivos do blog') . ')');

        return ['commit' => trim($hash)] + self::pushPendente($raiz, $log);
    }

    /** Envia os commits locais que ainda não foram para o remoto. */
    private static function pushPendente(string $raiz, callable $log): array
    {
        [$c, $ahead] = self::git($raiz, ['rev-list', '--count', 'origin/' . self::BRANCH . '..HEAD']);
        if ($c !== 0 || (int) trim($ahead) === 0) {
            return ['ok' => true, 'push' => false];
        }
        [$c, $out] = self::git($raiz, ['push', '-q', 'origin', self::BRANCH], 120);
        $log('Git: push ' . ($c === 0 ? 'ok (' . (int) trim($ahead) . ' commit(s))' : 'FALHOU: ' . trim($out)));

        return ['ok' => $c === 0, 'push' => $c === 0];
    }

    /**
     * Roda o git sem prompt (ssh em modo batch) e com tempo limite.
     *
     * @param  list<string> $args
     * @return array{0:int,1:string} código de saída e saída (stdout + stderr)
     */
    private static function git(string $dir, array $args, int $timeout = 30): array
    {
        $cmd = array_merge(['timeout', (string) $timeout, 'git', '-C', $dir], $args);
        $env = [
            'PATH' => '/usr/local/bin:/usr/bin:/bin',
            'HOME' => (string) (getenv('HOME') ?: '/home/itconn13'),
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_SSH_COMMAND' => 'ssh -o BatchMode=yes -o ConnectTimeout=20',
            'LANG' => 'C.UTF-8',
        ];
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        if (! is_resource($p)) {
            return [1, 'proc_open falhou'];
        }
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($p), (string) $out];
    }
}
