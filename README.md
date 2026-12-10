# Establecimientos comerciales

Aplicación web para que emprendedores encuentren comercios donde ofrecer sus productos y den seguimiento a sus oportunidades, desde el contacto inicial hasta el primer pedido. El piloto se centra en lácteos en Latacunga, Cotopaxi.

El proyecto usa **Laravel 13** con **Blade** para la interfaz, **MySQL o PostgreSQL** para los datos y **Leaflet con OpenStreetMap** para el mapa.

## Reparto de trabajo

| Persona | Rutas a cargo | Responsabilidad | Primer avance |
| --- | --- | --- | --- |
| **Jorge** | `app/Http/`, `app/Models/`, `app/Policies/`, `routes/`, `database/migrations/`, `config/` | API, esquema MySQL, roles y permisos, lógica de catálogo, compatibilidad, propuestas y oportunidades, integración | Desarrollar el listado de establecimientos en la API y definir su migración |
| **Michelle** | `resources/views/`, `public/css/`, `public/js/` | Interfaz móvil, mapa, filtros, fichas, catálogo, propuestas, seguimiento y panel de administración | Mostrar el listado y sus estados con los datos de ejemplo. Añadir al mapa los comercios con coordenadas |
| **Brandon** | [`datos/`](datos/), `app/Importacion/`, `app/Console/Commands/`, `database/factories/`, `database/seeders/`, `tests/` | Importación y validación del Excel, datos ficticios y pruebas del recorrido completo | Mapear las columnas y definir cómo revisar coordenadas y marcar posibles duplicados |

La [guía de colaboración](CONTRIBUTING.md) indica qué rama abrir, quién revisa cada avance y cómo coordinar cambios compartidos. Los [contratos del backend](docs/backend.md) documentan las rutas para la interfaz y el formato que usará el importador de Excel. Los contratos y las migraciones se amplían de forma aditiva.

## Qué se puede probar

- **Directorio público** con búsqueda por nombre, dirección, tipo, parroquia, categoría, estado de recepción y radio. La ficha muestra condiciones y contacto autorizado. El mapa muestra los comercios con coordenadas. **Cómo llegar** calcula un trayecto en auto cuando se solicita.
- **Emprendedor** puede crear y archivar productos, buscar comercios compatibles, compartir un catálogo revocable, enviar propuestas y actualizar sus oportunidades.
- **Comercio** puede registrar o actualizar su ficha y responder las propuestas que recibe.
- **Administrador** puede revisar indicadores, gestionar categorías y usuarios, resolver reportes y simular o importar el Excel de la encuesta.

