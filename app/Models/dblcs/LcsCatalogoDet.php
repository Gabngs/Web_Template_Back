<?php

namespace App\Models\dblcs;

use App\Models\dbsiaw\SiawUsuarios;
use App\Filters\Lcs\LcsCatalogoDetFilters;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class LcsCatalogoDet extends Model
{
    use SoftDeletes, Filterable;

    protected string $default_filters = LcsCatalogoDetFilters::class;

    protected $connection   = 'dblcs';
    protected $table        = 'lcs_catalogo_det';
    protected $primaryKey   = 'id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    protected $fillable = [
        'id',
        'catalogo_id',
        'codigo',
        'abreviatura',
        'nombre',
        'descripcion',
        'valor_numerico',
        'valor_texto',
        'activo',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $casts = [
        'valor_numerico' => 'decimal:6',
        'activo' => 'boolean',
    ];

    /**
     * pkid de un valor por (código de catálogo, código de valor). El catálogo no expone
     * constantes de pkid (estándar): la lógica consulta por código. Cache en memoria por request.
     */
    public static function pkidDe(string $catalogoCodigo, string $codigo): ?int
    {
        static $cache = [];
        $key = "{$catalogoCodigo}:{$codigo}";

        return $cache[$key] ??= static::query()
            ->where('codigo', $codigo)
            ->whereIn('catalogo_id', LcsCatalogo::where('codigo', $catalogoCodigo)->select('pkid'))
            ->value('pkid');
    }

    /** Regla `exists` de un UUID que debe pertenecer a un catálogo concreto (y estar vivo). */
    public static function reglaExists(string $catalogoCodigo): Exists
    {
        return Rule::exists('dblcs.lcs_catalogo_det', 'id')
            ->where(fn ($q) => $q->whereNull('deleted_at')
                ->whereIn('catalogo_id', DB::connection('dblcs')->table('lcs_catalogo')->where('codigo', $catalogoCodigo)->select('pkid')));
    }

    public function lcs_catalogo(): BelongsTo
    {
        return $this->belongsTo(LcsCatalogo::class, 'catalogo_id', 'pkid');
    }

    public function created_by(): BelongsTo
    {
        return $this->belongsTo(SiawUsuarios::class, 'created_by_id', 'pkid');
    }

    public function updated_by(): BelongsTo
    {
        return $this->belongsTo(SiawUsuarios::class, 'updated_by_id', 'pkid');
    }

    public function deleted_by(): BelongsTo
    {
        return $this->belongsTo(SiawUsuarios::class, 'deleted_by_id', 'pkid');
    }
}
