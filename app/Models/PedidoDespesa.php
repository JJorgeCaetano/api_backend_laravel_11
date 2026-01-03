<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoDespesa extends Model
{
    use HasFactory;

    protected $table = 'tb_vistos_despesas';
    // Assumindo que a sua chave primária é 'id_visto_despesa'
    protected $primaryKey = 'id_despesa'; 
    public $timestamps = false;

    protected $fillable = [
        'id_pedido',
        'id_lst_despesa',
        'despesa_recibo',
        'desp_v_unit',
        'desp_quant',
        'dt_despesa', 
        'dt_entrada', 
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoTeste::class, 'id_pedido', 'id_pedido');
    }

    public function despesa(): BelongsTo
    {
        return $this->belongsTo(Despesa::class, 'id_lst_despesa', 'id_lst_despesa');
    }
}
