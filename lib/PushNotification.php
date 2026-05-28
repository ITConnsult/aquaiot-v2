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

use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotification
{
    /** @var callable(string):void|null */
    private static $cronPushDebugLog = null;

    /** @var int[] */
    private static $cronPushDebugSistemaCodigos = [];

    /**
     * Ativado pelo cron_alertas quando AQ_DEBUG_PUSH_SISTEMAS (ex.: "431") está definido.
     * Regista contagem de subscrições e resultado por endpoint (host apenas).
     */
    public static function enableCronPushDebug(callable $log, array $sistemaCodigos): void
    {
        self::$cronPushDebugLog            = $log;
        self::$cronPushDebugSistemaCodigos = array_values(array_unique(array_filter(array_map('intval', $sistemaCodigos))));
    }

    public static function disableCronPushDebug(): void
    {
        self::$cronPushDebugLog            = null;
        self::$cronPushDebugSistemaCodigos = [];
    }

    private static function cronPushDebugSistema(int $codigo): bool
    {
        return self::$cronPushDebugLog !== null
            && in_array($codigo, self::$cronPushDebugSistemaCodigos, true);
    }

    private static function cronPushDebugLine(string $line): void
    {
        if (self::$cronPushDebugLog !== null) {
            (self::$cronPushDebugLog)($line);
        }
    }

    private static function endpointDebugHost(string $endpoint): string
    {
        $host = parse_url($endpoint, PHP_URL_HOST);

        return ($host !== false && $host !== null && $host !== '') ? (string) $host : '(sem host)';
    }

    private static function webPush(): WebPush
    {
        // Timeout curto no cliente HTTP. enviarParaLista usa flushPooled (concorrência 16)
        // em vez de sendOneNotification em série — evita vários minutos sem "← fim sistema".
        return new WebPush([
            'VAPID' => [
                'subject'    => 'mailto:' . MAIL_FROM,
                'publicKey'  => VAPID_PUBLIC_KEY,
                'privateKey' => VAPID_PRIVATE_KEY,
            ],
        ], [
            'batchSize'          => 500,
            'requestConcurrency' => 16,
        ], 12, ['connect_timeout' => 4]);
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
    /**
     * @param string|null $webPushTag Tag estável (ex.: aqt-123-sup_critico) para substituir notificação anterior no mesmo dispositivo; null = único por envio.
     */
    public static function enviarParaCliente(int $clienteId, string $titulo, string $mensagem, string $url = '/aquaiot-v2/dashboard.php', bool $urgente = false, ?int $excluirSistemaCodigo = null, ?string $webPushTag = null): array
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

        return self::enviarParaLista($lista, $titulo, $mensagem, $url, $urgente, $webPushTag, null);
    }

    /**
     * Envia notificação para todos os clientes com acesso a um sistema.
     */
    public static function enviarParaSistema(int $sistemaCodigo, string $titulo, string $mensagem, string $url = '/aquaiot-v2/dashboard.php', bool $urgente = false, ?string $webPushTag = null): array
    {
        // Busca subscriptions via permissão (cliente tem acesso ao sistema)
        // OU subscrição direta ao sistema (admin subscreveu com sistema_codigo gravado)
        // Opcional: donos MikroTik (rede_dispositivos.cliente_id) — só se a migração existir na BD.
        $pdo       = db();
        $temRdCli  = aquaiot_rede_dispositivo_tem_coluna_cliente_id($pdo);
        $orDonoRede = $temRdCli
            ? ' OR EXISTS (
                    SELECT 1 FROM rede_dispositivos_sistemas rds
                    INNER JOIN rede_dispositivos rd ON rd.id = rds.dispositivo_id AND rd.ativo = 1
                    WHERE rds.sistema_codigo = ? AND rd.cliente_id = ps.cliente_id
                  )'
            : '';
        $subs = $pdo->prepare("
            SELECT DISTINCT ps.*
            FROM aq_push_subscriptions ps
            WHERE ps.sistema_codigo = ?
               OR EXISTS (
                    SELECT 1 FROM aq_permissoes p
                    WHERE p.cliente_id = ps.cliente_id AND p.sistema_codigo = ?
                  )
               {$orDonoRede}
        ");
        $params = $temRdCli
            ? [$sistemaCodigo, $sistemaCodigo, $sistemaCodigo]
            : [$sistemaCodigo, $sistemaCodigo];
        $subs->execute($params);
        $lista = $subs->fetchAll(PDO::FETCH_ASSOC);

        $dbg = self::cronPushDebugSistema($sistemaCodigo);
        if (empty($lista)) {
            if ($dbg) {
                self::cronPushDebugLine("  [push-debug] sistema {$sistemaCodigo}: enviarParaSistema título=" . mb_substr($titulo, 0, 80) . " subs=0 (sem linhas em aq_push_subscriptions para este envio)");
            }

            return ['enviados' => 0, 'falhas' => 0];
        }

        if ($dbg) {
            self::cronPushDebugLine("  [push-debug] sistema {$sistemaCodigo}: enviarParaSistema título=" . mb_substr($titulo, 0, 80) . " subs=" . count($lista));
        }

        return self::enviarParaLista($lista, $titulo, $mensagem, $url, $urgente, $webPushTag, $dbg ? $sistemaCodigo : null);
    }

    /**
     * Envia para uma lista de subscriptions (rows da aq_push_subscriptions).
     *
     * @param int|null $debugSistemaCodigo Se definido, regista detalhe no log do cron (enableCronPushDebug).
     */
    private static function enviarParaLista(array $lista, string $titulo, string $mensagem, string $url, bool $urgente, ?string $webPushTag = null, ?int $debugSistemaCodigo = null): array
    {
        $webPush = self::webPush();
        $tag     = ($webPushTag !== null && $webPushTag !== '')
            ? substr(preg_replace('/[^a-zA-Z0-9_.-]/', '-', $webPushTag), 0, 64)
            : ('aquaiot-' . time());
        $payload = json_encode([
            'title'   => $titulo,
            'body'    => $mensagem,
            'url'     => $url,
            'urgente' => $urgente,
            'tag'     => $tag,
        ], JSON_UNESCAPED_UNICODE);

        $enviados = 0;
        $falhas   = 0;
        $expiradas = [];
        /** @var array<string, array<string, mixed>> */
        $rowByEndpoint = [];
        $nQueued = 0;

        foreach ($lista as $row) {
            try {
                $ep = (string) $row['endpoint'];
                if ($ep === '' || isset($rowByEndpoint[$ep])) {
                    $falhas++;
                    if ($debugSistemaCodigo !== null && $ep !== '' && isset($rowByEndpoint[$ep])) {
                        self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: sub id={$row['id']} endpoint duplicado na lista — ignorado");
                    }

                    continue;
                }

                $sub = Subscription::create([
                    'endpoint'        => $row['endpoint'],
                    'contentEncoding' => 'aesgcm',
                    'keys'            => [
                        'p256dh' => $row['p256dh'],
                        'auth'   => $row['auth_key'],
                    ],
                ]);

                $webPush->queueNotification($sub, $payload);
                $rowByEndpoint[$ep] = $row;
                $nQueued++;
            } catch (\Throwable $e) {
                $falhas++;
                if ($debugSistemaCodigo !== null) {
                    $hid = self::endpointDebugHost((string) ($row['endpoint'] ?? ''));
                    self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: sub id={$row['id']} cliente_id={$row['cliente_id']} host={$hid} EXCEÇÃO " . mb_substr($e->getMessage(), 0, 200));
                }
            }
        }

        if ($nQueued > 0) {
            $handleReport = function (MessageSentReport $report) use (&$enviados, &$falhas, &$expiradas, &$rowByEndpoint, $debugSistemaCodigo): void {
                $endpoint = $report->getEndpoint();
                $row      = $rowByEndpoint[$endpoint] ?? null;
                if ($row === null) {
                    $falhas++;

                    return;
                }

                if ($report->isSuccess()) {
                    $enviados++;
                    db()->prepare('UPDATE aq_push_subscriptions SET ultimo_uso = NOW() WHERE id = ?')
                        ->execute([$row['id']]);
                    if ($debugSistemaCodigo !== null) {
                        $hid = self::endpointDebugHost((string) $row['endpoint']);
                        self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: sub id={$row['id']} cliente_id={$row['cliente_id']} host={$hid} OK");
                    }
                } else {
                    $falhas++;
                    if ($debugSistemaCodigo !== null) {
                        $hid = self::endpointDebugHost((string) $row['endpoint']);
                        $rsn = $report->getReason();
                        $st  = $report->getResponse() ? $report->getResponse()->getStatusCode() : '—';
                        $exp = $report->isSubscriptionExpired() ? ' expirada=sim' : ' expirada=não';
                        self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: sub id={$row['id']} cliente_id={$row['cliente_id']} host={$hid} FALHA http={$st}{$exp} motivo=" . mb_substr($rsn, 0, 200));
                    }
                    if ($report->isSubscriptionExpired()) {
                        $expiradas[] = $row['id'];
                    }
                }
            };

            try {
                $webPush->flushPooled($handleReport, null, 16);
            } catch (\Throwable $e) {
                if ($debugSistemaCodigo !== null) {
                    self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: flushPooled EXCEÇÃO " . mb_substr($e->getMessage(), 0, 200));
                }
            }
        }

        // Remove subscriptions inválidas
        if (!empty($expiradas)) {
            $in = implode(',', array_map('intval', $expiradas));
            db()->exec("DELETE FROM aq_push_subscriptions WHERE id IN ($in)");
        }

        if ($debugSistemaCodigo !== null) {
            self::cronPushDebugLine("  [push-debug] sistema {$debugSistemaCodigo}: resumo envio web_push enviados={$enviados} falhas={$falhas} removidas_expiradas=" . count($expiradas));
        }

        return ['enviados' => $enviados, 'falhas' => $falhas];
    }
}