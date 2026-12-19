<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminPainelAcl.php';
require_once __DIR__ . '/TwoFactor.php';

/**
 * Conta AquaIoT (login único com o Hidro).
 *
 * A pessoa entra no Hidro (senha + 2FA ou passkey). O Hidro pede aqui, servidor a servidor
 * (API de parceiros, ação "sso_ticket"), um passe de uso único para a conta ligada e leva o
 * navegador a sso.php, que troca o passe por uma sessão do portal.
 *
 * O passe só existe como hash no banco, vale por TTL segundos e é consumido uma única vez.
 */
final class ContaAquaIot
{
    public const TTL = 60;

    public static function ensureSchema(PDO $pdo): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS aq_sso_tickets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            token_hash CHAR(64) NOT NULL,
            cliente_id INT UNSIGNED NOT NULL,
            hidro_user_id INT UNSIGNED NULL,
            mfa TINYINT(1) NOT NULL DEFAULT 0,
            criado_em DATETIME NOT NULL,
            expira_em DATETIME NOT NULL,
            usado_em DATETIME NULL,
            ip_uso VARCHAR(45) NULL,
            UNIQUE KEY uq_token (token_hash),
            KEY ix_expira (expira_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // A conta também usa o Hidro (o portal mostra o botão "Hidrômetros"); NULL = não informado.
        $n = (int) $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'aq_sso_tickets' AND COLUMN_NAME = 'hidro'")->fetchColumn();
        if ($n === 0) {
            $pdo->exec('ALTER TABLE aq_sso_tickets ADD COLUMN hidro TINYINT(1) NULL AFTER mfa');
        }
        $ok = true;
    }

    /** Emite um passe para a conta e devolve o endereço de entrada (sso.php?t=...). */
    public static function emitir(PDO $pdo, int $clienteId, ?int $hidroUserId, bool $mfa, ?bool $hidro = null): string
    {
        self::ensureSchema($pdo);
        // Faxina: passes vencidos há mais de um dia.
        $pdo->exec('DELETE FROM aq_sso_tickets WHERE expira_em < (NOW() - INTERVAL 1 DAY)');

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $pdo->prepare('INSERT INTO aq_sso_tickets (token_hash, cliente_id, hidro_user_id, mfa, hidro, criado_em, expira_em)
                       VALUES (?, ?, ?, ?, ?, NOW(), NOW() + INTERVAL ' . self::TTL . ' SECOND)')
            ->execute([hash('sha256', $token), $clienteId, $hidroUserId, $mfa ? 1 : 0, $hidro === null ? null : ($hidro ? 1 : 0)]);

        return self::portalUrl() . '/sso.php?t=' . $token;
    }

    /**
     * Consome o passe (uma vez só, dentro do prazo).
     *
     * @return array{cliente_id:int, hidro_user_id:?int, mfa:bool, hidro:bool}|null
     */
    public static function consumir(PDO $pdo, string $token, string $ip): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{40,64}$/', $token)) {
            return null;
        }
        self::ensureSchema($pdo);
        $hash = hash('sha256', $token);
        $up = $pdo->prepare('UPDATE aq_sso_tickets SET usado_em = NOW(), ip_uso = ?
                             WHERE token_hash = ? AND usado_em IS NULL AND expira_em > NOW()');
        $up->execute([substr($ip, 0, 45), $hash]);
        if ($up->rowCount() !== 1) {
            return null;
        }
        $st = $pdo->prepare('SELECT cliente_id, hidro_user_id, mfa, hidro FROM aq_sso_tickets WHERE token_hash = ?');
        $st->execute([$hash]);
        $r = $st->fetch(PDO::FETCH_ASSOC);

        return $r ? [
            'cliente_id'    => (int) $r['cliente_id'],
            'hidro_user_id' => $r['hidro_user_id'] !== null ? (int) $r['hidro_user_id'] : null,
            'mfa'           => (bool) (int) $r['mfa'],
            'hidro'         => (bool) (int) ($r['hidro'] ?? 0),
        ] : null;
    }

    /** Colunas lidas para abrir a sessão (as mesmas do login com senha). */
    public static function colunasLogin(PDO $pdo): string
    {
        $cols = 'id, nome, email, senha_hash, admin, vendedor, ativo';
        if (aquaiot_admin_painel_tabs_column_exists($pdo)) {
            $cols .= ', admin_painel_tabs';
        }
        TwoFactor::ensureSchema($pdo);

        return $cols . ', totp_ativo';
    }

