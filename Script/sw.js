// Service Worker for WoWonder PWA (Static Assets Cache-First, Dynamic Endpoints Network-Only)
const CACHE_NAME = 'wowonder-pwa-v2';
const PRECACHE_ASSETS = [
  './',
  'manifest.json',
  'upload/photos/icon-192.png',
  'upload/photos/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(PRECACHE_ASSETS).catch((err) => {
        console.warn('PWA Precache partial fail:', err);
      });
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((name) => {
          if (name !== CACHE_NAME) {
            return caches.delete(name);
          }
        })
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') {
    return;
  }

  let url;
  try {
    url = new URL(req.url);
  } catch (e) {
    return;
  }

  // Only handle same-origin requests
  if (url.origin !== self.location.origin) {
    return;
  }

  // Never intercept or cache PHP/API/admin/auth/AJAX dynamic endpoints
  if (
    url.pathname.endsWith('.php') ||
    /\/(api|admin-cp|admincp|install|logout|login-with|_)(\/|$)/i.test(url.pathname) ||
    url.searchParams.has('f') ||
    url.searchParams.has('link1')
  ) {
    return;
  }

  // Cache-First for static assets (JS, CSS, images, fonts, manifest)
  if (
    /\.(css|js|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|otf|eot)$/i.test(url.pathname) ||
    url.pathname.endsWith('/manifest.json')
  ) {
    event.respondWith(
      caches.match(req).then((cachedResponse) => {
        if (cachedResponse) {
          return cachedResponse;
        }
        return fetch(req).then((response) => {
          if (response && response.status === 200 && response.type === 'basic') {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
          }
          return response;
        });
      })
    );
    return;
  }

  // Network-First with offline shell fallback for HTML page navigations
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => {
        return caches.match(req).then((cached) => cached || caches.match('./'));
      })
    );
  }
});
