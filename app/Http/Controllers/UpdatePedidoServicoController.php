<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePedidoServicoRequest;
use App\Http\Resources\PedidoServicoResource;
use App\Models\PedidoServico;

class UpdatePedidoServicoController extends Controller
{
    /**
     * Lida com o pedido de atualização de um PedidoServico existente.
     */
    public function __invoke(UpdatePedidoServicoRequest $request, PedidoServico $pedidoServico)
    {
        $pedidoServico->update($request->validated());

        return new PedidoServicoResource($pedidoServico->load(['pedido', 'servico']));
    }
}
