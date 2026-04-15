<?php
// ============================================================
// AquaIOT — Configuração Central
// Credenciais lidas do .env (ficheiro local, nunca versionado)
// ============================================================

// ── CARREGAR .ENV ─────────────────────────────────────────────
// Ordem: pasta do próprio app → irmão (ex.: public_html/private/) → avô (homolog: .../public/aquaiot-v2 → public_html/private/).
// Em produção com open_basedir só em public_html, o .env tem de estar dentro de public_html (ex.: public_html/private/.env).
// @ evita aviso open_basedir se algum caminho estiver fora do allowed list.
$_envCandidates = [
    __DIR__ . '/private/.env',
    dirname(__DIR__) . '/private/.env',
];
// Homolog: app em .../public/aquaiot-v2 → .env em public_html/private (avô). Produção em .../public_html/aquaiot-v2 não usa este caminho (evita open_basedir fora de public_html).
if (basename(dirname(__DIR__)) === 'public') {
    $_envCandidates[] = dirname(__DIR__, 2) . '/private/.env';
}
foreach ($_envCandidates as $_envFile) {
    if (!@is_readable($_envFile)) {
        continue;
    }
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        $_line = trim($_line);
        if ($_line === '' || $_line[0] === '#' || !str_contains($_line, '=')) {
            continue;
        }
        [$_k, $_v] = explode('=', $_line, 2);
        $_ENV[trim($_k)] = trim($_v);
    }
    break;
}
unset($_envCandidates, $_envFile, $_line, $_k, $_v);

// ── BANCO DE DADOS ────────────────────────────────────────────
define('DB_HOST',    $_ENV['DB_HOST']    ?? 'localhost');
define('DB_NAME',    $_ENV['DB_NAME']    ?? '');
define('DB_USER',    $_ENV['DB_USER']    ?? '');
define('DB_PASS',    $_ENV['DB_PASS']    ?? '');
define('DB_CHARSET', 'utf8mb4');

// ── API MONITRON ───────────────────────────────────────────────
define('MONITRON_BASE',  'https://clientapi.monitron.tron-ce.com.br');
define('MONITRON_EMAIL', $_ENV['MONITRON_EMAIL'] ?? '');
define('MONITRON_SENHA', $_ENV['MONITRON_SENHA'] ?? '');

// ── CLAUDE IA ─────────────────────────────────────────────────
define('CLAUDE_API_KEY', $_ENV['CLAUDE_API_KEY'] ?? '');

// ── SEGURANÇA ─────────────────────────────────────────────────
define('APP_KEY',          $_ENV['APP_KEY']  ?? '');
define('SESSION_LIFETIME', 60 * 60 * 8);    // 8 horas

// ── AMBIENTE ──────────────────────────────────────────────────
define('APP_URL',   $_ENV['APP_URL']   ?? 'https://aquaiot.com.br');
define('APP_ENV',   $_ENV['APP_ENV']   ?? 'production');
define('MAIL_FROM', $_ENV['MAIL_FROM'] ?? 'noreply@aquaiot.com.br');

/** Fallback (min) quando política e cron não fixam cooldown por tipo. 0 = sem espera só nesses casos; não anula CD em aq_alertas_politica. */
define('CRON_ALERTAS_COOLDOWN_MIN', max(0, (int)($_ENV['CRON_ALERTAS_COOLDOWN_MIN'] ?? 30)));

// ── PWA — WEB PUSH (VAPID) ────────────────────────────────────
define('VAPID_PUBLIC_KEY',  $_ENV['VAPID_PUBLIC_KEY']  ?? '');
define('VAPID_PRIVATE_KEY', $_ENV['VAPID_PRIVATE_KEY'] ?? '');

// ── WHATSAPP (Z-API / futuro Meta) — preferir .env; override opcional em aq_config ──
define('WHATSAPP_PROVIDER', strtolower(trim((string)($_ENV['WHATSAPP_PROVIDER'] ?? 'none')))); // none | zapi | meta
define('ZAPI_BASE_URL', rtrim((string)($_ENV['ZAPI_BASE_URL'] ?? 'https://api.z-api.io'), '/'));
define('ZAPI_INSTANCE_ID', (string)($_ENV['ZAPI_INSTANCE_ID'] ?? ''));
define('ZAPI_INSTANCE_TOKEN', (string)($_ENV['ZAPI_INSTANCE_TOKEN'] ?? ''));
define('ZAPI_CLIENT_TOKEN', (string)($_ENV['ZAPI_CLIENT_TOKEN'] ?? ''));

// ── STORAGE (dentro do public_html, acesso web bloqueado via .htaccess) ──────
define('STORAGE_PATH', __DIR__ . '/storage');

// ── MÓDULO ORÇAMENTO ──────────────────────────────────────────────────────────
// sistema_codigo reservado para o módulo interno de orçamentos/vendas
define('SISTEMA_ORC', 9001);

// Conta demo@demo.com: único sistema que o portal lista e autoriza (override: AQUAIOT_DEMO_SISTEMA_CODIGO no .env)
define('AQUAIOT_DEMO_SISTEMA_CODIGO', (int)($_ENV['AQUAIOT_DEMO_SISTEMA_CODIGO'] ?? 817));

if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
}

