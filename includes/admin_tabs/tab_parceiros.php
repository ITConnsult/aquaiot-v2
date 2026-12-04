<div class="tab-content" id="tab-parceiros">
  <div class="page-header">
    <div>
      <div class="page-title">API Parceiros</div>
      <div class="page-sub">Integradores M2M · equipamentos · API keys · auditoria</div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroAbrirGuiaAdmin()" title="Como usar esta aba">📘 Guia admin</button>
      <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroAbrirGuiaIntegrador()" title="Guia para entregar ao parceiro">📗 Guia integrador</button>
      <a class="btn btn-secondary btn-sm" href="docs/" target="_blank" rel="noopener">Docs API</a>
      <a class="btn btn-secondary btn-sm" href="portal-parceiro.php" target="_blank" rel="noopener">Portal</a>
      <button class="btn btn-secondary" type="button" onclick="parceiroLoadList()">↺ Atualizar</button>
      <button class="btn btn-primary" type="button" onclick="parceiroNovo()">＋ Novo parceiro</button>
    </div>
  </div>

  <div id="parceiroStatsBar" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:.55rem;margin-bottom:1rem">
    <div class="card" style="padding:.65rem .75rem"><div style="font-size:.62rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.04em">Req 24h</div><div id="parceiroStatTotal" style="font-size:1.15rem;font-weight:700;margin-top:.15rem">—</div></div>
    <div class="card" style="padding:.65rem .75rem"><div style="font-size:.62rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.04em">HTTP 403</div><div id="parceiroStat403" style="font-size:1.15rem;font-weight:700;margin-top:.15rem;color:var(--amber)">—</div></div>
    <div class="card" style="padding:.65rem .75rem"><div style="font-size:.62rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.04em">HTTP 5xx</div><div id="parceiroStat5xx" style="font-size:1.15rem;font-weight:700;margin-top:.15rem;color:var(--red)">—</div></div>
    <div class="card" style="padding:.65rem .75rem"><div style="font-size:.62rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.04em">Lat. média</div><div id="parceiroStatLat" style="font-size:1.15rem;font-weight:700;margin-top:.15rem">—</div></div>
    <div class="card" style="padding:.65rem .75rem"><div style="font-size:.62rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.04em">WH falhas</div><div id="parceiroStatWh" style="font-size:1.15rem;font-weight:700;margin-top:.15rem">—</div></div>
  </div>
  <div id="parceiroStatsPaths" style="font-size:.7rem;color:var(--txt2);margin:-.35rem 0 1rem;min-height:1.2em"></div>

  <div style="display:grid;grid-template-columns:minmax(260px,340px) minmax(0,1fr);gap:1rem;align-items:start">
    <div class="card" style="padding:.85rem">
      <div style="font-size:.75rem;font-weight:700;color:var(--txt2);margin-bottom:.6rem">Parceiros</div>
      <div id="parceiroLista" style="display:flex;flex-direction:column;gap:.4rem;max-height:70vh;overflow:auto">
        <div class="empty" style="padding:1rem 0">Carregando…</div>
      </div>
    </div>

    <div class="card" id="parceiroDetalhe" style="padding:1rem 1.15rem;display:none">
      <input type="hidden" id="parceiroId" value="0">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;margin-bottom:.85rem;flex-wrap:wrap">
        <div>
          <div style="font-size:.95rem;font-weight:700" id="parceiroTitulo">Parceiro</div>
          <div id="parceiroSub" style="font-size:.72rem;color:var(--txt3);margin-top:.2rem"></div>
        </div>
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroFechar()">Fechar</button>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.55rem">
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Slug</label>
          <input id="parceiroSlug" class="form-control" style="margin-top:.2rem" placeholder="integra-xyz">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Nome</label>
          <input id="parceiroNome" class="form-control" style="margin-top:.2rem">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">E-mail contacto</label>
          <input id="parceiroEmail" type="email" class="form-control" style="margin-top:.2rem">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Ambiente</label>
          <select id="parceiroAmbiente" class="form-control" style="margin-top:.2rem">
            <option value="live">live</option>
            <option value="sandbox">sandbox</option>
          </select>
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Perfil de ações</label>
          <select id="parceiroPerfil" class="form-control" style="margin-top:.2rem"></select>
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Rate limit (req/min)</label>
          <input id="parceiroRpm" type="number" min="10" class="form-control" style="margin-top:.2rem" value="600">
        </div>
        <div style="grid-column:1/-1">
          <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;cursor:pointer">
            <input type="checkbox" id="parceiroAtivo" checked> Activo
          </label>
        </div>
        <div style="grid-column:1/-1">
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Observações</label>
          <textarea id="parceiroObs" rows="2" class="form-control" style="margin-top:.2rem"></textarea>
        </div>
      </div>
      <div style="margin-top:.85rem;display:flex;gap:.5rem;flex-wrap:wrap">
        <button class="btn btn-primary" type="button" onclick="parceiroSalvar()">Salvar</button>
      </div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="font-size:.78rem;font-weight:700;color:var(--txt2);margin-bottom:.5rem">Equipamentos vinculados</div>
      <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.55rem">
        <input id="parceiroSysCodigo" type="number" class="form-control" placeholder="sistema_codigo" style="max-width:140px">
        <input id="parceiroSysAlias" class="form-control" placeholder="alias opcional" style="max-width:160px">
        <label style="display:flex;align-items:center;gap:.3rem;font-size:.72rem"><input type="checkbox" id="parceiroSysSandbox"> sandbox</label>
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroVincularSistema()">Vincular</button>
      </div>
      <div id="parceiroSysLista" style="font-size:.78rem"></div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--txt2)">API Keys</div>
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroCriarKey()">＋ Gerar key</button>
      </div>
      <div id="parceiroKeyNova" style="display:none;margin-bottom:.65rem;padding:.65rem;border:1px solid rgba(0,212,126,.35);background:rgba(0,212,126,.08);border-radius:8px;font-size:.78rem">
        <div style="font-weight:600;margin-bottom:.35rem">Guarde agora — não será mostrada outra vez:</div>
        <code id="parceiroKeyPlain" style="word-break:break-all;user-select:all"></code>
        <button class="btn btn-sm" type="button" style="margin-top:.4rem" onclick="parceiroCopiarKey()">Copiar</button>
      </div>
      <div id="parceiroKeyLista" style="font-size:.78rem"></div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--txt2)">Últimos pedidos API</div>
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroLoadLogs()">↺</button>
      </div>
      <div id="parceiroLogLista" style="font-size:.7rem;max-height:220px;overflow:auto;color:var(--txt2)"></div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--txt2)">Webhooks outbound</div>
        <div style="display:flex;gap:.35rem;flex-wrap:wrap">
          <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroWebhookTeste()">Testar</button>
          <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroWebhookCriar()">＋ Webhook</button>
        </div>
      </div>
      <div id="parceiroWhNova" style="display:none;margin-bottom:.65rem;padding:.65rem;border:1px solid rgba(0,212,126,.35);background:rgba(0,40,28,.92);border-radius:8px;font-size:.78rem">
        <div style="font-weight:600;margin-bottom:.35rem">Secret HMAC (guarde agora):</div>
        <code id="parceiroWhSecret" style="word-break:break-all;user-select:all"></code>
      </div>
      <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.55rem">
        <input id="parceiroWhUrl" class="form-control" placeholder="https://parceiro.exemplo/hooks/aquaiot" style="flex:1;min-width:220px">
        <label style="font-size:.68rem;color:var(--txt2);display:flex;align-items:center;gap:.25rem"><input type="checkbox" id="parceiroWhEvAlert" checked> alert.disparado</label>
        <label style="font-size:.68rem;color:var(--txt2);display:flex;align-items:center;gap:.25rem"><input type="checkbox" id="parceiroWhEvOff"> system.offline</label>
        <label style="font-size:.68rem;color:var(--txt2);display:flex;align-items:center;gap:.25rem"><input type="checkbox" id="parceiroWhEvNivel"> nivel.critico</label>
      </div>
      <div id="parceiroWhLista" style="font-size:.78rem"></div>
      <div style="font-size:.68rem;color:var(--txt3);margin:.45rem 0 .25rem">Últimas entregas</div>
      <div id="parceiroWhEntregas" style="font-size:.7rem;max-height:160px;overflow:auto;color:var(--txt2)"></div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--txt2)">Utilizadores portal</div>
        <a class="btn btn-secondary btn-sm" href="portal-parceiro.php" target="_blank" rel="noopener">Abrir portal</a>
      </div>
      <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.55rem">
        <input id="parceiroUserNome" class="form-control" placeholder="Nome" style="max-width:140px">
        <input id="parceiroUserEmail" type="email" class="form-control" placeholder="email@parceiro.com" style="max-width:180px">
        <input id="parceiroUserSenha" type="password" class="form-control" placeholder="senha ≥8" style="max-width:120px">
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroUsuarioCriar()">＋ Utilizador</button>
      </div>
      <div id="parceiroUserLista" style="font-size:.78rem"></div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--txt2)">White label (F5)</div>
        <div style="display:flex;gap:.35rem;flex-wrap:wrap">
          <a class="btn btn-secondary btn-sm" id="parceiroBrandPreview" href="#" target="_blank" rel="noopener" title="Portal parceiro">Portal</a>
          <a class="btn btn-secondary btn-sm" id="parceiroBrandPreviewDash" href="#" target="_blank" rel="noopener" title="Login dashboard">Dashboard</a>
          <button class="btn btn-primary btn-sm" type="button" onclick="parceiroBrandingSalvar()">Salvar branding</button>
        </div>
      </div>
      <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;cursor:pointer;margin-bottom:.55rem">
        <input type="checkbox" id="parceiroBrandAtivo"> White label activo
      </label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-bottom:.55rem">
        <div style="grid-column:1/-1">
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Nome do produto</label>
          <input id="parceiroBrandNome" class="form-control" style="margin-top:.2rem" placeholder="ex.: Integra Água API">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Cor primária</label>
          <input id="parceiroBrandPrimaria" type="color" class="form-control" style="margin-top:.2rem;height:38px;padding:.2rem" value="#00b4ff">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Cor secundária</label>
          <input id="parceiroBrandSecundaria" type="color" class="form-control" style="margin-top:.2rem;height:38px;padding:.2rem" value="#005fa3">
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Tema</label>
          <select id="parceiroBrandTema" class="form-control" style="margin-top:.2rem">
            <option value="dark">dark</option>
            <option value="light">light</option>
          </select>
        </div>
        <div>
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">E-mail suporte</label>
          <input id="parceiroBrandSupportEmail" type="email" class="form-control" style="margin-top:.2rem" placeholder="suporte@parceiro.com">
        </div>
        <div style="grid-column:1/-1">
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">URL do logo (https) — opcional se fizer upload</label>
          <input id="parceiroBrandLogoUrl" class="form-control" style="margin-top:.2rem" placeholder="https://… ou deixe vazio após upload">
        </div>
        <div style="grid-column:1/-1">
          <label style="font-size:.68rem;font-weight:600;color:var(--txt2)">Upload logo (PNG/JPG/WebP ≤500 KB)</label>
          <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-top:.2rem;align-items:center">
            <input id="parceiroBrandLogoFile" type="file" accept="image/png,image/jpeg,image/webp" class="form-control" style="flex:1;min-width:180px">
            <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroBrandingUpload()">Enviar logo</button>
          </div>
          <div id="parceiroBrandLogoPreview" style="margin-top:.45rem;min-height:28px"></div>
        </div>
        <div style="grid-column:1/-1">
          <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;cursor:pointer">
            <input type="checkbox" id="parceiroBrandPowered" checked> Mostrar “Powered by AquaIOT”
          </label>
        </div>
      </div>
      <p style="font-size:.68rem;color:var(--txt3);margin:0 0 .25rem">Login branded: <code>portal-parceiro.php?p={slug}</code></p>

      <hr style="border:none;border-top:1px solid var(--rim);margin:1.1rem 0">

      <div style="font-size:.78rem;font-weight:700;color:var(--txt2);margin-bottom:.5rem">CORS (origens browser)</div>
      <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.55rem">
        <input id="parceiroCorsOrigem" class="form-control" placeholder="https://app.parceiro.com.br" style="flex:1;min-width:220px">
        <button class="btn btn-secondary btn-sm" type="button" onclick="parceiroCorsSalvar()">＋ Origem</button>
      </div>
      <div id="parceiroCorsLista" style="font-size:.78rem"></div>
    </div>
  </div>
</div>
