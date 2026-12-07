<?php
declare(strict_types=1);

require_once __DIR__ . '/BlogContentGenerator.php';
require_once __DIR__ . '/BlogPostService.php';
require_once __DIR__ . '/BlogGit.php';
require_once __DIR__ . '/../Seo/GoogleServiceAccountToken.php';
require_once __DIR__ . '/../Seo/GoogleSearchConsoleNotifier.php';

/**
 * Piloto automático do blog (mesmo modelo do Instagram): 2 artigos por mês.
 *
 *  - 1º horário do mês — DEMANDA: o assunto mais procurado no Google (Search Console, 90 dias):
 *    a página do blog/soluções com mais impressões ganha um artigo novo que aprofunda as buscas
 *    que levam até ela, com outro ângulo (nunca a mesma página duas vezes seguidas).
 *  - 2º horário do mês — TESTE: um assunto ainda pouco explorado (TEMAS_TESTE), para medir o mercado.
 *
 * O artigo é preparado {antecedencia_h} horas antes e vai por e-mail. No modo "avisar" ele é publicado
 * sozinho no horário se ninguém cancelar (Rejeitar no painel); no modo "aprovar" espera a aprovação.
 * Todo dia 1 sai o relatório do blog no Google (impressões e cliques por artigo, demanda × teste).
 */
class BlogAutopilot
{
    /** Assuntos para testar o mercado. A chave vai em blog_posts.tema. */
    public const TEMAS_TESTE = [
        'consumo_medio_apartamento' => [
            'label' => 'Consumo médio de água por apartamento',
            'briefing' => 'Quanto de água um apartamento consome por mês, o que faz o consumo variar (número de moradores, hábitos, vazamentos) e como o morador acompanha o próprio consumo com medição individual.',
            'publico' => 'Moradores e síndicos de condomínios residenciais',
        ],
        'limpeza_caixa_dagua' => [
            'label' => 'Limpeza da caixa d’água do condomínio',
            'briefing' => 'Limpeza e higienização da caixa d’água do condomínio: com que frequência fazer, como planejar sem deixar os moradores sem água e como o monitoramento de nível ajuda a programar a limpeza.',
            'publico' => 'Síndicos e zeladores',
        ],
        'tarifa_por_faixa' => [
            'label' => 'Como funciona a tarifa de água por faixa',
            'briefing' => 'Como funciona a cobrança de água por faixas de consumo e por que dividir a conta igualmente distorce o valor que cada apartamento paga. Explique sem citar valores de tarifas de nenhuma concessionária.',
            'publico' => 'Síndicos, conselho fiscal e moradores',
        ],
        'construtora_entrega' => [
            'label' => 'Medição individual na entrega do prédio',
            'briefing' => 'Para construtoras e incorporadoras: como planejar a medição individual de água desde o projeto e entregar o condomínio com leitura remota funcionando.',
            'publico' => 'Construtoras, incorporadoras e engenheiros',
        ],
        'periodo_adaptacao' => [
            'label' => 'Período de adaptação da individualização',
            'briefing' => 'Como implantar a individualização de água sem conflito: período de adaptação com extratos apenas informativos, comunicação com os moradores e aprovação em assembleia.',
            'publico' => 'Síndicos e administradoras',
        ],
        'pressao_andares_altos' => [
            'label' => 'Pressão de água baixa nos andares altos',
            'briefing' => 'Pressão de água baixa nos andares mais altos do condomínio: causas comuns (reservatório, bombas, tubulação) e como o monitoramento ajuda a encontrar o problema.',
            'publico' => 'Síndicos e zeladores',
        ],
        'dano_vazamento_vizinho' => [
            'label' => 'Vazamento que atinge o vizinho',
            'briefing' => 'Vazamento de água que atinge o apartamento de baixo: como identificar a origem, de quem costuma ser a responsabilidade e como a medição por unidade ajuda a detectar o vazamento cedo. Não dê parecer jurídico definitivo; oriente a buscar o regimento e um profissional.',
            'publico' => 'Moradores e síndicos',
        ],
        'agua_de_reuso' => [
            'label' => 'Reaproveitamento de água no condomínio',
            'briefing' => 'Reaproveitamento de água da chuva e água de reuso em condomínios: onde faz sentido usar, cuidados e como medir o resultado para mostrar a economia em assembleia.',
            'publico' => 'Síndicos e conselho fiscal',
        ],
        'hidrometro_inteligente' => [
            'label' => 'Hidrômetro inteligente x hidrômetro comum',
            'briefing' => 'Diferença entre o hidrômetro comum e o hidrômetro inteligente com telemetria: leitura remota, histórico por hora, alertas de vazamento e de fraude.',
            'publico' => 'Síndicos e administradoras',
        ],
        'administradora_fechamento' => [
            'label' => 'Fechamento do mês para administradoras',
            'briefing' => 'Para administradoras de condomínios: como fechar o rateio de água de vários prédios sem planilha, com leitura remota, extrato por apartamento e leitura automática da conta da concessionária.',
            'publico' => 'Administradoras de condomínios',
        ],
    ];

