/**
 * AquaIOT — Service Worker
 * Responsável por: cache offline, recebimento de push notifications,
 * e tratamento de cliques nas notificações.
 */

const CACHE_NAME  = 'aquaiot-v4';
// Apenas recursos estáticos garantidamente acessíveis sem autenticação
const CACHE_URLS  = [
  '/aquaiot-v2/js/app.js',
  '/aquaiot-v2/icons/icon-192.png?v=5',
  '/aquaiot-v2/icons/icon-512.png?v=5',
];

// ── Instalação — pré-cache dos recursos principais ──────────────────────────
self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(CACHE_NAME)
      .then(c => c.addAll(CACHE_URLS))
      .then(() => self.skipWaiting())
  );
});

// ── Ativação — limpa caches antigos ─────────────────────────────────────────
self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys()
      .then(keys => Promise.all(
        keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

// ── Fetch — network-first, fallback ao cache ─────────────────────────────────
self.addEventListener('fetch', e => {
  // Apenas GET, ignora API e chrome-extension
  if (e.request.method !== 'GET') return;
  if (e.request.url.includes('/api/')) return;

  e.respondWith(
    fetch(e.request)
      .then(res => {
        // Armazena cópia no cache se for recurso estático
        if (res.ok && (e.request.url.includes('/js/') || e.request.url.includes('/icons/'))) {
          const clone = res.clone();
          caches.open(CACHE_NAME).then(c => c.put(e.request, clone));
        }
        return res;
      })
      .catch(() => caches.match(e.request))
  );
});

// ── Push — recebe notificação do servidor ────────────────────────────────────
self.addEventListener('push', e => {
  let data = { title: 'AquaIOT', body: 'Nova notificação', tag: 'aquaiot', url: '/aquaiot-v2/dashboard.php' };

  if (e.data) {
    try { data = { ...data, ...e.data.json() }; }
    catch (_) { data.body = e.data.text(); }
  }

  const opts = {
    body:    data.body,
    icon:    '/aquaiot-v2/icons/icon-192.png',
    badge:   '/aquaiot-v2/icons/icon-192.png',
    tag:     data.tag    || 'aquaiot',
    data:    { url: data.url || '/aquaiot-v2/dashboard.php' },
    vibrate: [200, 100, 200],
    requireInteraction: data.urgente ?? false,
    actions: [
      { action: 'abrir',    title: 'Ver dashboard' },
      { action: 'fechar',   title: 'Fechar' },
    ],
  };

  e.waitUntil(self.registration.showNotification(data.title, opts));
});

// ── notificationclick — abre o app ao clicar na notificação ─────────────────
self.addEventListener('notificationclick', e => {
  e.notification.close();

  if (e.action === 'fechar') return;

  const url = e.notification.data?.url || '/aquaiot-v2/dashboard.php';

  e.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true })
      .then(clients => {
        // Se já há uma aba aberta com o app, foca nela
        for (const c of clients) {
          if (c.url.includes('aquaiot') && 'focus' in c) {
            c.focus();
            c.navigate(url);
            return;
          }
        }
        // Senão, abre nova aba
        if (self.clients.openWindow) return self.clients.openWindow(url);
      })
  );
});

// ── pushsubscriptionchange — renova subscription automaticamente ─────────────
self.addEventListener('pushsubscriptionchange', e => {
  e.waitUntil(
    self.registration.pushManager.subscribe(e.oldSubscription.options)
      .then(sub => fetch('/aquaiot-v2/api/?action=push_subscribe', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ subscription: sub.toJSON(), renovacao: true }),
      }))
  );
});