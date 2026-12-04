<?php

namespace App\Http\Requests\Siaw\SiawComandos;

use App\Http\Requests\Siaw\Traits\SiawComandosRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    use SiawComandosRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $fields = $this->fieldRules();

        return [
            'sistema_id'            => $fields['sistema_id'],
            'signature'             => array_merge(['required'], $fields['signature']),
            'nombre'                => array_merge(['required'], $fields['nombre']),
            'descripcion'           => $fields['descripcion'],
            'categoria'             => $fields['categoria'],
            'habilitado'            => array_merge(['sometimes'], $fields['habilitado']),
            'requiere_confirmacion' => array_merge(['sometimes'], $fields['requiere_confirmacion']),
            'es_peligroso'          => array_merge(['sometimes'], $fields['es_peligroso']),
            'activo'                => array_merge(['sometimes'], $fields['activo']),
        ];
    }
}
