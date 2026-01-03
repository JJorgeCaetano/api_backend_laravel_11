<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoServicoRequest;
use App\Models\PedidoServico;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StorePedidoServicoController extends Controller
{
    /**
     * Sincroniza os serviços de um pedido.
     * Apaga os registos antigos e cria os novos.
     */
    public function __invoke(StorePedidoServicoRequest $request)
    {
        $validated = $request->validated();
        $id_pedido = $validated['id_pedido'];

        // Usa uma transação para garantir a integridade dos dados
        DB::transaction(function () use ($id_pedido, $validated) {
            // Apaga todas as associações de serviços existentes para este pedido
            PedidoServico::where('id_pedido', $id_pedido)->delete();

            // Cria as novas associações para cada serviço enviado
            foreach ($validated['servicos'] as $servico) {
                PedidoServico::create([
                    'id_pedido' => $id_pedido,
                    'id_lst_servico' => $servico['id_lst_servico'],
                    
                    // ✅ CORREÇÃO: Usa o operador '??' para fornecer null como padrão
                    // se os campos não forem enviados pelo formulário do Vue.
                    'id_individual' => $servico['id_individual'] ?? null,
                    'id_estado' => $servico['id_estado'] ?? null,
                    'id_consulado' => $servico['id_consulado'] ?? null,
                    
                    'serv_quant' => $servico['quantidade'],
                    'preco_serv' => $servico['preco'],
                ]);
            }
        });

        return response()->json(['message' => 'Serviços associados com sucesso!'], Response::HTTP_CREATED);
    }
}