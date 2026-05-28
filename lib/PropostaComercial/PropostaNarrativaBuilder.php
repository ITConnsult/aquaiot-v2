<?php
declare(strict_types=1);

/**
 * Monta secções narrativas da proposta a partir de templates por tipo de solução.
 * Placeholders: {{cliente}}, {{tipo_nome}}, {{unidades}}, {{torres}}, {{gateways}},
 * {{andares}}, {{complexidade}}, {{medidor_label}}, {{validade}}, {{mensalidade_mensal}}
 */
final class PropostaNarrativaBuilder
{
    private const SECOES = [
        'intro'           => 'Apresentação',
        'situacao_atual'  => 'Situação atual do condomínio',
        'solucao'         => 'O que está incluso e como ficará',
        'proximos_passos' => 'Validade e próximos passos',
    ];

    public function build(array $prop, array $tipo): array
    {
        $vars = $this->variaveis($prop, $tipo);
        $templates = $this->templatesDoTipo($tipo);
        $secoes = [];
        foreach (self::SECOES as $id => $tituloPadrao) {
            $html = trim((string)($templates[$id] ?? ''));
            if ($html === '') {
                $html = $this->defaultHtml($id, $tipo['codigo'] ?? '', $vars);
            }
            $html = $this->substituir($html, $vars);
            if ($html === '') {
                continue;
            }
            $secoes[] = [
                'id'     => $id,
                'titulo' => $templates[$id . '_titulo'] ?? $tituloPadrao,
                'html'   => $html,
            ];
        }
        return $secoes;
    }

