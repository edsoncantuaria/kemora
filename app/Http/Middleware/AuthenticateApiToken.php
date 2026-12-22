<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        if ($token === '') {
            return response()->json(['message' => 'Token ausente. Envie Authorization: Bearer <token>.'], 401);
        }

        $user = User::query()->where('api_token', hash('sha256', $token))->first();
        if (! $user) {
            return response()->json(['message' => 'Token inválido.'], 401);
        }

        $request->attributes->set('api_user', $user);
        auth()->setUser($user);

        return $next($request);
    }
}
