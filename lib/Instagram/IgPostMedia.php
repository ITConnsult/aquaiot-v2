<?php

declare(strict_types=1);

require_once __DIR__ . '/IgPostService.php';

class IgPostMedia
{
    public static function schemaReady(): bool
    {
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        try {
            $row = db()->query("SHOW TABLES LIKE 'ig_post_media'")->fetchColumn();
            $col = db()->query("SHOW COLUMNS FROM ig_posts LIKE 'media_type'")->fetchColumn();
            $ok  = $row !== false && $col !== false;
        } catch (Throwable) {
            $ok = false;
        }

        return $ok;
    }

    /** @return list<array<string,mixed>> */
    public static function listForPost(int $postId): array
    {
        if (! self::schemaReady()) {
            return [];
        }
        $st = db()->prepare('
            SELECT id, post_id, ordem, imagem_path, imagem_mime
            FROM ig_post_media WHERE post_id = ? ORDER BY ordem ASC, id ASC
        ');
        $st->execute([$postId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) {
            $r['imagem_url'] = IgPostService::imagemUrlPublica($r['imagem_path'] ?? null);
        }
        unset($r);

        return $rows;
    }

    public static function countSlides(int $postId): int
    {
        if (! self::schemaReady()) {
            return 0;
        }
        $st = db()->prepare('SELECT COUNT(*) FROM ig_post_media WHERE post_id = ?');

        return (int) $st->execute([$postId]) ? (int) $st->fetchColumn() : 0;
    }

    public static function addSlide(int $postId, string $relativePath, string $mime): int
    {
        if (! self::schemaReady()) {
            throw new RuntimeException('Carrossel não disponível — execute deploy/run_ig_carousel_patch.php');
        }
        $ordem = self::countSlides($postId) + 1;
        if ($ordem > 10) {
            throw new RuntimeException('Máximo de 10 imagens no carrossel');
        }
        db()->prepare('
            INSERT INTO ig_post_media (post_id, ordem, imagem_path, imagem_mime) VALUES (?,?,?,?)
        ')->execute([$postId, $ordem, $relativePath, $mime]);
        $slideId = (int) db()->lastInsertId();
        if ($ordem === 1) {
            db()->prepare('UPDATE ig_posts SET imagem_path=?, imagem_mime=?, media_type=\'carousel\' WHERE id=?')
                ->execute([$relativePath, $mime, $postId]);
        }

        return $slideId;
    }

    public static function removeSlide(int $slideId, int $postId): void
    {
        if (! self::schemaReady()) {
            return;
        }
        db()->prepare('DELETE FROM ig_post_media WHERE id = ? AND post_id = ?')->execute([$slideId, $postId]);
        $slides = self::listForPost($postId);
        $ordem = 1;
        foreach ($slides as $s) {
            db()->prepare('UPDATE ig_post_media SET ordem = ? WHERE id = ?')->execute([$ordem++, (int) $s['id']]);
        }
        if ($slides === []) {
            db()->prepare("UPDATE ig_posts SET imagem_path=NULL, imagem_mime=NULL, media_type='feed' WHERE id=?")
                ->execute([$postId]);
        } else {
            $first = $slides[0];
            db()->prepare('UPDATE ig_posts SET imagem_path=?, imagem_mime=? WHERE id=?')
                ->execute([$first['imagem_path'], $first['imagem_mime'] ?? null, $postId]);
        }
    }

    public static function setPostMediaType(int $postId, string $type): void
    {
        if (! self::schemaReady()) {
            return;
        }
        $type = in_array($type, ['carousel', 'reels'], true) ? $type : 'feed';
        db()->prepare('UPDATE ig_posts SET media_type = ? WHERE id = ?')->execute([$type, $postId]);
        if ($type === 'feed') {
            db()->prepare('DELETE FROM ig_post_media WHERE post_id = ?')->execute([$postId]);
            db()->prepare('UPDATE ig_posts SET video_path=NULL, video_mime=NULL WHERE id=?')->execute([$postId]);
        } elseif ($type === 'reels') {
            db()->prepare('DELETE FROM ig_post_media WHERE post_id = ?')->execute([$postId]);
            db()->prepare('UPDATE ig_posts SET imagem_path=NULL, imagem_mime=NULL WHERE id=?')->execute([$postId]);
        } elseif ($type === 'carousel') {
            db()->prepare('UPDATE ig_posts SET video_path=NULL, video_mime=NULL WHERE id=?')->execute([$postId]);
        }
    }
}
