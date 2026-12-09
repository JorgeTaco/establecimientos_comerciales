<?php

namespace App\Http\Controllers\Api;

use App\Importacion\LectorHojaCalculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Support\CacheComercial;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ImportarArchivoController
{
    public function __invoke(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'archivo' => ['required', 'file', 'max:'.config('importacion.max_kb'), 'extensions:xlsx,csv'],
            'simular' => ['required', 'boolean'],
            'archivar' => ['sometimes', 'boolean'],
            'corregir_signo' => ['sometimes', 'boolean'],
            'todas_las_hojas' => ['sometimes', 'boolean'],
        ]);
        $archivo = $datos['archivo'];
        $simular = (bool) $datos['simular'];
        // Archivar conserva todas las columnas originales del Excel; solo aplica a una carga real.
        $archivar = ! $simular && $request->boolean('archivar');
        $corregirSigno = $request->boolean('corregir_signo');
        $extension = strtolower($archivo->getClientOriginalExtension());

        @set_time_limit(300);

        $directorio = 'importaciones/web/'.Str::uuid();
        $almacen = Storage::disk('local');

        try {
            $ruta = $almacen->putFileAs($directorio, $archivo, 'encuesta.'.$extension);
            abort_if($ruta === false, 500, 'No se pudo almacenar el archivo temporal.');
            $rutaCompleta = $almacen->path($ruta);

            $hojas = $this->hojasAProcesar($rutaCompleta, $extension, $request->boolean('todas_las_hojas', true));

            $resumenTotal = [];
            $filas = [];
            $detalleHojas = [];
            $ultimoMotivo = null;

            foreach ($hojas as $indice => $hoja) {
                $reporte = $directorio.'/reporte-'.$indice.'.json';
                $opciones = [
                    'archivo' => $rutaCompleta,
                    '--carga-web' => true,
                    '--dry-run' => $simular,
                    '--json' => $almacen->path($reporte),
                ];
                if ($hoja !== null) {
                    $opciones['--hoja'] = $hoja;
                }
                if ($archivar) {
                    $opciones['--archivar'] = true;
                }
                if ($corregirSigno) {
                    $opciones['--corregir-signo'] = true;
                }

                Artisan::call('establecimientos:importar', $opciones);
                $salida = Artisan::output();

                if (! $almacen->exists($reporte)) {
                    $ultimoMotivo = $this->motivoDeFallo($salida);
                    $detalleHojas[] = ['nombre' => $hoja ?? 'CSV', 'estado' => 'omitida', 'motivo' => $ultimoMotivo];

                    continue;
                }

                $resultado = json_decode($almacen->get($reporte), true, flags: JSON_THROW_ON_ERROR);
                foreach ($resultado['resumen'] as $clave => $valor) {
                    if (is_int($valor)) {
                        $resumenTotal[$clave] = ($resumenTotal[$clave] ?? 0) + $valor;
                    }
                }
                foreach ($resultado['filas'] as $fila) {
                    $filas[] = [
                        'hoja' => $hoja,
                        'fila' => $fila['fila'],
                        'estado' => $fila['estado'],
                        'nombre' => $fila['nombre'] ?? null,
                        'motivo' => $this->motivoDeFila($fila),
                    ];
                }
                $detalleHojas[] = ['nombre' => $hoja ?? 'CSV', 'estado' => 'procesada', 'motivo' => null, 'filas' => count($resultado['filas'])];
            }

            if ($filas === [] && $resumenTotal === []) {
                throw ValidationException::withMessages([
                    'archivo' => $ultimoMotivo ?? 'No se pudo procesar el archivo. Comprueba el formato, los encabezados y los límites de carga.',
                ]);
            }
            if (! $simular) {
                // Que el panel muestre las cifras nuevas de inmediato, sin esperar a que caduque la caché.
                Cache::forget(CacheComercial::INDICADORES);
            }
            return response()->json([
                'simulacion' => $simular,
                'resumen' => $resumenTotal,
                'filas' => $filas,
                'hojas' => $detalleHojas,
            ]);
        } finally {
            $almacen->deleteDirectory($directorio);
        }
    }

    /**
     * @return list<string|null>
     */
    private function hojasAProcesar(string $ruta, string $extension, bool $todas): array
    {
        if ($extension !== 'xlsx' || ! $todas) {
            return [null];
        }

        try {
            $hojas = (new LectorHojaCalculo($ruta, true))->hojas();
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo no parece ser un Excel (.xlsx) válido. Ábrelo en Excel y guárdalo de nuevo como «Libro de Excel».',
            ]);
        }

        return $hojas === [] ? [null] : array_values($hojas);
    }

    /** Devuelve el mensaje que el importador dio al fallar, si es seguro mostrarlo. */
    private function motivoDeFallo(string $salida): string
    {
        $limpio = preg_replace('/\e\[[0-9;]*m/', '', $salida) ?? '';
        $lineas = array_values(array_filter(array_map(
            fn (string $l) => trim(preg_replace('/^\s*(ERROR|WARN|INFO)\s+/', '', trim($l)) ?? ''),
            explode("\n", $limpio),
        )));
        $mensaje = $lineas === [] ? '' : end($lineas);

        // El importador de consola sugiere opciones que no existen en la carga web.
        if (str_contains($mensaje, 'encabezado reconocible') || str_contains($mensaje, '--fila-encabezado')) {
            return 'No se reconocieron los encabezados. La hoja debe tener, como mínimo, las columnas «Nombre del establecimiento», «Tipo de establecimiento» y «Parroquia» en una de sus primeras filas. Descarga la plantilla para usar los nombres exactos.';
        }

        // Los mensajes propios del importador están en español y no incluyen rutas del servidor.
        if ($mensaje !== '' && mb_strlen($mensaje) <= 220 && ! str_contains($mensaje, '/') && ! str_contains($mensaje, '\\')) {
            return $mensaje;
        }

        return 'No se pudo procesar la hoja. Comprueba el formato y los encabezados.';
    }

    private function motivoDeFila(array $fila): ?string
    {
        $partes = [];
        foreach ((array) ($fila['errores'] ?? []) as $mensajes) {
            foreach ((array) $mensajes as $mensaje) {
                if (is_string($mensaje)) {
                    $partes[] = $mensaje;
                }
            }
        }
        if (($fila['estado'] ?? '') === 'revisar' && ! empty($fila['coordenadas']['mensaje'])) {
            $partes[] = $fila['coordenadas']['mensaje'];
        }
        if (! empty($fila['candidatos_db'])) {
            $ids = array_map(fn ($c) => is_array($c) ? ($c['id'] ?? $c['establecimiento_id'] ?? '?') : $c, (array) $fila['candidatos_db']);
            $partes[] = 'Parece repetir el comercio ya registrado #'.implode(', #', $ids).'.';
        }
        if (! empty($fila['candidatos'])) {
            $partes[] = 'Parece repetir otra fila de este mismo archivo.';
        }
        foreach ((array) ($fila['avisos'] ?? []) as $aviso) {
            if (is_string($aviso)) {
                $partes[] = $aviso;
            }
        }

        return $partes === [] ? null : implode(' ', array_unique($partes));
    }
}