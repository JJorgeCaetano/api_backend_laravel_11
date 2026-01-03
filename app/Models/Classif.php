<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classif extends Model
{
    use HasFactory;

    /**
     * O nome da tabela associada ao Model.
     * @var string
     */
    protected $table = 'tb_classif';

    /**
     * A chave primária da tabela.
     * @var string
     */
    protected $primaryKey = 'id_classif';

    /**
     * Indica se o Model deve gerenciar timestamps (created_at e updated_at).
     * Sua tabela 'tb_classif' provavelmente não usa, então definimos como false.
     * @var bool
     */
    public $timestamps = false;

    /**
     * Os atributos que são mass assignable (preenchíveis em massa).
     * @var array<int, string>
     */
    protected $fillable = [
        'nm_classif',
        // Outras colunas, se houver
    ];

    /**
     * Os atributos que devem ser convertidos para tipos nativos.
     * @var array<string, string>
     */
    protected $casts = [
        'id_classif' => 'integer',
    ];

    // Se houver relacionamento com Titulares, você pode adicioná-lo aqui:
    // public function titulares()
    // {
    //     return $this->hasMany(Titular::class, 'id_classif', 'id_classif');
    // }
}