<?php

namespace App\Models\Groot;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgramaActividad extends Model
{
    use SoftDeletes;

    protected $table = 'public.programa_actividad';

    // The table relates two records and has no single-column primary key.
    protected $primaryKey = 'programacion_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'actividad_id',
        'programacion_id',
        'no_unidades',
        'hora_hombre',
        'porcentaje_cumplimiento',
        'factor',
        'activo',
        'usuario',
        'uptaded_at',
    ];

    public function programacion()
    {
        return $this->belongsTo(
            Programacion::class,
            'programacion_id',
            'programacion_id'
        );
    }

    protected function setKeysForSaveQuery($query)
    {
        return parent::setKeysForSaveQuery($query)->where(
            'actividad_id',
            $this->getOriginal('actividad_id', $this->getAttribute('actividad_id'))
        );
    }

    protected function setKeysForSelectQuery($query)
    {
        return parent::setKeysForSelectQuery($query)->where(
            'actividad_id',
            $this->getOriginal('actividad_id', $this->getAttribute('actividad_id'))
        );
    }
}
