<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish;
use Illuminate\Validation\Rule;

class UpdateDependenteRequest extends FormRequest
{
    /**
     * Determina se o utilizador está autorizado a fazer este pedido.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara os dados para validação.
     */
    protected function prepareForValidation()
    {
        if ($this->has('nm_dependente')) {
            $this->merge(['nm_dependente' => mb_strtoupper(trim($this->nm_dependente), 'UTF-8')]);
        }
    }

    /**
     * Obtém as regras de validação que se aplicam ao pedido.
     */
    public function rules(): array
    {
        $dependenteId = $this->route('dependente')->id_dependente;
        $titularId = $this->input('id_titular', $this->route('dependente')->id_titular);

        return [
            'nm_dependente' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:/^[\p{L}\s\-()]+$/u',
                Rule::unique('tb_dependentes')
                    ->where('id_titular', $titularId)
                    ->ignore($dependenteId, 'id_dependente'),
                new NotGibberish(),
            ],
            'id_empresa' => 'sometimes|integer|exists:tb_empresas,id_empresa',
            'id_titular' => 'sometimes|integer|exists:tb_titulares,id_titular',
        ];
    }
}
