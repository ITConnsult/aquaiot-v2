/**
 * White label partilhado (portal, login, dashboard).
 * AqWhiteLabel.apply(branding) | .reset() | .applyForSistema(codigo) | .applyPublicSlug(slug)
 */
(function (global) {
  'use strict';

  var _defaults = null;
  var _lastKey = '';

  function qs(id) { return document.getElementById(id); }

  function captureDefaults() {
    if (_defaults) return;
    var root = document.documentElement;
    var cs = getComputedStyle(root);
    var logo = qs('wlBrandLogo');
    var text = qs('wlBrandText');
    var cardLogo = qs('wlCardLogo');
    _defaults = {
      cyan: cs.getPropertyValue('--cyan').trim() || '#00b4ff',
      title: document.title,
      logoSrc: logo ? logo.getAttribute('src') : null,
      logoDisplay: logo ? logo.style.display : '',
      textHtml: text ? text.innerHTML : null,
      textDisplay: text ? text.style.display : '',
      cardLogoSrc: cardLogo ? cardLogo.getAttribute('src') : null,
      cardLogoDisplay: cardLogo && cardLogo.parentElement ? cardLogo.parentElement.style.display : '',
      h1: qs('wlLoginTitle') ? qs('wlLoginTitle').textContent : null,
      sub: qs('wlLoginSub') ? qs('wlLoginSub').textContent : null,
    };
  }

  function setFavicon(url) {
    var link = qs('wlFavicon') || document.querySelector('link[rel="icon"]');
    if (!link || !url) return;
    link.href = url;
  }

  function apply(b) {
    captureDefaults();
    if (!b) {
      reset();
      return;
    }
    var key = JSON.stringify(b);
    if (key === _lastKey) return;
    _lastKey = key;

    var root = document.documentElement;
    var primary = b.cor_primaria || '#00b4ff';
    var secondary = b.cor_secundaria || '#005fa3';
    root.style.setProperty('--cyan', primary);
    root.style.setProperty('--wl-primary', primary);
    root.style.setProperty('--wl-secondary', secondary);
    if (b.cor_fundo) root.style.setProperty('--bg', b.cor_fundo);
    document.body.classList.toggle('wl-light', b.tema === 'light');

    var nome = b.nome_produto || 'Portal';
    var logoSrc = b.logo_login_url || b.logo_url;

    var logo = qs('wlBrandLogo');
    var text = qs('wlBrandText');
    if (logo && text) {
      if (logoSrc) {
        logo.src = logoSrc;
        logo.alt = nome;
        logo.style.display = '';
        logo.style.objectFit = 'contain';
        text.style.display = 'none';
      } else {
        logo.style.display = 'none';
        text.style.display = '';
        text.textContent = nome;
      }
    }

    var cardLogo = qs('wlCardLogo');
    if (cardLogo) {
      if (logoSrc) {
        cardLogo.src = logoSrc;
        cardLogo.alt = nome;
        cardLogo.style.width = 'auto';
        cardLogo.style.height = '52px';
        cardLogo.style.maxWidth = '180px';
        if (cardLogo.parentElement) cardLogo.parentElement.style.display = '';
      }
    }

    var h1 = qs('wlLoginTitle');
    if (h1) h1.textContent = nome;
    var sub = qs('wlLoginSub');
    if (sub) sub.textContent = 'Acesse seu painel de monitoramento';

    if (b.favicon_url) setFavicon(b.favicon_url);

    var powered = qs('wlPoweredBy');
    if (powered) {
      powered.style.display = Number(b.powered_by_aquaiot) === 0 ? 'none' : '';
    }

    // título: preservar sufixo do sistema se já houver " — "
    var baseTitle = nome;
    if (document.title.indexOf(' — ') !== -1) {
      var parts = document.title.split(' — ');
      document.title = baseTitle + ' — ' + parts.slice(1).join(' — ');
    } else {
      document.title = baseTitle;
    }
  }

  function reset() {
    if (!_defaults) return;
    _lastKey = '';
    var root = document.documentElement;
    root.style.setProperty('--cyan', _defaults.cyan);
    root.style.removeProperty('--wl-primary');
    root.style.removeProperty('--wl-secondary');
    document.body.classList.remove('wl-light');

    var logo = qs('wlBrandLogo');
    var text = qs('wlBrandText');
    if (logo && _defaults.logoSrc != null) {
      logo.src = _defaults.logoSrc;
      logo.style.display = _defaults.logoDisplay || '';
    }
    if (text && _defaults.textHtml != null) {
      text.innerHTML = _defaults.textHtml;
      text.style.display = _defaults.textDisplay || '';
    }
    var cardLogo = qs('wlCardLogo');
    if (cardLogo && _defaults.cardLogoSrc != null) {
      cardLogo.src = _defaults.cardLogoSrc;
      cardLogo.style.width = '52px';
      cardLogo.style.height = '52px';
    }
    if (qs('wlLoginTitle') && _defaults.h1 != null) qs('wlLoginTitle').textContent = _defaults.h1;
    if (qs('wlLoginSub') && _defaults.sub != null) qs('wlLoginSub').textContent = _defaults.sub;
    var powered = qs('wlPoweredBy');
    if (powered) powered.style.display = 'none';
    document.title = _defaults.title;
  }

  async function applyForSistema(codigo) {
    codigo = parseInt(codigo, 10) || 0;
    if (!codigo) {
      reset();
      return null;
    }
    try {
      var r = await fetch('api/?action=cliente_branding&sistema_codigo=' + codigo, { credentials: 'include' });
      var d = await r.json();
      if (d && d.branding) {
        apply(d.branding);
        return d.branding;
      }
      reset();
      return null;
    } catch (e) {
      return null;
    }
  }

  async function applyPublicSlug(slug) {
    if (!slug) return null;
    try {
      var r = await fetch('api/?action=parceiro_portal_branding_public&slug=' + encodeURIComponent(slug), {
        credentials: 'include',
      });
      var d = await r.json();
      if (d && d.branding) {
        apply(d.branding);
        return d.branding;
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  global.AqWhiteLabel = {
    apply: apply,
    reset: reset,
    applyForSistema: applyForSistema,
    applyPublicSlug: applyPublicSlug,
  };
})(window);
