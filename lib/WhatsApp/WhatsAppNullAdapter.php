<?php

require_once __DIR__ . '/WhatsAppProviderInterface.php';

/** Provider desligado ou credenciais incompletas — não chama rede. */
final class WhatsAppNullAdapter implements WhatsAppProviderInterface
{
    public function __construct(private string $reason = 'none')
    {
    }

    public function getName(): string
    {
        return 'none';
    }

    public function sendTextBroadcast(array $phonesE164, string $message): array
    {
        $out = [];
        foreach ($phonesE164 as $p) {
            $out[] = [
                'phone'      => $p,
                'ok'         => false,
                'http_code'  => null,
                'error'      => $this->reason,
                'message_id' => null,
            ];
        }

        return $out;
    }

    public function sendImageTo(string $phoneE164, string $imageUrlOrDataUri, ?string $caption): array
    {
        return [
            'phone'      => $phoneE164,
            'ok'         => false,
            'http_code'  => null,
            'error'      => $this->reason,
            'message_id' => null,
        ];
    }

    public function sendDocumentTo(string $phoneE164, string $documentUrlOrDataUri, string $fileName, string $extensionNoDot, ?string $caption): array
    {
        return [
            'phone'      => $phoneE164,
            'ok'         => false,
            'http_code'  => null,
            'error'      => $this->reason,
            'message_id' => null,
        ];
    }
}
