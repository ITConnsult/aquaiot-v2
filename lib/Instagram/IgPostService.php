<?php

declare(strict_types=1);

require_once __DIR__ . '/IgTokenCrypto.php';
require_once __DIR__ . '/MetaGraphClient.php';
require_once __DIR__ . '/InstagramContentGenerator.php';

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

    public static function imagemUrlPublica(?string $relativePath): ?string
    {
        if ($relativePath === null || $relativePath === '') {
            return null;
        }
        $base = rtrim(APP_URL, '/') . '/aquaiot-v2/pub/ig/';
        $file = basename($relativePath);

        return $base . rawurlencode($file);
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
        if (empty($post['imagem_path'])) {
            return ['ok' => false, 'error' => 'Imagem obrigatória'];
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

        $imageUrl = self::imagemUrlPublica($post['imagem_path']);
        if ($imageUrl === null) {
            return ['ok' => false, 'error' => 'URL da imagem indisponível'];
        }

        $pdo->prepare("UPDATE ig_posts SET estado = 'publicando', tentativas = tentativas + 1, erro_msg = NULL, atualizado_em = NOW() WHERE id = ?")
            ->execute([$postId]);
        self::igLog($postId, 'publicando_inicio', ['image_url' => $imageUrl]);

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

    /** Posts prontos para o cron */
    public static function listarParaPublicar(int $limit = 10): array
    {
        $st = db()->prepare("
            SELECT id FROM ig_posts
            WHERE estado IN ('aprovado','agendado','falha')
              AND imagem_path IS NOT NULL
              AND legenda IS NOT NULL AND legenda != ''
              AND (publish_at IS NULL OR publish_at <= NOW())
              AND tentativas < 5
            ORDER BY COALESCE(publish_at, criado_em) ASC
            LIMIT ?
        ");
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();

        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
}