La [página pública](https://jorgetaco.github.io/establecimientos_comerciales/) ofrece un directorio de ejemplo con datos ficticios. Para acceder al directorio de la base de datos y a las cuentas por rol, abre la instalación de Laravel.

## Levantar la aplicación

Instala PHP **8.3 o superior** y Composer. PHP necesita las extensiones de Laravel, `zip` y el controlador PDO de la base elegida, `pdo_mysql` o `pdo_pgsql`. La aplicación usa Blade y sirve los estilos y el JavaScript desde `public/`. [Requisitos de Laravel](https://laravel.com/docs/13.x/deployment#server-requirements)

1. Clona el proyecto e inicializa su configuración en la primera instalación.

   ```bash
   git clone https://github.com/JorgeTaco/establecimientos_comerciales.git
   cd establecimientos_comerciales
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Para MySQL local, crea la base `establecimientos_comerciales` con codificación `utf8mb4`. Para Supabase, usa `DB_CONNECTION=pgsql` y `DB_SSLMODE=require`. En ambos casos, configura `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`.
3. En una base local nueva, aplica las migraciones y prepara las categorías, las cuentas locales y el enlace de fotos. El seeder de establecimientos ficticios está disponible con `php artisan db:seed --class=EstablecimientoSeeder` para una base personal de pruebas. En una base existente como Supabase revisa `php artisan migrate:status`.

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   ```

4. Crea la cuenta del docente. El comando pide y confirma una contraseña de al menos 12 caracteres mediante una entrada oculta. Cambia el correo de ejemplo si la entrega usa otro.

   ```bash
   php artisan usuario:crear docente@ejemplo.test --nombre="Docente de evaluación" --rol=emprendedor
   php artisan serve
   ```

5. Abre [la entrada de evaluación local](http://127.0.0.1:8000/evaluacion) y comprueba el acceso en una ventana privada. En el celular conectado a la misma red, ejecuta `php artisan serve --host=0.0.0.0 --port=8000`, ajusta `APP_URL=http://IP-DEL-EQUIPO:8000` y abre `http://IP-DEL-EQUIPO:8000/evaluacion`. Si el celular no conecta, verifica la IP vigente, el puerto 8000 en el cortafuegos y que el Wi-Fi permita comunicación entre dispositivos.

Abre [el directorio local](http://127.0.0.1:8000/establecimientos) para buscar fichas, ver cuántos comercios coinciden con cada filtro y cambiar entre lista y mapa. La ruta `/api/establecimientos/buscar` entrega el JSON que consume la interfaz.

### Acceso del equipo con Supabase

Cada integrante ejecuta su propia copia de Laravel. Para ver los mismos datos y usar las mismas cuentas, configuren en cada `.env` la conexión al mismo proyecto de Supabase. Para ver las mismas pantallas y funciones, ejecuten el mismo commit. Git obtiene el código. Cada integrante conserva su `.env` local.

Si el servidor ya estaba iniciado, detenlo antes de actualizar. Ejecuta estos comandos desde la carpeta del repositorio, en una copia de `main` sin cambios pendientes.

```bash
git pull --ff-only origin main
git rev-parse --short HEAD
composer install
php artisan config:clear
php artisan view:clear
php artisan migrate:status
php artisan serve
```

Abre `/iniciar-sesion` en la dirección que imprime Laravel. Los usuarios existentes se verifican directamente en Supabase. Si `migrate:status` muestra migraciones pendientes en la base compartida, coordina su aplicación con el equipo. GitHub Pages publica el directorio de ejemplo.

### Acceso en una base personal de pruebas

Si preparas **tu propia base local**, aplica las migraciones y crea las cuentas de acceso si faltan. El seeder conserva las contraseñas de las cuentas existentes.

```bash
php artisan migrate
php artisan db:seed --class=UsuarioAccesoSeeder
php artisan serve
```

| Correo de acceso | Rol |
| --- | --- |
| `administrador@mapalacteo.test` | Administrador |
| `propietario@mapalacteo.test` | Comercio |
| `emprendedor@mapalacteo.test` | Emprendedor |

Usa las contraseñas locales acordadas por el equipo. Si una cuenta existente tiene otra contraseña, el responsable de esa base puede cambiarla con `php artisan usuario:crear correo@ejemplo.test --actualizar-clave`. Si la sesión desaparece al entrar o el formulario devuelve 419, usa el mismo dominio, esquema y puerto en `APP_URL` y en el navegador. En HTTP local, deja `SESSION_DOMAIN=null` y `SESSION_SECURE_COOKIE=false`, ejecuta `php artisan config:clear` y vuelve a abrir el formulario.

### Fotos de productos

En una instalación local, ejecuta `php artisan storage:link` para publicar las fotos guardadas en `storage/app/public/fotos`. Configura PHP con `upload_max_filesize` de al menos `4M` y `post_max_size` superior a `4M` para admitir el tamaño completo.

Para compartir los archivos entre instalaciones, configura `SUPABASE_URL`, `SUPABASE_SERVICE_KEY` y `SUPABASE_STORAGE_BUCKET` en el `.env` de cada servidor con el mismo almacenamiento público de Supabase. Mantén la clave de servicio en el servidor. La conexión PostgreSQL compartida conserva las fichas y los enlaces; los archivos locales permanecen en el equipo donde se subieron.

### Caché y rendimiento local

En una instalación de un solo servidor, `.env.example` usa `SESSION_DRIVER=file` y `CACHE_STORE=file`. Para aplicarlo en una copia que ya tenía `.env`, cambia esos dos valores y ejecuta `php artisan config:clear`. Laravel necesita escribir en `storage/framework`. Al pasar de sesiones de base de datos a archivos, vuelve a iniciar sesión. Si despliegas varias instancias de Laravel, usa un almacén compartido para la sesión y la caché.

El directorio conserva hasta seis vistas públicas recientes durante cinco minutos en el navegador. Al volver a una vista guardada, se muestran las fichas o ubicaciones inmediatamente mientras se actualizan desde Laravel. Las cuentas, fichas privadas y búsquedas por ubicación personal se gestionan aparte de esa caché.

En móvil y en equipos que el navegador identifica con hasta 4 GB de memoria, hasta cuatro procesadores lógicos o ahorro de datos, el directorio empieza por la lista. Usa **Mapa** o **Cargar mapa** para descargar las ubicaciones y abrir el mapa.

### Entrega al docente

Para acceso desde fuera de la red local, instala Laravel en un servidor con PHP y acceso a la base de datos. Configura HTTPS y dirige la raíz del sitio a `public/`. Ajusta `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con el dominio final, `SESSION_DRIVER=database` y `SESSION_SECURE_COOKIE=true`. Conserva la misma `APP_KEY` al actualizar y usa `php artisan migrate --force` en los despliegues.

Si el servidor termina HTTPS en un proxy inverso, configura `APP_TRUSTED_PROXIES` con las IP del proxy separadas por comas. Para una entrega en línea, comparte la URL HTTPS de la instalación de Laravel con el docente. La entrada por perfil está en `/evaluacion`.

El equipo comparte las credenciales de esa instalación por un canal privado. La cuenta de emprendedor permite revisar productos y oportunidades. La cuenta de comercio permite ver fichas propias y propuestas. La cuenta de administrador da acceso a indicadores, usuarios e importación. [Plan de acceso](docs/plan-inicio-sesion.md)

### Verificar cambios

Crea una base MySQL separada llamada `establecimientos_comerciales_test` con permisos para migrar y ejecutar las pruebas. Puedes usar `.env.testing` para su configuración.

```bash
php artisan test
```

Consulta las [pantallas y sus rutas](docs/frontend.md), el [contrato de la API](docs/backend.md) y la [guía de importación](datos/README.md). Para la entrega, revisa los [costos de operación](docs/costos.md) y la [propiedad y el mantenimiento](docs/entrega-propiedad.md).

### Mapas y recorridos

| Función | Herramienta | Uso |
| --- | --- | --- |
| Directorio, ficha y vista pública | Leaflet 1.9.4 y OpenStreetMap | Leaflet se sirve con la aplicación. OpenStreetMap entrega el fondo. Los registros con coordenadas aparecen como marcadores por tipo. |
| Edición de ubicación | Leaflet y geolocalización del navegador | Selecciona o arrastra el punto. Los campos manuales permiten registrar coordenadas con el mapa indisponible. |
| Cómo llegar | OSRM sobre datos de OpenStreetMap | Calcula la ruta en auto al elegir el origen. La pantalla muestra el recorrido, el tiempo estimado y la distancia. |

En una exposición puedes elegir **Desde el centro de Latacunga** sin pedir permisos de ubicación. **Desde mi ubicación** solicita una lectura nueva y muestra el punto y la precisión estimada antes de calcular la ruta. Si el navegador ubica el punto en otro lugar o solo obtiene una lectura aproximada, elige la salida en el mapa. La ubicación automática requiere permiso del navegador y HTTPS o acceso local mediante `localhost` o `127.0.0.1`. Los mapas y el cálculo de rutas usan Internet.

El fondo público de OpenStreetMap es un servicio sin garantía de disponibilidad. El servidor público de rutas de FOSSGIS limita el uso a una petición por segundo. Para demostraciones simultáneas con volumen sostenido, configura `MAPAS_RUTA_URL` con la URL hasta `/route/v1/driving/` de una instancia propia de OSRM. Se conserva el mismo mapa y la misma interfaz. [Política de teselas de OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/) · [Política del servidor de rutas](https://routing.openstreetmap.de/about.html)

La [revisión de integración y la guía de interfaz](docs/frontend.md) detallan los cambios y el recorrido para comprobarlos. El Excel original, los datos reales y las credenciales privadas se guardan fuera de Git.
