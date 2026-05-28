<?php

/**
 * Contrato único de envio WhatsApp (Z-API agora, Cloud API depois).
 */
interface WhatsAppProviderInterface
{
    /** Identificador estável: none | zapi | meta */
    public function getName(): string;

    /**
     * Envia texto simples para vários destinatários (um request por número na Z-API).
     *
     * @param list<string> $phonesE164 Apenas dígitos, com DDI (ex.: 5511999999999)
     * @return list<array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}>
     */
    public function sendTextBroadcast(array $phonesE164, string $message): array;

    /**
     * Uma imagem (URL https ou data URI) para um número.
     *
     * @return array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}
     */
    public function sendImageTo(string $phoneE164, string $imageUrlOrDataUri, ?string $caption): array;

    /**
     * Um documento (URL https ou data URI) para um número; extensão sem ponto (ex.: pdf).
     *
     * @return array{phone:string, ok:bool, http_code:?int, error:?string, message_id:?string}
     */
    public function sendDocumentTo(string $phoneE164, string $documentUrlOrDataUri, string $fileName, string $extensionNoDot, ?string $caption): array;
}