    /**
     * Abre a sessão do portal (mesmas chaves do login com senha).
     * $doisFatoresOk: a pessoa já passou por segundo fator (2FA do portal, ou 2FA/passkey no Hidro).
     */
    public static function abrirSessao(array $user, string $email, bool $doisFatoresOk): void
    {
        db()->prepare('UPDATE aq_clientes SET ultimo_login = NOW() WHERE id = ?')->execute([$user['id']]);

        session_regenerate_id(true); // previne session fixation
        unset($_SESSION['aq_2fa_id'], $_SESSION['aq_2fa_ate'], $_SESSION['aq_2fa_email'], $_SESSION['aq_conta']);
        $_SESSION['aq_id']       = $user['id'];
        $_SESSION['aq_nome']     = $user['nome'];
        $_SESSION['aq_admin']    = (bool) $user['admin'];
        $_SESSION['aq_vendedor'] = (bool) $user['vendedor'];
        $_SESSION['aq_demo']     = ($email === 'demo@demo.com');
        if (!empty($user['admin'])) {
            $rawTabs = array_key_exists('admin_painel_tabs', $user) ? $user['admin_painel_tabs'] : null;
            $_SESSION['aq_admin_tabs'] = aquaiot_admin_painel_tabs_normalize($rawTabs, true);
        } else {
            unset($_SESSION['aq_admin_tabs']);
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        // Conta AquaIoT: o 2FA que vale é o do Hidro (o do portal ficou só como cópia antiga).
        $_SESSION['aq_2fa_ok']  = $doisFatoresOk || (!empty($user['totp_ativo']) && !self::vinculada(db(), (int) $user['id']));
    }

    /** A sessão é de uma Conta AquaIoT que também usa o Hidro (mostra o botão "Hidrômetros"). */
    public static function temHidro(): bool
    {
        return !empty($_SESSION['aq_id']) && is_array($_SESSION['aq_conta'] ?? null)
            && !empty($_SESSION['aq_conta']['hidro']) && !empty($_SESSION['aq_conta']['user_id']);
    }

    /** Página inicial de cada tipo de conta (igual ao login.php). */
    public static function destino(array $user): string
    {
        return !empty($user['admin']) ? 'admin.php' : (!empty($user['vendedor']) ? 'vendedor.php' : 'dashboard.php');
    }

    // ── Contas do portal que já são Conta AquaIoT: a senha (e o 2FA) valem só no Hidro ───────────

    /** Coluna aq_clientes.conta_aquaiot (1 = conta ligada a uma Conta AquaIoT). */
    public static function ensureColuna(PDO $pdo): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $n = (int) $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'aq_clientes' AND COLUMN_NAME = 'conta_aquaiot'")->fetchColumn();
        if ($n === 0) {
            $pdo->exec('ALTER TABLE aq_clientes ADD COLUMN conta_aquaiot TINYINT(1) NOT NULL DEFAULT 0');
        }
        $ok = true;
    }

    public static function marcar(PDO $pdo, int $clienteId): void
    {
        self::ensureColuna($pdo);
        $pdo->prepare('UPDATE aq_clientes SET conta_aquaiot = 1 WHERE id = ? AND conta_aquaiot = 0')->execute([$clienteId]);
    }

    public static function vinculada(PDO $pdo, int $clienteId): bool
    {
        self::ensureColuna($pdo);
        $st = $pdo->prepare('SELECT conta_aquaiot FROM aq_clientes WHERE id = ?');
        $st->execute([$clienteId]);

        return (int) $st->fetchColumn() === 1;
    }

    public static function vinculadaEmail(PDO $pdo, string $email): bool
    {
        self::ensureColuna($pdo);
        $st = $pdo->prepare('SELECT conta_aquaiot FROM aq_clientes WHERE email = ?');
        $st->execute([strtolower(trim($email))]);

        return (int) $st->fetchColumn() === 1;
    }

    /**
     * Cria (ou liga) a Conta AquaIoT de uma conta do portal no Hidro e marca a conta como ligada.
     * Usado ao criar e ao reativar cliente. Usa a mesma conexão (funciona dentro de transação).
     *
     * @return array{ok:bool, erro?:string, senha?:string, acao?:string}
     */
    public static function provisionar(PDO $pdo, int $clienteId): array
    {
        if (!self::configurado()) {
            return ['ok' => true, 'acao' => 'desligado'];
        }
        $st = $pdo->prepare('SELECT id, nome, email, senha_hash FROM aq_clientes WHERE id = ?');
        $st->execute([$clienteId]);
        $c = $st->fetch(PDO::FETCH_ASSOC);
        if (!$c) {
            return ['ok' => false, 'erro' => 'Cliente não encontrado.'];
        }
        $r = self::hidro('/provisionar', [
            'cliente_id' => (int) $c['id'],
            'nome'       => (string) $c['nome'],
            'email'      => strtolower(trim((string) $c['email'])),
            'senha_hash' => (string) $c['senha_hash'],
        ]);
        if ($r === null) {
            return ['ok' => false, 'erro' => 'O Hidro não respondeu para criar a Conta AquaIoT. Tente de novo em alguns minutos.'];
        }
        if (!in_array($r['status'], [200, 201], true)) {
            return ['ok' => false, 'erro' => self::erroMensagem($r, 'Não foi possível criar a Conta AquaIoT.')];
        }
        self::marcar($pdo, (int) $c['id']);

        return ['ok' => true, 'acao' => (string) ($r['json']['acao'] ?? ''), 'senha' => (string) ($r['json']['senha'] ?? '')];
    }

