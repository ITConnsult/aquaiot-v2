<?php
declare(strict_types=1);
/**
 * Conta AquaIoT: botão "Hidrômetros" para quem usa o portal e o Hidro (troca de sistema sem novo login).
 * Pede ao Hidro um passe de entrada (api/?action=conta_ir_hidro) e segue para ele.
 * Uso: $contaHidroClasse / $contaHidroEstilo (opcionais) e include deste arquivo onde o botão deve aparecer.
 */
require_once dirname(__DIR__) . '/lib/ContaAquaIot.php';

if (!ContaAquaIot::temHidro()) {
    return;
}
$contaHidroClasse = $contaHidroClasse ?? '';
$contaHidroEstilo = $contaHidroEstilo ?? '';
?>
<button type="button" class="<?= htmlspecialchars($contaHidroClasse) ?>" style="<?= htmlspecialchars($contaHidroEstilo) ?>" onclick="aqIrParaHidro(this)" title="Abrir o Hidro (consumo de água por apartamento)">&#128167; Hidrômetros</button>
<script>
if (typeof window.aqIrParaHidro !== 'function') {
  window.aqIrParaHidro = async function (btn) {
    if (btn.disabled) return;
    const rotulo = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Abrindo…';
    try {
      const me = await (await fetch('api/?action=me', { credentials: 'include' })).json();
      const res = await fetch('api/?action=conta_ir_hidro', {
        method: 'POST', credentials: 'include',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': me.csrf || '' },
        body: '{}',
      });
      const data = await res.json();
      if (data.url) { location.href = data.url; return; }
      alert(data.error || 'Não foi possível abrir o Hidro agora. Tente de novo.');
    } catch (e) {
      alert('Erro de conexão. Tente novamente.');
    }
    btn.disabled = false;
    btn.innerHTML = rotulo;
  };
}
</script>
