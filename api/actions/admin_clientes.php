<?php
// ═══════════════════════════════════════════════════════════════════════════
// ÁREA ADMIN — Gerenciar clientes e permissões
// ═══════════════════════════════════════════════════════════════════════════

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
    $rows = db()->query('SELECT id, nome, email, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, ativo, admin, vendedor, criado_em, ultimo_login FROM aq_clientes ORDER BY nome')->fetchAll();
    json_out(['clientes' => $rows]);
}

// Criar cliente
if ($action === 'admin_criar_cliente') {
    require_admin();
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

    if (!$nome || !$email || !$senha || !$telefone || !$cep || !$logradouro || !$numero || !$bairro || !$cidade || !$estado)
        json_out(['error' => 'Todos os campos obrigatórios devem ser preenchidos'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Email inválido'], 400);
    if (strlen($senha) < 8) json_out(['error' => 'Senha deve ter ao menos 8 caracteres'], 400);

    try {
        $stmt = db()->prepare('INSERT INTO aq_clientes (nome, email, senha_hash, telefone, cep, logradouro, numero, complemento, bairro, cidade, estado, admin, vendedor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), $telefone, $cep, $logradouro, $numero, $complemento ?: null, $bairro, $cidade, $estado, $admin, $vendedor]);
        $id = db()->lastInsertId();
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'criar_cliente', 'cliente', (string)$id, $nome);
        json_out(['ok' => true, 'id' => $id, 'message' => 'Cliente criado com sucesso']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') json_out(['error' => 'Este email já está cadastrado'], 409);
        json_out(['error' => 'Erro ao criar cliente'], 500);
    }
}

// Editar cliente
if ($action === 'admin_editar_cliente') {
    require_admin();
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
        if (strlen($senha) < 8) json_out(['error' => 'Senha deve ter ao menos 8 caracteres'], 400);
        $sets[] = 'senha_hash = ?';
        $vals[] = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    if (!$sets) json_out(['error' => 'Nada a atualizar'], 400);

    $vals[] = $id;
    db()->prepare('UPDATE aq_clientes SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'editar_cliente', 'cliente', (string)$id, $nome ?: "id:{$id}");
    json_out(['ok' => true]);
}

// Excluir cliente
if ($action === 'admin_excluir_cliente') {
    require_admin();
    rl_check('admin_excluir_cliente_' . (int)($_SESSION['aq_id'] ?? 0), 40, 3600, get_real_ip());
    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    // Guarda nome antes de deletar
    $row = db()->prepare('SELECT nome FROM aq_clientes WHERE id = ?'); $row->execute([$id]);
    $nomeExcluido = $row->fetchColumn() ?: "id:{$id}";
    db()->prepare('DELETE FROM aq_clientes WHERE id = ? AND admin = 0')->execute([$id]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'excluir_cliente', 'cliente', (string)$id, $nomeExcluido);
    json_out(['ok' => true]);
}
