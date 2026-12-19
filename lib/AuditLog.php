<?php
declare(strict_types=1);

/**
 * Trilha de auditoria do portal (tabela aq_auditoria).
 * Grava quem fez o quê, quando, de onde (IP, navegador, origem) e o que mudou (antes/depois).
 * Senhas, tokens e segredos nunca são gravados. Falhas de auditoria não interrompem a requisição.
 */

/** Campos que nunca têm o valor gravado (só "(alterado)"). */
const AQ_AUDIT_SEGREDO = '/senha|password|token|secret|segredo|totp|recupera|api_key|chave_privada/i';

/** Colunas novas (origem, navegador, resultado, antes/depois, Conta AquaIoT): criadas no primeiro uso. */
function aquaiot_audit_schema(PDO $pdo): void
{
    static $ok = false;
    if ($ok) {
        return;
    }
    $ok = true;
    $tem = array_column($pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_auditoria'")->fetchAll(PDO::FETCH_ASSOC), 'COLUMN_NAME');
    $novas = [
        'resultado'  => "ADD COLUMN resultado VARCHAR(10) NOT NULL DEFAULT 'ok' AFTER acao",
        'mudancas'   => 'ADD COLUMN mudancas LONGTEXT NULL AFTER detalhes',
        'origem'     => 'ADD COLUMN origem VARCHAR(20) NULL AFTER ip',
        'user_agent' => 'ADD COLUMN user_agent VARCHAR(255) NULL AFTER origem',
        'conta_id'   => 'ADD COLUMN conta_id INT UNSIGNED NULL AFTER admin_nome',
    ];
    $alter = [];
    foreach ($novas as $col => $sql) {
        if (!in_array($col, $tem, true)) {
            $alter[] = $sql;
        }
    }
    if ($alter) {
        $pdo->exec('ALTER TABLE aq_auditoria ' . implode(', ', $alter));
    }
    if (!in_array('resultado', $tem, true)) {
        $pdo->exec('ALTER TABLE aq_auditoria ADD INDEX idx_acao (acao, criado_em)');
    }

    // Etapa 3: corrente de hashes (alterar/apagar uma linha quebra a corrente), ponta e expurgos.
    $pdo->exec('CREATE TABLE IF NOT EXISTS aq_auditoria_cabeca (
        id TINYINT UNSIGNED PRIMARY KEY, ultimo_id INT UNSIGNED NULL, ultimo_hash CHAR(64) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE IF NOT EXISTS aq_auditoria_expurgos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        apagados INT UNSIGNED NOT NULL, faixas LONGTEXT NOT NULL, corte_geral DATE NOT NULL, corte_financeiro DATE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!in_array('hash', $tem, true)) {
        $pdo->exec('ALTER TABLE aq_auditoria ADD COLUMN prev_hash CHAR(64) NULL, ADD COLUMN hash CHAR(64) NULL');
        aquaiot_audit_encadear_existentes($pdo);
    }
}

/** Campos que entram no hash de cada registro (o id não entra: a ordem vem da corrente). */
const AQ_AUDIT_CAMPOS_HASH = ['criado_em', 'admin_id', 'admin_nome', 'conta_id', 'acao', 'resultado', 'alvo_tipo', 'alvo_id',
    'alvo_nome', 'detalhes', 'mudancas', 'ip', 'origem', 'user_agent'];

function aquaiot_audit_hash(array $linha, ?string $anterior): string
{
    $dados = [];
    foreach (AQ_AUDIT_CAMPOS_HASH as $c) {
        $dados[$c] = isset($linha[$c]) ? (string) $linha[$c] : null;
    }

    return hash('sha256', ($anterior ?? '') . '|' . json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Registros que já existiam entram na corrente na ordem em que foram gravados (uma vez só). */
function aquaiot_audit_encadear_existentes(PDO $pdo): void
{
    $anterior = null;
    $ultimo = null;
    $up = $pdo->prepare('UPDATE aq_auditoria SET prev_hash = ?, hash = ? WHERE id = ?');
    $ultimoId = 0;
    do {
        $st = $pdo->prepare('SELECT * FROM aq_auditoria WHERE id > ? ORDER BY id LIMIT 1000');
        $st->execute([$ultimoId]);
        $linhas = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($linhas as $l) {
            $h = aquaiot_audit_hash($l, $anterior);
            $up->execute([$anterior, $h, $l['id']]);
            $anterior = $h;
            $ultimo = (int) $l['id'];
            $ultimoId = $ultimo;
        }
    } while (count($linhas) === 1000);
    $pdo->prepare('INSERT INTO aq_auditoria_cabeca (id, ultimo_id, ultimo_hash) VALUES (1, ?, ?)
        ON DUPLICATE KEY UPDATE ultimo_id = VALUES(ultimo_id), ultimo_hash = VALUES(ultimo_hash)')->execute([$ultimo, $anterior]);
}

/** De onde veio a ação: cron/servidor, API de parceiros ou site. */
function aquaiot_audit_origem(): string
{
    if (PHP_SAPI === 'cli') {
        return 'servidor';
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if (str_contains($uri, '/api/v1/')) {
        return 'parceiro';
    }

    return 'web';
}

/**
 * Antes/depois só dos campos que mudaram: campo => [antes, depois].
 * Campos de senha/segredo aparecem só como "(alterado)".
 *
 * @param list<string> $ignorar
 */
function aquaiot_audit_diff(array $antes, array $depois, array $ignorar = []): array
{
    $out = [];
    foreach ($depois as $campo => $novo) {
        if (in_array($campo, $ignorar, true)) {
            continue;
        }
        $velho = $antes[$campo] ?? null;
        if ((string) json_encode($velho) === (string) json_encode($novo)
            || (is_scalar($velho) && is_scalar($novo) && (string) $velho === (string) $novo)) {
            continue;
        }
        $out[$campo] = preg_match(AQ_AUDIT_SEGREDO, (string) $campo)
            ? [$velho === null || $velho === '' ? null : '(oculto)', '(alterado)']
            : [$velho, $novo];
    }

    return $out;
}

/** Estrutura aninhada em campos "a.b.c" (para o antes/depois mostrar só o que mudou). */
function aquaiot_audit_achatar(array $dados, string $prefixo = ''): array
{
    $out = [];
    foreach ($dados as $k => $v) {
        $chave = $prefixo === '' ? (string) $k : $prefixo . '.' . $k;
        if (is_array($v) && $v !== [] && count($out) < 500) {
            $out += aquaiot_audit_achatar($v, $chave);
        } else {
            $out[$chave] = $v;
        }
    }

    return $out;
}

/**
 * Registra uma ação. $admin = quem fez (id/nome); id 0 quando não há sessão (ex.: login que falhou).
 * $mudancas = antes/depois (aquaiot_audit_diff); $resultado = ok | negado | falhou.
 */
function aquaiot_audit_log(PDO $pdo, array $admin, string $acao, string $alvo_tipo = '', string $alvo_id = '', string $alvo_nome = '', array $detalhes = [], array $mudancas = [], string $resultado = 'ok'): void
{
    try {
        aquaiot_audit_schema($pdo);
        foreach ($detalhes as $k => $v) {
            if (preg_match(AQ_AUDIT_SEGREDO, (string) $k)) {
                $detalhes[$k] = '(oculto)';
            }
        }
        $ip = function_exists('aquaiot_request_real_ip') ? aquaiot_request_real_ip() : ($_SERVER['REMOTE_ADDR'] ?? null);
        $conta = $_SESSION['aq_conta']['user_id'] ?? null;
        $valores = [
                (int) ($admin['id'] ?? 0),
                mb_substr((string) ($admin['nome'] ?? ''), 0, 120),
                $conta !== null ? (int) $conta : null,
                $acao,
                in_array($resultado, ['ok', 'negado', 'falhou'], true) ? $resultado : 'ok',
                $alvo_tipo ?: null,
                $alvo_id   ?: null,
                $alvo_nome !== '' ? mb_substr($alvo_nome, 0, 180) : null,
                $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null,
                $mudancas ? json_encode($mudancas, JSON_UNESCAPED_UNICODE) : null,
                $ip ? mb_substr((string) $ip, 0, 45) : null,
                aquaiot_audit_origem(),
                isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
            ];
        // Ponta da corrente travada: um registro de cada vez, cada um com o hash do anterior.
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $pdo->exec('INSERT IGNORE INTO aq_auditoria_cabeca (id) VALUES (1)');
            $cab = $pdo->query('SELECT ultimo_hash FROM aq_auditoria_cabeca WHERE id = 1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
            $pdo->prepare('INSERT INTO aq_auditoria (admin_id, admin_nome, conta_id, acao, resultado, alvo_tipo, alvo_id, alvo_nome, detalhes, mudancas, ip, origem, user_agent)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($valores);
            $novoId = (int) $pdo->lastInsertId();
            $st = $pdo->prepare('SELECT * FROM aq_auditoria WHERE id = ?');
            $st->execute([$novoId]);
            $anterior = $cab['ultimo_hash'] ?? null;
            $h = aquaiot_audit_hash($st->fetch(PDO::FETCH_ASSOC) ?: [], $anterior);
            $pdo->prepare('UPDATE aq_auditoria SET prev_hash = ?, hash = ? WHERE id = ?')->execute([$anterior, $h, $novoId]);
            $pdo->prepare('UPDATE aq_auditoria_cabeca SET ultimo_id = ?, ultimo_hash = ? WHERE id = 1')->execute([$novoId, $h]);
            if ($propria) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } catch (Throwable $e) {
        error_log('aquaiot_audit_log falhou: ' . $e->getMessage());
    }
}

/**
 * Confere a corrente inteira: alteração, linha apagada no meio (fora de expurgo) ou no fim.
 *
 * @return array{corrente_ok: bool, registros: int, ultimo_id: ?int, ultimo_hash: ?string, problemas: list<string>}
 */
function aquaiot_audit_verificar(PDO $pdo): array
{
    aquaiot_audit_schema($pdo);
    $faixas = [];
    foreach ($pdo->query('SELECT faixas FROM aq_auditoria_expurgos') as $e) {
        foreach ((array) json_decode((string) $e['faixas'], true) as $f) {
            $faixas[] = [(int) $f[0], (int) $f[1]];
        }
    }
    $expurgado = function (int $de, int $ate) use ($faixas): bool {
        for ($i = $de; $i <= $ate; $i++) {
            $ok = false;
            foreach ($faixas as [$a, $b]) {
                if ($i >= $a && $i <= $b) { $i = $b; $ok = true; break; }
            }
            if (!$ok) return false;
        }
        return true;
    };
    $problemas = [];
    $antHash = null;
    $antId = null;
    $n = 0;
    $ultimoId = 0;
    do {
        $st = $pdo->prepare('SELECT * FROM aq_auditoria WHERE id > ? ORDER BY id LIMIT 1000');
        $st->execute([$ultimoId]);
        $linhas = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($linhas as $l) {
            $n++;
            $id = (int) $l['id'];
            // A numeração pode pular sozinha (gravação desfeita); o que vale é o encadeamento dos hashes.
            if ($antId !== null && $l['prev_hash'] !== $antHash && !($id > $antId + 1 && $expurgado($antId + 1, $id - 1))) {
                $problemas[] = "registro {$id}: não aponta para o registro anterior ({$antId}) — linha apagada ou alterada entre eles";
            }
            if ($l['hash'] === null || !hash_equals(aquaiot_audit_hash($l, $l['prev_hash']), (string) $l['hash'])) {
                $problemas[] = "registro {$id}: conteúdo diferente do que foi gravado";
            }
            $antHash = $l['hash'];
            $antId = $id;
            $ultimoId = $id;
            if (count($problemas) > 50) break 2;
        }
    } while (count($linhas) === 1000);
    $cab = $pdo->query('SELECT ultimo_id, ultimo_hash FROM aq_auditoria_cabeca WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    if ($cab && $cab['ultimo_id'] !== null && (int) $cab['ultimo_id'] !== (int) $antId) {
        $problemas[] = "a ponta da corrente é o registro {$cab['ultimo_id']}, mas o último guardado é {$antId} (linhas apagadas no fim?)";
    } elseif ($cab && $cab['ultimo_hash'] !== $antHash) {
        $problemas[] = 'o hash da ponta da corrente não confere com o último registro';
    }

    return ['corrente_ok' => $problemas === [], 'registros' => $n, 'ultimo_id' => $antId, 'ultimo_hash' => $antHash, 'problemas' => array_slice($problemas, 0, 50)];
}

/**
 * Prazo de guarda: apaga o que passou de $anos (de $anosFinanceiro para o financeiro) e registra o expurgo.
 *
 * @return array{apagados: int}
 */
function aquaiot_audit_expurgar(PDO $pdo, int $anos, int $anosFinanceiro): array
{
    aquaiot_audit_schema($pdo);
    $anos = max(1, $anos);
    $anosFinanceiro = max($anos, $anosFinanceiro);
    $geral = date('Y-m-d', strtotime("-{$anos} years"));
    $fin = date('Y-m-d', strtotime("-{$anosFinanceiro} years"));
    $financeiro = "(acao LIKE 'fin\\_%' OR acao LIKE 'fatura\\_%' OR acao LIKE 'admin\\_cond\\_%' OR acao LIKE 'admin\\_plano%')";
    $st = $pdo->prepare("SELECT id FROM aq_auditoria WHERE (criado_em < ? AND NOT {$financeiro}) OR criado_em < ? ORDER BY id");
    $st->execute([$geral, $fin]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) {
        return ['apagados' => 0];
    }
    $faixas = [];
    foreach ($ids as $id) {
        $u = count($faixas) - 1;
        if ($u >= 0 && $faixas[$u][1] === $id - 1) { $faixas[$u][1] = $id; } else { $faixas[] = [$id, $id]; }
    }
    $pdo->prepare('INSERT INTO aq_auditoria_expurgos (apagados, faixas, corte_geral, corte_financeiro) VALUES (?,?,?,?)')
        ->execute([count($ids), json_encode($faixas), $geral, $fin]);
    foreach (array_chunk($ids, 1000) as $lote) {
        $pdo->prepare('DELETE FROM aq_auditoria WHERE id IN (' . implode(',', array_fill(0, count($lote), '?')) . ')')->execute($lote);
    }
    aquaiot_audit_log($pdo, ['id' => 0, 'nome' => 'Prazo de guarda'], 'auditoria_expurgo', '', '', '', ['apagados' => count($ids), 'corte_geral' => $geral, 'corte_financeiro' => $fin]);

    return ['apagados' => count($ids)];
}

/**
 * Alertas de segurança do portal desde o registro $desdeId (o Hidro manda e-mail e guarda na trilha dele).
 * $desdeId = 0: primeira chamada, só devolve a posição atual (não alerta o histórico).
 *
 * @return array{ultimo_id: int, alertas: list<array{regra: string, resumo: string, chave: string}>}
 */
function aquaiot_audit_alertas(PDO $pdo, int $desdeId): array
{
    aquaiot_audit_schema($pdo);
    $ultimo = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM aq_auditoria')->fetchColumn();
    if ($desdeId <= 0) {
        return ['ultimo_id' => $ultimo, 'alertas' => []];
    }
    $alertas = [];
    // Muitas tentativas sem sucesso para o mesmo e-mail em 15 min.
    $st = $pdo->query("SELECT admin_nome, COUNT(*) n FROM aq_auditoria WHERE acao = 'login_falhou' AND criado_em >= (NOW() - INTERVAL 15 MINUTE) GROUP BY admin_nome HAVING n >= 5");
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $alertas[] = ['regra' => 'login_falhas', 'resumo' => "{$r['n']} tentativas de login sem sucesso em 15 min para {$r['admin_nome']}.", 'chave' => 'login:' . mb_strtolower((string) $r['admin_nome'])];
    }
    $st = $pdo->prepare("SELECT * FROM aq_auditoria WHERE id > ? AND id <= ? AND acao IN ('editar_cliente','criar_cliente','excluir_cliente','2fa_desativado','backup_restaurar','backup_excluir') ORDER BY id");
    $st->execute([$desdeId, $ultimo]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $mud = (array) json_decode((string) $e['mudancas'], true);
        $det = (array) json_decode((string) $e['detalhes'], true);
        $quem = $e['admin_nome'] ?: 'alguém';
        $alvo = $e['alvo_nome'] ?: ('#' . $e['alvo_id']);
        $resumo = match (true) {
            $e['acao'] === 'editar_cliente' && isset($mud['admin']) && (int) ($mud['admin'][1] ?? 0) === 1 => "{$quem} tornou {$alvo} administrador do portal.",
            $e['acao'] === 'editar_cliente' && isset($mud['admin_painel_tabs']) => "{$quem} mudou o acesso de administrador de {$alvo}.",
            $e['acao'] === 'criar_cliente' && !empty($det['admin']) => "{$quem} criou o administrador {$alvo} no portal.",
            $e['acao'] === 'excluir_cliente' => "{$quem} excluiu o cliente {$alvo} do portal.",
            $e['acao'] === '2fa_desativado' => "{$quem} desativou o 2FA da conta {$alvo}.",
            $e['acao'] === 'backup_restaurar' => "{$quem} restaurou um backup no portal.",
            $e['acao'] === 'backup_excluir' => "{$quem} apagou um backup no portal.",
            default => null,
        };
        if ($resumo !== null) {
            $alertas[] = ['regra' => $e['acao'], 'resumo' => $resumo, 'chave' => 'evento:' . $e['id']];
        }
    }

    return ['ultimo_id' => $ultimo, 'alertas' => $alertas];
}
