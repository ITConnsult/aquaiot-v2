<script>

// ── SISTEMA DE ALERTAS ───────────────────────────────────────────────────
const _alertState = {}; // chave => true quando já notificado nesta sessão
// Thresholds dinâmicos — carregados via alertas_get ao trocar de sistema
let _alertThresholds = { nivel_sup_warn: 25, nivel_sup_crit: 15, nivel_inf_warn: 25, nivel_inf_crit: 15 };

// ── Detecção de falta de abastecimento da concessionária ─────────────────────
// Dispara quando o reservatório inferior não sobe em 30min com bombas desligadas
let _infAbastTrack = { ref: null, refTs: null, alerted: false };

function checkAbastecimento(nInf, saidas) {
  // Considera bomba off quando saida === 0; ignora índices além das bombas habilitadas
  const todasOff = !saidas.length || saidas.every(v => v === 0);
  const agora = Date.now();

  if (!todasOff) {
    // Alguma bomba ligada → concessionária enchendo o inferior não é esperada agora; resetar
    _infAbastTrack = { ref: null, refTs: null, alerted: false };
    return;
  }

  // Todas as bombas desligadas
  if (_infAbastTrack.ref === null) {
    _infAbastTrack = { ref: nInf, refTs: agora, alerted: false };
    return;
  }

  if (nInf > _infAbastTrack.ref + 1) {
    // Subiu mais de 1% → concessionária está abastecendo; resetar
    _infAbastTrack = { ref: nInf, refTs: agora, alerted: false };
    return;
  }

  // Estável ou caindo com bombas off — verificar 30min
  const minutos = (agora - _infAbastTrack.refTs) / 60000;
  if (minutos >= 30 && !_infAbastTrack.alerted) {
    _infAbastTrack.alerted = true;
    showToast(
      'Possível Falta d\'Água',
      `Reservatório inferior em ${nInf}% e não está subindo há ${Math.round(minutos)}min com bombas desligadas — verificar abastecimento da concessionária`,
      'warn', 0
    );
    if (typeof browserNotify === 'function')
      browserNotify('AquaIOT — Abastecimento', `Inferior sem subir por ${Math.round(minutos)}min com bombas desligadas`);
  }
}

function showToast(title, msg, type = 'warn', dur = 6000) {
  const wrap = document.getElementById('toastWrap');
  if (!wrap) return;
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  const ico = type === 'crit' ? '🚨' : '⚠️';
  t.innerHTML = `<span class="toast-ico">${ico}</span>
    <div class="toast-body"><div class="toast-title">${title}</div><div class="toast-msg">${msg}</div></div>
    <button class="toast-close" onclick="this.parentElement.remove()">✕</button>`;
  wrap.appendChild(t);
  if (dur > 0) setTimeout(() => t.remove(), dur);
}

function browserNotify(title, body) {
  if (!('Notification' in window)) return;
  if (Notification.permission === 'granted') {
    new Notification(title, { body, icon: '/aquaiot-v2/icons/icon-192.png', badge: '/aquaiot-v2/icons/icon-192.png' });
  } else if (Notification.permission === 'default') {
    Notification.requestPermission().then(p => {
      if (p === 'granted') new Notification(title, { body, icon: '/aquaiot-v2/icons/icon-192.png' });
    });
  }
}

function checkAlerts(nSup, nInf, saidas, entradas, ea1 = null, ea2 = null, eaMaxSup = null, eaMaxInf = null, nivelMaxSupPct = null, nivelMaxInfPct = null) {
  const t = _alertThresholds;
  // Transbordo: EA acima do calibrado e nível % estritamente acima do máximo configurado (não dispara só ao “bater” o % máximo).
  const pctOkSup = nivelMaxSupPct == null || (nSup != null && !Number.isNaN(nSup) && nSup > nivelMaxSupPct);
  const pctOkInf = nivelMaxInfPct == null || (nInf != null && !Number.isNaN(nInf) && nInf > nivelMaxInfPct);
  const transbSup = eaMaxSup !== null && ea1 !== null && ea1 > eaMaxSup && pctOkSup;
  if (transbSup && !_alertState['sup_transb']) {
    _alertState['sup_transb'] = true;
    const pctHint = (nSup != null && nivelMaxSupPct != null) ? ` — ${nSup}% (máx. ${nivelMaxSupPct}%)` : '';
    showToast('Risco de Transbordo — Superior', `Sensor EA1 em ${ea1} (limite EA: ${eaMaxSup})${pctHint}`, 'crit', 0);
    browserNotify('AquaIOT — Transbordo Superior', `Reservatório Superior acima do limite (EA1: ${ea1})`);
  } else if (!transbSup) { delete _alertState['sup_transb']; }

  const transbInf = eaMaxInf !== null && ea2 !== null && ea2 > eaMaxInf && pctOkInf;
  if (transbInf && !_alertState['inf_transb']) {
    _alertState['inf_transb'] = true;
    const pctHint = (nInf != null && nivelMaxInfPct != null) ? ` — ${nInf}% (máx. ${nivelMaxInfPct}%)` : '';
    showToast('Risco de Transbordo — Inferior', `Sensor EA2 em ${ea2} (limite EA: ${eaMaxInf})${pctHint}`, 'crit', 0);
    browserNotify('AquaIOT — Transbordo Inferior', `Reservatório Inferior acima do limite (EA2: ${ea2})`);
  } else if (!transbInf) { delete _alertState['inf_transb']; }

  // Reservatório Superior crítico
  if (nSup < t.nivel_sup_crit && !_alertState['sup_crit']) {
    _alertState['sup_crit'] = true;
    showToast('Reservatório Superior Crítico', `Nível em ${nSup}% — abaixo de ${t.nivel_sup_crit}%`, 'crit', 0);
    browserNotify('AquaIOT — Alerta Crítico', `Reservatório Superior em ${nSup}%`);
  } else if (nSup >= t.nivel_sup_crit) { delete _alertState['sup_crit']; }

  // Reservatório Inferior crítico
  if (nInf < t.nivel_inf_crit && !_alertState['inf_crit']) {
    _alertState['inf_crit'] = true;
    showToast('Reservatório Inferior Crítico', `Nível em ${nInf}% — abaixo de ${t.nivel_inf_crit}%`, 'crit', 0);
    browserNotify('AquaIOT — Alerta Crítico', `Reservatório Inferior em ${nInf}%`);
  } else if (nInf >= t.nivel_inf_crit) { delete _alertState['inf_crit']; }

  // Reservatório Superior em atenção
  if (nSup < t.nivel_sup_warn && nSup >= t.nivel_sup_crit && !_alertState['sup_warn']) {
    _alertState['sup_warn'] = true;
    showToast('Reservatório Superior Baixo', `Nível em ${nSup}%`, 'warn');
    browserNotify('AquaIOT — Nível Baixo', `Reservatório Superior em ${nSup}%`);
  } else if (nSup >= t.nivel_sup_warn) { delete _alertState['sup_warn']; }

  // Reservatório Inferior em atenção
  if (nInf < t.nivel_inf_warn && nInf >= t.nivel_inf_crit && !_alertState['inf_warn']) {
    _alertState['inf_warn'] = true;
    showToast('Reservatório Inferior Baixo', `Nível em ${nInf}%`, 'warn');
    browserNotify('AquaIOT — Nível Baixo', `Reservatório Inferior em ${nInf}%`);
  } else if (nInf >= t.nivel_inf_warn) { delete _alertState['inf_warn']; }

  // Bomba em falha
  [0,1,2].forEach(i => {
    const key = `bomba${i}_fail`;
    if (saidas[i] === 2 && !_alertState[key]) {
      _alertState[key] = true;
      const nomes = ['Bomba 1', 'Bomba 2', 'Bomba 3'];
      showToast(`${nomes[i]} em Falha`, 'Verifique o painel elétrico.', 'crit', 0);
      browserNotify('AquaIOT — Falha de Bomba', `${nomes[i]} reportou falha.`);
    } else if (saidas[i] !== 2) { delete _alertState[key]; }
  });
}

// LOADING TANK COUNTER
(function(){
  let v=0;
  const el=document.getElementById('ldPct');
  const bar=document.getElementById('ldPctBar');
  if(!el)return;
  const sync=(pct)=>{
    el.textContent=Math.round(pct)+'%';
    if(bar)bar.style.width=Math.round(pct)+'%';
  };
  const t=setInterval(()=>{
    const step=v<80?3:v<95?.4:0;
    v=Math.min(v+step,95);
    sync(v);
    if(v>=95)clearInterval(t);
  },55);
  const obs=new MutationObserver(()=>{
    const ov=document.getElementById('loadingOverlay');
    if(ov&&ov.classList.contains('fade')){sync(100);clearInterval(t);}
  });
  obs.observe(document.getElementById('loadingOverlay'),{attributes:true});
})();


// Ondas da água — caixa anima com qualquer nível > 0; cisterna só pausa em 100% sem bomba ligada
function bombasLigadas(saidas) {
  return saidas[0] === 1 || saidas[1] === 1 || saidas[2] === 1;
}
function ondasCaixaAtivas(nSup) {
  return nSup > 0;
}
function ondasCisternaAtivas(nInf, bombasOn) {
  if (nInf <= 0) return false;
  if (nInf >= 100 && !bombasOn) return false;
  return true;
}
function setWavePaused(el, paused) {
  if (el) el.classList.toggle('wave-paused', paused);
}
function setTankClipAnimPaused(waveEl, paused) {
  const clip = waveEl && waveEl.parentElement;
  if (!clip) return;
  clip.classList.toggle('tank-wave-paused', paused);
  clip.querySelectorAll('animate, animateTransform').forEach((a) => {
    if (paused) {
      if (!a.hasAttribute('data-aq-rc')) {
        a.setAttribute('data-aq-rc', a.getAttribute('repeatCount') || 'indefinite');
      }
      a.setAttribute('repeatCount', '0');
    } else {
      a.setAttribute('repeatCount', a.getAttribute('data-aq-rc') || 'indefinite');
    }
  });
}

