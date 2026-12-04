# MIGRATION_MAP.md — Padanan Supabase → Laravel + MySQL

Dokumen ini menjawab: *"Di sistem asli logika X ada di mana, dan di Laravel menjadi apa?"* Dipakai agent untuk memastikan tidak ada perilaku yang terlewat.

---

## 1. Peta Komponen

| Komponen asli | Lokasi asli | Padanan Laravel |
|---|---|---|
| Klien Supabase | `src/utils/supabaseClient.js` | Konfigurasi DB `.env` |
| Lapisan data | `src/utils/db.js` | Model + Service (`BookingService`, `PosService`, `ReportService`, `SettingService`, `MediaService`) |
| Mode sandbox `localStorage` | `db.js`, `mockData.js`, `devMockAuth.js` | **Dihapus**; diganti seeder |
| Helper tanggal | `src/utils/dateHelper.js` | `Support\DateHelper`, `Support\TimeSlots` |
| Alert | `src/utils/alertHelper.js` | SweetAlert2 di Blade/Alpine |
| Logo & favicon | `src/utils/logoHelper.js` | `SettingService` + komponen layout |
| Ekspor laporan | `src/utils/reportExportHelper.js` | `ReportService` + dompdf + CSV streaming |
| Routing | `src/App.jsx` | `routes/web.php` |
| Guard dashboard | `DashboardLayout.jsx` | Middleware `auth`, `EnsureActiveStaff`, `RoleMiddleware` |
| Login | `LoginAdmin.jsx` | `Auth\LoginController` + `RateLimiter` |
| Ganti sandi | `ChangePasswordModal.jsx` | `Auth\PasswordController` |
| Landing | `LandingPage.jsx`, `ModernHero.jsx` | `landing/*.blade.php` |
| Grid jadwal | `ScoreboardGrid.jsx` | Komponen Blade + Alpine, data dari `/api/jadwal` |
| Modal booking | `BottomSheetModal.jsx` | Blade + Alpine, `POST /booking` |
| Bottom tab bar | `BottomTabBar.jsx` | Komponen Blade |
| Ringkasan | `DashboardOverview.jsx` | `DashboardController` |
| Kelola booking | `KelolaBooking.jsx` | `Admin\BookingController` + `BookingService` |
| Jadwal rutin | `KelolaSchedules.jsx` | `Admin\ScheduleController` + `RecurringBookingGenerator` |
| POS | `PointOfSale.jsx` | `Admin\PosController`, `ProdukController` + `PosService` |
| Laporan | `LaporanKeuangan.jsx` | `Admin\ReportController` + `ReportService` |
| Pengaturan | `PengaturanSistem.jsx` (2.644 baris) | `SettingController`, `LapanganController`, `StaffController`, `GaleriController`, `TestimoniController`, `ActivityLogController` |
| Header keamanan | `vercel.json`, `public/.htaccess` | `SecurityHeaders` middleware + `public/.htaccess` |
| SEO | `index.html`, `public/sitemap.xml`, `robots.txt` | Layout Blade + `/sitemap.xml` |
| Keep-alive | GitHub Action + migration 09 | **Dihapus** |

---

## 2. Peta Database: Objek SQL → Laravel

### 2.1 Fungsi, trigger, dan view

| Objek PostgreSQL | Migration | Perilaku | Padanan Laravel | Ref |
|---|---|---|---|---|
| `booking_tsrange()` + constraint `no_double_booking` (GiST) | 01 | Tolak booking beririsan non-batal | `booking_slot` UNIQUE + `lockForUpdate` + `BookingService::overlaps()` | BR-03..06 |
| `cek_bentrok_jadwal()` | 01 | EXISTS overlap `[mulai,selesai)` dengan pengecualian id | `BookingService::overlaps($lap,$tgl,$mulai,$selesai,$ignoreId)` | BR-04 |
| `trigger_validasi_dan_hitung_harga` (BEFORE INSERT) | 01 | Hitung harga, tolak Non-Aktif, paksa status Landing Page | `BookingService::create()` | BR-10..12 |
| `generate_booking_mingguan()` | 01 | Generate 0..7 hari; skip Maintenance/bentrok; ID `BK-…-<8 uuid>` | `RecurringBookingGenerator` + `schedules:generate` | BR-20..25 |
| `get_current_user_role()`, `is_staff()`, `is_admin()` | 02, 07 | Dasar RLS | `Gate` + `RoleMiddleware` + `User::isAdmin()` | PRD 3.1 |
| View `public_jadwal_lapangan` | 02 | Jadwal tanpa PII | `GET /api/jadwal` | FR-LND-05 |
| Policy RLS tiap tabel | 02, 06, 08 | Akses per peran | Policy/Gate; matriks di `ROUTES.md` §4 | NFR-SEC-08 |
| Storage policy `assets` | 03 | Publik baca, staf unggah gambar ≤ 5 MB | `MediaService` + disk `public` | BR-60/61 |
| `auto_cancel_expired_pending_bookings()` + pg_cron | 03 | Batalkan Pending > 2 jam | `bookings:expire-pending` + scheduler | BR-26 |
| `trigger_protect_profile_role` | 04, 06 | Hanya Super Admin ubah role/status | `UserPolicy` + FormRequest | BR-41 |
| `create_staff_user()` RPC | 05, 06 | Buat user terkonfirmasi, `USR-nn`, `must_change_password` | `StaffController::store` + `StaffService` | BR-42..44 |
| `trigger_kurangi_stok_produk` (`FOR UPDATE`) | (PRD §5.2) | Kurangi stok atomik | `PosService::checkout()` | BR-45/46 |
| `trigger_log_new_booking` | 08 | Log booking baru | `ActivityLogger` dari `BookingService` (kecuali Terjadwal) | BR-15 |
| Index B-Tree | 07 | Performa | Index di migration | ERD §5 |
| `keep_alive_ping()` | 09 | Anti auto-pause | **Tidak dibawa** | — |

