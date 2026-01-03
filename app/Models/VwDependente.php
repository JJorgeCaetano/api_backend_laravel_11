<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VwDependente extends Model
{
    use HasFactory;

    /**
     * A tabela (ou view) associada ao model.
     *
     * @var string
     */
    
    protected $table = 'csl_tb_dependentes';

    //protected $table = 'v_dependentes_com_titulares';

    /**
     * Indica se o modelo deve ser datado.
     *
     * @var bool
     */
    public $timestamps = false; // A view já pode conter os timestamps se necessário
}