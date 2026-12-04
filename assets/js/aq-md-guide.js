/**
 * Modal de guia Markdown (docs locais).
 * Uso: AqMdGuide.open({ url: 'docs/ADMIN-API-PARCEIROS.md', title: 'Guia admin' })
 */
(function (global) {
  'use strict';

  var STYLE_ID = 'aq-md-guide-style';
  var ROOT_ID = 'aqMdGuideRoot';
  var markedPromise = null;
  var currentBase = '';

  function injectStyles() {
    if (document.getElementById(STYLE_ID)) return;
    var css = document.createElement('style');
    css.id = STYLE_ID;
    css.textContent = [
      '#aqMdGuideRoot{position:fixed;inset:0;z-index:1200;display:none;align-items:center;justify-content:center;padding:1rem;background:rgba(8,16,28,.55);backdrop-filter:blur(4px)}',
      '#aqMdGuideRoot.is-open{display:flex}',
      '#aqMdGuideRoot .aq-md-dialog{width:min(880px,100%);max-height:90vh;display:flex;flex-direction:column;background:#fff;color:#1a2b3c;border-radius:14px;border:1px solid #d7e2ec;box-shadow:0 24px 60px rgba(15,23,42,.28);overflow:hidden}',
      '#aqMdGuideRoot .aq-md-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.95rem 1.15rem;border-bottom:1px solid #e2e8f0;background:#f8fafc}',
      '#aqMdGuideRoot .aq-md-head h3{margin:0;font-size:1rem;font-weight:700;color:#0f172a}',
      '#aqMdGuideRoot .aq-md-close{border:0;background:transparent;color:#64748b;font-size:1.2rem;cursor:pointer;border-radius:6px;padding:.15rem .45rem;line-height:1}',
      '#aqMdGuideRoot .aq-md-close:hover{color:#b91c1c;background:rgba(185,28,28,.08)}',
      '#aqMdGuideRoot .aq-md-body{padding:1.15rem 1.35rem 1.6rem;overflow:auto;font-size:.92rem;line-height:1.55}',
      '#aqMdGuideRoot .aq-md-body h1{font-size:1.45rem;margin:0 0 .85rem;color:#0f172a}',
      '#aqMdGuideRoot .aq-md-body h2{font-size:1.12rem;margin:1.4rem 0 .55rem;padding-top:.35rem;border-top:1px solid #e2e8f0;color:#0f172a}',
      '#aqMdGuideRoot .aq-md-body h3{font-size:1rem;margin:1.1rem 0 .4rem;color:#1e293b}',
      '#aqMdGuideRoot .aq-md-body p,#aqMdGuideRoot .aq-md-body li{color:#334155}',
      '#aqMdGuideRoot .aq-md-body a{color:#0077b6;font-weight:600}',
      '#aqMdGuideRoot .aq-md-body code{background:#e8f4fb;color:#005f8a;padding:.1rem .35rem;border-radius:4px;font-size:.86em}',
      '#aqMdGuideRoot .aq-md-body pre{background:#0f172a;color:#e2e8f0;padding:.85rem 1rem;border-radius:10px;overflow:auto}',
      '#aqMdGuideRoot .aq-md-body pre code{background:transparent;color:inherit;padding:0}',
      '#aqMdGuideRoot .aq-md-body table{width:100%;border-collapse:collapse;margin:.7rem 0 1rem;font-size:.86rem}',
      '#aqMdGuideRoot .aq-md-body th,#aqMdGuideRoot .aq-md-body td{border:1px solid #d7e2ec;padding:.45rem .55rem;text-align:left;vertical-align:top}',
      '#aqMdGuideRoot .aq-md-body th{background:#f1f5f9;color:#0f172a}',
      '#aqMdGuideRoot .aq-md-body blockquote{margin:.8rem 0;padding:.55rem .85rem;border-left:3px solid #0077b6;background:#f0f9ff;color:#334155}',
      '#aqMdGuideRoot .aq-md-body hr{border:0;border-top:1px solid #e2e8f0;margin:1.2rem 0}',
      '#aqMdGuideRoot .aq-md-loading,#aqMdGuideRoot .aq-md-error{padding:2rem;text-align:center;color:#64748b}',
      '#aqMdGuideRoot .aq-md-error{color:#b91c1c}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-dialog{background:#0f1c2c;color:#e8eef5;border-color:rgba(0,180,255,.2)}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-head{background:#122338;border-color:rgba(0,180,255,.12)}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-head h3{color:#e8eef5}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body h1,#aqMdGuideRoot[data-theme=dark] .aq-md-body h2,#aqMdGuideRoot[data-theme=dark] .aq-md-body h3{color:#e8eef5;border-color:rgba(255,255,255,.08)}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body p,#aqMdGuideRoot[data-theme=dark] .aq-md-body li{color:#c5d0dc}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body th{background:#15273a;color:#e8eef5}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body th,#aqMdGuideRoot[data-theme=dark] .aq-md-body td{border-color:rgba(255,255,255,.1)}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body blockquote{background:rgba(0,180,255,.08);border-color:#00b4ff;color:#c5d0dc}',
      '#aqMdGuideRoot[data-theme=dark] .aq-md-body code{background:rgba(0,180,255,.12);color:#7dd3fc}'
    ].join('');
    document.head.appendChild(css);
  }

  function ensureRoot() {
    injectStyles();
    var root = document.getElementById(ROOT_ID);
    if (root) return root;
    root = document.createElement('div');
    root.id = ROOT_ID;
    root.innerHTML =
      '<div class="aq-md-dialog" role="dialog" aria-modal="true" aria-labelledby="aqMdGuideTitle">' +
        '<div class="aq-md-head">' +
          '<h3 id="aqMdGuideTitle">Guia</h3>' +
          '<button type="button" class="aq-md-close" aria-label="Fechar">&times;</button>' +
        '</div>' +
        '<div class="aq-md-body" id="aqMdGuideBody"></div>' +
      '</div>';
    document.body.appendChild(root);
    root.addEventListener('click', function (e) {
      if (e.target === root) close();
    });
    root.querySelector('.aq-md-close').addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && root.classList.contains('is-open')) close();
    });
    root.querySelector('#aqMdGuideBody').addEventListener('click', onBodyClick);
    return root;
  }

  function loadMarked() {
    if (global.marked && typeof global.marked.parse === 'function') {
      return Promise.resolve(global.marked);
    }
    if (markedPromise) return markedPromise;
    markedPromise = new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js';
      s.onload = function () {
        if (global.marked) resolve(global.marked);
        else reject(new Error('marked não carregou'));
      };
      s.onerror = function () { reject(new Error('Falha ao carregar marked')); };
      document.head.appendChild(s);
    });
    return markedPromise;
  }

  function resolveUrl(href, baseUrl) {
    try {
      return new URL(href, baseUrl || global.location.href).href;
    } catch (e) {
      return href;
    }
  }

  function onBodyClick(e) {
    var a = e.target.closest('a');
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^https?:/i.test(href) && href.indexOf('.md') === -1) {
      return;
    }
    if (/\.md($|\?)/i.test(href) || href.indexOf('docs/') === 0 || href.indexOf('./') === 0) {
      if (/\.md($|\?)/i.test(href)) {
        e.preventDefault();
        open({
          url: resolveUrl(href, currentBase),
          title: (a.textContent || 'Guia').trim()
        });
      }
    }
  }

  function close() {
    var root = document.getElementById(ROOT_ID);
    if (root) root.classList.remove('is-open');
  }

  async function open(opts) {
    opts = opts || {};
    var url = opts.url;
    var title = opts.title || 'Guia';
    if (!url) return;

    var root = ensureRoot();
    var body = root.querySelector('#aqMdGuideBody');
    root.setAttribute('data-theme', opts.theme === 'dark' ? 'dark' : 'light');
    root.querySelector('#aqMdGuideTitle').textContent = title;
    body.innerHTML = '<div class="aq-md-loading">A carregar guia…</div>';
    root.classList.add('is-open');

    try {
      var abs = resolveUrl(url, global.location.href);
      currentBase = abs;
      var marked = await loadMarked();
      var res = await fetch(abs, { credentials: 'same-origin' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var md = await res.text();
      if (marked.setOptions) {
        marked.setOptions({ gfm: true, breaks: false });
      }
      body.innerHTML = marked.parse(md);
      body.scrollTop = 0;
    } catch (err) {
      body.innerHTML = '<div class="aq-md-error">Não foi possível carregar o guia.<br><small>' +
        String(err && err.message ? err.message : err) + '</small></div>';
    }
  }

  global.AqMdGuide = { open: open, close: close };
})(window);
