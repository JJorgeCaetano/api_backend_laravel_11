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

    /**
     * ✅ ADAPTADO: Novos campos adicionados para permitir o salvamento.
     */
    protected $fillable = [
        'id_pedido', 'id_lst_servico', 'id_individual',
        'id_estado', 'id_consulado', 'serv_quant', 'preco_serv',
        'nm_rnm',      // Adicionado
        'dt_validade', // Adicionado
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
}
