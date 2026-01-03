<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\User;
use App\Models\UserRefreshToken;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            return response()->json(['error' => 'Credenciais inválidas'], 401);
        }

        $user = Auth::user();

        // 🔑 Gera o access_token (ex.: Sanctum ou JWT)
        $accessToken = $user->createToken('api')->plainTextToken;

        // 🔄 Gera o refresh_token
        $refreshToken = Str::random(64);

        // Salva o refresh_token no banco
        UserRefreshToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'refresh_token' => $refreshToken,
                'expires_at' => Carbon::now()->addDays(7),
            ]
        );

        return response()->json([
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => 3600, // 1h para o access_token
            'user' => $user,
        ]);
    }
}
