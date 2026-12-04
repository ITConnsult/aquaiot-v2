<?php

declare(strict_types=1);

/**
 * F5.1 — White label branding do portal parceiro.
 */
class PartnerBranding
{
    public const UPLOAD_DIR = 'uploads/partners';
    public const MAX_BYTES = 512000; // 500 KB

    /** @var list<string> */
    public const ALLOWED_MIME = ['image/png', 'image/jpeg', 'image/webp'];

    public static function ensureSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            db()->exec("
                CREATE TABLE IF NOT EXISTS aq_parceiro_branding (
                  parceiro_id          INT UNSIGNED NOT NULL,
                  ativo                TINYINT(1)   NOT NULL DEFAULT 0,
                  nome_produto         VARCHAR(120) NULL,
                  logo_url             VARCHAR(512) NULL,
                  logo_login_url       VARCHAR(512) NULL,
                  favicon_url          VARCHAR(512) NULL,
                  cor_primaria         CHAR(7)      NULL,
                  cor_secundaria       CHAR(7)      NULL,
                  cor_fundo            CHAR(7)      NULL,
                  cor_texto            CHAR(7)      NULL,
                  tema                 ENUM('dark','light','auto') NOT NULL DEFAULT 'dark',
                  support_email        VARCHAR(160) NULL,
                  support_url          VARCHAR(255) NULL,
                  powered_by_aquaiot   TINYINT(1)   NOT NULL DEFAULT 1,
                  custom_domain        VARCHAR(255) NULL,
                  custom_domain_status ENUM('none','pending','active','error') NOT NULL DEFAULT 'none',
                  atualizado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  atualizado_por       INT UNSIGNED NULL,
                  PRIMARY KEY (parceiro_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            // ignore — tabela pode já existir com FK
        }
    }

    public static function defaults(): array
    {
        return [
            'ativo'              => 0,
            'nome_produto'       => null,
            'logo_url'           => null,
            'logo_login_url'     => null,
            'favicon_url'        => null,
            'cor_primaria'       => '#00b4ff',
            'cor_secundaria'     => '#005fa3',
            'cor_fundo'          => null,
            'cor_texto'          => null,
            'tema'               => 'dark',
            'support_email'      => null,
            'support_url'        => null,
            'powered_by_aquaiot' => 1,
        ];
    }

    /** @return array<string,mixed>|null row or null if none */
    public static function getByParceiroId(int $parceiroId): ?array
    {
        self::ensureSchema();
        if ($parceiroId <= 0) {
            return null;
        }
        $st = db()->prepare('SELECT * FROM aq_parceiro_branding WHERE parceiro_id = ? LIMIT 1');
        $st->execute([$parceiroId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Branding efectivo para UI (null se inactivo / inexistente). */
    public static function resolveForParceiroId(int $parceiroId): ?array
    {
        $row = self::getByParceiroId($parceiroId);
        if (!$row || !(int) ($row['ativo'] ?? 0)) {
            return null;
        }

        return self::publicView($row);
    }

    public static function resolveBySlug(string $slug): ?array
    {
        self::ensureSchema();
        $slug = strtolower(trim($slug));
        if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9_-]{1,62}$/', $slug)) {
            return null;
        }
        $st = db()->prepare('
            SELECT b.*, p.slug, p.nome AS parceiro_nome
            FROM aq_parceiro_branding b
            INNER JOIN aq_parceiros p ON p.id = b.parceiro_id
            WHERE p.slug = ? AND p.ativo = 1 AND b.ativo = 1
            LIMIT 1
        ');
        $st->execute([$slug]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return self::publicView($row);
    }

    /**
     * Branding do parceiro WL activo vinculado ao equipamento.
     * Se vários parceiros: vínculo mais antigo (concedido_em, id).
     */
    public static function resolveForSistema(int $sistemaCodigo): ?array
    {
        self::ensureSchema();
        if ($sistemaCodigo <= 0) {
            return null;
        }
        $st = db()->prepare('
            SELECT b.*, p.slug, p.nome AS parceiro_nome
            FROM aq_parceiro_sistemas ps
            INNER JOIN aq_parceiros p ON p.id = ps.parceiro_id AND p.ativo = 1
            INNER JOIN aq_parceiro_branding b ON b.parceiro_id = p.id AND b.ativo = 1
            WHERE ps.sistema_codigo = ?
              AND ps.ativo = 1
              AND ps.revogado_em IS NULL
            ORDER BY ps.concedido_em ASC, ps.id ASC
            LIMIT 1
        ');
        $st->execute([$sistemaCodigo]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return self::publicView($row);
    }

    /** Campos seguros para endpoint público / portal. */
    public static function publicView(array $row): array
    {
        $nome = trim((string) ($row['nome_produto'] ?? ''));
        if ($nome === '') {
            $nome = trim((string) ($row['parceiro_nome'] ?? 'Portal'));
        }

        return [
            'ativo'              => 1,
            'slug'               => $row['slug'] ?? null,
            'nome_produto'       => $nome,
            'logo_url'           => self::absolutizeUrl($row['logo_url'] ?? null),
            'logo_login_url'     => self::absolutizeUrl($row['logo_login_url'] ?? null)
                ?: self::absolutizeUrl($row['logo_url'] ?? null),
            'favicon_url'        => self::absolutizeUrl($row['favicon_url'] ?? null),
            'cor_primaria'       => self::sanitizeHex($row['cor_primaria'] ?? null) ?? '#00b4ff',
            'cor_secundaria'     => self::sanitizeHex($row['cor_secundaria'] ?? null) ?? '#005fa3',
            'cor_fundo'          => self::sanitizeHex($row['cor_fundo'] ?? null),
            'cor_texto'          => self::sanitizeHex($row['cor_texto'] ?? null),
            'tema'               => in_array(($row['tema'] ?? 'dark'), ['dark', 'light', 'auto'], true)
                ? $row['tema'] : 'dark',
            'support_email'      => $row['support_email'] ?: null,
            'support_url'        => self::sanitizeHttpsUrl($row['support_url'] ?? null),
            'powered_by_aquaiot' => (int) ($row['powered_by_aquaiot'] ?? 1) === 1 ? 1 : 0,
        ];
    }

    /** Vista admin (paths relativos preservados). */
    public static function adminView(?array $row): array
    {
        $d = self::defaults();
        if (!$row) {
            return $d;
        }

        return [
            'ativo'              => (int) ($row['ativo'] ?? 0),
            'nome_produto'       => $row['nome_produto'] ?? null,
            'logo_url'           => $row['logo_url'] ?? null,
            'logo_login_url'     => $row['logo_login_url'] ?? null,
            'favicon_url'        => $row['favicon_url'] ?? null,
            'logo_url_abs'       => self::absolutizeUrl($row['logo_url'] ?? null),
            'cor_primaria'       => self::sanitizeHex($row['cor_primaria'] ?? null) ?? $d['cor_primaria'],
            'cor_secundaria'     => self::sanitizeHex($row['cor_secundaria'] ?? null) ?? $d['cor_secundaria'],
            'cor_fundo'          => self::sanitizeHex($row['cor_fundo'] ?? null),
            'cor_texto'          => self::sanitizeHex($row['cor_texto'] ?? null),
            'tema'               => in_array(($row['tema'] ?? 'dark'), ['dark', 'light', 'auto'], true)
                ? $row['tema'] : 'dark',
            'support_email'      => $row['support_email'] ?? null,
            'support_url'        => $row['support_url'] ?? null,
            'powered_by_aquaiot' => (int) ($row['powered_by_aquaiot'] ?? 1) === 1 ? 1 : 0,
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{ok:bool,error?:string,branding?:array}
     */
    public static function save(int $parceiroId, array $input, ?int $userId): array
    {
        self::ensureSchema();
        if ($parceiroId <= 0) {
            return ['ok' => false, 'error' => 'parceiro_id inválido'];
        }
        $st = db()->prepare('SELECT id FROM aq_parceiros WHERE id = ?');
        $st->execute([$parceiroId]);
        if (!$st->fetchColumn()) {
            return ['ok' => false, 'error' => 'Parceiro não encontrado'];
        }

        $ativo = !empty($input['ativo']) ? 1 : 0;
        $nome = trim((string) ($input['nome_produto'] ?? ''));
        $nome = $nome !== '' ? mb_substr($nome, 0, 120) : null;

        $logoUrl = self::normalizeStoredUrl($input['logo_url'] ?? null);
        $logoLogin = self::normalizeStoredUrl($input['logo_login_url'] ?? null);
        $favicon = self::normalizeStoredUrl($input['favicon_url'] ?? null);

        $cPrim = self::sanitizeHex($input['cor_primaria'] ?? null);
        $cSec = self::sanitizeHex($input['cor_secundaria'] ?? null);
        $cFundo = self::sanitizeHex($input['cor_fundo'] ?? null);
        $cTxt = self::sanitizeHex($input['cor_texto'] ?? null);

        $tema = (string) ($input['tema'] ?? 'dark');
        if (!in_array($tema, ['dark', 'light', 'auto'], true)) {
            $tema = 'dark';
        }

        $supportEmail = trim((string) ($input['support_email'] ?? ''));
        $supportEmail = $supportEmail !== '' && filter_var($supportEmail, FILTER_VALIDATE_EMAIL)
            ? $supportEmail : null;
        $supportUrl = self::sanitizeHttpsUrl($input['support_url'] ?? null);
        $powered = array_key_exists('powered_by_aquaiot', $input)
            ? (!empty($input['powered_by_aquaiot']) ? 1 : 0)
            : 1;

        db()->prepare('
            INSERT INTO aq_parceiro_branding
              (parceiro_id, ativo, nome_produto, logo_url, logo_login_url, favicon_url,
               cor_primaria, cor_secundaria, cor_fundo, cor_texto, tema,
               support_email, support_url, powered_by_aquaiot, atualizado_por)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
              ativo=VALUES(ativo),
              nome_produto=VALUES(nome_produto),
              logo_url=VALUES(logo_url),
              logo_login_url=VALUES(logo_login_url),
              favicon_url=VALUES(favicon_url),
              cor_primaria=VALUES(cor_primaria),
              cor_secundaria=VALUES(cor_secundaria),
              cor_fundo=VALUES(cor_fundo),
              cor_texto=VALUES(cor_texto),
              tema=VALUES(tema),
              support_email=VALUES(support_email),
              support_url=VALUES(support_url),
              powered_by_aquaiot=VALUES(powered_by_aquaiot),
              atualizado_por=VALUES(atualizado_por)
        ')->execute([
            $parceiroId, $ativo, $nome, $logoUrl, $logoLogin, $favicon,
            $cPrim, $cSec, $cFundo, $cTxt, $tema,
            $supportEmail, $supportUrl, $powered, $userId,
        ]);

        return [
            'ok'       => true,
            'branding' => self::adminView(self::getByParceiroId($parceiroId)),
        ];
    }

    /**
     * Upload logo para uploads/partners/{id}/.
     * @return array{ok:bool,error?:string,logo_url?:string,logo_url_abs?:string}
     */
    public static function uploadLogo(int $parceiroId, array $file, string $field = 'logo'): array
    {
        self::ensureSchema();
        if ($parceiroId <= 0) {
            return ['ok' => false, 'error' => 'parceiro_id inválido'];
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Falha no upload'];
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'Logo demasiado grande (máx. 500 KB)'];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Ficheiro inválido'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $extMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            return ['ok' => false, 'error' => 'Use PNG, JPG ou WebP'];
        }

        $base = dirname(__DIR__, 2) . '/' . self::UPLOAD_DIR . '/' . $parceiroId;
        if (!is_dir($base) && !mkdir($base, 0755, true) && !is_dir($base)) {
            return ['ok' => false, 'error' => 'Não foi possível criar pasta de upload'];
        }
        // bloquear listagem
        $idx = $base . '/index.html';
        if (!is_file($idx)) {
            @file_put_contents($idx, '');
        }

        $fname = ($field === 'logo_login' ? 'logo-login' : 'logo') . '.' . $extMap[$mime];
        $dest = $base . '/' . $fname;
        if (!move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Falha ao gravar ficheiro'];
        }
        @chmod($dest, 0644);

        $rel = self::UPLOAD_DIR . '/' . $parceiroId . '/' . $fname;
        $col = $field === 'logo_login' ? 'logo_login_url' : 'logo_url';

        // upsert mínimo para guardar path
        $existing = self::getByParceiroId($parceiroId);
        if (!$existing) {
            db()->prepare('INSERT INTO aq_parceiro_branding (parceiro_id, ' . $col . ') VALUES (?,?)')
                ->execute([$parceiroId, $rel]);
        } else {
            db()->prepare("UPDATE aq_parceiro_branding SET {$col} = ? WHERE parceiro_id = ?")
                ->execute([$rel, $parceiroId]);
        }

        return [
            'ok'          => true,
            'logo_url'    => $rel,
            'logo_url_abs'=> self::absolutizeUrl($rel),
            'field'       => $col,
        ];
    }

    public static function sanitizeHex(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = strtoupper(trim((string) $v));
        if ($s[0] !== '#') {
            $s = '#' . $s;
        }
        if (!preg_match('/^#[0-9A-F]{6}$/', $s)) {
            return null;
        }

        return $s;
    }

    public static function sanitizeHttpsUrl(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));
        if ($s === '') {
            return null;
        }
        if (!preg_match('#^https://#i', $s)) {
            return null;
        }
        if (filter_var($s, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $s;
    }

    /** Aceita https://… ou path relativo uploads/partners/… */
    public static function normalizeStoredUrl(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));
        if ($s === '') {
            return null;
        }
        if (preg_match('#^https://#i', $s)) {
            return self::sanitizeHttpsUrl($s);
        }
        // path relativo seguro
        $s = ltrim(str_replace('\\', '/', $s), '/');
        if (str_contains($s, '..')) {
            return null;
        }
        if (preg_match('#^uploads/partners/\d+/[a-zA-Z0-9._-]+$#', $s)) {
            return $s;
        }

        return null;
    }

    public static function absolutizeUrl(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));
        if ($s === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $s)) {
            return $s;
        }
        $s = ltrim($s, '/');
        $base = '/aquaiot-v2';
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script !== '') {
            $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
            if (str_ends_with($dir, '/api')) {
                $dir = substr($dir, 0, -4);
            }
            if ($dir !== '' && $dir !== '/') {
                $base = $dir;
            }
        }

        return $base . '/' . $s;
    }
}
