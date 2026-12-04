<?php

namespace App\Http\Controllers\Api\Siaw;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siaw\SiawComandos\EjecutarRequest;
use App\Http\Requests\Siaw\SiawComandos\SincronizarRequest;
use App\Http\Requests\Siaw\SiawComandos\StoreRequest;
use App\Http\Requests\Siaw\SiawComandos\UpdateRequest;
use App\Http\Resources\Siaw\SiawComandoEjecucionesResource;
use App\Http\Resources\Siaw\SiawComandosResource;
use App\Http\Traits\HandlesIndexResponse;
use App\Models\dbsiaw\SiawComandos;
use App\Services\Siaw\SiawComandosService;
use Essa\APIToolKit\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Sistema - Comandos")
 */
class SiawComandosController extends Controller
{
    use ApiResponse, HandlesIndexResponse;

    public function __construct(private readonly SiawComandosService $service) {}

    /**
     * @OA\Get(path="/api/siaw_comandos", tags={"Sistema - Comandos"}, summary="Listar comandos mapeados",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Lista", @OA\JsonContent(ref="#/components/schemas/SiawComandosSchema")))
     */
    public function index(Request $request): JsonResponse
    {
        $data = $this->service->index($request->boolean('paginate'));

        return $this->responseIndex($data, SiawComandosResource::class, $request->boolean('paginate'), 'Registros obtenidos correctamente');
    }

    public function show(SiawComandos $siaw_comando): JsonResponse
    {
        return $this->responseSuccess('Registro encontrado', new SiawComandosResource($this->service->show($siaw_comando)));
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $model = $this->service->store($request->validated());

        return $this->responseCreated('Registro creado correctamente', new SiawComandosResource($model));
    }

    public function update(UpdateRequest $request, SiawComandos $siaw_comando): JsonResponse
    {
        $model = $this->service->update($siaw_comando, $request->validated());

        return $this->responseSuccess('Registro actualizado correctamente', new SiawComandosResource($model));
    }

    public function destroy(SiawComandos $siaw_comando): JsonResponse
    {
        return $this->responseSuccess('Registro eliminado correctamente', new SiawComandosResource($this->service->destroy($siaw_comando)));
    }

    /**
     * @OA\Post(path="/api/siaw_comandos/sincronizar", tags={"Sistema - Comandos"},
     *     summary="Mapear los comandos de Artisan (los nuevos nacen deshabilitados)",
     *     description="Requiere can_sync_comandos.", security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Resumen: creados, actualizados, huerfanos, total"))
     */
    public function sincronizar(SincronizarRequest $request): JsonResponse
    {
        return $this->responseSuccess('Comandos sincronizados correctamente', $this->service->sincronizar($request->boolean('incluir_framework')));
    }

    /**
     * @OA\Post(path="/api/siaw_comandos/{id}/ejecutar", tags={"Sistema - Comandos"},
     *     summary="Ejecutar un comando habilitado", description="Requiere can_execute_comandos. Queda registrado en el historial.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(@OA\JsonContent(
     *         @OA\Property(property="confirmado", type="boolean"),
     *         @OA\Property(property="argumentos", type="object"),
     *         @OA\Property(property="opciones", type="object"))),
     *     @OA\Response(response=200, description="Ejecución", @OA\JsonContent(ref="#/components/schemas/SiawComandoEjecucionesSchema")))
     */
    public function ejecutar(EjecutarRequest $request, SiawComandos $siaw_comando): JsonResponse
    {
        $ejecucion = $this->service->ejecutar($siaw_comando, $request->validated());

        return $this->responseSuccess('Comando ejecutado: ' . $ejecucion->estado, new SiawComandoEjecucionesResource($ejecucion));
    }
}
