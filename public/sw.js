const CACHE = 'gadingpro-static-1792037753115';
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            .then((cache) =>
                cache.addAll([
                    '/offline.html',
                    '/images/pwa-icon-192.png?v=1792037753115',
                    '/images/pwa-icon-512.png?v=1792037753115',
                ]),
            ),
    );
    self.skipWaiting();
});
self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});
// Authenticated pages and personal data are fetched from the server only.
self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate')
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
});
