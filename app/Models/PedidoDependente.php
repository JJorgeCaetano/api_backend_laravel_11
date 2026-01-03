<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoDependente extends Model
{
    use HasFactory;

    protected $table = 'tb_pedidos_dependentes';
    public $timestamps = false; // Assumindo que a tabela não tem created_at/updated_at

    protected $fillable = [
        'id_pedido',
        'id_titular',
        'id_dependente',
    ];

    // --- RELACIONAMENTOS ---a

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoTeste::class, 'id_pedido', 'id_pedido');
    }

    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class, 'id_titular', 'id_titular');
    }

    public function dependente(): BelongsTo
    {
        return $this->belongsTo(Dependente::class, 'id_dependente', 'id_dependente');
    }
}
