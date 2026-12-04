/**
 * Dashboard LTE — SVG visuais premium (bombas, mini-tanques, overview)
 */
(function (global) {
  'use strict';

  let _pumpSeq = 0;

  /** Bomba centrífuga industrial — render premium */
  function svgBomba(st, uid) {
    const on = st === 'on';
    const fail = st === 'fail';
    const pid = uid != null ? String(uid).replace(/\W/g, '_') : 'p' + (++_pumpSeq);

    const accent = on ? '#00e8ff' : fail ? '#ff6688' : '#8aa0b8';
    const accentDim = on ? '#0099cc' : fail ? '#cc3355' : '#5a7088';
    const steel1 = '#c8d4de';
    const steel2 = '#7a8a9a';
    const steel3 = '#4a5a6a';
    const motorHi = on ? '#2a5070' : fail ? '#502028' : '#2a3848';
    const motorLo = on ? '#142838' : fail ? '#301018' : '#141c28';
    const voluteHi = on ? '#1e4060' : fail ? '#4a1828' : '#1e2838';
    const voluteLo = on ? '#0e2030' : fail ? '#280810' : '#0c1218';

    const spin = on
      ? '<animateTransform attributeName="transform" type="rotate" from="0 0 0" to="360 0 0" dur=".95s" repeatCount="indefinite"/>'
      : '';

    const dischargeFlow = on
      ? `<g opacity=".9" filter="url(#gl_${pid})">
          <circle r="2.5" fill="#00e8ff"><animateMotion dur="1.2s" repeatCount="indefinite" path="M118,52 L118,28 L138,28"/></circle>
          <circle r="1.8" fill="#aaf0ff"><animateMotion dur="1s" repeatCount="indefinite" begin=".3s" path="M118,52 L118,28 L138,28"/></circle>
        </g>`
      : '';

    const suctionFlow = on
      ? `<circle cx="18" cy="108" r="2" fill="#5599ff"><animate attributeName="cx" values="34;8;34" dur="1.1s" repeatCount="indefinite"/></circle>`
      : '';

    const failPulse = fail
      ? `<circle cx="90" cy="88" r="52" fill="none" stroke="#ff5577" stroke-width="1.5" opacity=".45">
          <animate attributeName="r" values="44;58;44" dur="1.5s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values=".5;0;.5" dur="1.5s" repeatCount="indefinite"/>
        </circle>`
      : '';

    const blades = [0, 51, 103, 154, 206, 257, 309].map((a) =>
      `<path transform="rotate(${a})" d="M0,-2.5 C7,-12 14,-14 16,-5 C13,3 7,5 0,5 Z" fill="url(#imp_${pid})" stroke="${accent}" stroke-width=".3" opacity=".92"/>`
    ).join('');

    const motorFins = [0, 1, 2, 3, 4, 5, 6].map((i) =>
      `<line x1="${34 + i * 4.5}" y1="52" x2="${34 + i * 4.5}" y2="98" stroke="rgba(255,255,255,.07)" stroke-width=".8"/>`
    ).join('');

    return `<svg class="lte-pump-svg lte-pump-svg--${st}" width="120" height="108" viewBox="0 0 180 150" fill="none" aria-hidden="true">
      <defs>
        <linearGradient id="steel_${pid}" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${steel1}"/><stop offset="45%" stop-color="${steel2}"/><stop offset="100%" stop-color="${steel3}"/>
        </linearGradient>
        <linearGradient id="steelH_${pid}" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="${steel3}"/><stop offset="30%" stop-color="${steel1}"/><stop offset="70%" stop-color="${steel2}"/><stop offset="100%" stop-color="${steel3}"/>
        </linearGradient>
        <linearGradient id="motor_${pid}" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${motorHi}"/><stop offset="100%" stop-color="${motorLo}"/>
        </linearGradient>
        <linearGradient id="volute_${pid}" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="${voluteHi}"/><stop offset="100%" stop-color="${voluteLo}"/>
        </linearGradient>
        <linearGradient id="voluteSh_${pid}" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="rgba(255,255,255,.12)"/><stop offset="100%" stop-color="rgba(0,0,0,.2)"/>
        </linearGradient>
        <radialGradient id="imp_${pid}" cx="50%" cy="50%" r="50%">
          <stop offset="0%" stop-color="${accent}"/><stop offset="100%" stop-color="${accentDim}" stop-opacity=".4"/>
        </radialGradient>
        <radialGradient id="floor_${pid}" cx="50%" cy="50%" r="50%">
          <stop offset="0%" stop-color="${on ? 'rgba(0,232,255,.18)' : fail ? 'rgba(255,85,119,.12)' : 'rgba(100,130,160,.06)'}"/>
          <stop offset="100%" stop-color="transparent"/>
        </radialGradient>
        <filter id="gl_${pid}"><feGaussianBlur stdDeviation="1.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
        <filter id="sh_${pid}"><feDropShadow dx="0" dy="3" stdDeviation="4" flood-color="#000" flood-opacity=".45"/></filter>
      </defs>

      <!-- Piso / glow -->
      <ellipse cx="90" cy="138" rx="72" ry="10" fill="url(#floor_${pid})"/>
      <ellipse cx="90" cy="140" rx="64" ry="5" fill="rgba(0,0,0,.35)"/>

      <!-- Base -->
      <rect x="24" y="118" width="132" height="10" rx="3" fill="#1a2430" stroke="${accent}" stroke-width=".7" opacity=".9" filter="url(#sh_${pid})"/>
      <rect x="30" y="120" width="120" height="3" rx="1" fill="url(#steelH_${pid})" opacity=".5"/>

      <!-- Sucção horizontal -->
      <rect x="4" y="100" width="36" height="14" rx="4" fill="url(#steel_${pid})" stroke="#556677" stroke-width=".7"/>
      <circle cx="4" cy="107" r="7" fill="url(#volute_${pid})" stroke="url(#steel_${pid})" stroke-width="1.2"/>
      <rect x="8" y="103" width="4" height="8" rx="1" fill="rgba(255,255,255,.15)"/>
      ${suctionFlow}

      <!-- Recalque (elbow para cima) -->
      <path d="M112 48 L112 24 L142 24" stroke="url(#steel_${pid})" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
      <path d="M112 48 L112 24 L142 24" stroke="#556677" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" fill="none" opacity=".3"/>
      <path d="M112 48 L112 24 L142 24" stroke="${on ? accent : '#667788'}" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" fill="none" opacity="${on ? '.7' : '.25'}"/>
      <circle cx="142" cy="24" r="7" fill="url(#volute_${pid})" stroke="url(#steel_${pid})" stroke-width="1.2"/>
      ${dischargeFlow}

      <!-- Carcaça volute (3 camadas) -->
      <path d="M58 68 C58 52 72 42 92 42 C118 42 132 58 132 78 C132 104 114 122 90 122 C66 122 48 102 48 80 C48 72 52 68 58 68Z"
        fill="url(#volute_${pid})" stroke="${accent}" stroke-width="1.6" filter="url(#sh_${pid})"/>
      <path d="M62 74 C62 62 72 54 90 54 C108 54 120 66 120 80 C120 96 106 112 90 112 C74 112 60 98 60 82Z"
        fill="${voluteLo}" stroke="${accent}" stroke-width=".5" opacity=".85"/>
      <path d="M68 78 C68 68 76 62 90 62 C104 62 112 70 112 82 C112 92 102 104 90 104 C78 104 68 92 68 82Z"
        fill="url(#voluteSh_${pid})" opacity=".6"/>
      <!-- Espiral decorativa -->
      <path d="M90 62 C108 62 118 74 118 88 C118 98 108 108 96 108" fill="none" stroke="${accent}" stroke-width=".8" opacity="${on ? '.45' : '.15'}"/>

      <!-- Visor impeller -->
      <circle cx="90" cy="86" r="22" fill="rgba(0,0,0,.45)" stroke="${accent}" stroke-width="1.2"/>
      <circle cx="90" cy="86" r="20" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="1"/>
      <g transform="translate(90,86)">
        <g>${spin}${blades}
          <circle r="6" fill="${accent}" opacity=".95"/>
          <circle r="2.5" fill="#fff" opacity="${on ? '.65' : '.15'}"/>
        </g>
      </g>

      <!-- Acoplamento -->
      <rect x="52" y="78" width="14" height="22" rx="3" fill="#243040" stroke="url(#steel_${pid})" stroke-width=".8"/>

      <!-- Motor elétrico -->
      <rect x="22" y="48" width="36" height="58" rx="8" fill="url(#motor_${pid})" stroke="${accent}" stroke-width="1.4" filter="url(#sh_${pid})"/>
      ${motorFins}
      <rect x="26" y="54" width="28" height="14" rx="3" fill="${motorLo}" stroke="rgba(255,255,255,.08)" stroke-width=".5"/>
      <rect x="28" y="58" width="24" height="5" rx="1.5" fill="rgba(255,255,255,.06)"/>
      ${on ? '<rect x="30" y="60" width="20" height="2" rx="1" fill="#00e8ff" opacity=".8"><animate attributeName="opacity" values=".9;.25;.9" dur="2s" repeatCount="indefinite"/></rect>' : ''}
      <!-- Caixa de ligação -->
      <rect x="30" y="42" width="20" height="10" rx="3" fill="#1a2838" stroke="url(#steel_${pid})" stroke-width=".6"/>
      <!-- LED status -->
      <circle cx="40" cy="47" r="2.5" fill="${on ? '#00e676' : fail ? '#ff4466' : '#445566'}" filter="url(#gl_${pid})">
        ${on ? '<animate attributeName="opacity" values="1;.35;1" dur="2s" repeatCount="indefinite"/>' : fail ? '<animate attributeName="opacity" values="1;0;1" dur=".55s" repeatCount="indefinite"/>' : ''}
      </circle>

      ${failPulse}
    </svg>`;
  }

  function pumpCardHtml(o) {
    const st = o.disabled ? 'off' : (o.st || 'off');
    const stateCls = o.disabled ? 'disabled' : st;
    const extra = o.disabled ? ' lte-pump-card--disabled' : (st === 'on' ? ' on' : st === 'fail' ? ' fail' : '');
    const badge = o.disabled ? 'Desabilitada' : ({ on: 'Em operação', fail: 'Falha', off: 'Standby' }[st] || 'Standby');
    const badgeSt = o.disabled ? 'disabled' : st;
    const faults = (o.faults || []).map((f) => {
      const lbl = typeof f === 'string' ? f : f.l;
      return `<span class="lte-pump-card__fault">${lbl}</span>`;
    }).join('');
    const uid = o.uid != null ? o.uid : 'p' + (o.index != null ? o.index : 0);

    return `<article class="bomba-row lte-pump-card lte-pump-card--${stateCls}${extra}"${o.disabled ? ' style="opacity:.42;pointer-events:none"' : ''}>
      <header class="lte-pump-card__head">
        <span class="lte-pump-card__idx">B${(o.index != null ? o.index : 0) + 1}</span>
        <span class="lte-pump-card__badge lte-pump-card__badge--${badgeSt}">${badge}</span>
      </header>
      <div class="lte-pump-card__viz">${svgBomba(o.disabled ? 'off' : st, uid)}</div>
      <div class="lte-pump-card__body">
        <h3 class="lte-pump-card__name">${o.name || 'Bomba ' + ((o.index || 0) + 1)}</h3>
        ${faults ? `<div class="lte-pump-card__faults">${faults}</div>` : ''}
      </div>
      ${o.runtime ? `<footer class="lte-pump-card__foot"><span class="lte-pump-card__time"><i class="bi bi-clock"></i> ${o.runtime}</span></footer>` : ''}
    </article>`;
  }

  function svgMiniTank(pct, variant, uid) {
    const p = Math.max(0, Math.min(100, pct == null ? 0 : pct));
    const h = Math.round((p / 100) * 40);
    const y = 48 - h;
    const isSup = variant === 'sup';
    const id = uid != null ? String(uid) : variant;
    const c1 = p < 20 ? '#ff5555' : p < 40 ? '#ffb020' : (isSup ? '#00d4ff' : '#5a9cff');
    const c2 = p < 20 ? '#cc2222' : p < 40 ? '#cc7700' : (isSup ? '#0088cc' : '#2244aa');
    const label = isSup ? 'SUP' : 'INF';
    const clipId = 'miniClip_' + id + '_' + variant;
    const gradId = 'miniW_' + id + '_' + variant;
    return `<svg class="lte-ov-mini-tank lte-ov-mini-tank--${variant}" viewBox="0 0 48 64" width="48" height="64" aria-hidden="true">
      <defs>
        <clipPath id="${clipId}"><rect x="9" y="9" width="30" height="40" rx="7"/></clipPath>
        <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${c1}" stop-opacity=".88"/>
          <stop offset="100%" stop-color="${c2}"/>
        </linearGradient>
      </defs>
      <rect x="7" y="7" width="34" height="48" rx="11" fill="rgba(5,12,22,.92)" stroke="${c1}" stroke-width="1.1" opacity=".92"/>
      <g clip-path="url(#${clipId})">
        <rect x="9" y="${y}" width="30" height="${h || 0.5}" fill="url(#${gradId})"/>
        ${p > 5 ? `<path d="M9,${y} Q15,${y - 3.5} 24,${y} Q33,${y + 3.5} 39,${y} L39,${y + 4} Q24,${y + 8} 9,${y + 4}Z" fill="rgba(255,255,255,.28"><animateTransform attributeName="transform" type="translate" values="0 0;-5 0;0 0" dur="3.5s" repeatCount="indefinite"/></path>` : ''}
      </g>
      <rect x="9" y="9" width="30" height="40" rx="7" fill="none" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
      <text x="24" y="34" text-anchor="middle" fill="#fff" font-size="12" font-weight="800" font-family="system-ui,sans-serif">${p}%</text>
      <text x="24" y="58" text-anchor="middle" fill="${c1}" font-size="6.5" font-weight="700" letter-spacing="1">${label}</text>
    </svg>`;
  }

  function svgMiniPump(state, uid) {
    const on = state === 1;
    const fail = state === 2;
    const pid = uid != null ? String(uid).replace(/\W/g, '_') : 'mp' + (++_pumpSeq);
    const accent = on ? '#00e8ff' : fail ? '#ff5577' : '#5a7080';
    const spin = on
      ? '<animateTransform attributeName="transform" type="rotate" from="0 0 0" to="360 0 0" dur="1.2s" repeatCount="indefinite"/>'
      : '';
    return `<svg class="lte-ov-mini-pump lte-ov-mini-pump--${on ? 'on' : fail ? 'fail' : 'off'}" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true">
      <defs>
        <linearGradient id="mpb_${pid}" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="${on ? '#1a3450' : fail ? '#401820' : '#1a2430'}"/>
          <stop offset="100%" stop-color="${on ? '#0a1420' : fail ? '#200810' : '#0a0e14'}"/>
        </linearGradient>
      </defs>
      <ellipse cx="16" cy="18" rx="13" ry="11" fill="${on ? 'rgba(0,232,255,.12)' : fail ? 'rgba(255,85,119,.12)' : 'rgba(255,255,255,.04)'}"/>
      <rect x="10" y="4" width="12" height="8" rx="3" fill="url(#mpb_${pid})" stroke="${accent}" stroke-width=".8"/>
      <path d="M8 16 C8 12 12 10 16 10 C22 10 26 13 26 17 C26 23 22 26 16 26 C10 26 6 22 6 17Z" fill="url(#mpb_${pid})" stroke="${accent}" stroke-width=".9"/>
      <g transform="translate(16,18)">
        <g>${spin}
          <circle r="5" fill="none" stroke="${accent}" stroke-width=".8" opacity=".8"/>
          <path d="M0,-4 L1.2,-1 L4,0 L1.2,1 L0,4 L-1.2,1 L-4,0 L-1.2,-1Z" fill="${accent}" opacity=".75"/>
        </g>
      </g>
      <circle cx="16" cy="3" r="1.5" fill="${on ? '#00e676' : fail ? '#ff4466' : '#445566'}">
        ${on ? '<animate attributeName="opacity" values="1;.35;1" dur="1.8s" repeatCount="indefinite"/>' : ''}
      </circle>
    </svg>`;
  }

  global.svgBomba = svgBomba;
  global.LteDashVis = { svgBomba, svgMiniTank, svgMiniPump, pumpCardHtml };
})(typeof window !== 'undefined' ? window : globalThis);
