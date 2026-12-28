<?php

namespace App\Http\Controllers;

use App\Models\Groot\Programacion;
use App\Models\Groot\ProgramaActividad;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrdenProduccionController extends Controller
{
    private const OP_FIELDS = [
        'OP',
        'NOMBRE REFERENCIA',
        'CODIGO REFERENCIA',
        'UNIDADES TEORICAS',
        'FECHA COMPROMISO',
        'FACTOR',
        'AREA',
    ];

    /**
     * Validate uploaded OP rows and enrich their activities without persisting data.
     */
    public function preview(Request $request): JsonResponse
    {
        $input = $request->validate([
            'datos' => ['required', 'array', 'min:1'],
            'datos.*' => ['required', 'array'],
            'cliente_id' => ['required', 'integer'],
            'nombre_usuario' => ['required', 'string', 'max:255'],
        ]);

        $clientId = (int) $input['cliente_id'];
        $connection = (new Programacion())->getConnection();
        $rows = [];
        $rowsToPreview = [];
        $opOccurrences = [];
        $areasByNormalizedName = [];

        foreach ($input['datos'] as $originalRow) {
            $row = $this->normalizeRow($originalRow);
            $excelRow = filter_var(
                $row['_FILA_EXCEL'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) ?: null;
            unset($row['_FILA_EXCEL']);

            $position = count($rowsToPreview) + 1;
            $op = $this->stringValue($this->fieldValue($row, 'OP'));
            $rowsToPreview[] = compact('row', 'op', 'position', 'excelRow');

            if ($op !== '') {
                $opOccurrences[$op][] = ['position' => $position, 'excel_row' => $excelRow];
            }
        }

        $areas = $connection->table('public.area')
            ->select(['area_id', 'nombre_area'])
            ->where('cliente_id', $clientId)
            ->whereNull('deleted_at')
            ->orderBy('area_id')
            ->get();

        foreach ($areas as $availableArea) {
            $areaKey = $this->normalizeAreaName((string) $availableArea->nombre_area);

            if ($areaKey !== '' && ! array_key_exists($areaKey, $areasByNormalizedName)) {
                $areasByNormalizedName[$areaKey] = $availableArea;
            }
        }

        foreach ($rowsToPreview as $preparedRow) {
            $row = $preparedRow['row'];
            $op = $preparedRow['op'];
            $areaName = $this->stringValue($this->fieldValue($row, 'AREA'));
            $referenceCode = $this->stringValue($this->fieldValue($row, 'CODIGO REFERENCIA'));
            $referenceName = $this->stringValue($this->fieldValue($row, 'NOMBRE REFERENCIA'));

            $existingOp = $op === ''
                ? null
                : Programacion::query()
                    ->where('programacion_id', $op)
                    ->exists();

            $area = $areaName === ''
                ? null
                : ($areasByNormalizedName[$this->normalizeAreaName($areaName)] ?? null);

            $reference = null;

            if ($referenceCode !== '' || $referenceName !== '') {
                $referenceQuery = $connection->table('public.referencia')
                    ->select(['referencia_id', 'cod_referencia', 'desc_referencia', 'unid_empaque'])
                    ->where('cliente_id', $clientId)
                    ->whereNull('deleted_at')
                    ->where(function ($query) use ($referenceCode, $referenceName): void {
                        if ($referenceCode !== '') {
                            $query->where('cod_referencia', $referenceCode);
                        }

                        if ($referenceName !== '') {
                            if ($referenceCode !== '') {
                                $query->orWhere('desc_referencia', $referenceName);
                            } else {
                                $query->where('desc_referencia', $referenceName);
                            }
                        }
                    });

                if ($referenceCode !== '') {
                    $referenceQuery->orderByRaw(
                        'CASE WHEN cod_referencia = ? THEN 0 ELSE 1 END',
                        [$referenceCode]
                    );
                }

                $reference = $referenceQuery->orderBy('referencia_id')->first();
            }

            $activityResults = [];
            $activityWarnings = [];

            foreach ($this->activitySkus($row) as $sku) {
                $activities = $connection->table('public.actividad as a')
                    ->leftJoin('public.turno as t', 't.turno_id', '=', 'a.turno_id')
                    ->leftJoin('public.servicio as s', 's.servicio_id', '=', 'a.servicio_id')
                    ->select([
                        'a.actividad_id as id',
                        'a.nombre as actividad',
                        't.descripcion_turno as turno',
                        's.descripcion as servicio',
                        'a.personas as numero_personas',
                        'a.estandar as estandar',
                        'a.tarifa as tarifa',
                        'a.codigo_cobro as codigo_cobro',
                        'a.codigo_cobro as sku',
                    ])
                    ->where('a.codigo_cobro', $sku)
                    ->where('a.cliente_id', $clientId)
                    ->where('t.descripcion_turno', 'D')
                    ->whereNull('t.deleted_at')
                    ->whereNull('a.deleted_at')
                    ->orderBy('a.actividad_id')
                    ->get();

                if ($activities->isEmpty()) {
                    $activityWarnings[] = "No existe una actividad con SKU {$sku} para este cliente.";
                    $activityResults[] = [
                        'sku' => $sku,
                        'existe' => false,
                        'actividades' => [],
                        'aviso' => end($activityWarnings),
                    ];
                    continue;
                }

                $activityResults[] = [
                    'sku' => $sku,
                    'existe' => true,
                    'actividades' => $activities->all(),
                    'aviso' => null,
                ];
            }

            $warnings = [];

            if ($op === '') {
                $warnings[] = 'La OP está vacía.';
            } elseif ($existingOp) {
                $warnings[] = "La OP {$op} ya existe en programación.";
            }

            $occurrences = $opOccurrences[$op] ?? [];

            if (count($occurrences) > 1) {
                $excelRows = array_column($occurrences, 'excel_row');
                $hasExcelRows = ! in_array(null, $excelRows, true);
                $locations = $hasExcelRows ? $excelRows : array_column($occurrences, 'position');
                $locationLabel = $hasExcelRows ? 'filas' : 'registros';
                $formattedLocations = $this->formatLocations($locations);
                $warnings[] = "La OP {$op} está repetida en el archivo ({$locationLabel} {$formattedLocations}).";
            }

            if ($areaName === '') {
                $warnings[] = 'El área está vacía.';
            } elseif ($area === null) {
                $warnings[] = "No existe el área {$areaName} para este cliente.";
            }

            if (! $this->isValidCommitmentDate($this->fieldValue($row, 'FECHA COMPROMISO'))) {
                $warnings[] = 'La FECHA COMPROMISO debe tener formato DD/MM/AAAA y ser una fecha válida.';
            }

            foreach (['UNIDADES TEORICAS', 'FACTOR'] as $numericField) {
                if (! $this->isNumericValue($this->fieldValue($row, $numericField))) {
                    $warnings[] = "El campo {$numericField} solo admite números.";
                }
            }

            $warnings = array_merge($warnings, $activityWarnings);

            $row['_validacion'] = [
                'fila' => $preparedRow['excelRow'] ?? $preparedRow['position'],
                'op' => [
                    'existe' => (bool) $existingOp,
                    'disponible' => $op !== '' && ! $existingOp,
                ],
                'area' => [
                    'existe' => $area !== null,
                    'id' => $area?->area_id,
                ],
                'referencia' => [
                    'existe' => $reference !== null,
                    'id' => $reference?->referencia_id,
                    'descripcion' => $reference?->desc_referencia,
                    'unidad_empaque' => $reference?->unid_empaque,
                ],
                'actividades' => $activityResults,
                'avisos' => $warnings,
                // Missing references are exposed as state, but intentionally add no warning yet.
                'correcta' => $warnings === [] && $reference !== null,
            ];

            $row['_actividades_detalle'] = array_reduce(
                $activityResults,
                static fn (array $details, array $result): array => array_merge(
                    $details,
                    $result['actividades']
                ),
                []
            );

            $rows[] = $row;
        }

        $allRowsAreValid = collect($rows)->every(
            static fn (array $row) => $row['_validacion']['correcta']
        );
        $hasWarnings = collect($rows)->contains(
            static fn (array $row) => $row['_validacion']['avisos'] !== []
        );

        return response()->json([
            'success' => true,
            'message' => $allRowsAreValid
                ? 'La previsualización está lista; todas las validaciones están correctas.'
                : ($hasWarnings
                    ? 'La previsualización se completó; revisa los avisos de cada OP.'
                    : 'La previsualización se completó.'),
            'data' => [
                'cliente_id' => $clientId,
                'nombre_usuario' => $input['nombre_usuario'],
                'todo_correcto' => $allRowsAreValid,
                'ops' => $rows,
            ],
        ]);
    }

    /** Persist a previously previewed batch of production orders and their activities. */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'ops' => ['required', 'array', 'min:1'],
            'ops.*' => ['required', 'array'],
            'cliente_id' => ['required', 'integer', 'min:1'],
            'nombre_usuario' => ['required', 'string', 'max:255'],
        ]);

        $clientId = (int) $input['cliente_id'];
        $username = trim($input['nombre_usuario']);
        $connection = (new Programacion())->getConnection();
        $savedOrders = [];

        try {
            $connection->transaction(function () use ($input, $clientId, $username, $connection, &$savedOrders): void {
                $seenOrders = [];

                foreach ($input['ops'] as $index => $row) {
                    $row = $this->normalizeRow($row);
                    $op = $this->stringValue($this->fieldValue($row, 'OP'));
                    $rowNumber = $row['_VALIDACION']['fila'] ?? ($index + 1);
                    $warnings = $row['_VALIDACION']['avisos'] ?? [];

                    if ($op === '') {
                        throw new \DomainException("La OP de la fila {$rowNumber} está vacía.");
                    }

                    if (isset($seenOrders[$op])) {
                        throw new \DomainException("La OP {$op} está repetida en los datos enviados.");
                    }
                    $seenOrders[$op] = true;

                    if (! is_array($warnings) || $warnings !== []) {
                        throw new \DomainException("La OP {$op} tiene avisos pendientes y no puede guardarse.");
                    }

                    if (Programacion::query()->where('programacion_id', $op)->exists()) {
                        throw new \DomainException("La OP {$op} ya existe en programación.");
                    }

                    $areaName = $this->stringValue($this->fieldValue($row, 'AREA'));
                    $area = $areaName === '' ? null : $connection->table('public.area')
                        ->select(['area_id', 'nombre_area'])
                        ->where('cliente_id', $clientId)
                        ->whereNull('deleted_at')
                        ->get()
                        ->first(fn ($candidate) => $this->normalizeAreaName((string) $candidate->nombre_area)
                            === $this->normalizeAreaName($areaName));

                    if ($area === null) {
                        throw new \DomainException("No existe el área {$areaName} para este cliente.");
                    }

                    $referenceCode = $this->stringValue($this->fieldValue($row, 'CODIGO REFERENCIA'));
                    $reference = $referenceCode === '' ? null : $connection->table('public.referencia')
                        ->select(['referencia_id', 'cod_referencia', 'desc_referencia', 'unid_empaque'])
                        ->where('cod_referencia', $referenceCode)
                        ->where('cliente_id', $clientId)
                        ->whereNull('deleted_at')
                        ->first();

                    $commitmentValue = $this->fieldValue($row, 'FECHA COMPROMISO');
                    if (! $this->isValidCommitmentDate($commitmentValue)) {
                        throw new \DomainException("La FECHA COMPROMISO de la OP {$op} no es válida.");
                    }
                    $commitmentDate = Carbon::createFromFormat('!d/m/Y', $this->stringValue($commitmentValue));

                    $unitsValue = $this->fieldValue($row, 'UNIDADES TEORICAS');
                    $factorValue = $this->fieldValue($row, 'FACTOR');
                    if (! $this->isNumericValue($unitsValue) || ! $this->isNumericValue($factorValue)) {
                        throw new \DomainException("UNIDADES TEORICAS y FACTOR deben ser numéricos para la OP {$op}.");
                    }

                    $unitCount = $this->databaseNumericValue($unitsValue);
                    $factor = $this->databaseNumericValue($factorValue);
                    $now = Carbon::now();

                    $programacion = Programacion::query()->create([
                        'programacion_id' => $op,
                        'unidad_teorica' => $unitCount,
                        'unidad_empaque' => $reference?->unid_empaque ?? 1,
                        'porcent_cumplimiento' => 0,
                        'fecha_inicio' => $now->toDateString(),
                        'hora_inicio' => $now->format('H:i:s'),
                        'fecha_fin' => '1900-01-01',
                        'hora_fin' => '00:00:00',
                        'porcentaje_remision' => 0,
                        'fecha_comprom' => $commitmentDate->toDateString(),
                        'referencia' => $reference?->desc_referencia
                            ?? $this->stringValue($this->fieldValue($row, 'NOMBRE REFERENCIA')),
                        'codigo_referencia' => $referenceCode,
                        'area_id' => $area->area_id,
                        'referencia_id' => $reference?->referencia_id,
                        'causa_id' => null,
                        'observacion' => null,
                        'usuario' => $username,
                        'activo' => 's',
                    ]);

                    $activityDetails = $row['_ACTIVIDADES_DETALLE'] ?? [];
                    if (! is_array($activityDetails)) {
                        throw new \DomainException("El detalle de actividades de la OP {$op} no tiene un formato válido.");
                    }

                    $expectedActivitySkus = $this->activitySkus($row);
                    $detailActivitySkus = array_values(array_unique(array_filter(array_map(
                        static fn ($detail) => is_array($detail) ? trim((string) ($detail['sku'] ?? '')) : '',
                        $activityDetails
                    ))));
                    sort($expectedActivitySkus);
                    sort($detailActivitySkus);

                    if ($expectedActivitySkus !== $detailActivitySkus) {
                        throw new \DomainException("El detalle de actividades de la OP {$op} no coincide con los SKU de la plantilla.");
                    }

                    $registeredActivityIds = [];
                    foreach ($activityDetails as $activityDetail) {
                        if (! is_array($activityDetail)) {
                            throw new \DomainException("Hay una actividad inválida en la OP {$op}.");
                        }

                        $fullActivityId = $this->stringValue($activityDetail['id'] ?? null);
                        $sku = $this->stringValue($activityDetail['sku'] ?? null);
                        if (! preg_match('/^(\d+)#([^#]+)$/', $fullActivityId, $activityIdParts) || $sku === '') {
                            throw new \DomainException("Hay una actividad sin ID válido en la OP {$op}.");
                        }

                        $baseActivityId = $activityIdParts[1];
                        $activeDiurnalActivity = $connection->table('public.actividad as a')
                            ->join('public.turno as t', 't.turno_id', '=', 'a.turno_id')
                            ->where('a.actividad_id', $fullActivityId)
                            ->where('a.codigo_cobro', $sku)
                            ->where('a.cliente_id', $clientId)
                            ->where('t.descripcion_turno', 'D')
                            ->whereNull('a.deleted_at')
                            ->exists();

                        if (! $activeDiurnalActivity) {
                            throw new \DomainException("La actividad con SKU {$sku} de la OP {$op} ya no está disponible para este cliente.");
                        }

                        $turnActivityIds = $connection->table('public.actividad')
                            ->where('actividad_id', 'like', $baseActivityId.'#%')
                            ->where('cliente_id', $clientId)
                            ->whereNull('deleted_at')
                            ->orderBy('actividad_id')
                            ->pluck('actividad_id');

                        if ($turnActivityIds->isEmpty()) {
                            throw new \DomainException("No se encontraron turnos activos para la actividad {$baseActivityId} de la OP {$op}.");
                        }

                        foreach ($turnActivityIds as $turnActivityId) {
                            if (isset($registeredActivityIds[$turnActivityId])) {
                                continue;
                            }
                            $registeredActivityIds[$turnActivityId] = true;

                            ProgramaActividad::query()->create([
                                'actividad_id' => $turnActivityId,
                                'programacion_id' => $programacion->programacion_id,
                                'no_unidades' => 0,
                                'hora_hombre' => 0,
                                'porcentaje_cumplimiento' => 0,
                                'factor' => $factor,
                                'activo' => 's',
                                'usuario' => $username,
                            ]);
                        }
                    }

                    $savedOrders[] = [
                        'OP' => $programacion->programacion_id,
                        'actividades_registradas' => count($registeredActivityIds),
                    ];
                }
            });
        } catch (\DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible guardar el lote. No se guardó ninguna OP; verifica que las órdenes no existan y vuelve a intentarlo.',
            ], 409);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al guardar las órdenes. La transacción fue cancelada y no se guardó el lote.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Las órdenes de producción y sus actividades se guardaron correctamente.',
            'data' => ['ops' => $savedOrders],
        ]);
    }

    private function normalizeRow(array $row): array
    {
        if (array_is_list($row)) {
            $normalized = [];

            foreach (self::OP_FIELDS as $index => $field) {
                $normalized[$this->normalizeHeader($field)] = $row[$index] ?? null;
            }

            $normalized['ACTIVIDADES'] = array_slice($row, count(self::OP_FIELDS));

            return $normalized;
        }

        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[$this->normalizeHeader((string) $key)] = $value;
        }

        return $normalized;
    }

    private function normalizeHeader(string $header): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $header) ?? $header));
    }

    private function fieldValue(array $row, string $field): mixed
    {
        return $row[$this->normalizeHeader($field)] ?? null;
    }

    private function formatLocations(array $locations): string
    {
        $last = array_pop($locations);

        return implode(', ', $locations).' y '.$last;
    }

    private function normalizeAreaName(string $areaName): string
    {
        $withoutZeroWidthSpaces = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $areaName) ?? $areaName;
        $normalizedWhitespace = preg_replace('/[\p{Z}\s]+/u', ' ', $withoutZeroWidthSpaces)
            ?? $withoutZeroWidthSpaces;
        $asciiName = Str::ascii($normalizedWhitespace);
        $normalizedName = preg_replace('/\s+/', ' ', $asciiName) ?? $asciiName;

        return mb_strtolower(trim($normalizedName));
    }

    private function isValidCommitmentDate(mixed $value): bool
    {
        $date = $this->stringValue($value);

        if (! preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/D', $date, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3]);
    }

    private function isNumericValue(mixed $value): bool
    {
        $number = $this->stringValue($value);

        return preg_match('/^-?\d+(?:[.,]\d+)?$/D', $number) === 1;
    }

    private function activitySkus(array $normalizedRow): array
    {
        $skus = [];
        $knownFields = array_map(fn (string $field) => $this->normalizeHeader($field), self::OP_FIELDS);

        foreach ($normalizedRow as $field => $value) {
            if (str_starts_with($field, '_') || in_array($field, $knownFields, true)) {
                continue;
            }

            if ($this->normalizeHeader($field) === 'ACTIVIDADES' || is_array($value)) {
                $values = is_array($value) ? $value : [$value];
            } else {
                // Any additional Excel columns represent activity SKU cells.
                $values = [$value];
            }

            foreach ($values as $activityValue) {
                $sku = $this->stringValue($activityValue);

                if ($sku !== '') {
                    $skus[] = $sku;
                }
            }
        }

        return array_values(array_unique($skus));
    }

    private function stringValue(mixed $value): string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        return trim((string) $value);
    }

    private function databaseNumericValue(mixed $value): string
    {
        $number = $this->stringValue($value);

        return str_replace(',', '.', $number);
    }
}
