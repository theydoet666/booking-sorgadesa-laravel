<?php

namespace App\Models;

use App\Enums\StatusAkun;
use App\Support\DateHelper;
use Carbon\CarbonInterface;
use Database\Factories\BookingTerjadwalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property StatusAkun $status
 * @property Carbon $tanggal_mulai_periode
 * @property Carbon|null $tanggal_akhir_periode
 */
class BookingTerjadwal extends Model
{
    /** @use HasFactory<BookingTerjadwalFactory> */
    use HasFactory;

    protected $table = 'booking_terjadwal';

    /** @var list<string> */
    protected $fillable = [
        'kode_jadwal',
        'member_id',
        'lapangan_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'tanggal_mulai_periode',
        'tanggal_akhir_periode',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusAkun::class,
            'tanggal_mulai_periode' => 'date',
            'tanggal_akhir_periode' => 'date',
        ];
    }

    /**
     * Cek apakah jadwal rutin berlaku pada tanggal tertentu sesuai BR-21.
     */
    public function appliesOn(CarbonInterface|string $tanggal): bool
    {
        if ($this->status !== StatusAkun::Aktif) {
            return false;
        }

        $date = DateHelper::toCarbon($tanggal)->startOfDay();
        $mulai = $this->tanggal_mulai_periode->copy()->startOfDay();

        if ($date->lessThan($mulai)) {
            return false;
        }

        if ($this->tanggal_akhir_periode !== null) {
            $akhir = $this->tanggal_akhir_periode->copy()->startOfDay();
            if ($date->greaterThan($akhir)) {
                return false;
            }
        }

        $hariRaw = trim($this->hari);
        if (strcasecmp($hariRaw, 'Setiap Hari') === 0) {
            return true;
        }

        $targetHari = DateHelper::hariIndonesia($date);
        $daftarHari = array_map(
            static fn (string $h): string => mb_strtolower(trim($h)),
            explode(',', $hariRaw)
        );

        return in_array(mb_strtolower($targetHari), $daftarHari, true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusAkun::Aktif->value);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    /**
     * @return BelongsTo<Lapangan, $this>
     */
    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'booking_terjadwal_id');
    }
}
