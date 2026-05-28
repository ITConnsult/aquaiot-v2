<?php

declare(strict_types=1);

class MetaGraphClient
{
    private const API_VER = 'v21.0';
    private const BASE    = 'https://graph.facebook.com/';

    public function __construct(
        private readonly string $accessToken,
    ) {
    }

    public static function fromEnv(): ?self
    {
        $pdo = db();
        $row = $pdo->query('SELECT token_enc FROM ig_contas WHERE ativo = 1 ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        require_once __DIR__ . '/IgTokenCrypto.php';
        $token = ig_token_decrypt($row['token_enc'] ?? null);
        if ($token === null || $token === '') {
            return null;
        }

        return new self($token);
    }

    /** @return array{ok:bool,data?:array,error?:string,http_code:int} */
    public function get(string $path, array $query = []): array
    {
        $query['access_token'] = $this->accessToken;

        return $this->request('GET', $path, $query);
    }

    /** @return array{ok:bool,data?:array,error?:string,http_code:int} */
    public function post(string $path, array $body = []): array
    {
        $body['access_token'] = $this->accessToken;

        return $this->request('POST', $path, [], $body);
    }

    public function createImageContainer(string $igUserId, string $imageUrl, string $caption): array
    {
        return $this->post($igUserId . '/media', [
            'image_url' => $imageUrl,
            'caption'   => $caption,
        ]);
    }

    /** Item de carrossel (sem legenda no filho). */
    public function createCarouselItemContainer(string $igUserId, string $imageUrl): array
    {
        return $this->post($igUserId . '/media', [
            'image_url'         => $imageUrl,
            'is_carousel_item'  => 'true',
        ]);
    }

    public function createCarouselContainer(string $igUserId, string $childrenCsv, string $caption): array
    {
        return $this->post($igUserId . '/media', [
            'media_type' => 'CAROUSEL',
            'children'   => $childrenCsv,
            'caption'    => $caption,
        ]);
    }

    /** Reels — vídeo 5–90 s, 9:16, MP4 via URL pública HTTPS. */
    public function createReelsContainer(string $igUserId, string $videoUrl, string $caption): array
    {
        return $this->post($igUserId . '/media', [
            'media_type' => 'REELS',
            'video_url'  => $videoUrl,
            'caption'    => $caption,
        ]);
    }

    public function getContainerStatus(string $containerId): array
    {
        return $this->get($containerId, ['fields' => 'status_code,status']);
    }

    public function publishContainer(string $igUserId, string $creationId): array
    {
        return $this->post($igUserId . '/media_publish', [
            'creation_id' => $creationId,
        ]);
    }

    public function getMediaPermalink(string $mediaId): array
    {
        return $this->get($mediaId, ['fields' => 'permalink']);
    }

    /** Insights de um media publicado (feed/reels). Requer instagram_manage_insights. */
    public function getMediaInsights(string $mediaId, string $metrics): array
    {
        return $this->get($mediaId . '/insights', [
            'metric' => $metrics,
        ]);
    }

    /** @return array{ok:bool,data?:array,error?:string,http_code:int} */
    private function request(string $method, string $path, array $query = [], array $body = []): array
    {
        $path = ltrim($path, '/');
        $url  = self::BASE . self::API_VER . '/' . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        }

        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => $err ?: 'curl failed', 'http_code' => $code];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'Resposta inválida da Meta', 'http_code' => $code];
        }
        if (isset($data['error'])) {
            $msg = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : (string) $data['error'];

            return ['ok' => false, 'error' => $msg, 'http_code' => $code, 'data' => $data];
        }

        return ['ok' => true, 'data' => $data, 'http_code' => $code];
    }
}
