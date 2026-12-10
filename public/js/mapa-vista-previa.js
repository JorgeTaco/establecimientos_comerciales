(function () {
    'use strict';

    const boton = document.getElementById('mostrar-mapa-ejemplo');
    const panel = document.getElementById('panel-mapa-ejemplo');
    const aviso = document.getElementById('estado-mapa-ejemplo');
    const lienzo = document.getElementById('mapa-ejemplo');
    const mapas = window.MapasComerciales;
    let puntos = [];
    let mapa;
    let marcadores;
    let carga;

    function ficha(comercio) {
        const contenido = document.createElement('div');
        const nombre = document.createElement('strong');
        const detalle = document.createElement('p');
        nombre.textContent = comercio.nombre;
        detalle.textContent = [comercio.tipoEtiqueta || comercio.tipo, comercio.parroquia, comercio.estadoEtiqueta].filter(Boolean).join(' · ');
        contenido.append(nombre, detalle);
        return contenido;
    }

    function dibujar() {
        if (panel.hidden || !mapa) return;
        marcadores.clearLayers();
        puntos.forEach(comercio => mapas.marcador(comercio).bindPopup(ficha(comercio)).addTo(marcadores));
        mapas.ajustar(mapa, marcadores);
        aviso.textContent = puntos.length
            ? puntos.length + (puntos.length === 1 ? ' comercio con coordenadas' : ' comercios con coordenadas') + ' · OpenStreetMap'
            : 'Ningún comercio de esta selección tiene coordenadas.';
    }

    boton.addEventListener('click', async function () {
        panel.hidden = !panel.hidden;
        boton.setAttribute('aria-expanded', String(!panel.hidden));
        boton.textContent = panel.hidden ? 'Mostrar mapa' : 'Ocultar mapa';
        if (panel.hidden) return;
        if (!carga) {
            aviso.textContent = 'Cargando el mapa…';
            lienzo.hidden = false;
            carga = mapas.crear(lienzo).then(function (vista) {
                mapa = vista;
                marcadores = window.L.featureGroup().addTo(vista);
            }).catch(function () {
                carga = null;
                lienzo.hidden = true;
                aviso.textContent = 'No se pudo cargar el mapa. Puedes seguir consultando las fichas.';
            });
        }
        await carga;
        dibujar();
    });

    window.MapaVistaPrevia = {
        actualizar(comercios) {
            puntos = comercios.filter(mapas.tieneCoordenadas);
            boton.hidden = false;
            boton.disabled = panel.hidden && !puntos.length;
            dibujar();
        }
    };
})();
