<?php
/**
 * AquaIOT — Relatório para Assembleia
 * URL: relatorio.php?codigo=XXX&de=YYYY-MM&ate=YYYY-MM
 */
require_once __DIR__ . '/config.php';
session_name('aqsid');
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (empty($_SESSION['aq_id'])) { header('Location: login.php'); exit; }
$uNome    = htmlspecialchars($_SESSION['aq_nome'] ?? 'Usuário');
$uInitial = strtoupper(mb_substr($uNome, 0, 1));
$isAdmin  = !empty($_SESSION['aq_admin']);
$clienteId = (int)$_SESSION['aq_id'];
session_write_close();

$pdo    = db();
$codigo = (int)($_GET['codigo'] ?? 0);

// ── Verifica acesso ───────────────────────────────────────────────────────────
if (!$isAdmin && $codigo) {
    $chk = $pdo->prepare('SELECT 1 FROM aq_permissoes WHERE cliente_id=? AND sistema_codigo=? LIMIT 1');
    $chk->execute([$clienteId, $codigo]);
    if (!$chk->fetch()) { header('Location: dashboard.php'); exit; }
}

// ── Período ───────────────────────────────────────────────────────────────────
$hoje       = new DateTime();
$deDefault  = (clone $hoje)->modify('-5 months')->format('Y-m');
$ateDefault = $hoje->format('Y-m');

$de  = preg_match('/^\d{4}-\d{2}$/', $_GET['de']  ?? '') ? $_GET['de']  : $deDefault;
$ate = preg_match('/^\d{4}-\d{2}$/', $_GET['ate'] ?? '') ? $_GET['ate'] : $ateDefault;
if ($ate < $de) [$de, $ate] = [$ate, $de];

