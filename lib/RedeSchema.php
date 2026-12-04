<?php

declare(strict_types=1);

/**
 * A tabela rede_dispositivos tem a coluna cliente_id (dono do equipamento de rede)?
 * A migração é opcional: sem a coluna, alertas e permissões ignoram o "dono da rede".
 * Usada pelo cron de alertas (push e WhatsApp) e pela API.
 */
if (! function_exists('aquaiot_rede_dispositivo_tem_coluna_cliente_id')) {
    function aquaiot_rede_dispositivo_tem_coluna_cliente_id(PDO $pdo): bool
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            $cache = (bool) $pdo->query("SHOW COLUMNS FROM rede_dispositivos LIKE 'cliente_id'")->fetch();
        } catch (Throwable $e) {
            $cache = false; // tabela ainda não existe
        }

        return $cache;
    }
}

/** Minutos desde a última leitura da Monitron (data_update "dd/mm/aaaa hh:mm:ss", Brasília). null se inválido. */
if (! function_exists('aquaiot_monitron_minutos_desde')) {
    function aquaiot_monitron_minutos_desde(?string $dataUpdate): ?float
    {
        $dataUpdate = trim((string) $dataUpdate);
        if ($dataUpdate === '') {
            return null;
        }
        $tz = new DateTimeZone('America/Sao_Paulo');
        $d = DateTime::createFromFormat('d/m/Y H:i:s', $dataUpdate, $tz) ?: DateTime::createFromFormat('Y-m-d H:i:s', $dataUpdate, $tz);
        if (! $d) {
            return null;
        }

        return max(0.0, (time() - $d->getTimestamp()) / 60);
    }
}

/**
 * Online = a Monitron devolveu leitura E ela é recente. A Monitron guarda os últimos valores para
 * sempre, então um equipamento desligado há meses continuaria "online" sem olhar a data.
 * Limite: .env AQUAIOT_ONLINE_MAX_MIN (padrão 60 minutos).
 */
if (! function_exists('aquaiot_monitron_online')) {
    function aquaiot_monitron_online(bool $temLeitura, ?string $dataUpdate): bool
    {
        if (! $temLeitura) {
            return false;
        }
        $min = aquaiot_monitron_minutos_desde($dataUpdate);
        $max = (float) ($_ENV['AQUAIOT_ONLINE_MAX_MIN'] ?? 60);

        return $min !== null && $min <= ($max > 0 ? $max : 60);
    }
}
