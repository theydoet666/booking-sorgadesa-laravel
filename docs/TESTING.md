# TESTING.md — Rencana & Kasus Uji

## 1. Prinsip
1. Test yang menyentuh **`booking_slot`, locking, CHECK, FK, stok** wajib berjalan di **MySQL/MariaDB sungguhan** (`sorga_test`). SQLite tidak mewakili perilaku itu.
2. Gunakan `RefreshDatabase` (atau `DatabaseTruncation` untuk test yang memakai beberapa koneksi/proses).
3. Waktu dibekukan dengan `Carbon::setTestNow()` pada zona `Asia/Makassar`.
4. Test konkurensi memakai **proses/koneksi nyata** (bukan mock). Jangan jalankan dengan `--parallel`.
5. Bug baru → test gagal dulu → perbaiki → test hijau.
6. Tidak boleh melemahkan assertion agar test lulus.

Perintah: `composer test` · `./vendor/bin/pint --test` · `./vendor/bin/phpstan analyse` · `php artisan schedule:list`.

## 2. Hasil Validasi Skema (sudah dijalankan pada dokumen ini)

`database/schema.mysql.sql` dijalankan pada **MariaDB 10.11.14** dan hasilnya sesuai harapan:

| # | Uji | Hasil |
|---|---|---|
| 1 | Skema dimuat utuh (13 tabel + seed pengaturan) | ✅ |
| 2 | Dua booking dengan `booking_terjadwal_id` NULL pada tanggal sama diterima | ✅ |
| 3 | Slot berdampingan (19:30 setelah 18:00–19:30) diterima | ✅ |
| 4 | Slot beririsan (19:00 sudah dipakai) ditolak `1062` pada `uq_slot` | ✅ |
| 5 | `jam_selesai <= jam_mulai` ditolak `chk_booking_jam` | ✅ |
| 6 | Status tidak valid ditolak `chk_booking_status` | ✅ |
| 7 | `nominal_dibayar > total_harga` ditolak `chk_booking_uang` | ✅ |
| 8 | Stok negatif ditolak (`INT UNSIGNED`, galat 1690) | ✅ |
| 9 | Hapus lapangan ber-booking ditolak (`FK RESTRICT`, 1451) | ✅ |
| 10 | Pasangan `(booking_terjadwal_id, tanggal)` duplikat ditolak (1062) | ✅ |
| 11 | Setelah pembatalan + hapus slot, slot yang sama dapat dipakai ulang | ✅ |

Catatan: `schema.mysql.sql` belum diuji pada MySQL 8 asli (hanya MariaDB). Sintaksnya sengaja dibuat portabel; jalankan ulang uji ini pada server produksi Anda.

## 3. Kasus Uji per Modul

Format: **ID** — skenario → hasil. Prioritas: **[K]** kritis, **[T]** tinggi, **[S]** sedang.

### 3.1 Unit

| ID | Skenario → Hasil |
|---|---|
| U-01 [K] | `TimeSlots::between('18:00','19:30')` → `['18:00','18:30','19:00']` |
| U-02 [K] | `between('18:10','19:00')`, `between('19:00','18:00')`, `between('18:00','18:00')` → exception |
| U-03 [S] | `durationHours('18:00','19:30')` = 1.5 |
| U-04 [T] | `UrlSanitizer::googleMapsEmbed` menerima `<iframe src="https://www.google.com/maps/embed?pb=...">` dan mengekstrak src |
| U-05 [K] | Menolak `javascript:`, `http://`, `https://google.com.evil.com/maps/embed`, path tanpa `/maps/embed` → default |
| U-06 [T] | `social('instagram.com/x', ['instagram.com'], d)` → `https://instagram.com/x`; `evil-instagram.com` → default; `www.instagram.com` → diterima |
| U-07 [S] | `Rupiah::format(1234567)` = `1.234.567` |
| U-08 [T] | `KodeGenerator::booking` sesuai BR-16 (panjang & awalan; unik pada 1.000 percobaan) |
| U-09 [T] | `StrongPassword`: `abcdefgh`, `Abcdefgh`, `abcdefg1`, `Abc1` gagal; `Abcdefg1` lulus |
| U-10 [T] | `Lapangan::isClosedOn`: Aktif=false; Non-Aktif=true; Maintenance tanpa tanggal=true; Maintenance 10–12 Des: 9=false, 10=true, 12=true, 13=false; hanya mulai terisi → tertutup sejak tanggal itu |
| U-11 [T] | `BookingTerjadwal::appliesOn`: `Senin`, `Senin,Rabu`, `Setiap Hari`, batas periode, status Nonaktif |
| U-12 [S] | `WaNumber`: `628123456789` lulus; `08123456789`, `62812` gagal |

