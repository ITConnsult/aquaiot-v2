<?php
declare(strict_types=1);

require_once __DIR__ . '/ClaudeJsonParser.php';
require_once __DIR__ . '/ClaudeAnthropicHttp.php';

function aquaiot_claude_analyze_bill(string $fileContent, string $mimeType): array
{
    $apiKey = CLAUDE_API_KEY;
    if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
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

    $r = aquaiot_anthropic_post_messages($payload, $headers, 45, 'claude_analyze_bill');
    if ($r['err'] !== '' || $r['code'] !== 200) {
        $code = $r['code'];
        $hint = $code === 429 ? ' (limite de requisições)' : ($code >= 500 ? ' (serviço indisponível)' : '');
        return ['error' => 'Falha na análise IA após 3 tentativas (HTTP ' . $code . ')' . $hint];
    }

    $text = aquaiot_claude_first_content_text($r['raw']);
    $json = aquaiot_claude_json_from_assistant_text($text);

    return $json ?: ['error' => 'Não foi possível extrair dados da fatura. Tente uma imagem mais nítida.'];
}

function aquaiot_claude_analyze_deep(
    array $fatura,
    array $resumo,
    array $config,
    array $histFaturas,
    array $histResumos
): array {
    $apiKey = CLAUDE_API_KEY;
    if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
        return ['error' => 'Claude API key não configurada'];
    }

    $cfgFiltrado = array_intersect_key($config, array_flip([
        'nivelLigaBomba1', 'nivelDesligaBomba1',
        'nivelLigaBomba2', 'nivelDesligaBomba2',
        'nivelLigaBomba3', 'nivelDesligaBomba3',
        'nivelMaximo', 'nivelMinimo', 'nivelAlarme',
        'nivelMaximoInferior', 'nivelMinimoInferior', 'nivelAlarmeInferior',
    ]));

    $ctx = json_encode([
        'competencia'          => $fatura['competencia'] ?? null,
        'config_sistema'       => $cfgFiltrado,
        'fatura_mes'           => [
            'consumo_m3'     => $fatura['consumo_m3'] ?? null,
            'valor_total'    => $fatura['valor_total'] ?? null,
            'tarifa_m3'      => $fatura['tarifa_m3'] ?? null,
            'concessionaria' => $fatura['concessionaria'] ?? null,
            'categoria'      => $fatura['categoria'] ?? null,
        ],
        'operacional_mes'      => [
            'nivel_sup_medio'       => $resumo['nivel_sup_medio'] ?? null,
            'nivel_sup_min'         => $resumo['nivel_sup_min'] ?? null,
            'nivel_sup_max'         => $resumo['nivel_sup_max'] ?? null,
            'nivel_inf_medio'       => $resumo['nivel_inf_medio'] ?? null,
            'tempo_bomba_1_min'     => $resumo['tempo_bomba_1_min'] ?? null,
            'tempo_bomba_2_min'     => $resumo['tempo_bomba_2_min'] ?? null,
            'tempo_bomba_3_min'     => $resumo['tempo_bomba_3_min'] ?? null,
            'n_acionamentos_1'      => $resumo['n_acionamentos_1'] ?? null,
            'n_acionamentos_2'      => $resumo['n_acionamentos_2'] ?? null,
            'consumo_hidrometro_m3' => $resumo['consumo_hidrometro_m3'] ?? null,
            'pontos_dados'          => $resumo['pontos_dados'] ?? null,
        ],
        'historico_faturas'    => array_map(fn ($f) => [
            'competencia' => $f['competencia'],
            'consumo_m3'  => $f['consumo_m3'],
            'valor_total' => $f['valor_total'],
            'tarifa_m3'   => $f['tarifa_m3'],
        ], $histFaturas),
        'historico_operacional' => array_map(fn ($r) => [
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
    $r = aquaiot_anthropic_post_messages($payload, $deepHeaders, 45, 'claude_analyze_deep');
    if ($r['err'] !== '' || $r['code'] !== 200) {
        $code = $r['code'];
        $hint = $code === 429 ? ' (limite de requisições)' : ($code >= 500 ? ' (serviço indisponível)' : '');
        return ['error' => 'Falha na análise IA profunda após 3 tentativas (HTTP ' . $code . ')' . $hint];
    }

    $text = aquaiot_claude_first_content_text($r['raw']);
    $json = aquaiot_claude_json_from_assistant_text($text);

    return $json ?: ['error' => 'Resposta IA inválida'];
}

function aquaiot_claude_analyze_consumo(array $resumos, array $faturas, array $config, array $mesAtualParcial): array
{
    $apiKey = CLAUDE_API_KEY;
    if (! $apiKey || str_starts_with($apiKey, 'sk-ant-coloque')) {
        return ['error' => 'Claude API key não configurada'];
    }

    $cfgFiltrado = array_intersect_key($config, array_flip([
        'nivelLigaBomba1', 'nivelDesligaBomba1',
        'nivelLigaBomba2', 'nivelDesligaBomba2',
        'nivelLigaBomba3', 'nivelDesligaBomba3',
        'nivelMaximo', 'nivelMinimo',
        'nivelMaximoInferior', 'nivelMinimoInferior',
    ]));

    $resumosFiltrados = array_map(fn ($r) => [
        'mes'                   => $r['competencia'],
        'nivel_sup_medio_pct'   => $r['nivel_sup_medio'] !== null ? round((float) $r['nivel_sup_medio'], 1) : null,
        'nivel_sup_min_pct'     => $r['nivel_sup_min'] !== null ? round((float) $r['nivel_sup_min'], 1) : null,
        'nivel_inf_medio_pct'   => $r['nivel_inf_medio'] !== null ? round((float) $r['nivel_inf_medio'], 1) : null,
        'consumo_sensor_m3'     => $r['consumo_hidrometro_m3'] !== null ? round((float) $r['consumo_hidrometro_m3'], 2) : null,
        'bomba1_min'            => $r['tempo_bomba_1_min'] !== null ? (int) $r['tempo_bomba_1_min'] : null,
        'bomba2_min'            => $r['tempo_bomba_2_min'] !== null ? (int) $r['tempo_bomba_2_min'] : null,
        'bomba3_min'            => $r['tempo_bomba_3_min'] !== null ? (int) $r['tempo_bomba_3_min'] : null,
        'bomba1_acionamentos'   => $r['n_acionamentos_1'] !== null ? (int) $r['n_acionamentos_1'] : null,
        'bomba2_acionamentos'   => $r['n_acionamentos_2'] !== null ? (int) $r['n_acionamentos_2'] : null,
        'bomba3_acionamentos'   => $r['n_acionamentos_3'] !== null ? (int) $r['n_acionamentos_3'] : null,
        'pontos_dados'          => (int) ($r['pontos_dados'] ?? 0),
    ], $resumos);

    $faturasFiltradas = array_map(fn ($f) => [
        'mes'            => $f['competencia'],
        'consumo_m3'     => $f['consumo_m3'] !== null ? round((float) $f['consumo_m3'], 2) : null,
        'valor_total'    => $f['valor_total'] !== null ? round((float) $f['valor_total'], 2) : null,
        'tarifa_m3'      => $f['tarifa_m3'] !== null ? round((float) $f['tarifa_m3'], 4) : null,
        'concessionaria' => $f['concessionaria'] ?? null,
    ], $faturas);

    $ctx = json_encode([
        'mes_atual_parcial'     => $mesAtualParcial,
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
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01',
        'content-type: application/json',
    ];

    $r = aquaiot_anthropic_post_messages($payload, $headers, 50, 'claude_analyze_consumo');
    if ($r['err'] !== '' || $r['code'] !== 200) {
        $code = $r['code'];
        $hint = match (true) {
            $code === 429 => ' (limite de requisições)',
            $code >= 500 => ' (serviço indisponível)',
            default => '',
        };
        return ['error' => 'Falha na análise IA (HTTP ' . $code . ')' . $hint];
    }

    $text = aquaiot_claude_first_content_text($r['raw']);
    $json = aquaiot_claude_json_from_assistant_text($text);

    return $json ?: ['error' => 'Resposta IA inválida'];
}