// DIAGRAMA SVG — sincronização com API
function updateDiagrama(saidas, nSup, nInf, h1Final){
  // Caixa d'água (superior): clipSup y=81 h=98 → bottom=179
  const hS=Math.round((Math.max(0,Math.min(100,nSup))/100)*98), yS=179-hS;
  const sF=document.getElementById('supFill'),sW=document.getElementById('supW1'),sP=document.getElementById('supPctD');
  if(sF){sF.setAttribute('y',yS);sF.setAttribute('height',hS);}
  // Onda path: desloca verticalmente para acompanhar o nível (base y=130, bottom=179)
  if(sW)sW.setAttribute("transform",`translate(0,${yS-130})`);
  if(sP)sP.textContent=nSup+'%';
  const sLv=document.getElementById('supLvBar');
  if(sLv){const bH=Math.round((hS/98)*76);sLv.setAttribute('y',90+76-bH);sLv.setAttribute('height',bH);}
  // Cisterna (inferior): clipCis y=436 h=70 → bottom=506
  const hI=Math.round((Math.max(0,Math.min(100,nInf))/100)*70), yI=506-hI;
  const iF=document.getElementById('cisFill'),iW=document.getElementById('cisW1'),iP=document.getElementById('cisPct');
  if(iF){iF.setAttribute('y',yI);iF.setAttribute('height',hI);}
  // Onda path: desloca verticalmente para acompanhar o nível (base y=471, bottom=506)
  if(iW)iW.setAttribute("transform",`translate(0,${yI-471})`);
  if(iP)iP.textContent=nInf+'%';
  const cLv=document.getElementById('cisLvBar');
  if(cLv){const bH=Math.round((hI/70)*62);cLv.setAttribute('y',502-bH);cLv.setAttribute('height',bH);}
  const anyOn = bombasLigadas(saidas);
  const supWaves = ondasCaixaAtivas(nSup);
  const cisWaves = ondasCisternaAtivas(nInf, anyOn);
  setWavePaused(sW, !supWaves);
  setWavePaused(iW, !cisWaves);
  setTankClipAnimPaused(document.getElementById('tankSupWaveG'), !supWaves);
  setTankClipAnimPaused(document.getElementById('tankInfWaveG'), !cisWaves);
  // Bombas via saidasDigitais
  [0,1,2].forEach(i=>{
    const n=i+1;
    const on=saidas[i]===1, fail=saidas[i]===2;
    const bg=document.getElementById('bg'+n); if(!bg)return;
    const rect=bg.querySelector('rect');
    rect.setAttribute('stroke',on?'rgba(0,210,255,.6)':fail?'rgba(255,60,60,.55)':'rgba(255,255,255,.1)');
    rect.setAttribute('fill',on?'#071e38':fail?'#1e0707':'#06101e');
    const led=document.getElementById('led'+n);
    if(led){led.setAttribute('fill',on?'#00e676':fail?'#ff4444':'rgba(255,255,255,.12)');
    led.style.filter=on?'drop-shadow(0 0 5px #00e676)':fail?'drop-shadow(0 0 5px #ff4444)':'none';}
    const imp=document.getElementById('imp'+n); if(!imp)return;
    const col=on?'rgba(0,200,232,.85)':fail?'rgba(200,40,40,.75)':'rgba(255,255,255,.12)';
    imp.querySelectorAll('line').forEach(l=>l.setAttribute('stroke',col));
    imp.querySelectorAll('circle').forEach(c=>{c.setAttribute('stroke',col);c.setAttribute('fill',col);});
    let at=imp.querySelector('animateTransform');
    if(on&&!at){at=document.createElementNS('http://www.w3.org/2000/svg','animateTransform');at.setAttribute('attributeName','transform');at.setAttribute('type','rotate');at.setAttribute('from','0 34 24');at.setAttribute('to','360 34 24');at.setAttribute('dur','.45s');at.setAttribute('repeatCount','indefinite');imp.appendChild(at);}
    else if(!on&&at)at.remove();
  });
  // Fluxo concessionária → cisterna (ativo sempre que cisterna < 100%)
  const concAtivo = nInf < 100;
  const fC=document.getElementById('flowConc');
  if(fC)fC.style.opacity=concAtivo?'1':'0';
  const pC=document.getElementById('pConc');
  if(pC)pC.setAttribute('stroke',concAtivo?'rgba(0,210,255,.45)':'none');
  // Boia: verde=aberta (fluxo), vermelho=fechada (cisterna cheia)
  const boiaEl=document.getElementById('diagBoia'),boiaTxt=document.getElementById('diagBoiaTxt');
  if(boiaEl)boiaEl.setAttribute('stroke',concAtivo?'rgba(0,255,136,.5)':'rgba(255,68,68,.5)');
  if(boiaTxt){boiaTxt.textContent=concAtivo?'A':'F';boiaTxt.setAttribute('fill',concAtivo?'#00ff88':'#ff4444');}
  // Visibilidade dos fluxos animados (CSS dash)
  const fR=document.getElementById('flowRecalque'),fS=document.getElementById('flowSucao');
  if(fR)fR.style.opacity=anyOn?'1':'0';
  if(fS)fS.style.opacity=anyOn?'1':'0';
  const ps=document.getElementById('pSucao');
  if(ps){ps.setAttribute('stroke',anyOn?'rgba(0,210,255,.45)':'none');ps.setAttribute('stroke-width','2.5');}
  const pR=document.getElementById('pRecalque');
  if(pR)pR.setAttribute('stroke',anyOn?'rgba(0,210,255,.45)':'none');
  // Gauge do hidrômetro
  updateGaugeNeedle(nInf);
}

// Controla o ponteiro do gauge do hidrômetro
// Zero: cisterna 100% OU leitura parada por ≥ 90s (3 ciclos de 30s)
function updateGaugeNeedle(nInf) {
  const needle = document.getElementById('gaugeNeedle');
  if (!needle) return;
  // Posições calculadas a partir do pivô (98, 423):
  //   ativo  → aponta superior-direito: x2=112 y2=409
  //   zero   → aponta esquerda (início do arco): x2=84  y2=424
  const stagnant = _lastHidroChange > 0 && (Date.now() - _lastHidroChange) >= 1800000;
  const isZero = nInf >= 100 || stagnant;
  const x2 = isZero ? 84  : 112;
  const y2 = isZero ? 424 : 409;
  needle.setAttribute('x2', x2);
  needle.setAttribute('y2', y2);
  // Controlar animação de oscilação
  let at = needle.querySelector('animateTransform');
  if (!isZero) {
    if (!at) {
      at = document.createElementNS('http://www.w3.org/2000/svg', 'animateTransform');
      at.setAttribute('attributeName', 'transform');
      at.setAttribute('type', 'rotate');
      at.setAttribute('values', '0 98 425;5 98 425;0 98 425');
      at.setAttribute('dur', '1.8s');
      at.setAttribute('repeatCount', 'indefinite');
      needle.appendChild(at);
    }
  } else {
    if (at) at.remove();
  }
}

// CHARTS
const chartCfg = (label, color) => ({
  type:'bar',
  data:{labels:[],datasets:[{label,data:[],backgroundColor:color+'22',borderColor:color,borderWidth:1.5,borderRadius:4,borderSkipped:false,hoverBackgroundColor:color+'44'}]},
  options:{
    responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false},tooltip:{backgroundColor:'#091422',borderColor:'rgba(255,255,255,.07)',borderWidth:1,titleColor:'rgba(255,255,255,.4)',bodyColor:'#fff',padding:8,cornerRadius:6}},
    scales:{x:{ticks:{color:'rgba(255,255,255,.25)',font:{size:8,family:'JetBrains Mono'}},grid:{color:'rgba(255,255,255,.03)'}},y:{ticks:{color:'rgba(255,255,255,.25)',font:{size:8}},grid:{color:'rgba(255,255,255,.04)'}}}
  }
});

let chartSup, chartInf;
window.addEventListener('load', () => {
  chartSup = new Chart(document.getElementById('chartSup'), chartCfg('Sup', '#00cfff'));
  chartInf = new Chart(document.getElementById('chartInf'), chartCfg('Inf', '#2473d9'));
});

function updateChart(chart, consumos) {
  if (!chart || !consumos?.length) return;
  chart.data.labels = consumos.map(c => c.dataconsumo?.substring(0,5)||'').reverse();
  chart.data.datasets[0].data = consumos.map(c => c.valor).reverse();
  chart.update('active');
}

// API
let _csrfToken = '';
const api = (action, params='', timeoutMs=14000, externalSignal=null, fetchOpts={}) => {
  const ctrl = new AbortController();
  const tid = setTimeout(()=>ctrl.abort(), timeoutMs);
  if(externalSignal) externalSignal.addEventListener('abort',()=>ctrl.abort());
  const method = (fetchOpts.method || 'GET').toUpperCase();
  const headers = { ...(fetchOpts.headers || {}) };
  if(method === 'POST' && _csrfToken) headers['X-CSRF-Token'] = _csrfToken;
  return fetch(`api/?action=${action}${params}`, {signal:ctrl.signal, credentials:'include', cache:'no-store', ...fetchOpts, headers})
    .then(r=>r.json())
    .catch(()=>({}))
    .finally(()=>clearTimeout(tid));
};

const post = (action, body) => api(action, '', 14000, null, {
  method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
});

// RESERVOIR
function lvlClass(p){ return p>=50?'ok':p>=25?'warn':'crit'; }
function badgeInfo(p){ return p>=50?['badge-ok','Normal']:p>=25?['badge-warn','Aten\u00e7\u00e3o']:['badge-crit','Cr\u00edtico']; }

function setReservoir(prefix, pct) {
  const isInf=prefix==='inf';
  const lEl=document.getElementById(prefix+'LevelVal');
  const bEl=document.getElementById(prefix+'Badge');
  const pEl=document.getElementById(isInf?'ipct':'spct');
  const fEl=document.getElementById(isInf?'ifill':'sfill');
  const wEl=document.getElementById(isInf?'iwave':'swave');
  const c=Math.max(0,Math.min(100,pct));
  const cls=lvlClass(c);
  const col=cls==='ok'?(isInf?'var(--blue)':'var(--cyan)'):cls==='warn'?'var(--yellow)':'var(--red)';
  if(lEl){lEl.textContent=c+'%';lEl.style.color=col;}
  if(pEl) pEl.textContent=c+'%';
  if(fEl){
    if(isInf){const h=Math.round((c/100)*85),y=162-h;fEl.setAttribute('y',y);fEl.setAttribute('height',h);if(wEl)wEl.setAttribute('cy',y);}
    else{const h=Math.round((c/100)*46),y=58-h;fEl.setAttribute('y',y);fEl.setAttribute('height',h);if(wEl)wEl.setAttribute('cy',y);}
  }
  const [bc,bl]=badgeInfo(c);
  if(bEl){bEl.className='status-badge '+bc;bEl.textContent=bl;}
}

// SVG BUILDERS — svgBomba/svgMini* em assets/js/dashboard-lte-visual.js

function svgPoco(st){
  const on=st==='on';
  const str=on?'rgba(0,230,118,.55)':'rgba(255,255,255,.12)';
  const wat=on?'rgba(0,200,255,.65)':'rgba(255,255,255,.08)';
  return `<svg width="52" height="39" viewBox="0 0 56 42" fill="none">
    <rect x="2" y="14" width="52" height="5" rx="1.5" fill="#051805" stroke="rgba(40,180,60,.22)" stroke-width=".8"/>
    <rect x="2" y="14" width="52" height="2" rx="1" fill="rgba(40,200,60,.12)"/>
    <rect x="22" y="18" width="12" height="22" rx="2" fill="${on?'#031d36':'#07101e'}" stroke="${str}" stroke-width="1.1"/>
    ${on?`<rect x="24" y="19" width="8" height="20" rx="1" fill="${wat}" opacity=".35"><animate attributeName="height" values="20;16;20" dur="1.1s" repeatCount="indefinite"/></rect>`:''}
    <ellipse cx="28" cy="24" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".5"/>
    <ellipse cx="28" cy="30" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".35"/>
    <ellipse cx="28" cy="36" rx="6" ry="1.8" fill="none" stroke="${str}" stroke-width=".6" opacity=".2"/>
    <path d="M25 40L28 42L31 40Z" fill="${str}" opacity=".7"/>
    <rect x="20" y="5" width="16" height="11" rx="2.5" fill="${on?'#052a18':'#07101e'}" stroke="${str}" stroke-width="1.2"/>
    <rect x="18" y="4" width="20" height="3" rx="1.5" fill="${on?'#063520':'#080e1c'}" stroke="${str}" stroke-width=".9"/>
    <rect x="36" y="8" width="14" height="6" rx="2" fill="${on?'#052a18':'#07101e'}" stroke="${str}" stroke-width="1"/>
    <circle cx="43" cy="11" r="4" fill="${on?'#062a16':'#08101e'}" stroke="${str}" stroke-width="1"/>
    <line x1="43" y1="8" x2="43" y2="14" stroke="${str}" stroke-width="1.3"/>
    <line x1="40" y1="11" x2="46" y2="11" stroke="${str}" stroke-width="1.3"/>
    ${on?`<line x1="50" y1="11" x2="56" y2="11" stroke="rgba(0,210,255,.6)" stroke-width="2.2" stroke-dasharray="2 2"><animate attributeName="stroke-dashoffset" values="0;-8" dur=".45s" repeatCount="indefinite"/></line>`:''}
    <circle cx="24" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <circle cx="28" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <circle cx="32" cy="10" r="1" fill="rgba(0,0,0,.4)" stroke="${str}" stroke-width=".5"/>
    <rect x="4" y="33" width="16" height="5" rx="1.2" fill="rgba(40,180,60,.07)" stroke="${str}" stroke-width=".8"/>
  </svg>`;
}

