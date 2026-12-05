// Only the "no connection" page is stored. Pages and data always come from the server.
const CACHE = 'achylstic-offline-v1';
const OFFLINE = '/offline.html';
const FILES = [OFFLINE, '/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((names) => Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
    } else if (new URL(request.url).pathname === '/icon-192.png') {
        event.respondWith(fetch(request).catch(() => caches.match('/icon-192.png')));
    }
});
