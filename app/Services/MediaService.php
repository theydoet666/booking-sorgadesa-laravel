<?php

namespace App\Services;

use enshrined\svgSanitize\Sanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    /**
     * Validasi ekstensi, MIME asli, ukuran, dan simpan ke disk public (BR-60, BR-61).
     */
    public function store(
        UploadedFile $file,
        string $folder,
        ?string $oldUrl = null,
        bool $allowSvg = false,
        int $maxKb = 5120
    ): string {
        $ext = strtolower($file->getClientOriginalExtension());
        $allowedExt = $allowSvg ? ['jpg', 'jpeg', 'png', 'webp', 'svg'] : ['jpg', 'jpeg', 'png', 'webp'];

        if (! in_array($ext, $allowedExt, true)) {
            throw ValidationException::withMessages([
                'file' => ['Ekstensi berkas tidak diizinkan. Gunakan: '.implode(', ', $allowedExt).'.'],
            ]);
        }

        if ($file->getSize() > $maxKb * 1024) {
            $maxMb = round($maxKb / 1024, 1);
            throw ValidationException::withMessages([
                'file' => ["Ukuran berkas maksimal {$maxMb} MB."],
            ]);
        }

        $realPath = $file->getRealPath();
        $finfoMime = false;
        if (is_string($realPath) && $realPath !== '' && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $finfoMime = finfo_file($finfo, $realPath);
                finfo_close($finfo);
            }
        }

        $mime = strtolower(is_string($finfoMime) ? $finfoMime : (string) $file->getMimeType());
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if ($allowSvg && $ext === 'svg') {
            $allowedMimes = ['image/svg+xml', 'image/svg', 'text/plain', 'application/xml', 'text/xml'];
        }

        if (! in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ['Tipe konten berkas (MIME) tidak valid atau tidak cocok dengan ekstensi gambar.'],
            ]);
        }

        $filename = Str::random(32).'.'.$ext;
        $relativePath = trim($folder, '/').'/'.$filename;

        if ($ext === 'svg') {
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                throw ValidationException::withMessages(['file' => ['Gagal membaca berkas SVG.']]);
            }

            $sanitizer = new Sanitizer;
            $sanitizer->removeRemoteReferences(true);
            $clean = $sanitizer->sanitize($raw);

            if (! is_string($clean) || trim($clean) === '' || stripos($clean, '<svg') === false) {
                throw ValidationException::withMessages([
                    'file' => ['Berkas SVG tidak valid atau mengandung elemen berbahaya.'],
                ]);
            }

            Storage::disk('public')->put($relativePath, $clean);
        } else {
            Storage::disk('public')->putFileAs(trim($folder, '/'), $file, $filename);
        }

        if ($oldUrl !== null && $oldUrl !== '') {
            $this->deleteByUrl($oldUrl);
        }

        return '/storage/'.$relativePath;
    }

    public function deleteByUrl(?string $url): void
    {
        if ($url === null || $url === '') {
            return;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/storage/')) {
            return;
        }

        $relative = substr($path, strlen('/storage/'));
        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }
}
