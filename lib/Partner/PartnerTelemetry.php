<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/AlertasPolitica.php';

/**
 * Telemetria para API parceiros — reutiliza Monitron / DB sem sessão cliente.
 * @return array{ok:bool,http:int,data:array}
 */
class PartnerTelemetry
{
    public static function hardwareType(int $codigo): string
    {
        $st = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
        $st->execute([$codigo]);

        return (string) ($st->fetchColumn() ?: 'monitron');
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function status(int $codigo): array
    {
        $hw = self::hardwareType($codigo);
        if ($hw === 'mcx30' || $hw === 'mdr') {
            return self::statusMcx($codigo, $hw);
        }
        $r = monitron('GET', "/status/{$codigo}", [], monitron_token());
        if ($r['ok']) {
            $data = is_array($r['data']) ? $r['data'] : [];
            $data['_hardware'] = 'monitron';

            return ['ok' => true, 'http' => 200, 'data' => $data];
        }

        return ['ok' => false, 'http' => 502, 'data' => ['error' => 'Erro ao buscar status']];
    }

    /** @return array{ok:bool,http:int,data:array} */
    private static function statusMcx(int $codigo, string $hw): array
    {
        $stmt = db()->prepare("
            SELECT l.*, d.label_ai01, d.label_di01, d.label_di02, d.label_di03,
                   d.modo_di01, d.modo_di02, d.modo_di03, d.device_id,
                   d.ai01_reservatorio,
                   d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2, d.reservatorio_altura
            FROM mcx_leituras l
            JOIN mcx_dispositivos d ON d.device_id = l.device_id
            WHERE l.sistema_codigo = ?
            ORDER BY l.id DESC LIMIT 1
        ");
        $stmt->execute([$codigo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'http' => 404, 'data' => ['error' => 'Sem leituras disponíveis']];
        }
        $pct = null;
        if ($row['cal_valor1'] !== null && $row['cal_valor2'] !== null
            && $row['cal_altura1'] !== null && $row['cal_altura2'] !== null
            && $row['reservatorio_altura'] !== null
            && (float) $row['cal_valor2'] != (float) $row['cal_valor1']
            && (float) $row['reservatorio_altura'] > 0) {
            $altura = (float) $row['cal_altura1']
                + ((float) $row['ai01'] - (float) $row['cal_valor1'])
                * ((float) $row['cal_altura2'] - (float) $row['cal_altura1'])
                / ((float) $row['cal_valor2'] - (float) $row['cal_valor1']);
            $pct = round($altura / (float) $row['reservatorio_altura'] * 100, 1);
            $pct = max(0, min(100, $pct));
        }
        $isSup = ($row['ai01_reservatorio'] !== 'inferior');
        $staleMin = (int) ((time() - strtotime((string) $row['coletado_em'])) / 60);

        return [
            'ok'   => true,
            'http' => 200,
            'data' => [
                'status'      => 'OK',
                'data_update' => date('d/m/Y H:i:s', strtotime((string) $row['coletado_em'])),
                '_stale_min'  => $staleMin,
                '_hardware'   => $hw,
                '_device_id'  => $row['device_id'],
                'status_sistema' => [
                    'nivelPrcTanqueSuperior' => $isSup ? $pct : null,
                    'nivelPrcTanqueInferior' => !$isSup ? $pct : null,
                    'EntradaAnalogica1'      => $row['ai01'],
                    'entradasDigitais'       => '[' . (int) $row['di01'] . ',' . (int) $row['di02'] . ',' . (int) $row['di03'] . ']',
                ],
            ],
        ];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function nivel(int $codigo): array
    {
        $hw = self::hardwareType($codigo);
        if ($hw === 'mcx30' || $hw === 'mdr') {
            $st = self::statusMcx($codigo, $hw);

            return $st['ok']
                ? ['ok' => true, 'http' => 200, 'data' => ['ok' => true, 'nivel' => $st['data']['status_sistema'] ?? [], '_hardware' => $hw]]
                : $st;
        }
        $r = monitron('POST', '/nivel', ['codigo' => $codigo], monitron_token());

        return $r['ok']
            ? ['ok' => true, 'http' => 200, 'data' => is_array($r['data']) ? $r['data'] : []]
            : ['ok' => false, 'http' => 502, 'data' => ['error' => 'Erro ao buscar nível']];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function consumo(int $codigo, string $tipo = 'sup'): array
    {
        $tipo = $tipo === 'inf' ? 'inf' : 'sup';
        $hw   = self::hardwareType($codigo);
        if ($hw === 'mcx30' || $hw === 'mdr') {
            return ['ok' => false, 'http' => 501, 'data' => ['error' => 'Consumo Monitron não aplicável a MCX/MDR nesta versão; use consumo interno no portal']];
        }
        $ep = $tipo === 'inf' ? "/consumo/lerconsumoinf/{$codigo}" : "/consumo/lerconsumosup/{$codigo}";
        $r  = monitron('GET', $ep, [], monitron_token());

        return $r['ok']
            ? ['ok' => true, 'http' => 200, 'data' => is_array($r['data']) ? $r['data'] : []]
            : ['ok' => false, 'http' => 502, 'data' => ['error' => 'Erro ao buscar consumo']];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function eventos(int $codigo): array
    {
        $hw = self::hardwareType($codigo);
        if ($hw === 'mcx30' || $hw === 'mdr') {
            return ['ok' => true, 'http' => 200, 'data' => ['ok' => true, 'eventos' => [], '_hardware' => $hw]];
        }
        $r = monitron('GET', "/evento/{$codigo}", [], monitron_token());
        if ($r['ok']) {
            return ['ok' => true, 'http' => 200, 'data' => is_array($r['data']) ? $r['data'] : []];
        }

        return ['ok' => false, 'http' => 502, 'data' => ['error' => 'Erro ao buscar eventos']];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function dashboard(int $codigo): array
    {
        $hw = self::hardwareType($codigo);
        if ($hw === 'mcx30' || $hw === 'mdr') {
            return ['ok' => true, 'http' => 200, 'data' => ['ok' => true, 'alarmes' => [], '_hardware' => $hw]];
        }
        $r = monitron('GET', "/dashboard/{$codigo}", [], monitron_token());
        if (!$r['ok']) {
            // fallback common path
            $r = monitron('GET', "/status/{$codigo}", [], monitron_token());
        }

        return $r['ok']
            ? ['ok' => true, 'http' => 200, 'data' => is_array($r['data']) ? $r['data'] : []]
            : ['ok' => false, 'http' => 502, 'data' => ['error' => 'Erro ao buscar dashboard']];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function alertas(int $codigo): array
    {
        $stmt = db()->prepare('SELECT nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit FROM aq_alertas WHERE sistema_codigo = ?');
        $stmt->execute([$codigo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (function_exists('aquaiot_alertas_mescla_niveis_com_defaults')) {
            $row = aquaiot_alertas_mescla_niveis_com_defaults(db(), $row);
        }

        return ['ok' => true, 'http' => 200, 'data' => ['ok' => true] + $row];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function autonomia(int $codigo): array
    {
        $stmt = db()->prepare('SELECT capacidade_m3_sup, capacidade_m3_inf, consumo_diario_m3,
            autonomia_aviso_h, autonomia_critico_h FROM aq_alertas WHERE sistema_codigo = ?');
        $stmt->execute([$codigo]);
        $cfg = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $cap_sup = isset($cfg['capacidade_m3_sup']) ? (float) $cfg['capacidade_m3_sup'] : null;
        $cap_inf = isset($cfg['capacidade_m3_inf']) ? (float) $cfg['capacidade_m3_inf'] : null;
        $cons_est_dia = isset($cfg['consumo_diario_m3']) ? (float) $cfg['consumo_diario_m3'] : null;

        $stmt2 = db()->prepare(
            'SELECT AVG(consumo_hidrometro_m3) AS media_m3
             FROM aq_resumo_mensal
             WHERE sistema_codigo = ? AND consumo_hidrometro_m3 > 0
               AND competencia >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 3 MONTH), \'%Y-%m\')'
        );
        $stmt2->execute([$codigo]);
        $consumo_mes = (float) ($stmt2->fetchColumn() ?: 0);
        $consumo = $consumo_mes > 0 ? $consumo_mes : ($cons_est_dia !== null ? $cons_est_dia * 30 : 0);

        $st = self::status($codigo);
        $nivel_sup = null;
        $nivel_inf = null;
        if ($st['ok']) {
            $ss = $st['data']['status_sistema'] ?? [];
            $nivel_sup = isset($ss['nivelPrcTanqueSuperior']) ? (float) $ss['nivelPrcTanqueSuperior'] : null;
            $nivel_inf = isset($ss['nivelPrcTanqueInferior']) ? (float) $ss['nivelPrcTanqueInferior'] : null;
        }

        $vol_sup = ($cap_sup !== null && $nivel_sup !== null) ? $cap_sup * ($nivel_sup / 100) : null;
        $vol_inf = ($cap_inf !== null && $nivel_inf !== null) ? $cap_inf * ($nivel_inf / 100) : null;
        $vol_total = ($vol_sup ?? 0) + ($vol_inf ?? 0);
        $consumo_dia = $consumo > 0 ? $consumo / 30 : 0;
        $autonomia_h = $consumo_dia > 0 ? round($vol_total / $consumo_dia * 24, 1) : null;

        return [
            'ok'   => true,
            'http' => 200,
            'data' => [
                'ok'              => true,
                'capacidade_m3'   => ['superior' => $cap_sup, 'inferior' => $cap_inf],
                'nivel_pct'       => ['superior' => $nivel_sup, 'inferior' => $nivel_inf],
                'volume_m3'       => ['superior' => $vol_sup, 'inferior' => $vol_inf, 'total' => $vol_total],
                'consumo_mes_m3'  => $consumo ?: null,
                'autonomia_horas' => $autonomia_h,
            ],
        ];
    }

    /** Campos permitidos no PATCH /systems/{codigo}/config (aq_alertas). */
    public const CONFIG_PATCH_ALLOW = [
        'nivel_sup_warn',
        'nivel_sup_crit',
        'nivel_inf_warn',
        'nivel_inf_crit',
        'capacidade_m3_sup',
        'capacidade_m3_inf',
        'consumo_diario_m3',
        'autonomia_aviso_h',
        'autonomia_critico_h',
        'wan_offline_ativo',
        'wan_offline_duration_min',
    ];

    /** @return array{ok:bool,http:int,data:array} */
    public static function configGet(int $codigo): array
    {
        $hw = self::hardwareType($codigo);
        $stmt = db()->prepare('SELECT * FROM aq_alertas WHERE sistema_codigo = ? LIMIT 1');
        $stmt->execute([$codigo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (function_exists('aquaiot_alertas_mescla_niveis_com_defaults')) {
            $row = aquaiot_alertas_mescla_niveis_com_defaults(db(), $row);
        }
        $safe = [];
        foreach (self::CONFIG_PATCH_ALLOW as $k) {
            if (array_key_exists($k, $row)) {
                $safe[$k] = $row[$k];
            }
        }
        // defaults se não há linha
        $defaults = [
            'nivel_sup_warn' => 25, 'nivel_sup_crit' => 15,
            'nivel_inf_warn' => 25, 'nivel_inf_crit' => 15,
            'autonomia_aviso_h' => 12, 'autonomia_critico_h' => 6,
            'wan_offline_ativo' => 1, 'wan_offline_duration_min' => 10,
        ];
        foreach ($defaults as $k => $v) {
            if (!array_key_exists($k, $safe) || $safe[$k] === null) {
                $safe[$k] = $v;
            }
        }

        return [
            'ok'   => true,
            'http' => 200,
            'data' => [
                'ok'            => true,
                'sistema_codigo'=> $codigo,
                '_hardware'     => $hw,
                'patchable'     => self::CONFIG_PATCH_ALLOW,
                'config'        => $safe,
                'nota'          => 'PATCH só aceita campos em patchable (thresholds/autonomia/WAN). Sem escrita Monitron/I/O.',
            ],
        ];
    }

    /** @return array{ok:bool,http:int,data:array} */
    public static function ioConfigGet(int $codigo): array
    {
        $row = db()->query("SELECT token FROM aq_config WHERE chave = 'io_config' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $config = null;
        if ($row && !empty($row['token'])) {
            $dec = json_decode((string) $row['token'], true);
            $config = is_array($dec) ? $dec : null;
        }
        if ($config === null) {
            $config = [
                'entradas' => new stdClass(),
                'saidas'   => new stdClass(),
                '_default' => true,
            ];
        }

        return [
            'ok'   => true,
            'http' => 200,
            'data' => [
                'ok'             => true,
                'sistema_codigo' => $codigo,
                'config'         => $config,
                'nota'           => 'I/O labels são globais nesta versão; escrita via API parceiro não disponível.',
            ],
        ];
    }

    /**
     * PATCH seguro: só thresholds/autonomia/WAN em aq_alertas.
     *
     * @param array<string,mixed> $patch
     * @return array{ok:bool,http:int,data:array}
     */
    public static function configPatch(int $codigo, array $patch, array $parceiroMeta = []): array
    {
        $incoming = [];
        foreach (self::CONFIG_PATCH_ALLOW as $k) {
            if (array_key_exists($k, $patch)) {
                $incoming[$k] = $patch[$k];
            }
        }
        if ($incoming === []) {
            return [
                'ok'   => false,
                'http' => 400,
                'data' => [
                    'error'     => 'Nenhum campo permitido no body',
                    'patchable' => self::CONFIG_PATCH_ALLOW,
                ],
            ];
        }

        $cur = self::configGet($codigo);
        $cfg = $cur['data']['config'] ?? [];

        $intPct = static function ($v): int {
            return max(1, min(99, (int) $v));
        };
        $floatOrNull = static function ($v): ?float {
            if ($v === null || $v === '') {
                return null;
            }

            return max(0, (float) $v);
        };

        if (isset($incoming['nivel_sup_warn'])) {
            $cfg['nivel_sup_warn'] = $intPct($incoming['nivel_sup_warn']);
        }
        if (isset($incoming['nivel_sup_crit'])) {
            $cfg['nivel_sup_crit'] = $intPct($incoming['nivel_sup_crit']);
        }
        if (isset($incoming['nivel_inf_warn'])) {
            $cfg['nivel_inf_warn'] = $intPct($incoming['nivel_inf_warn']);
        }
        if (isset($incoming['nivel_inf_crit'])) {
            $cfg['nivel_inf_crit'] = $intPct($incoming['nivel_inf_crit']);
        }
        if ((int) $cfg['nivel_sup_crit'] >= (int) $cfg['nivel_sup_warn']) {
            return ['ok' => false, 'http' => 400, 'data' => ['error' => 'nivel_sup_crit deve ser < nivel_sup_warn']];
        }
        if ((int) $cfg['nivel_inf_crit'] >= (int) $cfg['nivel_inf_warn']) {
            return ['ok' => false, 'http' => 400, 'data' => ['error' => 'nivel_inf_crit deve ser < nivel_inf_warn']];
        }

        if (array_key_exists('capacidade_m3_sup', $incoming)) {
            $cfg['capacidade_m3_sup'] = $floatOrNull($incoming['capacidade_m3_sup']);
        }
        if (array_key_exists('capacidade_m3_inf', $incoming)) {
            $cfg['capacidade_m3_inf'] = $floatOrNull($incoming['capacidade_m3_inf']);
        }
        if (array_key_exists('consumo_diario_m3', $incoming)) {
            $cfg['consumo_diario_m3'] = $floatOrNull($incoming['consumo_diario_m3']);
        }
        if (isset($incoming['autonomia_aviso_h'])) {
            $cfg['autonomia_aviso_h'] = max(1, min(720, (int) $incoming['autonomia_aviso_h']));
        }
        if (isset($incoming['autonomia_critico_h'])) {
            $cfg['autonomia_critico_h'] = max(1, min(720, (int) $incoming['autonomia_critico_h']));
        }
        if (isset($incoming['wan_offline_ativo'])) {
            $cfg['wan_offline_ativo'] = empty($incoming['wan_offline_ativo']) ? 0 : 1;
        }
        if (isset($incoming['wan_offline_duration_min'])) {
            $cfg['wan_offline_duration_min'] = max(1, min(120, (int) $incoming['wan_offline_duration_min']));
        }

        db()->prepare("
            INSERT INTO aq_alertas
              (sistema_codigo, nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit,
               capacidade_m3_sup, capacidade_m3_inf, consumo_diario_m3,
               autonomia_aviso_h, autonomia_critico_h,
               wan_offline_ativo, wan_offline_duration_min)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
              nivel_sup_warn=VALUES(nivel_sup_warn), nivel_sup_crit=VALUES(nivel_sup_crit),
              nivel_inf_warn=VALUES(nivel_inf_warn), nivel_inf_crit=VALUES(nivel_inf_crit),
              capacidade_m3_sup=VALUES(capacidade_m3_sup), capacidade_m3_inf=VALUES(capacidade_m3_inf),
              consumo_diario_m3=VALUES(consumo_diario_m3),
              autonomia_aviso_h=VALUES(autonomia_aviso_h), autonomia_critico_h=VALUES(autonomia_critico_h),
              wan_offline_ativo=VALUES(wan_offline_ativo),
              wan_offline_duration_min=VALUES(wan_offline_duration_min),
              atualizado_em=NOW()
        ")->execute([
            $codigo,
            (int) $cfg['nivel_sup_warn'],
            (int) $cfg['nivel_sup_crit'],
            (int) $cfg['nivel_inf_warn'],
            (int) $cfg['nivel_inf_crit'],
            $cfg['capacidade_m3_sup'] ?? null,
            $cfg['capacidade_m3_inf'] ?? null,
            $cfg['consumo_diario_m3'] ?? null,
            (int) ($cfg['autonomia_aviso_h'] ?? 12),
            (int) ($cfg['autonomia_critico_h'] ?? 6),
            (int) ($cfg['wan_offline_ativo'] ?? 1),
            (int) ($cfg['wan_offline_duration_min'] ?? 10),
        ]);

        if (function_exists('audit_log')) {
            audit_log(
                [
                    'id'   => 0,
                    'nome' => 'partner:' . (string) ($parceiroMeta['slug'] ?? $parceiroMeta['id'] ?? 'unknown'),
                ],
                'partner_config_patch',
                'sistema',
                (string) $codigo,
                '',
                [
                    'parceiro_id' => $parceiroMeta['id'] ?? null,
                    'patch'       => $incoming,
                    'result'      => $cfg,
                ]
            );
        }

        return [
            'ok'   => true,
            'http' => 200,
            'data' => [
                'ok'             => true,
                'sistema_codigo' => $codigo,
                'updated'        => array_keys($incoming),
                'config'         => $cfg,
            ],
        ];
    }
}
