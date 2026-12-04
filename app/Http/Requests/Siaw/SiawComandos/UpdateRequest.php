<?php

namespace App\Http\Requests\Siaw\SiawComandos;

use App\Http\Requests\Siaw\Traits\SiawComandosRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    use SiawComandosRules;

    public function authorize(): bool
    {
        return true;
    }

    /** signature es inmutable (estándar): es el nombre real del comando en Artisan. */
    public function rules(): array
    {
        $fields = $this->fieldRules();
        unset($fields['signature']);

        return array_map(fn($rules) => array_merge(['sometimes'], $rules), $fields);
    }
}
