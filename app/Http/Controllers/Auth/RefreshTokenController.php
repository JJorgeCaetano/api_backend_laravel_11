<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserRefreshToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RefreshTokenController extends Controller
{
    public function refresh(Request $request)
    {
        $refreshToken = $request->input('refresh_token');

        if (!$refreshToken) {
            return response()->json(['error' => 'Refresh token não fornecido'], 400);
        }

        $tokenRecord = UserRefreshToken::where('refresh_token', $refreshToken)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$tokenRecord) {
            return response()->json(['error' => 'Refresh token inválido ou expirado'], 401);
        }

        $user = $tokenRecord->user;

        // Gera novo access token (JWT, Sanctum ou outro sistema que esteja usando)
        $accessToken = $user->createToken('api')->plainTextToken;

        // Gera novo refresh token
        $newRefreshToken = Str::random(64);
        $tokenRecord->update([
            'refresh_token' => $newRefreshToken,
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        return response()->json([
            'access_token' => $accessToken,
            'refresh_token' => $newRefreshToken,
            'expires_in' => 3600, // 1h de validade do access_token
        ]);
    }
}
