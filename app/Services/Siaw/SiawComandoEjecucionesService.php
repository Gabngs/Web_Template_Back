<?php

namespace App\Services\Siaw;

use App\Models\dbsiaw\SiawComandoEjecuciones;
use App\Services\AbstractModuleService;
use App\Services\CrudService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Historial de ejecuciones: solo lectura por la API (las filas las crea
 * SiawComandosService::ejecutar y no se editan ni se borran).
 */
class SiawComandoEjecucionesService extends AbstractModuleService
{
    const RELATIONS = ['comando', 'created_by'];

    public function __construct(protected CrudService $crud) {}

    public function index(bool $paginate = false): mixed
    {
        $query = SiawComandoEjecuciones::useFilters()->with(self::RELATIONS)->orderByDesc('iniciado_en');

        return $paginate ? $query->dynamicPaginate() : $query->get();
    }

    public function show(Model $model): SiawComandoEjecuciones
    {
        return $model->load(self::RELATIONS);
    }

    public function store(array $data): Model
    {
        throw $this->soloLectura();
    }

    public function update(Model $model, array $data): Model
    {
        throw $this->soloLectura();
    }

    public function destroy(Model $model): Model
    {
        throw $this->soloLectura();
    }

    private function soloLectura(): ValidationException
    {
        return ValidationException::withMessages(['ejecucion' => ['El historial de ejecuciones es de solo lectura.']]);
    }
}
