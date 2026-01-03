<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MrsContato extends Model
{
    use HasFactory;

    protected $table = 'tb_mrs_contatos';
    protected $primaryKey = 'id_mrs_contato';

    const CREATED_AT = 'cad_mrs_contato';
    const UPDATED_AT = null;

    protected $fillable = [
        'stauts',
        'nm_mrs_contato',
    ];

    protected $casts = [
        'status' => 'boolean',
        'cad_mrs_contato' => 'datetime',
    ];

      public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_mrs_contato', 'id_mrs_contato');
    }
}
