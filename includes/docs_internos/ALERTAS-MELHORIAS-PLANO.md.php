<?php defined('AQ_DOC_INTERNO') || (http_response_code(404) && exit); ?>
# Plano de melhorias — alertas, cron e push

Documento vivo para evolução do pipeline sensível (níveis, WAN, dados parados, push). Itens concluídos ficam marcados; novos entram no fim.

## Concluído (baseline + esta leva)

- [x] Corrigir `dados_sem_retorno` com `$url` definida cedo no loop.
- [x] Alinhar endpoint Monitron `/status/{codigo}` e normalizar JSON (`status_sistema` → `nivel_superior` / etc.).
- [x] Extrair `cron_alertas_normaliza_monitron_status` para `lib/MonitronCronHelpers.php` + teste CLI `tests/cron_alertas_normaliza_test.php`.
- [x] Transbordo por EA apenas para hardware Monitron (não MCX com `/config` errado).
- [x] Dados congelados com um só tanque (MCX / superior ou inferior isolado).
- [x] Validação admin: crítico &lt; aviso (`admin_alertas_save`).
- [x] **`monitron_token_cli()`** em `config.php` — mesmo armazenamento que a API web (`aq_config`), sem `die()` no CLI.
- [x] **`cron_alertas.php`**: usar `monitron_token_cli()`, `monitron()` em status/config, `try/finally` no lock após lista de sistemas, tags Web Push estáveis.
- [x] **`PushNotification`**: parâmetro opcional de tag; sanitização e limite 64 caracteres; fallback `aquaiot-{time}`.
- [x] **`coletor_rede.php`**: mesma tag WAN que o cron (`aqt-{codigo}-wan_offline`).

## Em curso / próximas prioridades

1. **Observabilidade**: métrica “token Monitron vazio no cron” + contador de falhas `monitron()` por execução (OpsHeartbeat ou log estruturado).
2. **Testes**: expandir `tests/cron_alertas_normaliza_test.php` com JSON real exportado de homologação (fixture versionado).
3. **Push**: revisar outros módulos (`chamados`, `orcamento`) se devem usar tag estável por tipo de evento.
4. **Duplicidade WAN**: documentar que cron + coletor podem ambos avaliar WAN; cooldown em `aq_alertas_disparados` já mitiga — avaliar consolidar num só processo se necessário.

## Referência rápida

| Ficheiro | Papel |
|----------|--------|
| `cron_alertas.php` | Orquestração principal + push de alertas de sistema |
| `coletor_rede.php` | WAN imediata após métrica |
| `lib/WanOfflineHelper.php` | Minutos offline WAN |
| `lib/PushNotification.php` | VAPID + tag |
| `lib/MonitronCronHelpers.php` | Normalização JSON Monitron para o cron |
| `config.php` | `monitron()`, `monitron_token()`, `monitron_token_cli()` |

**Teste local:** `php tests/cron_alertas_normaliza_test.php`
