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
        $pdo->prepare('INSERT INTO aq_auditoria (admin_id, admin_nome, conta_id, acao, resultado, alvo_tipo, alvo_id, alvo_nome, detalhes, mudancas, ip, origem, user_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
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
            ]);
    } catch (Throwable $e) {
        error_log('aquaiot_audit_log falhou: ' . $e->getMessage());
    }
}
