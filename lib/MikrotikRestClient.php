<?php
/**
 * AquaIOT — MikrotikRestClient
 * Acessa a RouterOS REST API (disponível no RouterOS v7.1+).
 *
 * Comunicação EXCLUSIVAMENTE via VPN (WireGuard/OpenVPN).
 * Apenas IPs RFC1918 são aceitos como host.
 *
 * Uso:
 *   $ros = new MikrotikRestClient($ip, $user, $pass, $port);
 *   $backup = $ros->backup();
 */

class MikrotikRestClient
{
    // Range de IPs permitidos (VPN)
    private const VPN_RANGES = ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];

    // Recursos coletados no backup — chave => path REST
    private const BACKUP_RESOURCES = [
        'resource'        => '/rest/system/resource',
        'identity'        => '/rest/system/identity',
        'interfaces'      => '/rest/interface',
        'ip_addresses'    => '/rest/ip/address',
        'ip_routes'       => '/rest/ip/route',
        'ip_dns'          => '/rest/ip/dns',
        'firewall_filter' => '/rest/ip/firewall/filter',
        'firewall_nat'    => '/rest/ip/firewall/nat',
        'firewall_mangle' => '/rest/ip/firewall/mangle',
        'snmp'            => '/rest/snmp',
        'ntp_client'      => '/rest/system/ntp/client',
        'scheduler'       => '/rest/system/scheduler',
        'scripts'         => '/rest/system/script',
        'wireguard'       => '/rest/interface/wireguard',
        'wireguard_peers' => '/rest/interface/wireguard/peers',
    ];

    private string $host;
    private string $user;
    private string $pass;
    private int    $port;
    private int    $timeout = 30; // segundos (backup coleta 15 recursos sequencialmente)

    public function __construct(string $host, string $user, string $pass, int $port = 80)
    {
        if (!$this->validarIpVpn($host)) {
            throw new \InvalidArgumentException("Host inválido: {$host}. Apenas IPs de VPN são permitidos.");
        }
        if (empty($user) || empty($pass)) {
            throw new \InvalidArgumentException('Usuário e senha RouterOS são obrigatórios.');
        }
        $this->host = $host;
        $this->user = $user;
        $this->pass = $pass;
        $this->port = $port > 0 ? $port : 80;
    }

    /**
     * Realiza backup completo coletando todos os recursos definidos.
     *
     * @return array [
     *   'coletado_em' => string,
     *   'versao_ros'  => string|null,
     *   'hostname'    => string|null,
     *   'recursos'    => array,   // dados por recurso
     *   'erros'       => array,   // erros por recurso (recursos acessíveis são incluídos; falhas registradas)
     * ]
     */
    public function backup(): array
    {
        $resultado = [
            'coletado_em' => date('Y-m-d H:i:s'),
            'versao_ros'  => null,
            'hostname'    => null,
            'recursos'    => [],
            'erros'       => [],
        ];

        foreach (self::BACKUP_RESOURCES as $chave => $path) {
            try {
                $data = $this->get($path);
                $resultado['recursos'][$chave] = $data;

                if ($chave === 'resource') {
                    $resultado['versao_ros'] = $data['version'] ?? null;
                }
                if ($chave === 'identity') {
                    $resultado['hostname'] = $data['name'] ?? null;
                }
            } catch (\Throwable $e) {
                $resultado['erros'][$chave] = $e->getMessage();
            }
        }

        return $resultado;
    }

    /**
     * Realiza GET em um endpoint da REST API.
     *
     * @throws \RuntimeException em caso de falha de rede, HTTP >= 400, ou JSON inválido
     */
    public function get(string $path): array|string
    {
        return $this->request('GET', $path);
    }

    /**
     * Realiza POST/PUT em um endpoint da REST API.
     *
     * @throws \RuntimeException
     */
    public function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, $body);
    }

    /**
     * Realiza PATCH em um endpoint (atualiza recurso existente).
     */
    public function patch(string $path, array $body = []): array
    {
        return $this->request('PATCH', $path, $body);
    }

    /**
     * Realiza DELETE em um endpoint.
     */
    public function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }

    /**
     * Testa a conexão fazendo GET em /rest/system/identity.
     * Retorna o hostname ou lança exceção.
     */
    public function testar(): string
    {
        $data = $this->get('/rest/system/identity');
        return $data['name'] ?? '(sem nome)';
    }

    // ── Helpers privados ─────────────────────────────────────────────────────

    private function request(string $method, string $path, array $body = []): array
    {
        // Usa HTTPS automaticamente para portas padrão de HTTPS (443, 8443)
        $scheme = in_array($this->port, [443, 8443], true) ? 'https' : 'http';
        $url = sprintf('%s://%s:%d%s', $scheme, $this->host, $this->port, $path);

        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Falha ao inicializar cURL.');
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERPWD        => $this->user . ':' . $this->pass,
            CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,  // segue redirecionamentos HTTP→HTTPS do RouterOS
            CURLOPT_MAXREDIRS      => 3,
        ];

        if (!empty($body)) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        }

        curl_setopt_array($ch, $opts);

        $respBody = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            // Traduz os erros mais comuns do cURL para mensagens amigáveis
            $msg = match(true) {
                str_contains($curlErr, 'timed out')          => "Timeout: o dispositivo não respondeu em {$this->timeout}s. Verifique se a VPN está ativa.",
                str_contains($curlErr, 'Connection refused') => "Conexão recusada na porta {$this->port}. Verifique se a REST API está habilitada no RouterOS.",
                str_contains($curlErr, 'No route to host')   => "Sem rota para o host {$this->host}. Verifique a conectividade VPN.",
                default                                       => "Erro de conexão: {$curlErr}",
            };
            throw new \RuntimeException($msg);
        }

        if ($httpCode === 404) {
            // Recurso não disponível neste firmware — retorna array vazio silenciosamente
            return [];
        }

        if ($httpCode === 401 || $httpCode === 403) {
            throw new \RuntimeException("Autenticação negada (HTTP {$httpCode}). Verifique usuário/senha do RouterOS.");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $detalhe = !empty($respBody) ? ' — ' . substr((string)$respBody, 0, 150) : '';
            throw new \RuntimeException("HTTP {$httpCode}{$detalhe}");
        }

        if (empty($respBody) || $respBody === 'null') {
            return [];
        }

        $data = json_decode((string)$respBody, true);
        if ($data === null) {
            throw new \RuntimeException('Resposta inválida do dispositivo (JSON malformado).');
        }

        return $data;
    }

    /**
     * Valida se o IP está dentro dos ranges RFC1918 (VPN).
     */
    private function validarIpVpn(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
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
}