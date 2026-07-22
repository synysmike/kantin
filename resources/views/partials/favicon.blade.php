{{-- Favicon dari logo institusi yang diunggah (storage/public/branding). --}}
@php
    $faviconUrl = null;
    $faviconType = 'image/png';
    try {
        $disk = Illuminate\Support\Facades\Storage::disk('public');
        foreach (['png', 'jpg', 'jpeg', 'webp', 'gif'] as $ext) {
            $path = 'branding/institution-logo.'.$ext;
            if ($disk->exists($path)) {
                $version = $disk->lastModified($path);
                $faviconUrl = '/storage/'.$path.'?v='.$version;
                $faviconType = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/png',
                };
                break;
            }
        }
    } catch (Throwable) {
        $faviconUrl = null;
    }
@endphp
@if ($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}" type="{{ $faviconType }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}" type="{{ $faviconType }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
@endif
