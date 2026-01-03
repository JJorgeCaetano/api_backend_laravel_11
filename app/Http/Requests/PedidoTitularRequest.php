<?php

// app/Http/Requests/StorePedidoTitularRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoTitularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pedido' => 'required|integer|exists:tb_pedidos_teste,id_pedido',
            'id_empresa' => 'required|integer|exists:tb_empresas,id_empresa',
            'titulares' => 'required|array|min:1',
            'titulares.*' => 'integer|exists:tb_titulares,id_titular',
        ];
    }
}

// app/Http/Requests/UpdatePedidoTitularRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePedidoTitularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pedido' => 'sometimes|required|integer|exists:tb_pedidos_teste,id_pedido',
            'id_empresa' => 'sometimes|required|integer|exists:tb_empresas,id_empresa',
            'id_titular' => 'sometimes|required|integer|exists:tb_titulares,id_titular',
            'gynNumber' => 'sometimes|nullable|string|max:150',
        ];
    }
}
