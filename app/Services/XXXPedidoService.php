<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PedidoService
{
    /**
     * Sincroniza o ÚLTIMO registro da tabela tb_pedidos
     * para a tabela tb_unified_pedidos.
     *
     * origem: 'OSERVIÇOS' ou 'INVOICES'
     */
    public function syncUnifiedFromLastPedido(string $origem = 'OSERVIÇOS'): void
    {
        if (!in_array($origem, ['OSERVIÇOS', 'INVOICES'])) {
            $origem = 'OSERVIÇOS';
        }

        // 1) Busca o ÚLTIMO pedido (maior id_pedido)
        $pedido = DB::table('tb_pedidos')
            ->orderByDesc('id_pedido')
            ->select('id_pedido', 'id_empresa', 'dt_abertura', 'id_situacao')
            ->first();

        if (!$pedido) {
            Log::warning('SYNC_UNIFIED_LAST_PEDIDO_NENHUM_ENCONTRADO');
            return;
        }

        Log::info('SYNC_UNIFIED_LAST_PEDIDO_ENCONTRADO', (array) $pedido);

        // 2) Apaga qualquer registro anterior desse pedido na unified
        DB::table('tb_unified_pedidos')
            ->where('id_pedido', $pedido->id_pedido)
            ->delete();

        // 3) Monta o insert para a unified
        $insert = [
            'id_pedido'    => $pedido->id_pedido,
            'id_empresa'   => $pedido->id_empresa,
            'dt_abertura'  => $pedido->dt_abertura,
            'id_situacao'  => $pedido->id_situacao,
            'data_criacao' => now(),
            'origem'       => $origem,
        ];

        Log::info('SYNC_UNIFIED_LAST_PEDIDO_INSERT_DATA', $insert);

        DB::table('tb_unified_pedidos')->insert($insert);

        // 4) Confere quantos registros ficaram na unified pra esse pedido
        $count = DB::table('tb_unified_pedidos')
            ->where('id_pedido', $pedido->id_pedido)
            ->count();

        Log::info('SYNC_UNIFIED_LAST_PEDIDO_DONE', [
            'id_pedido' => $pedido->id_pedido,
            'count'     => $count,
        ]);
    }
}
