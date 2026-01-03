<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VistoServico extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $primaryKey = 'id_servico';
    protected $table = 'tb_vistos_servicos';
    public $timestamps = true;

    protected $fillable = [
        'id_status',
        'id_atualizacao',
        'id_categoria',
    ];
}
