<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use Database\Factories\TransaksiPosFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal
 * @property MetodeBayar $metode_bayar
 * @property string $total_belanja
 * @property string|null $nominal_bayar
 * @property string|null $kembalian
 */
class TransaksiPos extends Model
{
    /** @use HasFactory<TransaksiPosFactory> */
    use HasFactory;

    protected $table = 'transaksi_pos';

    /** @var list<string> */
    protected $fillable = [
        'kode_transaksi',
        'tanggal',
        'booking_id',
        'total_belanja',
        'nominal_bayar',
        'kembalian',
        'metode_bayar',
        'user_id',
        'kasir_nama',
        'nama_konsumen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'total_belanja' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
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

    /**
     * @return HasMany<TransaksiPosItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransaksiPosItem::class, 'transaksi_pos_id');
    }
}