### 2.2 Tabel
Lihat `PRD.md` Lampiran A dan `ERD.md` bagian 10.

---

## 3. Peta Fungsi `db.js` → Laravel

| Fungsi `db.js` | Laravel |
|---|---|
| `getCourts/addCourt/updateCourt/deleteCourt` | `LapanganController` |
| `getPublicSchedule(date)` | `PublicScheduleController@index` |
| `getBookings(date)` | `BookingController@index` (+ filter) |
| `addBooking`, `addBookingsBatch` | `BookingService::create()` (batch = loop transaksi per booking) |
| `updateBookingStatus(id, updates)` | `BookingService::transition()`, `updatePayment()`, `update()` (dipisah agar aman) |
| `getSchedules/addSchedule/toggleScheduleStatus/updateSchedule/deleteSchedule` | `ScheduleController` |
| `getProducts/saveProduct/deleteProduct` | `ProdukController` |
| `getTransactions` | `ReportService` (query agregat) |
| `submitPosTransaction` | `PosService::checkout()` |
| `getSettings/saveSettings` | `SettingService::all()/save()` (cache) |
| `validateImageFile` | `MediaService::validate()` + FormRequest `image` rules |
| `uploadLogo/uploadQrisImage/uploadGalleryFile/uploadAvatarFile/uploadHeroImage` | `MediaService::store($file, $folder)` |
| `addActivityLog/getActivityLogs` | `ActivityLogger` / `ActivityLogController` |
| `getStaff/registerStaff/saveStaff` | `StaffController` + `StaffService` |
| `getGallery/add/update/deleteGalleryImage` | `GaleriController` |
| `getTestimonials/add/update/deleteTestimonial` | `TestimoniController` |

> Catatan penting: `updateBookingStatus` di sumber dipakai untuk **semua** jenis update (status, pembayaran, edit penuh) tanpa validasi. Di Laravel dipecah menjadi tiga aksi bervalidasi.

---

## 4. Peta Logika Klien yang Harus Dipindah ke Server

| Logika di klien (asli) | Risiko | Lokasi baru |
|---|---|---|
| Cek bentrok sebelum insert publik (`LandingPage.handleBookingSubmit`) | Bisa dilewati | `BookingService` (BR-05) |
| Cooldown 15 detik (`lastBookingTime`) | Bisa dilewati | Middleware throttle + session (BR-35) |
| Hitung `total_harga` di modal (hanya tampilan) | Aman jika trigger ada | Server (BR-10); klien hanya menampilkan |
| Harga item keranjang POS | Dipercaya server | Server ambil dari DB (BR-45) |
| Generator jadwal (`KelolaSchedules.handleGenerateSlots`) di browser | Tidak atomik | `RecurringBookingGenerator` |
| Rate limit login di `sessionStorage` | Bisa direset | `RateLimiter` server |
| Cek role untuk menu (`sessionStorage`) | Sekadar UI | Policy/Gate + middleware |
| Penebakan kategori log dari substring | Rapuh | Kolom `kategori` |
| Perhitungan laporan di browser | Lambat/berat | SQL agregat |

---

## 5. Daftar Periksa Paritas (centang saat selesai)

**Landing**
- [ ] Grid per 30 menit, 5 status (Tersedia/Pending/Terisi/Tutup/Lewat)
- [ ] Modal booking + total live + Transfer/QRIS + Salin + Unduh QRIS
- [ ] Layar sukses + link WA terformat
- [ ] Galeri, testimoni carousel, kontak, peta, sosmed tervalidasi
- [ ] SEO (meta, OG, JSON-LD, sitemap, robots)
- [ ] Bottom tab bar + FAB

**Auth & layout**
- [ ] Login username, show/hide, rate limit 5/60 dtk, Nonaktif ditolak
- [ ] Banner `must_change_password`, ganti sandi (aturan BR-40)
- [ ] Menu per peran

**Booking**
- [ ] Filter/urut/paginasi, status, pembayaran, walk-in, edit, anti bentrok
- [ ] Auto-expire 2 jam

**Jadwal rutin**
- [ ] CRUD, toggle, generator 7/30/90, checklist, command harian

