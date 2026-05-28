<?php

declare(strict_types=1);

function ig_token_encrypt(string $plain): string
{
    $key = hash('sha256', APP_KEY !== '' ? APP_KEY : 'aquaiot-ig-fallback', true);
    $iv  = random_bytes(16);
    $enc = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($enc === false) {
        throw new RuntimeException('Falha ao encriptar token');
    }

    return base64_encode($iv . $enc);
}

function ig_token_decrypt(?string $blob): ?string
{
    if ($blob === null || $blob === '') {
        return null;
    }
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 17) {
        return null;
    }
    $key = hash('sha256', APP_KEY !== '' ? APP_KEY : 'aquaiot-ig-fallback', true);
    $iv  = substr($raw, 0, 16);
    $enc = substr($raw, 16);
    $dec = openssl_decrypt($enc, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    return $dec === false ? null : $dec;
}
