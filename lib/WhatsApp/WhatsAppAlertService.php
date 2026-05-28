<?php

require_once __DIR__ . '/WhatsAppProviderFactory.php';

/**
 * Ponto de entrada do domínio para alertas via WhatsApp.
 * O cron/API deve usar esta classe — nunca instanciar a Z-API diretamente.
 */
final class WhatsAppAlertService
{
    private static ?bool $schemaWa = null;

    private static function colunasWhatsappPresentes(PDO $pdo): bool
    {
        if (self::$schemaWa !== null) {
            return self::$schemaWa;
        }
        try {
            $st = $pdo->query('SHOW COLUMNS FROM aq_clientes');
            $f  = [];
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $f[$row['Field']] = true;
            }
            self::$schemaWa = isset($f['alertas_whatsapp'], $f['telefone_whatsapp']);
        } catch (Throwable $e) {
            self::$schemaWa = false;
        }

        return self::$schemaWa;
    }

    /**
     * @param array{sistema_codigo?:int|string, tipo_alerta?:string, idempotency_key?:string} $contexto
     * @return array{
     *   enabled:bool,
     *   provider:string,
     *   skipped:bool,
     *   ok:int,
     *   falhas:int,
     *   results:list<array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}>
     * }
     */
    public static function enviarTexto(PDO $pdo, array $destinatariosE164, string $texto, array $contexto = []): array
    {
        $provider = WhatsAppProviderFactory::fromPdo($pdo);
        $name      = $provider->getName();

        if ($name === 'none') {
            return [
                'enabled'  => false,
                'provider' => $name,
                'skipped'  => true,
                'ok'       => 0,
                'falhas'   => 0,
                'results'  => [],
            ];
        }

        $lista = array_values(array_unique(array_filter(array_map('strval', $destinatariosE164))));
        if ($lista === []) {
            return [
                'enabled'  => true,
                'provider' => $name,
                'skipped'  => true,
                'ok'       => 0,
                'falhas'   => 0,
                'results'  => [],
            ];
        }

        $results = $provider->sendTextBroadcast($lista, $texto);
        $ok      = 0;
        $fail    = 0;
        foreach ($results as $r) {
            if (!empty($r['ok'])) {
                $ok++;
            } else {
                $fail++;
            }
        }

        return [
            'enabled'  => true,
            'provider' => $name,
            'skipped'  => false,
            'ok'       => $ok,
            'falhas'   => $fail,
            'results'  => $results,
        ];
    }

    /**
     * Telefones de clientes com opt-in e número preenchido (apenas dígitos normalizados).
     *
     * @param list<int> $clienteIds
     * @return list<string>
     */
    public static function telefonesOptIn(PDO $pdo, array $clienteIds): array
    {
        if (!self::colunasWhatsappPresentes($pdo)) {
            return [];
        }
        $clienteIds = array_values(array_unique(array_filter(array_map('intval', $clienteIds))));
        if ($clienteIds === []) {
            return [];
        }
        $place = implode(',', array_fill(0, count($clienteIds), '?'));
        $st    = $pdo->prepare("
            SELECT telefone_whatsapp
            FROM aq_clientes
            WHERE id IN ($place) AND ativo = 1 AND alertas_whatsapp = 1
              AND telefone_whatsapp IS NOT NULL AND TRIM(telefone_whatsapp) <> ''
        ");
        $st->execute($clienteIds);
        $out = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = preg_replace('/\D+/', '', (string)$row['telefone_whatsapp']);
            if ($d !== '') {
                $out[] = $d;
            }
        }

        return array_values(array_unique($out));
    }
}
