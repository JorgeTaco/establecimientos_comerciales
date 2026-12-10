(function () {
    'use strict';

    const estados = {
        por_contactar: { etiqueta: 'Por contactar', etapa: 'contacto', tono: 'neutro' },
        contactado: { etiqueta: 'Contactado', etapa: 'contacto', tono: 'neutro' },
        muestra_entregada: { etiqueta: 'Muestra entregada', etapa: 'negociacion', tono: 'aviso' },
        en_negociacion: { etiqueta: 'En negociación', etapa: 'negociacion', tono: 'aviso' },
        primer_pedido: { etiqueta: 'Primer pedido', etapa: 'pedido', tono: 'ok' },
        punto_venta_activo: { etiqueta: 'Punto de venta activo', etapa: 'pedido', tono: 'ok' },
        no_concretada: { etiqueta: 'No concretada', etapa: 'cerrada', tono: 'error' }
    };
    const avance = { contacto: 1, propuesta: 2, negociacion: 3, pedido: 4 };
    const api = '/api/oportunidades';
    const lista = document.getElementById('listado-oportunidades');
    const tablero = document.getElementById('etapas-oportunidades');
    const botonEtapas = document.getElementById('boton-etapas');
    const botonLista = document.getElementById('boton-oportunidades-lista');
    const avisoPropuestas = document.getElementById('verificacion-propuestas');
    const avisoCarga = document.getElementById('aviso-oportunidades');
    const carga = document.getElementById('carga-oportunidades');
    let oportunidades = [];
    let verificando;

    async function obtener(url) {
        const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!respuesta.ok) throw new Error('No se pudo completar la consulta.');
        return respuesta.json();
    }

    function nodo(etiqueta, clase, texto) {
        const elemento = document.createElement(etiqueta);
        if (clase) elemento.className = clase;
        if (texto) elemento.textContent = texto;
        return elemento;
    }

    function tarjeta(oportunidad, etapa) {
        const { datos, estado } = oportunidad;
        const fila = nodo('li', 'tarjeta flujo-oportunidades__tarjeta');
        const enlace = nodo('a', 'flujo-oportunidades__nombre', datos.establecimiento?.nombre || 'Comercio');
        enlace.href = '/oportunidades/' + encodeURIComponent(datos.id);
        fila.append(enlace, nodo('span', 'sello sello--' + estado.tono, estado.etiqueta));
        if (datos.proxima_gestion) {
            fila.append(nodo('p', 'pista', 'Próxima gestión · ' + datos.proxima_gestion));
        }
        if (avance[etapa]) {
            const progreso = nodo('progress', 'flujo-oportunidades__avance');
            progreso.max = 4;
            progreso.value = avance[etapa];
            progreso.setAttribute('aria-label', 'Etapa comercial ' + progreso.value + ' de 4');
            fila.append(progreso);
        }
        return fila;
    }

    function renderizar() {
        const grupos = new Map(Array.from(tablero.querySelectorAll('[data-etapa]'), seccion => [seccion.dataset.etapa, []]));
        lista.replaceChildren();
        for (const oportunidad of oportunidades) {
            const etapa = oportunidad.propuestaEnviada && oportunidad.estado.etapa === 'contacto'
                ? 'propuesta' : oportunidad.estado.etapa;
            grupos.get(etapa).push(tarjeta(oportunidad, etapa));
            lista.append(tarjeta(oportunidad, etapa));
        }
        for (const seccion of tablero.querySelectorAll('[data-etapa]')) {
            const tarjetas = grupos.get(seccion.dataset.etapa);
            seccion.querySelector('[data-tarjetas]').replaceChildren(...tarjetas);
            seccion.querySelector('[data-total]').textContent = tarjetas.length;
            seccion.querySelector('[data-etapa-vacia]').hidden = tarjetas.length > 0;
            seccion.hidden = seccion.dataset.etapa === 'cerrada' && tarjetas.length === 0;
        }
    }

    async function verificarPropuestas() {
        const contactos = oportunidades.filter(item => item.estado.etapa === 'contacto');
        if (!contactos.length) return;
        avisoPropuestas.hidden = false;
        avisoPropuestas.textContent = 'Actualizando estado de tus contactos…';
        let fallos = 0;
        for (let inicio = 0; inicio < contactos.length; inicio += 5) {
            const resultados = await Promise.allSettled(contactos.slice(inicio, inicio + 5).map(async item => {
                const { propuestas } = await obtener(api + '/' + encodeURIComponent(item.datos.id) + '/propuestas');
                item.propuestaEnviada = propuestas.length > 0;
            }));
            fallos += resultados.filter(resultado => resultado.status === 'rejected').length;
        }
        renderizar();
        avisoPropuestas.hidden = tablero.hidden || fallos === 0;
        avisoPropuestas.textContent = fallos ? 'Algunos contactos siguen pendientes de actualizar. Puedes revisarlos desde su ficha.' : '';
    }

    function seleccionarVista(etapas) {
        tablero.hidden = !etapas;
        lista.hidden = etapas;
        botonEtapas.setAttribute('aria-pressed', String(etapas));
        botonLista.setAttribute('aria-pressed', String(!etapas));
        avisoPropuestas.hidden = !etapas || !avisoPropuestas.textContent;
        if (etapas) verificando ??= verificarPropuestas();
    }

    botonEtapas.addEventListener('click', () => seleccionarVista(true));
    botonLista.addEventListener('click', () => seleccionarVista(false));

    document.getElementById('reintentar-oportunidades').addEventListener('click', iniciar);

    async function iniciar() {
        avisoCarga.hidden = true;
        carga.hidden = false;
        try {
            const resultado = await obtener(api);
            oportunidades = resultado.oportunidades.map(datos => ({
                datos,
                estado: estados[datos.estado] || { etiqueta: 'Estado pendiente de revisar', etapa: 'contacto', tono: 'neutro' }
            }));
            if (oportunidades.length) {
                renderizar();
                document.getElementById('lista-oportunidades').hidden = false;
                seleccionarVista(true);
            } else {
                document.getElementById('estado-vacio').hidden = false;
            }
        } catch {
            const aviso = document.getElementById('error-oportunidades');
            aviso.textContent = 'No pudimos cargar tus oportunidades.';
            avisoCarga.hidden = false;
            aviso.hidden = false;
        } finally {
            carga.hidden = true;
        }
    }

    iniciar();
})();
