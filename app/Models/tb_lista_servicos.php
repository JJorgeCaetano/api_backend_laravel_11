<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class tb_lista_servicos extends Model
{
    use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_lista_servicos';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_lst_servico';

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = [
        'nm_lst_servico',
        'id_setor',
    ];

    /**
     * Define a relação: um Serviço PERTENCE A UM Setor.
     */
    public function setor(): BelongsTo
    {
        // Especificamos as chaves para garantir que o Eloquent encontre a relação
        return $this->belongsTo(tb_setores::class, 'id_setor', 'id_setor');
    }

    /**
     * Permite que o Route Model Binding funcione com a chave primária customizada.
     */
    public function getRouteKeyName(): string
    {
        return 'id_lst_servico';
    }

    public $timestamps = false;
}