// ══════════════════════════════════════════════════════════════════════
// ABA REDE — Monitoramento MikroTik
// ══════════════════════════════════════════════════════════════════════

let _redeDispositivos = [];
let _redeClientes     = [];
let _redeRefreshTimer = null;
let _redeSistemas     = []; // sistemas disponíveis para vincular

// ── Carrega e renderiza todos os dispositivos (aba Rede + card na Visão geral) ─
async function loadRede() {
  const grids = ['redeGrid', 'redeVgGrid'].map(id => document.getElementById(id)).filter(Boolean);
  const loadingHtml = '<div class="empty" style="grid-column:1/-1;padding:1.25rem 0"><span class="spinner"></span> <span style="color:var(--txt3);font-size:.78rem">Carregando rede…</span></div>';
  grids.forEach(g => { g.innerHTML = loadingHtml; });

  const devRes = await api('rede_dispositivos_listar');
  _redeDispositivos = devRes?.dispositivos ?? [];
  _redeSistemas     = []; // carregado sob demanda ao abrir o modal

  const emptyHtmlMain = '<div class="empty" style="grid-column:1/-1;padding:3rem 0">Nenhum dispositivo cadastrado.<br><small style="color:var(--txt3)">Clique em "+ Adicionar dispositivo" para começar.</small></div>';
  const emptyHtmlVg = '<div class="empty" style="padding:1.2rem 0;text-align:center;font-size:.75rem;color:var(--txt3)">Nenhum dispositivo. <button type="button" class="btn btn-outline" style="margin-top:.5rem;padding:.25rem .6rem;font-size:.72rem" onclick="switchTab(\'rede\')">Abrir aba Rede</button></div>';

  if (!_redeDispositivos.length) {
    const main = document.getElementById('redeGrid');
    const vg = document.getElementById('redeVgGrid');
    if (main) main.innerHTML = emptyHtmlMain;
    if (vg) vg.innerHTML = emptyHtmlVg;
    const badge = document.getElementById('sbBadgeRede');
    if (badge) badge.style.display = 'none';
    if (!grids.length && typeof toast === 'function') {
      toast('Área de rede (aba ou card na Visão Geral) não está no DOM — use Personalizar → Resetar padrão e Salvar, ou recarregue a página.', 'err');
    }
    return;
  }

  // Busca status em paralelo apenas para dispositivos ativos
  const statusPromises = _redeDispositivos.map(d =>
    d.ativo ? api('rede_status&dispositivo_id=' + d.id).catch(() => null) : Promise.resolve(null)
  );
  const statusList = await Promise.all(statusPromises);

  // Conta offline para badge no sidebar (apenas ativos)
  const offline = statusList.filter(s => s && s.wan_status === 0).length;
  const badge = document.getElementById('sbBadgeRede');
  if (badge) {
    if (offline > 0) {
      badge.textContent = offline;
      badge.style.display = '';
      badge.style.background = 'var(--red)';
    } else {
      badge.style.display = 'none';
    }
  }

  if (!grids.length) {
    if (typeof toast === 'function') {
      toast('Card «Monitoramento de Rede» não encontrado na página (layout pode ter removido o bloco). Visão Geral → Personalizar → Resetar padrão → Salvar, ou abra a aba Rede.', 'err');
    }
    return;
  }

  grids.forEach((grid, gi) => {
    grid.innerHTML = '';
    _redeDispositivos.forEach((dev, i) => {
      const card = renderRedeCard(dev, statusList[i]);
      grid.appendChild(gi === 0 ? card : card.cloneNode(true));
    });
  });
}

