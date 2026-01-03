<?php

namespace App\Models;



use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
//use Illuminate\Database\Eloquent\SoftDeletes; // <-- 1. Importe o trait

class tb_setores extends Model
{
    use HasFactory, Notifiable;

    /** @var string */
    protected $table = 'tb_setores'; // Especifica o nome da tabela

    /** @var array */
    protected $fillable = ['nm_setor']; // Campos que podem ser preenchidos em massa

    /**
     * Define o relacionamento: Uma Empresa tem muitos Titulares.
     */
    public function servicos(): HasMany
    {
        return $this->hasMany(tb_lista_servicos::class, 'id_setor');
    }
}