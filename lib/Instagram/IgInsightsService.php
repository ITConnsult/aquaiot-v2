<?php

declare(strict_types=1);

require_once __DIR__ . '/MetaGraphClient.php';
require_once __DIR__ . '/IgPostService.php';

class IgInsightsService
{
    /** Conjuntos de métricas (ordem: tentar views antes de impressions deprecado). */
    private const METRIC_SETS = [
        'reach,saved,likes,comments,shares,views',
        'reach,saved,likes,comments,shares,impressions',
        'reach,saved,likes,comments',
    ];

    /**
     * @return array{ok:bool,metrics?:array<string,int|null>,error?:string,raw?:array}
     */
    public static function fetchMediaMetrics(MetaGraphClient $client, string $igMediaId): array
    {
        $lastErr = 'Sem resposta da Meta';
        foreach (self::METRIC_SETS as $metricList) {
            $res = $client->getMediaInsights($igMediaId, $metricList);
            if ($res['ok'] && ! empty($res['data']['data']) && is_array($res['data']['data'])) {
                return [
                    'ok'      => true,
                    'metrics' => self::parseInsightsPayload($res['data']['data']),
                    'raw'     => $res['data'],
                ];
            }
            $lastErr = $res['error'] ?? $lastErr;
            if (! self::isRetryableMetricError($lastErr)) {
                break;
            }
        }

        return ['ok' => false, 'error' => $lastErr];
    }

    /**
     * @return array{ok:bool,post_id?:int,metrics?:array<string,int|null>,error?:string}
     */
    public static function syncPost(int $postId, bool $force = false): array
    {
        $post = IgPostService::getPost($postId);
        if (! $post) {
            return ['ok' => false, 'error' => 'Post não encontrado'];
        }
        if (($post['estado'] ?? '') !== 'publicado' || empty($post['ig_media_id'])) {
            return ['ok' => false, 'error' => 'Insights só para posts publicados com media_id'];
        }

        if (! $force && ! empty($post['insights_at'])) {
            $age = time() - strtotime((string) $post['insights_at']);
            if ($age >= 0 && $age < 3600) {
                return [
                    'ok'      => true,
                    'post_id' => $postId,
                    'metrics' => self::metricsFromRow($post),
                    'cached'  => true,
                ];
            }
        }

        $client = MetaGraphClient::fromEnv();
        if (! $client) {
            return ['ok' => false, 'error' => 'Conta Meta não conectada'];
        }

        $fetched = self::fetchMediaMetrics($client, (string) $post['ig_media_id']);
        if (! $fetched['ok']) {
            $err = self::humanizeInsightsError($fetched['error'] ?? 'Falha insights');
            self::persistError($postId, $err);

            return ['ok' => false, 'error' => $err];
        }

        self::persistMetrics($postId, $fetched['metrics'] ?? []);
        IgPostService::igLog($postId, 'insights_sync', $fetched['metrics'] ?? []);

        return [
            'ok'      => true,
            'post_id' => $postId,
            'metrics' => $fetched['metrics'],
        ];
    }

    /** @return array{ok:bool,synced:int,failed:int,errors:list<string>} */
    public static function syncRecent(int $limit = 20, int $daysBack = 60, bool $force = false): array
    {
        $st = db()->prepare("
            SELECT id FROM ig_posts
            WHERE estado = 'publicado'
              AND ig_media_id IS NOT NULL AND ig_media_id != ''
              AND publicado_em >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY (insights_at IS NULL) DESC, COALESCE(insights_at, publicado_em) ASC
            LIMIT ?
        ");
        $st->bindValue(1, max(1, $daysBack), PDO::PARAM_INT);
        $st->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
        $st->execute();

        $synced = 0;
        $failed = 0;
        $errors = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $r = self::syncPost((int) $id, $force);
            if ($r['ok']) {
                $synced++;
            } else {
                $failed++;
                $errors[] = '#' . $id . ': ' . ($r['error'] ?? 'erro');
            }
            usleep(250_000);
        }

        return ['ok' => true, 'synced' => $synced, 'failed' => $failed, 'errors' => $errors];
    }

