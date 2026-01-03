<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany; // 1. Importe o BelongsToMany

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

  public function resolucao(): BelongsTo
    {
        // Chave estrangeira: id_resolucao na tabela 'tb_lista_servicos'
        // Chave local: id_resolucao na tabela 'tb_resolucao'
        return $this->belongsTo(Resolucao::class, 'id_resolucao', 'id_resolucao');
    }
    
    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class, 'id_setor', 'id_setor');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    public function consulado(): BelongsTo
    {
        return $this->belongsTo(Consulado::class, 'id_consulado', 'id_consulado');
    }

    /**
     * 2. Define a relação muitos-para-muitos com Empresa.
     * Um serviço pode pertencer a muitas empresas.
     */
    public function empresas(): BelongsToMany
    {
        // Laravel vai procurar uma tabela 'empresa_servico' com as colunas 'servico_id' e 'empresa_id'.
        // Se os nomes forem diferentes, você pode especificá-los como argumentos.
        // Ex: return $this->belongsToMany(Empresa::class, 'sua_tabela_pivot', 'id_servico_pivot', 'id_empresa_pivot');
        return $this->belongsToMany(Empresa::class, 'empresa_servico', 'id_servico', 'id_empresa');
    }

    
}
