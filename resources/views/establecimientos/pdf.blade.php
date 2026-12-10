<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha de {{ $establecimiento['nombre'] ?? 'Comercio' }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-size: 11pt;
            color: #1e293b;
            line-height: 1.5;
            margin: 0;
            padding: 16mm;
            background: #ffffff;
        }
        .cabecera {
            border-bottom: 2px solid #0a192f;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .retrato {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
            color: #475569;
            flex-shrink: 0;
        }
        .identidad h1 {
            margin: 0;
            font-size: 1.5rem;
            color: #0a192f;
        }
        .identidad p {
            margin: 0.25rem 0 0;
            color: #64748b;
            font-size: 0.95rem;
        }
        .sello {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }
        .sello--ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .sello--aviso { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .sello--neutro { background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; }
        .seccion {
            margin-bottom: 1.5rem;
        }
        .seccion h2 {
            font-size: 1.1rem;
            color: #0a192f;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 0.3rem;
            margin-bottom: 0.75rem;
        }
        .rejilla {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.75rem 1rem;
        }
        .dato {
            display: contents;
        }
        .etiqueta {
            font-size: 0.8rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .valor {
            font-size: 0.95rem;
            color: #1e293b;
            margin: 0;
        }
        .chip {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.2rem 0.6rem;
            font-size: 0.85rem;
            color: #334155;
            margin-right: 0.3rem;
            margin-bottom: 0.3rem;
        }
        .contacto {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.75rem;
            background: #f8fafc;
        }
        .pie {
            margin-top: 2rem;
            font-size: 0.8rem;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 0.5rem;
        }
        @page { margin: 15mm 15mm 15mm 15mm; }
    </style>
</head>
<body>
    <div class="cabecera">
        @if ($establecimiento['foto_url'] ?? null)
            <img class="retrato" src="{{ $establecimiento['foto_url'] }}" alt="" referrerpolicy="no-referrer">
        @else
            <span class="retrato">{{ mb_strtoupper(mb_substr($establecimiento['nombre'] ?? 'C', 0, 1)) }}</span>
        @endif>
        <div class="identidad">
            <h1>{{ $establecimiento['nombre'] ?? 'Comercio' }}</h1>
            <p>{{ collect([$establecimiento['tipoEtiqueta'] ?? null, $establecimiento['parroquia'] ?? null])->filter()->implode(' · ') }}</p>
            @if ($establecimiento['verificado_en'] ?? null)
                <span class="sello sello--ok">Información verificada el {{ \Illuminate\Support\Carbon::parse($establecimiento['verificado_en'])->format('d/m/Y') }}</span>
            @else
                <span class="sello sello--aviso">Información pendiente de verificación</span>
            @endif
        </div>
    </div>

    <section class="seccion">
        <h2>Recepción de propuestas</h2>
        <span class="sello sello--{{ $estadoTono }}">{{ $estadoEtiqueta }}</span>
        <p>{{ $estadoDescripcion }}</p>
    </section>

    <section class="seccion">
        <h2>Ubicación y categorías</h2>
        <div class="rejilla">
            <div class="dato">
                <p class="etiqueta">Tipo de comercio</p>
                <p class="valor">{{ $establecimiento['tipoEtiqueta'] ?? 'No registrado' }}</p>
            </div>
            <div class="dato">
                <p class="etiqueta">Dirección</p>
                <p class="valor">{{ $establecimiento['direccion'] ?? 'No registrada' }}</p>
            </div>
            <div class="dato">
                <p class="etiqueta">Sector</p>
                <p class="valor">{{ $establecimiento['sector'] ?? 'No registrado' }}</p>
            </div>
            <div class="dato" style="grid-column: 1 / -1;">
                <p class="etiqueta">Categorías</p>
                <div>
                    @forelse ($establecimiento['categorias'] ?? [] as $cat)
                        <span class="chip">{{ $cat['nombre'] ?? $cat }}</span>
                    @empty
                        <p class="valor">Sin categoría asignada</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <section class="seccion">
        <h2>Lo que busca este comercio</h2>
        <div class="rejilla">
            <div class="dato" style="grid-column: 1 / -1;">
                <p class="etiqueta">Productos que busca</p>
                <div>
                    @forelse ($establecimiento['productos_buscados'] ?? [] as $prod)
                        <span class="chip">{{ $prod }}</span>
                    @empty
                        <p class="valor">Sin preferencia registrada</p>
                    @endforelse
                </div>
            </div>
            <div class="dato">
                <p class="etiqueta">Refrigeración</p>
                <p class="valor">
                    @php
                        $ref = $establecimiento['tiene_refrigeracion'] ?? null;
                    @endphp
                    @if ($ref === true) Sí
                    @elseif ($ref === false) No
                    @else No sabemos
                    @endif
                </p>
            </div>
            <div class="dato">
                <p class="etiqueta">Pedido inicial</p>
                <p class="valor">
                    {{ $establecimiento['pedido_inicial'] ?? 'No definido' }}
                    @if ($establecimiento['pedido_inicial'] ?? false) unidades @endif
                </p>
            </div>
            <div class="dato">
                <p class="etiqueta">Horario para proveedores</p>
                <p class="valor">{{ $establecimiento['horario_proveedores'] ?? 'No definido' }}</p>
            </div>
            <div class="dato">
                <p class="etiqueta">Horario de atención</p>
                <p class="valor">{{ $establecimiento['horario_atencion'] ?? 'No definido' }}</p>
            </div>
            <div class="dato">
                <p class="etiqueta">Forma de compra</p>
                <p class="valor">{{ $establecimiento['modalidadEtiqueta'] ?? 'No definida' }}</p>
            </div>
            <div class="dato">
                <p class="etiqueta">Decisión de compra</p>
                <p class="valor">{{ $establecimiento['decisionEtiqueta'] ?? 'No definida' }}</p>
            </div>
            @if ($establecimiento['requisitos'] ?? null)
                <div class="dato" style="grid-column: 1 / -1;">
                    <p class="etiqueta">Requisitos de ingreso</p>
                    <p class="valor">{{ $establecimiento['requisitos'] }}</p>
                </div>
            @endif
            @if ($establecimiento['devoluciones'] ?? null)
                <div class="dato" style="grid-column: 1 / -1;">
                    <p class="etiqueta">Condiciones de devolución</p>
                    <p class="valor">{{ $establecimiento['devoluciones'] }}</p>
                </div>
            @endif
        </div>
    </section>

    @if ($establecimiento['contacto'] ?? null)
        <section class="seccion">
            <h2>Contacto autorizado</h2>
            <div class="contacto">
                @if ($establecimiento['contacto']['nombre'] ?? null)
                    <p class="etiqueta">Persona o área responsable</p>
                    <p class="valor">{{ $establecimiento['contacto']['nombre'] }}</p>
                @endif
                @if ($establecimiento['contacto']['telefono'] ?? null)
                    <p class="etiqueta">Teléfono</p>
                    <p class="valor">{{ $establecimiento['contacto']['telefono'] }}</p>
                @endif
                @if ($establecimiento['contacto']['email'] ?? null)
                    <p class="etiqueta">Correo</p>
                    <p class="valor">{{ $establecimiento['contacto']['email'] }}</p>
                @endif
                @if ($establecimiento['contacto']['canales'] ?? null)
                    <p class="etiqueta">Canales autorizados</p>
                    <div>
                        @php $canalesEtiquetas = ['telefono' => 'Teléfono', 'whatsapp' => 'WhatsApp', 'email' => 'Correo']; @endphp
                        @foreach ($establecimiento['contacto']['canales'] as $canal)
                            <span class="chip">{{ $canalesEtiquetas[$canal] ?? $canal }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <div class="pie">
        Directorio de establecimientos comerciales · Latacunga, Cotopaxi.
        Generado el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
