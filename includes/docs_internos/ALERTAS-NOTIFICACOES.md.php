<?php defined('AQ_DOC_INTERNO') || (http_response_code(404) && exit); ?>
# Alertas e notificações (AquaIOT v2)

Documento de referência: **onde as notificações nascem**, **catálogo oficial de tipos** e **regra de níveis “abaixo do mínimo”** (push + WhatsApp).

---

## 1. Onde nascem as notificações

| Origem | Ficheiro / ação | O que envia |
|--------|-----------------|-------------|
| **Cron principal** | `cron_alertas.php` (CLI, tipicamente a cada 5 min) | Web Push (por sistema e, em vários tipos, também para admins) e WhatsApp por sistema, conforme `aq_alertas_politica` e cooldown. |
| **Pré-checks no mesmo cron** | Início de `cron_alertas.php` (blocos S10 contratos, M1 manutenções) | Push + WhatsApp para **admins** (não passam pela grelha `aq_alertas_politica` por tipo). |
| **Teste manual Web Push** | `api/actions/push.php` → `push_test` | Uma notificação de teste ao cliente logado (valida subscrição, não simula um tipo de alerta operacional). |

Política por tipo (ativo, cooldown, push, WhatsApp, templates): `lib/AlertasPolitica.php` + tabela `aq_alertas_politica` (e defaults globais `sistema_codigo = 0`).

Cooldown entre disparos do **mesmo tipo** no **mesmo sistema**: `aquaiot_cron_podisparar()` — consulta o último registo em `aq_alertas_disparados`.

---

## 2. Catálogo oficial de tipos (`aq_alertas_politica`)

A lista canónica está em código: `aquaiot_alertas_politica_catalogo_tipos()` em `lib/AlertasPolitica.php` (inclui `bomba0`…`bomba2` surto/falha).

- `wan_offline`, `dados_sem_retorno`, `dados_congelados`
- `sup_transbordo`, `inf_transbordo`
- `sup_ultrapassagem`, `sup_critico`, `sup_aviso`
- `inf_ultrapassagem`, `inf_critico`, `inf_aviso`
- `vazamento_noturno`, `consumo_anomalo_diario`
- `bomba0_surto` … `bomba2_falha` (índices 0–2)

Implementação das condições e dos envios: `cron_alertas.php`.

### 2.1. Tabela por tipo (Monitron / lógica comum no cron)

A coluna **CD legado** é o valor passado a `podisparar(..., $legacyMin, $polMap)` quando a política **não** define `cooldown_min` para esse tipo: o minuto efetivo vem depois de `aquaiot_alertas_politica_cooldown_efetivo()` (política → legado → `aq_alertas_defaults` / `CRON_ALERTAS_COOLDOWN_MIN` em `lib/AlertasPolitica.php`). **Sistema** = push para subscrições do sistema; **Admins** = push para cada `aq_clientes` admin ativo; **WA** = WhatsApp via `cron_alertas_wa_sistema` (se política permitir).

| Tipo | Condição principal (resumo) | CD legado (min) | Push / WA típico |
|------|-------------------------------|-----------------|------------------|
| `wan_offline` | Mikrotik vinculado ao sistema + minutos offline ≥ `wan_offline_duration_min` (default 10 em `aq_alertas`) | 120 | Sistema + WA |
| `dados_sem_retorno` | Sem telemetria (`$status` vazio), `dados_parados_ativo`, e há ≥ **60** min desde `ultimo_api_ok` em `aq_vazamento_estado` | 120 | Sistema + **cada admin** + WA |
| `dados_congelados` | Com telemetria, `dados_parados_ativo`, % sup/inf sem mudar ≥ **60** min (regra 1 ou 2 tanques) | 120 | Sistema + **cada admin** + WA |
| `sup_transbordo` | **Monitron:** EA1 > máx. calibrado API e (`nivel_max_sup` null **ou** `%` sup > máx.). **MCX/MDR:** `ai01` > referência de topo e reservatório monitorado ≠ inferior (`ai01_reservatorio`). | 60 | Sistema + **cada admin** + WA |
| `inf_transbordo` | **Monitron:** EA2 > máx. e (`nivel_max_inf` null **ou** `%` inf > máx.). **MCX/MDR:** mesma regra de AI01 com reservatório = inferior. | 60 | Sistema + **cada admin** + WA |
| `sup_ultrapassagem` | `%` superior > **100** | 60 | Sistema + **cada admin** + WA |
| `sup_critico` | `%` superior ≤ `nivel_sup_crit` (água baixa) | *null* → defaults/env | Sistema + **cada admin** + WA |
| `sup_aviso` | `%` superior ≤ `nivel_sup_warn` e > `nivel_sup_crit` | *null* → defaults/env | Sistema + **cada admin** + WA |
| `inf_ultrapassagem` | `%` inferior > **100** | 60 | Sistema + **cada admin** + WA |
| `inf_critico` | `%` inferior ≤ `nivel_inf_crit` | *null* → defaults/env | Sistema + **cada admin** + WA |
| `inf_aviso` | `%` inferior ≤ `nivel_inf_warn` e > `nivel_inf_crit` | *null* → defaults/env | Sistema + **cada admin** + WA |
| `vazamento_noturno` | Hidrometro > 0, 00h–05h, vazão L/h ≥ limiar, janela &lt; 30 min entre leituras | 240 | Sistema + WA *(sem loop explícito de push por admin no cron)* |
| `consumo_anomalo_diario` | Consumo do dia ≥ média diária (3 meses) × fator (`vazamento_diario_fator`) | 1440 (24 h) | Sistema + WA *(sem loop explícito de push por admin no cron)* |
| `bomba{N}_surto` | `saidasDigitais[N] === 3` (surto elétrico); **N** = 0…2 (Monitron com status JSON) | 60 | Sistema + **cada admin** + WA |
| `bomba{N}_falha` | `saidasDigitais[N] === 2` (falha elétrica) | 60 | Sistema + **cada admin** + WA |

