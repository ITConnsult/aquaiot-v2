<?php
/**
 * AquaIOT — Proposta Comercial (impressão / PDF)
 * Acesso via:
 *   ?t={token}   → público, mesmo token da aprovação
 *   ?id={id}     → admin ou vendedor autenticado
 */
require_once __DIR__ . '/config.php';

$tokenEarly = trim($_GET['t'] ?? '');
if ($tokenEarly !== '' && strlen($tokenEarly) === 64 && preg_match('/^[0-9a-f]+$/', $tokenEarly)) {
    require_once __DIR__ . '/lib/PropostaComercial/PropostaService.php';
    require_once __DIR__ . '/lib/PropostaComercial/proposta_schema.php';
    $pdoProp = db();
    proposta_public_ensure_colunas($pdoProp);
    $propSvc = new PropostaService($pdoProp);
    $propRow = $propSvc->porToken($tokenEarly);
    if ($propRow) {
        $token = $tokenEarly;
        $prop = $propRow;
        require __DIR__ . '/includes/proposta_cliente_page.php';
        exit;
    }
}

session_name('aqsid');
session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$pdo   = db();
$token = trim($_GET['t']  ?? '');
$id    = (int)($_GET['id'] ?? 0);

// ── Autenticação / busca do orçamento ────────────────────────────────────────

if ($token) {
    // Acesso público via token
    if (strlen($token) !== 64) { http_response_code(400); exit('Token inválido.'); }

    $st = $pdo->prepare(
        'SELECT o.*, v.nome AS vendedor_nome, k.nome AS kit_nome, c.nome AS condominio_nome
         FROM orc_orcamentos o
         LEFT JOIN aq_clientes v ON v.id  = o.vendedor_id
         LEFT JOIN orc_kits    k ON k.id  = o.kit_id
         LEFT JOIN aq_condominios c ON c.id = o.condominio_id
         WHERE o.token_aprovacao = ? LIMIT 1'
    );
    $st->execute([$token]);
} elseif ($id) {
    // Acesso autenticado
    if (empty($_SESSION['aq_id'])) { header('Location: login.php'); exit; }
    $isAdmin   = !empty($_SESSION['aq_admin']);
    $isVendedor= !empty($_SESSION['aq_vendedor']);
    $uid       = (int)$_SESSION['aq_id'];
    if (!$isAdmin && !$isVendedor) { http_response_code(403); exit('Acesso negado.'); }

    $st = $pdo->prepare(
        'SELECT o.*, v.nome AS vendedor_nome, k.nome AS kit_nome, c.nome AS condominio_nome
         FROM orc_orcamentos o
         LEFT JOIN aq_clientes v ON v.id  = o.vendedor_id
         LEFT JOIN orc_kits    k ON k.id  = o.kit_id
         LEFT JOIN aq_condominios c ON c.id = o.condominio_id
         WHERE o.id = ? LIMIT 1'
    );
    $st->execute([$id]);
} else {
    http_response_code(400); exit('Parâmetro inválido.');
}

session_write_close();

$orc = $st->fetch(PDO::FETCH_ASSOC);
if (!$orc) { http_response_code(404); exit('Proposta não encontrada.'); }

// Vendedor só acessa seus próprios orçamentos
if (isset($uid) && !$isAdmin && !$token && (int)$orc['vendedor_id'] !== $uid) {
    http_response_code(403); exit('Acesso negado.');
}

// ── Itens ─────────────────────────────────────────────────────────────────────
$stIt = $pdo->prepare(
    'SELECT tipo, descricao, quantidade, valor_unitario, desconto_item_pct,
            (quantidade * valor_unitario * (1 - desconto_item_pct/100)) AS total_item
     FROM orc_itens WHERE orcamento_id = ? ORDER BY id ASC'
);
$stIt->execute([$orc['id']]);
$itens = $stIt->fetchAll(PDO::FETCH_ASSOC);

// ── Totais ────────────────────────────────────────────────────────────────────
$subtotal_itens = 0;
foreach ($itens as $it) { $subtotal_itens += (float)$it['total_item']; }

$desconto = 0;
if ((float)$orc['desconto_valor'] > 0) {
    $desconto = (float)$orc['desconto_valor'];
} elseif ((float)$orc['desconto_pct'] > 0) {
    $desconto = $subtotal_itens * (float)$orc['desconto_pct'] / 100;
}

$deslocamento = (float)$orc['despesa_deslocamento'];
$total        = $subtotal_itens - $desconto + $deslocamento;

