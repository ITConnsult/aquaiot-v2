<?php

require_once __DIR__ . '/../../lib/AdminPainelAcl.php';
require_once __DIR__ . '/../../lib/TwoFactor.php';
require_once __DIR__ . '/../../lib/ContaAquaIot.php';

/** Completa o login (sessão, CSRF, auditoria) depois da senha — e do 2FA, se ativo. */
function aq_login_concluir(array $user, string $email): void
{
    ContaAquaIot::abrirSessao($user, $email, false);

    audit_log(['id' => $user['id'], 'nome' => $user['nome']], 'login_success', 'cliente', (string)$user['id'], $user['nome']);
    json_out(['ok' => true, 'nome' => $user['nome'], 'admin' => (bool)$user['admin'], 'vendedor' => (bool)$user['vendedor'], 'demo' => $_SESSION['aq_demo'], 'csrf' => $_SESSION['csrf_token']]);
}

/** Tentativa de login que não entrou (trilha de auditoria; o e-mail digitado fica como "quem"). */
function aq_audit_login_falha(string $email, string $motivo, string $via = 'senha', string $resultado = 'falhou'): void
{
    audit_log(['id' => 0, 'nome' => $email !== '' ? $email : '(sem e-mail)'], 'login_falhou', 'cliente', '', $email, ['via' => $via, 'motivo' => $motivo], [], $resultado);
}

/** Resposta do login pela Conta AquaIoT (o status HTTP vem à parte). */
function aq_conta_responder(array $out, string $email = '', string $via = 'senha'): void
{
    $http = (int) ($out['_http'] ?? 200);
    unset($out['_http']);
    if (!empty($out['error'])) {
        aq_audit_login_falha($email, (string) $out['error'], $via, $http === 403 ? 'negado' : 'falhou');
    }
    json_out($out, $http);
}

/** Colunas lidas no login (inclui as do 2FA e das abas do painel, se existirem). */
function aq_login_colunas(PDO $pdo): string
{
    $cols = 'id, nome, senha_hash, admin, vendedor, ativo';
    if (aquaiot_admin_painel_tabs_column_exists($pdo)) {
        $cols .= ', admin_painel_tabs';
    }
    TwoFactor::ensureSchema($pdo);

    return $cols . ', totp_ativo';
}