    /**
     * Cliente vai ser excluído: desliga a Conta AquaIoT dele no Hidro (só portal → desativada;
     * usa o Hidro também → só perde a ligação). Falhou → não exclua.
     *
     * @return array{ok:bool, erro?:string, acao?:string}
     */
    public static function desvincular(int $clienteId): array
    {
        if (!self::configurado()) {
            return ['ok' => true, 'acao' => 'desligado'];
        }
        $r = self::hidro('/desvincular', ['cliente_id' => $clienteId]);
        if ($r === null) {
            return ['ok' => false, 'erro' => 'O Hidro não respondeu para desligar a Conta AquaIoT. Tente de novo em alguns minutos.'];
        }
        if ($r['status'] !== 200) {
            return ['ok' => false, 'erro' => self::erroMensagem($r, 'Não foi possível desligar a Conta AquaIoT.')];
        }

        return ['ok' => true, 'acao' => (string) ($r['json']['acao'] ?? '')];
    }

    /**
     * Cliente ativado/desativado no portal: a Conta AquaIoT dele no Hidro acompanha
     * (só a conta que usa apenas o portal; quem tem perfil no Hidro continua lá).
     * Se o Hidro não responder, a conferência diária do Hidro acerta depois.
     *
     * @return array{ok:bool, acao?:string, erro?:string}
     */
    public static function situacao(int $clienteId, bool $ativo): array
    {
        if (!self::configurado()) {
            return ['ok' => true, 'acao' => 'desligado'];
        }
        $r = self::hidro('/situacao', ['cliente_id' => $clienteId, 'ativo' => $ativo]);
        if ($r === null || $r['status'] !== 200) {
            return ['ok' => false, 'erro' => $r === null ? 'O Hidro não respondeu.' : self::erroMensagem($r, 'O Hidro recusou a mudança.')];
        }

        return ['ok' => true, 'acao' => (string) ($r['json']['acao'] ?? '')];
    }

    /** Mensagem para o admin depois de ativar/desativar (null = nada a dizer). */
    public static function mensagemSituacao(bool $ativo, array $r): ?string
    {
        if (!$r['ok']) {
            return ($ativo ? 'Cliente ativado' : 'Cliente desativado') . ', mas o Hidro não confirmou a mudança (' . ($r['erro'] ?? '') . '): a Conta AquaIoT dele será acertada na conferência diária do Hidro.';
        }

        return match ($r['acao'] ?? '') {
            'desativada' => 'Cliente desativado. A Conta AquaIoT dele também foi desativada no Hidro.',
            'reativada'  => 'Cliente ativado. A Conta AquaIoT dele também foi reativada no Hidro (passkeys precisam ser cadastradas de novo).',
            'mantida'    => $ativo ? null : 'Cliente desativado no portal. Ele continua entrando nos hidrômetros (tem perfil no Hidro): para tirar esse acesso, desative-o também no Hidro.',
            default      => null,
        };
    }

    /** Aviso para o admin quando o e-mail já tinha conta no Hidro (a senha que vale é a de lá). */
    public static function avisoSenha(array $p): string
    {
        return ($p['senha'] ?? '') === 'hidro'
            ? ' Este e-mail já tinha conta nos hidrômetros (Hidro): o cliente entra com a senha de lá.'
            : '';
    }

    /** Onde a pessoa troca senha, 2FA e passkey (Perfil do Hidro; quem só usa o portal também abre). */
    public static function perfilUrl(): string
    {
        return rtrim((string) ($_ENV['HIDRO_URL'] ?? 'https://hidro-v3.aquaiot.com.br'), '/') . '/admin/profile';
    }

    /** Resposta padrão para ações de senha/2FA de uma conta ligada (o front mostra a mensagem e o link). */
    public static function recusarNoPortal(string $oque): void
    {
        json_out([
            'error'          => $oque . ' da sua Conta AquaIoT é feita no Perfil do Hidro: ' . self::perfilUrl(),
            'conta_aquaiot'  => true,
            'url'            => self::perfilUrl(),
        ], 409);
    }