// ── Helpers ───────────────────────────────────────────────────────────────────
function brl(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$statusLabel = [
    'rascunho'  => 'Rascunho',
    'enviado'   => 'Aguardando aprovação',
    'aprovado'  => 'Aprovada',
    'reprovado' => 'Reprovada',
    'cancelado' => 'Cancelada',
    'expirado'  => 'Expirada',
];
$statusCor = [
    'rascunho'  => '#6b8fad',
    'enviado'   => '#f5a623',
    'aprovado'  => '#00d97e',
    'reprovado' => '#f0445a',
    'cancelado' => '#f0445a',
    'expirado'  => '#6b8fad',
];
$st = $orc['status'];
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Proposta <?= esc($orc['numero']) ?> — AquaIOT</title>
<style>
/* ── RESET ── */
*{box-sizing:border-box;margin:0;padding:0}
html{font-family:'Segoe UI',Arial,sans-serif;font-size:13px;background:#f0f4f8;color:#1a2942}
body{max-width:820px;margin:0 auto;padding:1.5rem 1rem 3rem}

/* ── TOPO ── */
.no-print{background:#fff;border-radius:10px;padding:.8rem 1.2rem;margin-bottom:1.2rem;display:flex;align-items:center;gap:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.btn-print{background:#00b4ff;color:#fff;border:none;border-radius:7px;padding:.5rem 1.2rem;font-size:.85rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:.4rem}
.btn-print:hover{background:#0088cc}
.btn-back{background:none;border:1px solid #c0d0e0;border-radius:7px;padding:.5rem 1rem;font-size:.82rem;cursor:pointer;color:#1a2942;text-decoration:none}

/* ── PROPOSTA ── */
.proposta{background:#fff;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.09);overflow:hidden}

/* CABEÇALHO */
.prop-header{background:linear-gradient(135deg,#07111d 60%,#0a2540);color:#fff;padding:2rem 2.2rem;display:flex;justify-content:space-between;align-items:flex-start;gap:1rem}
.logo-area{}
.logo-name{font-size:1.35rem;font-weight:900;letter-spacing:.04em}
.logo-name span{color:#00b4ff}
.logo-tagline{font-size:.72rem;color:#6b8fad;margin-top:.2rem;letter-spacing:.08em;text-transform:uppercase}
.prop-num{text-align:right}
.prop-num h1{font-size:1.1rem;font-weight:800;color:#00b4ff;letter-spacing:.02em}
.prop-num .prop-date{font-size:.75rem;color:#6b8fad;margin-top:.3rem}
.status-chip{display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.72rem;font-weight:700;margin-top:.5rem;letter-spacing:.04em}

/* SEÇÕES */
.prop-body{padding:1.8rem 2.2rem}
.section{margin-bottom:1.6rem}
.section-title{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:#00b4ff;border-bottom:2px solid #e6f4ff;padding-bottom:.35rem;margin-bottom:.9rem}

/* INFO GRID */
.info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.6rem .9rem}
.info-item label{font-size:.68rem;color:#8aa0b5;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:.15rem}
.info-item span{font-size:.85rem;font-weight:600;color:#1a2942}

/* TABELA DE ITENS */
.items-table{width:100%;border-collapse:collapse;font-size:.82rem}
.items-table thead tr{background:#f6faff;border-bottom:2px solid #dce9f5}
.items-table th{padding:.55rem .7rem;text-align:left;font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:#6b8fad;font-weight:700}
.items-table th.r{text-align:right}
.items-table td{padding:.5rem .7rem;border-bottom:1px solid #eef3f9;vertical-align:top}
.items-table td.r{text-align:right}
.items-table tbody tr:last-child td{border-bottom:none}
.tipo-badge{display:inline-block;padding:.1rem .45rem;border-radius:4px;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
.tipo-p{background:#e8f4ff;color:#0077cc}
.tipo-s{background:#f0f9f0;color:#007a3d}

/* TOTAIS */
.totais-wrap{display:flex;justify-content:flex-end}
.totais-box{min-width:260px;font-size:.83rem}
.tot-row{display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid #eef3f9;color:#4a6278}
.tot-row:last-child{border-bottom:none}
.tot-row.final{font-size:1.05rem;font-weight:800;color:#1a2942;padding-top:.5rem;margin-top:.3rem;border-top:2px solid #1a2942}
.tot-row.final span:last-child{color:#00b4ff}
.tot-row.desconto span:last-child{color:#f0445a}

/* OBS / CONDIÇÕES */
.obs-box{background:#f8fbff;border-left:3px solid #00b4ff;border-radius:4px;padding:.7rem 1rem;font-size:.82rem;color:#2a3e54;line-height:1.5}

/* ASSINATURA */
.assinatura-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-top:2rem}
.ass-box{border-top:1.5px solid #1a2942;padding-top:.5rem;text-align:center;font-size:.72rem;color:#6b8fad}

/* RODAPÉ */
.prop-footer{background:#f6faff;border-top:1px solid #dce9f5;padding:1rem 2.2rem;font-size:.72rem;color:#8aa0b5;text-align:center}

/* ── PRINT ── */
@media print {
  html{background:#fff;font-size:12px}
  body{max-width:100%;padding:0;margin:0}
  .no-print{display:none!important}
  .proposta{box-shadow:none;border-radius:0}
  .prop-header{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .items-table thead tr{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .tipo-badge{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  @page{size:A4;margin:1.5cm}
}
</style>
</head>
<body>

<div class="no-print">
  <a class="btn-back" href="javascript:history.back()">← Voltar</a>
  <button class="btn-print" onclick="window.print()">🖨 Imprimir / Salvar PDF</button>
  <span style="font-size:.78rem;color:#8aa0b5;flex:1">Use <b>Ctrl+P → Salvar como PDF</b> para gerar o arquivo</span>
</div>

<div class="proposta">

  <!-- CABEÇALHO -->
  <div class="prop-header">
    <div class="logo-area">
      <div class="logo-name">Aqua<span>IOT</span></div>
      <div class="logo-tagline">Monitoramento Inteligente de Água</div>
    </div>
    <div class="prop-num">
      <h1><?= esc($orc['numero']) ?></h1>
      <div class="prop-date">Emitida em <?= date('d/m/Y', strtotime($orc['criado_em'])) ?></div>
      <?php if ($orc['validade']): ?>
        <div class="prop-date">Válida até <?= date('d/m/Y', strtotime($orc['validade'])) ?></div>
      <?php endif; ?>
      <div class="status-chip" style="background:<?= $statusCor[$st] ?? '#6b8fad' ?>22;color:<?= $statusCor[$st] ?? '#6b8fad' ?>;border:1px solid <?= $statusCor[$st] ?? '#6b8fad' ?>44">
        <?= $statusLabel[$st] ?? esc($st) ?>
      </div>
    </div>
  </div>

  <div class="prop-body">

    <!-- CLIENTE / DESTINO -->
    <div class="section">
      <div class="section-title">Destinatário</div>
      <div class="info-grid">
        <div class="info-item">
          <label>Cliente / Lead</label>
          <span><?= esc($orc['cliente_nome'] ?? '—') ?></span>
        </div>
        <?php if ($orc['cliente_contato']): ?>
        <div class="info-item">
          <label>Contato</label>
          <span><?= esc($orc['cliente_contato']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty(trim((string)($orc['cliente_endereco'] ?? '')))): ?>
        <div class="info-item" style="grid-column:1/-1">
          <label>Endereço</label>
          <span><?= esc($orc['cliente_endereco']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($orc['condominio_nome']): ?>
        <div class="info-item">
          <label>Condomínio</label>
          <span><?= esc($orc['condominio_nome']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($orc['vendedor_nome']): ?>
        <div class="info-item">
          <label>Vendedor Responsável</label>
          <span><?= esc($orc['vendedor_nome']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($orc['kit_nome']): ?>
        <div class="info-item">
          <label>Kit / Solução</label>
          <span><?= esc($orc['kit_nome']) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ITENS -->
    <div class="section">
      <div class="section-title">Itens da Proposta</div>
      <?php if ($itens): ?>
      <table class="items-table">
        <thead>
          <tr>
            <th>Descrição</th>
            <th>Tipo</th>
            <th class="r">Qtd.</th>
            <th class="r">Valor Unit.</th>
            <?php if (array_sum(array_column($itens, 'desconto_item_pct')) > 0): ?>
            <th class="r">Desc. item</th>
            <?php endif; ?>
            <th class="r">Total</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $temDescItem = array_sum(array_column($itens, 'desconto_item_pct')) > 0;
        foreach ($itens as $it):
        ?>
          <tr>
            <td><?= esc($it['descricao']) ?></td>
            <td><span class="tipo-badge <?= $it['tipo']==='produto'?'tipo-p':'tipo-s' ?>"><?= $it['tipo']==='produto'?'Produto':'Serviço' ?></span></td>
            <td class="r"><?= number_format((float)$it['quantidade'], 2, ',', '.') ?></td>
            <td class="r"><?= brl((float)$it['valor_unitario']) ?></td>
            <?php if ($temDescItem): ?>
            <td class="r" style="color:#f0445a"><?= (float)$it['desconto_item_pct'] > 0 ? number_format((float)$it['desconto_item_pct'],1,',','.').'%' : '—' ?></td>
            <?php endif; ?>
            <td class="r" style="font-weight:600"><?= brl((float)$it['total_item']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
        <p style="color:#8aa0b5;font-size:.82rem">Nenhum item cadastrado.</p>
      <?php endif; ?>
    </div>

    <!-- TOTAIS -->
    <div class="section">
      <div class="totais-wrap">
        <div class="totais-box">
          <div class="tot-row">
            <span>Subtotal</span>
            <span><?= brl($subtotal_itens) ?></span>
          </div>
          <?php if ($desconto > 0): ?>
          <div class="tot-row desconto">
            <span>Desconto<?= (float)$orc['desconto_pct']>0 ? ' ('.number_format((float)$orc['desconto_pct'],1,',','.').'%)' : '' ?></span>
            <span>−<?= brl($desconto) ?></span>
          </div>
          <?php endif; ?>
          <?php if ($deslocamento > 0): ?>
          <div class="tot-row">
            <span>Despesa de deslocamento</span>
            <span>+<?= brl($deslocamento) ?></span>
          </div>
          <?php endif; ?>
          <div class="tot-row final">
            <span>TOTAL</span>
            <span><?= brl($total) ?></span>
          </div>
          <?php if (!empty($orc['mensalidade_proposta']) && $orc['mensalidade_proposta'] > 0): ?>
          <div class="tot-row" style="margin-top:.5rem;border-top:1px dashed rgba(0,207,255,.25);padding-top:.5rem">
            <span style="color:var(--cyan,#00cfff)">Mensalidade de Monitoramento</span>
            <span style="color:var(--cyan,#00cfff);font-weight:700"><?= brl((float)$orc['mensalidade_proposta']) ?>/mês</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- CONDIÇÕES -->
    <?php if ($orc['condicao_pagamento'] || $orc['dias_execucao'] || !empty($orc['dias_disponibilidade_equipamentos'])): ?>
    <div class="section">
      <div class="section-title">Condições Comerciais</div>
      <div class="info-grid">
        <?php if ($orc['condicao_pagamento']): ?>
        <div class="info-item">
          <label>Condição de Pagamento</label>
          <span><?= esc($orc['condicao_pagamento']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($orc['dias_execucao']): ?>
        <div class="info-item">
          <label>Prazo de Execução</label>
          <span><?= (int)$orc['dias_execucao'] ?> dia<?= $orc['dias_execucao']>1?'s':'' ?> úteis</span>
        </div>
        <?php endif; ?>
        <?php if (!empty($orc['dias_disponibilidade_equipamentos'])): ?>
        <div class="info-item">
          <label>Disponibilidade dos Equipamentos</label>
          <span><?= (int)$orc['dias_disponibilidade_equipamentos'] ?> dia<?= (int)$orc['dias_disponibilidade_equipamentos'] > 1 ? 's' : '' ?> após confirmação do pedido</span>
        </div>
        <?php endif; ?>
        <?php if ($orc['validade']): ?>
        <div class="info-item">
          <label>Validade da Proposta</label>
          <span><?= date('d/m/Y', strtotime($orc['validade'])) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- OBS AO CLIENTE -->
    <?php if (trim($orc['obs_cliente'] ?? '')): ?>
    <div class="section">
      <div class="section-title">Observações</div>
      <div class="obs-box"><?= nl2br(esc($orc['obs_cliente'])) ?></div>
    </div>
    <?php endif; ?>

    <!-- APROVAÇÃO -->
    <?php if ($orc['status'] === 'aprovado' && $orc['nome_assinante']): ?>
    <div class="section">
      <div class="section-title">Aprovação</div>
      <div class="info-grid">
        <div class="info-item">
          <label>Aprovado por</label>
          <span><?= esc($orc['nome_assinante']) ?></span>
        </div>
        <div class="info-item">
          <label>Data de aprovação</label>
          <span><?= $orc['aprovado_em'] ? date('d/m/Y H:i', strtotime($orc['aprovado_em'])) : '—' ?></span>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- ÁREA DE ASSINATURA (apenas para propostas pendentes) -->
    <?php if ($orc['status'] === 'enviado'): ?>
    <div class="section" style="margin-top:2.5rem">
      <div class="section-title">Aceite da Proposta</div>
      <div class="assinatura-grid">
        <div class="ass-box">
          Assinatura do Contratante
          <div style="margin-top:.3rem"><?= esc($orc['cliente_nome']) ?></div>
          <div style="margin-top:.8rem">Data: _____ / _____ / ___________</div>
        </div>
        <div class="ass-box">
          AquaIOT — Contratada
          <div style="margin-top:.8rem">Data: _____ / _____ / ___________</div>
        </div>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /prop-body -->

  <div class="prop-footer">
    AquaIOT · Monitoramento Inteligente de Água · aquaiot.com.br
    · Proposta gerada em <?= date('d/m/Y H:i') ?>
  </div>

</div><!-- /proposta -->
</body>
</html>