// ── PDO CONNECTION ────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if (APP_ENV === 'development') {
            die('DB Error: ' . $e->getMessage());
        }
        http_response_code(503);
        die(json_encode(['error' => 'Serviço temporariamente indisponível']));
    }
    return $pdo;
}

// ── SMTP ──────────────────────────────────────────────────────
define('SMTP_HOST',   $_ENV['SMTP_HOST']   ?? 'localhost');
define('SMTP_PORT',   (int)($_ENV['SMTP_PORT']   ?? 587));
define('SMTP_USER',   $_ENV['SMTP_USER']   ?? '');
define('SMTP_PASS',   $_ENV['SMTP_PASS']   ?? '');
define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? 'tls');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'AquaIOT');

// ── EMAIL HELPER ──────────────────────────────────────────────
function sendMail(string $to, string $subject, string $htmlBody): bool {
    // Usa PHPMailer via SMTP se senha configurada; senão tenta mail() nativo
    $smtpPass = SMTP_PASS;
    if ($smtpPass !== '') {
        require_once __DIR__ . '/vendor/autoload.php';
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = SMTP_SECURE === 'ssl'
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->send();
            return true;
        } catch (\Throwable $e) {
            error_log('[sendMail] SMTP error: ' . $e->getMessage());
            return false;
        }
    }

    // Fallback: mail() nativo (funciona apenas se Exim/Postfix estiver configurado)
    $headers = implode("\r\n", [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'Reply-To: ' . MAIL_FROM,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: AquaIOT/1.0',
    ]);
    return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, $headers);
}

// ── CLAUDE API — ANÁLISE DE FATURA ───────────────────────────
function claude_analyze_bill(string $fileContent, string $mimeType): array {
    $apiKey = CLAUDE_API_KEY;
    if (!$apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
        return ['error' => 'Claude API key não configurada. Adicione CLAUDE_API_KEY no arquivo .env'];
    }

    $isPdf = ($mimeType === 'application/pdf');

    $contentBlock = $isPdf ? [
        'type'   => 'document',
        'source' => [
            'type'       => 'base64',
            'media_type' => 'application/pdf',
            'data'       => base64_encode($fileContent),
        ],
    ] : [
        'type'   => 'image',
        'source' => [
            'type'       => 'base64',
            'media_type' => $mimeType,
            'data'       => base64_encode($fileContent),
        ],
    ];

    $prompt = 'Você é especialista em análise de faturas de água do Brasil (CAGECE, SAAE, SANEAGO, COPASA, SABESP, CASAN, CAERN e similares). '
        . 'Analise este documento e extraia os dados em JSON com EXATAMENTE estes campos: '
        . '{"competencia":"YYYY-MM","consumo_m3":número_ou_null,"valor_total":número_reais_ou_null,'
        . '"tarifa_m3":número_ou_null,"leitura_ant":número_m3_ou_null,"leitura_atual":número_m3_ou_null,'
        . '"vencimento":"YYYY-MM-DD_ou_null","categoria":"Residencial|Comercial|Industrial|Social|Outro",'
        . '"concessionaria":"string_ou_null",'
        . '"resumo_ia":"análise curta e útil em português, máx 220 caracteres, mencione anomalias se houver"} '
        . 'INSTRUÇÕES IMPORTANTES: '
        . '(1) tarifa_m3: siga EXATAMENTE esta ordem de tentativas: '
        . 'PASSO A — Procure na seção de discriminação/detalhamento de serviços uma linha referente a "ÁGUA", "CONSUMO DE ÁGUA" ou "FORNECIMENTO DE ÁGUA". Nessa linha, leia o valor unitário — a coluna pode se chamar: TARIFA, VLR. UNIT., VALOR UNIT., PREÇO UNIT., PREÇO UNITÁRIO, R$/M³, UNIT. Anote esse número. '
        . 'PASSO B — Se houver tabela de tarifas progressivas/escalonadas (múltiplas faixas como "0 a 10 m³", "11 a 20 m³", etc.), some os subtotais de ÁGUA de todas as faixas para obter valor_agua_total, depois calcule: tarifa_m3 = valor_agua_total / consumo_m3. '
        . 'PASSO C — Se nenhuma das opções acima funcionar, calcule: some todos os valores de linhas de ÁGUA (excluindo esgoto, multas, juros, taxas) e divida pelo consumo_m3. '
        . 'Retorne apenas o número decimal sem símbolo de moeda (ex: 7.85). Se absolutamente impossível determinar, retorne null. '
        . '(2) consumo_m3: diferença entre leitura atual e anterior em m³. Se informado diretamente como "consumo", use esse valor. '
        . '(3) valor_total: valor total a pagar impresso na fatura (inclui água, esgoto, multas, etc). Procure por "TOTAL A PAGAR", "VALOR A PAGAR", "TOTAL DA FATURA". '
        . '(4) concessionaria: nome da empresa (ex: "CAGECE", "SAAE", "COPASA"). Procure no cabeçalho ou rodapé da fatura. '
        . 'Responda APENAS com o JSON válido, sem markdown, sem explicações.';

    $headers = [
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01',
        'content-type: application/json',
    ];
    if ($isPdf) {
        $headers[] = 'anthropic-beta: pdfs-2024-09-25';
    }

    $payload = [
        'model'      => 'claude-sonnet-4-6',
        'max_tokens' => 800,
        'messages'   => [[
            'role'    => 'user',
            'content' => [
                $contentBlock,
                ['type' => 'text', 'text' => $prompt],
            ],
        ]],
    ];

    $resp = '';
    $code = 0;
    $err  = '';
    $delays = [0, 2, 5];
    for ($attempt = 0; $attempt < 3; $attempt++) {
        if ($delays[$attempt] > 0) sleep($delays[$attempt]);
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if (!$err && $code === 200) break;
        error_log('[AquaIOT] claude_analyze_bill tentativa ' . ($attempt + 1) . ' falhou: HTTP ' . $code . ' ' . $err);
    }

    if ($err || $code !== 200) {
        $hint = $code === 429 ? ' (limite de requisições)' : ($code >= 500 ? ' (serviço indisponível)' : '');
        return ['error' => 'Falha na análise IA após 3 tentativas (HTTP ' . $code . ')' . $hint];
    }

    $data = json_decode($resp, true);
    $text = $data['content'][0]['text'] ?? '';

    $json = json_decode(trim($text), true);
    if (!$json && preg_match('/\{.*\}/s', $text, $m)) {
        $json = json_decode($m[0], true);
    }

    return $json ?: ['error' => 'Não foi possível extrair dados da fatura. Tente uma imagem mais nítida.'];
}

