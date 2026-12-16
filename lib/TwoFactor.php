<?php

declare(strict_types=1);

/**
 * Verificação em duas etapas (2FA) por aplicativo autenticador — TOTP (RFC 6238):
 * 6 dígitos, passo de 30 s, HMAC-SHA1 (compatível com Google Authenticator, Authy, Microsoft
 * Authenticator, 1Password…), tolerância de ±1 passo e bloqueio de reuso do mesmo código.
 *
 * O segredo fica criptografado no banco (AES-256-GCM com chave derivada da APP_KEY) e os
 * códigos de recuperação ficam só como hash (cada um vale uma vez).
 */
final class TwoFactor
{
    public const ISSUER = 'AquaIOT';
    public const DIGITOS = 6;
    public const PASSO = 30;
    public const QTD_RECUPERACAO = 8;

    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    // ── Esquema ────────────────────────────────────────────────────────────────

    public static function ensureSchema(PDO $pdo): void
    {
        static $ok = false;
        if ($ok) {
            return;
        }
        $cols = array_column($pdo->query("SHOW COLUMNS FROM aq_clientes LIKE 'totp_%'")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $add = [
            'totp_segredo'     => 'VARCHAR(255) NULL',
            'totp_ativo'       => 'TINYINT(1) NOT NULL DEFAULT 0',
            'totp_recuperacao' => 'TEXT NULL',
            'totp_ultimo_passo' => 'BIGINT NULL',
            'totp_ativado_em'  => 'DATETIME NULL',
        ];
        foreach ($add as $c => $def) {
            if (! in_array($c, $cols, true)) {
                $pdo->exec("ALTER TABLE aq_clientes ADD COLUMN {$c} {$def}");
            }
        }
        $ok = true;
    }

    // ── Obrigatório para administradores (como o Hidro) ────────────────────────

    /** .env ADMIN_2FA_OBRIGATORIO=1: administrador sem 2FA só acessa o Perfil até ativar. */
    public static function obrigatorioParaAdmins(): bool
    {
        return in_array(strtolower(trim((string) ($_ENV['ADMIN_2FA_OBRIGATORIO'] ?? ''))), ['1', 'true', 'on', 'sim'], true);
    }

    /**
     * Ações liberadas para o administrador que ainda precisa ativar o 2FA
     * (entrar/sair, ver e editar o próprio perfil, configurar o 2FA).
     */
    public const ACOES_SEM_2FA = [
        'login', 'login_2fa', 'logout', 'me', 'esqueci_senha', 'verificar_token_reset', 'redefinir_senha',
        'meu_perfil_get', 'meu_perfil_salvar', 'cliente_trocar_senha',
        '2fa_status', '2fa_iniciar', '2fa_confirmar',
        'conta_passkey_opcoes', 'conta_passkey_login', 'conta_ir_hidro',
    ];

    /** O administrador logado ainda precisa ativar o 2FA? (resultado guardado na sessão) */
    public static function pendenteNaSessao(): bool
    {
        if (empty($_SESSION['aq_id']) || empty($_SESSION['aq_admin']) || ! self::obrigatorioParaAdmins()) {
            return false;
        }
        if (! array_key_exists('aq_2fa_ok', $_SESSION)) {
            $pdo = db();
            self::ensureSchema($pdo);
            $st = $pdo->prepare('SELECT totp_ativo FROM aq_clientes WHERE id = ?');
            $st->execute([(int) $_SESSION['aq_id']]);
            $_SESSION['aq_2fa_ok'] = (bool) $st->fetchColumn();
        }

        return ! $_SESSION['aq_2fa_ok'];
    }

    // ── TOTP ───────────────────────────────────────────────────────────────────

    public static function novoSegredo(): string
    {
        return self::base32Encode(random_bytes(20)); // 160 bits, recomendado pela RFC 4226
    }

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32) ?? '');
        $bits = '';
        foreach (str_split($b32) as $c) {
            $bits .= str_pad(decbin((int) strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    public static function codigo(string $segredoB32, int $passo): string
    {
        $hash = hash_hmac('sha1', pack('J', $passo), self::base32Decode($segredoB32), true);
        $off = ord($hash[19]) & 0x0f;
        $num = ((ord($hash[$off]) & 0x7f) << 24) | (ord($hash[$off + 1]) << 16) | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);

        return str_pad((string) ($num % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    /**
     * Confere o código do aplicativo. Devolve o passo usado (para impedir reuso) ou null.
     */
    public static function verificar(string $segredoB32, string $codigo, ?int $ultimoPasso = null, ?int $agora = null): ?int
    {
        $codigo = preg_replace('/\D/', '', $codigo) ?? '';
        if (strlen($codigo) !== self::DIGITOS) {
            return null;
        }
        $atual = intdiv($agora ?? time(), self::PASSO);
        foreach ([0, -1, 1] as $d) {
            $p = $atual + $d;
            if ($ultimoPasso !== null && $p <= $ultimoPasso) {
                continue; // código já usado (ou mais antigo que o último usado)
            }
            if (hash_equals(self::codigo($segredoB32, $p), $codigo)) {
                return $p;
            }
        }

        return null;
    }

    public static function uri(string $segredoB32, string $conta): string
    {
        return 'otpauth://totp/' . rawurlencode(self::ISSUER . ':' . $conta)
            . '?secret=' . $segredoB32 . '&issuer=' . rawurlencode(self::ISSUER)
            . '&algorithm=SHA1&digits=' . self::DIGITOS . '&period=' . self::PASSO;
    }

    // ── Segredo criptografado ──────────────────────────────────────────────────

    private static function chave(): string
    {
        $k = defined('APP_KEY') ? (string) APP_KEY : '';
        if ($k === '') {
            throw new RuntimeException('APP_KEY não configurada no .env');
        }

        return hash('sha256', 'aquaiot-2fa|' . $k, true);
    }

    public static function cifrar(string $texto): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($texto, 'aes-256-gcm', self::chave(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($c === false) {
            throw new RuntimeException('Falha ao proteger o segredo do 2FA');
        }

        return 'g1:' . base64_encode($iv . $tag . $c);
    }

    public static function decifrar(string $guardado): ?string
    {
        if (! str_starts_with($guardado, 'g1:')) {
            return null;
        }
        $raw = base64_decode(substr($guardado, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::chave(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        return $p === false ? null : $p;
    }

    // ── Códigos de recuperação ─────────────────────────────────────────────────

    /** @return array{0: list<string>, 1: string} [códigos em texto (mostrar uma vez), JSON com os hashes] */
    public static function novosCodigosRecuperacao(): array
    {
        $codigos = [];
        $hashes = [];
        for ($i = 0; $i < self::QTD_RECUPERACAO; $i++) {
            $c = strtolower(bin2hex(random_bytes(5)));
            $c = substr($c, 0, 5) . '-' . substr($c, 5, 5);
            $codigos[] = $c;
            $hashes[] = password_hash($c, PASSWORD_DEFAULT);
        }

        return [$codigos, json_encode($hashes)];
    }

    /**
     * Usa um código de recuperação. Devolve o JSON atualizado (sem o código usado) ou null se inválido.
     */
    public static function usarRecuperacao(?string $json, string $codigo): ?string
    {
        $codigo = strtolower(trim($codigo));
        if (! preg_match('/^[0-9a-f]{5}-?[0-9a-f]{5}$/', $codigo)) {
            return null;
        }
        if (strlen($codigo) === 10) {
            $codigo = substr($codigo, 0, 5) . '-' . substr($codigo, 5);
        }
        $hashes = json_decode((string) $json, true);
        if (! is_array($hashes)) {
            return null;
        }
        foreach ($hashes as $i => $h) {
            if (is_string($h) && password_verify($codigo, $h)) {
                unset($hashes[$i]);

                return json_encode(array_values($hashes));
            }
        }

        return null;
    }

    public static function restantes(?string $json): int
    {
        $h = json_decode((string) $json, true);

        return is_array($h) ? count($h) : 0;
    }

    /**
     * Confere um código (aplicativo ou recuperação) de um usuário com 2FA ativo e grava o uso.
     *
     * @return array{ok: bool, recuperacao?: bool, restantes?: int}
     */
    public static function conferirUsuario(PDO $pdo, int $id, string $codigo): array
    {
        self::ensureSchema($pdo);
        $st = $pdo->prepare('SELECT totp_segredo, totp_ativo, totp_recuperacao, totp_ultimo_passo FROM aq_clientes WHERE id = ?');
        $st->execute([$id]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (! $u || ! (int) $u['totp_ativo']) {
            return ['ok' => false];
        }
        $segredo = self::decifrar((string) $u['totp_segredo']);
        if ($segredo !== null) {
            $passo = self::verificar($segredo, $codigo, $u['totp_ultimo_passo'] !== null ? (int) $u['totp_ultimo_passo'] : null);
            if ($passo !== null) {
                $pdo->prepare('UPDATE aq_clientes SET totp_ultimo_passo = ? WHERE id = ?')->execute([$passo, $id]);

                return ['ok' => true, 'recuperacao' => false];
            }
        }
        $novo = self::usarRecuperacao($u['totp_recuperacao'], $codigo);
        if ($novo !== null) {
            $pdo->prepare('UPDATE aq_clientes SET totp_recuperacao = ? WHERE id = ?')->execute([$novo, $id]);

            return ['ok' => true, 'recuperacao' => true, 'restantes' => self::restantes($novo)];
        }

        return ['ok' => false];
    }
}
