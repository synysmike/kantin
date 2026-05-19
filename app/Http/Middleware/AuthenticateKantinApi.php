<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateKantinApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        $user = $this->userFromApiToken($request);
        if ($user instanceof User) {
            Auth::login($user);

            return $next($request);
        }

        throw new AuthenticationException;
    }

    public static function tokenCacheKey(string $plainToken): string
    {
        return 'kantin_api_token:'.hash('sha256', $plainToken);
    }

    public static function userFromApiToken(Request $request): ?User
    {
        $token = trim((string) $request->header('X-Kantin-Token'));
        if ($token === '') {
            return null;
        }

        $userId = Cache::get(self::tokenCacheKey($token));
        if (! $userId) {
            return null;
        }

        return User::query()->find($userId);
    }
}
