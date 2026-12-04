<?php

namespace App\Filters\Siaw;

use App\Models\dbsiaw\SiawComandos;
use Essa\APIToolKit\Filters\QueryFilters;

class SiawComandoEjecucionesFilters extends QueryFilters
{
    protected array $allowedFilters  = ['estado'];
    protected array $allowedSorts    = ['iniciado_en', 'created_at'];
    protected array $allowedIncludes = [];
    protected array $columnSearch    = [];

    /** ?comando_id={uuid} → resuelve a pkid. */
    public function comando_id($value)
    {
        if ($value === null || $value === '') {
            return $this->builder;
        }

        $pkid = SiawComandos::where('id', $value)->value('pkid');

        return $this->builder->where('comando_id', $pkid ?? 0);
    }
}
