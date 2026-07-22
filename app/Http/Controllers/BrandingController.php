<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BrandingController extends Controller
{
    private const DISK = 'public';

    private const DIR = 'branding';

    private const BASENAME = 'institution-logo';

    /** @var list<string> */
    private const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

    public function meta(): JsonResponse
    {
        $this->migrateLegacyPrivateLogo();

        $path = $this->resolveLogoPath();
        $version = null;
        if ($path) {
            try {
                $version = (string) Storage::disk(self::DISK)->lastModified($path);
            } catch (\Throwable) {
                $version = (string) time();
            }
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'hasLogo' => $path !== null,
                'logoUrl' => $path ? $this->publicLogoUrl($path, $version) : null,
                'updatedAt' => $version ? date('c', (int) $version) : null,
            ],
        ]);
    }

    /** Favicon tab browser — file langsung (bukan redirect). */
    public function favicon(): \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
    {
        $this->migrateLegacyPrivateLogo();

        $path = $this->resolveLogoPath();
        if (! $path) {
            return response('', 204);
        }

        $absolute = Storage::disk(self::DISK)->path($path);
        if (! is_readable($absolute)) {
            return response('', 204);
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /** Redirect ke file publik (kompatibilitas URL lama /api/branding/logo). */
    public function show(): RedirectResponse|JsonResponse
    {
        $this->migrateLegacyPrivateLogo();

        $path = $this->resolveLogoPath();
        if (! $path) {
            return response()->json([
                'ok' => false,
                'message' => 'Logo belum diunggah.',
            ], 404);
        }

        $version = null;
        try {
            $version = (string) Storage::disk(self::DISK)->lastModified($path);
        } catch (\Throwable) {
            $version = (string) time();
        }

        return redirect()->to($this->publicLogoUrl($path, $version));
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:8192'],
        ], [
            'logo.required' => 'Pilih berkas logo.',
            'logo.mimes' => 'Format logo harus PNG, JPG, WEBP, atau GIF.',
            'logo.max' => 'Ukuran logo maksimal 8 MB.',
        ]);

        $file = $request->file('logo');
        $ext = 'png';
        $mime = strtolower((string) ($file->getMimeType() ?: ''));
        if (str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')) {
            $ext = 'jpg';
        } elseif (str_contains($mime, 'webp')) {
            $ext = 'webp';
        } elseif (str_contains($mime, 'gif')) {
            $ext = 'gif';
        } elseif (str_contains($mime, 'png')) {
            $ext = 'png';
        }

        $this->deleteExistingLogos();

        $stored = $file->storeAs(self::DIR, self::BASENAME.'.'.$ext, self::DISK);
        if (! $stored) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal menyimpan logo.',
            ], 500);
        }

        // Pastikan file bisa dibaca web server
        $absolute = Storage::disk(self::DISK)->path($stored);
        @chmod($absolute, 0644);
        @chmod(dirname($absolute), 0755);

        ActivityLogger::info('branding.logo_upload', 'Logo institusi diperbarui', [
            'path' => $stored,
            'url' => $this->publicLogoUrl($stored),
        ], $request);

        $meta = $this->meta()->getData(true);

        return response()->json([
            'ok' => true,
            'message' => 'Logo berhasil disimpan. Dipakai di tombol home dan kop laporan.',
            'data' => $meta['data'] ?? null,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->deleteExistingLogos();

        ActivityLogger::info('branding.logo_reset', 'Logo institusi dikembalikan ke default', [], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Logo dikembalikan ke ikon bawaan.',
            'data' => [
                'hasLogo' => false,
                'logoUrl' => null,
                'updatedAt' => null,
            ],
        ]);
    }

    private function publicLogoUrl(string $path, ?string $version = null): string
    {
        $url = '/storage/'.$path;
        if ($version !== null && $version !== '') {
            $url .= '?v='.urlencode($version);
        }

        return $url;
    }

    private function resolveLogoPath(): ?string
    {
        foreach (self::EXTENSIONS as $ext) {
            $path = self::DIR.'/'.self::BASENAME.'.'.$ext;
            if (Storage::disk(self::DISK)->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    private function deleteExistingLogos(): void
    {
        foreach (self::EXTENSIONS as $ext) {
            $path = self::DIR.'/'.self::BASENAME.'.'.$ext;
            if (Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
            // bersihkan juga sisa di disk private (versi lama)
            $privatePath = $path;
            if (Storage::disk('local')->exists($privatePath)) {
                Storage::disk('local')->delete($privatePath);
            }
        }
    }

    /** Pindahkan logo lama dari storage/app/private ke public sekali. */
    private function migrateLegacyPrivateLogo(): void
    {
        if ($this->resolveLogoPath() !== null) {
            return;
        }

        foreach (self::EXTENSIONS as $ext) {
            $rel = self::DIR.'/'.self::BASENAME.'.'.$ext;
            if (! Storage::disk('local')->exists($rel)) {
                continue;
            }

            $contents = Storage::disk('local')->get($rel);
            if ($contents === null) {
                continue;
            }

            Storage::disk(self::DISK)->put($rel, $contents);
            $absolute = Storage::disk(self::DISK)->path($rel);
            @chmod($absolute, 0644);
            @chmod(dirname($absolute), 0755);
            Storage::disk('local')->delete($rel);

            break;
        }
    }
}
