<?php

namespace App\Models;

use App\Enums\StatusAkun;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $table = 'member';

    /** @var list<string> */
    protected $fillable = [
        'nama',
        'no_hp',
        'tipe_member',
        'tanggal_daftar',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'status' => StatusAkun::class,
        ];
    }

    /**
     * @return HasMany<BookingTerjadwal, $this>
     */
    public function bookingTerjadwals(): HasMany
    {
        return $this->hasMany(BookingTerjadwal::class, 'member_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'member_id');
    }
}
