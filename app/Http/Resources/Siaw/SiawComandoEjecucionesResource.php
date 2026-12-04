<?php

namespace App\Http\Resources\Siaw;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="SiawComandoEjecucionesSchema",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="comando", type="object"),
 *     @OA\Property(property="parametros", type="object", nullable=true),
 *     @OA\Property(property="estado", type="string", enum={"ejecutando","exitoso","fallido"}),
 *     @OA\Property(property="exit_code", type="integer", nullable=true),
 *     @OA\Property(property="salida", type="string", nullable=true),
 *     @OA\Property(property="iniciado_en", type="string", format="date-time"),
 *     @OA\Property(property="finalizado_en", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="duracion_ms", type="integer", nullable=true)
 * )
 */
class SiawComandoEjecucionesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'comando'       => $this->whenLoaded('comando', fn() => $this->comando ? ['id' => $this->comando->id, 'signature' => $this->comando->signature, 'nombre' => $this->comando->nombre] : null),
            'parametros'    => $this->parametros ?? [],
            'estado'        => $this->estado,
            'exit_code'     => $this->exit_code,
            'salida'        => $this->salida,
            'iniciado_en'   => $this->iniciado_en?->format('Y-m-d H:i:s'),
            'finalizado_en' => $this->finalizado_en?->format('Y-m-d H:i:s'),
            'duracion_ms'   => $this->duracion_ms,
            'created_by_id' => $this->whenLoaded('created_by', fn() => $this->created_by ? new SiawUsuarioRelationResource($this->created_by) : null),
            'created_at'    => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
