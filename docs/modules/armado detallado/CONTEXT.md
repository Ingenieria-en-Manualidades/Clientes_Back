# Contexto - Armado detallado

## Objetivo

Permitir que el cliente con rol `Client`, identificado funcionalmente como `id = 13`, cargue las unidades realizadas en las plantas que tiene registradas dentro de `Tablero Sae`. El submódulo recibe un archivo Excel, previsualiza sus filas, valida clientes y actividades operativas, guarda el armado semanal por cliente, SKU y producto, y permite consultar los armados almacenados con sus detalles.

## Alcance

- Recibir archivos Excel `.xlsx` o `.xls` de hasta 10 MB.
- Leer la hoja `Hoja5`.
- Localizar las columnas `Nombre 1`, `Material`, `Texto breve de material` y `Total`.
- Seleccionar el periodo mediante año y semana ISO.
- Calcular fecha inicial y final de la semana.
- Ignorar filas vacías, filas resumen sin centro/SKU/producto y totales `0` o `-`.
- Resolver el centro del archivo contra `public.cliente`.
- Validar que exista una actividad no eliminada para la combinación cliente + SKU.
- Previsualizar las filas válidas antes de guardar.
- Crear o reemplazar una cabecera semanal y sus detalles dentro de una transacción.
- Listar cabeceras activas con sus detalles y nombre de cliente.
- El submódulo no calcula cumplimiento, no distribuye valores por día y no valida actualmente pertenencia de planta por usuario en backend.

## Usuarios

- Usuario cliente con rol `Client`, contexto funcional `id = 13`.
- Usuarios autenticados que acceden desde el frontend por `Tablero Sae > Armado detallado`.
- El frontend controla la visibilidad del menú con el permiso `view_detailed_assembly`.
- El backend recibe `username` desde el payload y no lo deriva de una identidad autenticada.
- Las rutas backend de Armado detallado están declaradas actualmente fuera de un grupo `auth:sanctum`.

## Flujo funcional

### Previsualización

1. `POST /api/detailed-assembly/preview` recibe `archivo`, `year`, `week` y `username`.
2. Se valida que la semana exista para el año ISO indicado.
3. PhpSpreadsheet abre solo la hoja `Hoja5`.
4. El controlador busca una fila que contenga todas las columnas requeridas.
5. Cada fila importable debe tener centro, SKU, producto y total semanal entero.
6. El centro se normaliza y se resuelve contra `public.cliente`, con alias codificados para nombres conocidos.
7. La actividad se consulta en `public.actividad` por cliente y `codigo_cobro = SKU`, excluyendo actividades con `deleted_at`.
8. Si hay errores en cualquier fila, se rechaza toda la previsualización con HTTP `422`.
9. Si la lectura es válida, la respuesta incluye fechas, cliente, SKU, producto, `activity_id` y total semanal. Esta operación no escribe en base de datos.

Alias de clientes codificados:

- `cedi madrid` -> `gaseosas lux madrid`.
- `cedi calle 80` -> `gaseosas lux calle 80`.
- `calle 80` -> `gaseosas lux calle 80`.
- `calle 80 exportacion` -> `gaseosas lux calle 80`.
- `postobon malambo exportacion` -> `postobon malambo`.
- `lux sur` -> `gaslux sur`.
- `gaseosas lux sur` -> `gaslux sur`.

### Guardado y reemplazo

1. `POST /api/detailed-assembly/store` recibe `year`, `week`, `username`, `values` y opcionalmente `replace_existing`.
2. Se valida que no haya filas repetidas por `client_id + sku + producto` dentro del payload.
3. En una transacción se busca una cabecera activa por `username`, `year` y `week_number`.
4. Si ya existe y `replace_existing` no es verdadero, se responde HTTP `409` con `requires_confirmation = true`.
5. Si no existe, se crea `detailed_assembly`.
6. Si existe y se confirmó reemplazo, se eliminan lógicamente sus detalles anteriores.
7. Se crean los nuevos registros en `weekly_detailed_assembly`.

### Consulta

1. `GET /api/detailed-assembly` lista cabeceras activas.
2. Incluye detalles activos mediante la relación `weekly_detailed_assemblies`.
3. Hace `LEFT JOIN` con `public.cliente` para exponer `client_name`.
4. Ordena por fecha inicial descendente y luego por identificador descendente.

## Tablas

### `clients.detailed_assembly`

- `detailed_assembly_id`: `bigint`, clave primaria autoincremental.
- `year`: `integer`, obligatorio; año de la semana ISO.
- `week_number`: `smallint`, obligatorio; número de semana ISO.
- `week_start_date`: `date`, obligatorio; inicio de semana.
- `week_end_date`: `date`, obligatorio; fin de semana.
- `notes`: `text`, anulable; el flujo actual guarda `null`.
- `username`: `varchar`, obligatorio; usuario atribuido a la carga.
- `deleted_at`: eliminación lógica.
- `created_at`, `updated_at`: auditoría temporal.

### `clients.weekly_detailed_assembly`

- `weekly_detailed_assembly_id`: `bigint`, clave primaria autoincremental.
- `detailed_assembly_id`: `bigint`, obligatorio; cabecera del armado.
- `client_id`: `integer`, obligatorio; cliente resuelto desde el archivo.
- `weekly_total`: `bigint`, obligatorio; total semanal realizado.
- `sku`: `varchar`, anulable en base, obligatorio en API.
- `product`: `varchar`, anulable en base, obligatorio en API bajo el nombre `producto`.
- `notes`: `text`, anulable; el flujo actual guarda `null`.
- `username`: `varchar`, obligatorio; se copia desde la cabecera.
- `deleted_at`: eliminación lógica.
- `created_at`, `updated_at`: auditoría temporal.

