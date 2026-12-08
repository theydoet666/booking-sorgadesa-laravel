<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogKategori;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\Member;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RecurringBookingGenerator;
use App\Support\KodeGenerator;
use App\Support\UniqueRetry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $jadwals = BookingTerjadwal::query()
            ->with(['member', 'lapangan'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $jadwalAktif = BookingTerjadwal::query()
            ->aktif()
            ->with(['member', 'lapangan'])
            ->orderBy('kode_jadwal')
            ->get();

        $lapanganAktif = Lapangan::query()->aktif()->orderBy('kode_lapangan')->get();

        return view('admin.schedules.index', [
            'jadwals' => $jadwals,
            'jadwalAktif' => $jadwalAktif,
            'lapanganAktif' => $lapanganAktif,
        ]);
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $member = Member::query()->firstOrCreate(
            ['no_hp' => (string) $data['no_hp']],
            [
                'nama' => (string) $data['nama_member'],
                'tipe_member' => 'Reguler',
                'tanggal_daftar' => now('Asia/Makassar')->toDateString(),
                'status' => StatusAkun::Aktif,
            ]
        );

        $jadwal = UniqueRetry::run('uq_jadwal_kode', fn (): BookingTerjadwal => BookingTerjadwal::query()->create([
            'kode_jadwal' => $this->generateUniqueKode(),
            'member_id' => $member->id,
            'lapangan_id' => (int) $data['lapangan_id'],
            'hari' => (string) $data['hari'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'tanggal_mulai_periode' => (string) $data['tanggal_mulai_periode'],
            'tanggal_akhir_periode' => $data['tanggal_akhir_periode'] ?? null,
            'status' => StatusAkun::Aktif,
            'catatan' => $data['catatan'] ?? null,
        ]));

        ActivityLogger::log(
            'Tambah Jadwal Rutin',
            "Jadwal {$jadwal->kode_jadwal} untuk member {$member->nama} ditambahkan.",
            LogKategori::Booking
        );

        return redirect()->route('admin.schedules.index')->with('success', "Jadwal rutin {$jadwal->kode_jadwal} berhasil ditambahkan.");
    }

    public function update(ScheduleRequest $request, BookingTerjadwal $jadwal): RedirectResponse
    {
        $data = $request->validated();

        $member = Member::query()->firstOrCreate(
            ['no_hp' => (string) $data['no_hp']],
            [
                'nama' => (string) $data['nama_member'],
                'tipe_member' => 'Reguler',
                'tanggal_daftar' => now('Asia/Makassar')->toDateString(),
                'status' => StatusAkun::Aktif,
            ]
        );

        $jadwal->update([
            'member_id' => $member->id,
            'lapangan_id' => (int) $data['lapangan_id'],
            'hari' => (string) $data['hari'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'tanggal_mulai_periode' => (string) $data['tanggal_mulai_periode'],
            'tanggal_akhir_periode' => $data['tanggal_akhir_periode'] ?? null,
            'catatan' => $data['catatan'] ?? null,
        ]);

        ActivityLogger::log(
            'Ubah Jadwal Rutin',
            "Jadwal {$jadwal->kode_jadwal} diperbarui.",
            LogKategori::Booking
        );

        return back()->with('success', "Jadwal rutin {$jadwal->kode_jadwal} berhasil diperbarui.");
    }

    public function toggle(BookingTerjadwal $jadwal): RedirectResponse
    {
        Gate::authorize('manage-schedules');

        $next = $jadwal->status === StatusAkun::Aktif ? StatusAkun::Nonaktif : StatusAkun::Aktif;
        $jadwal->update(['status' => $next]);

        ActivityLogger::log(
            'Ubah Status Jadwal Rutin',
            "Jadwal {$jadwal->kode_jadwal} diubah menjadi {$next->value}.",
            LogKategori::Booking
        );

        return back()->with('success', "Status jadwal {$jadwal->kode_jadwal} diubah menjadi {$next->value}.");
    }

    public function destroy(BookingTerjadwal $jadwal): RedirectResponse
    {
        Gate::authorize('manage-schedules');

        $kode = $jadwal->kode_jadwal;
        $jadwal->delete();

        ActivityLogger::log(
            'Hapus Jadwal Rutin',
            "Jadwal {$kode} dihapus (booking yang sudah tergenerate tetap dipertahankan).",
            LogKategori::Booking
        );

        return back()->with('success', "Jadwal {$kode} berhasil dihapus.");
    }

    public function generate(Request $request, RecurringBookingGenerator $generator): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage-schedules');

        $validated = $request->validate([
            'days' => ['required', 'integer', 'in:7,30,90'],
            'jadwal_ids' => ['nullable', 'array'],
            'jadwal_ids.*' => ['integer', 'exists:booking_terjadwal,id'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $days = (int) $validated['days'];
        /** @var array<int, int>|null $jadwalIds */
        $jadwalIds = array_key_exists('jadwal_ids', $validated)
            ? array_map('intval', $validated['jadwal_ids'] ?? [])
            : null;

        $result = $generator->generate($days, $jadwalIds, $actor);

        if ($request->expectsJson()) {
            return response()->json([
                'dibuat' => $result->dibuat,
                'dilewati' => $result->dilewati,
                'pesan' => $result->pesan,
            ]);
        }

        return back()->with('success', $result->pesan);
    }

    private function generateUniqueKode(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $kode = KodeGenerator::jadwal();
            if (! BookingTerjadwal::query()->where('kode_jadwal', $kode)->exists()) {
                return $kode;
            }
        }

        return KodeGenerator::jadwal();
    }
}
