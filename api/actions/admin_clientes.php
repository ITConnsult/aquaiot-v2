<?php
require_once __DIR__ . '/../../lib/ContaAquaIot.php';

require_once __DIR__ . '/../../lib/AdminPainelAcl.php';
require_once __DIR__ . '/../../lib/Instagram/IgMarketingAcl.php';

// ═══════════════════════════════════════════════════════════════════════════
// ÁREA ADMIN — Gerenciar clientes e permissões
// ═══════════════════════════════════════════════════════════════════════════

/**
 * Colunas alertas_whatsapp + telefone_whatsapp em aq_clientes (migração migration_whatsapp_alertas.sql).
 */
function aquaiot_admin_clientes_colunas_whatsapp(?PDO $pdo = null): bool
{
    static $v = null;
    if ($v !== null) {
        return $v;
    }
    $v = false;
    $pdo = $pdo ?? db();
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_clientes'
              AND COLUMN_NAME IN ('alertas_whatsapp','telefone_whatsapp')
        ")->fetchColumn();
        $v = $n >= 2;
    } catch (Throwable $e) {
    }

    return $v;
}

/** @return array{0:int,1:?string} [alertas_whatsapp 0|1, telefone_whatsapp digits ou null] */
function aquaiot_admin_normalizar_whatsapp_alerta(?string $raw): array
{
    $d = preg_replace('/\D+/', '', (string) $raw);
    if ($d === '' || strlen($d) < 10 || strlen($d) > 24) {
        return [0, null];
    }

    return [1, $d];
}

// Proxy ViaCEP — evita bloqueio de CSP/extensões no browser
if ($action === 'buscar_cep') {
    require_admin();
    $cep = preg_replace('/\D/', '', $_GET['cep'] ?? '');
    if (strlen($cep) !== 8) json_out(['error' => 'CEP inválido'], 400);
    $ch = curl_init("https://viacep.com.br/ws/{$cep}/json/");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => true]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!$body || $code !== 200) json_out(['error' => 'Erro ao consultar CEP'], 502);
    $d = json_decode($body, true) ?? [];
    if (!empty($d['erro'])) json_out(['error' => 'CEP não encontrado'], 404);
    json_out(['ok' => true, 'logradouro' => $d['logradouro'] ?? '', 'bairro' => $d['bairro'] ?? '', 'localidade' => $d['localidade'] ?? '', 'uf' => $d['uf'] ?? '']);
}

// Listar todos os clientes
if ($action === 'admin_clientes') {
    require_admin();
    $pdo = db();
    $wa  = aquaiot_admin_clientes_colunas_whatsapp($pdo);
    $pt  = aquaiot_admin_painel_tabs_column_exists($pdo);
    $sql = 'SELECT id, nome, email, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, ativo, admin, vendedor, criado_em, ultimo_login';
    if ($pt) {
        $sql .= ', admin_painel_tabs';
    }
    if ($wa) {
        $sql .= ', alertas_whatsapp, telefone_whatsapp';
    }
    $sql .= ' FROM aq_clientes ORDER BY nome';
    $rows = $pdo->query($sql)->fetchAll();
    json_out(['clientes' => $rows]);
}

