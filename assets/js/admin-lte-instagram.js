/**
 * Piloto AdminLTE 4 — Instagram Marketing (init da aba LTE).
 * Lógica em admin-instagram.js (compartilhada com admin.php legado).
 */
(function () {
  'use strict';

  function init() {
    if (typeof igInit !== 'function') {
      console.warn('admin-instagram.js não carregado');
      return;
    }
    igInit();
  }

  function refresh() {
    if (typeof igLoadPosts === 'function') igLoadPosts();
  }

  window.LteIg = { init, refresh };
})();
