<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class PrazoFilter
{
    public static function apply(Builder $query, array $filters): Builder
    {
        $query = self::applyModo($query, $filters['modo'] ?? 'todos');
        $query = self::applySearch($query, $filters['search'] ?? null);
        $query = self::applyPeriodoRenovacao($query, $filters);
        $query = self::applySorting($query, $filters);
        
        return $query;
    }
    
    private static function applyModo(Builder $query, string $modo): Builder
    {
        return match($modo) {
            'renovacao' => self::applyFiltroRenovacao($query),
            'atrasados' => self::applyFiltroAtrasados($query),
            default => $query
        };
    }
    
    private static function applyFiltroRenovacao(Builder $query): Builder
    {
        $mesesAlvo = app(\App\Repositories\PrazoRepository::class)->getMesesRenovacaoAlvo();
        
        return $query->where(function($query) use ($mesesAlvo) {
            foreach ($mesesAlvo as $mesAlvo) {
                $query->orWhere(function($q) use ($mesAlvo) {
                    $q->whereNotNull('dt_validade')
                      ->whereRaw('YEAR(dt_validade) = ?', [$mesAlvo['ano']])
                      ->whereRaw('MONTH(dt_validade) = ?', [$mesAlvo['mes']]);
                });
            }
        });
    }
    
    private static function applyFiltroAtrasados(Builder $query): Builder
    {
        return $query->where(function($query) {
            $query->whereNotNull('dt_validade')
                  ->whereDate('dt_validade', '<', now());
        });
    }
    
    private static function applySearch(Builder $query, ?string $search): Builder
    {
        if (!$search) {
            return $query;
        }
        
        $like = '%' . addcslashes($search, '%_') . '%';
        
        if (is_numeric($search)) {
            return $query->where(function($q) use ($search) {
                $q->where('id_titular', (int)$search)
                  ->orWhereHas('ultimoPedidoControlePrazo', function($q) use ($search) {
                      $q->where('id', (int)$search)
                        ->orWhere('id_pedido', (int)$search);
                  });
            });
        }
        
        return $query->where(function($q) use ($like) {
            $q->where('nm_titular', 'like', $like)
              ->orWhere('nm_rnm', 'like', $like)
              ->orWhere('passaport', 'like', $like)
              ->orWhereHas('consulado', function($q) use ($like) {
                  $q->where('nm_consulado', 'like', $like);
              })
              ->orWhereHas('ultimoPedidoControlePrazo.empresa', function($q) use ($like) {
                  $q->where('nm_empresa', 'like', $like);
              })
              ->orWhereHas('ultimoPedidoControlePrazo.servicoControlePrazo.servico', function($q) use ($like) {
                  $q->where('nm_lst_servico', 'like', $like);
              })
              ->orWhereHas('amparo', function($q) use ($like) {
                  $q->where('nm_amparo', 'like', $like);
              })
              ->orWhereHas('pfStatus', function($q) use ($like) {
                  $q->where('nm_status_pf', 'like', $like);
              })
              ->orWhereHas('classifTitular', function($q) use ($like) {
                  $q->where('nm_classif', 'like', $like);
              });
        });
    }
    
    private static function applyPeriodoRenovacao(Builder $query, array $filters): Builder
    {
        $ini = $filters['data_inicio_renovacao'] ?? null;
        $fim = $filters['data_fim_renovacao'] ?? null;
        
        if ($ini && $fim) {
            $query->whereBetween('dt_validade', [$ini, $fim]);
        } elseif ($ini) {
            $query->where('dt_validade', '>=', $ini);
        } elseif ($fim) {
            $query->where('dt_validade', '<=', $fim);
        }
        
        return $query;
    }
    
    private static function applySorting(Builder $query, array $filters): Builder
    {
        $sortBy = $filters['sortBy'] ?? 'id_unified_pedido';
        $sortType = strtolower($filters['sortType'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        
        $sortMap = [
            'id_titular' => 'id_titular',
            'nm_titular' => 'nm_titular',
            'nm_rnm' => 'nm_rnm',
            'dt_validade' => 'dt_validade',
            'nm_consulado' => 'consulado.nm_consulado',
            'nm_empresa' => 'ultimoPedidoControlePrazo.empresa.nm_empresa',
            'nm_classif' => 'classificacao_final',
            'nm_pf_status' => 'pfStatus.nm_status_pf',
            'nm_lst_servico' => 'ultimoPedidoControlePrazo.servicoControlePrazo.servico.nm_lst_servico',
            'nm_amparo' => 'amparo.nm_amparo',
            'dt_renovacao' => 'dt_validade',
            'dt_entrada' => 'dt_entrada',
            'passaport' => 'passaport',
            'id_unified_pedido' => 'id_unified_pedido',
            'id_pedido' => 'id_pedido',
            'id_empresa' => 'id_empresa_pedido',
            'id_lst_servico' => 'id_lst_servico_pedido',
            'dt_abertura' => 'dt_abertura',
        ];
        
        $sortField = $sortMap[$sortBy] ?? 'id_unified_pedido';
        
        if (str_contains($sortField, '.')) {
            // Para ordenação por relacionamento
            $parts = explode('.', $sortField);
            $relation = implode('.', array_slice($parts, 0, -1));
            $column = end($parts);
            
            return $query->orderByPowerJoins($relation . '.' . $column, $sortType);
        }
        
        return $query->orderBy($sortField, $sortType);
    }
}