<?php

namespace App\Console\Commands;

use App\Models\Categoria;
use App\Models\Establecimiento;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DiagnosticoSistema extends Command
{
    protected $signature = 'sistema:diagnostico {--json : Devuelve el resultado en JSON}';

    protected $description = 'Revisa la configuración, la conexión a la base de datos y el estado del despliegue, y explica cómo corregir cada problema';

    /** @var list<array{estado: string, tema: string, detalle: string, ayuda: string|null}> */
    private array $resultados = [];

    public function handle(): int
    {
        // Laravel puede reutilizar la misma instancia entre ejecuciones (por ejemplo, en pruebas).
        $this->resultados = [];

        $this->revisarPhp();
        $this->revisarConfiguracion();
        $conectado = $this->revisarBaseDeDatos();
        if ($conectado) {
            $this->revisarEsquema();
            $this->revisarDatos();
        }
        $this->revisarArchivos();

        $fallos = count(array_filter($this->resultados, fn (array $r) => $r['estado'] === 'error'));
        $avisos = count(array_filter($this->resultados, fn (array $r) => $r['estado'] === 'aviso'));

        if ($this->option('json')) {
            $this->line(json_encode(['ok' => $fallos === 0, 'errores' => $fallos, 'avisos' => $avisos, 'resultados' => $this->resultados], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return $fallos === 0 ? self::SUCCESS : self::FAILURE;
        }

        $this->newLine();
        foreach ($this->resultados as $r) {
            $marca = match ($r['estado']) {
                'ok' => '<fg=green>✔</>',
                'aviso' => '<fg=yellow>!</>',
                default => '<fg=red>✖</>',
            };
            $this->line(" {$marca} {$r['tema']}: {$r['detalle']}");
            if ($r['ayuda'] !== null && $r['estado'] !== 'ok') {
                $this->line("     <fg=gray>→ {$r['ayuda']}</>");
            }
        }
        $this->newLine();

        if ($fallos > 0) {
            $this->error("Hay {$fallos} problema(s) que impiden el funcionamiento. Corrígelos y vuelve a ejecutar: php artisan sistema:diagnostico");

            return self::FAILURE;
        }

        $this->info($avisos > 0 ? "Todo funciona, con {$avisos} aviso(s) por revisar." : 'Todo en orden. El sistema está listo.');

        return self::SUCCESS;
    }

    private function agregar(string $estado, string $tema, string $detalle, ?string $ayuda = null): void
    {
        $this->resultados[] = compact('estado', 'tema', 'detalle', 'ayuda');
    }

    private function revisarPhp(): void
    {
        $version = PHP_VERSION;
        version_compare($version, '8.3.0', '>=')
            ? $this->agregar('ok', 'PHP', "versión {$version}")
            : $this->agregar('error', 'PHP', "versión {$version}", 'El proyecto requiere PHP 8.3 o superior.');

        $driver = config('database.connections.'.config('database.default').'.driver');
        $pdo = match ($driver) {
            'pgsql' => 'pdo_pgsql',
            'sqlite' => 'pdo_sqlite',
            default => 'pdo_mysql',
        };

        foreach ([$pdo, 'zip', 'mbstring', 'xml', 'fileinfo', 'openssl', 'ctype', 'curl'] as $extension) {
            extension_loaded($extension)
                ? null
                : $this->agregar(
                    $extension === 'curl' ? 'aviso' : 'error',
                    'Extensión PHP',
                    "falta {$extension}",
                    $extension === 'zip'
                        ? 'Sin zip no se pueden leer archivos .xlsx. Activa extension=zip en php.ini y reinicia.'
                        : "Activa la extensión {$extension} en php.ini y reinicia el servidor.",
                );
        }
    }

    private function revisarConfiguracion(): void
    {
        if (! file_exists(base_path('.env'))) {
            $this->agregar('aviso', '.env', 'no existe el archivo .env (se usan variables del sistema)', 'En un servidor propio: copia .env.example a .env y completa los datos.');
        }

        config('app.key') === ''
            ? $this->agregar('error', 'APP_KEY', 'no está definida', 'Ejecuta: php artisan key:generate (solo la primera vez; no la cambies después o se cerrarán todas las sesiones).')
            : $this->agregar('ok', 'APP_KEY', 'definida');

        $produccion = app()->environment('production');
        $this->agregar('ok', 'Entorno', 'APP_ENV='.app()->environment().' · APP_DEBUG='.(config('app.debug') ? 'true' : 'false'));

        if ($produccion && config('app.debug')) {
            $this->agregar('error', 'APP_DEBUG', 'está activo en producción y muestra errores internos al público', 'Pon APP_DEBUG=false en .env.');
        }

        $url = (string) config('app.url');
        $https = str_starts_with($url, 'https://');
        if ($produccion && ! $https) {
            $this->agregar('aviso', 'APP_URL', "{$url} no usa HTTPS", 'Si publicas con HTTPS (Cloudflare Tunnel o dominio propio) usa APP_URL=https://tu-dominio.');
        } else {
            $this->agregar('ok', 'APP_URL', $url);
        }

        if ($https && ! config('session.secure')) {
            $this->agregar('aviso', 'Cookies de sesión', 'SESSION_SECURE_COOKIE no está activo', 'Con HTTPS agrega SESSION_SECURE_COOKIE=true en .env.');
        }

        if ($https && trim((string) env('APP_TRUSTED_PROXIES', '')) === '') {
            $this->agregar('aviso', 'Proxy de confianza', 'APP_TRUSTED_PROXIES está vacío con una URL https', 'Detrás de Cloudflare Tunnel o un proxy, Laravel genera enlaces http:// y el navegador bloquea CSS y JS. Usa APP_TRUSTED_PROXIES=127.0.0.1 (túnel en la misma máquina) o * .');
        }

        $this->agregar('ok', 'Importación', 'archivo máximo '.config('importacion.max_kb').' KB · PHP permite '.ini_get('upload_max_filesize'));
    }

    private function revisarBaseDeDatos(): bool
    {
        $conexion = config('database.default');
        $c = config("database.connections.{$conexion}");
        $base = $c['database'] ?? 'establecimientos_comerciales';
        $destino = ($c['host'] ?? '?').':'.($c['port'] ?? '?').' / base «'.$base.'» / usuario «'.($c['username'] ?? '?').'»';

        try {
            DB::connection()->getPdo();
            $version = DB::selectOne('select version() as v')->v ?? '';
            $this->agregar('ok', 'Base de datos', "conectada a {$destino} ({$version})");

            return true;
        } catch (Throwable $error) {
            $mensaje = $error->getMessage();
            [$causa, $ayuda] = match (true) {
                str_contains($mensaje, '[2002]') || str_contains($mensaje, '[08006]') || str_contains($mensaje, 'Connection refused') => [
                    'no se pudo establecer la conexión con el servidor',
                    'Verifica DB_HOST, DB_PORT, las credenciales y la configuración SSL.',
                ],
                str_contains($mensaje, '[1044]') || str_contains($mensaje, 'to database') => [
                    'la base no existe o el usuario no tiene permisos sobre ella',
                    "Crea la base y dale permisos: CREATE DATABASE {$base} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON {$base}.* TO '".($c['username'] ?? 'usuario')."'@'localhost'; FLUSH PRIVILEGES;",
                ],
                str_contains($mensaje, '[1045]') || str_contains($mensaje, 'Access denied') => [
                    'usuario o contraseña incorrectos',
                    'Revisa DB_USERNAME y DB_PASSWORD. Si cambiaste .env ejecuta: php artisan config:clear',
                ],
                str_contains($mensaje, '[1049]') || str_contains($mensaje, 'Unknown database') => [
                    'la base de datos no existe',
                    "Créala: CREATE DATABASE {$base} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;",
                ],
                str_contains($mensaje, '[2006]') || str_contains($mensaje, 'gone away') => [
                    'MySQL cerró la conexión',
                    'Reinicia MySQL y revisa max_allowed_packet y wait_timeout.',
                ],
                str_contains($mensaje, 'could not find driver') => [
                    'falta el controlador PDO para la base configurada',
                    'Habilita pdo_pgsql para PostgreSQL o pdo_mysql para MySQL.',
                ],
                default => ['error de conexión', 'Revisa storage/logs/laravel.log para ver el detalle.'],
            };
            $this->agregar('error', 'Base de datos', "{$causa} ({$destino})", $ayuda);

            return false;
        }
    }

    private function revisarEsquema(): void
    {
        $tablas = ['users', 'sessions', 'cache', 'jobs', 'establecimientos', 'perfiles_comerciales', 'categorias', 'productos', 'oportunidades', 'encuestas_importadas'];
        $faltan = array_values(array_filter($tablas, fn (string $t) => ! Schema::hasTable($t)));
        $faltan === []
            ? $this->agregar('ok', 'Tablas', 'todas las tablas existen')
            : $this->agregar('error', 'Tablas', 'faltan: '.implode(', ', $faltan), 'Ejecuta: php artisan migrate --force');
    }

    private function revisarDatos(): void
    {
        try {
            $categorias = Categoria::query()->count();
            $categorias > 0
                ? $this->agregar('ok', 'Categorías', "{$categorias} categorías")
                : $this->agregar('error', 'Categorías', 'no hay categorías', 'Ejecuta: php artisan db:seed --class=CategoriaSeeder --force (sin esto la importación no asocia lácteos).');

            $total = Establecimiento::query()->count();
            $total > 0
                ? $this->agregar('ok', 'Establecimientos', "{$total} registrados")
                : $this->agregar('aviso', 'Establecimientos', 'todavía no hay establecimientos', 'Sube tu Excel en Panel administrativo → Importación.');

            $admins = DB::table('users')->where('rol', 'administrador')->whereNull('suspendido_en')->count();
            $admins > 0
                ? $this->agregar('ok', 'Administrador', "{$admins} cuenta(s) activa(s)")
                : $this->agregar('error', 'Administrador', 'no existe ninguna cuenta de administrador', 'Crea una: php artisan usuario:crear correo@dominio.com --nombre="Tu nombre" --rol=administrador');
        } catch (Throwable $error) {
            $this->agregar('error', 'Datos', 'no se pudieron consultar: '.$error->getMessage(), 'Ejecuta: php artisan migrate --force');
        }
    }

    private function revisarArchivos(): void
    {
        foreach (['storage', 'storage/logs', 'storage/framework/cache', 'storage/framework/views', 'bootstrap/cache'] as $ruta) {
            is_writable(base_path($ruta))
                ? null
                : $this->agregar('error', 'Permisos', "{$ruta} no tiene permiso de escritura", 'Da permiso de escritura a esa carpeta al usuario que ejecuta el servidor.');
        }

        is_link(public_path('storage')) || is_dir(public_path('storage'))
            ? $this->agregar('ok', 'Fotos', 'public/storage enlazado')
            : $this->agregar('aviso', 'Fotos', 'falta el enlace public/storage', 'Ejecuta: php artisan storage:link (sin esto no se ven las fotos subidas).');
    }
}