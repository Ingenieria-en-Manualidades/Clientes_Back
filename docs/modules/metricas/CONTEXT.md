# Contexto - Métricas (backend)

## Objetivo

Capturar y consultar actividad de uso de la aplicación para que el área de Administración pueda revisar adopción por usuario, cliente, rol, módulo y periodo, además de señales técnicas de errores, lentitud y acciones críticas.

## Alcance

- Registrar solicitudes de API clasificadas y asociadas a un usuario autenticado.
- Mantener un agregado por hora en `metric_usages` y, cuando la tabla existe, un evento por solicitud en `metric_usage_events`.
- Exponer el tablero de actividad para un rango móvil de días.
- Exponer el reporte mensual entre dos fechas, con detalle por usuario, cliente, módulo y acción.
- Registrar acceso explícito a un módulo mediante un endpoint independiente.
- No incluye métricas de rendimiento del servidor ni solicitudes web que no pertenezcan a `api/*`.

## Usuarios

- Usuarios autenticados con token Sanctum pueden invocar las rutas de consulta y registro.
- En la interfaz, las páginas se presentan bajo Administración y el menú las filtra con `view_pulse`, `Gestionar Roles` o `view_administration`.
- Los reportes excluyen usuarios inactivos (`users.activo != 's'`) y eliminados lógicamente.

## Rutas y funcionamiento

| Método y ruta | Función | Validación / respuesta |
| --- | --- | --- |
| `GET /api/metrics/dashboard?days=N` | Devuelve resumen, módulos, submódulos, usuarios, roles, clientes, actividad diaria y horaria, y detalles técnicos. | `days` se limita en servidor al rango 1–365; respuesta JSON HTTP 200 o 500. |
| `GET /api/metrics/monthly?from=YYYY-MM-DD&to=YYYY-MM-DD` | Devuelve filas, totales y agrupaciones para el rango solicitado. | Valida formato y orden de fechas; rango inválido responde 422. |
| `POST /api/metrics/module-access` | Registra un acceso declarado por módulo y ruta opcional. | `module` obligatorio, texto hasta 100 caracteres; `route` opcional hasta 255; responde 201. |

Las tres rutas tienen middleware `auth:sanctum`. `RecordMetricUsage` está agregado globalmente y decide internamente qué solicitudes registrar.

## Tablas y campos clave

### `metric_usages` (agregado horario)

- Dimensiones: `date`, `hour`, `user_id`, `cliente_id`, `role_id`, `module`, `submodule`, `method`, `route`.
- Acción y actividad: `action`, `requests_count`, `errors_count`, `slow_requests_count`, `sessions_count`, `critical_actions_count`, `last_activity_at`.
- Tiene una clave única por dimensiones horarias y varios índices por fecha, usuario, cliente y rol.
- `user_id` elimina en cascada; `cliente_id` y `role_id` quedan nulos al eliminar sus entidades.

### `metric_usage_events` (detalle por solicitud)

- Dimensiones y clasificación equivalentes al agregado, más `fecha_registro`.
- Señales técnicas: `status_code`, `duration_ms`, `is_error`, `is_slow`, `is_critical`.
- Tiene índices por fecha, usuario, cliente y fecha de registro; las relaciones de usuario, cliente y rol siguen las reglas anteriores.
- El middleware inserta eventos solo si la tabla existe.

### Otras tablas consultadas

- `users`: usuario, estado `activo`, eliminación lógica y `empleado_id`.
- `clientes`: `id`, `cliente_endpoint_id`, `nombre`.
- `roles`: `id`, `name`.
- `public.empleado`: nombre, apellido y documento usados en el reporte mensual.
- `cliente_user`: cliente asociado al usuario para inferir `cliente_id`.
- `module_access_logs`: destino de `POST /api/metrics/module-access`; el endpoint comprueba opcionalmente si la columna `cliente_id` existe.

## Reglas de negocio

