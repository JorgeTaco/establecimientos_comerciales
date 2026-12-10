/* Service worker de la aplicación. Solo guarda recursos estáticos y la página
   sin conexión: nunca guarda respuestas de la API ni HTML con datos privados. */
const CACHE = 'establecimientos-v1';
const OFFLINE = '/offline.html';
const PRECACHE = [
    OFFLINE,
    '/iconos/icono-192.png',
    '/iconos/icono-512.png',
    '/iconos/apple-touch-icon.png',
    '/css/tema.css',
    '/css/navegacion.css',
    '/css/establecimientos.css'
];

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((claves) => Promise.all(claves.filter((clave) => clave !== CACHE).map((clave) => caches.delete(clave))))
            .then(() => self.clients.claim())
    );
});

function esRecursoEstatico(url) {
    return /^\/(css|js|iconos|fonts)\//.test(url.pathname)
        || /\.(?:css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/i.test(url.pathname);
}

self.addEventListener('fetch', (evento) => {
    const solicitud = evento.request;
    const url = new URL(solicitud.url);

    if (solicitud.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // La API y las pantallas privadas siempre van a la red.
    if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/admin/')) {
        return;
    }

    if (solicitud.mode === 'navigate') {
        evento.respondWith(
            fetch(solicitud).catch(() => caches.match(OFFLINE))
        );
        return;
    }

    if (esRecursoEstatico(url)) {
        evento.respondWith(
            caches.match(solicitud).then((guardado) => {
                const red = fetch(solicitud).then((respuesta) => {
                    if (respuesta.ok) {
                        const copia = respuesta.clone();
                        caches.open(CACHE).then((cache) => cache.put(solicitud, copia));
                    }
                    return respuesta;
                }).catch(() => guardado);
                return guardado || red;
            })
        );
    }
});
