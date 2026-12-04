<?php

namespace App\Models\dbsiaw;

use App\Filters\Siaw\SiawComandosFilters;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiawComandos extends Model
{
    use SoftDeletes, Filterable;

    protected $connection   = 'dbsiaw';
    protected $table        = 'siaw_comandos';
    protected $primaryKey   = 'id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    protected string $default_filters = SiawComandosFilters::class;

    protected $fillable = [
        'id',
        'sistema_id',
        'signature',
        'nombre',
        'descripcion',
        'categoria',
        'argumentos',
        'opciones',
        'habilitado',
        'requiere_confirmacion',
        'es_peligroso',
        'activo',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $casts = [
        'argumentos'            => 'array',
        'opciones'              => 'array',
        'habilitado'            => 'boolean',
        'requiere_confirmacion' => 'boolean',
        'es_peligroso'          => 'boolean',
        'activo'                => 'boolean',
    ];

    public function sistema()
    {
        return $this->belongsTo(SiawSistemas::class, 'sistema_id', 'pkid');
    }

    public function ejecuciones()
    {
        return $this->hasMany(SiawComandoEjecuciones::class, 'comando_id', 'pkid');
    }

    public function created_by()
    {
        return $this->belongsTo(SiawUsuarios::class, 'created_by_id', 'pkid');
    }
    public function updated_by()
    {
        return $this->belongsTo(SiawUsuarios::class, 'updated_by_id', 'pkid');
    }
    public function deleted_by()
    {
        return $this->belongsTo(SiawUsuarios::class, 'deleted_by_id', 'pkid');
    }
}
