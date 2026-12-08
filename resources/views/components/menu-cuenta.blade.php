@props(['usuario' => null])

@if ($usuario)
    <div class="menu-cuenta">
        <span>{{ $usuario->nombre }}</span>
        <a href="{{ route('logout') }}" method="POST">Cerrar sesión</a>
    </div>
@else
    <div class="menu-cuenta menu-cuenta--sin-sesion">
        <a href="{{ route('registro') }}">Crear cuenta</a>
        <a href="{{ route('login') }}">Iniciar sesión</a>
    </div>
@endif
