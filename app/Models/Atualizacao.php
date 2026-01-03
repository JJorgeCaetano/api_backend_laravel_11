<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Atualizacao extends Model
{
    use HasFactory;

    protected $table = 'tb_atualizacao';
    protected $primaryKey = 'id_atualizacao';
    public $timestamps = false;

    protected $fillable = [
        'nm_autalizacao', // Atenção ao nome da coluna
    ];

    /**
     * Define a relação: uma Atualização pode estar em muitos Pedidos de Serviço.
     */
    public function pedidoServicos(): HasMany
    {
        return $this->hasMany(PedidoServico::class, 'id_atualizacao', 'id_atualizacao');
    }
}