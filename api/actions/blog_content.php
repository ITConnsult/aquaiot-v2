<?php

declare(strict_types=1);

/**
 * AquaIOT — Blog landing (conteúdo com IA)
 * Acesso: administradores com painel completo ou aba blog.
 */

require_once dirname(__DIR__, 2) . '/lib/Blog/BlogMarketingAcl.php';
require_once dirname(__DIR__, 2) . '/lib/Blog/BlogPostService.php';
require_once dirname(__DIR__, 2) . '/lib/Blog/BlogContentGenerator.php';

function blog_post_row_json(array $row): array
{
    return [
        'id'           => (int) $row['id'],
        'estado'       => (string) $row['estado'],
        'briefing'     => $row['briefing'] ?? null,
        'titulo'       => $row['titulo'] ?? null,
        'slug'         => $row['slug'] ?? null,
        'meta_desc'    => $row['meta_desc'] ?? null,
        'emoji'        => $row['emoji'] ?? null,
        'readtime'     => $row['readtime'] ?? null,
        'publish_at'   => $row['publish_at'] ?? null,
        'publicado_em' => $row['publicado_em'] ?? null,
        'publicado_url'=> $row['publicado_url'] ?? null,
        'capa_url'     => ($row['estado'] ?? '') === 'publicado' && ($c = aquaiot_blog_cover((string) ($row['slug'] ?? ''))) ? $c['path'] : null,
        'erro_msg'     => $row['erro_msg'] ?? null,
        'criado_em'    => $row['criado_em'] ?? null,
        'atualizado_em'=> $row['atualizado_em'] ?? null,
    ];
}

/** Resumo leve de sugestão para a UI (sem corpo HTML completo). */
function blog_sugestao_api_row(array $row): array
{
    $excerpt = '';
    if (! empty($row['corpo_html'])) {
        $txt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $row['corpo_html'])) ?? '');
        if ($txt !== '') {
            $excerpt = mb_strlen($txt) > 220 ? mb_substr($txt, 0, 217) . '…' : $txt;
        }
    }

    return [
        'id'        => (int) ($row['id'] ?? 0),
        'ordem'     => (int) ($row['ordem'] ?? 0),
        'titulo'    => (string) ($row['titulo'] ?? ''),
        'slug'      => (string) ($row['slug'] ?? ''),
        'meta_desc' => (string) ($row['meta_desc'] ?? ''),
        'emoji'     => (string) ($row['emoji'] ?? ''),
        'readtime'  => (string) ($row['readtime'] ?? ''),
        'escolhida' => (int) ($row['escolhida'] ?? 0),
        'excerpt'   => $excerpt,
    ];
}

if ($action === 'blog_post_listar') {
    require_blog_marketing($action);
    $estado = trim((string) ($input['estado'] ?? $_GET['estado'] ?? ''));
    $limit  = min(100, max(1, (int) ($input['limit'] ?? $_GET['limit'] ?? 50)));
    $sql    = 'SELECT id, estado, briefing, titulo, slug, meta_desc, emoji, readtime,
                      publish_at, publicado_em, publicado_url, erro_msg, criado_em, atualizado_em
               FROM blog_posts';
    $params = [];
    if ($estado !== '') {
        $sql .= ' WHERE estado = ?';
        $params[] = $estado;
    }
    $sql .= ' ORDER BY COALESCE(publicado_em, publish_at, criado_em) DESC LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    json_out(['posts' => array_map('blog_post_row_json', $rows ?: [])]);
}