// ── Sistemas disponíveis ──────────────────────────────────────────────────────
if ($isAdmin) {
    // Une sistemas de aq_permissoes (com usuários) e aq_condominio_sistemas (sem usuários vinculados)
    $stSis = $pdo->query("
        SELECT codigo, MAX(nome) AS nome FROM (
            SELECT sistema_codigo AS codigo, COALESCE(local_nome, sistema_nome) AS nome
            FROM aq_permissoes
            UNION
            SELECT cs.sistema_codigo AS codigo, CONCAT('Sistema ', cs.sistema_codigo) AS nome
            FROM aq_condominio_sistemas cs
            LEFT JOIN aq_permissoes p ON p.sistema_codigo = cs.sistema_codigo
            WHERE p.sistema_codigo IS NULL
        ) t GROUP BY codigo ORDER BY nome
    ");
} else {
    $stSis = $pdo->prepare("SELECT sistema_codigo AS codigo, COALESCE(local_nome, sistema_nome) AS nome FROM aq_permissoes WHERE cliente_id=? ORDER BY nome");
    $stSis->execute([$clienteId]);
}
$sistemas = $stSis->fetchAll(PDO::FETCH_ASSOC);

// Garante que o sistema atual sempre esteja na lista (admin pode vir de qualquer sistema)
if ($isAdmin && $codigo) {
    $found = false;
    foreach ($sistemas as $s) { if ((int)$s['codigo'] === $codigo) { $found = true; break; } }
    if (!$found) {
        $stNome = $pdo->prepare("SELECT COALESCE(local_nome, sistema_nome, CONCAT('Sistema ', sistema_codigo)) AS nome FROM aq_permissoes WHERE sistema_codigo=? LIMIT 1");
        $stNome->execute([$codigo]);
        $nomeAtual = $stNome->fetchColumn() ?: "Sistema {$codigo}";
        array_unshift($sistemas, ['codigo' => $codigo, 'nome' => $nomeAtual]);
    }
}

if (!$codigo && !empty($sistemas)) $codigo = (int)$sistemas[0]['codigo'];

// ── Nome do sistema ───────────────────────────────────────────────────────────
$nomeSistema = '—';
foreach ($sistemas as $s) {
    if ((int)$s['codigo'] === $codigo) { $nomeSistema = $s['nome']; break; }
}

// ── Dados do relatório ────────────────────────────────────────────────────────
$resumos       = [];
$alertas       = [];
$faturas       = [];
$totalConsumo  = 0;
$totalBomba1   = 0;
$totalBomba2   = 0;
$totalBomba3   = 0;
$totalAciona1  = 0;
$totalAciona2  = 0;
$totalAciona3  = 0;
$totalAlertas  = 0;
$mesesComputados = 0;
$mesesSemCache   = [];

// ── Helper: lista de meses no período ────────────────────────────────────────
function mesesNoPeriodo(string $de, string $ate): array {
    $meses = [];
    $d = new DateTime($de . '-01');
    $fim = new DateTime($ate . '-01');
    while ($d <= $fim) { $meses[] = $d->format('Y-m'); $d->modify('+1 month'); }
    return $meses;
}

if ($codigo) {
    // Tenta auto-computar meses que ainda não têm resumo (usa aq_historico_cache)
    $todosMeses = mesesNoPeriodo($de, $ate);
    $stExist = $pdo->prepare('SELECT competencia FROM aq_resumo_mensal WHERE sistema_codigo=? AND competencia>=? AND competencia<=?');
    $stExist->execute([$codigo, $de, $ate]);
    $existentes = $stExist->fetchAll(PDO::FETCH_COLUMN);
    $faltando = array_diff($todosMeses, $existentes);
    foreach ($faltando as $comp) {
        $r = compute_resumo_mensal($pdo, $codigo, $comp);
        if (!isset($r['error'])) { $mesesComputados++; }
        else { $mesesSemCache[] = $comp; }
    }

    // Resumos mensais
    $stRes = $pdo->prepare("
        SELECT competencia,
               nivel_sup_medio, nivel_sup_min, nivel_sup_max,
               nivel_inf_medio, nivel_inf_min, nivel_inf_max,
               tempo_bomba_1_min, tempo_bomba_2_min, tempo_bomba_3_min,
               n_acionamentos_1, n_acionamentos_2, n_acionamentos_3,
               consumo_hidrometro_m3, pontos_dados
        FROM aq_resumo_mensal
        WHERE sistema_codigo=? AND competencia>=? AND competencia<=?
        ORDER BY competencia ASC
    ");
    $stRes->execute([$codigo, $de, $ate]);
    $resumos = $stRes->fetchAll(PDO::FETCH_ASSOC);

    foreach ($resumos as $r) {
        $totalConsumo += (float)($r['consumo_hidrometro_m3'] ?? 0);
        $totalBomba1  += (int)($r['tempo_bomba_1_min'] ?? 0);
        $totalBomba2  += (int)($r['tempo_bomba_2_min'] ?? 0);
        $totalBomba3  += (int)($r['tempo_bomba_3_min'] ?? 0);
        $totalAciona1 += (int)($r['n_acionamentos_1'] ?? 0);
        $totalAciona2 += (int)($r['n_acionamentos_2'] ?? 0);
        $totalAciona3 += (int)($r['n_acionamentos_3'] ?? 0);
    }

    // Alertas disparados no período
    $dtIni = $de . '-01 00:00:00';
    // Último dia do mês de $ate
    $dtFim = date('Y-m-t', strtotime($ate . '-01')) . ' 23:59:59';
    $stAl = $pdo->prepare("
        SELECT tipo, valor, notificados, criado_em
        FROM aq_alertas_disparados
        WHERE sistema_codigo=? AND criado_em>=? AND criado_em<=?
        ORDER BY criado_em DESC
        LIMIT 200
    ");
    $stAl->execute([$codigo, $dtIni, $dtFim]);
    $alertas      = $stAl->fetchAll(PDO::FETCH_ASSOC);
    $totalAlertas = count($alertas);

    // Faturas da concessionária
    $stFat = $pdo->prepare("
        SELECT competencia, concessionaria, consumo_m3, consumo_sensor,
               valor_total, tarifa_m3, divergencia_pct, ia_resumo, vencimento
        FROM aq_faturas
        WHERE sistema_codigo=? AND competencia>=? AND competencia<=?
        ORDER BY competencia ASC
    ");
    $stFat->execute([$codigo, $de, $ate]);
    $faturas = $stFat->fetchAll(PDO::FETCH_ASSOC);
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function minToH(int $min): string {
    if ($min <= 0) return '—';
    $h = intdiv($min, 60);
    $m = $min % 60;
    return $h > 0 ? "{$h}h {$m}min" : "{$m}min";
}
function fnum(?float $v, int $dec = 1): string {
    if ($v === null || $v === 0.0) return '—';
    return number_format($v, $dec, ',', '.');
}
function fmesComp(string $comp): string {
    $meses = ['01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun',
               '07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez'];
    [$a,$m] = explode('-', $comp);
    return ($meses[$m] ?? $m) . '/' . substr($a, 2);
}
function tipoAlerta(string $tipo): string {
    return match($tipo) {
        'sup_crit'    => '🔴 Reservatório Sup. Crítico',
        'sup_aviso'   => '🟡 Reservatório Sup. Aviso',
        'inf_crit'    => '🔴 Reservatório Inf. Crítico',
        'inf_aviso'   => '🟡 Reservatório Inf. Aviso',
        'vazamento'   => '🚨 Vazamento Suspeito',
        'bomba0_falha','bomba1_falha','bomba2_falha' => '⚡ Falha de Bomba',
        'wan_offline' => '📡 Internet Offline',
        default       => htmlspecialchars($tipo),
    };
}

// ── SVG Bar Chart ─────────────────────────────────────────────────────────────
function svgBarChart(array $labels, array $values, string $unit = '', string $color = '#00cfff'): string {
    if (empty($values)) return '<p style="color:#999;font-size:.8rem;text-align:center;padding:1rem">Sem dados</p>';
    $maxVal = max($values);
    if ($maxVal <= 0) return '<p style="color:#999;font-size:.8rem;text-align:center;padding:1rem">Sem dados</p>';
    $n      = count($labels);
    $w      = 660; $h = 130;
    $padL   = 44; $padR = 10; $padT = 16; $padB = 32;
    $chartW = $w - $padL - $padR;
    $chartH = $h - $padT - $padB;
    $barW   = max(6, floor($chartW / $n) - 4);
    $gap    = ($chartW - $barW * $n) / ($n + 1);

    $svg = "<svg viewBox=\"0 0 {$w} {$h}\" style=\"width:100%;height:auto;display:block\" xmlns=\"http://www.w3.org/2000/svg\">";
    // grid lines
    for ($i = 0; $i <= 4; $i++) {
        $y = $padT + $chartH - ($i / 4) * $chartH;
        $lv = round($maxVal * $i / 4, 1);
        $svg .= "<line x1=\"{$padL}\" y1=\"{$y}\" x2=\"" . ($w - $padR) . "\" y2=\"{$y}\" stroke=\"#e5e7eb\" stroke-width=\"0.5\"/>";
        $svg .= "<text x=\"" . ($padL - 4) . "\" y=\"{$y}\" text-anchor=\"end\" font-size=\"8\" fill=\"#9ca3af\" dominant-baseline=\"middle\">{$lv}</text>";
    }
    // bars and labels
    for ($i = 0; $i < $n; $i++) {
        $bh  = $values[$i] > 0 ? max(2, ($values[$i] / $maxVal) * $chartH) : 0;
        $x   = $padL + $gap + $i * ($barW + $gap);
        $y   = $padT + $chartH - $bh;
        $cx  = $x + $barW / 2;
        $svg .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$barW}\" height=\"{$bh}\" fill=\"{$color}\" rx=\"2\"/>";
        if ($values[$i] > 0) {
            $vLabel = number_format($values[$i], 1, ',', '.');
            $svg .= "<text x=\"{$cx}\" y=\"" . ($y - 3) . "\" text-anchor=\"middle\" font-size=\"7\" fill=\"#374151\">{$vLabel}</text>";
        }
        // x label
        $labelY = $padT + $chartH + 14;
        $svg .= "<text x=\"{$cx}\" y=\"{$labelY}\" text-anchor=\"middle\" font-size=\"8\" fill=\"#6b7280\">" . htmlspecialchars($labels[$i]) . "</text>";
    }
    $svg .= "</svg>";
    return $svg;
}

// ── Prepara dados para gráficos ───────────────────────────────────────────────
$chartLabels  = [];
$chartConsumo = [];
$chartNivSup  = [];
$chartNivInf  = [];
foreach ($resumos as $r) {
    $chartLabels[]  = fmesComp($r['competencia']);
    $chartConsumo[] = (float)($r['consumo_hidrometro_m3'] ?? 0);
    $chartNivSup[]  = (float)($r['nivel_sup_medio'] ?? 0);
    $chartNivInf[]  = (float)($r['nivel_inf_medio'] ?? 0);
}

// ── Estatísticas de alertas por tipo ─────────────────────────────────────────
$alertasPorTipo = [];
foreach ($alertas as $al) {
    $t = $al['tipo'];
    $alertasPorTipo[$t] = ($alertasPorTipo[$t] ?? 0) + 1;
}
arsort($alertasPorTipo);

$geradoEm = (new DateTime())->format('d/m/Y \à\s H:i');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Relatório para Assembleia — <?= htmlspecialchars($nomeSistema) ?></title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-180.png?v=6">
<link rel="icon" type="image/png" sizes="32x32" href="/aquaiot-v2/icons/icon-32.png?v=6">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=6">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ── BASE ────────────────────────────────────────────────────────────────── */
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#050b16;--bg2:#060d18;--surf:rgba(9,20,34,.72);--surf2:rgba(12,26,46,.72);
  --bdr:rgba(255,255,255,.06);--cyan:#00cfff;--blue:#2473d9;--green:#00e676;
  --red:#ff4444;--yellow:#ffd600;--txt:#cdd8f0;--muted:#3a6080;
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(5,11,22,.82);color:var(--txt);font-family:'Outfit',sans-serif;font-size:13px;min-height:100vh}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-thumb{background:var(--surf2);border-radius:2px}

/* ── SCREEN NAV ─────────────────────────────────────────────────────────── */
.screen-nav{background:rgba(5,11,22,.95);backdrop-filter:blur(20px);border-bottom:1px solid rgba(0,207,255,.07);
  display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.4rem;gap:.8rem;
  position:sticky;top:0;z-index:50}
.logo{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.logo-text{font-size:1rem;font-weight:900;color:var(--txt)}
.logo-text span{color:var(--cyan)}
.nav-r{display:flex;align-items:center;gap:.55rem}
.upill{display:flex;align-items:center;gap:.45rem;background:var(--surf);border:1px solid var(--bdr);border-radius:24px;padding:.22rem .65rem .22rem .28rem}
.av{width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,#1a5cad,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.7rem}
.btn-nav{background:transparent;border:1px solid var(--bdr);border-radius:6px;padding:.26rem .7rem;color:var(--muted);font-size:.74rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;transition:all .2s}
.btn-nav:hover{border-color:rgba(0,207,255,.3);color:var(--cyan)}

/* ── FILTERS BAR ──────────────────────────────────────────────────────────── */
.filters-bar{background:rgba(6,13,24,.9);border-bottom:1px solid rgba(255,255,255,.04);padding:.65rem 1.4rem;display:flex;align-items:flex-end;flex-wrap:wrap;gap:.7rem}
.fl-grp{display:flex;flex-direction:column;gap:.22rem}
.fl-lbl{font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:.09em;color:var(--muted)}
.fl-inp{background:var(--bg2);border:1px solid rgba(255,255,255,.08);border-radius:7px;padding:.4rem .7rem;color:var(--txt);font-family:'Outfit',sans-serif;font-size:.8rem;outline:none;transition:border-color .2s}
.fl-inp:focus{border-color:rgba(0,207,255,.3)}
select.fl-inp{cursor:pointer}
select.fl-inp option{background:#060d18}
.btn-gen{background:linear-gradient(135deg,#0e52ad,var(--cyan));border:none;border-radius:7px;padding:.44rem 1.1rem;color:#fff;font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:all .2s;text-decoration:none}
.btn-gen:hover{opacity:.88}
.btn-print{background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:7px;padding:.44rem 1.1rem;color:var(--cyan);font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:all .2s}
.btn-print:hover{background:rgba(0,207,255,.15)}

/* ── REPORT WRAPPER ──────────────────────────────────────────────────────── */
.report{max-width:860px;margin:1.5rem auto;padding:0 1.2rem 3rem}

/* ── COVER ───────────────────────────────────────────────────────────────── */
.cover{background:linear-gradient(135deg,rgba(9,20,40,.9) 0%,rgba(0,40,80,.6) 100%);
  border:1px solid rgba(0,207,255,.15);border-radius:16px;padding:2.4rem 2rem 2rem;
  margin-bottom:1.5rem;position:relative;overflow:hidden}
.cover::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 70% 30%,rgba(0,207,255,.08) 0%,transparent 65%);pointer-events:none}
.cover-logo{display:flex;align-items:center;gap:.65rem;margin-bottom:1.6rem}
.cover-logo-text{font-size:1.1rem;font-weight:900;color:var(--txt)}
.cover-logo-text span{color:var(--cyan)}
.cover-tipo{font-size:.62rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--cyan);margin-bottom:.5rem;opacity:.8}
.cover-title{font-size:1.7rem;font-weight:800;color:#fff;margin-bottom:.35rem;line-height:1.2}
.cover-sub{font-size:.88rem;color:var(--txt);opacity:.7;margin-bottom:1.4rem}
.cover-chips{display:flex;flex-wrap:wrap;gap:.5rem}
.cover-chip{background:rgba(0,207,255,.07);border:1px solid rgba(0,207,255,.18);border-radius:20px;padding:.25rem .75rem;font-size:.72rem;font-weight:600;color:var(--txt)}
.cover-chip strong{color:var(--cyan)}
.cover-gen{font-size:.66rem;color:var(--muted);margin-top:1.2rem}

/* ── SECTION ─────────────────────────────────────────────────────────────── */
.section{background:var(--surf);border:1px solid var(--bdr);border-radius:12px;margin-bottom:1rem;overflow:hidden}
.section-hdr{padding:.75rem 1.1rem .6rem;border-bottom:1px solid var(--bdr);display:flex;align-items:center;gap:.55rem}
.section-icon{font-size:1rem}
.section-title{font-size:.72rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--muted)}
.section-body{padding:1rem 1.1rem}

/* ── KPIs GRID ───────────────────────────────────────────────────────────── */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.7rem}
.kpi{background:var(--surf2);border:1px solid rgba(255,255,255,.05);border-radius:10px;padding:.85rem .9rem}
.kpi-val{font-size:1.5rem;font-weight:800;color:var(--cyan);line-height:1;margin-bottom:.25rem}
.kpi-lbl{font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);line-height:1.3}

/* ── TABLES ──────────────────────────────────────────────────────────────── */
.tbl-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:.78rem}
thead tr{background:rgba(0,207,255,.04)}
th{padding:.55rem .75rem;text-align:left;font-size:.6rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--bdr);white-space:nowrap}
td{padding:.5rem .75rem;border-bottom:1px solid rgba(255,255,255,.03);color:var(--txt)}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(255,255,255,.02)}
.td-r{text-align:right}
.td-c{text-align:center}
.tag{display:inline-block;border-radius:12px;padding:.12rem .52rem;font-size:.64rem;font-weight:700}
.tag-ok{background:rgba(0,230,118,.1);color:var(--green);border:1px solid rgba(0,230,118,.2)}
.tag-warn{background:rgba(255,214,0,.1);color:var(--yellow);border:1px solid rgba(255,214,0,.2)}
.tag-crit{background:rgba(255,68,68,.1);color:var(--red);border:1px solid rgba(255,68,68,.2)}
.tag-info{background:rgba(0,207,255,.08);color:var(--cyan);border:1px solid rgba(0,207,255,.18)}

