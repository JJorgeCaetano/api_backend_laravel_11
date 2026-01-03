<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CslTitular extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table =      'csl_tb_titulares';
    protected $primaryKey = 'id_titular';

    protected $fillable = [
        'nm_empresa',
        'nm_titular',
        'passaport',
        'id_empresa',
    ];

}