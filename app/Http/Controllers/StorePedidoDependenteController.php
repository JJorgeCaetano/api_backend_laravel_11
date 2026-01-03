<?php

namespace App\Http\Controllers;


use App\Http\Requests\StorePedidoDependenteRequest;
use App\Models\PedidoDependente;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StorePedidoDependenteController extends Controller
{
    /**
     * Sincroniza os dependentes de um pedido.
     * Apaga os registos antigos e cria os novos.
     */
    public function __invoke(StorePedidoDependenteRequest $request)
    {
        $validated = $request->validated();
        $id_pedido = $validated['id_pedido'];

        // Usa uma transação para garantir a integridade dos dados
        DB::transaction(function () use ($id_pedido, $validated) {
            // Apaga todas as associações de dependentes existentes para este pedido
            PedidoDependente::where('id_pedido', $id_pedido)->delete();

            // Cria as novas associações para cada dependente enviado
            foreach ($validated['dependentes'] as $dependente) {
                PedidoDependente::create([
                    'id_pedido' => $id_pedido,
                    'id_titular' => $dependente['id_titular'],
                    'id_dependente' => $dependente['id_dependente'],
                ]);
            }
        });

        return response()->json(['message' => 'Dependentes associados com sucesso.'], Response::HTTP_CREATED);
    }
}