if ($action === 'blog_post_get') {
    require_blog_marketing($action);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    $st = db()->prepare('SELECT id, ordem, titulo, slug, meta_desc, emoji, readtime, escolhida, corpo_html FROM blog_post_sugestoes WHERE post_id = ? ORDER BY ordem');
    $st->execute([$id]);
    $post['sugestoes'] = array_map('blog_sugestao_api_row', $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    $post['faq']       = BlogPostService::decodeFaq($post);
    $capa = $post['estado'] === 'publicado' ? aquaiot_blog_cover((string) $post['slug']) : null;
    $post['capa_url']  = $capa['path'] ?? null;
    json_out(['post' => $post]);
}

if ($action === 'blog_post_salvar') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $id       = (int) ($input['id'] ?? 0);
    $briefing = trim((string) ($input['briefing'] ?? ''));
    $titulo   = trim((string) ($input['titulo'] ?? ''));
    $slugIn   = trim((string) ($input['slug'] ?? ''));
    $meta     = trim((string) ($input['meta_desc'] ?? ''));
    $emoji    = trim((string) ($input['emoji'] ?? ''));
    $readtime = trim((string) ($input['readtime'] ?? ''));
    $corpo    = trim((string) ($input['corpo_html'] ?? ''));
    $bPublico = trim((string) ($input['briefing_publico'] ?? ''));
    $bTom     = trim((string) ($input['briefing_tom'] ?? ''));
    $bCta     = trim((string) ($input['briefing_cta'] ?? ''));
    $faqRaw   = $input['faq'] ?? null;
    $faqJson  = null;
    if (is_array($faqRaw)) {
        $faqJson = json_encode(BlogContentGenerator::sanitizeFaq($faqRaw), JSON_UNESCAPED_UNICODE);
    }
    $pdo = db();

    if ($id > 0) {
        $post = BlogPostService::getPost($id);
        if (! $post) {
            json_out(['error' => 'Artigo não encontrado'], 404);
        }
        if (! in_array($post['estado'], BlogPostService::ESTADOS_EDITAVEIS, true)) {
            json_out(['error' => 'Artigo não pode ser editado neste estado'], 400);
        }
        $slug = $slugIn !== '' ? BlogContentGenerator::slugify($slugIn) : ($post['slug'] ?? '');
        if ($slug !== '' && $slug !== ($post['slug'] ?? '') && ! BlogPostService::slugDisponivel($slug, $id)) {
            json_out(['error' => 'Slug já em uso'], 400);
        }
        $novoEstado = $post['estado'];
        if ($titulo !== '' || $corpo !== '') {
            $novoEstado = 'em_revisao';
        }
        $pdo->prepare('
            UPDATE blog_posts SET briefing=?, briefing_publico=?, briefing_tom=?, briefing_cta=?,
                titulo=?, slug=?, meta_desc=?, emoji=?, readtime=?, corpo_html=?, faq_json=?, estado=?, atualizado_em=NOW()
            WHERE id=?
        ')->execute([
            $briefing !== '' ? $briefing : $post['briefing'],
            $bPublico !== '' ? $bPublico : ($post['briefing_publico'] ?? null),
            $bTom !== '' ? $bTom : ($post['briefing_tom'] ?? null),
            $bCta !== '' ? $bCta : ($post['briefing_cta'] ?? null),
            $titulo !== '' ? BlogContentGenerator::sanitizeText($titulo, 255) : $post['titulo'],
            $slug !== '' ? $slug : $post['slug'],
            $meta !== '' ? BlogContentGenerator::sanitizeText($meta, 320) : $post['meta_desc'],
            $emoji !== '' ? mb_substr($emoji, 0, 4) : $post['emoji'],
            $readtime !== '' ? BlogContentGenerator::sanitizeText($readtime, 16) : $post['readtime'],
            $corpo !== '' ? BlogContentGenerator::sanitizeHtml($corpo) : $post['corpo_html'],
            $faqJson ?? $post['faq_json'],
            $novoEstado,
            $id,
        ]);
        audit_log($user, 'blog_post_salvar', 'blog_post', (string) $id);
        json_out(['ok' => true, 'id' => $id]);
    }

    $slug = $slugIn !== '' ? BlogContentGenerator::slugify($slugIn) : '';
    if ($slug !== '' && ! BlogPostService::slugDisponivel($slug, 0)) {
        json_out(['error' => 'Slug já em uso'], 400);
    }
    $pdo->prepare("
        INSERT INTO blog_posts (estado, briefing, briefing_publico, briefing_tom, briefing_cta,
            titulo, slug, meta_desc, emoji, readtime, corpo_html, faq_json, criado_por)
        VALUES ('rascunho', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        $briefing ?: null,
        $bPublico ?: null,
        $bTom ?: null,
        $bCta ?: null,
        $titulo !== '' ? BlogContentGenerator::sanitizeText($titulo, 255) : null,
        $slug !== '' ? $slug : null,
        $meta !== '' ? BlogContentGenerator::sanitizeText($meta, 320) : null,
        $emoji !== '' ? mb_substr($emoji, 0, 4) : null,
        $readtime !== '' ? BlogContentGenerator::sanitizeText($readtime, 16) : null,
        $corpo !== '' ? BlogContentGenerator::sanitizeHtml($corpo) : null,
        $faqJson,
        $user['id'],
    ]);
    $newId = (int) $pdo->lastInsertId();
    audit_log($user, 'blog_post_criar', 'blog_post', (string) $newId);
    json_out(['ok' => true, 'id' => $newId]);
}

