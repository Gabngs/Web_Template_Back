<?php

namespace App\Http\Resources\Siaw;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="SiawComandosSchema",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="signature", type="string", example="auth:rotate-keys"),
 *     @OA\Property(property="nombre", type="string"),
 *     @OA\Property(property="descripcion", type="string", nullable=true),
 *     @OA\Property(property="categoria", type="string", nullable=true),
 *     @OA\Property(property="argumentos", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="opciones", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="habilitado", type="boolean"),
 *     @OA\Property(property="requiere_confirmacion", type="boolean"),
 *     @OA\Property(property="es_peligroso", type="boolean"),
 *     @OA\Property(property="activo", type="boolean")
 * )
 */
class SiawComandosResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'sistema'               => $this->whenLoaded('sistema', fn() => $this->sistema ? ['id' => $this->sistema->id, 'codigo' => $this->sistema->codigo, 'nombre' => $this->sistema->nombre ?? $this->sistema->descripcion] : null),
            'signature'             => $this->signature,
            'nombre'                => $this->nombre,
            'descripcion'           => $this->descripcion,
            'categoria'             => $this->categoria,
            'argumentos'            => $this->argumentos ?? [],
            'opciones'              => $this->opciones ?? [],
            'habilitado'            => (bool) $this->habilitado,
            'requiere_confirmacion' => (bool) $this->requiere_confirmacion,
            'es_peligroso'          => (bool) $this->es_peligroso,
            'activo'                => (bool) $this->activo,
            'created_by_id'         => $this->whenLoaded('created_by', fn() => $this->created_by ? new SiawUsuarioRelationResource($this->created_by) : null),
            'updated_by_id'         => $this->whenLoaded('updated_by', fn() => $this->updated_by ? new SiawUsuarioRelationResource($this->updated_by) : null),
            'created_at'            => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'            => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