function svgHidro(st){
  const on=st==='on';
  const str=on?'rgba(255,214,0,.6)':'rgba(255,255,255,.12)';
  const ndl=on?'#ffd600':'rgba(255,255,255,.18)';
  const ang=on?-35:85;
  const nx=(26+13*Math.cos((ang-90)*Math.PI/180)).toFixed(1);
  const ny=(27+13*Math.sin((ang-90)*Math.PI/180)).toFixed(1);
  return `<svg width="52" height="39" viewBox="0 0 56 42" fill="none">
    <rect x="3" y="3" width="44" height="32" rx="5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width="1.2"/>
    <rect x="6" y="6" width="38" height="26" rx="3" fill="${on?'#0e0c00':'#040810'}" stroke="${str}" stroke-width=".5" opacity=".5"/>
    <path d="M11 28A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="5.5" stroke-linecap="round"/>
    ${on?`<path d="M11 28A17 17 0 0 1 20 13.7" fill="none" stroke="rgba(0,230,118,.35)" stroke-width="4" stroke-linecap="round"/>
    <path d="M20 13.7A17 17 0 0 1 32 12" fill="none" stroke="rgba(255,214,0,.4)" stroke-width="4" stroke-linecap="round"/>
    <path d="M32 12A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,100,0,.25)" stroke-width="4" stroke-linecap="round"/>`
    :`<path d="M11 28A17 17 0 0 1 41 28" fill="none" stroke="rgba(255,255,255,.05)" stroke-width="4" stroke-linecap="round"/>`}
    <line x1="11" y1="28" x2="12.8" y2="25" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="17.5" y1="15.5" x2="18.9" y2="17.8" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="26" y1="11" x2="26" y2="14" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="34.5" y1="15.5" x2="33.1" y2="17.8" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="41" y1="28" x2="39.2" y2="25" stroke="${str}" stroke-width=".9" opacity=".5"/>
    <line x1="26" y1="27" x2="${nx}" y2="${ny}" stroke="${ndl}" stroke-width="1.7" stroke-linecap="round">${on?`<animateTransform attributeName="transform" type="rotate" values="0 26 27;3 26 27;0 26 27" dur="2.2s" repeatCount="indefinite"/>`:''}
    </line>
    <circle cx="26" cy="27" r="3" fill="${str}" opacity=".85"/>
    <rect x="0" y="15" width="5" height="6" rx="1.5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width=".9"/>
    <rect x="47" y="15" width="5" height="6" rx="1.5" fill="${on?'#1a1200':'#07101e'}" stroke="${str}" stroke-width=".9"/>
    <circle cx="5" cy="5" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="45" cy="5" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="5" cy="33" r="1.3" fill="${str}" opacity=".5"/>
    <circle cx="45" cy="33" r="1.3" fill="${str}" opacity=".5"/>
  </svg>`;
}

function mkLed(st){
  return `<div class="eqp-led ${st==='on'?'led-on':st==='fail'?'led-fail':'led-off'}"></div>`;
}

// fmtRuntime — definida em js/app.js

// CARD ESTADO DO PAINEL — grupo 'sistema'
function renderQuadroCard(entradas) {
  const card = document.getElementById('quadroCard');
  const grid = document.getElementById('quadroRows');
  if (!grid) return;
  const ioCE = ioConfig?.entradas ?? {};
  const sysEntries = Object.entries(ioCE)
    .filter(([,v]) => v.grupo === 'sistema')
    .sort((a,b) => parseInt(a[0]) - parseInt(b[0]));
  if (!sysEntries.length) { if(card) card.style.display='none'; return; }
  if(card) card.style.display='';
  let faultCount = 0;
  grid.innerHTML = sysEntries.map(([k, cfg], idx, arr) => {
    const i = parseInt(k), v = entradas[i] ?? null;
    const stateLabel = v === null ? 'Aguardando' : v === 0 ? (cfg.label0 || 'Off') : (cfg.label1 || 'On');
    const fw = cfg.fault_when;
    const isFault = v !== null && fw !== null && fw !== undefined && v === fw;
    if (isFault) faultCount++;
    const col = v === null ? 'var(--dim)' : isFault ? 'var(--red)' : v === 1 ? 'var(--green)' : 'var(--muted)';
    const ledCls = v === null ? 'off' : isFault ? 'fail' : v === 1 ? 'on' : 'off';
    return `<div class="lte-status-row${isFault?' lte-status-row--fault':''}">
      <div class="led ${ledCls}"></div>
      <div class="lte-status-row__body">
        <div class="lte-status-row__name">${cfg.label}</div>
        <div class="lte-status-row__state" style="color:${col}">${stateLabel}</div>
      </div>
    </div>`;
  }).join('');
  const badge = document.getElementById('quadroBadge');
  if (badge) {
    badge.className = 'lte-dash-pill' + (faultCount > 0 ? ' lte-dash-pill--danger' : ' lte-dash-pill--ok');
    if (faultCount > 0) { badge.textContent = `${faultCount} falha${faultCount !== 1 ? 's' : ''}`; }
    else { badge.textContent = 'Normal'; }
  }
}

// RENDER EQUIPAMENTOS
function renderEquipamentos(saidas, nomes, tempos, habilitadas=[true,true,true], entradas=[]){
  const bGrid=document.getElementById('bombasRows');
  const aGrid=document.getElementById('abastRows');
  const pumpCard = window.LteDashVis?.pumpCardHtml;
  bGrid.innerHTML=''; aGrid.innerHTML='';
  let bOn=0, bFail=0, bDesab=0;

  const ioCfgEnt = ioConfig?.entradas ?? {};
  const buildFaults = (grupo) => Object.entries(ioCfgEnt)
    .filter(([,v]) => v.grupo === grupo && (v.fault_when === 0 || v.fault_when === 1))
    .map(([k,v]) => ({i: parseInt(k), l: v.label, fw: v.fault_when}));
  const pumpFaults=[
    buildFaults('bomba1').length ? buildFaults('bomba1') : [{i:4,l:'Falha Elét.',fw:0},{i:6,l:'Sobrecarga',fw:1}],
    buildFaults('bomba2').length ? buildFaults('bomba2') : [{i:5,l:'Falha Elét.',fw:0},{i:7,l:'Sobrecarga',fw:1}],
    buildFaults('bomba3').length ? buildFaults('bomba3') : [{i:10,l:'Falha Elét.',fw:0},{i:11,l:'Sobrecarga',fw:1}],
  ];

  [0,1,2].forEach(i=>{
    const val=saidas[i]??0, isOn=val===1, isFail=val===2;
    const habilitada=habilitadas[i]!==false;
    const st=isOn?'on':isFail?'fail':'off';
    if(!habilitada){
      bDesab++;
      if(pumpCard){
        bGrid.insertAdjacentHTML('beforeend', pumpCard({ st:'off', uid:'eq'+i, index:i, name:nomes[i], disabled:true }));
      } else {
        const d=document.createElement('div');
        d.className='bomba-row lte-pump-card lte-pump-card--off';
        d.style.opacity='.45'; d.style.pointerEvents='none';
        d.innerHTML=`<div class="lte-pump-card__viz">${svgBomba('off', 'eq'+i)}</div>`
          +`<div class="lte-pump-card__body"><div class="lte-pump-card__name">${nomes[i]||'Bomba '+(i+1)}</div>`
          +`<div class="lte-pump-card__status">Desabilitada</div></div>`;
        bGrid.appendChild(d);
      }
      return;
    }
    if(isOn) bOn++; if(isFail) bFail++;
    const th=fmtRuntime(tempos[i]);
    const faults=(pumpFaults[i]||[]).filter(f=>{
      const v=entradas[f.i]; if(v===null||v===undefined)return false;
      return v === f.fw;
    });
    if(pumpCard){
      bGrid.insertAdjacentHTML('beforeend', pumpCard({
        st, uid:'eq'+i, index:i, name:nomes[i], runtime:th||null, faults
      }));
    } else {
      const faultHtml=faults.length?`<div class="pump-faults">${faults.map(f=>`<span class="pump-fault">${f.l}</span>`).join('')}</div>`:'';
      const d=document.createElement('div');
      d.className=`bomba-row lte-pump-card lte-pump-card--${st}${isOn?' on':isFail?' fail':''}`;
      d.innerHTML=`<div class="lte-pump-card__viz">${svgBomba(st, 'eq'+i)}</div>`
        +`<div class="lte-pump-card__body"><div class="lte-pump-card__name">${nomes[i]||'Bomba '+(i+1)}</div>`
        +`<div class="lte-pump-card__status">${isFail?'Falha detectada':isOn?'Em operação':'Standby'}</div>`
        +faultHtml+`</div>`
        +(th?`<div class="lte-pump-card__time"><i class="bi bi-clock"></i> ${th}</div>`:'');
      bGrid.appendChild(d);
    }
  });

  const bs=document.getElementById('bombasSummary');
  if(bs){
    const sfx=bDesab>0?` \u00b7 ${bDesab} desabilitada${bDesab!==1?'s':''}` : '';
    if(bFail>0){bs.style.color='var(--red)';bs.textContent=`${bOn} ligada${bOn!==1?'s':''} \u00b7 ${bFail} com falha${sfx}`;}
    else if(bOn>0){bs.style.color='var(--green)';bs.textContent=`${bOn} ligada${bOn!==1?'s':''}${sfx}`;}
    else{bs.style.color=bDesab===3?'var(--dim)':'var(--muted)';bs.textContent=bDesab===3?'Bombas desabilitadas':'Todas desligadas'+sfx;}
  }

  // Abastecimento — entradas grupo 'nivel' do io_config (dinâmico)
  Object.entries(ioCfgEnt)
    .filter(([,v])=>v.grupo==='nivel')
    .sort((a,b)=>parseInt(a[0])-parseInt(b[0]))
    .forEach(([k,cfg])=>{
      const idx=parseInt(k), v=entradas[idx]??null;
      const stateLabel=v===null?'Aguardando':v===0?(cfg.label0||'Inativo'):(cfg.label1||'Ativo');
      const fw=cfg.fault_when;
      const isFault=v!==null&&fw!==null&&fw!==undefined&&v===fw;
      const ledCls=v===null?'off':isFault?'fail':v===1?'on':'off';
      const dRow=document.createElement('div');
      dRow.className=`abast-row lte-status-row${v===1?' on':isFault?' warn lte-status-row--fault':''}`;
      dRow.innerHTML=`<div class="led ${ledCls}"></div>`
        +`<div class="lte-status-row__body"><div class="lte-status-row__name ar-name">${cfg.label}</div>`
        +`<div class="lte-status-row__state ar-st">${stateLabel}</div></div>`;
      aGrid.appendChild(dRow);
    });

  // Hidrômetro — leitura vem de hidrometro1_m3 (não entradasDigitais)
  const dH=document.createElement('div');
  dH.className='abast-row hy lte-status-row on';
  dH.innerHTML=`<div class="led on"></div>`
    +`<div class="lte-status-row__body"><div class="lte-status-row__name ar-name">Hidr&ocirc;metro</div>`
    +`<div class="lte-status-row__state ar-st">Monitorando</div></div>`
    +`<div class="ar-reading lte-hydro-reading"><div class="ar-rlbl">Leitura atual</div>`
    +`<div class="ar-rval" id="hidroReadVal">--<span class="ar-runit"> L</span></div></div>`;
  aGrid.appendChild(dH);

  const as=document.getElementById('abastSummary');
  if(as){
    const n=Object.entries(ioCfgEnt)
      .filter(([,v])=>v.grupo==='nivel')
      .filter(([k])=>entradas[parseInt(k)]===1).length;
    as.className = 'lte-dash-pill' + (n > 0 ? ' lte-dash-pill--ok' : '');
    as.style.color = n > 0 ? '' : 'var(--muted)';
    as.textContent = `${n} ativo${n !== 1 ? 's' : ''}`;
  }
}

function renderBombasSimples(bombas){
  const g=document.getElementById('bombasRows'); g.innerHTML='';
  const pumpCard = window.LteDashVis?.pumpCardHtml;
  let lig=0;
  bombas.forEach((b,i)=>{
    const st=b.status===1?'on':b.status===2?'fail':'off'; if(st==='on')lig++;
    if(pumpCard){
      g.insertAdjacentHTML('beforeend', pumpCard({ st, uid:'bs'+i, index:i, name:b.nome }));
    } else {
      const d=document.createElement('div');
      d.className=`bomba-row lte-pump-card lte-pump-card--${st}${st==='on'?' on':st==='fail'?' fail':''}`;
      d.innerHTML=`<div class="lte-pump-card__viz">${svgBomba(st, 'bs'+i)}</div>`
        +`<div class="lte-pump-card__body"><div class="lte-pump-card__name">${b.nome||'Bomba '+(i+1)}</div>`
        +`<div class="lte-pump-card__status">${st==='on'?'Em operação':st==='fail'?'Falha':'Standby'}</div></div>`;
      g.appendChild(d);
    }
  });
  const bs=document.getElementById('bombasSummary');
  if(bs){bs.style.color=lig>0?'var(--green)':'var(--muted)';bs.textContent=lig>0?`${lig} ligada${lig!==1?'s':''}`:'Todas desligadas';}
  const ag=document.getElementById('abastRows'); ag.innerHTML='';
  const dP=document.createElement('div'); dP.className='abast-row';
  dP.innerHTML=`<div class="led off"></div><div style="flex:1"><div class="ar-name">Po&ccedil;o Artesiano</div><div class="ar-st" style="color:var(--muted)">Desligado</div></div>`;
  ag.appendChild(dP);
  const dH=document.createElement('div'); dH.className='abast-row hy';
  dH.innerHTML=`<div class="led off"></div><div style="flex:1"><div class="ar-name">Hidr&ocirc;metro Concess.</div><div class="ar-st" style="color:var(--muted)">Monitorando</div></div><div class="ar-reading"><div class="ar-rlbl">Leitura atual</div><div class="ar-rval" id="hidroReadVal">--<span class="ar-runit"> L</span></div></div>`;
  ag.appendChild(dH);
}

