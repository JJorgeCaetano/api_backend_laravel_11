<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class csl_lista_servicos extends Model
{
 
     use HasFactory;

    /** @var string */
    protected $table = 'csl_lista_servicos'; // Especifica o nome da tabela

    /** @var array */
     protected $fillable = [
        
        'nm_setor',
        'nm_lst_servico', // <-- CORRIGIDO para corresponder à coluna do banco de dados
       

    ];
    /**
     * Define o relacionamento: Um Titular pertence a uma Empresa.
     */
    /**
     * A chave primária associada à tabela.
     *
     * @var string
     */
    protected $primaryKey = 'id_lst_servico';
     
      
    
}