// ── RESUMO MENSAL — agrega histórico do cache por competência ─
/**
 * Verifica se a internet do condomínio estava offline no momento em que o
 * sensor Monitron ficou offline. Usado no dashboard para exibir a causa provável.
 *
 * @param int    $clienteId  ID do cliente/condomínio (aq_clientes.id)
 * @param string $timestamp  Timestamp em que o sensor ficou offline (Y-m-d H:i:s)
 * @return string 'internet_down' | 'internet_ok' | 'sem_dados'
 */
function verificarCausaOffline(PDO $pdo, int $clienteId, string $timestamp): string
{
    // Busca o dispositivo de rede do condomínio
    $devSt = $pdo->prepare(
        'SELECT id FROM rede_dispositivos WHERE cliente_id = ? AND ativo = 1 LIMIT 1'
    );
    $devSt->execute([$clienteId]);
    $dev = $devSt->fetch(PDO::FETCH_ASSOC);

    if (!$dev) return 'sem_dados';

    // Consulta métricas no intervalo de ±5 minutos ao redor do evento
    $st = $pdo->prepare('
        SELECT wan_status
        FROM rede_metricas
        WHERE dispositivo_id = ?
          AND coletado_em BETWEEN
              DATE_SUB(?, INTERVAL 5 MINUTE) AND
              DATE_ADD(?, INTERVAL 5 MINUTE)
        ORDER BY coletado_em
    ');
    $st->execute([$dev['id'], $timestamp, $timestamp]);
    $metricas = $st->fetchAll(PDO::FETCH_COLUMN);

    if (empty($metricas)) return 'sem_dados';

    // Se qualquer leitura no intervalo mostrar WAN down → internet estava offline
    foreach ($metricas as $status) {
        if ((int)$status === 0) return 'internet_down';
    }

    return 'internet_ok';
}

function compute_resumo_mensal(PDO $pdo, int $sistema_codigo, string $competencia): array {
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
        return ['error' => 'Competência inválida'];
    }
    [$year, $month] = explode('-', $competencia);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);

    $stmt = $pdo->prepare(
        'SELECT dados FROM aq_historico_cache
          WHERE codigo = ? AND DATE(dtini) = ? AND DATE(dtfim) = ?
            AND resolucao = 1 AND registros > 0
          ORDER BY registros DESC LIMIT 1'
    );

    $allRecords = [];
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dayStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $stmt->execute([$sistema_codigo, $dayStr, $dayStr]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) continue;
        $decoded = json_decode($row['dados'], true);
        foreach ($decoded['data'] ?? [] as $rec) {
            $allRecords[] = $rec;
        }
    }

    if (empty($allRecords)) {
        return ['error' => 'Sem dados de histórico para ' . $competencia];
    }

    usort($allRecords, fn($a, $b) => strcmp($a['data_update'] ?? '', $b['data_update'] ?? ''));

    // Níveis
    $supVals = []; $infVals = [];
    foreach ($allRecords as $rec) {
        $sup = $rec['status']['nivelPrcTanqueSuperior'] ?? null;
        $inf = $rec['status']['nivelPrcTanqueInferior'] ?? null;
        if (is_numeric($sup)) $supVals[] = (float)$sup;
        if (is_numeric($inf)) $infVals[] = (float)$inf;
    }

    // Bombas (minutos + acionamentos)
    $pumpMinutes     = [0 => 0, 1 => 0, 2 => 0];
    $pumpActivations = [0 => 0, 1 => 0, 2 => 0];
    $prevState       = [0 => null, 1 => null, 2 => null];
    $prevTs          = null;
    $MAX_GAP_SEC     = 900; // cap de 15 min por intervalo

    foreach ($allRecords as $rec) {
        $ts = strtotime($rec['data_update'] ?? '');
        if (!$ts) continue;
        $saidas = $rec['status']['saidasDigitais'] ?? [];
        for ($p = 0; $p < 3; $p++) {
            $cur = !empty($saidas[$p]) ? 1 : 0;
            if ($prevState[$p] === 0 && $cur === 1) $pumpActivations[$p]++;
            if ($prevState[$p] === 1 && $prevTs && $ts > $prevTs) {
                $pumpMinutes[$p] += (int)round(min($ts - $prevTs, $MAX_GAP_SEC) / 60);
            }
            $prevState[$p] = $cur;
        }
        $prevTs = $ts;
    }

    // Hidrômetro delta (ignora rollover)
    $firstH = $lastH = null;
    foreach ($allRecords as $rec) {
        $h = $rec['status']['hidrometro1'] ?? null;
        if (is_numeric($h) && (float)$h > 0) {
            if ($firstH === null) $firstH = (float)$h;
            $lastH = (float)$h;
        }
    }
    $consumoH = ($firstH !== null && $lastH >= $firstH) ? round($lastH - $firstH, 3) : null;

    $avg = fn(array $a) => count($a) ? round(array_sum($a) / count($a), 2) : null;
    $min = fn(array $a) => count($a) ? round(min($a), 2) : null;
    $max = fn(array $a) => count($a) ? round(max($a), 2) : null;

    $pdo->prepare("
        INSERT INTO aq_resumo_mensal
            (sistema_codigo, competencia,
             nivel_sup_medio, nivel_sup_min, nivel_sup_max,
             nivel_inf_medio, nivel_inf_min, nivel_inf_max,
             tempo_bomba_1_min, tempo_bomba_2_min, tempo_bomba_3_min,
             n_acionamentos_1, n_acionamentos_2, n_acionamentos_3,
             consumo_hidrometro_m3, pontos_dados, computed_em)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
            nivel_sup_medio       = VALUES(nivel_sup_medio),
            nivel_sup_min         = VALUES(nivel_sup_min),
            nivel_sup_max         = VALUES(nivel_sup_max),
            nivel_inf_medio       = VALUES(nivel_inf_medio),
            nivel_inf_min         = VALUES(nivel_inf_min),
            nivel_inf_max         = VALUES(nivel_inf_max),
            tempo_bomba_1_min     = VALUES(tempo_bomba_1_min),
            tempo_bomba_2_min     = VALUES(tempo_bomba_2_min),
            tempo_bomba_3_min     = VALUES(tempo_bomba_3_min),
            n_acionamentos_1      = VALUES(n_acionamentos_1),
            n_acionamentos_2      = VALUES(n_acionamentos_2),
            n_acionamentos_3      = VALUES(n_acionamentos_3),
            consumo_hidrometro_m3 = VALUES(consumo_hidrometro_m3),
            pontos_dados          = VALUES(pontos_dados),
            computed_em           = NOW()
    ")->execute([
        $sistema_codigo, $competencia,
        $avg($supVals), $min($supVals), $max($supVals),
        $avg($infVals), $min($infVals), $max($infVals),
        $pumpMinutes[0], $pumpMinutes[1], $pumpMinutes[2],
        $pumpActivations[0], $pumpActivations[1], $pumpActivations[2],
        $consumoH, count($allRecords),
    ]);

    return ['ok' => true, 'pontos_dados' => count($allRecords), 'consumo_hidrometro_m3' => $consumoH];
}

