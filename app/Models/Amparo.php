<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * App\Models\Amparo
 *
 * @property int $id_amparo
 * @property bool $amparo_ativo
 * @property int|null $id_categoria
 * @property string $nm_amparo
 * @property-read \App\Models\Categoria|null $categoria
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Titular[] $titulares
 * @property-read int|null $titulares_count
 * 
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo ativos()
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo porCategoria($idCategoria)
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo whereAmparoAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo whereIdAmparo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo whereIdCategoria($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Amparo whereNmAmparo($value)
 */
class Amparo extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tb_amparos';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id_amparo';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'amparo_ativo',
        'id_categoria',
        'nm_amparo',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'id_amparo' => 'integer',
        'amparo_ativo' => 'boolean',
        'id_categoria' => 'integer',
        'nm_amparo' => 'string',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'amparo_ativo' => true,
        'id_categoria' => 11, // Valor padrão conforme a estrutura
    ];

    /**
     * Relacionamento com a categoria
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Relacionamento com titulares
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function titulares(): HasMany
    {
        return $this->hasMany(Titular::class, 'id_amparo', 'id_amparo');
    }

    /**
     * Scope para buscar apenas amparos ativos
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('amparo_ativo', true);
    }

    /**
     * Scope para filtrar por categoria
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $idCategoria
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePorCategoria(Builder $query, int $idCategoria): Builder
    {
        return $query->where('id_categoria', $idCategoria);
    }

    /**
     * Scope para busca por nome do amparo
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $nome
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWhereNome(Builder $query, string $nome): Builder
    {
        return $query->where('nm_amparo', 'like', '%' . $nome . '%');
    }

    /**
     * Busca amparos ordenados por nome
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getOrdenadosPorNome(): Collection
    {
        return static::ativos()
            ->orderBy('nm_amparo')
            ->get();
    }

    /**
     * Busca amparo por ID com verificação de ativo
     *
     * @param int $idAmparo
     * @return \Amparo|null
     */
    public static function findAtivo(int $idAmparo): ?self
    {
        return static::ativos()
            ->where('id_amparo', $idAmparo)
            ->first();
    }

    /**
     * Verifica se o amparo está ativo
     *
     * @return bool
     */
    public function estaAtivo(): bool
    {
        return $this->amparo_ativo === true;
    }

    /**
     * Ativa o amparo
     *
     * @return bool
     */
    public function ativar(): bool
    {
        return $this->update(['amparo_ativo' => true]);
    }

    /**
     * Desativa o amparo
     *
     * @return bool
     */
    public function desativar(): bool
    {
        return $this->update(['amparo_ativo' => false]);
    }

    /**
     * Get the formatted name with status
     *
     * @return string
     */
    public function getNomeFormatadoAttribute(): string
    {
        $status = $this->estaAtivo() ? '✅' : '❌';
        return "{$this->nm_amparo} {$status}";
    }

    /**
     * Count active amparos by category
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function countAtivosPorCategoria(): Collection
    {
        return static::ativos()
            ->with('categoria')
            ->select('id_categoria', \DB::raw('COUNT(*) as total'))
            ->groupBy('id_categoria')
            ->get();
    }

    /**
     * Boot method for model events
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Evento para registrar log ao criar/atualizar
        static::updating(function ($amparo) {
            \Log::info("Amparo atualizado: {$amparo->id_amparo}", [
                'alteracoes' => $amparo->getDirty()
            ]);
        });

        // Validar nome único ao criar
        static::creating(function ($amparo) {
            $exists = static::where('nm_amparo', $amparo->nm_amparo)->exists();
            if ($exists) {
                throw new \Exception("Já existe um amparo com o nome: {$amparo->nm_amparo}");
            }
        });
    }
}