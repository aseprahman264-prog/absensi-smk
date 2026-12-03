const CACHE_NAME = 'presensi-v1';
const urlsToCache = [
  'index.php',
  'assets/css/style.css' // Daftarkan file css/js utama jika ingin bisa diakses offline cepat
];

// Install Service Worker
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      return cache.addAll(urlsToCache);
    })
  );
});

// Fetch data dari cache atau jaringan
self.addEventListener('fetch', event => {
  event.respondWith(
    caches.match(event.request).then(response => {
      return response || fetch(event.request);
    })
  );
});