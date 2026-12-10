(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const base = '/api/admin';

    async function solicitar(ruta, metodo = 'GET', datos) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        let body = datos;
        if (datos && !(datos instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(datos);
        }
        const respuesta = await fetch(base + ruta, { method: metodo, headers, body });
        const json = await respuesta.json();
        if (!respuesta.ok) {
            throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'No se pudo completar la acción.');
        }
        return json;
    }

    function nodo(tipo, texto) {
        const elemento = document.createElement(tipo);
        if (texto) elemento.textContent = texto;
        return elemento;
    }

    function boton(texto, tipo = 'button') {
        const elemento = nodo('button', texto);
        elemento.type = tipo;
        elemento.className = 'boton boton--secundario';
        return elemento;
    }

    function seleccionar(nombre, opciones, valor) {
        const select = nodo('select');
        select.setAttribute('aria-label', nombre);
        for (const [clave, etiqueta] of opciones) select.add(new Option(etiqueta, clave));
        select.value = valor;
        return select;
    }

    function controlar(id, accion) {
        const estado = document.querySelector('#' + id + ' [data-estado]');
        estado.textContent = '';
        return accion(estado).catch(error => { estado.textContent = error.message; });
    }

    function enviar(formulario, id, accion) {
        formulario.addEventListener('submit', evento => {
            evento.preventDefault();
            const botones = Array.from(formulario.querySelectorAll('button'));
            botones.forEach(b => { b.disabled = true; });
            controlar(id, estado => accion(estado, evento.submitter)).finally(() => {
                botones.forEach(b => { b.disabled = false; });
            });
        });
    }

    const ETIQUETAS = {
        recibe_propuestas: 'Recibe propuestas', por_confirmar: 'Por confirmar', no_recibe_por_ahora: 'No recibe por ahora',
    };

    function barras(id, filas, etiqueta = x => x) {
        const lista = document.getElementById(id);
        lista.replaceChildren();
        const maximo = Math.max(1, ...filas.map(f => f.total));
        for (const fila of filas) {
            const relleno = nodo('span');
            relleno.className = 'dato-fila__relleno';
            relleno.style.width = Math.max(4, Math.round((fila.total / maximo) * 100)) + '%';
            const pista = nodo('span');
            pista.className = 'dato-fila__pista';
            pista.append(relleno);
            const item = nodo('li');
            item.className = 'dato-fila';
            item.append(nodo('span', etiqueta(fila.nombre)), pista, nodo('strong', String(fila.total)));
            lista.append(item);
        }
    }

    function cargarIndicadores() {
        return controlar('indicadores', async () => {
            const { indicadores } = await solicitar('/indicadores');
            document.getElementById('indicador-pedidos').textContent = indicadores.emprendedores_con_primer_pedido;
            document.getElementById('indicador-puntos').textContent = indicadores.puntos_venta_activos;
            const d = indicadores.directorio;
            if (!d) return;
            document.getElementById('kpi-total').textContent = d.total;
            document.getElementById('kpi-ubicados').textContent = d.con_coordenadas;
            document.getElementById('kpi-interes').textContent = d.interesados_en_proveedores;
            document.getElementById('kpi-refrigeracion').textContent = d.con_refrigeracion;
            document.getElementById('kpi-verificados').textContent = d.verificados;
            barras('barras-parroquia', d.por_parroquia);
            barras('barras-tipo', d.por_tipo, n => n.charAt(0).toUpperCase() + n.slice(1));
            barras('barras-recepcion', d.por_recepcion, n => ETIQUETAS[n] || n);
            document.getElementById('desgloses').hidden = d.total === 0;
        });
    }

    async function mostrarCategorias() {
        const { categorias } = await solicitar('/categorias');
        const lista = document.querySelector('#categorias [data-lista]');
        lista.replaceChildren();
        for (const categoria of categorias) {
            const formulario = nodo('form');
            formulario.className = 'fila';
            const nombre = nodo('input');
            nombre.setAttribute('aria-label', 'Nombre de ' + categoria.nombre);
            nombre.required = true;
            nombre.maxLength = 255;
            nombre.value = categoria.nombre;
            const activa = seleccionar('Disponibilidad de ' + categoria.nombre,
                [['1', 'Activa'], ['0', 'Inactiva']], categoria.activa ? '1' : '0');
            formulario.append(nombre, activa, boton('Guardar', 'submit'));
            enviar(formulario, 'categorias', async estado => {
                await solicitar('/categorias/' + categoria.id, 'PATCH', { nombre: nombre.value, activa: activa.value === '1' });
                estado.textContent = 'Categoría actualizada.';
                await mostrarCategorias();
            });
            lista.append(formulario);
        }
    }

    function mostrarUsuario(usuario, lista) {
        const formulario = nodo('form');
        formulario.className = 'fila';
        formulario.append(nodo('strong', usuario.name), nodo('span', usuario.email));
        if (usuario.rol === 'administrador') {
            formulario.append(nodo('span', 'Administrador'));
        } else {
            const rol = seleccionar('Rol de ' + usuario.name,
                [['emprendedor', 'Emprendedor'], ['comercio', 'Propietario']], usuario.rol);
            const estadoCuenta = seleccionar('Estado de ' + usuario.name,
                [['0', 'Activa'], ['1', 'Suspendida']], usuario.suspendido_en ? '1' : '0');
            formulario.append(rol, estadoCuenta, boton('Guardar', 'submit'));
            enviar(formulario, 'usuarios', async estado => {
                await solicitar('/usuarios/' + usuario.id, 'PATCH', { rol: rol.value, suspendido: estadoCuenta.value === '1' });
                estado.textContent = 'Usuario actualizado.';
            });
        }
        lista.append(formulario);
    }

    function mostrarReporte(reporte, lista) {
        const detalle = nodo('article');
        const ficha = nodo('a', 'Ver establecimiento #' + reporte.establecimiento_id);
        ficha.href = '/establecimientos/' + encodeURIComponent(reporte.establecimiento_id);
        detalle.append(ficha, nodo('p', reporte.descripcion), nodo('p', 'Estado: ' + reporte.estado));
        if (reporte.resolucion) detalle.append(nodo('p', reporte.resolucion));
        if (reporte.estado === 'pendiente') {
            const formulario = nodo('form');
            formulario.className = 'fila';
            const estadoReporte = seleccionar('Resultado del reporte', [['resuelto', 'Resuelto'], ['descartado', 'Descartado']], 'resuelto');
            const resolucion = nodo('textarea');
            resolucion.setAttribute('aria-label', 'Resolución del reporte');
            resolucion.required = true;
            resolucion.maxLength = 4000;
            formulario.append(estadoReporte, resolucion, boton('Guardar resolución', 'submit'));
            enviar(formulario, 'reportes', async estado => {
                await solicitar('/reportes/' + reporte.id, 'PATCH', { estado: estadoReporte.value, resolucion: resolucion.value });
                estado.textContent = 'Reporte actualizado.';
                await cargarPagina('reportes', mostrarReporte, lista.dataset.cursor);
            });
            detalle.append(formulario);
        }
        lista.append(detalle);
    }

    async function cargarPagina(id, mostrar, cursor = '') {
        const parametros = new URLSearchParams({ por_cursor: '1' });
        if (cursor) parametros.set('cursor', cursor);
        const respuesta = await solicitar('/' + id + '?' + parametros);
        const paginador = respuesta[id];
        const lista = document.querySelector('#' + id + ' [data-lista]');
        const controles = document.querySelector('#' + id + ' [data-paginacion]');
        lista.replaceChildren();
        lista.dataset.cursor = cursor;
        for (const elemento of paginador.data) mostrar(elemento, lista);
        if (!paginador.data.length) lista.append(nodo('p', 'No hay registros.'));
        const anterior = boton('Anterior');
        const siguiente = boton('Siguiente');
        anterior.disabled = !paginador.prev_cursor;
        siguiente.disabled = !paginador.next_cursor;

        function cambiar(destino) {
            anterior.disabled = siguiente.disabled = true;
            controlar(id, () => cargarPagina(id, mostrar, destino)).finally(() => {
                anterior.disabled = !paginador.prev_cursor;
                siguiente.disabled = !paginador.next_cursor;
            });
        }

        anterior.onclick = () => cambiar(paginador.prev_cursor);
        siguiente.onclick = () => cambiar(paginador.next_cursor);
        controles.replaceChildren(anterior, siguiente);
    }

    enviar(document.getElementById('crear-categoria'), 'categorias', async estado => {
        const nombre = document.getElementById('categoria-nombre');
        await solicitar('/categorias', 'POST', { nombre: nombre.value, activa: true });
        nombre.value = '';
        estado.textContent = 'Categoría creada.';
        await mostrarCategorias();
    });

    const formulario = document.getElementById('importar-archivo');
    const zona = document.getElementById('zona-archivo');
    const entradaArchivo = document.getElementById('archivo');
    const mostrarNombre = () => {
        const f = entradaArchivo.files[0];
        document.getElementById('nombre-archivo').textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : 'Ningún archivo seleccionado';
    };
    entradaArchivo.addEventListener('change', mostrarNombre);
    ['dragenter', 'dragover'].forEach(t => zona.addEventListener(t, e => { e.preventDefault(); zona.classList.add('is-arrastre'); }));
    ['dragleave', 'drop'].forEach(t => zona.addEventListener(t, e => { e.preventDefault(); zona.classList.remove('is-arrastre'); }));
    zona.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) { entradaArchivo.files = e.dataTransfer.files; mostrarNombre(); }
    });

    const ESTADOS = {
        importada: ['Importada', 'ok'], valida: ['Lista', 'ok'], invalida: ['Inválida', 'error'],
        posible_duplicado: ['Posible duplicado', 'aviso'], revisar: ['Revisar ubicación', 'aviso'],
        reintentar: ['Reintentar', 'aviso'], error: ['Error al guardar', 'error'],
    };

    function mini(etiqueta, valor, clase) {
        const caja = nodo('div');
        caja.className = 'mini' + (clase ? ' mini--' + clase : '');
        caja.append(nodo('strong', String(valor ?? 0)), nodo('span', etiqueta));
        return caja;
    }

    enviar(formulario, 'importacion', async (estado, pulsado) => {
        const datos = new FormData(formulario);
        datos.set('simular', pulsado?.value || '1');
        // Una casilla sin marcar no se envía; se manda explícita para no usar el valor por defecto.
        for (const nombre of ['todas_las_hojas', 'archivar', 'corregir_signo']) {
            datos.set(nombre, formulario.elements[nombre].checked ? '1' : '0');
        }
        estado.textContent = 'Procesando archivo… puede tardar unos segundos.';
        const resultado = await solicitar('/establecimientos/importar-archivo', 'POST', datos);
        const r = resultado.resumen;
        document.getElementById('importacion-resumen').replaceChildren(
            mini('Filas leídas', r.total),
            mini(resultado.simulacion ? 'Listas para importar' : 'Importadas', resultado.simulacion ? r.validas_para_importar : r.importadas, 'bueno'),
            mini('Posibles duplicados', r.posibles_duplicados, r.posibles_duplicados ? 'alerta' : ''),
            mini('Ubicación a revisar', r.revisar, r.revisar ? 'alerta' : ''),
            mini('Inválidas', r.invalidas, r.invalidas ? 'alerta' : ''),
        );
        const hojas = document.getElementById('importacion-hojas');
        hojas.replaceChildren(...(resultado.hojas || []).filter(h => h.estado === 'omitida')
            .map(h => nodo('li', 'Hoja «' + h.nombre + '» omitida: ' + h.motivo)));

        const atencion = resultado.filas.filter(f => !['valida', 'importada'].includes(f.estado) || f.motivo);
        const detalles = document.getElementById('filas-revisar');
        detalles.hidden = atencion.length === 0;
        const cuerpo = detalles.querySelector('tbody');
        cuerpo.replaceChildren(...atencion.slice(0, 200).map(f => {
            const fila = nodo('tr');
            const [texto, tono] = ESTADOS[f.estado] || [f.estado, 'neutro'];
            const sello = nodo('span', texto);
            sello.className = 'sello sello--' + tono;
            const celdaEstado = nodo('td');
            celdaEstado.append(sello);
            fila.append(nodo('td', f.hoja || '—'), nodo('td', String(f.fila)), nodo('td', f.nombre || '—'), celdaEstado, nodo('td', f.motivo || ''));
            return fila;
        }));
        estado.textContent = (resultado.simulacion ? 'Simulación terminada: no se guardó nada.' : 'Importación terminada.')
            + (atencion.length > 200 ? ' Se muestran las primeras 200 filas que necesitan atención.' : '');
        if (!resultado.simulacion) cargarIndicadores();
    });

    cargarIndicadores();
    controlar('categorias', mostrarCategorias);
    controlar('usuarios', () => cargarPagina('usuarios', mostrarUsuario));
    controlar('reportes', () => cargarPagina('reportes', mostrarReporte));
})();