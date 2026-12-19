const CACHE = 'balsiu-static-v10';
const STATIC = ['offline.html', 'css/style.css', 'css/ordering.css', 'js/main.js', 'js/menu.js', 'js/offline.js', 'images/logo.png', 'images/optimized/logo-160.webp', 'images/icon-192.png', 'images/icon-512.png'];
const urls = STATIC.map(path => new URL(path, self.registration.scope).href);
self.addEventListener('install', event => event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(urls)).then(() => self.skipWaiting())));
self.addEventListener('activate', event => event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('balsiu-static-') && key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim())));
self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;
    const asset = new URL(event.request.url);
    asset.search = '';
    if (urls.includes(asset.href)) {
        event.respondWith(fetch(event.request).then(response => {
            if (response.ok) { const copy = response.clone(); caches.open(CACHE).then(cache => cache.put(asset.href, copy)); }
            return response;
        }).catch(() => caches.match(asset.href)));
    } else if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match(new URL('offline.html', self.registration.scope).href)));
    }
});
self.addEventListener('push', event => {
    let data;
    try { data = event.data.json(); } catch { return; }
    event.waitUntil(self.registration.showNotification(data.title || 'Balsių Kebabai', {
        body: data.body || 'Užsakymo būsena pasikeitė.', icon: new URL('images/icon-192.png', self.registration.scope).href,
        tag: 'order-' + (data.order_id || ''), data: {order_id: Number(data.order_id)}
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const id = event.notification.data?.order_id;
    const path = Number.isSafeInteger(id) && id > 0 ? `order-success.php?order_id=${id}` : 'menu.php';
    event.waitUntil(self.clients.openWindow(new URL(path, self.registration.scope).href));
});
