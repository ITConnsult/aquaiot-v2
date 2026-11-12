<?php defined('AQ_DOC_INTERNO') || (http_response_code(404) && exit); ?>
# Admin — como usar a aba **API Parceiros**

Guia interno AquaIOT para gerir integradores M2M no painel admin.

**Onde:** Admin → sidebar **API Parceiros**  
(`https://aquaiot.com.br/aquaiot-v2/admin.php` — hard refresh se não aparecer)

Nesta aba use **📘 Guia admin** (este documento em modal) e **📗 Guia integrador** (para consulta / apoio ao parceiro).

**Portal do parceiro:** `portal-parceiro.php`  
**Docs interactivas (Authorize + Try it out):** [`docs/`](docs/) · atalho `documentation.php`  
**Guia do integrador:** modal no portal / em `docs/` (botão *Guia do integrador*)

---

## 1. Visão geral

A aba gere:

| Secção | Função |
|--------|--------|
| KPIs (topo) | Pedidos 24h, HTTP 403/5xx, latência, falhas de webhook |
| Lista de parceiros | Cadastro (slug, ambiente, perfil, rate limit) |
| Equipamentos | Vincular `sistema_codigo` (obrigatório para a API ver o equipamento) |
| API Keys | Gerar / revogar (`aq_live_` / `aq_test_`) |
| Logs API | Últimos pedidos |
| Webhooks | URL + eventos + teste + entregas |
| Utilizadores portal | Login no `portal-parceiro.php` |
| CORS | Origens browser permitidas |

Sem vínculo de equipamento, o parceiro só vê `/me` e listas vazias.

---

## 2. Criar um parceiro (passo a passo)

### 2.1 Cadastro

1. **＋ Novo parceiro**
2. Preencha:
   - **Slug** — único, minúsculas (`integra-xyz`)
   - **Nome** e **e-mail contacto**
   - **Ambiente:** `live` (produção) ou `sandbox`
   - **Perfil de acções** — ver secção **3** (o que cada perfil libera na API)
   - **Rate limit** — ex. 120–600 req/min
3. **Salvar**

### 2.2 Vincular equipamentos

1. Abra o parceiro  
2. Em **Equipamentos vinculados**, informe o `sistema_codigo` (ex. 451)  
3. Alias opcional; marque **sandbox** se for só para keys `aq_test_`  
4. **Vincular**

Só códigos existentes em `aq_condominio_sistemas`.

### 2.3 Gerar API key

1. **＋ Gerar key**  
2. **Copie imediatamente** o valor completo (`aq_live_…`) — não volta a aparecer  
3. Entregue por canal seguro (cofre / 1Password / reunião) — **nunca** e-mail em claro  
4. Para revogar: **Revogar** na linha da key

### 2.4 (Opcional) Utilizador do portal

1. Nome, e-mail, senha (≥ 8) → **＋ Utilizador**  
2. O parceiro entra em `portal-parceiro.php` (vê equipamentos, prefixos de keys, uso, webhooks — **sem** secret da key)  
3. Peça para trocar a senha no primeiro acesso (ou regenere no admin)

### 2.5 (Opcional) Webhooks

1. URL `https://…` + eventos (`alert.disparado`, etc.) → **＋ Webhook**  
2. Copie o **secret HMAC** (1×)  
3. **Testar** dispara um evento de prova  
4. Veja **Últimas entregas** (HTTP status / retries)

### 2.6 (Opcional) CORS

Só se o parceiro chamar a API **do browser**.  
Adicione `https://app.parceiro.com.br` (sem barra final).

---

## 3. Perfil de acções (o que controla)

O **perfil de acções** define **quais endpoints** a API key desse parceiro pode chamar.  
Não substitui o vínculo de equipamentos: mesmo com Operação, só vê sistemas **vinculados**.

Fluxo na API:

1. Auth com a key → identifica o parceiro  
2. Verifica se o `sistema_codigo` está vinculado  
3. Verifica se a **acção** do endpoint está no perfil → senão **403 FORBIDDEN_ACTION**

O parceiro confere as acções permitidas em `GET /me` → campo `acoes`.

### 3.1 Perfis padrão

| Perfil | Slug | Quando usar |
|--------|------|-------------|
| **Leitura básica** | `leitura_basica` | Só telemetria essencial (mínimo privilégio) |
| **Monitoramento** | `monitoramento` | Painéis + alertas + webhooks (sem alterar config) |
| **Operação** | `operacao` | Integrador completo / piloto (inclui PATCH config) |
| **Financeiro** | `financeiro` | Só billing *(endpoints ainda não expostos na v1 pública)* |

Se o campo ficar em **“— Leitura básica (default) —”** (vazio), a API trata como perfil **1** (leitura básica).

### 3.2 Matriz perfil × acção × endpoint

