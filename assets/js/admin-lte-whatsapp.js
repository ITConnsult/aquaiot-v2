/**
 * Piloto AdminLTE 4 — aba WhatsApp Inbox (init + badge sidebar LTE).
 */
(function () {
  'use strict';

  let _badgeTimer = null;

  function _lteModalBs(id) {
    const el = document.getElementById(id);
    if (!el?.classList.contains('lte-modal') || typeof bootstrap === 'undefined') return null;
    return bootstrap.Modal.getOrCreateInstance(el);
  }

  function openRules() {
    const bs = _lteModalBs('modalWaRules');
    if (bs) bs.show();
    else {
      const el = document.getElementById('modalWaRules');
      if (el) el.style.display = 'flex';
    }
  }

  function closeRules() {
    const bs = _lteModalBs('modalWaRules');
    if (bs) bs.hide();
    else {
      const el = document.getElementById('modalWaRules');
      if (el) el.style.display = 'none';
    }
  }

  function init() {
    if (typeof waInboxEnsureLoaded !== 'function') {
      console.warn('admin-whatsapp-inbox.js não carregado');
      return;
    }
    waInboxEnsureLoaded();
    if (typeof waInboxRefreshBadge === 'function') {
      waInboxRefreshBadge();
      if (!_badgeTimer) _badgeTimer = setInterval(waInboxRefreshBadge, 30000);
    }
  }

  function refresh() {
    if (typeof waInboxRefresh === 'function') waInboxRefresh();
  }

  window.LteWa = { init, refresh, openRules, closeRules };
})();
