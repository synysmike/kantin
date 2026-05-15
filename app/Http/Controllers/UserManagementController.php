<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->orderBy('username')
            ->get()
            ->map(fn (User $user) => $this->toListItem($user));

        return response()->json([
            'ok' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'nama' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:4'],
            'role' => ['required', Rule::in(['admin', 'kasir', 'wali'])],
            'studentUid' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['role'] === 'wali' && ($validated['studentUid'] ?? '') === '') {
            return response()->json([
                'ok' => false,
                'message' => 'UID siswa wajib diisi untuk akun wali murid.',
            ], 422);
        }

        if ($validated['role'] === 'wali' && ! Student::query()->where('uid', $validated['studentUid'])->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'UID siswa tidak ditemukan di data kartu siswa.',
            ], 422);
        }

        $user = User::query()->create([
            'username' => $validated['username'],
            'name' => $validated['nama'],
            'email' => $this->syntheticEmail($validated['username']),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'student_uid' => $validated['role'] === 'wali' ? $validated['studentUid'] : null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil dibuat.',
            'data' => $this->toListItem($user),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'username' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'nama' => ['sometimes', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:4'],
            'role' => ['sometimes', Rule::in(['admin', 'kasir', 'wali'])],
            'studentUid' => ['nullable', 'string', 'max:255'],
        ]);

        $nextRole = $validated['role'] ?? $user->role;

        $nextStudentUid = null;
        if ($nextRole === 'wali') {
            $nextStudentUid = array_key_exists('studentUid', $validated)
                ? trim((string) $validated['studentUid'])
                : trim((string) ($user->student_uid ?? ''));
        }

        if ($nextRole === 'wali' && ($nextStudentUid === '' || $nextStudentUid === null)) {
            return response()->json([
                'ok' => false,
                'message' => 'UID siswa wajib diisi untuk akun wali murid.',
            ], 422);
        }

        if ($nextRole === 'wali' && ! Student::query()->where('uid', $nextStudentUid)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'UID siswa tidak ditemukan di data kartu siswa.',
            ], 422);
        }

        if ($user->role === 'admin' && $nextRole !== 'admin') {
            $remainingAdmins = User::query()->where('role', 'admin')->where('id', '!=', $user->id)->count();
            if ($remainingAdmins < 1) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Minimal harus ada 1 akun admin lain sebelum mengubah role akun ini.',
                ], 422);
            }
        }

        if (array_key_exists('username', $validated) && $validated['username'] !== $user->username) {
            $user->username = $validated['username'];
            $user->email = $this->syntheticEmail($validated['username']);
        }

        if (array_key_exists('nama', $validated)) {
            $user->name = $validated['nama'];
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->role = $nextRole;
        $user->student_uid = $nextStudentUid;

        $user->save();

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil diperbarui.',
            'data' => $this->toListItem($user->fresh()),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->role === 'admin') {
            $adminCount = User::query()->where('role', 'admin')->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Minimal harus ada 1 akun admin.',
                ], 422);
            }
        }

        $user->delete();

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil dihapus.',
        ]);
    }

    private function syntheticEmail(string $username): string
    {
        $safe = strtolower(preg_replace('/[^a-z0-9._-]+/i', '-', trim($username)));

        return ($safe ?: 'user') . '@users.kantin.local';
    }

    /** @return array{id: int, username: string, nama: string, role: string, studentUid: string} */
    private function toListItem(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'nama' => $user->name,
            'role' => $user->role,
            'studentUid' => $user->student_uid ?? '',
        ];
    }
}
