<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoTitularRequest;
use App\Http\Requests\UpdatePedidoTitularRequest; // Nome corrigido para consistência
use App\Http\Resources\PedidoTitularResource;
use App\Models\PedidoTitular;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;

class PedidosTitularController extends Controller
{
    /**
     * Exibe uma lista dos recursos.
     */
public function index(): JsonResponse
{
    $pedidosTitulares = PedidoTitular::with(['pedido', 'empresa', 'titular'])
                                    ->orderByDesc('id_pedido') // <-- Use o nome correto da coluna
                                    ->paginate(15);
                                    
    return PedidoTitularResource::collection($pedidosTitulares)->response();
}
    /**
     * Armazena um novo recurso (ou vários) no banco de dados.
     * Projetado para receber múltiplos titulares (MultiSelect).
     */
    public function store(StorePedidoTitularRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $createdRecords = [];

        // Usamos uma transação para garantir que todas as inserções funcionem ou nenhuma.
        DB::transaction(function () use ($validated, &$createdRecords) {
            $idPedido = $validated['id_pedido'];
            $idEmpresa = $validated['id_empresa'];

            // Itera sobre o array de IDs de titulares recebido do MultiSelect
            foreach ($validated['titular_ids'] as $idTitular) {
                $createdRecords[] = PedidoTitular::create([
                    'id_pedido' => $idPedido,
                    'id_empresa' => $idEmpresa,
                    'id_titular' => $idTitular,
                ]);
            }
        });

        // Retorna uma coleção dos registros recém-criados
        return PedidoTitularResource::collection($createdRecords)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Exibe o recurso especificado.
     */
    public function show(PedidoTitular $pedidoTitular): PedidoTitularResource
    {
        // Carrega as relações para uma resposta mais completa
        $pedidoTitular->load(['pedido', 'empresa', 'titular']);
        return new PedidoTitularResource($pedidoTitular);
    }

    /**
     * Atualiza o recurso especificado no banco de dados.
     * Nota: Esta ação atualiza um único registro da tabela pivot.
     */
    public function update(UpdatePedidoTitularRequest $request, PedidoTitular $pedidoTitular): PedidoTitularResource
    {
        $pedidoTitular->update($request->validated());
        return new PedidoTitularResource($pedidoTitular);
    }

    /**
     * Remove o recurso especificado do banco de dados.
     */
    public function destroy(PedidoTitular $pedidoTitular): Response
    {
        $pedidoTitular->delete();
        return response()->noContent();
    }
}
