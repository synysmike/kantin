<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\StudentDailyLimit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(): JsonResponse
    {
        $students = Student::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (Student $student) => $this->toPayload($student));

        return response()->json([
            'ok' => true,
            'data' => $students,
        ]);
    }

    public function showByUid(string $uid): JsonResponse
    {
        return $this->showByCardCode($uid);
    }

    /**
     * Lookup siswa dari kode QR kartu (NIS / no_induk). Fallback uid legacy.
     */
    public function showByNis(string $nis): JsonResponse
    {
        return $this->showByCardCode($nis);
    }

    private function showByCardCode(string $code): JsonResponse
    {
        $student = \App\Support\StudentCardLookup::find($code);
        if (! $student) {
            return response()->json([
                'ok' => false,
                'message' => 'Data siswa tidak ditemukan untuk NIS / kode kartu tersebut.',
            ], 404);
        }

        $payload = $this->toPayload($student);
        $payload = array_merge($payload, StudentDailyLimit::limitSnapshot($student));

        return response()->json([
            'ok' => true,
            'data' => $payload,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, null);

        $student = Student::query()->create($validated);

        ActivityLogger::info('student.create', "Siswa baru UID {$student->uid} ({$student->nama})", [
            'uid' => $student->uid,
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Data siswa berhasil disimpan.',
            'data' => $this->toPayload($student),
        ]);
    }

    public function update(Request $request, string $uid): JsonResponse
    {
        $student = Student::query()->where('uid', $uid)->first();
        if (! $student) {
            return response()->json([
                'ok' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $user = Auth::user();
        if ($user instanceof User && $user->hasRole('wali')) {
            $linked = trim((string) ($user->student_uid ?? ''));
            if ($linked === '' || $linked !== $uid) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Anda hanya dapat mengubah biodata siswa yang tertaut pada akun ini.',
                ], 403);
            }
        }

        $validated = $this->validatePayload($request, $student);

        if ($user instanceof User && $user->hasRole('wali')) {
            unset(
                $validated['no_induk'],
                $validated['uid'],
                $validated['saldo'],
                $validated['limit_harian'],
                $validated['status_kartu']
            );
        }

        $student->fill($validated);
        $student->save();

        ActivityLogger::info('student.update', "Ubah data siswa UID {$uid}", ['uid' => $uid], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Data siswa berhasil diperbarui.',
            'data' => $this->toPayload($student),
        ]);
    }

    public function destroy(string $uid): JsonResponse
    {
        $student = Student::query()->where('uid', $uid)->first();
        if (! $student) {
            return response()->json([
                'ok' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $nama = $student->nama;
        $student->delete();

        ActivityLogger::info('student.delete', "Hapus siswa UID {$uid} ({$nama})", ['uid' => $uid]);

        return response()->json([
            'ok' => true,
            'message' => 'Data siswa berhasil dihapus.',
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Siswa');

        $headers = [
            'uid',
            'nama',
            'no_induk',
            'kelas',
            'jenis_kelamin',
            'tanggal_lahir',
            'status_kartu',
            'limit_harian',
            'alamat_rumah',
            'nama_wali',
            'no_hp_wali',
            'alergi_makanan',
            'catatan_khusus',
            'saldo',
        ];

        $sheet->fromArray([$headers], null, 'A1');

        $sheet->fromArray([[
            '1099001',
            'Contoh Siswa',
            '20260001',
            '8A',
            'L',
            '2012-05-01',
            'Aktif',
            30000,
            'Alamat contoh',
            'Nama Wali',
            '081234567890',
            '',
            '',
            0,
        ]], null, 'A2');

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'template_impor_siswa_kantin.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request): JsonResponse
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
            $colIndexes = $this->resolveImportColumns($headerRow);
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

        for ($row = 2; $row <= $highestRow; $row++) {
            $rowValues = $sheet->rangeToArray('A'.$row.':'.$highestColumn.$row, null, true, false)[0];
            $cells = $this->cellsByKey($rowValues, $colIndexes);

            $uid = $this->normalizeImportUid($cells['uid'] ?? null);
            if ($uid === '') {
                $skipped++;

                continue;
            }

            try {
                $payload = $this->payloadFromImportCells($cells);
                $student = Student::query()->where('uid', $payload['uid'])->first();

                if ($student) {
                    $student->fill($payload);
                    $student->save();
                    $updated++;
                } else {
                    Student::query()->create($payload);
                    $created++;
                }
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $row,
                    'message' => $e->getMessage(),
                ];
            }
        }

        ActivityLogger::info('student.import', "Impor siswa: {$created} baru, {$updated} diperbarui", [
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
    private function resolveImportColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $cell) {
            $key = $this->normalizeImportHeader($cell);
            if ($key !== null && ! array_key_exists($key, $map)) {
                $map[$key] = $index;
            }
        }

        $required = ['uid', 'nama', 'no_induk'];
        foreach ($required as $req) {
            if (! isset($map[$req])) {
                $label = $req === 'no_induk' ? 'nis / no_induk' : $req;
                throw new \InvalidArgumentException('Kolom wajib "'.$label.'" tidak ditemukan di baris header. Gunakan template unduhan.');
            }
        }

        return $map;
    }

    private function normalizeImportHeader(mixed $cell): ?string
    {
        $raw = strtolower(trim((string) $cell));
        if ($raw === '') {
            return null;
        }

        $aliases = [
            'id kartu' => 'uid',
            'uid' => 'uid',
            'rfid' => 'uid',
            'nama' => 'nama',
            'nama siswa' => 'nama',
            'no induk' => 'no_induk',
            'no_induk' => 'no_induk',
            'nis' => 'no_induk',
            'kelas' => 'kelas',
            'jenis kelamin' => 'jenis_kelamin',
            'jenis_kelamin' => 'jenis_kelamin',
            'jk' => 'jenis_kelamin',
            'tanggal lahir' => 'tanggal_lahir',
            'tanggal_lahir' => 'tanggal_lahir',
            'ttl' => 'tanggal_lahir',
            'status kartu' => 'status_kartu',
            'status_kartu' => 'status_kartu',
            'limit harian' => 'limit_harian',
            'limit_harian' => 'limit_harian',
            'alamat' => 'alamat_rumah',
            'alamat rumah' => 'alamat_rumah',
            'alamat_rumah' => 'alamat_rumah',
            'nama wali' => 'nama_wali',
            'nama_wali' => 'nama_wali',
            'no hp wali' => 'no_hp_wali',
            'no_hp_wali' => 'no_hp_wali',
            'hp wali' => 'no_hp_wali',
            'alergi makanan' => 'alergi_makanan',
            'alergi_makanan' => 'alergi_makanan',
            'catatan khusus' => 'catatan_khusus',
            'catatan_khusus' => 'catatan_khusus',
            'saldo' => 'saldo',
        ];

        return $aliases[$raw] ?? (preg_match('/^[a-z_]+$/', $raw) ? $raw : null);
    }

    /**
     * @param  array<int, mixed>  $rowValues
     * @param  array<string, int>  $colIndexes
     * @return array<string, mixed>
     */
    private function cellsByKey(array $rowValues, array $colIndexes): array
    {
        $out = [];
        foreach ($colIndexes as $key => $index) {
            $out[$key] = $rowValues[$index] ?? null;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $cells
     * @return array<string, mixed>
     */
    private function payloadFromImportCells(array $cells): array
    {
        $uid = $this->normalizeImportUid($cells['uid'] ?? null);
        $nama = trim((string) ($cells['nama'] ?? ''));
        $noInduk = trim((string) ($cells['no_induk'] ?? ''));
        if ($uid === '' || $nama === '') {
            throw new \InvalidArgumentException('UID dan nama wajib diisi.');
        }
        if ($noInduk === '') {
            throw new \InvalidArgumentException('NIS (no_induk) wajib diisi — dipakai untuk scan QR kartu.');
        }

        $tanggalLahir = $this->parseImportDate($cells['tanggal_lahir'] ?? null);

        $saldo = 0;
        if (isset($cells['saldo']) && $cells['saldo'] !== '' && $cells['saldo'] !== null) {
            $saldo = (int) $cells['saldo'];
        }

        $limitHarian = 0;
        if (isset($cells['limit_harian']) && $cells['limit_harian'] !== '' && $cells['limit_harian'] !== null) {
            $limitHarian = (int) $cells['limit_harian'];
        }

        $jk = $cells['jenis_kelamin'] ?? null;
        $jk = $jk !== null && $jk !== '' ? strtoupper(trim((string) $jk)) : null;
        if ($jk === 'LAKI-LAKI' || $jk === 'LAKI') {
            $jk = 'L';
        }
        if ($jk === 'PEREMPUAN' || $jk === 'PERE') {
            $jk = 'P';
        }
        if ($jk !== null && $jk !== '' && ! in_array($jk, ['L', 'P'], true)) {
            $jk = null;
        }

        return [
            'uid' => $uid,
            'nama' => $nama,
            'saldo' => max(0, $saldo),
            'kelas' => $this->nullableString($cells['kelas'] ?? null),
            'tanggal_lahir' => $tanggalLahir,
            'alamat_rumah' => $this->nullableString($cells['alamat_rumah'] ?? null),
            'no_induk' => $noInduk,
            'jenis_kelamin' => $jk,
            'nama_wali' => $this->nullableString($cells['nama_wali'] ?? null),
            'no_hp_wali' => $this->nullableString($cells['no_hp_wali'] ?? null),
            'status_kartu' => $this->nullableString($cells['status_kartu'] ?? null) ?? 'Aktif',
            'limit_harian' => max(0, $limitHarian),
            'alergi_makanan' => $this->nullableString($cells['alergi_makanan'] ?? null),
            'catatan_khusus' => $this->nullableString($cells['catatan_khusus'] ?? null),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }

    private function normalizeImportUid(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_numeric($value)) {
            return (string) (int) round((float) $value);
        }

        return trim((string) $value);
    }

    private function parseImportDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function validatePayload(Request $request, ?Student $existing): array
    {
        $uidRule = [
            'required',
            'string',
            'max:255',
            Rule::unique('students', 'uid')->ignore($existing?->id),
        ];

        if ($existing !== null) {
            $uidRule = [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('students', 'uid')->ignore($existing->id),
            ];
        }

        return $request->validate([
            'uid' => $uidRule,
            'nama' => ['required', 'string', 'max:255'],
            'saldo' => ['sometimes', 'integer', 'min:0'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat_rumah' => ['nullable', 'string'],
            'no_induk' => array_values(array_filter([
                $existing ? 'sometimes' : 'required',
                'string',
                'max:100',
                Rule::unique('students', 'no_induk')->ignore($existing?->id),
            ])),
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'no_hp_wali' => ['nullable', 'string', 'max:100'],
            'status_kartu' => ['nullable', 'string', 'max:100'],
            'limit_harian' => ['nullable', 'integer', 'min:0'],
            'alergi_makanan' => ['nullable', 'string', 'max:255'],
            'catatan_khusus' => ['nullable', 'string'],
        ]);
    }

    private function toPayload(Student $student): array
    {
        return [
            'uid' => $student->uid,
            'nama' => $student->nama,
            'saldo' => (int) $student->saldo,
            'kelas' => $student->kelas ?? '',
            'tanggalLahir' => $student->tanggal_lahir ?? '',
            'alamatRumah' => $student->alamat_rumah ?? '',
            'noInduk' => $student->no_induk ?? '',
            'jenisKelamin' => $student->jenis_kelamin ?? '',
            'namaWali' => $student->nama_wali ?? '',
            'noHpWali' => $student->no_hp_wali ?? '',
            'statusKartu' => $student->status_kartu ?? 'Aktif',
            'limitHarian' => (int) ($student->limit_harian ?? 0),
            'alergiMakanan' => $student->alergi_makanan ?? '',
            'catatanKhusus' => $student->catatan_khusus ?? '',
        ];
    }
}
