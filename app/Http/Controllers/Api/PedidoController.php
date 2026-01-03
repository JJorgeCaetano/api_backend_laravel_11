<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoResquest;
use App\Http\Requests\UpdatePedidoResquest;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PedidoController extends Controller
{
    /**
     * Exibe uma lista paginada dos pedidos.
     */
    public function index(): JsonResponse
    {
        $pedidos = Pedido::with(['empresa', 'situacao'])->latest('dt_abertura')->paginate(15);
        return PedidoResource::collection($pedidos)->response();
    }

    /**
     * Armazena um novo pedido no banco de dados.
     */
    public function store(StorePedidoResquest $request): PedidoResource
    {
        $pedido = Pedido::create($request->validated());
        return new PedidoResource($pedido);
    }

    /**
     * Exibe um pedido específico.
     */
    public function show(Pedido $pedido): PedidoResource
    {
        // Carrega as relações para uma resposta mais completa
        $pedido->load(['empresa', 'situacao', 'pedidoTitulares.titular']);
        return new PedidoResource($pedido);
    }

    /**
     * Atualiza um pedido específico no banco de dados.
     */
    public function update(UpdatePedidoResquest $request, Pedido $pedido): PedidoResource
    {
        $pedido->update($request->validated());
        return new PedidoResource($pedido);
    }

    /**
     * Remove um pedido específico do banco de dados.
     */
    public function destroy(Pedido $pedido): Response
    {
        $pedido->delete();
        return response()->noContent();
    }
}
