<?php

namespace App\Models\Groot;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Programacion extends Model
{
    use SoftDeletes;

    protected $table = 'public.programacion';

    protected $primaryKey = 'programacion_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'programacion_id',
        'unidad_teorica',
        'unidad_empaque',
        'porcent_cumplimiento',
        'fecha_inicio',
        'hora_inicio',
        'hora_fin',
        'fecha_fin',
        'porcentaje_remision',
        'usuario',
        'activo',
        'fecha_comprom',
        'referencia',
        'codigo_referencia',
        'area_id',
        'referencia_id',
        'causa_id',
        'observacion',
    ];

    public function programaActividades()
    {
        return $this->hasMany(
            ProgramaActividad::class,
            'programacion_id',
            'programacion_id'
        );
    }
}
