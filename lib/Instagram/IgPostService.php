<?php

declare(strict_types=1);

require_once __DIR__ . '/IgTokenCrypto.php';
require_once __DIR__ . '/MetaGraphClient.php';
require_once __DIR__ . '/InstagramContentGenerator.php';
require_once __DIR__ . '/IgPostMedia.php';

class IgPostService
{
    public const ESTADOS_EDITAVEIS = ['rascunho', 'sugestoes_ia', 'em_revisao', 'aprovado', 'agendado', 'falha'];
    public const ESTADOS_PUBLICAVEIS = ['aprovado', 'agendado', 'falha'];

    public static function pubIgDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/pub/ig';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public static function midiaUrlPublica(?string $relativePath): ?string
    {
        if ($relativePath === null || $relativePath === '') {
            return null;
        }
        $base = rtrim(APP_URL, '/') . '/aquaiot-v2/pub/ig/';
        $file = basename($relativePath);

        return $base . rawurlencode($file);
    }

    public static function imagemUrlPublica(?string $relativePath): ?string
    {
        return self::midiaUrlPublica($relativePath);
    }

    public static function videoUrlPublica(?string $relativePath): ?string
    {
        return self::midiaUrlPublica($relativePath);
    }

    public static function igLog(int $postId, string $evento, ?array $payload = null): void
    {
        try {
            db()->prepare('INSERT INTO ig_post_log (post_id, evento, payload_json) VALUES (?,?,?)')
                ->execute([$postId, $evento, $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null]);
        } catch (Throwable $e) {
            error_log('[ig_post_log] ' . $e->getMessage());
        }
    }

