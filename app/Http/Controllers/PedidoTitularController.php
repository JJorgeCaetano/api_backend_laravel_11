<?php

// app/Http/Controllers/PedidoTitularController.php
namespace App\Http\Controllers;

use App\Models\PedidoTitular;
use App\Http\Resources\PedidoTitularResource;
use Illuminate\Http\Request;

class PedidoTitularController extends Controller
{
    /**
     * Lista os registos.
     */
    public function index()
    {
        return PedidoTitularResource::collection(PedidoTitular::with(['pedido', 'empresa', 'titular'])->paginate(10));
    }

    /**
     * Exibe um registo específico.
     */
    public function show(PedidoTitular $pedidoTitular)
    {
        return new PedidoTitularResource($pedidoTitular->load(['pedido', 'empresa', 'titular']));
    }

    /**
     * Remove um registo.
     */
    public function destroy(PedidoTitular $pedidoTitular)
    {
        $pedidoTitular->delete();
        return response()->noContent();
    }
}