/* ── CHART AREA ──────────────────────────────────────────────────────────── */
.chart-area{margin-top:.6rem;background:rgba(255,255,255,.02);border-radius:8px;padding:.75rem .5rem .3rem}

/* ── DIVS ÚTEIS ──────────────────────────────────────────────────────────── */
.empty-state{padding:1.5rem;text-align:center;color:var(--muted);font-size:.8rem}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
@media(max-width:580px){.row2{grid-template-columns:1fr}}
.ia-text{background:rgba(0,207,255,.04);border-left:2px solid rgba(0,207,255,.3);padding:.55rem .75rem;border-radius:0 6px 6px 0;font-size:.78rem;color:var(--txt);line-height:1.5;margin-top:.4rem}
.div-icon{font-size:1.1rem;margin-right:.3rem}

/* ── FOOTER ──────────────────────────────────────────────────────────────── */
.report-footer{text-align:center;margin-top:2rem;font-size:.65rem;color:var(--muted);line-height:1.7}

/* ── AVISO SEM DADOS ─────────────────────────────────────────────────────── */
.no-sistema{background:var(--surf);border:1px solid var(--bdr);border-radius:12px;padding:3rem 2rem;text-align:center;margin-top:2rem}
.no-sistema h2{font-size:1.1rem;color:var(--txt);margin-bottom:.5rem}
.no-sistema p{font-size:.82rem;color:var(--muted)}