// ── Renderiza card de um dispositivo ─────────────────────────────────
function renderRedeCard(dev, st) {
  const inativo  = !dev.ativo;
  const isUp     = !inativo && st?.wan_status === 1;
  const isDown   = !inativo && st?.wan_status === 0;
  const semDado  = !inativo && (!st || st.wan_status === null);

  const corStatus   = inativo ? 'var(--txt3)' : semDado ? 'var(--txt3)' : isUp ? 'var(--green)' : 'var(--red)';
  const textoStatus = inativo ? 'Inativo' : semDado ? 'Sem dados' : isUp ? 'Online' : 'Offline';
  const dot         = inativo ? '○' : semDado ? '○' : isUp ? '●' : '●';

  const cpu   = st?.cpu_pct       != null ? st.cpu_pct + '%'       : '—';
  const ram   = st?.ram_pct       != null ? st.ram_pct + '%'       : '—';
  const lat   = st?.latencia_ms   != null ? st.latencia_ms + ' ms' : '—';
  const temp  = st?.temperatura   != null ? st.temperatura + ' °C' : '—';
  const rx    = st?.banda_rx_kbps != null ? fmtKbps(st.banda_rx_kbps) : '—';
  const tx    = st?.banda_tx_kbps != null ? fmtKbps(st.banda_tx_kbps) : '—';
  const uptime = st?.uptime_formatado ?? '—';
  const atualiz = st?.ultima_atualizacao ? st.ultima_atualizacao.substring(11,16) : '—';

  const sistemasTags = (dev.sistemas || []).map(s =>
    `<span style="background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:4px;padding:.05rem .4rem;font-size:.65rem;color:var(--cyan)">${esc(s.local_nome)}</span>`
  ).join(' ') || '<span style="color:var(--txt3);font-size:.68rem">Sem sistemas vinculados</span>';

  const d = document.createElement('div');
  d.className = 'panel';
  d.style.cssText = 'padding:1rem 1.1rem;border-left:3px solid ' + corStatus + ';position:relative';
  d.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.75rem">
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.88rem">${esc(dev.nome)}</div>
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.15rem">${esc(dev.ip_vpn)}</div>
        <div style="margin-top:.35rem;display:flex;flex-wrap:wrap;gap:.25rem">${sistemasTags}</div>
      </div>
      <div style="display:flex;align-items:center;gap:.4rem">
        <span style="font-size:.72rem;font-weight:700;color:${corStatus}">${dot} ${textoStatus}</span>
        <button onclick="openModalRede(${dev.id})" style="background:none;border:none;color:var(--txt3);cursor:pointer;font-size:.8rem;padding:.2rem .4rem" title="Editar">✏️</button>
        <button onclick="excluirDispositivo(${dev.id},'${esc(dev.nome)}')" style="background:none;border:none;color:var(--txt3);cursor:pointer;font-size:.8rem;padding:.2rem .4rem" title="Excluir">🗑️</button>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-bottom:.6rem">
      ${redeMetrica('CPU',  cpu,  '#00cfff')}
      ${redeMetrica('RAM',  ram,  '#2473d9')}
      ${redeMetrica('Lat.', lat,  '#ffd600')}
      ${redeMetrica('↓ RX', rx,   '#00e676')}
      ${redeMetrica('↑ TX', tx,   '#00e676')}
      ${redeMetrica('Temp', temp, '#ff8c42')}
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--rim);padding-top:.5rem;margin-top:.25rem">
      <span style="font-size:.68rem;color:var(--txt3)">⏱ Uptime: <strong style="color:var(--txt2)">${uptime}</strong></span>
      <div style="display:flex;align-items:center;gap:.5rem">
        <span style="font-size:.65rem;color:var(--txt3)">Atualizado: ${atualiz}</span>
        <button onclick="testarDispositivo(${dev.id},'${esc(dev.nome)}')"
          style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:6px;color:var(--cyan);font-size:.72rem;padding:.2rem .55rem;cursor:pointer;line-height:1.4">
          🔌 Testar
        </button>
        <button onclick="abrirBackups(${dev.id},'${esc(dev.nome)}')"
          style="background:rgba(100,220,100,.08);border:1px solid rgba(100,220,100,.2);border-radius:6px;color:var(--green);font-size:.72rem;padding:.2rem .55rem;cursor:pointer;line-height:1.4">
          💾 Backup
        </button>
      </div>
    </div>
  `;
  return d;
}

function redeMetrica(lbl, val, cor) {
  return `<div style="background:var(--bg);border-radius:6px;padding:.35rem .5rem;text-align:center">
    <div style="font-size:.6rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.05em">${lbl}</div>
    <div style="font-size:.82rem;font-weight:700;color:${cor};margin-top:.1rem">${val}</div>
  </div>`;
}

function fmtKbps(v) {
  if (v >= 1000) return (v / 1000).toFixed(1) + ' Mbps';
  return Math.round(v) + ' Kbps';
}

// ── Modal cadastro/edição ─────────────────────────────────────────────
async function openModalRede(id) {
  const dev = id ? _redeDispositivos.find(d => d.id == id) : null;
  const vinculados = (dev?.sistemas || []).map(s => +s.sistema_codigo);

  document.getElementById('modalRedeTitulo').textContent = id ? 'Editar Dispositivo' : 'Novo Dispositivo';
  document.getElementById('redeId').value            = id || '';
  document.getElementById('redeNome').value          = dev?.nome || '';
  document.getElementById('redeIpVpn').value         = dev?.ip_vpn || '';
  document.getElementById('redeWanInterface').value  = dev?.wan_interface || 'ether1';
  document.getElementById('redeSnmpCommunity').value = dev?.snmp_community || 'public';
  document.getElementById('redeSnmpPort').value      = dev?.snmp_port || 161;
  document.getElementById('redeAtivo').checked       = dev ? !!+dev.ativo : true;
  document.getElementById('redeRosUser').value       = dev?.routeros_user || '';
  document.getElementById('redeRosPass').value       = '';
  document.getElementById('redeRosPort').value       = dev?.routeros_port || 80;
  document.getElementById('redeRosPassHint').style.display = dev ? 'inline' : 'none';

  // Campos de acesso do cliente
  const obs = dev?.observacao || {};
  document.getElementById('redeAcessoIp').value   = obs.acesso_ip    || '';
  document.getElementById('redeAcessoPorta').value= obs.acesso_porta || '';
  document.getElementById('redeAcessoUser').value = obs.acesso_user  || '';
  document.getElementById('redeAcessoPass').value = obs.acesso_pass  || '';
  document.getElementById('redeIotSsid').value    = obs.iot_ssid     || '';
  document.getElementById('redeIotPass').value    = obs.iot_pass     || '';
  document.getElementById('redeWifiSsid').value   = obs.wifi_ssid    || '';
  document.getElementById('redeWifiPass').value   = obs.wifi_pass    || '';
  document.getElementById('redeObsGeral').value   = obs.obs_geral    || '';
  // Abre o painel se já tiver dados preenchidos
  if (Object.values(obs).some(v => v)) document.getElementById('redeDetalhesAcesso').open = true;

  // Abre o modal imediatamente com loading
  document.getElementById('modalRede').style.display = 'flex';
  const lista = document.getElementById('redeSistemasLista');
  lista.innerHTML = '<span style="color:var(--txt3);font-size:.8rem"><span class="spinner"></span> Carregando...</span>';

  // Busca sistemas disponíveis passando o dispositivo atual para liberar os próprios sistemas dele
  const sisRes = await api('rede_sistemas_listar' + (id ? '&dispositivo_id=' + id : ''));
  const disponiveis = sisRes?.sistemas ?? [];

  // Inclui também os sistemas já vinculados a este dispositivo (garantia caso API não retorne)
  const vinculadosObj = (dev?.sistemas || []).map(s => ({
    sistema_codigo: String(s.sistema_codigo),
    local_nome: s.local_nome || '#' + s.sistema_codigo,
  }));
  const dispCodigos = disponiveis.map(s => +s.sistema_codigo);
  const extras = vinculadosObj.filter(s => !dispCodigos.includes(+s.sistema_codigo));
  const todos = [...disponiveis, ...extras];

  if (!todos.length) {
    lista.innerHTML = '<span style="color:var(--txt3);font-size:.8rem">Nenhum sistema disponível</span>';
  } else {
    lista.innerHTML = todos.map(s => {
      const checked = vinculados.includes(+s.sistema_codigo) ? ' checked' : '';
      return `<label style="display:flex;align-items:center;gap:.75rem;cursor:pointer;padding:.35rem .5rem;border-radius:6px;transition:background .15s" onmouseover="this.style.background='rgba(0,207,255,.06)'" onmouseout="this.style.background=''">
        <input type="checkbox" name="redeSistema" value="${s.sistema_codigo}"${checked} style="flex-shrink:0;width:15px;height:15px;cursor:pointer">
        <span style="display:inline-block;background:rgba(0,207,255,.12);color:var(--cyan);border:1px solid rgba(0,207,255,.25);border-radius:5px;padding:1px 7px;font-size:.68rem;font-weight:700;font-family:monospace;flex-shrink:0">#${s.sistema_codigo}</span>
        <span style="flex:1;font-size:.82rem;color:var(--txt1);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(s.local_nome)}</span>
      </label>`;
    }).join('');
  }
}

function closeModalRede() {
  document.getElementById('modalRede').style.display = 'none';
}

async function salvarDispositivo() {
  const sistemas = [...document.querySelectorAll('input[name="redeSistema"]:checked')]
    .map(el => +el.value);

  const rosPass = document.getElementById('redeRosPass').value;
  const payload = {
    id:             +document.getElementById('redeId').value || 0,
    nome:           document.getElementById('redeNome').value.trim(),
    ip_vpn:         document.getElementById('redeIpVpn').value.trim(),
    wan_interface:  document.getElementById('redeWanInterface').value.trim() || 'ether1',
    snmp_community: document.getElementById('redeSnmpCommunity').value.trim() || 'public',
    snmp_port:      +document.getElementById('redeSnmpPort').value || 161,
    ativo:          document.getElementById('redeAtivo').checked ? 1 : 0,
    routeros_user:  document.getElementById('redeRosUser').value.trim() || null,
    routeros_pass:  rosPass || null,
    routeros_port:  +document.getElementById('redeRosPort').value || 80,
    sistemas,
    observacao: {
      acesso_ip:    document.getElementById('redeAcessoIp').value.trim(),
      acesso_porta: document.getElementById('redeAcessoPorta').value.trim(),
      acesso_user:  document.getElementById('redeAcessoUser').value.trim(),
      acesso_pass:  document.getElementById('redeAcessoPass').value.trim(),
      iot_ssid:     document.getElementById('redeIotSsid').value.trim(),
      iot_pass:     document.getElementById('redeIotPass').value.trim(),
      wifi_ssid:    document.getElementById('redeWifiSsid').value.trim(),
      wifi_pass:    document.getElementById('redeWifiPass').value.trim(),
      obs_geral:    document.getElementById('redeObsGeral').value.trim(),
    },
  };

  if (!payload.nome || !payload.ip_vpn) {
    toast('Preencha nome e IP VPN.', 'error'); return;
  }

  const r = await post('rede_dispositivo_salvar', payload);

  if (r.ok) {
    toast('Dispositivo salvo.', 'success');
    closeModalRede();
    loadRede();
  } else {
    toast(r.error || 'Erro ao salvar.', 'error');
  }
}

async function testarDispositivo(id, nome) {
  // Abre modal de teste
  const modal = document.getElementById('modalRedeTeste');
  modal.style.display = 'flex';
  document.getElementById('redeTesteNome').textContent = nome;
  const body = document.getElementById('redeTesteBody');
  body.innerHTML = '<div style="text-align:center;padding:1.5rem 0"><span class="spinner"></span><div style="margin-top:.75rem;color:var(--txt3);font-size:.82rem">Testando conectividade...</div></div>';

  const r = await api('rede_dispositivo_testar&id=' + id);

  if (r.error && !r.ip_vpn) {
    body.innerHTML = `<div style="color:var(--red);text-align:center;padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const linha = (lbl, val, ok) => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:.45rem 0;border-bottom:1px solid var(--rim)">
      <span style="font-size:.82rem;color:var(--txt2)">${lbl}</span>
      <span style="font-size:.82rem;font-weight:700;color:${ok === true ? 'var(--green)' : ok === false ? 'var(--red)' : 'var(--cyan)'}">${val}</span>
    </div>`;

  const uptimeFmt = r.uptime_fmt ?? '—';
  const latFmt    = r.latencia_ms != null ? r.latencia_ms.toFixed(1) + ' ms' : '—';
  const perdaFmt  = r.perda_pct != null ? r.perda_pct + '%' : '—';
  const cpuFmt    = r.cpu_pct != null ? r.cpu_pct + '%' : '—';
  const ifFmt     = r.wan_if_index != null
    ? `${r.wan_interface} (idx ${r.wan_if_index}) — ${r.wan_status === 1 ? 'UP' : r.wan_status === 0 ? 'DOWN' : '?'}`
    : `${r.wan_interface} — índice não encontrado`;
  const wanOk     = r.wan_status === 1 ? true : r.wan_status === 0 ? false : null;

  body.innerHTML = `
    <div style="padding:.25rem 0">
      ${linha('IP VPN', esc(r.ip_vpn), null)}
      ${linha('Ping', r.ping_ok ? latFmt + (r.perda_pct > 0 ? ` · perda ${perdaFmt}` : '') : 'Sem resposta', r.ping_ok)}
      ${linha('SNMP', r.snmp_ok ? '✓ Respondendo' : '✗ Sem resposta', r.snmp_ok)}
      ${linha('Uptime', uptimeFmt, r.snmp_ok ? true : null)}
      ${linha('CPU', cpuFmt, null)}
      ${linha('Interface WAN', ifFmt, wanOk)}
      ${linha('Tempo de teste', r.duracao_ms + ' ms', null)}
    </div>
    <div style="margin-top:.75rem;padding:.5rem .75rem;border-radius:7px;text-align:center;font-size:.82rem;font-weight:700;background:${r.snmp_ok && r.ping_ok ? 'rgba(0,230,118,.1)' : 'rgba(255,68,68,.1)'};color:${r.snmp_ok && r.ping_ok ? 'var(--green)' : 'var(--red)'}">
      ${r.snmp_ok && r.ping_ok ? '✓ Dispositivo acessível e respondendo' : '✗ Falha na comunicação — verifique VPN e SNMP'}
    </div>`;
}

async function excluirDispositivo(id, nome) {
  if (!confirm(`Excluir "${nome}" e todas as métricas associadas?`)) return;
  const r = await post('rede_dispositivo_excluir', { id });
  if (r.ok) { toast('Dispositivo excluído.', 'success'); loadRede(); }
  else toast(r.error || 'Erro ao excluir.', 'error');
}

// ══ Backup / Restore ══════════════════════════════════════════════════

let _bkpDispositivoId   = 0;
let _bkpDispositivoNome = '';

async function abrirBackups(id, nome) {
  _bkpDispositivoId   = id;
  _bkpDispositivoNome = nome;
  document.getElementById('bkpDispNome').textContent = nome;
  document.getElementById('modalBackups').style.display = 'flex';
  await _carregarBackups();
}

function fecharBackups() {
  document.getElementById('modalBackups').style.display = 'none';
}

async function _carregarBackups() {
  const body = document.getElementById('bkpBody');
  body.innerHTML = '<div style="text-align:center;padding:2rem;color:var(--txt3)"><span class="spinner"></span></div>';

  const r = await api('rede_backup_listar&dispositivo_id=' + _bkpDispositivoId);

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red);padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const bkps = r.backups ?? [];
  if (!bkps.length) {
    body.innerHTML = '<div style="text-align:center;padding:2.5rem;color:var(--txt3)">Nenhum backup criado ainda.<br><small>Clique em "+ Criar backup" para começar.</small></div>';
    return;
  }

  body.innerHTML = bkps.map(b => {
    const tam = b.tamanho_bytes >= 1024
      ? (b.tamanho_bytes / 1024).toFixed(1) + ' KB'
      : b.tamanho_bytes + ' B';
    const data = b.criado_em ? b.criado_em.substring(0, 16) : '—';
    const quem = b.criado_por_nome ? ` · ${esc(b.criado_por_nome)}` : '';
    const obs  = b.observacao ? `<div style="font-size:.72rem;color:var(--txt3);margin-top:.2rem;font-style:italic">${esc(b.observacao)}</div>` : '';
    return `
    <div style="border:1px solid var(--rim);border-radius:8px;padding:.75rem 1rem;margin-bottom:.6rem;background:var(--bg3)">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem">
        <div style="flex:1;min-width:0">
          <div style="font-size:.82rem;font-weight:600;color:var(--txt1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(b.nome)}">${esc(b.nome)}</div>
          <div style="font-size:.72rem;color:var(--txt3);margin-top:.15rem">${data}${quem} · ${tam}${b.ros_version ? ' · ROS ' + esc(b.ros_version) : ''}</div>
          ${obs}
        </div>
        <div style="display:flex;gap:.35rem;flex-shrink:0">
          <button onclick="verBackup(${b.id},'${esc(b.nome)}')" style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:5px;color:var(--cyan);font-size:.7rem;padding:.2rem .5rem;cursor:pointer">🔍 Ver</button>
          <button onclick="restaurarBackupModal(${b.id},'${esc(b.nome)}')" style="background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:5px;color:#ffd600;font-size:.7rem;padding:.2rem .5rem;cursor:pointer">♻️ Restaurar</button>
          <button onclick="excluirBackupRede(${b.id})" style="background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.2);border-radius:5px;color:var(--red);font-size:.7rem;padding:.2rem .5rem;cursor:pointer">🗑️</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

