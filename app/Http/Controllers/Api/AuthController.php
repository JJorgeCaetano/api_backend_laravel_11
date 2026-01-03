<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Exception;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Log;


use Illuminate\Routing\Controller;

class AuthController extends Controller

{
    /**
     * CONSTRUTOR ESSENCIAL: Permite que 'login' e 'refresh' funcionem sem middleware estrito.
     */
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'refresh', 'logut']]);
    }
    
     public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (! $token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => 'Login não autorizado!'], 401);
        }

        $user = JWTAuth::user();
        $device_id = $request->input('device_id');
        $now = Carbon::now();

        // 1. LIMPEZA ARQUITETURAL
        DB::table('user_sessions')
            ->where('user_id', $user->id)
            ->where('expires_at', '<', $now)
            ->delete();

        // 2. BLOQUEIO ESTRITO
        $activeSession = DB::table('user_sessions')
            ->where('user_id', $user->id)
            ->where('expires_at', '>', $now)
            ->first();

        if ($activeSession) {
            JWTAuth::invalidate($token); // ✅ Usa $token
            return response()->json([
                'error' => 'Você já está logado em outra sessão. Faça logout para continuar.'
            ], 403);
        }
        
        // 3. BLOQUEIO DE COMPARTILHAMENTO DE SENHAS
        $stolenDeviceSession = DB::table('user_sessions')
            ->where('device_id', $device_id)
            ->where('user_id', '!=', $user->id)
            ->first();

        if ($stolenDeviceSession) {
            JWTAuth::invalidate($token); // ✅ Usa $token
            return response()->json([
                'error' => 'Login não autorizado neste dispositivo. Por favor, utilize um dispositivo autorizado.'
            ], 403);
        }

        // CÁLCULO DA EXPIRAÇÃO CORRIGIDO (Tipagem)
        $sessionTtl = (int) JWTAuth::factory()->getTTL();
        $expiresAt = $now->copy()->addMinutes($sessionTtl);

        // 4. CRIAÇÃO/SUBSTITUIÇÃO
        DB::table('user_sessions')
            ->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'session_token' => $token,
                    'device_id' => $device_id,
                    'created_at' => $now,
                    'expires_at' => $expiresAt
                ]
            );
        
        // 5. CHECAGEM DE PERMISSÕES
        $hasPermissions = DB::table('tb_permissoes')
            ->where('user_id', $user->id)
            ->where('status', true)
            ->exists();
        
        if (!$hasPermissions) {
            // ✅ CORREÇÃO FINAL: Usa a variável $token, eliminando o erro 500/JWTException
            JWTAuth::invalidate($token); 
            return response()->json(['error' => 'Você não tem permissão para acessar o sistema.'], 403);
        }

        return $this->respondWithToken($token, $user);
    }
    
    // ... (restante dos métodos me(), logout(), refresh(), respondWithToken) ...

    public function me(): JsonResponse
    {
        try {
            if (! $user = JWTAuth::parseToken()->authenticate()) {
                return response()->json(['message' => 'Usuário não autenticado.'], 401);
            }
            
            $currentSession = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('expires_at', '>', Carbon::now())
                ->value('session_token');

            if ($currentSession !== JWTAuth::getToken()->get() || !$currentSession) {
                return response()->json(['message' => 'Sessão inválida ou expirada. Faça login novamente.'], 403);
            }
            // ... (Restante do código me()) ...
            return response()->json(new UserResource($user));

        } catch (Exception $e) {
            Log::error('Erro ao buscar detalhes do usuário: ' . $e->getMessage());
            return response()->json(['message' => 'Ocorreu um erro interno ao buscar os detalhes do usuário.'], 500);
        }
    }

    public function logout(Request $request)
    {
        $token = JWTAuth::getToken();
        $userId = null;
        
        try {
            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            
            JWTAuth::invalidate($token);

        } catch (\Exception $e) {
            Log::warning('Tentativa de Logout com token inválido/expirado: ' . $e->getMessage());
        }

        if ($userId) {
            DB::table('user_sessions')
                ->where('user_id', $userId)
                ->delete();
        }

        return response()->json(['message' => 'Usuário desconectado com sucesso!']);
    }

    public function refresh(): JsonResponse
    {
        try {
            $newToken = JWTAuth::refresh();
            $user = JWTAuth::setToken($newToken)->user();
            
            if (!$user) {
                return response()->json(['error' => 'Falha de contexto do usuário após renovação.'], 500);
            }

            $now = Carbon::now();
            $sessionTtl = (int) JWTAuth::factory()->getTTL();
            $expiresAt = $now->copy()->addMinutes($sessionTtl);

            DB::table('user_sessions')
                ->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        'session_token' => $newToken,
                        'created_at' => $now,
                        'expires_at' => $expiresAt
                    ]
                );

            return $this->respondWithToken($newToken, $user);

        } catch (JWTException $e) {
            return response()->json(['error' => 'Sessão inválida para renovação.'], 401);
        } catch (Exception $e) {
            Log::error('Erro inesperado no refresh: ' . $e->getMessage());
            return response()->json(['error' => 'Erro interno na renovação de token.'], 500);
        }
    }

    protected function respondWithToken($token, $user): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => JWTAuth::factory()->getTTL(),
            'user' => new UserResource($user),
        ]);
    }
}