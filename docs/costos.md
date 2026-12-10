# Costos de operación

Este documento estima el costo de mantener la aplicación en producción. Los
valores son referenciales (USD, Ecuador, 2026) y deben confirmarse con cada
proveedor antes de contratar. No incluyen IVA (15 %), salvo que se indique.

La aplicación puede operar con **dos configuraciones de mapa**:

- **OpenStreetMap + Leaflet**: sin costo y sin clave de API. Es la opción que
  usa la vista previa pública y el selector de ubicación del panel.
- **Google Maps JavaScript API**: opcional, con costo por uso cuando se supera
  la cuota gratuita mensual.

## Escenario A — piloto de bajo costo

| Concepto | Proveedor de ejemplo | Costo estimado | Notas |
| --- | --- | --- | --- |
| Alojamiento (VPS 2 vCPU / 2–4 GB RAM) | Hetzner, DigitalOcean, Linode | USD 6–12 / mes | Laravel, MySQL y archivos en el mismo servidor |
| Dominio `.com.ec` | NIC.ec | USD 40–60 / año | Renovación anual a nombre de la entidad |
| Certificado TLS | Let's Encrypt | USD 0 | Renovación automática con Certbot |
| Mapas | OpenStreetMap + Leaflet | USD 0 | Sin clave ni cuota |
| Almacenamiento de fotos | Disco del VPS | incluido | 20–40 GB suelen alcanzar para el piloto |
| Respaldos | Disco externo o Backblaze B2 | USD 0–5 / mes | Copia diaria de base y archivos |
| Correo transaccional | Amazon SES | USD 0–1 / mes | Primeras 3.000–60.000 solicitudes según región |
| **Total piloto** | | **USD 7–18 / mes** | Más el dominio anual |

## Escenario B — producción con servicios administrados

| Concepto | Proveedor de ejemplo | Costo estimado | Notas |
| --- | --- | --- | --- |
| Alojamiento de la aplicación | Laravel Cloud, Railway, Render, Cloudways | USD 11–30 / mes | Escalado y despliegues automáticos |
| Base de datos MySQL administrada | Proveedor del hosting o PlanetScale | USD 0–25 / mes | Según conexiones y almacenamiento |
| Dominio | Registrador institucional | USD 10–50 / año | `.com` o `.com.ec` |
| Certificado TLS | Incluido por la plataforma | USD 0 | |
| Mapas (Google Maps) | Google Cloud | USD 0–50 / mes | La cuota gratuita cubre un piloto; el costo crece con las cargas de mapa |
| Almacenamiento de objetos | Cloudflare R2, Amazon S3 | USD 1–5 / mes | Fotos de productos; R2 no cobra salida |
| Correo transaccional | Postmark, Mailgun, SES | USD 0–15 / mes | Notificaciones y recuperación de contraseña |
| Respaldos administrados | Proveedor de base de datos | USD 0–10 / mes | Retención de 7–30 días |
| **Total producción** | | **USD 25–120 / mes** | Más el dominio anual |

## Detalle de los rubros

### Alojamiento

- El servidor debe tener PHP 8.3+, extensiones de Laravel, MySQL 8 y HTTPS.
- Un VPS de 2 vCPU y 2 GB de RAM es suficiente para el piloto; conviene
  monitorear memoria y conexiones antes de crecer.
- Si se usa un servicio administrado, verificar que permita `storage/` persistente
  o configurar almacenamiento de objetos para las fotos.

### Mapas

- **OpenStreetMap + Leaflet**: gratis. Requiere respetar la política de uso de
  tiles de OpenStreetMap y mantener el atributo de copyright.
- **Google Maps**: cobra por *Dynamic Maps* y *Dynamic Street View* después de
  la cuota gratuita mensual. Restringir la clave al dominio de producción y a la
  API de JavaScript evita consumos accidentales.
- Para el piloto se recomienda **Leaflet/OSM** y dejar Google Maps como opción
  si la entidad ya tiene una cuenta de Google Cloud.

### Almacenamiento

- Las fotografías de productos se guardan en `storage/app/public` y se sirven
  desde `public/storage`. En un VPS, 40 GB suelen cubrir cientos de fichas.
- Si se migra a almacenamiento de objetos, revisar el costo por GB y por
  operaciones; Cloudflare R2 no cobra por transferencia de salida.

### Mantenimiento

| Actividad | Frecuencia | Horas estimadas |
| --- | --- | --- |
| Actualizaciones de seguridad de Laravel y dependencias | Mensual | 1–2 h |
| Revisión de respaldos y espacio en disco | Mensual | 0,5 h |
| Soporte a usuarios y corrección de incidencias | Mensual | 2–6 h |
| Ajustes menores de contenido o categorías | Según demanda | 1–4 h |

Con una tarifa de referencia de USD 15–30 por hora, el mantenimiento mensual
ronda **USD 60–240**. Para el piloto puede acordarse un mínimo de horas o un
contrato de soporte por incidencias.

## Costos que no se cobran en la aplicación

- Registro y autenticación: incluidos en Laravel; no se usa un proveedor de
  identidad externo.
- Generación de PDF del catálogo: se ejecuta en el servidor, sin servicio externo.
- Envío de propuestas y oportunidades: dentro de la misma base de datos.

## Recomendación

1. Empezar con el **escenario A** (VPS + Leaflet/OSM) para el piloto.
2. Contratar el dominio y el alojamiento **a nombre de la entidad responsable**.
3. Activar respaldos diarios antes de cargar datos reales.
4. Revisar el consumo de mapas y almacenamiento al final del primer mes para
   decidir si se pasa al escenario B.

> Los precios deben validarse antes de firmar cualquier contrato; este documento
> es una guía de planificación, no una cotización.
