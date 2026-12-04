<?php

namespace App\Models;

use App\Enums\StatusLapangan;
use App\Support\DateHelper;
use Carbon\CarbonInterface;
use Database\Factories\LapanganFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property StatusLapangan $status
 * @property Carbon|null $tanggal_tutup_mulai
 * @property Carbon|null $tanggal_tutup_selesai
 */
class Lapangan extends Model
{
    /** @use HasFactory<LapanganFactory> */
    use HasFactory;

    protected $table = 'lapangan';

    /** @var list<string> */
    protected $fillable = [
        'kode_lapangan',
        'nama_lapangan',
        'status',
        'harga_per_jam',
        'harga_member',
        'keterangan',
        'tanggal_tutup_mulai',
        'tanggal_tutup_selesai',
        'alasan_tutup',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusLapangan::class,
            'harga_per_jam' => 'decimal:2',
            'harga_member' => 'decimal:2',
            'tanggal_tutup_mulai' => 'date',
            'tanggal_tutup_selesai' => 'date',
        ];
    }

    /**
     * Cek apakah lapangan tertutup pada tanggal tertentu sesuai BR-07.
     */
    public function isClosedOn(CarbonInterface|string $tanggal): bool
    {
        if ($this->status === StatusLapangan::NonAktif) {
            return true;
        }

        if ($this->status !== StatusLapangan::Maintenance) {
            return false;
        }

        $date = DateHelper::toCarbon($tanggal)->startOfDay();
        $mulai = $this->tanggal_tutup_mulai?->copy()->startOfDay();
        $selesai = $this->tanggal_tutup_selesai?->copy()->startOfDay();

        $afterStart = $mulai === null || $date->greaterThanOrEqualTo($mulai);
        $beforeEnd = $selesai === null || $date->lessThanOrEqualTo($selesai);

        return $afterStart && $beforeEnd;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusLapangan::Aktif->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublik(Builder $query): Builder
    {
        return $query->where('status', '!=', StatusLapangan::NonAktif->value);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'lapangan_id');
    }

    /**
     * @return HasMany<BookingTerjadwal, $this>
     */
    public function bookingTerjadwals(): HasMany
    {
        return $this->hasMany(BookingTerjadwal::class, 'lapangan_id');
    }

    /**
     * @return HasMany<BookingSlot, $this>
     */
    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class, 'lapangan_id');
    }
}
