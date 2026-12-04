/**
 * Admin — API Parceiros (F1)
 * Depende de: api(), post(), toast(), esc()
 */
'use strict';

let _parceirosCache = [];
let _parceiroPerfis = [];
let _parceiroAtual = null;

async function parceiroLoadStats(parceiroId) {
  const q = parceiroId ? ('&parceiro_id=' + parceiroId) : '';
  const d = await api('admin_parceiro_stats&hours=24' + q);
  const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  if (d.error || !d.stats) {
    set('parceiroStatTotal', '—');
    set('parceiroStat403', '—');
    set('parceiroStat5xx', '—');
    set('parceiroStatLat', '—');
    set('parceiroStatWh', '—');
    return;
  }
  const s = d.stats;
  set('parceiroStatTotal', String(s.total ?? 0));
  set('parceiroStat403', String(s.http_403 ?? 0));
  set('parceiroStat5xx', String(s.http_5xx ?? 0));
  set('parceiroStatLat', s.latencia_avg_ms != null ? (s.latencia_avg_ms + ' ms') : '—');
  set('parceiroStatWh', String(s.webhook_falhas ?? 0));
  const paths = document.getElementById('parceiroStatsPaths');
  if (paths) {
    const top = (s.by_path || []).slice(0, 5);
    paths.innerHTML = top.length
      ? ('Top paths: ' + top.map((p) => `<code>${esc(p.path)}</code> (${p.n}${Number(p.n403) ? ', <span style="color:var(--amber)">' + p.n403 + '×403</span>' : ''})`).join(' · '))
      : '';
  }
}

async function parceiroLoadList() {
  const el = document.getElementById('parceiroLista');
  if (!el) return;
  el.innerHTML = '<div class="empty" style="padding:1rem 0"><span class="spinner"></span></div>';
  parceiroLoadStats(_parceiroAtual ? _parceiroAtual.id : 0);
  const d = await api('admin_parceiro_listar');
  if (d.error) {
    el.innerHTML = `<div class="empty">${esc(d.error)}</div>`;
    return;
  }
  _parceirosCache = d.parceiros || [];
  _parceiroPerfis = d.perfis || [];
  const sel = document.getElementById('parceiroPerfil');
  if (sel) {
    sel.innerHTML = '<option value="">— Leitura básica (default) —</option>'
      + _parceiroPerfis.map((p) => `<option value="${p.id}">${esc(p.nome)} (${esc(p.slug)})</option>`).join('');
  }
  if (!_parceirosCache.length) {
    el.innerHTML = '<div class="empty" style="padding:1rem 0">Nenhum parceiro</div>';
    return;
  }
  el.innerHTML = _parceirosCache.map((p) => {
    const ativo = Number(p.ativo) === 1;
    const active = _parceiroAtual && Number(_parceiroAtual.id) === Number(p.id) ? ' is-active' : '';
    return `<button type="button" class="parceiro-row${active}" onclick="parceiroAbrir(${p.id})">
      <div style="font-size:.8rem;font-weight:600">${esc(p.nome)}</div>
      <div style="font-size:.65rem;color:var(--txt3);margin-top:.15rem">${esc(p.slug)} · ${esc(p.ambiente)} · ${ativo ? 'activo' : 'inactivo'} · ${p.n_sistemas || 0} eq. · ${p.n_keys || 0} keys</div>
    </button>`;
  }).join('');
}

