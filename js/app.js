'use strict';
// ============================================================
// AquaIOT — Helpers compartilhados entre todas as páginas
// Inclua este arquivo antes dos scripts específicos de cada página.
// ============================================================

// ── ESCAPE HTML ──────────────────────────────────────────────
function esc(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

// ── FORMATADORES DE DATA E COMPETÊNCIA ───────────────────────
function fmtComp(comp) {
    if (!comp || comp.length < 7) return comp || '—';
    const [y, m] = comp.split('-');
    const meses = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
    return (meses[parseInt(m, 10) - 1] || m) + '/' + y;
}

function fmtDate(d) {
    if (!d) return '—';
    const p = d.split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : d;
}

// ── FORMATADORES DE GRANDEZAS ─────────────────────────────────
function fmtRuntime(mins) {
    if (!mins || mins <= 0) return '';
    const h = Math.floor(mins / 60), m = Math.round(mins % 60);
    return h > 0 ? `${h}h${m > 0 ? ' ' + m + 'm' : ''}` : `${m}m`;
}

function fmtMinEnt(mins) {
    if (!mins || mins <= 0) return '0min';
    const h = Math.floor(mins / 60), m = Math.round(mins % 60);
    return h > 0 ? `${h}h${m > 0 ? ' ' + m + 'min' : ''}` : `${m}min`;
}

function fmtM3(v) {
    return parseFloat(v || 0).toLocaleString('pt-BR', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    }) + ' m³';
}

function fmtBRL(v) {
    return 'R$ ' + parseFloat(v || 0).toLocaleString('pt-BR', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });
}

// ── TOAST NOTIFICATION ───────────────────────────────────────
// Compatível com páginas que definem toast() própria — só define se não existir.
if (typeof toast === 'undefined') {
    window.toast = function(msg, type = 'info') {
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = [
            'position:fixed', 'bottom:24px', 'left:50%', 'transform:translateX(-50%)',
            'padding:10px 20px', 'border-radius:8px', 'font-size:.85rem',
            'z-index:9999', 'pointer-events:none', 'transition:opacity .4s ease',
            'background:' + (type === 'error' ? 'rgba(239,68,68,.9)' : 'rgba(0,212,255,.15)'),
            'border:1px solid ' + (type === 'error' ? 'rgba(239,68,68,.4)' : 'rgba(0,212,255,.3)'),
            'color:#fff',
        ].join(';');
        document.body.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 400); }, 3000);
    };
}

// ── API helpers (compartilhados entre dashboard.php, dashboard_nivel.php, etc.) ─
// Definidos apenas uma vez; dashboard.php pode redefinir _csrfToken após a carga.
if (typeof window._csrfToken === 'undefined') window._csrfToken = '';
if (typeof window.api === 'undefined') {
    window.api = (action, params='', timeoutMs=14000, externalSignal=null, fetchOpts={}) => {
        const ctrl = new AbortController();
        const tid = setTimeout(() => ctrl.abort(), timeoutMs);
        if (externalSignal) externalSignal.addEventListener('abort', () => ctrl.abort());
        const method = (fetchOpts.method || 'GET').toUpperCase();
        const headers = { ...(fetchOpts.headers || {}) };
        if (method === 'POST' && window._csrfToken) headers['X-CSRF-Token'] = window._csrfToken;
        return fetch(`api/?action=${action}${params}`, {
            signal: ctrl.signal, credentials: 'include', cache: 'no-store', ...fetchOpts, headers
        }).then(r => r.json()).catch(() => ({})).finally(() => clearTimeout(tid));
    };
}
if (typeof window.post === 'undefined') {
    window.post = (action, body) => window.api(action, '', 14000, null, {
        method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
    });
}