if ($action === 'blog_post_gerar_sugestoes') {
    $user = require_blog_marketing($action);
    require_not_demo();
    @set_time_limit(600);
    $id = (int) ($input['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    $briefing = trim((string) ($input['briefing'] ?? $post['briefing'] ?? ''));
    if ($briefing === '') {
        json_out(['error' => 'Informe um briefing/tema para a IA'], 400);
    }
    // Assunto que o blog já tem: avisa antes de gerar (a pessoa pode insistir com "forcar").
    if (empty($input['forcar']) && ($rep = BlogContentGenerator::temaRepetido($briefing, $id)) !== null) {
        json_out(['error' => 'Já existe um artigo sobre esse assunto: ' . $rep['titulo'], 'repetido' => $rep]); // 200: o painel só lê os detalhes de respostas ok
    }
    $bPublico = trim((string) ($input['briefing_publico'] ?? $post['briefing_publico'] ?? ''));
    $bTom     = trim((string) ($input['briefing_tom'] ?? $post['briefing_tom'] ?? ''));
    $bCta     = trim((string) ($input['briefing_cta'] ?? $post['briefing_cta'] ?? ''));
    $gen = BlogContentGenerator::gerar(
        $briefing,
        $bTom !== '' ? $bTom : null,
        $bPublico !== '' ? $bPublico : null,
        $bCta !== '' ? $bCta : null
    );
    if (! $gen['ok']) {
        json_out(['error' => $gen['error'] ?? 'Falha na IA'], 502);
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM blog_post_sugestoes WHERE post_id = ?')->execute([$id]);
        $ord = 1;
        $stored = [];
        $ins = $pdo->prepare('
            INSERT INTO blog_post_sugestoes (post_id, ordem, titulo, slug, meta_desc, emoji, readtime, corpo_html, faq_json)
            VALUES (?,?,?,?,?,?,?,?,?)
        ');
        foreach ($gen['sugestoes'] as $s) {
            $slug = BlogPostService::slugUnico((string) $s['slug'], $id);
            $ins->execute([
                $id,
                $ord,
                $s['titulo'],
                $slug,
                $s['meta_desc'],
                $s['emoji'],
                $s['readtime'],
                $s['corpo_html'],
                ! empty($s['faq']) ? json_encode($s['faq'], JSON_UNESCAPED_UNICODE) : null,
            ]);
            $rowId = (int) $pdo->lastInsertId();
            $stored[] = blog_sugestao_api_row([
                'id'         => $rowId,
                'ordem'      => $ord,
                'titulo'     => $s['titulo'],
                'slug'       => $slug,
                'meta_desc'  => $s['meta_desc'],
                'emoji'      => $s['emoji'],
                'readtime'   => $s['readtime'],
                'corpo_html' => $s['corpo_html'],
                'escolhida'  => 0,
            ]);
            $ord++;
        }
        if ($stored === []) {
            throw new RuntimeException('Nenhuma sugestão foi salva');
        }
        $pdo->prepare("
            UPDATE blog_posts SET briefing=?, briefing_publico=?, briefing_tom=?, briefing_cta=?,
                estado='sugestoes_ia', atualizado_em=NOW() WHERE id=?
        ")->execute([
            $briefing,
            $bPublico !== '' ? $bPublico : null,
            $bTom !== '' ? $bTom : null,
            $bCta !== '' ? $bCta : null,
            $id,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[blog_post_gerar_sugestoes] ' . $e->getMessage());
        json_out(['error' => 'Falha ao salvar sugestões: ' . $e->getMessage()], 500);
    }
    audit_log($user, 'blog_post_gerar_ia', 'blog_post', (string) $id);
    json_out(['ok' => true, 'sugestoes' => $stored, 'count' => count($stored)]);
}

if ($action === 'blog_post_escolher_sugestao') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $postId = (int) ($input['post_id'] ?? 0);
    $sugId  = (int) ($input['sugestao_id'] ?? 0);
    $st = db()->prepare('SELECT * FROM blog_post_sugestoes WHERE id = ? AND post_id = ?');
    $st->execute([$sugId, $postId]);
    $sug = $st->fetch(PDO::FETCH_ASSOC);
    if (! $sug) {
        json_out(['error' => 'Sugestão não encontrada'], 404);
    }
    db()->prepare('UPDATE blog_post_sugestoes SET escolhida=0 WHERE post_id=?')->execute([$postId]);
    db()->prepare('UPDATE blog_post_sugestoes SET escolhida=1 WHERE id=?')->execute([$sugId]);
    db()->prepare("
        UPDATE blog_posts SET titulo=?, slug=?, meta_desc=?, emoji=?, readtime=?, corpo_html=?, faq_json=?,
            estado='em_revisao', atualizado_em=NOW() WHERE id=?
    ")->execute([
        $sug['titulo'],
        $sug['slug'],
        $sug['meta_desc'],
        $sug['emoji'],
        $sug['readtime'],
        $sug['corpo_html'],
        $sug['faq_json'],
        $postId,
    ]);
    audit_log($user, 'blog_post_escolher_sugestao', 'blog_post', (string) $postId);
    json_out(['ok' => true]);
}

if ($action === 'blog_post_preview') {
    require_blog_marketing($action);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    json_out([
        'titulo'    => $post['titulo'] ?? '',
        'slug'      => $post['slug'] ?? '',
        'meta_desc' => $post['meta_desc'] ?? '',
        'emoji'     => $post['emoji'] ?? '💧',
        'readtime'  => $post['readtime'] ?? '',
        'corpo_html'=> $post['corpo_html'] ?? '',
        'estado'    => $post['estado'] ?? '',
    ]);
}

if ($action === 'blog_post_aprovar') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    if (! in_array($post['estado'], ['em_revisao', 'sugestoes_ia', 'falha'], true)) {
        json_out(['error' => 'Estado inválido para aprovação'], 400);
    }
    if (empty($post['titulo']) || empty($post['corpo_html'])) {
        json_out(['error' => 'Título e corpo são obrigatórios'], 400);
    }
    $slug = BlogContentGenerator::slugify((string) ($post['slug'] ?? $post['titulo'] ?? ''));
    if ($slug === '') {
        json_out(['error' => 'Slug inválido'], 400);
    }
    if (! BlogPostService::slugDisponivel($slug, $id)) {
        $slug = BlogPostService::slugUnico($slug, $id);
    }
    db()->prepare("
        UPDATE blog_posts SET slug=?, estado='aprovado', aprovado_por=?, aprovado_em=NOW(), erro_msg=NULL, atualizado_em=NOW()
        WHERE id=?
    ")->execute([$slug, $user['id'], $id]);
    audit_log($user, 'blog_post_aprovar', 'blog_post', (string) $id);
    json_out(['ok' => true, 'slug' => $slug]);
}

if ($action === 'blog_post_rejeitar') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $motivo = trim((string) ($input['motivo'] ?? ''));
    db()->prepare("UPDATE blog_posts SET estado='rascunho', rejeicao_motivo=?, atualizado_em=NOW() WHERE id=?")
        ->execute([$motivo !== '' ? $motivo : null, $id]);
    audit_log($user, 'blog_post_rejeitar', 'blog_post', (string) $id);
    json_out(['ok' => true]);
}

if ($action === 'blog_post_publicar_agora') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    if ($post['estado'] === 'em_revisao' || $post['estado'] === 'sugestoes_ia') {
        $slug = BlogContentGenerator::slugify((string) ($post['slug'] ?? $post['titulo'] ?? ''));
        if ($slug === '' || ! BlogPostService::slugDisponivel($slug, $id)) {
            $slug = BlogPostService::slugUnico((string) ($post['titulo'] ?? 'artigo'), $id);
        }
        db()->prepare("UPDATE blog_posts SET slug=?, estado='aprovado', aprovado_por=?, aprovado_em=NOW() WHERE id=?")
            ->execute([$slug, $user['id'], $id]);
    } elseif ($post['estado'] !== 'aprovado' && $post['estado'] !== 'falha') {
        json_out(['error' => 'Aprove o artigo antes de publicar'], 400);
    }
    $r = BlogPostService::publicar($id);
    if (! $r['ok']) {
        db()->prepare("UPDATE blog_posts SET estado='falha', erro_msg=?, atualizado_em=NOW() WHERE id=?")
            ->execute([$r['error'] ?? 'Erro', $id]);
        json_out(['error' => $r['error'] ?? 'Falha na publicação'], 500);
    }
    audit_log($user, 'blog_post_publicar', 'blog_post', (string) $id, '', ['url' => $r['url'] ?? '']);
    json_out(['ok' => true, 'url' => $r['url'] ?? '', 'gsc' => $r['gsc'] ?? null]);
}

