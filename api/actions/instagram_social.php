<?php

declare(strict_types=1);

/**
 * AquaIOT — Instagram Marketing (MVP)
 * Acesso: administradores com painel completo, aba instagram ou perfil marketing_instagram.
 */

require_once dirname(__DIR__, 2) . '/lib/Instagram/IgMarketingAcl.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgPostService.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgInsightsService.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgInsightsAdvisor.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgPostMedia.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/InstagramContentGenerator.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgTokenCrypto.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/MetaGraphClient.php';

function ig_meta_app_id(): string
{
    return trim((string) ($_ENV['META_APP_ID'] ?? ''));
}

function ig_meta_app_secret(): string
{
    return trim((string) ($_ENV['META_APP_SECRET'] ?? ''));
}

/** App ID do produto Instagram Login (pode ser diferente do META_APP_ID do Facebook). */
function ig_meta_instagram_app_id(): string
{
    $ig = trim((string) ($_ENV['META_INSTAGRAM_APP_ID'] ?? ''));

    return $ig !== '' ? $ig : ig_meta_app_id();
}

function ig_meta_instagram_app_secret(): string
{
    $ig = trim((string) ($_ENV['META_INSTAGRAM_APP_SECRET'] ?? ''));

    return $ig !== '' ? $ig : ig_meta_app_secret();
}

