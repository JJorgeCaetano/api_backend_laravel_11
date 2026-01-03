<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePedidoTitularRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 'sometimes' garante que a validação só é aplicada se o campo for enviado na requisição.
            'id_pedido' => 'sometimes|required|integer|exists:tb_pedidos_teste,id_pedido',
            'id_empresa' => 'sometimes|required|integer|exists:tb_empresas,id_empresa',
            'id_titular' => 'sometimes|required|integer|exists:tb_titulares,id_titular',
            'gynNumber' => 'sometimes|nullable|string|max:150',
        ];
    }
}