// INIT
async function init(){
  const me=await api('me'); if(!me.logged){location.href='login.php';return;}
  if(me.csrf) _csrfToken=me.csrf;
  if(me.admin) window._isAdmin = true;
  if(me.demo){
    const b=document.createElement('div');
    b.style.cssText='display:block;width:100%;background:linear-gradient(90deg,#f59e0b,#d97706);color:#1a1a00;font-size:.78rem;font-weight:700;text-align:center;padding:.35rem 1rem;letter-spacing:.04em;';
    b.textContent='⚠️ Conta de Demonstração — visualização apenas. Algumas funções estão desativadas.';
    const nav=document.querySelector('nav');
    if(nav) nav.parentNode.insertBefore(b,nav); else document.body.prepend(b);
  }
  let [sys, ioCfgRes] = await Promise.all([api('meus_sistemas'), api('io_config_get')]);
  // Primeira chamada pode falhar (Monitron lento, JSON inválido → {}) ou cache admin vazio; tenta de novo uma vez
  const sysVazio = !sys || !Object.keys(sys).length || sys.error || !Array.isArray(sys.sistemas) || sys.sistemas.length === 0;
  if (sysVazio) {
    await new Promise((r) => setTimeout(r, 450));
    sys = await api('meus_sistemas');
  }
  if(ioCfgRes.config) ioConfig=ioCfgRes.config;
  // Mapa codigo → {slug, acoes[]} para controle de UI por perfil
  window._perfilMap = {};
  // Mapa codigo → {slug, nome, features[]} para controle de UI por plano
  window._planoMap = {};
  (sys.sistemas||[]).forEach(s=>{
    window._perfilMap[s.codigo] = {slug: s.perfil_slug || s.papel || 'sindico', acoes: s.acoes || []};
    window._planoMap[s.codigo]  = {slug: s.plano_slug || 'nivel', nome: s.plano_nome || 'Nível', cor: s.plano_cor || '#6b8fad', features: s.plano_features || ['status','nivel','alertas']};
  });
  const sel=document.getElementById('sysSelect'); sel.innerHTML='';
  if(sys.sistemas?.length){
    const up=new URLSearchParams(window.location.search);
    const saved=parseInt(sessionStorage.getItem('aq_last_sistema_mcd')||'0')||null;
    const sp=up.get('sistema')?parseInt(up.get('sistema')):saved;
    const sistemas = sys.sistemas;
    // Sistemas MCX/MDR vão para dashboard_nivel.php
    const MCX_TIPOS = [11, 62];
    const isMcxMdr = s => MCX_TIPOS.includes(s.tiposistemaCodigo) || ['mcx30','mdr'].includes(s.tipo_hardware);
    const sistemasNivel = sistemas.filter(s => isMcxMdr(s));
    const sistemasMain  = sistemas.filter(s => !isMcxMdr(s));

    // Se sistema selecionado via ?sistema= for MCX/MDR, redirecionar diretamente
    if (sp) {
      const sSel = sistemas.find(s => s.codigo === sp);
      if (sSel && isMcxMdr(sSel)) {
        location.replace('dashboard_nivel_lte.php?sistema=' + sp); return;
      }
    }

    // Se só tem sistemas MCX/MDR, redireciona para dashboard_nivel.php
    if (sistemasMain.length === 0 && sistemasNivel.length > 0) {
      location.replace('dashboard_nivel_lte.php' + (sistemasNivel[0] ? '?sistema=' + sistemasNivel[0].codigo : '')); return;
    }

    // Popula dropdown apenas com sistemas não-MCX/MDR
    sistemasMain.forEach(s=>{
      const o=document.createElement('option'); o.value=String(s.codigo);
      const nome = s.alias || s.idtexto;
      o.textContent=nome;
      if(sp&&s.codigo===sp)o.selected=true;
      sel.appendChild(o);
    });
    // Guarda lista para a visão geral
    _ovSistemas = sistemasMain;
    if (!sistemasMain.length) {
      sel.innerHTML='<option>Nenhum sistema encontrado</option>';
      document.getElementById('loadingOverlay').classList.add('fade');
      return;
    }
    // Se há mais de 1 sistema e nenhum foi selecionado via ?sistema=, abre visão geral
    if (sistemasMain.length > 1 && !sp) {
      document.getElementById('btnVisaoGeral').style.display = '';
      showOverview();
    } else {
      if (sistemasMain.length > 1) document.getElementById('btnVisaoGeral').style.display = '';
      await loadDashboard(sp??sistemasMain[0]?.codigo);
    }
  } else {
    sel.innerHTML='<option>Nenhum sistema encontrado</option>';
    document.getElementById('loadingOverlay').classList.add('fade');
  }
}

// Retorna o perfil do usuário no sistema atualmente selecionado
function getPerfilAtual() {
  const codigo = parseInt(document.getElementById('sysSelect')?.value);
  return (window._perfilMap && codigo) ? (window._perfilMap[codigo] || {slug:'sindico', acoes:[]}) : {slug:'sindico', acoes:[]};
}
// Verifica se a ação está permitida no perfil atual
function acaoPermite(acao) {
  const p = getPerfilAtual();
  if (p.acoes.includes('*')) return true; // admin
  return p.acoes.includes(acao);
}
// Compatibilidade: verifica se o slug do perfil está na lista (legado)
function papelPermite(papeis) { return papeis.includes(getPerfilAtual().slug); }

// Retorna o plano do sistema atualmente selecionado
function getPlanoAtual() {
  const codigo = parseInt(document.getElementById('sysSelect')?.value);
  return (window._planoMap && codigo) ? (window._planoMap[codigo] || {slug:'nivel',features:['status','nivel','alertas']}) : {slug:'nivel',features:['status','nivel','alertas']};
}
// Verifica se a feature está disponível no plano atual (admin sempre true)
function planoPermite(feature) {
  if (window._isAdmin) return true;
  const p = getPlanoAtual();
  if (p.features.includes('*')) return true;
  return p.features.includes(feature);
}
// Retorna HTML de card bloqueado por plano para inserir no lugar de uma funcionalidade
function planoBloqueadoHTML(labelFeature) {
  const plano = getPlanoAtual();
  return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.65rem;padding:2.5rem 1rem;background:rgba(0,0,0,.18);border:1px dashed rgba(255,255,255,.1);border-radius:10px;text-align:center">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.25)" stroke-width="1.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
    <div style="font-size:.8rem;font-weight:600;color:rgba(255,255,255,.4)">${labelFeature} indisponível no plano <strong style="color:${plano.cor||'#6b8fad'}">${plano.nome}</strong></div>
    <div style="font-size:.7rem;color:rgba(255,255,255,.2)">Entre em contato com a AquaIOT para fazer upgrade</div>
  </div>`;
}
function recursoBloqueadoHTML(titulo, subtitulo) {
  return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.55rem;padding:1.6rem 1rem;background:rgba(0,0,0,.16);border:1px dashed rgba(255,255,255,.1);border-radius:10px;text-align:center">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
    <div style="font-size:.78rem;font-weight:600;color:rgba(255,255,255,.42)">${titulo}</div>
    <div style="font-size:.68rem;color:rgba(255,255,255,.26);max-width:24rem;line-height:1.35">${subtitulo}</div>
  </div>`;
}
function acaoPermiteCodigo(codigo, acao) {
  if (window._isAdmin) return true;
  const p = (window._perfilMap || {})[codigo];
  if (!p) return false;
  if ((p.acoes || []).includes('*')) return true;
  return (p.acoes || []).includes(acao);
}
function planoPermiteCodigo(codigo, feature) {
  if (window._isAdmin) return true;
  const p = (window._planoMap || {})[codigo];
  if (!p) return false;
  if ((p.features || []).includes('*')) return true;
  return (p.features || []).includes(feature);
}

let refreshInterval;
let configSistema = null;
let lastStatusData = null;
let ioConfig = null;
let _bgCtrl = null; // AbortController para fase lenta
let _lastFetchTs = 0; // timestamp da última busca bem-sucedida
let _prevHidroHoje = null;   // último valor de hidro_hoje recebido
let _lastHidroChange = 0;    // timestamp da última mudança de hidro_hoje

// Chip de dados desatualizados — atualiza a cada 30s
setInterval(() => {
  const chip = document.getElementById('staleChip');
  if (!chip || !_lastFetchTs) return;
  const mins = Math.floor((Date.now() - _lastFetchTs) / 60000);
  if (mins >= 2) {
    chip.style.display = '';
    chip.textContent = `⏳ ${mins}m atrás`;
  } else {
    chip.style.display = 'none';
  }
}, 30000);

function clearConsumoUI(){
  const el=id=>document.getElementById(id);
  [chartSup,chartInf].forEach(c=>{if(c){c.data.labels=[];c.data.datasets[0].data=[];c.update('none');}});
  ['kpiSup30','kpiSupMedia','kpiInf30','kpiInfMedia','kpiConsumoHoje','kpiConsumoHojeL'].forEach(id=>{if(el(id))el(id).textContent='--';});
  const h=el('hidroReadVal'); if(h) h.innerHTML='--<span class="ar-runit"> L</span>';
  const dm=el('diagHidro'); if(dm) dm.textContent='-- L';
}

// ── VISÃO GERAL (multi-sistema) ────────────────────────────────────────────────
let _ovSistemas = [];        // lista completa de sistemas do usuário
let _ovStatus   = {};        // codigo → {online, nivelSup, nivelInf, update}
let _ovInterval = null;

let _ovCountdown = 60;
let _ovCountTimer = null;

/** Opção vazia no select — evita o browser “snapar” no 1.º sistema sem carregar o painel. */
function _ensureOvSelectPlaceholder() {
  const sel = document.getElementById('sysSelect');
  if (!sel) return;
  let ph = sel.querySelector('option[data-ov-ph="1"]');
  if (!ph) {
    ph = document.createElement('option');
    ph.value = '';
    ph.dataset.ovPh = '1';
    ph.textContent = 'Visão geral — escolha um sistema';
    sel.insertBefore(ph, sel.firstChild);
  }
  sel.value = '';
}

function _clearOvSelectPlaceholder() {
  document.getElementById('sysSelect')?.querySelector('option[data-ov-ph="1"]')?.remove();
}

function _resolveDashCodigo() {
  const sel = document.getElementById('sysSelect');
  const fromSel = parseInt(sel?.value || '', 10);
  if (fromSel > 0) return fromSel;
  const saved = parseInt(sessionStorage.getItem('aq_last_sistema_mcd') || '0', 10);
  if (saved > 0) return saved;
  return _ovSistemas[0]?.codigo || null;
}

function showOverview() {
  clearInterval(refreshInterval);
  document.getElementById('mainContent').style.display = 'none';
  document.getElementById('loadingOverlay').classList.add('fade');
  document.getElementById('overviewPanel').style.display = '';
  _ensureOvSelectPlaceholder();
  renderOvCards();
  loadOvStatus();
  _startOvRefresh();
}

function hideOverview() {
  document.getElementById('overviewPanel').style.display = 'none';
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
  _ovInterval = null;
  const mc = document.getElementById('mainContent');
  if (mc && document.body.classList.contains('dash-loaded')) {
    mc.style.display = 'grid';
  }
}

function dashLteOpenMonitor() {
  hideOverview();
  _clearOvSelectPlaceholder();
  const cod = _resolveDashCodigo();
  if (cod) loadDashboard(cod);
}

function _startOvRefresh() {
  clearInterval(_ovInterval);
  clearInterval(_ovCountTimer);
  _ovCountdown = 60;
  _updateOvCountdown();
  _ovCountTimer = setInterval(() => {
    _ovCountdown--;
    _updateOvCountdown();
    if (_ovCountdown <= 0) {
      _ovCountdown = 60;
      loadOvStatus();
    }
  }, 1000);
}