function parceiroNovo() {
  _parceiroAtual = null;
  document.getElementById('parceiroId').value = '0';
  document.getElementById('parceiroTitulo').textContent = 'Novo parceiro';
  document.getElementById('parceiroSub').textContent = '';
  document.getElementById('parceiroSlug').value = '';
  document.getElementById('parceiroNome').value = '';
  document.getElementById('parceiroEmail').value = '';
  document.getElementById('parceiroAmbiente').value = 'live';
  document.getElementById('parceiroPerfil').value = '2';
  document.getElementById('parceiroRpm').value = '600';
  document.getElementById('parceiroAtivo').checked = true;
  document.getElementById('parceiroObs').value = '';
  document.getElementById('parceiroSysLista').innerHTML = '';
  document.getElementById('parceiroKeyLista').innerHTML = '';
  document.getElementById('parceiroLogLista').innerHTML = '';
  document.getElementById('parceiroKeyNova').style.display = 'none';
  const whLista = document.getElementById('parceiroWhLista');
  if (whLista) whLista.innerHTML = '';
  const whEnt = document.getElementById('parceiroWhEntregas');
  if (whEnt) whEnt.innerHTML = '';
  const whNova = document.getElementById('parceiroWhNova');
  if (whNova) whNova.style.display = 'none';
  document.getElementById('parceiroDetalhe').style.display = '';
}

function parceiroFechar() {
  document.getElementById('parceiroDetalhe').style.display = 'none';
}

async function parceiroAbrir(id) {
  const d = await api('admin_parceiro_get&id=' + id);
  if (d.error) return toast(d.error, 'err');
  const p = d.parceiro;
  _parceiroAtual = p;
  document.getElementById('parceiroId').value = String(p.id);
  document.getElementById('parceiroTitulo').textContent = p.nome;
  document.getElementById('parceiroSub').textContent = `id ${p.id} · ${p.email_contato || ''}`;
  document.getElementById('parceiroSlug').value = p.slug || '';
  document.getElementById('parceiroNome').value = p.nome || '';
  document.getElementById('parceiroEmail').value = p.email_contato || '';
  document.getElementById('parceiroAmbiente').value = p.ambiente || 'live';
  document.getElementById('parceiroPerfil').value = p.perfil_id || '';
  document.getElementById('parceiroRpm').value = p.rate_limit_rpm || 600;
  document.getElementById('parceiroAtivo').checked = Number(p.ativo) === 1;
  document.getElementById('parceiroObs').value = p.observacoes || '';
  document.getElementById('parceiroKeyNova').style.display = 'none';
  document.getElementById('parceiroWhNova').style.display = 'none';
  document.getElementById('parceiroDetalhe').style.display = '';
  await Promise.all([
    parceiroLoadSistemas(),
    parceiroLoadKeys(),
    parceiroLoadLogs(),
    parceiroLoadWebhooks(),
    parceiroLoadUsuarios(),
    parceiroLoadCors(),
    parceiroLoadBranding(),
  ]);
  parceiroLoadStats(p.id);
}

async function parceiroSalvar() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const payload = {
    id,
    slug: document.getElementById('parceiroSlug').value.trim(),
    nome: document.getElementById('parceiroNome').value.trim(),
    email_contato: document.getElementById('parceiroEmail').value.trim(),
    ambiente: document.getElementById('parceiroAmbiente').value,
    perfil_id: document.getElementById('parceiroPerfil').value || null,
    rate_limit_rpm: parseInt(document.getElementById('parceiroRpm').value, 10) || 600,
    ativo: document.getElementById('parceiroAtivo').checked ? 1 : 0,
    observacoes: document.getElementById('parceiroObs').value.trim(),
  };
  const r = await post('admin_parceiro_salvar', payload);
  if (r.error) return toast(r.error, 'err');
  toast('Parceiro salvo', 'ok');
  document.getElementById('parceiroId').value = String(r.id);
  await parceiroLoadList();
  await parceiroAbrir(r.id);
}

