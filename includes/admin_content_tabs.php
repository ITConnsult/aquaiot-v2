<?php
/**
 * Área principal do painel admin: abas fragmentadas em `includes/admin_tabs/` (Fase C).
 * Cada partial mantém o mesmo markup/IDs esperados por `admin-main.js`.
 */
declare(strict_types=1);

$tabDir = __DIR__ . '/admin_tabs';
?>
<!-- Área principal: abas do painel admin (dentro de .main) -->
  <div class="content">

<?php require $tabDir . '/_token_banner.php'; ?>
<?php require $tabDir . '/tab_visaogeral.php'; ?>
<?php require $tabDir . '/tab_clientes.php'; ?>
<?php require $tabDir . '/tab_admins.php'; ?>
<?php require $tabDir . '/tab_sistemas.php'; ?>
<?php require $tabDir . '/tab_config.php'; ?>
<?php require $tabDir . '/tab_manutencao.php'; ?>
<?php require $tabDir . '/tab_historico.php'; ?>
<?php require $tabDir . '/tab_seguranca.php'; ?>
<?php require $tabDir . '/tab_planos.php'; ?>
<?php require $tabDir . '/tab_perfis.php'; ?>
<?php require $tabDir . '/tab_auditoria.php'; ?>
<?php require $tabDir . '/tab_rede.php'; ?>
<?php require $tabDir . '/tab_contratos.php'; ?>
<?php require $tabDir . '/tab_chamados.php'; ?>
<?php require $tabDir . '/tab_whatsapp.php'; ?>
<?php require $tabDir . '/tab_financeiro.php'; ?>
<?php require $tabDir . '/tab_orcamento.php'; ?>
<?php require $tabDir . '/tab_instagram.php'; ?>
<?php require $tabDir . '/tab_blog.php'; ?>
<?php require $tabDir . '/tab_parceiros.php'; ?>

  </div><!-- /content -->
