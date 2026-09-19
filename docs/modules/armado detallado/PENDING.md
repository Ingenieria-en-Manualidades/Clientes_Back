# Pendientes - Armado detallado

## Bugs

1. Proteger los endpoints con autenticación y autorización backend.
   - Las rutas `/api/detailed-assembly/*` están fuera de `auth:sanctum`.
   - El frontend oculta el menú por permiso, pero el backend acepta consumidores directos.

2. Validar rol `Client`, usuario funcional `id = 13` y plantas registradas.
   - El objetivo del submódulo apunta a ese cliente y sus plantas.
   - El backend actual solo resuelve clientes del Excel contra `public.cliente`.

3. Evitar suplantación de `username`.
   - El backend confía en el string recibido.
   - La auditoría y la clave funcional semanal dependen de ese valor.

4. Revalidar filas durante el guardado.
   - `store` no vuelve a comprobar cliente, actividad, SKU ni producto.
   - Una solicitud manual puede saltarse la previsualización.

5. Rechazar totales negativos como validación funcional.
   - Las reglas actuales aceptan cualquier entero.
   - Conviene responder `422` antes de llegar a base de datos.

6. Aclarar y corregir la selección ambigua de actividad.
   - Si ningún nombre de actividad termina con el producto, se usa la primera candidata.
   - Esto puede validar una actividad distinta a la esperada.

7. Mostrar columnas faltantes al consumidor.
   - La API devuelve `missing_columns`, pero el contrato frontend actual no lo propaga.

## Mejoras

1. Persistir `activity_id` o retirarlo del contrato de previsualización.

2. Agregar filtros backend por usuario, cliente, año, semana y planta.

3. Agregar paginación al listado.

4. Validar clientes activos y actividades activas, no solo registros no eliminados.

5. Configurar alias de clientes fuera del controlador.

6. Leer archivos grandes por bloques o limitar cantidad máxima de filas.

7. Devolver un resumen de previsualización con filas leídas, omitidas, válidas y rechazadas.

8. Crear un índice único funcional para cabeceras activas por `username`, `year` y `week_number`.

9. Agregar un endpoint de detalle bajo demanda para no traer todos los detalles en el listado inicial.

## Deuda técnica

1. Agregar migraciones de creación para `detailed_assembly` y `weekly_detailed_assembly` si no están versionadas en otro repositorio.

2. Extraer `FormRequest` para previsualización y guardado.

3. Separar lectura de Excel, resolución de catálogos y persistencia en servicios dedicados.

4. Declarar casts en los modelos para fechas y campos numéricos.

5. Crear pruebas automatizadas para semanas ISO, plantillas inválidas, alias, resolución de clientes, actividades, reemplazo y concurrencia.

6. Normalizar nombres de relaciones Eloquent o documentar formalmente el uso en snake case.

7. Centralizar reglas comunes con Programación detallada para reducir duplicación controlada.

## Validaciones

1. Validar que el usuario autenticado tenga permiso para cargar y consultar Armado detallado.

2. Validar que cada `client_id` corresponda a una planta registrada para el cliente funcional.

3. Validar límites mínimos y máximos de `weekly_total`.

4. Validar que la previsualización no quede vacía después de omitir filas.

5. Validar que `sku` y `producto` se normalicen antes de comparar duplicados.

6. Validar longitudes máximas en previsualización de acuerdo con base de datos y guardado.

7. Validar que `activity_id` tenga un destino definido en el dominio.

8. Validar que el listado retorne solo información visible para el usuario autenticado.

## Dudas funcionales

1. ¿El acceso debe limitarse estrictamente al rol `Client` con `id = 13` o ese dato representa un cliente inicial del flujo?

2. ¿Las plantas registradas del cliente se modelan como `public.cliente`, como relación usuario-cliente o en otra tabla?

3. ¿El reemplazo debe sustituir toda la semana o permitir actualización parcial por planta/SKU?

4. ¿Un total igual a cero debe omitirse siempre o guardarse como ejecución explícita en cero?

5. ¿`activity_id` debe persistirse para trazabilidad?

6. ¿La consulta debe ser visible solo para el cliente que cargó el archivo o para usuarios internos también?

7. ¿Los alias de centros son reglas permanentes o ajustes temporales para plantillas concretas?

8. ¿El archivo debe traer información del periodo o basta con el año y semana seleccionados en pantalla?
