<x-layout titulo="Acceso por perfil">
    @php
        $cuenta = auth()->user();
        $perfiles = [
            'emprendedor' => ['Productor o emprendedor', 'Registra tus productos y encuentra comercios para ofrecerlos.', 'Ingresar como emprendedor', 'Registrar un producto', 'productos.crear'],
            'comercio' => ['Comercio', 'Gestiona tu ficha y responde propuestas de proveedores.', 'Ingresar como comercio', 'Ver propuestas recibidas', 'propuestas.recibidas'],
            'administrador' => ['Administración', 'Consulta indicadores, revisa reportes y administra el directorio.', 'Ingresar como administrador', 'Abrir indicadores', 'admin.indicadores'],
        ];
        $perfilActual = $cuenta?->suspendido_en === null ? ($perfiles[$cuenta?->rol] ?? null) : null;
    @endphp

    <section class="portada-piloto" aria-labelledby="titulo-evaluacion">
        <h1 id="titulo-evaluacion">Acceso por perfil</h1>
        <p class="portada-piloto__texto">
            @guest
                Elige el perfil de tu cuenta para acceder a tus herramientas.
            @else
                Accede a las herramientas de tu cuenta o consulta el directorio de Latacunga.
            @endguest
        </p>
        <div class="portada-piloto__acciones">
            @if ($perfilActual)
                <a class="boton" href="{{ route($perfilActual[4]) }}">{{ $perfilActual[3] }}</a>
            @endif
            <a class="boton boton--secundario" href="{{ route('establecimientos.index') }}">Explorar comercios</a>
        </div>
    </section>

    @guest
        <section class="portada-piloto__recorridos" aria-labelledby="recorridos-piloto">
            <div class="encabezado-seccion">
                <h2 id="recorridos-piloto">Elige tu perfil</h2>
            </div>
            <div class="bento">
                @foreach ($perfiles as $rol => [$etiqueta, $descripcion, $entrada])
                    <article class="tarjeta portada-piloto__rol">
                        <h3>{{ $etiqueta }}</h3>
                        <p>{{ $descripcion }}</p>
                        <a class="boton boton--secundario" href="{{ route('login', ['evaluacion' => 1, 'rol' => $rol]) }}">{{ $entrada }}</a>
                    </article>
                @endforeach
            </div>
        </section>
    @endguest
</x-layout>
