<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class TitularPrazos extends Model
{
    protected $table = 'tb_titulares';
    protected $primaryKey = 'id_titular';
    
    public const CORTE_ABERTURA = '2025-11-01 00:00:00';
    public const DIAS_RENOVACAO_ANTECEDENCIA = 90;
    public const DIAS_COR_ROXA = 30;
    
    protected $casts = [
        'dt_nascimento' => 'date',
        'dt_validade' => 'date',
        'dt_entrada' => 'date',
        'updated_at' => 'datetime',
    ];
    
    // Relationships
    public function consulado(): BelongsTo
    {
        return $this->belongsTo(Consulado::class, 'id_consulado');
    }
    
    public function amparo(): BelongsTo
    {
        return $this->belongsTo(Amparo::class, 'id_amparo');
    }
    
    public function classifTitular(): BelongsTo
    {
        return $this->belongsTo(Classif::class, 'id_classif');
    }
    
    public function pfStatus(): BelongsTo
    {
        return $this->belongsTo(PfStatus::class, 'id_pf_status');
    }
    
    public function pedidosTitulares(): HasMany
    {
        return $this->hasMany(PedidoTitular::class, 'id_titular');
    }
    
    public function ultimoPedidoControlePrazo(): HasOne
    {
        return $this->hasOne(Pedido::class, 'id_pedido')
            ->through('pedidosTitulares')
            ->whereHas('vistosServicos', function($query) {
                $query->where('controle_prazo', 1);
            })
            ->with(['empresa', 'vistosServicos.classificacao', 'vistosServicos.servico'])
            ->latest('tb_unified_pedidos.id');
    }
    
    // Scopes
    public function scopeComUltimoPedidoControlePrazo($query)
    {
        return $query->whereHas('ultimoPedidoControlePrazo');
    }
    
    public function scopePorEmpresaAtiva($query, $idEmpresa = null)
    {
        return $query->whereHas('ultimoPedidoControlePrazo.empresa', function($q) use ($idEmpresa) {
            $q->where('emp_ativa', 1);
            if ($idEmpresa) {
                $q->where('id_empresa', $idEmpresa);
            }
        });
    }
    
    // Accessors
    public function getDtRenovacaoAttribute(): ?string
    {
        if (!$this->dt_validade || $this->dt_validade->eq('0000-00-00')) {
            return null;
        }
        
        return $this->dt_validade->subDays(self::DIAS_RENOVACAO_ANTECEDENCIA)->format('Y-m-d');
    }
    
    public function getAplicarCorRoxaAttribute(): bool
    {
        if (!$this->ultimoPedidoControlePrazo?->dt_abertura) {
            return false;
        }
        
        $ehPedidoNovo = $this->ultimoPedidoControlePrazo->dt_abertura->greaterThanOrEqualTo(
            Carbon::parse(self::CORTE_ABERTURA)
        );
        
        $dtValidadeAlteradaRecentemente = $this->updated_at?->greaterThan(
            now()->subDays(self::DIAS_COR_ROXA)
        ) ?? false;
        
        return $ehPedidoNovo && !$dtValidadeAlteradaRecentemente;
    }
}