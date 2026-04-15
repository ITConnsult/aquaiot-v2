<?php
/**
 * Políticas de alerta por sistema + modelo global (sistema_codigo = 0).
 * Requer migração deploy/sql/aq-alertas-modelo-completo.sql — sem tabelas, o cron mantém comportamento legado.
 */

function aquaiot_alertas_politica_colunas_mensagem(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = false;
    try {
        if (!(bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_politica'")->fetchColumn()) {
            return $cache;
        }
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_alertas_politica'
              AND COLUMN_NAME IN ('titulo_template','corpo_template')
        ")->fetchColumn();
        $cache = $n >= 2;
    } catch (Throwable $e) {
    }

    return $cache;
}

/**
 * Substitui `{chave}` no modelo (UTF-8). Chaves desconhecidas permanecem no texto.
 *
 * @param array<string, string|int|float|bool|null> $vars
 */
function aquaiot_alertas_template_substituir(string $tpl, array $vars): string
{
    if ($tpl === '' || $vars === []) {
        return $tpl;
    }
    $keys = array_keys($vars);
    usort($keys, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    $out = $tpl;
    foreach ($keys as $k) {
        $v = $vars[$k];
        $out = str_replace('{' . $k . '}', $v === null ? '' : (string) $v, $out);
    }

    return $out;
}

/**
 * Título/corpo efetivos: templates em aq_alertas_politica (se preenchidos) senão os padrões do cron.
 *
 * @param array<string, string|int|float|bool|null> $vars placeholders no template
 * @param string|null $tituloWaPadrao se null, usa o mesmo que $tituloClientePadrao
 * @return array{titulo_push:string,titulo_cliente:string,titulo_wa:string,corpo:string}
 */
function aquaiot_alertas_politica_texto_notificacao(
    array $polMap,
    string $tipo,
    string $tituloPushPadrao,
    string $tituloClientePadrao,
    string $corpoPadrao,
    array $vars,
    ?string $tituloWaPadrao = null
): array {
    $titPush = $tituloPushPadrao;
    $titCli  = $tituloClientePadrao;
    $titWa   = $tituloWaPadrao !== null ? $tituloWaPadrao : $tituloClientePadrao;
    $corpo   = $corpoPadrao;
    $p       = $polMap[$tipo] ?? null;
    if ($p === null) {
        return ['titulo_push' => $titPush, 'titulo_cliente' => $titCli, 'titulo_wa' => $titWa, 'corpo' => $corpo];
    }
    $tt = isset($p['titulo_template']) ? trim((string) $p['titulo_template']) : '';
    if ($tt !== '') {
        $t       = aquaiot_alertas_template_substituir($tt, $vars);
        $titPush = mb_substr($t, 0, 200, 'UTF-8');
        $titCli  = $titPush;
        $titWa   = $titPush;
    }
    $ct = isset($p['corpo_template']) ? trim((string) $p['corpo_template']) : '';
    if ($ct !== '') {
        $corpo = mb_substr(aquaiot_alertas_template_substituir($ct, $vars), 0, 2000, 'UTF-8');
    }

    return ['titulo_push' => $titPush, 'titulo_cliente' => $titCli, 'titulo_wa' => $titWa, 'corpo' => $corpo];
}

/**
 * @return array<string, array{ativo:int,cooldown_min:?int,push_ativo:int,whatsapp_ativo:int,titulo_template:?string,corpo_template:?string}>
 */
function aquaiot_alertas_politica_mapa(PDO $pdo, int $sistemaCodigo): array
{
    static $tabelaOk = null;
    if ($tabelaOk === null) {
        try {
            $tabelaOk = (bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_politica'")->fetchColumn();
        } catch (Throwable $e) {
            $tabelaOk = false;
        }
    }
    if (!$tabelaOk) {
        return [];
    }

    $colsMsg = aquaiot_alertas_politica_colunas_mensagem($pdo);
    $sql     = $colsMsg
        ? 'SELECT sistema_codigo, tipo, ativo, cooldown_min, push_ativo, whatsapp_ativo, titulo_template, corpo_template
           FROM aq_alertas_politica WHERE sistema_codigo IN (0, ?) ORDER BY sistema_codigo ASC'
        : 'SELECT sistema_codigo, tipo, ativo, cooldown_min, push_ativo, whatsapp_ativo
           FROM aq_alertas_politica WHERE sistema_codigo IN (0, ?) ORDER BY sistema_codigo ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$sistemaCodigo]);
    $map = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $tipo = (string) $r['tipo'];
        $row  = [
            'ativo'          => (int) $r['ativo'],
            'cooldown_min'   => $r['cooldown_min'] !== null && $r['cooldown_min'] !== '' ? (int) $r['cooldown_min'] : null,
            'push_ativo'     => (int) $r['push_ativo'],
            'whatsapp_ativo' => (int) $r['whatsapp_ativo'],
        ];
        if ($colsMsg) {
            $row['titulo_template'] = $r['titulo_template'] !== null && (string) $r['titulo_template'] !== ''
                ? (string) $r['titulo_template'] : null;
            $row['corpo_template'] = $r['corpo_template'] !== null && (string) $r['corpo_template'] !== ''
                ? (string) $r['corpo_template'] : null;
        } else {
            $row['titulo_template'] = null;
            $row['corpo_template']  = null;
        }
        $map[$tipo] = $row;
    }

    return $map;
}