async function parceiroLoadSistemas() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroSysLista');
  if (!id) { box.innerHTML = ''; return; }
  const d = await api('admin_parceiro_sistemas_listar&parceiro_id=' + id);
  if (d.error) { box.innerHTML = `<span style="color:var(--amber)">${esc(d.error)}</span>`; return; }
  const rows = (d.sistemas || []).filter((s) => Number(s.ativo) === 1 && !s.revogado_em);
  if (!rows.length) { box.innerHTML = '<span style="color:var(--txt3)">Nenhum equipamento</span>'; return; }
  box.innerHTML = `<table style="width:100%;border-collapse:collapse">${rows.map((s) => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
      <td style="padding:.35rem 0"><strong>${s.sistema_codigo}</strong> ${esc(s.alias || s.sistema_alias || '')}
        <span style="color:var(--txt3)"> · ${esc(s.tipo_hardware || '')} · ${esc(s.condominio_nome || '')}${Number(s.sandbox) ? ' · sandbox' : ''}</span>
      </td>
      <td style="text-align:right"><button type="button" class="btn btn-sm btn-danger" onclick="parceiroDesvincular(${s.sistema_codigo})">Remover</button></td>
    </tr>`).join('')}</table>`;
}

async function parceiroVincularSistema() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const codigo = parseInt(document.getElementById('parceiroSysCodigo').value, 10) || 0;
  if (!id || !codigo) return toast('Salve o parceiro e informe o código', 'err');
  const r = await post('admin_parceiro_sistema_vincular', {
    parceiro_id: id,
    sistema_codigo: codigo,
    alias: document.getElementById('parceiroSysAlias').value.trim(),
    sandbox: document.getElementById('parceiroSysSandbox').checked ? 1 : 0,
  });
  if (r.error) return toast(r.error, 'err');
  toast('Equipamento vinculado', 'ok');
  document.getElementById('parceiroSysCodigo').value = '';
  await parceiroLoadSistemas();
  await parceiroLoadList();
}

async function parceiroDesvincular(codigo) {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!confirm('Desvincular sistema ' + codigo + '?')) return;
  const r = await post('admin_parceiro_sistema_desvincular', { parceiro_id: id, sistema_codigo: codigo });
  if (r.error) return toast(r.error, 'err');
  toast('Desvinculado', 'ok');
  await parceiroLoadSistemas();
}

async function parceiroLoadKeys() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroKeyLista');
  if (!id) { box.innerHTML = ''; return; }
  const d = await api('admin_parceiro_api_key_listar&parceiro_id=' + id);
  if (d.error) { box.innerHTML = esc(d.error); return; }
  const keys = d.keys || [];
  if (!keys.length) { box.innerHTML = '<span style="color:var(--txt3)">Nenhuma key</span>'; return; }
  box.innerHTML = `<table style="width:100%;border-collapse:collapse">${keys.map((k) => {
    const rev = !!k.revogado_em;
    return `<tr style="border-bottom:1px solid rgba(255,255,255,.06);opacity:${rev ? '.55' : '1'}">
      <td style="padding:.35rem 0"><code>${esc(k.key_prefix)}…</code> · ${esc(k.nome)} · ${esc(k.ambiente)}
        <div style="font-size:.65rem;color:var(--txt3)">uso: ${esc(k.ultimo_uso_em || '—')} · ${esc(k.ultimo_ip || '')}${rev ? ' · REVOGADA' : ''}</div>
      </td>
      <td style="text-align:right">${rev ? '' : `<button type="button" class="btn btn-sm btn-danger" onclick="parceiroRevogarKey(${k.id})">Revogar</button>`}</td>
    </tr>`;
  }).join('')}</table>`;
}

async function parceiroCriarKey() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const ambiente = document.getElementById('parceiroAmbiente').value || 'live';
  const r = await post('admin_parceiro_api_key_criar', {
    parceiro_id: id,
    nome: 'Key ' + new Date().toISOString().slice(0, 16),
    ambiente,
  });
  if (r.error) return toast(r.error, 'err');
  document.getElementById('parceiroKeyPlain').textContent = r.api_key;
  document.getElementById('parceiroKeyNova').style.display = '';
  toast('Key criada — copie agora', 'ok');
  await parceiroLoadKeys();
  await parceiroLoadList();
}

function parceiroCopiarKey() {
  const t = document.getElementById('parceiroKeyPlain')?.textContent || '';
  if (!t) return;
  navigator.clipboard?.writeText(t).then(() => toast('Copiado', 'ok')).catch(() => toast('Selecione e copie manualmente', ''));
}

async function parceiroRevogarKey(kid) {
  if (!confirm('Revogar esta API key?')) return;
  const r = await post('admin_parceiro_api_key_revogar', { id: kid });
  if (r.error) return toast(r.error, 'err');
  toast('Key revogada', 'ok');
  await parceiroLoadKeys();
}

async function parceiroLoadLogs() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroLogLista');
  if (!id) { box.innerHTML = ''; return; }
  const d = await api('admin_parceiro_log_listar&parceiro_id=' + id + '&limit=40');
  if (d.error) { box.innerHTML = esc(d.error); return; }
  const logs = d.logs || [];
  if (!logs.length) { box.innerHTML = '<span style="color:var(--txt3)">Sem pedidos ainda</span>'; return; }
  box.innerHTML = logs.map((l) =>
    `<div style="padding:.25rem 0;border-bottom:1px solid rgba(255,255,255,.05)">${esc(l.criado_em)} · ${esc(l.metodo)} ${esc(l.path)} · HTTP ${l.http_status}${l.sistema_codigo ? ' · sys ' + l.sistema_codigo : ''}${l.latencia_ms != null ? ' · ' + l.latencia_ms + 'ms' : ''}</div>`
  ).join('');
}

async function parceiroLoadWebhooks() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroWhLista');
  const ent = document.getElementById('parceiroWhEntregas');
  if (!box) return;
  if (!id) { box.innerHTML = ''; if (ent) ent.innerHTML = ''; return; }
  const d = await api('admin_parceiro_webhook_listar&parceiro_id=' + id);
  if (d.error) { box.innerHTML = esc(d.error); return; }
  const rows = d.webhooks || [];
  if (!rows.length) {
    box.innerHTML = '<span style="color:var(--txt3)">Nenhum webhook</span>';
  } else {
    box.innerHTML = `<table style="width:100%;border-collapse:collapse">${rows.map((w) => `
      <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
        <td style="padding:.35rem 0">
          <div style="font-size:.78rem;word-break:break-all">${esc(w.url)}</div>
          <div style="font-size:.65rem;color:var(--txt3)">${(w.eventos || []).map(esc).join(', ')} · ${Number(w.ativo) ? 'activo' : 'inactivo'}</div>
        </td>
        <td style="text-align:right"><button type="button" class="btn btn-sm btn-danger" onclick="parceiroWebhookRemover(${w.id})">Remover</button></td>
      </tr>`).join('')}</table>`;
  }
  const e = await api('admin_parceiro_webhook_entregas&parceiro_id=' + id + '&limit=25');
  if (!ent) return;
  if (e.error) { ent.innerHTML = esc(e.error); return; }
  const entregas = e.entregas || [];
  if (!entregas.length) { ent.innerHTML = '<span style="color:var(--txt3)">Sem entregas</span>'; return; }
  ent.innerHTML = entregas.map((x) =>
    `<div style="padding:.2rem 0;border-bottom:1px solid rgba(255,255,255,.05)">${esc(x.criado_em)} · ${esc(x.evento)} · HTTP ${x.http_status ?? '—'} · t${x.tentativa}${Number(x.sucesso) ? ' · ok' : ' · falha'}</div>`
  ).join('');
}

async function parceiroWebhookCriar() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const url = (document.getElementById('parceiroWhUrl')?.value || '').trim();
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  if (!url) return toast('Informe a URL HTTPS', 'err');
  const eventos = [];
  if (document.getElementById('parceiroWhEvAlert')?.checked) eventos.push('alert.disparado');
  if (document.getElementById('parceiroWhEvOff')?.checked) eventos.push('system.offline');
  if (document.getElementById('parceiroWhEvNivel')?.checked) eventos.push('nivel.critico');
  if (!eventos.length) return toast('Marque pelo menos um evento', 'err');
  const r = await post('admin_parceiro_webhook_criar', { parceiro_id: id, url, eventos });
  if (r.error) return toast(r.error, 'err');
  document.getElementById('parceiroWhSecret').textContent = r.secret || '';
  document.getElementById('parceiroWhNova').style.display = '';
  document.getElementById('parceiroWhUrl').value = '';
  toast('Webhook criado — copie o secret', 'ok');
  await parceiroLoadWebhooks();
}

async function parceiroWebhookRemover(wid) {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!confirm('Remover este webhook?')) return;
  const r = await post('admin_parceiro_webhook_remover', { parceiro_id: id, id: wid });
  if (r.error) return toast(r.error, 'err');
  toast('Webhook removido', 'ok');
  await parceiroLoadWebhooks();
}

async function parceiroWebhookTeste() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const codigo = parseInt(document.getElementById('parceiroSysCodigo')?.value || '0', 10) || 431;
  const r = await post('admin_parceiro_webhook_teste', { parceiro_id: id, sistema_codigo: codigo });
  if (r.error) return toast(r.error, 'err');
  toast(r.aviso || 'Teste enviado', 'ok');
  await parceiroLoadWebhooks();
}

async function parceiroLoadUsuarios() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroUserLista');
  if (!box) return;
  if (!id) { box.innerHTML = ''; return; }
  const d = await api('admin_parceiro_usuario_listar&parceiro_id=' + id);
  if (d.error) { box.innerHTML = esc(d.error); return; }
  const rows = d.usuarios || [];
  if (!rows.length) { box.innerHTML = '<span style="color:var(--txt3)">Nenhum utilizador portal</span>'; return; }
  box.innerHTML = `<table style="width:100%;border-collapse:collapse">${rows.map((u) => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
      <td style="padding:.35rem 0">${esc(u.nome)} · <code>${esc(u.email)}</code>
        <div style="font-size:.65rem;color:var(--txt3)">${Number(u.ativo)?'activo':'inactivo'} · login ${esc(u.ultimo_login_em||'—')}</div>
      </td>
      <td style="text-align:right"><button type="button" class="btn btn-sm btn-secondary" onclick="parceiroUsuarioToggle(${u.id},${Number(u.ativo)?0:1})">${Number(u.ativo)?'Desactivar':'Activar'}</button></td>
    </tr>`).join('')}</table>`;
}

async function parceiroUsuarioCriar() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const r = await post('admin_parceiro_usuario_criar', {
    parceiro_id: id,
    nome: document.getElementById('parceiroUserNome').value.trim(),
    email: document.getElementById('parceiroUserEmail').value.trim(),
    senha: document.getElementById('parceiroUserSenha').value,
  });
  if (r.error) return toast(r.error, 'err');
  document.getElementById('parceiroUserNome').value = '';
  document.getElementById('parceiroUserEmail').value = '';
  document.getElementById('parceiroUserSenha').value = '';
  toast('Utilizador criado', 'ok');
  await parceiroLoadUsuarios();
}