function ig_oauth_redirect_uri(): string
{
    $custom = trim((string) ($_ENV['META_OAUTH_REDIRECT'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }

    return rtrim(APP_URL, '/') . '/aquaiot-v2/api/?action=ig_oauth_callback';
}

function ig_conta_row(): ?array
{
    $row = db()->query('SELECT * FROM ig_contas WHERE ativo = 1 ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function ig_admin_redirect_url(string $result, string $detail = ''): string
{
    $base = rtrim(APP_URL, '/') . '/aquaiot-v2/admin.php';
    if ($result === 'ok') {
        return $base . '?oauth_ok=1#instagram';
    }

    return $base . '?oauth_err=' . rawurlencode($detail !== '' ? $detail : $result) . '#instagram';
}

function ig_oauth_mode(): string
{
    $m = strtolower(trim((string) ($_ENV['META_OAUTH_MODE'] ?? 'facebook')));

    return in_array($m, ['facebook', 'instagram'], true) ? $m : 'facebook';
}

function ig_oauth_scopes_facebook(): string
{
    $custom = trim((string) ($_ENV['META_OAUTH_SCOPES'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }

    // Não incluir instagram_manage_insights aqui: sem o produto/permissão no app Meta
    // o OAuth falha com «Invalid Scopes». Insights entram só via Configuration (config_id).
    return 'instagram_basic,instagram_content_publish,pages_show_list,pages_read_engagement';
}

function ig_oauth_scopes_instagram(): string
{
    $custom = trim((string) ($_ENV['META_OAUTH_SCOPES'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }

    return 'instagram_business_basic,instagram_business_content_publish';
}

/** @return list<string> */
function ig_token_granted_scopes(string $userToken, string $appId, string $appSecret): array
{
    $appToken = $appId . '|' . $appSecret;
    $res = ig_http_get_json('https://graph.facebook.com/v21.0/debug_token?' . http_build_query([
        'input_token'  => $userToken,
        'access_token' => $appToken,
    ]));
    if (! $res['ok'] || empty($res['data']['data']) || ! is_array($res['data']['data'])) {
        return [];
    }
    $data = $res['data']['data'];
    $scopes = $data['scopes'] ?? [];
    if (is_array($scopes) && $scopes !== []) {
        return $scopes;
    }
    $granular = $data['granular_scopes'] ?? [];
    if (! is_array($granular)) {
        return [];
    }
    $out = [];
    foreach ($granular as $g) {
        if (is_array($g) && ! empty($g['scope'])) {
            $out[] = (string) $g['scope'];
        }
    }

    return $out;
}

/** @return list<string> */
function ig_required_insights_scopes(): array
{
    return ['instagram_manage_insights'];
}

function ig_token_has_insights_scope(array $scopes): bool
{
    foreach (ig_required_insights_scopes() as $need) {
        if (in_array($need, $scopes, true)) {
            return true;
        }
    }

    return false;
}

/** ID do Instagram profissional ligado à Page (vários campos/endpoints Meta). */
function ig_page_instagram_id(array $page): ?string
{
    if (! empty($page['instagram_business_account']['id'])) {
        return (string) $page['instagram_business_account']['id'];
    }
    if (! empty($page['connected_instagram_account']['id'])) {
        return (string) $page['connected_instagram_account']['id'];
    }
    $pageId    = (string) ($page['id'] ?? '');
    $pageToken = (string) ($page['access_token'] ?? '');
    if ($pageId === '' || $pageToken === '') {
        return null;
    }
    $client = new MetaGraphClient($pageToken);
    $direct = $client->get($pageId, ['fields' => 'instagram_business_account,connected_instagram_account']);
    if ($direct['ok']) {
        $d = $direct['data'];
        if (! empty($d['instagram_business_account']['id'])) {
            return (string) $d['instagram_business_account']['id'];
        }
        if (! empty($d['connected_instagram_account']['id'])) {
            return (string) $d['connected_instagram_account']['id'];
        }
    }
    $edge = $client->get($pageId . '/instagram_accounts', ['fields' => 'id,username', 'limit' => 5]);
    if ($edge['ok'] && ! empty($edge['data']['data'][0]['id'])) {
        return (string) $edge['data']['data'][0]['id'];
    }

    return null;
}

/** @return list<array<string,mixed>> */
function ig_fetch_facebook_pages(MetaGraphClient $client): array
{
    $fields = 'id,name,access_token,instagram_business_account,connected_instagram_account';
    $out = [];
    $res = $client->get('me/accounts', ['fields' => $fields, 'limit' => 100]);
    if ($res['ok'] && ! empty($res['data']['data']) && is_array($res['data']['data'])) {
        $out = array_merge($out, $res['data']['data']);
    }
    $nested = $client->get('me', ['fields' => 'accounts{' . $fields . '}']);
    if ($nested['ok'] && ! empty($nested['data']['accounts']['data']) && is_array($nested['data']['accounts']['data'])) {
        $seen = [];
        foreach ($out as $p) {
            if (! empty($p['id'])) {
                $seen[(string) $p['id']] = true;
            }
        }
        foreach ($nested['data']['accounts']['data'] as $p) {
            $id = (string) ($p['id'] ?? '');
            if ($id !== '' && ! isset($seen[$id])) {
                $out[] = $p;
            }
        }
    }

    return $out;
}

/** @return array{page:array,ig_id:string}|null */
function ig_pick_page_with_instagram(MetaGraphClient $client): ?array
{
    foreach (ig_fetch_facebook_pages($client) as $page) {
        $igId = ig_page_instagram_id($page);
        if ($igId !== null && $igId !== '') {
            return ['page' => $page, 'ig_id' => $igId];
        }
    }

    return null;
}

function ig_oauth_pages_error_message(MetaGraphClient $client, string $userToken, string $appId, string $appSecret): string
{
    $pages = ig_fetch_facebook_pages($client);
    $scopes = ig_token_granted_scopes($userToken, $appId, $appSecret);
    $scopeTxt = $scopes !== [] ? implode(', ', $scopes) : 'nenhuma';

    if ($pages !== []) {
        $withIg = [];
        $withoutIg = [];
        foreach ($pages as $p) {
            $name = (string) ($p['name'] ?? $p['id'] ?? '?');
            if (ig_page_instagram_id($p) !== null) {
                $withIg[] = $name;
            } else {
                $withoutIg[] = $name;
            }
        }
        if ($withIg === []) {
            $hint = 'Nenhuma das Pages autorizadas («' . implode('», «', $withoutIg) . '») tem Instagram ligado na API. ';
            $hint .= 'No Business Manager o @aqua.iot está ligado à Page «Aquaiot» — ao reconectar, clique «Editar configurações» e marque também a Page «Aquaiot» (não só ITConnsult Solutions).';

            return $hint;
        }

        return 'Pages com Instagram: «' . implode('», «', $withIg) . '». Reconecte marcando a Page correta.';
    }

    if (! in_array('pages_show_list', $scopes, true)) {
        return 'O token não inclui pages_show_list (scopes: ' . $scopeTxt . '). '
            . 'No painel Meta, adicione o produto Facebook Login for Business, inclua pages_show_list e pages_read_engagement, '
            . 'depois clique Reconectar → Editar configurações → marque a Page do Instagram.';
    }

    return 'Nenhuma Página Facebook devolvida (scopes: ' . $scopeTxt . '). '
        . 'Clique Reconectar → Editar configurações → selecione a Page ligada ao Instagram e confirme as permissões.';
}

/** @return array{ok:bool,error?:string,data?:array} */
function ig_http_get_json(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'error' => $err ?: 'Falha HTTP'];
    }
    $data = json_decode($raw, true);
    if (! is_array($data)) {
        return ['ok' => false, 'error' => 'Resposta inválida (HTTP ' . $code . ')'];
    }
    if (isset($data['error'])) {
        $msg = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : (string) $data['error'];

        return ['ok' => false, 'error' => $msg, 'data' => $data];
    }

    return ['ok' => true, 'data' => $data];
}

/** @return array{ok:bool,error?:string,data?:array} */
function ig_http_post_form(string $url, array $fields): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($fields),
        CURLOPT_TIMEOUT        => 45,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'error' => 'Falha HTTP'];
    }
    $data = json_decode($raw, true);
    if (! is_array($data)) {
        return ['ok' => false, 'error' => 'Resposta inválida'];
    }
    if (isset($data['error'])) {
        $msg = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : (string) $data['error'];

        return ['ok' => false, 'error' => $msg, 'data' => $data];
    }

    return ['ok' => true, 'data' => $data];
}

/** @return array{ok:bool,error?:string,ig_user_id?:string,username?:?string,token?:string,expires_in?:int} */
function ig_oauth_complete_instagram(string $code): array
{
    $appId     = ig_meta_instagram_app_id();
    $appSecret = ig_meta_instagram_app_secret();
    $redirect  = ig_oauth_redirect_uri();

    $short = ig_http_post_form('https://api.instagram.com/oauth/access_token', [
        'client_id'     => $appId,
        'client_secret' => $appSecret,
        'grant_type'    => 'authorization_code',
        'redirect_uri'  => $redirect,
        'code'          => $code,
    ]);
    if (! $short['ok'] || empty($short['data']['access_token'])) {
        return ['ok' => false, 'error' => 'Instagram token: ' . ($short['error'] ?? 'falha')];
    }

    $shortToken = (string) $short['data']['access_token'];
    $igUserId   = (string) ($short['data']['user_id'] ?? '');

    $ll = ig_http_get_json('https://graph.instagram.com/access_token?' . http_build_query([
        'grant_type'    => 'ig_exchange_token',
        'client_secret' => $appSecret,
        'access_token'  => $shortToken,
    ]));
    $token     = ($ll['ok'] && ! empty($ll['data']['access_token'])) ? (string) $ll['data']['access_token'] : $shortToken;
    $expiresIn = (int) ($ll['data']['expires_in'] ?? 5184000);

    $username = null;
    if ($igUserId !== '') {
        $info = ig_http_get_json('https://graph.facebook.com/v21.0/' . rawurlencode($igUserId) . '?' . http_build_query([
            'fields'       => 'username',
            'access_token' => $token,
        ]));
        if ($info['ok'] && ! empty($info['data']['username'])) {
            $username = (string) $info['data']['username'];
        }
    }

    return [
        'ok'         => true,
        'ig_user_id' => $igUserId,
        'username'   => $username,
        'token'      => $token,
        'expires_in' => $expiresIn,
    ];
}

/** @return array{ok:bool,error?:string,ig_user_id?:string,page_id?:?string,username?:?string,token?:string,expires_in?:int} */
function ig_oauth_complete_facebook(string $code): array
{
    $appId     = ig_meta_app_id();
    $appSecret = ig_meta_app_secret();
    $redirect  = ig_oauth_redirect_uri();

    $tokRes = ig_http_get_json('https://graph.facebook.com/v21.0/oauth/access_token?' . http_build_query([
        'client_id'     => $appId,
        'client_secret' => $appSecret,
        'redirect_uri'  => $redirect,
        'code'          => $code,
    ]));
    if (! $tokRes['ok'] || empty($tokRes['data']['access_token'])) {
        return ['ok' => false, 'error' => 'Token: ' . ($tokRes['error'] ?? 'falha na troca do código')];
    }
    $shortToken = (string) $tokRes['data']['access_token'];

    $llRes = ig_http_get_json('https://graph.facebook.com/v21.0/oauth/access_token?' . http_build_query([
        'grant_type'        => 'fb_exchange_token',
        'client_id'         => $appId,
        'client_secret'     => $appSecret,
        'fb_exchange_token' => $shortToken,
    ]));
    $userToken = ($llRes['ok'] && ! empty($llRes['data']['access_token']))
        ? (string) $llRes['data']['access_token']
        : $shortToken;
    $expiresIn = (int) ($llRes['data']['expires_in'] ?? $tokRes['data']['expires_in'] ?? 5184000);

    $client = new MetaGraphClient($userToken);
    $picked = ig_pick_page_with_instagram($client);
    if ($picked === null) {
        return ['ok' => false, 'error' => ig_oauth_pages_error_message($client, $userToken, $appId, $appSecret)];
    }

    $page      = $picked['page'];
    $pageId    = (string) ($page['id'] ?? '');
    $pageToken = (string) ($page['access_token'] ?? $userToken);
    $igBiz     = $picked['ig_id'];

    $igClient = new MetaGraphClient($pageToken);
    $igInfo   = $igClient->get($igBiz, ['fields' => 'username,id']);
    $username = is_array($igInfo['data']) ? ($igInfo['data']['username'] ?? null) : null;

    return [
        'ok'         => true,
        'ig_user_id' => $igBiz,
        'page_id'    => $pageId,
        'username'   => $username,
        'token'      => $pageToken,
        'expires_in' => $expiresIn,
    ];
}

function ig_oauth_save_connection(string $igUserId, ?string $pageId, ?string $username, string $token, int $expiresIn): void
{
    $enc    = ig_token_encrypt($token);
    $expira = date('Y-m-d H:i:s', time() + max(3600, $expiresIn));
    $pdo    = db();
    $conta  = ig_conta_row();
    if ($conta) {
        $pdo->prepare('
            UPDATE ig_contas SET ig_user_id=?, page_id=?, username=?, token_enc=?, token_expira=?, atualizado_em=NOW()
            WHERE id=?
        ')->execute([$igUserId, $pageId, $username, $enc, $expira, $conta['id']]);
    } else {
        $pdo->prepare('
            INSERT INTO ig_contas (nome, ig_user_id, page_id, username, token_enc, token_expira, ativo)
            VALUES (?,?,?,?,?,?,1)
        ')->execute(['Instagram', $igUserId, $pageId, $username, $enc, $expira]);
    }
}

/** Responde já ao cliente e publica em background (evita timeout Cloudflare/browser). */
function ig_dispatch_publicar(int $postId, array $user, string $auditAction): void
{
    if (function_exists('fastcgi_finish_request')) {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'async' => true, 'id' => $postId], JSON_UNESCAPED_UNICODE);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        fastcgi_finish_request();

        $res = IgPostService::publicar($postId);
        if ($res['ok']) {
            audit_log($user, $auditAction, 'ig_post', (string) $postId);
        }

        exit;
    }

    $res = IgPostService::publicar($postId);
    if (! $res['ok']) {
        json_out(['error' => $res['error'] ?? 'Falha na publicação'], 502);
    }
    audit_log($user, $auditAction, 'ig_post', (string) $postId);
    json_out(['ok' => true, 'async' => false]);
}

// ── OAuth callback (GET redirect da Meta) ───────────────────────────────────
if ($action === 'ig_oauth_callback') {
    require_ig_marketing_oauth_callback();
    $code  = trim((string) ($_GET['code'] ?? ''));
    $state = trim((string) ($_GET['state'] ?? ''));
    $err   = trim((string) ($_GET['error_description'] ?? $_GET['error'] ?? ''));

    if ($err !== '') {
        header('Location: ' . ig_admin_redirect_url('err', $err));
        exit;
    }
    if ($code === '' || $state === '') {
        header('Location: ' . ig_admin_redirect_url('err', 'Código de autorização em falta.'));
        exit;
    }
    $expectedState = (string) ($_SESSION['ig_oauth_state'] ?? '');
    if ($expectedState === '' || ! hash_equals($expectedState, $state)) {
        header('Location: ' . ig_admin_redirect_url('err', 'Sessão OAuth expirada. Clique em Conectar Meta de novo (sem fechar o painel).'));
        exit;
    }
    unset($_SESSION['ig_oauth_state']);
    $mode = (string) ($_SESSION['ig_oauth_mode'] ?? ig_oauth_mode());
    unset($_SESSION['ig_oauth_mode']);

    $appId     = ig_meta_app_id();
    $appSecret = ig_meta_app_secret();
    if ($appId === '' || $appSecret === '') {
        header('Location: ' . ig_admin_redirect_url('err', 'META_APP_ID / META_APP_SECRET em falta no .env'));
        exit;
    }

    $mode = ig_oauth_mode();
    $done = ($mode === 'instagram')
        ? ig_oauth_complete_instagram($code)
        : ig_oauth_complete_facebook($code);

    if (! $done['ok'] || empty($done['ig_user_id']) || empty($done['token'])) {
        header('Location: ' . ig_admin_redirect_url('err', $done['error'] ?? 'Falha ao conectar conta'));
        exit;
    }

    ig_oauth_save_connection(
        (string) $done['ig_user_id'],
        isset($done['page_id']) ? (string) $done['page_id'] : null,
        $done['username'] ?? null,
        (string) $done['token'],
        (int) ($done['expires_in'] ?? 5184000)
    );

    audit_log(
        ['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
        'ig_oauth_conectado',
        'ig_conta',
        (string) $done['ig_user_id'],
        (string) ($done['username'] ?? '')
    );

    header('Location: ' . ig_admin_redirect_url('ok'));
    exit;
}

// Demais actions: POST/GET autenticado
if ($action === 'ig_oauth_start') {
    if (empty($_SESSION['aq_id']) || empty($_SESSION['aq_admin'])) {
        json_out(['error' => 'Não autenticado'], 401);
    }
    if (! ig_marketing_session_has_access('ig_oauth_start')) {
        json_out(['error' => 'Sem permissão para conectar Instagram'], 403);
    }
    $appId = ig_meta_app_id();
    if ($appId === '') {
        json_out(['error' => 'META_APP_ID não configurado no .env'], 500);
    }
    $state = bin2hex(random_bytes(16));
    $mode  = ig_oauth_mode();
    $_SESSION['ig_oauth_state'] = $state;
    $_SESSION['ig_oauth_mode']  = $mode;
    session_write_close();

    $redirectUri = ig_oauth_redirect_uri();

    if ($mode === 'instagram') {
        if (trim((string) ($_ENV['META_INSTAGRAM_APP_ID'] ?? '')) === '') {
            json_out([
                'error' => 'Login Instagram exige META_INSTAGRAM_APP_ID no .env (Meta → Instagram → API setup with Instagram Login). '
                    . 'O META_APP_ID do Facebook não funciona neste fluxo. Use META_OAUTH_MODE=facebook se ligar IG à Page.',
            ], 400);
        }
        $url = 'https://api.instagram.com/oauth/authorize?' . http_build_query([
            'client_id'     => ig_meta_instagram_app_id(),
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => ig_oauth_scopes_instagram(),
            'state'         => $state,
        ]);
    } else {
        $params = [
            'client_id'     => $appId,
            'redirect_uri'  => $redirectUri,
            'state'         => $state,
            'scope'         => ig_oauth_scopes_facebook(),
            'response_type' => 'code',
            'auth_type'     => 'rerequest',
            'return_scopes' => 'true',
        ];
        $configId = trim((string) ($_ENV['META_FB_CONFIG_ID'] ?? ''));
        if ($configId !== '') {
            // Com config_id, permissões vêm da Configuration no Meta — não enviar scope na URL.
            unset($params['scope']);
            $params['config_id'] = $configId;
        }
        $url = 'https://www.facebook.com/v21.0/dialog/oauth?' . http_build_query($params);
    }
    json_out(['ok' => true, 'url' => $url, 'mode' => $mode]);
}

if ($action === 'ig_conta_status') {
    require_ig_marketing($action);
    $conta = ig_conta_row();
    $ligada = false;
    $tokenOk = false;
    $username = null;
    $expira = null;
    $token = null;
    if ($conta) {
        $username = $conta['username'] ?? null;
        $expira   = $conta['token_expira'] ?? null;
        $token    = ig_token_decrypt($conta['token_enc'] ?? null);
        $ligada   = ! empty($conta['ig_user_id']) && $token !== null && $token !== '';
        if ($ligada && $expira) {
            $tokenOk = strtotime($expira) > time() + 86400;
        } else {
            $tokenOk = $ligada;
        }
    }
    $scopes       = [];
    $insightsOk   = false;
    $missingScope = ig_required_insights_scopes();
    if ($ligada && ($token ?? null)) {
        $scopes = ig_token_granted_scopes(
            (string) $token,
            ig_meta_app_id(),
            ig_meta_app_secret()
        );
        $insightsOk = ig_token_has_insights_scope($scopes);
        if ($insightsOk) {
            $missingScope = [];
        }
    }

    json_out([
        'ligada'              => $ligada,
        'token_valido'        => $tokenOk,
        'username'            => $username,
        'ig_user_id'          => $conta['ig_user_id'] ?? null,
        'token_expira'        => $expira,
        'meta_config'         => ig_meta_app_id() !== '' && ig_meta_app_secret() !== '',
        'redirect_uri'        => ig_oauth_redirect_uri(),
        'fb_config_id'        => trim((string) ($_ENV['META_FB_CONFIG_ID'] ?? '')),
        'token_scopes'        => $scopes,
        'insights_permission' => $insightsOk,
        'missing_scopes'      => $missingScope,
        'insights_hint'       => $insightsOk ? null : (
            'Métricas: no Meta for Developers → use cases / permissões do app → ative '
            . 'instagram_manage_insights → depois Facebook Login for Business → Configuration '
            . trim((string) ($_ENV['META_FB_CONFIG_ID'] ?? ''))
            . ' → inclua a mesma permissão → guarde → Reconectar Meta (sem scope inválido na URL).'
        ),
    ]);
}

if ($action === 'ig_post_listar') {
    require_ig_marketing($action);
    $estado = trim((string) ($input['estado'] ?? $_GET['estado'] ?? ''));
    $limit  = min(100, max(1, (int) ($input['limit'] ?? $_GET['limit'] ?? 50)));
    $sql    = 'SELECT id, estado, media_type, briefing, legenda, hashtags, imagem_path, publish_at, publicado_em,
                      ig_media_id, ig_permalink, ig_reach, ig_views, ig_saves, ig_likes, ig_comments,
                      insights_at, insights_erro, erro_msg, criado_em, atualizado_em, criado_por, aprovado_por
               FROM ig_posts';
    $params = [];
    if ($estado !== '') {
        $sql .= ' WHERE estado = ?';
        $params[] = $estado;
    }
    $sql .= ' ORDER BY COALESCE(publish_at, criado_em) DESC LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['imagem_url'] = IgPostService::imagemUrlPublica($r['imagem_path'] ?? null);
        if ($r['estado'] === 'publicado' && empty($r['ig_permalink']) && ! empty($r['ig_media_id'])) {
            $r['ig_permalink'] = IgPostService::resolverPermalink($r);
        }
    }
    unset($r);
    json_out(['posts' => $rows]);
}

if ($action === 'ig_post_get') {
    require_ig_marketing($action);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    $st = db()->prepare('SELECT id, ordem, legenda, hashtags, escolhida FROM ig_post_sugestoes WHERE post_id = ? ORDER BY ordem');
    $st->execute([$id]);
    $post['sugestoes']  = $st->fetchAll(PDO::FETCH_ASSOC);
    $post['imagem_url'] = IgPostService::imagemUrlPublica($post['imagem_path'] ?? null);
    $post['video_url']  = IgPostService::videoUrlPublica($post['video_path'] ?? null);
    if ($post['estado'] === 'publicado' && empty($post['ig_permalink']) && ! empty($post['ig_media_id'])) {
        $post['ig_permalink'] = IgPostService::resolverPermalink($post);
    }
    $post['caption_preview'] = InstagramContentGenerator::montarCaptionFinal(
        (string) ($post['legenda'] ?? ''),
        $post['hashtags'] ?? null
    );
    $post['media_type']      = IgPostService::mediaType($post);
    $post['carousel_slides'] = IgPostMedia::listForPost($id);
    $post['carousel_ready']  = IgPostService::postTemMidia($post);
    json_out(['post' => $post, 'carousel_schema' => IgPostMedia::schemaReady()]);
}

if ($action === 'ig_insights_sugerir_horario') {
    require_ig_marketing($action);
    $dias = min(365, max(30, (int) ($input['dias'] ?? $_GET['dias'] ?? 120)));
    json_out(IgInsightsAdvisor::sugerirHorario($dias));
}

if ($action === 'ig_ia_pauta_metricas') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $tom = trim((string) ($input['briefing_tom'] ?? ''));
    $r   = IgInsightsAdvisor::gerarPautaComMetricas($tom !== '' ? $tom : null);
    if ($r['ok']) {
        audit_log($user, 'ig_ia_pauta_metricas', 'ig_conta', '1');
    }
    json_out($r);
}

if ($action === 'ig_post_set_media_type') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id   = (int) ($input['post_id'] ?? $input['id'] ?? 0);
    $tipo = trim((string) ($input['media_type'] ?? 'feed'));
    $post = IgPostService::getPost($id);
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Post não editável'], 400);
    }
    IgPostMedia::setPostMediaType($id, $tipo);
    audit_log($user, 'ig_post_media_type', 'ig_post', (string) $id, '', ['media_type' => $tipo]);
    $tipoOk = in_array($tipo, ['carousel', 'reels'], true) ? $tipo : 'feed';
    json_out(['ok' => true, 'media_type' => $tipoOk]);
}