// Criar cliente
if ($action === 'admin_criar_cliente') {
    require_admin_painel_full();
    $nome        = trim($input['nome'] ?? '');
    $email       = strtolower(trim($input['email'] ?? ''));
    $senha       = $input['senha'] ?? '';
    $telefone    = trim($input['telefone'] ?? '');
    $cep         = preg_replace('/\D/', '', $input['cep'] ?? '');
    $logradouro  = trim($input['logradouro'] ?? '');
    $numero      = trim($input['numero'] ?? '');
    $complemento = trim($input['complemento'] ?? '');
    $bairro      = trim($input['bairro'] ?? '');
    $cidade      = trim($input['cidade'] ?? '');
    $estado      = strtoupper(trim($input['estado'] ?? ''));
    $admin       = !empty($input['admin']) ? 1 : 0;
    $vendedor    = !empty($input['vendedor']) ? 1 : 0;
    $painelModo  = trim((string) ($input['admin_painel_modo'] ?? 'full'));

    if (!$nome || !$email || !$senha || !$telefone || !$cep || !$logradouro || !$numero || !$bairro || !$cidade || !$estado)
        json_out(['error' => 'Todos os campos obrigatórios devem ser preenchidos'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Email inválido'], 400);
    if (strlen($senha) < 8) json_out(['error' => 'Senha deve ter ao menos 8 caracteres'], 400);

    try {
        $pdo = db();
        $wa  = aquaiot_admin_clientes_colunas_whatsapp($pdo);
        $pt  = aquaiot_admin_painel_tabs_column_exists($pdo);
        [$wOpt, $wTel] = aquaiot_admin_normalizar_whatsapp_alerta($input['telefone_whatsapp'] ?? '');
        $painelJson = $pt ? aquaiot_admin_painel_modo_to_db($painelModo, $admin) : null;
        if ($wa && $pt) {
            $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor, admin_painel_tabs, alertas_whatsapp, telefone_whatsapp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor, $painelJson, $wOpt, $wTel]);
        } elseif ($wa) {
            $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor, alertas_whatsapp, telefone_whatsapp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor, $wOpt, $wTel]);
        } elseif ($pt) {
            $perfilId = null;
            if ($admin && ig_marketing_admin_perfil_column_exists($pdo) && ($painelModo === 'instagram' || $painelModo === 'marketing_instagram')) {
                $perfilId = 1;
            } elseif ($admin && ig_marketing_admin_perfil_column_exists($pdo) && ($painelModo === 'blog' || $painelModo === 'marketing_blog')) {
                $perfilId = 2;
            }
            if (ig_marketing_admin_perfil_column_exists($pdo)) {
                $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor, admin_painel_tabs, admin_perfil_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor, $painelJson, $perfilId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor, admin_painel_tabs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor, $painelJson]);
            }
        } else {
            $stmt = $pdo->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor]);
        }
        $id = $pdo->lastInsertId();
        // Conta AquaIoT: o login é único (Hidro); sem ela o cliente não entraria. Falhou → desfaz.
        $conta = ContaAquaIot::provisionar($pdo, (int) $id);
        if (!$conta['ok']) {
            $pdo->prepare('DELETE FROM aq_clientes WHERE id = ?')->execute([(int) $id]);
            json_out(['error' => 'Cliente não criado: ' . $conta['erro']], 502);
        }
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'criar_cliente', 'cliente', (string)$id, $nome, ['admin' => (bool) $admin, 'conta_aquaiot' => $conta['acao'] ?? '']);
        json_out(['ok' => true, 'id' => $id, 'message' => 'Cliente criado com sucesso.' . ContaAquaIot::avisoSenha($conta)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') json_out(['error' => 'Este email já está cadastrado'], 409);
        json_out(['error' => 'Erro ao criar cliente'], 500);
    }
}

