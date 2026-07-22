<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'password' => ['required', 'string', 'min:8'],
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
            'student_uid' => $validated['role'] === 'wali' ? $validated['studentUid'] : null,
        ]);

        $user->syncRoles([$validated['role']]);

        ActivityLogger::info('user.create', "User baru: {$user->username} ({$validated['role']})", [
            'userId' => $user->id,
            'role' => $validated['role'],
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil dibuat.',
            'data' => $this->toListItem($user->fresh()),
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
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['sometimes', Rule::in(['admin', 'kasir', 'wali'])],
            'studentUid' => ['nullable', 'string', 'max:255'],
        ]);

        $nextRole = $validated['role'] ?? $user->primaryRole();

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

        if ($user->hasRole('admin') && $nextRole !== 'admin') {
            $remainingAdmins = User::query()->role('admin')->where('id', '!=', $user->id)->count();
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

        $user->student_uid = $nextRole === 'wali' ? $nextStudentUid : null;

        $user->save();

        if (array_key_exists('role', $validated)) {
            $user->syncRoles([$nextRole]);
        }

        ActivityLogger::info('user.update', "Ubah user: {$user->username}", ['userId' => $user->id], $request);

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil diperbarui.',
            'data' => $this->toListItem($user->fresh()),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->hasRole('admin')) {
            $adminCount = User::query()->role('admin')->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Minimal harus ada 1 akun admin.',
                ], 422);
            }
        }

        $username = $user->username;
        $user->delete();

        ActivityLogger::info('user.delete', "Hapus user: {$username}");

        return response()->json([
            'ok' => true,
            'message' => 'User berhasil dihapus.',
        ]);
    }

    public function downloadWaliTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Wali Murid');
        $sheet->fromArray([
            ['username', 'nama', 'password', 'nis'],
        ], null, 'A1');
        $sheet->fromArray([
            ['wali.contoh', 'Nama Wali Contoh', 'Password#2026', '1234567890'],
        ], null, 'A2');

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'template_impor_wali_murid.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importWali(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        $path = $request->file('file')->getRealPath();
        if ($path === false) {
            return response()->json([
                'ok' => false,
                'message' => 'Berkas tidak dapat dibaca.',
            ], 422);
        }

        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal membaca Excel. Pastikan format .xlsx/.xls valid (disarankan unduh template dari halaman ini).',
            ], 422);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();
        $headerRow = $sheet->rangeToArray('A1:'.$highestColumn.'1', null, true, false)[0];

        try {
            $colIndexes = $this->resolveWaliImportColumns($headerRow);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $claimedNisInFile = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $rowValues = $sheet->rangeToArray('A'.$row.':'.$highestColumn.$row, null, true, false)[0];
            $cells = $this->waliCellsByKey($rowValues, $colIndexes);

            $username = trim((string) ($cells['username'] ?? ''));
            $nama = trim((string) ($cells['nama'] ?? ''));
            $password = (string) ($cells['password'] ?? '');
            $nis = $this->normalizeImportNis($cells['nis'] ?? null);

            if ($username === '' && $nama === '' && $nis === '' && trim($password) === '') {
                $skipped++;

                continue;
            }

            try {
                if ($username === '' || $nama === '') {
                    throw new \InvalidArgumentException('Username dan nama wajib diisi.');
                }
                if ($nis === '') {
                    throw new \InvalidArgumentException('NIS siswa wajib diisi agar akun wali tertaut.');
                }
                if (isset($claimedNisInFile[$nis])) {
                    throw new \InvalidArgumentException("NIS {$nis} sudah dipakai di baris {$claimedNisInFile[$nis]} berkas yang sama.");
                }

                $student = Student::query()->where('no_induk', $nis)->first();
                if (! $student) {
                    throw new \InvalidArgumentException("NIS {$nis} tidak ditemukan di data kartu siswa. Impor/daftarkan siswa dulu.");
                }

                $studentUid = (string) $student->uid;
                $existingByUsername = User::query()->where('username', $username)->first();

                $otherWali = User::query()
                    ->role('wali')
                    ->where('student_uid', $studentUid)
                    ->when($existingByUsername, fn ($q) => $q->where('id', '!=', $existingByUsername->id))
                    ->first();
                if ($otherWali) {
                    throw new \InvalidArgumentException("NIS {$nis} sudah tertaut ke akun wali \"{$otherWali->username}\".");
                }

                if ($existingByUsername) {
                    if (! $existingByUsername->hasRole('wali')) {
                        throw new \InvalidArgumentException("Username \"{$username}\" sudah dipakai akun non-wali.");
                    }

                    $existingByUsername->name = $nama;
                    $existingByUsername->student_uid = $studentUid;
                    if (trim($password) !== '') {
                        if (strlen(trim($password)) < 8) {
                            throw new \InvalidArgumentException('Password minimal 8 karakter.');
                        }
                        $existingByUsername->password = trim($password);
                    }
                    $existingByUsername->save();
                    $existingByUsername->syncRoles(['wali']);
                    $updated++;
                } else {
                    if (trim($password) === '') {
                        throw new \InvalidArgumentException('Password wajib diisi untuk akun baru (min. 8 karakter).');
                    }
                    if (strlen(trim($password)) < 8) {
                        throw new \InvalidArgumentException('Password minimal 8 karakter.');
                    }

                    DB::transaction(function () use ($username, $nama, $password, $studentUid): void {
                        $user = User::query()->create([
                            'username' => $username,
                            'name' => $nama,
                            'email' => $this->syntheticEmail($username),
                            'password' => trim($password),
                            'student_uid' => $studentUid,
                        ]);
                        $user->syncRoles(['wali']);
                    });
                    $created++;
                }

                $claimedNisInFile[$nis] = $row;
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $row,
                    'message' => $e->getMessage(),
                ];
            }
        }

        ActivityLogger::info('user.import_wali', "Impor wali: {$created} baru, {$updated} diperbarui", [
            'created' => $created,
            'updated' => $updated,
            'errors' => count($errors),
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Impor selesai.',
            'data' => [
                'created' => $created,
                'updated' => $updated,
                'skipped_empty_rows' => $skipped,
                'errors' => $errors,
            ],
        ]);
    }

    /**
     * @param  array<int, string|null>  $headerRow
     * @return array<string, int>
     */
    private function resolveWaliImportColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $cell) {
            $key = $this->normalizeWaliImportHeader($cell);
            if ($key !== null && ! array_key_exists($key, $map)) {
                $map[$key] = $index;
            }
        }

        foreach (['username', 'nama', 'password', 'nis'] as $req) {
            if (! isset($map[$req])) {
                throw new \InvalidArgumentException('Kolom wajib "'.$req.'" tidak ditemukan di baris header. Gunakan template unduhan.');
            }
        }

        return $map;
    }

    private function normalizeWaliImportHeader(mixed $cell): ?string
    {
        $raw = strtolower(trim((string) $cell));
        if ($raw === '') {
            return null;
        }

        $aliases = [
            'username' => 'username',
            'user' => 'username',
            'nama' => 'nama',
            'nama wali' => 'nama',
            'nama_wali' => 'nama',
            'password' => 'password',
            'kata sandi' => 'password',
            'sandi' => 'password',
            'nis' => 'nis',
            'no induk' => 'nis',
            'no_induk' => 'nis',
            'nis siswa' => 'nis',
        ];

        return $aliases[$raw] ?? (preg_match('/^[a-z_]+$/', $raw) ? $raw : null);
    }

    /**
     * @param  array<int, mixed>  $rowValues
     * @param  array<string, int>  $colIndexes
     * @return array<string, mixed>
     */
    private function waliCellsByKey(array $rowValues, array $colIndexes): array
    {
        $out = [];
        foreach ($colIndexes as $key => $index) {
            $out[$key] = $rowValues[$index] ?? null;
        }

        return $out;
    }

    private function normalizeImportNis(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (floor($value) == $value) {
                return (string) (int) $value;
            }

            return trim(rtrim(rtrim(sprintf('%.12F', $value), '0'), '.'));
        }

        return trim((string) $value);
    }

    private function syntheticEmail(string $username): string
    {
        $safe = strtolower(preg_replace('/[^a-z0-9._-]+/i', '-', trim($username)));

        return ($safe ?: 'user').'@users.kantin.local';
    }

    /** @return array{id: int, username: string, nama: string, role: string, studentUid: string} */
    private function toListItem(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'nama' => $user->name,
            'role' => $user->primaryRole(),
            'studentUid' => $user->student_uid ?? '',
        ];
    }
}