if ($action === 'ig_post_upload_slide') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($_POST['post_id'] ?? $input['post_id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'post_id obrigatório'], 400);
    }
    $post = IgPostService::getPost($id);
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Post não editável'], 400);
    }
    if (empty($_FILES['imagem']) || $_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
        json_out(['error' => 'Envie uma imagem (máx. 8 MB)'], 400);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES['imagem']['tmp_name']);
    finfo_close($finfo);
    if (! isset($allowed[$mime])) {
        json_out(['error' => 'Formato inválido'], 400);
    }
    if ($_FILES['imagem']['size'] > 8 * 1024 * 1024) {
        json_out(['error' => 'Imagem muito grande'], 400);
    }
    $name = $id . '_c' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $dest = IgPostService::pubIgDir() . '/' . $name;
    if (! move_uploaded_file($_FILES['imagem']['tmp_name'], $dest)) {
        json_out(['error' => 'Falha ao guardar'], 500);
    }
    try {
        $slideId = IgPostMedia::addSlide($id, $name, $mime);
    } catch (Throwable $e) {
        json_out(['error' => $e->getMessage()], 400);
    }
    IgPostService::igLog($id, 'carousel_slide', ['path' => $name]);
    audit_log($user, 'ig_post_upload_slide', 'ig_post', (string) $id);
    json_out([
        'ok'      => true,
        'slide_id' => $slideId,
        'slides'  => IgPostMedia::listForPost($id),
        'count'   => IgPostMedia::countSlides($id),
    ]);
}

