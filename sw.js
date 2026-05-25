/* ============================================================
   Dial System — sw.js
   Service Worker: caches app shell, serves offline fallback
   ============================================================ */

const CACHE_NAME   = 'dials-v1';
const OFFLINE_URL  = '/dials/app.php';

const APP_SHELL = [
  '/dials/app.php',
  '/dials/trends.php',
  '/dials/assets/style.css',
  '/dials/assets/app.js',
  '/dials/assets/dials.js',
  '/dials/assets/trends.css',
  '/dials/assets/trends.js',
  '/dials/assets/icons/icon-192.png',
  '/dials/assets/icons/icon-512.png',
  '/dials/manifest.json',
];

// --- INSTALL: cache the app shell -------------------------
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(APP_SHELL))
      .then(() => self.skipWaiting())
  );
});

// --- ACTIVATE: clean up old caches -----------------------
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys
          .filter(key => key !== CACHE_NAME)
          .map(key => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

// --- FETCH: network-first for API, cache-first for shell --
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);

  // Always go to network for API calls — never serve stale data
  if (url.pathname.startsWith('/dials/api/')) {
    event.respondWith(
      fetch(event.request).catch(() =>
        new Response(
          JSON.stringify({ error: 'offline' }),
          { status: 503, headers: { 'Content-Type': 'application/json' } }
        )
      )
    );
    return;
  }

  // App shell: network-first, fall back to cache
  event.respondWith(
    fetch(event.request)
      .then(networkResponse => {
        // Update cache with fresh response
        const clone = networkResponse.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
        return networkResponse;
      })
      .catch(() =>
        caches.match(event.request).then(cached =>
          cached || caches.match(OFFLINE_URL)
        )
      )
  );
});
