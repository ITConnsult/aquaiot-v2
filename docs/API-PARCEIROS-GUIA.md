# AquaIOT Partner API v1 — Guia do integrador

Documentação para **parceiros/integradores** consumirem a API M2M da AquaIOT.

**Base URL (produção):** `https://aquaiot.com.br/aquaiot-v2/api/v1`  
**Base URL (homolog):** `https://hmlg.aquaiot.com.br/aquaiot-v2/api/v1`  
**Docs interactivas (Authorize + Try it out):** [https://aquaiot.com.br/aquaiot-v2/docs/](https://aquaiot.com.br/aquaiot-v2/docs/) · atalho [`/documentation`](https://aquaiot.com.br/aquaiot-v2/documentation.php)  
**OpenAPI:** [`api-v1-openapi.yaml`](api-v1-openapi.yaml)  
**Portal parceiro:** `https://aquaiot.com.br/aquaiot-v2/portal-parceiro.php`

> Na página de docs: use o botão **Guia do integrador** (abre este texto em modal) e **Authorize** → cole `aq_live_…` → **Try it out** (mesmo fluxo da [documentação Monitron](https://clientapi.monitron.tron-ce.com.br/documentation/)).

---

## 1. Autenticação

Cada pedido deve incluir a API key:

> As **acções** permitidas (quais endpoints pode chamar) vêm do **perfil** configurado pela AquaIOT. Confira em `GET /me` → `acoes`. Sem a acção correspondente → HTTP **403**.

```http
Authorization: Bearer aq_live_xxxxxxxx
```

Alternativa:

```http
X-API-Key: aq_live_xxxxxxxx
```

| Prefixo | Ambiente |
|---------|----------|
| `aq_live_` | Produção (live) |
| `aq_test_` | Sandbox — só equipamentos marcados sandbox |

A key é mostrada **uma única vez** na criação (admin AquaIOT ou portal). Guarde em cofre/secret manager. Se perder, peça revogação e nova key.

---

## 2. Formato geral

- Respostas: JSON UTF-8  
- Datas em ISO 8601 quando aplicável  
- Header de correlação: `X-Request-Id` / campo `request_id` no JSON  

### Erro padrão

```json
{
  "error": {
    "code": "FORBIDDEN_SYSTEM",
    "message": "Equipamento não autorizado para este parceiro",
    "request_id": "req_abc123"
  }
}
```

| HTTP | Significado típico |
|------|--------------------|
| 401 | Key em falta, inválida, revogada ou expirada |
| 403 | Equipamento ou acção não permitida |
| 404 | Rota desconhecida |
| 405 | Método HTTP incorrecto |
| 429 | Rate limit |
| 502 | Falha upstream (ex.: telemetria Monitron) |

---

## 3. Quick start

```bash
export BASE='https://aquaiot.com.br/aquaiot-v2/api/v1'
export KEY='aq_live_…'

# Quem sou eu + acções permitidas
curl -sS -H "Authorization: Bearer $KEY" "$BASE/me" | jq .

# Equipamentos que posso ver
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems" | jq .

# Telemetria de um equipamento (use um codigo da lista acima)
CODIGO=451
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/status" | jq .
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/nivel" | jq .
```

Só consegue aceder a `sistema_codigo` **explicitamente vinculados** ao seu parceiro pela AquaIOT.

---

## 4. Endpoints

### Identidade e catálogo

| Método | Path | Descrição |
|--------|------|-----------|
| GET | `/me` | Parceiro, key, acções permitidas, limites |
| GET | `/systems` | Lista equipamentos autorizados |
| GET | `/systems/{codigo}` | Metadados do equipamento |

### Telemetria (leitura)

Requer a acção correspondente no perfil (ver `/me` → `acoes`).

| Método | Path | Acção |
|--------|------|-------|
| GET | `/systems/{codigo}/status` | `status` |
| GET | `/systems/{codigo}/nivel` | `nivel` |
| GET | `/systems/{codigo}/consumo` | `consumo` — query opcional `?tipo=sup\|inf` |
| GET | `/systems/{codigo}/eventos` | `eventos` |
| GET | `/systems/{codigo}/dashboard` | `dashboard` |
| GET | `/systems/{codigo}/alertas` | `alertas_get` |
| GET | `/systems/{codigo}/autonomia` | `autonomia_get` |

### Configuração

| Método | Path | Acção | Notas |
|--------|------|-------|-------|
| GET | `/systems/{codigo}/config` | `sistema_config` | Thresholds/autonomia/WAN |
| PATCH | `/systems/{codigo}/config` | `sistema_config_patch` | Subset seguro (abaixo) |
| GET | `/systems/{codigo}/io-config` | `io_config_get` | Labels I/O (leitura) |

**PATCH permitido** (apenas estes campos):

```json
{
  "nivel_sup_warn": 30,
  "nivel_sup_crit": 15,
  "nivel_inf_warn": 30,
  "nivel_inf_crit": 15,
  "capacidade_m3_sup": 50,
  "capacidade_m3_inf": 20,
  "consumo_diario_m3": 12,
  "autonomia_aviso_h": 12,
  "autonomia_critico_h": 6,
  "wan_offline_ativo": 1,
  "wan_offline_duration_min": 10
}
```

Regras: `nivel_*_crit` deve ser **menor** que `nivel_*_warn`.  
Não há escrita directa em Monitron/hardware via esta API.

```bash
curl -sS -X PATCH -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"nivel_sup_warn":30,"nivel_sup_crit":15}' \
  "$BASE/systems/$CODIGO/config"
```

### Webhooks (outbound)

Requer acção `webhooks_manage`.

| Método | Path | Descrição |
|--------|------|-----------|
| GET | `/webhooks` | Listar subscrições |
| POST | `/webhooks` | Criar (devolve `secret` **uma vez**) |
| DELETE | `/webhooks/{id}` | Remover |

```bash
curl -sS -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"url":"https://seu-servidor.com/hooks/aquaiot","eventos":["alert.disparado","system.offline"]}' \
  "$BASE/webhooks"
```

**Eventos:**

| Evento | Quando |
|--------|--------|
| `alert.disparado` | Alerta registado no sistema |
| `alert.resolvido` | (reservado) |
| `system.offline` | Ex.: WAN offline |
| `system.online` | (reservado) |
| `nivel.critico` | Alerta de nível crítico/ultrapassagem |

**Entrega:** `POST` JSON na sua URL com headers:

```http
Content-Type: application/json
X-AquaIOT-Signature: sha256=<hmac_sha256(corpo_raw, secret)>
X-AquaIOT-Event: alert.disparado
X-AquaIOT-Delivery-Attempt: 1
```

Exemplo de payload:

```json
{
  "event": "alert.disparado",
  "occurred_at": "2026-07-23T21:00:00+00:00",
  "sistema_codigo": 451,
  "data": {
    "tipo": "sup_critico",
    "valor": 12.5,
    "notificados": 3
  }
}
```

Validação da assinatura (PHP):

```php
$raw = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $raw, $webhookSecret);
$got = $_SERVER['HTTP_X_AQUAIOT_SIGNATURE'] ?? '';
if (!hash_equals($expected, $got)) {
    http_response_code(401);
    exit;
}
```

Responda **2xx** em poucos segundos. Falhas: até 3 tentativas com backoff.

A URL do webhook deve ser **HTTPS**.

---

## 5. Rate limit

Limites por key e por parceiro (ver `/me` → `limits`).  
Em excesso: HTTP **429**. Evite polling agressivo (sugestão: status/nível ≥ 30–60 s por equipamento).

---

## 6. Sandbox

1. Peça key `aq_test_…` e equipamentos marcados `sandbox`  
2. Parceiro em ambiente `sandbox` só vê equipamentos sandbox  
3. Use homolog ou dados de teste — não misture keys live/test

---

## 7. CORS (browser)

Por defeito a API é **server-to-server**.  
Se precisar chamar do browser, a AquaIOT regista a sua origem `https://…` no CORS do parceiro.

---

## 8. Boas práticas

1. Guardar a API key e o secret do webhook fora do código-fonte  
2. Tratar 401/403/429 com backoff  
3. Usar `request_id` nos tickets de suporte  
4. Não assumir equipamentos fora de `/systems`  
5. Preferir webhooks a polling contínuo para alertas  

---

## 9. Suporte

Contacto comercial/técnico AquaIOT.  
Indique: `request_id`, horário UTC, `sistema_codigo`, path e HTTP status.

*API v1 · AquaIOT*
