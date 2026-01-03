<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Builder; // 1. Importe a classe Builder
use Illuminate\Database\Eloquent\Casts\Attribute; // 2. Importe a classe Attribute

class tb_empresas extends Model
{
    use HasFactory, Notifiable;

    /** @var string */
    protected $table = 'tb_empresas'; // Especifica o nome da tabela

    /** @var array */
    protected $fillable = ['nm_empresa', 'id_tp_empresa']; // Campos que podem ser preenchidos em massa

    /**
     * O "booting" method do modelo.
     * Adiciona um escopo global para filtrar automaticamente por tipo de empresa.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('tipoEmpresa', function (Builder $builder) {
            // ✅ 3. Adiciona a condição para filtrar por id_tp_empresa.
            //    Altere o '1' para o ID do tipo de empresa que deseja listar.
            $builder->where('id_tp_empresa', 1);
        });
    }

    /**
     * Define o relacionamento: Uma Empresa tem muitos Titulares.
     */
    public function titulares(): HasMany
    {
        return $this->hasMany(Titular::class, 'id_empresa');
    }

    /**
     * Define um acessor para o atributo 'name'.
     *
     * Este método garante que o nome da empresa seja sempre
     * retornado em maiúsculas.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            // ✅ 4. A função 'get' é executada sempre que o nome é acedido.
            get: fn (string $value) => mb_strtoupper($value, 'UTF-8'),
        );
    }
}
