const CACHE_NAME = 'exampulse-static-v1';

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Never cache sensitive /api/ examination payloads or personal data!
self.addEventListener('fetch', (event) => {
  if (event.request.url.includes('/api/')) {
    return;
  }
  event.respondWith(
    fetch(event.request).catch(() => caches.match(event.request))
  );
});

self.addEventListener('push', (event) => {
  const data = event.data ? event.data.json() : { title: 'ExamPulse', body: 'New examination update' };
  event.waitUntil(
    self.registration.showNotification(data.title || 'ExamPulse', {
      body: data.body || '',
      icon: '/favicon.svg',
    })
  );
});
