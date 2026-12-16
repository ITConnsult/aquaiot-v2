<?php

declare(strict_types=1);

/**
 * Conta AquaIoT — exporta as contas do portal para a migração no Hidro (comando conta:importar-portal).
 *
 * Uso (só na linha de comando):
 *   php scripts/conta_aquaiot_exportar.php --saida=/caminho/contas.json [--ids=11,12]
 *
 * O arquivo traz hash da senha e segredo do 2FA: é criado com permissão 600 e deve ser apagado
 * logo depois da importação (o comando do Hidro apaga ao aplicar).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/lib/TwoFactor.php';

$opts = getopt('', ['saida:', 'ids::']);
$saida = (string) ($opts['saida'] ?? '');
if ($saida === '' || file_exists($saida)) {
    fwrite(STDERR, "Informe --saida com um arquivo que ainda não existe.\n");
    exit(1);
}
$ids = array_values(array_filter(array_map('intval', explode(',', (string) ($opts['ids'] ?? '')))));

$pdo = db();
TwoFactor::ensureSchema($pdo);
$sql = 'SELECT id, nome, email, senha_hash, admin, vendedor, ativo, totp_ativo, totp_segredo, totp_recuperacao, totp_ativado_em FROM aq_clientes';
if ($ids) {
    $sql .= ' WHERE id IN (' . implode(',', $ids) . ')';
}
$contas = [];
foreach ($pdo->query($sql . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $totp = null;
    if ((int) $r['totp_ativo']) {
        $segredo = TwoFactor::decifrar((string) $r['totp_segredo']);
        $rec = json_decode((string) $r['totp_recuperacao'], true);
        $totp = $segredo === null ? ['erro' => 'segredo ilegível'] : [
            'segredo'     => $segredo,
            'recuperacao' => is_array($rec) ? array_values(array_filter($rec, 'is_string')) : [],
            'ativado_em'  => $r['totp_ativado_em'],
        ];
    }
    $contas[] = [
        'id'         => (int) $r['id'],
        'nome'       => (string) $r['nome'],
        'email'      => strtolower(trim((string) $r['email'])),
        'senha_hash' => (string) $r['senha_hash'],
        'admin'      => (bool) (int) $r['admin'],
        'vendedor'   => (bool) (int) $r['vendedor'],
        'ativo'      => (bool) (int) $r['ativo'],
        'totp'       => $totp,
    ];
}

$old = umask(0077);
$ok = file_put_contents($saida, json_encode(['gerado_em' => date('c'), 'origem' => APP_URL, 'contas' => $contas], JSON_UNESCAPED_UNICODE));
umask($old);
if ($ok === false) {
    fwrite(STDERR, "Não foi possível gravar o arquivo.\n");
    exit(1);
}
chmod($saida, 0600);
$com2fa = count(array_filter($contas, fn ($c) => $c['totp'] !== null));
echo count($contas) . " conta(s) exportada(s) ({$com2fa} com 2FA).\n";
