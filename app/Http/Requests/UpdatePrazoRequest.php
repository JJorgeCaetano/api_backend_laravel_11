<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrazoRequest extends FormRequest
{
    /**
     * Determina se o utilizador está autorizado a fazer este pedido.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Obtém as regras de validação que se aplicam ao pedido.
     */
    public function rules(): array
    {
        return [
            // Campos da tb_vistos_servicos
            'nm_rnm' => 'sometimes|nullable|string|max:100',
            'dt_validade' => 'sometimes|nullable|date',
           // 'id_status' => 'sometimes|nullable|integer|exists:tb_status,id_status',
           // 'id_atualizacao' => 'sometimes|nullable|integer|exists:tb_atualizacao,id_atualizacao',
           // 'id_categoria' => 'sometimes|nullable|integer|exists:tb_categorias,id_categoria',
            
            // Campos da tb_titulares
            'nm_titular' =>     'sometimes|required|string|max:150',
             'dt_nascimento' => 'sometimes|nullable|date',
            'id_consulado' => 'sometimes|nullable|integer|exists:tb_consulados,id_consulado'
        ];
    }
}
