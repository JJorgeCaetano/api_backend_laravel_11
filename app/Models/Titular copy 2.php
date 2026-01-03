<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Titular extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id_titular';
    protected $table = 'tb_titulares';
    
    protected $fillable = [
        'nm_titular',
        'passaport',
        'id_empresa',
        'id_nacionalidade', // ✅ Adicionado
    ];

    /**
     * Define o relacionamento: Um Titular pertence a uma Empresa.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }
    
    /**
     * ✅ ADICIONADO: Define que um Titular pertence a uma Nacionalidade.
     */
    public function nacionalidade(): BelongsTo
    {
        return $this->belongsTo(Nacionalidade::class, 'id_nacionalidade', 'id_nacionalidade');
    }

    /**
     * Define um acessor para o atributo 'nm_titular'.
     */
    protected function nmTitular(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? mb_strtoupper($value, 'UTF-8') : null,
        );
    }
}