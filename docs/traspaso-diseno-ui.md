# Traspaso de Diseño UI/UX — `establecimientos_comerciales`

**Fecha:** 2026-12-09  
**Proyecto activo:** `/home/jorge/Proyectos/establecimientos_comerciales` (Laravel 13 + Blade + MySQL + Google Maps JS API)  
**Objetivo del trabajo:** Mejorar la interfaz gráfica y experiencia de usuario para competición, logrando que:
1. Una persona **sin conocimientos informáticos** entienda la aplicación en los primeros **5 segundos** solo con verla.
2. La navegación sea **fluida y sin fricción**.
3. El sistema proyecte **seriedad comercial total** ante el jurado (evitar palabras como *"demo"*, *"prueba"* o *"evaluación de piloto"* frente al usuario final).

---

## 1. Estado actual del proyecto (qué ya se implementó)

En el repositorio se aplicó el commit `bb10d3ed280bd72b1fa9829fefc800b6faddd477` (`visual 0.1 - modificacion de interfaz grafica`), que ya realizó una primera modernización importante sobre 16 archivos:
- **Sistema visual y layout (`public/css/tema.css`, `navegacion.css`, `resources/views/components/layout.blade.php`, `navegacion.blade.php`):** tipografía `Plus Jakarta Sans` + `Inter`, desbloqueo de ancho (`ancho="amplio"`), barra superior moderna con indicador de rol activo y soporte móvil.
- **Directorio + Mapa (`resources/views/establecimientos/index.blade.php`, `ficha.blade.php`, `public/css/establecimientos.css`, `public/js/establecimientos.js`):** explorador con buscador, chips de semáforo por estado (`Recibe propuestas`, `Por confirmar`, `No recibe por ahora`) y vista lista/mapa.
- **Oportunidades (`resources/views/oportunidades/index.blade.php`, `public/js/oportunidades.js`):** tablero por etapas (`Contacto inicial` → `Propuesta enviada` → `Negociación` → `Primer pedido` + `No concretadas`) con barra de progreso y cambio entre vista Etapas y Lista.
- **Panel administrativo (`resources/views/admin/indicadores.blade.php`):** tarjetas Bento con KPIs separados e importador Excel con simulación previa (`Simular carga`).

---

## 2. Diagnóstico UX pendiente (experiencia de un usuario nuevo no técnico)

Al revisar el código resultante de `visual 0.1`, quedan **4 puntos concretos de fricción** que impiden que alguien nuevo entienda el sistema a primera vista o que restan seriedad ante un jurado:

1. **Portada con tono académico/de prueba (`resources/views/welcome.blade.php`):**
   - Actualmente `welcome.blade.php` solo hace `@include('evaluacion')`.
   - Eso muestra títulos como *"Evaluación del piloto de lácteos"* y botones como *"Entrar con la cuenta de evaluación"*, lo cual confunde a usuarios reales y da impresión de prototipo ante un jurado.
2. **Enlace `"Evaluación"` en el menú principal (`resources/views/components/navegacion.blade.php`):**
   - Aparece siempre en la navegación superior para todos los usuarios.
3. **Sobrecarga de controles antes de ver los comercios (`resources/views/establecimientos/index.blade.php`):**
   - Muestra simultáneamente buscador + chips de estado + Lista/Mapa + `Ordenar` + `Tipo` + `Parroquia` (y demás filtros). Aplicar la **Ley de Hick** (dejar visible solo buscador, chips de estado y Lista/Mapa, y agrupar los filtros secundarios en un botón `Más filtros`) hace la pantalla mucho más ligera.
4. **Mensajes de carga con tono técnico (`public/js/oportunidades.js`):**
   - Textos como `"Consultando propuestas de las oportunidades en contacto inicial…"` suenan robóticos para un usuario no técnico.

---

## 3. Decisiones y restricciones técnicas obligatorias

Cualquier cambio de interfaz debe respetar estas reglas:
- **NO modificar** rutas de Laravel, controladores, modelos ni contratos JSON existentes (por ejemplo `/api/establecimientos/buscar` o `/api/oportunidades`).
- **Conservar intactos** los `id`, `name`, `data-*` y hooks que usan los scripts en `public/js/` (`establecimientos.js`, `mapa-vista-previa.js`, `producto-formulario.js`, `administracion.js`, `vista-previa.js`, `oportunidades.js`).
- **Conservar** `@csrf`, accesibilidad (`aria-current`, `focus-visible`, etiquetas `label`), modo claro/oscuro y diseño responsive móvil.
- **Validar** al terminar con `php artisan test` y revisión visual en navegador.

---

## 4. Prompt listo para ejecutar la siguiente iteración (Fluidez, Intuición y Seriedad)

