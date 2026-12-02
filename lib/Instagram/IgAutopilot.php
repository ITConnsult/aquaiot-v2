<?php

require_once __DIR__ . '/IgPostService.php';
require_once __DIR__ . '/InstagramContentGenerator.php';
require_once __DIR__ . '/IgInsightsAdvisor.php';
require_once __DIR__ . '/IgInsightsService.php';
require_once __DIR__ . '/IgImageAi.php';
require_once __DIR__ . '/IgVideoAi.php';
require_once __DIR__ . '/IgAcervo.php';
require_once dirname(__DIR__) . '/Mailer.php';

/**
 * Piloto automático do Instagram.
 *
 * - Nos dias/horário configurados (padrão: terça e quinta, 9h), prepara o post 24h antes:
 *   escolhe o assunto, gera legenda (Claude), imagem ou Reels (Google) e deixa AGENDADO.
 *   O cron_ig_publish publica no horário; quem quiser pode editar ou cancelar antes.
 * - Assuntos alternam entre TESTAR (assunto pouco usado) e REPETIR (o de melhor resultado,
 *   com novo ângulo, usando os melhores posts como referência, como a "Pauta IA").
 * - Ranking por assunto (alcance, salvamentos, curtidas) no painel e por e-mail todo dia 1.
 */
class IgAutopilot
{
    /** Assuntos que o piloto alterna. A chave vai em ig_posts.tema. */
    public const TEMAS = [
        'rateio_justo' => [
            'label' => 'Dividir a conta igualmente é injusto',
            'briefing' => 'Por que dividir a conta de água igualmente entre os apartamentos é injusto e como a medição individual resolve. Sem citar preços.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'storytelling', 'cta' => 'Peça para marcar o síndico nos comentários',
        ],
        'vazamento_oculto' => [
            'label' => 'Sinais de vazamento oculto',
            'briefing' => 'Cinco sinais de vazamento oculto em condomínio que o síndico costuma ignorar. Tom consultivo.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'didatico', 'cta' => 'Peça para salvar o post e enviar ao síndico',
        ],
        'conta_alta' => [
            'label' => 'Conta de água alta: o que verificar',
            'briefing' => 'Conta de água do condomínio veio alta: o que o síndico pode verificar antes de culpar os moradores.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'didatico', 'cta' => 'Peça para salvar o post e enviar ao síndico',
        ],
        'alerta_madrugada' => [
            'label' => 'Alerta de vazamento de madrugada',
            'briefing' => 'Como o alerta de consumo anormal de madrugada no celular evita desperdício, conta alta e briga em assembleia.',
            'publico' => 'Administradoras de condomínios e síndicos profissionais', 'tom' => 'storytelling', 'cta' => 'Peça para comentar uma palavra-chave para engajamento',
        ],
        'medicao_60s' => [
            'label' => 'Medição individual em 60 segundos',
            'briefing' => 'O que é medição individual de água em condomínio, explicado em linguagem simples em 60 segundos de leitura.',
            'publico' => 'Moradores conscientes e conselho fiscal', 'tom' => 'didatico', 'cta' => 'Peça para marcar o síndico nos comentários',
        ],
        'rateio_sem_planilha' => [
            'label' => 'Rateio de água sem planilha',
            'briefing' => 'Para administradoras: como a individualização acaba com a leitura manual de hidrômetros e a planilha de rateio todo mês. O extrato por apartamento sai pronto e a IA lê a conta da concessionária. Sem citar preços.',
            'publico' => 'Administradoras de condomínios e síndicos profissionais', 'tom' => 'profissional', 'cta' => 'Convide a visitar o link na bio para demonstração',
        ],
        'fim_briga' => [
            'label' => 'Fim da briga da conta de água',
            'briefing' => 'Para síndicos profissionais: como a medição individual acaba com a discussão de quem gasta mais em assembleia. Cada morador vê o próprio consumo no app e pode contestar pelo app.',
            'publico' => 'Administradoras de condomínios e síndicos profissionais', 'tom' => 'storytelling', 'cta' => 'Peça para comentar uma palavra-chave para engajamento',
        ],
        'painel_carteira' => [
            'label' => 'Um painel para todos os condomínios',
            'briefing' => 'Para quem administra vários condomínios: um só login com todos os prédios, extrato por apartamento em PDF, relatórios em Excel e CSV pronto para o sistema de boleto.',
            'publico' => 'Administradoras de condomínios e síndicos profissionais', 'tom' => 'didatico', 'cta' => 'Convide a visitar o link na bio para demonstração',
        ],
        'diferencial_captar' => [
            'label' => 'Diferencial para captar condomínios',
            'briefing' => 'Para administradoras: individualização com telemetria (vazamento, reservatórios e bombas 24h) como diferencial para captar e manter condomínios na carteira.',
            'publico' => 'Administradoras de condomínios e síndicos profissionais', 'tom' => 'profissional', 'cta' => 'Convide a chamar no WhatsApp para conhecer a parceria',
        ],
        'reservatorio_bomba' => [
            'label' => 'Reservatório e bomba sob controle',
            'briefing' => 'Nível dos reservatórios e status das bombas no celular: como evitar falta d’água e bomba queimada no condomínio.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'urgente', 'cta' => 'Peça para salvar o post e enviar ao síndico',
        ],
        'iot_mitos' => [
            'label' => 'IoT no condomínio: mitos e verdades',
            'briefing' => 'IoT no condomínio: três mitos e três verdades sobre monitoramento de água.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'didatico', 'cta' => 'Peça para comentar uma palavra-chave para engajamento',
        ],
        'sustentabilidade' => [
            'label' => 'Água no condomínio inteligente',
            'briefing' => 'Sustentabilidade: água como recurso estratégico no condomínio inteligente.',
            'publico' => 'Moradores conscientes e conselho fiscal', 'tom' => 'profissional', 'cta' => 'Peça para salvar o post e enviar ao síndico',
        ],
        'visibilidade' => [
            'label' => 'Antes e depois de ver o consumo',
            'briefing' => 'Antes e depois da visibilidade de consumo por apartamento (dados ilustrativos, sem nomes).',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'storytelling', 'cta' => 'Peça para marcar o síndico nos comentários',
        ],
        'checklist_mensal' => [
            'label' => 'Checklist mensal do síndico',
            'briefing' => 'Checklist mensal do síndico para a rede hidráulica do condomínio.',
            'publico' => 'Síndicos de condomínios residenciais', 'tom' => 'didatico', 'cta' => 'Peça para salvar o post e enviar ao síndico',
        ],
    ];

