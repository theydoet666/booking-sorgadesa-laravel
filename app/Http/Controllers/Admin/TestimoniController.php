<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogKategori;
use App\Enums\PlatformTestimoni;
use App\Enums\StatusPublikasi;
use App\Http\Controllers\Controller;
use App\Models\Testimoni;
use App\Services\ActivityLogger;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TestimoniController extends Controller
{
    public function store(Request $request, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'platform' => ['required', Rule::enum(PlatformTestimoni::class)],
            'avatar' => ['nullable', 'file'],
            'avatar_url' => ['nullable', 'url', 'max:500'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'max:1000'],
            'urutan' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(StatusPublikasi::class)],
        ]);

        $avatarUrl = $validated['avatar_url'] ?? null;
        if ($request->hasFile('avatar')) {
            $avatarUrl = $mediaService->store($request->file('avatar'), 'avatars', allowSvg: false, maxKb: 5120);
        }

        $testimoni = Testimoni::query()->create([
            'nama' => $validated['nama'],
            'platform' => PlatformTestimoni::from((string) $validated['platform']),
            'avatar_url' => $avatarUrl,
            'rating' => (int) $validated['rating'],
            'komentar' => $validated['komentar'],
            'urutan' => (int) $validated['urutan'],
            'status' => StatusPublikasi::from((string) $validated['status']),
        ]);

        ActivityLogger::log('Tambah Testimoni', "Testimoni dari {$testimoni->nama} ditambahkan.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'testimoni'])->with('success', 'Testimoni berhasil ditambahkan.');
    }

    public function update(Request $request, Testimoni $testimoni, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'platform' => ['required', Rule::enum(PlatformTestimoni::class)],
            'avatar' => ['nullable', 'file'],
            'avatar_url' => ['nullable', 'url', 'max:500'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'max:1000'],
            'urutan' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(StatusPublikasi::class)],
        ]);

        $avatarUrl = $validated['avatar_url'] ?? $testimoni->avatar_url;
        if ($request->hasFile('avatar')) {
            $avatarUrl = $mediaService->store($request->file('avatar'), 'avatars', $testimoni->avatar_url, allowSvg: false, maxKb: 5120);
        }

        $testimoni->update([
            'nama' => $validated['nama'],
            'platform' => PlatformTestimoni::from((string) $validated['platform']),
            'avatar_url' => $avatarUrl,
            'rating' => (int) $validated['rating'],
            'komentar' => $validated['komentar'],
            'urutan' => (int) $validated['urutan'],
            'status' => StatusPublikasi::from((string) $validated['status']),
        ]);

        ActivityLogger::log('Ubah Testimoni', "Testimoni #{$testimoni->id} diperbarui.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'testimoni'])->with('success', 'Testimoni berhasil diperbarui.');
    }

    public function destroy(Testimoni $testimoni, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $mediaService->deleteByUrl($testimoni->avatar_url);
        $nama = $testimoni->nama;
        $testimoni->delete();

        ActivityLogger::log('Hapus Testimoni', "Testimoni {$nama} dihapus.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'testimoni'])->with('success', 'Testimoni berhasil dihapus.');
    }
}
