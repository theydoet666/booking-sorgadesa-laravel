<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogKategori;
use App\Enums\StatusLapangan;
use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LapanganController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $request->merge(['kode_lapangan' => strtoupper(trim((string) $request->input('kode_lapangan', '')))]);

        $validated = $request->validate([
            'kode_lapangan' => ['required', 'string', 'max:20', 'unique:lapangan,kode_lapangan'],
            'nama_lapangan' => ['required', 'string', 'max:100'],
            'harga_per_jam' => ['required', 'numeric', 'min:0'],
            'harga_member' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(StatusLapangan::class)],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $lapangan = Lapangan::query()->create($validated);

        ActivityLogger::log('Tambah Lapangan', "Lapangan {$lapangan->kode_lapangan} ({$lapangan->nama_lapangan}) ditambahkan.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'lapangan'])->with('success', "Lapangan {$lapangan->nama_lapangan} berhasil ditambahkan.");
    }

    public function update(Request $request, Lapangan $lapangan): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $request->merge(['kode_lapangan' => strtoupper(trim((string) $request->input('kode_lapangan', '')))]);

        $validated = $request->validate([
            'kode_lapangan' => ['required', 'string', 'max:20', Rule::unique('lapangan', 'kode_lapangan')->ignore($lapangan->id)],
            'nama_lapangan' => ['required', 'string', 'max:100'],
            'harga_per_jam' => ['required', 'numeric', 'min:0'],
            'harga_member' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(StatusLapangan::class)],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $lapangan->update($validated);

        ActivityLogger::log('Ubah Lapangan', "Lapangan {$lapangan->kode_lapangan} diperbarui.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'lapangan'])->with('success', "Lapangan {$lapangan->nama_lapangan} berhasil diperbarui.");
    }

    public function destroy(Lapangan $lapangan): RedirectResponse
    {
        Gate::authorize('manage-settings');

        if ($lapangan->bookingTerjadwals()->exists()) {
            return redirect()
                ->route('admin.settings.index', ['tab' => 'lapangan'])
                ->withErrors(['lapangan' => "Lapangan {$lapangan->nama_lapangan} masih memiliki jadwal rutin. Hapus atau pindahkan jadwal rutin terlebih dahulu, atau ubah status menjadi Non-Aktif."]);
        }

        if ($lapangan->bookings()->exists()) {
            return redirect()
                ->route('admin.settings.index', ['tab' => 'lapangan'])
                ->withErrors(['lapangan' => "Lapangan {$lapangan->nama_lapangan} memiliki riwayat booking dan tidak dapat dihapus. Ubah status menjadi Non-Aktif."]);
        }

        $kode = $lapangan->kode_lapangan;
        $lapangan->delete();

        ActivityLogger::log('Hapus Lapangan', "Lapangan {$kode} dihapus.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'lapangan'])->with('success', "Lapangan {$kode} berhasil dihapus.");
    }

    public function maintenance(Request $request, Lapangan $lapangan): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'tanggal_tutup_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_tutup_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_tutup_mulai'],
            'alasan_tutup' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $lapangan->update([
            'status' => StatusLapangan::Maintenance,
            'tanggal_tutup_mulai' => $validated['tanggal_tutup_mulai'],
            'tanggal_tutup_selesai' => $validated['tanggal_tutup_selesai'] ?? null,
            'alasan_tutup' => $validated['alasan_tutup'],
        ]);

        ActivityLogger::log('Set Maintenance Lapangan', "Lapangan {$lapangan->kode_lapangan} disetel Maintenance: {$validated['alasan_tutup']}", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'lapangan'])->with('success', "Lapangan {$lapangan->nama_lapangan} disetel ke mode Maintenance.");
    }

    public function aktifkan(Lapangan $lapangan): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $lapangan->update([
            'status' => StatusLapangan::Aktif,
            'tanggal_tutup_mulai' => null,
            'tanggal_tutup_selesai' => null,
            'alasan_tutup' => null,
        ]);

        ActivityLogger::log('Aktifkan Lapangan', "Lapangan {$lapangan->kode_lapangan} diaktifkan kembali.", LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'lapangan'])->with('success', "Lapangan {$lapangan->nama_lapangan} aktif kembali.");
    }
}