if ($action === 'ig_post_remove_slide') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $postId  = (int) ($input['post_id'] ?? 0);
    $slideId = (int) ($input['slide_id'] ?? 0);
    $post = IgPostService::getPost($postId);
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Post não editável'], 400);
    }
    IgPostMedia::removeSlide($slideId, $postId);
    audit_log($user, 'ig_post_remove_slide', 'ig_post', (string) $postId);
    json_out([
        'ok'     => true,
        'slides' => IgPostMedia::listForPost($postId),
        'count'  => IgPostMedia::countSlides($postId),
    ]);
}

if ($action === 'ig_insights_resumo') {
    require_ig_marketing($action);
    $dias = min(365, max(7, (int) ($input['dias'] ?? $_GET['dias'] ?? 90)));
    json_out(['resumo' => IgInsightsService::resumo($dias)]);
}

if ($action === 'ig_insights_sync') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id    = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $force = ! empty($input['force']) || ($_GET['force'] ?? '') === '1';
    if ($id > 0) {
        $r = IgInsightsService::syncPost($id, $force);
        if ($r['ok']) {
            audit_log($user, 'ig_insights_sync', 'ig_post', (string) $id);
        }
        json_out($r);
    }
    $limit = min(30, max(1, (int) ($input['limit'] ?? 15)));
    $r     = IgInsightsService::syncRecent($limit, 90, $force);
    audit_log($user, 'ig_insights_sync_lote', 'ig_conta', '1', '', ['synced' => $r['synced'], 'failed' => $r['failed']]);
    json_out($r);
}

if ($action === 'ig_post_avaliar_legenda') {
    require_ig_marketing($action);
    $legenda  = trim((string) ($input['legenda'] ?? ''));
    $hashtags = trim((string) ($input['hashtags'] ?? ''));
    if ($legenda === '') {
        json_out(['score' => 0, 'max' => 100, 'nivel' => 'fraco', 'dicas' => ['Preencha a legenda.']]);
    }
    json_out(InstagramContentGenerator::avaliarLegenda($legenda, $hashtags));
}

if ($action === 'ig_post_salvar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id       = (int) ($input['id'] ?? 0);
    $briefing = trim((string) ($input['briefing'] ?? ''));
    $legenda  = trim((string) ($input['legenda'] ?? ''));
    $hashtags = trim((string) ($input['hashtags'] ?? ''));
    $bPublico = trim((string) ($input['briefing_publico'] ?? ''));
    $bTom     = trim((string) ($input['briefing_tom'] ?? ''));
    $bCta     = trim((string) ($input['briefing_cta'] ?? ''));
    $pdo      = db();

    if ($id > 0) {
        $post = IgPostService::getPost($id);
        if (! $post) {
            json_out(['error' => 'Post não encontrado'], 404);
        }
        if (! in_array($post['estado'], ['rascunho', 'sugestoes_ia', 'em_revisao'], true)) {
            json_out(['error' => 'Post não pode ser editado neste estado'], 400);
        }
        $pdo->prepare('
            UPDATE ig_posts SET briefing=?, briefing_publico=?, briefing_tom=?, briefing_cta=?,
                legenda=?, hashtags=?, estado=?, atualizado_em=NOW() WHERE id=?
        ')->execute([
            $briefing !== '' ? $briefing : $post['briefing'],
            $bPublico !== '' ? $bPublico : ($post['briefing_publico'] ?? null),
            $bTom !== '' ? $bTom : ($post['briefing_tom'] ?? null),
            $bCta !== '' ? $bCta : ($post['briefing_cta'] ?? null),
            $legenda !== '' ? InstagramContentGenerator::sanitizeCaption($legenda) : $post['legenda'],
            $hashtags !== '' ? InstagramContentGenerator::sanitizeHashtags($hashtags) : $post['hashtags'],
            $legenda !== '' ? 'em_revisao' : ($post['estado'] === 'rascunho' ? 'rascunho' : 'em_revisao'),
            $id,
        ]);
        json_out(['ok' => true, 'id' => $id]);
    }

    $pdo->prepare("
        INSERT INTO ig_posts (conta_id, estado, briefing, briefing_publico, briefing_tom, briefing_cta, legenda, hashtags, criado_por)
        VALUES (1, 'rascunho', ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        $briefing ?: null,
        $bPublico ?: null,
        $bTom ?: null,
        $bCta ?: null,
        $legenda !== '' ? InstagramContentGenerator::sanitizeCaption($legenda) : null,
        $hashtags !== '' ? InstagramContentGenerator::sanitizeHashtags($hashtags) : null,
        $user['id'],
    ]);
    $newId = (int) $pdo->lastInsertId();
    audit_log($user, 'ig_post_criar', 'ig_post', (string) $newId);
    json_out(['ok' => true, 'id' => $newId]);
}

