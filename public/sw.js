// Service Worker - CSV Upload System
const CACHE_NAME = 'csv-upload-v1';

// Only cache GET requests, never POST
self.addEventListener('fetch', (event) => {
  // Skip non-GET requests (POST, PUT, DELETE, etc.)
  if (event.request.method !== 'GET') {
    return;
  }

  // Skip caching for API endpoints
  if (event.request.url.includes('/api/')) {
    return;
  }

  // Let the browser handle everything else normally
  return;
});

// Clean up old caches on activation
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames
          .filter((name) => name !== CACHE_NAME)
          .map((name) => caches.delete(name))
      );
    })
  );
});
