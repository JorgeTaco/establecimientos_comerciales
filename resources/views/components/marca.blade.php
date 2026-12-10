<a class="marca" href="{{ route('inicio') }}" @if (request()->routeIs('inicio')) aria-current="page" @endif>
    <span class="marca__icono" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="24" height="24" focusable="false">
            <path d="M16 3c-3.6 5.2-7 9.4-7 14a7 7 0 0 0 14 0c0-4.6-3.4-8.8-7-14Z" fill="currentColor"/>
            <path d="M12.6 17.5c.2 2.3 1.5 3.9 3.6 4.6" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" opacity=".75"/>
        </svg>
    </span>
    <span>Establecimientos</span>
</a>
