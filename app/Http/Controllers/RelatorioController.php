<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Facades\Log;

class RelatorioController extends Controller
{
    /**
     * Relatório Geral
     */
    public function resumoPedidosAnual(): JsonResponse
    {
        return $this->getResumoAnualCore();
    }

    /**
     * Relatório por Empresa
     */
    public function resumoPedidosAnualEmpresa(): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !isset($user->id_empresa)) {
            return response()->json(['error' => 'Usuário não autenticado.'], 403);
        }
        return $this->getResumoAnualCore($user->id_empresa);
    }

    /**
     * Lógica Centralizada e Corrigida
     */
    private function getResumoAnualCore($id_empresa = null): JsonResponse
    {
        try {
            $currentYear = Carbon::now()->year;

            // 1. EM ANDAMENTO (Base: dt_abertura)
            $andamentoQuery = DB::table('tb_pedidos')
                ->select(DB::raw('MONTH(dt_abertura) as mes'), DB::raw('COUNT(*) as total'))
                ->where('id_situacao', 1)
                ->whereYear('dt_abertura', $currentYear);

            // 2. CONCLUÍDAS (Base: dt_situacao)
            $concluidaQuery = DB::table('tb_pedidos')
                ->select(DB::raw('MONTH(dt_situacao) as mes'), DB::raw('COUNT(*) as total'))
                ->where('id_situacao', 2)
                ->whereYear('dt_situacao', $currentYear);

            // 3. CANCELADAS (Base: dt_situacao)
            $canceladaQuery = DB::table('tb_pedidos')
                ->select(DB::raw('MONTH(dt_situacao) as mes'), DB::raw('COUNT(*) as total'))
                ->where('id_situacao', 3)
                ->whereYear('dt_situacao', $currentYear);

            // 4. FATURADAS (Base: dt_faturada)
            $faturadaQuery = DB::table('tb_pedidos')
                ->select(DB::raw('MONTH(dt_faturada) as mes'), DB::raw('COUNT(*) as total'))
                ->whereYear('dt_faturada', $currentYear)
                ->whereNotNull('dt_faturada');

            // Aplica filtro de empresa se necessário
            if ($id_empresa) {
                $andamentoQuery->where('id_empresa', $id_empresa);
                $concluidaQuery->where('id_empresa', $id_empresa);
                $canceladaQuery->where('id_empresa', $id_empresa);
                $faturadaQuery->where('id_empresa', $id_empresa);
            }

            // Executa as buscas
            $resAndamento = $andamentoQuery->groupBy('mes')->get();
            $resConcluida = $concluidaQuery->groupBy('mes')->get();
            $resCancelada = $canceladaQuery->groupBy('mes')->get();
            $resFaturada  = $faturadaQuery->groupBy('mes')->get();

            // Formatação de auxiliares para o JSON
            $format = function($collection) {
                return $collection->map(fn($item) => [
                    'mes' => (int) $item->mes,
                    'total' => (int) $item->total
                ])->values();
            };

            return response()->json([
                'cards' => [
                    'emAndamento' => (int) $resAndamento->sum('total'),
                    'concluida'   => (int) $resConcluida->sum('total'),
                    'cancelada'   => (int) $resCancelada->sum('total'),
                    'faturada'    => (int) $resFaturada->sum('total'),
                ],
                'monthlyData' => [
                    'emAndamento' => $format($resAndamento),
                    'concluida'   => $format($resConcluida),
                    'cancelada'   => $format($resCancelada),
                    'faturada'    => $format($resFaturada),
                ]
            ]);

        } catch (Exception $e) {
            Log::error("Erro no Relatório: " . $e->getMessage());
            return response()->json(['error' => 'Erro ao processar dados.'], 500);
        }
    }

    /**
     * Mantendo as funções de setor (opcional, usam dt_abertura por padrão)
     */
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
                ->where('tb_setores.nm_setor', $sectorName)
                ->where('tb_pedidos.id_situacao', '<', 3)
                ->whereYear('tb_pedidos.dt_abertura', Carbon::now()->year)
                ->groupBy('mes', 'ano')
                ->orderBy('ano', 'desc')
                ->orderBy('mes', 'desc')
                ->get();

            return response()->json($data);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function documentacao(): JsonResponse { return $this->fetchDataForSector('DOCUMENTAÇÃO'); }
    public function emigracao(): JsonResponse { return $this->fetchDataForSector('EMIGRAÇÃO'); }
    public function processual(): JsonResponse { return $this->fetchDataForSector('PROCESSUAL'); }
    public function relocation(): JsonResponse { return $this->fetchDataForSector('RELOCATION'); }
}