<?php

declare(strict_types=1);

require_once __DIR__ . '/InstagramContentGenerator.php';

/**
 * Sugestões de horário e pauta com base em métricas históricas (BD local).
 */
class IgInsightsAdvisor
{
    private const DIAS_SEMANA = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    /**
     * @return array{ok:bool,horarios?:list<array{hora:int,dia_semana:int,dia_label:string,posts:int,media_alcance:float,media_saves:float,score:float}>,melhor?:array,sugestao_datetime?:string,mensagem?:string}
     */
    public static function sugerirHorario(int $diasBack = 120): array
    {
        $st = db()->prepare("
            SELECT HOUR(publicado_em) AS h, DAYOFWEEK(publicado_em) AS dow,
                   COUNT(*) AS n, AVG(ig_reach) AS avg_reach, AVG(ig_saves) AS avg_saves
            FROM ig_posts
            WHERE estado = 'publicado'
              AND publicado_em >= DATE_SUB(NOW(), INTERVAL ? DAY)
              AND insights_at IS NOT NULL
              AND ig_reach IS NOT NULL
            GROUP BY HOUR(publicado_em), DAYOFWEEK(publicado_em)
            HAVING n >= 1
            ORDER BY (AVG(ig_reach) + AVG(ig_saves) * 3) DESC
            LIMIT 12
        ");
        $st->execute([max(30, $diasBack)]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return [
                'ok'       => true,
                'horarios' => [],
                'mensagem' => 'Ainda não há posts publicados com métricas. Use terça ou quinta às 9h como padrão B2B.',
                'sugestao_datetime' => self::proximaDataHora(2, 9),
            ];
        }

        $out = [];
        foreach ($rows as $r) {
            $dow = (int) $r['dow'];
            $hora = (int) $r['h'];
            $reach = (float) $r['avg_reach'];
            $saves = (float) $r['avg_saves'];
            $out[] = [
                'hora'          => $hora,
                'dia_semana'    => $dow,
                'dia_label'     => self::DIAS_SEMANA[$dow - 1] ?? '?',
                'posts'         => (int) $r['n'],
                'media_alcance' => round($reach, 1),
                'media_saves'   => round($saves, 1),
                'score'         => round($reach + $saves * 3, 1),
            ];
        }

        $melhor = $out[0];
        $sugestao = self::proximaDataHora(
            self::phpDowFromMysql((int) $melhor['dia_semana']),
            (int) $melhor['hora']
        );

        return [
            'ok'                => true,
            'horarios'          => $out,
            'melhor'            => $melhor,
            'sugestao_datetime' => $sugestao,
            'mensagem'          => sprintf(
                'Melhor janela histórica: %s às %02dh (média alcance %.0f, saves %.1f, %d post(s)).',
                $melhor['dia_label'],
                $melhor['hora'],
                $melhor['media_alcance'],
                $melhor['media_saves'],
                $melhor['posts']
            ),
        ];
    }

    /** MySQL DAYOFWEEK: 1=Dom … 7=Sáb → PHP 0=Dom … 6=Sáb */
    private static function phpDowFromMysql(int $mysqlDow): int
    {
        return $mysqlDow - 1;
    }

    private static function proximaDataHora(int $phpDow, int $hora): string
    {
        $hora = max(6, min(21, $hora));
        $now  = new DateTime('now');
        for ($i = 0; $i < 14; $i++) {
            $cand = (clone $now)->modify("+{$i} day")->setTime($hora, 0, 0);
            if ((int) $cand->format('w') === $phpDow && $cand > $now) {
                return $cand->format('Y-m-d H:i:s');
            }
        }

        return $now->modify('+1 day')->setTime($hora, 0, 0)->format('Y-m-d H:i:s');
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function topPosts(int $limit = 5, int $diasBack = 90): array
    {
        $st = db()->prepare("
            SELECT id, briefing, legenda, ig_reach, ig_saves, ig_views, ig_likes, publicado_em, ig_permalink
            FROM ig_posts
            WHERE estado = 'publicado'
              AND insights_at IS NOT NULL
              AND publicado_em >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY (COALESCE(ig_reach,0) + COALESCE(ig_saves,0)*5) DESC
            LIMIT ?
        ");
        $st->bindValue(1, max(7, $diasBack), PDO::PARAM_INT);
        $st->bindValue(2, max(1, min(10, $limit)), PDO::PARAM_INT);
        $st->execute();

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{ok:bool,briefing?:string,sugestoes?:list<array{legenda:string,hashtags:string}>,contexto?:array,error?:string}
     */
    public static function gerarPautaComMetricas(?string $tomExtra = null): array
    {
        $tops = self::topPosts(5, 90);
        if ($tops === []) {
            return ['ok' => false, 'error' => 'Publique pelo menos 1 post com métricas sincronizadas antes.'];
        }

        $linhas = [];
        foreach ($tops as $i => $p) {
            $tit = mb_substr((string) ($p['legenda'] ?: $p['briefing'] ?: 'Post'), 0, 120);
            $linhas[] = sprintf(
                '%d) alcance %s, saves %s — «%s»',
                $i + 1,
                $p['ig_reach'] ?? '—',
                $p['ig_saves'] ?? '—',
                str_replace(["\n", '"'], ' ', $tit)
            );
        }

        $briefing = 'Com base nos posts com MELHOR desempenho no @aqua.iot (dados reais abaixo), '
            . 'crie um NOVO tema de post educativo para síndicos/administradoras (não repita o texto dos posts listados). '
            . "Posts de referência:\n" . implode("\n", $linhas);

        $gen = InstagramContentGenerator::gerar(
            $briefing,
            $tomExtra ?: 'profissional, dados-driven, foco em replicar o que gerou alcance',
            'Síndicos e administradoras de condomínios no Brasil',
            'Pedir para salvar o post e marcar o síndico'
        );

        if (! $gen['ok']) {
            return $gen;
        }

        return [
            'ok'         => true,
            'briefing'   => $briefing,
            'sugestoes'  => $gen['sugestoes'],
            'contexto'   => ['top_posts' => array_map(static fn (array $p): array => [
                'id'        => (int) $p['id'],
                'ig_reach'  => (int) ($p['ig_reach'] ?? 0),
                'ig_saves'  => (int) ($p['ig_saves'] ?? 0),
                'titulo'    => mb_substr((string) ($p['legenda'] ?: $p['briefing'] ?: ''), 0, 80),
            ], $tops)],
        ];
    }

    /**
     * Dados para relatório mensal (HTML).
     *
     * @return array{periodo:string,posts:list<array>,totais:array,medias:array}
     */
    public static function dadosRelatorioMensal(int $meses = 1): array
    {
        $st = db()->prepare("
            SELECT id, briefing, legenda, ig_reach, ig_views, ig_saves, ig_likes, ig_comments,
                   publicado_em, ig_permalink, media_type
            FROM ig_posts
            WHERE estado = 'publicado'
              AND publicado_em >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            ORDER BY publicado_em DESC
        ");
        $st->execute([max(1, min(12, $meses))]);
        $posts = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $reach = $views = $saves = $likes = $comments = 0;
        $comMetricas = 0;
        foreach ($posts as $p) {
            if ($p['ig_reach'] === null) {
                continue;
            }
            $comMetricas++;
            $reach += (int) $p['ig_reach'];
            $views += (int) ($p['ig_views'] ?? 0);
            $saves += (int) ($p['ig_saves'] ?? 0);
            $likes += (int) ($p['ig_likes'] ?? 0);
            $comments += (int) ($p['ig_comments'] ?? 0);
        }

        return [
            'periodo'  => $meses === 1 ? 'Últimos 30 dias' : "Últimos {$meses} meses",
            'posts'    => $posts,
            'totais'   => compact('reach', 'views', 'saves', 'likes', 'comments'),
            'medias'   => [
                'reach'    => $comMetricas > 0 ? round($reach / $comMetricas, 1) : 0,
                'saves'    => $comMetricas > 0 ? round($saves / $comMetricas, 1) : 0,
                'views'    => $comMetricas > 0 ? round($views / $comMetricas, 1) : 0,
            ],
            'contagem' => ['publicados' => count($posts), 'com_metricas' => $comMetricas],
        ];
    }
}