### Catálogos consultados

- `public.cliente`: se usa `cliente_id` y `nombre` para resolver el centro del Excel y mostrar el cliente en la consulta.
- `public.actividad`: se usa `actividad_id`, `cliente_id`, `codigo_cobro`, `nombre` y `deleted_at` para validar SKU/producto.

## Campos clave

- `year` + `week_number` + `username`: clave funcional de cabecera usada por el controlador.
- `client_id` + `sku` + `producto`: clave funcional de detalle dentro de una misma solicitud.
- `weekly_total`: unidades realizadas cargadas desde el archivo.
- `activity_id`: validación temporal devuelta en previsualización; no se persiste en las tablas del submódulo.
- `username`: dato enviado por el frontend, no comprobado en backend contra sesión.

## Archivos relevantes

- `app/Http/Controllers/DetailedAssemblyController.php`: lectura de Excel, validación, resolución de catálogos, guardado, reemplazo y listado.
- `app/Models/DetailedAssembly.php`: modelo de cabecera, `SoftDeletes` y relación con detalles.
- `app/Models/WeeklyDetailedAssembly.php`: modelo de detalle, `SoftDeletes` y relación con cabecera.
- `routes/api.php`: registra `/detailed-assembly/preview`, `/detailed-assembly/store` y `/detailed-assembly`.
- `composer.json` y `composer.lock`: declaran `phpoffice/phpspreadsheet`.
- `ScheduledDetailController.php`, `ScheduledDetail.php` y `WeeklyScheduledDetail.php`: no ejecutan Armado detallado; son el patrón hermano de Programación detallada.

## Reglas de negocio

- El archivo representa unidades realizadas para una semana ISO.
- El cliente objetivo del flujo es el usuario con rol `Client` e `id = 13`, asociado a plantas registradas.
- La hoja esperada se llama `Hoja5`.
- Las columnas obligatorias son `Nombre 1`, `Material`, `Texto breve de material` y `Total`.
- El total semanal debe ser entero.
- Las filas sin centro, SKU y producto se consideran resumen y se omiten.
- Los totales `0` y `-` se omiten.
- Cada fila válida debe resolver un cliente y al menos una actividad no eliminada por cliente + SKU.
- Si varias actividades coinciden, se prefiere aquella cuyo nombre termine con el producto; si no hay coincidencia por sufijo, se toma la primera candidata.
- El reemplazo es total: los detalles anteriores se eliminan lógicamente y se insertan los nuevos.

## Validaciones

### `POST /api/detailed-assembly/preview`

- `archivo`: obligatorio, archivo, `xlsx` o `xls`, máximo `10240` KB.
- `year`: obligatorio, entero entre `2000` y `2100`.
- `week`: obligatorio, entero entre `1` y `53`, y existente en el año ISO.
- `username`: obligatorio, string de máximo `255`.
- Hoja: nombre normalizado igual a `Hoja5`.
- Columnas: deben estar todas las requeridas.
- Fila: centro, SKU, producto y total obligatorios para filas importables.
- Cliente: debe resolverse por nombre exacto, alias o coincidencia parcial no ambigua.
- Actividad: debe existir una actividad no eliminada para cliente y SKU.

### `POST /api/detailed-assembly/store`

- `values`: arreglo obligatorio con mínimo una fila.
- `values.*.client_id`: entero obligatorio.
- `values.*.sku`: string obligatorio, máximo `255`.
- `values.*.producto`: string obligatorio, máximo `255`.
- `values.*.value`: entero obligatorio.
- No se permiten duplicados exactos `client_id|sku|producto` dentro del payload.

### `GET /api/detailed-assembly`

- No recibe filtros, paginación ni parámetros.

## Dependencias

- Laravel 11, Eloquent, Query Builder, validación, transacciones y `SoftDeletes`.
- Carbon para semanas ISO.
- PhpSpreadsheet para leer Excel.
- PostgreSQL con esquemas `clients` y `public`.
- Catálogos `public.cliente` y `public.actividad`.
- Frontend Nuxt en `Modulo-clientes-Frontend`.
- Cookie frontend `usuario`, usada como `username`.

## Riesgos

- Las rutas backend están públicas en `routes/api.php`; no aplican `auth:sanctum` ni autorización por rol.
- El backend no valida que el usuario tenga rol `Client`, que su id sea `13` ni que el archivo corresponda a plantas registradas para ese cliente.
- `username` puede ser suplantado porque se confía en el payload.
- El guardado no revalida cliente, actividad, SKU o producto; confía en las filas enviadas.
- `activity_id` se calcula y se devuelve, pero no se persiste.
- Los totales negativos pueden superar la validación HTTP si la base no los bloquea con una restricción.
- El listado devuelve todo el conjunto sin filtros ni paginación.
- La resolución de clientes carga el catálogo completo en memoria.
- La coincidencia por producto depende de texto exacto al final del nombre de la actividad.
- Los archivos `ScheduledDetail*` son muy similares y pueden causar confusión al intervenir Armado detallado.

## Consideraciones

- Armado detallado usa `detailed_assembly` y `weekly_detailed_assembly`; Programación detallada usa `scheduled_detail` y `weekly_scheduled_detail`.
- `producto` es el nombre del contrato HTTP; en base se almacena como `product`.
- `value` es el nombre del contrato HTTP; en base se almacena como `weekly_total`.
- El nombre del centro no se almacena como texto histórico; se guarda `client_id`.
- Los filtros por plantas registradas del cliente deben tratarse como regla funcional del dominio, aunque no estén aplicados en el backend actual.
- La documentación de frontend debe mantenerse alineada con `useDetailedAssemblyApi.ts` y las páginas `armado-detallado`.
