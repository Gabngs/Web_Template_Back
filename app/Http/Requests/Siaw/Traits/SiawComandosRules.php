<?php

namespace App\Http\Requests\Siaw\Traits;

trait SiawComandosRules
{
    protected function fieldRules(): array
    {
        return [
            'sistema_id'            => ['nullable', 'string', 'exists:dbsiaw.siaw_sistemas,id'],
            'signature'             => ['string', 'max:120', 'regex:/^[a-z0-9][a-z0-9:_\-.]*$/i', 'unique:dbsiaw.siaw_comandos,signature'],
            'nombre'                => ['string', 'max:120'],
            'descripcion'           => ['nullable', 'string', 'max:500'],
            'categoria'             => ['nullable', 'string', 'max:60'],
            'habilitado'            => ['boolean'],
            'requiere_confirmacion' => ['boolean'],
            'es_peligroso'          => ['boolean'],
            'activo'                => ['boolean'],
        ];
    }
}
