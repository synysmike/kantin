<?php

namespace App\Support;

use App\Http\Middleware\AuthenticateKantinApi;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class KantinApiToken
{
    public static function issueForUser(User $user): string
    {
        $token = Str::random(64);
        $minutes = max(1, (int) config('session.lifetime', 120));
        Cache::put(
            AuthenticateKantinApi::tokenCacheKey($token),
            $user->id,
            now()->addMinutes($minutes)
        );

        return $token;
    }

    public static function revoke(?string $plainToken): void
    {
        if ($plainToken === null || trim($plainToken) === '') {
            return;
        }

        Cache::forget(AuthenticateKantinApi::tokenCacheKey(trim($plainToken)));
    }
}
