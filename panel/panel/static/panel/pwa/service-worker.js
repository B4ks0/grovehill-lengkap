/* Only the public offline screen and app icons are cached. Administrative data always uses the network. */
const CACHE = 'grovehill-panel-public-v3';
const OFFLINE = '/panel-offline/';
const PUBLIC_ASSETS = [OFFLINE, '/static/panel/pwa/icon-192.png', '/static/panel/pwa/icon-512.png', '/static/panel/pwa/icon-maskable-512.png'];
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(PUBLIC_ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('grovehill-panel-public-') && key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) return;
  if (event.request.mode === 'navigate') {
    event.respondWith(fetch(event.request, {cache: 'no-store'}).catch(async () => {
      const fallback = await caches.match(OFFLINE);
      return new Response(fallback ? await fallback.text() : 'Koneksi ke panel belum tersedia. Buka kembali saat server aktif.', {status: 503, headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}});
    }));
  } else if (PUBLIC_ASSETS.includes(url.pathname) && !url.search) {
    event.respondWith(caches.match(event.request).then(hit => hit || fetch(event.request)));
  }
});
