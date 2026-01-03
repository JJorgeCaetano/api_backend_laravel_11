<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // 1. ADAPTADO: Trait para autenticação de API
use Illuminate\Support\Facades\Hash; // Import para o Hashing

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens; // 1. ADAPTADO: Trait adicionado

    protected $table = 'tb_usuarios';
    protected $primaryKey = 'id_usuario';

    const CREATED_AT = 'cad_usuario';
    const UPDATED_AT = null;

    protected $fillable = [
        'usuario_ativo',
        'permissoes',
        'nm_contato_mrs',
        'nm_usuario',
        'nm_senha',
        'logado',
        'last_login',
        'consultor_agenda',
        'id_perfil_1',
    ];

    protected $hidden = [
        'nm_senha',
    ];

    protected $casts = [
        'usuario_ativo' => 'boolean',
        'logado' => 'boolean',
        'consultor_agenda' => 'boolean',
        'cad_usuario' => 'datetime',
        'last_login' => 'datetime',
        'permissoes' => 'array',
    ];

    /**
     * Sobrescreve o método para usar a coluna de senha customizada.
     */
    public function getAuthPassword()
    {
        return $this->nm_senha;
    }

    /**
     * 2. ADAPTADO: Relação inversa com PedidoTeste.
     * Um usuário pode ter muitos pedidos.
     */
    public function pedidos(): HasMany
    {
        return $this->hasMany(PedidoTeste::class, 'id_usuario', 'id_usuario');
    }

    /**
     * 3. ADAPTADO: Mutator para fazer o Hashing automático da senha.
     * Esta função é chamada automaticamente sempre que a propriedade 'nm_senha' é definida.
     */
    public function setNmSenhaAttribute($value)
    {
        // Só faz o hash se o valor não estiver vazio e não for já um hash
        if (!empty($value)) {
            $this->attributes['nm_senha'] = Hash::make($value);
        }
    }
}