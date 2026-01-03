<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consulado extends Model
{
  
   use HasFactory;

    /** O nome da tabela associada ao model. */
    protected $table = 'tb_consulados';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_consulado';
    
    /** Se a tabela não tiver created_at/updated_at. */
    public $timestamps = false;

    /** Os atributos que podem ser atribuídos em massa. */
    protected $fillable = ['nm_consulado'];

    /**
     * Define a relação: um Consulado PODE TER MUITOS Titulares.
     */
    public function titulares(): HasMany
    {
        return $this->hasMany(Titular::class, 'id_consulado', 'id_consulado');
    }
}