**Notas:** (1) WAN e bloco “sem dados / congelados” respeitam `manutencao_ativo` apenas onde o código o indica; após `continue` por falta de `$status`, outros alertas desse ciclo não correm. (2) `sup_*` / `inf_*` de nível exigem telemetria e **não** estão em modo manutenção na janela configurada. (3) MCX/MDR não usa `saidasDigitais` no `$status` construído pelo cron a partir de `mcx_leituras` — alertas de bomba aplicam-se quando o hardware expõe esse array (tipicamente Monitron).

---

## 3. “% abaixo do mínimo” — quando há Push e WhatsApp?

Os limiares vêm de `aq_alertas` (por sistema), mesclados com `aq_alertas_defaults` quando faltam campos: `aquaiot_alertas_mescla_niveis_com_defaults()`.

Variáveis (percentagem **0–100**, tanque cheio = 100%):

- `nivel_sup_warn`, `nivel_sup_crit` — superior  
- `nivel_inf_warn`, `nivel_inf_crit` — inferior  

No cron, a ordem para **cada** reservatório é **exclusiva** (`if / elseif`): primeiro ultrapassagem, depois crítico, depois aviso.

### Superior (`sup` não nulo)

1. **`sup_ultrapassagem`** — `sup > 100` (acima do topo calibrado em %).  
2. Senão **`sup_critico`** — `sup <= sup_crit` (água **baixa**: percentagem caiu até ao crítico).  
3. Senão **`sup_aviso`** — `sup <= sup_warn` **e** `sup > sup_crit` (zona de aviso: abaixo do “mínimo desejado” configurado, mas ainda acima do crítico).

### Inferior (`inf` não nulo)

1. **`inf_ultrapassagem`** — `inf > 100`  
2. Senão **`inf_critico`** — `inf <= inf_crit`  
3. Senão **`inf_aviso`** — `inf <= inf_warn` **e** `inf > inf_crit`

### Push + WhatsApp nesses tipos

Para **cada** tipo acima que disparar:

1. **`aquaiot_alertas_politica_tipo_ativo`** — se o tipo estiver desativado na política efetiva, **não há** disparo.  
2. **`cron_alertas_push_sistema`** / **`cron_alertas_push_cliente`** / **`cron_alertas_wa_sistema`** — respeitam `push_ativo` e `whatsapp_ativo` desse tipo na política.  
3. **`aquaiot_cron_podisparar`** — se ainda estiver dentro do cooldown, **não** volta a enviar nem a registar novo disparo.

Ou seja: **“nível abaixo do mínimo”** em termos de produto corresponde sobretudo a **`sup_aviso` / `inf_aviso`** (e, se continuar a descer, **`sup_critico` / `inf_critico`**). Não é o mesmo que **transbordo** (risco de transbordo / leitura acima do “full scale” calibrado).

---

## 4. Transbordo: Monitron vs MCX/MDR

### Monitron

- **`sup_transbordo` / `inf_transbordo`**: compara EA1/EA2 com calibração da API Monitron (`getCalibracaoEA`) e, se existir `% máximo` configurado, exige também nível acima desse máximo.

### MCX/MDR

- O equipamento monitora **um único reservatório** por **AI01**. O condomínio define qual é, no painel **Config MCX/MDR** → campo *Reservatório monitorado (AI01)*, gravado em `mcx_dispositivos.ai01_reservatorio` (`superior` ou `inferior`).
- A leitura analógica é sempre **a mesma** (`ai01`); o cron deriva `nivel_superior` **ou** `nivel_inferior` (e o %), conforme esse select — não existem dois tanques com EA1/EA2 separados como no Monitron.
- **Referência “topo físico”**: valor de `ai01` quando a altura interpolada coincide com `reservatorio_altura` — `cron_alertas_mcx_ai01_leitura_no_topo_reservatorio()` em `lib/MonitronCronHelpers.php`.
- **Regra de transbordo** (leitura acima da referência de topo):  
  - `ai01_reservatorio` **≠** `inferior` (tipicamente `superior`) → tipo **`sup_transbordo`** (política / histórico no ramo “superior”).  
  - `ai01_reservatorio` **=** `inferior` → tipo **`inf_transbordo`** (mesma lógica física no AI01; mensagem e política no ramo “inferior”).

Isto alinha-se ao ramo Monitron em que `nivel_max_*` é **null** (alerta baseado na leitura analógica acima do máximo calibrado). Pode coexistir no mesmo ciclo com **`sup_ultrapassagem` / `inf_ultrapassagem`** (`% > 100`) se ambos os tipos estiverem ativos e passarem cooldown — políticas distintas no admin.

---

## 5. Modo manutenção

Se `manutencao_ativo` estiver ligado e a data/hora atual cair na janela configurada, o cron **suspende** os alertas de nível/vazamento/bombas desse sistema (não envia push desses blocos).
