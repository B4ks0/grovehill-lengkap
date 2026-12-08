const GH_CACHE = 'grovehill-pwa-v9';
const GH_OFFLINE_URL = '/offline.html';
const GH_STATIC_ASSETS = [
    GH_OFFLINE_URL,
    '/favicon.ico',
    '/manifest.webmanifest',
    '/grovehill/grovehill-logo.png',
    '/pwa/icon-192.png',
    '/pwa/icon-512.png',
    '/pwa/icon-maskable-512.png',
    '/pwa/notification-icon-20260608.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(GH_CACHE)
            .then((cache) => cache.addAll(GH_STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith('grovehill-pwa-') && key !== GH_CACHE)
                .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request, {cache: 'no-store'}).catch(() => caches.match(GH_OFFLINE_URL))
        );
        return;
    }

    if (url.origin !== self.location.origin) {
        return;
    }

    // Read current installation settings online; keep one fallback for offline use.
    if (request.destination === 'manifest' || url.pathname === '/manifest.webmanifest') {
        event.respondWith((async () => {
            try {
                const response = await fetch(request, { cache: 'no-store' });
                if (!response.ok) throw new Error('Manifest unavailable');
                const cache = await caches.open(GH_CACHE);
                await cache.put(request, response.clone());
                return response;
            } catch (error) {
                return (await caches.match(request)) || (await caches.match('/manifest.webmanifest')) || Response.error();
            }
        })());
        return;
    }

    const isStaticAsset =
        request.destination === 'style' ||
        request.destination === 'script' ||
        request.destination === 'font' ||
        request.destination === 'image' ||
        request.destination === 'manifest' ||
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/grovehill/') ||
        url.pathname.startsWith('/pwa/');

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }

            return fetch(request).then((response) => {
                if (response && response.ok) {
                    const responseClone = response.clone();
                    caches.open(GH_CACHE).then((cache) => cache.put(request, responseClone));
                }

                return response;
            });
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = event.notification.data?.url || '/portal';
    const resolvedUrl = new URL(targetUrl, self.location.origin).href;

    event.waitUntil(
        clients.matchAll({type: 'window', includeUncontrolled: true}).then((clientList) => {
            for (const client of clientList) {
                const clientUrl = new URL(client.url);
                const target = new URL(resolvedUrl);

                if (clientUrl.origin === target.origin) {
                    if ('navigate' in client) {
                        return client.navigate(resolvedUrl).then((navigatedClient) => {
                            if (navigatedClient && 'focus' in navigatedClient) {
                                return navigatedClient.focus();
                            }
                        });
                    }

                    if ('focus' in client) {
                        return client.focus();
                    }
                }
            }

            if (clients.openWindow) {
                return clients.openWindow(resolvedUrl);
            }
        })
    );
});