function aquaiot_alertas_politica_tipo_ativo(array $map, string $tipo): bool
{
    if ($map === []) {
        return true;
    }
    $p = $map[$tipo] ?? null;
    if ($p === null) {
        return true;
    }

    return ($p['ativo'] ?? 1) === 1;
}

function aquaiot_alertas_politica_push(array $map, string $tipo): bool
{
    if ($map === []) {
        return true;
    }
    $p = $map[$tipo] ?? null;
    if ($p === null) {
        return true;
    }

    return ($p['push_ativo'] ?? 1) === 1;
}

function aquaiot_alertas_politica_whatsapp(array $map, string $tipo): bool
{
    if ($map === []) {
        return true;
    }
    $p = $map[$tipo] ?? null;
    if ($p === null) {
        return true;
    }

    return ($p['whatsapp_ativo'] ?? 1) === 1;
}

function aquaiot_alertas_defaults_cooldown_padrao(PDO $pdo): int
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $env = (int) (defined('CRON_ALERTAS_COOLDOWN_MIN') ? CRON_ALERTAS_COOLDOWN_MIN : 30);
    try {
        $ok = (bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_defaults'")->fetchColumn();
        if ($ok) {
            $v = $pdo->query('SELECT cooldown_min_padrao FROM aq_alertas_defaults WHERE id = 1 LIMIT 1')->fetchColumn();
            if ($v !== false && $v !== null) {
                return $cache = max(0, (int) $v);
            }
        }
    } catch (Throwable $e) {
    }

    return $cache = max(0, $env);
}

/**
 * Níveis % em aq_alertas_defaults (id=1). Cache estático por execução.
 *
 * @return array{nivel_sup_warn:int,nivel_sup_crit:int,nivel_inf_warn:int,nivel_inf_crit:int}|null
 */