// ── RESUMO MENSAL MCX/MDR — calcula a partir de mcx_leituras ─────────────
function compute_resumo_mensal_mcx(PDO $pdo, int $sistema_codigo, string $competencia): array {
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
        return ['error' => 'Competência inválida'];
    }
    [$year, $month] = explode('-', $competencia);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);
    $dtini = sprintf('%04d-%02d-01 00:00:00', $year, $month);
    $dtfim = sprintf('%04d-%02d-%02d 23:59:59', $year, $month, $daysInMonth);

    $stmt = $pdo->prepare("
        SELECT l.coletado_em, l.ai01, l.di01, l.di02, l.di03,
               d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2,
               d.reservatorio_altura, d.ai01_reservatorio
        FROM mcx_leituras l
        JOIN mcx_dispositivos d ON d.device_id = l.device_id
        WHERE l.sistema_codigo = ?
          AND l.coletado_em >= ? AND l.coletado_em <= ?
          AND l.ai01 IS NOT NULL
        ORDER BY l.coletado_em ASC
    ");
    $stmt->execute([$sistema_codigo, $dtini, $dtfim]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        return ['error' => 'Sem dados MCX para ' . $competencia];
    }

    // Calibração (usa primeira linha como referência — dispositivo único por sistema)
    $r0    = $rows[0];
    $hasCal = $r0['cal_valor1'] !== null && $r0['cal_valor2'] !== null
           && (float)$r0['cal_valor2'] != (float)$r0['cal_valor1']
           && (float)$r0['reservatorio_altura'] > 0;

    $calcPct = function(float $raw) use ($r0): float {
        $h = (float)$r0['cal_altura1']
           + ($raw - (float)$r0['cal_valor1'])
           * ((float)$r0['cal_altura2'] - (float)$r0['cal_altura1'])
           / ((float)$r0['cal_valor2'] - (float)$r0['cal_valor1']);
        return max(0.0, min(100.0, round($h / (float)$r0['reservatorio_altura'] * 100, 2)));
    };

    $isSup   = ($r0['ai01_reservatorio'] !== 'inferior');
    $supVals = []; $infVals = [];
    $pumpMin = [0 => 0, 1 => 0, 2 => 0];
    $pumpAct = [0 => 0, 1 => 0, 2 => 0];
    $prevSt  = [0 => null, 1 => null, 2 => null];
    $prevTs  = null;
    $MAX_GAP = 900; // máximo 15 min por intervalo

    foreach ($rows as $row) {
        if ($hasCal) {
            $pct = $calcPct((float)$row['ai01']);
            if ($isSup) $supVals[] = $pct;
            else        $infVals[] = $pct;
        }

        $ts = strtotime($row['coletado_em']);
        $dis = [(int)($row['di01'] ?? 0), (int)($row['di02'] ?? 0), (int)($row['di03'] ?? 0)];
        for ($p = 0; $p < 3; $p++) {
            $cur = $dis[$p];
            if ($prevSt[$p] === 0 && $cur === 1) $pumpAct[$p]++;
            if ($prevSt[$p] === 1 && $prevTs && $ts > $prevTs) {
                $pumpMin[$p] += (int)round(min($ts - $prevTs, $MAX_GAP) / 60);
            }
            $prevSt[$p] = $cur;
        }
        $prevTs = $ts;
    }

    $avg = fn(array $a) => count($a) ? round(array_sum($a) / count($a), 2) : null;
    $min = fn(array $a) => count($a) ? round(min($a), 2) : null;
    $max = fn(array $a) => count($a) ? round(max($a), 2) : null;

    $pdo->prepare("
        INSERT INTO aq_resumo_mensal
            (sistema_codigo, competencia,
             nivel_sup_medio, nivel_sup_min, nivel_sup_max,
             nivel_inf_medio, nivel_inf_min, nivel_inf_max,
             tempo_bomba_1_min, tempo_bomba_2_min, tempo_bomba_3_min,
             n_acionamentos_1, n_acionamentos_2, n_acionamentos_3,
             consumo_hidrometro_m3, pontos_dados, computed_em)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
            nivel_sup_medio=VALUES(nivel_sup_medio), nivel_sup_min=VALUES(nivel_sup_min),
            nivel_sup_max=VALUES(nivel_sup_max),     nivel_inf_medio=VALUES(nivel_inf_medio),
            nivel_inf_min=VALUES(nivel_inf_min),     nivel_inf_max=VALUES(nivel_inf_max),
            tempo_bomba_1_min=VALUES(tempo_bomba_1_min), tempo_bomba_2_min=VALUES(tempo_bomba_2_min),
            tempo_bomba_3_min=VALUES(tempo_bomba_3_min), n_acionamentos_1=VALUES(n_acionamentos_1),
            n_acionamentos_2=VALUES(n_acionamentos_2),   n_acionamentos_3=VALUES(n_acionamentos_3),
            consumo_hidrometro_m3=VALUES(consumo_hidrometro_m3),
            pontos_dados=VALUES(pontos_dados), computed_em=NOW()
    ")->execute([
        $sistema_codigo, $competencia,
        $avg($supVals), $min($supVals), $max($supVals),
        $avg($infVals), $min($infVals), $max($infVals),
        $pumpMin[0], $pumpMin[1], $pumpMin[2],
        $pumpAct[0], $pumpAct[1], $pumpAct[2],
        null, // MCX não tem hidrômetro de consumo
        count($rows),
    ]);

    return ['ok' => true, 'pontos_dados' => count($rows), 'consumo_hidrometro_m3' => null];
}

