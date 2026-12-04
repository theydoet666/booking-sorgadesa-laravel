<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    private const CACHE_KEY = 'pengaturan.all';

    /** @var array<string, string> */
    public const DEFAULTS = [
        'nama_desa' => 'Sorga Desa Belega',
        'alamat' => 'Jl. Raya Belega, Blahbatuh, Gianyar, Bali',
        'nomor_wa_admin' => '6281234567890',
        'jam_operasional' => '08:00 - 22:00 WITA',
        'jam_buka' => '08:00',
        'jam_tutup' => '22:00',
        'logo_url' => '',
        'nama_bank' => 'MANDIRI',
        'nomor_rekening' => '145-00-1234567-8',
        'atas_nama_rekening' => 'Sorga Desa Belega',
        'qris_image_url' => '',
        'qris_merchant_name' => 'Sorga Desa Belega',
        'qris_nmid' => '',
        'hero_badge' => 'GOR BADMINTON DESA BELEGA',
        'hero_title' => 'Main Nyaman di Sorga Desa Belega',
        'hero_sub_badge' => 'BOOKING ONLINE 24 JAM',
        'hero_sub_title' => 'Lapangan Karpet Standar Turnamen',
        'hero_desc' => 'Cek ketersediaan slot secara real-time, pesan lapangan favorit Anda dalam hitungan detik, dan nikmati fasilitas kantin lengkap.',
        'hero_bg_image' => '',
        'court_badge' => 'FASILITAS KAMI',
        'court_title' => 'Pilihan Lapangan Terbaik',
        'schedule_badge' => 'JADWAL REAL-TIME',
        'schedule_title' => 'Cek & Pesan Slot Kosong',
        'gallery_badge' => 'GALERI',
        'gallery_title' => 'Suasana Lapangan & Pertandingan',
        'testimonial_badge' => 'ULASAN PEMAIN',
        'testimonial_title' => 'Apa Kata Mereka?',
        'contact_badge' => 'LOKASI & KONTAK',
        'contact_title' => 'Kunjungi GOR Sorga Desa Belega',
        'contact_desc' => 'Ada pertanyaan atau butuh bantuan pemesanan? Hubungi admin kami melalui WhatsApp atau datang langsung ke lokasi.',
        'sosmed_instagram' => 'https://instagram.com/sorgadesabelega',
        'sosmed_facebook' => 'https://facebook.com/sorgadesabelega',
        'sosmed_google_maps' => 'https://maps.google.com/?q=-8.5571817,115.3106892',
        'google_maps_iframe' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3945.2!2d115.3106892!3d-8.5571817!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zOMKwMzMnMjUuOSJTIDExNcKwMTgnMzguNSJF!5e0!3m2!1sid!2sid!4v1700000000000',
        'geo_lat' => '-8.5571817',
        'geo_lng' => '115.3106892',
    ];

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        /** @var array<string, string> $stored */
        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            /** @var array<string, string> $pairs */
            $pairs = Pengaturan::query()->pluck('value', 'key')->all();

            return $pairs;
        });

        $merged = self::DEFAULTS;
        foreach ($stored as $key => $value) {
            if ($value !== '') {
                $merged[$key] = $value;
            } elseif (! array_key_exists($key, $merged)) {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    public function get(string $key, ?string $default = null): string
    {
        $all = $this->all();

        return $all[$key] ?? ($default ?? self::DEFAULTS[$key] ?? '');
    }

    /**
     * @param  array<string, string>  $pairs
     */
    public function saveMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            Pengaturan::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
