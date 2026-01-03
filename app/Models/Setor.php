<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setor extends Model
{
    use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_setores';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_setor';

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = ['nm_setor'];

    /**
     * Define a relação: um Setor PODE TER MUITOS Serviços.
     */
    public function servicos(): HasMany
    {
        // Precisamos especificar as chaves estrangeira e local por não seguirem a convenção
        return $this->hasMany(tb_lista_servicos::class, 'id_setor', 'id_setor');
    }
}