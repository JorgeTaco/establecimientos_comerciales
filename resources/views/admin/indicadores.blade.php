<x-layout titulo="Panel administrativo" ancho="amplio">
    <div class="admin-cab">
        <div>
            <h1>Panel administrativo</h1>
            <p>Resumen del piloto de lácteos en Latacunga, Cotopaxi.</p>
        </div>
        <a class="boton" href="{{ route('comercio.crear') }}">+ Registrar establecimiento</a>
    </div>

    <nav class="admin-tabs" aria-label="Secciones">
        <a href="#indicadores">Resumen</a>
        <a href="#importacion">Importar Excel</a>
        <a href="#categorias">Categorías</a>
        <a href="#usuarios">Usuarios</a>
        <a href="#reportes">Reportes</a>
        <a href="{{ route('admin.encuestas.index') }}">Encuestas importadas</a>
    </nav>

    <section class="admin-seccion" id="indicadores">
        <div class="kpis">
            <div class="kpi"><span class="kpi__valor" id="kpi-total">—</span><span class="kpi__etiqueta">Establecimientos en el mapa</span></div>
            <div class="kpi kpi--cielo"><span class="kpi__valor" id="kpi-ubicados">—</span><span class="kpi__etiqueta">Con ubicación exacta</span></div>
            <div class="kpi kpi--amarillo"><span class="kpi__valor" id="kpi-interes">—</span><span class="kpi__etiqueta">Interesados en nuevos proveedores</span></div>
            <div class="kpi kpi--marino"><span class="kpi__valor" id="kpi-refrigeracion">—</span><span class="kpi__etiqueta">Con refrigeración</span></div>
            <div class="kpi kpi--coral"><span class="kpi__valor" id="kpi-verificados">—</span><span class="kpi__etiqueta">Verificados</span></div>
            <div class="kpi kpi--cielo"><span class="kpi__valor" id="indicador-pedidos">—</span><span class="kpi__etiqueta">Emprendedores con primer pedido</span></div>
            <div class="kpi kpi--amarillo"><span class="kpi__valor" id="indicador-puntos">—</span><span class="kpi__etiqueta">Puntos de venta activos</span></div>
        </div>
        <div class="admin-grid" id="desgloses" hidden>
            <div class="tarjeta"><h3>Por parroquia</h3><ul class="barras" id="barras-parroquia"></ul></div>
            <div class="tarjeta"><h3>Por tipo de comercio</h3><ul class="barras" id="barras-tipo"></ul></div>
            <div class="tarjeta"><h3>Recepción de proveedores</h3><ul class="barras" id="barras-recepcion"></ul></div>
        </div>
        <p data-estado role="status"></p>
    </section>

    <section class="tarjeta admin-seccion" id="importacion">
        <h2>Importar establecimientos</h2>
        <p class="pista">Sube el Excel (.xlsx) o un CSV. Empieza con <strong>Simular carga</strong>: no guarda nada y te muestra qué pasaría con cada fila.</p>
        <form id="importar-archivo" enctype="multipart/form-data">
            <label class="zona-archivo" id="zona-archivo" for="archivo">
                <span class="zona-archivo__icono" aria-hidden="true">↑</span>
                <span class="zona-archivo__titulo">Arrastra tu Excel aquí o haz clic para elegirlo</span>
                <span class="zona-archivo__nombre" id="nombre-archivo">Ningún archivo seleccionado</span>
                <input id="archivo" name="archivo" type="file" accept=".xlsx,.csv" required class="visualmente-oculto">
            </label>
            <div class="opciones">
                <label class="opcion"><input type="checkbox" name="todas_las_hojas" checked><span><strong>Leer todas las hojas</strong> del Excel (por ejemplo, una por grupo).</span></label>
                <label class="opcion"><input type="checkbox" name="archivar" checked><span><strong>Guardar una copia de los datos originales</strong> (todas las columnas) al importar.</span></label>
                <label class="opcion"><input type="checkbox" name="corregir_signo" checked><span><strong>Corregir latitudes con signo invertido</strong> cuando el punto corregido cae en la zona del piloto.</span></label>
            </div>
            <div class="fila fila--acciones">
                <button type="submit" name="simular" value="1" class="boton boton--secundario">Simular carga</button>
                <button type="submit" name="simular" value="0" class="boton">Importar filas válidas</button>
            </div>
        </form>
        <p data-estado role="status"></p>
        <div id="importacion-resumen" class="resumen-importacion"></div>
        <ul id="importacion-hojas" class="notas-hojas"></ul>
        <details id="filas-revisar" hidden open>
            <summary><strong>Filas que necesitan atención</strong></summary>
            <div class="tabla-scroll">
                <table class="tabla-resultados">
                    <thead><tr><th>Hoja</th><th>Fila</th><th>Comercio</th><th>Estado</th><th>Observación</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </details>
    </section>

    <section class="tarjeta admin-seccion" id="categorias">
        <h2>Categorías</h2>
        <form id="crear-categoria" class="fila">
            <div class="campo">
                <label for="categoria-nombre">Nueva categoría</label>
                <input id="categoria-nombre" name="nombre" required maxlength="255">
            </div>
            <button type="submit" class="boton">Crear categoría</button>
        </form>
        <div data-lista></div>
        <p data-estado role="status"></p>
    </section>

    <section class="tarjeta admin-seccion" id="usuarios">
        <h2>Usuarios</h2>
        <div data-lista></div>
        <div class="fila fila--acciones" data-paginacion></div>
        <p data-estado role="status"></p>
    </section>

    <section class="tarjeta admin-seccion" id="reportes">
        <h2>Reportes de establecimientos</h2>
        <div data-lista></div>
        <div class="fila fila--acciones" data-paginacion></div>
        <p data-estado role="status"></p>
    </section>
    <script src="{{ asset('js/administracion.js') }}" defer></script>
</x-layout>