<?php

namespace App\Http\Controllers;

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
    private string $corteAbertura = '2025-10-01 00:00:00';
    
    // 🎯 VARIÁVEIS PARA CONTROLE DE RESIDÊNCIA
    private array $idsTemporario      = [1561,1562,1563,1564,1565,1566,1567,1568,1584,1727,1732,1747,1803];
    private array $idsPermanente      = [1570,1585,1739,1797];
    private array $idsIrregular       = [1575];
    //1576/1577 servicos na PF
    private array $idsManterExistente = [1569,1576,1577];

    // IDs de classificação
    private int $idClassifTemporario = 13;
    private int $idClassifPermanente = 12;
    private int $idClassifIrregular  = 16;

    // ==============================================================================

    /**
     * Constrói a Query base SIMPLIFICADA - APENAS EMPRESAS OS ATIVAS
     */
    private function buildBaseQuery(Request $request)
    {
        // Tratamento de datas '0000-00-00' ou vazias para NULL
        $dtValidadeCol  = "NULLIF(t.dt_validade, '0000-00-00')";
        $dtRenovacaoRaw = "DATE_SUB({$dtValidadeCol}, INTERVAL 90 DAY)";

        // 🎯 SUBQUERY ÚNICA para obter TODOS os dados do último pedido com controle_prazo = 1
        $subQueryUltimoPedidoCompleto = DB::table('tb_unified_pedidos_titulares  AS pt')
            ->select(
                'pt.id_titular',
                DB::raw('(SELECT p.id_pedido 
                         FROM tb_unified_pedidos    p
                         INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                         INNER JOIN tb_unified_vistos_servicos  vs ON p.id_pedido = vs.id_pedido
                         INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                         INNER JOIN tb_unified_pedidos_titulares  pt2 ON p.id_pedido = pt2.id_pedido
                         WHERE pt2.id_titular = pt.id_titular 
                         AND ls.controle_prazo = 1
                         AND e.emp_ativa = 1
                         ORDER BY p.dt_abertura DESC 
                         LIMIT 1) as id_pedido'),
                DB::raw('(SELECT vs.id_lst_servico 
                         FROM tb_unified_pedidos    p
                         INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                         INNER JOIN tb_unified_vistos_servicos  vs ON p.id_pedido = vs.id_pedido
                         INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                         INNER JOIN tb_unified_pedidos_titulares  pt2 ON p.id_pedido = pt2.id_pedido
                         WHERE pt2.id_titular = pt.id_titular 
                         AND ls.controle_prazo = 1
                         AND e.emp_ativa = 1
                         ORDER BY p.dt_abertura DESC 
                         LIMIT 1) as id_lst_servico_pedido'),
                DB::raw('(SELECT p.dt_abertura 
                         FROM tb_unified_pedidos    p
                         INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                         INNER JOIN tb_unified_vistos_servicos  vs ON p.id_pedido = vs.id_pedido
                         INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                         INNER JOIN tb_unified_pedidos_titulares  pt2 ON p.id_pedido = pt2.id_pedido
                         WHERE pt2.id_titular = pt.id_titular 
                         AND ls.controle_prazo = 1
                         AND e.emp_ativa = 1
                         ORDER BY p.dt_abertura DESC 
                         LIMIT 1) as dt_abertura'),
                DB::raw('(SELECT p.id_empresa 
                         FROM tb_unified_pedidos    p
                         INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                         INNER JOIN tb_unified_vistos_servicos  vs ON p.id_pedido = vs.id_pedido
                         INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                         INNER JOIN tb_unified_pedidos_titulares  pt2 ON p.id_pedido = pt2.id_pedido
                         WHERE pt2.id_titular = pt.id_titular 
                         AND ls.controle_prazo = 1
                         AND e.emp_ativa = 1
                         ORDER BY p.dt_abertura DESC 
                         LIMIT 1) as id_empresa'),
                DB::raw('(SELECT ls.id_classif 
                         FROM tb_unified_pedidos    p
                         INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                         INNER JOIN tb_unified_vistos_servicos  vs ON p.id_pedido = vs.id_pedido
                         INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                         INNER JOIN tb_unified_pedidos_titulares  pt2 ON p.id_pedido = pt2.id_pedido
                         WHERE pt2.id_titular = pt.id_titular 
                         AND ls.controle_prazo = 1
                         AND e.emp_ativa = 1
                         ORDER BY p.dt_abertura DESC 
                         LIMIT 1) as id_classif_servico')
            )
            ->groupBy('pt.id_titular');

        // 🎯 QUERY PRINCIPAL SIMPLIFICADA - APENAS JOINS ESSENCIAIS
        $baseQuery = DB::table('tb_titulares AS t')
            ->leftJoin('tb_consulados AS con', 't.id_consulado', '=', 'con.id_consulado')
            
            // JOIN com Subquery COMPLETA para obter todos os dados do pedido
            ->leftJoinSub($subQueryUltimoPedidoCompleto, 'upc', function ($join) {
                $join->on('t.id_titular', '=', 'upc.id_titular');
            })
            
            // JOIN com empresa - APENAS EMPRESAS ATIVAS
            ->leftJoin('tb_empresas AS e', function($join) {
                $join->on('upc.id_empresa', '=', 'e.id_empresa')
                     ->where('e.emp_ativa', 1);
            })
            
            // JOIN com classificação do titular
            ->leftJoin('tb_classif AS cls_titular', 't.id_classif', '=', 'cls_titular.id_classif')
            
            // JOIN com status PF
            ->leftJoin('tb_pf_status AS pfs', 't.id_pf_status', '=', 'pfs.id_pf_status')
            
            // JOIN com amparo legal
            ->leftJoin('tb_amparos AS amp', 't.id_amparo', '=', 'amp.id_amparo')

            // 🎯 FILTRO: garantir que temos um pedido com controle_prazo = 1
            ->whereNotNull('upc.id_pedido');

        // 🎯 FILTRO POR MODO (renovacao/atrasados)
        $modo = $request->query('modo', 'todos');
        
        if ($modo === 'renovacao') {
            $mesesAlvo = $this->getMesesRenovacaoAlvo();
            
            $baseQuery->where(function($query) use ($mesesAlvo, $dtValidadeCol) {
                foreach ($mesesAlvo as $mesAlvo) {
                    $query->orWhere(function($q) use ($mesAlvo, $dtValidadeCol) {
                        $q->whereRaw("YEAR({$dtValidadeCol}) = ?", [$mesAlvo['ano']])
                          ->whereRaw("MONTH({$dtValidadeCol}) = ?", [$mesAlvo['mes']]);
                    });
                }
            });
                    
        } elseif ($modo === 'atrasados') {
            $baseQuery->where(function($query) use ($dtValidadeCol) {
                $query->whereRaw("{$dtValidadeCol} IS NOT NULL")
                      ->whereRaw("{$dtValidadeCol} < ?", [now()->format('Y-m-d')]);
            });
        }

        // 🎯 SQLs para classificação
        $classificacaoFinalSql = $this->getClassificacaoFinalSql();
        $idClassificacaoFinalSql = $this->getIdClassificacaoFinalSql();

        return $baseQuery->select(
            // ✅ CAMPOS RELEVANTES DO TB_TITULARES
            't.id_titular',
            't.nm_titular',
            't.nm_rnm',
            't.dt_nascimento', 
            't.dt_validade',
            't.dt_entrada',
            't.id_consulado',
            't.id_amparo',
            't.id_classif',
            't.id_pf_status',
            
            // Dados do Consulado
            'con.nm_consulado',
            
            // 🎯 DADOS PRINCIPAIS DO PEDIDO (via subquery)
            'upc.id_pedido',
            'upc.dt_abertura',
            'upc.id_empresa',
            
            // Dados da Empresa
            'e.nm_empresa',
            
            // 🎯 DADOS DO SERVIÇO (via subquery)
            'upc.id_lst_servico_pedido as id_lst_servico',
            DB::raw("(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido) as nm_lst_servico"),
            DB::raw("1 as controle_prazo"), // ✅ SEMPRE 1
            'upc.id_classif_servico',
            DB::raw("(SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico) as nm_classif_servico"),
            'upc.id_lst_servico_pedido',
            
            // 🎯 DADOS DA CLASSIFICAÇÃO
            'cls_titular.nm_classif as nm_classif_titular',
            
            // 🎯 CLASSIFICAÇÃO FINAL CALCULADA
            DB::raw("{$classificacaoFinalSql} as nm_classif"),
            DB::raw("{$idClassificacaoFinalSql} as id_classif"),
            
            // Dados do Amparo Legal
            'amp.nm_amparo',
            
            // Status PF
            'pfs.nm_status_pf',
            
            // Data de renovação calculada
            DB::raw("{$dtRenovacaoRaw} AS dt_renovacao")
        );
    }

    /**
     * 🎯 LÓGICA ATUALIZADA COM TODAS AS REGRAS
     */
    private function getClassificacaoFinalSql(): string
    {
        $idsTemporario = implode(',', $this->idsTemporario);
        $idsPermanente = implode(',', $this->idsPermanente);
        $idsIrregular = implode(',', $this->idsIrregular);
        $idsManterExistente = implode(',', $this->idsManterExistente);
        
        return "
            CASE 
                -- 🎯 SERVIÇOS QUE DEFINEM TEMPORÁRIA
                WHEN upc.id_lst_servico_pedido IN ({$idsTemporario}) THEN 'TEMPORÁRIA'
                
                -- 🎯 SERVIÇOS QUE DEFINEM PERMANENTE
                WHEN upc.id_lst_servico_pedido IN ({$idsPermanente}) THEN 'PERMANENTE'
                
                -- 🎯 SERVIÇOS QUE DEFINEM IRREGULAR
                WHEN upc.id_lst_servico_pedido IN ({$idsIrregular}) THEN 'CANCELADA'
                
                -- 🎯 SERVIÇOS QUE MANTÊM O EXISTENTE (não alteram classificação)
                WHEN upc.id_lst_servico_pedido IN ({$idsManterExistente}) THEN cls_titular.nm_classif
                
                -- 🎯 PARA TODOS OS OUTROS, USA A CLASSIFICAÇÃO DO SERVIÇO
                ELSE COALESCE(
                    (SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico),
                    cls_titular.nm_classif
                )
            END
        ";
    }

    /**
     * 🎯 LÓGICA ATUALIZADA PARA ID DA CLASSIFICAÇÃO
     */
    private function getIdClassificacaoFinalSql(): string
    {
        $idsTemporario = implode(',', $this->idsTemporario);
        $idsPermanente = implode(',', $this->idsPermanente);
        $idsIrregular = implode(',', $this->idsIrregular);
        $idsManterExistente = implode(',', $this->idsManterExistente);
        
        return "
            CASE 
                -- 🎯 SERVIÇOS QUE DEFINEM TEMPORÁRIO
                WHEN upc.id_lst_servico_pedido IN ({$idsTemporario}) THEN {$this->idClassifTemporario}
                
                -- 🎯 SERVIÇOS QUE DEFINEM PERMANENTE
                WHEN upc.id_lst_servico_pedido IN ({$idsPermanente}) THEN {$this->idClassifPermanente}
                
                -- 🎯 SERVIÇOS QUE DEFINEM IRREGULAR
                WHEN upc.id_lst_servico_pedido IN ({$idsIrregular}) THEN {$this->idClassifIrregular}
                
                -- 🎯 SERVIÇOS QUE MANTÊM O EXISTENTE (não alteram)
                WHEN upc.id_lst_servico_pedido IN ({$idsManterExistente}) THEN t.id_classif
                
                -- 🎯 PARA TODOS OS OUTROS, USA A CLASSIFICAÇÃO DO SERVIÇO
                ELSE COALESCE(upc.id_classif_servico, t.id_classif)
            END
        ";
    }

    /** Normaliza retorno para o front */
    private function mapPaginator($paginator)
    {
        $collection = $paginator->getCollection()->transform(function ($row) {
            $fmt = function ($v) {
                if (!$v || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') return null;
                try { return Carbon::parse($v)->format('Y-m-d'); } catch (Throwable $e) { return null; }
            };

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
                
                // 🎯 CLASSIFICAÇÃO E STATUS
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
            ];
        });

        $paginator->setCollection($collection);
        return ['data' => $paginator->items(), 'total' => $paginator->total()];
    }
    
    /**
     * 🎯 CALCULA MESES DE RENOVAÇÃO ALVO (3, 4 e 5 meses à frente)
     */
    private function getMesesRenovacaoAlvo()
    {
        $hoje = Carbon::now();
        
        $meses = [];
        for ($i = 3; $i <= 5; $i++) {
            $dataAlvo = $hoje->copy()->addMonths($i);
            $meses[] = ['mes' => $dataAlvo->month, 'ano' => $dataAlvo->year];
        }
        
        return $meses;
    }

    /** GET /api/prazos-controle (admin) */
    public function index(Request $request): JsonResponse
    {
        try {
            $base = $this->buildBaseQuery($request);

            // 🔍 FILTRO DE PESQUISA
            if ($search = $request->query('search')) {
                $like = '%' . addcslashes($search, '%_') . '%';
                
                if (is_numeric($search)) {
                    $base->where(function($q) use ($search) {
                        $q->where('t.id_titular', '=', (int)$search);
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
            
            // ORDENAÇÃO
            $sortBy = $request->query('sortBy', 'id_titular');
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
                'id_pedido'  => 'upc.id_pedido',
                'id_empresa' => 'e.id_empresa',
                'id_lst_servico' => 'upc.id_lst_servico_pedido',
            ];
            
            $base->orderBy($map[$sortBy] ?? 't.id_titular', $sortType);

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

            $base = $this->buildBaseQuery($request)
                         ->where('e.id_empresa', $user->id_empresa)
                         ->where('e.emp_ativa', 1);

            // 🔍 FILTRO DE PESQUISA
            if ($search = trim((string) $request->query('search',''))) {
                if (is_numeric($search)) {
                     $base->where(function($q) use ($search) {
                         $q->where('t.id_titular', '=', (int)$search);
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
            $sortBy = $request->query('sortBy', 'id_titular');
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
                'id_pedido'  => 'upc.id_pedido',
                'id_empresa' => 'e.id_empresa',
                'id_lst_servico' => 'upc.id_lst_servico_pedido',
            ];
            
            $base->orderBy($map[$sortBy] ?? 't.id_titular', $sortType);

            $paginated = $base->paginate($rowsPerPage);
            return response()->json($this->mapPaginator($paginated));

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
                ->update(Arr::only($validatedData, [
                    'nm_titular', 'dt_nascimento', 'nm_rnm', 'id_consulado', 'dt_validade', 'id_pf_status'
                ]));
            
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
     * 🎯 MÉTODO ATUALIZADO PARA ATUALIZAR CLASSIFICAÇÃO
     */
    public function atualizarClassificacaoTitular($id_pedido)
    {
        try {
            // Buscar dados do pedido e serviço - COM FILTRO emp_ativa = 1
            $dadosPedido = DB::table('tb_pedidos AS p')
                ->join('tb_empresas AS e', 'p.id_empresa', '=', 'e.id_empresa')
                ->join('tb_unified_vistos_servicos  AS vs', 'p.id_pedido', '=', 'vs.id_pedido')
                ->join('tb_lista_servicos AS ls', 'vs.id_lst_servico', '=', 'ls.id_lst_servico')
                ->join('tb_unified_pedidos_titulares  AS pt', 'p.id_pedido', '=', 'pt.id_pedido')
                ->leftJoin('tb_classif AS cls', 'ls.id_classif', '=', 'cls.id_classif')
                ->where('p.id_pedido', $id_pedido)
                ->where('ls.controle_prazo', 1)
                ->where('e.emp_ativa', 1)
                ->select(
                    'pt.id_titular', 
                    'vs.id_lst_servico', 
                    'ls.id_classif as id_classif_servico',
                    'cls.nm_classif as nm_classif_servico'
                )
                ->first();

            if (!$dadosPedido) {
                Log::warning("Pedido {$id_pedido} não encontrado, sem controle_prazo = 1 ou empresa inativa");
                return false;
            }

            // 🎯 APLICAR TODAS AS REGRAS
            $idClassificacaoFinal = $this->calcularClassificacaoFinal(
                $dadosPedido->id_lst_servico,
                $dadosPedido->id_titular,
                $dadosPedido->id_classif_servico
            );

            // Atualizar tb_titulares
            DB::table('tb_titulares')
                ->where('id_titular', $dadosPedido->id_titular)
                ->update([
                    'id_classif' => $idClassificacaoFinal,
                    'updated_at' => now()
                ]);
            
            Log::info("Classificação atualizada para titular {$dadosPedido->id_titular}: {$idClassificacaoFinal} (serviço: {$dadosPedido->id_lst_servico})");
            return true;

        } catch (Throwable $e) {
            Log::error('Erro ao atualizar classificação do titular: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 🎯 CALCULA CLASSIFICAÇÃO FINAL COM TODAS AS REGRAS
     */
    private function calcularClassificacaoFinal($id_lst_servico, $id_titular, $id_classif_servico = null)
    {
        // Buscar classificação atual do titular
        $titular = DB::table('tb_titulares')
            ->where('id_titular', $id_titular)
            ->first();

        if (!$titular) {
            return null;
        }

        // 🎯 APLICAR REGRAS NA ORDEM DE PRIORIDADE
        
        // 1. SERVIÇOS QUE DEFINEM TEMPORÁRIO
        if (in_array($id_lst_servico, $this->idsTemporario)) {
            return $this->idClassifTemporario;
        }
        
        // 2. SERVIÇOS QUE DEFINEM PERMANENTE
        if (in_array($id_lst_servico, $this->idsPermanente)) {
            return $this->idClassifPermanente;
        }
        
        // 3. SERVIÇOS QUE DEFINEM IRREGULAR
        if (in_array($id_lst_servico, $this->idsIrregular)) {
            return $this->idClassifIrregular;
        }
        
        // 4. SERVIÇOS QUE MANTÊM O EXISTENTE (não alteram)
        if (in_array($id_lst_servico, $this->idsManterExistente)) {
            return $titular->id_classif;
        }
        
        // 5. SE NÃO ENCAIXAR EM NENHUM, USA A CLASSIFICAÇÃO DO SERVIÇO (se existir)
        if ($id_classif_servico) {
            return $id_classif_servico;
        }
        
        // 6. SE NADA DISSO, MANTÉM A CLASSIFICAÇÃO ATUAL
        return $titular->id_classif;
    }

    /**
     * 🎯 MÉTODO PARA FORÇAR ATUALIZAÇÃO EM LOTE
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
                ->join('tb_lista_servicos AS ls', 'vs.id_lst_servico', '=', 'ls.id_lst_servico')
                ->where('ls.controle_prazo', 1)
                ->where('e.emp_ativa', 1)
                ->select('t.id_titular', 'p.id_pedido')
                ->distinct()
                ->get();

            $atualizados = 0;
            foreach ($titularesParaAtualizar as $titular) {
                if ($this->atualizarClassificacaoTitular($titular->id_pedido)) {
                    $atualizados++;
                }
            }

            return response()->json([
                'message' => "Classificações atualizadas: {$atualizados} de {$titularesParaAtualizar->count()}"
            ]);

        } catch (Throwable $e) {
            Log::error('Erro ao atualizar classificações em lote: ' . $e->getMessage());
            return response()->json(['message' => 'Erro interno'], 500);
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
                ->join('tb_lista_servicos AS ls', 'vs.id_lst_servico', '=', 'ls.id_lst_servico')
                ->where('ls.controle_prazo', 1)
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
                ->where('emp_ativa', 1) // ✅ APENAS EMPRESAS ATIVAS
                ->orderBy('nm_empresa')
                ->get();

            return response()->json($empresas);
        } catch (Throwable $e) {
            return response()->json(['error' => 'Erro ao listar empresas: ' . $e->getMessage()], 500);
        }
    }
}