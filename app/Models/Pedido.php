<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    use HasFactory;

    /** O nome da sua tabela no banco de dados. */
    protected $table = 'tb_pedidos';

    /** A chave primária da tabela. */
    protected $primaryKey = 'id_pedido';

    /** Define os nomes customizados para as colunas de timestamps. */
    const CREATED_AT = 'dt_abertura';
    const UPDATED_AT = 'cadPedidos';

    /**
     * Os atributos que podem ser preenchidos em massa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_situacao',
        'nm_cont_emp',
        'dt_situacao',
        'id_divisao',
        'id_usuario',
        'id_mrs_contato',
        'id_empresa',
        'id_grp_part',
        'num_controle',
        'ped_obs',
        'id_parceiro',
        'ped_recebida',
        'dt_recebida',
        'ped_faturada',
        'dt_faturada',
        'num_fiscal',
    ];

    /**
     * Os atributos que devem ser convertidos para tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'dt_abertura' => 'datetime',
        'dt_situacao' => 'datetime',
        'dt_recebida' => 'datetime',
        'dt_faturada' => 'datetime',
        'cadPedidos' => 'datetime',
        'ped_recebida' => 'boolean',
        'ped_faturada' => 'boolean',
    ];

    /** Relação: Um Pedido pertence a uma Empresa. */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    /** Relação: Um Pedido pertence a uma Situação. */
    public function situacao(): BelongsTo
    {
        return $this->belongsTo(Situacao::class, 'id_situacao', 'id_situacao');
    }
    
    /** Relação: Um Pedido tem muitos Titulares (através da tabela pivot). */
    public function pedidoTitulares(): HasMany
    {
        return $this->hasMany(PedidoTitular::class, 'id_pedido', 'id_pedido');
    }

    /** Relação: Um Pedido pertence a uma Divisão. */
    public function divisao(): BelongsTo
    {
        return $this->belongsTo(Divisao::class, 'id_divisao', 'id_divisao');
    }

    /** Relação: Um Pedido pertence a um Contato MRS. */
    public function mrsContato(): BelongsTo
    {
        return $this->belongsTo(MrsContato::class, 'id_mrs_contato', 'id_mrs_contato');
    }

    /** Relação: Um Pedido pertence a um Grupo Particular. */
    public function grupoParticular(): BelongsTo
    {
        return $this->belongsTo(GrupoParticular::class, 'id_grp_part', 'id_grp_part');
    }

    /** Relação: Um Pedido pertence a um Parceiro. */
    public function parceiro(): BelongsTo
    {
        return $this->belongsTo(Parceiro::class, 'id_parceiro', 'id_parceiro');
    }

    /** Relação: Um Pedido pertence a um Usuário. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