if ($action === 'ig_post_upload_imagem') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($_POST['post_id'] ?? $input['post_id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'post_id obrigatório'], 400);
    }
    $post = IgPostService::getPost($id);
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Post não editável'], 400);
    }
    if (empty($_FILES['imagem']) || $_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
        json_out(['error' => 'Envie uma imagem JPEG, PNG ou WebP (máx. 8 MB)'], 400);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES['imagem']['tmp_name']);
    finfo_close($finfo);
    if (! isset($allowed[$mime])) {
        json_out(['error' => 'Formato inválido. Use JPEG, PNG ou WebP.'], 400);
    }
    if ($_FILES['imagem']['size'] > 8 * 1024 * 1024) {
        json_out(['error' => 'Imagem muito grande (máx. 8 MB)'], 400);
    }
    $name = $id . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = IgPostService::pubIgDir() . '/' . $name;
    if (! move_uploaded_file($_FILES['imagem']['tmp_name'], $dest)) {
        json_out(['error' => 'Falha ao guardar imagem'], 500);
    }
    $rel = $name;
    db()->prepare('UPDATE ig_posts SET imagem_path=?, imagem_mime=?, atualizado_em=NOW() WHERE id=?')
        ->execute([$rel, $mime, $id]);
    IgPostService::igLog($id, 'imagem_upload', ['path' => $rel]);
    audit_log($user, 'ig_post_upload', 'ig_post', (string) $id);
    json_out(['ok' => true, 'imagem_url' => IgPostService::imagemUrlPublica($rel)]);
}

// ── Imagem por IA (Claude descreve a cena, Gemini gera, sistema aplica a moldura) ──
if ($action === 'ig_ia_imagem_prompt' || $action === 'ig_ia_imagem_gerar' || $action === 'ig_ia_imagem_usar') {
    require_once dirname(__DIR__, 2) . '/lib/Instagram/IgImageAi.php';
    $user = require_ig_marketing($action);
    require_not_demo();
    $id   = (int) ($input['post_id'] ?? 0);
    $post = $id > 0 ? IgPostService::getPost($id) : null;
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Salve o post (rascunho) antes de gerar a imagem'], 400);
    }

    if ($action === 'ig_ia_imagem_prompt') {
        require_once dirname(__DIR__, 2) . '/lib/Instagram/IgAcervo.php';
        // tela: 'auto' (Claude escolhe no acervo), 'nenhuma' ou o id de uma tela.
        $telaPedida = (string) ($input['tela'] ?? 'auto');
        $catalogo = $telaPedida === 'auto' ? IgAcervo::catalogoTexto() : null;
        $r = IgImageAi::criarPrompt(
            trim((string) ($input['briefing'] ?? $post['briefing'] ?? '')),
            trim((string) ($input['briefing_publico'] ?? $post['briefing_publico'] ?? '')),
            trim((string) ($input['legenda'] ?? $post['legenda'] ?? '')),
            isset($input['slide']) ? (string) $input['slide'] : null,
            $catalogo
        );
        if ($r['ok'] && ctype_digit($telaPedida) && ($item = IgAcervo::obter((int) $telaPedida))) {
            $r['tela_id'] = (int) $telaPedida;
            $r['prompt'] .= $item['tipo'] === 'foto'
                ? ' The scene faithfully reproduces the equipment and setting of the provided reference photo (same device, color and shape).'
                : ' A person uses a device whose screen shows the provided reference image, clearly visible and facing the camera.';
        } elseif ($r['ok'] && ($r['tela_id'] ?? null) && ! IgAcervo::obter((int) $r['tela_id'])) {
            $r['tela_id'] = null;
        }
        json_out($r, $r['ok'] ? 200 : 502);
    }

    if ($action === 'ig_ia_imagem_gerar') {
        if (! IgImageAi::configured()) {
            json_out(['error' => 'GEMINI_API_KEY não configurada no .env'], 400);
        }
        $prompt = trim((string) ($input['prompt'] ?? ''));
        if ($prompt === '' || mb_strlen($prompt) > 2000) {
            json_out(['error' => 'Descrição da imagem vazia ou longa demais'], 400);
        }
        @set_time_limit(120);
        require_once dirname(__DIR__, 2) . '/lib/Instagram/IgAcervo.php';
        $telaId = (int) ($input['tela_id'] ?? 0);
        $g = IgImageAi::gerarImagem($prompt, $telaId > 0 ? IgAcervo::bytes($telaId) : null);
        if (! $g['ok']) {
            json_out(['error' => $g['error']], 502);
        }
        try {
            $jpeg = IgImageAi::aplicarMarca($g['bytes'], (string) ($input['titulo'] ?? ''), ! empty($input['moldura']));
            $name = IgImageAi::salvarCandidata($id, $jpeg);
        } catch (Throwable $e) {
            json_out(['error' => $e->getMessage()], 500);
        }
        IgPostService::igLog($id, 'imagem_ia_gerada', [
            'modelo'            => IgImageAi::model(),
            'custo_usd_estimado'=> IgImageAi::estimatedCostUsd(),
            'prompt'            => mb_substr($prompt, 0, 500),
            'tela_id'           => $telaId ?: null,
        ]);
        audit_log($user, 'ig_ia_imagem_gerar', 'ig_post', (string) $id);
        json_out(['ok' => true, 'candidata' => $name, 'url' => IgPostService::imagemUrlPublica($name)]);
    }

    // ig_ia_imagem_usar
    $cand    = (string) ($input['candidata'] ?? '');
    $destino = (string) ($input['destino'] ?? 'feed');
    if (! IgImageAi::candidataValida($id, $cand)) {
        json_out(['error' => 'Imagem gerada não encontrada (expira em 1 dia). Gere de novo.'], 404);
    }
    if ($destino === 'slide') {
        if (IgPostMedia::countSlides($id) >= 10) {
            json_out(['error' => 'Máximo de 10 imagens no carrossel'], 400);
        }
        $final = IgImageAi::promover($id, $cand);
        try {
            IgPostMedia::addSlide($id, $final, 'image/jpeg');
        } catch (Throwable $e) {
            @unlink(IgPostService::pubIgDir() . '/' . $final);
            json_out(['error' => $e->getMessage()], 400);
        }
        IgPostService::igLog($id, 'carousel_slide', ['path' => $final, 'origem' => 'ia']);
        audit_log($user, 'ig_ia_imagem_usar', 'ig_post', (string) $id);
        json_out(['ok' => true, 'slides' => IgPostMedia::listForPost($id), 'count' => IgPostMedia::countSlides($id)]);
    }
    $final = IgImageAi::promover($id, $cand);
    db()->prepare('UPDATE ig_posts SET imagem_path=?, imagem_mime=?, atualizado_em=NOW() WHERE id=?')
        ->execute([$final, 'image/jpeg', $id]);
    IgPostService::igLog($id, 'imagem_upload', ['path' => $final, 'origem' => 'ia']);
    audit_log($user, 'ig_ia_imagem_usar', 'ig_post', (string) $id);
    json_out(['ok' => true, 'imagem_url' => IgPostService::imagemUrlPublica($final)]);
}

