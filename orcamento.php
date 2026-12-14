<?php
/**
 * AquaIOT — Página pública de aprovação de orçamento
 * Acessada pelo cliente via link: /aquaiot-v2/orcamento.php?t={token}
 * Sem sessão, sem login. O token é o único mecanismo de autenticação.
 */
require_once __DIR__ . '/config.php';

$token = trim($_GET['t'] ?? '');
$estado = 'invalido';
$orc    = null;
$erro   = '';

if (strlen($token) === 64 && preg_match('/^[0-9a-f]+$/', $token)) {
    $pdo = db();
    require_once __DIR__ . '/lib/PropostaComercial/proposta_schema.php';
    proposta_public_ensure_colunas($pdo);
    $st  = $pdo->prepare('
        SELECT o.id, o.numero, o.cliente_nome, o.cliente_contato, o.status, o.validade,
               o.dias_execucao, o.dias_disponibilidade_equipamentos,
               o.despesa_deslocamento, o.desconto_pct, o.desconto_valor,
               o.obs_cliente, o.condicao_pagamento, o.aprovado_em, o.nome_assinante,
               v.nome AS vendedor_nome
        FROM orc_orcamentos o
        LEFT JOIN aq_clientes v ON v.id = o.vendedor_id
        WHERE o.token_aprovacao = ? LIMIT 1
    ');
    $st->execute([$token]);
    $orc = $st->fetch(PDO::FETCH_ASSOC);

    if (!$orc) {
        $estado = 'invalido';
    } elseif ($orc['status'] === 'aprovado') {
        $estado = 'aprovado';
    } elseif (in_array($orc['status'], ['cancelado','reprovado','expirado'], true)) {
        $estado = 'encerrado';
    } elseif ($orc['validade'] && $orc['validade'] < date('Y-m-d')) {
        $estado = 'expirado';
    } else {
        $estado = 'disponivel';
        // Carrega itens
        $itSt = $pdo->prepare('SELECT tipo, descricao, quantidade, valor_unitario, desconto_item_pct FROM orc_itens WHERE orcamento_id = ? ORDER BY id');
        $itSt->execute([$orc['id']]);
        $orc['itens'] = $itSt->fetchAll(PDO::FETCH_ASSOC);

        // Calcula total
        $subtotal = 0;
        foreach ($orc['itens'] as $it) {
            $subtotal += (float)$it['valor_unitario'] * (float)$it['quantidade'] * (1 - (float)$it['desconto_item_pct'] / 100);
        }
        $subtotal += (float)$orc['despesa_deslocamento'];
        $desconto  = max((float)$orc['desconto_valor'], round($subtotal * (float)$orc['desconto_pct'] / 100, 2));
        $orc['total'] = max(0, round($subtotal - $desconto, 2));
        $orc['desconto_calculado'] = round($desconto, 2);
    }
} else {
    $estado = 'invalido';
}

function fmtBRL(float $v): string {
    return 'R$ ' . number_format($v, 2, ',', '.');
}
function fmtData(string $d): string {
    if (!$d) return '—';
    [$y,$m,$dd] = explode('-', $d);
    return "$dd/$m/$y";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Orçamento <?= $orc ? htmlspecialchars($orc['numero']) : '' ?> — AquaIOT</title>
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg:    #f0f4f8;
    --card:  #ffffff;
    --cyan:  #00bcd4;
    --green: #22c55e;
    --red:   #ef4444;
    --amber: #f59e0b;
    --txt1:  #1a2332;
    --txt2:  #4b5563;
    --txt3:  #9ca3af;
    --rim:   #e5e7eb;
    --shadow: 0 2px 16px rgba(0,0,0,.08);
  }
  body { background: var(--bg); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: var(--txt1); min-height: 100vh; }

  /* ── Header ── */
  .header { background: #08122a; padding: 1.2rem 2rem; display: flex; align-items: center; gap: 1rem; }
  .header img { width: 40px; height: 40px; object-fit: contain; }
  .header-title { color: #fff; font-size: 1.1rem; font-weight: 600; }
  .header-sub   { color: rgba(255,255,255,.5); font-size: .78rem; }

  /* ── Container ── */
  .container { max-width: 760px; margin: 2rem auto; padding: 0 1rem 4rem; }

  /* ── Cards ── */
  .card { background: var(--card); border-radius: 12px; box-shadow: var(--shadow); padding: 1.5rem; margin-bottom: 1.2rem; }
  .card-title { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--txt3); margin-bottom: .8rem; }

  /* ── Info grid ── */
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem 1.5rem; }
  .info-item label { display: block; font-size: .7rem; color: var(--txt3); margin-bottom: .15rem; }
  .info-item span  { font-size: .88rem; font-weight: 600; color: var(--txt1); }

  /* ── Tabela de itens ── */
  table { width: 100%; border-collapse: collapse; font-size: .82rem; }
  th { text-align: left; color: var(--txt3); font-weight: 500; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; padding: .5rem .6rem; border-bottom: 1px solid var(--rim); }
  td { padding: .55rem .6rem; border-bottom: 1px solid var(--rim); vertical-align: top; }
  tr:last-child td { border-bottom: none; }
  .td-right { text-align: right; }
  .tipo-chip { display: inline-block; font-size: .65rem; padding: .1rem .45rem; border-radius: 20px; background: rgba(0,188,212,.1); color: var(--cyan); font-weight: 600; white-space: nowrap; }
  .tipo-chip.servico { background: rgba(34,197,94,.1); color: var(--green); }
  .tipo-chip.despesa { background: rgba(245,158,11,.1); color: var(--amber); }

  /* ── Totais ── */
  .totais { margin-top: .5rem; }
  .totais-row { display: flex; justify-content: space-between; align-items: center; padding: .35rem 0; font-size: .85rem; color: var(--txt2); }
  .totais-row.total { border-top: 2px solid var(--rim); margin-top: .4rem; padding-top: .7rem; font-size: 1.1rem; font-weight: 700; color: var(--txt1); }
  .totais-row.total span:last-child { color: var(--cyan); }

  /* ── Observações ── */
  .obs-box { background: #f8fafc; border-left: 3px solid var(--cyan); border-radius: 0 8px 8px 0; padding: .8rem 1rem; font-size: .83rem; color: var(--txt2); line-height: 1.5; }

  /* ── Estado do orçamento (aprovado/encerrado/inválido) ── */
  .estado-card { text-align: center; padding: 3rem 2rem; }
  .estado-icon { font-size: 3.5rem; margin-bottom: 1rem; }
  .estado-titulo { font-size: 1.4rem; font-weight: 700; margin-bottom: .5rem; }
  .estado-sub    { font-size: .9rem; color: var(--txt2); }
  .estado-card.ok    .estado-titulo { color: var(--green); }
  .estado-card.error .estado-titulo { color: var(--red); }
  .estado-card.warn  .estado-titulo { color: var(--amber); }

  /* ── Formulário de aprovação ── */
  .form-aprovacao { margin-top: 1.5rem; }
  .form-group { margin-bottom: 1rem; }
  .form-group label { display: block; font-size: .78rem; font-weight: 600; color: var(--txt2); margin-bottom: .35rem; }
  .form-group input[type=text] { width: 100%; padding: .65rem .8rem; border: 1px solid var(--rim); border-radius: 8px; font-size: .9rem; color: var(--txt1); background: #f8fafc; outline: none; transition: border-color .2s; }
  .form-group input[type=text]:focus { border-color: var(--cyan); background: #fff; }
  .checkbox-row { display: flex; align-items: flex-start; gap: .6rem; padding: .8rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; cursor: pointer; }
  .checkbox-row input { margin-top: .15rem; width: 16px; height: 16px; accent-color: var(--green); cursor: pointer; flex-shrink: 0; }
  .checkbox-row span { font-size: .82rem; color: var(--txt2); line-height: 1.45; }
  .btn-aprovar { width: 100%; padding: .9rem; background: var(--green); color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 700; cursor: pointer; margin-top: .8rem; transition: opacity .2s; }
  .btn-aprovar:hover  { opacity: .9; }
  .btn-aprovar:disabled { opacity: .5; cursor: not-allowed; }
  .alert { padding: .75rem 1rem; border-radius: 8px; font-size: .83rem; margin-bottom .8rem; }
  .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
  .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }

  /* ── Footer ── */
  .footer { text-align: center; color: var(--txt3); font-size: .72rem; margin-top: 2rem; }

  @media (max-width: 500px) {
    .info-grid { grid-template-columns: 1fr; }
    .container { padding: 0 .7rem 3rem; }
    .card { padding: 1.1rem; }
  }
</style>
</head>
<body>

<div class="header">
  <img src="/image/logo.png" alt="AquaIOT">
  <div>
    <div class="header-title">AquaIOT</div>
    <div class="header-sub">Proposta Comercial</div>
  </div>
</div>

<div class="container">

<?php if ($estado === 'invalido'): ?>
  <div class="card estado-card error">
    <div class="estado-icon">🔗</div>
    <div class="estado-titulo">Link inválido</div>
    <div class="estado-sub">Este link de orçamento não existe ou foi removido.<br>Entre em contato com seu consultor AquaIOT.</div>
  </div>

<?php elseif ($estado === 'encerrado'): ?>
  <div class="card estado-card error">
    <div class="estado-icon">🚫</div>
    <div class="estado-titulo">Orçamento encerrado</div>
    <div class="estado-sub">Este orçamento foi cancelado ou reprovado e não está mais disponível.</div>
  </div>

<?php elseif ($estado === 'expirado'): ?>
  <div class="card estado-card warn">
    <div class="estado-icon">⏰</div>
    <div class="estado-titulo">Orçamento expirado</div>
    <div class="estado-sub">A validade deste orçamento encerrou em <?= fmtData($orc['validade'] ?? '') ?>.<br>Entre em contato para solicitar uma nova proposta.</div>
  </div>

<?php elseif ($estado === 'aprovado'): ?>
  <div class="card estado-card ok">
    <div class="estado-icon">✅</div>
    <div class="estado-titulo">Orçamento aprovado!</div>
    <div class="estado-sub">
      Aprovado por <strong><?= htmlspecialchars($orc['nome_assinante'] ?? '—') ?></strong>
      em <?= fmtData(substr($orc['aprovado_em'] ?? '', 0, 10)) ?>.<br>
      Nossa equipe entrará em contato para dar início ao projeto.
    </div>
  </div>
  <!-- Exibe resumo somente leitura -->
  <div class="card">
    <div class="card-title">Orçamento <?= htmlspecialchars($orc['numero']) ?></div>
    <div class="info-grid">
      <div class="info-item"><label>Cliente</label><span><?= htmlspecialchars($orc['cliente_nome']) ?></span></div>
      <div class="info-item"><label>Consultor</label><span><?= htmlspecialchars($orc['vendedor_nome'] ?? '—') ?></span></div>
    </div>
  </div>

<?php elseif ($estado === 'disponivel'): ?>

  <!-- Cabeçalho do orçamento -->
  <div class="card">
    <div class="card-title">Proposta <?= htmlspecialchars($orc['numero']) ?></div>
    <div class="info-grid">
      <div class="info-item"><label>Cliente</label><span><?= htmlspecialchars($orc['cliente_nome']) ?></span></div>
      <div class="info-item"><label>Consultor</label><span><?= htmlspecialchars($orc['vendedor_nome'] ?? '—') ?></span></div>
      <?php if (!empty(trim((string)($orc['cliente_endereco'] ?? '')))): ?>
      <div class="info-item" style="grid-column:1/-1"><label>Endereço</label><span><?= htmlspecialchars($orc['cliente_endereco']) ?></span></div>
      <?php endif; ?>
      <div class="info-item"><label>Válido até</label><span><?= fmtData($orc['validade'] ?? '') ?></span></div>
      <div class="info-item"><label>Prazo de execução</label><span><?= (int)$orc['dias_execucao'] ?> dia(s)</span></div>
      <?php if (!empty($orc['dias_disponibilidade_equipamentos'])): ?>
      <div class="info-item"><label>Disponibilidade dos equipamentos</label><span><?= (int)$orc['dias_disponibilidade_equipamentos'] ?> dia<?= (int)$orc['dias_disponibilidade_equipamentos'] > 1 ? 's' : '' ?> após confirmação</span></div>
      <?php endif; ?>
      <?php if ($orc['condicao_pagamento']): ?>
      <div class="info-item" style="grid-column:1/-1"><label>Condição de pagamento</label><span><?= htmlspecialchars($orc['condicao_pagamento']) ?></span></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Itens -->
  <div class="card">
    <div class="card-title">Itens da proposta</div>
    <div style="overflow-x:auto">
    <table>
      <thead>
        <tr>
          <th style="width:40%">Descrição</th>
          <th>Tipo</th>
          <th class="td-right">Qtd</th>
          <th class="td-right">Unit.</th>
          <th class="td-right">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orc['itens'] as $it):
          $sub = (float)$it['valor_unitario'] * (float)$it['quantidade'] * (1 - (float)$it['desconto_item_pct'] / 100);
          $tipoClass = $it['tipo'] === 'servico' ? 'servico' : ($it['tipo'] === 'despesa' ? 'despesa' : '');
          $tipoLabel = ['produto'=>'Produto','servico'=>'Serviço','despesa'=>'Despesa','personalizado'=>'Item'][$it['tipo']] ?? $it['tipo'];
        ?>
        <tr>
          <td><?= htmlspecialchars($it['descricao']) ?></td>
          <td><span class="tipo-chip <?= $tipoClass ?>"><?= $tipoLabel ?></span></td>
          <td class="td-right"><?= number_format((float)$it['quantidade'], (fmod((float)$it['quantidade'],1)==0?0:2), ',', '') ?></td>
          <td class="td-right"><?= fmtBRL((float)$it['valor_unitario']) ?></td>
          <td class="td-right" style="font-weight:600"><?= fmtBRL($sub) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if ((float)$orc['despesa_deslocamento'] > 0): ?>
        <tr>
          <td>Deslocamento</td>
          <td><span class="tipo-chip despesa">Despesa</span></td>
          <td class="td-right">1</td>
          <td class="td-right"><?= fmtBRL((float)$orc['despesa_deslocamento']) ?></td>
          <td class="td-right" style="font-weight:600"><?= fmtBRL((float)$orc['despesa_deslocamento']) ?></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>

    <!-- Totais -->
    <div class="totais">
      <?php if ($orc['desconto_calculado'] > 0): ?>
      <div class="totais-row">
        <span>Desconto</span>
        <span style="color:var(--green)">− <?= fmtBRL($orc['desconto_calculado']) ?></span>
      </div>
      <?php endif; ?>
      <div class="totais-row total">
        <span>Total da proposta</span>
        <span><?= fmtBRL($orc['total']) ?></span>
      </div>
    </div>
  </div>

  <!-- Observações -->
  <?php if (!empty($orc['obs_cliente'])): ?>
  <div class="card">
    <div class="card-title">Observações</div>
    <div class="obs-box"><?= nl2br(htmlspecialchars($orc['obs_cliente'])) ?></div>
  </div>
  <?php endif; ?>

  <!-- Formulário de aprovação -->
  <div class="card">
    <div class="card-title">Aprovar proposta</div>
    <p style="font-size:.85rem;color:var(--txt2);margin-bottom:1rem;line-height:1.5">
      Ao assinar abaixo, você confirma a aceitação desta proposta comercial e autoriza a AquaIOT a dar início aos procedimentos de instalação e ativação do sistema.
    </p>
    <div id="msgErro" style="display:none" class="alert alert-error"></div>
    <div class="form-aprovacao">
      <div class="form-group">
        <label>Seu nome completo *</label>
        <input type="text" id="nomeAssinante" placeholder="Digite seu nome completo" autocomplete="name">
      </div>
      <label class="checkbox-row" for="chkAceite">
        <input type="checkbox" id="chkAceite">
        <span>Li e concordo com os termos desta proposta, incluindo valores, prazos e condições de pagamento descritos acima.</span>
      </label>
      <button class="btn-aprovar" id="btnAprovar" onclick="confirmarAprovacao()" disabled>
        ✅ Confirmar aprovação da proposta
      </button>
    </div>
  </div>

<?php endif; ?>

  <div class="footer">
    AquaIOT — Monitoramento Inteligente de Água &nbsp;|&nbsp; <a href="<?= APP_URL ?>" style="color:var(--cyan);text-decoration:none"><?= APP_URL ?></a>
  </div>
</div>

<?php if ($estado === 'disponivel'): ?>
<script>
const TOKEN = <?= json_encode($token) ?>;

document.getElementById('chkAceite').addEventListener('change', validarForm);
document.getElementById('nomeAssinante').addEventListener('input', validarForm);

function validarForm() {
  const nome  = document.getElementById('nomeAssinante').value.trim();
  const aceite = document.getElementById('chkAceite').checked;
  document.getElementById('btnAprovar').disabled = !(nome.length >= 3 && aceite);
}

async function confirmarAprovacao() {
  const nome  = document.getElementById('nomeAssinante').value.trim();
  const aceite = document.getElementById('chkAceite').checked;
  const msgEl = document.getElementById('msgErro');
  const btn   = document.getElementById('btnAprovar');

  msgEl.style.display = 'none';
  if (!nome || !aceite) return;

  btn.disabled = true;
  btn.textContent = 'Processando…';

  try {
    const r = await fetch('/aquaiot-v2/api/?action=orc_aprovacao_confirmar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: TOKEN, nome_assinante: nome, aceite: true }),
    });
    const d = await r.json();
    if (d.ok) {
      // Substitui o card de aprovação por mensagem de sucesso
      document.querySelector('.form-aprovacao').closest('.card').innerHTML = `
        <div style="text-align:center;padding:1.5rem 0">
          <div style="font-size:3rem;margin-bottom:.8rem">✅</div>
          <div style="font-size:1.2rem;font-weight:700;color:#166534;margin-bottom:.4rem">Proposta aprovada com sucesso!</div>
          <div style="font-size:.88rem;color:#4b5563">Obrigado, <strong>${nome}</strong>. Nossa equipe entrará em contato em breve.</div>
        </div>`;
    } else {
      msgEl.textContent = d.error || 'Erro ao processar. Tente novamente.';
      msgEl.style.display = 'block';
      btn.disabled = false;
      btn.textContent = '✅ Confirmar aprovação da proposta';
    }
  } catch (e) {
    msgEl.textContent = 'Erro de conexão. Verifique sua internet e tente novamente.';
    msgEl.style.display = 'block';
    btn.disabled = false;
    btn.textContent = '✅ Confirmar aprovação da proposta';
  }
}
</script>
<?php endif; ?>
</body>
</html>
