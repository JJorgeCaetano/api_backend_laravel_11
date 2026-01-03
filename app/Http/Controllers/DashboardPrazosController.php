<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardPrazosController extends Controller
{
    /**
     * 🎯 ESTATÍSTICAS COMPLETAS DE PRAZOS - VERSÃO CORRIGIDA
     */
    public function getEstatisticasCompletas(): JsonResponse
    {
        try {
            // ✅ CORREÇÃO: Usar apenas uma abordagem consistente
            $user = Auth::guard('api')->user(); // Para API usar guard específico
            
            // ✅ CORREÇÃO: Verificar se usuário existe
            if (!$user) {
                return response()->json([
                    'error' => 'Não autenticado',
                    'message' => 'Faça login para acessar esta funcionalidade'
                ], 401);
            }

            $estatisticas = DB::table('tb_titulares AS t')
                ->join('tb_empresas AS e', 't.id_empresa', '=', 'e.id_empresa')
                ->leftJoin('tb_consulados AS c', 't.id_consulado', '=', 'c.id_consulado')
                ->whereNotNull('t.dt_validade')
                ->where('t.dt_validade', '!=', '0000-00-00')
                // ✅ CORREÇÃO: Verificar se id_empresa existe antes de usar
                ->when(isset($user->id_empresa) && $user->id_empresa, function($query) use ($user) {
                    return $query->where('e.id_empresa', $user->id_empresa);
                })
                ->selectRaw("
                    COUNT(*) as total_titulares,
                    
                    -- 🔴 URGENTES (≤ 7 dias)
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 7 THEN 1 ELSE 0 END) as criticos,
                    
                    -- 🟠 ALTA PRIORIDADE (8-30 dias)  
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) BETWEEN 8 AND 30 THEN 1 ELSE 0 END) as altos,
                    
                    -- 🟡 MÉDIA PRIORIDADE (31-60 dias)
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) BETWEEN 31 AND 60 THEN 1 ELSE 0 END) as medios,
                    
                    -- 🟢 BAIXA PRIORIDADE (61-90 dias)
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) BETWEEN 61 AND 90 THEN 1 ELSE 0 END) as baixos,
                    
                    -- ⚫ VENCIDOS
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) < 0 THEN 1 ELSE 0 END) as vencidos,
                    
                    -- 🔵 LONGO PRAZO (> 90 dias)
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) > 90 THEN 1 ELSE 0 END) as longo_prazo,
                    
                    -- 📅 PRÓXIMOS 7 DIAS
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) BETWEEN 1 AND 7 THEN 1 ELSE 0 END) as proxima_semana,
                    
                    -- 📅 PRÓXIMOS 30 DIAS
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) BETWEEN 1 AND 30 THEN 1 ELSE 0 END) as proximo_mes,
                    
                    -- ❌ SEM DATA VÁLIDA
                    SUM(CASE WHEN t.dt_validade IS NULL OR t.dt_validade = '0000-00-00' THEN 1 ELSE 0 END) as sem_data
                ")
                ->first();

            return response()->json([
                'estatisticas' => $estatisticas,
                'resumo' => $this->gerarResumo($estatisticas),
                'alertas_prioritarios' => $this->getAlertasPrioritarios($user),
                'usuario' => [ // ✅ ADICIONADO: Info do usuário para debug
                    'id' => $user->id,
                    'nome' => $user->name ?? 'N/A',
                    'empresa_id' => $user->id_empresa ?? null
                ],
                'ultima_atualizacao' => now()->format('d/m/Y H:i:s')
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro em getEstatisticasCompletas: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Erro interno no servidor',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🎯 ALERTAS PRIORITÁRIOS (TOP 10 MAIS URGENTES) - VERSÃO CORRIGIDA
     */
    private function getAlertasPrioritarios($user)
    {
        try {
            $query = DB::table('tb_titulares AS t')
                ->join('tb_empresas AS e', 't.id_empresa', '=', 'e.id_empresa')
                ->leftJoin('tb_consulados AS c', 't.id_consulado', '=', 'c.id_consulado')
                ->whereNotNull('t.dt_validade')
                ->where('t.dt_validade', '!=', '0000-00-00')
                ->where('t.dt_validade', '>=', now()->format('Y-m-d'));

            // ✅ CORREÇÃO: Verificar se id_empresa existe antes de filtrar
            if (isset($user->id_empresa) && $user->id_empresa) {
                $query->where('e.id_empresa', $user->id_empresa);
            }

            return $query->select(
                    't.id_titular',
                    't.nm_titular',
                    't.dt_validade',
                    'e.nm_empresa',
                    'c.nm_consulado',
                    DB::raw("DATEDIFF(t.dt_validade, CURDATE()) as dias_restantes"),
                    DB::raw("CASE 
                        WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 7 THEN 'critico'
                        WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 30 THEN 'alto'
                        WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 60 THEN 'medio'
                        ELSE 'baixo'
                    END as nivel_urgencia")
                )
                ->orderBy('t.dt_validade', 'asc')
                ->limit(10)
                ->get()
                ->map(function($item) {
                    return [
                        'id' => $item->id_titular,
                        'titular' => $item->nm_titular,
                        'empresa' => $item->nm_empresa,
                        'consulado' => $item->nm_consulado,
                        'data_validade' => Carbon::parse($item->dt_validade)->format('d/m/Y'),
                        'dias_restantes' => $item->dias_restantes,
                        'nivel_urgencia' => $item->nivel_urgencia,
                        'icone' => $this->getIconeUrgencia($item->nivel_urgencia),
                        'cor' => $this->getCorUrgencia($item->nivel_urgencia),
                        'mensagem' => $this->getMensagemUrgencia($item->dias_restantes)
                    ];
                });

        } catch (\Exception $e) {
            \Log::error('Erro em getAlertasPrioritarios: ' . $e->getMessage());
            return []; // Retorna array vazio em caso de erro
        }
    }

    /**
     * 🎯 GERAR RESUMO EXECUTIVO
     */
    private function gerarResumo($estatisticas)
    {
        // ✅ CORREÇÃO: Verificar se estatísticas não é nulo
        if (!$estatisticas) {
            return [
                'total_alertas_ativos' => 0,
                'percentual_alertas' => 0,
                'risco_geral' => 'INDEFINIDO',
                'recomendacao' => 'Dados não disponíveis'
            ];
        }

        $total_alertas = $estatisticas->criticos + $estatisticas->altos + $estatisticas->medios;
        
        return [
            'total_alertas_ativos' => $total_alertas,
            'percentual_alertas' => $estatisticas->total_titulares > 0 ? 
                round(($total_alertas / $estatisticas->total_titulares) * 100, 2) : 0,
            'risco_geral' => $this->calcularRiscoGeral($estatisticas),
            'recomendacao' => $this->gerarRecomendacao($estatisticas)
        ];
    }

    /**
     * 🎯 CALCULAR RISCO GERAL
     */
    private function calcularRiscoGeral($estatisticas)
    {
        if (!$estatisticas || $estatisticas->total_titulares == 0) {
            return 'INDEFINIDO';
        }

        $peso_critico = $estatisticas->criticos * 10;
        $peso_alto = $estatisticas->altos * 5;
        $peso_medio = $estatisticas->medios * 2;
        $peso_vencido = $estatisticas->vencidos * 15;

        $pontuacao_total = $peso_critico + $peso_alto + $peso_medio + $peso_vencido;
        $total_titulares = $estatisticas->total_titulares;

        $media_risco = $pontuacao_total / $total_titulares;

        if ($media_risco >= 8) return 'CRÍTICO';
        if ($media_risco >= 5) return 'ALTO';
        if ($media_risco >= 2) return 'MÉDIO';
        return 'BAIXO';
    }

    /**
     * 🎯 GERAR RECOMENDAÇÃO AUTOMÁTICA
     */
    private function gerarRecomendacao($estatisticas)
    {
        if (!$estatisticas) {
            return "📊 Dados não disponíveis para análise";
        }

        if ($estatisticas->vencidos > 0) {
            return "⚫ {$estatisticas->vencidos} VENCIDOS - Regularização EMERGENCIAL!";
        }

        if ($estatisticas->criticos > 0) {
            return "🔴 {$estatisticas->criticos} casos CRÍTICOS - Ação IMEDIATA necessária!";
        }

        if ($estatisticas->altos > 0) {
            return "🟠 {$estatisticas->altos} casos de ALTA prioridade - Atenção urgente!";
        }

        if ($estatisticas->medios > 0) {
            return "🟡 {$estatisticas->medios} casos requerem planejamento";
        }

        return "🟢 Situação sob controle - Mantenha o monitoramento";
    }

    /**
     * 🎯 MÉTODOS AUXILIARES - PRIORIZAÇÃO
     */
    private function getIconeUrgencia($nivel)
    {
        $icones = [
            'critico' => '🔴',
            'alto' => '🟠', 
            'medio' => '🟡',
            'baixo' => '🟢'
        ];
        return $icones[$nivel] ?? '⚪';
    }

    private function getCorUrgencia($nivel)
    {
        $cores = [
            'critico' => '#dc3545',
            'alto' => '#fd7e14',
            'medio' => '#ffc107',
            'baixo' => '#28a745'
        ];
        return $cores[$nivel] ?? '#6c757d';
    }

    private function getMensagemUrgencia($dias)
    {
        if ($dias <= 0) return '⚠️ VENCIDO - Regularização URGENTE!';
        if ($dias <= 7) return '🔴 CRÍTICO - Ação IMEDIATA necessária!';
        if ($dias <= 30) return '🟠 ALTA - Atenção URGENTE requerida';
        if ($dias <= 60) return '🟡 MÉDIA - Planejamento necessário';
        return '🟢 BAIXA - Monitoramento regular';
    }

    /**
     * 🎯 ESTATÍSTICAS POR EMPRESA
     */
    public function getEstatisticasPorEmpresa(): JsonResponse
    {
        try {
            $user = Auth::guard('api')->user();
            
            if (!$user) {
                return response()->json(['error' => 'Não autenticado'], 401);
            }

            $query = DB::table('tb_titulares AS t')
                ->join('tb_empresas AS e', 't.id_empresa', '=', 'e.id_empresa')
                ->whereNotNull('t.dt_validade')
                ->where('t.dt_validade', '!=', '0000-00-00');

            // ✅ CORREÇÃO: Aplicar filtro de empresa se necessário
            if (isset($user->id_empresa) && $user->id_empresa) {
                $query->where('e.id_empresa', $user->id_empresa);
            }

            $estatisticas = $query->selectRaw("
                    e.id_empresa,
                    e.nm_empresa,
                    COUNT(*) as total_titulares,
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 30 THEN 1 ELSE 0 END) as urgentes,
                    SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) < 0 THEN 1 ELSE 0 END) as vencidos,
                    ROUND(
                        (SUM(CASE WHEN DATEDIFF(t.dt_validade, CURDATE()) <= 30 THEN 1 ELSE 0 END) / COUNT(*) * 100), 
                        2
                    ) as percentual_urgentes
                ")
                ->groupBy('e.id_empresa', 'e.nm_empresa')
                ->orderBy('urgentes', 'desc')
                ->get();

            return response()->json([
                'estatisticas_empresas' => $estatisticas,
                'empresa_mais_urgente' => $estatisticas->first(),
                'total_empresas' => $estatisticas->count()
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro em getEstatisticasPorEmpresa: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erro ao buscar estatísticas por empresa: ' . $e->getMessage()
            ], 500);
        }
    }
}