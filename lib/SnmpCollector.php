<?php
/**
 * AquaIOT — SnmpCollector
 * Coleta métricas de roteadores MikroTik via SNMPv2c pela VPN.
 *
 * Comunicação EXCLUSIVAMENTE via VPN (WireGuard/OpenVPN).
 * Nunca expõe SNMP diretamente na internet.
 *
 * Uso:
 *   $col = new SnmpCollector($dispositivo);
 *   $metricas = $col->collect();
 */

class SnmpCollector
{
    // OIDs padrão MIB-II
    private const OID_UPTIME      = '1.3.6.1.2.1.1.3.0';
    private const OID_IF_DESCR    = '1.3.6.1.2.1.2.2.1.2';      // walk — mapa nome→índice
    private const OID_IF_STATUS   = '1.3.6.1.2.1.2.2.1.8.';     // + ifIndex
    private const OID_IF_HC_IN    = '1.3.6.1.2.1.31.1.1.1.6.';  // ifHCInOctets  64-bit
    private const OID_IF_HC_OUT   = '1.3.6.1.2.1.31.1.1.1.10.'; // ifHCOutOctets 64-bit

    // OIDs específicos MikroTik (enterprise 14988)
    private const OID_CPU         = '1.3.6.1.2.1.25.3.3.1.2.1'; // hrProcessorLoad
    private const OID_RAM_TOTAL   = '1.3.6.1.4.1.14988.1.1.1.1.1.4.1';
    private const OID_RAM_FREE    = '1.3.6.1.4.1.14988.1.1.1.1.1.5.1';
    private const OID_TEMPERATURA = '1.3.6.1.4.1.14988.1.1.3.10.0';
    private const OID_VOLTAGEM    = '1.3.6.1.4.1.14988.1.1.3.8.0';

