<?php

namespace App\Http\Requests\Siaw\SiawComandos;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // true = además de los comandos de App\, mapea los de Laravel y paquetes.
            'incluir_framework' => ['sometimes', 'boolean'],
        ];
    }
}
