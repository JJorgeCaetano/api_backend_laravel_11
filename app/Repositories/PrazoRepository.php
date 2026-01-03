<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class PrazoRepository
{
    /** Corte para “pedido novo” nas regras auxiliares */
    private string $corteAbertura = '2025-11-01 00:00:00';

    /** =========================
     *  CLASSIFICAÇÕES (IDs)
     *  ========================= */
    private const ID_CLASSIF_PERMANENTE  = 12;
    private const ID_CLASSIF_TEMPORARIO  = 13;
    private const ID_CLASSIF_CANCELADA   = 16;
    private const ID_CLASSIF_NAO_ALTERA  = 19;

    /** Conjunto usado para incluir titulares sem pedido unified */
    private function idsClassifTitularSemPedido(): array
    {
        return [
            self::ID_CLASSIF_PERMANENTE,   // 12
            self::ID_CLASSIF_TEMPORARIO,   // 13
            self::ID_CLASSIF_CANCELADA,    // 16 (CANCELADA) ✅
            self::ID_CLASSIF_NAO_ALTERA,   // 19 (NÃO ALTERA)
        ];
    }

    /** Conjunto para buscar residência anterior (somente 12 e 13) */
    private function idsClassifHistoricoElegivel(): array
    {
        return [
            self::ID_CLASSIF_PERMANENTE, // 12
            self::ID_CLASSIF_TEMPORARIO, // 13
        ];
    }

    /** Converte IDs em string “1,2,3” para IN(...) */
    private function idsToSqlList(array $ids): string
    {
        return implode(',', array_map('intval', $ids));
    }

    /**
     * Método auxiliar para gerar subselects SEM filtro de corte
     */
    private function getSubSelectSql($field, $alias = null)
    {
        $aliasSql = $alias ? " as {$alias}" : "";
        return "(SELECT {$field} 
                 FROM tb_unified_pedidos p
                 INNER JOIN tb_empresas e ON p.id_empresa = e.id_empresa
                 INNER JOIN tb_unified_vistos_servicos vs ON p.id_pedido = vs.id_pedido
                 INNER JOIN tb_lista_servicos ls ON vs.id_lst_servico = ls.id_lst_servico
                 INNER JOIN tb_unified_pedidos_titulares pt2 ON p.id_pedido = pt2.id_pedido
                 WHERE pt2.id_titular = pt.id_titular 
                   AND vs.controle_prazo = 1
                   AND e.emp_ativa = 1
                 ORDER BY p.id DESC 
                 LIMIT 1){$aliasSql}";
    }

    /**
     * Constrói a Query base SIMPLIFICADA - APENAS EMPRESAS ATIVAS
     */
    public function buildBaseQuery(Request $request)
    {
        // Datas '0000-00-00' => NULL
        $dtValidadeCol  = "NULLIF(t.dt_validade, '0000-00-00')";
        $dtRenovacaoRaw = "DATE_SUB({$dtValidadeCol}, INTERVAL 90 DAY)";

        // Último pedido unified (controle_prazo = 1)
        $subQueryUltimoPedidoCompleto = DB::table('tb_unified_pedidos_titulares AS pt')
            ->select(
                'pt.id_titular',
                DB::raw($this->getSubSelectSql('p.id', 'id_unified_pedido')),
                DB::raw($this->getSubSelectSql('p.id_pedido', 'id_pedido')),
                DB::raw($this->getSubSelectSql('vs.id_lst_servico', 'id_lst_servico_pedido')),
                DB::raw($this->getSubSelectSql('p.dt_abertura', 'dt_abertura')),
                DB::raw($this->getSubSelectSql('p.id_empresa', 'id_empresa')),
                DB::raw($this->getSubSelectSql('vs.id_classif', 'id_classif_servico')),
                DB::raw($this->getSubSelectSql('vs.dt_validade', 'dt_validade_servico'))
            )
            ->groupBy('pt.id_titular');

        $baseQuery = DB::table('tb_titulares AS t')
            ->leftJoin('tb_consulados AS con', 't.id_consulado', '=', 'con.id_consulado')

            ->leftJoinSub($subQueryUltimoPedidoCompleto, 'upc', function ($join) {
                $join->on('t.id_titular', '=', 'upc.id_titular');
            })

            // Empresa ativa
            ->leftJoin('tb_empresas AS e', function($join) {
                $join->on('upc.id_empresa', '=', 'e.id_empresa')
                     ->where('e.emp_ativa', 1);
            })

            // Classificação do titular, status PF e amparo
            ->leftJoin('tb_classif AS cls_titular', 't.id_classif', '=', 'cls_titular.id_classif')
            ->leftJoin('tb_pf_status AS pfs', 't.id_pf_status', '=', 'pfs.id_pf_status')
            ->leftJoin('tb_amparos AS amp', 't.id_amparo', '=', 'amp.id_amparo')

            // Incluir quem tem pedido unified OU certas classificações (12,13,16,19)
            ->where(function($query) {
                $query->whereNotNull('upc.id_unified_pedido')
                      ->orWhereIn('t.id_classif', $this->idsClassifTitularSemPedido());
            });

        // Filtro por modo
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

        // listas para IN(...) nos CASEs
        $idsHistList = $this->idsToSqlList($this->idsClassifHistoricoElegivel());

        return $baseQuery->select(
            // Titular
            't.id_titular',
            't.nm_titular',
            't.nm_rnm',
            't.dt_nascimento',
            't.dt_validade',
            't.dt_entrada',
            't.id_consulado',
            't.id_amparo',
            't.id_classif', // classificação do titular (crua)
            't.id_pf_status',
            't.updated_at',

            // Consulado
            'con.nm_consulado',

            // Pedido unified
            'upc.id_unified_pedido',
            'upc.id_pedido',
            'upc.dt_abertura',
            'upc.id_empresa',

            // Empresa
            'e.nm_empresa',

            // Serviço (via subquery)
            'upc.id_lst_servico_pedido as id_lst_servico',
            DB::raw("(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido) as nm_lst_servico"),
            DB::raw("1 as controle_prazo"),
            'upc.id_classif_servico',
            DB::raw("(SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico) as nm_classif_servico"),
            'upc.id_lst_servico_pedido',
            'upc.dt_validade_servico',

            // Classificação (titular)
            'cls_titular.nm_classif as nm_classif_titular',

            // Classificação FINAL (regra 19 = “não altera” busca 12/13)
            DB::raw("
                CASE 
                    WHEN upc.id_classif_servico = " . self::ID_CLASSIF_NAO_ALTERA . " THEN
                        COALESCE(
                            (
                                SELECT c.nm_classif
                                FROM tb_classif c
                                WHERE c.id_classif = (
                                    SELECT u2.id_classif
                                    FROM tb_unified_vistos_servicos u2
                                    JOIN tb_unified_pedidos p2 
                                          ON p2.id_pedido = u2.id_pedido
                                    JOIN tb_unified_pedidos_titulares pt2 
                                          ON pt2.id_pedido = p2.id_pedido
                                    WHERE pt2.id_titular = t.id_titular
                                      AND u2.controle_prazo = 1
                                      AND u2.id_classif IN (" . $idsHistList . ")
                                    ORDER BY u2.dt_validade DESC, u2.id DESC
                                    LIMIT 1
                                )
                            ),
                            (SELECT nm_classif FROM tb_classif WHERE id_classif = t.id_classif),
                            (SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico)
                        )
                    ELSE
                        COALESCE(
                            (SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico),
                            (SELECT nm_classif FROM tb_classif WHERE id_classif = t.id_classif)
                        )
                END AS nm_classif
            "),
            DB::raw("
                CASE 
                    WHEN upc.id_classif_servico = " . self::ID_CLASSIF_NAO_ALTERA . " THEN
                        COALESCE(
                            (
                                SELECT u2.id_classif
                                FROM tb_unified_vistos_servicos u2
                                JOIN tb_unified_pedidos p2 
                                      ON p2.id_pedido = u2.id_pedido
                                JOIN tb_unified_pedidos_titulares pt2 
                                      ON pt2.id_pedido = p2.id_pedido
                                WHERE pt2.id_titular = t.id_titular
                                  AND u2.controle_prazo = 1
                                  AND u2.id_classif IN (" . $idsHistList . ")
                                ORDER BY u2.dt_validade DESC, u2.id DESC
                                LIMIT 1
                            ),
                            t.id_classif,
                            upc.id_classif_servico
                        )
                    ELSE
                        COALESCE(upc.id_classif_servico, t.id_classif)
                END AS id_classif
            "),

            // Amparo
            'amp.nm_amparo',

            // Status PF
            'pfs.nm_status_pf',

            // Data de renovação calculada
            DB::raw("{$dtRenovacaoRaw} AS dt_renovacao")
        );
    }

    /**
     * Aplica filtros de busca na query
     */
    public function applySearchFilter($baseQuery, $search)
    {
        if (!$search) {
            return $baseQuery;
        }

        $like = '%' . addcslashes($search, '%_') . '%';

        if (is_numeric($search)) {
            $baseQuery->where(function($q) use ($search) {
                $q->where('t.id_titular', '=', (int)$search);
                $q->orWhere('upc.id_unified_pedido', '=', (int)$search);
                $q->orWhere('upc.id_pedido', '=', (int)$search);
            });
        } else {
            $baseQuery->where(function ($w) use ($like) {
                $w->where('t.nm_titular', 'like', $like)
                  ->orWhere('t.nm_rnm', 'like', $like)
                  ->orWhere('t.passaport', 'like', $like)
                  ->orWhere('con.nm_consulado', 'like', $like)
                  ->orWhere('e.nm_empresa', 'like', $like)
                  ->orWhere(DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'), 'like', $like)
                  ->orWhere('amp.nm_amparo', 'like', $like)
                  ->orWhere('pfs.nm_status_pf', 'like', $like)
                  ->orWhere('cls_titular.nm_classif', 'like', $like)
                  ->orWhere(DB::raw('
                    CASE 
                        WHEN upc.id_classif_servico = ' . self::ID_CLASSIF_NAO_ALTERA . ' THEN
                            COALESCE(
                                (
                                    SELECT c.nm_classif
                                    FROM tb_classif c
                                    WHERE c.id_classif = (
                                        SELECT u2.id_classif
                                        FROM tb_unified_vistos_servicos u2
                                        JOIN tb_unified_pedidos p2 ON p2.id_pedido = u2.id_pedido
                                        JOIN tb_unified_pedidos_titulares pt2 ON pt2.id_pedido = p2.id_pedido
                                        WHERE pt2.id_titular = t.id_titular
                                          AND u2.controle_prazo = 1
                                          AND u2.id_classif IN (' . $this->idsToSqlList($this->idsClassifHistoricoElegivel()) . ')
                                        ORDER BY u2.dt_validade DESC, u2.id DESC
                                        LIMIT 1
                                    )
                                ),
                                (SELECT nm_classif FROM tb_classif WHERE id_classif = t.id_classif),
                                (SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico)
                            )
                        ELSE
                            COALESCE(
                                (SELECT nm_classif FROM tb_classif WHERE id_classif = upc.id_classif_servico),
                                (SELECT nm_classif FROM tb_classif WHERE id_classif = t.id_classif)
                            )
                    END
                  '), 'like', $like);
            });
        }

        Log::info("Pesquisa aplicada em titulares: '{$search}'");

        return $baseQuery;
    }

    /**
     * Aplica filtro de período de renovação
     */
    public function applyRenovacaoFilter($baseQuery, $ini, $fim)
    {
        $dtRenovacaoRaw = "DATE_SUB(NULLIF(t.dt_validade, '0000-00-00'), INTERVAL 90 DAY)";

        if ($ini && $fim) {
            $baseQuery->whereBetween(DB::raw($dtRenovacaoRaw), [$ini, $fim]);
        } elseif ($ini) {
            $baseQuery->where(DB::raw($dtRenovacaoRaw), '>=', $ini);
        } elseif ($fim) {
            $baseQuery->where(DB::raw($dtRenovacaoRaw), '<=', $fim);
        }

        return $baseQuery;
    }

    /**
     * Aplica ordenação
     */
    public function applyOrdering($baseQuery, $sortBy, $sortType)
    {
        $dtRenovacaoRaw = "DATE_SUB(NULLIF(t.dt_validade, '0000-00-00'), INTERVAL 90 DAY)";

        $map = [
            'id_titular'        => 't.id_titular',
            'nm_titular'        => 't.nm_titular',
            'nm_rnm'            => 't.nm_rnm',
            'dt_validade'       => 't.dt_validade',
            'nm_consulado'      => 'con.nm_consulado',
            'nm_empresa'        => 'e.nm_empresa',
            'nm_classif'        => 'nm_classif',
            'nm_status_pf'      => 'pfs.nm_status_pf',
            'nm_lst_servico'    => DB::raw('(SELECT nm_lst_servico FROM tb_lista_servicos WHERE id_lst_servico = upc.id_lst_servico_pedido)'),
            'nm_amparo'         => 'amp.nm_amparo',
            'dt_renovacao'      => DB::raw($dtRenovacaoRaw),
            'dt_entrada'        => 't.dt_entrada',
            'passaport'         => 't.passaport',
            'id_unified_pedido' => 'upc.id_unified_pedido',
            'id_pedido'         => 'upc.id_pedido',
            'id_empresa'        => 'e.id_empresa',
            'id_lst_servico'    => 'upc.id_lst_servico_pedido',
            'id_abertura'       => 'upc.dt_abertura',
        ];

        $baseQuery->orderBy($map[$sortBy] ?? 'upc.id_unified_pedido', $sortType);

        return $baseQuery;
    }

    /**
     * Normaliza retorno para o front (sem campos de “cor”)
     */
    public function mapPaginator($paginator)
    {
        $collection = $paginator->getCollection()->transform(function ($row) {
            $fmt = function ($v) {
                if (!$v || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') return null;
                try { return Carbon::parse($v)->format('Y-m-d'); } catch (Throwable $e) { return null; }
            };

            return [
                // IDs
                'id_titular'            => $row->id_pedido ? (int) $row->id_pedido : (int) $row->id_titular,
                'id_titular_original'   => (int) $row->id_titular,

                // Titular
                'nm_titular'            => (string) ($row->nm_titular ?? ''),
                'nm_rnm'                => $row->nm_rnm ?? null,
                'dt_nascimento'         => $fmt($row->dt_nascimento),
                'dt_validade'           => $fmt($row->dt_validade),
                'dt_entrada'            => $fmt($row->dt_entrada),
                'id_consulado'          => $row->id_consulado !== null ? (int) $row->id_consulado : null,
                'nm_consulado'          => (string) ($row->nm_consulado ?? ''),

                // Pedido
                'id_unified_pedido'     => $row->id_unified_pedido ? (int) $row->id_unified_pedido : null,
                'id_pedido'             => $row->id_pedido ? (int) $row->id_pedido : null,
                'dt_abertura'           => $fmt($row->dt_abertura),
                'id_empresa'            => $row->id_empresa ? (int) $row->id_empresa : null,
                'nm_empresa'            => (string) ($row->nm_empresa ?? ''),

                // Serviço
                'id_lst_servico'        => $row->id_lst_servico ? (int) $row->id_lst_servico : null,
                'id_lst_servico_pedido' => $row->id_lst_servico_pedido ? (int) $row->id_lst_servico_pedido : null,
                'nm_lst_servico'        => (string) ($row->nm_lst_servico ?? 'N/A'),
                'controle_prazo'        => (int) ($row->controle_prazo ?? 1),
                'id_classif_servico'    => $row->id_classif_servico ? (int) $row->id_classif_servico : null,
                'nm_classif_servico'    => (string) ($row->nm_classif_servico ?? 'N/A'),
                'dt_validade_servico'   => $fmt($row->dt_validade_servico),

                // Classificação final
                'id_classif'            => $row->id_classif ? (int) $row->id_classif : null,
                'nm_classif'            => (string) ($row->nm_classif ?? 'N/A'),
                'nm_classif_titular'    => (string) ($row->nm_classif_titular ?? 'N/A'),

                // Amparo & Status PF
                'id_amparo'             => $row->id_amparo ? (int) $row->id_amparo : null,
                'nm_amparo'             => (string) ($row->nm_amparo ?? 'N/A'),
                'id_pf_status'          => $row->id_pf_status ? (int) $row->id_pf_status : null,
                'nm_status_pf'          => (string) ($row->nm_status_pf ?? 'N/A'),

                // Derivados
                'dt_renovacao'          => isset($row->dt_renovacao) ? $fmt($row->dt_renovacao) : null,
                'updated_at'            => $row->updated_at,
            ];
        });

        $paginator->setCollection($collection);
        return ['data' => $paginator->items(), 'total' => $paginator->total()];
    }

    /**
     * Calcula meses de renovação alvo (3, 4 e 5 meses à frente)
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
}
