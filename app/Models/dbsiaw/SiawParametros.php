<?php

namespace App\Models\dbsiaw;

use App\Filters\Siaw\SiawParametrosFilters;
use App\Models\dblcs\LcsCatalogoDet;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiawParametros extends Model
{
    use SoftDeletes, Filterable;

    protected string $default_filters = SiawParametrosFilters::class;

    protected $connection  = 'dbsiaw';
    protected $table       = 'siaw_parametros';

    protected $primaryKey  = 'id';
    public    $incrementing = false;
    protected $keyType     = 'string';

    protected $fillable = [
        'id',
        'sistema_id',
        'codigo',
        'descripcion',
        'valor',
        'tipodato_id',
        'activo',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /**
     * Valor de un parámetro del sistema (o global) ya convertido a su tipo de dato:
     * int, decimal → float, boolean, json → array; time/date/datetime/string quedan como texto ('H:i:s', 'Y-m-d'…).
     * Si el parámetro no existe o está inactivo devuelve `$default`. Prefiere el del sistema sobre el global.
     */
    public static function valorDe(string $codigo, mixed $default = null, ?string $sistema = null): mixed
    {
        $sistemaPkid = $sistema ? SiawSistemas::where('codigo', $sistema)->value('pkid') : null;

        $p = static::with('lcs_catalogo_det')->where('codigo', $codigo)->where('activo', true)
            ->where(fn ($q) => $q->where('sistema_id', $sistemaPkid)->orWhereNull('sistema_id'))
            ->orderByRaw('sistema_id is null')->first();

        if (!$p || $p->valor === null || $p->valor === '') {
            return $default;
        }

        return match ($p->lcs_catalogo_det?->codigo) {
            'int'     => (int) $p->valor,
            'decimal' => (float) $p->valor,
            'boolean' => filter_var($p->valor, FILTER_VALIDATE_BOOLEAN),
            'json'    => json_decode($p->valor, true),
            'time'    => strlen($p->valor) === 5 ? $p->valor . ':00' : $p->valor,
            default   => $p->valor,
        };
    }

    public function siaw_sistemas(): BelongsTo
    {
        return $this->belongsTo(SiawSistemas::class, 'sistema_id', 'pkid');
    }

    public function lcs_catalogo_det(): BelongsTo
    {
        return $this->belongsTo(LcsCatalogoDet::class, 'tipodato_id', 'pkid');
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