if ($action === 'blog_post_capa') {
    // Gera (ou troca) a capa com IA de um artigo publicado e atualiza o sitemap de imagens.
    $user = require_blog_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post || $post['estado'] !== 'publicado') {
        json_out(['error' => 'Só artigos publicados têm capa'], 400);
    }
    @set_time_limit(180);
    $c = BlogCover::gerar((string) $post['slug'], (string) $post['titulo'], (string) ($post['meta_desc'] ?? ''));
    BlogPostService::blogLog($id, $c['ok'] ? 'capa_gerada' : 'capa_falhou', $c);
    if (! $c['ok']) {
        json_out(['error' => $c['error'] ?? 'Falha ao gerar a capa'], 502);
    }
    aquaiot_site_sitemap_write();
    audit_log($user, 'blog_post_capa', 'blog_post', (string) $id);
    $capa = aquaiot_blog_cover((string) $post['slug']);
    json_out(['ok' => true, 'capa_url' => $capa['path'] ?? null]);
}

if ($action === 'blog_post_excluir') {
    $user = require_blog_marketing($action);
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $post = BlogPostService::getPost($id);
    if (! $post) {
        json_out(['error' => 'Artigo não encontrado'], 404);
    }
    if ($post['estado'] === 'publicado') {
        json_out(['error' => 'Artigos publicados não podem ser excluídos pelo painel'], 400);
    }
    BlogPostService::excluir($id);
    audit_log($user, 'blog_post_excluir', 'blog_post', (string) $id);
    json_out(['ok' => true]);
}
