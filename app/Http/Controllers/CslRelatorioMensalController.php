<?php

namespace App\Http\Controllers;

use App\Models\CslRelatorioMensal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Log;

class CslRelatorioMensalController extends Controller
{
    /**
     * Retorna os dados da view csl_relatorio_mesal com ranking.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $relatorio = CslRelatorioMensal::all();

            $groupedData = [];
            foreach ($relatorio as $item) {
                $groupedData[$item->ano][$item->mes][] = $item;
            }

            $rankedData = collect();
            foreach ($groupedData as $ano => $meses) {
                foreach ($meses as $mes => $items) {
                    $rank = 0;
                    $itemsSorted = collect($items)->sortByDesc('quant');
                    foreach ($itemsSorted as $item) {
                        $item->ranking = ++$rank;
                        $rankedData->push($item);
                    }
                }
            }

            return response()->json($rankedData);
        } catch (\Exception $e) {
            Log::error('Erro no CslRelatorioMensalController: ' . $e->getMessage());
            return response()->json([
                'error' => 'Não foi possível carregar os dados do relatório.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}