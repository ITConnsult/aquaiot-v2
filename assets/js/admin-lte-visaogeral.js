/**
 * Piloto AdminLTE 4 — Visão Geral (GridStack + cards dinâmicos).
 */
(function () {
  'use strict';

  let _inited = false;
  let _pollId = null;

  function init() {
    if (_inited || !document.getElementById('vgGrid')) return;
    _inited = true;
    if (typeof bootstrapVisaoGeral === 'function') {
      bootstrapVisaoGeral().catch((e) => console.warn('Visão Geral:', e));
    }
    if (_pollId) clearInterval(_pollId);
    _pollId = setInterval(() => {
      const sec = document.getElementById('sec-visaogeral');
      if (!sec || sec.style.display === 'none') return;
      if (typeof loadMonitronApiCard === 'function') loadMonitronApiCard().catch(() => {});
      if (typeof loadMqttIngestCard === 'function') loadMqttIngestCard().catch(() => {});
    }, 75000);
  }

  function onTabShow() {
    if (typeof vgRefreshViews === 'function') vgRefreshViews().catch(() => {});
  }

  window.LteVg = { init, onTabShow };
})();
