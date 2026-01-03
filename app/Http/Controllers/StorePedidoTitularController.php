<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Throwable;

class StorePedidoTitularController extends Controller
{
    public function __invoke(Request $request)
    {
        // 🔧 AJUSTE os nomes conforme seu banco real:
        $TBL_PEDIDOS   = 'tb_pedidos';
        $TBL_EMPRESAS  = 'tb_empresas';        // ou 'csl_tb_empresas'
        $TBL_TITULARES = 'tb_titulares';       // ex.: 'csl_tb_titulares'
        $TBL_PIVOT     = 'tb_pedidos_titulares';

        // 1) Validação (sem whereNull('deleted_at') para não travar)
        $validator = \Validator::make($request->all(), [
            'id_pedido'   => ['required','integer',"exists:{$TBL_PEDIDOS},id_pedido"],
            'id_empresa'  => ['nullable','integer',"exists:{$TBL_EMPRESAS},id_empresa"],
            'titulares'   => ['required','array','min:1'],
            'titulares.*' => ['required'], // detalhamos depois ao normalizar
            'gynNumber'   => ['nullable','string','max:150'],
            'status_pazo_os' => ['nullable','integer','in:0,1'],
            'status_pazo_os_user_at' => ['nullable','date'],
        ], [
            'titulares.required' => 'Informe ao menos um titular.',
            'titulares.min'      => 'Informe ao menos um titular.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erro de validação ao associar titulares.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $v = $validator->validated();

        $idPedido  = (int) $v['id_pedido'];
        $idEmpresa = $v['id_empresa'] ?? null;

        // 2) Normalizações seguras
        // - aceita array de inteiros, strings numéricas, ou objetos { id_titular: X }
        $rawTitulares = $v['titulares'];
        $novos = collect($rawTitulares)
            ->map(function ($item) {
                if (is_array($item)) {
                    return isset($item['id_titular']) ? (int)$item['id_titular'] : null;
                }
                if (is_object($item)) {
                    return isset($item->id_titular) ? (int)$item->id_titular : null;
                }
                // número ou string numérica
                return is_numeric($item) ? (int)$item : null;
            })
            ->filter(fn($x) => $x !== null) // não elimina 0 por engano
            ->unique()
            ->values()
            ->all();

        if (empty($novos)) {
            return response()->json([
                'message' => 'Nenhum titular válido foi informado.',
                'errors'  => ['titulares' => ['Lista de titulares vazia ou inválida.']],
            ], 422);
        }

        // Confirma existência no banco (caso a lista venha com IDs inválidos)
        $existentes = DB::table($TBL_TITULARES)
            ->whereIn('id_titular', $novos)
            ->pluck('id_titular')
            ->map(fn($x) => (int)$x)
            ->all();

        $invalidos = array_diff($novos, $existentes);
        if (!empty($invalidos)) {
            return response()->json([
                'message' => 'Alguns titulares não existem.',
                'errors'  => ['titulares' => ['IDs inválidos: '.implode(',', $invalidos)]],
            ], 422);
        }

        // Campos opcionais
        $statusFlag = isset($v['status_pazo_os']) ? (int)$v['status_pazo_os'] : 0;
        $statusAt   = !empty($v['status_pazo_os_user_at'])
            ? Carbon::parse($v['status_pazo_os_user_at'])->format('Y-m-d H:i:s')
            : null;
        $gynNumber  = $v['gynNumber'] ?? null;

        // 3) TRANSAÇÃO + SYNC
        DB::beginTransaction();
        try {
            // a) vínculos atuais
            $atuais = DB::table($TBL_PIVOT)
                ->where('id_pedido', $idPedido)
                ->pluck('id_titular')
                ->map(fn($x) => (int)$x)
                ->all();

            // b) diffs
            $toDelete = array_diff($atuais, $novos);
            $toInsert = array_diff($novos, $atuais);

            // c) remove só os que saíram
            if (!empty($toDelete)) {
                DB::table($TBL_PIVOT)
                    ->where('id_pedido', $idPedido)
                    ->whereIn('id_titular', $toDelete)
                    ->delete();
            }

            // d) insere os que faltam
            $insertedCount = 0;
            if (!empty($toInsert)) {
                $rows = array_map(function ($tid) use ($idPedido, $idEmpresa, $gynNumber, $statusFlag, $statusAt) {
                    return [
                        'id_pedido'               => $idPedido,
                        'id_empresa'              => $idEmpresa,
                        'id_titular'              => $tid,
                        'gynNumber'               => $gynNumber,
                        'status_pazo_os'          => $statusFlag,
                        'status_pazo_os_user_at'  => $statusAt,
                    ];
                }, $toInsert);

                foreach (array_chunk($rows, 500) as $chunk) {
                    $ok = DB::table($TBL_PIVOT)->insert($chunk);
                    if ($ok) $insertedCount += count($chunk);
                }
            }

            DB::commit();

            // e) retorno final
            $itens = DB::table($TBL_PIVOT)
                ->where('id_pedido', $idPedido)
                ->get();

            // log útil
            \Log::info('PEDIDOS_TITULARES_SYNC', [
                'pedido'      => $idPedido,
                'empresa'     => $idEmpresa,
                'novos'       => $novos,
                'atuais'      => $atuais,
                'toDelete'    => array_values($toDelete),
                'toInsert'    => array_values($toInsert),
                'inserted'    => $insertedCount,
                'final_count' => $itens->count(),
            ]);

            return response()->json([
                'message'   => 'Titulares associados (sync) com sucesso.',
                'id_pedido' => $idPedido,
                'inserted'  => $insertedCount,
                'data'      => $itens,
            ], 201);

        } catch (Throwable $e) {
            DB::rollBack();
            \Log::error('ASSOC_TITULARES_FAIL', [
                'pedido'    => $idPedido,
                'empresa'   => $idEmpresa,
                'titulares' => $novos,
                'error'     => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'O pedido foi salvo, mas houve um erro fatal ao associar os titulares. Operação desfeita.',
                'error_details' => $e->getMessage(),
            ], 500);
        }
    }
}
