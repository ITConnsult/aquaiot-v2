<?php

declare(strict_types=1);

/**
 * Relatório mensal Instagram @aqua.iot (HTML para impressão/PDF).
 * URL: ig_relatorio_instagram.php?meses=1
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Instagram/IgInsightsAdvisor.php';
require_once __DIR__ . '/lib/Instagram/IgMarketingAcl.php';
require_once __DIR__ . '/lib/Instagram/IgPostService.php';

session_start();
if (empty($_SESSION['aq_id']) || empty($_SESSION['aq_admin'])) {
    header('Location: login.php');
    exit;
}
if (! ig_marketing_session_has_access('ig_insights_resumo')) {
    http_response_code(403);
    echo 'Sem permissão';
    exit;
}

$meses = max(1, min(12, (int) ($_GET['meses'] ?? 1)));
$d     = IgInsightsAdvisor::dadosRelatorioMensal($meses);
$t     = $d['totais'];
$m     = $d['medias'];
$c     = $d['contagem'];
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Relatório Instagram — AquaIOT</title>
  <style>
    body{font-family:Inter,system-ui,sans-serif;margin:2rem;color:#111;max-width:900px}
    h1{font-size:1.35rem;margin:0 0 .25rem}
    .sub{color:#555;font-size:.85rem;margin-bottom:1.5rem}
    .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-bottom:1.5rem}
    .tile{border:1px solid #ddd;border-radius:8px;padding:.75rem;text-align:center}
    .tile strong{display:block;font-size:1.25rem}
    .tile span{font-size:.7rem;color:#666;text-transform:uppercase}
    table{width:100%;border-collapse:collapse;font-size:.8rem}
    th,td{border:1px solid #ddd;padding:.45rem .5rem;text-align:left}
    th{background:#f4f6f8}
    @media print{body{margin:1rem}a{color:inherit;text-decoration:none}}
  </style>
</head>
<body>
  <h1>Instagram @aqua.iot</h1>
  <p class="sub">Relatório — <?= htmlspecialchars($d['periodo'], ENT_QUOTES, 'UTF-8') ?> · gerado <?= date('d/m/Y H:i') ?></p>

  <div class="grid">
    <div class="tile"><strong><?= (int) $t['reach'] ?></strong><span>Alcance total</span></div>
    <div class="tile"><strong><?= (int) $t['saves'] ?></strong><span>Saves total</span></div>
    <div class="tile"><strong><?= (int) $t['views'] ?></strong><span>Views total</span></div>
    <div class="tile"><strong><?= (int) $c['publicados'] ?></strong><span>Posts publicados</span></div>
  </div>
  <p style="font-size:.85rem;color:#444">Média por post com métricas: alcance <strong><?= htmlspecialchars((string) $m['reach'], ENT_QUOTES, 'UTF-8') ?></strong>,
    saves <strong><?= htmlspecialchars((string) $m['saves'], ENT_QUOTES, 'UTF-8') ?></strong>,
    views <strong><?= htmlspecialchars((string) $m['views'], ENT_QUOTES, 'UTF-8') ?></strong>
    (<?= (int) $c['com_metricas'] ?> post(s)).</p>

  <table>
    <thead>
      <tr>
        <th>Data</th>
        <th>Tipo</th>
        <th>Alcance</th>
        <th>Saves</th>
        <th>Views</th>
        <th>Curtidas</th>
        <th>Título</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($d['posts'] === []): ?>
      <tr><td colspan="7">Nenhum post no período.</td></tr>
      <?php else: ?>
      <?php foreach ($d['posts'] as $p): ?>
      <tr>
        <td><?= htmlspecialchars(substr((string) ($p['publicado_em'] ?? ''), 0, 16), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) ($p['media_type'] ?? 'feed'), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= $p['ig_reach'] !== null ? (int) $p['ig_reach'] : '—' ?></td>
        <td><?= $p['ig_saves'] !== null ? (int) $p['ig_saves'] : '—' ?></td>
        <td><?= $p['ig_views'] !== null ? (int) $p['ig_views'] : '—' ?></td>
        <td><?= $p['ig_likes'] !== null ? (int) $p['ig_likes'] : '—' ?></td>
        <td><?= htmlspecialchars(mb_substr((string) ($p['legenda'] ?: $p['briefing'] ?: '—'), 0, 60), ENT_QUOTES, 'UTF-8') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
  <p style="margin-top:1.5rem;font-size:.75rem;color:#888">AquaIOT · <a href="admin.php#instagram">Voltar ao painel</a></p>
</body>
</html>
