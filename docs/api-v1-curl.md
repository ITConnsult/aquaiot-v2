# Partner API v1 — exemplos cURL

Guias completos:

- **Docs interactivas (Authorize + Try it out):** [index.html](./) → `/aquaiot-v2/docs/`
- **Parceiro (integrador):** [`API-PARCEIROS-GUIA.md`](API-PARCEIROS-GUIA.md)
- **Admin AquaIOT:** guia interno no painel admin (aba API Parceiros → Guia admin)
- OpenAPI: [`api-v1-openapi.yaml`](api-v1-openapi.yaml)

## Bases

```bash
# Produção
export BASE='https://aquaiot.com.br/aquaiot-v2/api/v1'

# Homolog
# export BASE='https://hmlg.aquaiot.com.br/aquaiot-v2/api/v1'

export KEY='aq_live_…'   # gerada no admin API Parceiros
```

URL “bonita” (Nginx `try_files`): `$BASE/me`  
Fallback sem rewrite: `$BASE/index.php?route=/me`

## Exemplos

```bash
# Identidade
curl -sS -H "Authorization: Bearer $KEY" "$BASE/me" | jq .

# Equipamentos autorizados
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems" | jq .

# Status / nível / alertas / autonomia
CODIGO=451
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/status" | jq .
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/nivel" | jq .
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/alertas" | jq .
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/autonomia" | jq .

# Config (thresholds patchable)
curl -sS -H "Authorization: Bearer $KEY" "$BASE/systems/$CODIGO/config" | jq .
curl -sS -X PATCH -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"nivel_sup_warn":30,"nivel_sup_crit":15}' \
  "$BASE/systems/$CODIGO/config" | jq .
```

### Webhooks

Requer perfil com acção `webhooks_manage` (monitoramento/operação).

```bash
curl -sS -H "Authorization: Bearer $KEY" "$BASE/webhooks" | jq .

curl -sS -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"url":"https://parceiro.exemplo/hooks/aquaiot","eventos":["alert.disparado","system.offline"]}' \
  "$BASE/webhooks" | jq .
# → secret mostrado UMA vez

curl -sS -X DELETE -H "Authorization: Bearer $KEY" \
  "$BASE/webhooks/123" | jq .
```

Header na entrega outbound: `X-AquaIOT-Signature: sha256=<hmac_sha256(body, secret)>`.

Smoke: `bash deploy/scripts/smoke-partner-api.sh`