async function criarBackup() {
  const btn = document.getElementById('btnCriarBackup');
  btn.disabled = true;
  btn.textContent = '⏳ Aguarde...';

  const r = await post('rede_backup_criar', { id: _bkpDispositivoId });

  btn.disabled = false;
  btn.textContent = '+ Criar backup';

  if (r.ok) {
    let msg = `Backup "${r.nome}" criado com sucesso.`;
    if (r.aviso) msg += '\n⚠️ ' + r.aviso;
    toast(msg, 'success');
    await _carregarBackups();
  } else {
    toast(r.error || 'Erro ao criar backup.', 'error');
  }
}

async function verBackup(id, nome) {
  const modal  = document.getElementById('modalBkpDetalhe');
  const titulo = document.getElementById('bkpDetalheTitulo');
  const body   = document.getElementById('bkpDetalheBody');

  titulo.textContent = '🔍 ' + nome;
  body.innerHTML = '<div style="text-align:center;padding:2rem"><span class="spinner"></span></div>';
  modal.style.display = 'flex';

  const r = await api('rede_backup_ver&id=' + id);

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red)">${esc(r.error)}</div>`;
    return;
  }

  const recursos = r.conteudo?.recursos ?? {};
  const erros    = r.conteudo?.erros    ?? {};
  const versao   = r.conteudo?.versao_ros ?? r.ros_version ?? '—';
  const hostname = r.conteudo?.hostname ?? '—';

  const resumo = `
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-bottom:1rem">
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">RouterOS</div>
        <div style="font-weight:700;font-size:.82rem">${esc(versao)}</div>
      </div>
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">Hostname</div>
        <div style="font-weight:700;font-size:.82rem">${esc(hostname)}</div>
      </div>
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">Data</div>
        <div style="font-weight:700;font-size:.82rem">${r.criado_em ? r.criado_em.substring(0,16) : '—'}</div>
      </div>
    </div>`;

  const secKeys = Object.keys(recursos);
  const secList = secKeys.map(k => {
    const val = recursos[k];
    const count = Array.isArray(val) ? val.length + ' itens' : 'OK';
    return `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(k)}</span>
      <span style="color:var(--green);font-size:.78rem">✓ ${count}</span>
    </div>`;
  }).join('');

  const errList = Object.entries(erros).map(([k, v]) =>
    `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(k)}</span>
      <span style="color:var(--red);font-size:.78rem">✗ ${esc(String(v))}</span>
    </div>`
  ).join('');

  body.innerHTML = resumo +
    `<div style="font-size:.75rem;font-weight:700;color:var(--txt3);margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.06em">Recursos coletados</div>` +
    (secList || '<div style="color:var(--txt3);font-size:.8rem">Nenhum recurso</div>') +
    (errList ? `<div style="font-size:.75rem;font-weight:700;color:var(--txt3);margin:1rem 0 .35rem;text-transform:uppercase;letter-spacing:.06em">Recursos com falha</div>${errList}` : '');
}

