<?php

declare(strict_types=1);

/**
 * AquaIOT — Instagram Marketing (MVP)
 * Acesso: administradores com painel completo, aba instagram ou perfil marketing_instagram.
 */

require_once dirname(__DIR__, 2) . '/lib/Instagram/IgMarketingAcl.php';
require_once dirname(__DIR__, 2) . '/lib/Instagram/IgPostService.php';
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
    if (! $res['ok'] || empty($res['data']['data']['scopes']) || ! is_array($res['data']['data']['scopes'])) {
        return [];
    }

    return $res['data']['data']['scopes'];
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
    json_out([
        'ligada'        => $ligada,
        'token_valido'  => $tokenOk,
        'username'      => $username,
        'ig_user_id'    => $conta['ig_user_id'] ?? null,
        'token_expira'  => $expira,
        'meta_config'   => ig_meta_app_id() !== '' && ig_meta_app_secret() !== '',
        'redirect_uri'  => ig_oauth_redirect_uri(),
    ]);
}

if ($action === 'ig_post_listar') {
    require_ig_marketing($action);
    $estado = trim((string) ($input['estado'] ?? $_GET['estado'] ?? ''));
    $limit  = min(100, max(1, (int) ($input['limit'] ?? $_GET['limit'] ?? 50)));
    $sql    = 'SELECT id, estado, briefing, legenda, hashtags, imagem_path, publish_at, publicado_em,
                      ig_media_id, ig_permalink, erro_msg, criado_em, atualizado_em, criado_por, aprovado_por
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
    if ($post['estado'] === 'publicado' && empty($post['ig_permalink']) && ! empty($post['ig_media_id'])) {
        $post['ig_permalink'] = IgPostService::resolverPermalink($post);
    }
    $post['caption_preview'] = InstagramContentGenerator::montarCaptionFinal(
        (string) ($post['legenda'] ?? ''),
        $post['hashtags'] ?? null
    );
    json_out(['post' => $post]);
}

if ($action === 'ig_post_salvar') {
    $user = require_ig_marketing($action);
    require_not_demo();
    $id       = (int) ($input['id'] ?? 0);
    $briefing = trim((string) ($input['briefing'] ?? ''));
    $legenda  = trim((string) ($input['legenda'] ?? ''));
    $hashtags = trim((string) ($input['hashtags'] ?? ''));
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
            UPDATE ig_posts SET briefing=?, legenda=?, hashtags=?, estado=?, atualizado_em=NOW() WHERE id=?
        ')->execute([
            $briefing ?: $post['briefing'],
            $legenda !== '' ? InstagramContentGenerator::sanitizeCaption($legenda) : $post['legenda'],
            $hashtags !== '' ? InstagramContentGenerator::sanitizeHashtags($hashtags) : $post['hashtags'],
            $legenda !== '' ? 'em_revisao' : ($post['estado'] === 'rascunho' ? 'rascunho' : 'em_revisao'),
            $id,
        ]);
        json_out(['ok' => true, 'id' => $id]);
    }

    $pdo->prepare("
        INSERT INTO ig_posts (conta_id, estado, briefing, legenda, hashtags, criado_por)
        VALUES (1, 'rascunho', ?, ?, ?, ?)
    ")->execute([
        $briefing ?: null,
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
    $gen = InstagramContentGenerator::gerar($briefing);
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
    $pdo->prepare("UPDATE ig_posts SET briefing=?, estado='sugestoes_ia', atualizado_em=NOW() WHERE id=?")
        ->execute([$briefing, $id]);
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
    if (empty($post['imagem_path']) || empty($post['legenda'])) {
        json_out(['error' => 'Imagem e legenda são obrigatórias'], 400);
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
    if (empty($post['imagem_path']) || empty($post['legenda'])) {
        json_out(['error' => 'Imagem e legenda são obrigatórias'], 400);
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
