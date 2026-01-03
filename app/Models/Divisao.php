<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Divisao extends Model
{
    use HasFactory;

    protected $table = 'tb_divisao';
    protected $primaryKey = 'id_divisao';
    public $timestamps = false;

    protected $fillable = [
        'nm_divisao',
    ];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_divisao', 'id_divisao');
    }
}
