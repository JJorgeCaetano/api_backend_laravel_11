<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /** ---------------------- PUBLIC ENDPOINTS ---------------------- */

    /**
     * POST /api/login
     * body: { email, password, device_id }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'     => 'required|email|max:255',
            'password'  => 'required|string|max:255',
            'device_id' => 'required|string|max:255',
        ]);

        $credentials = $request->only('email', 'password');

        if (! $token = JWTAuth::attempt($credentials)) {
            return $this->noCache(response()->json(['error' => 'Login não autorizado!'], 401));
        }

        $user     = JWTAuth::user();
        $deviceId = $this->deviceId($request);
        $now      = Carbon::now();
        $ttl      = (int) JWTAuth::factory()->getTTL();
        $expires  = $now->copy()->addMinutes($ttl);

        try {
            DB::beginTransaction();

            // 1) limpa sessões expiradas
            DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('expires_at', '<=', $now)
                ->delete();

            // 2) lock pessimista nas sessões do user
            $activeSessions = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->get();

            // 3) impede sessão ativa em OUTRO device
            $hasActiveOtherDevice = $activeSessions->contains(function ($s) use ($now, $deviceId) {
                return $s->expires_at > $now && $s->device_id !== $deviceId;
            });

            if ($hasActiveOtherDevice) {
                DB::rollBack();
                return $this->noCache(response()->json([
                    'error' => 'Já existe uma sessão ativa para este usuário. Tente novamente após o término da sessão.'
                ], 409));
            }

            // 4) substitui/renova a sessão do MESMO device (se houver)
            $existingSameDevice = $activeSessions->first(fn ($s) => $s->device_id === $deviceId);
            $refreshToken = Str::random(64);

            if ($existingSameDevice) {
                DB::table('user_sessions')
                    ->where('id', $existingSameDevice->id)
                    ->update([
                        'session_token' => $token,
                        'refresh_token' => $refreshToken,
                        'updated_at'    => $now,
                        'expires_at'    => $expires,
                    ]);
            } else {
                DB::table('user_sessions')->insert([
                    'user_id'       => $user->id,
                    'device_id'     => $deviceId,
                    'session_token' => $token,
                    'refresh_token' => $refreshToken,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                    'expires_at'    => $expires,
                ]);
            }

            DB::commit();

            return $this->noCache(response()->json([
                'access_token'  => $token,
                'refresh_token' => $refreshToken,
                'device_id'     => $deviceId,
                'token_type'    => 'bearer',
                'expires_in'    => $ttl * 60,
            ], 200));

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->noCache(response()->json(['error' => 'Erro ao efetuar login'], 500));
        }
    }

    /** ---------------------- PROTECTED ENDPOINTS ---------------------- */

    /**
     * GET /api/me
     * Headers: Authorization: Bearer <token>, X-Device-Id: <device_id>
     */
    public function me(Request $request)
    {
        try {
            $user  = JWTAuth::parseToken()->authenticate();
            $token = (string) JWTAuth::getToken();
            if (! $user || ! $token) {
                return $this->noCache(response()->json(['error' => 'Usuário não encontrado'], 404));
            }

            $deviceId = $this->deviceId($request);

            $session = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('device_id', $deviceId)
                ->where('session_token', $token)
                ->where('expires_at', '>', now())
                ->first();

            if (! $session) {
                JWTAuth::invalidate(JWTAuth::getToken()); // invalida o token “fantasma”
                return $this->noCache(response()->json(['error' => 'Sessão inválida, expirada ou de outro dispositivo'], 401));
            }

            return $this->noCache(response()->json($user));

        } catch (\Exception $e) {
            return $this->noCache(response()->json(['error' => 'Token inválido ou expirado'], 401));
        }
    }

    /**
     * POST /api/logout
     * body/header: device_id (ou X-Device-Id)
     */
    public function logout(Request $request)
    {
        try {
            $user     = JWTAuth::parseToken()->authenticate();
            $token    = JWTAuth::getToken();
            $deviceId = $this->deviceId($request);

            if ($token) {
                JWTAuth::invalidate($token);
            }

            if ($user && $deviceId) {
                DB::table('user_sessions')
                    ->where('user_id', $user->id)
                    ->where('device_id', $deviceId)
                    ->delete();
            }

            return $this->noCache(response()->json(['message' => 'Sessão encerrada com sucesso.'], 200));

        } catch (\Exception $e) {
            return $this->noCache(response()->json(['message' => 'Sessão encerrada.'], 200));
        }
    }

    /**
     * POST /api/refresh
     * body: { refresh_token, device_id }
     */
    public function refresh(Request $request)
    {
        $data = $request->validate([
            'refresh_token' => 'required|string',
            'device_id'     => 'required|string|max:255',
        ]);

        $session = DB::table('user_sessions')
            ->where('device_id', $data['device_id'])
            ->where('refresh_token', $data['refresh_token'])
            ->first();

        if (! $session) {
            return $this->noCache(response()->json(['error' => 'Invalid refresh token'], 401));
        }

        $user = User::find($session->user_id);
        if (! $user) {
            return $this->noCache(response()->json(['error' => 'User not found'], 404));
        }

        $newAccess       = JWTAuth::fromUser($user);
        $newRefreshToken = Str::random(64);
        $ttlMinutes      = (int) config('jwt.ttl');

        DB::table('user_sessions')
            ->where('id', $session->id)
            ->update([
                'session_token' => $newAccess,
                'refresh_token' => $newRefreshToken,
                'expires_at'    => now()->addMinutes($ttlMinutes),
                'updated_at'    => now(),
            ]);

        return $this->noCache(response()->json([
            'access_token'  => $newAccess,
            'refresh_token' => $newRefreshToken,
            'device_id'     => $data['device_id'],
            'token_type'    => 'bearer',
            'expires_in'    => $ttlMinutes * 60,
        ], 200));
    }

    /** ---------------------- HELPERS ---------------------- */

    private function deviceId(Request $request): ?string
    {
        return $request->header('X-Device-Id') ?? $request->input('device_id');
    }

    private function noCache($response)
    {
        return $response
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}