    // Range de IPs permitidos para chamadas SNMP (VPN)
    private const VPN_RANGES = ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];

    private array  $dev;
    private string $ip;
    private string $community;
    private int    $port;
    private string $logFile = '/var/log/aquaiot_snmp_errors.log';

    public function __construct(array $dispositivo)
    {
        $this->dev       = $dispositivo;
        $this->ip        = $dispositivo['ip_vpn'];
        $this->community = $dispositivo['snmp_community'];
        $this->port      = (int)($dispositivo['snmp_port'] ?? 161);

        // Validação de segurança: bloqueia IPs fora das redes VPN permitidas
        if (!$this->validarIpVpn($this->ip)) {
            throw new \InvalidArgumentException("IP inválido para SNMP: {$this->ip}. Apenas IPs de VPN são permitidos.");
        }

        // Configura timeout global das chamadas SNMP PHP
        snmp_set_quick_print(true);
        snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
    }

    /**
     * Coleta todas as métricas disponíveis do dispositivo.
     * Retorna array associativo pronto para inserção em rede_metricas.
     */
    public function collect(): array
    {
        $metricas = [
            'wan_status'        => null,
            'uptime_segundos'   => null,
            'bytes_rx'          => null,
            'bytes_tx'          => null,
            'banda_rx_kbps'     => null, // calculado no coletor com o delta
            'banda_tx_kbps'     => null,
            'cpu_pct'           => null,
            'ram_livre_kb'      => null,
            'ram_total_kb'      => null,
            'temperatura'       => null,
            'voltagem'          => null,
            'latencia_ms'       => null,
            'perda_pacotes_pct' => null,
        ];

        // Uptime — retorna TimeTicks em centisegundos; convertemos para segundos
        $uptime = $this->snmpGet(self::OID_UPTIME);
        if ($uptime !== null) {
            $metricas['uptime_segundos'] = (int)((int)$uptime / 100);
        }

        // Interface WAN: resolve nome → ifIndex
        $ifIndex = $this->resolveIfIndex($this->dev['wan_interface'] ?? 'ether1');
        if ($ifIndex !== null) {
            $metricas['wan_status'] = $this->getWanStatus($ifIndex);
            $bytes = $this->getIfBytes($ifIndex);
            $metricas['bytes_rx'] = $bytes['rx'];
            $metricas['bytes_tx'] = $bytes['tx'];
        }

        // CPU (hrProcessorLoad) — valor 0–100
        $cpu = $this->snmpGet(self::OID_CPU);
        if ($cpu !== null) {
            $metricas['cpu_pct'] = max(0, min(100, (int)$cpu));
        }

        // RAM MikroTik (em KB)
        $ramTotal = $this->snmpGet(self::OID_RAM_TOTAL);
        $ramFree  = $this->snmpGet(self::OID_RAM_FREE);
        if ($ramTotal !== null) $metricas['ram_total_kb'] = (int)$ramTotal;
        if ($ramFree  !== null) $metricas['ram_livre_kb'] = (int)$ramFree;

        // Temperatura (MikroTik — valor em décimos de grau Celsius em alguns modelos,
        // em graus inteiros em outros; dividir por 10 se > 300)
        $temp = $this->snmpGet(self::OID_TEMPERATURA);
        if ($temp !== null) {
            $tempVal = (float)$temp;
            $metricas['temperatura'] = $tempVal > 300 ? round($tempVal / 10, 1) : $tempVal;
        }

        // Voltagem (MikroTik — valor em décimos de volt)
        $volt = $this->snmpGet(self::OID_VOLTAGEM);
        if ($volt !== null) {
            $metricas['voltagem'] = round((float)$volt / 10, 1);
        }

        // Ping pela VPN para medir latência
        $ping = $this->pingVpn($this->ip);
        $metricas['latencia_ms']      = $ping['latencia_ms'];
        $metricas['perda_pacotes_pct'] = $ping['perda_pct'];

        // Se não conseguiu ler wan_status via SNMP E ping também falhou,
        // o dispositivo está completamente inacessível (VPN/internet caiu).
        // Registra explicitamente como offline para não criar lacunas no histórico.
        if ($metricas['wan_status'] === null && $metricas['latencia_ms'] === null) {
            $metricas['wan_status'] = 0;
        }

        return $metricas;
    }

    /**
     * Resolve o nome de uma interface (ex: 'ether1') para o ifIndex numérico
     * via walk em ifDescr (1.3.6.1.2.1.2.2.1.2).
     * Retorna null se não encontrado.
     */
    public function resolveIfIndex(string $ifName): ?int
    {
        try {
            $resultado = @snmp2_walk(
                $this->ip,
                $this->community,
                self::OID_IF_DESCR,
                3_000_000, // timeout 3s em microssegundos
                1
            );
            if (!is_array($resultado)) return null;

            foreach ($resultado as $oid => $valor) {
                if (trim($valor, '"') === $ifName) {
                    // OID termina com .ifIndex — extrai o último número
                    $partes = explode('.', $oid);
                    return (int)end($partes);
                }
            }
        } catch (\Throwable $e) {
            $this->logErro("resolveIfIndex({$ifName}): " . $e->getMessage());
        }
        return null;
    }

    /**
     * Retorna o status operacional da interface WAN.
     * 1 = up, 0 = down, null = falha na consulta.
     */
    public function getWanStatus(int $ifIndex): ?int
    {
        $val = $this->snmpGet(self::OID_IF_STATUS . $ifIndex);
        if ($val === null) return null;
        return ((int)$val === 1) ? 1 : 0; // ifOperStatus: 1=up 2=down...
    }

    /**
     * Retorna bytes acumulados RX e TX da interface (contadores 64-bit).
     */
    public function getIfBytes(int $ifIndex): array
    {
        return [
            'rx' => $this->snmpGetInt(self::OID_IF_HC_IN  . $ifIndex),
            'tx' => $this->snmpGetInt(self::OID_IF_HC_OUT . $ifIndex),
        ];
    }

    /**
     * Calcula banda em Kbps a partir do delta de bytes acumulados.
     *
     * @param int $bytesAtual    Leitura atual do contador
     * @param int $bytesAnterior Leitura anterior
     * @param int $intervaloSeg  Segundos entre as leituras
     */
    public function calcBandwidth(int $bytesAtual, int $bytesAnterior, int $intervaloSeg): float
    {
        if ($intervaloSeg <= 0) return 0.0;

        $delta = $bytesAtual - $bytesAnterior;

        // Se delta negativo = contador foi zerado (reset do dispositivo); ignora
        if ($delta < 0) return 0.0;

        // bytes/s → Kbps: (delta * 8) / 1000 / segundos
        return round(($delta * 8) / 1000 / $intervaloSeg, 2);
    }

    /**
     * Executa ping ICMP via exec() para medir latência e perda de pacotes.
     * O IP já foi validado como VPN no construtor — uso seguro do exec().
     *
     * @return array ['latencia_ms' => float|null, 'perda_pct' => float]
     */
    public function pingVpn(string $ip): array
    {
        $resultado = ['latencia_ms' => null, 'perda_pct' => 100.0];

        // Dupla validação — garantia mesmo se chamado diretamente
        if (!$this->validarIpVpn($ip)) {
            $this->logErro("pingVpn: IP bloqueado por segurança: {$ip}");
            return $resultado;
        }

        $ipSeguro = escapeshellarg($ip);
        $output   = [];

        // -c 3: 3 pacotes | -W 2: timeout 2s | -q: apenas resumo
        @exec("ping -c 3 -W 2 -q {$ipSeguro} 2>/dev/null", $output, $exitCode);

        $saida = implode("\n", $output);

        // Extrai perda de pacotes: "1 packets transmitted, 1 received, 0% packet loss"
        if (preg_match('/(\d+(?:\.\d+)?)%\s+packet\s+loss/i', $saida, $m)) {
            $resultado['perda_pct'] = (float)$m[1];
        }

        // Extrai latência média: "rtt min/avg/max/mdev = 1.234/2.345/3.456/0.123 ms"
        if (preg_match('/=\s*[\d.]+\/([\d.]+)\/[\d.]+\/[\d.]+\s+ms/i', $saida, $m)) {
            $resultado['latencia_ms'] = (float)$m[1];
        }

        return $resultado;
    }

    // ── Helpers privados ────────────────────────────────────────────────────

    /**
     * Executa snmp2_get e retorna o valor como string ou null em caso de falha.
     */
    private function snmpGet(string $oid): ?string
    {
        try {
            $val = @snmp2_get(
                $this->ip,
                $this->community,
                $oid,
                3_000_000, // timeout 3s
                1
            );
            return ($val !== false && $val !== '') ? trim($val, '"') : null;
        } catch (\Throwable $e) {
            $this->logErro("snmpGet({$oid}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * snmpGet retornando int ou null.
     */
    private function snmpGetInt(string $oid): ?int
    {
        $val = $this->snmpGet($oid);
        return ($val !== null) ? (int)$val : null;
    }

    /**
     * Valida se o IP está dentro dos ranges de VPN permitidos.
     * Aceita apenas RFC1918 + intervalos de VPN comuns (10/8, 172.16/12, 192.168/16).
     */
    private function validarIpVpn(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        $ipLong = ip2long($ip);
        if ($ipLong === false) return false;

        foreach (self::VPN_RANGES as $cidr) {
            [$rede, $bits] = explode('/', $cidr);
            $mascara = ~((1 << (32 - (int)$bits)) - 1);
            if (($ipLong & $mascara) === (ip2long($rede) & $mascara)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Registra erros SNMP em arquivo separado (nunca expõe no browser).
     */
    private function logErro(string $msg): void
    {
        $linha = '[' . date('Y-m-d H:i:s') . '] [disp=' . ($this->dev['id'] ?? '?') . '] ' . $msg . PHP_EOL;
        @file_put_contents($this->logFile, $linha, FILE_APPEND | LOCK_EX);
    }
}