### 3.2 Booking (BookingService + endpoint publik)

| ID | Skenario → Hasil |
|---|---|
| B-01 [K] | 2 proses paralel pesan slot sama → tepat 1 sukses, 1 `409`; jumlah `booking_slot` = slot booking sukses |
| B-02 [K] | 50 request paralel ke slot sama → tepat 1 sukses |
| B-03 [K] | Booking 18:00–19:00 lalu 19:00–20:00 → keduanya sukses |
| B-04 [K] | 18:00–19:00 lalu 18:30–19:30 → kedua `409` |
| B-05 [K] | Booking melingkupi penuh (17:00–21:00 vs 18:00–19:00) → `409` |
| B-06 [K] | Batalkan → slot bebas → pesan ulang sukses |
| B-07 [K] | Klien kirim `total_harga=1`, `status_booking=Dikonfirmasi`, `status_pembayaran=Lunas`, `nominal_dibayar=99999`, `sumber_booking=Admin` → tersimpan Pending/Belum Bayar/0/Landing Page, harga dihitung |
| B-08 [K] | 90 menit × 50.000 → 75.000; 30 menit → 25.000 |
| B-09 [T] | Sumber Terjadwal memakai `harga_member`; fallback `harga_per_jam` bila null |
| B-10 [K] | Lapangan Non-Aktif → 422; Maintenance dalam rentang → 422; di luar rentang → sukses |
| B-11 [T] | `jam_mulai` sebelum `jam_buka`, `jam_selesai` setelah `jam_tutup`, tidak kelipatan 30, selesai ≤ mulai → 422 |
| B-12 [T] | Tanggal kemarin → 422; hari ini jam sudah lewat → 422; hari ini jam depan → sukses |
| B-13 [T] | Lebih dari `BOOKING_MAX_DAYS_AHEAD` → 422 |
| B-14 [T] | Nama `<script>x</script>` dibersihkan dari `<>'"\``; nama 1 karakter → 422; `no_hp` `abc` → 422; 8 atau 16 digit → 422; `0812-345-678` dinormalisasi |
| B-15 [K] | `/api/jadwal` tidak berisi `nama_pemesan`, `no_hp`, `kode_booking`, `catatan` |
| B-16 [T] | `/api/jadwal` tidak menyertakan Dibatalkan; lapangan Non-Aktif tidak muncul; `tutup` benar |
| B-17 [T] | Request ke-6 dalam semenit dari IP sama → 429 |
| B-18 [T] | Dua booking dari sesi sama dalam < 15 dtk → 429; setelah 15 dtk → sukses |
| B-19 [K] | `update()` ubah jam → harga dihitung ulang; slot lama dilepas, slot baru terpasang |
| B-20 [K] | `update()` ke slot bentrok → gagal; slot & data lama utuh (atomik) |
| B-21 [T] | Booking `Selesai`/`Dibatalkan` tak dapat diubah jam/lapangan (hanya catatan) |
| B-22 [T] | Transisi legal: Pending→Dikonfirmasi→Selesai; Pending→Dibatalkan; Dikonfirmasi→Dibatalkan |
| B-23 [T] | Transisi ilegal: Selesai→Dikonfirmasi, Dibatalkan→Pending, Pending→Selesai → 422 |
| B-24 [T] | Pembayaran: Lunas → nominal=total; DP 0<n<total OK, n=0 atau n≥total → 422; Belum Bayar → 0 |
| B-25 [T] | Booking Landing Page & Admin menulis log "Booking Baru"; Terjadwal tidak (BR-15 revisi) |
| B-26 [S] | `wa_link` mengandung nomor admin hanya digit, pesan ter-encode, memuat kode, nama lapangan, total terformat |
| B-27 [K] | Query integritas (ERD §6) = 0 baris setelah seluruh rangkaian test B |
| B-28 [T] | Kode booking unik; tabrakan kode memicu pembuatan ulang |