function aquaiot_alertas_defaults_niveis(PDO $pdo): ?array
{
    static $loaded = false;
    static $cache  = null;
    if ($loaded) {
        return $cache;
    }
    $loaded = true;
    try {
        if (!(bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_defaults'")->fetchColumn()) {
            return $cache = null;
        }
        $r = $pdo->query('SELECT nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit FROM aq_alertas_defaults WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return $cache = null;
        }

        return $cache = [
            'nivel_sup_warn' => max(1, min(99, (int) $r['nivel_sup_warn'])),
            'nivel_sup_crit' => max(1, min(99, (int) $r['nivel_sup_crit'])),
            'nivel_inf_warn' => max(1, min(99, (int) $r['nivel_inf_warn'])),
            'nivel_inf_crit' => max(1, min(99, (int) $r['nivel_inf_crit'])),
        ];
    } catch (Throwable $e) {
        return $cache = null;
    }
}

/**
 * Preenche nivel_sup_* / nivel_inf_* com aq_alertas_defaults quando o sistema não tem linha em aq_alertas
 * ou quando esses campos vêm NULL / string vazia.
 */
function aquaiot_alertas_mescla_niveis_com_defaults(PDO $pdo, array $thresh): array
{
    $defs = aquaiot_alertas_defaults_niveis($pdo);
    $hard = ['nivel_sup_warn' => 25, 'nivel_sup_crit' => 15, 'nivel_inf_warn' => 25, 'nivel_inf_crit' => 15];
    $keys  = ['nivel_sup_warn', 'nivel_sup_crit', 'nivel_inf_warn', 'nivel_inf_crit'];
    foreach ($keys as $k) {
        $v = $thresh[$k] ?? null;
        if ($v !== null && $v !== '') {
            $thresh[$k] = max(1, min(99, (int) $v));
            continue;
        }
        $thresh[$k] = $defs !== null ? $defs[$k] : $hard[$k];
    }

    return $thresh;
}

/**
 * Cooldown efetivo (minutos) para o tipo, após política + legado do cron + default global.
 */
function aquaiot_alertas_politica_cooldown_efetivo(PDO $pdo, array $map, string $tipo, ?int $legacyMin): int
{
    if ($map !== []) {
        $p = $map[$tipo] ?? null;
        if ($p !== null && $p['cooldown_min'] !== null) {
            return max(0, (int) $p['cooldown_min']);
        }
    }
    if ($legacyMin !== null) {
        return max(0, $legacyMin);
    }

    return aquaiot_alertas_defaults_cooldown_padrao($pdo);
}

/**
 * Igual ao podisparar do cron, mas com cooldown resolvido pela política e tipo desativável.
 */
function aquaiot_cron_podisparar(PDO $pdo, int $sistemaCodigo, string $tipo, array $polMap, ?int $legacyMin = null): bool
{
    if ($polMap !== [] && !aquaiot_alertas_politica_tipo_ativo($polMap, $tipo)) {
        return false;
    }

    // CRON_ALERTAS_COOLDOWN_MIN (.env) só entra em aquaiot_alertas_defaults_cooldown_padrao quando política e
    // legado não fixam minutos — nunca pode saltar o intervalo definido em aq_alertas_politica (ex.: WAN 120 min),
    // senão o coletor_rede (1 min) e o cron repetem push/WhatsApp a cada ciclo.
    $min = aquaiot_alertas_politica_cooldown_efetivo($pdo, $polMap, $tipo, $legacyMin);
    if ($min <= 0) {
        return true;
    }

    $st = $pdo->prepare('
        SELECT criado_em FROM aq_alertas_disparados
        WHERE sistema_codigo = ? AND tipo = ?
        ORDER BY criado_em DESC LIMIT 1
    ');
    $st->execute([$sistemaCodigo, $tipo]);
    $row = $st->fetch();
    if (!$row) {
        return true;
    }
    $diff = (time() - strtotime((string) $row['criado_em'])) / 60;

    return $diff >= $min;
}

/** Tipos conhecidos pelo cron (ordem de exibição no admin). */
function aquaiot_alertas_politica_catalogo_tipos(): array
{
    return [
        'wan_offline',
        'dados_sem_retorno',
        'dados_congelados',
        'sup_transbordo',
        'inf_transbordo',
        'sup_ultrapassagem',
        'sup_critico',
        'sup_aviso',
        'inf_ultrapassagem',
        'inf_critico',
        'inf_aviso',
        'vazamento_noturno',
        'consumo_anomalo_diario',
        'bomba0_surto', 'bomba0_falha',
        'bomba1_surto', 'bomba1_falha',
        'bomba2_surto', 'bomba2_falha',
    ];
}

/**
 * Linhas para o admin: valores efetivos (global + override) e se existe override para o sistema.
 *
 * @return list<array{tipo:string,ativo:int,cooldown_min:?int,push_ativo:int,whatsapp_ativo:int,herda_global:int,titulo_template:?string,corpo_template:?string}>
 */
function aquaiot_alertas_politica_para_admin(PDO $pdo, int $sistemaCodigo): array
{
    $map = aquaiot_alertas_politica_mapa($pdo, $sistemaCodigo);
    $overriden = [];
    try {
        $ok = (bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_politica'")->fetchColumn();
        if ($ok) {
            $st = $pdo->prepare('SELECT tipo FROM aq_alertas_politica WHERE sistema_codigo = ?');
            $st->execute([$sistemaCodigo]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $t) {
                $overriden[(string) $t] = true;
            }
        }
    } catch (Throwable $e) {
    }

    $defRow = [
        'ativo' => 1, 'cooldown_min' => null, 'push_ativo' => 1, 'whatsapp_ativo' => 1,
        'titulo_template' => null, 'corpo_template' => null,
    ];
    $out    = [];
    foreach (aquaiot_alertas_politica_catalogo_tipos() as $tipo) {
        $p = $map[$tipo] ?? $defRow;
        $out[] = [
            'tipo'             => $tipo,
            'ativo'            => (int) ($p['ativo'] ?? 1),
            'cooldown_min'     => $p['cooldown_min'] ?? null,
            'push_ativo'       => (int) ($p['push_ativo'] ?? 1),
            'whatsapp_ativo'   => (int) ($p['whatsapp_ativo'] ?? 1),
            'herda_global'     => empty($overriden[$tipo]) ? 1 : 0,
            'titulo_template'  => $p['titulo_template'] ?? null,
            'corpo_template'   => $p['corpo_template'] ?? null,
        ];
    }

    return $out;
}
