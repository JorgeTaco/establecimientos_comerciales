<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\FichaEstablecimientoResource;
use App\Models\Categoria;
use App\Models\Establecimiento;
use App\Models\Oportunidad;
use App\Models\ReporteEstablecimiento;
use App\Models\User;
use App\Support\CacheComercial;
use App\Support\CursorPaginacion;
use App\Support\DatosEstablecimiento;
use App\Support\FlujoComercial;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\PerfilComercial;

class AdministracionController
{
    public function categorias(): JsonResponse
    {
        $categorias = Cache::remember(CacheComercial::CATEGORIAS, 60, fn () => Categoria::query()
            ->where('activa', true)->orderBy('nombre')->get(['id', 'nombre'])->toArray());

        return response()->json(['categorias' => $categorias]);
    }

    public function todasCategorias(): JsonResponse
    {
        return response()->json(['categorias' => Categoria::query()->orderBy('nombre')->get(['id', 'nombre', 'activa'])]);
    }

    public function guardarCategoria(Request $request, ?Categoria $categoria = null): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => [$categoria?->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255', Rule::unique('categorias', 'nombre')->ignore($categoria)],
            'activa' => ['sometimes', 'required', 'boolean'],
        ]);
        $categoria ??= new Categoria;
        $categoria->fill($datos)->save();
        DB::afterCommit(function () {
            Cache::forget(CacheComercial::CATEGORIAS);
            CacheComercial::invalidarDirectorio();
        });

        return response()->json(['categoria' => $categoria->refresh()->only(['id', 'nombre', 'activa'])], $categoria->wasRecentlyCreated ? 201 : 200);
    }

    public function reporte(Request $request, Establecimiento $establecimiento): JsonResponse
    {
        $datos = $request->validate(['descripcion' => ['required', 'string', 'max:4000']]);
        $reporte = ReporteEstablecimiento::query()->create($datos + [
            'establecimiento_id' => $establecimiento->id,
            'user_id' => $request->user()->id,
        ])->refresh();

        return response()->json(['reporte' => $reporte->only(['id', 'establecimiento_id', 'descripcion', 'estado', 'created_at'])], 201);
    }

    public function reportes(Request $request): JsonResponse
    {
        $consulta = ReporteEstablecimiento::query()->latest('id');
        $pagina = $request->boolean('por_cursor') ? $consulta->cursorPaginate(50, ['*'], 'cursor', CursorPaginacion::leer($request))->appends(['por_cursor' => 1]) : $consulta->paginate(50);

        return response()->json(['reportes' => $pagina]);
    }

    public function resolver(Request $request, ReporteEstablecimiento $reporte): JsonResponse
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(['resuelto', 'descartado'])],
            'resolucion' => ['required', 'string', 'max:4000'],
        ]);
        $reporte->update($datos);

        return response()->json(['reporte' => $reporte]);
    }

    public function verificar(Establecimiento $establecimiento): JsonResponse
    {
        $establecimiento = DB::transaction(function () use ($establecimiento) {
            $establecimiento = Establecimiento::query()->lockForUpdate()->findOrFail($establecimiento->id);
            $establecimiento->perfilComercial()->updateOrCreate([], ['verificado_en' => now()]);

            return $establecimiento->load('perfilComercial', 'categorias');
        });

        return response()->json(['establecimiento' => new FichaEstablecimientoResource($establecimiento)]);
    }

    public function asignar(Request $request, Establecimiento $establecimiento): JsonResponse
    {
        $datos = $request->validate([
            'responsable_id' => ['present', 'nullable', Rule::exists('users', 'id')->where('rol', 'comercio')->whereNull('suspendido_en')],
        ]);
        $perfil = DB::transaction(function () use ($datos, $establecimiento) {
            $establecimiento = Establecimiento::query()->lockForUpdate()->findOrFail($establecimiento->id);
            $perfil = $establecimiento->perfilComercial()->firstOrNew();
            if ((int) $perfil->user_id !== (int) $datos['responsable_id']) {
                $perfil->user_id = $datos['responsable_id'];
                $perfil->verificado_en = null;
                $perfil->contacto_autorizado_en = null;
            }
            $establecimiento->perfilComercial()->save($perfil);

            return $perfil;
        });

        return response()->json(['responsable_id' => $perfil->user_id]);
    }

    public function usuarios(Request $request): JsonResponse
    {
        $consulta = User::query()->select(['id', 'name', 'email', 'rol', 'suspendido_en'])->orderBy('id');
        $pagina = $request->boolean('por_cursor') ? $consulta->cursorPaginate(50, ['*'], 'cursor', CursorPaginacion::leer($request))->appends(['por_cursor' => 1]) : $consulta->paginate(50);

        return response()->json(['usuarios' => $pagina]);
    }

    public function actualizarUsuario(Request $request, User $usuario): JsonResponse
    {
        abort_if($usuario->rol === 'administrador', 403);
        $datos = $request->validate([
            'rol' => ['sometimes', 'required', Rule::in(['emprendedor', 'comercio'])],
            'suspendido' => ['sometimes', 'required', 'boolean'],
        ]);
        DB::transaction(function () use ($usuario, $datos) {
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
            abort_if($usuario->rol === 'administrador', 403);
            if (isset($datos['rol'])) {
                $usuario->rol = $datos['rol'];
            }
            if (array_key_exists('suspendido', $datos)) {
                $usuario->suspendido_en = $datos['suspendido'] ? ($usuario->suspendido_en ?? now()) : null;
            }
            $usuario->save();
        });

        return response()->json(['usuario' => $usuario->refresh()->only(['id', 'name', 'email', 'rol', 'suspendido_en'])]);
    }

    public function indicadores(): JsonResponse
    {
        $indicadores = Cache::remember(CacheComercial::INDICADORES, 60, fn () => [
            'emprendedores_con_primer_pedido' => Oportunidad::query()->whereNotNull('primer_pedido_en')->distinct()->count('user_id'),
            'puntos_venta_activos' => Oportunidad::query()->where('estado', 'punto_venta_activo')->count(),
            'directorio' => $this->resumenDirectorio(),
        ]);

        return response()->json(['indicadores' => $indicadores]);
    }

    public function establecimientos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'recepcion' => ['nullable', Rule::in(FlujoComercial::RECEPCION)],
            'verificacion' => ['nullable', Rule::in(['verificado', 'pendiente'])],
            'limite' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $consulta = Establecimiento::query()
            ->with('perfilComercial')
            ->when($datos['q'] ?? null, function ($q, $texto) {
                $patron = '%'.$texto.'%';
                $q->where(fn ($sub) => $sub->whereLike('nombre', $patron)
                    ->orWhereLike('parroquia', $patron)
                    ->orWhereHas('perfilComercial', fn ($p) => $p
                        ->whereLike('direccion', $patron)
                        ->orWhereLike('sector', $patron)
                        ->orWhereLike('canton', $patron)));
            })
            ->when($datos['recepcion'] ?? null, fn ($q, $estado) => $q->where('recepcion_proveedores', $estado))
            ->when(($datos['verificacion'] ?? null) === 'verificado',
                fn ($q) => $q->whereHas('perfilComercial', fn ($p) => $p->whereNotNull('verificado_en')))
            ->when(($datos['verificacion'] ?? null) === 'pendiente',
                fn ($q) => $q->where(fn ($sub) => $sub->whereDoesntHave('perfilComercial')
                    ->orWhereHas('perfilComercial', fn ($p) => $p->whereNull('verificado_en'))))
            ->orderBy('nombre')->orderBy('id');

        $pagina = $consulta->paginate($datos['limite'] ?? 20);

        return response()->json([
            'establecimientos' => $pagina->getCollection()->map(fn (Establecimiento $e) => [
                'id' => (string) $e->id,
                'nombre' => $e->nombre,
                'tipo' => $e->tipo,
                'parroquia' => $e->parroquia,
                'recepcionProveedores' => $e->recepcion_proveedores,
                'direccion' => $e->perfilComercial?->direccion,
                'verificadoEn' => $e->perfilComercial?->verificado_en?->toISOString(),
                'actualizadoEn' => ($e->perfilComercial?->updated_at ?? $e->updated_at)?->toISOString(),
                'tieneUbicacion' => $e->latitud !== null && $e->longitud !== null,
            ])->values(),
            'meta' => [
                'total' => $pagina->total(),
                'pagina' => $pagina->currentPage(),
                'paginas' => $pagina->lastPage(),
            ],
        ]);
    }

    public function importacion(Request $request, DatosEstablecimiento $normalizador): JsonResponse
    {
        $datos = $request->validate([
            'filas' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'filas.*' => ['array'],
        ]);

        $resultados = [];
        foreach ($datos['filas'] as $indice => $fila) {
            try {
                $validado = Validator::make($fila, $normalizador->reglas(true, importacion: true))->validate();
                [$establecimiento, $duplicados] = $normalizador->importar($validado);
                $resultados[] = $establecimiento === null
                    ? ['fila' => $indice, 'estado' => 'posible_duplicado', 'candidatos' => $duplicados]
                    : ['fila' => $indice, 'estado' => 'creado', 'establecimiento_id' => (string) $establecimiento->id];
            } catch (ValidationException $error) {
                $resultados[] = ['fila' => $indice, 'estado' => 'invalida', 'errores' => $error->errors()];
            } catch (LockTimeoutException) {
                $resultados[] = ['fila' => $indice, 'estado' => 'reintentar'];
            }
        }

        return response()->json(['resultados' => $resultados]);
    }
        /**
     * Cifras agregadas del directorio para el panel; no incluyen datos de contacto.
     *
     * @return array<string, mixed>
     */
        private function resumenDirectorio(): array
        {
            $agrupar = fn (string $columna, int $limite) => Establecimiento::query()
                ->selectRaw("{$columna} as nombre, count(*) as total")
                ->groupBy($columna)->orderByDesc('total')->orderBy($columna)->limit($limite)->get()
                ->map(fn ($fila) => ['nombre' => (string) $fila->nombre, 'total' => (int) $fila->total])->all();
    
            return [
                'total' => Establecimiento::query()->count(),
                'con_coordenadas' => Establecimiento::query()->whereNotNull('latitud')->whereNotNull('longitud')->count(),
                'por_recepcion' => Establecimiento::query()->selectRaw('recepcion_proveedores as nombre, count(*) as total')
                    ->groupBy('recepcion_proveedores')->get()
                    ->map(fn ($fila) => ['nombre' => (string) $fila->nombre, 'total' => (int) $fila->total])->all(),
                'por_parroquia' => $agrupar('parroquia', 8),
                'por_tipo' => $agrupar('tipo', 6),
                'con_refrigeracion' => PerfilComercial::query()->where('tiene_refrigeracion', true)->count(),
                'interesados_en_proveedores' => PerfilComercial::query()->where('interes_encuesta', true)->count(),
                'verificados' => PerfilComercial::query()->whereNotNull('verificado_en')->count(),
            ];
        }
}
