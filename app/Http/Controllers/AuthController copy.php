<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\UserSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{

  

public function login(Request $request)
{
    // 1. VALIDAÇÃO OBRIGATÓRIA (Mantida)
    $request->validate([
        'email' => 'required|email|max:255',
        'password' => 'required|string|max:255',
        'device_id' => 'required|string|max:255',
    ]);
    
    $credentials = $request->only('email', 'password');

    if (! $token = JWTAuth::attempt($credentials)) {
        return response()->json(['error' => 'Login não autorizado!'], 401);
    }

    $user = JWTAuth::user();
    $deviceId = $request->input('device_id'); 
    $now = Carbon::now();
    
    // ✅ CORREÇÃO: Gera o refresh_token e o access token aqui.
    $refreshToken = Str::random(64);
    
    // ... (Limpeza de sessão e blocos de segurança permanecem os mesmos) ...

    // 4. CRIAÇÃO/SUBSTITUIÇÃO (Atômica)
    $sessionTtl = (int) JWTAuth::factory()->getTTL();
    $expiresAt = $now->copy()->addMinutes($sessionTtl);

    DB::table('user_sessions')
        ->updateOrInsert(
            ['user_id' => $user->id],
            [
                'session_token' => $token,
                'refresh_token' => $refreshToken, // ✅ ADICIONADO: O valor que faltava
                'device_id'     => $deviceId,     // ✅ ADICIONADO: O valor que faltava
                'created_at'    => $now,
                'expires_at'    => $expiresAt
            ]
        );
    
    // ... (restante da checagem de permissões) ...

    return response()->json([
        'access_token'  => $token,
        'refresh_token' => $refreshToken, // ✅ Retorna o novo refresh token
        'device_id'     => $deviceId,
        'token_type'    => 'bearer',
        'expires_in'    => $sessionTtl * 60,
    ]);
}

    public function me()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json(['error' => 'Usuário não encontrado'], 404);
            }
            
            // ✅ VERIFICAÇÃO CRÍTICA DE SESSÃO ÚNICA (Anti-Theft)
            $session = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('session_token', JWTAuth::getToken()->get()) // Verifica se o token é o ativo
                ->where('expires_at', '>', now())
                ->first();

            if (!$session) {
                // Se o token não for o mais recente ou tiver expirado, rejeita
                return response()->json(['error' => 'Sessão inválida ou expirada'], 401);
            }
            // Fim da verificação

            return response()->json($user);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Token inválido ou expirado'], 401);
        }
    }

    public function logout()
{
    try {
        $user = JWTAuth::parseToken()->authenticate();

        // 1. Invalida o JWT (para que não possa ser usado imediatamente)
        JWTAuth::invalidate(JWTAuth::getToken());

        // 2. EXCLUI o registro da sessão do usuário (Logout Definitivo)
        DB::table('user_sessions')
            ->where('user_id', $user->id)
            ->delete();

        return response()->json(['message' => 'Sessão encerrada com sucesso.'], 200);

    } catch (\Exception $e) {
        // Se o token já expirou ou é inválido, apenas garante a exclusão
        if (isset($user)) {
             DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->delete();
        }
        return response()->json(['message' => 'Sessão encerrada com sucesso.'], 200);
    }
}

    public function refresh(Request $request)
    {
        // Pega o refresh token do corpo (enviado pelo cliente)
        $refreshToken = $request->input('refresh_token');
        $ttlMinutes = (int) config('jwt.ttl');

        if (!$refreshToken) {
            return response()->json(['error' => 'Refresh token não fornecido'], 400);
        }

        // 1. Busca a sessão ativa no banco de dados
        $session = DB::table('user_sessions')
            ->where('refresh_token', $refreshToken)
            ->where('expires_at', '>', now()) // Sessão deve estar ativa
            ->first();

        if (!$session) {
            return response()->json(['error' => 'Sessão expirada ou inválida'], 401);
        }

        // 2. Criar novo token JWT
        $user = \App\Models\User::find($session->user_id);
        if (!$user) {
            // Limpa a sessão órfã no DB se o usuário for deletado
            DB::table('user_sessions')->where('id', $session->id)->delete();
            return response()->json(['error' => 'Usuário não encontrado'], 404);
        }

        $newToken = JWTAuth::fromUser($user);
        $newRefreshToken = Str::random(64); // Gera um novo refresh token para segurança

        // 3. Atualiza a sessão no banco de dados
        DB::table('user_sessions')
            ->where('id', $session->id)
            ->update([
                'session_token' => $newToken,
                'refresh_token' => $newRefreshToken,
                'expires_at'    => now()->addMinutes($ttlMinutes),
                'updated_at'    => now(),
            ]);

        return response()->json([
            'access_token'  => $newToken,
            'refresh_token' => $newRefreshToken,
            'token_type'    => 'bearer',
            'expires_in'    => $ttlMinutes * 60,
        ]);
    }

   

public function refreshSession()
{
    // Obtém o token atual e o usuário autenticado
    $token = JWTAuth::getToken();
    $user = JWTAuth::user(); 
    
    // Gera um novo token JWT (opcional, mas recomendado)
    $newToken = JWTAuth::refresh($token);

    // Calcula nova data de expiração
    $sessionTtl = (int) config('jwt.ttl'); 
    $expiresAt = Carbon::now()->addMinutes($sessionTtl);

    // 1. Atualiza a sessão no banco de dados
    DB::table('user_sessions')
        ->where('user_id', $user->id)
        ->update([
            'session_token' => $newToken,
            'expires_at' => $expiresAt,
            'updated_at' => Carbon::now()
        ]);

    return response()->json([
        'access_token' => $newToken,
        'token_type' => 'bearer',
        'expires_in' => $sessionTtl * 60, // TTL em segundos
    ]);
}

}