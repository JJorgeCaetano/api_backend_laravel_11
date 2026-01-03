<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Empresa extends Model
{
    use HasFactory, Notifiable;

    /** @var string */
    protected $table = 'tb_empresas';

    /** @var string */
    // Define a chave primária customizada
    protected $primaryKey = 'id_empresa';

    /** @var array */
    protected $fillable = ['nm_empresa', 'id_tp_empresa'];

    /**
     * ✅ ADICIONADO: Garante que os campos de data sejam tratados como objetos Carbon,
     * o que lida com valores nulos de forma segura.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * O "booting" method do modelo.
     * Adiciona um escopo global para filtrar automaticamente por tipo de empresa.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('tipoEmpresa', function (Builder $builder) {
            // Altere o '1' para o ID do tipo de empresa que deseja listar.
            $builder->where('id_tp_empresa', 1);
        });
    }

    /**
     * Define o relacionamento: Uma Empresa tem muitos Titulares.
     */
    public function titulares(): HasMany
    {
        // Garante que a chave estrangeira correta ('id_empresa') seja usada.
        return $this->hasMany(Titular::class, 'id_empresa', 'id_empresa');
    }

    /**
     * Define um acessor para o atributo 'nm_empresa'.
     *
     * Este método garante que o nome da empresa seja sempre
     * retornado em maiúsculas e lida com valores nulos.
     */
    protected function nmEmpresa(): Attribute
    {
        return Attribute::make(
            // A função 'get' é executada sempre que o nome é acedido.
            get: fn (?string $value) => $value ? mb_strtoupper($value, 'UTF-8') : null,
        );
    }

     public function pedidos(): HasMany  // ✅ 2. Renomeado para maior clareza
    {
        // ✅ 3. Corrigido para apontar para o Model PedidoTeste::class
        return $this->hasMany(PedidoTeste::class, 'id_empresa', 'id_empresa');
    }

     public function tipoEmpresa(): BelongsTo
    {
        return $this->belongsTo(TipoEmpresa::class, 'id_tp_empresa', 'id_tp_empresa');
    }

    /**
     * ✅ ADICIONADO: Define a relação inversa.
     * Uma Empresa pertence a um TipoMrs.
     */
    public function tipoMrs(): BelongsTo
    {
        return $this->belongsTo(TipoMrs::class, 'id_tp_mrs', 'id_tp_mrs');
    }



    
}
