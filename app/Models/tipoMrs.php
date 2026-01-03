<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoMrs extends Model
{
    use HasFactory;

    protected $table = 'tb_tipo_mrs';
    protected $primaryKey = 'id_tp_mrs';
    public $timestamps = false;
    protected $fillable = ['nm_tp_mrs'];

    /**
     * ✅ CORRIGIDO: Define a relação: um TipoMrs PODE TER MUITAS Empresas.
     */
    public function empresas(): HasMany
    {
        // Corrigido para apontar para o Model Empresa::class
        return $this->hasMany(Empresa::class, 'id_tp_mrs', 'id_tp_mrs');
    }
}
