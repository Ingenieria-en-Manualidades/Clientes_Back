# Bitácora - Métricas (backend)

Registro de cambios relevantes del módulo, su motivo e impacto. Las fechas y cambios se basan en las migraciones y el historial Git disponible.

## 2026-08-04 — Agregado de uso por hora

**Qué se hizo:** Se incorporó `metric_usages` con dimensiones por fecha, hora, usuario, cliente, rol, módulo, submódulo, método y ruta, junto con contadores e índices.

**Por qué:** Consolidar actividad de uso sin almacenar una fila agregada independiente por cada llamada.

**Impacto:** El middleware puede acumular solicitudes, errores, lentitud, sesiones y acciones críticas en buckets horarios. Se añadieron migraciones para submódulo/acción y para ajustar la clave única del agregado.

## 2026-08-27 — Clasificación de actividad y consultas de tablero

**Qué se hizo:** El historial del controlador registra implementación de métricas de actividad y cambios asociados a los modelos del proyecto.

**Por qué:** Habilitar el consumo administrativo de los datos de uso y su agrupación funcional.

**Impacto:** Se incorporaron consultas del tablero y normalizaciones de etiquetas de módulos para las vistas de uso.

## 2026-09-03 — Reporte operacional mensual

**Qué se hizo:** Se agregó el endpoint de métricas mensuales con filtros de fecha, filas de actividad y agrupaciones para el reporte.

**Por qué:** Dar trazabilidad operacional por periodo, cliente, módulo y usuario.

**Impacto:** El frontend puede consultar detalle agregado por mes o rango y construir indicadores del periodo.

## 2026-09-04 — Eventos detallados y trazabilidad temporal

**Qué se hizo:** Se agregó `metric_usage_events` para conservar estado HTTP, duración y banderas de error, lentitud y criticidad por solicitud. El reporte mensual incorporó `fecha_registro`.

**Por qué:** Complementar los contadores agregados con evidencia operativa y fecha/hora para el detalle y la exportación.

**Impacto:** El tablero puede mostrar solicitudes individuales y el reporte mensual puede ordenar/exportar actividad con fecha de registro; el agregado sigue disponible como alternativa cuando la tabla de eventos no existe.

## 2026-09-08 — Ajustes del tablero y porcentajes

**Qué se hizo:** Se ajustaron cálculos/representación de porcentajes y agregaciones del tablero según los cambios del controlador registrados en Git.

**Por qué:** Mejorar la interpretación de participación y uso por módulo, cliente y usuario.

**Impacto:** Las métricas devuelven porcentajes normalizados respecto al total del periodo y las agrupaciones del tablero reflejan etiquetas consolidadas.
