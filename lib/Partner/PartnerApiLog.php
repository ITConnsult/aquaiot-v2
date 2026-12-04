<?php

declare(strict_types=1);

class PartnerApiLog
{
    public static function write(
        int $parceiroId,
        ?int $apiKeyId,
        string $method,
        string $path,
        ?int $sistemaCodigo,
        ?string $acao,
        int $httpStatus,
        ?int $latenciaMs,
        ?string $erroCodigo = null
    ): void {
        try {
            db()->prepare("
                INSERT INTO aq_parceiro_api_log
                  (parceiro_id, api_key_id, metodo, path, sistema_codigo, acao, http_status, latencia_ms, ip, user_agent, request_id, erro_codigo)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([
                $parceiroId,
                $apiKeyId,
                substr($method, 0, 8),
                substr($path, 0, 255),
                $sistemaCodigo,
                $acao,
                $httpStatus,
                $latenciaMs,
                substr(PartnerAuth::clientIp(), 0, 45),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                PartnerHttp::requestId(),
                $erroCodigo,
            ]);
        } catch (Throwable $e) {
            error_log('[PartnerApiLog] ' . $e->getMessage());
        }
    }
}
