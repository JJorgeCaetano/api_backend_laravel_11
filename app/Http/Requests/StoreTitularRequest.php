<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish;
use Illuminate\Validation\Rule;

class StoreTitularRequest extends FormRequest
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
        $this->merge([
            'nm_titular' => trim($this->nm_titular),
            'passaport' => $this->passaport ? strtoupper(trim($this->passaport)) : null,
        ]);
    }

    /**
     * Obtém as regras de validação que se aplicam ao pedido.
     */
    public function rules(): array
    {
        return [
            'dt_nascimento' => 'nullable|date',
            'nm_titular' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tb_titulares')->where(function ($query) {
                    return $query->where('passaport', $this->passaport);
                }),
                new NotGibberish()
            ],
            // ✅ CORREÇÃO: 'nullable' removido e 'required' adicionado.
            'passaport' => [
                'required',
                'string',
                'alpha_num',
                'max:20',
                'unique:tb_titulares,passaport',
            ],
            'id_empresa' => 'required|exists:tb_empresas,id_empresa',
            'id_consulado' => 'nullable|exists:tb_consulados,id_consulado',
        ];
    }

    /**
     * Customiza as mensagens de erro para serem exibidas no Vue.
     */
    public function messages(): array
    {
        return [
            'nm_titular.required' => 'O nome do Titular é necessário!',
            'nm_titular.unique' => 'Esta combinação de Nome e Passaporte já está em uso!',
            
            // ✅ CORREÇÃO: Mensagens de erro para o campo passaporte adicionadas.
            'passaport.required' => 'O campo Passaporte é obrigatório.',
            'passaport.alpha_num' => 'O Passaporte deve conter apenas letras e números.',
            'passaport.max' => 'O Passaporte não pode ter mais de :max caracteres.',
            'passaport.unique' => 'Este número de Passaporte já está em uso!',

            'id_empresa.required' => 'É necessário selecionar uma Empresa!',
            'id_empresa.exists' => 'A empresa selecionada não é válida!',
        ];
    }
}
