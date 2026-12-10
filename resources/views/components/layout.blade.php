<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? config('app.name') }} · {{ config('app.name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/navegacion.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}">
    @stack('styles')
    <meta name="theme-color" content="#0A192F">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('iconos/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Establecimientos">
</head>
<body class="pagina">
    <a class="salto-contenido" href="#contenido-principal">Saltar al contenido</a>
    <header class="cabecera cabecera--navegacion">
        <div class="contenedor">
            <x-navegacion />
        </div>
    </header>

    <main class="principal" id="contenido-principal" tabindex="-1">
        <div class="contenedor {{ ($ancho ?? '') === 'lectura' || request()->routeIs('login*', 'registro*', 'productos.crear', 'productos.edit',
            'oportunidades.crear', 'propuestas.responder', 'comercio.crear', 'comercio.editar') ? 'contenedor--lectura' : '' }}">
            <x-ruta-navegacion :titulo="$titulo ?? null" />
            @if (session('status'))
                <div class="aviso aviso--exito">{{ session('status') }}</div>
            @endif
            @if ($error ?? null)
                <div class="aviso aviso--error">{{ $error }}</div>
            @endif
            {{ $slot }}
        </div>
    </main>

    <footer class="pie">
        <div class="contenedor">
            Directorio de establecimientos comerciales · Latacunga, Cotopaxi. Los datos de contacto solo se muestran cuando el comercio los autoriza.
        </div>
    </footer>
    <script src="{{ asset('js/pwa.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