async function restaurarBackupModal(bkpId, nome) {
  const secoesPermitidas = [
    { id: 'ip_dns',     label: 'DNS',        desc: 'Servidores DNS e configurações' },
    { id: 'snmp',       label: 'SNMP',       desc: 'Configurações SNMP' },
    { id: 'ntp_client', label: 'NTP',        desc: 'Servidor de horário' },
    { id: 'ip_routes',  label: 'Rotas',      desc: 'Rotas estáticas (cuidado!)' },
    { id: 'scheduler',  label: 'Scheduler',  desc: 'Tarefas agendadas' },
  ];

  const checks = secoesPermitidas.map(s =>
    `<label style="display:flex;align-items:flex-start;gap:.6rem;padding:.35rem 0;cursor:pointer;border-bottom:1px solid var(--rim)">
      <input type="checkbox" name="bkpRestSecao" value="${s.id}" style="margin-top:.2rem">
      <div>
        <div style="font-size:.82rem;font-weight:600">${s.label}</div>
        <div style="font-size:.72rem;color:var(--txt3)">${s.desc}</div>
      </div>
    </label>`
  ).join('');

  const modal  = document.getElementById('modalBkpDetalhe');
  const titulo = document.getElementById('bkpDetalheTitulo');
  const body   = document.getElementById('bkpDetalheBody');

  titulo.textContent = '♻️ Restaurar: ' + nome;
  modal.style.display = 'flex';

  body.innerHTML = `
    <div style="margin-bottom:.75rem;padding:.6rem .8rem;background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:7px;font-size:.8rem;color:#ffd600">
      ⚠️ A restauração sobrescreve as configurações atuais do dispositivo. Use apenas se necessário.
    </div>
    <div style="font-size:.8rem;font-weight:600;margin-bottom:.5rem">Selecione as seções a restaurar:</div>
    ${checks}
    <div style="margin-top:1rem;display:flex;gap:.6rem;justify-content:flex-end">
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" class="btn btn-outline" style="font-size:.8rem">Cancelar</button>
      <button onclick="executarRestore(${bkpId})" class="btn btn-primary" style="font-size:.8rem">♻️ Restaurar selecionados</button>
    </div>`;
}

