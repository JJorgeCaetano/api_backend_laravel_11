<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoServicoRequest extends FormRequest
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
            'id_pedido' => 'required|integer|exists:tb_pedidos,id_pedido',
            'servicos' => 'required|array|min:1',
            
            // Valida cada objeto dentro do array 'servicos'
            'servicos.*.id_lst_servico' => 'required|integer|exists:tb_lista_servicos,id_lst_servico',
            'servicos.*.id_individual' => 'nullable|integer',
            'servicos.*.id_estado' => 'nullable|integer|exists:tb_estados,id_estado',
            'servicos.*.id_consulado' => 'nullable|integer|exists:tb_consulados,id_consulado',
            'servicos.*.quantidade' => 'required|numeric|min:1',
            'servicos.*.preco' => 'required|integer|min:0',
        ];
    }
}
