// Service worker: lets the site be installed and shows a friendly page when offline.
// PHP pages are never cached, so private data is not stored on the device.
const CACHE = 'campus-hub-v4';
const FILES = ['offline.html', 'style.css?v=4', 'app.js?v=4', 'icons/icon-192.png', 'img/campus.jpg'];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(FILES)));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys =>
    Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key)))));
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET') return;
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('offline.html')));
  } else if (FILES.some(file => request.url.endsWith(file))) {
    event.respondWith(fetch(request).catch(() => caches.match(request)));
  }
});
