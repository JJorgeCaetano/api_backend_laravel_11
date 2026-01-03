<?php

namespace App\Http\Controllers;

use App\Models\PedidoTeste;
use App\Http\Requests\UpdatePedidoTesteRequest;
use App\Http\Resources\PedidoTesteResource;

class UpdatePedidoTesteController extends Controller
{
    /**
     * Lida com o pedido de atualização de um Pedido existente.
     */
    public function __invoke(UpdatePedidoTesteRequest $request, PedidoTeste $pedidoTeste)
    {
        // A validação já foi executada automaticamente pelo UpdatePedidoTesteRequest.
        // O método validated() retorna apenas os dados que passaram na validação.
        $pedidoTeste->update($request->validated());

        // Retorna o recurso atualizado.
        return new PedidoTesteResource($pedidoTeste);
    }
}
