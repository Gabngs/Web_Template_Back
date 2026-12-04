<?php

namespace App\Http\Requests\Siaw\SiawComandos;

use Illuminate\Foundation\Http\FormRequest;

/** Lo que la web puede enviar a un comando; el service descarta todo lo no declarado por el comando. */
class EjecutarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirmado'   => ['sometimes', 'boolean'],
            'argumentos'   => ['sometimes', 'array'],
            'argumentos.*' => ['nullable'],
            'opciones'     => ['sometimes', 'array'],
            'opciones.*'   => ['nullable'],
        ];
    }
}
