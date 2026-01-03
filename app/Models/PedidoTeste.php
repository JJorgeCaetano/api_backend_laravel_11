<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PedidoTeste extends Model
{
    use HasFactory;

    protected $table = 'tb_pedidos';
    protected $primaryKey = 'id_pedido';
    public $timestamps = false;
    
    protected $fillable = [
        'nm_cont_emp', 'num_controle', 'ped_obs', 'dt_abertura',
        'num_fiscal', 'id_divisao', 'id_mrs_contato', 'id_grp_part',
        'id_parceiro', 'id_situacao', 'dt_situacao', 'id_empresa', 'id_usuario',
        'dt_faturada'
    ];

    /**
     * Define os eventos do modelo.
     */
    protected static function booted(): void
    {
        static::updating(function (PedidoTeste $pedido) {
            
            $statusFinalizadores = [2, 3]; // Lembre-se de verificar se estes IDs estão corretos

            if ($pedido->isDirty('id_situacao') && in_array($pedido->id_situacao, $statusFinalizadores)) {
                $pedido->dt_situacao = \Illuminate\Support\Carbon::now();
            }
        });
    }
    
    // --- RELACIONAMENTOS (BelongsTo - Um Pedido pertence a...) ---

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function situacao(): BelongsTo
    {
        return $this->belongsTo(Situacao::class, 'id_situacao', 'id_situacao');
    }

    public function divisao(): BelongsTo
    {
        return $this->belongsTo(Divisao::class, 'id_divisao', 'id_divisao');
    }

    public function mrsContato(): BelongsTo
    {
        return $this->belongsTo(MrsContato::class, 'id_mrs_contato', 'id_mrs_contato');
    }
    
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoParticular::class, 'id_grp_part', 'id_grp_part');
    }

    public function parceiro(): BelongsTo
    {
        return $this->belongsTo(Parceiro::class, 'id_parceiro', 'id_parceiro');
    }

    // --- RELACIONAMENTOS (Muitos-para-Muitos - através de tabelas "ponte") ---

    

  

    public function titulares(): BelongsToMany
{
    // ✅ É crucial que todos os campos da tabela pivot estejam listados aqui.
    return $this->belongsToMany(Titular::class, 'tb_pedidos_titulares', 'id_pedido', 'id_titular')
                ->withPivot('id_empresa', 'gynNumber', 'status_pazo_os', 'status_pazo_os_user_at');
}

    public function dependentes(): BelongsToMany
    {
        return $this->belongsToMany(Dependente::class, 'tb_pedidos_dependentes', 'id_pedido', 'id_dependente')
                    ->withPivot('id_titular');
    }

    // --- RELACIONAMENTOS (Um-para-Muitos - ligação direta) ---

    public function pedidoServicos(): HasMany
    {
        return $this->hasMany(PedidoServico::class, 'id_pedido', 'id_pedido');
    }

    public function pedidoDespesas(): HasMany
    {
        return $this->hasMany(PedidoDespesa::class, 'id_pedido', 'id_pedido');
    }
    
    // --- RELACIONAMENTOS PARA O NOVO MODEL (PoliciaFederal) ---
    
    /**
     * Retorna todos os registros de status da Polícia Federal (tb_policia_federal)
     * para todos os titulares vinculados a este pedido (via Model Titular).
     * * NOTA: Este é um relacionamento customizado para buscar dados de todas as FKs.
     * Use $pedido->statusFederaisDosTitulares()
     */
    public function statusFederaisDosTitulares()
    {
        // Usa a tabela pivot para obter os IDs dos titulares vinculados
        $titularIds = $this->titulares()->pluck('id_titular');
        
        // Assume que tb_policia_federal tem o Model PoliciaFederal
        return PoliciaFederal::whereIn('id_titular', $titularIds)
                             ->orderByDesc('created_at')
                             ->get();
    }
}