// Editar cliente
if ($action === 'admin_editar_cliente') {
    require_admin_painel_full();
    $id          = intval($input['id'] ?? 0);
    $nome        = trim($input['nome'] ?? '');
    $telefone    = trim($input['telefone'] ?? '');
    $cep         = preg_replace('/\D/', '', $input['cep'] ?? '');
    $logradouro  = trim($input['logradouro'] ?? '');
    $numero      = trim($input['numero'] ?? '');
    $complemento = trim($input['complemento'] ?? '');
    $bairro      = trim($input['bairro'] ?? '');
    $cidade      = trim($input['cidade'] ?? '');
    $estado      = strtoupper(trim($input['estado'] ?? ''));
    $ativo       = isset($input['ativo'])    ? (int)(bool)$input['ativo']    : null;
    $admin       = isset($input['admin'])    ? (int)(bool)$input['admin']    : null;
    $vendedor    = isset($input['vendedor']) ? (int)(bool)$input['vendedor'] : null;
    $senha       = $input['senha'] ?? '';

    if (!$id) json_out(['error' => 'ID inválido'], 400);

    $sets = []; $vals = [];
    if ($nome)        { $sets[] = 'nome = ?';        $vals[] = $nome; }
    if ($telefone)    { $sets[] = 'telefone = ?';    $vals[] = $telefone; }
    if ($cep)         { $sets[] = 'cep = ?';         $vals[] = $cep; }
    if ($logradouro)  { $sets[] = 'logradouro = ?';  $vals[] = $logradouro; }
    if ($numero !== '') { $sets[] = 'numero = ?';    $vals[] = $numero; }
    if (array_key_exists('complemento', $input)) { $sets[] = 'complemento = ?'; $vals[] = $complemento ?: null; }
    if ($bairro)      { $sets[] = 'bairro = ?';      $vals[] = $bairro; }
    if ($cidade)      { $sets[] = 'cidade = ?';      $vals[] = $cidade; }
    if ($estado)      { $sets[] = 'estado = ?';      $vals[] = $estado; }
    if ($ativo    !== null) { $sets[] = 'ativo = ?';    $vals[] = $ativo; }
    if ($admin    !== null) { $sets[] = 'admin = ?';    $vals[] = $admin; }
    if ($vendedor !== null) { $sets[] = 'vendedor = ?'; $vals[] = $vendedor; }
    if ($senha) {
        if (ContaAquaIot::vinculada(db(), (int) $id)) {
            json_out(['error' => 'Este cliente usa a Conta AquaIoT: a senha é trocada no Hidro (ou pelo "Esqueci minha senha" no login).'], 409);
        }
        if (strlen($senha) < 8) json_out(['error' => 'Senha deve ter ao menos 8 caracteres'], 400);
        $sets[] = 'senha_hash = ?';
        $vals[] = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    $pdo = db();
    if (aquaiot_admin_painel_tabs_column_exists($pdo) && (array_key_exists('admin', $input) || array_key_exists('admin_painel_modo', $input))) {
        $stAd = $pdo->prepare('SELECT admin FROM aq_clientes WHERE id = ? LIMIT 1');
        $stAd->execute([$id]);
        $wasAdmin = (int) $stAd->fetchColumn();
        if ($admin !== null && $admin === 0) {
            $sets[] = 'admin_painel_tabs = ?';
            $vals[] = null;
        } elseif (($admin === 1) || ($wasAdmin === 1 && array_key_exists('admin_painel_modo', $input))) {
            $effectiveAdm = $admin !== null ? $admin : $wasAdmin;
            $modo           = trim((string) ($input['admin_painel_modo'] ?? 'full'));
            $sets[]         = 'admin_painel_tabs = ?';
            $vals[]         = aquaiot_admin_painel_modo_to_db($modo, $effectiveAdm);
            if (ig_marketing_admin_perfil_column_exists($pdo)) {
                if ($modo === 'instagram' || $modo === 'marketing_instagram') {
                    $sets[] = 'admin_perfil_id = ?';
                    $vals[] = 1;
                } elseif ($modo === 'blog' || $modo === 'marketing_blog') {
                    $sets[] = 'admin_perfil_id = ?';
                    $vals[] = 2;
                } elseif ($modo === 'full') {
                    $sets[] = 'admin_perfil_id = ?';
                    $vals[] = null;
                }
            }
        }
    }
    if (ig_marketing_admin_perfil_column_exists($pdo) && array_key_exists('admin_perfil_id', $input) && ! array_key_exists('admin_painel_modo', $input)) {
        $pid = $input['admin_perfil_id'];
        $sets[] = 'admin_perfil_id = ?';
        $vals[] = ($pid !== null && $pid !== '' && (int) $pid > 0) ? (int) $pid : null;
    }
    if (aquaiot_admin_clientes_colunas_whatsapp($pdo) && array_key_exists('telefone_whatsapp', $input)) {
        [$wOpt, $wTel] = aquaiot_admin_normalizar_whatsapp_alerta(is_string($input['telefone_whatsapp'] ?? null) ? $input['telefone_whatsapp'] : '');
        $sets[] = 'alertas_whatsapp = ?';
        $vals[] = $wOpt;
        $sets[] = 'telefone_whatsapp = ?';
        $vals[] = $wTel;
    }
    if (!$sets) json_out(['error' => 'Nada a atualizar'], 400);

    // Antes/depois para a auditoria: só as colunas que esta edição grava.
    $colsAudit = array_values(array_unique(array_map(fn ($x) => trim(explode('=', $x)[0]), $sets)));
    $stAntes = $pdo->prepare('SELECT nome, ' . implode(', ', $colsAudit) . ' FROM aq_clientes WHERE id = ?');
    $stAntes->execute([$id]);
    $antes = $stAntes->fetch(PDO::FETCH_ASSOC) ?: [];

    $vals[] = $id;
    $pdo->prepare('UPDATE aq_clientes SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);

    $stAntes->execute([$id]);
    $depois = $stAntes->fetch(PDO::FETCH_ASSOC) ?: [];
    // Ativar/desativar vale também para a Conta AquaIoT no Hidro (mandado sempre: é idempotente).
    $situacao = null;
    if ($ativo !== null && ContaAquaIot::vinculada($pdo, (int) $id)) {
        $situacao = ContaAquaIot::situacao((int) $id, $ativo === 1);
    }
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'editar_cliente', 'cliente', (string)$id, (string) ($depois['nome'] ?? $antes['nome'] ?? "id:{$id}"),
        $situacao !== null ? ['conta_aquaiot' => $situacao['ok'] ? $situacao['acao'] : 'hidro_sem_resposta'] : [], aquaiot_audit_diff($antes, $depois));
    // Reativado e ainda sem Conta AquaIoT (ex.: estava desativado na migração): cria agora.
    if ($ativo === 1 && !ContaAquaIot::vinculada($pdo, (int) $id)) {
        $conta = ContaAquaIot::provisionar($pdo, (int) $id);
        if (!$conta['ok']) {
            json_out(['ok' => true, 'message' => 'Cliente salvo, mas sem Conta AquaIoT ainda (o login dele não funciona): ' . $conta['erro'] . ' Salve de novo para tentar.']);
        }
        json_out(['ok' => true, 'message' => 'Cliente salvo e Conta AquaIoT criada.' . ContaAquaIot::avisoSenha($conta)]);
    }
    $msg = $situacao !== null ? ContaAquaIot::mensagemSituacao($ativo === 1, $situacao) : null;
    json_out($msg !== null ? ['ok' => true, 'message' => $msg] : ['ok' => true]);
}

// Excluir cliente
if ($action === 'admin_excluir_cliente') {
    require_admin_painel_full();
    rl_check('admin_excluir_cliente_' . (int)($_SESSION['aq_id'] ?? 0), 40, 3600, get_real_ip());
    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    // Guarda nome antes de deletar
    $row = db()->prepare('SELECT nome, admin FROM aq_clientes WHERE id = ?'); $row->execute([$id]);
    $cli = $row->fetch();
    if (!$cli) json_out(['error' => 'Cliente não encontrado'], 404);
    if ((int) $cli['admin']) json_out(['error' => 'Administrador não pode ser excluído por aqui'], 403);
    $nomeExcluido = $cli['nome'] ?: "id:{$id}";
    // Conta AquaIoT (login único no Hidro) é desligada antes; se o Hidro não responder, nada é excluído.
    $conta = ContaAquaIot::desvincular($id);
    if (!$conta['ok']) json_out(['error' => 'Cliente não excluído: ' . $conta['erro']], 502);
    db()->prepare('DELETE FROM aq_clientes WHERE id = ? AND admin = 0')->execute([$id]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'excluir_cliente', 'cliente', (string)$id, $nomeExcluido, ['conta_aquaiot' => $conta['acao'] ?? '']);
    json_out(['ok' => true]);
}
