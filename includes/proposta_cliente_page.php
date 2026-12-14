<?php
/**
 * Página pública da proposta comercial (prop_propostas).
 * Variáveis: $propSvc, $prop, $token, $pdo
 */
declare(strict_types=1);

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$estado = $propSvc->calcularEstadoPublico($prop);
if ($estado === 'disponivel') {
    $propSvc->registrarVisualizacao((int)$prop['id'], $ip);
    $prop = $propSvc->porToken($token) ?: $prop;
    $estado = $propSvc->calcularEstadoPublico($prop);
}

$secoes = $propSvc->secoesParaExibicao($prop);
$prefillEmail = '';
$contatoRaw = trim((string)($prop['cliente_contato'] ?? ''));
if ($contatoRaw !== '' && str_contains($contatoRaw, '@')) {
    $prefillEmail = $contatoRaw;
}
$prefillTel = trim((string)($prop['cliente_telefone'] ?? ''));
$inv = $propSvc->dadosInvestimento((int)$prop['orcamento_id']);
$itens = $inv['itens'];
$totais = $inv['totais'];
$comercial = $propSvc->dadosComerciais($prop);
$validadeExibir = $comercial['validade'];
$mensalidade = $comercial['mensalidade_proposta'];
$enderecoCliente = trim((string)($prop['cliente_endereco'] ?? ''));

function prop_fmt_brl(float $v): string {
    return 'R$ ' . number_format($v, 2, ',', '.');
}
function prop_fmt_data(?string $d): string {
    if (!$d) {
        return '—';
    }
    $p = explode('-', $d);
    return count($p) === 3 ? "{$p[2]}/{$p[1]}/{$p[0]}" : $d;
}
function prop_texto_assembleia(array $prop): string {
    $tera = isset($prop['tera_assembleia']) ? (int) $prop['tera_assembleia'] : -1;
    if ($tera === 1) {
        $dt = !empty($prop['data_assembleia']) ? prop_fmt_data($prop['data_assembleia']) : '—';
        return 'Sim — data prevista: ' . $dt;
    }
    if ($tera === 0) {
        return 'Não haverá assembleia';
    }
    return '—';
}
$mostrarConteudo = in_array($estado, ['disponivel', 'aprovado'], true);
$dataAssembleiaMin = date('Y-m-d');
$teraAssembleiaPref = isset($prop['tera_assembleia']) && $prop['tera_assembleia'] !== null && $prop['tera_assembleia'] !== ''
    ? (int) $prop['tera_assembleia'] : null;
