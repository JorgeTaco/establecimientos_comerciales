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

    var mapas = window.MapasComerciales;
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

    function colocarMarcador(lat, lon, moverMapa) {
        if (marcador) {
            marcador.setLatLng([lat, lon]);
        } else {
            marcador = mapas.marcador({ nombre: 'Ubicación del comercio', latitud: lat, longitud: lon }, {
                draggable: true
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

    async function iniciarMapa() {
        var inicial = coordenadasActuales();
        mapa = await mapas.crear(contenedor, inicial || CENTRO, inicial ? 16 : 13);

        if (inicial) {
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

    contenedor.setAttribute('aria-busy', 'true');
    iniciarMapa().catch(function () {
        contenedor.hidden = true;
        avisar('No pudimos cargar el mapa. Escribe la latitud y la longitud a mano.', true);
    }).finally(function () {
        contenedor.removeAttribute('aria-busy');
    });
})();
