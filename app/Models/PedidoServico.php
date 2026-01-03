<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoServico extends Model
{
    use HasFactory;

    protected $table = 'tb_vistos_servicos';
    protected $primaryKey = 'id_servico';
    public $timestamps = false;

    protected $fillable = [
        'id_pedido', 'id_lst_servico', 'id_individual',
        'id_estado', 'id_consulado', 'serv_quant', 'preco_serv',
        'nm_rnm', 'dt_validade', 'id_status', 'id_atualizacao', 
        'id_categoria', 'idTitular',
        
        // 🛑 CAMPOS CORRIGIDOS PARA MASS ASSIGNMENT 🛑
        'id_pf_status', 
        'id_classif',
    ];

    // --- RELACIONAMENTOS ---

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoTeste::class, 'id_pedido', 'id_pedido');
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class, 'id_lst_servico', 'id_lst_servico');
    }
    
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    public function consulado(): BelongsTo
    {
        return $this->belongsTo(Consulado::class, 'id_consulado', 'id_consulado');
    }

    /**
     * Define que um PedidoServico pertence a um Titular.
     */
    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class, 'idTitular', 'id_titular');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'id_status', 'id_status');
    }

    public function atualizacao(): BelongsTo
    {
        return $this->belongsTo(Atualizacao::class, 'id_atualizacao', 'id_atualizacao');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function classificacaoPf(): BelongsTo
    {
        // Assumindo que o Model para tb_classif seja Classif
        return $this->belongsTo(Classif::class, 'id_classif', 'id_classif');
    }

    /**
     * Define que o PedidoServico pertence a um status de Processo Federal (tb_pf_status).
     */
    public function statusPf(): BelongsTo
    {
        // Assumindo que o Model para tb_pf_status seja PfStatus
        return $this->belongsTo(PfStatus::class, 'id_pf_status', 'id_pf_status');
    }
}