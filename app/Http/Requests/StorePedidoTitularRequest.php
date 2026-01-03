<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoTitularRequest extends FormRequest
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
            'id_pedido' => 'required|integer|exists:tb_pedidos_teste,id_pedido',
            'id_empresa' => 'required|integer|exists:tb_empresas,id_empresa',
            
            // ✅ CORREÇÃO: O nome do campo foi alterado de 'titular_ids' para 'titulares'
            // para corresponder ao que o seu modal Vue está a enviar.
            'titulares' => 'required|array|min:1',
            
            // Valida cada ID dentro do array 'titulares'
            'titulares.*' => 'integer|exists:tb_titulares,id_titular',
        ];
    }

    /**
     * Obtém as mensagens de erro personalizadas.
     */
    public function messages(): array
    {
        return [
            'titulares.required' => 'É necessário selecionar pelo menos um titular.',
            'id_pedido.exists' => 'O pedido associado não foi encontrado.',
        ];
    }
}
