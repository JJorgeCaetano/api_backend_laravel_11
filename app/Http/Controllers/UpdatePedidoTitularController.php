<?php

namespace App\Http\Controllers;

use App\Models\PedidoTitular;
use App\Http\Requests\UpdatePedidoTitularRequest;
use App\Http\Resources\PedidoTitularResource;

class UpdatePedidoTitularController extends Controller
{
    /**
     * Lida com o pedido de atualização de um PedidoTitular existente.
     */
    public function __invoke(UpdatePedidoTitularRequest $request, PedidoTitular $pedidoTitular)
    {
        // A validação já foi executada automaticamente.
        // O método validated() retorna apenas os dados que passaram na validação.
        $pedidoTitular->update($request->validated());

        // Retorna o recurso atualizado.
        return new PedidoTitularResource($pedidoTitular);
    }
}