async function executarRestore(bkpId) {
  const secoes = [...document.querySelectorAll('input[name="bkpRestSecao"]:checked')].map(el => el.value);
  if (!secoes.length) { toast('Selecione ao menos uma seção.', 'error'); return; }

  if (!confirm(`Confirmar restauração de ${secoes.length} seção(ões) no dispositivo?\nEsta ação sobrescreve a configuração atual.`)) return;

  const body = document.getElementById('bkpDetalheBody');
  body.innerHTML = '<div style="text-align:center;padding:2rem"><span class="spinner"></span><div style="margin-top:.75rem;color:var(--txt3)">Aplicando configurações...</div></div>';

  const r = await post('rede_backup_restaurar', { backup_id: bkpId, secoes });

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red);padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const linhas = Object.entries(r.resultado ?? {}).map(([sec, res]) => {
    const ok  = res.status === 'ok';
    const cor = ok ? 'var(--green)' : res.status === 'skip' ? 'var(--txt3)' : 'var(--red)';
    const det = res.aplicado ?? res.inseridos != null ? `(${res.aplicado ?? res.inseridos + ' inseridos'})` : res.motivo ?? '';
    return `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(sec)}</span>
      <span style="color:${cor};font-size:.78rem">${ok ? '✓' : res.status === 'skip' ? '—' : '✗'} ${esc(String(det))}</span>
    </div>`;
  }).join('');

  body.innerHTML = `
    <div style="font-size:.82rem;font-weight:700;color:var(--green);margin-bottom:.75rem">✓ Restauração concluída</div>
    ${linhas}
    <div style="margin-top:1rem;text-align:right">
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" class="btn btn-outline" style="font-size:.8rem">Fechar</button>
    </div>`;
  toast('Configurações aplicadas ao dispositivo.', 'success');
}

async function excluirBackupRede(id) {
  if (!confirm('Excluir este backup permanentemente?')) return;
  const r = await post('rede_backup_excluir', { id });
  if (r.ok) {
    toast('Backup excluído.', 'success');
    await _carregarBackups();
  } else {
    toast(r.error || 'Erro ao excluir backup.', 'error');
  }
}

// ── Inicializa ao abrir a aba + auto-refresh a cada 60s ──────────────
(function() {
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'rede') {
      loadRede();
      clearInterval(_redeRefreshTimer);
      _redeRefreshTimer = setInterval(loadRede, 60000);
    } else {
      clearInterval(_redeRefreshTimer);
      if (n === 'visaogeral') {
        loadRede().catch(() => {});
      }
    }
  };
})();

// Fecha modais clicando fora
document.getElementById('modalRede').addEventListener('click', function(e) {
  if (e.target === this) closeModalRede();
});
document.getElementById('modalBackups').addEventListener('click', function(e) {
  if (e.target === this) fecharBackups();
});
document.getElementById('modalBkpDetalhe').addEventListener('click', function(e) {
  if (e.target === this) this.style.display = 'none';
});
