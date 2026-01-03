<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CslServico extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table =      'cslservicos';
    protected $primaryKey = 'id_lst_servico';

    protected $fillable = [
        'id_lst_servico',
        'nm_setor',
        'nm_lst_servico'
        
    ];

}