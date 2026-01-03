<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish;

class StoreServicoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     *
     * Este método é chamado antes de as regras de validação serem aplicadas.
     * Usamo-lo aqui para remover os espaços em branco do input, garantindo que a regra 'unique'
     * funcione corretamente mesmo que o utilizador adicione espaços acidentalmente.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'nm_lst_servico' => trim($this->nm_lst_servico),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nm_lst_servico' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\p{L}\p{N}\s\-()]+$/u',
                // ✅ REGRA ADICIONADA: Garante que a descrição é única na tabela
                'unique:tb_lista_servicos,nm_lst_servico',
                new NotGibberish()
            ],
            'id_setor' => 'required|exists:tb_setores,id_setor',
        ];
    }
}
