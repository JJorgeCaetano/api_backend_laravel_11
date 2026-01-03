<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parceiro extends Model
{
    use HasFactory;

    protected $table = 'tb_parceiro';
    protected $primaryKey = 'id_parceiro';
    public $timestamps = false;

    protected $fillable = [
        'nm_parceiro',
    ];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_parceiro', 'id_parceiro');
    }
    
}
