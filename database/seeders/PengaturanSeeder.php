<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['key' => 'nama_desa', 'value' => 'Sorga Desa Belega', 'deskripsi' => 'Nama bisnis / GOR'],
            ['key' => 'alamat', 'value' => 'Jl. Raya Belega, Blahbatuh, Gianyar, Bali', 'deskripsi' => 'Alamat lengkap'],
            ['key' => 'nomor_wa_admin', 'value' => '6281234567890', 'deskripsi' => 'WhatsApp admin (diawali 62)'],
            ['key' => 'jam_operasional', 'value' => '08:00 - 22:00 WITA', 'deskripsi' => 'Teks jam operasional'],
            ['key' => 'jam_buka', 'value' => '08:00', 'deskripsi' => 'Jam buka (HH:MM) — dipakai grid & validasi'],
            ['key' => 'jam_tutup', 'value' => '22:00', 'deskripsi' => 'Jam tutup (HH:MM) — dipakai grid & validasi'],
            ['key' => 'logo_url', 'value' => '', 'deskripsi' => 'Logo / favicon'],
            ['key' => 'nama_bank', 'value' => 'MANDIRI', 'deskripsi' => 'Bank pembayaran'],
            ['key' => 'nomor_rekening', 'value' => '145-00-1234567-8', 'deskripsi' => 'Nomor rekening'],
            ['key' => 'atas_nama_rekening', 'value' => 'Sorga Desa Belega', 'deskripsi' => 'Atas nama rekening'],
            ['key' => 'qris_image_url', 'value' => '', 'deskripsi' => 'Gambar QRIS'],
            ['key' => 'qris_merchant_name', 'value' => 'Sorga Desa Belega', 'deskripsi' => 'Nama merchant QRIS'],
            ['key' => 'qris_nmid', 'value' => '', 'deskripsi' => 'NMID QRIS (opsional)'],
            ['key' => 'hero_badge', 'value' => 'GOR BADMINTON DESA BELEGA', 'deskripsi' => 'Badge hero'],
            ['key' => 'hero_title', 'value' => 'Main Nyaman di Sorga Desa Belega', 'deskripsi' => 'Judul utama hero'],
            ['key' => 'hero_sub_badge', 'value' => 'BOOKING ONLINE 24 JAM', 'deskripsi' => 'Sub-badge hero'],
            ['key' => 'hero_sub_title', 'value' => 'Lapangan Karpet Standar Turnamen', 'deskripsi' => 'Sub-judul hero'],
            ['key' => 'hero_desc', 'value' => 'Cek ketersediaan slot secara real-time, pesan lapangan favorit Anda dalam hitungan detik, dan nikmati fasilitas kantin lengkap.', 'deskripsi' => 'Deskripsi hero'],
            ['key' => 'hero_bg_image', 'value' => '', 'deskripsi' => 'Gambar latar hero'],
            ['key' => 'court_badge', 'value' => 'FASILITAS KAMI', 'deskripsi' => 'Badge section lapangan'],
            ['key' => 'court_title', 'value' => 'Pilihan Lapangan Terbaik', 'deskripsi' => 'Judul section lapangan'],
            ['key' => 'schedule_badge', 'value' => 'JADWAL REAL-TIME', 'deskripsi' => 'Badge section jadwal'],
            ['key' => 'schedule_title', 'value' => 'Cek & Pesan Slot Kosong', 'deskripsi' => 'Judul section jadwal'],
            ['key' => 'gallery_badge', 'value' => 'GALERI', 'deskripsi' => 'Badge section galeri'],
            ['key' => 'gallery_title', 'value' => 'Suasana Lapangan & Pertandingan', 'deskripsi' => 'Judul section galeri'],
            ['key' => 'testimonial_badge', 'value' => 'ULASAN PEMAIN', 'deskripsi' => 'Badge section testimoni'],
            ['key' => 'testimonial_title', 'value' => 'Apa Kata Mereka?', 'deskripsi' => 'Judul section testimoni'],
            ['key' => 'contact_badge', 'value' => 'LOKASI & KONTAK', 'deskripsi' => 'Badge section kontak'],
            ['key' => 'contact_title', 'value' => 'Kunjungi GOR Sorga Desa Belega', 'deskripsi' => 'Judul section kontak'],
            ['key' => 'contact_desc', 'value' => 'Ada pertanyaan atau butuh bantuan pemesanan? Hubungi admin kami melalui WhatsApp atau datang langsung ke lokasi.', 'deskripsi' => 'Deskripsi section kontak'],
            ['key' => 'sosmed_instagram', 'value' => 'https://instagram.com/sorgadesabelega', 'deskripsi' => 'Tautan Instagram'],
            ['key' => 'sosmed_facebook', 'value' => 'https://facebook.com/sorgadesabelega', 'deskripsi' => 'Tautan Facebook'],
            ['key' => 'sosmed_google_maps', 'value' => 'https://maps.google.com/?q=-8.5571817,115.3106892', 'deskripsi' => 'Tautan Google Maps'],
            ['key' => 'google_maps_iframe', 'value' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3945.2!2d115.3106892!3d-8.5571817!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zOMKwMzMnMjUuOSJTIDExNcKwMTgnMzguNSJF!5e0!3m2!1sid!2sid!4v1700000000000', 'deskripsi' => 'URL embed iframe Google Maps'],
            ['key' => 'geo_lat', 'value' => '-8.5571817', 'deskripsi' => 'Latitude lokasi GOR'],
            ['key' => 'geo_lng', 'value' => '115.3106892', 'deskripsi' => 'Longitude lokasi GOR'],
        ];

        foreach ($items as $item) {
            Pengaturan::query()->updateOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'deskripsi' => $item['deskripsi']]
            );
        }
    }
}
