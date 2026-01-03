<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class osConsulta extends Model
{
    use HasFactory;

    protected $table = 'tb_pedidos'; // Usando a tabela correta
    protected $primaryKey = 'id_pedido';
    public $timestamps = false;
    
    protected $fillable = [
        'nm_cont_emp', 'num_controle', 'ped_obs', 'dt_abertura',
         'num_fiscal',
         'nm_divisao',
         'nm_rms_contato',
        'id_divisao', 
        'id_mrs_contato',
        'id_grp_part',
        'id_parceiro',
        'id_situacao', 'dt_situacao', 'id_empresa', 'id_usuario',
        'dt_faturada'
    ];

    /**
     * Define os eventos do modelo.
     */
    protected static function booted(): void
    {
        // ✅ MUDANÇA: A lógica para definir a data na criação foi removida.
        // A data da situação agora será nula por defeito ao criar uma nova OS.

        // Atualiza a data da situação sempre que o 'id_situacao' for alterado.
        static::updating(function (PedidoTeste $pedido) {
            // Verifica se o campo 'id_situacao' foi modificado
            if ($pedido->isDirty('id_situacao')) {
                $pedido->dt_situacao = Carbon::now();
            }
        });
    }
    
    // --- RELACIONAMENTOS ---

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function situacao(): BelongsTo
    {
        return $this->belongsTo(Situacao::class, 'id_situacao', 'id_situacao');
    }

    public function divisao(): BelongsTo
    {
        return $this->belongsTo(Divisao::class, 'id_divisao', 'id_divisao');
    }

    public function mrsContato(): BelongsTo
    {
        return $this->belongsTo(MrsContato::class, 'id_mrs_contato', 'id_mrs_contato');
    }
    
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoParticular::class, 'id_grp_part', 'id_grp_part');
    }

    public function parceiro(): BelongsTo
    {
        return $this->belongsTo(Parceiro::class, 'id_parceiro', 'id_parceiro');
    }

    /**
     * Define a coluna a ser usada para o Route-Model Binding.
     */
    public function getRouteKeyName()
    {
        return 'id_pedido';
    }
}
