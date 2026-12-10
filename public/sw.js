/* El directorio y las sesiones siempre se consultan en la red. */
const PREFIJO = 'establecimientos-';
const CACHE = PREFIJO + 'v2';
const OFFLINE = '/offline.html';
const PRECACHE = [
    OFFLINE,
    '/iconos/icono-192.png',
    '/iconos/icono-512.png',
    '/iconos/apple-touch-icon.png',
    '/css/tema.css',
    '/css/navegacion.css',
    '/css/establecimientos.css',
    '/css/mapas.css',
    '/js/mapas.js',
    '/vendor/leaflet/leaflet.js',
    '/vendor/leaflet/leaflet.css'
];

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(CACHE).then(cache => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys().then(claves => Promise.all(claves
            .filter(clave => clave.startsWith(PREFIJO) && clave !== CACHE)
            .map(clave => caches.delete(clave))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (evento) => {
    const solicitud = evento.request;
    const url = new URL(solicitud.url);
    if (solicitud.method !== 'GET' || url.origin !== self.location.origin) return;

    if (solicitud.mode === 'navigate') {
        evento.respondWith(fetch(solicitud).catch(async () => (await caches.match(OFFLINE)) || Response.error()));
        return;
    }

    if (/^\/(css|js|iconos|fonts|vendor\/leaflet)\//.test(url.pathname)) {
        evento.respondWith((async () => {
            const cache = await caches.open(CACHE);
            try {
                const respuesta = await fetch(solicitud);
                if (respuesta.ok) await cache.put(solicitud, respuesta.clone()).catch(() => {});
                return respuesta;
            } catch {
                return (await cache.match(solicitud)) || Response.error();
            }
        })());
    }
});