async function parceiroUsuarioToggle(uid, ativo) {
  const r = await post('admin_parceiro_usuario_set_ativo', { id: uid, ativo });
  if (r.error) return toast(r.error, 'err');
  await parceiroLoadUsuarios();
}

async function parceiroLoadCors() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const box = document.getElementById('parceiroCorsLista');
  if (!box) return;
  if (!id) { box.innerHTML = ''; return; }
  const d = await api('admin_parceiro_cors_listar&parceiro_id=' + id);
  if (d.error) { box.innerHTML = esc(d.error); return; }
  const rows = d.origens || [];
  if (!rows.length) { box.innerHTML = '<span style="color:var(--txt3)">Sem origens (API M2M server-side não precisa)</span>'; return; }
  box.innerHTML = `<table style="width:100%;border-collapse:collapse">${rows.map((o) => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
      <td style="padding:.35rem 0"><code>${esc(o.origem)}</code></td>
      <td style="text-align:right"><button type="button" class="btn btn-sm btn-danger" onclick="parceiroCorsRemover(${o.id})">Remover</button></td>
    </tr>`).join('')}</table>`;
}

async function parceiroCorsSalvar() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  const origem = document.getElementById('parceiroCorsOrigem').value.trim();
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const r = await post('admin_parceiro_cors_salvar', { parceiro_id: id, origem });
  if (r.error) return toast(r.error, 'err');
  document.getElementById('parceiroCorsOrigem').value = '';
  toast('Origem CORS guardada', 'ok');
  await parceiroLoadCors();
}

async function parceiroCorsRemover(oid) {
  const r = await post('admin_parceiro_cors_remover', { id: oid });
  if (r.error) return toast(r.error, 'err');
  await parceiroLoadCors();
}

function parceiroInit() {
  parceiroLoadList();
}

window.parceiroLoadList = parceiroLoadList;
window.parceiroNovo = parceiroNovo;
window.parceiroFechar = parceiroFechar;
window.parceiroAbrir = parceiroAbrir;
window.parceiroSalvar = parceiroSalvar;
window.parceiroVincularSistema = parceiroVincularSistema;
window.parceiroDesvincular = parceiroDesvincular;
window.parceiroCriarKey = parceiroCriarKey;
window.parceiroCopiarKey = parceiroCopiarKey;
window.parceiroRevogarKey = parceiroRevogarKey;
window.parceiroLoadLogs = parceiroLoadLogs;
window.parceiroLoadWebhooks = parceiroLoadWebhooks;
window.parceiroWebhookCriar = parceiroWebhookCriar;
window.parceiroWebhookRemover = parceiroWebhookRemover;
window.parceiroWebhookTeste = parceiroWebhookTeste;
window.parceiroLoadUsuarios = parceiroLoadUsuarios;
window.parceiroUsuarioCriar = parceiroUsuarioCriar;
window.parceiroUsuarioToggle = parceiroUsuarioToggle;
window.parceiroLoadCors = parceiroLoadCors;
window.parceiroCorsSalvar = parceiroCorsSalvar;
window.parceiroCorsRemover = parceiroCorsRemover;
window.parceiroInit = parceiroInit;

function parceiroAbrirGuiaAdmin() {
  if (!window.AqMdGuide) {
    toast('Guia indisponível (script não carregado)', 'err');
    return;
  }
  AqMdGuide.open({
    url: 'doc_interno.php?doc=admin-api-parceiros',
    title: 'Guia admin — API Parceiros',
    theme: 'dark',
  });
}

function parceiroAbrirGuiaIntegrador() {
  if (!window.AqMdGuide) {
    toast('Guia indisponível (script não carregado)', 'err');
    return;
  }
  AqMdGuide.open({
    url: 'docs/API-PARCEIROS-GUIA.md',
    title: 'Guia do integrador — Partner API',
    theme: 'dark',
  });
}

window.parceiroAbrirGuiaAdmin = parceiroAbrirGuiaAdmin;
window.parceiroAbrirGuiaIntegrador = parceiroAbrirGuiaIntegrador;

function parceiroBrandFill(b, preview) {
  b = b || {};
  const set = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
  const chk = (id, on) => { const el = document.getElementById(id); if (el) el.checked = !!on; };
  chk('parceiroBrandAtivo', Number(b.ativo) === 1);
  set('parceiroBrandNome', b.nome_produto || '');
  set('parceiroBrandPrimaria', b.cor_primaria || '#00b4ff');
  set('parceiroBrandSecundaria', b.cor_secundaria || '#005fa3');
  set('parceiroBrandTema', b.tema || 'dark');
  set('parceiroBrandSupportEmail', b.support_email || '');
  set('parceiroBrandLogoUrl', b.logo_url || '');
  chk('parceiroBrandPowered', b.powered_by_aquaiot == null ? true : Number(b.powered_by_aquaiot) === 1);
  const prev = document.getElementById('parceiroBrandLogoPreview');
  const abs = b.logo_url_abs || b.logo_url || '';
  if (prev) {
    prev.innerHTML = abs
      ? `<img src="${esc(abs)}" alt="logo" style="max-height:40px;max-width:180px;object-fit:contain;background:rgba(255,255,255,.06);padding:.25rem;border-radius:6px">`
      : '<span style="color:var(--txt3)">Sem logo</span>';
  }
  const slug = (_parceiroAtual && _parceiroAtual.slug) || document.getElementById('parceiroSlug')?.value || '';
  const a = document.getElementById('parceiroBrandPreview');
  if (a) {
    a.href = preview || (slug ? ('portal-parceiro.php?p=' + encodeURIComponent(slug)) : 'portal-parceiro.php');
  }
  const aDash = document.getElementById('parceiroBrandPreviewDash');
  if (aDash) {
    aDash.href = slug ? ('login.php?p=' + encodeURIComponent(slug)) : 'login.php';
  }
}

async function parceiroLoadBranding() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) {
    parceiroBrandFill({}, null);
    return;
  }
  const d = await api('admin_parceiro_branding_get&parceiro_id=' + id);
  if (d.error) {
    toast(d.error, 'err');
    return;
  }
  parceiroBrandFill(d.branding || {}, d.preview);
}

async function parceiroBrandingSalvar() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const r = await post('admin_parceiro_branding_salvar', {
    parceiro_id: id,
    ativo: document.getElementById('parceiroBrandAtivo').checked ? 1 : 0,
    nome_produto: document.getElementById('parceiroBrandNome').value.trim(),
    cor_primaria: document.getElementById('parceiroBrandPrimaria').value,
    cor_secundaria: document.getElementById('parceiroBrandSecundaria').value,
    tema: document.getElementById('parceiroBrandTema').value,
    support_email: document.getElementById('parceiroBrandSupportEmail').value.trim(),
    logo_url: document.getElementById('parceiroBrandLogoUrl').value.trim(),
    powered_by_aquaiot: document.getElementById('parceiroBrandPowered').checked ? 1 : 0,
  });
  if (r.error) return toast(r.error, 'err');
  toast('Branding salvo', 'ok');
  parceiroBrandFill(r.branding || {}, r.preview);
}

async function parceiroBrandingUpload() {
  const id = parseInt(document.getElementById('parceiroId').value, 10) || 0;
  if (!id) return toast('Salve o parceiro primeiro', 'err');
  const fileEl = document.getElementById('parceiroBrandLogoFile');
  if (!fileEl || !fileEl.files || !fileEl.files[0]) return toast('Escolha um ficheiro', 'err');
  const fd = new FormData();
  fd.append('parceiro_id', String(id));
  fd.append('field', 'logo');
  fd.append('logo', fileEl.files[0]);
  try {
    const res = await fetch('api/?action=admin_parceiro_branding_upload', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': typeof _csrfToken !== 'undefined' ? _csrfToken : '' },
      body: fd,
    });
    const r = await res.json();
    if (r.error) return toast(r.error, 'err');
    toast('Logo enviado', 'ok');
    if (r.logo_url) document.getElementById('parceiroBrandLogoUrl').value = r.logo_url;
    parceiroBrandFill(r.branding || {}, null);
    fileEl.value = '';
  } catch (e) {
    toast('Falha no upload', 'err');
  }
}

window.parceiroLoadBranding = parceiroLoadBranding;
window.parceiroBrandingSalvar = parceiroBrandingSalvar;
window.parceiroBrandingUpload = parceiroBrandingUpload;
