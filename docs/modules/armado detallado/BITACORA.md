# Bitácora - Armado detallado

Registro de cambios relevantes del backend de `Armado detallado`. Las entradas iniciales fueron reconstruidas desde los archivos disponibles en el workspace.

## 2026-08-19

### API y modelos de Armado detallado

Qué se hizo:

- Se agregó `DetailedAssemblyController`.
- Se agregaron los modelos `DetailedAssembly` y `WeeklyDetailedAssembly`.
- Se registraron las rutas `POST /api/detailed-assembly/preview`, `POST /api/detailed-assembly/store` y `GET /api/detailed-assembly`.
- Se implementó lectura de archivo Excel desde la hoja `Hoja5`.
- Se incorporó validación de columnas SAP: `Nombre 1`, `Material`, `Texto breve de material` y `Total`.
- Se agregó resolución de clientes y validación contra actividades por cliente y SKU.
- Se implementó guardado transaccional con confirmación para reemplazar una semana existente.
- Se implementó listado de cabeceras con detalles y nombre de cliente.

Por qué se hizo:

- El cliente con rol `Client` necesitaba cargar de forma sencilla las unidades realizadas en sus plantas registradas usando un archivo.
- El flujo requería validar la información antes de persistirla para reducir errores de carga.

Impacto del cambio:

- El backend puede previsualizar el archivo sin escribir datos.
- Las unidades semanales se almacenan en `detailed_assembly` y `weekly_detailed_assembly`.
- El reemplazo de una semana existente queda protegido por una confirmación explícita desde el consumidor.

## 2026-08-19

### Documentación técnica del submódulo

Qué se hizo:

- Se creó `docs/modules/armado detallado`.
- Se agregaron `CONTEXT.md`, `BITACORA.md` y `PENDING.md`.
- Se documentaron flujo, tablas, campos clave, validaciones, dependencias, riesgos y pendientes del backend.

Por qué se hizo:

- Se necesitaba una fuente de contexto mantenible para futuras revisiones del submódulo.

Impacto del cambio:

- La implementación vigente queda descrita sin mezclar contexto, historial y pendientes.
- Queda explícita la diferencia entre Armado detallado y Programación detallada.
