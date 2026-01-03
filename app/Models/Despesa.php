<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder; // 1. Importe a classe Builder

class Despesa extends Model
{
    use HasFactory, SoftDeletes;

    // Desativa as colunas created_at e updated_at
    public $timestamps = false;

    // Nome da tabela no banco de dados
    protected $table = 'tb_lista_despesas';

    // Nome da chave primária
    protected $primaryKey = 'id_lst_despesa';

    // O campo 'status' também deve estar no fillable para ser atualizado.
    protected $fillable = [
        'nm_lst_despesa',
        'status', 
    ];

    // O casts para boolean é uma boa prática
    protected $casts = [
        'status' => 'boolean',
    ];
    
    /**
     * O "booting" method do modelo.
     *
     * Este método é executado quando o modelo é inicializado, e é o local perfeito
     * para adicionar um escopo global que se aplica a todas as consultas.
     */
    protected static function booted(): void
    {
        // 2. Adiciona um escopo anónimo que filtra por 'status' = true
        static::addGlobalScope('ativo', function (Builder $builder) {
            $builder->where('status', true);
        });
    }
}
