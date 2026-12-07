/* Copeba Tickets como app instalable (PWA).
   No guarda datos de tickets ni de personas en el dispositivo: todo se pide al servidor.
   Solo guarda la página "Sin conexión" para mostrarla cuando no hay internet. */
var CACHE = 'copeba-v2';
var OFFLINE = ['offline.html', 'public/img/copeba/app-192.png'];

self.addEventListener('install', function (e) {
    e.waitUntil(caches.open(CACHE).then(function (c) { return c.addAll(OFFLINE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
    e.waitUntil(caches.keys().then(function (claves) {
        return Promise.all(claves.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

/* Solo las páginas: si no hay red, la página "Sin conexión". Lo demás pasa directo al servidor. */
self.addEventListener('fetch', function (e) {
    if (e.request.mode !== 'navigate') { return; }
    e.respondWith(fetch(e.request).catch(function () { return caches.match('offline.html'); }));
});
