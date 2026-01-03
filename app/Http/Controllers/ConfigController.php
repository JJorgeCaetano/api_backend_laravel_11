<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    /**
     * Retorna as configurações públicas de sessão para o front-end.
     * @return JsonResponse
     */
    public function getSessionConfig(): JsonResponse
    {
        // Pega o TTL do arquivo config/jwt.php, que lê do seu .env
        $jwtTtl = Config::get('jwt.ttl');

        return response()->json([
            // Garante que o valor é um número inteiro (resolvendo o TypeError)
            'session_ttl_minutes' => (int) $jwtTtl,
        ]);
    }
}