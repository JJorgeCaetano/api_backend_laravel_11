<?php

namespace App\Http\Controllers;

use App\Repositories\PrazoRepository;
use App\Repositories\PrazoRepositoryxx;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Throwable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class PrazoController extends Controller
{
    private string $corteAbertura = '2025-11-01 00:00:00';

    private PrazoRepository $prazoRepository;

    public function __construct(PrazoRepository $prazoRepository)
    {
        $this->prazoRepository = $prazoRepository;
    }

    /** Normaliza retorno para o front */
    private function mapPaginator($paginator)
    {
        $collection = $paginator->getCollection()->transform(function ($row) {
            $fmt = function ($v) {
                if (!$v || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') return null;
                try { return Carbon::parse($v)->format('Y-m-d'); } catch (Throwable $e) { return null; }
            };

            // 🎯 DETERMINAR SE DEVE APLICAR COR ROXA NAS DATAS
            $aplicarCorRoxa = false;
            
            if ($row->dt_abertura) {
                try {
                    $dataAbertura = Carbon::parse($row->dt_abertura);
                    $corteAbertura = Carbon::parse($this->corteAbertura);
                    $ehPedidoNovo = $dataAbertura->greaterThanOrEqualTo($corteAbertura);
                    
                    // 🎯 VERIFICAR SE A DT_VALIDADE FOI ALTERADA RECENTEMENTE (últimos 30 dias)
                    $dtValidadeAlteradaRecentemente = false;
                    if ($row->updated_at) {
                        try {
                            $dataAtualizacao = Carbon::parse($row->updated_at);
                            $trintaDiasAtras = Carbon::now()->subDays(30);
                            $dtValidadeAlteradaRecentemente = $dataAtualizacao->greaterThan($trintaDiasAtras);
                        } catch (Throwable $e) {
                            $dtValidadeAlteradaRecentemente = false;
                        }
                    }
                    
                    $aplicarCorRoxa = $ehPedidoNovo && !$dtValidadeAlteradaRecentemente;
                } catch (Throwable $e) {
                    $aplicarCorRoxa = false;
                }
            }

            return [
                // 🎯 IDENTIFICAÇÃO
                'id_titular' => $row->id_pedido ? (int) $row->id_pedido : (int) $row->id_titular,
                'id_titular_original' => (int) $row->id_titular,
                
                // ✅ CAMPOS RELEVANTES
                'nm_titular' => (string) ($row->nm_titular ?? ''),
                'nm_rnm' => $row->nm_rnm ?? null,
                'dt_nascimento'  => $fmt($row->dt_nascimento),
                'dt_validade' => $fmt($row->dt_validade),
                'dt_entrada' => $fmt($row->dt_entrada),
                'id_consulado' => $row->id_consulado !== null ? (int) $row->id_consulado : null,
                'nm_consulado' => (string) ($row->nm_consulado ?? ''),
                
                // 🎯 DADOS PRINCIPAIS DO PEDIDO
                'id_unified_pedido' => $row->id_unified_pedido ? (int) $row->id_unified_pedido : null,
                'id_pedido' => $row->id_pedido ? (int) $row->id_pedido : null,
                'dt_abertura'  => $fmt($row->dt_abertura),
                'id_empresa' => $row->id_empresa ? (int) $row->id_empresa : null,
                'nm_empresa' => (string) ($row->nm_empresa ?? ''),
                
                // 🎯 DADOS DO SERVIÇO
                'id_lst_servico' => $row->id_lst_servico ? (int) $row->id_lst_servico : null,
                'id_lst_servico_pedido' => $row->id_lst_servico_pedido ? (int) $row->id_lst_servico_pedido : null,
                'nm_lst_servico' => (string) ($row->nm_lst_servico ?? 'N/A'),
                'controle_prazo' => (int) ($row->controle_prazo ?? 1),
                'id_classif_servico' => $row->id_classif_servico ? (int) $row->id_classif_servico : null,
                'nm_classif_servico' => (string) ($row->nm_classif_servico ?? 'N/A'),
                'dt_validade_servico' => $fmt($row->dt_validade_servico),
                
                // 🎯 CLASSIFICAÇÃO E STATUS (JÁ APLICANDO REGRA 19 → 12/13 NA QUERY)
                'id_classif' => $row->id_classif ? (int) $row->id_classif : null,
                'nm_classif' => (string) ($row->nm_classif ?? 'N/A'),
                'nm_classif_titular' => (string) ($row->nm_classif_titular ?? 'N/A'),
                
                // Amparo Legal
                'id_amparo' => $row->id_amparo ? (int) $row->id_amparo : null,
                'nm_amparo' => (string) ($row->nm_amparo ?? 'N/A'),
                
                // Status PF
                'id_pf_status' => $row->id_pf_status ? (int) $row->id_pf_status : null,
                'nm_status_pf' => (string) ($row->nm_status_pf ?? 'N/A'),
                
                'dt_renovacao' => isset($row->dt_renovacao) ? $fmt($row->dt_renovacao) : null,
                'updated_at' => $row->updated_at,
                
                // 🎯 CAMPOS PARA CONTROLE DE CORES
                'aplicar_cor_roxo_dt_validade' => $aplicarCorRoxa,
                'aplicar_cor_roxo_dt_renovacao' => $aplicarCorRoxa,
                'cor_dt_validade' => $aplicarCorRoxa ? 'roxo' : 'padrao',
                'cor_dt_renovacao' => $aplicarCorRoxa ? 'roxo' : 'padrao'
            ];
        });

        $paginator->setCollection($collection);
        return ['data' => $paginator->items(), 'total' => $paginator->total()];
    }

    /** GET /api/prazos-controle (admin) */
    public function index(Request $request): JsonResponse
    {
        try {
            // 🔁 usa a query base do repositório
            $base = $this->prazoRepository->buildBaseQuery($request);

            // 🔍 FILTRO DE PESQUISA
            if ($search = $request->query('search')) {
                $like = '%' . addcslashes($search, '%_') . '%';
                
                if (is_numeric($search)) {
                    $base->where(function($q) use ($search) {
                        $q->where('t.id_titular', '=', (int)$search);
                        $q->orWhere('upc.id_unified_pedido', '=', (int)$search);
                        $q->orWhere('upc.id_pedido', '=', (int)$search); 
                    });
                } else {
                    $base->where(function ($w) use ($like) {
                        $w->where('t.nm_titular', 'like', $like)
                          ->orWhere('t.nm_rnm', 'like', $like)
                          ->orWhere('t.passaport', 'like', $like)
                          ->orWhere('con.nm_consulado', 'like', $like)
                          ->orWhere('e.nm_empresa', 'like', $like)
                          ->orWhere(DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'), 'like', $like)
                          ->orWhere('amp.nm_amparo', 'like', $like)
                          ->orWhere('pfs.nm_status_pf', 'like', $like)
                          ->orWhere('cls_titular.nm_classif', 'like', $like);
                    });
                }
                
                Log::info("Pesquisa aplicada em titulares: '{$search}'");
            }

            $dtRenovacaoRaw = "DATE_SUB(NULLIF(t.dt_validade, '0000-00-00'), INTERVAL 90 DAY)";
            
            // 🗓️ FILTRO POR PERÍODO DE RENOVAÇÃO (opcional)
            $ini = $request->query('data_inicio_renovacao');
            $fim = $request->query('data_fim_renovacao');

            if ($ini && $fim) {
                $base->whereBetween(DB::raw($dtRenovacaoRaw), [$ini, $fim]);
            } elseif ($ini) {
                $base->where(DB::raw($dtRenovacaoRaw), '>=', $ini);
            } elseif ($fim) {
                $base->where(DB::raw($dtRenovacaoRaw), '<=', $fim);
            }
            
            // ORDENAÇÃO - id_unified_pedido DESC por padrão
            $sortBy = $request->query('sortBy', 'id_unified_pedido');
            $sortType = strtolower($request->query('sortType', 'desc')) === 'asc' ? 'asc' : 'desc';
            $rows = (int) $request->query('per_page', $request->query('rowsPerPage', 10));

            $map = [
                'id_titular' => 't.id_titular',
                'nm_titular' => 't.nm_titular',
                'nm_rnm' => 't.nm_rnm',
                'dt_validade'  => 't.dt_validade',
                'nm_consulado' => 'con.nm_consulado',
                'nm_empresa' => 'e.nm_empresa',
                'nm_classif' => 'nm_classif',
                'nm_pf_status' => 'pfs.nm_status_pf',
                'nm_lst_servico'=> DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'),
                'nm_amparo' => 'amp.nm_amparo',
                'dt_renovacao' => DB::raw($dtRenovacaoRaw),
                'dt_entrada' => 't.dt_entrada', 
                'passaport'  => 't.passaport', 
                'id_unified_pedido'  => 'upc.id_unified_pedido',
                'id_pedido'  => 'upc.id_pedido',
                'id_empresa' => 'e.id_empresa',
                'id_lst_servico' => 'upc.id_lst_servico_pedido',
                'id_abertura' => 'upc.dt_abertura',
            ];
            
            $base->orderBy($map[$sortBy] ?? 'upc.id_unified_pedido', $sortType);

            $paginated = $base->paginate($rows);
            return response()->json($this->mapPaginator($paginated));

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

            $base = $this->prazoRepository
                         ->buildBaseQuery($request)
                         ->where('e.id_empresa', $user->id_empresa)
                         ->where('e.emp_ativa', 1);

            // 🔍 FILTRO DE PESQUISA
            if ($search = trim((string) $request->query('search',''))) {
                if (is_numeric($search)) {
                     $base->where(function($q) use ($search) {
                         $q->where('t.id_titular', '=', (int)$search);
                         $q->orWhere('upc.id_unified_pedido', '=', (int)$search);
                         $q->orWhere('upc.id_pedido', '=', (int)$search);
                     });
                } else {
                    $like = '%' . addcslashes($search, '%_') . '%';
                    $base->where(function ($w) use ($like) {
                        $w->where('t.nm_titular', 'like', $like)
                          ->orWhere('t.nm_rnm', 'like', $like)
                          ->orWhere('t.passaport', 'like', $like)
                          ->orWhere('con.nm_consulado', 'like', $like)
                          ->orWhere(DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'), 'like', $like)
                          ->orWhere('amp.nm_amparo', 'like', $like)
                          ->orWhere('pfs.nm_status_pf', 'like', $like)
                          ->orWhere('cls_titular.nm_classif', 'like', $like);
                    });
                }
            }

            $dtRenovacaoRaw = "DATE_SUB(NULLIF(t.dt_validade, '0000-00-00'), INTERVAL 90 DAY)";
            
            $ini = $request->query('data_inicio_renovacao');
            $fim = $request->query('data_fim_renovacao');

            if ($ini && $fim) {
                $base->whereBetween(DB::raw($dtRenovacaoRaw), [$ini, $fim]);
            } elseif ($ini) {
                $base->where(DB::raw($dtRenovacaoRaw), '>=', $ini);
            } elseif ($fim) {
                $base->where(DB::raw($dtRenovacaoRaw), '<=', $fim);
            }

            // ORDENAÇÃO
            $sortBy = $request->query('sortBy', 'id_unified_pedido');
            $sortType = strtolower($request->query('sortType', 'desc')) === 'asc' ? 'asc' : 'desc';
            $rowsPerPage = (int) $request->query('per_page', $request->query('rowsPerPage', 10));

            $map = [
                'id_titular' => 't.id_titular',
                'nm_titular' => 't.nm_titular',
                'nm_rnm' => 't.nm_rnm',
                'dt_validade' => 't.dt_validade',
                'nm_consulado' => 'con.nm_consulado',
                'nm_empresa' => 'e.nm_empresa',
                'nm_classif' => 'nm_classif',
                'nm_pf_status' => 'pfs.nm_status_pf',
                'nm_lst_servico'=> DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'),
                'nm_amparo' => 'amp.nm_amparo',
                'dt_renovacao' => DB::raw($dtRenovacaoRaw),
                'dt_entrada' => 't.dt_entrada', 
                'passaport'  => 't.passaport', 
                'id_unified_pedido'  => 'upc.id_unified_pedido',
                'id_pedido'  => 'upc.id_pedido',
                'id_empresa' => 'e.id_empresa',
                'id_lst_servico' => 'upc.id_lst_servico_pedido',
                'id_abertura' => 'upc.dt_abertura',
            ];
            
            $base->orderBy($map[$sortBy] ?? 'upc.id_unified_pedido', $sortType);

            $paginated = $base->paginate($rowsPerPage);
            return response()->json($this->mapPaginator($paginated));

        } catch (Throwable $e) {
            Log::error('Erro no método indexPrazosEmpresas: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno: ' . $e->getMessage()], 500);
        }
    }

    // ───────────────── OUTROS MÉTODOS (sem mudança de lógica) ─────────────────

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

    public function atualizarClassificacoesEmLote()
    {
        try {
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

    public function diagnosticarDados(): JsonResponse
    {
        try {
            $dadosVistosServicos = DB::table('tb_unified_vistos_servicos')
                ->where('controle_prazo', 1)
                ->select(
                    DB::raw('COUNT(*) as total_registros'),
                    DB::raw('COUNT(DISTINCT id_pedido) as pedidos_unicos'),
                    DB::raw('COUNT(id_classif) as com_classificacao'),
                    DB::raw('COUNT(*) - COUNT(id_classif) as sem_classificacao')
                )
                ->first();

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
