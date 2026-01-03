<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrupoParticular extends Model
{
    use HasFactory;

    protected $table = 'tb_grupo_particular';
    protected $primaryKey = 'id_grp_part';
    public $timestamps = false;

    protected $fillable = [
        'nm_grp_particular',
    ];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_grp_part', 'id_grp_part');
    }
}
