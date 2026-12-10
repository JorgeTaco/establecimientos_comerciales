# Interfaz web

Blade sirve las pantallas y el JavaScript consume la [API de Laravel](backend.md) desde el mismo origen. Las operaciones privadas requieren una cuenta activa, el rol correspondiente y permiso sobre el registro.

| Página | Acceso | Función |
| --- | --- | --- |
| `/evaluacion` | Público | Acceso por perfil. |
| `/` | Público | Portada comercial con acceso al directorio. |
| `/establecimientos` | Público | Directorio de la base, filtros, paginación y mapa. |
| `/establecimientos/{id}` | Público | Ficha completa y contacto autorizado. Una sesión habilita reportar. Un emprendedor puede guardar la oportunidad y enviar una propuesta. |
| `/iniciar-sesion`, `/registro` | Invitado | Entrada con una cuenta existente y registro de emprendedores o comercios. |
| `/productos` | Emprendedor | Alta, edición, archivo, PDF, comercios compatibles y enlace revocable del catálogo. |
| `/catalogos/{token}` | Público con enlace | Catálogo compartido con productos activos. |
| `/oportunidades` | Emprendedor | Seguimiento, notas privadas, próxima gestión, condiciones y propuestas enviadas. |
| `/comercio/establecimientos`, `/propuestas-recibidas` | Comercio | Fichas propias, selección de ubicación en el mapa y respuesta a propuestas de los comercios a cargo. |
| `/admin/indicadores` | Administrador | Indicadores, establecimientos (verificación y duplicados), categorías, usuarios, reportes e importación. |
| `/admin/encuestas` | Administrador | Filas originales de las cargas archivadas, estado de importación y acceso a las fichas guardadas. |

La barra principal muestra el directorio y las secciones disponibles según el rol. En las demás pantallas, **Volver** lleva a la sección anterior de la ruta, incluso al abrir un enlace directo. Al regresar desde una ficha, la búsqueda y los filtros públicos se conservan si la ficha se abrió desde el directorio.

El directorio distingue una base sin comercios, una búsqueda sin coincidencias y un fallo de carga. **Reintentar** consulta la API con los filtros actuales. La vista previa de GitHub Pages utiliza sus propios datos ficticios. Para probar el flujo completo con MySQL en una base personal, carga las categorías y cuentas con `php artisan db:seed` y luego los comercios de ejemplo con `php artisan db:seed --class=EstablecimientoSeeder`.

Los filtros muestran cuántos resultados quedarán con cada opción. Se actualizan según el texto y los demás filtros activos. Una selección que llegue a cero sigue disponible para quitarla. Cuando no hay coincidencias, **Quitar filtros** limpia las selecciones y conserva el texto de búsqueda.

La búsqueda, los filtros generales, el orden y la vista seleccionada se conservan en la URL. La ubicación de origen de una búsqueda por radio permanece en el historial de la pestaña. En la red local por HTTP se admiten coordenadas manuales. **Usar mi ubicación** requiere permiso y un origen seguro.

**Mostrar más comercios** carga la siguiente página cuando el orden es alfabético y la búsqueda no tiene un origen geográfico. Los conteos abarcan la búsqueda completa. El mapa solicita sus puntos por separado.

En escritorio el mapa acompaña a la lista. En móvil, **Lista** y **Mapa** alternan las vistas. La leyenda junto al mapa indica qué tipo de comercio representa cada letra y color. **Ver ficha completa** abre una página con las condiciones y el contacto autorizado. **Cómo llegar** permite elegir un origen y dibuja el trayecto en la misma página.

La aplicación es instalable como PWA. El service worker mantiene los recursos estáticos y ofrece una pantalla cuando se pierde la conexión. Las fichas, las sesiones, la API y el panel consultan la red. El proveedor de mapas entrega las teselas para la vista activa.

## Revisión de integración

- **Brandon.** Se conservó la PWA, la edición de coordenadas con marcador arrastrable, los marcadores por tipo y el listado administrativo de establecimientos.
- **Michelle.** Se conservó la vista dividida, la ficha rápida y la idea de calcular y dibujar un trayecto dentro del directorio. Ahora el botón de ficha completa navega a la página del comercio.
- **Integración.** Las cuatro pantallas de mapa comparten la misma biblioteca local y el mismo fondo. El directorio y la ficha completa comparten los controles de ruta. La búsqueda pública y la administrativa usan las mismas reglas de coincidencia con PostgreSQL y MySQL. La PWA consulta la red primero para los archivos estáticos y limita su caché a los recursos públicos.

En la revisión de Supabase se encontraron **131 establecimientos**, tres correspondientes a las fichas ficticias de demostración. **Mostrar más comercios** recorre los resultados de la base y el contador indica cuántas fichas están visibles. El mapa presentó **130 ubicaciones**. GitHub Pages mantiene un conjunto de ejemplo separado.

Para comprobar el recorrido, abre el directorio, busca `MULALO` y aplica **Más filtros**. Limpia la búsqueda, carga la siguiente página y abre una ficha. Prueba **Cómo llegar** desde el centro de Latacunga. En el panel administrativo, verifica que buscar un comercio actualice la tabla. En **Mis establecimientos**, abre una ficha a cargo o registra una para comprobar el selector de ubicación.

Para preparar un catálogo ficticio opcional, crea `emprendedor@ejemplo.test` mediante `php artisan usuario:crear` y ejecuta `php artisan db:seed --class=UsuarioProductoSeeder` después de cargar los comercios de ejemplo.

La [guía de integración](integracion-piloto.md) reúne las rutas de la API, la validación del Excel y el reparto de trabajo.
