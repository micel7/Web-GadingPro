const CACHE = 'gadingpro-static-20261019-final';
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            .then((cache) =>
                cache.addAll([
                    '/offline.html',
                    '/images/pwa-icon-192-20261019.png',
                    '/images/pwa-icon-512-20261019.png',
                ]),
            ),
    );
    self.skipWaiting();
});
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('gadingpro-static-') && key !== CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});
// Authenticated pages and personal data are fetched from the server only.
self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate' && event.request.method === 'GET')
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
});
