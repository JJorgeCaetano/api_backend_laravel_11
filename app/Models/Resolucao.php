<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resolucao extends Model
{
    // Define o nome da tabela no banco de dados.
    protected $table = 'tb_resolucao';

    // Define a chave primária da tabela.
    protected $primaryKey = 'id_resolucao';

    // Indica que a chave primária é auto-incrementável.
    public $incrementing = true;

    // Desativa os timestamps 'created_at' e 'updated_at' se não existirem na tabela.
    public $timestamps = false;

    /**
     * Os atributos que são 'mass assignable'.
     * @var array<int, string>
     */
    protected $fillable = [
        'nm_resolucao',
        'descricao',
    ];

    /**
     * Define a relação de um-para-muitos com a tabela tb_lista_servicos (Servico).
     * Uma Resolução pode estar associada a muitos serviços.
     *
     * @return HasMany
     */
    public function servicos(): HasMany
    {
        // Chave estrangeira: id_resolucao na tabela 'tb_lista_servicos'
        // Chave local: id_resolucao na tabela 'tb_resolucao'
        return $this->hasMany(Servico::class, 'id_resolucao', 'id_resolucao');
    }
}