    /** Endereço deste portal (onde fica sso.php). */
    public static function portalUrl(): string
    {
        return rtrim(APP_URL, '/') . '/aquaiot-v2';
    }

    /** Página do Hidro que abre o portal (faz o login na Conta AquaIoT, se preciso). */
    public static function entrarUrl(): string
    {
        $hidro = rtrim((string) ($_ENV['HIDRO_URL'] ?? 'https://hidro-v3.aquaiot.com.br'), '/');

        return $hidro . '/admin/portal-aquaiot';
    }

    // ── Login único: o portal confere senha, 2FA e passkey na Conta AquaIoT (Hidro) ──────────

    /** Login único ligado? (endereço do Hidro e chave compartilhada no .env) */
    public static function configurado(): bool
    {
        return trim((string) ($_ENV['HIDRO_URL'] ?? '')) !== '' && trim((string) ($_ENV['CONTA_AQUAIOT_SECRET'] ?? '')) !== '';
    }

    /**
     * Chama a API interna da Conta AquaIoT no Hidro.
     *
     * @return array{status:int, json:array<string,mixed>}|null null = Hidro fora do ar
     */
    public static function hidro(string $caminho, array $corpo = []): ?array
    {
        $url = rtrim((string) $_ENV['HIDRO_URL'], '/') . '/api/conta' . $caminho;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($corpo, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . trim((string) $_ENV['CONTA_AQUAIOT_SECRET']),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 12,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status === 0 || $status >= 500) {
            error_log('[ContaAquaIot] Hidro sem resposta em ' . $caminho . ' (HTTP ' . $status . ')');

            return null;
        }
        $json = json_decode((string) $body, true);

        return ['status' => $status, 'json' => is_array($json) ? $json : []];
    }

    public static function erroCodigo(array $r): string
    {
        return (string) ($r['json']['error']['code'] ?? '');
    }

    public static function erroMensagem(array $r, string $padrao): string
    {
        $m = (string) ($r['json']['error']['message'] ?? '');

        return $m !== '' ? $m : $padrao;
    }

    /**
     * Pessoa conferida no Hidro: abre a sessão do portal (se ela usa o portal) e diz para onde ir.
     *
     * @param array{user_id:int, nome:string, email:string, hidro:bool, portal_cliente_id:?int, mfa:bool} $conta
     * @return array<string,mixed> resposta para o login.php
     */
    public static function concluir(PDO $pdo, array $conta, string $via): array
    {
        $email = strtolower(trim((string) $conta['email']));
        $hidro = !empty($conta['hidro']);
        $mfa = !empty($conta['mfa']);
        $user = null;

        if (!empty($conta['portal_cliente_id'])) {
            $st = $pdo->prepare('SELECT ' . self::colunasLogin($pdo) . ' FROM aq_clientes WHERE id = ?');
            $st->execute([(int) $conta['portal_cliente_id']]);
            $u = $st->fetch(PDO::FETCH_ASSOC);
            if ($u && (int) $u['ativo'] && strtolower(trim((string) $u['email'])) === $email) {
                $user = $u;
            }
        }

        if ($user === null) {
            if (!$hidro) {
                return ['error' => 'Conta sem acesso liberado ao portal. Fale com a AquaIOT.', '_http' => 403];
            }
            $t = self::hidro('/hidro-ticket', ['user_id' => (int) $conta['user_id'], 'mfa' => $mfa]);
            if ($t === null || $t['status'] !== 201 || empty($t['json']['url'])) {
                return ['error' => 'Não foi possível abrir o Hidro agora. Tente de novo.', '_http' => 502];
            }

            return ['ok' => true, 'redirect' => (string) $t['json']['url']];
        }

        self::marcar($pdo, (int) $user['id']);
        self::abrirSessao($user, $email, $mfa);
        $_SESSION['aq_conta'] = ['user_id' => (int) $conta['user_id'], 'hidro' => $hidro, 'mfa' => $mfa];
        audit_log(['id' => (int) $user['id'], 'nome' => (string) $user['nome']], 'login_success', 'cliente', (string) $user['id'], (string) $user['nome'], ['via' => 'Conta AquaIoT (' . $via . ')', 'hidro_user_id' => (int) $conta['user_id']]);

        return [
            'ok'       => true,
            'nome'     => $user['nome'],
            'admin'    => (bool) $user['admin'],
            'vendedor' => (bool) $user['vendedor'],
            'demo'     => $_SESSION['aq_demo'],
            'csrf'     => $_SESSION['csrf_token'],
            'destino'  => self::destino($user),
            'escolher' => $hidro, // usa os dois: a pessoa escolhe para onde ir
        ];
    }
}