/* ══════════════════════════════════════════════════════════════════════════ */
/* ── PRINT ───────────────────────────────────────────────────────────────── */
/* ══════════════════════════════════════════════════════════════════════════ */
@media print {
  @page{size:A4;margin:1.5cm 1.8cm}
  *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  html{background:none!important}
  body{background:#fff!important;color:#1f2937!important;font-size:10pt!important}
  .screen-nav,.filters-bar,.btn-print{display:none!important}
  .report{max-width:100%;margin:0;padding:0}

  /* COVER */
  .cover{background:linear-gradient(135deg,#0a2240 0%,#0d3360 100%)!important;
    border-color:#1a5cad!important;border-radius:10px!important;padding:1.6rem 1.4rem!important;
    page-break-after:always;margin-bottom:0!important}
  .cover-title{color:#fff!important;font-size:18pt!important}
  .cover-sub{color:#cdd8f0!important}
  .cover-chip{background:rgba(0,207,255,.15)!important;color:#cdd8f0!important;border-color:rgba(0,207,255,.3)!important}
  .cover-gen{color:#93a3b8!important}

  /* SECTIONS */
  .section{background:#fff!important;border:1px solid #e5e7eb!important;border-radius:8px!important;
    margin-bottom:.7rem!important;page-break-inside:avoid}
  .section-hdr{border-bottom-color:#e5e7eb!important;background:#f9fafb!important}
  .section-title{color:#6b7280!important}
  .section-body{padding:.7rem .9rem!important}

  /* KPIs */
  .kpi{background:#f9fafb!important;border-color:#e5e7eb!important}
  .kpi-val{color:#0369a1!important;font-size:18pt!important}
  .kpi-lbl{color:#6b7280!important}

  /* TABLES */
  th{color:#6b7280!important;border-bottom-color:#e5e7eb!important;background:#f9fafb!important}
  td{color:#1f2937!important;border-bottom-color:#f3f4f6!important}
  tr:hover td{background:none!important}

  /* TAGS */
  .tag-ok{background:#d1fae5!important;color:#065f46!important;border-color:#a7f3d0!important}
  .tag-warn{background:#fef9c3!important;color:#854d0e!important;border-color:#fde68a!important}
  .tag-crit{background:#fee2e2!important;color:#991b1b!important;border-color:#fca5a5!important}
  .tag-info{background:#e0f2fe!important;color:#0c4a6e!important;border-color:#bae6fd!important}

  /* CHART */
  .chart-area{background:#f9fafb!important}

  /* SVG */
  .chart-area svg text{fill:#374151!important}
  .chart-area svg line{stroke:#e5e7eb!important}

  /* IA */
  .ia-text{background:#f0f9ff!important;border-left-color:#0284c7!important;color:#1f2937!important}

  /* FOOTER */
  .report-footer{color:#9ca3af!important;margin-top:1rem!important}

  /* EMPTY / NO-SISTEMA */
  .empty-state{color:#9ca3af!important}
  .no-sistema{background:#fff!important;border-color:#e5e7eb!important}
  .no-sistema h2{color:#1f2937!important}
  .no-sistema p{color:#6b7280!important}

  /* Forçar quebra em seções longas */
  .section-alerts{page-break-inside:auto}
}
</style>
</head>
<body>

<!-- ── NAV SCREEN ─────────────────────────────────────────────────────────── -->
<nav class="screen-nav">
  <a href="dashboard.php" class="logo">
    <img src="../image/logo.png" width="28" height="28" alt="AquaIOT" style="object-fit:contain;border-radius:6px">
    <span class="logo-text">AQUA<span>IOT</span></span>
  </a>
  <div class="nav-r">
    <div class="upill">
      <div class="av"><?= $uInitial ?></div>
      <span style="font-size:.8rem;font-weight:600"><?= $uNome ?></span>
    </div>
    <a href="dashboard.php" class="btn-nav">&#8592; Dashboard</a>
    <button class="btn-print" onclick="window.print()">&#128438; Imprimir / Salvar PDF</button>
  </div>
</nav>

<!-- ── FILTROS ────────────────────────────────────────────────────────────── -->
<form method="get" action="" class="filters-bar">
  <?php if (!empty($sistemas)): ?>
  <div class="fl-grp">
    <label class="fl-lbl">Sistema</label>
    <select name="codigo" class="fl-inp" style="min-width:180px">
      <?php foreach ($sistemas as $s): ?>
      <option value="<?= (int)$s['codigo'] ?>" <?= ((int)$s['codigo'] === $codigo) ? 'selected' : '' ?>>
        <?= htmlspecialchars($s['nome']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>
  <div class="fl-grp">
    <label class="fl-lbl">De (mês/ano)</label>
    <input type="month" name="de" value="<?= htmlspecialchars($de) ?>" class="fl-inp">
  </div>
  <div class="fl-grp">
    <label class="fl-lbl">Até (mês/ano)</label>
    <input type="month" name="ate" value="<?= htmlspecialchars($ate) ?>" class="fl-inp">
  </div>
  <button type="submit" class="btn-gen">&#9654; Gerar</button>
  <button type="button" class="btn-print" onclick="window.print()">&#128438; Imprimir / PDF</button>
</form>

<!-- ── RELATÓRIO ──────────────────────────────────────────────────────────── -->
<div class="report">

<?php if (!$codigo): ?>
<div class="no-sistema">
  <h2>Selecione um sistema</h2>
  <p>Escolha o sistema e o período desejado nos filtros acima.</p>
</div>
<?php else: ?>

<!-- ════ CAPA ════ -->
<div class="cover">
  <div class="cover-logo">
    <img src="../image/logo.png" width="40" height="40" alt="AquaIOT" style="border-radius:10px;object-fit:contain">
    <span class="cover-logo-text">AQUA<span>IOT</span></span>
  </div>
  <div class="cover-tipo">Relatório para Assembleia</div>
  <h1 class="cover-title"><?= htmlspecialchars($nomeSistema) ?></h1>
  <p class="cover-sub">Relatório operacional de telemetria hídrica</p>
  <div class="cover-chips">
    <span class="cover-chip">📅 Período: <strong><?= fmesComp($de) ?> — <?= fmesComp($ate) ?></strong></span>
    <span class="cover-chip">📊 <?= count($resumos) ?> mese<?= count($resumos) !== 1 ? 's' : '' ?> de dados</span>
    <?php if ($totalAlertas > 0): ?>
    <span class="cover-chip">🔔 <?= $totalAlertas ?> alerta<?= $totalAlertas !== 1 ? 's' : '' ?> disparado<?= $totalAlertas !== 1 ? 's' : '' ?></span>
    <?php endif; ?>
    <?php if (!empty($faturas)): ?>
    <span class="cover-chip">📄 <?= count($faturas) ?> fatura<?= count($faturas) !== 1 ? 's' : '' ?> analisada<?= count($faturas) !== 1 ? 's' : '' ?></span>
    <?php endif; ?>
  </div>
  <p class="cover-gen">Gerado por AquaIOT em <?= $geradoEm ?></p>
</div>

<?php if (!empty($mesesSemCache)): ?>
<div style="background:rgba(255,214,0,.07);border:1px solid rgba(255,214,0,.22);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;display:flex;gap:.7rem;align-items:flex-start">
  <span style="font-size:1.1rem;flex-shrink:0">⚠️</span>
  <div>
    <p style="font-size:.78rem;font-weight:700;color:var(--yellow);margin-bottom:.25rem">Dados históricos não disponíveis para <?= count($mesesSemCache) === 1 ? 'o mês' : 'os meses' ?>: <?= implode(', ', array_map('fmesComp', $mesesSemCache)) ?></p>
    <p style="font-size:.72rem;color:var(--txt);line-height:1.5">O histórico deste sistema ainda não foi consultado para esse(s) período(s). Para gerar os dados: acesse <strong>Histórico</strong>, selecione o sistema e carregue cada mês. Em seguida, acesse <strong>IA &gt; Resumo Mensal</strong> e compute cada mês.</p>
  </div>
</div>
<?php endif; ?>

<!-- ════ 1. RESUMO EXECUTIVO ════ -->
<div class="section">
  <div class="section-hdr">
    <span class="section-icon">📋</span>
    <span class="section-title">1. Resumo Executivo</span>
  </div>
  <div class="section-body">
    <div class="kpi-grid">
      <div class="kpi">
        <div class="kpi-val"><?= $totalConsumo > 0 ? number_format($totalConsumo, 0, ',', '.') : '—' ?></div>
        <div class="kpi-lbl">Consumo total (m³)</div>
      </div>
      <?php if (count($resumos) > 0 && $totalConsumo > 0): ?>
      <div class="kpi">
        <div class="kpi-val"><?= number_format($totalConsumo / count($resumos), 1, ',', '.') ?></div>
        <div class="kpi-lbl">Média mensal (m³)</div>
      </div>
      <?php endif; ?>
      <?php
        $nivSupMedArr = array_filter(array_column($resumos, 'nivel_sup_medio'), fn($v) => $v !== null);
        $nivSupMed = count($nivSupMedArr) > 0 ? array_sum($nivSupMedArr) / count($nivSupMedArr) : null;
        $nivInfMedArr = array_filter(array_column($resumos, 'nivel_inf_medio'), fn($v) => $v !== null);
        $nivInfMed = count($nivInfMedArr) > 0 ? array_sum($nivInfMedArr) / count($nivInfMedArr) : null;
      ?>
      <?php if ($nivSupMed !== null): ?>
      <div class="kpi">
        <div class="kpi-val"><?= number_format($nivSupMed, 0) ?>%</div>
        <div class="kpi-lbl">Nível médio superior</div>
      </div>
      <?php endif; ?>
      <?php if ($nivInfMed !== null): ?>
      <div class="kpi">
        <div class="kpi-val"><?= number_format($nivInfMed, 0) ?>%</div>
        <div class="kpi-lbl">Nível médio inferior</div>
      </div>
      <?php endif; ?>
      <div class="kpi">
        <div class="kpi-val" style="color:<?= $totalAlertas > 5 ? 'var(--yellow)' : ($totalAlertas > 0 ? 'var(--yellow)' : 'var(--green)') ?>"><?= $totalAlertas ?></div>
        <div class="kpi-lbl">Alertas disparados</div>
      </div>
      <?php $totalBombaH = intdiv($totalBomba1 + $totalBomba2 + $totalBomba3, 60); ?>
      <?php if ($totalBombaH > 0): ?>
      <div class="kpi">
        <div class="kpi-val"><?= $totalBombaH ?>h</div>
        <div class="kpi-lbl">Total horas de bomba</div>
      </div>
      <?php endif; ?>
      <?php if (!empty($faturas)): ?>
      <?php $totalFaturado = array_sum(array_column($faturas, 'valor_total')); ?>
      <?php if ($totalFaturado > 0): ?>
      <div class="kpi">
        <div class="kpi-val">R$<?= number_format($totalFaturado, 0, ',', '.') ?></div>
        <div class="kpi-lbl">Total faturado no período</div>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ════ 2. CONSUMO DE ÁGUA ════ -->
<div class="section">
  <div class="section-hdr">
    <span class="section-icon">💧</span>
    <span class="section-title">2. Consumo de Água</span>
  </div>
  <div class="section-body">
    <?php if (empty($resumos)): ?>
    <div class="empty-state">Sem dados de consumo no período selecionado.</div>
    <?php else: ?>
    <!-- Gráfico de consumo mensal -->
    <?php $hasConsumo = array_sum($chartConsumo) > 0; ?>
    <?php if ($hasConsumo): ?>
    <div class="chart-area">
      <?= svgBarChart($chartLabels, $chartConsumo, 'm³', '#00cfff') ?>
    </div>
    <?php endif; ?>
    <!-- Tabela -->
    <div class="tbl-wrap" style="margin-top:.9rem">
      <table>
        <thead>
          <tr>
            <th>Mês</th>
            <th class="td-r">Consumo (m³)</th>
            <th class="td-r">Nível Sup. médio</th>
            <th class="td-r">Nível Inf. médio</th>
            <th class="td-r">Pontos de dados</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($resumos as $r): ?>
          <tr>
            <td><?= fmesComp($r['competencia']) ?></td>
            <td class="td-r"><?= $r['consumo_hidrometro_m3'] !== null ? number_format((float)$r['consumo_hidrometro_m3'], 1, ',', '.') : '—' ?></td>
            <td class="td-r"><?= $r['nivel_sup_medio'] !== null ? number_format((float)$r['nivel_sup_medio'], 1, ',', '.') . '%' : '—' ?></td>
            <td class="td-r"><?= $r['nivel_inf_medio'] !== null ? number_format((float)$r['nivel_inf_medio'], 1, ',', '.') . '%' : '—' ?></td>
            <td class="td-r"><?= (int)$r['pontos_dados'] ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (count($resumos) > 1 && $totalConsumo > 0): ?>
          <tr style="font-weight:700">
            <td>Total</td>
            <td class="td-r" style="color:var(--cyan)"><?= number_format($totalConsumo, 1, ',', '.') ?></td>
            <td class="td-r">—</td>
            <td class="td-r">—</td>
            <td class="td-r">—</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ════ 3. RESERVATÓRIOS ════ -->
<?php
$hasNivel = false;
foreach ($resumos as $r) {
    if ($r['nivel_sup_medio'] !== null || $r['nivel_inf_medio'] !== null) { $hasNivel = true; break; }
}
?>
<?php if ($hasNivel): ?>
<div class="section">
  <div class="section-hdr">
    <span class="section-icon">🫙</span>
    <span class="section-title">3. Nível dos Reservatórios</span>
  </div>
  <div class="section-body">
    <div class="row2">
      <div>
        <p style="font-size:.64rem;font-weight:700;text-transform:uppercase;letter-spacing:.09em;color:var(--muted);margin-bottom:.4rem">Reservatório Superior (%)</p>
        <div class="chart-area">
          <?= svgBarChart($chartLabels, $chartNivSup, '%', '#2473d9') ?>
        </div>
      </div>
      <div>
        <p style="font-size:.64rem;font-weight:700;text-transform:uppercase;letter-spacing:.09em;color:var(--muted);margin-bottom:.4rem">Reservatório Inferior (%)</p>
        <div class="chart-area">
          <?= svgBarChart($chartLabels, $chartNivInf, '%', '#00e676') ?>
        </div>
      </div>
    </div>
    <div class="tbl-wrap" style="margin-top:.9rem">
      <table>
        <thead>
          <tr>
            <th>Mês</th>
            <th class="td-r">Sup. médio</th>
            <th class="td-r">Sup. mín</th>
            <th class="td-r">Sup. máx</th>
            <th class="td-r">Inf. médio</th>
            <th class="td-r">Inf. mín</th>
            <th class="td-r">Inf. máx</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($resumos as $r): ?>
          <tr>
            <td><?= fmesComp($r['competencia']) ?></td>
            <td class="td-r"><?= fnum($r['nivel_sup_medio']) ?>%</td>
            <td class="td-r"><?= fnum($r['nivel_sup_min']) ?>%</td>
            <td class="td-r"><?= fnum($r['nivel_sup_max']) ?>%</td>
            <td class="td-r"><?= fnum($r['nivel_inf_medio']) ?>%</td>
            <td class="td-r"><?= fnum($r['nivel_inf_min']) ?>%</td>
            <td class="td-r"><?= fnum($r['nivel_inf_max']) ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ════ 4. BOMBAS ════ -->
<?php
$hasBomba = ($totalBomba1 + $totalBomba2 + $totalBomba3) > 0;
?>
<?php if ($hasBomba): ?>
<div class="section">
  <div class="section-hdr">
    <span class="section-icon">⚙️</span>
    <span class="section-title">4. Operação das Bombas</span>
  </div>
  <div class="section-body">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr>
            <th>Mês</th>
            <?php if ($totalBomba1 > 0): ?><th class="td-r">Bomba 1 (h)</th><th class="td-r">Acionamentos B1</th><?php endif; ?>
            <?php if ($totalBomba2 > 0): ?><th class="td-r">Bomba 2 (h)</th><th class="td-r">Acionamentos B2</th><?php endif; ?>
            <?php if ($totalBomba3 > 0): ?><th class="td-r">Bomba 3 (h)</th><th class="td-r">Acionamentos B3</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($resumos as $r): ?>
          <tr>
            <td><?= fmesComp($r['competencia']) ?></td>
            <?php if ($totalBomba1 > 0): ?>
            <td class="td-r"><?= minToH((int)($r['tempo_bomba_1_min'] ?? 0)) ?></td>
            <td class="td-r"><?= (int)($r['n_acionamentos_1'] ?? 0) ?: '—' ?></td>
            <?php endif; ?>
            <?php if ($totalBomba2 > 0): ?>
            <td class="td-r"><?= minToH((int)($r['tempo_bomba_2_min'] ?? 0)) ?></td>
            <td class="td-r"><?= (int)($r['n_acionamentos_2'] ?? 0) ?: '—' ?></td>
            <?php endif; ?>
            <?php if ($totalBomba3 > 0): ?>
            <td class="td-r"><?= minToH((int)($r['tempo_bomba_3_min'] ?? 0)) ?></td>
            <td class="td-r"><?= (int)($r['n_acionamentos_3'] ?? 0) ?: '—' ?></td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
          <?php if (count($resumos) > 1): ?>
          <tr style="font-weight:700">
            <td>Total</td>
            <?php if ($totalBomba1 > 0): ?><td class="td-r" style="color:var(--cyan)"><?= minToH($totalBomba1) ?></td><td class="td-r"><?= $totalAciona1 ?: '—' ?></td><?php endif; ?>
            <?php if ($totalBomba2 > 0): ?><td class="td-r" style="color:var(--cyan)"><?= minToH($totalBomba2) ?></td><td class="td-r"><?= $totalAciona2 ?: '—' ?></td><?php endif; ?>
            <?php if ($totalBomba3 > 0): ?><td class="td-r" style="color:var(--cyan)"><?= minToH($totalBomba3) ?></td><td class="td-r"><?= $totalAciona3 ?: '—' ?></td><?php endif; ?>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ════ 5. ALERTAS E INCIDENTES ════ -->
<div class="section section-alerts">
  <div class="section-hdr">
    <span class="section-icon">🔔</span>
    <span class="section-title">5. Alertas e Incidentes</span>
  </div>
  <div class="section-body">
    <?php if ($totalAlertas === 0): ?>
    <div class="empty-state">✅ Nenhum alerta disparado no período.</div>
    <?php else: ?>
    <!-- Resumo por tipo -->
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:.9rem">
      <?php foreach ($alertasPorTipo as $tipo => $qtd): ?>
      <span class="tag tag-warn"><?= tipoAlerta($tipo) ?> &times;<?= $qtd ?></span>
      <?php endforeach; ?>
    </div>
    <!-- Tabela detalhada -->
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr>
            <th>Data / Hora</th>
            <th>Evento</th>
            <th class="td-r">Valor</th>
            <th class="td-r">Notificados</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($alertas as $al): ?>
          <?php
            $tipo = $al['tipo'];
            $tagClass = match(true) {
                str_contains($tipo,'crit') || $tipo==='vazamento' => 'tag-crit',
                str_contains($tipo,'aviso') || str_contains($tipo,'falha') || $tipo==='wan_offline' => 'tag-warn',
                default => 'tag-info',
            };
          ?>
          <tr>
            <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($al['criado_em'])) ?></td>
            <td><span class="tag <?= $tagClass ?>"><?= tipoAlerta($tipo) ?></span></td>
            <td class="td-r"><?= (float)$al['valor'] > 0 ? number_format((float)$al['valor'], 1, ',', '.') . '%' : '—' ?></td>
            <td class="td-r"><?= (int)$al['notificados'] ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ════ 6. ANÁLISE DE FATURAS ════ -->
<?php if (!empty($faturas)): ?>
<div class="section">
  <div class="section-hdr">
    <span class="section-icon">📄</span>
    <span class="section-title">6. Análise de Faturas</span>
  </div>
  <div class="section-body">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr>
            <th>Mês</th>
            <th>Concessionária</th>
            <th class="td-r">Consumo fatura (m³)</th>
            <th class="td-r">Consumo sensor (m³)</th>
            <th class="td-r">Divergência</th>
            <th class="td-r">Valor total</th>
            <th class="td-r">Tarifa/m³</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($faturas as $fat): ?>
          <?php
            $divPct = (float)($fat['divergencia_pct'] ?? 0);
            $divTag = $divPct >= 5 ? 'tag-crit' : ($divPct >= 2 ? 'tag-warn' : 'tag-ok');
            $divLabel = $divPct != 0 ? ($divPct > 0 ? '+' : '') . number_format($divPct, 1, ',', '.') . '%' : '—';
          ?>
          <tr>
            <td><?= fmesComp($fat['competencia']) ?></td>
            <td><?= htmlspecialchars($fat['concessionaria'] ?? '—') ?></td>
            <td class="td-r"><?= $fat['consumo_m3'] !== null ? number_format((float)$fat['consumo_m3'], 1, ',', '.') : '—' ?></td>
            <td class="td-r"><?= $fat['consumo_sensor'] !== null ? number_format((float)$fat['consumo_sensor'], 1, ',', '.') : '—' ?></td>
            <td class="td-r"><span class="tag <?= $divTag ?>"><?= $divLabel ?></span></td>
            <td class="td-r"><?= $fat['valor_total'] !== null ? 'R$ ' . number_format((float)$fat['valor_total'], 2, ',', '.') : '—' ?></td>
            <td class="td-r"><?= $fat['tarifa_m3'] !== null ? 'R$ ' . number_format((float)$fat['tarifa_m3'], 4, ',', '.') : '—' ?></td>
          </tr>
          <?php if (!empty($fat['ia_resumo'])): ?>
          <tr>
            <td colspan="7" style="padding-top:0;padding-bottom:.5rem">
              <div class="ia-text">🤖 <?= htmlspecialchars($fat['ia_resumo']) ?></div>
            </td>
          </tr>
          <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ════ RODAPÉ ════ -->
<div class="report-footer">
  <p>Relatório gerado automaticamente pelo sistema AquaIOT &bull; <?= $geradoEm ?></p>
  <p>Os dados são coletados por sensores IoT instalados no condomínio e processados pela plataforma AquaIOT.</p>
  <p style="margin-top:.3rem">aquaiot.com.br &bull; comercial@aquaiot.com.br &bull; (48) 99862-4844</p>
</div>

<?php endif; // fim $codigo ?>
</div><!-- /.report -->

</body>
</html>