function _updateOvCountdown() {
  const el = document.getElementById('ovCountdown');
  if (el) el.textContent = 'Atualiza em ' + _ovCountdown + 's';
}

async function loadOvStatus() {
  try {
    const handles = _ovSistemas.map(s => {
      const ok = acaoPermiteCodigo(s.codigo, 'status') && planoPermiteCodigo(s.codigo, 'status');
      return ok
        ? api('status', `&codigo=${s.codigo}`, 8000).then(d => ({ codigo: s.codigo, d })).catch(() => ({ codigo: s.codigo, d: null }))
        : Promise.resolve({ codigo: s.codigo, d: null });
    });
    const results = await Promise.all(handles);
    results.forEach(({ codigo, d }) => {
      const ss = d?.status_sistema ?? null;
      let saidas = [];
      try { saidas = Array.isArray(ss?.saidasDigitais) ? ss.saidasDigitais : JSON.parse(ss?.saidasDigitais ?? '[]'); } catch(e) {}
      _ovStatus[codigo] = {
        online:   !!ss,
        nivelSup: ss?.nivelPrcTanqueSuperior ?? null,
        nivelInf: ss?.nivelPrcTanqueInferior ?? null,
        saidas:   saidas,
        update:   d?.data_update ?? null,
      };
    });
    renderOvCards();
    const now = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const el = document.getElementById('ovLastUpdate');
    if (el) el.textContent = 'Atualizado às ' + now;
    _ovCountdown = 60;
    _updateOvCountdown();
  } catch(e) {}
}

function renderOvCards() {
  const el = document.getElementById('ovGrid');
  if (!el || !_ovSistemas.length) return;

  const vis = window.LteDashVis || {};
  const miniTank = (pct, variant, uid) => vis.svgMiniTank ? vis.svgMiniTank(pct, variant, uid) : '';
  const miniPump = (state, uid) => vis.svgMiniPump ? vis.svgMiniPump(state, uid) : '';

  el.innerHTML = _ovSistemas.map(s => {
    const st     = _ovStatus[s.codigo] || {};
    const online  = st.online;
    const dotClr  = online === undefined ? 'var(--muted)' : (online ? '#00d97e' : '#ff4d4d');
    const stLbl   = online === undefined ? '...' : (online ? 'Online' : 'Offline');
    const ns      = st.nivelSup;
    const ni      = st.nivelInf;
    const saidas  = st.saidas || [];

    const tanksHtml = (ns !== null || ni !== null) ? `
      <div class="lte-ov-card__tanks">
        ${ns !== null ? `<div class="lte-ov-card__tank">${miniTank(ns, 'sup', s.codigo)}<span class="lte-ov-card__tank-lbl">Superior</span></div>` : ''}
        ${ni !== null ? `<div class="lte-ov-card__tank">${miniTank(ni, 'inf', s.codigo)}<span class="lte-ov-card__tank-lbl">Inferior</span></div>` : ''}
      </div>` : '';

    const bombasHtml = (() => {
      const ativas = saidas.slice(0, 3).map((v, i) => ({ i, v })).filter(b => b.v !== undefined && b.v !== null);
      if (!ativas.length) return '';
      const chips = ativas.map(({ i, v }) => {
        const isOn   = v === 1;
        const isFail = v === 2;
        const cls    = isFail ? 'fail' : (isOn ? 'on' : 'off');
        const lbl    = isFail ? 'Falha' : (isOn ? 'Ligada' : 'Standby');
        return `<div class="lte-ov-pump-chip lte-ov-pump-chip--${cls}">
          ${miniPump(v, s.codigo + '_b' + i)}
          <div class="lte-ov-pump-chip__body"><span class="lte-ov-pump-chip__id">B${i + 1}</span><span class="lte-ov-pump-chip__st">${lbl}</span></div>
        </div>`;
      }).join('');
      return `<div class="lte-ov-card__pumps"><span class="lte-ov-card__pumps-lbl">Bombas</span><div class="lte-ov-card__pumps-row">${chips}</div></div>`;
    })();

    const nome = s.alias || s.idtexto;
    const nomeDisplay = (s.local ? s.local + ' — ' : '') + nome;

    return `<div class="col-xl-3 col-lg-4 col-md-6"><article class="lte-ov-card h-100" onclick="hideOverview();loadDashboard(${s.codigo})">
      <header class="lte-ov-card__head">
        <div class="lte-ov-card__title-wrap">
          <h3 class="lte-ov-card__name" title="${esc(nomeDisplay)}">${esc(nome)}</h3>
          ${s.local ? `<p class="lte-ov-card__local">${esc(s.local)}</p>` : ''}
        </div>
        <span class="lte-ov-card__status" style="--ov-st:${dotClr}"><span class="lte-ov-card__dot"></span>${stLbl}</span>
      </header>
      ${tanksHtml}
      ${ns === null && ni === null && online ? '<p class="lte-ov-card__wait">Aguardando leitura…</p>' : ''}
      ${bombasHtml}
    </article></div>`;
  }).join('');
}

async function loadDashboard(codigo, silent=false){
  if(!codigo)return;
  sessionStorage.setItem('aq_last_sistema_mcd', String(codigo));
  clearInterval(refreshInterval);
  hideOverview();
  _clearOvSelectPlaceholder();
  // Atualiza título da aba com alias/nome do sistema selecionado
  const _selOpt = document.getElementById('sysSelect');
  if (_selOpt) {
    _selOpt.value = String(codigo);
    const _opt = _selOpt.querySelector(`option[value="${codigo}"]`);
    if (_opt) document.title = 'AquaIOT — ' + _opt.textContent;
  }
  // Atualiza link do Histórico com o sistema atual
  const lh = document.getElementById('linkHistorico');
  if (lh) lh.href = `historico.php?sistema=${codigo}`;
  const mlh = document.getElementById('mobLinkHistorico');
  if (mlh) mlh.href = `historico.php?sistema=${codigo}`;
  const lr = document.getElementById('linkRelatorio');
  if (lr) lr.href = `relatorio.php?codigo=${codigo}`;
  const mlr = document.getElementById('mobLinkRelatorio');
  if (mlr) mlr.href = `relatorio.php?codigo=${codigo}`;
  // Exibe badge do plano no nav
  const planoAtual = (window._planoMap || {})[codigo];
  const planoBadgeEl = document.getElementById('planoBadgeNav');
  if (planoBadgeEl && planoAtual) {
    planoBadgeEl.textContent = planoAtual.nome;
    planoBadgeEl.style.color = planoAtual.cor || '#6b8fad';
    planoBadgeEl.style.borderColor = (planoAtual.cor || '#6b8fad') + '55';
    planoBadgeEl.style.display = '';
  }
  const canAlertas = acaoPermiteCodigo(codigo, 'alertas_get') && planoPermiteCodigo(codigo, 'alertas');
  if (canAlertas) {
    api('alertas_get', `&sistema=${codigo}`, 5000).then(t => {
      if (t.ok) _alertThresholds = { nivel_sup_warn: t.nivel_sup_warn, nivel_sup_crit: t.nivel_sup_crit, nivel_inf_warn: t.nivel_inf_warn, nivel_inf_crit: t.nivel_inf_crit };
    }).catch(() => {});
  }
  // Reseta estado de alertas ao trocar de sistema para não suprimir alertas válidos
  if (!silent) {
    Object.keys(_alertState).forEach(k => delete _alertState[k]);
    _infAbastTrack = { ref: null, refTs: null, alerted: false };
  }
  if(!silent){
    clearConsumoUI();
    configSistema=null; lastStatusData=null;
    document.getElementById('mainContent').style.display='none';
    const lo=document.getElementById('loadingOverlay');
    lo.classList.remove('fade'); lo.style.opacity='1'; lo.style.pointerEvents='auto';
  }
  const canStatus = acaoPermiteCodigo(codigo, 'status') && planoPermiteCodigo(codigo, 'status');
  const canDashboard = acaoPermiteCodigo(codigo, 'dashboard') && planoPermiteCodigo(codigo, 'status');
  const canEventos = acaoPermiteCodigo(codigo, 'eventos') && planoPermiteCodigo(codigo, 'eventos');
  const mc = document.getElementById('mainContent');
  if (mc) {
    let g = document.getElementById('dashPermGate');
    if (!g) { g = document.createElement('div'); g.id = 'dashPermGate'; mc.insertBefore(g, mc.firstChild); }
    if (!canStatus && !window._isAdmin) {
      g.innerHTML = recursoBloqueadoHTML('Monitoramento em tempo real', 'O seu perfil ou o plano do condomínio não inclui a leitura de status. Contacte o administrador ou a AquaIOT.');
      g.style.display = 'block';
    } else { g.innerHTML = ''; g.style.display = 'none'; }
  }
  try{
    const [sRes,dRes,eRes]=await Promise.all([
      canStatus ? api('status',`&codigo=${codigo}`) : Promise.resolve(null),
      canDashboard ? api('dashboard',`&codigo=${codigo}`) : Promise.resolve({ _noPerm: true }),
      canEventos ? api('eventos',`&codigo=${codigo}`) : Promise.resolve({ _noPerm: true }),
    ]);
    lastStatusData = sRes;
    if (sRes?.status_sistema) {
      _lastFetchTs = Date.now();
      const chip = document.getElementById('staleChip');
      if (chip) chip.style.display = 'none';
    }
    try{ if (sRes) renderStatus(sRes); }catch(e){console.error('renderStatus',e);}
    if (canStatus && sRes?.error && !silent) {
      showToast('Tempo real indisponível', 'Não foi possível obter status do equipamento (Monitron). Gráficos históricos podem continuar visíveis.', 'warn', 9000);
    }
    try{ renderDashboard(canDashboard ? dRes : { _noPerm: true }); }catch(e){console.error('renderDashboard',e);}
    try{ renderEventos(canEventos ? eRes : { _noPerm: true }); }catch(e){console.error('renderEventos',e);}
  }catch(e){console.error(e);}
  if(!silent){
    document.getElementById('mainContent').style.display='grid';
    document.body.classList.add('dash-loaded');
    const lo=document.getElementById('loadingOverlay');
    lo.style.opacity='0'; lo.style.pointerEvents='none'; lo.classList.add('fade');
  }
  refreshInterval=setInterval(()=>loadDashboard(codigo,true),30000);
  // Background: config + consumos (não bloqueiam o dashboard)
  if(_bgCtrl) _bgCtrl.abort();
  _bgCtrl = new AbortController();
  const bgSig = _bgCtrl.signal;
  const canCfg = acaoPermiteCodigo(codigo, 'sistema_config') && planoPermiteCodigo(codigo, 'configuracao');
  const canVol = acaoPermiteCodigo(codigo, 'consumo') && planoPermiteCodigo(codigo, 'consumo');
  const canAut = acaoPermiteCodigo(codigo, 'autonomia_get') && planoPermiteCodigo(codigo, 'autonomia');
  const cardAut = document.getElementById('cardAutonomia');
  if (cardAut) cardAut.style.display = canAut ? '' : 'none';
  Promise.all([
    canCfg ? api('sistema_config',`&codigo=${codigo}`,8000,bgSig) : Promise.resolve(null),
    canVol ? api('consumo_volume',`&codigo=${codigo}&tipo=sup`,14000,bgSig) : Promise.resolve({ _noPerm: true }),
    canVol ? api('consumo_volume',`&codigo=${codigo}&tipo=inf`,14000,bgSig) : Promise.resolve({ _noPerm: true }),
    canAut ? api('autonomia_get',`&codigo=${codigo}`,10000,bgSig) : Promise.resolve({ ok: false }),
  ]).then(([cfgRes,cSup,cInf,autRes])=>{
    if(bgSig.aborted) return;
    const cfg = cfgRes.config_sistema ?? null;
    if(cfg){
      // Normaliza formato: aninhado {configuracao:{...}} ou plano {habilitaBomba1:...}
      if(!cfg.configuracao){const {calibracao:_cal,...rest}=cfg;configSistema={configuracao:rest,calibracao:_cal??null};}
      else{configSistema=cfg;}
      if(lastStatusData) renderStatus(lastStatusData);
    }
    renderConsumo(cSup,cInf);
    renderAutonomia(autRes);
  });
}

