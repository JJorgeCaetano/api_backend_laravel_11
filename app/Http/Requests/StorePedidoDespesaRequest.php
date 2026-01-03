<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoDespesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pedido' => 'required|integer|exists:tb_pedidos,id_pedido',
            'despesas' => 'required|array|min:1',
            
            // Valida cada objeto dentro do array 'despesas'
            'despesas.*.id_lst_despesa' => 'required|integer|exists:tb_lista_despesas,id_lst_despesa',
            'despesas.*.valor' => 'required|integer|min:0',
            'despesas.*.quantidade' => 'required|integer|min:1',
            'despesas.*.recibo' => 'nullable|string|max:255',
        ];
    }
}
