(function () {
    'use strict';

    const boton = document.getElementById('btn-como-llegar');
    const contenedor = document.getElementById('mapa-como-llegar');
    const lienzo = contenedor.querySelector('[data-mapa-lienzo]');
    const aviso = contenedor.querySelector('[data-mapa-estado]');
    const mapas = window.MapasComerciales;
    const comercio = {
        nombre: contenedor.dataset.comercio,
        tipo: contenedor.dataset.tipo,
        latitud: Number(contenedor.dataset.latitud),
        longitud: Number(contenedor.dataset.longitud)
    };
    let creacion;

    function prepararMapa() {
        creacion ??= mapas.crear(lienzo, [comercio.latitud, comercio.longitud], 16).then(mapa => {
            mapas.marcador(comercio).addTo(mapa);
            aviso.textContent = '';
            return mapa;
        }).catch(error => {
            creacion = null;
            aviso.textContent = 'El mapa no está disponible. Puedes abrir la ubicación en OpenStreetMap.';
            throw error;
        });
        return creacion;
    }

    const ruta = mapas.panelRuta(contenedor.querySelector('#panel-ruta'), prepararMapa, function () {
        contenedor.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
        boton.textContent = 'Cómo llegar';
    });

    boton.addEventListener('click', function () {
        if (!contenedor.hidden) {
            ruta.cerrar();
            return;
        }
        contenedor.hidden = false;
        boton.setAttribute('aria-expanded', 'true');
        boton.textContent = 'Ocultar mapa';
        ruta.abrir(comercio, boton);
        prepararMapa().then(mapa => mapa.invalidateSize({ pan: false })).catch(() => {});
    });
})();