    /** @return array<string, string> */
    private function templatesDoTipo(array $tipo): array
    {
        if (empty($tipo['textos_narrativa_json'])) {
            return [];
        }
        $decoded = json_decode((string)$tipo['textos_narrativa_json'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string, string|int> */
    private function variaveis(array $prop, array $tipo): array
    {
        $wizard = [];
        if (!empty($prop['wizard_json'])) {
            $w = json_decode((string)$prop['wizard_json'], true);
            if (is_array($w)) {
                $wizard = $w;
            }
        }
        $unidades = (int)($prop['unidades'] ?? 0);
        $torres = max(1, (int)($prop['torres'] ?? 1));
        $gateways = max(1, (int)($wizard['gateways'] ?? $prop['gateways'] ?? 1));
        $andares = max(1, (int)($wizard['andares'] ?? 0));
        $cx = (string)($prop['complexidade_mao_obra'] ?? 'media');
        $cxLabels = ['simples' => 'simples', 'media' => 'média', 'alta' => 'alta'];
        $hidro = $prop['possui_hidrometro_compativel'];
        $medidorLabel = $hidro === null || $hidro === ''
            ? 'medição por unidade'
            : ((int)$hidro === 1
                ? 'sensor em hidrômetro já compatível'
                : 'hidrômetro + sensor por unidade');

        return [
            'cliente'          => (string)($prop['cliente_nome'] ?? ''),
            'tipo_nome'        => (string)($tipo['nome'] ?? ''),
            'tipo_codigo'      => (string)($tipo['codigo'] ?? ''),
            'unidades'         => $unidades,
            'unidades_txt'     => $unidades > 0 ? (string)$unidades : '—',
            'torres'           => $torres,
            'gateways'         => $gateways,
            'andares'          => $andares,
            'complexidade'     => $cxLabels[$cx] ?? $cx,
            'medidor_label'    => $medidorLabel,
            'vendedor'         => (string)($prop['vendedor_nome'] ?? 'AquaIOT'),
            'validade'           => $this->fmtData((string)(
                $prop['orc_validade'] ?? $prop['validade'] ?? ''
            )),
            'mensalidade_mensal' => $this->fmtMensalidade((float)($prop['mensalidade_proposta'] ?? 0)),
        ];
    }

    private function fmtMensalidade(float $v): string
    {
        if ($v <= 0) {
            return 'a combinar';
        }
        return 'R$ ' . number_format($v, 2, ',', '.') . '/mês';
    }

    private function substituir(string $html, array $vars): string
    {
        $out = $html;
        foreach ($vars as $k => $v) {
            $out = str_replace('{{' . $k . '}}', (string)$v, $out);
        }
        return $out;
    }

    private function fmtData(string $d): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return $d;
        }
        [$y, $m, $dd] = explode('-', $d);
        return "{$dd}/{$m}/{$y}";
    }

    private function defaultHtml(string $secaoId, string $codigo, array $vars): string
    {
        if ($codigo === 'individualizacao' && $secaoId === 'situacao_atual') {
            return $this->tplIndivSituacaoAtual();
        }
        if ($codigo === 'individualizacao' && $secaoId === 'solucao') {
            return $this->tplIndivSolucao($vars);
        }
        return match ($secaoId) {
            'intro' => '<p>Prezados(as) representantes de <strong>{{cliente}}</strong>,</p>'
                . '<p>Apresentamos a proposta AquaIOT para <strong>{{tipo_nome}}</strong>'
                . ($vars['unidades'] > 0 ? ', contemplando <strong>{{unidades_txt}} unidades</strong>' : '')
                . ', com tecnologia nacional de telemetria, transparência para a assembleia e suporte técnico especializado.</p>',
            'situacao_atual' => '<p>Muitos condomínios ainda operam com rateio por fração ideal ou leituras esporádicas, '
                . 'o que gera desconfiança entre moradores e dificulta a gestão de consumo e vazamentos.</p>',
            'solucao' => '<p>A solução AquaIOT contempla equipamentos, instalação, validação e acesso à plataforma '
                . 'conforme a composição técnica detalhada na seção <strong>Investimento</strong>.</p>',
            'proximos_passos' => '<p>Esta proposta é válida até <strong>{{validade}}</strong> (30 dias a partir do envio). '
                . 'Após a assinatura digital, nossa equipe agenda a visita técnica e formaliza o cronograma de implantação.</p>',
            default => '',
        };
    }

    private function tplIndivSituacaoAtual(): string
    {
        return '<p>Na maioria dos condomínios sem individualização, o consumo de água fria ainda é tratado assim:</p>'
            . '<div class="prop-compare-grid">'
            . '<div class="prop-compare-col prop-compare-col--antes">'
            . '<h4>Hoje — sem medição individual</h4>'
            . '<ul>'
            . '<li>Rateio por fração ideal ou estimativa, sem refletir o uso real de cada unidade</li>'
            . '<li>Conflitos em assembleia e reclamações entre moradores</li>'
            . '<li>Dificuldade para identificar vazamentos internos ou excesso de consumo</li>'
            . '<li>Sem histórico digital confiável para síndico e administradora</li>'
            . '</ul></div>'
            . '<div class="prop-compare-col prop-compare-col--depois">'
            . '<h4>Referência — após a AquaIOT</h4>'
            . '<ul>'
            . '<li>Leitura real por unidade, disponível para morador e gestão</li>'
            . '<li>Transparência na assembleia com relatórios e alertas</li>'
            . '<li>Identificação precoce de anomalias e consumo atípico</li>'
            . '<li>Base técnica para cobrança justa e conscientização</li>'
            . '</ul></div></div>';
    }

    /** @param array<string, string|int> $vars */
    private function tplIndivSolucao(array $vars): string
    {
        $u = (int)$vars['unidades'];
        $unidLi = $u > 0
            ? "<li><strong>{$u} pontos de medição</strong> — {{medidor_label}} em cada unidade</li>"
            : '<li>Pontos de medição individual — {{medidor_label}} em cada unidade</li>';

        return '<p>Com a implementação AquaIOT de individualização, o condomínio <strong>{{cliente}}</strong> passará a contar com:</p>'
            . '<div class="prop-compare-grid">'
            . '<div class="prop-compare-col prop-compare-col--incluso">'
            . '<h4>Escopo técnico incluso</h4>'
            . '<ul>'
            . $unidLi
            . '<li><strong>{{gateways}} gateway(s)</strong> de concentração de dados na área comum</li>'
            . '<li>Rede de transmissão RF entre medidores e gateways (alcance ~30 m entre pontos)</li>'
            . '<li>Instalação e validação — complexidade <strong>{{complexidade}}</strong></li>'
            . '<li>Plataforma AquaIOT: leituras, histórico, alertas e relatórios para gestão</li>'
            . '<li>Suporte à implantação e treinamento básico da equipe de gestão</li>'
            . '<li><strong>Monitoramento mensal</strong> — {{mensalidade_mensal}} para utilização contínua da tecnologia (plataforma, suporte e nuvem)</li>'
            . '</ul></div>'
            . '<div class="prop-compare-col prop-compare-col--beneficios">'
            . '<h4>Benefícios para o condomínio</h4>'
            . '<ul>'
            . '<li>Cobrança proporcional ao consumo real</li>'
            . '<li>Redução de desperdício e maior conscientização</li>'
            . '<li>Menos conflitos e processos mais claros em assembleia</li>'
            . '<li>Conformidade com tendência de individualização e boas práticas</li>'
            . '</ul></div></div>'
            . '<p class="prop-nota-tecnica">Os valores detalhados estão na tabela de investimento abaixo; '
            . 'equipamentos e quantidades seguem o dimensionamento desta proposta ({{torres}} torre(s), '
            . '{{andares}} andar(es) por torre quando aplicável).</p>';
    }
}