if ($action === 'login') {
    $email = strtolower(trim($input['email'] ?? ''));
    $senha = $input['senha'] ?? '';
    if (!$email || !$senha) json_out(['error' => 'Email e senha obrigatórios'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Email inválido'], 400);

    // Rate limiting: 10 tentativas por IP em 15 minutos
    $real_ip = get_real_ip();
    $ip_key  = 'ip_' . md5($real_ip);
    rl_check($ip_key, 10, 900, $real_ip);

    // Login único: confere primeiro na Conta AquaIoT (Hidro). Se o e-mail/senha não forem de uma
    // Conta AquaIoT (ou o Hidro estiver fora do ar), segue o login antigo do portal abaixo.
    if (ContaAquaIot::configurado()) {
        $r = ContaAquaIot::hidro('/login', ['email' => $email, 'password' => $senha, 'code' => (string) ($input['codigo'] ?? ''), 'ip' => $real_ip]);
        $cod = $r !== null ? ContaAquaIot::erroCodigo($r) : '';
        if ($r !== null && $r['status'] === 200 && is_array($r['json']['conta'] ?? null)) {
            rl_clear($ip_key);
            aq_conta_responder(ContaAquaIot::concluir(db(), $r['json']['conta'], 'senha'), $email, 'senha');
        }
        if ($cod === 'TWO_FACTOR_REQUIRED') {
            json_out(['ok' => false, 'need_2fa' => true, 'via' => 'conta']);
        }
        if (in_array($cod, ['TWO_FACTOR_INVALID', 'TOO_MANY_ATTEMPTS', 'ACCOUNT_DISABLED', 'NO_ACCESS'], true)) {
            $motivos = ['TWO_FACTOR_INVALID' => 'código 2FA inválido', 'TOO_MANY_ATTEMPTS' => 'muitas tentativas', 'ACCOUNT_DISABLED' => 'conta desativada', 'NO_ACCESS' => 'sem acesso liberado'];
            aq_audit_login_falha($email, $motivos[$cod], 'senha', in_array($cod, ['ACCOUNT_DISABLED', 'NO_ACCESS', 'TOO_MANY_ATTEMPTS'], true) ? 'negado' : 'falhou');
            json_out(['error' => ContaAquaIot::erroMensagem($r, 'Não foi possível entrar.')], $r['status']);
        }
        // Todo login passa pela Conta AquaIoT: a senha antiga do portal não entra mais.
        if ($r === null) {
            aq_audit_login_falha($email, 'Hidro fora do ar (login indisponível)');
            json_out(['error' => 'Login indisponível no momento. Tente de novo em alguns minutos.'], 503);
        }
        aq_audit_login_falha($email, 'e-mail ou senha incorretos');
        json_out(['error' => 'Email ou senha incorretos'], 401);
    }

    // Instalação sem a Conta AquaIoT configurada (HIDRO_URL/CONTA_AQUAIOT_SECRET): login próprio do portal.

    $pdo  = db();
    $cols = aq_login_colunas($pdo);
    $stmt = $pdo->prepare("SELECT {$cols} FROM aq_clientes WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($senha, $user['senha_hash'])) {
        aq_audit_login_falha($email, $user ? 'senha incorreta' : 'e-mail não cadastrado', 'senha (portal)');
        json_out(['error' => 'Email ou senha incorretos'], 401);
    }
    if (!$user['ativo']) {
        aq_audit_login_falha($email, 'conta desativada', 'senha (portal)', 'negado');
        json_out(['error' => 'Conta desativada. Entre em contato com a AquaIOT.'], 403);
    }

    // Senha certa: limpa rate limit deste IP
    rl_clear($ip_key);

    // 2FA ativo: a sessão fica pendente (sem acesso) até o código do aplicativo, por até 5 min.
    if (!empty($user['totp_ativo'])) {
        session_regenerate_id(true);
        foreach (array_keys($_SESSION) as $k) {
            if ($k !== 'csrf_token') unset($_SESSION[$k]);
        }
        $_SESSION['aq_2fa_id']    = (int) $user['id'];
        $_SESSION['aq_2fa_ate']   = time() + 300;
        $_SESSION['aq_2fa_email'] = $email;
        json_out(['ok' => false, 'need_2fa' => true]);
    }

    aq_login_concluir($user, $email);
}

// Conta AquaIoT: login com passkey (o desafio e a conferência ficam no Hidro; o portal só repassa).
if ($action === 'conta_passkey_opcoes') {
    if (!ContaAquaIot::configurado()) json_out(['error' => 'Passkey indisponível'], 404);
    rl_check('pk_' . md5(get_real_ip()), 30, 900, get_real_ip());
    $r = ContaAquaIot::hidro('/passkey/options');
    if ($r === null || $r['status'] !== 200 || empty($r['json']['id'])) json_out(['error' => 'Passkey indisponível no momento. Entre com e-mail e senha.'], 502);
    $_SESSION['aq_conta_passkey'] = (string) $r['json']['id'];
    json_out(['ok' => true, 'options' => $r['json']['options']]);
}

if ($action === 'conta_passkey_login') {
    $id = (string) ($_SESSION['aq_conta_passkey'] ?? '');
    unset($_SESSION['aq_conta_passkey']);
    $resposta = $input['resposta'] ?? null; // JSON da resposta do navegador, repassado intacto
    if ($id === '' || !is_string($resposta) || strlen($resposta) > 20000 || !is_array(json_decode($resposta, true))) {
        json_out(['error' => 'A verificação expirou. Tente de novo.'], 400);
    }
    $r = ContaAquaIot::hidro('/passkey/verify', [
        'id'       => $id,
        'response' => $resposta,
        'ip'       => get_real_ip(),
    ]);
    if ($r === null) {
        aq_audit_login_falha('', 'Hidro fora do ar (passkey indisponível)', 'passkey');
        json_out(['error' => 'Passkey indisponível no momento. Entre com e-mail e senha.'], 502);
    }
    if ($r['status'] !== 200 || !is_array($r['json']['conta'] ?? null)) {
        aq_audit_login_falha('', ContaAquaIot::erroMensagem($r, 'passkey não reconhecida'), 'passkey', $r['status'] === 403 ? 'negado' : 'falhou');
        json_out(['error' => ContaAquaIot::erroMensagem($r, 'Passkey não reconhecida. Entre com e-mail e senha.')], 401);
    }
    aq_conta_responder(ContaAquaIot::concluir(db(), $r['json']['conta'], 'passkey'), (string) ($r['json']['conta']['email'] ?? ''), 'passkey');
}

// Conta AquaIoT: quem usa os dois escolheu "Hidrômetros" (passe de entrada no Hidro).
if ($action === 'conta_ir_hidro') {
    $conta = $_SESSION['aq_conta'] ?? null;
    if (empty($_SESSION['aq_id']) || !is_array($conta) || empty($conta['hidro'])) json_out(['error' => 'Sem acesso ao Hidro'], 403);
    session_write_close();
    $t = ContaAquaIot::hidro('/hidro-ticket', ['user_id' => (int) $conta['user_id'], 'mfa' => (bool) $conta['mfa']]);
    if ($t === null || $t['status'] !== 201 || empty($t['json']['url'])) json_out(['error' => 'Não foi possível abrir o Hidro agora. Tente de novo.'], 502);
    json_out(['ok' => true, 'url' => (string) $t['json']['url']]);
}

// Login, passo 2: código do aplicativo autenticador (ou de recuperação).
if ($action === 'login_2fa') {
    $id = (int) ($_SESSION['aq_2fa_id'] ?? 0);
    if ($id <= 0 || (int) ($_SESSION['aq_2fa_ate'] ?? 0) < time()) {
        unset($_SESSION['aq_2fa_id'], $_SESSION['aq_2fa_ate'], $_SESSION['aq_2fa_email']);
        json_out(['error' => 'A verificação expirou. Entre com e-mail e senha de novo.', 'reiniciar' => true], 401);
    }
    // 5 tentativas por conta a cada 15 min (o código tem só 6 dígitos).
    $key = '2fa_' . $id;
    rl_check($key, 5, 900, get_real_ip());

    $pdo  = db();
    $cols = aq_login_colunas($pdo);
    $st   = $pdo->prepare("SELECT {$cols} FROM aq_clientes WHERE id = ?");
    $st->execute([$id]);
    $user = $st->fetch();
    if (!$user || !$user['ativo']) json_out(['error' => 'Conta desativada. Entre em contato com a AquaIOT.'], 403);

    $r = TwoFactor::conferirUsuario($pdo, $id, (string) ($input['codigo'] ?? ''));
    if (!$r['ok']) {
        audit_log(['id' => $id, 'nome' => $user['nome']], 'login_2fa_falhou', 'cliente', (string) $id, $user['nome']);
        json_out(['error' => 'Código inválido'], 401);
    }
    rl_clear($key);
    if (!empty($r['recuperacao'])) {
        audit_log(['id' => $id, 'nome' => $user['nome']], 'login_2fa_recuperacao', 'cliente', (string) $id, $user['nome'], ['restantes' => $r['restantes'] ?? 0]);
    }
    aq_login_concluir($user, (string) ($_SESSION['aq_2fa_email'] ?? ''));
}

// ═══════════════════════════════════════════════════════════════════════════
// 2FA no perfil: status, configurar (QR + confirmação), novos códigos de recuperação, remover
// ═══════════════════════════════════════════════════════════════════════════
if (in_array($action, ['2fa_status', '2fa_iniciar', '2fa_confirmar', '2fa_recuperacao', '2fa_desativar'], true)) {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    $id   = (int) $_SESSION['aq_id'];
    $nome = (string) ($_SESSION['aq_nome'] ?? '');
    $pdo  = db();
    TwoFactor::ensureSchema($pdo);
    $st = $pdo->prepare('SELECT email, totp_ativo, totp_recuperacao FROM aq_clientes WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) json_out(['error' => 'Conta não encontrada'], 404);
    $ativo = (bool) $u['totp_ativo'];

    if ($action === '2fa_status') {
        session_write_close();
        if (ContaAquaIot::vinculada($pdo, $id)) {
            json_out(['ok' => true, 'conta_aquaiot' => true, 'url' => ContaAquaIot::perfilUrl()]);
        }
        json_out(['ok' => true, 'ativo' => $ativo, 'recuperacao_restantes' => TwoFactor::restantes($u['totp_recuperacao'])]);
    }
    require_not_demo();
    if (ContaAquaIot::vinculada($pdo, $id)) ContaAquaIot::recusarNoPortal('A verificação em duas etapas');

    if ($action === '2fa_iniciar') {
        if ($ativo) json_out(['error' => 'O 2FA já está ativo'], 409);
        $segredo = TwoFactor::novoSegredo();
        $_SESSION['aq_2fa_setup'] = ['segredo' => $segredo, 'ate' => time() + 900];
        session_write_close();
        json_out(['ok' => true, 'segredo' => $segredo, 'uri' => TwoFactor::uri($segredo, (string) $u['email'])]);
    }

    // Os demais pedem um código válido (limite de tentativas por conta).
    $key = '2fa_perfil_' . $id;
    rl_check($key, 5, 900, get_real_ip());
    $codigo = (string) ($input['codigo'] ?? '');

    if ($action === '2fa_confirmar') {
        $setup = $_SESSION['aq_2fa_setup'] ?? null;
        if (!is_array($setup) || (int) ($setup['ate'] ?? 0) < time()) {
            json_out(['error' => 'A configuração expirou. Comece de novo.'], 410);
        }
        $passo = TwoFactor::verificar((string) $setup['segredo'], $codigo);
        if ($passo === null) json_out(['error' => 'Código inválido. Confira o horário do celular e tente de novo.'], 401);
        [$codigos, $hashes] = TwoFactor::novosCodigosRecuperacao();
        $pdo->prepare('UPDATE aq_clientes SET totp_segredo = ?, totp_ativo = 1, totp_recuperacao = ?, totp_ultimo_passo = ?, totp_ativado_em = NOW() WHERE id = ?')
            ->execute([TwoFactor::cifrar((string) $setup['segredo']), $hashes, $passo, $id]);
        unset($_SESSION['aq_2fa_setup']);
        $_SESSION['aq_2fa_ok'] = true;
        session_write_close();
        rl_clear($key);
        audit_log(['id' => $id, 'nome' => $nome], '2fa_ativado', 'cliente', (string) $id, $nome);
        json_out(['ok' => true, 'codigos_recuperacao' => $codigos]);
    }

    session_write_close();
    if (!$ativo) json_out(['error' => 'O 2FA não está ativo'], 409);
    $r = TwoFactor::conferirUsuario($pdo, $id, $codigo);
    if (!$r['ok']) json_out(['error' => 'Código inválido'], 401);
    rl_clear($key);

    if ($action === '2fa_recuperacao') {
        [$codigos, $hashes] = TwoFactor::novosCodigosRecuperacao();
        $pdo->prepare('UPDATE aq_clientes SET totp_recuperacao = ? WHERE id = ?')->execute([$hashes, $id]);
        audit_log(['id' => $id, 'nome' => $nome], '2fa_novos_codigos', 'cliente', (string) $id, $nome);
        json_out(['ok' => true, 'codigos_recuperacao' => $codigos]);
    }

    // 2fa_desativar
    $pdo->prepare('UPDATE aq_clientes SET totp_segredo = NULL, totp_ativo = 0, totp_recuperacao = NULL, totp_ultimo_passo = NULL, totp_ativado_em = NULL WHERE id = ?')
        ->execute([$id]);
    @session_start();
    $_SESSION['aq_2fa_ok'] = false; // com 2FA obrigatório, o admin volta a ficar só com o Perfil
    session_write_close();
    audit_log(['id' => $id, 'nome' => $nome], '2fa_desativado', 'cliente', (string) $id, $nome);
    json_out(['ok' => true, 'precisa_2fa' => TwoFactor::obrigatorioParaAdmins() && !empty($_SESSION['aq_admin'])]);
}

if ($action === 'logout') {
    $uid   = $_SESSION['aq_id']   ?? 0;
    $unome = $_SESSION['aq_nome'] ?? '';
    session_destroy();
    if ($uid) audit_log(['id' => $uid, 'nome' => $unome], 'logout', 'cliente', (string)$uid, $unome);
    json_out(['ok' => true]);
}

if ($action === 'me') {
    if (empty($_SESSION['aq_id'])) json_out(['logged' => false]);
    $adminTabsOut = null;
    if (!empty($_SESSION['aq_admin'])) {
        $pdo       = db();
        $adminTabs = ['*'];
        if (aquaiot_admin_painel_tabs_column_exists($pdo)) {
            $st = $pdo->prepare('SELECT admin_painel_tabs FROM aq_clientes WHERE id = ? LIMIT 1');
            $st->execute([(int) $_SESSION['aq_id']]);
            $raw = $st->fetchColumn();
            $adminTabs = aquaiot_admin_painel_tabs_normalize(is_string($raw) ? $raw : null, true);
        }
        $_SESSION['aq_admin_tabs'] = $adminTabs;
        $adminTabsOut = $adminTabs;
    } else {
        unset($_SESSION['aq_admin_tabs']);
    }
    json_out([
        'logged'     => true,
        'nome'       => $_SESSION['aq_nome'],
        'admin'      => $_SESSION['aq_admin'],
        'vendedor'   => (bool) ($_SESSION['aq_vendedor'] ?? false),
        'demo'       => (bool) ($_SESSION['aq_demo'] ?? false),
        'id'         => $_SESSION['aq_id'],
        'csrf'       => $_SESSION['csrf_token'],
        'admin_tabs' => $adminTabsOut,
        'precisa_2fa' => TwoFactor::pendenteNaSessao(),
    ]);
}

if ($action === 'cliente_whatsapp_get') {
    $user = session_cliente();
    $pdo  = db();
    $out  = ['schema' => false, 'alertas_whatsapp' => 0, 'telefone_whatsapp' => null];
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_clientes'
              AND COLUMN_NAME IN ('alertas_whatsapp','telefone_whatsapp')
        ")->fetchColumn();
        if ($n >= 2) {
            $out['schema'] = true;
            $st = $pdo->prepare('SELECT alertas_whatsapp, telefone_whatsapp FROM aq_clientes WHERE id = ? LIMIT 1');
            $st->execute([$user['id']]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $out['alertas_whatsapp']   = (int) ($r['alertas_whatsapp'] ?? 0);
                $out['telefone_whatsapp'] = $r['telefone_whatsapp'] !== null && (string) $r['telefone_whatsapp'] !== ''
                    ? (string) $r['telefone_whatsapp'] : null;
            }
        }
    } catch (Throwable $e) {
    }
    json_out($out);
}

if ($action === 'cliente_whatsapp_save') {
    $user = session_cliente();
    require_not_demo();
    $pdo = db();
    try {
        $n = (int) $pdo->query("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aq_clientes'
              AND COLUMN_NAME IN ('alertas_whatsapp','telefone_whatsapp')
        ")->fetchColumn();
        if ($n < 2) {
            json_out(['error' => 'WhatsApp para alertas não está disponível nesta instalação (migração em falta).'], 503);
        }
    } catch (Throwable $e) {
        json_out(['error' => 'Erro ao verificar colunas WhatsApp.'], 503);
    }
    $raw = is_string($input['telefone_whatsapp'] ?? null) ? $input['telefone_whatsapp'] : '';
    $d   = preg_replace('/\D+/', '', $raw);
    if ($d === '' || strlen($d) < 10) {
        $pdo->prepare('UPDATE aq_clientes SET alertas_whatsapp = 0, telefone_whatsapp = NULL WHERE id = ?')->execute([$user['id']]);
    } elseif (strlen($d) > 24) {
        json_out(['error' => 'Número inválido (máx. 24 dígitos com DDI).'], 400);
    } else {
        $pdo->prepare('UPDATE aq_clientes SET alertas_whatsapp = 1, telefone_whatsapp = ? WHERE id = ?')->execute([$d, $user['id']]);
    }
    audit_log(['id' => $user['id'], 'nome' => $user['nome']], 'cliente_whatsapp_save', 'cliente', (string) $user['id'], '');
    json_out(['ok' => true]);
}

// ═══════════════════════════════════════════════════════════════════════════
// PORTAL DO CLIENTE — Sistemas permitidos + dados Monitron
// ═══════════════════════════════════════════════════════════════════════════

// ═══════════════════════════════════════════════════════════════════════════
// MEU PERFIL — nome e e-mail do próprio usuário (menu do avatar no admin)
// ═══════════════════════════════════════════════════════════════════════════
if ($action === 'meu_perfil_get') {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    $id = (int) $_SESSION['aq_id'];
    session_write_close();
    $st = db()->prepare('SELECT nome, email FROM aq_clientes WHERE id = ? AND ativo = 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) json_out(['error' => 'Conta não encontrada'], 404);
    json_out(['ok' => true, 'nome' => $row['nome'], 'email' => $row['email']]);
}

if ($action === 'meu_perfil_salvar') {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    require_not_demo();
    $id    = (int) $_SESSION['aq_id'];
    $nome  = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($input['nome'] ?? ''))) ?? '');
    if ($nome === '' || mb_strlen($nome) > 120) json_out(['error' => 'Informe o nome (até 120 caracteres)'], 400);

    $pdo = db();
    $st  = $pdo->prepare('SELECT email, senha_hash FROM aq_clientes WHERE id = ? AND ativo = 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) json_out(['error' => 'Conta não encontrada'], 404);
    // E-mail é opcional (a página de perfil do admin, como a do Hidro, só altera o nome).
    $email = array_key_exists('email', $input) ? strtolower(trim((string) $input['email'])) : strtolower((string) $row['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) json_out(['error' => 'E-mail inválido'], 400);
    if ($email !== strtolower((string) $row['email'])) {
        if (ContaAquaIot::vinculada($pdo, $id)) {
            json_out(['error' => 'O e-mail é o login da sua Conta AquaIoT e vale também no Hidro. Para trocar, fale com a AquaIoT.'], 409);
        }
        // Trocar o e-mail (que é o login) pede a senha atual.
        if (!password_verify((string) ($input['senha_atual'] ?? ''), $row['senha_hash'])) {
            json_out(['error' => 'Para trocar o e-mail, informe sua senha atual'], 401);
        }
        $dup = $pdo->prepare('SELECT id FROM aq_clientes WHERE email = ? AND id <> ? LIMIT 1');
        $dup->execute([$email, $id]);
        if ($dup->fetchColumn()) json_out(['error' => 'Este e-mail já está em uso'], 409);
    }
    $pdo->prepare('UPDATE aq_clientes SET nome = ?, email = ? WHERE id = ?')->execute([$nome, $email, $id]);
    $_SESSION['aq_nome'] = $nome;
    session_write_close();
    audit_log(['id' => $id, 'nome' => $nome], 'meu_perfil_salvar', 'cliente', (string) $id, $nome,
        $email !== strtolower((string) $row['email']) ? ['email_alterado' => true] : []);
    json_out(['ok' => true, 'nome' => $nome, 'email' => $email]);
}

if ($action === 'cliente_trocar_senha') {
    $user  = session_cliente();
    require_not_demo();
    $atual = $input['senha_atual'] ?? '';
    $nova  = $input['senha_nova']  ?? '';
    $pdo  = db();
    if (ContaAquaIot::vinculada($pdo, (int) $user['id'])) ContaAquaIot::recusarNoPortal('A troca de senha');
    if (strlen($nova) < 8) json_out(['error' => 'A nova senha deve ter no mínimo 8 caracteres'], 400);

    $stmt = $pdo->prepare('SELECT senha_hash FROM aq_clientes WHERE id = ? AND ativo = 1');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($atual, $row['senha_hash'])) {
        json_out(['error' => 'Senha atual incorreta'], 401);
    }
    $pdo->prepare('UPDATE aq_clientes SET senha_hash = ? WHERE id = ?')
        ->execute([password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]), $user['id']]);
    audit_log(['id' => $user['id'], 'nome' => $user['nome']], 'trocar_senha', 'cliente', (string)$user['id'], $user['nome']);
    json_out(['ok' => true]);
}

// ═══════════════════════════════════════════════════════════════════════════
// RESET DE SENHA — Passo 1: solicitar link por email
// ═══════════════════════════════════════════════════════════════════════════
if ($action === 'esqueci_senha') {
    $email = strtolower(trim($input['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => true]); // Não revelamos se o email existe
    }

    // Rate limit: 3 tentativas por hora por IP
    $ip_key = 'reset_' . md5(get_real_ip());
    rl_check($ip_key, 3, 3600, get_real_ip());

    $pdo  = db();
    // Conta AquaIoT: quem manda o link é o Hidro (a senha é a de lá). Resposta igual para todos.
    if (ContaAquaIot::configurado()) {
        ContaAquaIot::hidro('/esqueci-senha', ['email' => $email]);
        $pdo->prepare('DELETE r FROM aq_reset_senha r JOIN aq_clientes c ON c.id = r.cliente_id WHERE c.email = ? AND r.usado = 0')
            ->execute([$email]);
        json_out(['ok' => true]);
    }

    $stmt = $pdo->prepare('SELECT id, nome FROM aq_clientes WHERE email = ? AND ativo = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Remove tokens anteriores não usados deste usuário
        $pdo->prepare('DELETE FROM aq_reset_senha WHERE cliente_id = ? AND usado = 0')
            ->execute([$user['id']]);

        $token  = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', time() + 3600);
        $pdo->prepare('INSERT INTO aq_reset_senha (token, cliente_id, expira_em) VALUES (?,?,?)')
            ->execute([$token, $user['id'], $expira]);

        $link = APP_URL . '/aquaiot-v2/redefinir_senha.php?token=' . $token;
        $nome = htmlspecialchars($user['nome']);

        $html = '<!DOCTYPE html><html lang="pt-BR"><body style="margin:0;padding:0;background:#f0f4f8;font-family:Arial,sans-serif">'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 20px"><tr><td align="center">'
            . '<table width="520" cellpadding="0" cellspacing="0" style="background:#0a1628;border-radius:12px;overflow:hidden">'
            . '<tr><td style="padding:26px 32px;background:linear-gradient(135deg,#05121e,#0d2a4a);text-align:center">'
            . '<h1 style="color:#00cfff;font-size:1.3rem;margin:0;letter-spacing:2px">AQUA<span style="color:#fff">IOT</span></h1></td></tr>'
            . '<tr><td style="padding:32px">'
            . '<p style="color:#cdd8f0;font-size:.95rem;margin:0 0 14px">Olá, <strong>' . $nome . '</strong></p>'
            . '<p style="color:#8ab0cc;font-size:.86rem;margin:0 0 24px">Recebemos uma solicitação para redefinir a senha da sua conta. Clique no botão abaixo:</p>'
            . '<p style="text-align:center;margin:28px 0">'
            . '<a href="' . $link . '" style="display:inline-block;background:linear-gradient(135deg,#005fa3,#00cfff);color:#fff;font-weight:700;font-size:.9rem;padding:13px 28px;border-radius:8px;text-decoration:none">&#128272; Redefinir minha senha</a>'
            . '</p>'
            . '<p style="color:#4a6a85;font-size:.74rem;margin:20px 0 0;border-top:1px solid rgba(255,255,255,.06);padding-top:14px">'
            . 'Este link expira em <strong style="color:#8ab0cc">1 hora</strong>. Se você não solicitou, ignore este email com segurança.</p>'
            . '</td></tr></table></td></tr></table></body></html>';

        sendMail($email, 'Redefinição de senha — AquaIOT', $html);
    }

    json_out(['ok' => true]); // Sempre ok — não revela se email existe
}

// ═══════════════════════════════════════════════════════════════════════════
// RESET DE SENHA — Passo 2: verificar se token é válido (GET, sem sessão)
// ═══════════════════════════════════════════════════════════════════════════
if ($action === 'verificar_token_reset') {
    $token = trim($_GET['token'] ?? '');
    if (strlen($token) !== 64 || !ctype_xdigit($token)) {
        json_out(['valido' => false]);
    }
    $stmt = db()->prepare('SELECT token FROM aq_reset_senha WHERE token = ? AND usado = 0 AND expira_em > NOW()');
    $stmt->execute([$token]);
    json_out(['valido' => (bool)$stmt->fetch()]);
}

// ═══════════════════════════════════════════════════════════════════════════
// RESET DE SENHA — Passo 3: salvar nova senha (POST, sem sessão)
// ═══════════════════════════════════════════════════════════════════════════
if ($action === 'redefinir_senha') {
    $token = trim($input['token'] ?? '');
    $nova  = $input['senha_nova'] ?? '';

    if (strlen($token) !== 64 || !ctype_xdigit($token)) {
        json_out(['error' => 'Token inválido'], 400);
    }
    if (strlen($nova) < 8) {
        json_out(['error' => 'A senha deve ter no mínimo 8 caracteres'], 400);
    }

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT cliente_id FROM aq_reset_senha WHERE token = ? AND usado = 0 AND expira_em > NOW()');
    $stmt->execute([$token]);
    $row = $stmt->fetch();

    if (!$row) {
        json_out(['error' => 'Link inválido ou expirado. Solicite um novo.'], 400);
    }
    if (ContaAquaIot::vinculada($pdo, (int) $row['cliente_id'])) {
        $pdo->prepare('UPDATE aq_reset_senha SET usado = 1 WHERE token = ?')->execute([$token]);
        json_out(['error' => 'Este link não vale mais: sua conta agora é Conta AquaIoT. Peça um novo em "Esqueci minha senha".'], 400);
    }

    $pdo->prepare('UPDATE aq_clientes SET senha_hash = ? WHERE id = ?')
        ->execute([password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]), $row['cliente_id']]);

    $pdo->prepare('UPDATE aq_reset_senha SET usado = 1 WHERE token = ?')
        ->execute([$token]);

    audit_log(['id' => $row['cliente_id'], 'nome' => ''], 'redefinir_senha', 'cliente', (string)$row['cliente_id'], '');
    json_out(['ok' => true]);
}

if ($action === 'cliente_branding') {
    $user = session_cliente();
    require_once __DIR__ . '/../../lib/Partner/PartnerBranding.php';
    $codigo = (int) ($_GET['sistema_codigo'] ?? $input['sistema_codigo'] ?? 0);
    if ($codigo <= 0) {
        json_out(['ok' => true, 'branding' => null]);
    }
    if (empty($user['admin'])) {
        $st = db()->prepare('SELECT 1 FROM aq_permissoes WHERE cliente_id = ? AND sistema_codigo = ? LIMIT 1');
        $st->execute([(int) $user['id'], $codigo]);
        if (!$st->fetchColumn()) {
            json_out(['error' => 'Sem acesso a este sistema'], 403);
        }
    }
    json_out([
        'ok'       => true,
        'branding' => PartnerBranding::resolveForSistema($codigo),
    ]);
}

if ($action === 'meus_sistemas') {
    $user = session_cliente();

    // Admin: reutiliza o cache do admin_sistemas_monitron (local_nome) e converte para o formato do dashboard (local)
    if ($user['admin']) {
        $pdo = db();

        $fromCache = function($row) {
            $data = json_decode($row['token'], true);
            if (!$data) return null;
            // Cache do admin tem local_nome; dashboard espera local
            $data['sistemas'] = array_map(function($s) {
                return [
                    'codigo'           => $s['codigo'],
                    'idtexto'          => $s['idtexto'],
                    'alias'            => $s['alias'] ?? null,
                    'local'            => $s['local_nome'] ?? $s['local'] ?? null,
                    'tiposistemaCodigo' => $s['tiposistemaCodigo'] ?? null,
                    'tiposistemaNome'   => $s['tiposistemaNome']   ?? null,
                ];
            }, $data['sistemas'] ?? []);
            return $data;
        };

        $cached = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
        if ($cached && strtotime($cached['expira_em']) > time()) {
            $data = $fromCache($cached);
            if ($data && !empty($data['sistemas'])) {
                // Re-merge alias e filtra inativos do banco
                $codigos = array_column($data['sistemas'], 'codigo');
                $ph2 = implode(',', array_fill(0, count($codigos), '?'));
                $alRows = $pdo->prepare("SELECT sistema_codigo, alias, ativo, tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo IN ($ph2)");
                $alRows->execute($codigos);
                $alFetch  = $alRows->fetchAll(PDO::FETCH_ASSOC);
                $alMap    = array_column($alFetch, 'alias', 'sistema_codigo');
                $hwMap    = array_column($alFetch, 'tipo_hardware', 'sistema_codigo');
                $ativoMapC = [];
                foreach ($alFetch as $r) {
                    $ativoMapC[$r['sistema_codigo']] = (bool)$r['ativo'];
                }
                // Fallback aq_config (ativo_s_XXX) para sistemas sem vínculo em aq_condominio_sistemas
                $unlinkedC = array_values(array_diff($codigos, array_keys($ativoMapC)));
                if ($unlinkedC) {
                    $cfKeys = array_map(fn($c) => 'ativo_s_' . $c, $unlinkedC);
                    $ph3 = implode(',', array_fill(0, count($cfKeys), '?'));
                    $cfRows = $pdo->prepare("SELECT chave, token FROM aq_config WHERE chave IN ($ph3)");
                    $cfRows->execute($cfKeys);
                    foreach ($cfRows->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                        $cod = (int)str_replace('ativo_s_', '', $cr['chave']);
                        $ativoMapC[$cod] = (bool)(int)$cr['token'];
                    }
                }
                $data['sistemas'] = array_values(array_filter(
                    array_map(function($s) use ($alMap, $ativoMapC, $hwMap) {
                        $s['alias']         = $alMap[$s['codigo']] ?? $s['alias'] ?? null;
                        $s['ativo']         = $ativoMapC[$s['codigo']] ?? true;
                        $s['tipo_hardware'] = $hwMap[$s['codigo']] ?? null;
                        return $s;
                    }, $data['sistemas']),
                    fn($s) => $s['ativo'] !== false
                ));
            }
            if ($data) json_out($data);
        }

        // Cache miss — dispara chamadas em paralelo (admin_sistemas_monitron também usa este cache)
        $token = monitron_token();
        $mh = curl_multi_init();
        $chs = [];
        foreach (['sistemas' => '/sistema/lista', 'locais' => '/local/lista'] as $key => $path) {
            $ch = curl_init(MONITRON_BASE . $path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            curl_multi_add_handle($mh, $ch);
            $chs[$key] = $ch;
        }
        $running = null;
        do {
            curl_multi_exec($mh, $running);
            if ($running) curl_multi_select($mh, 0.5);
        } while ($running > 0);

        $responses = [];
        foreach ($chs as $key => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $responses[$key] = ['ok' => $code >= 200 && $code < 400, 'data' => json_decode($body, true) ?? []];
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);

        if (!$responses['sistemas']['ok']) {
            $stale = $pdo->query("SELECT token FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
            if ($stale) { $data = $fromCache($stale); if ($data) json_out($data); }
            json_out(['error' => 'Erro ao buscar sistemas'], 502);
        }

        $locais = [];
        if ($responses['locais']['ok']) {
            foreach ($responses['locais']['data']['locais'] ?? [] as $l) $locais[$l['codigo']] = $l['nome'];
        } else {
            // Retry sequencial — primeira conexão do Monitron pode falhar em paralelo
            $rl = monitron('GET', '/local/lista', [], $token);
            if ($rl['ok']) {
                foreach ($rl['data']['locais'] ?? [] as $l) $locais[$l['codigo']] = $l['nome'];
            }
        }

        // Grava cache no formato do admin (local_nome) — compatível com admin_sistemas_monitron
        // Só grava se locais vieram corretamente para não envenenar o cache
        $sistemasFull = array_map(function($s) use ($locais) {
            $s['local_nome'] = $locais[$s['fk_local'] ?? ''] ?? null;
            return $s;
        }, $responses['sistemas']['data']['sistemas'] ?? []);

        $cachePayload = ['sistemas' => $sistemasFull];
        if (!empty($locais)) {
            $pdo->prepare("INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token), expira_em=VALUES(expira_em)")
                ->execute(['cache_sistemas_monitron', json_encode($cachePayload), date('Y-m-d H:i:s', time() + 120)]);
        }

        // Retorna no formato do dashboard (local) + plano
        $codigos = array_column($sistemasFull, 'codigo');
        $planoMap = [];
        $aliasMap = [];
        $ativoMap = [];
        if ($codigos) {
            $ph2 = implode(',', array_fill(0, count($codigos), '?'));
            $pst = $pdo->prepare(
                "SELECT cs.sistema_codigo, cs.alias, cs.ativo, cs.tipo_hardware, pl.slug AS plano_slug, pl.nome AS plano_nome, pl.cor AS plano_cor
                 FROM aq_condominio_sistemas cs
                 LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
                 LEFT JOIN aq_planos pl ON pl.id = c.plano_id
                 WHERE cs.sistema_codigo IN ($ph2)"
            );
            $pst->execute($codigos);
            $ativoMap = [];
            $hwMap2   = [];
            foreach ($pst->fetchAll() as $pr) {
                $planoMap[$pr['sistema_codigo']] = ['slug' => $pr['plano_slug'], 'nome' => $pr['plano_nome'], 'cor' => $pr['plano_cor']];
                if ($pr['alias'] !== null) $aliasMap[$pr['sistema_codigo']] = $pr['alias'];
                $ativoMap[$pr['sistema_codigo']] = (bool)$pr['ativo'];
                if ($pr['tipo_hardware'] !== null) $hwMap2[$pr['sistema_codigo']] = $pr['tipo_hardware'];
            }
            // Fallback aq_config (ativo_s_XXX) para sistemas sem vínculo em aq_condominio_sistemas
            $unlinked = array_values(array_diff($codigos, array_keys($ativoMap)));
            if ($unlinked) {
                $cfKeys = array_map(fn($c) => 'ativo_s_' . $c, $unlinked);
                $ph4 = implode(',', array_fill(0, count($cfKeys), '?'));
                $cfSt = $pdo->prepare("SELECT chave, token FROM aq_config WHERE chave IN ($ph4)");
                $cfSt->execute($cfKeys);
                foreach ($cfSt->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                    $cod = (int)str_replace('ativo_s_', '', $cr['chave']);
                    $ativoMap[$cod] = (bool)(int)$cr['token'];
                }
            }
            // Busca features de todos os planos usados (evita N+1)
            $planosUsados = array_unique(array_column(array_values($planoMap), 'slug'));
            $featMap = [];
            if ($planosUsados) {
                $ph3 = implode(',', array_fill(0, count($planosUsados), '?'));
                $fst = $pdo->prepare("SELECT p.slug, pf.feature_slug FROM aq_planos p JOIN aq_planos_features pf ON pf.plano_id = p.id WHERE p.slug IN ($ph3)");
                $fst->execute($planosUsados);
                foreach ($fst->fetchAll() as $fr) {
                    $featMap[$fr['slug']][] = $fr['feature_slug'];
                }
            }
        }
        $defaultPlano = ['slug' => 'nivel', 'nome' => 'Nível', 'cor' => '#6b8fad'];
        $defaultFeatures = ['status', 'nivel', 'alertas'];

        // Filtra sistemas com ativo = 0 (apenas quando o registro existe no BD com ativo explícito)
        $sistemasFull = array_values(array_filter($sistemasFull, function($s) use ($ativoMap) {
            return $ativoMap[$s['codigo']] ?? true;
        }));

        $sistemas = array_map(function($s) use ($planoMap, $featMap, $aliasMap, $ativoMap, $hwMap2, $defaultPlano, $defaultFeatures) {
            $pl = $planoMap[$s['codigo']] ?? $defaultPlano;
            return [
                'codigo'           => $s['codigo'],
                'idtexto'          => $s['idtexto'],
                'alias'            => $aliasMap[$s['codigo']] ?? null,
                'local'            => $s['local_nome'] ?? null,
                'ativo'            => $ativoMap[$s['codigo']] ?? true,
                'tipo_hardware'    => $hwMap2[$s['codigo']] ?? null,
                'tiposistemaCodigo' => $s['tiposistemaCodigo'] ?? null,
                'tiposistemaNome'   => $s['tiposistemaNome']   ?? null,
                'plano_slug'       => $pl['slug'],
                'plano_nome'       => $pl['nome'],
                'plano_cor'        => $pl['cor'],
                'plano_features'   => $featMap[$pl['slug']] ?? $defaultFeatures,
            ];
        }, $sistemasFull);

        json_out(['sistemas' => $sistemas]);
    }

    // Cliente vê só sistemas com permissão — inclui perfil e ações para controle de UI
    $pdo  = db();
    $stmt = $pdo->prepare(
        'SELECT p.sistema_codigo AS codigo, p.sistema_nome AS idtexto, p.papel,
                p.local_nome AS local, p.perfil_id,
                pf.nome AS perfil_nome, pf.slug AS perfil_slug,
                cs.tipo_hardware
         FROM aq_permissoes p
         LEFT JOIN aq_perfis pf ON pf.id = p.perfil_id
         LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = p.sistema_codigo
         WHERE p.cliente_id = ?
           AND (cs.ativo IS NULL OR cs.ativo = 1)
         ORDER BY p.local_nome, p.sistema_nome'
    );
    $stmt->execute([$user['id']]);
    $sistemas = $stmt->fetchAll();

    // Anexa ações de cada perfil (agrupadas por perfil_id para evitar N+1)
    $perfisIds = array_unique(array_filter(array_column($sistemas, 'perfil_id')));
    $acoesMap  = [];
    if ($perfisIds) {
        $ph = implode(',', array_fill(0, count($perfisIds), '?'));
        $ast = $pdo->prepare("SELECT perfil_id, acao FROM aq_perfis_acoes WHERE perfil_id IN ($ph)");
        $ast->execute($perfisIds);
        foreach ($ast->fetchAll() as $row) {
            $acoesMap[$row['perfil_id']][] = $row['acao'];
        }
    }

    // Anexa plano de cada sistema (bulk lookup por sistema_codigo)
    $codigos = array_column($sistemas, 'codigo');
    $planoMap = [];
    $featMap  = [];
    $aliasMap = [];
    if ($codigos) {
        $ph2 = implode(',', array_fill(0, count($codigos), '?'));
        $pst = $pdo->prepare(
            "SELECT cs.sistema_codigo, cs.alias, pl.slug AS plano_slug, pl.nome AS plano_nome, pl.cor AS plano_cor
             FROM aq_condominio_sistemas cs
             JOIN aq_condominios c ON c.id = cs.condominio_id
             JOIN aq_planos pl ON pl.id = c.plano_id
             WHERE cs.sistema_codigo IN ($ph2)"
        );
        $pst->execute($codigos);
        foreach ($pst->fetchAll() as $pr) {
            $planoMap[$pr['sistema_codigo']] = ['slug' => $pr['plano_slug'], 'nome' => $pr['plano_nome'], 'cor' => $pr['plano_cor']];
            if ($pr['alias'] !== null) $aliasMap[$pr['sistema_codigo']] = $pr['alias'];
        }
        $planosUsados = array_unique(array_column(array_values($planoMap), 'slug'));
        if ($planosUsados) {
            $ph3 = implode(',', array_fill(0, count($planosUsados), '?'));
            $fst = $pdo->prepare("SELECT p.slug, pf.feature_slug FROM aq_planos p JOIN aq_planos_features pf ON pf.plano_id = p.id WHERE p.slug IN ($ph3)");
            $fst->execute($planosUsados);
            foreach ($fst->fetchAll() as $fr) {
                $featMap[$fr['slug']][] = $fr['feature_slug'];
            }
        }
    }
    $defaultPlano    = ['slug' => 'nivel', 'nome' => 'Nível', 'cor' => '#6b8fad'];
    $defaultFeatures = ['status', 'nivel', 'alertas'];

    foreach ($sistemas as &$s) {
        $s['acoes'] = $acoesMap[$s['perfil_id']] ?? [];
        $s['alias'] = $aliasMap[$s['codigo']] ?? null;
        $pl = $planoMap[$s['codigo']] ?? $defaultPlano;
        $s['plano_slug']     = $pl['slug'];
        $s['plano_nome']     = $pl['nome'];
        $s['plano_cor']      = $pl['cor'];
        $s['plano_features'] = $featMap[$pl['slug']] ?? $defaultFeatures;
    }
    unset($s);

    json_out(['sistemas' => $sistemas]);
}
