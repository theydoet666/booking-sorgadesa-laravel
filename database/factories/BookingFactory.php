<?php

namespace Database\Factories;

use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggal = now()->addDay()->toDateString();

        return [
            'kode_booking' => KodeGenerator::booking($tanggal, SumberBooking::LandingPage),
            'lapangan_id' => Lapangan::factory(),
            'tanggal' => $tanggal,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'nama_pemesan' => $this->faker->name(),
            'no_hp' => '0812'.$this->faker->numerify('########'),
            'sumber_booking' => SumberBooking::LandingPage,
            'status_booking' => StatusBooking::Pending,
            'status_pembayaran' => StatusPembayaran::BelumBayar,
            'nominal_dibayar' => 0,
            'total_harga' => 50000,
            'member_id' => null,
            'booking_terjadwal_id' => null,
            'catatan' => null,
            'dibuat_oleh' => 'Landing Page',
            'created_by_user_id' => null,
        ];
    }
}
