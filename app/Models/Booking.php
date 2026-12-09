<?php

namespace App\Models;

use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property SumberBooking $sumber_booking
 * @property StatusBooking $status_booking
 * @property StatusPembayaran $status_pembayaran
 * @property string $nominal_dibayar
 * @property string $total_harga
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $table = 'booking';

    /** @var list<string> */
    protected $fillable = [
        'kode_booking',
        'lapangan_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'nama_pemesan',
        'no_hp',
        'sumber_booking',
        'status_booking',
        'status_pembayaran',
        'nominal_dibayar',
        'total_harga',
        'member_id',
        'booking_terjadwal_id',
        'catatan',
        'dibuat_oleh',
        'created_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'sumber_booking' => SumberBooking::class,
            'status_booking' => StatusBooking::class,
            'status_pembayaran' => StatusPembayaran::class,
            'nominal_dibayar' => 'decimal:2',
            'total_harga' => 'decimal:2',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_booking', '!=', StatusBooking::Dibatalkan->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeTanggal(Builder $query, CarbonInterface|string $tanggal): Builder
    {
        $dateString = $tanggal instanceof CarbonInterface
            ? $tanggal->toDateString()
            : $tanggal;

        return $query->whereDate('tanggal', $dateString);
    }

    /**
     * @return BelongsTo<Lapangan, $this>
     */
    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    /**
     * @return BelongsTo<BookingTerjadwal, $this>
     */
    public function bookingTerjadwal(): BelongsTo
    {
        return $this->belongsTo(BookingTerjadwal::class, 'booking_terjadwal_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<BookingSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class, 'booking_id');
    }

    /**
     * @return HasMany<TransaksiPos, $this>
     */
    public function transaksiPos(): HasMany
    {
        return $this->hasMany(TransaksiPos::class, 'booking_id');
    }

    /**
     * @return HasMany<BookingPembayaran, $this>
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(BookingPembayaran::class, 'booking_id')
            ->orderBy('tanggal')
            ->orderBy('id');
    }

    public function sisaTagihan(): float
    {
        return max(0.0, round((float) $this->total_harga - (float) $this->nominal_dibayar, 2));
    }
}
