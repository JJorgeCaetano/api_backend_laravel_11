<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoTitular extends Model
{
    use HasFactory;

    protected $table = 'tb_pedidos_titulares';
    protected $primaryKey = 'id_ped_titular';
    public $timestamps = false;

    protected $fillable = [
        'id_pedido',
        'id_empresa',
        'id_titular',
        'gynNumber',
    ];

    // --- RELACIONAMENTOS ---

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoTeste::class, 'id_pedido', 'id_pedido');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class, 'id_titular', 'id_titular');
    }

    
    /**
     * ✅ CORREÇÃO: Define a coluna a ser usada para o Route-Model Binding.
     *
     * Este método diz ao Laravel para usar a coluna 'id_ped_titular' ao resolver
     * o modelo a partir de um parâmetro de rota como {pedido_titular}.
     *
     * @return string
     */
    public function getRouteKeyName()
    {
        return 'id_ped_titular';
    }
}
