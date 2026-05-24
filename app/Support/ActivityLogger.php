<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    public const LEVEL_INFO = 'info';

    public const LEVEL_WARNING = 'warning';

    public const LEVEL_ERROR = 'error';

    /**
     * @param  array<string, mixed>  $context
     */
    public static function log(
        string $action,
        string $message,
        array $context = [],
        string $level = self::LEVEL_INFO,
        ?Request $request = null,
        ?User $user = null
    ): void {
        try {
            $actor = $user ?? Auth::user();
            if (! $actor instanceof User) {
                $actor = null;
            }

            $req = $request ?? (app()->bound('request') ? request() : null);

            ActivityLog::query()->create([
                'level' => $level,
                'action' => Str::limit($action, 64, ''),
                'message' => Str::limit($message, 2000, ''),
                'user_id' => $actor?->id,
                'username' => $actor?->username,
                'role' => $actor instanceof User ? $actor->primaryRole() : ($context['role'] ?? null),
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? Str::limit((string) $req->userAgent(), 512, '') : null,
                'context' => $context === [] ? null : $context,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Jangan gagalkan transaksi bisnis jika log gagal.
        }
    }

    public static function info(string $action, string $message, array $context = [], ?Request $request = null): void
    {
        static::log($action, $message, $context, self::LEVEL_INFO, $request);
    }

    public static function warning(string $action, string $message, array $context = [], ?Request $request = null): void
    {
        static::log($action, $message, $context, self::LEVEL_WARNING, $request);
    }

    public static function error(string $action, string $message, array $context = [], ?Request $request = null): void
    {
        static::log($action, $message, $context, self::LEVEL_ERROR, $request);
    }
}
