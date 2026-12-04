<?php

declare(strict_types=1);

/**
 * Sessão do portal parceiro (cookie separado: aqpsid).
 * Fecha sessão aqsid do api/index.php se estiver activa.
 */
class PartnerPortalAuth
{
    public static function bootSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (session_name() === 'aqpsid') {
                if (empty($_SESSION['csrf_token'])) {
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }

                return;
            }
            session_write_close();
        }
        session_name('aqpsid');
        // PHP reutiliza o session_id da sessão anterior se não forçarmos o cookie aqpsid
        $cookieId = (string) ($_COOKIE['aqpsid'] ?? '');
        if ($cookieId !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $cookieId) === 1) {
            session_id($cookieId);
        } else {
            session_id('');
        }
        session_set_cookie_params([
            'lifetime' => defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 28800,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /** @return array{usuario:array,parceiro:array}|null */
    public static function current(): ?array
    {
        self::bootSession();
        $uid = (int) ($_SESSION['aq_parceiro_uid'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $st = db()->prepare("
            SELECT u.*, p.slug AS parceiro_slug, p.nome AS parceiro_nome, p.ambiente AS parceiro_ambiente,
                   p.ativo AS parceiro_ativo, p.perfil_id, p.rate_limit_rpm
            FROM aq_parceiro_usuarios u
            INNER JOIN aq_parceiros p ON p.id = u.parceiro_id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
        $st->execute([$uid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(int) $row['parceiro_ativo']) {
            self::logout();

            return null;
        }

        return [
            'usuario' => [
                'id'    => (int) $row['id'],
                'nome'  => (string) $row['nome'],
                'email' => (string) $row['email'],
            ],
            'parceiro' => [
                'id'             => (int) $row['parceiro_id'],
                'slug'           => (string) $row['parceiro_slug'],
                'nome'           => (string) $row['parceiro_nome'],
                'ambiente'       => (string) $row['parceiro_ambiente'],
                'perfil_id'      => $row['perfil_id'] !== null ? (int) $row['perfil_id'] : null,
                'rate_limit_rpm' => (int) $row['rate_limit_rpm'],
            ],
        ];
    }

    /** @return array{usuario:array,parceiro:array} */
    public static function requireUser(): array
    {
        $c = self::current();
        if (!$c) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Não autenticado no portal parceiro'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        return $c;
    }

    public static function login(string $email, string $senha): array
    {
        $email = strtolower(trim($email));
        if ($email === '' || $senha === '') {
            throw new InvalidArgumentException('E-mail e senha obrigatórios');
        }
        $st = db()->prepare("
            SELECT u.*, p.ativo AS parceiro_ativo
            FROM aq_parceiro_usuarios u
            INNER JOIN aq_parceiros p ON p.id = u.parceiro_id
            WHERE u.email = ?
            LIMIT 1
        ");
        $st->execute([$email]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(int) $row['ativo'] || !(int) $row['parceiro_ativo']) {
            throw new InvalidArgumentException('Credenciais inválidas');
        }
        if (!password_verify($senha, (string) $row['senha_hash'])) {
            throw new InvalidArgumentException('Credenciais inválidas');
        }
        self::bootSession();
        session_regenerate_id(true);
        $_SESSION['aq_parceiro_uid'] = (int) $row['id'];
        $_SESSION['aq_parceiro_pid'] = (int) $row['parceiro_id'];
        db()->prepare('UPDATE aq_parceiro_usuarios SET ultimo_login_em = NOW() WHERE id = ?')
            ->execute([(int) $row['id']]);
        $cur = self::current();
        if (!$cur) {
            throw new RuntimeException('Falha ao iniciar sessão');
        }

        return $cur;
    }

    public static function logout(): void
    {
        self::bootSession();
        unset($_SESSION['aq_parceiro_uid'], $_SESSION['aq_parceiro_pid']);
    }

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }
}
