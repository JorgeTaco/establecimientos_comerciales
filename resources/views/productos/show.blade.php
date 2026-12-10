<x-layout titulo="{{ $producto->nombre }}">
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/productos.css') }}">
    @endpush
    <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:1.35rem;">{{ $producto->nombre }}</h1>
            <p style="color:var(--tinta-suave); font-size:0.9rem; margin-top:0.25rem;">
                Detalle de tu producto en el catálogo.
            </p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            @if ($producto->archivado_en === null)
                <a href="{{ url('/api/productos/'.$producto->id.'/ficha.pdf') }}" class="boton boton--secundario">Descargar ficha PDF</a>
                <a href="{{ route('productos.edit', ['producto' => $producto->id]) }}" class="boton boton--secundario">Editar</a>
                <a href="{{ route('productos.compatibles', ['producto' => $producto->id]) }}" class="boton">Ver comercios compatibles</a>
                <form method="post" action="{{ route('productos.destroy', ['producto' => $producto->id]) }}" onsubmit="return confirm('¿Archivar este producto? Dejará de aparecer en el catálogo compartido y en las propuestas.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="boton boton--secundario">Archivar</button>
                </form>
            @endif
        </div>
    </div>

    @if ($producto->foto_url)
        <figure class="producto-foto producto-foto--detalle">
            <div class="producto-foto__vista">
                <img src="{{ $producto->foto_url }}" alt="Foto de {{ $producto->nombre }}" referrerpolicy="no-referrer"
                    onerror="this.hidden = true; this.parentElement.nextElementSibling.textContent = 'La foto guardada no está disponible.'">
            </div>
            <figcaption>Foto guardada</figcaption>
        </figure>
    @endif

    @if (session('status'))
        <div class="aviso aviso--exito">{{ session('status') }}</div>
    @endif

    <div class="tarjeta">
        <div class="ficha__rejilla" style="display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0.5rem;">
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Nombre</p>
                <p class="ficha__valor">{{ $producto->nombre }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Categoría</p>
                <p class="ficha__valor">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Presentación</p>
                <p class="ficha__valor">{{ $producto->presentacion ?? 'No definida' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Precio al comercio (USD)</p>
                <p class="ficha__valor">{{ $producto->precio_comercio !== null ? number_format($producto->precio_comercio, 2) : 'No definido' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Precio sugerido (USD)</p>
                <p class="ficha__valor">{{ $producto->precio_sugerido !== null ? number_format($producto->precio_sugerido, 2) : 'No definido' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Pedido mínimo</p>
                <p class="ficha__valor">{{ $producto->pedido_minimo ?? 'No definido' }} unidades</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Capacidad semanal</p>
                <p class="ficha__valor">{{ $producto->capacidad_semanal ?? 'No definida' }} unidades</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Vida útil (días)</p>
                <p class="ficha__valor">{{ $producto->vida_util_dias ?? 'No definido' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0;">
                <p class="ficha__etiqueta">Requiere refrigeración</p>
                <p class="ficha__valor">{{ $producto->requiere_refrigeracion === true ? 'Sí' : 'No' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Zonas de entrega</p>
                <p class="ficha__valor">
                    @if ($producto->zonas_entrega && count($producto->zonas_entrega) > 0)
                        @foreach ($producto->zonas_entrega as $zona)
                            <span class="chip chip--dato" style="margin-right:0.35rem;">{{ $zona }}</span>
                        @endforeach
                    @else
                        No definidas
                    @endif
                </p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Frecuencia de entrega</p>
                <p class="ficha__valor">{{ $producto->frecuencia_entrega ?? 'No definida' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Descripción</p>
                <p class="ficha__valor">{{ $producto->descripcion ?? 'Sin descripción' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Conservación</p>
                <p class="ficha__valor">{{ $producto->conservacion ?? 'No especificada' }}</p>
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Documentación disponible</p>
                @if (! empty($producto->documentacion))
                    <ul class="ficha__valor" style="margin:0; padding-left:1.1rem;">
                        @foreach ($producto->documentacion as $documento)
                            <li>{{ $documento }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="ficha__valor">Sin documentación registrada</p>
                @endif
            </div>
            <div class="ficha__dato" style="padding:0.6rem 0.7rem; background:var(--superficie-suave); border-radius:10px; min-width:0; grid-column:1 / -1;">
                <p class="ficha__etiqueta">Estado</p>
                <p class="ficha__valor">{{ $producto->archivado_en ? 'Archivado' : 'Activo' }}</p>
            </div>
        </div>
    </div>

</x-layout>
