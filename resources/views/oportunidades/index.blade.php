<x-layout titulo="Mis oportunidades">
    <header class="encabezado-seccion">
        <div>
            <h1>Mis oportunidades</h1>
            <p>Organiza tus contactos con comercios, registra la próxima gestión y sigue cada oportunidad hasta el primer pedido.</p>
        </div>
        <a href="{{ route('establecimientos.index') }}" class="boton">Explorar comercios</a>
    </header>

    <p id="carga-oportunidades" role="status">Cargando oportunidades…</p>
    <p id="error-oportunidades" class="aviso aviso--error" role="alert" hidden></p>

    <div id="estado-vacio" class="tarjeta estado-vacio" hidden>
        <span class="estado-vacio__icono" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 20V4m0 16h16M8 15l4-4 3 2 5-6"/></svg>
        </span>
        <h2>Todavía no tienes oportunidades</h2>
        <p>Abre la ficha de un comercio y pulsa «Guardar oportunidad» para empezar el seguimiento.</p>
        <a href="{{ route('establecimientos.index') }}" class="boton">Ir al directorio</a>
    </div>

    <div id="lista-oportunidades" hidden>
        <div class="flujo-vistas" role="group" aria-label="Presentación de las oportunidades">
            <button class="boton boton--secundario" type="button" id="boton-etapas" aria-controls="etapas-oportunidades" aria-pressed="true">Etapas</button>
            <button class="boton boton--secundario" type="button" id="boton-oportunidades-lista" aria-controls="listado-oportunidades" aria-pressed="false">Lista</button>
        </div>
        <p id="verificacion-propuestas" class="pista" role="status" hidden></p>
        <div class="bento flujo-oportunidades" id="etapas-oportunidades">
            @foreach (['contacto' => 'Contacto inicial', 'propuesta' => 'Propuesta enviada', 'negociacion' => 'Negociación', 'pedido' => 'Primer pedido', 'cerrada' => 'No concretadas'] as $clave => $etapa)
                <section class="flujo-oportunidades__etapa" data-etapa="{{ $clave }}" @if ($clave === 'cerrada') hidden @endif>
                    <h2>{{ $etapa }} <span class="flujo-oportunidades__total" data-total></span></h2>
                    <ul data-tarjetas></ul>
                    <p class="pista" data-etapa-vacia>Sin oportunidades en esta etapa.</p>
                </section>
            @endforeach
        </div>
        <ul class="flujo-oportunidades__lista" id="listado-oportunidades" hidden></ul>
    </div>

    <script src="{{ asset('js/oportunidades.js') }}" defer></script>
</x-layout>