- Se consideran solicitudes API con usuario autenticado, ruta clasificada y actividad cuyo nombre de acción no comienza por `Listar`, `Consultar`, `Ver ` o `Verificar`.
- Se excluyen rutas que no sean API, el espacio `api/metrics/*`, autenticación y rutas sin clasificar.
- Los datos de uso se agrupan por fecha y hora en la zona `America/Bogota`; la ruta normaliza segmentos numéricos como `{id}`.
- El cliente se determina, en orden, desde `X-Cliente-Id` (mapeado desde `cliente_endpoint_id`), parámetros/campos de cliente o la primera asociación activa de `cliente_user`.
- Una respuesta con estado HTTP 400 o superior cuenta como error; una duración superior a 10 000 ms cuenta como lenta.
- Una petición POST, PUT, PATCH o DELETE cuenta como acción crítica, excepto `api/verificarTokenLogin`.
- Las consultas de tablero consolidan las antiguas etiquetas de administración y Tablero SAE en módulos/submódulos normalizados.
- El reporte mensual prefiere eventos detallados. Si no existe la tabla de eventos, agrupa el agregado horario.
- El reporte mensual excluye acciones de lectura según sus etiquetas y omite usuarios inactivos o eliminados.

## Validaciones

- `monthlyMetrics`: ambas fechas deben usar `YYYY-MM-DD` y la fecha inicial no puede superar la final; responde HTTP 422 si no se cumple.
- `trackModuleAccess`: valida `module` como texto obligatorio de hasta 100 caracteres y `route` como texto opcional de hasta 255.
- `dashboard`: limita el periodo a entre 1 y 365 días.
- El middleware captura errores al guardar métricas y registra una advertencia, de modo que el fallo de telemetría no reemplaza la respuesta de la solicitud original.

## Archivos relevantes

- `app/Http/Middleware/RecordMetricUsage.php`: clasificación, exclusiones, asociación de usuario/cliente/rol y escritura de métricas.
- `app/Http/Controllers/Admon/DashboardController.php`: métodos `metrics`, `monthlyMetrics` y `trackModuleAccess`.
- `app/Http/Controllers/PulseMetricsController.php`: controlador alternativo de consulta agregado; actualmente las rutas listadas apuntan a `DashboardController`.
- `routes/api.php`: declaraciones de endpoints y autenticación Sanctum.
- `bootstrap/app.php`: registro global del middleware.
- `database/migrations/2026_08_04_000000_create_metric_usages_table.php` y migraciones `2026_08_04_*metric*`: agregado, submódulo, índice único y normalización.
- `database/migrations/2026_09_04_000000_create_metric_usage_events_table.php`: eventos detallados.

## Dependencias

- Laravel, Query Builder, middleware HTTP, autenticación Sanctum y esquema de usuarios/roles/clientes.
- PostgreSQL: índices, `upsert`, expresiones SQL y referencias al esquema `public.empleado`.
- Esquema vigente de `metric_usages` y, para trazabilidad detallada, `metric_usage_events`.
- Asociaciones `cliente_user` y tabla de empleados para resolver datos del cliente y del usuario.
- `America/Bogota` para generar fechas y horas de captura y del reporte.

## Riesgos

- El total de sesiones se incrementa solo cuando la ruta es `api/login`, pero las solicitudes de autenticación se excluyen antes de llegar al registro; el indicador puede permanecer en cero.
- El historial detallado crece una fila por solicitud y no se observa una política de retención o purga en estas migraciones.
- El reporte mensual recupera el conjunto completo del rango en memoria y no pagina filas en backend; periodos grandes pueden afectar tiempo y memoria.
- El conteo agregado mide acciones clasificadas como mutaciones; las lecturas se excluyen, por lo que `requests_count` no representa todas las llamadas ni visitas a pantalla.
- La ruta de acceso explícito inserta en `module_access_logs`, pero no se encontró una migración de esa tabla en las migraciones revisadas.
- La selección de rol para cada solicitud conserva solo el primer rol asociado al usuario.
- Los módulos/submódulos dependen de una lista de rutas codificada en middleware; rutas nuevas pueden quedar fuera de los reportes si no se clasifican.

## Consideraciones

- Al agregar rutas o cambiar nombres de acciones, revisar la clasificación del middleware y los filtros del tablero mensual.
- Mantener compatibles las dimensiones de la clave única del agregado y los campos del upsert.
- Revisar conjuntamente las dos tablas de métricas cuando cambie la fuente de detalle o el contrato del reporte.
- Los datos presentados son telemetría de solicitudes clasificadas, no una auditoría integral ni un conteo directo de visitas al frontend.