### 3.3 Auto-expire

| ID | Skenario → Hasil |
|---|---|
| X-01 [K] | Pending+Belum Bayar+Landing Page berumur 2 jam 1 menit → Dibatalkan, catatan ditambah, slot dilepas |
| X-02 [K] | Umur 1 jam 59 menit → tidak berubah |
| X-03 [K] | Tanggal main kemarin (umur < 2 jam) → dibatalkan |
| X-04 [K] | Tidak menyentuh: DP, Lunas, Dikonfirmasi, sumber Admin, sumber Terjadwal |
| X-05 [T] | Log "Pembersihan Booking Expired" tercatat hanya bila jumlah > 0 |
| X-06 [T] | Command idempoten (jalan dua kali → 0 pada kedua) |
| X-07 [S] | `schedule:list` memuat `bookings:expire-pending` tiap 30 menit |

### 3.4 Jadwal Rutin & Generator

| ID | Skenario → Hasil |
|---|---|
| G-01 [K] | Jadwal Senin 18:00–20:00 pada 30 hari ke depan → tepat sebanyak Senin pada rentang |
| G-02 [K] | Jalankan ulang → 0 baru; tidak ada error duplikat; tidak dihitung dilewati |
| G-03 [K] | Bentrok dengan booking pelanggan pada satu tanggal → tanggal itu dilewati, dihitung, log "Peringatan Bentrok Rutin" |
| G-04 [T] | Maintenance 10–12 Des → hanya tanggal itu dilewati, log "Skip Operasional" |
| G-05 [T] | Hasil: sumber Terjadwal, Dikonfirmasi, Belum Bayar, harga=`harga_member`×jam, catatan berformat, `member_id` & `booking_terjadwal_id` terisi |
| G-06 [T] | Jadwal Nonaktif tidak diproses; yang tidak dicentang tidak diproses |
| G-07 [T] | Periode: sebelum `tanggal_mulai_periode` dan setelah `tanggal_akhir_periode` tidak dibuat |
| G-08 [T] | `Setiap Hari` dan `Senin,Rabu` bekerja |
| G-09 [T] | Hapus jadwal → booking yang telah dibuat tetap ada (`booking_terjadwal_id` NULL) |
| G-10 [T] | Satu kegagalan tidak membatalkan booking lain dalam batch |
| G-11 [T] | Pesan hasil persis BR-24; satu log ringkasan "Generate Jadwal Rutin" |
| G-12 [S] | Member `firstOrCreate` berdasarkan no. HP ternormalisasi (tidak membuat duplikat) |
| G-13 [T] | Kasir `POST generate` → 403 |

### 3.5 POS

| ID | Skenario → Hasil |
|---|---|
| P-01 [K] | Checkout sukses → stok berkurang, item menyimpan `harga_satuan` & `harga_modal_satuan`, total benar |
| P-02 [K] | Keranjang 3 item, item ke-2 stok kurang → semua gagal; stok ketiganya tidak berubah; tidak ada header transaksi |
| P-03 [K] | Dua checkout paralel pada stok 1 → tepat 1 sukses; stok = 0, tak pernah negatif |
| P-04 [K] | Klien mengirim `harga` palsu → diabaikan |
| P-05 [T] | Produk Nonaktif → ditolak |
| P-06 [T] | Produk duplikat dalam request digabung; qty total dibandingkan dengan stok |
| P-07 [T] | `booking_id` Dibatalkan atau tidak ada → 422 |
| P-08 [T] | Total memakai presisi desimal (mis. 3 × 3.333,33) |
| P-09 [T] | Pesan galat stok persis format PRD |
| P-10 [T] | Hapus produk yang pernah terjual → ditolak dengan saran Nonaktif; produk baru dapat dihapus |
| P-11 [T] | Kasir `POST /admin/pos/produk` → 403; Admin → sukses |
| P-12 [S] | `harga_jual ≤ 0`, `stok < 0`, kategori tidak valid → 422 |
| P-13 [S] | Stok menipis = Aktif & stok < ambang |

