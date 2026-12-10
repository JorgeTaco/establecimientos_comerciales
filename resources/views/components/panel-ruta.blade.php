<section {{ $attributes->class('panel-ruta') }} hidden aria-labelledby="ruta-titulo">
    <header class="panel-ruta__cabecera">
        <h3 id="ruta-titulo" data-ruta-titulo>Cómo llegar</h3>
        <button type="button" class="boton boton--secundario" id="cerrar-ruta" data-ruta-cerrar>Cerrar</button>
    </header>
    <div class="panel-ruta__acciones">
        <button type="button" class="boton" data-ruta-origen="centro">Desde el centro de Latacunga</button>
        <button type="button" class="boton boton--secundario" data-ruta-origen="ubicacion">Desde mi ubicación</button>
        <button type="button" class="boton boton--secundario" data-ruta-origen="manual">Elegir salida en el mapa</button>
        <button type="button" class="boton boton--secundario" data-ruta-centro-mapa hidden>Marcar el centro del mapa</button>
        <button type="button" class="boton" data-ruta-confirmar hidden>Confirmar salida</button>
    </div>
    <p class="pista" role="status" data-ruta-estado></p>
    <dl class="panel-ruta__resumen" data-ruta-resumen hidden>
        <div><dt>Distancia</dt><dd id="ruta-distancia" data-ruta-distancia></dd></div>
        <div><dt>Tiempo estimado</dt><dd id="ruta-tiempo" data-ruta-tiempo></dd></div>
    </dl>
    <a data-ruta-externo target="_blank" rel="noopener noreferrer">Ver ubicación en OpenStreetMap</a>
</section>
