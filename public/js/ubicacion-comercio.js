/*
 * Selector de ubicación para la ficha del comercio.
 *
 * Funciona sin clave de API: carga Leaflet y OpenStreetMap solo cuando la
 * página incluye el contenedor #mapa-ubicacion. Si el mapa no carga, los
 * campos de latitud y longitud siguen siendo editables a mano.
 */
(function () {
    'use strict';

    var contenedor = document.getElementById('mapa-ubicacion');
    if (!contenedor) {
        return;
    }

    var entradaLat = document.getElementById('latitud');
    var entradaLon = document.getElementById('longitud');
    var estado = document.getElementById('ubicacion-estado');
    var botonQuitar = document.getElementById('quitar-ubicacion');
    var botonActual = document.getElementById('usar-ubicacion-actual');

    var CENTRO = [-0.9333, -78.6167];

    var mapa = null;
    var marcador = null;

    function avisar(texto, esError) {
        if (!estado) {
            return;
        }
        estado.textContent = texto;
        estado.classList.toggle('pista--error', Boolean(esError));
    }

    function leerNumero(entrada) {
        var valor = parseFloat(entrada.value);
        return Number.isFinite(valor) ? valor : null;
    }

    function coordenadasActuales() {
        var lat = leerNumero(entradaLat);
        var lon = leerNumero(entradaLon);
        return lat !== null && lon !== null ? [lat, lon] : null;
    }

    function escribirCoordenadas(lat, lon, mensaje) {
        entradaLat.value = lat.toFixed(6);
        entradaLon.value = lon.toFixed(6);
        if (mensaje) {
            avisar(mensaje);
        }
    }

    function icono() {
        return window.L.divIcon({
            className: '',
            html: '<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:50% 50% 50% 0;'
                + 'transform:rotate(-45deg);background:#2563eb;border:2px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,.4)">'
                + '<b style="transform:rotate(45deg);color:#fff;font:700 13px/1 \'Segoe UI\',Arial,sans-serif">E</b></span>',
            iconSize: [30, 30],
            iconAnchor: [15, 30]
        });
    }

    function colocarMarcador(lat, lon, moverMapa) {
        if (marcador) {
            marcador.setLatLng([lat, lon]);
        } else {
            marcador = window.L.marker([lat, lon], {
                icon: icono(),
                draggable: true,
                title: 'Ubicación del comercio',
                alt: 'Ubicación del comercio'
            }).addTo(mapa);
            marcador.on('dragend', function () {
                var posicion = marcador.getLatLng();
                escribirCoordenadas(posicion.lat, posicion.lng, 'Ubicación movida. Guarda para confirmar.');
            });
        }
        if (moverMapa) {
            mapa.setView([lat, lon], 16);
        }
    }

    function quitarMarcador() {
        if (marcador) {
            marcador.remove();
            marcador = null;
        }
    }

    function iniciarMapa() {
        var inicial = coordenadasActuales() || CENTRO;
        mapa = window.L.map(contenedor, { scrollWheelZoom: false }).setView(inicial, coordenadasActuales() ? 16 : 13);

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; colaboradores de <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'
        }).addTo(mapa);

        if (coordenadasActuales()) {
            colocarMarcador(inicial[0], inicial[1], false);
        }

        mapa.on('click', function (evento) {
            colocarMarcador(evento.latlng.lat, evento.latlng.lng, false);
            escribirCoordenadas(evento.latlng.lat, evento.latlng.lng, 'Punto elegido en el mapa. Guarda para confirmar.');
        });

        if (botonQuitar) {
            botonQuitar.hidden = false;
            botonQuitar.addEventListener('click', function () {
                entradaLat.value = '';
                entradaLon.value = '';
                quitarMarcador();
                mapa.setView(CENTRO, 13);
                avisar('Ubicación quitada. El comercio quedará sin punto en el mapa.');
            });
        }

        if (botonActual) {
            botonActual.hidden = false;
            botonActual.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    avisar('Tu navegador no permite obtener la ubicación actual.', true);
                    return;
                }
                avisar('Obteniendo tu ubicación…');
                navigator.geolocation.getCurrentPosition(function (posicion) {
                    var lat = posicion.coords.latitude;
                    var lon = posicion.coords.longitude;
                    colocarMarcador(lat, lon, true);
                    escribirCoordenadas(lat, lon, 'Ubicación actual aplicada. Ajústala arrastrando el marcador si hace falta.');
                }, function () {
                    avisar('No pudimos obtener tu ubicación. Elige el punto en el mapa.', true);
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        }

        contenedor.dataset.cargado = '1';
        avisar('Haz clic en el mapa o arrastra el marcador para ajustar la ubicación.');
    }

    function cargarRecurso(etiqueta, atributos) {
        return new Promise(function (resolver, rechazar) {
            var recurso = Object.assign(document.createElement(etiqueta), atributos);
            recurso.onload = resolver;
            recurso.onerror = rechazar;
            document.head.append(recurso);
        });
    }

    function cargarLeaflet() {
        if (window.L) {
            return Promise.resolve();
        }
        var estilo = document.createElement('link');
        estilo.rel = 'stylesheet';
        estilo.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        estilo.crossOrigin = '';
        document.head.append(estilo);

        return cargarRecurso('script', {
            src: 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
            crossOrigin: ''
        });
    }

    contenedor.setAttribute('aria-busy', 'true');

    cargarLeaflet().then(function () {
        contenedor.removeAttribute('aria-busy');
        iniciarMapa();
    }).catch(function () {
        contenedor.removeAttribute('aria-busy');
        contenedor.hidden = true;
        avisar('No pudimos cargar el mapa. Escribe la latitud y la longitud a mano.', true);
    });
})();