    /** @return array<string,mixed>|null */
    public static function getPost(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM ig_posts WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Tempo máximo (s) à espera da Meta processar a imagem (env META_IG_PUBLISH_POLL_SEC, padrão 300). */
    public static function publishPollTimeoutSec(): int
    {
        $v = (int) ($_ENV['META_IG_PUBLISH_POLL_SEC'] ?? 300);

        return max(60, min(600, $v));
    }

    public static function publishPollIntervalSec(): int
    {
        return 4;
    }

    /** Reels demoram mais a processar na Meta (padrão 600 s). */
    public static function reelsPollTimeoutSec(): int
    {
        $v = (int) ($_ENV['META_IG_REELS_POLL_SEC'] ?? 600);

        return max(120, min(900, $v));
    }

    /**
     * Publica um post (cron ou imediato).
     *
     * @return array{ok:bool,error?:string}
     */
    public static function publicar(int $postId): array
    {
        @set_time_limit(self::publishPollTimeoutSec() + 90);
        $pdo = db();
        $post = self::getPost($postId);
        if (! $post) {
            return ['ok' => false, 'error' => 'Post não encontrado'];
        }
        if (! in_array($post['estado'], self::ESTADOS_PUBLICAVEIS, true)) {
            return ['ok' => false, 'error' => 'Estado inválido para publicação: ' . $post['estado']];
        }
        if (! self::postTemMidia($post)) {
            $tipo = self::mediaType($post);
            $err  = match ($tipo) {
                'carousel' => 'Carrossel precisa de 2 a 10 imagens',
                'reels'    => 'Reels precisa de um vídeo MP4 (5–90 s, 9:16)',
                default    => 'Imagem obrigatória',
            };

            return ['ok' => false, 'error' => $err];
        }
        $caption = InstagramContentGenerator::montarCaptionFinal(
            (string) ($post['legenda'] ?? ''),
            $post['hashtags'] ?? null
        );
        if ($caption === '') {
            return ['ok' => false, 'error' => 'Legenda obrigatória'];
        }

        $conta = $pdo->query('SELECT * FROM ig_contas WHERE id = ' . (int) $post['conta_id'] . ' AND ativo = 1')->fetch(PDO::FETCH_ASSOC);
        if (! $conta || empty($conta['ig_user_id'])) {
            return ['ok' => false, 'error' => 'Conta Instagram não configurada'];
        }

        $client = MetaGraphClient::fromEnv();
        if (! $client) {
            return ['ok' => false, 'error' => 'Token Meta inválido ou expirado'];
        }

        $pdo->prepare("UPDATE ig_posts SET estado = 'publicando', tentativas = tentativas + 1, erro_msg = NULL, atualizado_em = NOW() WHERE id = ?")
            ->execute([$postId]);

        if (self::mediaType($post) === 'carousel') {
            return self::publicarCarrossel($postId, $post, $conta, $client, $caption, $pdo);
        }

        if (self::mediaType($post) === 'reels') {
            return self::publicarReels($postId, $post, $conta, $client, $caption, $pdo);
        }

        $imageUrl = self::imagemUrlPublica($post['imagem_path']);
        if ($imageUrl === null) {
            return ['ok' => false, 'error' => 'URL da imagem indisponível'];
        }

        self::igLog($postId, 'publicando_inicio', ['image_url' => $imageUrl, 'tipo' => 'feed']);

        $create = $client->createImageContainer((string) $conta['ig_user_id'], $imageUrl, $caption);
        if (! $create['ok'] || empty($create['data']['id'])) {
            $err = $create['error'] ?? 'Falha ao criar container';
            self::marcarFalha($postId, $err, $create['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $containerId = (string) $create['data']['id'];
        $pdo->prepare('UPDATE ig_posts SET ig_container_id = ? WHERE id = ?')->execute([$containerId, $postId]);
        self::igLog($postId, 'container_criado', $create['data']);

        $pollSec  = self::publishPollTimeoutSec();
        $deadline = time() + $pollSec;
        $status   = 'IN_PROGRESS';
        while (time() < $deadline) {
            sleep(self::publishPollIntervalSec());
            $stRes = $client->getContainerStatus($containerId);
            if (! $stRes['ok']) {
                continue;
            }
            $status = (string) ($stRes['data']['status_code'] ?? '');
            if ($status === 'FINISHED') {
                break;
            }
            if ($status === 'ERROR' || $status === 'EXPIRED') {
                $err = 'Container Meta: ' . $status;
                self::marcarFalha($postId, $err, $stRes['data'] ?? null);

                return ['ok' => false, 'error' => $err];
            }
        }
        if ($status !== 'FINISHED') {
            $msg = 'Timeout aguardando processamento da imagem (limite ' . $pollSec . 's). '
                . 'Confirme que a URL da imagem abre no browser e tente novamente.';
            self::marcarFalha($postId, $msg, ['status' => $status]);

            return ['ok' => false, 'error' => $msg];
        }

        $pub = $client->publishContainer((string) $conta['ig_user_id'], $containerId);
        if (! $pub['ok'] || empty($pub['data']['id'])) {
            $err = $pub['error'] ?? 'Falha ao publicar';
            self::marcarFalha($postId, $err, $pub['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $mediaId = (string) $pub['data']['id'];
        $permalink = self::fetchPermalink($client, $mediaId);
        $pdo->prepare("
            UPDATE ig_posts SET estado = 'publicado', ig_media_id = ?, ig_permalink = ?, publicado_em = NOW(),
                erro_msg = NULL, atualizado_em = NOW() WHERE id = ?
        ")->execute([$mediaId, $permalink, $postId]);
        self::igLog($postId, 'publicado', array_merge($pub['data'], $permalink ? ['permalink' => $permalink] : []));

        return ['ok' => true, 'ig_media_id' => $mediaId, 'permalink' => $permalink];
    }

    /** Obtém permalink na Meta e grava na BD se ainda não existir. */
    public static function resolverPermalink(array $post, ?MetaGraphClient $client = null): ?string
    {
        if (empty($post['ig_media_id'])) {
            return null;
        }
        if (! empty($post['ig_permalink'])) {
            return (string) $post['ig_permalink'];
        }
        $client = $client ?? MetaGraphClient::fromEnv();
        if (! $client) {
            return null;
        }
        $url = self::fetchPermalink($client, (string) $post['ig_media_id']);
        if ($url !== null && ! empty($post['id'])) {
            db()->prepare('UPDATE ig_posts SET ig_permalink = ? WHERE id = ?')->execute([$url, (int) $post['id']]);
        }

        return $url;
    }

    private static function fetchPermalink(MetaGraphClient $client, string $mediaId): ?string
    {
        $res = $client->getMediaPermalink($mediaId);
        if (! $res['ok'] || empty($res['data']['permalink'])) {
            return null;
        }

        return mb_substr((string) $res['data']['permalink'], 0, 512);
    }

    public static function marcarFalha(int $postId, string $msg, ?array $payload = null): void
    {
        $msg = mb_substr($msg, 0, 500);
        db()->prepare("UPDATE ig_posts SET estado = 'falha', erro_msg = ?, atualizado_em = NOW() WHERE id = ?")
            ->execute([$msg, $postId]);
        self::igLog($postId, 'falha', array_merge(['msg' => $msg], $payload ? ['meta' => $payload] : []));
    }

    public static function mediaType(array $post): string
    {
        $t = strtolower((string) ($post['media_type'] ?? 'feed'));

        return in_array($t, ['carousel', 'reels'], true) ? $t : 'feed';
    }

    public static function postTemMidia(array $post): bool
    {
        if (self::mediaType($post) === 'carousel') {
            $n = IgPostMedia::countSlides((int) $post['id']);

            return $n >= 2 && $n <= 10;
        }
        if (self::mediaType($post) === 'reels') {
            return ! empty($post['video_path']);
        }

        return ! empty($post['imagem_path']);
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,mixed> $conta
     * @return array{ok:bool,error?:string,ig_media_id?:string,permalink?:?string}
     */
    private static function publicarReels(
        int $postId,
        array $post,
        array $conta,
        MetaGraphClient $client,
        string $caption,
        PDO $pdo
    ): array {
        $videoUrl = self::videoUrlPublica($post['video_path'] ?? null);
        if ($videoUrl === null) {
            return ['ok' => false, 'error' => 'URL do vídeo indisponível'];
        }

        $igUserId = (string) $conta['ig_user_id'];
        self::igLog($postId, 'publicando_inicio', ['tipo' => 'reels', 'video_url' => $videoUrl]);

        $create = $client->createReelsContainer($igUserId, $videoUrl, $caption);
        if (! $create['ok'] || empty($create['data']['id'])) {
            $err = $create['error'] ?? 'Falha ao criar container Reels';
            self::marcarFalha($postId, $err, $create['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $containerId = (string) $create['data']['id'];
        $pdo->prepare('UPDATE ig_posts SET ig_container_id = ? WHERE id = ?')->execute([$containerId, $postId]);

        $poll = self::aguardarContainer($client, $containerId, $postId, self::reelsPollTimeoutSec());
        if (! $poll['ok']) {
            return $poll;
        }

        $pub = $client->publishContainer($igUserId, $containerId);
        if (! $pub['ok'] || empty($pub['data']['id'])) {
            $err = $pub['error'] ?? 'Falha ao publicar Reels';
            self::marcarFalha($postId, $err, $pub['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $mediaId   = (string) $pub['data']['id'];
        $permalink = self::fetchPermalink($client, $mediaId);
        $pdo->prepare("
            UPDATE ig_posts SET estado = 'publicado', ig_media_id = ?, ig_permalink = ?, publicado_em = NOW(),
                erro_msg = NULL, atualizado_em = NOW() WHERE id = ?
        ")->execute([$mediaId, $permalink, $postId]);
        self::igLog($postId, 'publicado', ['tipo' => 'reels', 'media_id' => $mediaId]);

        return ['ok' => true, 'ig_media_id' => $mediaId, 'permalink' => $permalink];
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,mixed> $conta
     * @return array{ok:bool,error?:string,ig_media_id?:string,permalink?:?string}
     */
    private static function publicarCarrossel(
        int $postId,
        array $post,
        array $conta,
        MetaGraphClient $client,
        string $caption,
        PDO $pdo
    ): array {
        $slides = IgPostMedia::listForPost($postId);
        if (count($slides) < 2) {
            return ['ok' => false, 'error' => 'Carrossel precisa de pelo menos 2 imagens'];
        }

        $igUserId   = (string) $conta['ig_user_id'];
        $childIds   = [];
        self::igLog($postId, 'publicando_inicio', ['tipo' => 'carousel', 'slides' => count($slides)]);

        foreach ($slides as $slide) {
            $url = self::imagemUrlPublica($slide['imagem_path'] ?? null);
            if ($url === null) {
                return ['ok' => false, 'error' => 'URL de slide indisponível'];
            }
            $create = $client->createCarouselItemContainer($igUserId, $url);
            if (! $create['ok'] || empty($create['data']['id'])) {
                $err = $create['error'] ?? 'Falha ao criar slide do carrossel';
                self::marcarFalha($postId, $err, $create['data'] ?? null);

                return ['ok' => false, 'error' => $err];
            }
            $childId = (string) $create['data']['id'];
            $childIds[] = $childId;
            $poll = self::aguardarContainer($client, $childId, $postId);
            if (! $poll['ok']) {
                return $poll;
            }
        }

        $create = $client->createCarouselContainer($igUserId, implode(',', $childIds), $caption);
        if (! $create['ok'] || empty($create['data']['id'])) {
            $err = $create['error'] ?? 'Falha ao montar carrossel';
            self::marcarFalha($postId, $err, $create['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $containerId = (string) $create['data']['id'];
        $pdo->prepare('UPDATE ig_posts SET ig_container_id = ? WHERE id = ?')->execute([$containerId, $postId]);
        $poll = self::aguardarContainer($client, $containerId, $postId);
        if (! $poll['ok']) {
            return $poll;
        }

        $pub = $client->publishContainer($igUserId, $containerId);
        if (! $pub['ok'] || empty($pub['data']['id'])) {
            $err = $pub['error'] ?? 'Falha ao publicar carrossel';
            self::marcarFalha($postId, $err, $pub['data'] ?? null);

            return ['ok' => false, 'error' => $err];
        }

        $mediaId   = (string) $pub['data']['id'];
        $permalink = self::fetchPermalink($client, $mediaId);
        $pdo->prepare("
            UPDATE ig_posts SET estado = 'publicado', ig_media_id = ?, ig_permalink = ?, publicado_em = NOW(),
                erro_msg = NULL, atualizado_em = NOW() WHERE id = ?
        ")->execute([$mediaId, $permalink, $postId]);
        self::igLog($postId, 'publicado', ['tipo' => 'carousel', 'media_id' => $mediaId]);

        return ['ok' => true, 'ig_media_id' => $mediaId, 'permalink' => $permalink];
    }

    /** @return array{ok:bool,error?:string} */
    private static function aguardarContainer(MetaGraphClient $client, string $containerId, int $postId, ?int $pollSec = null): array
    {
        $pollSec  = $pollSec ?? self::publishPollTimeoutSec();
        $deadline = time() + $pollSec;
        $status   = 'IN_PROGRESS';
        while (time() < $deadline) {
            sleep(self::publishPollIntervalSec());
            $stRes = $client->getContainerStatus($containerId);
            if (! $stRes['ok']) {
                continue;
            }
            $status = (string) ($stRes['data']['status_code'] ?? '');
            if ($status === 'FINISHED') {
                return ['ok' => true];
            }
            if ($status === 'ERROR' || $status === 'EXPIRED') {
                $err = 'Container Meta: ' . $status;
                self::marcarFalha($postId, $err, $stRes['data'] ?? null);

                return ['ok' => false, 'error' => $err];
            }
        }
        $msg = 'Timeout aguardando processamento (limite ' . $pollSec . 's).';
        self::marcarFalha($postId, $msg, ['status' => $status]);

        return ['ok' => false, 'error' => $msg];
    }

    /** Posts prontos para o cron */
    public static function listarParaPublicar(int $limit = 10): array
    {
        $carouselClause = IgPostMedia::schemaReady()
            ? "(media_type = 'carousel' AND (SELECT COUNT(*) FROM ig_post_media m WHERE m.post_id = ig_posts.id) >= 2)"
            : '0';
        $reelsClause = "media_type = 'reels' AND video_path IS NOT NULL AND video_path != ''";
        $st = db()->prepare("
            SELECT id FROM ig_posts
            WHERE estado IN ('aprovado','agendado','falha')
              AND legenda IS NOT NULL AND legenda != ''
              AND (publish_at IS NULL OR publish_at <= NOW())
              AND tentativas < 5
              AND (
                (COALESCE(media_type, 'feed') = 'feed' AND imagem_path IS NOT NULL)
                OR {$carouselClause}
                OR {$reelsClause}
              )
            ORDER BY COALESCE(publish_at, criado_em) ASC
            LIMIT ?
        ");
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();

        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Remove post e ficheiros locais (não publicados). */
    public static function excluirPost(int $id): array
    {
        $post = self::getPost($id);
        if (! $post) {
            return ['error' => 'Post não encontrado'];
        }
        if (in_array($post['estado'], ['publicado', 'publicando'], true)) {
            return ['error' => 'Posts publicados ou em publicação não podem ser excluídos'];
        }

        $dir = self::pubIgDir();
        $unlink = static function (?string $rel) use ($dir): void {
            if ($rel === null || $rel === '') {
                return;
            }
            $path = $dir . '/' . basename($rel);
            if (is_file($path)) {
                @unlink($path);
            }
        };

        $unlink($post['imagem_path'] ?? null);
        $unlink($post['video_path'] ?? null);
        if (IgPostMedia::schemaReady()) {
            foreach (IgPostMedia::listForPost($id) as $slide) {
                $unlink($slide['imagem_path'] ?? null);
            }
        }

        $pdo = db();
        $pdo->prepare('DELETE FROM ig_post_sugestoes WHERE post_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM ig_post_log WHERE post_id = ?')->execute([$id]);
        if (IgPostMedia::schemaReady()) {
            $pdo->prepare('DELETE FROM ig_post_media WHERE post_id = ?')->execute([$id]);
        }
        $pdo->prepare('DELETE FROM ig_posts WHERE id = ?')->execute([$id]);

        return ['ok' => true];
    }
}
