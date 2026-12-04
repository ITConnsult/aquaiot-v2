/**
 * Piloto AdminLTE 4 — Monitoramento de Rede (init + auto-refresh).
 * Lógica em admin-rede.js (compartilhada com admin.php legado).
 */
(function () {
  'use strict';

  let _timer = null;

  function stopRefresh() {
    if (_timer) {
      clearInterval(_timer);
      _timer = null;
    }
  }

  function init() {
    if (typeof loadRede !== 'function') {
      console.warn('admin-rede.js não carregado');
      return;
    }
    loadRede();
    stopRefresh();
    _timer = setInterval(loadRede, 60000);
  }

  function refresh() {
    if (typeof loadRede === 'function') loadRede();
  }

  window.LteRede = { init, refresh, stopRefresh };
})();