### 3.6 Laporan

Dataset terkontrol `ReportFixtureSeeder`: 3 lapangan Aktif + 1 Maintenance; booking: 5 (1 Dibatalkan) pada 3 tanggal; POS: 4 transaksi, kategori Bola & Minuman, modal berbeda.

| ID | Skenario → Hasil |
|---|---|
| R-01 [K] | Omset sewa, jam, per lapangan sesuai hitung tangan; Dibatalkan tidak ikut |
| R-02 [K] | Omset POS & laba memakai snapshot modal; ubah `produk.harga_modal` setelah transaksi → laba laporan tidak berubah |
| R-03 [T] | Rekap kategori selalu 3 baris (Makanan = 0 bila kosong) |
| R-04 [T] | Okupansi per lapangan dan keseluruhan sesuai rumus BR-52; dibatasi 100 |
| R-05 [T] | Kapasitas memakai `jam_buka`/`jam_tutup`; ubah ke 10 jam → angka berubah |
| R-06 [T] | Booking dihitung per tanggal main, bukan `created_at` |
| R-07 [T] | Transaksi POS 23:30 dan 00:30 WITA jatuh ke hari yang benar |
| R-08 [T] | `akhir < mulai` → 422; rentang > 366 hari → 422 |
| R-09 [T] | PDF: status 200, `Content-Type: application/pdf`, nama berkas benar, tidak kosong |
| R-10 [T] | CSV: BOM, bagian lengkap, kolom `no_hp` terisi, tidak ada "Kembalian" |
| R-11 [K] | Angka di layar = PDF = CSV untuk rentang sama |
| R-12 [T] | Kasir → 403 untuk halaman, PDF, CSV |
| R-13 [S] | Data lama tanpa snapshot memakai fallback BR-53 |

### 3.7 Autentikasi & Otorisasi

| ID | Skenario → Hasil |
|---|---|
| A-01 [K] | Login benar → redirect `/admin`, sesi diregenerasi, `last_login_at` terisi, log AUTH |
| A-02 [K] | 5 kali salah → kunci; percobaan ke-6 meski benar ditolak; setelah 60 dtk sukses |
| A-03 [T] | Pesan galat sama untuk user tidak ada dan sandi salah |
| A-04 [K] | Akun Nonaktif tak dapat login; akun yang dinonaktifkan saat sesi berjalan langsung terlempar pada request berikutnya |
| A-05 [K] | Tabel `ROUTES.md` §4: iterasi semua rute × 4 peran → kode respons sesuai |
| A-06 [T] | Ganti sandi: sandi lama salah → gagal; aturan BR-40; sukses → `must_change_password=false`; banner hilang |
| A-07 [T] | `FORCE_PASSWORD_CHANGE=true` → semua rute admin redirect ke ganti sandi sampai selesai |
| A-08 [K] | Staf tidak dapat mengubah `role`/`status` dirinya lewat endpoint mana pun (mass assignment) |
| A-09 [K] | Admin → 403 untuk `/admin/settings?tab=staf|log` |
| A-10 [T] | Logout meng-invalidate sesi; tombol back tidak membuka dashboard |
| A-11 [T] | CSRF: POST tanpa token → 419 |

### 3.8 Pengaturan & Staf