    /** Posts antigos sem tema: palavra-chave no briefing/legenda → tema. */
    private const LEGADO = [
        'dividir a conta' => 'rateio_justo', 'rateio tradicional' => 'rateio_justo', 'igualmente' => 'rateio_justo',
        'sustentabilidade' => 'sustentabilidade', 'iot no condom' => 'iot_mitos', 'verão' => 'conta_alta',
        'conta de água alta' => 'conta_alta', 'antes e depois' => 'visibilidade', 'o que é medição individual' => 'medicao_60s',
        'leitura manual' => 'rateio_sem_planilha', 'quem gasta mais' => 'fim_briga', 'acaba com a dis' => 'fim_briga',
        'vazamento oculto' => 'vazamento_oculto', 'checklist' => 'checklist_mensal',
    ];

    public const CONFIG_PADRAO = [
        'ativo'      => false,
        'dias'       => [2, 4],                       // 0=dom … 6=sáb
        'hora'       => 9,
        'formatos'   => ['2' => 'feed', '4' => 'reels'],
        'modo'       => 'avisar',                     // avisar | aprovar | silencioso
        'email'      => 'comercial@aquaiot.com.br',
        'antecedencia_h' => 24,
        'relatorio'  => 'mensal',
        'voz'        => 'masculina',
        'ultimo_relatorio' => null,
    ];

    // ── Banco ──────────────────────────────────────────────────────────────────

    /** Cria o que falta (idempotente). */
    /** Assuntos de equipamento/instalação: se o Claude escolher uma foto real, ela vira o post (sem imagem de IA). */
    public const TEMAS_FOTO_REAL = ['medicao_60s', 'reservatorio_bomba', 'iot_mitos'];

    /** Foto real vira o post direto quando o assunto é de equipamento; senão serve de referência para a IA. */
    public static function usarFotoDireto(?string $tema, ?array $item): bool
    {
        return $item !== null && $item['tipo'] === 'foto' && in_array($tema, self::TEMAS_FOTO_REAL, true);
    }

    public static function ensureSchema(): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $pdo = db();
        $pdo->exec("CREATE TABLE IF NOT EXISTS ig_autopilot (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            config_json TEXT NOT NULL,
            atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $cols = $pdo->query("SHOW COLUMNS FROM ig_posts")->fetchAll(PDO::FETCH_COLUMN);
        if (! in_array('tema', $cols, true)) {
            $pdo->exec("ALTER TABLE ig_posts ADD COLUMN tema VARCHAR(64) NULL AFTER briefing_cta, ADD INDEX idx_ig_posts_tema (tema)");
            self::backfillTemas();
        }
        if (! in_array('origem', $cols, true)) {
            $pdo->exec("ALTER TABLE ig_posts ADD COLUMN origem VARCHAR(16) NOT NULL DEFAULT 'manual' AFTER tema");
        }
        $ok = true;
    }

