<?php

namespace App\Http\Controllers;

use App\Models\LoginBackground;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LoginBackgroundController extends Controller
{
    private const DISK = 'public';

    private const DIR = 'login-backgrounds';

    /** Daftar aktif untuk halaman login (publik). */
    public function publicIndex(): JsonResponse
    {
        $items = LoginBackground::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (LoginBackground $row) => $this->toPublicItem($row))
            ->filter(fn (array $row) => ($row['url'] ?? '') !== '')
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'data' => $items,
        ]);
    }

    /** Daftar semua (admin). */
    public function index(): JsonResponse
    {
        $items = LoginBackground::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (LoginBackground $row) => $this->toAdminItem($row))
            ->all();

        return response()->json([
            'ok' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'sourceType' => $request->input('sourceType', $request->input('source_type')),
            'imageUrl' => $request->input('imageUrl', $request->input('image_url')),
            'sortOrder' => $request->input('sortOrder', $request->input('sort_order')),
            'judul' => $request->input('judul'),
            'isActive' => $request->has('isActive')
                ? $request->boolean('isActive')
                : ($request->has('is_active') ? $request->boolean('is_active') : true),
        ]);

        $validated = $request->validate([
            'judul' => ['nullable', 'string', 'max:255'],
            'sourceType' => ['required', Rule::in(['file', 'url'])],
            'imageUrl' => ['nullable', 'string', 'max:2048'],
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'isActive' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:8192'],
        ]);

        $type = $validated['sourceType'];
        $filePath = null;
        $imageUrl = null;

        if ($type === 'file') {
            if (! $request->hasFile('file')) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Pilih berkas gambar untuk sumber file.',
                ], 422);
            }
            $stored = $request->file('file')->store(self::DIR, self::DISK);
            if (! $stored) {
                return response()->json(['ok' => false, 'message' => 'Gagal menyimpan berkas.'], 500);
            }
            @chmod(Storage::disk(self::DISK)->path($stored), 0644);
            $filePath = $stored;
        } else {
            $url = trim((string) ($validated['imageUrl'] ?? ''));
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'URL gambar tidak valid. Contoh: https://…',
                ], 422);
            }
            $imageUrl = $url;
        }

        $maxOrder = (int) LoginBackground::query()->max('sort_order');
        $row = LoginBackground::query()->create([
            'judul' => trim((string) ($validated['judul'] ?? '')) ?: null,
            'source_type' => $type,
            'file_path' => $filePath,
            'image_url' => $imageUrl,
            'sort_order' => array_key_exists('sortOrder', $validated) && $validated['sortOrder'] !== null
                ? (int) $validated['sortOrder']
                : $maxOrder + 1,
            'is_active' => array_key_exists('isActive', $validated)
                ? (bool) $validated['isActive']
                : true,
        ]);

        ActivityLogger::info('login_bg.create', 'Tambah slide login #'.$row->id, [
            'id' => $row->id,
            'sourceType' => $type,
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Slide background ditambahkan.',
            'data' => $this->toAdminItem($row),
        ]);
    }

    public function update(Request $request, LoginBackground $loginBackground): JsonResponse
    {
        if ($request->input('_method') || $request->hasFile('file') || $request->has('sourceType')) {
            $request->merge([
                'sourceType' => $request->input('sourceType', $request->input('source_type', $loginBackground->source_type)),
                'imageUrl' => $request->input('imageUrl', $request->input('image_url')),
                'sortOrder' => $request->input('sortOrder', $request->input('sort_order')),
                'isActive' => $request->has('isActive')
                    ? $request->boolean('isActive')
                    : ($request->has('is_active') ? $request->boolean('is_active') : null),
            ]);
        }

        $validated = $request->validate([
            'judul' => ['nullable', 'string', 'max:255'],
            'sourceType' => ['sometimes', Rule::in(['file', 'url'])],
            'imageUrl' => ['nullable', 'string', 'max:2048'],
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'isActive' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:8192'],
        ]);

        $type = $validated['sourceType'] ?? $loginBackground->source_type;

        if ($type === 'url') {
            $url = array_key_exists('imageUrl', $validated)
                ? trim((string) $validated['imageUrl'])
                : trim((string) ($loginBackground->image_url ?? ''));
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'URL gambar tidak valid.',
                ], 422);
            }
            if ($loginBackground->file_path) {
                Storage::disk(self::DISK)->delete($loginBackground->file_path);
            }
            $loginBackground->source_type = 'url';
            $loginBackground->image_url = $url;
            $loginBackground->file_path = null;
        } else {
            if ($request->hasFile('file')) {
                $stored = $request->file('file')->store(self::DIR, self::DISK);
                if (! $stored) {
                    return response()->json(['ok' => false, 'message' => 'Gagal menyimpan berkas.'], 500);
                }
                @chmod(Storage::disk(self::DISK)->path($stored), 0644);
                if ($loginBackground->file_path) {
                    Storage::disk(self::DISK)->delete($loginBackground->file_path);
                }
                $loginBackground->file_path = $stored;
            } elseif (! $loginBackground->file_path) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Slide file membutuhkan unggahan gambar.',
                ], 422);
            }
            $loginBackground->source_type = 'file';
            $loginBackground->image_url = null;
        }

        if (array_key_exists('judul', $validated)) {
            $loginBackground->judul = trim((string) $validated['judul']) ?: null;
        }
        if (array_key_exists('sortOrder', $validated) && $validated['sortOrder'] !== null) {
            $loginBackground->sort_order = (int) $validated['sortOrder'];
        }
        if (array_key_exists('isActive', $validated) && $validated['isActive'] !== null) {
            $loginBackground->is_active = (bool) $validated['isActive'];
        }

        $loginBackground->save();

        ActivityLogger::info('login_bg.update', 'Ubah slide login #'.$loginBackground->id, [
            'id' => $loginBackground->id,
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Slide background diperbarui.',
            'data' => $this->toAdminItem($loginBackground->fresh()),
        ]);
    }

    public function destroy(LoginBackground $loginBackground): JsonResponse
    {
        $id = $loginBackground->id;
        if ($loginBackground->file_path) {
            Storage::disk(self::DISK)->delete($loginBackground->file_path);
        }
        $loginBackground->delete();

        ActivityLogger::info('login_bg.delete', "Hapus slide login #{$id}");

        return response()->json([
            'ok' => true,
            'message' => 'Slide background dihapus.',
        ]);
    }

    /** @return array{id: int, judul: string, url: string} */
    private function toPublicItem(LoginBackground $row): array
    {
        return [
            'id' => $row->id,
            'judul' => $row->judul ?? '',
            'url' => $row->resolvedUrl(),
        ];
    }

    /** @return array<string, mixed> */
    private function toAdminItem(LoginBackground $row): array
    {
        return [
            'id' => $row->id,
            'judul' => $row->judul ?? '',
            'sourceType' => $row->source_type,
            'filePath' => $row->file_path ?? '',
            'imageUrl' => $row->image_url ?? '',
            'url' => $row->resolvedUrl(),
            'sortOrder' => (int) $row->sort_order,
            'isActive' => (bool) $row->is_active,
        ];
    }
}
