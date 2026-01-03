<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes; // ❌ use só se tiver deleted_at

class Titular extends Model
{
    use HasFactory;
    // use SoftDeletes;

    protected $table = 'tb_titulares';
    protected $primaryKey = 'id_titular';
    public $incrementing = true;
    protected $keyType = 'int';

    // ❗ Se sua tabela NÃO tem created_at/updated_at:
    public $timestamps = false;

    protected $fillable = [
        'nm_titular',
        'passaport',
        'nm_rnm',
        'id_empresa',
        'id_consulado',
        'dt_nascimento',
        'dt_validade',
    ];

    protected $casts = [
        'id_titular'   => 'int',
        'id_empresa'   => 'int',
        'id_consulado' => 'int',
        'dt_nascimento'=> 'date:Y-m-d',
        'dt_validade'  => 'date:Y-m-d',
        // 'deleted_at'   => 'datetime', // só se usar SoftDeletes e a coluna existir
    ];

    /* Mutator (salva em MAIÚSCULAS nos novos updates) */
    public function setNmTitularAttribute($value): void
    {
        $this->attributes['nm_titular'] = mb_strtoupper((string) $value, 'UTF-8');
    }

    public function setPassaportAttribute($value): void
    {
        $this->attributes['passaport'] = mb_strtoupper((string) $value, 'UTF-8');
    }

    /* Accessor (garante MAIÚSCULO na leitura para dados antigos) */
    public function getNmTitularAttribute($value): ?string
    {
        if ($value === null) return null;
        return mb_strtoupper((string) $value, 'UTF-8');
    }

    /* Relações básicas (opcional) */
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function consulado()
    {
        return $this->belongsTo(Consulado::class, 'id_consulado', 'id_consulado');
    }
}
