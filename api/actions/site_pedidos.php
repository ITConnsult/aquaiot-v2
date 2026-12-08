<?php

declare(strict_types=1);

/**
 * AquaIOT — Pedidos do orçamento rápido do site (/orcamento/).
 *
 * O site grava cada pedido em public_html/data/orcamentos/AAAA-MM.jsonl (e manda e-mail ao comercial).
 * Aqui os pedidos são importados para a tabela site_pedidos (chave: protocolo), onde ganham
 * status de acompanhamento e observações. Acesso: administradores com painel completo.
 */

const SP_STATUS = [
    'novo'      => 'Novo',
    'contato'   => 'Em contato',
    'visita'    => 'Visita agendada',
    'proposta'  => 'Proposta enviada',
    'fechado'   => 'Fechado',
    'perdido'   => 'Perdido',
];

function sp_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_pedidos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        protocolo VARCHAR(20) NOT NULL,
        recebido_em DATETIME NOT NULL,
        nome VARCHAR(80) NOT NULL,
        whatsapp VARCHAR(20) NOT NULL,
        email VARCHAR(120) NULL,
        condominio VARCHAR(120) NULL,
        cidade VARCHAR(80) NULL,
        perfil VARCHAR(20) NULL,
        servicos VARCHAR(120) NOT NULL,
        aptos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        blocos SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        prazo VARCHAR(20) NULL,
        estimativa DECIMAL(10,2) NULL,
        medidores SMALLINT UNSIGNED NULL,
        dados_json TEXT NOT NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'novo',
        observacao TEXT NULL,
        atualizado_por VARCHAR(80) NULL,
        atualizado_em DATETIME NULL,
        UNIQUE KEY uq_protocolo (protocolo),
        KEY ix_recebido (recebido_em),
        KEY ix_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Exclusão é lógica: o pedido continua no arquivo do site e seria reimportado se apagado.
    $tem = $pdo->query("SHOW COLUMNS FROM site_pedidos LIKE 'excluido_em'")->fetch();
    if (! $tem) {
        $pdo->exec('ALTER TABLE site_pedidos ADD COLUMN excluido_em DATETIME NULL, ADD COLUMN excluido_por VARCHAR(80) NULL');
    }
}

/** Importa os pedidos dos arquivos do site (idempotente: protocolo único; uma linha posterior do
 *  mesmo protocolo é atualização do cliente e substitui os dados, sem mexer em status/observação). */