function renderAutonomia(d) {
  const card = document.getElementById('cardAutonomia');
  if (!card) return;
  const temDados = d && d.ok && (d.capacidade_m3_sup !== null || d.capacidade_m3_inf !== null);
  if (!temDados) { card.style.display = 'none'; return; }
  card.style.display = '';

  // Thresholds configurados por sistema (usados tanto no card quanto no toast)
  const limCrit  = d.autonomia_critico_h ?? 6;
  const limAviso = d.autonomia_aviso_h   ?? 12;

  const fmtH = h => {
    if (h === null) return { txt: '—', sub: 'sem dados', cor: 'var(--muted)' };
    const fmt = h >= 48 ? Math.round(h/24)+'d'
              : h >= 24 ? Math.round(h/24)+'d '+Math.round(h%24)+'h'
              : Math.round(h)+'h';
    if (h > limAviso) return { txt: fmt, sub: Math.round(h)+'h · suficiente', cor: '#00d97e' };
    if (h > limCrit)  return { txt: fmt, sub: 'atenção — verificar reabastecimento', cor: '#f5a623' };
    return { txt: fmt, sub: 'crítico — reabastecer', cor: '#f0445a' };
  };

  // Autonomia total: soma dos volumes / consumo diário conjunto
  // vol_total_m3 = (nivel_sup_pct/100 * cap_sup) + (nivel_inf_pct/100 * cap_inf)
  // consumo_diario = consumo_medio_m3_mes / 30
  let autonomiaTotal = null;
  const capSup = d.capacidade_m3_sup;
  const capInf = d.capacidade_m3_inf;
  const nSup   = d.nivel_sup_pct;
  const nInf   = d.nivel_inf_pct;
  const consumoDiario = d.consumo_medio_m3_mes > 0 ? d.consumo_medio_m3_mes / 30 : 0;
  if (consumoDiario > 0) {
    let volTotal = 0, temCap = false;
    if (capSup !== null && nSup !== null) { volTotal += (nSup / 100) * capSup; temCap = true; }
    if (capInf !== null && nInf !== null) { volTotal += (nInf / 100) * capInf; temCap = true; }
    if (temCap) autonomiaTotal = (volTotal / consumoDiario) * 24; // em horas
  }

  const total = fmtH(autonomiaTotal);
  const sup   = fmtH(d.autonomia_h_sup);
  const inf   = fmtH(d.autonomia_h_inf);

  const tv  = document.getElementById('autonomiaTotalVal');
  const ts  = document.getElementById('autonomiaTotalSub');
  const sv  = document.getElementById('autonomiaSupVal');
  const ss  = document.getElementById('autonomiaSupSub');
  const iv  = document.getElementById('autonomiaInfVal');
  const is  = document.getElementById('autonomiaInfSub');
  const badge = document.getElementById('autonomiaBadge');
  const info  = document.getElementById('autonomiaConsumoInfo');

  if (tv) { tv.textContent = total.txt; tv.style.color = total.cor; }
  if (ts)   ts.textContent = total.sub;
  if (sv) { sv.textContent = sup.txt; sv.style.color = sup.cor; }
  if (ss)   ss.textContent = sup.sub;
  if (iv) { iv.textContent = inf.txt; iv.style.color = inf.cor; }
  if (is)   is.textContent = inf.sub;

  if (badge) {
    if (autonomiaTotal !== null) {
      const fc = fmtH(autonomiaTotal);
      badge.textContent = fc.txt; badge.style.color = fc.cor;
    } else {
      badge.textContent = 'sem consumo'; badge.style.color = 'var(--muted)';
    }
  }

  // Quando não há consumo: mostrar volume disponível no lugar da autonomia
  if (d.sem_consumo) {
    const volT = (d.vol_atual_m3_sup ?? 0) + (d.vol_atual_m3_inf ?? 0);
    if (tv) { tv.textContent = volT.toFixed(1)+' m³'; tv.style.color = 'var(--cyan)'; }
    if (ts)   ts.textContent = 'volume disponível · sem histórico de consumo';
  }

  // Alerta toast (opção 3): usa thresholds configurados por sistema
  if (autonomiaTotal !== null && typeof showToast === 'function') {
    if (autonomiaTotal < limCrit)       showToast('Autonomia Hídrica Crítica', `Menos de ${limCrit}h de água disponível (${total.txt})`, 'crit', 12000);
    else if (autonomiaTotal < limAviso) showToast('Autonomia Baixa', `Menos de ${limAviso}h de autonomia total (${total.txt})`, 'warn', 8000);
  }

  if (info) {
    const partes = [];
    if (d.consumo_fonte === 'hidrometro')    partes.push(`Consumo médio: ${d.consumo_medio_m3_mes.toFixed(1)} m³/mês`);
    else if (d.consumo_fonte === 'estimado') partes.push(`Consumo estimado: ${d.consumo_diario_m3} m³/dia`);
    else                                     partes.push('Sem dados de consumo');
    if (d.vol_atual_m3_sup !== null) partes.push(`Vol. sup: ${d.vol_atual_m3_sup} m³`);
    if (d.vol_atual_m3_inf !== null) partes.push(`Vol. inf: ${d.vol_atual_m3_inf} m³`);
    info.textContent = partes.join(' · ');
  }
}

function renderStatus(data){
  const s=data?.status_sistema; if(!s)return;

  const nSup=parseInt(s.nivelPrcTanqueSuperior??s.nivelPrc??0);
  const nInf=parseInt(s.nivelPrcTanqueInferior??s.nivelPrcInf??0);
  const vSup=s.volumeNivelTanqueSuperior??null;
  const vInf=s.volumeNivelTanqueInferior??null;
  const h1=parseFloat(s.hidrometro1??s.hidrometro??0);
  const h2=parseFloat(s.hidrometro2??0);
  const hFinal=h1>0?h1.toFixed(2):h2>0?h2.toFixed(2):'--';
  const ea1=s.EntradaAnalogica1??s.entradaAnalogica1??null;
  const ea2=s.EntradaAnalogica2??s.entradaAnalogica2??null;
  const vazao=s.vazaoLitroDiaH1??s.vazao??null;
  const online=s.ip_local&&s.ip_local!=='0.0.0.0';

  // NAV
  const utEl=document.getElementById('updateTime');if(utEl)utEl.textContent=data.data_update??'--';
  const nb=document.getElementById('onlinePill'); if(nb){nb.style.display='inline-flex';nb.className='pill '+(online?'':'off');}
  const otEl=document.getElementById('onlineText');if(otEl)otEl.textContent=online?'Online':'Offline';

  // WAN pill — busca status da internet do MikroTik vinculado (fire-and-forget)
  const _wanCodigo = document.getElementById('sysSelect')?.value;
  const _wanOk = _wanCodigo && acaoPermiteCodigo(parseInt(_wanCodigo, 10), 'status') && planoPermiteCodigo(parseInt(_wanCodigo, 10), 'status');
  if (_wanOk) api('rede_wan',`&codigo=${_wanCodigo}`).then(wan => {
    const pill = document.getElementById('wanPill');
    const txt  = document.getElementById('wanText');
    if (!pill || !txt) return;
    if (!wan || wan.sem_dispositivo) {
      pill.style.display = 'none';
      const qEl = document.getElementById('sysQuedasInternet');
      if (qEl) { qEl.textContent = 'N/A'; qEl.style.color = 'var(--txt3)'; }
      return;
    }
    pill.style.display = 'inline-flex';
    if (wan.sem_dados) {
      txt.textContent = 'Sem dados';
      pill.style.color = 'var(--txt3)';
      return;
    }
    const isUp = wan.wan_status === 1;
    const lat  = wan.latencia_ms != null ? ' · ' + wan.latencia_ms.toFixed(0) + 'ms' : '';
    txt.textContent = (isUp ? 'OK' : 'Offline') + lat;
    pill.style.color      = isUp ? 'var(--green)' : 'var(--red)';
    pill.style.borderColor = isUp ? 'rgba(0,230,118,.25)' : 'rgba(255,68,68,.25)';
    pill.style.background  = isUp ? 'rgba(0,230,118,.06)' : 'rgba(255,68,68,.06)';
    pill.title = `Internet no local · Atualizado: ${wan.coletado_em ?? '—'}`;
    // Quedas hoje
    const qEl = document.getElementById('sysQuedasInternet');
    if (qEl) {
      const q = wan.quedas_hoje ?? 0;
      qEl.textContent = q + (q === 1 ? ' queda' : ' quedas');
      qEl.style.color = q === 0 ? 'var(--green)' : q <= 2 ? 'var(--yellow)' : 'var(--red)';
    }
    // Alerta visual + browserNotify quando WAN fica offline (uma vez por sessão)
    if (!isUp && !_alertState['wan_offline']) {
      _alertState['wan_offline'] = true;
      showToast('Internet Offline', 'Sem conexão WAN no local do equipamento.', 'warn', 8000);
      browserNotify('AquaIOT — Internet Offline', 'Sem conexão WAN no local do equipamento.');
    } else if (isUp) { delete _alertState['wan_offline']; }
  }).catch(() => {});

  // Reservat�rios
  setReservoir('sup',nSup); setReservoir('inf',nInf);
  // Sincronizar col-dir reservatórios
  function setRC(prefix, n, max, min, crit, vol, ea){
    const c=lvlClass(n),col=c==='ok'?(prefix==='sup'?'var(--cyan)':'var(--blue)'):c==='warn'?'var(--yellow)':'var(--red)';
    const cap=prefix==='sup'?'Sup':'Inf';
    const lvEl=document.getElementById(prefix+'Lv');if(lvEl){lvEl.textContent=n+'%';lvEl.style.color=col;}
    const bEl=document.getElementById(prefix+'Badge');
    const[bc,bl]=badgeInfo(n);if(bEl){bEl.className='sbadge '+bc.replace('badge-','b-');bEl.textContent=bl;}
    const ids={Max:prefix+'Max',Min:prefix+'Min',Crit:prefix+'Crit',Vol:prefix+'Vol',EA:prefix+'EA'};
    if(document.getElementById(ids.Max))document.getElementById(ids.Max).textContent=max?max+'%':'--';
    if(document.getElementById(ids.Min))document.getElementById(ids.Min).textContent=min?min+'%':'--';
    if(document.getElementById(ids.Crit))document.getElementById(ids.Crit).textContent=crit?crit+'%':'--';
    if(document.getElementById(ids.Vol))document.getElementById(ids.Vol).textContent=vol!==null?vol+' L':'--';
    if(document.getElementById(ids.EA))document.getElementById(ids.EA).textContent=ea!=null?parseFloat(ea).toFixed(2)+' V':'--';
    // Tanque SVG — viewBox 300x480, água y=60..420, height=360
    const pct=Math.max(0,Math.min(100,n));
    const wH=Math.round((pct/100)*360), wY=420-wH;
    const tF  =document.getElementById(`tank${cap}Fill`);
    const tWG =document.getElementById(`tank${cap}WaveG`);
    const tP  =document.getElementById(`tank${cap}Pct`);
    const tGA =document.getElementById(`tank${cap}GradA`);
    const tGB =document.getElementById(`tank${cap}GradB`);
    const tGlw=document.getElementById(`tank${cap}Glow`);
    if(tF){tF.style.y=wY+'px';tF.style.height=wH+'px';}
    const tFG=document.getElementById(`tank${cap}FillGlow`);
    if(tFG){tFG.style.y=wY+'px';tFG.style.height=wH+'px';}
    const tWD=document.getElementById(`tank${cap}WaterDeep`);
    if(tWD){tWD.style.y=wY+'px';tWD.style.height=wH+'px';}
    const tWC=document.getElementById(`tank${cap}WaterClip`);
    if(tWC){tWC.setAttribute('height',wH);}
    const tWF=document.getElementById(`tank${cap}WaterFx`);
    if(tWF){tWF.style.transform='translateY('+wY+'px)';}
    else if(tWG)tWG.style.transform='translateY('+wY+'px)';
    const tLvl=document.getElementById(`tank${cap}LevelLine`);
    if(tLvl){tLvl.setAttribute('y1',wY);tLvl.setAttribute('y2',wY);}
    const tHud=document.getElementById(`tank${cap}HudBar`);
    if(tHud){tHud.setAttribute('y',wY);tHud.setAttribute('height',wH);}
    const tPctBg=document.getElementById(`tank${cap}PctBg`);
    if(tP){tP.textContent=pct+'%';}
    if(tPctBg){/* badge HTML — posição fixa via CSS */}
    const dataBar=document.getElementById(prefix+'DataBar');
    if(dataBar){dataBar.style.width=pct+'%';}
    // Cor por nível
    let wA,wB,gC;
    if(pct<20){wA='#ff4444';wB='#cc0000';gC='rgba(255,60,60,.15)';}
    else if(pct<50){wA='#ffcc44';wB='#cc7700';gC='rgba(255,180,0,.12)';}
    else{wA=prefix==='sup'?'#2dd4bf':'#60a5fa';wB=prefix==='sup'?'#0e7490':'#1e3a8a';gC=prefix==='sup'?'rgba(45,212,191,.1)':'rgba(96,165,250,.08)';}
    if(window.LteTankPro){
      window.LteTankPro.setLevel(prefix,pct,{top:wA,bottom:wB,accent:gC});
      window.LteTankPro.resizeAll();
    }
    if(tGA)tGA.setAttribute('stop-color',wA);
    if(tGB)tGB.setAttribute('stop-color',wB);
    if(tGlw)tGlw.setAttribute('fill',gC);
    const tankCard=document.querySelector(`.lte-tank-v2.${prefix==='sup'?'sup':'inf'}`);
    if(tankCard){
      tankCard.style.setProperty('--tank-pct', pct);
      tankCard.dataset.level = c;
      if(pct<20)tankCard.style.setProperty('--tank-accent','#ff4444');
      else if(pct<50)tankCard.style.setProperty('--tank-accent',prefix==='sup'?'#ffcc44':'#ffa500');
      else tankCard.style.setProperty('--tank-accent',prefix==='sup'?'#2dd4bf':'#60a5fa');
    }
  }
  const cfgSup2=configSistema?.configuracao?.reservatorioSuperior??{};
  const cfgInf2=configSistema?.configuracao?.reservatorioInferior??{};
  setRC('sup',nSup,cfgSup2.nivelMaximo,cfgSup2.nivelMinimo,cfgSup2.nivelAlarme,vSup,ea1);
  setRC('inf',nInf,cfgInf2.nivelMaximo,cfgInf2.nivelMinimo,cfgInf2.nivelAlarme,vInf,ea2);
  // Atualizar diagrama SVG
  let dSaidas=[];
  try{dSaidas=Array.isArray(s.saidasDigitais)?s.saidasDigitais:JSON.parse(s.saidasDigitais??'[]');}catch(e){}
  updateDiagrama(dSaidas,nSup,nInf,h1);

  // Parse entradasDigitais
  let entradas=[];
  try{entradas=Array.isArray(s.entradasDigitais)?s.entradasDigitais:JSON.parse(s.entradasDigitais??'[]');}catch(e){}

  // Card Estado do Painel (grupo='sistema')
  renderQuadroCard(entradas);

  // Sistema card
  const ipEl=document.getElementById('sysIp'); if(ipEl)ipEl.textContent=(online?s.ip_local:'--');
  const updEl=document.getElementById('sysUpdate'); if(updEl)updEl.textContent=data.data_update??'--';
  // sysQuedasInternet is populated via rede_wan callback above
  const sobEl=document.getElementById('sysOnlineBadge');
  if(sobEl){
    sobEl.className = 'lte-dash-pill' + (online ? ' lte-dash-pill--ok' : ' lte-dash-pill--danger');
    sobEl.textContent = online ? 'Online' : 'Offline';
  }

  // Equipamentos
  const cfg = configSistema?.configuracao ?? {};
  const ioCfgS = ioConfig?.saidas ?? {};
  const getSaidaNome = (i, def) => { const s = Array.isArray(ioCfgS) ? ioCfgS[i] : ioCfgS[String(i)]; return s?.label || def; };
  const nomes = [getSaidaNome(0,'Bomba 1'), getSaidaNome(1,'Bomba 2'), getSaidaNome(2,'Bomba 3')];
  const tempos=[s.tempoBomba1,s.tempoBomba2,s.tempoBomba3].map(t=>parseFloat(t??0));
  // habilitaBomba1/2/3 do config — "N" = desabilitada; sem config assume todas habilitadas
  const habilitadas = configSistema ? [
    cfg.habilitaBomba1 !== 'N',
    cfg.habilitaBomba2 !== 'N',
    cfg.habilitaBomba3 !== 'N',
  ] : [true, true, true];
  let saidas=[];
  try{saidas=Array.isArray(s.saidasDigitais)?s.saidasDigitais:JSON.parse(s.saidasDigitais??'[]');}catch(e){}

  if(saidas.length>0){
    const calibSup = configSistema?.calibracao?.reservatorioSuperior ?? {};
    const calibInf = configSistema?.calibracao?.reservatorioInferior ?? {};
    const eaMaxSup = calibSup.ValorEntradaAnalogica != null ? parseFloat(calibSup.ValorEntradaAnalogica) : null;
    const eaMaxInf = calibInf.ValorEntradaAnalogica != null ? parseFloat(calibInf.ValorEntradaAnalogica) : null;
    const parseEa = (v) => {
      if (v === null || v === undefined || v === '') return null;
      const n = parseFloat(v);
      return Number.isFinite(n) ? n : null;
    };
    const nmSup = cfgSup2.nivelMaximo != null && cfgSup2.nivelMaximo !== '' ? parseFloat(cfgSup2.nivelMaximo) : null;
    const nmInf = cfgInf2.nivelMaximo != null && cfgInf2.nivelMaximo !== '' ? parseFloat(cfgInf2.nivelMaximo) : null;
    checkAlerts(nSup, nInf, saidas, entradas, parseEa(ea1), parseEa(ea2), eaMaxSup, eaMaxInf,
      Number.isFinite(nmSup) ? nmSup : null, Number.isFinite(nmInf) ? nmInf : null);
    checkAbastecimento(nInf, saidas);
    renderEquipamentos(saidas,nomes,tempos,habilitadas,entradas);
    setTimeout(()=>{
      const hEl=document.getElementById('hidroReadVal');
      if(hEl)hEl.innerHTML=hFinal+'<span class="hidro-read-unit"> L</span>';
      const htEl=document.getElementById('hidroReadTime');
      if(htEl&&data.data_update)htEl.textContent='Atualizado: '+(data.data_update||'').substring(0,5);
    },80);
  } else if(Array.isArray(s.bombas)){
    renderBombasSimples(s.bombas);
    setTimeout(()=>{const hEl=document.getElementById('hidroReadVal');if(hEl)hEl.innerHTML=hFinal+'<span class="hidro-read-unit"> L</span>';},80);
  } else {
    document.getElementById('bombasRows').innerHTML='<div style="color:var(--dim);font-size:.78rem">Dados indispon\u00edveis</div>';
    document.getElementById('abastRows').innerHTML='<div style="color:var(--dim);font-size:.78rem">Dados indispon\u00edveis</div>';
  }
}