$dataAssembleiaPref = !empty($prop['data_assembleia']) ? (string) $prop['data_assembleia'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Proposta <?= htmlspecialchars($prop['numero']) ?> — AquaIOT</title>
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --navy:#08122a;--cyan:#00b4ff;--green:#22c55e;--red:#ef4444;--amber:#f59e0b;
  --bg:#f0f4f8;--card:#fff;--txt1:#1a2332;--txt2:#4b5563;--txt3:#9ca3af;--rim:#e5e7eb;
}
body{font-family:'Montserrat',-apple-system,sans-serif;background:var(--bg);color:var(--txt1);min-height:100vh}
.hero{background:linear-gradient(135deg,#08122a 0%,#0d2847 55%,#0a3d5c 100%);padding:2rem 1.5rem 2.5rem;color:#fff}
.hero-inner{max-width:820px;margin:0 auto;display:flex;align-items:center;gap:1rem}
.hero img{width:48px;height:48px;object-fit:contain}
.hero h1{font-size:1.35rem;font-weight:800}
.hero p{font-size:.82rem;opacity:.65;margin-top:.2rem}
.container{max-width:820px;margin:-1.2rem auto 3rem;padding:0 1rem}
.card{background:var(--card);border-radius:14px;box-shadow:0 4px 24px rgba(8,18,42,.08);padding:1.5rem;margin-bottom:1rem;border:1px solid rgba(0,180,255,.08)}
.card-title{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--cyan);margin-bottom:.75rem}
.secao h2{font-size:1.05rem;font-weight:700;margin-bottom:.55rem;color:var(--navy)}
.secao .corpo{font-size:.88rem;line-height:1.65;color:var(--txt2)}
.secao .corpo p{margin-bottom:.65rem}
.secao .corpo p:last-child{margin-bottom:0}
.prop-compare-grid{display:grid;grid-template-columns:1fr 1fr;gap:.85rem;margin:.85rem 0}
.prop-compare-col{padding:1rem;border-radius:10px;border:1px solid var(--rim);font-size:.82rem}
.prop-compare-col h4{font-size:.78rem;font-weight:700;margin-bottom:.5rem;color:var(--navy)}
.prop-compare-col ul{margin:0;padding-left:1.1rem;line-height:1.55;color:var(--txt2)}
.prop-compare-col li{margin-bottom:.35rem}
.prop-compare-col--antes{background:#fef2f2;border-color:#fecaca}
.prop-compare-col--antes h4{color:#b91c1c}
.prop-compare-col--depois,.prop-compare-col--beneficios{background:#f0fdf4;border-color:#bbf7d0}
.prop-compare-col--depois h4,.prop-compare-col--beneficios h4{color:#15803d}
.prop-compare-col--incluso{background:#eff6ff;border-color:#bfdbfe}
.prop-compare-col--incluso h4{color:#1d4ed8}
.prop-nota-tecnica{font-size:.78rem;color:var(--txt3);margin-top:.5rem;font-style:italic}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
.form-group input[type=email],.form-group input[type=tel]{width:100%;padding:.65rem .85rem;border:1px solid var(--rim);border-radius:8px;font-size:.9rem;font-family:inherit}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:.65rem 1.2rem;margin-bottom:.5rem}
.info-grid label{display:block;font-size:.68rem;color:var(--txt3);margin-bottom:.12rem}
.info-grid span{font-size:.88rem;font-weight:600}
table{width:100%;border-collapse:collapse;font-size:.8rem}
th{text-align:left;color:var(--txt3);font-weight:600;font-size:.68rem;text-transform:uppercase;padding:.45rem .5rem;border-bottom:2px solid var(--rim)}
td{padding:.5rem;border-bottom:1px solid var(--rim);vertical-align:top}
.td-r{text-align:right}
.totais{margin-top:.6rem;border-top:2px solid var(--rim);padding-top:.65rem}
.totais-row{display:flex;justify-content:space-between;padding:.28rem 0;font-size:.85rem;color:var(--txt2)}
.totais-row.grand{font-size:1.05rem;font-weight:800;color:var(--navy);margin-top:.35rem}
.totais-row.grand span:last-child{color:var(--cyan)}
.prop-mensalidade-box{margin-top:1rem;padding:1rem 1.15rem;border-radius:10px;background:linear-gradient(135deg,#eff6ff,#f0fdf4);border:1px solid #bfdbfe}
.prop-mensalidade-box h3{font-size:.85rem;font-weight:700;color:var(--navy);margin-bottom:.35rem}
.prop-mensalidade-box p{font-size:.8rem;color:var(--txt2);line-height:1.5;margin:0}
.prop-mensalidade-box .valor{font-size:1.15rem;font-weight:800;color:var(--cyan);margin-top:.4rem}
.prop-dia-venc-options{display:flex;flex-wrap:wrap;gap:.65rem;margin-top:.35rem}
.prop-dia-venc-options label{display:flex;align-items:center;gap:.4rem;padding:.55rem .85rem;border:2px solid var(--rim);border-radius:8px;font-size:.82rem;font-weight:600;cursor:pointer;transition:border-color .15s,background .15s}
.prop-dia-venc-options label:has(input:checked){border-color:var(--cyan);background:#eff6ff;color:var(--navy)}
.prop-dia-venc-options input{width:16px;height:16px;accent-color:var(--cyan);margin:0}
.estado{text-align:center;padding:2.5rem 1.5rem}
.estado .ico{font-size:3rem;margin-bottom:.8rem}
.estado h2{font-size:1.25rem;margin-bottom:.4rem}
.estado p{color:var(--txt2);font-size:.88rem;line-height:1.5}
.form-group{margin-bottom:1rem}
.form-group label{display:block;font-size:.75rem;font-weight:600;color:var(--txt2);margin-bottom:.35rem}
.form-group input[type=text]{width:100%;padding:.65rem .85rem;border:1px solid var(--rim);border-radius:8px;font-size:.9rem;font-family:inherit}
.checkbox-row{display:flex;gap:.6rem;padding:.85rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;cursor:pointer;font-size:.8rem;color:var(--txt2);line-height:1.45}
.checkbox-row input{width:16px;height:16px;margin-top:.15rem;accent-color:var(--green);flex-shrink:0}
.btn{width:100%;padding:.9rem;border:none;border-radius:8px;font-size:.95rem;font-weight:700;cursor:pointer;font-family:inherit}
.btn-primary{background:linear-gradient(135deg,#005fa3,#00b4ff);color:#fff}
.btn-primary:disabled{opacity:.45;cursor:not-allowed}
.btn-secondary{background:#fff;color:var(--navy);border:2px solid var(--rim)}
.btn-secondary:hover{border-color:var(--cyan);color:var(--cyan)}
.prop-toolbar{display:flex;flex-wrap:wrap;gap:.65rem;align-items:center;margin-bottom:1rem;padding:.85rem 1rem;background:#fff;border-radius:12px;border:1px solid var(--rim);box-shadow:0 2px 12px rgba(8,18,42,.06)}
.prop-toolbar p{flex:1;min-width:12rem;font-size:.78rem;color:var(--txt2);margin:0;line-height:1.45}
.prop-assembleia-options{display:flex;flex-wrap:wrap;gap:.65rem;margin:.35rem 0 .5rem}
.prop-assembleia-options label{display:flex;align-items:center;gap:.4rem;padding:.55rem .85rem;border:2px solid var(--rim);border-radius:8px;font-size:.82rem;font-weight:600;cursor:pointer}
.prop-assembleia-options label:has(input:checked){border-color:var(--cyan);background:#eff6ff}
.prop-assembleia-options input{width:16px;height:16px;accent-color:var(--cyan);margin:0}
#wrapDataAssembleiaPdf{display:none;margin-top:.5rem}
#wrapDataAssembleiaPdf.visible{display:block}
#wrapDataAssembleiaPdf input[type=date]{width:100%;max-width:16rem;padding:.65rem .85rem;border:1px solid var(--rim);border-radius:8px;font-size:.9rem;font-family:inherit}
.prop-modal-overlay{position:fixed;inset:0;background:rgba(8,18,42,.55);z-index:1000;display:none;align-items:center;justify-content:center;padding:1rem}
.prop-modal-overlay.open{display:flex}
.prop-modal{background:#fff;border-radius:14px;max-width:28rem;width:100%;padding:1.35rem 1.5rem;box-shadow:0 12px 40px rgba(8,18,42,.2)}
.prop-modal h3{font-size:1rem;font-weight:700;color:var(--navy);margin-bottom:.35rem}
.prop-modal>p{font-size:.78rem;color:var(--txt2);line-height:1.5;margin-bottom:1rem}
.prop-modal-actions{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1.1rem}
.prop-modal-actions .btn{width:auto;flex:1;min-width:7rem;padding:.75rem 1rem;font-size:.85rem}
.alert{padding:.75rem 1rem;border-radius:8px;font-size:.82rem;margin-bottom:.8rem;display:none}
.alert-err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.badge{display:inline-block;font-size:.62rem;padding:.15rem .45rem;border-radius:4px;font-weight:700;margin-left:.35rem;vertical-align:middle}
.badge-ok{background:rgba(34,197,94,.15);color:#15803d}
.badge-warn{background:rgba(245,158,11,.15);color:#b45309}
.footer{text-align:center;font-size:.72rem;color:var(--txt3);margin:2rem 0}
@media(max-width:520px){.info-grid{grid-template-columns:1fr}.form-row,.prop-compare-grid{grid-template-columns:1fr}}
@media print{
  .no-print{display:none!important}
  body{background:#fff}
  .hero{background:#08122a!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .container{margin-top:0;max-width:100%}
  .card{box-shadow:none;border:1px solid #ddd;break-inside:avoid}
}
</style>
</head>
<body>

<header class="hero">
  <div class="hero-inner">
    <img src="/image/logo.png" alt="AquaIOT">
    <div>
      <h1>Proposta Comercial</h1>
      <p>Monitoramento inteligente de água · <?= htmlspecialchars($prop['tipo_nome']) ?></p>
    </div>
  </div>
</header>

<div class="container">

<?php if ($estado === 'invalido' || $estado === 'indisponivel'): ?>
  <div class="card estado">
    <div class="ico">🔗</div>
    <h2>Link indisponível</h2>
    <p>Esta proposta não está disponível. Entre em contato com seu consultor AquaIOT.</p>
  </div>

<?php elseif ($estado === 'rascunho'): ?>
  <div class="card estado">
    <div class="ico">📝</div>
    <h2>Proposta em preparação</h2>
    <p>Nossa equipe ainda está finalizando esta proposta. Você receberá um novo link quando estiver pronta para visualização.</p>
  </div>

<?php elseif ($estado === 'encerrado'): ?>
  <div class="card estado">
    <div class="ico">🚫</div>
    <h2>Proposta encerrada</h2>
    <p>Esta proposta foi cancelada ou não está mais ativa.</p>
  </div>

<?php elseif ($estado === 'expirado'): ?>
  <div class="card estado">
    <div class="ico">⏰</div>
    <h2>Proposta expirada</h2>
    <p>A validade encerrou em <?= prop_fmt_data($validadeExibir) ?>. Solicite uma nova proposta à AquaIOT.</p>
  </div>

<?php elseif ($estado === 'aprovado'): ?>
  <div class="card estado no-print">
    <div class="ico">✅</div>
    <h2>Proposta aprovada</h2>
    <p>Aprovada por <strong><?= htmlspecialchars($prop['nome_assinante'] ?: $prop['orc_nome_assinante'] ?: '—') ?></strong>.
      <?php
      $emA = $prop['assinante_email'] ?? $prop['cliente_contato'] ?? '';
      $telA = $prop['assinante_telefone'] ?? $prop['cliente_telefone'] ?? '';
      if ($emA || $telA): ?>
      <br><span style="font-size:.85rem;color:var(--txt2)">
        <?php if ($emA): ?>E-mail: <?= htmlspecialchars($emA) ?><?php endif; ?>
        <?php if ($emA && $telA): ?> · <?php endif; ?>
        <?php if ($telA): ?>Tel.: <?= htmlspecialchars($telA) ?><?php endif; ?>
      </span>
      <?php endif; ?>
      <?php
      $diaVencA = (int)($prop['dia_vencimento_mensalidade'] ?? 0);
      if ($diaVencA > 0 && $mensalidade > 0): ?>
      <br><span style="font-size:.85rem;color:var(--txt2)">Vencimento da mensalidade: <strong>dia <?= $diaVencA ?></strong> de cada mês</span>
      <?php endif; ?>
      <?php if (isset($prop['tera_assembleia']) && (int)$prop['tera_assembleia'] >= 0): ?>
      <br><span style="font-size:.85rem;color:var(--txt2)">Assembleia: <strong><?= htmlspecialchars(prop_texto_assembleia($prop)) ?></strong></span>
      <?php endif; ?>
      Nossa equipe entrará em contato para dar início ao projeto.</p>
  </div>

<?php endif; ?>

<?php if ($mostrarConteudo): ?>

  <div class="prop-toolbar no-print">
    <p>Guarde ou imprima esta proposta em PDF para apresentar à administração ou assembleia do condomínio.</p>
    <button type="button" class="btn btn-secondary" id="btnBaixarPdf" style="width:auto;padding:.65rem 1.1rem;font-size:.85rem">Baixar PDF</button>
  </div>

  <div class="card">
    <div class="card-title">Resumo</div>
    <div class="info-grid">
      <div><label>Cliente</label><span><?= htmlspecialchars($prop['cliente_nome']) ?></span></div>
      <div><label>Referência</label><span><?= htmlspecialchars($prop['numero']) ?></span></div>
      <?php if ($enderecoCliente !== ''): ?>
      <div style="grid-column:1/-1"><label>Endereço</label><span><?= htmlspecialchars($enderecoCliente) ?></span></div>
      <?php endif; ?>
      <div><label>Consultor</label><span><?= htmlspecialchars($prop['vendedor_nome'] ?? '—') ?></span></div>
      <div><label>Válida até</label><span><?= prop_fmt_data($validadeExibir) ?></span></div>
      <?php if (!empty($prop['unidades'])): ?>
      <div><label>Unidades</label><span><?= (int)$prop['unidades'] ?></span></div>
      <?php endif; ?>
    </div>
  </div>

  <?php
  $temComercial = $comercial['condicao_pagamento'] !== ''
      || ($totais['desconto'] ?? 0) > 0
      || $comercial['dias_execucao'] > 0
      || $comercial['dias_disponibilidade_equipamentos'] > 0
      || $mensalidade > 0;
  if ($temComercial): ?>
  <div class="card">
    <div class="card-title">Condições comerciais</div>
    <div class="info-grid">
      <?php if ($comercial['condicao_pagamento'] !== ''): ?>
      <div style="grid-column:1/-1"><label>Condição de pagamento</label><span><?= htmlspecialchars($comercial['condicao_pagamento']) ?></span></div>
      <?php endif; ?>
      <?php if ($comercial['dias_execucao'] > 0): ?>
      <div><label>Prazo de execução</label><span><?= (int)$comercial['dias_execucao'] ?> dia<?= $comercial['dias_execucao'] > 1 ? 's' : '' ?> úteis</span></div>
      <?php endif; ?>
      <?php if ($comercial['dias_disponibilidade_equipamentos'] > 0): ?>
      <div><label>Disponibilidade dos equipamentos</label><span><?= (int)$comercial['dias_disponibilidade_equipamentos'] ?> dia<?= $comercial['dias_disponibilidade_equipamentos'] > 1 ? 's' : '' ?> após confirmação do pedido</span></div>
      <?php endif; ?>
      <?php if ($mensalidade > 0): ?>
      <div style="grid-column:1/-1"><label>Mensalidade (monitoramento)</label><span style="color:var(--cyan);font-weight:700"><?= prop_fmt_brl($mensalidade) ?>/mês</span></div>
      <?php endif; ?>
      <?php if (($totais['desconto'] ?? 0) > 0): ?>
      <div><label>Desconto aplicado</label><span style="color:var(--green)">
        − <?= prop_fmt_brl((float)$totais['desconto']) ?>
        <?php if (($totais['desconto_pct'] ?? 0) > 0 && ($totais['desconto_valor'] ?? 0) <= 0): ?>
          (<?= number_format((float)$totais['desconto_pct'], 1, ',', '.') ?>%)
        <?php endif; ?>
      </span></div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php foreach ($secoes as $sec): ?>
  <section class="card secao">
    <h2><?= htmlspecialchars($sec['titulo'] ?? '') ?></h2>
    <div class="corpo"><?= $sec['html'] ?? '' ?></div>
  </section>
  <?php endforeach; ?>

  <div class="card">
    <div class="card-title">Investimento</div>
    <p style="font-size:.78rem;color:var(--txt3);margin-bottom:.75rem">Valores conforme composição técnica acordada (sem alteração pela narrativa).</p>
    <div style="overflow-x:auto">
    <table>
      <thead>
        <tr>
          <th>Descrição</th>
          <th class="td-r">Qtd</th>
          <th class="td-r">Unit.</th>
          <th class="td-r">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($itens as $it): ?>
        <tr>
          <td><?= htmlspecialchars($it['descricao']) ?></td>
          <td class="td-r"><?= htmlspecialchars((string)$it['quantidade']) ?></td>
          <td class="td-r"><?= prop_fmt_brl((float)$it['valor_unitario']) ?></td>
          <td class="td-r" style="font-weight:600"><?= prop_fmt_brl((float)$it['total_item']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="totais">
      <?php if (($totais['desconto'] ?? 0) > 0): ?>
      <div class="totais-row"><span>Subtotal</span><span><?= prop_fmt_brl((float)$totais['subtotal']) ?></span></div>
      <div class="totais-row"><span>Desconto<?php
        if (($totais['desconto_pct'] ?? 0) > 0 && ($totais['desconto_valor'] ?? 0) <= 0) {
            echo ' (' . number_format((float)$totais['desconto_pct'], 1, ',', '.') . '%)';
        }
      ?></span><span style="color:var(--green)">- <?= prop_fmt_brl((float)$totais['desconto']) ?></span></div>
      <?php endif; ?>
      <?php if (($totais['despesa_deslocamento'] ?? 0) > 0): ?>
      <div class="totais-row"><span>Deslocamento</span><span><?= prop_fmt_brl((float)$totais['despesa_deslocamento']) ?></span></div>
      <?php endif; ?>
      <div class="totais-row grand"><span>Total do investimento (implantação)</span><span><?= prop_fmt_brl((float)$totais['total']) ?></span></div>
    </div>
    <?php if ($mensalidade > 0): ?>
    <div class="prop-mensalidade-box">
      <h3>Monitoramento mensal — utilização da tecnologia</h3>
      <p>Após a implantação, o condomínio passa a utilizar a plataforma AquaIOT de forma contínua (leituras, alertas, relatórios e suporte).
        O valor abaixo refere-se à <strong>mensalidade</strong>, distinta do investimento único de equipamentos e instalação.</p>
      <div class="valor"><?= prop_fmt_brl($mensalidade) ?> <span style="font-size:.78rem;font-weight:600;color:var(--txt2)">/ mês</span></div>
    </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($prop['obs_cliente'])): ?>
  <div class="card">
    <div class="card-title">Observações</div>
    <p style="font-size:.85rem;color:var(--txt2);line-height:1.55"><?= nl2br(htmlspecialchars($prop['obs_cliente'])) ?></p>
  </div>
  <?php endif; ?>

<?php if ($estado === 'disponivel'): ?>

  <div class="card no-print">
    <div class="card-title">Assinatura digital</div>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem;line-height:1.5">
      Ao assinar, você confirma a aceitação desta proposta e autoriza a AquaIOT a iniciar o planejamento da solução,
      nos termos e valores apresentados<?= $validadeExibir ? ' (válida até ' . prop_fmt_data($validadeExibir) . ')' : '' ?>.
    </p>
    <div id="msgErro" class="alert alert-err"></div>
    <div class="form-group">
      <label>Nome completo *</label>
      <input type="text" id="nomeAssinante" placeholder="Seu nome completo" autocomplete="name">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>E-mail *</label>
        <input type="email" id="emailAssinante" placeholder="seu@email.com" autocomplete="email"
          value="<?= htmlspecialchars($prefillEmail) ?>">
      </div>
      <div class="form-group">
        <label>Telefone / WhatsApp *</label>
        <input type="tel" id="telAssinante" placeholder="(00) 00000-0000" autocomplete="tel"
          value="<?= htmlspecialchars($prefillTel) ?>">
      </div>
    </div>
    <?php if ($mensalidade > 0): ?>
    <div class="form-group" id="wrapDiaVencimento">
      <label>Dia de vencimento da mensalidade *</label>
      <p style="font-size:.75rem;color:var(--txt3);margin:.2rem 0 .5rem;line-height:1.45">
        Escolha o dia fixo de cada mês para o pagamento do monitoramento (<?= prop_fmt_brl($mensalidade) ?>/mês).
      </p>
      <div class="prop-dia-venc-options" role="radiogroup" aria-label="Dia de vencimento">
        <label><input type="radio" name="diaVencimento" value="5"> Dia 5</label>
        <label><input type="radio" name="diaVencimento" value="10"> Dia 10</label>
        <label><input type="radio" name="diaVencimento" value="15"> Dia 15</label>
      </div>
    </div>
    <?php endif; ?>
    <label class="checkbox-row" for="chkAceite">
      <input type="checkbox" id="chkAceite">
      <span>Li e concordo com os termos desta proposta comercial, incluindo investimento<?= $mensalidade > 0 ? ', mensalidade e o dia de vencimento escolhido' : '' ?>, prazos e condições descritos.</span>
    </label>
    <button type="button" class="btn btn-primary" id="btnAprovar" disabled style="margin-top:.85rem">Confirmar aprovação</button>
  </div>

<?php endif; ?>

<?php endif; ?>

  <p class="footer">AquaIOT — <a href="<?= htmlspecialchars(APP_URL) ?>" style="color:var(--cyan);text-decoration:none"><?= htmlspecialchars(APP_URL) ?></a></p>
</div>

<?php if ($mostrarConteudo): ?>
<div class="prop-modal-overlay no-print" id="modalPdfAssembleia" role="dialog" aria-modal="true" aria-labelledby="modalPdfTitulo">
  <div class="prop-modal">
    <h3 id="modalPdfTitulo">Antes de baixar o PDF</h3>
    <p>Informe se esta proposta será levada à assembleia do condomínio. Isso ajuda nosso time comercial a acompanhar o andamento.</p>
    <div id="msgErroPdf" class="alert alert-err"></div>
    <div class="form-group" style="margin-bottom:.5rem">
      <label>Assembleia de condomínio *</label>
      <div class="prop-assembleia-options" role="radiogroup" aria-label="Haverá assembleia">
        <label><input type="radio" name="pdfTeraAssembleia" value="1"<?= $teraAssembleiaPref === 1 ? ' checked' : '' ?>> Sim, haverá assembleia</label>
        <label><input type="radio" name="pdfTeraAssembleia" value="0"<?= $teraAssembleiaPref === 0 ? ' checked' : '' ?>> Não haverá assembleia</label>
      </div>
      <div id="wrapDataAssembleiaPdf" class="<?= $teraAssembleiaPref === 1 ? 'visible' : '' ?>">
        <label for="dataAssembleiaPdf" style="display:block;font-size:.75rem;font-weight:600;color:var(--txt2);margin-bottom:.35rem">Data prevista da assembleia *</label>
        <input type="date" id="dataAssembleiaPdf" min="<?= htmlspecialchars($dataAssembleiaMin, ENT_QUOTES, 'UTF-8') ?>"
          value="<?= htmlspecialchars($dataAssembleiaPref, ENT_QUOTES, 'UTF-8') ?>">
      </div>
    </div>
    <div class="prop-modal-actions">
      <button type="button" class="btn btn-secondary" id="btnModalPdfCancelar">Cancelar</button>
      <button type="button" class="btn btn-primary" id="btnModalPdfConfirmar" disabled>Baixar PDF</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const PROP_TOKEN = <?= json_encode($token) ?>;
<?php if ($mostrarConteudo): ?>
(function propPdfAssembleia() {
  const modal = document.getElementById('modalPdfAssembleia');
  const btnAbrir = document.getElementById('btnBaixarPdf');
  const btnCancelar = document.getElementById('btnModalPdfCancelar');
  const btnConfirmar = document.getElementById('btnModalPdfConfirmar');
  const wrapData = document.getElementById('wrapDataAssembleiaPdf');
  const inputData = document.getElementById('dataAssembleiaPdf');
  const msgPdf = document.getElementById('msgErroPdf');
  if (!modal || !btnAbrir || !btnConfirmar) return;

  function pdfTeraAssembleiaVal() {
    const r = document.querySelector('input[name="pdfTeraAssembleia"]:checked');
    return r ? parseInt(r.value, 10) : null;
  }
  function pdfAssembleiaOk() {
    const t = pdfTeraAssembleiaVal();
    if (t === 0) return true;
    if (t === 1) return !!(inputData && inputData.value);
    return false;
  }
  function syncPdfAssembleiaUi() {
    const t = pdfTeraAssembleiaVal();
    if (wrapData) wrapData.classList.toggle('visible', t === 1);
  }
  function validarPdfModal() {
    syncPdfAssembleiaUi();
    btnConfirmar.disabled = !pdfAssembleiaOk();
  }
  function abrirModal() {
    msgPdf.style.display = 'none';
    modal.classList.add('open');
    validarPdfModal();
  }
  function fecharModal() {
    modal.classList.remove('open');
  }

  btnAbrir.addEventListener('click', abrirModal);
  btnCancelar && btnCancelar.addEventListener('click', fecharModal);
  modal.addEventListener('click', e => { if (e.target === modal) fecharModal(); });
  document.querySelectorAll('input[name="pdfTeraAssembleia"]').forEach(el => el.addEventListener('change', validarPdfModal));
  if (inputData) inputData.addEventListener('change', validarPdfModal);

  btnConfirmar.addEventListener('click', async () => {
    if (!pdfAssembleiaOk()) return;
    const t = pdfTeraAssembleiaVal();
    msgPdf.style.display = 'none';
    btnConfirmar.disabled = true;
    btnConfirmar.textContent = 'Salvando…';
    try {
      const r = await fetch('/aquaiot-v2/api/?action=prop_registrar_pdf', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token: PROP_TOKEN,
          tera_assembleia: t,
          data_assembleia: t === 1 && inputData ? inputData.value : null,
        }),
      });
      const d = await r.json();
      if (!d.ok) {
        msgPdf.textContent = d.error || 'Erro ao registrar.';
        msgPdf.style.display = 'block';
        btnConfirmar.disabled = false;
        btnConfirmar.textContent = 'Baixar PDF';
        return;
      }
      fecharModal();
      window.print();
    } catch (e) {
      msgPdf.textContent = 'Erro de conexão. Tente novamente.';
      msgPdf.style.display = 'block';
    }
    btnConfirmar.disabled = false;
    btnConfirmar.textContent = 'Baixar PDF';
    validarPdfModal();
  });
})();
<?php endif; ?>
<?php if ($estado === 'disponivel'): ?>
(function propAprovar() {
  const HAS_MENSALIDADE = <?= $mensalidade > 0 ? 'true' : 'false' ?>;
  const chk = document.getElementById('chkAceite');
  const nome = document.getElementById('nomeAssinante');
  const email = document.getElementById('emailAssinante');
  const tel = document.getElementById('telAssinante');
  const btn = document.getElementById('btnAprovar');
  if (!btn) return;
  function telDigitos(v) { return (v || '').replace(/\D/g, ''); }
  function emailOk(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((v || '').trim()); }
  function diaVencimentoOk() {
    if (!HAS_MENSALIDADE) return true;
    const r = document.querySelector('input[name="diaVencimento"]:checked');
    return r && [5, 10, 15].includes(parseInt(r.value, 10));
  }
  function validar() {
    btn.disabled = !(
      nome.value.trim().length >= 3 &&
      emailOk(email.value) &&
      telDigitos(tel.value).length >= 10 &&
      diaVencimentoOk() &&
      chk.checked
    );
  }
  chk.addEventListener('change', validar);
  [nome, email, tel].forEach(el => el && el.addEventListener('input', validar));
  document.querySelectorAll('input[name="diaVencimento"]').forEach(el => el.addEventListener('change', validar));
  validar();
  btn.addEventListener('click', async () => {
    const msg = document.getElementById('msgErro');
    msg.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Processando…';
    try {
      const r = await fetch('/aquaiot-v2/api/?action=prop_aprovar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token: PROP_TOKEN,
          nome_assinante: nome.value.trim(),
          email: email.value.trim(),
          telefone: tel.value.trim(),
          dia_vencimento_mensalidade: HAS_MENSALIDADE
            ? parseInt(document.querySelector('input[name="diaVencimento"]:checked').value, 10)
            : null,
          aceite: true,
        }),
      });
      const d = await r.json();
      if (d.ok) {
        location.reload();
      } else {
        msg.textContent = d.error || 'Erro ao processar.';
        msg.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Confirmar aprovação';
        validar();
      }
    } catch (e) {
      msg.textContent = 'Erro de conexão. Tente novamente.';
      msg.style.display = 'block';
      btn.disabled = false;
      btn.textContent = 'Confirmar aprovação';
      validar();
    }
  });
})();
<?php endif; ?>
</script>
</body>
</html>
