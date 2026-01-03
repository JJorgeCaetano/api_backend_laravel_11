<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePedidoServicoRequest extends FormRequest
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
            // 'sometimes' garante que a validação só é aplicada se o campo for enviado na requisição.
            'id_pedido' => 'sometimes|required|integer|exists:tb_pedidos,id_pedido',
            'id_lst_servico' => 'sometimes|required|integer|exists:tb_lista_servicos,id_lst_servico',
            'id_individual' => 'sometimes|nullable|integer',
            'id_estado' => 'sometimes|nullable|integer|exists:tb_estados,id_estado',
            'id_consulado' => 'sometimes|nullable|integer|exists:tb_consulados,id_consulado',
            'serv_quant' => 'sometimes|required|numeric|min:1',
            'preco_serv' => 'sometimes|required|integer|min:0',
            'nm_rnm' => 'sometimes|nullable|string|max:100',
            'dt_validade' => 'sometimes|nullable|date',
        ];
    }
}