    /** Posts antigos: deduz o tema pelo texto, para entrarem no ranking. */
    public static function backfillTemas(): int
    {
        $n = 0;
        $rows = db()->query("SELECT id, briefing, legenda FROM ig_posts WHERE tema IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        $upd = db()->prepare("UPDATE ig_posts SET tema=? WHERE id=?");
        foreach ($rows as $r) {
            $tema = self::temaDeTexto((string) $r['briefing'] . ' ' . (string) $r['legenda']);
            if ($tema !== null) {
                $upd->execute([$tema, $r['id']]);
                $n++;
            }
        }

        return $n;
    }

    public static function temaDeTexto(string $texto): ?string
    {
        $t = mb_strtolower($texto);
        foreach (self::LEGADO as $chave => $tema) {
            if (str_contains($t, $chave)) {
                return $tema;
            }
        }

        return null;
    }

    public static function config(): array
    {
        self::ensureSchema();
        $json = db()->query("SELECT config_json FROM ig_autopilot WHERE id=1")->fetchColumn();
        $c = is_string($json) ? (array) json_decode($json, true) : [];

        return self::normalizar($c + self::CONFIG_PADRAO);
    }

    public static function normalizar(array $c): array
    {
        $dias = array_values(array_unique(array_filter(array_map('intval', (array) ($c['dias'] ?? [])), fn ($d) => $d >= 0 && $d <= 6)));
        sort($dias);
        $formatos = [];
        foreach ($dias as $d) {
            $f = (string) (($c['formatos'] ?? [])[(string) $d] ?? 'feed');
            $formatos[(string) $d] = $f === 'reels' ? 'reels' : 'feed';
        }
        $email = trim((string) ($c['email'] ?? ''));

        return [
            'ativo'      => ! empty($c['ativo']),
            'dias'       => $dias,
            'hora'       => max(6, min(22, (int) ($c['hora'] ?? 9))),
            'formatos'   => $formatos,
            'modo'       => in_array($c['modo'] ?? '', ['avisar', 'aprovar', 'silencioso'], true) ? $c['modo'] : 'avisar',
            'email'      => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'antecedencia_h' => max(6, min(72, (int) ($c['antecedencia_h'] ?? 24))),
            'relatorio'  => in_array($c['relatorio'] ?? '', ['mensal', 'semanal', 'nenhum'], true) ? $c['relatorio'] : 'mensal',
            'voz'        => ($c['voz'] ?? '') === 'feminina' ? 'feminina' : 'masculina',
            'ultimo_relatorio' => $c['ultimo_relatorio'] ?? null,
        ];
    }

    public static function salvarConfig(array $c): array
    {
        self::ensureSchema();
        $c = self::normalizar($c + self::config());
        db()->prepare("INSERT INTO ig_autopilot (id, config_json) VALUES (1, ?) ON DUPLICATE KEY UPDATE config_json=VALUES(config_json)")
            ->execute([json_encode($c, JSON_UNESCAPED_UNICODE)]);

        return $c;
    }

    // ── Agenda ─────────────────────────────────────────────────────────────────

    /**
     * Horários de publicação a partir de agora até $ate.
     *
     * @return list<DateTimeImmutable>
     */
    public static function slots(array $cfg, DateTimeImmutable $agora, DateTimeImmutable $ate): array
    {
        $out = [];
        for ($d = $agora->setTime(0, 0); $d <= $ate; $d = $d->modify('+1 day')) {
            if (in_array((int) $d->format('w'), $cfg['dias'], true)) {
                $slot = $d->setTime($cfg['hora'], 0);
                if ($slot > $agora && $slot <= $ate) {
                    $out[] = $slot;
                }
            }
        }

        return $out;
    }

    public static function formatoDoSlot(array $cfg, DateTimeImmutable $slot): string
    {
        return ($cfg['formatos'][$slot->format('w')] ?? 'feed') === 'reels' ? 'reels' : 'feed';
    }

    // ── Escolha do assunto ─────────────────────────────────────────────────────

    /** Pontuação de um post: alcance + salvamentos×5 + curtidas×2 + comentários×3 + compartilhamentos×3. */
    public const SCORE_SQL = '(COALESCE(ig_reach,0) + COALESCE(ig_saves,0)*5 + COALESCE(ig_likes,0)*2 + COALESCE(ig_comments,0)*3 + COALESCE(ig_shares,0)*3)';

    /**
     * Ranking por assunto entre datas (posts publicados com métricas).
     *
     * @return list<array{tema:string,label:string,posts:int,score_medio:float,alcance_medio:float,salvos:int,curtidas:int,comentarios:int,melhor_permalink:?string}>
     */
    public static function ranking(DateTimeInterface $de, DateTimeInterface $ate): array
    {
        self::ensureSchema();
        $st = db()->prepare("SELECT COALESCE(tema,'outros') AS tema, COUNT(*) AS posts,
                AVG(" . self::SCORE_SQL . ") AS score_medio, AVG(COALESCE(ig_reach,0)) AS alcance_medio,
                SUM(COALESCE(ig_saves,0)) AS salvos, SUM(COALESCE(ig_likes,0)) AS curtidas, SUM(COALESCE(ig_comments,0)) AS comentarios,
                SUBSTRING_INDEX(GROUP_CONCAT(ig_permalink ORDER BY " . self::SCORE_SQL . " DESC SEPARATOR ' '), ' ', 1) AS melhor_permalink
            FROM ig_posts
            WHERE estado='publicado' AND insights_at IS NOT NULL AND publicado_em BETWEEN ? AND ?
              AND publicado_em <= NOW() - INTERVAL 48 HOUR  -- métricas das primeiras horas ainda não dizem nada
            GROUP BY COALESCE(tema,'outros')
            ORDER BY score_medio DESC");
        $st->execute([$de->format('Y-m-d H:i:s'), $ate->format('Y-m-d H:i:s')]);

        return array_map(fn (array $r): array => [
            'tema'          => (string) $r['tema'],
            'label'         => self::TEMAS[$r['tema']]['label'] ?? 'Outros assuntos',
            'posts'         => (int) $r['posts'],
            'score_medio'   => round((float) $r['score_medio'], 1),
            'alcance_medio' => round((float) $r['alcance_medio'], 1),
            'salvos'        => (int) $r['salvos'],
            'curtidas'      => (int) $r['curtidas'],
            'comentarios'   => (int) $r['comentarios'],
            'melhor_permalink' => $r['melhor_permalink'] ?: null,
        ], $st->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Decide o assunto do próximo post automático.
     *  - Posts automáticos de número par: TESTAR o assunto menos usado nos últimos 90 dias;
     *  - ímpar: REPETIR o assunto de melhor pontuação média (12 meses), com novo ângulo.
     *  - Nunca repete um assunto usado nas últimas 3 semanas.
     *
     * @param  array<string,int>   $usos90       tema => posts nos últimos 90 dias
     * @param  list<string>        $recentes     temas usados nas últimas 3 semanas
     * @param  list<array{tema:string,score_medio:float}> $ranking
     * @return array{tema:string,estrategia:string}
     */
    public static function escolherTema(int $autosAteAgora, array $usos90, array $recentes, array $ranking): array
    {
        $candidatos = array_values(array_diff(array_keys(self::TEMAS), $recentes)) ?: array_keys(self::TEMAS);

        if ($autosAteAgora % 2 === 1) {
            foreach ($ranking as $r) {
                if (in_array($r['tema'], $candidatos, true)) {
                    return ['tema' => $r['tema'], 'estrategia' => 'repetir'];
                }
            }
        }
        usort($candidatos, fn ($a, $b) => (($usos90[$a] ?? 0) <=> ($usos90[$b] ?? 0)) ?: strcmp($a, $b));

        return ['tema' => $candidatos[0], 'estrategia' => 'testar'];
    }

    private static function escolherTemaAgora(): array
    {
        $pdo = db();
        $autos = (int) $pdo->query("SELECT COUNT(*) FROM ig_posts WHERE origem='auto'")->fetchColumn();
        $usos = [];
        foreach ($pdo->query("SELECT tema, COUNT(*) n FROM ig_posts WHERE tema IS NOT NULL AND COALESCE(publish_at, criado_em) >= NOW() - INTERVAL 90 DAY GROUP BY tema") as $r) {
            $usos[(string) $r['tema']] = (int) $r['n'];
        }
        $recentes = $pdo->query("SELECT DISTINCT tema FROM ig_posts WHERE tema IS NOT NULL AND COALESCE(publish_at, criado_em) >= NOW() - INTERVAL 21 DAY")->fetchAll(PDO::FETCH_COLUMN);
        $ranking = self::ranking(new DateTimeImmutable('-365 days'), new DateTimeImmutable('now'));

        return self::escolherTema($autos, $usos, array_map('strval', $recentes), $ranking);
    }

    // ── Preparo do post ────────────────────────────────────────────────────────

    /**
     * Cria o post do horário (se ainda não existe). Devolve o id ou null se já existia.
     *
     * @return array{ok:bool,post_id?:int,tema?:string,estrategia?:string,formato?:string,error?:string,ja_existia?:bool}
     */
    public static function prepararSlot(DateTimeImmutable $slot, string $formato, ?callable $log = null): array
    {
        self::ensureSchema();
        $log ??= static function (string $m): void {};
        $pdo = db();
        // Um post por horário, para sempre: cancelar o post (que limpa o publish_at) não faz o piloto gerar outro.
        $slotStr = $slot->format('Y-m-d H:i:s');
        $st = $pdo->prepare("SELECT post_id FROM ig_post_log WHERE evento='autopilot_criado' AND payload_json LIKE ? LIMIT 1");
        $st->execute(['%"slot":"' . $slotStr . '"%']);
        if ($id = $st->fetchColumn()) {
            return ['ok' => true, 'post_id' => (int) $id, 'ja_existia' => true];
        }
        $conta = $pdo->query("SELECT id FROM ig_contas WHERE ativo=1 ORDER BY id LIMIT 1")->fetchColumn();
        if (! $conta) {
            return ['ok' => false, 'error' => 'Conta do Instagram não conectada'];
        }

        $escolha = self::escolherTemaAgora();
        $tema = self::TEMAS[$escolha['tema']];
        $briefing = $tema['briefing'];
        if ($escolha['estrategia'] === 'repetir') {
            $briefing .= ' Este assunto teve o melhor resultado recente: traga um ÂNGULO NOVO (outro exemplo, outra dor ou outro formato de lista), sem repetir frases de posts anteriores.';
        }
        $log("Assunto: {$tema['label']} ({$escolha['estrategia']}) · formato {$formato}");

        $gen = InstagramContentGenerator::gerar($briefing, $tema['tom'], $tema['publico'], $tema['cta']);
        if (! $gen['ok']) {
            return ['ok' => false, 'error' => 'Legenda: ' . ($gen['error'] ?? 'falha')];
        }
        // Melhor das 3 variações pela nota de qualidade da própria aba.
        $melhor = null;
        $melhorNota = -1;
        foreach ($gen['sugestoes'] as $s) {
            $nota = (int) (InstagramContentGenerator::avaliarLegenda($s['legenda'], $s['hashtags'])['score'] ?? 0);
            if ($nota > $melhorNota) {
                $melhor = $s;
                $melhorNota = $nota;
            }
        }

        $cfg = self::config();
        $estado = $cfg['modo'] === 'aprovar' ? 'em_revisao' : 'agendado';
        $pdo->prepare("INSERT INTO ig_posts (conta_id, estado, media_type, briefing, briefing_publico, briefing_tom, briefing_cta, tema, origem,
                legenda, hashtags, publish_at, criado_por) VALUES (?,?,?,?,?,?,?,?, 'auto', ?,?,?, NULL)")
            ->execute([$conta, $estado, $formato, $briefing, $tema['publico'], $tema['tom'], $tema['cta'], $escolha['tema'],
                $melhor['legenda'], $melhor['hashtags'], $slot->format('Y-m-d H:i:s')]);
        $id = (int) $pdo->lastInsertId();
        IgPostService::igLog($id, 'autopilot_criado', ['slot' => $slotStr, 'tema' => $escolha['tema'], 'estrategia' => $escolha['estrategia'], 'formato' => $formato, 'nota_legenda' => $melhorNota]);

        if ($formato === 'reels') {
            // Reels sempre com narração em português + legenda na tela (a voz define a duração).
            // O Claude escolhe uma tela/foto do acervo para os segundos finais, e a narração a apresenta.
            $p = IgVideoAi::criarPrompt($briefing, $tema['publico'], $melhor['legenda'], 8, true, IgAcervo::catalogoTexto());
            $telaId = ($p['tela_id'] ?? null) && IgAcervo::obter((int) $p['tela_id']) ? (int) $p['tela_id'] : null;
            $seg = 8;
            $narr = [];
            if ($p['ok'] && ($p['narracao'] ?? '') !== '') {
                $n = IgVideoAi::gerarNarracao($p['narracao'], $cfg['voz']);
                if ($n['ok']) {
                    $seg = IgVideoAi::duracaoParaNarracao($n['segundos']);
                    $narr = ['narracao_wav' => IgVideoAi::salvarNarracao($id, $n['wav']), 'narracao_texto' => $p['narracao'],
                        'narracao_seg' => $n['segundos'], 'voz' => $cfg['voz']];
                } else {
                    $log("Reels #{$id}: narração falhou ({$n['error']}); segue sem voz");
                }
            }
            $v = $p['ok'] ? IgVideoAi::iniciar($p['prompt'], $seg, '720p') : ['ok' => false, 'error' => $p['error'] ?? 'cena'];
            if ($v['ok']) {
                IgPostService::igLog($id, 'video_ia_iniciado', ['id' => $v['id'], 'modelo' => IgVideoAi::model(), 'segundos' => $seg, 'resolucao' => '720p',
                    'custo_usd_estimado' => IgVideoAi::custoUsd($seg, '720p'), 'titulo' => $p['titulo'] ?? '', 'prompt' => mb_substr($p['prompt'], 0, 500), 'autopilot' => true, 'tela_id' => $telaId] + $narr);
                $log("Reels #{$id}: vídeo em geração no Google");

                return ['ok' => true, 'post_id' => $id, 'tema' => $escolha['tema'], 'estrategia' => $escolha['estrategia'], 'formato' => 'reels'];
            }
            $log("Reels #{$id}: falhou ({$v['error']}); usando imagem");
        }

        $img = self::gerarImagemDoPost($id, $briefing, $tema['publico'], $melhor['legenda'], $escolha['tema']);
        if (! $img['ok']) {
            IgPostService::igLog($id, 'autopilot_erro', ['etapa' => 'imagem', 'erro' => $img['error']]);

            return ['ok' => false, 'post_id' => $id, 'error' => 'Imagem: ' . $img['error']];
        }
        self::avisarPronto($id);

        return ['ok' => true, 'post_id' => $id, 'tema' => $escolha['tema'], 'estrategia' => $escolha['estrategia'], 'formato' => 'feed'];
    }

    /** Gera imagem com moldura e a aplica ao post (formato feed). */
    private static function gerarImagemDoPost(int $id, string $briefing, string $publico, string $legenda, ?string $tema = null): array
    {
        // Acervo: o Claude escolhe uma tela ou foto que combine; ela vai como referência para o Google.
        $p = IgImageAi::criarPrompt($briefing, $publico, $legenda, null, IgAcervo::catalogoTexto());
        if (! $p['ok']) {
            return $p;
        }
        $item = $p['tela_id'] ? IgAcervo::obter((int) $p['tela_id']) : null;
        if (self::usarFotoDireto($tema, $item)) {
            // Assunto de equipamento + foto real escolhida: a própria foto vira o post (título e moldura).
            try {
                $jpeg = IgAcervo::mockup($item['id'], $p['titulo'] ?? '');
                $name = $id . '_tela' . bin2hex(random_bytes(7)) . '.jpg';
                file_put_contents(IgPostService::pubIgDir() . '/' . $name, $jpeg);
                db()->prepare("UPDATE ig_posts SET media_type='feed', imagem_path=?, imagem_mime='image/jpeg', video_path=NULL, atualizado_em=NOW() WHERE id=?")
                    ->execute([$name, $id]);
                IgPostService::igLog($id, 'imagem_upload', ['path' => $name, 'origem' => 'foto_real', 'tela_id' => $item['id'], 'autopilot' => true]);

                return ['ok' => true];
            } catch (Throwable $e) {
                // segue com a imagem de IA
            }
        }
        $ref = $item ? IgAcervo::bytes($item['id']) : null;
        $g = IgImageAi::gerarImagem($p['prompt'], $ref);
        if (! $g['ok'] && $ref !== null) {
            $ref = null; // sem a tela, tenta de novo só com a cena
            $g = IgImageAi::gerarImagem($p['prompt']);
        }
        if (! $g['ok']) {
            return $g;
        }
        $jpeg = IgImageAi::aplicarMarca($g['bytes'], $p['titulo'] ?? '', true);
        $name = $id . '_ia' . bin2hex(random_bytes(7)) . '.jpg';
        file_put_contents(IgPostService::pubIgDir() . '/' . $name, $jpeg);
        db()->prepare("UPDATE ig_posts SET media_type='feed', imagem_path=?, imagem_mime='image/jpeg', video_path=NULL, atualizado_em=NOW() WHERE id=?")
            ->execute([$name, $id]);
        IgPostService::igLog($id, 'imagem_ia_gerada', ['modelo' => IgImageAi::model(), 'custo_usd_estimado' => IgImageAi::estimatedCostUsd(), 'autopilot' => true, 'tela_id' => $ref !== null ? $p['tela_id'] : null]);

        return ['ok' => true];
    }

    /**
     * Reels automáticos: conclui os vídeos prontos; se falhou ou está perto do horário sem vídeo, troca por imagem.
     */
    public static function processarVideos(?callable $log = null): void
    {
        $log ??= static function (string $m): void {};
        $rows = db()->query("SELECT id, briefing, briefing_publico, legenda, tema, publish_at FROM ig_posts
            WHERE origem='auto' AND media_type='reels' AND (video_path IS NULL OR video_path='')
              AND estado IN ('agendado','em_revisao','aprovado')")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $u = IgVideoAi::ultimaGeracao($id);
            $minutos = (strtotime((string) $r['publish_at']) - time()) / 60;
            $falhou = ! $u || $u['evento'] === 'video_ia_falhou';
            if (! $falhou && $u['evento'] === 'video_ia_iniciado') {
                $c = IgVideoAi::consultar((string) ($u['payload']['id'] ?? ''));
                if ($c['status'] === 'completed') {
                    $wav = IgVideoAi::caminhoNarracao($u['payload']['narracao_wav'] ?? null);
                    $mp4 = IgVideoAi::aplicarMarca($c['bytes'], (string) ($u['payload']['titulo'] ?? ''), $wav, $u['payload']['narracao_texto'] ?? null,
                        isset($u['payload']['tela_id']) ? (int) $u['payload']['tela_id'] : null);
                    if ($wav) {
                        @unlink($wav);
                    }
                    $name = $id . '_ria' . bin2hex(random_bytes(7)) . '.mp4';
                    file_put_contents(IgPostService::pubIgDir() . '/' . $name, $mp4);
                    db()->prepare("UPDATE ig_posts SET video_path=?, video_mime='video/mp4', atualizado_em=NOW() WHERE id=?")->execute([$name, $id]);
                    IgPostService::igLog($id, 'video_ia_pronto', ['id' => $u['payload']['id'] ?? null, 'aplicado' => $name]);
                    $log("Reels #{$id}: vídeo pronto");
                    self::avisarPronto($id);
                    continue;
                }
                if ($c['status'] === 'failed') {
                    IgPostService::igLog($id, 'video_ia_falhou', ['id' => $u['payload']['id'] ?? null, 'erro' => $c['error']]);
                    $falhou = true;
                }
            }
            if ($falhou || $minutos < 45) {
                $log("Reels #{$id}: sem vídeo; trocando por imagem");
                $img = self::gerarImagemDoPost($id, (string) $r['briefing'], (string) $r['briefing_publico'], (string) $r['legenda'], $r['tema'] ?: null);
                if ($img['ok']) {
                    self::avisarPronto($id);
                } else {
                    IgPostService::igLog($id, 'autopilot_erro', ['etapa' => 'imagem_fallback', 'erro' => $img['error']]);
                }
            }
        }
    }

    /** E-mail com a prévia do post (uma vez por post). */
    public static function avisarPronto(int $id): void
    {
        $cfg = self::config();
        if ($cfg['modo'] === 'silencioso' || $cfg['email'] === '') {
            return;
        }
        $ja = db()->prepare("SELECT 1 FROM ig_post_log WHERE post_id=? AND evento='autopilot_aviso' LIMIT 1");
        $ja->execute([$id]);
        if ($ja->fetchColumn()) {
            return;
        }
        $p = IgPostService::getPost($id);
        if (! $p) {
            return;
        }
        $quando = (new DateTimeImmutable((string) $p['publish_at']))->format('d/m \à\s H\h');
        $tema = self::TEMAS[$p['tema'] ?? '']['label'] ?? 'Post';
        $midia = $p['media_type'] === 'reels' && $p['video_path']
            ? '<p><a href="' . htmlspecialchars((string) IgPostService::videoUrlPublica($p['video_path'])) . '">▶ Ver o vídeo do Reels</a></p>'
            : ($p['imagem_path'] ? '<p><img src="' . htmlspecialchars((string) IgPostService::imagemUrlPublica($p['imagem_path'])) . '" alt="" style="max-width:360px;border-radius:8px"></p>' : '');
        $acao = $cfg['modo'] === 'aprovar'
            ? '<p><b>Este post só será publicado se você aprovar no painel.</b></p>'
            : '<p>Se não fizer nada, ele será publicado automaticamente. Para editar ou cancelar, abra o painel antes do horário.</p>';
        $html = '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:560px">'
            . '<h2 style="margin:0 0 6px">Post automático de ' . htmlspecialchars($quando) . '</h2>'
            . '<p style="color:#555;margin:0 0 14px">Assunto: <b>' . htmlspecialchars($tema) . '</b> · ' . ($p['media_type'] === 'reels' ? 'Reels' : 'Imagem') . '</p>'
            . $midia
            . '<div style="white-space:pre-wrap;background:#f3f6fb;padding:12px;border-radius:8px;font-size:14px">' . htmlspecialchars((string) $p['legenda']) . "\n\n" . htmlspecialchars((string) $p['hashtags']) . '</div>'
            . $acao
            . '<p><a href="' . htmlspecialchars(rtrim(APP_URL, '/') . '/aquaiot-v2/admin.php#instagram') . '" style="background:#00d4ff;color:#0b1a2e;padding:10px 16px;border-radius:6px;text-decoration:none;font-weight:bold">Abrir no painel</a></p>'
            . '</div>';
        $ok = aquaiot_send_mail($cfg['email'], 'Instagram: post automático de ' . $quando . ' — ' . $tema, $html);
        IgPostService::igLog($id, 'autopilot_aviso', ['para' => $cfg['email'], 'ok' => $ok]);
    }

    // ── Relatório ──────────────────────────────────────────────────────────────

    /** HTML do relatório de um período (ranking por assunto + recomendação). */
    public static function relatorioHtml(DateTimeImmutable $de, DateTimeImmutable $ate, string $titulo): array
    {
        $rk = self::ranking($de, $ate);
        $fmt = db()->prepare("SELECT media_type, COUNT(*) n, AVG(" . self::SCORE_SQL . ") s, AVG(COALESCE(ig_reach,0)) a FROM ig_posts
            WHERE estado='publicado' AND insights_at IS NOT NULL AND publicado_em BETWEEN ? AND ? GROUP BY media_type");
        $fmt->execute([$de->format('Y-m-d H:i:s'), $ate->format('Y-m-d H:i:s')]);
        $formatos = $fmt->fetchAll(PDO::FETCH_ASSOC);

        $linhas = '';
        foreach ($rk as $i => $r) {
            $linhas .= '<tr><td>' . ($i + 1) . '</td><td>' . htmlspecialchars($r['label'])
                . ($r['melhor_permalink'] ? ' <a href="' . htmlspecialchars($r['melhor_permalink']) . '">ver</a>' : '')
                . '</td><td style="text-align:right">' . $r['posts'] . '</td><td style="text-align:right">' . $r['alcance_medio']
                . '</td><td style="text-align:right">' . $r['salvos'] . '</td><td style="text-align:right">' . $r['curtidas']
                . '</td><td style="text-align:right"><b>' . $r['score_medio'] . '</b></td></tr>';
        }
        $fmtTxt = implode(' · ', array_map(fn ($f) => ($f['media_type'] === 'reels' ? 'Reels' : ($f['media_type'] === 'carousel' ? 'Carrossel' : 'Imagem'))
            . ': ' . (int) $f['n'] . ' post(s), alcance médio ' . round((float) $f['a']), $formatos));

        if ($rk === []) {
            $conclusao = 'Nenhum post publicado com métricas neste período.';
        } else {
            $conclusao = 'Melhor assunto: <b>' . htmlspecialchars($rk[0]['label']) . '</b> (pontuação média ' . $rk[0]['score_medio'] . ').';
            if (count($rk) > 1) {
                $ult = end($rk);
                $conclusao .= ' Menor resultado: ' . htmlspecialchars($ult['label']) . '.';
            }
            $conclusao .= ' O piloto automático passa a repetir mais o assunto vencedor, com ângulos novos, e continua testando assuntos pouco usados.';
            if (array_sum(array_column($rk, 'posts')) < 6) {
                $conclusao .= ' <i>Amostra ainda pequena: trate como tendência, não como conclusão.</i>';
            }
        }

        $html = '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:640px">'
            . '<h2 style="margin:0 0 4px">' . htmlspecialchars($titulo) . '</h2>'
            . '<p style="color:#555;margin:0 0 14px">' . $de->format('d/m/Y') . ' a ' . $ate->format('d/m/Y') . '</p>'
            . '<p>' . $conclusao . '</p>'
            . '<table cellpadding="6" style="border-collapse:collapse;font-size:13px;width:100%"><tr style="background:#e3eaf5"><th>#</th><th style="text-align:left">Assunto</th><th>Posts</th><th>Alcance médio</th><th>Salvos</th><th>Curtidas</th><th>Pontuação</th></tr>'
            . $linhas . '</table>'
            . ($fmtTxt !== '' ? '<p style="margin-top:12px">Por formato: ' . htmlspecialchars($fmtTxt) . '</p>' : '')
            . '<p style="color:#777;font-size:12px">Pontuação = alcance + salvamentos×5 + curtidas×2 + comentários×3 + compartilhamentos×3 (média por post).</p>'
            . '</div>';

        return ['html' => $html, 'ranking' => $rk];
    }

    /** Envia o relatório do mês anterior no dia 1 (ou da semana anterior, na segunda), uma vez. */
    public static function talvezEnviarRelatorio(DateTimeImmutable $agora, ?callable $log = null): bool
    {
        $log ??= static function (string $m): void {};
        $cfg = self::config();
        if ($cfg['relatorio'] === 'nenhum' || $cfg['email'] === '' || (int) $agora->format('G') < 8) {
            return false;
        }
        if ($cfg['relatorio'] === 'semanal') {
            if ((int) $agora->format('w') !== 1) {
                return false;
            }
            $chave = $agora->format('o-\WW');
            $de = $agora->modify('-7 days')->setTime(0, 0);
            $ate = $agora->modify('-1 day')->setTime(23, 59, 59);
            $titulo = 'Instagram: resultado da semana';
        } else {
            if ((int) $agora->format('j') !== 1) {
                return false;
            }
            $chave = $agora->modify('first day of last month')->format('Y-m');
            $de = $agora->modify('first day of last month')->setTime(0, 0);
            $ate = $agora->modify('last day of last month')->setTime(23, 59, 59);
            $titulo = 'Instagram: resultado de ' . self::mesPt((int) $de->format('n')) . '/' . $de->format('Y');
        }
        if ($cfg['ultimo_relatorio'] === $chave) {
            return false;
        }
        IgInsightsService::syncRecent(30, 60, true);
        $r = self::relatorioHtml($de, $ate, $titulo);
        $ok = aquaiot_send_mail($cfg['email'], $titulo, $r['html']);
        if ($ok) {
            self::salvarConfig(['ultimo_relatorio' => $chave] + $cfg);
        }
        $log('Relatório ' . $chave . ($ok ? ' enviado' : ' FALHOU no envio'));

        return $ok;
    }

    private static function mesPt(int $m): string
    {
        return ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'][$m] ?? '';
    }

    // ── Rodada do cron ─────────────────────────────────────────────────────────

    public static function tick(?callable $log = null): void
    {
        $log ??= static function (string $m): void {};
        self::ensureSchema();
        $cfg = self::config();
        $agora = new DateTimeImmutable('now');
        if ($cfg['ativo'] && $cfg['dias'] !== []) {
            foreach (self::slots($cfg, $agora, $agora->modify('+' . $cfg['antecedencia_h'] . ' hours')) as $slot) {
                $r = self::prepararSlot($slot, self::formatoDoSlot($cfg, $slot), $log);
                if (empty($r['ja_existia'])) {
                    $log('Slot ' . $slot->format('d/m H\h') . ': ' . ($r['ok'] ? 'post #' . $r['post_id'] . ' preparado' : 'ERRO ' . ($r['error'] ?? '')));
                }
            }
        }
        // Vídeos e relatório rodam mesmo com o piloto desligado (posts já criados seguem até o fim).
        self::processarVideos($log);
        self::talvezEnviarRelatorio($agora, $log);
    }
}
