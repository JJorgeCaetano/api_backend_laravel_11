<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    protected $table = 'tb_status';
    protected $primaryKey = 'id_status';
    public $timestamps = false;

    protected $fillable = [
        'nm_status',
    ];

    /**
     * Define a relação: um Status pode estar em muitos Pedidos de Serviço.
     */
    public function pedidoServicos(): HasMany
    {
        return $this->hasMany(PedidoServico::class, 'id_status', 'id_status');
    }
}