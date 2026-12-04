<?php

namespace App\Filters\Siaw;

use App\Models\dbsiaw\SiawSistemas;
use Essa\APIToolKit\Filters\QueryFilters;

class SiawComandosFilters extends QueryFilters
{
    protected array $allowedFilters  = ['activo', 'habilitado', 'es_peligroso', 'categoria', 'signature'];
    protected array $allowedSorts    = ['signature', 'nombre', 'categoria', 'created_at'];
    protected array $allowedIncludes = [];
    protected array $columnSearch    = ['signature', 'nombre', 'descripcion', 'categoria'];

    /** ?sistema_id={uuid} → resuelve a pkid. Trae los comandos de ese sistema y los generales (sin sistema). */
    public function sistema_id($value)
    {
        if ($value === null || $value === '') {
            return $this->builder;
        }

        $pkid = SiawSistemas::where('id', $value)->value('pkid');

        return $this->builder->where(fn($q) => $q->where('sistema_id', $pkid ?? 0)->orWhereNull('sistema_id'));
    }
}
