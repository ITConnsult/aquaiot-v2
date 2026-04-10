<?php
/**
 * AquaIOT — Relatório de Documentação do Condomínio
 * URL: relatorio_contrato.php?id=XX
 * Exibe: dados do condomínio, responsáveis, bombas, histórico de manutenções
 */
require_once __DIR__ . '/config.php';
session_name('aqsid');
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (empty($_SESSION['aq_admin'])) { header('Location: login.php'); exit; }
session_write_close();

$pdo    = db();
$condId = (int)($_GET['id'] ?? 0);
if (!$condId) { header('Location: admin.php'); exit; }

// Dados do condomínio
$cond = $pdo->prepare('SELECT c.*, p.nome AS plano_nome FROM aq_condominios c LEFT JOIN aq_planos p ON p.id = c.plano_id WHERE c.id = ?');
$cond->execute([$condId]);
$c = $cond->fetch(PDO::FETCH_ASSOC);
if (!$c) { header('Location: admin.php'); exit; }

// Sistemas vinculados — nome via aq_permissoes (aq_config cache como fallback)
$siss = $pdo->prepare(
    'SELECT cs.sistema_codigo,
            MAX(p.local_nome) AS local_nome
     FROM aq_condominio_sistemas cs
     LEFT JOIN aq_permissoes p ON p.sistema_codigo = cs.sistema_codigo
     WHERE cs.condominio_id = ?
     GROUP BY cs.sistema_codigo
     ORDER BY cs.sistema_codigo'
);
$siss->execute([$condId]);
$rawSis = $siss->fetchAll(PDO::FETCH_ASSOC);
// Tenta enriquecer com nome do cache Monitron (aq_config chave monitron_sistemas_cache)
$cachedSis = [];
try {
    $cc = $pdo->query("SELECT token FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
    if ($cc) { $json = json_decode($cc['token'], true); $arr = $json['sistemas'] ?? []; foreach($arr as $s) $cachedSis[(int)$s['codigo']] = $s; }
} catch(Throwable $e) {}
$sistemas = array_map(function($row) use ($cachedSis) {
    $cod = $row['sistema_codigo'];
    $cached = $cachedSis[$cod] ?? null;
    $row['idtexto']   = $cached['idtexto']   ?? ($row['local_nome'] ?: 'Sistema #'.$cod);
    $row['local_nome'] = $cached['local_nome'] ?? $row['local_nome'];
    return $row;
}, $rawSis);

// Responsáveis
$resp = $pdo->prepare('SELECT * FROM aq_cond_responsaveis WHERE condominio_id = ? AND ativo = 1 ORDER BY FIELD(cargo,"sindico","vice_sindico","administradora","zelador","conselheiro","outro"), nome');
$resp->execute([$condId]);
$responsaveis = $resp->fetchAll(PDO::FETCH_ASSOC);

// Bombas
$bomb = $pdo->prepare('SELECT * FROM aq_cond_bombas WHERE condominio_id = ? ORDER BY posicao');
$bomb->execute([$condId]);
$bombas = $bomb->fetchAll(PDO::FETCH_ASSOC);

// Histórico de manutenções (últimas 30)
$systemCodes = array_column($sistemas, 'sistema_codigo');
$manutencoes = [];
if ($systemCodes) {
    $ph   = implode(',', array_fill(0, count($systemCodes), '?'));
    $manut = $pdo->prepare("SELECT m.*, f.nome AS fornecedor_nome FROM aq_manutencoes m LEFT JOIN aq_fornecedores f ON f.id = m.fornecedor_id WHERE m.sistema_codigo IN ($ph) ORDER BY m.data_inicio DESC LIMIT 30");
    $manut->execute($systemCodes);
    $manutencoes = $manut->fetchAll(PDO::FETCH_ASSOC);
}

function esc(string $s = ''): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function brl(?float $v): string { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function dt(?string $d): string { return $d ? implode('/', array_reverse(explode('-', substr($d, 0, 10)))) : '—'; }

$cargoLabel = ['sindico'=>'Síndico','vice_sindico'=>'Vice-síndico','conselheiro'=>'Conselheiro','zelador'=>'Zelador','administradora'=>'Administradora','outro'=>'Outro'];
$tipoLabel  = ['preventiva'=>'Preventiva','corretiva'=>'Corretiva','inspecao'=>'Inspeção','outro'=>'Outro'];
$gerado = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Documentação — <?= esc($c['nome']) ?> — AquaIOT</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #1a1a2e; background: #fff; }

  /* Print */
  @media print {
    .no-print { display: none !important; }
    body { font-size: 11px; background: #fff; }
    .page-break { page-break-before: always; }
    .card { break-inside: avoid; }
    .page-header-bar { background: #0a1628 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }

  .page-header-bar {
    background: linear-gradient(135deg, #0a1628 0%, #0d2a4a 100%);
    color: #fff; padding: 24px 32px; display: flex; justify-content: space-between; align-items: flex-start;
    print-color-adjust: exact; -webkit-print-color-adjust: exact;
  }
  .logo-area { display: flex; align-items: center; gap: 14px; }
  .logo-badge { width: 44px; height: 44px; background: #00cfff22; border: 2px solid #00cfff55; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
  .logo-name { font-size: 22px; font-weight: 800; letter-spacing: .05em; }
  .logo-sub  { font-size: 11px; color: #8ab4d4; margin-top: 2px; }
  .report-meta { text-align: right; font-size: 11px; color: #8ab4d4; }
  .report-meta strong { color: #fff; display: block; font-size: 15px; margin-bottom: 2px; }

  .body-wrap { padding: 28px 32px; max-width: 1100px; margin: 0 auto; }

  h2.section-title {
    font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em;
    color: #005a9e; border-bottom: 2px solid #00cfff44; padding-bottom: 6px; margin: 28px 0 12px;
  }
  h2.section-title:first-child { margin-top: 0; }

  .info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
  .info-item { background: #f5f8fc; border: 1px solid #d8e5f0; border-radius: 6px; padding: 8px 12px; }
  .info-item label { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #6a8aab; letter-spacing: .07em; margin-bottom: 3px; }
  .info-item span  { font-size: 13px; font-weight: 600; color: #1a2e40; }

  table { width: 100%; border-collapse: collapse; margin-top: 4px; }
  thead th { background: #0d2a4a; color: #fff; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; padding: 7px 10px; text-align: left;
    print-color-adjust: exact; -webkit-print-color-adjust: exact; }
  tbody tr:nth-child(even) { background: #f5f8fc; }
  tbody td { padding: 7px 10px; font-size: 12px; border-bottom: 1px solid #e0eaf5; vertical-align: top; }
  .badge { display: inline-block; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 20px; }
  .badge-sindico        { background: #003d80; color: #fff; }
  .badge-vice_sindico   { background: #005a9e; color: #fff; }
  .badge-conselheiro    { background: #1a7a4a; color: #fff; }
  .badge-zelador        { background: #5a4000; color: #fff; }
  .badge-administradora { background: #5a0030; color: #fff; }
  .badge-outro          { background: #555; color: #fff; }
  .badge-preventiva { background: #1a7a4a22; color: #1a7a4a; border: 1px solid #1a7a4a44; }
  .badge-corretiva  { background: #8b000022; color: #8b0000; border: 1px solid #8b000044; }
  .badge-inspecao   { background: #00539122; color: #005391; border: 1px solid #00539144; }
  .badge-outro-t    { background: #55555522; color: #555; border: 1px solid #55555544; }

  .bomba-card { border: 1px solid #d8e5f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 12px; background: #f9fbff; break-inside: avoid; }
  .bomba-card h4 { font-size: 14px; font-weight: 700; color: #003d80; margin-bottom: 8px; }
  .bomba-specs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
  .spec-item label { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #6a8aab; display: block; }
  .spec-item span  { font-size: 12px; font-weight: 600; color: #1a2e40; }
  .bomba-foto { width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #d8e5f0; float: right; margin-left: 14px; }

  .sistemas-list { display: flex; flex-wrap: wrap; gap: 6px; }
  .sis-chip { background: #003d8022; color: #003d80; border: 1px solid #003d8044; border-radius: 16px; padding: 3px 10px; font-size: 11px; font-weight: 600; }

  .no-data { color: #8a9aaa; font-style: italic; font-size: 12px; padding: 8px 0; }

  .print-btn {
    background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.25); border-radius: 8px;
    padding: 8px 18px; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap;
    transition: background .15s;
  }
  .print-btn:hover { background: rgba(255,255,255,.22); }
  @media print { .print-btn { display: none !important; } }

  .footer { margin-top: 32px; padding: 12px 0; border-top: 1px solid #d8e5f0; font-size: 10px; color: #8a9aaa; text-align: center; }
</style>
</head>
<body>

<div class="page-header-bar">
  <div class="logo-area">
    <img src="/image/logo.png" alt="AquaIOT" style="height:44px;width:auto;object-fit:contain">
    <div>
      <div class="logo-name">AquaIOT</div>
      <div class="logo-sub">Relatório de Documentação do Condomínio</div>
    </div>
  </div>
  <div class="report-meta">
    <strong><?= esc($c['nome']) ?></strong>
    <?= esc($c['localizacao'] ?? '') ?><br>
    Gerado em: <?= $gerado ?>
  </div>
  <button class="print-btn no-print" onclick="window.print()">🖨 Imprimir / PDF</button>
</div>

<div class="body-wrap">

  <!-- DADOS GERAIS -->
  <h2 class="section-title">📋 Dados Gerais do Contrato</h2>
  <div class="info-grid">
    <div class="info-item"><label>Nome</label><span><?= esc($c['nome']) ?></span></div>
    <div class="info-item"><label>Localização</label><span><?= esc($c['localizacao']??'—') ?></span></div>
    <div class="info-item"><label>Tipo de Contrato</label><span><?= $c['tipo'] === 'comodato' ? 'Comodato' : 'Compra' ?></span></div>
    <div class="info-item"><label>Data de Instalação</label><span><?= dt($c['data_instalacao']) ?></span></div>
    <?php if ($c['tipo'] === 'comodato'): ?>
    <div class="info-item"><label>Vigência (anos)</label><span><?= (int)$c['tempo_anos'] ?></span></div>
    <?php endif; ?>
    <div class="info-item"><label>Mensalidade</label><span><?= $c['mensalidade'] ? brl((float)$c['mensalidade']) : '—' ?></span></div>
    <?php if ($c['num_unidades'] > 0): ?>
    <div class="info-item"><label>Unidades</label><span><?= (int)$c['num_unidades'] ?></span></div>
    <div class="info-item"><label>Custo por Unidade</label><span><?= $c['mensalidade'] ? brl((float)$c['mensalidade'] / $c['num_unidades']) . '/mês' : '—' ?></span></div>
    <?php endif; ?>
    <div class="info-item"><label>Plano de Serviço</label><span><?= esc($c['plano_nome']??'—') ?></span></div>
    <div class="info-item"><label>Índice de Reajuste</label><span><?= esc(strtoupper($c['reajuste_indice']??'')) ?: '—' ?></span></div>
  </div>

  <!-- EQUIPAMENTOS -->
  <?php if ($sistemas): ?>
  <h2 class="section-title">📡 Equipamentos Monitron Vinculados</h2>
  <div class="sistemas-list">
    <?php foreach ($sistemas as $s): ?>
    <div class="sis-chip"><?= esc($s['idtexto']??'#'.$s['sistema_codigo']) ?><?= $s['local_nome'] ? ' — '.esc($s['local_nome']) : '' ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- RESPONSÁVEIS -->
  <h2 class="section-title">👥 Responsáveis do Mandato Atual</h2>
  <?php if ($responsaveis): ?>
  <table>
    <thead><tr>
      <th>Cargo</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>CPF</th><th>Mandato</th>
    </tr></thead>
    <tbody>
    <?php foreach ($responsaveis as $r): ?>
    <tr>
      <td><span class="badge badge-<?= esc($r['cargo']) ?>"><?= esc($cargoLabel[$r['cargo']] ?? $r['cargo']) ?></span></td>
      <td><strong><?= esc($r['nome']) ?></strong><?= $r['obs'] ? '<br><small style="color:#8a9aaa">'.esc($r['obs']).'</small>' : '' ?></td>
      <td><?= esc($r['telefone']??'—') ?></td>
      <td><?= esc($r['email']??'—') ?></td>
      <td><?= esc($r['cpf']??'—') ?></td>
      <td style="white-space:nowrap;font-size:11px"><?= dt($r['mandato_inicio']) ?> → <?= dt($r['mandato_fim']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p class="no-data">Nenhum responsável cadastrado.</p>
  <?php endif; ?>

  <!-- BOMBAS -->
  <h2 class="section-title">⚙️ Equipamentos de Bombeamento</h2>
  <?php if ($bombas): ?>
    <?php foreach ($bombas as $b): ?>
    <div class="bomba-card">
      <?php if ($b['foto_path'] && file_exists(STORAGE_PATH . '/' . $b['foto_path'])): ?>
      <img class="bomba-foto no-print" src="api/?action=admin_bomba_foto_download&id=<?= $b['id'] ?>" alt="Foto B<?= $b['posicao'] ?>">
      <?php endif; ?>
      <h4>B<?= (int)$b['posicao'] ?><?= $b['descricao'] ? ' — '.esc($b['descricao']) : '' ?></h4>
      <div class="bomba-specs">
        <div class="spec-item"><label>Marca</label><span><?= esc($b['marca']??'—') ?></span></div>
        <div class="spec-item"><label>Modelo</label><span><?= esc($b['modelo']??'—') ?></span></div>
        <div class="spec-item"><label>Nº de Série</label><span><?= esc($b['numero_serie']??'—') ?></span></div>
        <div class="spec-item"><label>Instalação</label><span><?= dt($b['data_instalacao']) ?></span></div>
        <div class="spec-item"><label>Potência</label><span><?= $b['potencia_cv'] ? $b['potencia_cv'].' CV' : '—' ?></span></div>
        <div class="spec-item"><label>Corrente nom.</label><span><?= $b['corrente_a'] ? $b['corrente_a'].' A' : '—' ?></span></div>
        <div class="spec-item"><label>Tensão</label><span><?= $b['tensao_v'] ? $b['tensao_v'].' V' : '—' ?></span></div>
        <div class="spec-item"><label>Ano Fab.</label><span><?= $b['ano_fabricacao'] ?: '—' ?></span></div>
      </div>
      <?php if ($b['obs']): ?>
      <div style="margin-top:8px;font-size:11px;color:#6a8aab"><strong>Obs:</strong> <?= esc($b['obs']) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
  <p class="no-data">Nenhuma bomba cadastrada.</p>
  <?php endif; ?>

  <!-- HISTÓRICO DE MANUTENÇÕES -->
  <h2 class="section-title page-break">🔧 Histórico de Manutenções (últimas 30)</h2>
  <?php if ($manutencoes): ?>
  <table>
    <thead><tr>
      <th>Data</th><th>Tipo</th><th>Equipamento</th><th>Descrição</th><th>Técnico / Fornecedor</th><th>Custo</th>
    </tr></thead>
    <tbody>
    <?php foreach ($manutencoes as $m):
      $badgeClass = 'badge-' . ($m['tipo'] === 'inspecao' ? 'inspecao' : ($m['tipo'] === 'preventiva' ? 'preventiva' : ($m['tipo'] === 'corretiva' ? 'corretiva' : 'outro-t')));
    ?>
    <tr>
      <td style="white-space:nowrap;font-size:11px"><?= dt($m['data_inicio']) ?><?= $m['data_fim'] ? '<br>→ '.dt($m['data_fim']) : '' ?></td>
      <td><span class="badge <?= $badgeClass ?>"><?= esc($tipoLabel[$m['tipo']] ?? $m['tipo']) ?></span></td>
      <td><strong><?= esc($m['equipamento']) ?></strong></td>
      <td><?= esc($m['descricao']??'—') ?></td>
      <td><?= esc($m['tecnico']??'') ?><?= $m['fornecedor_nome'] ? '<br><span style="font-size:10px;color:#6a8aab">'.esc($m['fornecedor_nome']).'</span>' : '' ?></td>
      <td style="white-space:nowrap"><?= $m['custo'] > 0 ? brl((float)$m['custo']) : '—' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p class="no-data">Nenhuma manutenção registrada para os sistemas vinculados.</p>
  <?php endif; ?>

  <div class="footer">
    AquaIOT — Relatório gerado em <?= $gerado ?> · <?= esc($c['nome']) ?>
  </div>

</div>
</body>
</html>
