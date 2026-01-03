<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Este modelo representa a VIEW 'vw_controle_prazos_individual' e é usado apenas para leitura.
 */
class VwControlePrazo extends Model
{
    use HasFactory;

    /**
     * O nome da view da base de dados associada ao modelo.
     *
     * @var string
     */
    protected $table = 'vw_controle_prazos_individual';

    /**
     * Indica que este modelo não tem uma chave primária auto-incrementável.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Indica que o modelo não deve ter timestamps (created_at, updated_at).
     *
     * @var bool
     */
    public $timestamps = false;
}
