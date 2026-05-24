<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireAdmin();

        $limit = min(500, max(1, (int) $request->query('limit', 200)));
        $action = trim((string) $request->query('action', ''));

        $query = ActivityLog::query()->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', 'like', $action.'%');
        }

        $rows = $query->limit($limit)->get();

        return response()->json([
            'ok' => true,
            'data' => $rows->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'level' => $log->level,
                'action' => $log->action,
                'message' => $log->message,
                'username' => $log->username,
                'role' => $log->role,
                'ipAddress' => $log->ip_address,
                'context' => $log->context,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $this->requireAdmin();

        $deleted = ActivityLog::query()->delete();

        ActivityLogger::info(
            'logs.clear',
            "System log dikosongkan ({$deleted} entri) oleh {$user->username}",
            ['deleted' => $deleted],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'System log berhasil dikosongkan.',
            'data' => ['deleted' => $deleted],
        ]);
    }

    private function requireAdmin(): User
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasRole('admin')) {
            abort(response()->json([
                'ok' => false,
                'message' => 'Hanya admin yang dapat mengakses system log.',
            ], 403));
        }

        return $user;
    }
}
