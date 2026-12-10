(function () {
    'use strict';

    const script = document.currentScript;
    const rutaUrl = script.dataset.rutaUrl || 'https://routing.openstreetmap.de/routed-car/route/v1/driving/';
    const proveedor = new URL('../vendor/leaflet/', script.src);
    const centro = { lat: -0.9333, lng: -78.6167 };
    const tipos = {
        tienda: ['T', '#1d4ed8', 'Tienda'],
        minimercado: ['M', '#0f766e', 'Minimercado'],
        supermercado: ['S', '#a34708', 'Supermercado'],
        distribuidor: ['D', '#6d28d9', 'Distribuidor'],
        panaderia: ['P', '#be185d', 'Panadería'],
        otro: ['?', '#475569', 'Otros tipos']
    };
    const peticiones = new Map();
    let hoja;
    let biblioteca;
    let ultimaConsulta = 0;

    function recurso(tipo, atributos) {
        return new Promise((resolve, reject) => {
            const elemento = Object.assign(document.createElement(tipo), atributos);
            elemento.onload = resolve;
            elemento.onerror = () => {
                elemento.remove();
                reject(new Error('No se pudo cargar Leaflet.'));
            };
            document.head.append(elemento);
        });
    }

    async function cargar() {
        hoja ??= recurso('link', { rel: 'stylesheet', href: new URL('leaflet.css', proveedor).href })
            .catch(error => { hoja = null; throw error; });
        biblioteca ??= recurso('script', { src: new URL('leaflet.js', proveedor).href })
            .catch(error => { biblioteca = null; throw error; });
        await Promise.all([hoja, biblioteca]);
        return window.L;
    }

    async function crear(lienzo, ubicacion = centro, zoom = 11) {
        const L = await cargar();
        const mapa = L.map(lienzo, { scrollWheelZoom: false }).setView(ubicacion, zoom);
        const aviso = document.createElement('div');
        aviso.className = 'mapalacteo-teselas';
        aviso.setAttribute('role', 'status');
        aviso.textContent = 'El fondo del mapa no está disponible. Los puntos siguen visibles.';
        aviso.hidden = true;
        const mensaje = L.control({ position: 'bottomleft' });
        mensaje.onAdd = () => aviso;
        mensaje.addTo(mapa);

        let cargada = false;
        const fondo = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        });
        fondo.on('loading', () => { cargada = false; });
        fondo.on('tileload', () => { cargada = true; aviso.hidden = true; });
        fondo.on('load', () => { aviso.hidden = cargada; });
        fondo.addTo(mapa);
        return mapa;
    }

    function tieneCoordenadas(comercio) {
        return Number.isFinite(comercio.latitud) && Math.abs(comercio.latitud) <= 90
            && Number.isFinite(comercio.longitud) && Math.abs(comercio.longitud) <= 180;
    }

    function distintivo([letra, color]) {
        const marca = document.createElement('span');
        marca.className = 'mapalacteo-pin';
        marca.style.backgroundColor = color;
        marca.setAttribute('aria-hidden', 'true');
        marca.textContent = letra;
        return marca;
    }

    function pintarLeyenda(lista) {
        for (const tipo of Object.values(tipos)) {
            const opcion = document.createElement('li');
            opcion.append(distintivo(tipo), document.createTextNode(tipo[2]));
            lista.append(opcion);
        }
    }

    function marcador(comercio, opciones = {}) {
        const L = window.L;
        const tipo = Object.hasOwn(tipos, comercio.tipo) ? tipos[comercio.tipo] : tipos.otro;
        const icono = L.divIcon({
            html: distintivo(tipo), className: '', iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -28]
        });
        return L.marker([comercio.latitud, comercio.longitud], {
            title: comercio.nombre, alt: comercio.nombre, icon: icono, ...opciones
        });
    }

    function ajustar(mapa, grupo) {
        mapa.invalidateSize({ pan: false });
        const limites = grupo.getBounds();
        if (limites.isValid()) {
            mapa.fitBounds(limites, { padding: [28, 28], maxZoom: 15, animate: false });
        }
    }

    function urlUbicacion({ latitud, longitud }) {
        return 'https://www.openstreetmap.org/?' + new URLSearchParams({mlat: latitud, mlon: longitud})
            + '#map=17/' + latitud + '/' + longitud;
    }

    function ubicacionActual() {
        if (!window.isSecureContext || !navigator.geolocation) {
            return Promise.reject(new Error('Ubicación no disponible.'));
        }
        return new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(({ coords }) => resolve({ lat: coords.latitude, lng: coords.longitude }),
                reject, { timeout: 10000, maximumAge: 60000 });
        });
    }

    async function solicitarRuta(origen, destino, signal) {
        const par = ({ lat, lng }) => lng.toFixed(5) + ',' + lat.toFixed(5);
        const coordenadas = par(origen) + ';' + par({ lat: destino.latitud, lng: destino.longitud });
        const cacheada = peticiones.get(coordenadas);
        if (cacheada) return cacheada;
        if (Date.now() - ultimaConsulta < 1000) throw new Error('Espera un momento para pedir otra ruta.');
        ultimaConsulta = Date.now();

        const url = new URL(coordenadas, rutaUrl.endsWith('/') ? rutaUrl : rutaUrl + '/');
        url.search = new URLSearchParams({ overview: 'full', geometries: 'geojson' });
        const respuesta = await fetch(url, { signal });
        if (!respuesta.ok) throw new Error('El servicio de rutas no respondió.');
        const datos = await respuesta.json();
        const ruta = datos.routes?.[0];
        if (datos.code !== 'Ok' || !Array.isArray(ruta?.geometry?.coordinates)
            || ruta.geometry.coordinates.length < 2 || !Number.isFinite(ruta.distance) || !Number.isFinite(ruta.duration)) {
            throw new Error('No hay una ruta para este trayecto.');
        }
        if (peticiones.size >= 16) peticiones.delete(peticiones.keys().next().value);
        peticiones.set(coordenadas, ruta);
        return ruta;
    }

    function panelRuta(panel, obtenerMapa, alCerrar) {
        const aviso = panel.querySelector('[data-ruta-estado]');
        const titulo = panel.querySelector('[data-ruta-titulo]');
        const resumen = panel.querySelector('[data-ruta-resumen]');
        const externo = panel.querySelector('[data-ruta-externo]');
        const botones = Array.from(panel.querySelectorAll('[data-ruta-origen]'));
        let destino;
        let capa;
        let solicitud;
        let disparador;

        function cerrar(devolverFoco = true) {
            solicitud?.abort();
            solicitud = null;
            botones.forEach(boton => boton.disabled = false);
            capa?.remove();
            capa = null;
            panel.hidden = true;
            if (devolverFoco) {
                alCerrar?.();
                disparador?.focus();
            }
        }

        function abrir(comercio, origen) {
            cerrar(false);
            destino = comercio;
            disparador = origen;
            titulo.textContent = 'Cómo llegar a ' + comercio.nombre;
            externo.href = urlUbicacion(comercio);
            resumen.hidden = true;
            aviso.textContent = 'Elige el punto de partida para calcular la ruta en auto.';
            panel.hidden = false;
            botones[0].focus({ preventScroll: true });
        }

        async function calcular(desdeUbicacion) {
            if (solicitud) return;
            const turno = new AbortController();
            const objetivo = destino;
            solicitud = turno;
            botones.forEach(boton => boton.disabled = true);
            capa?.remove();
            capa = null;
            resumen.hidden = true;
            let tiempoLimite;

            try {
                let origen = centro;
                if (desdeUbicacion) {
                    aviso.textContent = 'Obteniendo tu ubicación…';
                    try {
                        origen = await ubicacionActual();
                    } catch {
                        if (solicitud === turno) aviso.textContent = 'No pudimos obtener tu ubicación. Puedes salir desde el centro de Latacunga.';
                        return;
                    }
                }
                if (turno.signal.aborted) return;

                aviso.textContent = 'Calculando la ruta en auto…';
                const mapa = await obtenerMapa();
                if (turno.signal.aborted) return;
                tiempoLimite = window.setTimeout(() => turno.abort(), 12000);
                const ruta = await solicitarRuta(origen, objetivo, turno.signal);
                if (solicitud !== turno) return;

                const L = window.L;
                const recorrido = L.geoJSON(ruta.geometry, { style: {color: '#2563eb', weight: 5} });
                capa = L.featureGroup([
                    recorrido,
                    L.circleMarker(origen, { radius: 7, color: '#1d4ed8', fillOpacity: 1, fillColor: '#fff' }),
                    marcador(objetivo)
                ]).addTo(mapa);
                ajustar(mapa, capa);
                const kilometros = new Intl.NumberFormat('es-EC', { maximumFractionDigits: 1 }).format(ruta.distance / 1000);
                panel.querySelector('[data-ruta-distancia]').textContent = kilometros + ' km';
                panel.querySelector('[data-ruta-tiempo]').textContent = Math.max(1, Math.round(ruta.duration / 60)) + ' min';
                resumen.hidden = false;
                aviso.textContent = desdeUbicacion ? 'Salida desde tu ubicación.' : 'Salida desde el centro de Latacunga.';
            } catch {
                if (solicitud === turno) {
                    aviso.textContent = 'No se pudo calcular la ruta. Puedes reintentar o abrir la ubicación en OpenStreetMap.';
                }
            } finally {
                window.clearTimeout(tiempoLimite);
                if (solicitud === turno) {
                    solicitud = null;
                    botones.forEach(boton => boton.disabled = false);
                }
            }
        }

        botones.forEach(boton => boton.addEventListener('click', () => calcular(boton.dataset.rutaOrigen === 'ubicacion')));
        panel.querySelector('[data-ruta-cerrar]').addEventListener('click', () => cerrar());
        return { abrir, cerrar };
    }

    document.querySelectorAll('[data-leyenda-mapa]').forEach(pintarLeyenda);
    window.MapasComerciales = { crear, marcador, ajustar, tieneCoordenadas, panelRuta };
})();
