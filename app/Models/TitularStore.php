<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;


class TitularStore extends Model


{
    use HasFactory, SoftDeletes;

    protected $table = 'tb_titulares';
    protected $primaryKey = 'id_titular';

    protected $fillable = [
        'nm_titular',
        'passaport',
        'id_empresa',
    ];

    /**
     * Define o relacionamento: Um Titular pertence a uma Empresa.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }
}
