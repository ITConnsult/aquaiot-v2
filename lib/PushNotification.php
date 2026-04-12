<?php
/**
 * AquaIOT — PushNotification
 * Envia Web Push Notifications usando VAPID + minishlink/web-push.
 *
 * Uso:
 *   PushNotification::enviar($clienteId, 'Título', 'Mensagem', '/url');
 *   PushNotification::enviarParaSistema($sistemaCodigo, 'Título', 'Mensagem');
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class PushNotification
{
    private static function webPush(): WebPush
    {
        return new WebPush([
            'VAPID' => [
                'subject'    => 'mailto:' . MAIL_FROM,
                'publicKey'  => VAPID_PUBLIC_KEY,
                'privateKey' => VAPID_PRIVATE_KEY,
            ],
        ]);
    }

    /**
     * Envia notificação para todos os dispositivos de um cliente.
     *
     * @param int    $clienteId
     * @param string $titulo
     * @param string $mensagem
     * @param string $url       URL a abrir ao clicar
     * @param bool   $urgente   Se true, a notificação não fecha automaticamente
     * @return array ['enviados' => int, 'falhas' => int]
     */
    /**
     * @param int|null $excluirSistemaCodigo Se informado, ignora subscriptions que já têm
     *                                       sistema_codigo = este valor (evita duplicata com enviarParaSistema)
     */
    public static function enviarParaCliente(int $clienteId, string $titulo, string $mensagem, string $url = '/aquaiot-v2/dashboard.php', bool $urgente = false, ?int $excluirSistemaCodigo = null): array
    {
        if ($excluirSistemaCodigo !== null) {
            $subs = db()->prepare('SELECT * FROM aq_push_subscriptions WHERE cliente_id = ? AND (sistema_codigo IS NULL OR sistema_codigo != ?)');
            $subs->execute([$clienteId, $excluirSistemaCodigo]);
        } else {
            $subs = db()->prepare('SELECT * FROM aq_push_subscriptions WHERE cliente_id = ?');
            $subs->execute([$clienteId]);
        }
        $lista = $subs->fetchAll(PDO::FETCH_ASSOC);

        if (empty($lista)) return ['enviados' => 0, 'falhas' => 0];

        return self::enviarParaLista($lista, $titulo, $mensagem, $url, $urgente);
    }

    /**
     * Envia notificação para todos os clientes com acesso a um sistema.
     */
    public static function enviarParaSistema(int $sistemaCodigo, string $titulo, string $mensagem, string $url = '/aquaiot-v2/dashboard.php', bool $urgente = false): array
    {
        // Busca subscriptions via permissão (cliente tem acesso ao sistema)
        // OU subscrição direta ao sistema (admin subscreveu com sistema_codigo gravado)
        $subs = db()->prepare('
            SELECT DISTINCT ps.*
            FROM aq_push_subscriptions ps
            LEFT JOIN aq_permissoes p ON p.cliente_id = ps.cliente_id
            WHERE p.sistema_codigo = ?
               OR ps.sistema_codigo = ?
        ');
        $subs->execute([$sistemaCodigo, $sistemaCodigo]);
        $lista = $subs->fetchAll(PDO::FETCH_ASSOC);

        if (empty($lista)) return ['enviados' => 0, 'falhas' => 0];

        return self::enviarParaLista($lista, $titulo, $mensagem, $url, $urgente);
    }

    /**
     * Envia para uma lista de subscriptions (rows da aq_push_subscriptions).
     */
    private static function enviarParaLista(array $lista, string $titulo, string $mensagem, string $url, bool $urgente): array
    {
        $webPush = self::webPush();
        $payload = json_encode([
            'title'   => $titulo,
            'body'    => $mensagem,
            'url'     => $url,
            'urgente' => $urgente,
            'tag'     => 'aquaiot-' . time(),
        ], JSON_UNESCAPED_UNICODE);

        $enviados = 0;
        $falhas   = 0;
        $expiradas = [];

        foreach ($lista as $row) {
            try {
                $sub = Subscription::create([
                    'endpoint'        => $row['endpoint'],
                    'contentEncoding' => 'aesgcm',
                    'keys'            => [
                        'p256dh' => $row['p256dh'],
                        'auth'   => $row['auth_key'],
                    ],
                ]);

                $report = $webPush->sendOneNotification($sub, $payload);

                if ($report->isSuccess()) {
                    $enviados++;
                    db()->prepare('UPDATE aq_push_subscriptions SET ultimo_uso = NOW() WHERE id = ?')
                        ->execute([$row['id']]);
                } else {
                    // Subscription expirada/inválida — remove
                    $falhas++;
                    if ($report->isSubscriptionExpired()) {
                        $expiradas[] = $row['id'];
                    }
                }
            } catch (\Throwable $e) {
                $falhas++;
            }
        }

        // Remove subscriptions inválidas
        if (!empty($expiradas)) {
            $in = implode(',', array_map('intval', $expiradas));
            db()->exec("DELETE FROM aq_push_subscriptions WHERE id IN ($in)");
        }

        return ['enviados' => $enviados, 'falhas' => $falhas];
    }
}