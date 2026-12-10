<x-layout titulo="Panel administrativo" ancho="amplio">
    <div class="encabezado-seccion admin-cab">
        <div>
            <h1>Panel administrativo</h1>
            <p>Consulta la cobertura del directorio y el avance comercial del piloto en Latacunga, Cotopaxi.</p>
        </div>
        <a class="boton" href="{{ route('comercio.crear') }}">+ Registrar establecimiento</a>
    </div>

    <nav class="admin-tabs" aria-label="Secciones">
        <a href="#indicadores">Resumen</a>
        <a href="#establecimientos">Establecimientos</a>
        <a href="#importacion">Importar Excel</a>
        <a href="#categorias">Categorías</a>
        <a href="#usuarios">Usuarios</a>
        <a href="#reportes">Reportes</a>
        <a href="{{ route('admin.encuestas.index') }}">Encuestas importadas</a>
    </nav>

    <section class="admin-seccion" id="indicadores" aria-labelledby="titulo-indicadores">
        <h2 id="titulo-indicadores">Impacto y cobertura</h2>
        <div class="bento panel-impacto">
            <section class="tarjeta panel-impacto__principal" aria-labelledby="titulo-resultados">
                <h3 id="titulo-resultados">Resultados comerciales</h3>
                <dl class="panel-impacto__kpis">
                    <div class="kpi kpi--destacado"><dt class="kpi__etiqueta">Puntos de venta activos</dt><dd class="kpi__valor" id="indicador-puntos">—</dd></div>
                    <div class="kpi"><dt class="kpi__etiqueta">Emprendedores con primer pedido</dt><dd class="kpi__valor" id="indicador-pedidos">—</dd></div>
                </dl>
            </section>
            <section class="tarjeta panel-impacto__cobertura" aria-labelledby="titulo-cobertura">
                <h3 id="titulo-cobertura">Directorio de comercios</h3>
                <dl class="panel-impacto__kpis">
                    <div class="kpi"><dt class="kpi__etiqueta">Establecimientos registrados</dt><dd class="kpi__valor" id="kpi-total">—</dd></div>
                    <div class="kpi"><dt class="kpi__etiqueta">Con coordenadas</dt><dd class="kpi__valor" id="kpi-ubicados">—</dd></div>
                    <div class="kpi"><dt class="kpi__etiqueta">Interesados en proveedores</dt><dd class="kpi__valor" id="kpi-interes">—</dd></div>
                    <div class="kpi"><dt class="kpi__etiqueta">Con refrigeración</dt><dd class="kpi__valor" id="kpi-refrigeracion">—</dd></div>
                    <div class="kpi"><dt class="kpi__etiqueta">Fichas verificadas</dt><dd class="kpi__valor" id="kpi-verificados">—</dd></div>
                </dl>
            </section>
            <div class="bento panel-impacto__graficos" id="desgloses" hidden>
                <section class="tarjeta panel-impacto__parroquias"><h3>Cobertura por parroquia</h3><ul class="barras" id="barras-parroquia"></ul></section>
                <section class="tarjeta"><h3>Tipo de comercio</h3><ul class="barras" id="barras-tipo"></ul></section>
                <section class="tarjeta"><h3>Recepción de proveedores</h3><ul class="barras" id="barras-recepcion"></ul></section>
            </div>
        </div>
        <p data-estado role="status"></p>
    </section>

    <section class="tarjeta admin-seccion" id="establecimientos" aria-labelledby="titulo-establecimientos">
        <h2 id="titulo-establecimientos">Establecimientos</h2>
        <p class="pista">Verifica las fichas, corrige su ubicación y revisa posibles duplicados antes de publicarlos en el directorio.</p>
        <form class="fila" id="filtrar-establecimientos">
            <div class="campo">
                <label for="admin-buscar">Buscar</label>
                <input id="admin-buscar" name="q" maxlength="100" placeholder="Nombre, dirección o sector">
            </div>
            <div class="campo">
                <label for="admin-recepcion">Recepción</label>
                <select id="admin-recepcion" name="recepcion">
                    <option value="">Todas</option>
                    <option value="recibe_propuestas">Recibe propuestas</option>
                    <option value="por_confirmar">Por confirmar</option>
                    <option value="no_recibe_por_ahora">No recibe por ahora</option>
                </select>
            </div>
            <div class="campo">
                <label for="admin-verificacion">Verificación</label>
                <select id="admin-verificacion" name="verificacion">
                    <option value="">Todas</option>
                    <option value="verificado">Verificadas</option>
                    <option value="pendiente">Pendientes</option>
                </select>
            </div>
            <button class="boton" type="submit">Filtrar</button>
        </form>
        <div data-lista></div>
        <div class="fila fila--acciones" data-paginacion></div>
        <p data-estado role="status"></p>

        <details class="admin-duplicados">
            <summary>Comprobar posibles duplicados</summary>
            <p class="pista">Compara por nombre, dirección o teléfono antes de registrar un comercio.</p>
            <form class="fila" id="comprobar-duplicados">
                <div class="campo"><label for="dup-nombre">Nombre</label><input id="dup-nombre" name="nombre" maxlength="255" required></div>
                <div class="campo">
                    <label for="dup-tipo">Tipo</label>
                    <input id="dup-tipo" name="tipo" maxlength="80" list="tipos-duplicados" required>
                    <datalist id="tipos-duplicados">
                        @foreach (['tienda', 'minimercado', 'supermercado', 'distribuidor', 'panaderia'] as $tipo)
                            <option value="{{ $tipo }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="campo"><label for="dup-parroquia">Parroquia</label><input id="dup-parroquia" name="parroquia" maxlength="255" required></div>
                <div class="campo"><label for="dup-direccion">Dirección</label><input id="dup-direccion" name="direccion" maxlength="255"></div>
                <div class="campo"><label for="dup-telefono">Teléfono</label><input id="dup-telefono" name="telefono" maxlength="40"></div>
                <button class="boton boton--secundario" type="submit">Buscar coincidencias</button>
            </form>
            <div id="duplicados-resultado"></div>
            <p id="duplicados-estado" role="status"></p>
        </details>
    </section>

    <section class="tarjeta admin-seccion" id="importacion">
        <h2>Importar establecimientos</h2>
        <p class="pista">Sube el Excel (.xlsx) o un CSV. Empieza con <strong>Simular carga</strong>: no guarda nada y te muestra qué pasaría con cada fila.</p>
        <form id="importar-archivo" enctype="multipart/form-data">
            @csrf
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