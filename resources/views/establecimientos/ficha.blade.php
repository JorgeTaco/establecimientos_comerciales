<x-layout titulo="{{ $establecimiento['nombre'] ?? 'Ficha' }}">
    <section class="perfil-comercio__cabecera tarjeta" aria-labelledby="nombre-comercio">
        @if ($establecimiento['foto_url'])
            <img class="perfil-comercio__retrato" src="{{ $establecimiento['foto_url'] }}" alt="" loading="lazy" width="104" height="104" referrerpolicy="no-referrer">
        @else
            <span class="perfil-comercio__retrato" aria-hidden="true">{{ mb_strtoupper(mb_substr($establecimiento['nombre'] ?? 'C', 0, 1)) }}</span>
        @endif
        <div class="encabezado-seccion">
            <div>
                <p>{{ collect([$establecimiento['tipoEtiqueta'] ?? null, $establecimiento['parroquia'] ?? null])->filter()->implode(' · ') }}</p>
                <h1 id="nombre-comercio">{{ $establecimiento['nombre'] ?? 'Comercio' }}</h1>
                @if ($establecimiento['verificado_en'] ?? null)
                    <p class="sello sello--ok">Información verificada el {{ \Illuminate\Support\Carbon::parse($establecimiento['verificado_en'])->format('d/m/Y') }}</p>
                @else
                    <p class="sello sello--aviso">Información pendiente de verificación</p>
                @endif
                @if ($establecimiento['actualizado_en'] ?? null)
                    <p class="pista">Última actualización: {{ \Illuminate\Support\Carbon::parse($establecimiento['actualizado_en'])->format('d/m/Y') }}</p>
                @endif
            </div>
        </div>
    </section>

    <div class="perfil-comercio">
        <aside class="tarjeta perfil-comercio__resumen" aria-labelledby="recepcion-comercio">
            <h2 id="recepcion-comercio">Recepción de propuestas</h2>
            <span class="sello sello--{{ ['positivo' => 'ok', 'pendiente' => 'aviso', 'negativo' => 'error'][$estadoTono ?? ''] ?? 'neutro' }}">
                {{ $estadoEtiqueta ?? 'Sin definir' }}
            </span>
            <p>{{ $estadoDescripcion ?? '' }}</p>
            <div class="perfil-comercio__acciones">
                @if (auth()->user()?->rol === 'emprendedor' && auth()->user()?->suspendido_en === null)
                    @if ($establecimiento['recepcionProveedores'] !== 'no_recibe_por_ahora')
                        <a href="{{ route('oportunidades.crear', $establecimiento['id']) }}" class="boton">Enviar propuesta</a>
                    @endif
                    <form method="post" action="{{ route('oportunidades.store') }}">
                        @csrf
                        <input type="hidden" name="establecimiento_id" value="{{ $establecimiento['id'] }}">
                        <button type="submit" class="boton boton--secundario">Guardar oportunidad</button>
                    </form>
                @endif
                @if ($establecimiento['como_llegar_url'] ?? null)
                    <button type="button" class="boton boton--secundario" id="btn-como-llegar" aria-expanded="false">Cómo llegar</button>
                    <div id="mapa-como-llegar" class="mapa-como-llegar" hidden aria-label="Mapa de cómo llegar">
                        <iframe
                            src="{{ $establecimiento['como_llegar_url'] }}"
                            width="100%" height="280"
                            style="border:0; border-radius:8px; display:block;"
                            loading="lazy"
                            allowfullscreen=""
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                @endif
                <a href="{{ route('establecimientos.pdf', $establecimiento['id']) }}" class="boton boton--secundario">Descargar ficha PDF</a>
                @if (auth()->user()?->rol === 'administrador' && auth()->user()->suspendido_en === null)
                    <a href="{{ route('comercio.editar', $establecimiento['id']) }}" class="boton boton--secundario">Editar ficha y ubicación</a>
                    <form method="post" action="{{ route('admin.verificar', $establecimiento['id']) }}">
                        @csrf
                        <button type="submit" class="boton boton--secundario">Verificar ficha</button>
                    </form>
                @endif
            </div>
        </aside>

        <div class="perfil-comercio__datos">

            <section class="tarjeta perfil-comercio__bloque">
                <h2>Ubicación y categorías</h2>
                <div class="ficha__rejilla">
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Tipo de comercio</p>
                        <p class="ficha__valor">{{ $establecimiento['tipoEtiqueta'] ?? 'No registrado' }}</p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Dirección</p>
                        <p class="ficha__valor">{{ $establecimiento['direccion'] ?? 'No registrada' }}</p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Sector</p>
                        <p class="ficha__valor">{{ $establecimiento['sector'] ?? 'No registrado' }}</p>
                    </div>
                    <div class="ficha__dato ficha__dato--ancho">
                        <p class="ficha__etiqueta">Categorías</p>
                        <div class="ficha__chips">
                            @php
                                $cats = $establecimiento['categorias'] ?? [];
                            @endphp
                            @forelse ($cats as $cat)
                                <span class="chip chip--dato">{{ $cat['nombre'] ?? $cat }}</span>
                            @empty
                                <p class="ficha__valor">Sin categoría asignada</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>


            <section class="tarjeta perfil-comercio__bloque">
                <h2>Condiciones de compra y compatibilidad</h2>
                <div class="ficha__rejilla">
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Productos</p>
                        <div class="ficha__chips">
                            @php
                                $prods = $establecimiento['productos_buscados'] ?? [];
                            @endphp
                            @forelse ($prods as $prod)
                                <span class="chip chip--dato">{{ $prod }}</span>
                            @empty
                                <p class="ficha__valor">Sin preferencia registrada</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Refrigeración</p>
                        <p class="ficha__valor">
                            @php
                                $ref = $establecimiento['tiene_refrigeracion'] ?? null;
                            @endphp
                            @if ($ref === true) Sí
                            @elseif ($ref === false) No
                            @else No sabemos
                            @endif
                        </p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Pedido inicial</p>
                        <p class="ficha__valor">
                            {{ $establecimiento['pedido_inicial'] ?? 'No definido' }}
                            @if ($establecimiento['pedido_inicial'] ?? false) unidades @endif
                        </p>
                    </div>
                    <div class="ficha__dato ficha__dato--ancho">
                        <p class="ficha__etiqueta">Horario para proveedores</p>
                        <p class="ficha__valor">{{ $establecimiento['horario_proveedores'] ?? 'No definido' }}</p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Horario de atención</p>
                        <p class="ficha__valor">{{ $establecimiento['horario_atencion'] ?? 'No definido' }}</p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Forma de compra</p>
                        <p class="ficha__valor">{{ $establecimiento['modalidadEtiqueta'] ?? 'No definida' }}</p>
                    </div>
                    <div class="ficha__dato">
                        <p class="ficha__etiqueta">Decisión de compra</p>
                        <p class="ficha__valor">{{ $establecimiento['decisionEtiqueta'] ?? 'No definida' }}</p>
                    </div>
                    <div class="ficha__dato ficha__dato--ancho">
                        <p class="ficha__etiqueta">Requisitos de ingreso</p>
                        <p class="ficha__valor">{{ $establecimiento['requisitos'] ?? 'No definidos' }}</p>
                    </div>
                    <div class="ficha__dato ficha__dato--ancho">
                        <p class="ficha__etiqueta">Condiciones de devolución</p>
                        <p class="ficha__valor">{{ $establecimiento['devoluciones'] ?? 'No definidas' }}</p>
                    </div>
                </div>
            </section>


            @php
                $contacto = $establecimiento['contacto'] ?? null;
                $canalesEtiquetas = ['telefono' => 'Teléfono', 'whatsapp' => 'WhatsApp', 'email' => 'Correo'];
            @endphp
            @if ($contacto)
                <section class="tarjeta perfil-comercio__bloque">
                    <h2>Contacto autorizado</h2>
                    <p class="pista">El comercio autorizó publicar estos datos para presentar propuestas.</p>
                    <div class="ficha__rejilla">
                        @if ($contacto['nombre'] ?? null)
                            <div class="ficha__dato ficha__dato--ancho">
                                <p class="ficha__etiqueta">Persona o área responsable</p>
                                <p class="ficha__valor">{{ $contacto['nombre'] }}</p>
                            </div>
                        @endif
                        @if ($contacto['telefono'] ?? null)
                            <div class="ficha__dato">
                                <p class="ficha__etiqueta">Teléfono</p>
                                <a class="ficha__valor" href="tel:{{ $contacto['telefono'] }}">{{ $contacto['telefono'] }}</a>
                            </div>
                        @endif
                        @if ($contacto['email'] ?? null)
                            <div class="ficha__dato ficha__dato--ancho">
                                <p class="ficha__etiqueta">Correo</p>
                                <a class="ficha__valor" href="mailto:{{ $contacto['email'] }}">{{ $contacto['email'] }}</a>
                            </div>
                        @endif
                        @if ($contacto['canales'] ?? null)
                            <div class="ficha__dato ficha__dato--ancho">
                                <p class="ficha__etiqueta">Canales autorizados</p>
                                <div class="ficha__chips">
                                    @forelse ($contacto['canales'] as $canal)
                                        <span class="chip chip--dato">{{ $canalesEtiquetas[$canal] ?? $canal }}</span>
                                    @empty
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>

                    @php
                        $soloDigitos = preg_replace('/\D+/', '', (string) ($contacto['telefono'] ?? ''));
                        $whatsapp = $soloDigitos !== '' && str_starts_with($soloDigitos, '0')
                            ? '593'.substr($soloDigitos, 1)
                            : $soloDigitos;
                    @endphp
                    <div class="perfil-comercio__acciones">
                        @if (in_array('whatsapp', $contacto['canales'] ?? [], true) && $whatsapp !== '')
                            <a class="boton" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Escribir por WhatsApp</a>
                        @endif
                        @if ($contacto['telefono'] ?? null)
                            <a class="boton boton--secundario" href="tel:{{ $contacto['telefono'] }}">Llamar</a>
                        @endif
                        @if ($contacto['email'] ?? null)
                            <a class="boton boton--secundario" href="mailto:{{ $contacto['email'] }}">Enviar correo</a>
                        @endif
                    </div>
                </section>
            @else
                <section class="tarjeta perfil-comercio__bloque">
                    <h2>Contacto</h2>
                    <p>
                        El comercio todavía no autoriza mostrar sus datos de contacto. Puedes visitarlo con la dirección de esta ficha.
                    </p>
                </section>
            @endif

            @auth
                <details class="tarjeta perfil-comercio__bloque">
                    <summary>Reportar información incorrecta</summary>
                    <form method="post" action="{{ route('establecimientos.reportar', $establecimiento['id']) }}">
                        @csrf
                        <div class="campo">
                            <label for="descripcion-reporte">¿Qué debemos corregir?</label>
                            <textarea id="descripcion-reporte" name="descripcion" required maxlength="4000">{{ old('descripcion') }}</textarea>
                            @error('descripcion') <p role="alert">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="boton">Enviar reporte</button>
                    </form>
                </details>
            @endauth
        </div>
    </div>
</x-layout>

@push('styles')
<style>
    .mapa-como-llegar {
        margin-top: 0.75rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #f8fafc;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('btn-como-llegar');
    var mapa = document.getElementById('mapa-como-llegar');
    if (!btn || !mapa) {
        return;
    }
    btn.addEventListener('click', function () {
        var mostrar = mapa.hidden;
        mapa.hidden = !mostrar;
        btn.setAttribute('aria-expanded', mostrar ? 'true' : 'false');
        btn.textContent = mostrar ? 'Ocultar mapa' : 'Cómo llegar';
        if (mostrar) {
            mapa.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
})();
</script>
@endpush