function renderDashboard(data){
  const alEl=document.getElementById('alarmBanner');
  const sysAlEl=document.getElementById('sysAlarm');
  if (data?._noPerm) {
    if (alEl) alEl.classList.add('hidden');
    if (sysAlEl) { sysAlEl.textContent = '—'; sysAlEl.className = 'sf-val'; sysAlEl.style.color = 'var(--muted)'; }
    return;
  }
  const al=(data?.alarme??[]).filter(a=>a&&a!=='Sem alarme');
  if(al.length){
    alEl.classList.remove('hidden');
    document.getElementById('alarmText').textContent=al.join(' \u00b7 ');
    if(sysAlEl){sysAlEl.textContent=al[0];sysAlEl.className='sf-val red';}
  } else {
    alEl.classList.add('hidden');
    if(sysAlEl){sysAlEl.textContent='Sem alarme';sysAlEl.className='sf-val green';}
  }
}

function renderConsumo(cSup, cInf){
  if (cSup?._noPerm || cInf?._noPerm) {
    const charts = document.getElementById('chartsWrap') || document.querySelector('.charts-section');
    if (charts) charts.innerHTML = recursoBloqueadoHTML('Gráficos de consumo', 'Função não incluída no seu perfil de acesso ou no plano do condomínio.');
    return;
  }
  // Plan lock: se qualquer resposta vier com upgrade:true, mostra lock em vez dos gráficos
  if (cSup?.upgrade || cInf?.upgrade) {
    const charts = document.getElementById('chartsWrap') || document.querySelector('.charts-section');
    if (charts) charts.innerHTML = planoBloqueadoHTML('Gráficos de consumo');
    return;
  }
  const fmt = v => parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})+' m³';
  const el  = id => document.getElementById(id);

  const applyChart = (cRes, chart, prefix) => {
    const consumos = cRes?.consumos ?? [];
    if (!consumos.length) return;
    updateChart(chart, consumos);
    const total = consumos.reduce((s,c) => s + parseFloat(c.valor||0), 0);
    const media = total / consumos.length;
    if(el(`kpi${prefix}30`))    el(`kpi${prefix}30`).textContent   = fmt(total);
    if(el(`kpi${prefix}Media`)) el(`kpi${prefix}Media`).textContent = 'Média '+fmt(media)+'/dia';
  };

  applyChart(cSup, chartSup, 'Sup');
  applyChart(cInf, chartInf, 'Inf');

  // Consumo hoje via hidrômetro (retornado apenas pelo tipo=sup; valor em Litros)
  if (cSup?.hidro_hoje != null) {
    const litros = parseFloat(cSup.hidro_hoje);
    const valL  = litros.toLocaleString('pt-BR', {maximumFractionDigits:0}) + ' L';
    const valM3 = (litros / 1000).toLocaleString('pt-BR', {minimumFractionDigits:3, maximumFractionDigits:3}) + ' m³';
    if (el('kpiConsumoHoje'))  el('kpiConsumoHoje').textContent  = valM3;
    if (el('kpiConsumoHojeL')) el('kpiConsumoHojeL').textContent = valL;
    const mEl = document.getElementById('diagHidro');
    if (mEl) mEl.textContent = valL;
    // Rastrear mudança de valor
    if (cSup.hidro_hoje !== _prevHidroHoje) {
      _prevHidroHoje = cSup.hidro_hoje;
      _lastHidroChange = Date.now();
    }
  } else {
    if (el('kpiConsumoHojeL')) el('kpiConsumoHojeL').textContent = '--';
    const mEl = document.getElementById('diagHidro');
    if (mEl) mEl.textContent = '-- L';
  }
}

function renderEventos(data){
  const list=document.getElementById('evList');
  if (data?._noPerm) {
    if (list) list.innerHTML = recursoBloqueadoHTML('Eventos recentes', 'Sem permissão no perfil ou no plano para listar eventos.');
    const evBadgeEl = document.getElementById('evBadge'); if (evBadgeEl) evBadgeEl.textContent = '—';
    return;
  }
  if (data?.upgrade) {
    if (list) list.innerHTML = planoBloqueadoHTML('Eventos');
    return;
  }
  const evs=data?.eventos??data?.data??[];
  const evBadgeEl=document.getElementById('evBadge');if(evBadgeEl)evBadgeEl.textContent=evs.length+' evento'+(evs.length!==1?'s':'');
  if(!evs.length){list.innerHTML='<div class="lte-ev-empty">Nenhum evento recente.</div>';return;}
  const iMap={
    'Falha':'&#x1F6A8;',
    'Cr\u00edtico':'&#x1F534;',
    'N\u00edvel alto':'&#x1F4A7;',
    'N\u00edvel':'&#x1F4A7;',
    'Bomba':'&#x2699;',
    'PERSONALIZADA':'&#x1F4CB;',
    'Ligou':'&#x26A1;',
    'Desligou':'&#x23F9;'
  };
  list.innerHTML=evs.slice(0,20).map(ev=>{
    const nome=ev.nome??ev.descricao??ev.texto??ev.evento??'--';
    const key=Object.keys(iMap).find(k=>nome.includes(k))||'';
    const icon=iMap[key]||'&#x1F4CB;';
    const tag=ev.status==='A'?'<span class="ev-tag ev-act">ATIVO</span>':'<span class="ev-tag ev-ok">OK</span>';
    const dt=ev.data_inicio_evento??ev.data_servidor??ev.datahora??'';
    const tm=dt?dt.substring(0,16).replace('T',' '):'';
    return `<div class="ev-item lte-ev-item">
      <span class="ev-ico lte-ev-item__icon">${icon}</span>
      <div class="lte-ev-item__body">
        <span class="ev-txt lte-ev-item__txt">${nome}${tag}</span>
        <span class="ev-tm lte-ev-item__time">${tm}</span>
      </div>
    </div>`;
  }).join('');
}

