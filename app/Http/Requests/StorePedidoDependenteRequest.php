<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoDependenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pedido' => 'required|integer|exists:tb_pedidos_teste,id_pedido',
            
            // Garante que 'dependentes' seja um array e não esteja vazio
            'dependentes' => 'required|array|min:1',
            
            // Valida cada objeto dentro do array 'dependentes'
            'dependentes.*.id_dependente' => 'required|integer|exists:tb_dependentes,id_dependente',
            'dependentes.*.id_titular' => 'required|integer|exists:tb_titulares,id_titular',
        ];
    }
}