**POS**
- [ ] Kasir + keranjang + checkout atomik + hubungkan booking
- [ ] Inventaris CRUD

**Laporan**
- [ ] KPI, per lapangan, per kategori, PDF, CSV

**Pengaturan**
- [ ] Umum, Lapangan (+Maintenance), Staf, Galeri, Testimoni, Konten, Log

**Keamanan & infrastruktur**
- [ ] Header keamanan, sanitasi, unggahan aman, Policy diuji, scheduler, backup

---

## 6. Impor Data dari Supabase (opsional, jika ada data produksi)

### 6.1 Ekspor
Dari Supabase (SQL Editor atau `psql`), ekspor CSV ke satu folder dengan nama berkas berikut (header baris pertama):

`lapangan.csv, member.csv, booking_terjadwal.csv, booking.csv, produk.csv, transaksi_pos.csv, transaksi_pos_item.csv, profiles.csv, log_aktivitas.csv, pengaturan.csv, galeri.csv, testimoni.csv`

Contoh: `\copy (SELECT * FROM booking) TO 'booking.csv' CSV HEADER`.
Untuk `profiles`, sertakan `email` dari `auth.users` bila perlu (`SELECT p.*, u.email FROM profiles p JOIN auth.users u ON u.id = p.id`). Jangan mengekspor `encrypted_password` kecuali ingin mencoba opsi hash (§6.4).

### 6.2 Urutan & pemetaan
Urutan impor mengikuti dependensi FK: `pengaturan → users → lapangan → member → booking_terjadwal → booking → produk → transaksi_pos → transaksi_pos_item → log_aktivitas → galeri → testimoni`.

| Sumber | Tujuan | Catatan |
|---|---|---|
| `lapangan.id_lapangan` | `kode_lapangan` | PK baru; simpan peta kode → id |
| `member.id_member` (UUID) | `member.id` | peta UUID → id |
| `booking_terjadwal.id_jadwal_tetap` (UUID) | `kode_jadwal` = `SCH-` + 6 hex pertama | peta UUID → id; `hari` disalin apa adanya |
| `booking.id_booking` | `kode_booking` | pertahankan; `id_lapangan` → `lapangan_id` lewat peta |
| `booking.id_member` (string) | `member_id` | isi bila cocok dengan peta, selain itu NULL |
| `booking.created_at` | `created_at` | pertahankan |
| `produk.id_produk` (UUID) | `kode_produk` = `PRD-` + urut | peta UUID → id |
| `transaksi_pos.id_transaksi` (UUID) | `kode_transaksi` = `TRX-<tanggal>-<4 hex>` | peta UUID → id; `kasir` → `kasir_nama`; `user_id` dicocokkan dengan nama bila mungkin |
| `transaksi_pos_item` | idem | `harga_modal_satuan` = `produk.harga_modal` saat impor (aproksimasi, **tandai di laporan**) |
| `profiles` | `users` | lihat §6.4 |
| `log_aktivitas` | `log_aktivitas` | `kategori` ditebak dengan aturan substring lama (AUTH/BOOKING/POS/SYSTEM) |
| `testimoni.platform = 'Google'` | `'Google Maps'` | normalisasi (B15) |

### 6.3 Pasca-impor
1. `php artisan sorga:rebuild-slots` → bangun `booking_slot` dari booking non-batal. Konflik **dilaporkan, tidak dihapus**; selesaikan manual (kemungkinan data lama melanggar BR-04 karena status berubah via UI).
2. Rekonsiliasi: jumlah baris per tabel, Σ `total_harga` per bulan, Σ `total_belanja` per bulan, jumlah booking per status.
3. Salin berkas Storage bucket `assets` ke `storage/app/public/` dengan struktur folder yang sama, lalu ganti awalan URL di `pengaturan` (`logo_url`, `hero_bg_image`, `qris_image_url`), `galeri.url_foto`, `testimoni.avatar_url`.

### 6.4 Pengguna dan kata sandi
- **Default (disarankan):** buat semua pengguna dengan sandi sementara acak, `must_change_password = true`, lalu bagikan lewat saluran aman. Username diambil dari `profiles.username`.
- **Opsional:** bcrypt Supabase berawalan `$2a$`. Bagian lain PHP dapat memverifikasinya, tetapi Laravel memeriksa algoritma lewat `password_get_info`, yang hanya mengenali `$2y$`. Mengganti awalan `$2a$` → `$2y$` pada hash umumnya kompatibel. **Wajib diuji di staging** sebelum dipakai; bila gagal kembali ke opsi default.

---

## 7. Hal yang Sengaja Tidak Dibawa

| Item | Alasan |
|---|---|
| Mode sandbox/`localStorage` | Tidak relevan di arsitektur server |
| `@sorgadesa.com` fallback login | Tidak ada lagi email; login by username |
| GitHub Action keep-alive, `keep_alive_ping()` | MySQL tidak auto-pause |
| `vercel.json` | Diganti middleware + `.htaccess` |
| Insert publik `testimoni` (RLS) | Tidak ada UI di landing asli |
| `RLS Allow Insert Logs` publik | Log publik dibuat server |