// ── Reels por IA (Claude descreve, Gemini Omni Flash gera em segundo plano, ffmpeg aplica a marca) ──
if (in_array($action, ['ig_ia_video_prompt', 'ig_ia_video_gerar', 'ig_ia_video_status', 'ig_ia_video_usar'], true)) {
    require_once dirname(__DIR__, 2) . '/lib/Instagram/IgVideoAi.php';
    $user = require_ig_marketing($action);
    require_not_demo();
    $id   = (int) ($input['post_id'] ?? 0);
    $post = $id > 0 ? IgPostService::getPost($id) : null;
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Salve o post (rascunho) antes de gerar o vídeo'], 400);
    }

    if ($action === 'ig_ia_video_prompt') {
        // tela (final do vídeo): 'auto' (Claude escolhe no acervo), 'nenhuma' ou o id de uma tela/foto.
        $telaPedida = (string) ($input['tela'] ?? 'auto');
        $fixa = ctype_digit($telaPedida) && IgAcervo::obter((int) $telaPedida) ? (int) $telaPedida : null;
        $catalogo = $fixa !== null ? IgAcervo::catalogoTexto($fixa) : ($telaPedida === 'auto' ? IgAcervo::catalogoTexto() : null);
        $r = IgVideoAi::criarPrompt(
            trim((string) ($input['briefing'] ?? $post['briefing'] ?? '')),
            trim((string) ($input['briefing_publico'] ?? $post['briefing_publico'] ?? '')),
            trim((string) ($input['legenda'] ?? $post['legenda'] ?? '')),
            IgVideoAi::duracao($input['segundos'] ?? 8),
            ! array_key_exists('narracao', $input) || ! empty($input['narracao']),
            $catalogo
        );
        if ($r['ok']) {
            $r['tela_id'] = $fixa ?? (($r['tela_id'] ?? null) && IgAcervo::obter((int) $r['tela_id']) ? (int) $r['tela_id'] : null);
        }
        json_out($r, $r['ok'] ? 200 : 502);
    }

    if ($action === 'ig_ia_video_gerar') {
        $prompt = trim((string) ($input['prompt'] ?? ''));
        if ($prompt === '' || mb_strlen($prompt) > 2000) {
            json_out(['error' => 'Descrição do vídeo vazia ou longa demais'], 400);
        }
        if (IgVideoAi::emAndamento($id)) {
            json_out(['error' => 'Já há um vídeo sendo gerado para este post. Aguarde terminar.'], 409);
        }
        $seg = IgVideoAi::duracao($input['segundos'] ?? 8);
        $res = IgVideoAi::resolucao($input['resolucao'] ?? '720p');
        // Narração: a voz é gerada antes e define a duração do vídeo.
        $narrTexto = IgVideoAi::limparNarracao((string) ($input['narracao_texto'] ?? ''));
        $narr = [];
        if ($narrTexto !== '') {
            @set_time_limit(100);
            $voz = (string) ($input['voz'] ?? 'masculina');
            $n = IgVideoAi::gerarNarracao($narrTexto, $voz);
            if (! $n['ok']) {
                json_out(['error' => $n['error']], 502);
            }
            $seg = IgVideoAi::duracaoParaNarracao($n['segundos']);
            $narr = ['narracao_wav' => IgVideoAi::salvarNarracao($id, $n['wav']), 'narracao_texto' => $narrTexto,
                'narracao_seg' => $n['segundos'], 'voz' => $voz];
        }
        $r = IgVideoAi::iniciar($prompt, $seg, $res);
        if (! $r['ok']) {
            if ($narr) {
                @unlink((string) IgVideoAi::caminhoNarracao($narr['narracao_wav']));
            }
            json_out(['error' => $r['error']], 502);
        }
        IgPostService::igLog($id, 'video_ia_iniciado', [
            'id' => $r['id'], 'modelo' => IgVideoAi::model(), 'segundos' => $seg, 'resolucao' => $res,
            'custo_usd_estimado' => IgVideoAi::custoUsd($seg, $res),
            'titulo' => IgImageAi::limparTitulo((string) ($input['titulo'] ?? '')),
            'prompt' => mb_substr($prompt, 0, 500),
            'tela_id' => ($t = (int) ($input['tela_id'] ?? 0)) > 0 && IgAcervo::obter($t) ? $t : null,
        ] + $narr);
        audit_log($user, 'ig_ia_video_gerar', 'ig_post', (string) $id);
        json_out(['ok' => true, 'status' => 'in_progress', 'segundos' => $seg]);
    }

    if ($action === 'ig_ia_video_status') {
        $u = IgVideoAi::ultimaGeracao($id);
        if (! $u) {
            json_out(['status' => 'none']);
        }
        if ($u['evento'] === 'video_ia_pronto') {
            $cand = (string) ($u['payload']['candidata'] ?? '');
            json_out(IgVideoAi::candidataValida($id, $cand)
                ? ['status' => 'completed', 'candidata' => $cand, 'url' => IgPostService::videoUrlPublica($cand)]
                : ['status' => 'none']);
        }
        if ($u['evento'] === 'video_ia_falhou') {
            json_out(['status' => 'failed', 'error' => (string) ($u['payload']['erro'] ?? 'Falha na geração')]);
        }
        if (! IgVideoAi::emAndamento($id)) {
            json_out(['status' => 'failed', 'error' => 'A geração demorou demais e foi abandonada. Tente de novo.']);
        }
        $desde = max(0, time() - strtotime($u['criado_em']));
        // Uma consulta por vez por post: evita baixar e processar o mesmo vídeo duas vezes.
        $lock = fopen(IgPostService::pubIgDir() . '/.lock_video_' . $id, 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            json_out(['status' => 'in_progress', 'segundos' => $desde]);
        }
        try {
            if (IgVideoAi::ultimaGeracao($id)['evento'] !== 'video_ia_iniciado') {
                json_out(['status' => 'in_progress', 'segundos' => $desde]); // outra consulta acabou de concluir
            }
            @set_time_limit(100);
            $c = IgVideoAi::consultar((string) ($u['payload']['id'] ?? ''));
            if ($c['status'] === 'in_progress') {
                json_out(['status' => 'in_progress', 'segundos' => $desde]);
            }
            if ($c['status'] === 'failed') {
                IgPostService::igLog($id, 'video_ia_falhou', ['id' => $u['payload']['id'] ?? null, 'erro' => $c['error']]);
                json_out(['status' => 'failed', 'error' => $c['error']]);
            }
            $wav  = IgVideoAi::caminhoNarracao($u['payload']['narracao_wav'] ?? null);
            $mp4  = IgVideoAi::aplicarMarca($c['bytes'], (string) ($u['payload']['titulo'] ?? ''), $wav, $u['payload']['narracao_texto'] ?? null,
                isset($u['payload']['tela_id']) ? (int) $u['payload']['tela_id'] : null);
            if ($wav) {
                @unlink($wav);
            }
            $cand = IgVideoAi::salvarCandidata($id, $mp4);
            IgPostService::igLog($id, 'video_ia_pronto', ['id' => $u['payload']['id'] ?? null, 'candidata' => $cand, 'segundos_geracao' => $desde]);
            json_out(['status' => 'completed', 'candidata' => $cand, 'url' => IgPostService::videoUrlPublica($cand)]);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    // ig_ia_video_usar
    $cand = (string) ($input['candidata'] ?? '');
    if (! IgVideoAi::candidataValida($id, $cand)) {
        json_out(['error' => 'Vídeo gerado não encontrado (expira em 1 dia). Gere de novo.'], 404);
    }
    $final = IgVideoAi::promover($id, $cand);
    db()->prepare("
        UPDATE ig_posts SET video_path=?, video_mime='video/mp4', media_type='reels', imagem_path=NULL, imagem_mime=NULL, atualizado_em=NOW()
        WHERE id=?
    ")->execute([$final, $id]);
    IgPostService::igLog($id, 'video_upload', ['path' => $final, 'mime' => 'video/mp4', 'origem' => 'ia']);
    audit_log($user, 'ig_ia_video_usar', 'ig_post', (string) $id);
    json_out(['ok' => true, 'video_url' => IgPostService::videoUrlPublica($final), 'video_mime' => 'video/mp4']);
}

// ── Piloto automático (configuração, próximos posts e ranking de assuntos) ──
if (in_array($action, ['ig_autopilot_get', 'ig_autopilot_salvar', 'ig_autopilot_preparar_agora'], true)) {
    require_once dirname(__DIR__, 2) . '/lib/Instagram/IgAutopilot.php';
    $user = require_ig_marketing($action);
    if ($action !== 'ig_autopilot_get') {
        require_not_demo();
    }

    if ($action === 'ig_autopilot_salvar') {
        $cfg = IgAutopilot::salvarConfig([
            'ativo'     => ! empty($input['ativo']),
            'dias'      => (array) ($input['dias'] ?? []),
            'hora'      => (int) ($input['hora'] ?? 9),
            'formatos'  => (array) ($input['formatos'] ?? []),
            'modo'      => (string) ($input['modo'] ?? 'avisar'),
            'email'     => (string) ($input['email'] ?? ''),
            'relatorio' => (string) ($input['relatorio'] ?? 'mensal'),
            'voz'       => (string) ($input['voz'] ?? 'masculina'),
        ]);
        audit_log($user, 'ig_autopilot_salvar', 'ig_autopilot', '1', '', ['ativo' => $cfg['ativo'], 'dias' => $cfg['dias'], 'hora' => $cfg['hora']]);
    }

    if ($action === 'ig_autopilot_preparar_agora') {
        $cfg = IgAutopilot::config();
        $agora = new DateTimeImmutable('now');
        $slots = IgAutopilot::slots($cfg + ['dias' => []], $agora, $agora->modify('+14 days'));
        if ($slots === []) {
            json_out(['error' => 'Escolha ao menos um dia da semana'], 400);
        }
        @set_time_limit(100);
        $r = IgAutopilot::prepararSlot($slots[0], IgAutopilot::formatoDoSlot($cfg, $slots[0]));
        audit_log($user, 'ig_autopilot_preparar_agora', 'ig_post', (string) ($r['post_id'] ?? ''));
        if (! $r['ok']) {
            json_out(['error' => $r['error'] ?? 'Falha ao preparar'], 502);
        }
        if (! empty($r['ja_existia'])) {
            json_out(['error' => 'O post de ' . $slots[0]->format('d/m H\h') . ' já foi preparado (#' . $r['post_id'] . ').'], 409);
        }
    }

    $cfg = IgAutopilot::config();
    $agora = new DateTimeImmutable('now');
    $proximos = [];
    foreach (array_slice(IgAutopilot::slots($cfg, $agora, $agora->modify('+21 days')), 0, 4) as $slot) {
        $st = db()->prepare("SELECT p.id, p.estado, p.tema, p.media_type, p.imagem_path, p.video_path FROM ig_post_log l
            JOIN ig_posts p ON p.id = l.post_id WHERE l.evento='autopilot_criado' AND l.payload_json LIKE ? LIMIT 1");
        $st->execute(['%"slot":"' . $slot->format('Y-m-d H:i:s') . '"%']);
        $p = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        $proximos[] = [
            'quando'  => $slot->format('Y-m-d H:i:s'),
            'formato' => IgAutopilot::formatoDoSlot($cfg, $slot),
            'post'    => $p ? [
                'id' => (int) $p['id'], 'estado' => $p['estado'], 'media_type' => $p['media_type'],
                'tema' => IgAutopilot::TEMAS[$p['tema']]['label'] ?? $p['tema'],
                'midia_pronta' => ($p['media_type'] === 'reels' ? (bool) $p['video_path'] : (bool) $p['imagem_path']),
            ] : null,
        ];
    }
    json_out([
        'ok'       => true,
        'config'   => $cfg,
        'proximos' => $proximos,
        'ranking'  => IgAutopilot::ranking($agora->modify('-365 days'), $agora),
        'posts_auto' => (int) db()->query("SELECT COUNT(*) FROM ig_posts WHERE origem='auto'")->fetchColumn(),
    ]);
}

// ── Acervo de telas reais do sistema ──
if (in_array($action, ['ig_acervo_listar', 'ig_acervo_upload', 'ig_acervo_salvar', 'ig_acervo_remover', 'ig_acervo_post'], true)) {
    require_once dirname(__DIR__, 2) . '/lib/Instagram/IgAcervo.php';
    $user = require_ig_marketing($action);
    if ($action !== 'ig_acervo_listar') {
        require_not_demo();
    }
    try {
        if ($action === 'ig_acervo_upload') {
            if (empty($_FILES['imagem']) || $_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
                json_out(['error' => 'Envie a imagem (PNG, JPEG ou WebP, até 8 MB)'], 400);
            }
            $t = IgAcervo::adicionar((string) file_get_contents($_FILES['imagem']['tmp_name']),
                (string) ($_POST['titulo'] ?? ''), (string) ($_POST['descricao'] ?? ''), (string) ($_POST['sistema'] ?? 'app'),
                (string) ($_POST['tipo'] ?? 'tela'));
            audit_log($user, 'ig_acervo_upload', 'ig_acervo', (string) $t['id'], $t['titulo']);
        } elseif ($action === 'ig_acervo_salvar') {
            IgAcervo::atualizar((int) ($input['id'] ?? 0), $input);
            audit_log($user, 'ig_acervo_salvar', 'ig_acervo', (string) ($input['id'] ?? ''));
        } elseif ($action === 'ig_acervo_remover') {
            IgAcervo::remover((int) ($input['id'] ?? 0));
            audit_log($user, 'ig_acervo_remover', 'ig_acervo', (string) ($input['id'] ?? ''));
        } elseif ($action === 'ig_acervo_post') {
            // Post "tela real" (sem IA): o print dentro de um celular/notebook com título e moldura.
            $id   = (int) ($input['post_id'] ?? 0);
            $post = $id > 0 ? IgPostService::getPost($id) : null;
            if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
                json_out(['error' => 'Salve o post (rascunho) antes'], 400);
            }
            $jpeg = IgAcervo::mockup((int) ($input['tela_id'] ?? 0), (string) ($input['titulo'] ?? ''));
            $name = $id . '_tela' . bin2hex(random_bytes(7)) . '.jpg';
            file_put_contents(IgPostService::pubIgDir() . '/' . $name, $jpeg);
            if (($input['destino'] ?? 'feed') === 'slide') {
                IgPostMedia::addSlide($id, $name, 'image/jpeg');
                IgPostService::igLog($id, 'carousel_slide', ['path' => $name, 'origem' => 'acervo', 'tela_id' => (int) $input['tela_id']]);
                json_out(['ok' => true, 'slides' => IgPostMedia::listForPost($id), 'count' => IgPostMedia::countSlides($id)]);
            }
            db()->prepare("UPDATE ig_posts SET imagem_path=?, imagem_mime='image/jpeg', atualizado_em=NOW() WHERE id=?")->execute([$name, $id]);
            IgPostService::igLog($id, 'imagem_upload', ['path' => $name, 'origem' => 'acervo', 'tela_id' => (int) $input['tela_id']]);
            json_out(['ok' => true, 'imagem_url' => IgPostService::imagemUrlPublica($name)]);
        }
    } catch (RuntimeException $e) {
        json_out(['error' => $e->getMessage()], 400);
    }
    json_out(['ok' => true, 'telas' => IgAcervo::listar(), 'sistemas' => IgAcervo::SISTEMAS, 'tipos' => IgAcervo::TIPOS]);
}

if ($action === 'ig_post_upload_video') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($_POST['post_id'] ?? $input['post_id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'post_id obrigatório'], 400);
    }
    $post = IgPostService::getPost($id);
    if (! $post || ! in_array($post['estado'], IgPostService::ESTADOS_EDITAVEIS, true)) {
        json_out(['error' => 'Post não editável'], 400);
    }
    if (IgPostService::mediaType($post) !== 'reels') {
        json_out(['error' => 'Selecione o formato Reels antes do upload'], 400);
    }
    if (empty($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        json_out(['error' => 'Envie um vídeo MP4 ou MOV (máx. 100 MB)'], 400);
    }
    $allowed = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES['video']['tmp_name']);
    finfo_close($finfo);
    if (! isset($allowed[$mime])) {
        json_out(['error' => 'Use MP4 (recomendado) ou MOV. Proporção 9:16, 5–90 segundos.'], 400);
    }
    $maxMb = 100;
    if ($_FILES['video']['size'] > $maxMb * 1024 * 1024) {
        json_out(['error' => "Vídeo muito grande (máx. {$maxMb} MB)"], 400);
    }
    $name = $id . '_r' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = IgPostService::pubIgDir() . '/' . $name;
    if (! move_uploaded_file($_FILES['video']['tmp_name'], $dest)) {
        json_out(['error' => 'Falha ao guardar vídeo'], 500);
    }
    db()->prepare("
        UPDATE ig_posts SET video_path=?, video_mime=?, media_type='reels', imagem_path=NULL, imagem_mime=NULL, atualizado_em=NOW()
        WHERE id=?
    ")->execute([$name, $mime, $id]);
    IgPostService::igLog($id, 'video_upload', ['path' => $name, 'mime' => $mime]);
    audit_log($user, 'ig_post_upload_video', 'ig_post', (string) $id);
    json_out([
        'ok'        => true,
        'video_url' => IgPostService::videoUrlPublica($name),
        'video_mime'=> $mime,
    ]);
}

if ($action === 'ig_post_gerar_sugestoes') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    $briefing = trim((string) ($input['briefing'] ?? $post['briefing'] ?? ''));
    if ($briefing === '') {
        json_out(['error' => 'Informe um briefing/tema para a IA'], 400);
    }
    $bPublico = trim((string) ($input['briefing_publico'] ?? $post['briefing_publico'] ?? ''));
    $bTom     = trim((string) ($input['briefing_tom'] ?? $post['briefing_tom'] ?? ''));
    $bCta     = trim((string) ($input['briefing_cta'] ?? $post['briefing_cta'] ?? ''));
    $gen = InstagramContentGenerator::gerar($briefing, $bTom !== '' ? $bTom : null, $bPublico !== '' ? $bPublico : null, $bCta !== '' ? $bCta : null);
    if (! $gen['ok']) {
        json_out(['error' => $gen['error'] ?? 'Falha na IA'], 502);
    }
    $pdo = db();
    $pdo->prepare('DELETE FROM ig_post_sugestoes WHERE post_id = ?')->execute([$id]);
    $ord = 1;
    foreach ($gen['sugestoes'] as $s) {
        $pdo->prepare('INSERT INTO ig_post_sugestoes (post_id, ordem, legenda, hashtags) VALUES (?,?,?,?)')
            ->execute([$id, $ord++, $s['legenda'], $s['hashtags']]);
    }
    $pdo->prepare("
        UPDATE ig_posts SET briefing=?, briefing_publico=?, briefing_tom=?, briefing_cta=?,
            estado='sugestoes_ia', atualizado_em=NOW() WHERE id=?
    ")->execute([
        $briefing,
        $bPublico !== '' ? $bPublico : null,
        $bTom !== '' ? $bTom : null,
        $bCta !== '' ? $bCta : null,
        $id,
    ]);
    audit_log($user, 'ig_post_gerar_ia', 'ig_post', (string) $id);
    json_out(['ok' => true, 'sugestoes' => $gen['sugestoes']]);
}

if ($action === 'ig_post_escolher_sugestao') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $postId = (int) ($input['post_id'] ?? 0);
    $sugId  = (int) ($input['sugestao_id'] ?? 0);
    $st = db()->prepare('SELECT * FROM ig_post_sugestoes WHERE id = ? AND post_id = ?');
    $st->execute([$sugId, $postId]);
    $sug = $st->fetch(PDO::FETCH_ASSOC);
    if (! $sug) {
        json_out(['error' => 'Sugestão não encontrada'], 404);
    }
    db()->prepare('UPDATE ig_post_sugestoes SET escolhida=0 WHERE post_id=?')->execute([$postId]);
    db()->prepare('UPDATE ig_post_sugestoes SET escolhida=1 WHERE id=?')->execute([$sugId]);
    db()->prepare("
        UPDATE ig_posts SET legenda=?, hashtags=?, estado='em_revisao', atualizado_em=NOW() WHERE id=?
    ")->execute([$sug['legenda'], $sug['hashtags'], $postId]);
    audit_log($user, 'ig_post_escolher_sugestao', 'ig_post', (string) $postId);
    json_out(['ok' => true]);
}

if ($action === 'ig_post_preview') {
    require_ig_marketing($action);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    $caption = InstagramContentGenerator::montarCaptionFinal(
        (string) ($post['legenda'] ?? ''),
        $post['hashtags'] ?? null
    );
    json_out([
        'imagem_url'       => IgPostService::imagemUrlPublica($post['imagem_path'] ?? null),
        'caption'          => $caption,
        'caption_truncada' => mb_strlen($caption) > 125 ? mb_substr($caption, 0, 122) . '…' : $caption,
        'estado'           => $post['estado'],
    ]);
}

if ($action === 'ig_post_aprovar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $publishAt = trim((string) ($input['publish_at'] ?? ''));
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    if (! in_array($post['estado'], ['em_revisao', 'sugestoes_ia', 'falha'], true)) {
        json_out(['error' => 'Estado inválido para aprovação'], 400);
    }
    if (! IgPostService::postTemMidia($post) || empty($post['legenda'])) {
        json_out(['error' => 'Mídia (imagem ou carrossel 2+) e legenda são obrigatórias'], 400);
    }
    $dt = null;
    $estado = 'aprovado';
    if ($publishAt !== '') {
        $ts = strtotime($publishAt);
        if ($ts === false) {
            json_out(['error' => 'Data/hora inválida'], 400);
        }
        $dt = date('Y-m-d H:i:s', $ts);
        if ($ts > time()) {
            $estado = 'agendado';
        }
    }
    db()->prepare("
        UPDATE ig_posts SET estado=?, publish_at=?, aprovado_por=?, aprovado_em=NOW(), erro_msg=NULL, atualizado_em=NOW()
        WHERE id=?
    ")->execute([$estado, $dt, $user['id'], $id]);
    audit_log($user, 'ig_post_aprovar', 'ig_post', (string) $id, '', ['estado' => $estado, 'publish_at' => $dt]);
    json_out(['ok' => true, 'estado' => $estado]);
}

if ($action === 'ig_post_rejeitar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $motivo = trim((string) ($input['motivo'] ?? ''));
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    db()->prepare("UPDATE ig_posts SET estado='rascunho', rejeicao_motivo=?, atualizado_em=NOW() WHERE id=?")
        ->execute([$motivo ?: null, $id]);
    audit_log($user, 'ig_post_rejeitar', 'ig_post', (string) $id, '', ['motivo' => $motivo]);
    json_out(['ok' => true]);
}

if ($action === 'ig_post_agendar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $publishAt = trim((string) ($input['publish_at'] ?? ''));
    $ts = strtotime($publishAt);
    if ($ts === false || $ts <= time()) {
        json_out(['error' => 'Informe data/hora futura'], 400);
    }
    db()->prepare("UPDATE ig_posts SET estado='agendado', publish_at=?, atualizado_em=NOW() WHERE id=? AND estado IN ('em_revisao','aprovado','falha')")
        ->execute([date('Y-m-d H:i:s', $ts), $id]);
    audit_log($user, 'ig_post_agendar', 'ig_post', (string) $id);
    json_out(['ok' => true]);
}

if ($action === 'ig_post_publicar_agora') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Post não encontrado'], 404);
    }
    if (! IgPostService::postTemMidia($post) || empty($post['legenda'])) {
        json_out(['error' => 'Mídia e legenda são obrigatórias'], 400);
    }
    db()->prepare("UPDATE ig_posts SET estado='aprovado', publish_at=NOW(), aprovado_por=?, aprovado_em=NOW(), erro_msg=NULL WHERE id=?")
        ->execute([$user['id'], $id]);
    ig_dispatch_publicar($id, $user, 'ig_post_publicar');
}