| Acção interna | Endpoint | Leitura | Monitor. | Operação | Financ. |
|---------------|----------|:-------:|:--------:|:--------:|:-------:|
| `status` | `GET /systems/{c}/status` | ✓ | ✓ | ✓ | |
| `nivel` | `GET /systems/{c}/nivel` | ✓ | ✓ | ✓ | |
| `consumo` | `GET /systems/{c}/consumo` | ✓ | ✓ | ✓ | |
| `eventos` | `GET /systems/{c}/eventos` | ✓ | ✓ | ✓ | |
| `dashboard` | `GET /systems/{c}/dashboard` | | ✓ | ✓ | |
| `alertas_get` | `GET /systems/{c}/alertas` | | ✓ | ✓ | |
| `autonomia_get` | `GET /systems/{c}/autonomia` | | ✓ | ✓ | |
| `webhooks_manage` | `GET/POST/DELETE /webhooks` | | ✓ | ✓ | |
| `sistema_config` | `GET /systems/{c}/config` | | | ✓ | |
| `sistema_config_patch` | `PATCH /systems/{c}/config` | | | ✓ | |
| `io_config_get` | `GET /systems/{c}/io-config` | | | ✓ | |
| `fatura_listar` / `fatura_download` / `resumo_mensal_listar` | *(reservado)* | | | | ✓ |

Sempre disponíveis (sem acção de perfil): `GET /me`, `GET /systems`, `GET /systems/{c}` (metadados do vínculo).

### 3.3 Recomendações

| Cenário | Perfil |
|---------|--------|
| App só consulta nível/status | **Leitura básica** |
| NOC / alertas / webhooks | **Monitoramento** |
| Parceiro que ajusta thresholds | **Operação** |
| Piloto AquaIOT completo | **Operação** |

Regra: comece pelo perfil **mais baixo** que resolva o caso; PATCH de config só em quem realmente precisa.

### 3.4 Erros típicos ligados ao perfil

| Sintoma | Causa |
|---------|--------|
| 403 `FORBIDDEN_ACTION` em `/alertas` | Perfil = Leitura básica (falta Monitoramento/Operação) |
| 403 em `PATCH /config` | Perfil ≠ Operação |
| 403 em `/webhooks` | Perfil = Leitura básica ou Financeiro |

---

## 4. Checklist de entrega ao parceiro

- [ ] Parceiro activo + perfil correcto  
- [ ] ≥ 1 equipamento vinculado  
- [ ] API key gerada e entregue em canal seguro  
- [ ] Enviar [`API-PARCEIROS-GUIA.md`](docs/API-PARCEIROS-GUIA.md) + base URL  
- [ ] (Opcional) portal + webhook + CORS  
- [ ] Validar com o parceiro: `GET /me` e `GET /systems/{codigo}/status` → 200  

Exemplo de teste interno:

```powershell
curl.exe -sS -H "Authorization: Bearer aq_live_…" "https://aquaiot.com.br/aquaiot-v2/api/v1/me"
```

---

## 5. KPIs e troubleshooting

| Sintoma | O que verificar |
|---------|-----------------|
| 401 | Key errada / revogada / prefixo ≠ ambiente |
| 403 FORBIDDEN_SYSTEM | Equipamento não vinculado ou sandbox vs live |
| 403 FORBIDDEN_ACTION | Perfil sem a acção (ex. PATCH sem Operação) |
| 429 | Subir rate limit ou reduzir polling |
| Webhook falha | URL HTTPS, secret, resposta 2xx; ver entregas |
| KPI 403 alto | Parceiro a pedir códigos fora do escopo |

Logs detalhados: secção **Últimos pedidos API** no detalhe do parceiro.

---

## 6. White label (F5)

**Alvo de produto:** a marca do parceiro aplica-se sobretudo ao **dashboard do cliente** (`login.php` + `dashboard.php`) dos sistemas vinculados — não só ao portal M2M.

No detalhe do parceiro → secção **White label (F5)**:

1. Marque **White label activo**
2. Defina **nome do produto**, cores, tema (dark/light)
3. Envie o **logo** (PNG/JPG/WebP ≤500 KB) ou cole URL `https://…`
4. Opcional: e-mail de suporte; desligar “Powered by AquaIOT” só se o contrato permitir
5. **Salvar branding** → pré-visualizar **Portal** (`portal-parceiro.php?p=`) ou **Dashboard** (`login.php?p=`)
6. Vincule o(s) `sistema_codigo` do parceiro — o dashboard do cliente aplica a marca ao abrir esse sistema

| Superfície | Estado |
|------------|--------|
| Portal parceiro (`?p=slug`) | ✅ |
| Login cliente (`login.php?p=slug`) | ✅ |
| Dashboard / dashboard nível (por sistema vinculado) | ✅ |

Desactivar o toggle restaura AquaIOT.  
Detalhe: `deploy/pendente/API-PARCEIROS-F5-WHITE-LABEL.md`.

---

## 7. Sandbox vs live

| | Live | Sandbox |
|--|------|---------|
| Key | `aq_live_` | `aq_test_` |
| Equipamentos | vínculos normais | só com flag **sandbox** |
| Ambiente do parceiro | `live` | `sandbox` (restringe tudo a sandbox) |

Não reutilize keys de homolog em produção.

---

## 8. Segurança

- Keys e secrets de webhook: uma vez; depois só revogar/recriar  
- Preferir perfil mínimo necessário  
- Escrita (PATCH) só com perfil Operação  
- Monitorizar 403/5xx nas primeiras 24h após onboarding  

---

## 9. Ligações úteis

| Recurso | URL / ficheiro |
|---------|----------------|
| Guia do parceiro | `docs/API-PARCEIROS-GUIA.md` |
| OpenAPI | `docs/api-v1-openapi.yaml` |
| Exemplos cURL | `docs/api-v1-curl.md` |
| Portal | `/aquaiot-v2/portal-parceiro.php` |
| Cutover prod | `deploy/pendente/API-PARCEIROS-CUTOVER-PROD.md` |

*Admin AquaIOT · API Parceiros*
