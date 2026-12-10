<x-layout titulo="Evaluación del piloto">
    @php
        $cuenta = auth()->user();
        $recorridos = [
            'emprendedor' => ['Emprendedor', 'Registra un producto, encuentra comercios compatibles y sigue una oportunidad.', 'Registrar un producto', 'productos.crear'],
            'comercio' => ['Comercio', 'Gestiona tu ficha y responde propuestas de proveedores.', 'Ver propuestas recibidas', 'propuestas.recibidas'],
            'administrador' => ['Administrador', 'Consulta la cobertura del directorio, revisa reportes y simula una importación.', 'Abrir indicadores', 'admin.indicadores'],
        ];
        $recorridoActual = $cuenta?->suspendido_en === null ? ($recorridos[$cuenta?->rol] ?? null) : null;
    @endphp

    <section class="portada-piloto" aria-labelledby="titulo-evaluacion">
        <p class="portada-piloto__contexto">Evaluación del piloto de lácteos · Latacunga, Cotopaxi</p>
        <h1 id="titulo-evaluacion">Del primer contacto al primer pedido</h1>
        <p class="portada-piloto__texto">Encontrar compradores locales toma tiempo. Consulta qué comercios reciben proveedores, compara sus condiciones de compra y registra cada paso de tu oportunidad.</p>
        <div class="portada-piloto__acciones">
            @guest
                <a class="boton" href="{{ route('login', ['evaluacion' => 1]) }}">Entrar con la cuenta de evaluación</a>
            @endguest
            @if ($recorridoActual)
                <a class="boton" href="{{ route($recorridoActual[3]) }}">{{ $recorridoActual[2] }}</a>
            @endif
            <a class="boton boton--secundario" href="{{ route('establecimientos.index') }}">Explorar el directorio</a>
        </div>
    </section>

    <section class="portada-piloto__recorridos" aria-labelledby="recorridos-piloto">
        <div class="encabezado-seccion">
            <div>
                <h2 id="recorridos-piloto">Recorridos de evaluación</h2>
                @guest <p>Elige un rol e inicia sesión con la cuenta de evaluación correspondiente.</p> @endguest
            </div>
        </div>
        <div class="bento">
            @foreach ($recorridos as $rol => [$etiqueta, $descripcion, $accion, $ruta])
                <article class="tarjeta portada-piloto__rol">
                    <h3>{{ $etiqueta }}</h3>
                    <p>{{ $descripcion }}</p>
                    @guest
                        <a class="boton boton--secundario" href="{{ route('login', ['evaluacion' => 1, 'rol' => $rol]) }}">Entrar como {{ mb_strtolower($etiqueta) }}</a>
                    @else
                        @if ($recorridoActual && $cuenta->rol === $rol)
                            <a class="boton boton--secundario" href="{{ route($ruta) }}">{{ $accion }}</a>
                        @endif
                    @endguest
                </article>
            @endforeach
        </div>
    </section>
</x-layout>