if ($action === 'ig_post_cancelar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post || $post['estado'] === 'publicado') {
        json_out(['error' => 'Não é possível cancelar'], 400);
    }
    db()->prepare("UPDATE ig_posts SET estado='rascunho', publish_at=NULL, atualizado_em=NOW() WHERE id=?")
        ->execute([$id]);
    audit_log($user, 'ig_post_cancelar', 'ig_post', (string) $id);
    json_out(['ok' => true]);
}

if ($action === 'ig_post_retry') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = IgPostService::getPost($id);
    if (! $post || $post['estado'] !== 'falha') {
        json_out(['error' => 'Somente posts em falha podem ser reenviados'], 400);
    }
    db()->prepare("UPDATE ig_posts SET estado='aprovado', erro_msg=NULL WHERE id=?")->execute([$id]);
    ig_dispatch_publicar($id, $user, 'ig_post_retry');
}

if ($action === 'ig_post_excluir') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? $input['post_id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'id obrigatório'], 400);
    }
    $r = IgPostService::excluirPost($id);
    if (! empty($r['error'])) {
        json_out(['error' => $r['error']], 400);
    }
    audit_log($user, 'ig_post_excluir', 'ig_post', (string) $id);
    json_out(['ok' => true]);
}

if ($action === 'ig_claude_ia_status') {
    require_ig_marketing($action);
    require_once __DIR__ . '/../../lib/ClaudeBillingStatus.php';
    json_out(ClaudeBillingStatus::getStatus());
}
