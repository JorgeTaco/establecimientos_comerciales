# Entrega, propiedad y mantenimiento

Este documento describe qué se entrega al finalizar el proyecto, a nombre de
quién deben quedar las cuentas y cómo se sostiene la aplicación después de la
entrega. Complementa la guía de instalación del [README](../README.md) y los
detalles técnicos de [integración del piloto](integracion-piloto.md).

## Qué se entrega

| Elemento | Contenido | Ubicación |
| --- | --- | --- |
| Código fuente | Aplicación Laravel completa, sin `vendor/` ni `.env` | Repositorio Git de la entidad |
| Historial de versiones | Commits y etiquetas de entrega | Repositorio Git |
| Documentación | Instalación, contratos de API, costos, traspaso de interfaz y este documento | Carpeta `docs/` |
| Base de datos | Migraciones, *seeders* y datos de ejemplo | `database/` |
| Pruebas | Pruebas de funcionalidad y unitarias | `tests/` |
| Manual de uso | Recorridos de emprendedor, comercio y administrador | `docs/` y README |
| Cuentas de servicios | Dominio, alojamiento, mapas, correo y respaldos | A nombre de la entidad |

El código fuente se entrega **sin credenciales ni datos personales**. El archivo
`.env` de producción se configura en el servidor y nunca se sube al repositorio.

## Propiedad

- El **código fuente** y la documentación quedan a disposición de la entidad
  responsable del proyecto.
- El **dominio, el alojamiento, la base de datos, la cuenta de mapas, el correo
  transaccional y los respaldos** deben contratarse con los datos fiscales de la
  entidad, no con cuentas personales del equipo de desarrollo.
- Las cuentas deben tener al menos **dos personas con acceso administrativo** y
  autenticación en dos pasos (2FA) cuando el proveedor la ofrezca.
- La entidad define la licencia de uso. Si no se indica otra cosa, se entrega
  para uso institucional del piloto y no para reventa.

## Cuentas y accesos a transferir

Antes de la entrega, completar esta lista y entregarla firmada:

- [ ] Registrador del dominio (titular, contactos, renovación y 2FA).
- [ ] Panel de alojamiento o plataforma (propietario, facturación, accesos).
- [ ] Base de datos MySQL (usuario de aplicación y usuario administrador).
- [ ] Google Cloud / Maps JavaScript API (si se usa Google Maps).
- [ ] Servicio de correo transaccional (dominio verificado y claves).
- [ ] Almacenamiento de objetos (si se usa S3/R2).
- [ ] Servicio de respaldos y su retención.
- [ ] Repositorio Git (propietario, colaboradores y ramas protegidas).
- [ ] Monitoreo de errores y disponibilidad (si se contrata).

Las claves se entregan por un canal seguro (gestor de contraseñas), nunca por
correo ni por chat. Al recibirlas, la entidad debe **rotarlas** y retirar los
accesos del equipo de desarrollo que ya no correspondan.

## Puesta en producción

1. Crear el servidor con PHP 8.3+, MySQL 8, HTTPS y las extensiones de Laravel.
2. Configurar `.env` con `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`
   persistente y `SESSION_DRIVER=database`.
3. Ejecutar `composer install --no-dev --optimize-autoloader`,
   `php artisan migrate --force` y `php artisan storage:link`.
4. Publicar los recursos con `php artisan optimize` y reiniciar el servicio.
5. Verificar el directorio, el mapa, el inicio de sesión y el envío de una
   propuesta de prueba.
6. Activar respaldos diarios de la base y de `storage/app/`.
7. Restringir la clave de Google Maps al dominio final (si se usa).

## Mantenimiento

| Actividad | Frecuencia | Responsable |
| --- | --- | --- |
| Actualizar Laravel y dependencias | Mensual | Equipo de mantenimiento |
| Revisar respaldos y restaurar una copia de prueba | Mensual | Infraestructura |
| Revisar espacio en disco y crecimiento de la base | Mensual | Infraestructura |
| Atender reportes de fichas y usuarios | Según demanda | Administrador |
| Renovar dominio y certificados | Anual / automático | Entidad |
| Revisar costos de mapas y almacenamiento | Trimestral | Entidad |

El detalle de horas y valores estimados está en [costos.md](costos.md).

## Cierre de la entrega

- [ ] Repositorio transferido o bifurcado a la organización de la entidad.
- [ ] Aplicación desplegada y accesible por HTTPS.
- [ ] Datos de ejemplo reemplazados o depurados según corresponda.
- [ ] Respaldos automáticos verificados con una restauración real.
- [ ] Lista de cuentas y accesos firmada.
- [ ] Sesión de capacitación al equipo administrador (directorio, fichas,
  propuestas, oportunidades y reportes).
- [ ] Documento de costos revisado y aceptado antes de contratar.

## Contacto y soporte

Definir antes de la entrega:

- Persona responsable del sistema en la entidad.
- Canal de soporte y horario de atención.
- Tiempo de respuesta esperado para incidencias críticas.
- Procedimiento para solicitar cambios o nuevas funciones.

Sin estos acuerdos, cualquier ajuste posterior queda fuera del alcance del
piloto y debe cotizarse por separado.
