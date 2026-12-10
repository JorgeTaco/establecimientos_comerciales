<x-layout titulo="Comercios compatibles · {{ $producto->nombre }}">
    <header class="encabezado-seccion">
        <div>
            <h1>Comercios compatibles</h1>
            <p>Encuentra dónde ofrecer <strong>{{ $producto->nombre }}</strong> según categoría, zona de entrega, refrigeración y pedido.</p>
        </div>
        <a href="{{ route('productos.show', $producto) }}" class="boton boton--secundario">Volver al producto</a>
    </header>

    <section aria-label="Resultados de compatibilidad">
        <p class="aviso aviso--info" id="aviso-compatibilidad" role="note" hidden></p>
        <p id="estado-carga" role="status">Cargando comercios compatibles…</p>
        <div id="estado-error" class="mensaje mensaje--error" role="alert" hidden></div>
        <div id="estado-vacio" class="tarjeta estado-vacio" hidden>
            <h2>Sin coincidencias para este producto</h2>
            <p>Revisa la categoría, la zona de entrega y el pedido mínimo de tu producto.</p>
            <a href="{{ route('productos.edit', $producto) }}" class="boton boton--secundario">Revisar producto</a>
        </div>

        <div id="lista-compatibles" hidden>
            <ul class="listado" id="listado-compatibles"></ul>
        </div>
    </section>

    <script>
        (function () {
            var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            var lista = document.getElementById('listado-compatibles');
            var carga = document.getElementById('estado-carga');
            var error = document.getElementById('estado-error');
            var vacio = document.getElementById('estado-vacio');
            var visible = document.getElementById('lista-compatibles');
            var avisoCompatibilidad = document.getElementById('aviso-compatibilidad');

            function cargar() {
                fetch('/api/productos/{{ $producto->id }}/establecimientos-compatibles', {
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    credentials: 'same-origin'
                })
                .then(function (res) {
                    if (!res.ok) throw new Error('No se pudieron cargar los comercios compatibles.');
                    return res.json();
                })
                .then(function (data) {
                    carga.hidden = true;
                    if (data.aviso) {
                        avisoCompatibilidad.textContent = data.aviso;
                        avisoCompatibilidad.hidden = false;
                    }
                    var comercios = data.establecimientos || [];
                    if (comercios.length === 0) {
                        vacio.hidden = false;
                        visible.hidden = true;
                        return;
                    }
                    vacio.hidden = true;
                    visible.hidden = false;
                    comercios.forEach(function (c) {
                        var li = document.createElement('li');
                        li.className = 'tarjeta compatible';
                        var motivosHtml = (c.motivos || []).map(function (m) {
                            return '<span class="motivo motivo--positivo">✓ ' + escapeHtml(m) + '</span>';
                        }).join('');
                        var pendientesHtml = (c.pendientes || []).map(function (p) {
                            return '<span class="motivo motivo--pendiente">⚠ ' + escapeHtml(p) + '</span>';
                        }).join('');
                        li.innerHTML = '<div class="compatible__info">' +
                            '<span class="sello sello--ok">Compatible</span>' +
                            '<h2 class="compatible__nombre">' + escapeHtml(c.nombre) + '</h2>' +
                            '<div class="compatible__meta">' + escapeHtml(c.tipoEtiqueta || c.tipo) + ' · ' + escapeHtml(c.parroquia || '') + '</div>' +
                            '</div>' +
                            '<div class="compatible__motivos">' +
                            motivosHtml + pendientesHtml +
                            '</div>' +
                            '<div class="compatible__accion">' +
                            '<a href="/establecimientos/' + encodeURIComponent(c.id) + '?desde_producto={{ $producto->id }}" class="boton boton--secundario">Ver ficha</a>' +
                            '</div>';
                        lista.appendChild(li);
                    });
                })
                .catch(function (fallo) {
                    carga.hidden = true;
                    error.textContent = fallo.message;
                    error.hidden = false;
                });
            }

            function escapeHtml(texto) {
                var d = document.createElement('div');
                d.textContent = texto;
                return d.innerHTML;
            }

            cargar();
        })();
    </script>
</x-layout>
