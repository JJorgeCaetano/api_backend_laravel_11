<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AmparoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implementar lógica de autorização se necessário
    }

    public function rules(): array
    {
        return [
            'nm_amparo' => 'required|string|max:70|unique:tb_amparos,nm_amparo,' . $this->route('amparo'),
            'amparo_ativo' => 'sometimes|boolean',
            'id_categoria' => 'required|integer|exists:tb_categorias,id_categoria',
        ];
    }

    public function messages(): array
    {
        return [
            'nm_amparo.required' => 'O nome do amparo é obrigatório',
            'nm_amparo.max' => 'O nome do amparo não pode ter mais de 70 caracteres',
            'nm_amparo.unique' => 'Já existe um amparo com este nome',
            'id_categoria.required' => 'A categoria é obrigatória',
            'id_categoria.exists' => 'A categoria selecionada é inválida',
        ];
    }
}