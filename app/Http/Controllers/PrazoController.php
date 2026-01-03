<?php

namespace App\Http\Controllers;

use App\Repositories\PrazoRepository;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Throwable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class PrazoController extends Controller
{
    private PrazoRepository $prazoRepository;

    public function __construct(PrazoRepository $prazoRepository)
    {
        $this->prazoRepository = $prazoRepository;
    }

    /** GET /api/prazos-controle (admin) */
    public function index(Request $request): JsonResponse
    {
        try {
            // 🔁 usa a query base do repositório
            $base = $this->prazoRepository->buildBaseQuery($request);

            // 🔍 FILTRO DE PESQUISA
            $search = $request->query('search');
            if ($search) {
                $base = $this->prazoRepository->applySearchFilter($base, $search);
            }

            // 🗓️ FILTRO POR PERÍODO DE RENOVAÇÃO (opcional)
            $ini = $request->query('data_inicio_renovacao');
            $fim = $request->query('data_fim_renovacao');
            $base = $this->prazoRepository->applyRenovacaoFilter($base, $ini, $fim);
            
            // ORDENAÇÃO
            $sortBy = $request->query('sortBy', 'id_unified_pedido');
            $sortType = strtolower($request->query('sortType', 'desc')) === 'asc' ? 'asc' : 'desc';
            $rows = (int) $request->query('per_page', $request->query('rowsPerPage', 10));
            
            $base = $this->prazoRepository->applyOrdering($base, $sortBy, $sortType);

            $paginated = $base->paginate($rows);
            return response()->json($this->prazoRepository->mapPaginator($paginated));

        } catch (Throwable $e) {
            Log::error('Erro no método index: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno: ' . $e->getMessage()], 500);
        }
    }

    /** GET /api/prazos-empresa (restrito por empresa do usuário) */
    public function indexPrazosEmpresas(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            if (!$user || !isset($user->id_empresa)) {
                return response()->json(['message' => 'Usuário não autorizado ou sem ID de empresa.'], 403);
            }

            $base = $this->prazoRepository->buildBaseQuery($request)
                         ->where('e.id_empresa', $user->id_empresa)
                         ->where('e.emp_ativa', 1);

            // 🔍 FILTRO DE PESQUISA
            $search = trim((string) $request->query('search',''));
            if ($search) {
                $base = $this->prazoRepository->applySearchFilter($base, $search);
            }

            // 🗓️ FILTRO POR PERÍODO DE RENOVAÇÃO (opcional)
            $ini = $request->query('data_inicio_renovacao');
            $fim = $request->query('data_fim_renovacao');
            $base = $this->prazoRepository->applyRenovacaoFilter($base, $ini, $fim);

            // ORDENAÇÃO
            $sortBy = $request->query('sortBy', 'id_unified_pedido');
            $sortType = strtolower($request->query('sortType', 'desc')) === 'asc' ? 'asc' : 'desc';
            $rowsPerPage = (int) $request->query('per_page', $request->query('rowsPerPage', 10));
            
            $base = $this->prazoRepository->applyOrdering($base, $sortBy, $sortType);

            $paginated = $base->paginate($rowsPerPage);
            return response()->json($this->prazoRepository->mapPaginator($paginated));

        } catch (Throwable $e) {
            Log::error('Erro no método indexPrazosEmpresas: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno: ' . $e->getMessage()], 500);
        }
    }

    /** GET /api/pf-status-list */
    public function getPfStatusList(): JsonResponse
    {
        try {
            $status = DB::table('tb_pf_status')
                ->select('id_pf_status', 'nm_status_pf')
                ->orderBy('id_pf_status')
                ->get();

            $status = $status->sortBy(fn($s) => $s->id_pf_status === 1 ? 0 : $s->id_pf_status)->values();

            return response()->json($status);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Não foi possível carregar a lista de status da PF.',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /** UPDATE - APENAS TB_TITULARES */
    public function update(Request $request, int $id_titular)
    {
        $validatedData = $request->validate([
            'nm_titular' =>      ['sometimes', 'nullable', 'string', 'max:150'],
            'dt_nascimento' =>   ['sometimes', 'nullable', 'date'],
            'nm_rnm'     =>      ['sometimes', 'nullable', 'string', 'max:11'],
            'id_consulado' =>    ['sometimes', 'nullable', 'integer'],
            'dt_validade' =>     ['sometimes', 'nullable', 'date'],
            'id_pf_status' =>    ['sometimes', 'required', 'integer'],
        ]);

        try {
            DB::beginTransaction();

            if (empty($validatedData)) {
                DB::commit();
                return response()->json(['message' => 'Nenhum campo para atualizar.'], 200);
            }

            // === ATUALIZAR APENAS TB_TITULARES ===
            DB::table('tb_titulares')
                ->where('id_titular', $id_titular)
                ->update(array_merge(
                    Arr::only($validatedData, [
                        'nm_titular', 'dt_nascimento', 'nm_rnm', 'id_consulado', 'dt_validade', 'id_pf_status'
                    ]),
                    ['updated_at' => now()]
                ));
            
            DB::commit();

            $updatedTitular = DB::table('tb_titulares')->where('id_titular', $id_titular)->first();

            return response()->json(['message' => 'Dados do titular atualizados com sucesso.', 'data' => $updatedTitular], 200);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Erro ao atualizar titular: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno ao salvar as alterações: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 🎯 MÉTODO PARA FORÇAR ATUALIZAÇÃO EM LOTE (mantido para compatibilidade)
     */
    public function atualizarClassificacoesEmLote()
    {
        try {
            // Buscar todos os titulares com pedidos de controle_prazo - COM FILTRO emp_ativa = 1
            $titularesParaAtualizar = DB::table('tb_titulares AS t')
                ->join('tb_unified_pedidos_titulares  AS pt', 't.id_titular', '=', 'pt.id_titular')
                ->join('tb_pedidos AS p', 'pt.id_pedido', '=', 'p.id_pedido')
                ->join('tb_empresas AS e', 'p.id_empresa', '=', 'e.id_empresa')
                ->join('tb_unified_vistos_servicos  AS vs', 'p.id_pedido', '=', 'vs.id_pedido')
                ->where('vs.controle_prazo', 1)
                ->where('e.emp_ativa', 1)
                ->select('t.id_titular', 'p.id_pedido')
                ->distinct()
                ->get();

            return response()->json([
                'message' => "Classificações gerenciadas por unified/consulta. Total de registros: {$titularesParaAtualizar->count()}"
            ]);

        } catch (Throwable $e) {
            Log::error('Erro ao verificar classificações: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno'], 500);
        }
    }

    /**
     * 🎯 MÉTODO DE DIAGNÓSTICO - VERIFICAR DADOS NA TABELA
     */
    public function diagnosticarDados(): JsonResponse
    {
        try {
            // Verificar se existem registros na tb_unified_vistos_servicos com controle_prazo = 1
            $dadosVistosServicos = DB::table('tb_unified_vistos_servicos')
                ->where('controle_prazo', 1)
                ->select(
                    DB::raw('COUNT(*) as total_registros'),
                    DB::raw('COUNT(DISTINCT id_pedido) as pedidos_unicos'),
                    DB::raw('COUNT(id_classif) as com_classificacao'),
                    DB::raw('COUNT(*) - COUNT(id_classif) as sem_classificacao')
                )
                ->first();

            // Verificar alguns exemplos
            $exemplos = DB::table('tb_unified_vistos_servicos AS vs')
                ->join('tb_unified_pedidos AS p', 'vs.id_pedido', '=', 'p.id_pedido')
                ->join('tb_empresas AS e', 'p.id_empresa', '=', 'e.id_empresa')
                ->where('vs.controle_prazo', 1)
                ->where('e.emp_ativa', 1)
                ->select(
                    'vs.id',
                    'vs.id_pedido',
                    'vs.controle_prazo',
                    'vs.id_classif',
                    'p.id_empresa',
                    'e.nm_empresa'
                )
                ->limit(5)
                ->get();

            return response()->json([
                'diagnostico' => $dadosVistosServicos,
                'exemplos' => $exemplos,
                'mensagem' => 'Diagnóstico completo'
            ]);

        } catch (Throwable $e) {
            return response()->json(['error' => 'Erro no diagnóstico: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 🎯 MÉTODOS ADICIONAIS PARA SUPORTE
     */
    public function testarConexao(): JsonResponse
    {
        try {
            $count = DB::table('tb_pedidos AS p')
                ->join('tb_empresas AS e', 'p.id_empresa', '=', 'e.id_empresa')
                ->join('tb_unified_vistos_servicos  AS vs', 'p.id_pedido', '=', 'vs.id_pedido')
                ->where('vs.controle_prazo', 1)
                ->where('e.emp_ativa', 1)
                ->count();

            return response()->json([
                'message' => 'Conexão OK',
                'registros_controle_prazo_empresas_ativas' => $count
            ]);
        } catch (Throwable $e) {
            return response()->json(['error' => 'Erro na conexão: ' . $e->getMessage()], 500);
        }
    }

    public function listarEmpresasPorTipo(): JsonResponse
    {
        try {
            $empresas = DB::table('tb_empresas')
                ->select('id_empresa', 'nm_empresa', 'tp_empresa')
                ->where('ativo', 1)
                ->where('emp_ativa', 1)
                ->orderBy('nm_empresa')
                ->get();

            return response()->json($empresas);
        } catch (Throwable $e) {
            return response()->json(['error' => 'Erro ao listar empresas: ' . $e->getMessage()], 500);
        }
    }
}