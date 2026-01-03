<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes; // use apenas se tiver deleted_at

class Titular extends Model
{
    use HasFactory;
    // use SoftDeletes;

    protected $table = 'tb_titulares';
    protected $primaryKey = 'id_titular';
    public $incrementing = true;
    protected $keyType = 'int';

    /**
     * ❗ Se a tabela NÃO possui created_at/updated_at, deixe como false.
     * (mantenha true se existir no banco)
     */
    public $timestamps = false;

    /**
     * Campos liberados para mass assignment
     */
    protected $fillable = [
        'nm_titular',
        'passaport',
        'nm_rnm',
        'id_empresa',
        'id_consulado',
        'dt_nascimento',
        'dt_validade',
        'id_pf_status',   // ✅ ADICIONADO
        'id_classif',     // ✅ ADICIONADO
    ];

    /**
     * Casts de tipos
     */
    protected $casts = [
        'id_titular'    => 'int',
        'id_empresa'    => 'int',
        'id_consulado'  => 'int',
        'id_pf_status'  => 'int',       // ✅
        'id_classif'    => 'int',       // ✅
        'dt_nascimento' => 'date:Y-m-d',
        'dt_validade'   => 'date:Y-m-d',
        // 'deleted_at'  => 'datetime',  // apenas se usar SoftDeletes
    ];

    /* -------------------- MUTATORS / ACCESSORS -------------------- */

    /** Salva NOME em maiúsculas */
    public function setNmTitularAttribute($value): void
    {
        $this->attributes['nm_titular'] = mb_strtoupper((string) $value, 'UTF-8');
    }

    /** Salva PASSAPORTE em maiúsculas */
    public function setPassaportAttribute($value): void
    {
        $this->attributes['passaport'] = mb_strtoupper((string) $value, 'UTF-8');
    }

    /** (Opcional) Garante leitura em maiúsculas para dados antigos */
    public function getNmTitularAttribute($value): ?string
    {
        if ($value === null) return null;
        return mb_strtoupper((string) $value, 'UTF-8');
    }

    /* ----------------------- RELACIONAMENTOS ---------------------- */

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function consulado()
    {
        return $this->belongsTo(Consulado::class, 'id_consulado', 'id_consulado');
    }

    /** Status PF (tb_pf_status.id_pf_status) */
    public function pfStatus()
    {
        return $this->belongsTo(PfStatus::class, 'id_pf_status', 'id_pf_status');
    }

    /** Classificação (tb_classif.id_classif) */
    public function classif()
    {
        return $this->belongsTo(Classif::class, 'id_classif', 'id_classif');
    }

    /* --------------------------- SCOPES --------------------------- */

    /** Filtra por empresa */
    public function scopeDaEmpresa($query, int $idEmpresa)
    {
        return $query->where('id_empresa', $idEmpresa);
    }

    /** Titulares com controle de prazo “ativos” (se aplicável ao seu uso) */
    public function scopeComValidade($query)
    {
        return $query->whereNotNull('dt_validade')->where('dt_validade', '!=', '0000-00-00');
    }
}
