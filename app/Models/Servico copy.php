<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Servico extends Model
{
    use HasFactory;

    /**
     * O nome da tabela associada ao model.
     */
    protected $table = 'tb_lista_servicos';

    /**
     * A chave primária da tabela.
     */
    protected $primaryKey = 'id_lst_servico';

    /** * Indica se o modelo deve ter timestamps (created_at, updated_at).
     */
    public $timestamps = false;

    /**
     * Os atributos que podem ser atribuídos em massa.
     */
    protected $fillable = [
        'nm_lst_servico',
        'id_setor',
        'id_estado',
        'id_consulado',
        // Adicione outros campos da sua tabela aqui, se necessário
    ];

    // --- RELACIONAMENTOS ---

    /**
     * Define que um Serviço pertence a um Setor.
     */
    public function setor(): BelongsTo
    {
        // Chave estrangeira 'id_setor' neste model -> Chave local 'id_setor' no model Setor
        return $this->belongsTo(Setor::class, 'id_setor', 'id_setor');
    }

    /**
     * Define que um Serviço pertence a um Estado.
     */
    public function estado(): BelongsTo
    {
        // Chave estrangeira 'id_estado' neste model -> Chave local 'id_estado' no model Estado
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * Define que um Serviço pertence a um Consulado.
     */
    public function consulado(): BelongsTo
    {
        // Chave estrangeira 'id_consulado' neste model -> Chave local 'id_consulado' no model Consulado
        return $this->belongsTo(Consulado::class, 'id_consulado', 'id_consulado');
    }
}