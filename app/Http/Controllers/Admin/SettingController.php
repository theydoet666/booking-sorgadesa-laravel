<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogKategori;
use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Models\Testimoni;
use App\Models\User;
use App\Rules\WaNumber;
use App\Services\ActivityLogger;
use App\Services\MediaService;
use App\Services\SettingService;
use App\Support\TimeSlots;
use App\Support\UrlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request, SettingService $settingService): View
    {
        Gate::authorize('manage-settings');

        $tab = (string) $request->query('tab', 'umum');
        if ($tab === 'staf') {
            Gate::authorize('manage-staff');
        } elseif ($tab === 'log') {
            Gate::authorize('view-logs');
        }

        $allowedTabs = ['umum', 'lapangan', 'staf', 'galeri', 'testimoni', 'konten', 'log'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'umum';
        }

        $settings = $settingService->all();

        $lapangans = $tab === 'lapangan'
            ? Lapangan::query()->orderBy('kode_lapangan')->paginate(10)->withQueryString()
            : null;

        $stafs = $tab === 'staf'
            ? User::query()->orderBy('kode_user')->paginate(10)->withQueryString()
            : null;

        $galeris = $tab === 'galeri'
            ? Galeri::query()->orderBy('urutan')->orderByDesc('id')->paginate(10)->withQueryString()
            : null;

        $testimonis = $tab === 'testimoni'
            ? Testimoni::query()->orderBy('urutan')->orderByDesc('id')->paginate(10)->withQueryString()
            : null;

        $logs = null;
        $logUsers = collect();
        if ($tab === 'log') {
            $logs = $this->buildLogQuery($request)->paginate(12)->withQueryString();
            $logUsers = LogAktivitas::query()->select('user_nama')->distinct()->orderBy('user_nama')->pluck('user_nama');
        }

        return view('admin.settings.index', [
            'tab' => $tab,
            'settings' => $settings,
            'lapangans' => $lapangans,
            'stafs' => $stafs,
            'galeris' => $galeris,
            'testimonis' => $testimonis,
            'logs' => $logs,
            'logUsers' => $logUsers,
        ]);
    }

    public function updateUmum(Request $request, SettingService $settingService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'nama_desa' => ['required', 'string', 'max:150'],
            'nomor_wa_admin' => ['required', 'string', new WaNumber],
            'alamat' => ['required', 'string', 'max:500'],
            'jam_operasional' => ['required', 'string', 'max:100'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:100'],
            'atas_nama_rekening' => ['required', 'string', 'max:150'],
            'qris_merchant_name' => ['required', 'string', 'max:150'],
            'qris_nmid' => ['nullable', 'string', 'max:100'],
            'geo_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'geo_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if (! TimeSlots::isStep30($validated['jam_buka']) || ! TimeSlots::isStep30($validated['jam_tutup'])) {
            throw ValidationException::withMessages([
                'jam_buka' => ['Jam buka dan jam tutup harus kelipatan 30 menit.'],
            ]);
        }

        if (TimeSlots::toMinutes($validated['jam_tutup']) <= TimeSlots::toMinutes($validated['jam_buka'])) {
            throw ValidationException::withMessages([
                'jam_tutup' => ['Jam tutup harus lebih besar dari jam buka.'],
            ]);
        }

        $settingService->saveMany([
            'nama_desa' => $validated['nama_desa'],
            'nomor_wa_admin' => $validated['nomor_wa_admin'],
            'alamat' => $validated['alamat'],
            'jam_operasional' => $validated['jam_operasional'],
            'jam_buka' => $validated['jam_buka'],
            'jam_tutup' => $validated['jam_tutup'],
            'nama_bank' => $validated['nama_bank'],
            'nomor_rekening' => $validated['nomor_rekening'],
            'atas_nama_rekening' => $validated['atas_nama_rekening'],
            'qris_merchant_name' => $validated['qris_merchant_name'],
            'qris_nmid' => (string) ($validated['qris_nmid'] ?? ''),
            'geo_lat' => (string) ($validated['geo_lat'] ?? ''),
            'geo_lng' => (string) ($validated['geo_lng'] ?? ''),
        ]);

        ActivityLogger::log('Update Pengaturan Umum', 'Pengaturan umum, rekening, dan jam operasional diperbarui.', LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'umum'])->with('success', 'Pengaturan umum berhasil disimpan.');
    }

    public function uploadLogo(Request $request, MediaService $mediaService, SettingService $settingService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $request->validate(['logo' => ['required', 'file', 'max:1024']]);

        $url = $mediaService->store(
            $request->file('logo'),
            'branding',
            $settingService->get('logo_url', ''),
            allowSvg: true,
            maxKb: 1024
        );

        $settingService->saveMany(['logo_url' => $url]);
        ActivityLogger::log('Unggah Logo', 'Logo aplikasi diperbarui.', LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'umum'])->with('success', 'Logo berhasil diperbarui.');
    }

    public function uploadQris(Request $request, MediaService $mediaService, SettingService $settingService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $request->validate(['qris' => ['required', 'file', 'max:5120']]);

        $url = $mediaService->store(
            $request->file('qris'),
            'qris',
            $settingService->get('qris_image_url', ''),
            allowSvg: false,
            maxKb: 5120
        );

        $settingService->saveMany(['qris_image_url' => $url]);
        ActivityLogger::log('Unggah Gambar QRIS', 'Gambar QRIS pembayaran diperbarui.', LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'umum'])->with('success', 'Gambar QRIS berhasil diperbarui.');
    }

    public function updateKonten(Request $request, SettingService $settingService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'hero_badge' => ['required', 'string', 'max:150'],
            'hero_title' => ['required', 'string', 'max:250'],
            'hero_sub_badge' => ['required', 'string', 'max:150'],
            'hero_sub_title' => ['required', 'string', 'max:250'],
            'hero_desc' => ['required', 'string', 'max:1000'],
            'hero_bg_image' => ['nullable', 'string', 'max:500'],
            'court_badge' => ['required', 'string', 'max:150'],
            'court_title' => ['required', 'string', 'max:250'],
            'schedule_badge' => ['required', 'string', 'max:150'],
            'schedule_title' => ['required', 'string', 'max:250'],
            'gallery_badge' => ['required', 'string', 'max:150'],
            'gallery_title' => ['required', 'string', 'max:250'],
            'testimonial_badge' => ['required', 'string', 'max:150'],
            'testimonial_title' => ['required', 'string', 'max:250'],
            'contact_badge' => ['required', 'string', 'max:150'],
            'contact_title' => ['required', 'string', 'max:250'],
            'contact_desc' => ['required', 'string', 'max:1000'],
            'sosmed_instagram' => ['nullable', 'string', 'max:500'],
            'sosmed_facebook' => ['nullable', 'string', 'max:500'],
            'sosmed_google_maps' => ['nullable', 'string', 'max:500'],
            'google_maps_iframe' => ['nullable', 'string', 'max:1500'],
        ]);

        $validated['hero_bg_image'] = (string) ($validated['hero_bg_image'] ?? '');
        $validated['sosmed_instagram'] = UrlSanitizer::social($validated['sosmed_instagram'] ?? null, ['instagram.com'], SettingService::DEFAULTS['sosmed_instagram']);
        $validated['sosmed_facebook'] = UrlSanitizer::social($validated['sosmed_facebook'] ?? null, ['facebook.com'], SettingService::DEFAULTS['sosmed_facebook']);
        $validated['sosmed_google_maps'] = UrlSanitizer::social($validated['sosmed_google_maps'] ?? null, ['google.com', 'maps.google.com', 'goo.gl'], SettingService::DEFAULTS['sosmed_google_maps']);
        $validated['google_maps_iframe'] = UrlSanitizer::googleMapsEmbed($validated['google_maps_iframe'] ?? null, SettingService::DEFAULTS['google_maps_iframe']);

        $settingService->saveMany($validated);
        ActivityLogger::log('Update Konten Landing Page', 'Teks dan tautan konten landing page diperbarui.', LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'konten'])->with('success', 'Konten landing page berhasil disimpan.');
    }

    public function uploadHero(Request $request, MediaService $mediaService, SettingService $settingService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $request->validate(['hero' => ['required', 'file', 'max:5120']]);

        $url = $mediaService->store(
            $request->file('hero'),
            'hero',
            $settingService->get('hero_bg_image', ''),
            allowSvg: false,
            maxKb: 5120
        );

        $settingService->saveMany(['hero_bg_image' => $url]);
        ActivityLogger::log('Unggah Gambar Hero', 'Gambar latar hero landing page diperbarui.', LogKategori::Pengaturan);

        return redirect()->route('admin.settings.index', ['tab' => 'konten'])->with('success', 'Gambar latar hero berhasil diperbarui.');
    }

    /**
     * @return Builder<LogAktivitas>
     */
    private function buildLogQuery(Request $request): Builder
    {
        $subQuery = LogAktivitas::query()->latest('id')->limit(250)->pluck('id');

        $query = LogAktivitas::query()->whereIn('id', $subQuery)->latest('id');

        $pengguna = trim((string) $request->query('pengguna', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $q = trim((string) $request->query('q', ''));

        if ($pengguna !== '') {
            $query->where('user_nama', $pengguna);
        }
        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('aksi', 'like', "%{$q}%")
                    ->orWhere('detail', 'like', "%{$q}%")
                    ->orWhere('user_nama', 'like', "%{$q}%");
            });
        }

        return $query;
    }
}
