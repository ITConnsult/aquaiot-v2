<?php

declare(strict_types=1);

/** Respostas JSON padronizadas da API v1 parceiros. */
class PartnerHttp
{
    public static function requestId(): string
    {
        static $id = null;
        if ($id === null) {
            $id = 'req_' . bin2hex(random_bytes(8));
        }

        return $id;
    }

    /** @param array<string,mixed> $data */
    public static function ok(array $data, int $http = 200): void
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Request-Id: ' . self::requestId());
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        $data['request_id'] = self::requestId();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /** @return never */
    public static function error(string $code, string $message, int $http = 400, ?array $extra = null): void
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Request-Id: ' . self::requestId());
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        $body = [
            'error' => [
                'code'       => $code,
                'message'    => $message,
                'request_id' => self::requestId(),
            ],
        ];
        if ($extra) {
            $body['error'] = array_merge($body['error'], $extra);
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