function sp_importar(PDO $pdo): int
{
    $dir = dirname(__DIR__, 3) . '/data/orcamentos';
    $arquivos = glob($dir . '/*.jsonl') ?: [];
    if ($arquivos === []) {
        return 0;
    }
    $ins = $pdo->prepare('INSERT INTO site_pedidos
        (protocolo, recebido_em, nome, whatsapp, email, condominio, cidade, perfil, servicos, aptos, blocos, prazo, estimativa, medidores, dados_json)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE nome=VALUES(nome), whatsapp=VALUES(whatsapp), email=VALUES(email),
            condominio=VALUES(condominio), cidade=VALUES(cidade), perfil=VALUES(perfil), servicos=VALUES(servicos),
            aptos=VALUES(aptos), blocos=VALUES(blocos), prazo=VALUES(prazo), estimativa=VALUES(estimativa),
            medidores=VALUES(medidores), dados_json=VALUES(dados_json)');
    $existe = $pdo->prepare('SELECT 1 FROM site_pedidos WHERE protocolo = ?');
    $novos = 0;
    // Só os dois últimos meses: os anteriores já foram importados.
    foreach (array_slice($arquivos, -2) as $arq) {
        foreach (file($arq, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linha) {
            $d = json_decode($linha, true);
            if (! is_array($d) || empty($d['protocolo'])) {
                continue;
            }
            $ts = strtotime((string) ($d['recebido_em'] ?? '')) ?: time();
            $existe->execute([(string) $d['protocolo']]);
            $ja = (bool) $existe->fetchColumn();
            $est = is_array($d['estimativa'] ?? null) ? $d['estimativa'] : null;
            $ins->execute([
                (string) $d['protocolo'], date('Y-m-d H:i:s', $ts),
                mb_substr((string) ($d['nome'] ?? ''), 0, 80), mb_substr((string) ($d['whatsapp'] ?? ''), 0, 20),
                ($d['email'] ?? '') !== '' ? mb_substr((string) $d['email'], 0, 120) : null,
                ($d['condominio'] ?? '') !== '' ? mb_substr((string) $d['condominio'], 0, 120) : null,
                ($d['cidade'] ?? '') !== '' ? mb_substr((string) $d['cidade'], 0, 80) : null,
                (string) ($d['perfil'] ?? ''), implode(',', (array) ($d['servicos'] ?? [])),
                (int) ($d['aptos'] ?? 0), max(1, (int) ($d['blocos'] ?? 1)), (string) ($d['prazo'] ?? ''),
                $est ? (float) $est['valor'] : null, $est ? (int) $est['medidores'] : null,
                json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $novos += $ja ? 0 : 1;
        }
    }

    return $novos;
}

function sp_row(array $r): array
{
    $d = json_decode((string) $r['dados_json'], true) ?: [];

    return [
        'id'          => (int) $r['id'],
        'protocolo'   => $r['protocolo'],
        'recebido_em' => $r['recebido_em'],
        'nome'        => $r['nome'],
        'whatsapp'    => $r['whatsapp'],
        'email'       => $r['email'],
        'condominio'  => $r['condominio'],
        'cidade'      => $r['cidade'],
        'perfil'      => $r['perfil'],
        'servicos'    => $r['servicos'] !== '' ? explode(',', (string) $r['servicos']) : [],
        'aptos'       => (int) $r['aptos'],
        'blocos'      => (int) $r['blocos'],
        'prazo'       => $r['prazo'],
        'hidrometro'  => $d['hidrometro'] ?? '',
        'entradas'    => $d['entradas'] ?? '',
        'reservatorios' => (int) ($d['reservatorios'] ?? 0),
        'bombas'      => (int) ($d['bombas'] ?? 0),
        'origem'      => $d['origem'] ?? '',
        'estimativa'  => $r['estimativa'] !== null ? (float) $r['estimativa'] : null,
        'medidores'   => $r['medidores'] !== null ? (int) $r['medidores'] : null,
        'minimo'      => (bool) ($d['estimativa']['minimo'] ?? false),
        'status'      => $r['status'],
        'observacao'  => $r['observacao'],
        'atualizado_por' => $r['atualizado_por'],
        'atualizado_em'  => $r['atualizado_em'],
    ];
}

$pdo = db();

if ($action === 'sp_resumo') {
    require_admin_painel_full();
    sp_schema($pdo);
    sp_importar($pdo);
    $novos = (int) $pdo->query("SELECT COUNT(*) FROM site_pedidos WHERE status = 'novo' AND excluido_em IS NULL")->fetchColumn();
    json_out(['novos' => $novos]);
}

if ($action === 'sp_listar') {
    require_admin_painel_full();
    sp_schema($pdo);
    sp_importar($pdo);

    $where = ['excluido_em IS NULL'];
    $args = [];
    $mes = (string) ($input['mes'] ?? '');
    if (preg_match('/^\d{4}-\d{2}$/', $mes)) {
        $where[] = "DATE_FORMAT(recebido_em, '%Y-%m') = ?";
        $args[] = $mes;
    }
    $status = (string) ($input['status'] ?? '');
    if (isset(SP_STATUS[$status])) {
        $where[] = 'status = ?';
        $args[] = $status;
    }
    $servico = (string) ($input['servico'] ?? '');
    if (in_array($servico, ['agua', 'gas', 'reservatorio', 'bombas'], true)) {
        $where[] = 'FIND_IN_SET(?, servicos)';
        $args[] = $servico;
    }
    $busca = trim((string) ($input['q'] ?? ''));
    if ($busca !== '') {
        $where[] = '(nome LIKE ? OR condominio LIKE ? OR cidade LIKE ? OR protocolo LIKE ? OR whatsapp LIKE ?)';
        $like = '%' . $busca . '%';
        array_push($args, $like, $like, $like, $like, $like);
    }
    $sql = 'SELECT * FROM site_pedidos WHERE ' . implode(' AND ', $where) . ' ORDER BY recebido_em DESC LIMIT 500';
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $rows = array_map('sp_row', $st->fetchAll(PDO::FETCH_ASSOC));

    // Resumo do período filtrado (mês), independente do filtro de status.
    $resumoSql = 'SELECT status, COUNT(*) n, SUM(COALESCE(estimativa,0)) v FROM site_pedidos WHERE excluido_em IS NULL'
        . (preg_match('/^\d{4}-\d{2}$/', $mes) ? " AND DATE_FORMAT(recebido_em, '%Y-%m') = ?" : '') . ' GROUP BY status';
    $rs = $pdo->prepare($resumoSql);
    $rs->execute(preg_match('/^\d{4}-\d{2}$/', $mes) ? [$mes] : []);
    $porStatus = [];
    $total = 0;
    $valorFechado = 0.0;
    foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $porStatus[$r['status']] = (int) $r['n'];
        $total += (int) $r['n'];
        if ($r['status'] === 'fechado') {
            $valorFechado += (float) $r['v'];
        }
    }

    json_out([
        'pedidos' => $rows,
        'status'  => SP_STATUS,
        'resumo'  => ['total' => $total, 'por_status' => $porStatus, 'mensalidade_fechada' => $valorFechado],
    ]);
}

if ($action === 'sp_salvar') {
    require_admin_painel_full();
    sp_schema($pdo);
    $id = (int) ($input['id'] ?? 0);
    $status = (string) ($input['status'] ?? '');
    if ($id < 1 || ! isset(SP_STATUS[$status])) {
        json_out(['error' => 'Dados inválidos'], 422);
    }
    $obs = trim((string) ($input['observacao'] ?? ''));
    $obs = $obs !== '' ? mb_substr($obs, 0, 4000) : null;
    $nome = (string) ($_SESSION['aq_nome'] ?? '');
    $st = $pdo->prepare('UPDATE site_pedidos SET status = ?, observacao = ?, atualizado_por = ?, atualizado_em = NOW() WHERE id = ?');
    $st->execute([$status, $obs, mb_substr($nome, 0, 80), $id]);
    if (function_exists('audit_log')) {
        audit_log(['id' => (int) ($_SESSION['aq_id'] ?? 0), 'nome' => $nome], 'site_pedido_status', 'site_pedido', (string) $id, $status);
    }
    $r = $pdo->prepare('SELECT * FROM site_pedidos WHERE id = ?');
    $r->execute([$id]);
    $row = $r->fetch(PDO::FETCH_ASSOC);
    json_out(['ok' => true, 'pedido' => $row ? sp_row($row) : null]);
}

if ($action === 'sp_excluir') {
    require_admin_painel_full();
    sp_schema($pdo);
    $id = (int) ($input['id'] ?? 0);
    $r = $pdo->prepare('SELECT protocolo, nome FROM site_pedidos WHERE id = ? AND excluido_em IS NULL');
    $r->execute([$id]);
    $row = $r->fetch(PDO::FETCH_ASSOC);
    if (! $row) {
        json_out(['error' => 'Pedido não encontrado'], 404);
    }
    $nome = (string) ($_SESSION['aq_nome'] ?? '');
    $pdo->prepare('UPDATE site_pedidos SET excluido_em = NOW(), excluido_por = ? WHERE id = ?')->execute([mb_substr($nome, 0, 80), $id]);
    if (function_exists('audit_log')) {
        audit_log(['id' => (int) ($_SESSION['aq_id'] ?? 0), 'nome' => $nome], 'site_pedido_excluir', 'site_pedido', (string) $id, $row['protocolo'] . ' · ' . $row['nome']);
    }
    json_out(['ok' => true]);
}
