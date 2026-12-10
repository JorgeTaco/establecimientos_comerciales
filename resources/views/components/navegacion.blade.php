@php
    $directorio = 'establecimientos.index';
    $usuario = auth()->user();
    $secciones = [['Directorio', $directorio, ['inicio', 'establecimientos.*', 'catalogos.publico']]];

    if ($usuario?->suspendido_en === null) {
        $secciones = [...$secciones, ...match ($usuario?->rol) {
            'emprendedor' => [
                ['Mis productos', 'productos.index', ['productos.*']],
                ['Mis oportunidades', 'oportunidades.index', ['oportunidades.*']],
            ],
            'comercio' => [
                ['Mis establecimientos', 'comercio.establecimientos', ['comercio.*']],
                ['Propuestas recibidas', 'propuestas.recibidas', ['propuestas.*']],
            ],
            'administrador' => [['Panel administrativo', 'admin.indicadores', ['admin.*', 'comercio.*']]],
            default => [],
        }];
    }
    $secciones[] = ['Evaluación', 'evaluacion', ['evaluacion']];
    $rolActivo = match ($usuario?->rol) {
        'emprendedor' => 'Emprendedor',
        'comercio' => 'Comercio',
        'administrador' => 'Admin',
        default => null,
    };
@endphp

<div class="navegacion navegacion--app">
    <x-marca />

    <details class="navegacion__menu" open>
        <summary class="navegacion__control">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            Menú
        </summary>
        <div class="navegacion__panel">
            <nav class="navegacion__principal" aria-label="Navegación principal">
                @foreach ($secciones as [$etiqueta, $ruta, $grupo])
                    @php($actual = request()->routeIs($ruta) || ($ruta === $directorio && request()->routeIs('inicio')))
                    <a href="{{ route($ruta) }}" @if ($actual) aria-current="page" @elseif (request()->routeIs(...$grupo)) aria-current="location" @endif>{{ $etiqueta }}</a>
                @endforeach
            </nav>

            <nav class="navegacion__cuenta" aria-label="Cuenta">
                @auth
                    @if ($rolActivo && $usuario->suspendido_en === null)
                        <span class="sello sello--neutro navegacion__rol">{{ $rolActivo }}</span>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="navegacion__sesion">Cerrar sesión</button>
                    </form>
                @else
                    <a class="navegacion__entrada" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Iniciar sesión</a>
                    <a href="{{ route('registro') }}" @if (request()->routeIs('registro')) aria-current="page" @endif>Crear cuenta</a>
                @endauth
            </nav>
        </div>
    </details>
</div>
<script>
    (() => {
        const menu = document.currentScript.previousElementSibling.querySelector('.navegacion__menu');
        const control = menu.querySelector('summary');
        const escritorio = matchMedia('(min-width: 62rem)');
        const ajustarMenu = ({ matches }) => { menu.open = matches; };
        ajustarMenu(escritorio);
        escritorio.addEventListener('change', ajustarMenu);

        document.addEventListener('click', evento => {
            if (!escritorio.matches && !menu.contains(evento.target)) menu.open = false;
        });
        menu.addEventListener('keydown', evento => {
            if (!escritorio.matches && menu.open && evento.key === 'Escape') {
                menu.open = false;
                control.focus();
            }
        });
    })();
</script>
