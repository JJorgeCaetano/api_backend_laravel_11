<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSession extends Model
{
    use HasFactory;

    protected $table = 'user_sessions';

    protected $fillable = [
        'user_id',
        'session_token',
        'device_id',
        'expires_at',
    ];

    public $timestamps = false; // ✅ porque a tabela já tem created_at definido
}
