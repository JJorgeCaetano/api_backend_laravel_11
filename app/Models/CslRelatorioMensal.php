<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CslRelatorioMensal extends Model
{
    // Vincula o model diretamente à sua view
    protected $table = 'csl_relatorio_mesal';

    // A view não tem uma chave primária
    protected $primaryKey = null;

    // A view não tem colunas de timestamps
    public $timestamps = false;
    
    // Desativamos o auto-incremento para a chave primária
    public $incrementing = false;
}