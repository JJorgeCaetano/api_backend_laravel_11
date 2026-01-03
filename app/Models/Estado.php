<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estado extends Model
{
    use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_estados';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_estado';
    
    /** Se a tabela não tiver created_at/updated_at. */
    public $timestamps = false;

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = ['nm_estado', 'sigla_estado'];

    /**
     * Define a relação: um Estado pode ter muitos Serviços.
     */
    public function servicos(): HasMany
    {
        // O primeiro parâmetro deve ser o NOME DA CLASSE do seu Model de serviço (ex: Servico::class).
        return $this->hasMany(Servico::class, 'id_estado', 'id_estado');
    }
}
