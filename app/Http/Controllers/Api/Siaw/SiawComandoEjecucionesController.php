<?php

namespace App\Http\Controllers\Api\Siaw;

use App\Http\Controllers\Controller;
use App\Http\Resources\Siaw\SiawComandoEjecucionesResource;
use App\Http\Traits\HandlesIndexResponse;
use App\Models\dbsiaw\SiawComandoEjecuciones;
use App\Services\Siaw\SiawComandoEjecucionesService;
use Essa\APIToolKit\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Sistema - Comandos")
 */
class SiawComandoEjecucionesController extends Controller
{
    use ApiResponse, HandlesIndexResponse;

    public function __construct(private readonly SiawComandoEjecucionesService $service) {}

    /**
     * @OA\Get(path="/api/siaw_comando_ejecuciones", tags={"Sistema - Comandos"},
     *     summary="Historial de ejecuciones (filtros: comando_id, estado)", security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Lista", @OA\JsonContent(ref="#/components/schemas/SiawComandoEjecucionesSchema")))
     */
    public function index(Request $request): JsonResponse
    {
        $data = $this->service->index($request->boolean('paginate'));

        return $this->responseIndex($data, SiawComandoEjecucionesResource::class, $request->boolean('paginate'), 'Registros obtenidos correctamente');
    }

    public function show(SiawComandoEjecuciones $siaw_comando_ejecucione): JsonResponse
    {
        return $this->responseSuccess('Registro encontrado', new SiawComandoEjecucionesResource($this->service->show($siaw_comando_ejecucione)));
    }
}