    public const CONFIG_PADRAO = [
        'ativo'          => true,
        'dias_mes'       => [5, 20],   // 1º = demanda, 2º = teste
        'hora'           => 9,
        'modo'           => 'avisar',  // avisar | aprovar | silencioso
        'email'          => '',        // vazio = o mesmo e-mail do piloto do Instagram
        'antecedencia_h' => 24,
        'ultimo_relatorio' => null,
    ];

    /** Buscas pela marca não indicam assunto. */
    private const BUSCAS_IGNORADAS = '/aqua\s*-?\s*iot|aquaiot|aqua dot|aguatio/i';

    // ── Banco ──────────────────────────────────────────────────────────────────

    public static function ensureSchema(): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $pdo = db();
        $pdo->exec('CREATE TABLE IF NOT EXISTS blog_autopilot (id TINYINT UNSIGNED PRIMARY KEY, config_json TEXT NULL, atualizado_em DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $cols = array_column($pdo->query("SHOW COLUMNS FROM blog_posts")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        foreach (['origem' => 'VARCHAR(16) NULL', 'tema' => 'VARCHAR(190) NULL', 'estrategia' => 'VARCHAR(16) NULL'] as $c => $def) {
            if (! in_array($c, $cols, true)) {
                $pdo->exec("ALTER TABLE blog_posts ADD COLUMN {$c} {$def}");
            }
        }
        $ok = true;
    }

    /** @return array<string,mixed> */
    public static function config(): array
    {
        self::ensureSchema();
        $json = db()->query('SELECT config_json FROM blog_autopilot WHERE id=1')->fetchColumn();
        $c = (is_string($json) ? (array) json_decode($json, true) : []) + self::CONFIG_PADRAO;
        $c['dias_mes'] = array_values(array_unique(array_filter(array_map('intval', (array) $c['dias_mes']), static fn (int $d): bool => $d >= 1 && $d <= 28)));
        sort($c['dias_mes']);
        $c['hora'] = max(0, min(23, (int) $c['hora']));
        $c['modo'] = in_array($c['modo'], ['avisar', 'aprovar', 'silencioso'], true) ? $c['modo'] : 'avisar';
        if (trim((string) $c['email']) === '') {
            // Mesmo destinatário dos avisos do Instagram.
            $ig = db()->query("SELECT config_json FROM ig_autopilot WHERE id=1")->fetchColumn();
            $c['email'] = (string) ((is_string($ig) ? (array) json_decode($ig, true) : [])['email'] ?? '');
        }

        return $c;
    }

    /** @param array<string,mixed> $c */
    public static function salvarConfig(array $c): void
    {
        self::ensureSchema();
        db()->prepare('INSERT INTO blog_autopilot (id, config_json, atualizado_em) VALUES (1, ?, NOW())
            ON DUPLICATE KEY UPDATE config_json=VALUES(config_json), atualizado_em=NOW()')
            ->execute([json_encode($c + self::CONFIG_PADRAO, JSON_UNESCAPED_UNICODE)]);
    }

    // ── Horários ───────────────────────────────────────────────────────────────

    /**
     * Horários do mês entre $de e $ate, com a estratégia de cada um.
     *
     * @return list<array{quando:DateTimeImmutable,estrategia:string}>
     */
    public static function slots(array $cfg, DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        $out = [];
        foreach ([$de, $de->modify('first day of next month')] as $mes) {
            foreach ($cfg['dias_mes'] as $i => $dia) {
                $q = $mes->setDate((int) $mes->format('Y'), (int) $mes->format('m'), $dia)->setTime($cfg['hora'], 0);
                if ($q > $de && $q <= $ate) {
                    $out[] = ['quando' => $q, 'estrategia' => $i === 0 ? 'demanda' : 'teste'];
                }
            }
        }

        return $out;
    }

    // ── Search Console ─────────────────────────────────────────────────────────

    /**
     * Linhas do Search Console (últimos $dias), por página ou por busca.
     *
     * @param  list<array{dimension:string,operator:string,expression:string}> $filtros
     * @return list<array{chave:string,cliques:int,impressoes:int,posicao:float}>
     */
    public static function searchConsole(string $dimensao, int $dias = 90, array $filtros = [], int $limite = 50): array
    {
        $token = GoogleServiceAccountToken::getAccessToken(['https://www.googleapis.com/auth/webmasters.readonly']);
        if (! $token) {
            return [];
        }
        $body = [
            'startDate' => date('Y-m-d', strtotime('-' . $dias . ' days')),
            'endDate'   => date('Y-m-d'),
            'dimensions' => [$dimensao],
            'rowLimit'  => $limite,
        ];
        if ($filtros !== []) {
            $body['dimensionFilterGroups'] = [['filters' => $filtros]];
        }
        $ch = curl_init('https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode(GoogleSearchConsoleNotifier::siteUrl()) . '/searchAnalytics/query');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $r = $code === 200 ? json_decode((string) $raw, true) : null;

        return array_map(static fn (array $x): array => [
            'chave' => (string) $x['keys'][0],
            'cliques' => (int) $x['clicks'],
            'impressoes' => (int) $x['impressions'],
            'posicao' => round((float) $x['position'], 1),
        ], (array) ($r['rows'] ?? []));
    }

    // ── Escolha do assunto ─────────────────────────────────────────────────────

    /**
     * DEMANDA: página de conteúdo com mais impressões (sem repetir a última) e as buscas que levam a ela.
     *
     * @return array{tema:string,label:string,briefing:string,publico:string}|null
     */
    public static function temaDemanda(): ?array
    {
        $paginas = array_values(array_filter(
            self::searchConsole('page', 90),
            static fn (array $p): bool => (bool) preg_match('#^https://aquaiot\.com\.br/(blog|solucoes)/[a-z0-9-]+/$#', $p['chave'])
        ));
        usort($paginas, static fn ($a, $b) => $b['impressoes'] <=> $a['impressoes']);
        $ultima = db()->query("SELECT tema FROM blog_posts WHERE origem='auto' AND estrategia='demanda' ORDER BY id DESC LIMIT 1")->fetchColumn();

        foreach ($paginas as $p) {
            $tema = 'demanda:' . parse_url($p['chave'], PHP_URL_PATH);
            if ($tema === $ultima) {
                continue;
            }
            $buscas = array_values(array_filter(
                self::searchConsole('query', 90, [['dimension' => 'page', 'operator' => 'equals', 'expression' => $p['chave']]], 25),
                static fn (array $q): bool => ! preg_match(self::BUSCAS_IGNORADAS, $q['chave'])
            ));
            usort($buscas, static fn ($a, $b) => $b['impressoes'] <=> $a['impressoes']);
            $termos = array_slice(array_map(static fn (array $q): string => '"' . $q['chave'] . '"', $buscas), 0, 8);
            $path = (string) parse_url($p['chave'], PHP_URL_PATH);

            return [
                'tema' => $tema,
                'label' => 'Mais procurado: ' . $path . ' (' . $p['impressoes'] . ' impressões em 90 dias)',
                'briefing' => 'Este é o assunto que mais aparece no Google para o site da AquaIOT: a página ' . $path
                    . ' teve ' . $p['impressoes'] . ' impressões nos últimos 90 dias.'
                    . ($termos !== [] ? ' Buscas reais que levam até ela: ' . implode(', ', $termos) . '.' : '')
                    . ' Escreva um artigo NOVO que aprofunde esse assunto com outro ângulo (dúvida prática, passo a passo, erros comuns ou caso de uso),'
                    . ' sem repetir o conteúdo da página existente, e inclua um link para ' . $path . '.',
                'publico' => 'Síndicos, zeladores e administradoras de condomínios',
            ];
        }

        return null;
    }

    /** TESTE: o assunto da lista menos usado até agora (empate: ordem da lista). */
    public static function temaTeste(): array
    {
        $usos = [];
        foreach (db()->query("SELECT tema, COUNT(*) n FROM blog_posts WHERE origem='auto' AND estrategia='teste' GROUP BY tema") as $r) {
            $usos[(string) $r['tema']] = (int) $r['n'];
        }
        $chaves = array_keys(self::TEMAS_TESTE);
        usort($chaves, static fn ($a, $b) => (($usos[$a] ?? 0) <=> ($usos[$b] ?? 0)) ?: (array_search($a, array_keys(self::TEMAS_TESTE), true) <=> array_search($b, array_keys(self::TEMAS_TESTE), true)));
        $t = self::TEMAS_TESTE[$chaves[0]];

        return ['tema' => $chaves[0], 'label' => 'Teste de mercado: ' . $t['label'], 'briefing' => $t['briefing'], 'publico' => $t['publico']];
    }

    // ── Preparo e publicação ───────────────────────────────────────────────────

    /**
     * Gera o artigo do horário (um por horário, para sempre: cancelar não faz gerar outro).
     *
     * @return array{ok:bool,post_id?:int,ja_existia?:bool,error?:string}
     */
    public static function prepararSlot(DateTimeImmutable $quando, string $estrategia, ?callable $log = null): array
    {
        self::ensureSchema();
        $log ??= static function (string $m): void {};
        $pdo = db();
        $st = $pdo->prepare("SELECT id, estado FROM blog_posts WHERE origem='auto' AND publish_at=? LIMIT 1");
        $st->execute([$quando->format('Y-m-d H:i:s')]);
        $existente = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($existente) {
            // Falha na IA: tenta de novo nas próximas execuções (até 3 vezes); o resto fica como está.
            $tentativas = (int) $pdo->query("SELECT COUNT(*) FROM blog_post_log WHERE post_id=" . (int) $existente['id'] . " AND evento='autopilot_falha'")->fetchColumn();
            if ($existente['estado'] !== 'falha' || $tentativas >= 3) {
                return ['ok' => true, 'ja_existia' => true];
            }
            $pdo->prepare('DELETE FROM blog_posts WHERE id=?')->execute([(int) $existente['id']]);
        }

        $tema = $estrategia === 'demanda' ? (self::temaDemanda() ?? self::temaTeste()) : self::temaTeste();
        if ($estrategia === 'demanda' && ! str_starts_with($tema['tema'], 'demanda:')) {
            $estrategia = 'teste'; // Search Console indisponível: usa um assunto de teste.
        }
        $briefing = $tema['briefing'] . ' Não invente estatísticas, valores de tarifa nem números de leis ou normas que você não tenha certeza.';
        $cfg = self::config();

        // Reserva o horário antes de chamar a IA (evita dois artigos se o cron rodar em paralelo).
        $pdo->prepare("INSERT INTO blog_posts (estado, origem, tema, estrategia, briefing, briefing_publico, publish_at, criado_em, atualizado_em)
            VALUES ('rascunho', 'auto', ?, ?, ?, ?, ?, NOW(), NOW())")
            ->execute([$tema['tema'], $estrategia, $briefing, $tema['publico'], $quando->format('Y-m-d H:i:s')]);
        $id = (int) $pdo->lastInsertId();
        if ($existente) {
            $pdo->prepare("UPDATE blog_post_log SET post_id=? WHERE post_id=? AND evento='autopilot_falha'")->execute([$id, (int) $existente['id']]);
        }

        $gen = BlogContentGenerator::gerarVariacao($briefing, null, $tema['publico'], 'Convide a falar com a AquaIOT pelo WhatsApp', 1);
        if (! $gen['ok'] || empty($gen['sugestao'])) {
            $erro = $gen['error'] ?? 'Falha na IA';
            $pdo->prepare("UPDATE blog_posts SET estado='falha', erro_msg=?, atualizado_em=NOW() WHERE id=?")->execute([mb_substr($erro, 0, 500), $id]);
            BlogPostService::blogLog($id, 'autopilot_falha', ['erro' => $erro]);
            $falhas = (int) $pdo->query("SELECT COUNT(*) FROM blog_post_log WHERE post_id={$id} AND evento='autopilot_falha'")->fetchColumn();
            if ($falhas >= 3) {
                self::avisar($id, $cfg, $tema['label'], $erro . ' (3 tentativas)');
            }

            return ['ok' => false, 'post_id' => $id, 'error' => $erro];
        }
        $s = $gen['sugestao'];
        $estado = $cfg['modo'] === 'aprovar' ? 'em_revisao' : 'aprovado';
        $pdo->prepare("UPDATE blog_posts SET estado=?, titulo=?, slug=?, meta_desc=?, emoji=?, readtime=?, corpo_html=?, faq_json=?,
                aprovado_em=IF(?='aprovado', NOW(), NULL), atualizado_em=NOW() WHERE id=?")
            ->execute([
                $estado, $s['titulo'], BlogPostService::slugUnico((string) $s['slug'], $id), $s['meta_desc'], $s['emoji'], $s['readtime'],
                $s['corpo_html'], ! empty($s['faq']) ? json_encode($s['faq'], JSON_UNESCAPED_UNICODE) : null, $estado, $id,
            ]);
        BlogPostService::blogLog($id, 'autopilot_preparado', ['tema' => $tema['tema'], 'estrategia' => $estrategia, 'publica_em' => $quando->format('c')]);
        $log('Artigo #' . $id . ' (' . $estrategia . ', ' . $tema['tema'] . ') preparado para ' . $quando->format('d/m H\h') . ': ' . $s['titulo']);
        self::avisar($id, $cfg, $tema['label']);

        return ['ok' => true, 'post_id' => $id];
    }

    /** Publica os artigos automáticos aprovados cujo horário chegou. */
    public static function publicarPendentes(?callable $log = null): void
    {
        $log ??= static function (string $m): void {};
        $ids = db()->query("SELECT id FROM blog_posts WHERE origem='auto' AND estado='aprovado' AND publish_at <= NOW()")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            @set_time_limit(300);
            $r = BlogPostService::publicar((int) $id);
            if (! $r['ok']) {
                db()->prepare("UPDATE blog_posts SET estado='falha', erro_msg=? WHERE id=?")->execute([mb_substr((string) $r['error'], 0, 500), $id]);
            }
            BlogPostService::blogLog((int) $id, $r['ok'] ? 'autopilot_publicado' : 'autopilot_publicar_falhou', $r);
            if ($r['ok']) {
                self::avisarPublicado((int) $id, (string) $r['url']);
            }
            $log('Artigo #' . $id . ($r['ok'] ? ' publicado: ' . $r['url'] : ' NÃO publicado: ' . $r['error']));
        }
    }

    private static function avisar(int $id, array $cfg, string $assunto, ?string $erro = null): void
    {
        if ($cfg['modo'] === 'silencioso' || trim((string) $cfg['email']) === '') {
            return;
        }
        $p = BlogPostService::getPost($id);
        if (! $p) {
            return;
        }
        $quando = (new DateTimeImmutable((string) $p['publish_at']))->format('d/m \à\s H\h');
        $painel = rtrim(APP_URL, '/') . '/aquaiot-v2/admin.php#blog';
        $e = static fn (?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        if ($erro !== null) {
            $corpo = '<p style="color:#b91c1c"><b>Não foi possível gerar o artigo:</b> ' . $e($erro) . '</p><p>Abra o painel do blog para tentar de novo.</p>';
        } else {
            $acao = $cfg['modo'] === 'aprovar'
                ? '<p><b>Este artigo só será publicado se você aprovar no painel.</b></p>'
                : '<p>Se não fizer nada, ele será publicado automaticamente. Para editar ou cancelar (Rejeitar), abra o painel antes do horário.</p>';
            $corpo = '<h3 style="margin:14px 0 4px">' . $e($p['emoji'] ?? '') . ' ' . $e($p['titulo']) . '</h3>'
                . '<p style="color:#555;margin:0 0 10px">' . $e($p['meta_desc']) . '</p>'
                . '<div style="background:#f3f6fb;padding:12px;border-radius:8px;font-size:14px;max-height:none">' . mb_substr(strip_tags((string) $p['corpo_html'], '<p><h2><h3><ul><li><strong>'), 0, 4000) . '…</div>'
                . $acao;
        }
        $html = '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:600px">'
            . '<h2 style="margin:0 0 6px">Blog: artigo automático de ' . $e($quando) . '</h2>'
            . '<p style="color:#555;margin:0">' . $e($assunto) . '</p>'
            . $corpo
            . '<p><a href="' . $e($painel) . '" style="background:#00d4ff;color:#0b1a2e;padding:10px 16px;border-radius:6px;text-decoration:none;font-weight:bold">Abrir no painel</a></p></div>';
        $ok = aquaiot_send_mail((string) $cfg['email'], 'Blog: artigo automático de ' . $quando . ($erro ? ' — FALHOU' : ' — ' . ($p['titulo'] ?? '')), $html);
        BlogPostService::blogLog($id, 'autopilot_aviso', ['para' => $cfg['email'], 'ok' => $ok]);
    }

    /**
     * Texto do post para o Perfil da Empresa no Google (até 1.500 caracteres): gancho, resumo e chamada.
     * O Google não libera a API para um perfil só, então o post vai pronto por e-mail para colar.
     */
    public static function postPerfilGoogle(array $post): string
    {
        $titulo = trim((string) $post['titulo']);
        $resumo = trim((string) ($post['meta_desc'] ?? ''));
        // Primeiro parágrafo do artigo como complemento, se couber.
        $primeiro = '';
        if (preg_match('#<p[^>]*>(.*?)</p>#is', (string) $post['corpo_html'], $m)) {
            $primeiro = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        $texto = ($post['emoji'] ? $post['emoji'] . ' ' : '') . $titulo . "\n\n" . $resumo;
        if ($primeiro !== '' && mb_strlen($texto . "\n\n" . $primeiro) <= 1100) {
            $texto .= "\n\n" . $primeiro;
        }

        return mb_substr($texto . "\n\nLeia o artigo completo no blog da AquaIOT.", 0, 1450);
    }

    /** Artigo publicado: link no ar e o post pronto para o Perfil da Empresa no Google. */
    private static function avisarPublicado(int $id, string $url): void
    {
        $cfg = self::config();
        if ($cfg['modo'] === 'silencioso' || trim((string) $cfg['email']) === '') {
            return;
        }
        $p = BlogPostService::getPost($id);
        if (! $p) {
            return;
        }
        $e = static fn (?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $html = '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:600px">'
            . '<h2 style="margin:0 0 6px">Artigo publicado no blog</h2>'
            . '<p style="margin:0 0 14px"><a href="' . $e($url) . '">' . $e($p['titulo']) . '</a></p>'
            . '<h3 style="margin:18px 0 6px">Post pronto para o Perfil da Empresa no Google</h3>'
            . '<ol style="margin:0 0 10px;padding-left:18px;color:#333;font-size:14px">'
            . '<li>Pesquise <b>AquaIOT</b> no Google (logado na conta do perfil) e clique em <b>Posts → Adicionar atualização</b>.</li>'
            . '<li>Cole o texto abaixo e anexe a capa do artigo (link da imagem logo abaixo).</li>'
            . '<li>Em <b>Botão</b>, escolha <b>Saiba mais</b> e cole o link do artigo.</li></ol>'
            . '<div style="white-space:pre-wrap;background:#f3f6fb;padding:12px;border-radius:8px;font-size:14px;border:1px solid #dde5f0">' . $e(self::postPerfilGoogle($p)) . '</div>'
            . '<p style="font-size:14px;margin:12px 0 4px"><b>Link do botão:</b> ' . $e($url) . '</p>';
        $capa = function_exists('aquaiot_blog_cover') ? aquaiot_blog_cover((string) $p['slug']) : null;
        if ($capa) {
            $img = rtrim(APP_URL, '/') . $capa['path'];
            $html .= '<p style="font-size:14px;margin:4px 0"><b>Imagem:</b> <a href="' . $e($img) . '">baixar a capa</a></p>'
                . '<p><img src="' . $e($img) . '" alt="" style="max-width:360px;border-radius:8px"></p>';
        }
        $html .= '</div>';
        $ok = aquaiot_send_mail((string) $cfg['email'], 'Blog publicado + post para o Google: ' . $p['titulo'], $html);
        BlogPostService::blogLog($id, 'autopilot_aviso_publicado', ['ok' => $ok]);
    }

    // ── Relatório mensal ───────────────────────────────────────────────────────

    /** Todo dia 1: impressões e cliques de cada artigo no Google (28 dias), marcando demanda × teste. */
    public static function talvezEnviarRelatorio(DateTimeImmutable $agora, ?callable $log = null): bool
    {
        $log ??= static function (string $m): void {};
        $cfg = self::config();
        $mes = $agora->format('Y-m');
        if ((int) $agora->format('j') !== 1 || (int) $agora->format('G') < $cfg['hora'] || $cfg['ultimo_relatorio'] === $mes || trim((string) $cfg['email']) === '') {
            return false;
        }
        $paginas = array_values(array_filter(self::searchConsole('page', 28, [], 200), static fn ($p) => str_contains($p['chave'], '/blog/') || str_contains($p['chave'], '/solucoes/')));
        usort($paginas, static fn ($a, $b) => $b['impressoes'] <=> $a['impressoes']);
        $autos = [];
        foreach (db()->query("SELECT slug, estrategia, tema FROM blog_posts WHERE origem='auto' AND estado='publicado'") as $r) {
            $autos['/blog/' . $r['slug'] . '/'] = $r;
        }
        $e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $linhas = '';
        foreach (array_slice($paginas, 0, 30) as $p) {
            $path = (string) parse_url($p['chave'], PHP_URL_PATH);
            $a = $autos[$path] ?? null;
            $tag = $a ? ($a['estrategia'] === 'teste' ? '🧪 teste' : '🔥 demanda') : '';
            $linhas .= '<tr><td style="padding:4px 8px">' . $e($path) . '</td><td style="padding:4px 8px">' . $tag . '</td><td style="padding:4px 8px;text-align:right">' . $p['impressoes'] . '</td><td style="padding:4px 8px;text-align:right">' . $p['cliques'] . '</td><td style="padding:4px 8px;text-align:right">' . $p['posicao'] . '</td></tr>';
        }
        $html = '<div style="font-family:Arial,sans-serif;color:#0b1a2e;max-width:720px"><h2>Blog no Google — últimos 28 dias</h2>'
            . '<p>Artigos automáticos: 🔥 demanda (assunto mais procurado) e 🧪 teste (assunto novo para medir o mercado). Um teste que ganha impressões vira candidato a novos artigos.</p>'
            . '<table style="border-collapse:collapse;font-size:13px"><tr style="background:#f3f6fb"><th style="padding:4px 8px;text-align:left">Página</th><th></th><th style="padding:4px 8px">Impressões</th><th style="padding:4px 8px">Cliques</th><th style="padding:4px 8px">Posição</th></tr>'
            . ($linhas ?: '<tr><td colspan="5" style="padding:8px">Sem dados do Search Console.</td></tr>') . '</table></div>';
        $ok = aquaiot_send_mail((string) $cfg['email'], 'Blog: relatório do Google — ' . $agora->modify('-1 month')->format('m/Y'), $html);
        $c = $cfg;
        unset($c['email']);
        $c['ultimo_relatorio'] = $mes;
        $guardado = db()->query('SELECT config_json FROM blog_autopilot WHERE id=1')->fetchColumn();
        $emailGuardado = (string) ((is_string($guardado) ? (array) json_decode($guardado, true) : [])['email'] ?? '');
        self::salvarConfig($c + ['email' => $emailGuardado]);
        $log('Relatório do blog enviado (' . ($ok ? 'ok' : 'falhou') . ')');

        return $ok;
    }

    // ── Ciclo do cron ──────────────────────────────────────────────────────────

    public static function tick(?callable $log = null): void
    {
        $log ??= static function (string $m): void {};
        self::ensureSchema();
        $cfg = self::config();
        $agora = new DateTimeImmutable('now');
        if ($cfg['ativo'] && $cfg['dias_mes'] !== []) {
            foreach (self::slots($cfg, $agora, $agora->modify('+' . (int) $cfg['antecedencia_h'] . ' hours')) as $slot) {
                $r = self::prepararSlot($slot['quando'], $slot['estrategia'], $log);
                if (! $r['ok']) {
                    $log('Horário ' . $slot['quando']->format('d/m H\h') . ': ERRO ' . ($r['error'] ?? ''));
                }
            }
        }
        // Publicação e relatório rodam mesmo com o piloto desligado (artigos já preparados seguem até o fim).
        self::publicarPendentes($log);
        // Versiona no git o que foi publicado (pelo piloto ou à mão no painel) e envia ao GitHub.
        BlogGit::sincronizar($log);
        self::talvezEnviarRelatorio($agora, $log);
    }
}
