<?php

declare(strict_types=1);

require_once __DIR__ . '/GoogleServiceAccountToken.php';

/**
 * Notifica Google Search Console após publicação de conteúdo.
 * Requer service account adicionada como proprietária no GSC.
 */
class GoogleSearchConsoleNotifier
{
    public static function enabled(): bool
    {
        $flag = strtolower(trim((string) ($_ENV['GSC_ENABLED'] ?? '1')));

        return ! in_array($flag, ['0', 'false', 'off', 'no'], true)
            && GoogleServiceAccountToken::isConfigured();
    }

    public static function siteUrl(): string
    {
        $custom = trim((string) ($_ENV['GSC_SITE_URL'] ?? ''));
        if (str_starts_with($custom, 'sc-domain:')) {
            return $custom; // propriedade do tipo Domínio: sem barra no fim
        }
        if ($custom !== '') {
            return rtrim($custom, '/') . '/';
        }

        return rtrim(APP_URL, '/') . '/';
    }

    public static function sitemapUrl(): string
    {
        $custom = trim((string) ($_ENV['GSC_SITEMAP_URL'] ?? ''));

        return $custom !== '' ? $custom : (rtrim(APP_URL, '/') . '/sitemap.xml');
    }

    /**
     * Reenvia sitemap + pede indexação da URL do artigo (Indexing API).
     *
     * @return array{ok:bool, configured:bool, sitemap?:array{ok:bool,code?:int,error?:string}, indexing?:array{ok:bool,code?:int,error?:string}}
     */
    public static function notifyBlogPublished(string $articleUrl): array
    {
        if (! self::enabled()) {
            return ['ok' => true, 'configured' => false];
        }

        $token = GoogleServiceAccountToken::getAccessToken([
            'https://www.googleapis.com/auth/webmasters',
            'https://www.googleapis.com/auth/indexing',
        ]);
        if ($token === null) {
            return ['ok' => false, 'configured' => true, 'error' => 'Token GSC indisponível'];
        }

        $sitemap = self::submitSitemap($token);
        $index   = self::requestUrlIndexing($token, $articleUrl);

        return [
            'ok'         => ($sitemap['ok'] ?? false) || ($index['ok'] ?? false),
            'configured' => true,
            'sitemap'    => $sitemap,
            'indexing'   => $index,
        ];
    }

    /** @return array{ok:bool,code?:int,error?:string} */
    public static function submitSitemap(?string $token = null): array
    {
        if (! self::enabled()) {
            return ['ok' => true];
        }
        $token = $token ?? GoogleServiceAccountToken::getAccessToken(['https://www.googleapis.com/auth/webmasters']);
        if ($token === null) {
            return ['ok' => false, 'error' => 'Token indisponível'];
        }

        $siteEnc    = rawurlencode(self::siteUrl());
        $sitemapEnc = rawurlencode(self::sitemapUrl());
        $url        = 'https://www.googleapis.com/webmasters/v3/sites/' . $siteEnc . '/sitemaps/' . $sitemapEnc;

        return self::googleRequest('PUT', $url, $token);
    }

    /** @return array{ok:bool,code?:int,error?:string} */
    public static function requestUrlIndexing(string $token, string $pageUrl): array
    {
        $url = 'https://indexing.googleapis.com/v3/urlNotifications:publish';

        return self::googleRequest('POST', $url, $token, [
            'url'  => $pageUrl,
            'type' => 'URL_UPDATED',
        ]);
    }

    /**
     * @param array<string,mixed>|null $jsonBody
     * @return array{ok:bool,code?:int,error?:string}
     */
    private static function googleRequest(string $method, string $url, string $token, ?array $jsonBody = null): array
    {
        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ];
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $headers,
        ];
        if ($jsonBody !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            error_log('[GSC] curl: ' . $err);

            return ['ok' => false, 'code' => $code, 'error' => $err];
        }
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'code' => $code];
        }

        $msg = is_string($resp) ? mb_substr($resp, 0, 400) : 'HTTP ' . $code;
        error_log('[GSC] ' . $method . ' ' . $url . ' → ' . $code . ' ' . $msg);

        return ['ok' => false, 'code' => $code, 'error' => $msg];
    }
}
