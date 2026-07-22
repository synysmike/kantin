<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateKantinApi;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\KantinApiToken;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('username', $validated['username'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            ActivityLogger::warning(
                'auth.login_failed',
                'Login gagal untuk username: '.$validated['username'],
                ['username' => $validated['username']],
                $request
            );

            return response()->json([
                'ok' => false,
                'message' => 'Username atau password salah.',
            ], 401);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $apiToken = KantinApiToken::issueForUser($user);

        ActivityLogger::info(
            'auth.login',
            "Login berhasil: {$user->username} ({$user->primaryRole()})",
            ['userId' => $user->id],
            $request,
            $user
        );

        return response()->json([
            'ok' => true,
            'apiToken' => $apiToken,
            'session' => [
                'username' => $user->username,
                'nama' => $user->name,
                'role' => $user->primaryRole(),
                'studentUid' => $user->student_uid ?? '',
                'studentNoInduk' => $this->resolveLinkedNis($user),
                'loginAt' => now()->toIso8601String(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = Auth::user();
        if ($user instanceof User) {
            ActivityLogger::info(
                'auth.logout',
                "Logout: {$user->username}",
                ['userId' => $user->id],
                $request,
                $user
            );
        }

        KantinApiToken::revoke($request->header('X-Kantin-Token'));

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'message' => 'Sesi berakhir.',
        ]);
    }

    public function session(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $user = AuthenticateKantinApi::userFromApiToken($request);
            if ($user instanceof User) {
                Auth::login($user);
            }
        }

        if (! $user instanceof User) {
            return response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang.',
            ], 401);
        }

        $apiToken = KantinApiToken::issueForUser($user);

        return response()->json([
            'ok' => true,
            'apiToken' => $apiToken,
            'session' => [
                'username' => $user->username,
                'nama' => $user->name,
                'role' => $user->primaryRole(),
                'studentUid' => $user->student_uid ?? '',
                'studentNoInduk' => $this->resolveLinkedNis($user),
                'loginAt' => now()->toIso8601String(),
            ],
        ]);
    }

    private function resolveLinkedNis(User $user): string
    {
        $uid = trim((string) ($user->student_uid ?? ''));
        if ($uid === '') {
            return '';
        }

        return (string) (Student::query()->where('uid', $uid)->value('no_induk') ?? '');
    }
}