// ── CLAUDE — ANÁLISE PROFUNDA (fatura + operacional + tendência) ──
function claude_analyze_deep(
    array $fatura,
    array $resumo,
    array $config,
    array $histFaturas,
    array $histResumos
): array {
    $apiKey = CLAUDE_API_KEY;
    if (!$apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
        return ['error' => 'Claude API key não configurada'];
    }

    // Filtra campos relevantes da config para não inflar o prompt
    $cfgFiltrado = array_intersect_key($config, array_flip([
        'nivelLigaBomba1','nivelDesligaBomba1',
        'nivelLigaBomba2','nivelDesligaBomba2',
        'nivelLigaBomba3','nivelDesligaBomba3',
        'nivelMaximo','nivelMinimo','nivelAlarme',
        'nivelMaximoInferior','nivelMinimoInferior','nivelAlarmeInferior',
    ]));

    $ctx = json_encode([
        'competencia'          => $fatura['competencia']   ?? null,
        'config_sistema'       => $cfgFiltrado,
        'fatura_mes'           => [
            'consumo_m3'    => $fatura['consumo_m3']   ?? null,
            'valor_total'   => $fatura['valor_total']  ?? null,
            'tarifa_m3'     => $fatura['tarifa_m3']    ?? null,
            'concessionaria'=> $fatura['concessionaria'] ?? null,
            'categoria'     => $fatura['categoria']    ?? null,
        ],
        'operacional_mes'      => [
            'nivel_sup_medio'       => $resumo['nivel_sup_medio']       ?? null,
            'nivel_sup_min'         => $resumo['nivel_sup_min']         ?? null,
            'nivel_sup_max'         => $resumo['nivel_sup_max']         ?? null,
            'nivel_inf_medio'       => $resumo['nivel_inf_medio']       ?? null,
            'tempo_bomba_1_min'     => $resumo['tempo_bomba_1_min']     ?? null,
            'tempo_bomba_2_min'     => $resumo['tempo_bomba_2_min']     ?? null,
            'tempo_bomba_3_min'     => $resumo['tempo_bomba_3_min']     ?? null,
            'n_acionamentos_1'      => $resumo['n_acionamentos_1']      ?? null,
            'n_acionamentos_2'      => $resumo['n_acionamentos_2']      ?? null,
            'consumo_hidrometro_m3' => $resumo['consumo_hidrometro_m3'] ?? null,
            'pontos_dados'          => $resumo['pontos_dados']          ?? null,
        ],
        'historico_faturas'    => array_map(fn($f) => [
            'competencia' => $f['competencia'],
            'consumo_m3'  => $f['consumo_m3'],
            'valor_total' => $f['valor_total'],
            'tarifa_m3'   => $f['tarifa_m3'],
        ], $histFaturas),
        'historico_operacional' => array_map(fn($r) => [
            'competencia'           => $r['competencia'],
            'nivel_sup_medio'       => $r['nivel_sup_medio'],
            'tempo_bomba_1_min'     => $r['tempo_bomba_1_min'],
            'n_acionamentos_1'      => $r['n_acionamentos_1'],
            'consumo_hidrometro_m3' => $r['consumo_hidrometro_m3'],
        ], $histResumos),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $prompt = 'Você é especialista em sistemas de abastecimento de água predial e eficiência energética no Brasil. '
        . 'Analise os dados abaixo e retorne APENAS um JSON válido sem markdown com exatamente estes campos: '
        . '{"risco_vazamento":"nenhum|baixo|medio|alto",'
        . '"divergencia_analise":"texto ou Sem divergencia significativa",'
        . '"sugestao_nivel_min_sup":inteiro_0_100_ou_null,'
        . '"sugestao_nivel_max_sup":inteiro_0_100_ou_null,'
        . '"economia_estimada_pct":numero_ou_null,'
        . '"recomendacoes":["string1","string2"],'
        . '"resumo":"analise em portugues max 300 chars"}'
        . "\n\nCritérios:\n"
        . "- risco_vazamento: 'alto' se consumo_hidrometro_m3 >> consumo_m3 fatura (>15% divergência)\n"
        . "- sugestao_nivel_min/max_sup: sugira apenas se houver dado operacional suficiente; null se incerto\n"
        . "- economia_estimada_pct: percentual de economia potencial se sugestões forem aplicadas\n"
        . "- recomendacoes: máx 5 itens, cada um ≤ 120 chars, acionáveis e específicos\n"
        . "- Responda APENAS com o JSON válido, sem markdown.\n\n"
        . "DADOS:\n" . $ctx;

    $payload = [
        'model'      => 'claude-sonnet-4-6',
        'max_tokens' => 1024,
        'messages'   => [['role' => 'user', 'content' => $prompt]],
    ];

    $deepHeaders = [
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01',
        'content-type: application/json',
    ];
    $resp = '';
    $code = 0;
    $err  = '';
    $delays = [0, 2, 5];
    for ($attempt = 0; $attempt < 3; $attempt++) {
        if ($delays[$attempt] > 0) sleep($delays[$attempt]);
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $deepHeaders,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if (!$err && $code === 200) break;
        error_log('[AquaIOT] claude_analyze_deep tentativa ' . ($attempt + 1) . ' falhou: HTTP ' . $code . ' ' . $err);
    }

    if ($err || $code !== 200) {
        $hint = $code === 429 ? ' (limite de requisições)' : ($code >= 500 ? ' (serviço indisponível)' : '');
        return ['error' => 'Falha na análise IA profunda após 3 tentativas (HTTP ' . $code . ')' . $hint];
    }

    $data = json_decode($resp, true);
    $text = $data['content'][0]['text'] ?? '';
    $json = json_decode(trim($text), true);
    if (!$json && preg_match('/\{.*\}/s', $text, $m)) {
        $json = json_decode($m[0], true);
    }

    return $json ?: ['error' => 'Resposta IA inválida'];
}

// ── ANÁLISE IA: PADRÕES DE CONSUMO E SAÚDE DO SISTEMA ────────────────────────
/**
 * Analisa o histórico operacional do sistema (sem necessidade de fatura)
 * e retorna diagnósticos, previsões, saúde das bombas e padrões detectados.
 *
 * @param array $resumos       Últimos 12 meses de aq_resumo_mensal
 * @param array $faturas       Últimas faturas disponíveis (pode ser vazio)
 * @param array $config        Configuração do sistema (níveis, bombas)
 * @param array $mesAtualParcial Dados parciais do mês corrente (dias decorridos, consumo parcial, etc.)
 */
function claude_analyze_consumo(array $resumos, array $faturas, array $config, array $mesAtualParcial): array
{
    $apiKey = CLAUDE_API_KEY;
    if (!$apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
        return ['error' => 'Claude API key não configurada'];
    }

    // Filtra apenas campos relevantes de config
    $cfgFiltrado = array_intersect_key($config, array_flip([
        'nivelLigaBomba1','nivelDesligaBomba1',
        'nivelLigaBomba2','nivelDesligaBomba2',
        'nivelLigaBomba3','nivelDesligaBomba3',
        'nivelMaximo','nivelMinimo',
        'nivelMaximoInferior','nivelMinimoInferior',
    ]));

    // Prepara dados dos resumos operacionais mensais
    $resumosFiltrados = array_map(fn($r) => [
        'mes'                   => $r['competencia'],
        'nivel_sup_medio_pct'   => $r['nivel_sup_medio']       !== null ? round((float)$r['nivel_sup_medio'], 1)   : null,
        'nivel_sup_min_pct'     => $r['nivel_sup_min']         !== null ? round((float)$r['nivel_sup_min'], 1)     : null,
        'nivel_inf_medio_pct'   => $r['nivel_inf_medio']       !== null ? round((float)$r['nivel_inf_medio'], 1)   : null,
        'consumo_sensor_m3'     => $r['consumo_hidrometro_m3'] !== null ? round((float)$r['consumo_hidrometro_m3'], 2) : null,
        'bomba1_min'            => $r['tempo_bomba_1_min']     !== null ? (int)$r['tempo_bomba_1_min']             : null,
        'bomba2_min'            => $r['tempo_bomba_2_min']     !== null ? (int)$r['tempo_bomba_2_min']             : null,
        'bomba3_min'            => $r['tempo_bomba_3_min']     !== null ? (int)$r['tempo_bomba_3_min']             : null,
        'bomba1_acionamentos'   => $r['n_acionamentos_1']      !== null ? (int)$r['n_acionamentos_1']              : null,
        'bomba2_acionamentos'   => $r['n_acionamentos_2']      !== null ? (int)$r['n_acionamentos_2']              : null,
        'bomba3_acionamentos'   => $r['n_acionamentos_3']      !== null ? (int)$r['n_acionamentos_3']              : null,
        'pontos_dados'          => (int)($r['pontos_dados'] ?? 0),
    ], $resumos);

    // Prepara dados de faturas (para enriquecer com custo real e tarifa)
    $faturasFiltradas = array_map(fn($f) => [
        'mes'           => $f['competencia'],
        'consumo_m3'    => $f['consumo_m3']   !== null ? round((float)$f['consumo_m3'], 2)  : null,
        'valor_total'   => $f['valor_total']  !== null ? round((float)$f['valor_total'], 2) : null,
        'tarifa_m3'     => $f['tarifa_m3']    !== null ? round((float)$f['tarifa_m3'], 4)   : null,
        'concessionaria'=> $f['concessionaria'] ?? null,
    ], $faturas);

    $ctx = json_encode([
        'mes_atual_parcial'    => $mesAtualParcial,
        'config_sistema'       => $cfgFiltrado ?: null,
        'historico_operacional'=> $resumosFiltrados,
        'historico_faturas'    => $faturasFiltradas ?: null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $prompt = 'Você é especialista em sistemas de abastecimento de água predial e eficiência hídrica no Brasil. '
        . 'Analise o histórico operacional abaixo e retorne APENAS um JSON válido sem markdown com exatamente esta estrutura: '
        . '{"resumo_geral":"string até 350 chars",'
        . '"tendencia_consumo":"crescente|estavel|decrescente",'
        . '"diagnosticos":[{"tipo":"consumo|bomba|nivel|vazamento|eficiencia|sazonalidade","titulo":"string","descricao":"string até 200 chars","severidade":"info|aviso|alerta|critico"}],'
        . '"previsao_mes_atual":{"consumo_estimado_m3":numero,"valor_estimado_brl":numero_ou_null,"confianca":"alta|media|baixa","base":"string até 120 chars"},'
        . '"saude_bombas":[{"bomba":1,"status":"otima|normal|atencao|critico","descricao":"string até 150 chars"}],'
        . '"padroes":["string"],'
        . '"recomendacoes":["string até 120 chars"]}'
        . "\n\nRegras de análise:\n"
        . "- diagnosticos: mínimo 3, máximo 6 itens; inclua sempre análise de consumo, bombas e nível\n"
        . "- 'alerta' ou 'critico': use apenas se há evidência clara nos dados (consumo crescente >20%, acionamentos dobrou, etc.)\n"
        . "- previsao_mes_atual: calcule com base nos dias decorridos do mês e histórico do mesmo mês em anos anteriores se disponível\n"
        . "- saude_bombas: inclua apenas bombas com dados disponíveis (bomba_min > 0 em algum mês); se bomba2_min e bomba3_min forem null/0 em todos os meses, não inclua-as\n"
        . "- padroes: máx 4 padrões concisos (ex: 'Consumo 30% maior no verão', 'Bomba 1 aciona mais no fim de semana')\n"
        . "- recomendacoes: máx 5 itens, acionáveis e específicos para este sistema\n"
        . "- Responda APENAS com o JSON válido, sem markdown.\n\n"
        . "DADOS DO SISTEMA:\n" . $ctx;

    $payload = [
        'model'      => 'claude-sonnet-4-6',
        'max_tokens' => 1500,
        'messages'   => [['role' => 'user', 'content' => $prompt]],
    ];

    $headers = [
        'x-api-key: '           . $apiKey,
        'anthropic-version: 2023-06-01',
        'content-type: application/json',
    ];

    $resp = ''; $code = 0; $err = '';
    $delays = [0, 2, 5];
    for ($i = 0; $i < 3; $i++) {
        if ($delays[$i] > 0) sleep($delays[$i]);
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 50,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if (!$err && $code === 200) break;
        error_log('[AquaIOT] claude_analyze_consumo tentativa ' . ($i + 1) . ' falhou: HTTP ' . $code . ' ' . $err);
    }

    if ($err || $code !== 200) {
        $hint = match(true) { $code === 429 => ' (limite de requisições)', $code >= 500 => ' (serviço indisponível)', default => '' };
        return ['error' => 'Falha na análise IA (HTTP ' . $code . ')' . $hint];
    }

    $data = json_decode($resp, true);
    $text = $data['content'][0]['text'] ?? '';
    $json = json_decode(trim($text), true);
    if (!$json && preg_match('/\{.*\}/s', $text, $m)) {
        $json = json_decode($m[0], true);
    }

    return $json ?: ['error' => 'Resposta IA inválida'];
}

// ── MONITRON API HELPER ───────────────────────────────────────
function monitron(string $method, string $path, array $body = [], string $token = '', int $retry = 1): array {
    $url     = MONITRON_BASE . $path;
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    $opts = [
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_CUSTOMREQUEST   => strtoupper($method),
        CURLOPT_HTTPHEADER      => $headers,
        CURLOPT_CONNECTTIMEOUT  => 5,
        CURLOPT_TIMEOUT         => 10,
        CURLOPT_SSL_VERIFYPEER  => true,
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, $opts);
    if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    // Primeira conexão ao servidor Monitron sempre falha (SYN drop server-side).
    // Retry automático uma vez quando curl retorna código 0.
    if ($code === 0 && $retry > 0) {
        return monitron($method, $path, $body, $token, $retry - 1);
    }

    if ($err) return ['ok' => false, 'code' => 0, 'data' => ['error' => $err]];
    return ['ok' => $code < 400, 'code' => $code, 'data' => json_decode($resp, true) ?? []];
}

// Registra ação administrativa na tabela de auditoria.
function audit_log(array $admin, string $acao, string $alvo_tipo = '', string $alvo_id = '', string $alvo_nome = '', array $detalhes = []): void {
    try {
        db()->prepare('INSERT INTO aq_auditoria (admin_id, admin_nome, acao, alvo_tipo, alvo_id, alvo_nome, detalhes, ip)
            VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                $admin['id'],
                $admin['nome'],
                $acao,
                $alvo_tipo ?: null,
                $alvo_id   ?: null,
                $alvo_nome ?: null,
                $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
    } catch (\Exception $e) { /* não quebra a requisição por falha de auditoria */ }
}

function monitron_token(): string {
    $pdo = db();

    // 1. Usa o token salvo enquanto não expirou — só renova após expiração real
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
    if ($row && strtotime($row['expira_em']) > time()) {
        return $row['token'];
    }

    // 2. Token expirado — adquire lock para renovar (evita race condition)
    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 10)")->fetchColumn();
    if (!$locked) {
        // Lock não obtido — se ainda temos token (mesmo expirado), retorna para não bloquear
        if ($row) return $row['token'];
        http_response_code(503);
        die(json_encode(['error' => 'Falha ao obter token Monitron (lock timeout)']));
    }

    try {
        // Double-check após obter lock (outro processo pode ter renovado)
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
        if ($row && strtotime($row['expira_em']) > time()) {
            return $row['token'];
        }

        $r = monitron('POST', '/autenticar', ['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]);
        if (!$r['ok'] || empty($r['data']['token'])) {
            // Renovação falhou — retorna token antigo se disponível (pode ainda funcionar)
            if ($row && !empty($row['token'])) return $row['token'];
            http_response_code(503);
            die(json_encode(['error' => 'Falha ao conectar à API Monitron']));
        }

        $token  = $r['data']['token'];
        // Expira_em vinda da API tem prioridade; fallback de 25 dias se não vier
        $expiraTs = !empty($r['data']['expira_em']) ? strtotime($r['data']['expira_em']) : time() + 25 * 86400;
        $expira   = date('Y-m-d H:i:s', $expiraTs);

        $pdo->prepare("
            INSERT INTO aq_config (chave, token, expira_em)
            VALUES ('monitron_token', ?, ?)
            ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
        ")->execute([$token, $expira]);

        return $token;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('monitron_token_refresh')");
    }
}

/**
 * Token Monitron para CLI/cron: mesma origem que monitron_token() (aq_config + lock),
 * mas sem http_response_code()/die() — devolve '' se não houver token utilizável.
 */
function monitron_token_cli(): string
{
    $pdo = db();
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
    if ($row && strtotime($row['expira_em']) > time() && !empty($row['token'])) {
        return (string) $row['token'];
    }

    $locked = $pdo->query("SELECT GET_LOCK('monitron_token_refresh', 8)")->fetchColumn();
    if (!$locked) {
        return ($row && !empty($row['token'])) ? (string) $row['token'] : '';
    }

    try {
        $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
        if ($row && strtotime($row['expira_em']) > time() && !empty($row['token'])) {
            return (string) $row['token'];
        }

        $r = monitron('POST', '/autenticar', ['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]);
        if (!$r['ok'] || empty($r['data']['token'])) {
            return ($row && !empty($row['token'])) ? (string) $row['token'] : '';
        }

        $token    = (string) $r['data']['token'];
        $expiraTs = !empty($r['data']['expira_em']) ? strtotime($r['data']['expira_em']) : time() + 25 * 86400;
        $expira   = date('Y-m-d H:i:s', $expiraTs);

        $pdo->prepare("
            INSERT INTO aq_config (chave, token, expira_em)
            VALUES ('monitron_token', ?, ?)
            ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
        ")->execute([$token, $expira]);

        return $token;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('monitron_token_refresh')");
    }
}