<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dependente extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * O nome da tabela associada ao modelo.
     */
    protected $table = 'tb_dependentes';

    /**
     * A chave primária da tabela.
     */
    protected $primaryKey = 'id_dependente';

    /**
     * ✅ CORREÇÃO:
     * Indica ao Laravel que este modelo não usa as colunas 'created_at' e 'updated_at'.
     */
    public $timestamps = false;

    /**
     * Os atributos que podem ser atribuídos em massa.
     */
    protected $fillable = [
        'nm_dependente',
        'id_titular',
        'id_empresa',
    ];

    /**
     * Define o relacionamento: Um Dependente pertence a um Titular.
     */
    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class, 'id_titular', 'id_titular');
    }

    /**
     * Define a coluna a ser usada para o Route-Model Binding.
     */
    public function getRouteKeyName()
    {
        return 'id_dependente';
    }

    public function dependentes(): HasMany
{
    return $this->hasMany(Dependente::class, 'id_titular', 'id_titular');
}
}
