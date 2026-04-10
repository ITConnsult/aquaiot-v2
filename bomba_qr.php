<?php
/**
 * AquaIOT — Ficha de Equipamento via QR Code (R11)
 * Acesso público (sem login) — autenticação por token HMAC
 */
require_once __DIR__ . '/config.php';

$bomba_id = intval($_GET['id'] ?? 0);
$token    = preg_replace('/[^a-f0-9]/i', '', $_GET['t'] ?? '');

$secret   = defined('APP_KEY') ? APP_KEY : (DB_PASS . DB_NAME);
$expected = hash_hmac('sha256', 'bomba:' . $bomba_id, $secret);

if (!$bomba_id || !hash_equals($expected, $token)) {
    http_response_code(403);
    die('Link inválido ou expirado.');
}

$pdo = db();
$st  = $pdo->prepare('SELECT b.*, c.nome AS cond_nome FROM aq_cond_bombas b
    JOIN aq_condominios c ON c.id = b.condominio_id WHERE b.id = ?');
$st->execute([$bomba_id]);
$b = $st->fetch(PDO::FETCH_ASSOC);
if (!$b) { http_response_code(404); die('Bomba não encontrada.'); }

// Últimas 10 manutenções do sistema vinculado
$manut = [];
if ($b['sistema_codigo']) {
    $sm = $pdo->prepare('SELECT m.*, f.nome AS fornecedor_nome FROM aq_manutencoes m
        LEFT JOIN aq_fornecedores f ON f.id = m.fornecedor_id
        WHERE m.sistema_codigo = ? ORDER BY m.data_inicio DESC LIMIT 10');
    $sm->execute([$b['sistema_codigo']]);
    $manut = $sm->fetchAll(PDO::FETCH_ASSOC);
}

$esc   = fn($v) => htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
$fmtDt = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ficha da Bomba — AquaIOT</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#050b16;--bg2:#071428;--bdr:rgba(0,180,255,.12);--cyan:#00cfff;--txt:#cdd8f0;--muted:#3a6080;--green:#00d97e;--amber:#f5a623;--red:#f0445a}
html{background:var(--bg);min-height:100vh}
body{font-family:'Inter',sans-serif;color:var(--txt);font-size:14px;padding:0;margin:0}
.top-bar{background:rgba(7,20,40,.95);border-bottom:1px solid var(--bdr);padding:.75rem 1.2rem;display:flex;align-items:center;gap:.75rem;position:sticky;top:0;z-index:10;backdrop-filter:blur(8px)}
.logo{font-size:.95rem;font-weight:800;letter-spacing:.04em;color:var(--cyan)}
.logo span{color:var(--txt)}
.tag{font-size:.65rem;background:rgba(0,207,255,.1);color:var(--cyan);border:1px solid rgba(0,207,255,.2);border-radius:20px;padding:.15rem .55rem;font-weight:600}
.wrap{max-width:600px;margin:0 auto;padding:1.2rem 1rem 3rem}
.card{background:rgba(14,32,53,.65);border:1px solid var(--bdr);border-radius:12px;margin-bottom:1rem;overflow:hidden}
.card-head{padding:.75rem 1rem;border-bottom:1px solid var(--bdr);display:flex;align-items:center;gap:.6rem}
.card-title{font-size:.85rem;font-weight:700}
.card-badge{margin-left:auto;font-size:.65rem;background:rgba(0,207,255,.1);color:var(--cyan);border:1px solid rgba(0,207,255,.18);border-radius:4px;padding:.12rem .45rem;font-weight:700}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
.row{padding:.6rem 1rem;border-bottom:1px solid rgba(0,180,255,.06)}
.row:last-child{border-bottom:none}
.row.full{grid-column:1/-1}
.lbl{font-size:.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.2rem}
.val{font-size:.82rem;font-weight:600;font-family:'JetBrains Mono',monospace}
.foto-wrap{padding:1rem;text-align:center}
.foto-wrap img{max-width:100%;max-height:220px;border-radius:8px;border:1px solid var(--bdr);object-fit:cover}
.manut-row{padding:.55rem 1rem;border-bottom:1px solid rgba(0,180,255,.06);display:flex;gap:.6rem;align-items:flex-start}
.manut-row:last-child{border-bottom:none}
.manut-dot{width:8px;height:8px;border-radius:50%;background:var(--green);flex-shrink:0;margin-top:4px}
.manut-info{flex:1}
.manut-tipo{font-size:.78rem;font-weight:600}
.manut-sub{font-size:.68rem;color:var(--muted);margin-top:.1rem}
.empty{padding:1.2rem;text-align:center;color:var(--muted);font-size:.8rem}
.hero-name{font-size:1.3rem;font-weight:800;padding:.9rem 1rem .3rem;line-height:1.2}
.hero-cond{font-size:.75rem;color:var(--muted);padding:0 1rem .8rem}
.spec-chip{display:inline-flex;align-items:center;gap:.25rem;background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.15);border-radius:5px;padding:.18rem .5rem;font-size:.72rem;font-weight:600;color:var(--cyan);margin:.2rem .15rem 0 0}
</style>
</head>
<body>
<div class="top-bar">
  <div class="logo">Aqua<span>IOT</span></div>
  <div class="tag">Ficha de Equipamento</div>
</div>

<div class="wrap">

  <!-- Identificação -->
  <div class="card">
    <?php if ($b['foto_path'] && file_exists(STORAGE_PATH . '/' . $b['foto_path'])): ?>
    <div class="foto-wrap">
      <img src="api/?action=admin_bomba_foto_download&id=<?= $b['id'] ?>" alt="Foto da bomba">
    </div>
    <?php endif; ?>
    <div class="hero-name">⚙️ B<?= $b['posicao'] ?><?= $b['descricao'] ? ' — ' . $esc($b['descricao']) : '' ?></div>
    <div class="hero-cond"><?= $esc($b['cond_nome']) ?></div>
    <?php
      $specs = array_filter([
        $b['potencia_cv'] ? $b['potencia_cv'].' CV' : '',
        $b['corrente_a']  ? $b['corrente_a'].' A'   : '',
        $b['tensao_v']    ? $b['tensao_v'].' V'      : '',
      ]);
    ?>
    <?php if ($specs): ?>
    <div style="padding:0 1rem .85rem">
      <?php foreach ($specs as $sp): ?>
      <span class="spec-chip"><?= $esc($sp) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Dados técnicos -->
  <div class="card">
    <div class="card-head">
      <span class="card-title">📋 Dados Técnicos</span>
    </div>
    <div class="grid">
      <div class="row">
        <div class="lbl">Marca</div>
        <div class="val"><?= $esc($b['marca'] ?: '—') ?></div>
      </div>
      <div class="row">
        <div class="lbl">Modelo</div>
        <div class="val"><?= $esc($b['modelo'] ?: '—') ?></div>
      </div>
      <div class="row">
        <div class="lbl">Nº de Série</div>
        <div class="val" style="font-size:.75rem"><?= $esc($b['numero_serie'] ?: '—') ?></div>
      </div>
      <div class="row">
        <div class="lbl">Ano Fabricação</div>
        <div class="val"><?= $esc($b['ano_fabricacao'] ?: '—') ?></div>
      </div>
      <div class="row">
        <div class="lbl">Data Instalação</div>
        <div class="val"><?= $fmtDt($b['data_instalacao']) ?></div>
      </div>
      <div class="row">
        <div class="lbl">Sistema IOT</div>
        <div class="val"><?= $b['sistema_codigo'] ? '#'.$b['sistema_codigo'] : '—' ?></div>
      </div>
      <?php if ($b['obs']): ?>
      <div class="row full">
        <div class="lbl">Observações</div>
        <div class="val" style="font-family:'Inter',sans-serif;font-size:.78rem;font-weight:400;white-space:pre-wrap"><?= $esc($b['obs']) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Histórico de manutenções -->
  <div class="card">
    <div class="card-head">
      <span class="card-title">🔧 Histórico de Manutenções</span>
      <span class="card-badge"><?= count($manut) ?> registros</span>
    </div>
    <?php if (!$manut): ?>
    <div class="empty">Nenhuma manutenção registrada</div>
    <?php else: ?>
    <?php foreach ($manut as $m): ?>
    <div class="manut-row">
      <div class="manut-dot"></div>
      <div class="manut-info">
        <div class="manut-tipo"><?= $esc($m['tipo'] ?: 'Manutenção') ?><?= $m['equipamento'] ? ' — '.$esc($m['equipamento']) : '' ?></div>
        <div class="manut-sub">
          <?= $fmtDt($m['data_inicio']) ?>
          <?= $m['tecnico'] ? ' · '.$esc($m['tecnico']) : '' ?>
          <?= $m['fornecedor_nome'] ? ' · '.$esc($m['fornecedor_nome']) : '' ?>
          <?= $m['custo'] ? ' · R$ '.number_format($m['custo'],2,',','.') : '' ?>
        </div>
        <?php if ($m['descricao']): ?>
        <div style="font-size:.7rem;color:var(--muted);margin-top:.2rem"><?= $esc($m['descricao']) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div style="text-align:center;font-size:.62rem;color:var(--muted);margin-top:1rem">
    AquaIOT — Sistema de Monitoramento Hídrico · Gerado em <?= date('d/m/Y H:i') ?>
  </div>

</div>
</body>
</html>
