<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;

class EnsureValidDeviceSession
{
    public function handle(Request $request, Closure $next)
    {
        // Exige device_id sempre
        $deviceId = $request->header('X-Device-Id') ?? $request->input('device_id');
        if (!$deviceId) {
            return response()->json(['error' => 'Device ID ausente.'], 400);
        }

        try {
            $token = JWTAuth::getToken();
            if (!$token) {
                return response()->json(['error' => 'Token ausente.'], 401);
            }

            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json(['error' => 'Usuário não encontrado.'], 404);
            }

            // Confere se a sessão deste token + device ainda é válida
            $session = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('session_token', $token->get())
                ->where('device_id', $deviceId)
                ->where('expires_at', '>', now())
                ->first();

            if (!$session) {
                // invalida o token por segurança e bloqueia
                JWTAuth::invalidate($token);
                return response()->json(['error' => 'Sessão inválida/expirada ou não pertence ao dispositivo.'], 401);
            }

        } catch (\Throwable $e) {
            return response()->json(['error' => 'Token inválido ou expirado'], 401);
        }

        // No-cache forte em rotas protegidas
        $response = $next($request);
        return $response
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
