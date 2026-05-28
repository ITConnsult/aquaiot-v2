<?php

require_once __DIR__ . '/WhatsAppProviderInterface.php';

/**
 * Z-API — texto, imagem e documento (POST .../send-text, send-image, send-document/{ext}).
 *
 * @see https://developer.z-api.io/message/send-message-text
 * @see https://developer.z-api.io/message/send-message-image
 * @see https://developer.z-api.io/message/send-message-document
 */
final class WhatsAppZApiAdapter implements WhatsAppProviderInterface
{
    private const MAX_MESSAGE_CHARS = 4000;

    public function __construct(
        private string $baseUrl,
        private string $instanceId,
        private string $instanceToken,
        private string $clientToken,
        private int $timeoutSec = 12
    ) {
    }

    public function getName(): string
    {
        return 'zapi';
    }

    private function urlFor(string $endpointSuffix): string
    {
        return sprintf(
            '%s/instances/%s/token/%s/%s',
            rtrim($this->baseUrl, '/'),
            rawurlencode($this->instanceId),
            rawurlencode($this->instanceToken),
            ltrim($endpointSuffix, '/')
        );
    }

    public function sendTextBroadcast(array $phonesE164, string $message): array
    {
        $body = mb_substr($message, 0, self::MAX_MESSAGE_CHARS);
        $results = [];
        foreach ($phonesE164 as $raw) {
            $phone = preg_replace('/\D+/', '', (string)$raw) ?? '';
            if ($phone === '') {
                $results[] = [
                    'phone'      => (string)$raw,
                    'ok'         => false,
                    'http_code'  => null,
                    'error'      => 'invalid_phone',
                    'message_id' => null,
                ];
                continue;
            }
            $results[] = $this->postZapiJson(
                $this->urlFor('send-text'),
                ['phone' => $phone, 'message' => $body],
                $this->timeoutSec
            );
            usleep(80000);
        }

        return $results;
    }

    public function sendImageTo(string $phoneE164, string $imageUrlOrDataUri, ?string $caption): array
    {
        $phone = preg_replace('/\D+/', '', $phoneE164) ?? '';
        if ($phone === '') {
            return [
                'phone'      => $phoneE164,
                'ok'         => false,
                'http_code'  => null,
                'error'      => 'invalid_phone',
                'message_id' => null,
            ];
        }
        $payload = [
            'phone'    => $phone,
            'image'    => $imageUrlOrDataUri,
            'viewOnce' => false,
        ];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
        }

        return $this->postZapiJson($this->urlFor('send-image'), $payload, max($this->timeoutSec, 45));
    }

    public function sendDocumentTo(string $phoneE164, string $documentUrlOrDataUri, string $fileName, string $extensionNoDot, ?string $caption): array
    {
        $phone = preg_replace('/\D+/', '', $phoneE164) ?? '';
        if ($phone === '') {
            return [
                'phone'      => $phoneE164,
                'ok'         => false,
                'http_code'  => null,
                'error'      => 'invalid_phone',
                'message_id' => null,
            ];
        }
        $ext = strtolower(preg_replace('/[^a-z0-9]/', '', $extensionNoDot) ?? '');
        if ($ext === '') {
            return [
                'phone'      => $phone,
                'ok'         => false,
                'http_code'  => null,
                'error'      => 'invalid_extension',
                'message_id' => null,
            ];
        }
        $payload = [
            'phone'    => $phone,
            'document' => $documentUrlOrDataUri,
            'fileName' => mb_substr($fileName, 0, 240),
        ];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
        }

        return $this->postZapiJson($this->urlFor('send-document/' . $ext), $payload, max($this->timeoutSec, 60));
    }

    /**
     * @return array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}
     */
    private function postZapiJson(string $url, array $payload, int $timeoutSec): array
    {
        $phone = isset($payload['phone']) && is_string($payload['phone']) ? $payload['phone'] : '';
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return [
                'phone'      => $phone,
                'ok'         => false,
                'http_code'  => null,
                'error'      => 'json_encode_failed',
                'message_id' => null,
            ];
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($this->clientToken !== '') {
            $headers[] = 'Client-Token: ' . $this->clientToken;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            return [
                'phone'      => $phone,
                'ok'         => false,
                'http_code'  => $code ?: null,
                'error'      => $cerr !== '' ? 'curl:' . $cerr : 'curl_empty',
                'message_id' => null,
            ];
        }

        return $this->decodeZapiSendResponse($phone, (string)$resp, $code);
    }

    /**
     * @return array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}
     */
    private function decodeZapiSendResponse(string $phone, string $resp, int $code): array
    {
        $decoded = json_decode($resp, true);

        $flat = is_array($decoded) ? $decoded : [];
        foreach (['data', 'result', 'response'] as $wrap) {
            if (isset($flat[$wrap]) && is_array($flat[$wrap])) {
                $flat = array_merge($flat, $flat[$wrap]);
            }
        }

        $msgId = null;
        if ($flat !== []) {
            foreach (['messageId', 'id', 'zaapId', 'zaapid'] as $k) {
                if (!array_key_exists($k, $flat)) {
                    continue;
                }
                $v = $flat[$k];
                if ($v === null || $v === '') {
                    continue;
                }
                if (is_string($v) || is_int($v)) {
                    $msgId = (string)$v;
                    break;
                }
            }
        }

        $bodyError = null;
        if ($flat !== []) {
            foreach (['error', 'errors'] as $k) {
                $v = $flat[$k] ?? null;
                if ($v === null || $v === false || $v === '') {
                    continue;
                }
                if (is_string($v)) {
                    $bodyError = mb_substr(trim($v), 0, 300);
                    break;
                }
                if (is_array($v)) {
                    $bodyError = mb_substr(json_encode($v, JSON_UNESCAPED_UNICODE) ?: '', 0, 300);
                    break;
                }
            }
        }

        $httpOk       = $code >= 200 && $code < 300;
        $hasSuccessId = $msgId !== null && $msgId !== '';

        $ok = false;
        if ($httpOk && $bodyError === null) {
            if (is_array($decoded) && $hasSuccessId) {
                $ok = true;
            }
        }

        $errDetail = null;
        if ($ok) {
            // nada
        } elseif ($bodyError !== null) {
            $errDetail = $bodyError;
        } elseif ($httpOk) {
            if (!is_array($decoded)) {
                $trim = trim($resp);
                $errDetail = $trim === ''
                    ? 'http_' . $code . ':corpo_vazio'
                    : 'http_' . $code . ':resposta_nao_json=' . mb_substr(preg_replace('/\s+/', ' ', $trim), 0, 280);
            } else {
                $errDetail = 'http_' . $code . ':zapi_sem_messageId_zaapId_resposta=' . mb_substr(preg_replace('/\s+/', ' ', $resp), 0, 280);
            }
        } else {
            if (is_array($decoded)) {
                foreach (['error', 'message', 'text', 'msg'] as $k) {
                    if (!empty($decoded[$k]) && is_string($decoded[$k])) {
                        $errDetail = mb_substr(trim($decoded[$k]), 0, 300);
                        break;
                    }
                }
            }
            if ($errDetail === null || $errDetail === '') {
                $errDetail = mb_substr(preg_replace('/\s+/', ' ', $resp), 0, 200);
            }
            $errDetail = 'http_' . $code . ':' . $errDetail;
        }

        return [
            'phone'      => $phone,
            'ok'         => $ok,
            'http_code'  => $code,
            'error'      => $ok ? null : $errDetail,
            'message_id' => $msgId,
        ];
    }
}
