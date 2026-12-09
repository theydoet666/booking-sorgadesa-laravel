<?php

namespace App\Services;

use App\Enums\LogKategori;
use App\Enums\MetodeBayar;
use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Exceptions\CourtClosedException;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingPembayaran;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\DTO\NewBooking;
use App\Support\KodeGenerator;
use App\Support\Rupiah;
use App\Support\TimeSlots;
use App\Support\UniqueRetry;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function create(NewBooking $in): Booking
    {
        $booking = UniqueRetry::run('uq_booking_kode', fn (): Booking => DB::transaction(function () use ($in): Booking {
            /** @var Lapangan $lap */
            $lap = Lapangan::query()->lockForUpdate()->findOrFail($in->lapanganId);

            $slots = $this->validateTimeSlots($in->jamMulai, $in->jamSelesai);
            $this->assertWithinOperatingHours($in->jamMulai, $in->jamSelesai);

            if ($lap->isClosedOn($in->tanggal)) {
                throw new CourtClosedException($lap);
            }

            if ($in->source === SumberBooking::LandingPage) {
                $this->assertNotPastOrTooFar($in->tanggal, $in->jamMulai);
            }

            if ($this->overlaps($lap->id, $in->tanggal, $in->jamMulai, $in->jamSelesai)) {
                throw new SlotConflictException;
            }

            $tarif = $in->source === SumberBooking::Terjadwal
                ? ((float) $lap->harga_member > 0 ? $lap->harga_member : $lap->harga_per_jam)
                : $lap->harga_per_jam;

            $total = round(TimeSlots::durationHours($in->jamMulai, $in->jamSelesai) * (float) $tarif, 2);

            $statusBooking = $in->source === SumberBooking::LandingPage
                ? StatusBooking::Pending
                : StatusBooking::Dikonfirmasi;

            $statusPembayaran = $in->source === SumberBooking::LandingPage
                ? StatusPembayaran::BelumBayar
                : ($in->source === SumberBooking::Terjadwal ? StatusPembayaran::BelumBayar : $in->statusPembayaran);

            $nominalDibayar = $in->source === SumberBooking::LandingPage || $in->source === SumberBooking::Terjadwal
                ? 0.0
                : $this->resolveNominal($statusPembayaran, $in->nominalDibayar, $total);

            $dibuatOleh = $in->source === SumberBooking::LandingPage
                ? 'Landing Page'
                : $in->dibuatOleh;

            $kodeBooking = $this->generateUniqueKode($in->tanggal, $in->source);

            $booking = Booking::query()->create([
                'kode_booking' => $kodeBooking,
                'lapangan_id' => $lap->id,
                'tanggal' => $in->tanggal,
                'jam_mulai' => $this->normalizeTime($in->jamMulai),
                'jam_selesai' => $this->normalizeTime($in->jamSelesai),
                'nama_pemesan' => $in->nama,
                'no_hp' => $in->noHp,
                'sumber_booking' => $in->source,
                'status_booking' => $statusBooking,
                'status_pembayaran' => $statusPembayaran,
                'nominal_dibayar' => $nominalDibayar,
                'total_harga' => $total,
                'member_id' => $in->memberId,
                'booking_terjadwal_id' => $in->jadwalId,
                'catatan' => $in->catatan,
                'dibuat_oleh' => $dibuatOleh,
                'created_by_user_id' => $in->actorId,
            ]);

            $this->insertSlots($booking->id, $lap->id, $in->tanggal, $slots);

            if ((float) $nominalDibayar > 0) {
                BookingPembayaran::query()->create([
                    'booking_id' => $booking->id,
                    'tanggal' => now('Asia/Makassar'),
                    'nominal' => $nominalDibayar,
                    'metode_bayar' => MetodeBayar::Tunai,
                    'catatan' => $statusPembayaran === StatusPembayaran::Lunas ? 'Pembayaran awal' : 'DP awal',
                    'user_id' => $in->actorId,
                    'petugas_nama' => $dibuatOleh,
                ]);
            }

            return $booking;
        }, 3));

        if ($in->source !== SumberBooking::Terjadwal) {
            $actor = $in->actorId !== null ? User::query()->find($in->actorId) : null;
            $userNama = $in->source === SumberBooking::LandingPage
                ? 'Pelanggan Publik'
                : ($actor !== null ? $actor->nama : $in->dibuatOleh);

            ActivityLogger::log(
                'Booking Baru',
                "Booking {$booking->kode_booking} diajukan ({$in->source->value})",
                LogKategori::Booking,
                $actor,
                $userNama
            );
        }

        return $booking;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Booking $booking, array $data, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $data, $actor): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $isTerminal = in_array($locked->status_booking, [StatusBooking::Selesai, StatusBooking::Dibatalkan], true);

            if ($isTerminal) {
                $changingSchedule = (isset($data['lapangan_id']) && (int) $data['lapangan_id'] !== $locked->lapangan_id)
                    || (isset($data['tanggal']) && (string) $data['tanggal'] !== $locked->tanggal->format('Y-m-d'))
                    || (isset($data['jam_mulai']) && $this->normalizeTime((string) $data['jam_mulai']) !== $locked->jam_mulai)
                    || (isset($data['jam_selesai']) && $this->normalizeTime((string) $data['jam_selesai']) !== $locked->jam_selesai);

                if ($changingSchedule) {
                    throw new InvalidTransitionException('Booking dengan status Selesai atau Dibatalkan hanya dapat diubah catatannya.');
                }

                $locked->update([
                    'catatan' => $data['catatan'] ?? $locked->catatan,
                ]);

                if ($actor !== null) {
                    ActivityLogger::log(
                        'Ubah Catatan Booking',
                        "Catatan booking {$locked->kode_booking} diperbarui.",
                        LogKategori::Booking,
                        $actor
                    );
                }

                return $locked->fresh() ?? $locked;
            }

            $lapanganId = isset($data['lapangan_id']) ? (int) $data['lapangan_id'] : $locked->lapangan_id;
            $tanggal = isset($data['tanggal']) ? (string) $data['tanggal'] : $locked->tanggal->format('Y-m-d');
            $jamMulai = isset($data['jam_mulai']) ? (string) $data['jam_mulai'] : substr($locked->jam_mulai, 0, 5);
            $jamSelesai = isset($data['jam_selesai']) ? (string) $data['jam_selesai'] : substr($locked->jam_selesai, 0, 5);

            /** @var Lapangan $lap */
            $lap = Lapangan::query()->lockForUpdate()->findOrFail($lapanganId);

            $slots = $this->validateTimeSlots($jamMulai, $jamSelesai);
            $this->assertWithinOperatingHours($jamMulai, $jamSelesai);

            if ($lap->isClosedOn($tanggal)) {
                throw new CourtClosedException($lap);
            }

            BookingSlot::query()->where('booking_id', $locked->id)->delete();

            if ($this->overlaps($lap->id, $tanggal, $jamMulai, $jamSelesai, $locked->id)) {
                throw new SlotConflictException('Slot waktu sewa bentrok dengan booking yang sudah ada!');
            }

            $tarif = $locked->sumber_booking === SumberBooking::Terjadwal
                ? ((float) $lap->harga_member > 0 ? $lap->harga_member : $lap->harga_per_jam)
                : $lap->harga_per_jam;

            $total = round(TimeSlots::durationHours($jamMulai, $jamSelesai) * (float) $tarif, 2);

            // Ledger pembayaran adalah sumber kebenaran. Nilai pembayaran tidak
            // lagi ditimpa dari form edit; status diturunkan dari total ledger.
            $hasLedger = $locked->pembayaran()->exists();
            $ledgerTotal = round((float) $locked->pembayaran()->sum('nominal'), 2);

            if ($hasLedger && $ledgerTotal > $total + 0.001) {
                throw ValidationException::withMessages([
                    'jam_selesai' => ['Total harga baru (Rp '.Rupiah::format($total).') lebih kecil dari pembayaran yang sudah tercatat (Rp '.Rupiah::format($ledgerTotal).').'],
                ]);
            }

            $nominalDibayar = $hasLedger
                ? $ledgerTotal
                : min((float) $locked->nominal_dibayar, $total);

            $statusPembayaran = match (true) {
                $nominalDibayar <= 0.0 => StatusPembayaran::BelumBayar,
                $nominalDibayar >= $total - 0.001 => StatusPembayaran::Lunas,
                default => StatusPembayaran::DP,
            };

            $locked->update([
                'lapangan_id' => $lap->id,
                'tanggal' => $tanggal,
                'jam_mulai' => $this->normalizeTime($jamMulai),
                'jam_selesai' => $this->normalizeTime($jamSelesai),
                'nama_pemesan' => $data['nama_pemesan'] ?? $locked->nama_pemesan,
                'no_hp' => $data['no_hp'] ?? $locked->no_hp,
                'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $locked->catatan,
                'status_pembayaran' => $statusPembayaran,
                'nominal_dibayar' => $nominalDibayar,
                'total_harga' => $total,
            ]);

            $this->insertSlots($locked->id, $lap->id, $tanggal, $slots, 'Slot waktu sewa bentrok dengan booking yang sudah ada!');

            if ($actor !== null) {
                ActivityLogger::log(
                    'Ubah Booking',
                    "Booking {$locked->kode_booking} diperbarui.",
                    LogKategori::Booking,
                    $actor
                );
            }

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function cancel(
        Booking $booking,
        ?string $reasonSuffix = null,
        ?User $actor = null,
        ?string $userNama = null,
        bool $writeLog = true
    ): Booking {
        return DB::transaction(function () use ($booking, $reasonSuffix, $actor, $userNama, $writeLog): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $allowed = in_array($locked->status_booking, [StatusBooking::Pending, StatusBooking::Dikonfirmasi], true);
            if (! $allowed) {
                throw new InvalidTransitionException('Perubahan status tidak diizinkan.');
            }

            $catatan = $locked->catatan;
            if ($reasonSuffix !== null && $reasonSuffix !== '') {
                $catatan = trim(($catatan ?? '').' '.$reasonSuffix);
            }

            $locked->update([
                'status_booking' => StatusBooking::Dibatalkan,
                'catatan' => $catatan,
            ]);

            BookingSlot::query()->where('booking_id', $locked->id)->delete();

            if ($writeLog) {
                ActivityLogger::log(
                    'Batalkan Booking',
                    "Booking {$locked->kode_booking} dibatalkan.",
                    LogKategori::Booking,
                    $actor,
                    $userNama
                );
            }

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function transition(Booking $booking, StatusBooking $target, ?User $actor = null): Booking
    {
        if ($target === StatusBooking::Dibatalkan) {
            return $this->cancel($booking, null, $actor);
        }

        return DB::transaction(function () use ($booking, $target, $actor): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $allowedMap = [
                StatusBooking::Pending->value => [StatusBooking::Dikonfirmasi],
                StatusBooking::Dikonfirmasi->value => [StatusBooking::Selesai],
                StatusBooking::Selesai->value => [],
                StatusBooking::Dibatalkan->value => [],
            ];

            $allowedTargets = $allowedMap[$locked->status_booking->value];
            if (! in_array($target, $allowedTargets, true)) {
                throw new InvalidTransitionException('Perubahan status tidak diizinkan.');
            }

            $locked->update([
                'status_booking' => $target,
            ]);

            ActivityLogger::log(
                'Ubah Status Booking',
                "Booking {$locked->kode_booking} diubah menjadi {$target->value}.",
                LogKategori::Booking,
                $actor
            );

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function updatePayment(
        Booking $booking,
        StatusPembayaran $status,
        ?float $nominal = null,
        ?User $actor = null
    ): Booking {
        return DB::transaction(function () use ($booking, $status, $nominal, $actor): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($status === StatusPembayaran::BelumBayar) {
                throw ValidationException::withMessages([
                    'status_pembayaran' => ['Status pembayaran tidak dapat dikembalikan ke Belum Bayar.'],
                ]);
            }

            $sisa = $locked->sisaTagihan();

            if ($status === StatusPembayaran::Lunas && $sisa <= 0.0) {
                $locked->update(['status_pembayaran' => StatusPembayaran::Lunas]);

                return $locked->fresh() ?? $locked;
            }

            if ($status === StatusPembayaran::DP) {
                $requested = round($nominal ?? 0.0, 2);

                if ($requested <= 0 || $requested >= $sisa) {
                    throw ValidationException::withMessages([
                        'nominal_dibayar' => ['Nominal DP harus lebih dari 0 dan kurang dari sisa tagihan.'],
                    ]);
                }

                $amount = $requested;
                $catatan = 'DP';
            } else {
                $amount = $sisa;
                $catatan = 'Pelunasan';
            }

            $this->recordPayment($locked, $amount, MetodeBayar::Tunai, $catatan, $actor);

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    /**
     * Catat satu pembayaran booking. Nominal null berarti melunasi sisa tagihan.
     */
    public function recordPayment(
        Booking $booking,
        ?float $nominal,
        MetodeBayar $metodeBayar,
        ?string $catatan = null,
        ?User $actor = null
    ): BookingPembayaran {
        return DB::transaction(function () use ($booking, $nominal, $metodeBayar, $catatan, $actor): BookingPembayaran {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status_booking === StatusBooking::Dibatalkan) {
                throw ValidationException::withMessages([
                    'nominal' => ['Booking yang dibatalkan tidak dapat menerima pembayaran.'],
                ]);
            }

            $sisa = $locked->sisaTagihan();
            $amount = $nominal === null ? $sisa : round($nominal, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'nominal' => ['Nominal pembayaran harus lebih dari 0.'],
                ]);
            }

            if ($amount > $sisa) {
                throw ValidationException::withMessages([
                    'nominal' => ['Nominal pembayaran melebihi sisa tagihan (Rp '.Rupiah::format($sisa).').'],
                ]);
            }

            $now = now('Asia/Makassar');
            $petugas = $actor?->nama ?? 'Sistem';

            $pembayaran = BookingPembayaran::query()->create([
                'booking_id' => $locked->id,
                'tanggal' => $now,
                'nominal' => $amount,
                'metode_bayar' => $metodeBayar,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'user_id' => $actor?->id,
                'petugas_nama' => $petugas,
            ]);

            $total = (float) $locked->total_harga;
            $dibayar = round((float) $locked->nominal_dibayar + $amount, 2);

            $status = $dibayar >= $total - 0.001
                ? StatusPembayaran::Lunas
                : ($dibayar > 0 ? StatusPembayaran::DP : StatusPembayaran::BelumBayar);

            $locked->update([
                'nominal_dibayar' => $dibayar,
                'status_pembayaran' => $status,
            ]);

            ActivityLogger::log(
                'Pembayaran Booking',
                "Pembayaran booking {$locked->kode_booking} sebesar Rp ".Rupiah::format($amount)." ({$metodeBayar->value}) dicatat.",
                LogKategori::Booking,
                $actor
            );

            return $pembayaran->fresh() ?? $pembayaran;
        }, 3);
    }

    public function overlaps(
        int $lapanganId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreBookingId = null
    ): bool {
        return Booking::query()
            ->where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $tanggal)
            ->where('status_booking', '!=', StatusBooking::Dibatalkan->value)
            ->where('jam_mulai', '<', $this->normalizeTime($jamSelesai))
            ->where('jam_selesai', '>', $this->normalizeTime($jamMulai))
            ->when($ignoreBookingId !== null, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->exists();
    }

    /**
     * @return list<string>
     */
    private function validateTimeSlots(string $jamMulai, string $jamSelesai): array
    {
        try {
            return TimeSlots::between($jamMulai, $jamSelesai);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'jam_mulai' => [$e->getMessage()],
            ]);
        }
    }

    private function assertWithinOperatingHours(string $jamMulai, string $jamSelesai): void
    {
        $jamBuka = substr($this->settingService->get('jam_buka', '08:00'), 0, 5);
        $jamTutup = substr($this->settingService->get('jam_tutup', '22:00'), 0, 5);

        $mulaiMin = TimeSlots::toMinutes($jamMulai);
        $selesaiMin = TimeSlots::toMinutes($jamSelesai);
        $bukaMin = TimeSlots::toMinutes($jamBuka);
        $tutupMin = TimeSlots::toMinutes($jamTutup);

        if ($mulaiMin < $bukaMin) {
            throw ValidationException::withMessages([
                'jam_mulai' => ["Jam mulai paling awal adalah {$jamBuka}."],
            ]);
        }

        if ($selesaiMin > $tutupMin) {
            throw ValidationException::withMessages([
                'jam_selesai' => ["Jam selesai paling akhir adalah {$jamTutup}."],
            ]);
        }
    }

    private function assertNotPastOrTooFar(string $tanggal, string $jamMulai): void
    {
        $now = now('Asia/Makassar');
        $today = $now->toDateString();
        $targetDate = Carbon::parse($tanggal, 'Asia/Makassar')->startOfDay();

        if ($targetDate->lessThan($now->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'tanggal' => ['Tanggal booking tidak boleh di masa lalu.'],
            ]);
        }

        if ($tanggal === $today) {
            $nowMinutes = $now->hour * 60 + $now->minute;
            if (TimeSlots::toMinutes($jamMulai) <= $nowMinutes) {
                throw ValidationException::withMessages([
                    'jam_mulai' => ['Jam mulai sudah terlewat untuk hari ini.'],
                ]);
            }
        }

        $maxDays = (int) config('sorga.booking_max_days_ahead', 90);
        if ($maxDays > 0 && $targetDate->greaterThan($now->copy()->startOfDay()->addDays($maxDays))) {
            throw ValidationException::withMessages([
                'tanggal' => ["Pemesanan maksimal {$maxDays} hari ke depan."],
            ]);
        }
    }

    private function resolveNominal(StatusPembayaran $status, float $requested, float $total): float
    {
        return match ($status) {
            StatusPembayaran::BelumBayar => 0.0,
            StatusPembayaran::Lunas => $total,
            StatusPembayaran::DP => $this->validateDpNominal($requested, $total),
        };
    }

    private function validateDpNominal(float $nominal, float $total): float
    {
        if ($nominal <= 0 || $nominal >= $total) {
            throw ValidationException::withMessages([
                'nominal_dibayar' => ['Nominal DP harus lebih dari 0 dan kurang dari total harga.'],
            ]);
        }

        return round($nominal, 2);
    }

    private function generateUniqueKode(string $tanggal, SumberBooking $source): string
    {
        for ($i = 0; $i < 10; $i++) {
            $kode = KodeGenerator::booking($tanggal, $source);
            if (! Booking::query()->where('kode_booking', $kode)->exists()) {
                return $kode;
            }
        }

        return KodeGenerator::booking($tanggal, SumberBooking::LandingPage);
    }

    /**
     * @param  list<string>  $slots
     */
    private function insertSlots(
        int $bookingId,
        int $lapanganId,
        string $tanggal,
        array $slots,
        ?string $conflictMessage = null
    ): void {
        $rows = array_map(static fn (string $slot): array => [
            'booking_id' => $bookingId,
            'lapangan_id' => $lapanganId,
            'tanggal' => $tanggal,
            'jam_slot' => $slot.':00',
        ], $slots);

        try {
            BookingSlot::query()->insert($rows);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new SlotConflictException(
                    $conflictMessage ?? 'Slot waktu pada lapangan yang Anda pilih sudah terisi. Silakan pilih jam atau lapangan lain.',
                    409,
                    $e
                );
            }

            throw $e;
        }
    }

    private function normalizeTime(string $hhmm): string
    {
        return substr($hhmm, 0, 5).':00';
    }
}
