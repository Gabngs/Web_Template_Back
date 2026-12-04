<?php

namespace App\Models\dbsiaw;

use App\Filters\Siaw\SiawComandoEjecucionesFilters;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Model;

/** Historial append-only de ejecuciones de un comando (sin soft delete). */
class SiawComandoEjecuciones extends Model
{
    use Filterable;

    public const EJECUTANDO = 'ejecutando';
    public const EXITOSO    = 'exitoso';
    public const FALLIDO    = 'fallido';

    protected $connection   = 'dbsiaw';
    protected $table        = 'siaw_comando_ejecuciones';
    protected $primaryKey   = 'id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    protected string $default_filters = SiawComandoEjecucionesFilters::class;

    protected $fillable = [
        'id',
        'comando_id',
        'parametros',
        'estado',
        'exit_code',
        'salida',
        'iniciado_en',
        'finalizado_en',
        'duracion_ms',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'parametros'    => 'array',
        'exit_code'     => 'integer',
        'iniciado_en'   => 'datetime',
        'finalizado_en' => 'datetime',
        'duracion_ms'   => 'integer',
    ];

    public function comando()
    {
        return $this->belongsTo(SiawComandos::class, 'comando_id', 'pkid');
    }

    public function created_by()
    {
        return $this->belongsTo(SiawUsuarios::class, 'created_by_id', 'pkid');
    }
}
