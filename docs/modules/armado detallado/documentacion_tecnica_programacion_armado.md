# Documentación técnica - Programación Detallada y Armado detallado

## Arquitectura y tecnologías

Los submódulos **Programación Detallada** y **Armado detallado** pertenecen al módulo principal **Tablero Sae**. Ambos funcionan con una arquitectura separada entre backend y frontend:

- El backend se encuentra en el proyecto `IENM_ADMIN`.
- El frontend se encuentra en el proyecto `Modulo-clientes-Frontend`.
- El frontend permite seleccionar periodo, cargar archivo, previsualizar información, guardar registros y consultar datos.
- El backend recibe los archivos, lee el Excel, valida la información contra catálogos de base de datos y persiste los registros semanales.

## 1. Versión de Laravel y PHP

### Backend

- Framework: **Laravel Framework 11.36.1**.
- Versión de PHP en el entorno local revisado: **PHP 8.2.12**.
- Restricción declarada en `composer.json`: `php: ^7||^8.2`.

### Dependencias backend relevantes

- `laravel/framework`: `^11.9`.
- `laravel/sanctum`: `^4.0`.
- `spatie/laravel-permission`: `^6.9`.
- `phpoffice/phpspreadsheet`: `^5.9`.
- `predis/predis`: `^3.2`.

## 2. Motor de base de datos

El motor de base de datos utilizado por los submódulos es **PostgreSQL**.

La conexión activa del backend usa el driver:

```text
pgsql
```

En `config/database.php`, la conexión PostgreSQL está configurada con:

- Driver: `pgsql`.
- Puerto por defecto: `5432`.
- Charset: `utf8`.
- `search_path`: `clients,surveys`.

Los submódulos trabajan principalmente con tablas del esquema `clients` y consultan catálogos del esquema `public`.

### Programación Detallada

Tablas principales:

- `clients.scheduled_detail`
- `clients.weekly_scheduled_detail`

Catálogos consultados:

- `public.cliente`
- `public.actividad`

### Armado detallado

Tablas principales:

- `clients.detailed_assembly`
- `clients.weekly_detailed_assembly`

Catálogos consultados:

- `public.cliente`
- `public.actividad`

## 3. Tecnologías utilizadas en el frontend

El frontend está desarrollado con **Nuxt 3** y **Vue 3**.

Tecnologías principales:

- **Nuxt**: `^3.13.1`.
- **Vue**: `^3.5.39`.
- **Vue Router**: `^4.3.2`.
- **TypeScript**: usado en composables y páginas `.vue`.
- **Nitro**: `^2.13.4`, configurado con preset `node-server`.
- **PrimeVue**: `^3.52.0`.
- **nuxt-primevue**: `^3.0.0`.
- **PrimeIcons**: `^7.0.0`.
- **Tailwind CSS**: `^3.4.4`.
- **PostCSS** y **Autoprefixer**.

Los submódulos usan componentes compartidos del proyecto para:

- Calendario de selección de año.
- Selector de semana.
- Tablas con filtros.
- Panel de pestañas.
- Diálogos de confirmación.

### Archivos frontend principales

Programación Detallada:

- `pages/objetivos/programacion-detallada.vue`
- `pages/objetivos/programacion-detallada-table.vue`
- `composables/objetivos/useScheduledDetailApi.ts`
- `composables/objetivos/ScheduledDetailData.ts`

Armado detallado:

- `pages/objetivos/armado-detallado.vue`
- `pages/objetivos/armado-detallado-table.vue`
- `composables/objetivos/useDetailedAssemblyApi.ts`
- `composables/objetivos/DetailedAssemblyData.ts`

## 4. Librerías utilizadas para leer o generar Excel

### Backend

La lectura de archivos Excel se realiza en el backend con:

```text
phpoffice/phpspreadsheet ^5.9
```

Ambos controladores utilizan:

```php
PhpOffice\PhpSpreadsheet\IOFactory
```

Uso principal:

- Detectar el tipo de archivo.
- Abrir archivos `.xlsx` o `.xls`.
- Listar hojas del archivo.
- Cargar únicamente la hoja requerida.
- Leer los datos de la hoja en modo de solo datos.
- Convertir las filas del Excel en arreglos para validación.

### Programación Detallada

El backend lee la hoja:

```text
Detalle Semana
```

Columnas requeridas:

- `Nombre Centro`
- `APO:Producto`
- `Total Semana`

### Armado detallado

El backend lee la hoja:

```text
Hoja5
```

Columnas requeridas:

- `Nombre 1`
- `Material`
- `Texto breve de material`
- `Total`

### Frontend

El frontend no lee el contenido del Excel para estos dos submódulos. Su función es:

- Permitir seleccionar el archivo.
- Validar visualmente extensiones mediante `accept=".xlsx,.xls"`.
- Enviar el archivo al backend usando `FormData`.

El proyecto frontend tiene instalada la librería:

```text
xlsx ^0.18.5
```

Sin embargo, en estos dos submódulos el procesamiento real del Excel se realiza en el backend con PhpSpreadsheet.

No se genera Excel desde estos submódulos en el flujo actual.

## 5. APIs consumidas

Los submódulos no consumen APIs externas de terceros para su funcionamiento principal.

El frontend consume la API interna del backend `IENM_ADMIN`, usando la URL base configurada en:

```ts
runtimeConfig.public.apiBackendCliente
```

Esta variable se alimenta desde:

```text
GLOBAL_URL_SERVER
```

### Endpoints de Programación Detallada

- `POST /api/scheduled-detail/preview`
- `POST /api/scheduled-detail/store`
- `GET /api/scheduled-detail`

### Endpoints de Armado detallado

- `POST /api/detailed-assembly/preview`
- `POST /api/detailed-assembly/store`
- `GET /api/detailed-assembly`

### Tipo de comunicación

- El frontend usa `fetch`.
- La previsualización usa `multipart/form-data` mediante `FormData`.
- El guardado usa JSON.
- La consulta usa solicitudes `GET`.

### Dependencias internas consultadas por backend

El backend no llama a servicios externos para validar los archivos. La validación se hace contra la base de datos local, principalmente con:

- `public.cliente`
- `public.actividad`

## Resumen técnico

| Elemento | Tecnología |
| --- | --- |
| Backend | Laravel 11.36.1 |
| PHP | 8.2.12 |
| Base de datos | PostgreSQL |
| Driver Laravel | `pgsql` |
| Frontend | Nuxt 3 + Vue 3 |
| UI | PrimeVue + Tailwind CSS |
| Lectura Excel | PhpSpreadsheet |
| Comunicación frontend/backend | `fetch` |
| APIs externas de terceros | No aplica para estos submódulos |
