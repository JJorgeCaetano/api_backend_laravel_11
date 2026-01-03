<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish;
use Illuminate\Validation\Rule;

class UpdateServicoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Não precisamos mais da variável $servicoId.
        // O Laravel pega o model injetado na rota diretamente.
        return [
            'nm_lst_servico' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:/^[\p{L}\p{N}\s\-()]+$/u',
                
                // ✅ SOLUÇÃO: Passe o objeto do model diretamente para o método ignore().
                Rule::unique('tb_lista_servicos', 'nm_lst_servico')->ignore($this->route('servico')),
                
                new NotGibberish()
            ],
            'id_setor' => 'sometimes|required|exists:tb_setores,id_setor',
        ];
    }
}