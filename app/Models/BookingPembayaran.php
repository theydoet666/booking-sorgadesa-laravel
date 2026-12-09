<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal
 * @property string $nominal
 * @property MetodeBayar $metode_bayar
 * @property string|null $catatan
 * @property string $petugas_nama
 */
class BookingPembayaran extends Model
{
    protected $table = 'booking_pembayaran';

    /** @var list<string> */
    protected $fillable = [
        'booking_id',
        'tanggal',
        'nominal',
        'metode_bayar',
        'catatan',
        'user_id',
        'petugas_nama',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'nominal' => 'decimal:2',
            'metode_bayar' => MetodeBayar::class,
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
