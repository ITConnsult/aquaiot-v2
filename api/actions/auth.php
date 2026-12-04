<?php

require_once __DIR__ . '/../../lib/AdminPainelAcl.php';

if ($action === 'login') {
    $email = strtolower(trim($input['email'] ?? ''));
    $senha = $input['senha'] ?? '';
    if (!$email || !$senha) json_out(['error' => 'Email e senha obrigatórios'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Email inválido'], 400);

    // Rate limiting: 10 tentativas por IP em 15 minutos
    $real_ip = get_real_ip();
    $ip_key  = 'ip_' . md5($real_ip);
    rl_check($ip_key, 10, 900, $real_ip);

    $pdo  = db();
    $cols = 'id, nome, senha_hash, admin, vendedor, ativo';
    if (aquaiot_admin_painel_tabs_column_exists($pdo)) {
        $cols .= ', admin_painel_tabs';
    }
    $stmt = $pdo->prepare("SELECT {$cols} FROM aq_clientes WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($senha, $user['senha_hash'])) {
        json_out(['error' => 'Email ou senha incorretos'], 401);
    }
    if (!$user['ativo']) json_out(['error' => 'Conta desativada. Entre em contato com a AquaIOT.'], 403);

    // Login bem-sucedido: limpa rate limit deste IP
    rl_clear($ip_key);

    // Registrar último login
    db()->prepare('UPDATE aq_clientes SET ultimo_login = NOW() WHERE id = ?')->execute([$user['id']]);

    session_regenerate_id(true); // previne session fixation
    $_SESSION['aq_id']       = $user['id'];
    $_SESSION['aq_nome']     = $user['nome'];
    $_SESSION['aq_admin']    = (bool)$user['admin'];
    $_SESSION['aq_vendedor'] = (bool)$user['vendedor'];
    $_SESSION['aq_demo']     = ($email === 'demo@demo.com');
    if (!empty($user['admin'])) {
        $rawTabs = array_key_exists('admin_painel_tabs', $user) ? $user['admin_painel_tabs'] : null;
        $_SESSION['aq_admin_tabs'] = aquaiot_admin_painel_tabs_normalize($rawTabs, true);
    } else {
        unset($_SESSION['aq_admin_tabs']);
    }
    // Gera novo CSRF token na sessão após login
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    audit_log(['id' => $user['id'], 'nome' => $user['nome']], 'login_success', 'cliente', (string)$user['id'], $user['nome']);
    json_out(['ok' => true, 'nome' => $user['nome'], 'admin' => (bool)$user['admin'], 'vendedor' => (bool)$user['vendedor'], 'demo' => $_SESSION['aq_demo'], 'csrf' => $_SESSION['csrf_token']]);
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

if ($action === 'cliente_trocar_senha') {
    $user  = session_cliente();
    require_not_demo();
    $atual = $input['senha_atual'] ?? '';
    $nova  = $input['senha_nova']  ?? '';
    if (strlen($nova) < 8) json_out(['error' => 'A nova senha deve ter no mínimo 8 caracteres'], 400);

    $pdo  = db();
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