    /**
     * Resumo agregado para o painel (posts com métricas nos últimos N dias).
     *
     * @return array{posts_publicados:int,posts_com_metricas:int,reach_total:int,views_total:int,saves_total:int,likes_total:int,comments_total:int,media_reach:int,media_saves:float|null,melhor_post:array|null}
     */
    public static function resumo(int $daysBack = 90): array
    {
        $st = db()->prepare("
            SELECT id, legenda, briefing, ig_reach, ig_views, ig_saves, ig_likes, ig_comments,
                   ig_permalink, publicado_em, insights_at
            FROM ig_posts
            WHERE estado = 'publicado'
              AND publicado_em >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY COALESCE(ig_reach, 0) DESC
        ");
        $st->execute([max(1, $daysBack)]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $reach = 0;
        $views = 0;
        $saves = 0;
        $likes = 0;
        $comments = 0;
        $withMetrics = 0;
        foreach ($rows as $r) {
            if ($r['insights_at'] === null) {
                continue;
            }
            $withMetrics++;
            $reach += (int) ($r['ig_reach'] ?? 0);
            $views += (int) ($r['ig_views'] ?? 0);
            $saves += (int) ($r['ig_saves'] ?? 0);
            $likes += (int) ($r['ig_likes'] ?? 0);
            $comments += (int) ($r['ig_comments'] ?? 0);
        }

        $melhor = $rows[0] ?? null;
        if ($melhor !== null && ($melhor['ig_reach'] ?? null) === null) {
            $melhor = null;
        }

        return [
            'posts_publicados'   => count($rows),
            'posts_com_metricas' => $withMetrics,
            'reach_total'        => $reach,
            'views_total'        => $views,
            'saves_total'        => $saves,
            'likes_total'        => $likes,
            'comments_total'     => $comments,
            'media_reach'        => $withMetrics > 0 ? (int) round($reach / $withMetrics) : 0,
            'media_saves'        => $withMetrics > 0 ? round($saves / $withMetrics, 1) : null,
            'melhor_post'        => $melhor ? [
                'id'          => (int) $melhor['id'],
                'ig_reach'    => (int) ($melhor['ig_reach'] ?? 0),
                'ig_saves'    => (int) ($melhor['ig_saves'] ?? 0),
                'titulo'      => mb_substr((string) ($melhor['legenda'] ?: $melhor['briefing'] ?: 'Post'), 0, 80),
                'permalink'   => $melhor['ig_permalink'] ?? null,
                'publicado_em'=> $melhor['publicado_em'] ?? null,
            ] : null,
            'dias'               => $daysBack,
        ];
    }

    /** @param list<array<string,mixed>> $data */
    private static function parseInsightsPayload(array $data): array
    {
        $out = [
            'reach'    => null,
            'views'    => null,
            'saves'    => null,
            'likes'    => null,
            'comments' => null,
            'shares'   => null,
        ];
        foreach ($data as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name  = strtolower((string) ($item['name'] ?? ''));
            $value = self::readInsightValue($item);
            if ($value === null) {
                continue;
            }
            match ($name) {
                'reach'       => $out['reach'] = $value,
                'saved', 'saves' => $out['saves'] = $value,
                'likes'       => $out['likes'] = $value,
                'comments'    => $out['comments'] = $value,
                'shares'      => $out['shares'] = $value,
                'views', 'impressions' => $out['views'] = ($out['views'] ?? 0) < $value ? $value : ($out['views'] ?? $value),
                default       => null,
            };
        }

        return $out;
    }

    /** @param array<string,mixed> $item */
    private static function readInsightValue(array $item): ?int
    {
        if (isset($item['values'][0]['value'])) {
            return (int) $item['values'][0]['value'];
        }
        if (isset($item['total_value']['value'])) {
            return (int) $item['total_value']['value'];
        }

        return null;
    }

    /** @param array<string,int|null> $metrics */
    private static function persistMetrics(int $postId, array $metrics): void
    {
        db()->prepare('
            UPDATE ig_posts SET
                ig_reach = ?, ig_views = ?, ig_saves = ?, ig_likes = ?,
                ig_comments = ?, ig_shares = ?,
                insights_at = NOW(), insights_erro = NULL, atualizado_em = NOW()
            WHERE id = ?
        ')->execute([
            $metrics['reach'] ?? null,
            $metrics['views'] ?? null,
            $metrics['saves'] ?? null,
            $metrics['likes'] ?? null,
            $metrics['comments'] ?? null,
            $metrics['shares'] ?? null,
            $postId,
        ]);
    }

    private static function persistError(int $postId, string $msg): void
    {
        db()->prepare('
            UPDATE ig_posts SET insights_erro = ?, insights_at = NOW(), atualizado_em = NOW() WHERE id = ?
        ')->execute([mb_substr($msg, 0, 255), $postId]);
    }

    /** @param array<string,mixed> $row */
    private static function metricsFromRow(array $row): array
    {
        return [
            'reach'    => isset($row['ig_reach']) ? (int) $row['ig_reach'] : null,
            'views'    => isset($row['ig_views']) ? (int) $row['ig_views'] : null,
            'saves'    => isset($row['ig_saves']) ? (int) $row['ig_saves'] : null,
            'likes'    => isset($row['ig_likes']) ? (int) $row['ig_likes'] : null,
            'comments' => isset($row['ig_comments']) ? (int) $row['ig_comments'] : null,
            'shares'   => isset($row['ig_shares']) ? (int) $row['ig_shares'] : null,
        ];
    }

    private static function isRetryableMetricError(string $err): bool
    {
        $e = strtolower($err);

        return str_contains($e, 'metric')
            || str_contains($e, 'invalid')
            || str_contains($e, 'deprecated')
            || str_contains($e, '(#100)');
    }

    private static function humanizeInsightsError(string $err): string
    {
        if (str_contains($err, '(#10)') || str_contains(strtolower($err), 'does not have permission')) {
            return 'Sem permissão instagram_manage_insights no token. '
                . 'No Meta: Facebook Login for Business → Configuration → adicione instagram_manage_insights → Reconectar Meta.';
        }

        return mb_substr($err, 0, 255);
    }
}
