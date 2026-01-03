<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nacionalidade extends Model
{
    use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_consulados';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_consulado';

    /** Indica se o modelo deve ter timestamps. */
    public $timestamps = false;

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = ['nm_consulado'];

    /**
     * Define a relação: uma Nacionalidade pode ter muitos Titulares.
     */
    public function titulares(): HasMany
    {
        return $this->hasMany(Titular::class, 'id_consulado', 'id_consulado');
    }
}