async function doLogout(){await fetch('api/?action=logout');location.href='login.php';}

// Força ocultação da mob-nav em portrait via JS (media query inconsistente em alguns browsers)
function _updateOrientationClass() {
  const isPortrait = window.innerHeight > window.innerWidth;
  document.body.classList.toggle('portrait-mode', isPortrait);
}
window.addEventListener('resize', _updateOrientationClass);
window.addEventListener('orientationchange', _updateOrientationClass);
_updateOrientationClass();

function mobToggle(id) {
  // Dispensar overlay de rotação ao interagir com o nav
  const overlay = document.getElementById('rotateOverlay');
  if (overlay) overlay.style.display = 'none';

  const el = document.getElementById(id);
  if (!el) return;
  const willShow = !el.classList.contains('mob-visible');
  el.classList.toggle('mob-visible', willShow);
  if (willShow) setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 80);
  document.querySelectorAll(`.mob-btn[data-target="${id}"]`).forEach(b =>
    b.classList.toggle('active', willShow)
  );
}

init();

</script>

<!-- ══ PWA + Web Push ════════════════════════════════════════════════════ -->
<script>
// ── Converte base64url para Uint8Array (necessário para VAPID subscribe) ──────
function urlBase64ToUint8Array(b64) {
  const pad = '='.repeat((4 - b64.length % 4) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

// ── Estado do botão 🔔 ────────────────────────────────────────────────────────
function atualizarBtnPush(inscrito) {
  const btn = document.getElementById('btnPush');
  if (!btn) return;
  if (inscrito) {
    btn.textContent   = '🔔';
    btn.title         = 'Alertas ativos — clique para desativar';
    btn.style.color   = 'var(--cyan)';
    btn.style.borderColor = 'rgba(0,207,255,.4)';
  } else {
    btn.textContent   = '🔕';
    btn.title         = 'Ativar alertas no celular';
    btn.style.color   = 'var(--muted)';
    btn.style.borderColor = 'rgba(0,207,255,.15)';
  }
}

// ── Captura beforeinstallprompt o mais cedo possível (antes de qualquer await) ─
// O Chrome dispara esse evento muito antes do SW estar pronto — precisa ser
// capturado no topo, fora de qualquer função async, para não perder o evento.
window.addEventListener('beforeinstallprompt', e => {
  e.preventDefault();
  window._installPrompt = e;
  mostrarBannerInstalar();
});

// ── Inicializa Service Worker e verifica estado atual da subscription ─────────
let _swReg = null;

async function initPWA() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;

  try {
    _swReg = await navigator.serviceWorker.register('/aquaiot-v2/sw.js', { scope: '/aquaiot-v2/' });

    // Aguarda o SW ficar ativo antes de verificar subscription
    await navigator.serviceWorker.ready;

    // Verifica se já há subscription ativa
    const sub = await _swReg.pushManager.getSubscription();
    atualizarBtnPush(!!sub);

    // Se o evento já foi capturado antes do SW estar pronto, mostra o banner agora
    if (window._installPrompt && !document.getElementById('installBanner')) {
      mostrarBannerInstalar();
    }
  } catch (e) {
    console.warn('PWA init:', e);
  }
}

// ── Toggle: inscreve ou cancela push ─────────────────────────────────────────
async function togglePush() {
  if (!_swReg) {
    toast('Notificações não suportadas neste navegador.', 'error');
    return;
  }

  const sub = await _swReg.pushManager.getSubscription();

  if (sub) {
    // Já inscrito → cancela
    await sub.unsubscribe();
    await post('push_unsubscribe', { endpoint: sub.endpoint });
    atualizarBtnPush(false);
    toast('Alertas desativados.', 'success');
    return;
  }

  // Pede permissão
  const perm = await Notification.requestPermission();
  if (perm !== 'granted') {
    toast('Permissão de notificação negada.', 'error');
    return;
  }

  try {
    const novaSub = await _swReg.pushManager.subscribe({
      userVisibleOnly:      true,
      applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
    });

    await post('push_subscribe', {
      subscription:   novaSub.toJSON(),
      sistema_codigo: +document.getElementById('sysSelect')?.value || null,
    });

    atualizarBtnPush(true);
    toast('🔔 Alertas ativados! Push com app/PWA fechado: WAN, níveis e demais alertas do sistema selecionado.', 'success');

    // Envia notificação de teste para confirmar
    setTimeout(async () => {
      const r = await post('push_test', {});
      if (!r.ok) console.warn('push_test:', r.error);
    }, 1500);

  } catch (e) {
    console.error('Push subscribe error:', e);
    const msg = e.message?.includes('Registration failed')
      ? 'Falha no registro push. Tente recarregar a página.'
      : 'Erro ao ativar alertas: ' + e.message;
    toast(msg, 'error');
  }
}

// ── Banner "Adicionar à tela inicial" ─────────────────────────────────────────
function mostrarBannerInstalar() {
  if (sessionStorage.getItem('aq_banner_skip')) return;
  if (window.matchMedia('(display-mode: standalone)').matches) return; // já instalado

  const banner = document.createElement('div');
  banner.id = 'installBanner';
  banner.style.cssText = 'position:fixed;bottom:1rem;left:50%;transform:translateX(-50%);z-index:900;background:var(--bg2);border:1px solid rgba(0,207,255,.3);border-radius:12px;padding:.75rem 1.1rem;display:flex;align-items:center;gap:.75rem;box-shadow:0 4px 20px rgba(0,0,0,.5);max-width:340px;width:calc(100% - 2rem)';
  banner.innerHTML = `
    <div style="font-size:1.5rem">📲</div>
    <div style="flex:1">
      <div style="font-weight:700;font-size:.82rem;color:var(--txt)">Instalar AquaIOT</div>
      <div style="font-size:.72rem;color:var(--muted)">Adicione à tela inicial para acesso rápido</div>
    </div>
    <button onclick="instalarApp()" style="background:var(--cyan);color:#050b16;border:none;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;font-weight:700;cursor:pointer">Instalar</button>
    <button onclick="fecharBannerInstalar()" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1rem;padding:.2rem">×</button>`;
  document.body.appendChild(banner);
}

async function instalarApp() {
  if (!window._installPrompt) return;
  window._installPrompt.prompt();
  const { outcome } = await window._installPrompt.userChoice;
  if (outcome === 'accepted') fecharBannerInstalar();
}

function fecharBannerInstalar() {
  document.getElementById('installBanner')?.remove();
  sessionStorage.setItem('aq_banner_skip', '1');
}

// Suprime overlay de rotação quando rodando como PWA instalado
if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
  document.querySelectorAll('.rotate-overlay').forEach(el => el.style.display = 'none');
}

// Inicializa ao carregar
initPWA();
</script>

<script>
// ── Chamados no dashboard (cliente) ──────────────────────────────────────────
const _dashChamApi = (action, body) => fetch('/aquaiot-v2/api/?action='+action, {
  method: body ? 'POST' : 'GET',
  headers: body ? {'Content-Type':'application/json','X-CSRF-Token': window._csrfToken||''} : {},
  body: body ? JSON.stringify(body) : undefined
}).then(r => r.json());

let _dashChamThread = null;

function openChamadosModal() {
  const el = document.getElementById('modalChamados');
  if (el && typeof bootstrap !== 'undefined') {
    bootstrap.Modal.getOrCreateInstance(el).show();
  }
  dashChamSwitchTab('lista');
}

function dashChamSwitchTab(tab) {
  ['lista','novo','thread'].forEach(t => {
    const p = document.getElementById('dashChamPane-'+t);
    if (!p) return;
    const show = t === tab;
    if (t === 'thread') {
      p.classList.toggle('d-none', !show);
      p.classList.toggle('d-flex', show);
    } else {
      p.classList.toggle('d-none', !show);
      p.classList.remove('d-flex');
    }
    const b = document.getElementById('dashChamTab-'+t);
    if (b) b.classList.toggle('active', show);
  });
  if (tab === 'lista') dashChamCarregar();
}

async function dashChamCarregar() {
  const d = await _dashChamApi('chamado_listar');
  const lista = d.chamados || [];
  const el = document.getElementById('dashChamLista');
  if (!lista.length) { el.innerHTML = '<div style="text-align:center;color:var(--txt3);padding:1.5rem">Nenhum chamado aberto</div>'; return; }
  const STATUS = {aberto:'Aberto',em_andamento:'Em andamento',aguardando:'Aguardando',resolvido:'✅ Resolvido',fechado:'Fechado'};
  const PCOLOR = {baixa:'var(--txt3)',media:'var(--cyan)',alta:'#ffa500',urgente:'var(--red)'};
  el.innerHTML = lista.map(c => `
    <div onclick="dashChamAbrirThread(${c.id})" style="background:var(--bg3);border:1px solid var(--rim);border-radius:8px;padding:.65rem .9rem;cursor:pointer;transition:border-color .15s" onmouseover="this.style.borderColor='var(--cyan)'" onmouseout="this.style.borderColor='var(--rim)'">
      <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.25rem">
        <span style="font-size:.78rem;font-weight:600">${c.assunto}</span>
        <span style="flex:1"></span>
        <span style="font-size:.68rem;color:${PCOLOR[c.prioridade]}">${c.prioridade}</span>
        <span style="font-size:.68rem;color:var(--txt3)">${STATUS[c.status]||c.status}</span>
      </div>
      <div style="font-size:.68rem;color:var(--txt3)">#${c.id} · ${c.total_msgs} msg · ${c.ultima_msg?.slice(0,10)||c.criado_em?.slice(0,10)||''}</div>
    </div>`).join('');
}

async function dashChamAbrirThread(id) {
  _dashChamThread = id;
  const d = await _dashChamApi('chamado_get&id='+id);
  const c = d.chamado;
  document.getElementById('dashChamThreadTitulo').textContent = c.assunto;
  document.getElementById('dashChamThreadStatus').textContent  = c.status;
  const msgs = (c.mensagens||[]).map(m => {
    const isAdmin = m.is_admin == 1;
    return `<div style="display:flex;flex-direction:column;align-items:${isAdmin?'flex-end':'flex-start'}">
      <div style="max-width:85%;background:${isAdmin?'rgba(0,180,255,.1)':'var(--bg3)'};border:1px solid var(--rim);border-radius:9px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">${m.autor_nome||'?'} · ${m.criado_em?.slice(0,16).replace('T',' ')||''}</div>
        <div style="font-size:.8rem;white-space:pre-wrap">${m.mensagem.replace(/</g,'&lt;')}</div>
      </div>
    </div>`;
  }).join('');
  const msgsEl = document.getElementById('dashChamThreadMsgs');
  msgsEl.innerHTML = msgs || '<div style="color:var(--txt3);text-align:center;padding:1rem">Sem mensagens</div>';
  document.getElementById('dashChamThreadResp').value = '';
  dashChamSwitchTab('thread');
  setTimeout(() => { msgsEl.scrollTop = msgsEl.scrollHeight; }, 100);
}

async function dashChamEnviar() {
  const assunto   = document.getElementById('dashChamAssunto').value.trim();
  const mensagem  = document.getElementById('dashChamMensagem').value.trim();
  const categoria = document.getElementById('dashChamCategoria').value;
  const prioridade= document.getElementById('dashChamPrioridade').value;
  if (!assunto || !mensagem) { alert('Preencha assunto e descrição'); return; }
  const r = await _dashChamApi('chamado_abrir', { assunto, mensagem, categoria, prioridade });
  if (r.ok) {
    document.getElementById('dashChamAssunto').value  = '';
    document.getElementById('dashChamMensagem').value = '';
    dashChamSwitchTab('lista');
  } else alert(r.error || 'Erro ao abrir chamado');
}

async function dashChamResponder() {
  const msg = document.getElementById('dashChamThreadResp').value.trim();
  if (!msg || !_dashChamThread) return;
  const r = await _dashChamApi('chamado_responder', { chamado_id: _dashChamThread, mensagem: msg });
  if (r.ok) dashChamAbrirThread(_dashChamThread);
  else alert(r.error || 'Erro ao responder');
}

// Expõe csrfToken para as chamadas
document.addEventListener('DOMContentLoaded', () => {
  fetch('/aquaiot-v2/api/?action=me').then(r=>r.json()).then(d => { window._csrfToken = d.csrf || ''; });
});
</script>
