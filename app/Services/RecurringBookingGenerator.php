<?php

namespace App\Services;

use App\Enums\LogKategori;
use App\Enums\SumberBooking;
use App\Exceptions\CourtClosedException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingTerjadwal;
use App\Models\User;
use App\Services\DTO\GenerateResult;
use App\Services\DTO\NewBooking;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class RecurringBookingGenerator
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    /**
     * Generate booking dari jadwal rutin aktif untuk $days hari ke depan (BR-20..25).
     *
     * @param  array<int, int>|null  $jadwalIds
     */
    public function generate(int $days = 30, ?array $jadwalIds = null, ?User $actor = null): GenerateResult
    {
        $actorName = $actor !== null ? $actor->nama : 'Sistem Trigger';

        $query = BookingTerjadwal::query()
            ->aktif()
            ->with(['member', 'lapangan']);

        if ($jadwalIds !== null) {
            if ($jadwalIds === []) {
                $pesan = "Berhasil men-generate 0 slot booking baru untuk {$days} hari ke depan. (Dilewati karena bentrok/tutup: 0)";

                ActivityLogger::log('Generate Jadwal Rutin', $pesan, LogKategori::Booking, $actor, $actorName);

                return new GenerateResult(0, 0, $pesan);
            }

            $query->whereIn('id', $jadwalIds);
        }

        $jadwals = $query->get();
        $today = now('Asia/Makassar')->startOfDay();
        $dibuat = 0;
        $dilewati = 0;

        for ($d = 0; $d < $days; $d++) {
            $tanggal = $today->copy()->addDays($d)->toDateString();

            foreach ($jadwals as $jadwal) {
                if (! $jadwal->appliesOn($tanggal)) {
                    continue;
                }

                // Idempoten: sudah ada booking untuk (jadwal, tanggal) -> lewati tanpa dihitung "dilewati"
                $alreadyExists = Booking::query()
                    ->where('booking_terjadwal_id', $jadwal->id)
                    ->whereDate('tanggal', $tanggal)
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }

                if ($jadwal->lapangan->isClosedOn($tanggal)) {
                    ActivityLogger::log(
                        'Skip Operasional',
                        "Jadwal {$jadwal->kode_jadwal} pada {$tanggal} dilewati karena {$jadwal->lapangan->nama_lapangan} tutup/maintenance.",
                        LogKategori::Booking,
                        $actor,
                        $actorName
                    );
                    $dilewati++;

                    continue;
                }

                try {
                    $this->bookingService->create(new NewBooking(
                        lapanganId: $jadwal->lapangan_id,
                        tanggal: $tanggal,
                        jamMulai: substr($jadwal->jam_mulai, 0, 5),
                        jamSelesai: substr($jadwal->jam_selesai, 0, 5),
                        nama: $jadwal->member->nama,
                        noHp: $jadwal->member->no_hp !== '' ? $jadwal->member->no_hp : '-',
                        source: SumberBooking::Terjadwal,
                        catatan: "Jadwal Rutin Member ({$jadwal->kode_jadwal})",
                        dibuatOleh: $actorName,
                        memberId: $jadwal->member_id,
                        jadwalId: $jadwal->id,
                        actorId: $actor?->id,
                    ));

                    $dibuat++;
                } catch (SlotConflictException) {
                    ActivityLogger::log(
                        'Peringatan Bentrok Rutin',
                        "Jadwal {$jadwal->kode_jadwal} pada {$tanggal} bentrok dengan booking yang sudah ada.",
                        LogKategori::Booking,
                        $actor,
                        $actorName
                    );
                    $dilewati++;
                } catch (CourtClosedException) {
                    ActivityLogger::log(
                        'Skip Operasional',
                        "Jadwal {$jadwal->kode_jadwal} pada {$tanggal} dilewati karena lapangan tertutup.",
                        LogKategori::Booking,
                        $actor,
                        $actorName
                    );
                    $dilewati++;
                } catch (ValidationException $e) {
                    ActivityLogger::log(
                        'Skip Jadwal Tidak Valid',
                        "Jadwal {$jadwal->kode_jadwal} pada {$tanggal} dilewati: ".$e->getMessage(),
                        LogKategori::Booking,
                        $actor,
                        $actorName
                    );
                    $dilewati++;
                } catch (QueryException $e) {
                    // Tangkap 1062 pada uq_booking_jadwal_tanggal bila ada eksekusi paralel -> idempoten
                    if (($e->errorInfo[1] ?? null) === 1062) {
                        continue;
                    }

                    throw $e;
                }
            }
        }

        $pesan = "Berhasil men-generate {$dibuat} slot booking baru untuk {$days} hari ke depan. (Dilewati karena bentrok/tutup: {$dilewati})";

        ActivityLogger::log('Generate Jadwal Rutin', $pesan, LogKategori::Booking, $actor, $actorName);

        return new GenerateResult($dibuat, $dilewati, $pesan);
    }
}
