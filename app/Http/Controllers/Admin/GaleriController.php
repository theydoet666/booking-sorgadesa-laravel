<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogKategori;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Services\ActivityLogger;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GaleriController extends Controller
{
    public function store(Request $request, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'foto' => ['required', 'file'],
            'judul' => ['nullable', 'string', 'max:150'],
            'urutan' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(StatusAkun::class)],
        ]);

        $url = $mediaService->store($request->file('foto'), 'gallery', allowSvg: false, maxKb: 5120);

        $galeri = Galeri::query()->create([
            'url_foto' => $url,
            'judul' => $validated['judul'] ?? null,
            'urutan' => (int) $validated['urutan'],
            'status' => StatusAkun::from((string) $validated['status']),
        ]);

        ActivityLogger::log('Tambah Galeri', "Foto galeri #{$galeri->id} ditambahkan.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'galeri'])->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function update(Request $request, Galeri $galeri, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'foto' => ['nullable', 'file'],
            'judul' => ['nullable', 'string', 'max:150'],
            'urutan' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(StatusAkun::class)],
        ]);

        $url = $galeri->url_foto;
        if ($request->hasFile('foto')) {
            $url = $mediaService->store($request->file('foto'), 'gallery', $galeri->url_foto, allowSvg: false, maxKb: 5120);
        }

        $galeri->update([
            'url_foto' => $url,
            'judul' => $validated['judul'] ?? null,
            'urutan' => (int) $validated['urutan'],
            'status' => StatusAkun::from((string) $validated['status']),
        ]);

        ActivityLogger::log('Ubah Galeri', "Foto galeri #{$galeri->id} diperbarui.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'galeri'])->with('success', 'Foto galeri berhasil diperbarui.');
    }

    public function destroy(Galeri $galeri, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $mediaService->deleteByUrl($galeri->url_foto);
        $id = $galeri->id;
        $galeri->delete();

        ActivityLogger::log('Hapus Galeri', "Foto galeri #{$id} dihapus.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'galeri'])->with('success', 'Foto galeri berhasil dihapus.');
    }
}
