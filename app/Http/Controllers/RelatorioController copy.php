<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Exception;
use Illuminate\Support\Facades\Auth;
use Log;

class RelatorioController extends Controller
{
    public function documentacao(): JsonResponse
    {
        return $this->fetchDataForSector('DOCUMENTAÇÃO');
    }

    public function emigracao(): JsonResponse
    {
        return $this->fetchDataForSector('EMIGRAÇÃO');
    }

    public function processual(): JsonResponse
    {
        return $this->fetchDataForSector('PROCESSUAL');
    }

    public function relocation(): JsonResponse
    {
        return $this->fetchDataForSector('RELOCATION');
    }

    private function fetchDataForSector(string $sectorName): JsonResponse
    {
        try {
            $data = DB::table('tb_vistos_servicos')
                ->join('tb_pedidos', 'tb_vistos_servicos.id_pedido', '=', 'tb_pedidos.id_pedido')
                ->join('tb_lista_servicos', 'tb_vistos_servicos.id_lst_servico', '=', 'tb_lista_servicos.id_lst_servico')
                ->join('tb_setores', 'tb_lista_servicos.id_setor', '=', 'tb_setores.id_setor')
                ->select(
                    DB::raw('SUM(tb_vistos_servicos.serv_quant) as total_quantidade'),
                    DB::raw('MONTH(tb_pedidos.dt_abertura) as mes'),
                    DB::raw('YEAR(tb_pedidos.dt_abertura) as ano')
                )
                // ✅ CORREÇÃO: Remove o filtro de 2025 e usa o ano corrente
                ->where('tb_setores.nm_setor', $sectorName)
                ->where('tb_pedidos.id_situacao', '<', 3)
                ->where(DB::raw('YEAR(tb_pedidos.dt_abertura)'), '=', DB::raw('YEAR(CURDATE())'))
                ->groupBy('mes', 'ano')
                ->orderBy('ano', 'desc')
                ->orderBy('mes', 'desc')
                ->get();

            return response()->json($data);
        } catch (Exception $e) {
            Log::error('Erro ao buscar dados do setor ' . $sectorName . ': ' . $e->getMessage());
            return response()->json([
                'error' => 'Não foi possível carregar os dados do relatório.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    
   public function resumoPedidosAnual(): JsonResponse
    {
        try {
            $currentYear = Carbon::now()->year;

            $situacaoData = DB::table('tb_pedidos')
                ->select(
                    DB::raw('MONTH(dt_abertura) as mes'),
                    'id_situacao',
                    DB::raw('COUNT(id_pedido) as total')
                )
                ->whereYear('dt_abertura', $currentYear)
                ->whereIn('id_situacao', [1, 2, 3])
                ->groupBy('mes', 'id_situacao')
                ->orderBy('mes')
                ->get();
            
            $faturadaData = DB::table('tb_pedidos')
                ->select(
                    DB::raw('MONTH(dt_faturada) as mes'),
                    DB::raw('COUNT(id_pedido) as total')
                )
                ->whereYear('dt_faturada', $currentYear)
                ->whereNotNull('dt_faturada')
                ->groupBy('mes')
                ->orderBy('mes')
                ->get();

            $andamento = $situacaoData->where('id_situacao', 1)->sum('total');
            $concluida = $situacaoData->where('id_situacao', 2)->sum('total');
            $cancelada = $situacaoData->where('id_situacao', 3)->sum('total');
            $faturada = $faturadaData->sum('total');

            return response()->json([
                'cards' => [
                    'emAndamento' => $andamento,
                    'concluida' => $concluida,
                    'cancelada' => $cancelada,
                    'faturada' => $faturada,
                ],
                'monthlyData' => [
                    'emAndamento' => $situacaoData->where('id_situacao', 1)->values(),
                    'concluida' => $situacaoData->where('id_situacao', 2)->values(),
                    'cancelada' => $situacaoData->where('id_situacao', 3)->values(),
                    'faturada' => $faturadaData->values(),
                ]
            ]);

        } catch (Exception $e) {
            Log::error('Erro ao buscar dados do relatório anual: ' . $e->getMessage());
            return response()->json([
                'error' => 'Não foi possível carregar os dados do relatório.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

     public function resumoPedidosAnualEmpresa(): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user || !isset($user->id_empresa)) {
                return response()->json([
                    'error' => 'Usuário não autenticado ou sem empresa associada.'
                ], 403);
            }
            $id_empresa = $user->id_empresa; // ID da empresa do usuário logado

            $currentYear = Carbon::now()->year;

            // 1. DADOS DE SITUAÇÃO (Em Andamento, Concluída, Cancelada)
            $situacaoData = DB::table('tb_pedidos')
                ->select(
                    DB::raw('MONTH(dt_abertura) as mes'),
                    'id_situacao',
                    DB::raw('COUNT(id_pedido) as total')
                )
                // 🛑 FILTRO DE EMPRESA
                ->where('id_empresa', $id_empresa) 
                
                ->whereYear('dt_abertura', $currentYear)
                ->whereIn('id_situacao', [1, 2, 3])
                ->groupBy('mes', 'id_situacao')
                ->orderBy('mes')
                ->get();
            
            // 2. DADOS DE FATURADA
            $faturadaData = DB::table('tb_pedidos')
                ->select(
                    DB::raw('MONTH(dt_faturada) as mes'),
                    DB::raw('COUNT(id_pedido) as total')
                )
                // 🛑 FILTRO DE EMPRESA
                ->where('id_empresa', $id_empresa) 
                
                ->whereYear('dt_faturada', $currentYear)
                ->whereNotNull('dt_faturada')
                ->groupBy('mes')
                ->orderBy('mes')
                ->get();

            // Soma dos totais para os cards
            $andamento = $situacaoData->where('id_situacao', 1)->sum('total');
            $concluida = $situacaoData->where('id_situacao', 2)->sum('total');
            $cancelada = $situacaoData->where('id_situacao', 3)->sum('total');
            $faturada = $faturadaData->sum('total');

            return response()->json([
                'cards' => [
                    'emAndamento' => $andamento,
                    'concluida' => $concluida,
                    'cancelada' => $cancelada,
                    'faturada' => $faturada,
                ],
                // Mapeamento dos dados mensais (filtrados)
                'monthlyData' => [
                    'emAndamento' => $situacaoData->where('id_situacao', 1)->values(),
                    'concluida' => $situacaoData->where('id_situacao', 2)->values(),
                    'cancelada' => $situacaoData->where('id_situacao', 3)->values(),
                    'faturada' => $faturadaData->values(),
                ]
            ]);

        } catch (Exception $e) {
            Log::error('Erro ao buscar dados do relatório anual: ' . $e->getMessage());
            return response()->json([
                'error' => 'Não foi possível carregar os dados do relatório.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    
}