Quien tome este trabajo (o un asistente de código) puede ejecutar directamente el siguiente prompt:

```text
Trabaja exclusivamente en el proyecto local ubicado en `/home/jorge/Proyectos/establecimientos_comerciales`, sobre los cambios ya realizados en el commit `visual 0.1`.

El objetivo de esta iteración es que una persona sin conocimientos técnicos que entra por primera vez entienda la aplicación de inmediato solo con verla, manteniendo un tono 100% profesional y comercial (NO uses palabras como "demo", "prueba", "piloto de evaluación" ni nada que reste seriedad ante un jurado).

### Restricciones técnicas:
- NO modifiques rutas, controladores, modelos ni contratos JSON de `public/js/`.
- Conserva todos los `id`, `name`, `data-*` y `@csrf`.
- Verifica con `php artisan test` o revisión de sintaxis Blade/JS al terminar.

### Cambios puntuales a implementar:

1. **Portada comercial seria e intuitiva (`resources/views/welcome.blade.php` y `evaluacion.blade.php`):**
   - Desacopla `welcome.blade.php` para que NO sea un simple `@include('evaluacion')`.
   - En `welcome.blade.php`, diseña una portada de producto real para conectar productores con comercios de Latacunga:
     - Título claro orientado al beneficio ("Conecta tus productos con comercios locales de Latacunga").
     - Bloque visual breve de 3 pasos ("1. Explora comercios en el mapa → 2. Envía tu propuesta → 3. Da seguimiento hasta tu primer pedido") para que cualquier persona entienda el flujo en 5 segundos.
     - Dos llamados a la acción claros: botón primario **"Explorar comercios"** (hacia `establecimientos.index`) y botón secundario **"Ingresar a mi cuenta"** (hacia `login`), además de dos tarjetas limpias explicando qué puede hacer un **Productor / Emprendedor** y qué puede hacer un **Comercio**.
   - Mantén `/evaluacion` funcional para quien entre por esa URL directa, pero con redacción formal ("Acceso por perfil" en lugar de tono de prueba académica).

2. **Navegación limpia y sin jerga interna (`resources/views/components/navegacion.blade.php`):**
   - Retira el enlace fijo `"Evaluación"` del menú principal para no confundir a usuarios nuevos ni dar aspecto de sistema de prueba.
   - Mantén etiquetas claras y humanas (`Directorio`, `Mis productos`, `Mis oportunidades`, `Mis establecimientos`, `Propuestas recibidas`, `Panel administrativo`, `Iniciar sesión`, `Crear cuenta`).

3. **Directorio más ligero a primera vista (`resources/views/establecimientos/index.blade.php` y `public/css/establecimientos.css`):**
   - Aplica divulgación progresiva para no abrumar a usuarios nuevos: deja visibles arriba únicamente la **barra de búsqueda**, los **chips de estado** (`Recibe propuestas`, `Por confirmar`, `No recibe por ahora`) y el selector **Lista / Mapa**.
   - Agrupa `Ordenar`, `Tipo`, `Parroquia` (y filtros adicionales) dentro de un botón colapsable limpio **`Más filtros`** (`<details>` o panel desplegable accesible) que mantenga intactos los `id` y `name` de cada `<select>` para que `public/js/establecimientos.js` siga funcionando sin cambios.

4. **Mensajes humanos y fluidos (`resources/views/oportunidades/index.blade.php`, `public/js/oportunidades.js`):**
   - Suaviza textos técnicos o largos de estado (por ejemplo, cambia `"Consultando propuestas de las oportunidades en contacto inicial…"` por `"Actualizando estado de tus contactos…"`).
   - Asegúrate de que los estados vacíos tengan un mensaje breve, profesional y un botón evidente hacia el siguiente paso lógico.
```

---

## 5. Nota de contexto adicional (otro proyecto mencionado al inicio)

Al inicio de la conversación también se analizó `/home/jorge/Proyectos/agrismart-latacunga` (backend REST en Spring Boot 3.3.4 + Java 17 + PostgreSQL 16.6, con 26 entidades JPA y sincronización IoT *offline-first* por UUID, que actualmente solo cuenta con un visor estático de diagramas ER en `docs/presentacion/visor-diagramas.html` y Adminer). Si en otro momento se retoma ese proyecto, la recomendación de diseño fue construir un **Command Center** (React/Next.js o dashboard embebido con ECharts) con Bento Grid, tarjetas de IA explicable, comparativa Tratamiento vs. Control y un simulador *offline-first* en vivo conectado a `POST /api/v1/sync/sensor-readings`, añadiendo endpoints `GET` de lectura sobre los repositorios existentes.