| ID | Skenario → Hasil |
|---|---|
| S-01 [T] | `nomor_wa_admin` `08…` ditolak; `62…` diterima |
| S-02 [T] | `jam_buka ≥ jam_tutup` atau bukan kelipatan 30 → 422 |
| S-03 [K] | Unggah `.php` berekstensi `.jpg` → ditolak (cek MIME isi) |
| S-04 [K] | SVG berisi `<script>`/`onload` → disanitasi atau ditolak; SVG selain logo → ditolak |
| S-05 [T] | Logo > 1 MB, galeri > 5 MB → 422 |
| S-06 [T] | Simpan pengaturan membersihkan cache; landing menampilkan nilai baru |
| S-07 [T] | `google_maps_iframe`/sosmed tidak valid ditolak/dinormalisasi saat simpan dan aman saat render |
| S-08 [T] | Lapangan: kode duplikat → 422; hapus yang punya booking → ditolak; Maintenance tanpa alasan → 422 |
| S-09 [T] | Staf baru: sandi acak lolos StrongPassword, `must_change_password=true`, `kode_user` = MAX+1 (uji setelah menghapus staf tengah) |
| S-10 [K] | Super Admin terakhir tak dapat dinonaktifkan/diturunkan |
| S-11 [T] | Username duplikat tak peka huruf besar → 422; karakter terlarang → 422 |
| S-12 [T] | Sandi sementara tidak muncul di log aktivitas maupun log aplikasi |
| S-13 [S] | Log: filter kategori/pengguna/cari; 12/halaman; maks 250 |
| S-14 [S] | Testimoni Pending/Nonaktif tidak tampil di landing; Aktif tampil sesuai urutan |

### 3.9 Landing & SEO

| ID | Skenario → Hasil |
|---|---|
| L-01 [T] | `/` 200, teks hero dari pengaturan; nilai kosong memakai default |
| L-02 [T] | JSON-LD valid, `priceRange` dari harga lapangan Aktif, telepon dari pengaturan |
| L-03 [T] | `sitemap.xml` & `robots.txt` tersedia |
| L-04 [T] | Header keamanan ada di semua respons |
| L-05 [T] | Browser: klik sel Tersedia → modal terisi sesuai lapangan/jam; kirim → layar sukses; sel menjadi Pending |
| L-06 [S] | Slot lampau tidak dapat diklik; lapangan tertutup menampilkan "Tutup" |
| L-07 [S] | Lighthouse mobile: Performance ≥ 80, SEO ≥ 90 |

### 3.10 Keamanan Umum

| ID | Skenario → Hasil |
|---|---|
| SEC-01 [K] | Grep otomatis (test arsitektur): tidak ada `admin123`, `kasir123`, `$guarded = []` |
| SEC-02 [K] | Test arsitektur: `Booking::create/insert`, `BookingSlot::` hanya di `BookingService`; `produk` stok `decrement/increment` hanya di `PosService` |
| SEC-03 [T] | Tidak ada `{!! !!}` di Blade kecuali daftar putih yang berkomentar |
| SEC-04 [T] | Semua rute `/admin/*` memiliki middleware `auth` + `EnsureActiveStaff` (iterasi `Route::getRoutes()`) |
| SEC-05 [T] | `APP_DEBUG=false` pada konfigurasi produksi; `.env` tidak berada di `public/` |

## 4. Uji Beban Sederhana

```bash
# 50 request paralel ke slot yang sama. Ekspektasi: tepat 1 respons 201, sisanya 409.
seq 1 50 | xargs -P 50 -I{} curl -s -o /dev/null -w "%{http_code}\n" \
  -X POST https://sorga.test/booking \
  -H "Content-Type: application/json" -H "X-CSRF-TOKEN: $TOKEN" -b cookies.txt \
  -d '{"lapangan_id":1,"tanggal":"2026-12-20","jam_mulai":"18:00","jam_selesai":"19:00","nama_pemesan":"Uji","no_hp":"081234567890"}' \
  | sort | uniq -c
```
Catatan: throttle 5/menit akan menghasilkan `429`; untuk uji ini matikan throttle di lingkungan `testing` atau uji `BookingService` langsung dari proses-proses paralel.

## 5. Matriks Cakupan Minimum
| Area | Cakupan baris | Catatan |
|---|---|---|
| `Services/*` | ≥ 90% | Semua cabang aturan bisnis |
| `Support/*` | 100% | |
| Policy/Gate/Middleware | 100% | Matriks peran × rute |
| Controller | ≥ 70% | Lewat feature test |
