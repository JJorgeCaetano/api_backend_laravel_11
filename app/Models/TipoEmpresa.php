<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoEmpresa extends Model
{
    use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_tipo_empresas';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_tp_empresa';

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = ['nm_tp_empresa'];

    /**
     * Define a relação: um Setor PODE TER MUITOS Serviços.
     */
    public function empresas(): HasMany
    {
        // Corrigido para apontar para o Model Empresa::class
        return $this->hasMany(Empresa::class, 'id_tp_empresa', 'id_tp_empresa');
    }
}