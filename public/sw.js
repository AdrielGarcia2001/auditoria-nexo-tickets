/**
 * Service Worker PWA - SIGO-NEXO (v2, seguridad C9)
 *
 * - Solo se cachean recursos estaticos publicos (offline.html, manifiesto,
 *   iconos, assets de /build con hash y tiles de OpenStreetMap).
 * - Las navegaciones NUNCA se cachean: las paginas son autenticadas/privadas
 *   y no deben quedar en una cache compartida entre usuarios. Sin red se
 *   sirve /offline.html (pagina publica sin datos).
 * - El evento de Background Sync NO reproduce solicitudes: solo avisa a las
 *   paginas abiertas para que sincronicen la cola en su contexto de sesion
 *   (con verificacion de propietario en resources/js/offline.js).
 * - Al activar se eliminan las caches legadas (nexo-v1), que podian contener
 *   paginas autenticadas cacheadas por la version anterior.
 */

const VERSION = 'nexo-v2';
const TILES_CACHE = 'nexo-tiles-v1';
const CACHES_VIGENTES = [VERSION, TILES_CACHE];

const APP_SHELL = [
    '/offline.html',
    '/manifest.json',
    '/icon-192.png',
    '/icon-512.png',
];

// =========================================================
//  INSTALACION
// =========================================================
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(VERSION)
            .then((cache) => cache.addAll(APP_SHELL))
            .then(() => self.skipWaiting())
    );
});

// =========================================================
//  ACTIVACION: limpiar caches legadas (incluye nexo-v1)
// =========================================================
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => !CACHES_VIGENTES.includes(k)).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

// =========================================================
//  FETCH
// =========================================================
self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // solo GET; las respuestas privadas/API usan la red normalmente
    if (event.request.method !== 'GET') {
        return;
    }

    // Nunca interceptar pedidos con credenciales explicitas a otros origenes
    if (url.origin !== self.location.origin && !url.hostname.endsWith('.tile.openstreetmap.org')) {
        return;
    }

    // --- tiles de OpenStreetMap: cache primero (mapa offline, datos publicos) ---
    if (url.hostname.endsWith('.tile.openstreetmap.org')) {
        event.respondWith(
            caches.match(event.request, { cacheName: TILES_CACHE }).then((hit) =>
                hit || fetch(event.request).then((resp) => {
                    const copy = resp.clone();
                    caches.open(TILES_CACHE).then((c) => c.put(event.request, copy));
                    return resp;
                })
            )
        );
        return;
    }

    // --- navegaciones: red primero y SIN cachear (contenido privado) ---
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    // --- assets de vite (publicos, con hash en el nombre): cache primero ---
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/assets/')) {
        event.respondWith(
            caches.match(event.request, { cacheName: VERSION }).then((hit) =>
                hit || fetch(event.request).then((resp) => {
                    const copy = resp.clone();
                    caches.open(VERSION).then((c) => c.put(event.request, copy));
                    return resp;
                })
            )
        );
    }

    // el resto (incluidas respuestas autenticadas /gps/*, /livewire/*):
    // sin respondWith -> comportamiento de red del navegador, sin cache
});

// =========================================================
//  BACKGROUND SYNC: solo avisar a las paginas; la reproduccion
//  ocurre en el contexto de la sesion (offline.js, con owner_id)
// =========================================================
self.addEventListener('sync', (event) => {
    if (event.tag !== 'nexo-sync') {
        return;
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((clients) => clients.forEach((client) =>
                client.postMessage({ type: 'NEXO_SYNC', tag: event.tag })
            ))
    );
});

// =========================================================
//  PURGA al cerrar sesion (la invoca offline.js via postMessage)
// =========================================================
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'NEXO_PURGE_PRIVATE') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(
                keys
                    .filter((k) => !CACHES_VIGENTES.includes(k))
                    .map((k) => caches.delete(k))
            ))
        );
    }
});
