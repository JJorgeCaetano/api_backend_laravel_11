<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoDespesaRequest;
use App\Models\PedidoDespesa;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StorePedidoDespesaController extends Controller
{
    /**
     * Sincroniza as despesas de um pedido.
     * Apaga os registos antigos e cria os novos.
     */
    public function __invoke(StorePedidoDespesaRequest $request)
    {
        $validated = $request->validated();
        $id_pedido = $validated['id_pedido'];

        // Usa uma transação para garantir a integridade dos dados
        DB::transaction(function () use ($id_pedido, $validated) {
            // Apaga todas as associações de despesas existentes para este pedido
            PedidoDespesa::where('id_pedido', $id_pedido)->delete();

            // Cria as novas associações para cada despesa enviada
            foreach ($validated['despesas'] as $despesa) {
                PedidoDespesa::create([
                    'id_pedido' => $id_pedido,
                    'id_lst_despesa' => $despesa['id_lst_despesa'],
                    'despesa_recibo' => $despesa['recibo'] ?? null,
                    'desp_v_unit' => $despesa['valor'],
                    'desp_quant' => $despesa['quantidade'],
                ]);
            }
        });

        return response()->json(['message' => 'Despesas associadas com sucesso!'], Response::HTTP_CREATED);
    }
}
