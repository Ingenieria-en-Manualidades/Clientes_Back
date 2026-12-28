# Pendientes - Métricas (backend)

Este archivo centraliza trabajo pendiente identificado al revisar el código actual. No es un registro histórico.

## Bugs

1. **Corregir o confirmar el contador de sesiones.** `sessions_count` solo se incrementa para `api/login`, pero la ruta se clasifica como autenticación y se excluye en `shouldRecord`; confirmar el valor observado y definir dónde contar el inicio de sesión.

2. **Verificar la tabla del registro explícito de módulo.** `trackModuleAccess` inserta en `module_access_logs`, pero no se encontró una migración que cree esa tabla en el repositorio. Confirmar si la crea otro despliegue/esquema y garantizar una respuesta controlada si falta.

## Mejoras

1. **Limitar y paginar el reporte mensual.** El endpoint materializa todas las filas del rango para calcular agrupaciones; definir un rango máximo y/o paginación para periodos extensos.

2. **Definir retención de eventos.** Establecer cuánto tiempo conservar `metric_usage_events` y cómo purgar o archivar registros sin perder las métricas agregadas requeridas.

3. **Centralizar el catálogo de módulos y acciones.** Reducir el riesgo de que nuevas rutas queden como `Sin clasificar` o que filtros de reporte y middleware diverjan.

## Deuda técnica

1. **Unificar los controladores de métricas.** `PulseMetricsController` expone otra implementación agregada mientras las rutas observadas apuntan a `DashboardController::metrics`; aclarar el papel del controlador alternativo y retirar o integrar el código duplicado.

2. **Tipar y documentar contratos JSON.** Definir esquemas de respuesta para tablero, reporte mensual y registro explícito, incluidos los casos de tablas ausentes y errores.

3. **Agregar cobertura automatizada.** Cubrir clasificación/exclusiones, normalización de ruta, asociación de cliente/rol, límites de periodo, respuesta 422, fallback sin eventos y contadores técnicos.

## Validaciones

1. **Validar fechas calendario estrictamente.** Confirmar que `createFromFormat` rechace fechas inexistentes y añadir validación de extremos y rango máximo coherente con el volumen permitido.

2. **Verificar el conteo de solicitudes representado en UI.** El middleware omite las acciones `Listar`, `Consultar`, `Ver` y `Verificar`; confirmar que las etiquetas “actividades”/“uso” comuniquen correctamente que se trata de acciones mutables clasificadas.

3. **Confirmar la asignación de rol.** El middleware toma el primer rol asociado; definir si las métricas deben reflejar un rol principal o permitir múltiples roles.

## Dudas funcionales

1. ¿El indicador de sesiones debe contar inicios de sesión exitosos, solicitudes a login o sesiones únicas por periodo?

2. ¿El acceso a módulo se define por navegación de pantalla, por llamada API o por ambos mecanismos?

3. ¿Qué periodo máximo y qué nivel de detalle necesita el reporte mensual para exportación?

4. ¿Qué política de conservación debe aplicarse a los eventos técnicos y quién puede consultar datos identificables de usuario?
