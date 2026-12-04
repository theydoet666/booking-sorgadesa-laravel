# Prompt Antigravity — Konversi Sorga Desa Belega ke Laravel + MySQL

## Cara Pakai

1. Buat repo kosong `booking-sorgadesa-laravel`, lalu buka di Antigravity.
2. Salin ke repo: `Agent.md` (juga sebagai `AGENTS.md` di root) dan folder `docs/` berisi `PRD.md`, `ERD.md`, `ROUTES.md`, `MIGRATION_MAP.md`, `TESTING.md`, `DEPLOYMENT.md`, serta `database/schema.mysql.sql`.
3. Siapkan MySQL/MariaDB lokal dengan database `sorga` dan `sorga_test`.
4. Di Agent Manager, gunakan mode **Planning** supaya agent membuat Implementation Plan dan Task List dulu. Tinjau rencananya sebelum menyetujui.
5. Tempel **Prompt Utama (Bagian A)** sekali. Setelah itu kirim **Prompt Fase (Bagian B)** satu per satu. Jangan lanjut ke fase berikutnya sebelum kriteria penerimaan fase sebelumnya terpenuhi.
6. Gunakan **Bagian C** untuk audit akhir dan **Bagian D** bila ada yang gagal.

> Prompt dibuat self-contained. Agent tidak perlu mengakses repo sumber, tetapi boleh membacanya (`https://github.com/theydoet666/booking-sorgadesa`) untuk memperjelas perilaku yang tidak tertulis. Repo sumber tidak boleh diubah.

---

## Bagian A — Prompt Utama (tempel sekali di awal)

```text
PERAN
Kamu adalah senior Laravel engineer. Tugasmu mengonversi aplikasi "Sorga Desa Belega"
(booking lapangan badminton + Point of Sale) dari React + Supabase menjadi aplikasi
Laravel + MySQL dengan PARITAS FUNGSIONAL PENUH.

SUMBER KEBENARAN (baca semuanya sebelum menulis kode, sesuai urutan ini)
1. AGENTS.md (= Agent.md)        -> aturan kerja, arsitektur, invarian, larangan
2. docs/PRD.md                   -> kebutuhan (FR), aturan bisnis (BR), non-fungsional, Lampiran B
3. docs/ERD.md + database/schema.mysql.sql -> skema database (sudah divalidasi di MariaDB 10.11)
4. docs/ROUTES.md                -> URL, peran, payload, respons
5. docs/MIGRATION_MAP.md         -> padanan fitur Supabase -> Laravel
6. docs/TESTING.md               -> kasus uji wajib
7. docs/DEPLOYMENT.md            -> deploy cPanel/VPS
Bila dokumen bertentangan, ikuti urutan di atas. Bila masih ambigu atau butuh keputusan
di luar dokumen, BERHENTI dan tanyakan; jangan menebak. Untuk "Keputusan Terbuka" di
PRD bagian 14, pakai asumsi default yang tertulis lalu catat di laporan.

STACK (terkunci)
PHP >= 8.3, Laravel stabil terbaru (>= 12), MySQL >= 8.0.16 / MariaDB >= 10.6,
Blade + Alpine.js + Tailwind CSS v4 (Vite), SweetAlert2, barryvdh/laravel-dompdf,
Pest/PHPUnit, Laravel Pint, Larastan. Login memakai USERNAME, bukan email.
Tanpa Livewire/Inertia/Breeze/Jetstream/spatie-permission. Dependensi baru butuh
alasan tertulis.

HASIL AKHIR YANG DIINGINKAN
- Monolit Laravel dengan URL sama seperti SPA lama: /, /login, /admin, /admin/bookings,
  /admin/schedules, /admin/pos, /admin/reports, /admin/settings.
- Migration, model, enum, service, policy, seeder, scheduler command, test.
- UI bahasa Indonesia dengan tampilan serupa aplikasi asli: palet court-green #1B4A3F,
  rattan-gold #B98B4E, shuttle-cream #F7F4EC, chalk-line #F1EDE0, net-charcoal #22261F,
  smash-lime #C9DB4A; font Fraunces, Plus Jakarta Sans, IBM Plex Mono; glassmorphism,
  bottom-sheet di mobile, bottom tab bar + FAB.

ATURAN YANG TIDAK BOLEH DILANGGAR (ringkasan; rinci di AGENTS.md bagian 6 dan 12)
1. Tidak ada booking aktif yang beririsan: kunci baris lapangan (lockForUpdate) +
   tabel booking_slot dengan UNIQUE(lapangan_id, tanggal, jam_slot). Hanya BookingService
   yang boleh menulis booking dan booking_slot.
2. total_harga selalu dihitung server; status/pembayaran awal booking publik dipaksa
   Pending/Belum Bayar/0. Abaikan nilai itu dari klien.
3. POS: harga dan total dari database, stok dikunci dengan lockForUpdate, transaksi atomik,
   simpan snapshot harga_satuan dan harga_modal_satuan.
4. Endpoint publik tidak pernah mengembalikan nama, no. HP, atau kode booking orang lain.
5. Otorisasi ditegakkan di server (Policy/Gate/middleware) untuk Tamu, Kasir, Admin, Super Admin.
6. Tidak ada kredensial default di kode, seeder, atau dokumen.
7. Semua tabel/kolom memakai nama Indonesia persis seperti ERD.md. Migration baru untuk
   perubahan; jangan edit migration yang sudah selesai.
8. Test yang menyentuh booking_slot, locking, CHECK, dan FK harus berjalan di MySQL/MariaDB
   sungguhan, bukan SQLite.

CARA KERJA
- Kerjakan per FASE yang akan kuberikan satu per satu. Jangan mengerjakan fase yang belum kuminta.
- Untuk tiap fase: (1) buat Implementation Plan + Task List, (2) implementasi dengan commit kecil
  Conventional Commits yang menyebut ID FR/BR, (3) jalankan test, Pint, dan Larastan,
  (4) verifikasi nyata dengan menjalankan aplikasi (browser agent / curl) dan ambil
  tangkapan layar untuk perubahan UI, (5) laporkan memakai format di AGENTS.md bagian 11.
- Satu fase = satu cabang feat/<modul>. Jangan commit ke main.
- Jangan menyalin kode React. Port perilakunya.
- Jangan menyatakan selesai bila ada test gagal atau kriteria penerimaan belum terpenuhi.
  Katakan terus terang apa yang belum beres.

SEKARANG
Baca seluruh dokumen sumber. Lalu balas HANYA dengan:
(a) ringkasan pemahamanmu dalam maksimal 15 poin (termasuk 5 invarian terpenting),
(b) daftar pertanyaan atau ketidakkonsistenan yang kamu temukan (boleh kosong),
(c) konfirmasi bahwa kamu siap menerima FASE 0.
Jangan menulis kode dulu.
```

---

## Bagian B — Prompt per Fase

Kirim satu per satu. Setiap fase mengulang konteks minimum agar tetap berjalan bila sesi agent di-reset.

### FASE 0 — Scaffold, Konfigurasi, Fondasi

```text
FASE 0 — Scaffold & Fondasi. Rujukan: AGENTS.md bagian 3-5 dan 13, PRD NFR-SEC-01..08.

Tugas:
1. Buat proyek Laravel terbaru. Atur APP_TIMEZONE=Asia/Makassar, APP_LOCALE=id,
   koneksi MySQL dengan timezone '+08:00', strict mode aktif, charset utf8mb4.
2. Pasang paket: barryvdh/laravel-dompdf, enshrined/svg-sanitize (runtime);
   pestphp/pest (atau phpunit), larastan/larastan, laravel/pint (dev). Pasang
   Tailwind v4 + Alpine.js + SweetAlert2 + lucide lewat Vite. Tidak ada paket lain.
3. Konfigurasi Tailwind @theme dengan token warna dan font dari PRD 7.4, ditambah komponen
   Blade: <x-glass-card>, <x-badge>, <x-modal>, <x-pagination> (ukuran 5/10),
   <x-currency>, <x-empty-state>. Buat helper JS untuk SweetAlert (success/error/warning/confirm).
4. Struktur direktori sesuai AGENTS.md bagian 4 (folder kosong boleh pakai .gitkeep).
5. Buat semua Backed Enum di app/Enums sesuai ERD.md (nilai string persis, termasuk
   spasi: 'Belum Bayar', 'Landing Page', 'Super Admin', 'Non-Aktif', 'Google Maps', 'X/Twitter').
6. Buat Support: TimeSlots, DateHelper (hari Indonesia, format tanggal panjang),
   Rupiah, KodeGenerator, UrlSanitizer (googleMapsEmbed, social) sesuai PRD BR-33/34.
7. Buat middleware SecurityHeaders (5 header + HSTS di produksi + CSP dasar yang tetap
   mengizinkan Google Fonts, Google Maps embed, dan gambar dari storage) dan daftarkan global.
8. Siapkan Pint, phpstan.neon (level 6), phpunit.xml/Pest yang memakai DB sorga_test (MySQL),
   dan script composer: test, lint, analyse.
9. Salin .env.example dari docs dan pastikan tidak ada rahasia.
10. Tulis unit test untuk TimeSlots (slot 18:00-19:30 = 18:00,18:30,19:00; menolak non-kelipatan 30
    dan selesai <= mulai), UrlSanitizer (iframe valid, host salah, protokol javascript:, subdomain
    palsu seperti google.com.evil.com), Rupiah, KodeGenerator (format BR-16).

Kriteria penerimaan:
- `composer test`, `pint --test`, `phpstan analyse` hijau.
- `npm run build` sukses; halaman placeholder / menampilkan font dan warna yang benar.
- Header keamanan terlihat di respons (cek dengan curl -I).
Laporkan sesuai format AGENTS.md bagian 11.
```

### FASE 1 — Database: Migration, Model, Seeder

```text
FASE 1 — Database. Rujukan: docs/ERD.md (seluruhnya), database/schema.mysql.sql, PRD bagian 10.

Tugas:
1. Tulis migration sesuai urutan ERD.md bagian 9 (0001..0014). Nama tabel/kolom/tipe/index/
   constraint harus SAMA dengan schema.mysql.sql, termasuk UNIQUE uq_slot,
   uq_booking_jadwal_tanggal, semua FK beserta ON DELETE, dan CHECK constraint
   (lewat DB::statement, hanya jalan bila driver mysql/mariadb). down() membalik urutan.
2. Model Eloquent untuk semua tabel dengan: $table eksplisit, $fillable eksplisit, cast enum,
   cast decimal:2, relasi sesuai ERD, dan accessor/scope yang berguna
   (Booking::scopeAktif, scopeTanggal; Lapangan::isClosedOn(Carbon|string $tanggal) sesuai BR-07;
   Produk::scopeStokMenipis; BookingTerjadwal::appliesOn($tanggal) sesuai BR-21).
   User: kolom 'password' cast hashed, Authenticatable, username sebagai identitas.
   Pengaturan: primaryKey 'key', non-incrementing, string.
3. Aktifkan Model::preventLazyLoading di non-produksi.
4. Seeder sesuai PRD bagian 10: PengaturanSeeder (semua kunci PRD bagian 9 dengan nilai awal
   dari docs), SuperAdminSeeder (baca SEED_ADMIN_USERNAME/PASSWORD/NAMA dari .env; GAGAL dengan
   pesan jelas bila kosong; must_change_password=true; kode_user 'USR-01'),
   LapanganSeeder, ProdukSeeder, GaleriSeeder, TestimoniSeeder, DemoSeeder (hanya local; semua
   booking dibuat lewat service nanti, jadi di fase ini DemoSeeder cukup membuat kasir demo dengan
   sandi acak yang dicetak ke console, bukan hard-coded).
5. Factory untuk semua model utama.
6. Test (di MySQL/MariaDB): migrate dari nol sukses; UNIQUE uq_slot menolak slot kembar;
   CHECK jam_selesai > jam_mulai menolak; FK RESTRICT menolak hapus lapangan ber-booking;
   UNIQUE (booking_terjadwal_id, tanggal) menolak duplikat tetapi mengizinkan banyak NULL;
   stok tidak bisa negatif; Lapangan::isClosedOn untuk kombinasi (Aktif, Non-Aktif,
   Maintenance tanpa tanggal, Maintenance dengan rentang, tanggal di dalam/luar rentang).

Kriteria penerimaan:
- `php artisan migrate:fresh --seed` sukses di DB lokal; skema hasil migrate setara schema.mysql.sql
  (bandingkan dengan `SHOW CREATE TABLE` dan laporkan perbedaan jika ada).
- Semua test fase ini hijau.
```

### FASE 2 — Autentikasi, Peran, Layout Dashboard

```text
FASE 2 — Auth & Layout. Rujukan: PRD FR-AUTH-01..07, FR-DSH-01, BR-40..44, ROUTES.md bagian Auth.

Tugas:
1. Login /login memakai username + password. UI meniru aplikasi asli: kartu glass, logo dari
   pengaturan, tombol show/hide password, tautan "Kembali ke Landing Page".
2. Rate limit 5 gagal per (username+IP), kunci 60 detik, pesan menampilkan sisa detik dan sisa
   percobaan; pesan galat kredensial generik. Tolak akun Nonaktif dengan pesan di PRD.
   session()->regenerate() saat login; update last_login_at; log "Login Admin" (kategori AUTH).
3. Logout (POST) meng-invalidate sesi.
4. Middleware EnsureActiveStaff (cek status Aktif tiap request) dan RoleMiddleware
   (role:Admin,Super Admin). Policy/Gate untuk matriks hak akses PRD 3.1; definisikan Gate
   bernama: manage-bookings, view-reports, manage-schedules, manage-products, manage-settings,
   manage-staff, view-logs.
5. Layout dashboard (sidebar desktop, header + drawer mobile), badge peran, tombol ganti sandi,
   menu sesuai peran (Laporan dan Pengaturan hanya Admin ke atas). Halaman placeholder untuk
   tiap menu dengan otorisasi yang benar (403 bila tidak berhak).
6. Banner amber bila must_change_password; modal ganti sandi (sandi lama wajib, aturan StrongPassword
   BR-40, toggle show/hide). Sukses -> must_change_password=false + log "Ganti Kata Sandi".
   Dukung FORCE_PASSWORD_CHANGE=true (redirect paksa ke ganti sandi).
7. ActivityLogger (lengkap dengan kategori dan ip_address) dan dipakai oleh fitur di atas.
8. Test: login sukses/gagal, lockout setelah 5 kali dan lepas setelah 60 detik (Carbon::setTestNow),
   akun Nonaktif ditolak, akun yang dinonaktifkan saat sesi berjalan langsung terlempar,
   matriks rute x peran (Tamu/Kasir/Admin/Super Admin) untuk SEMUA rute /admin/*, aturan sandi,
   banner tampil/hilang.

Kriteria penerimaan:
- Tidak ada rute /admin/* yang bisa diakses tanpa login; Kasir mendapat 403 di /admin/reports
  dan /admin/settings.
- Tangkapan layar: login, dashboard desktop, dashboard mobile (drawer), modal ganti sandi.
```

### FASE 3 — Inti Booking: BookingService + Endpoint Publik

```text
FASE 3 — Booking inti. Rujukan: PRD BR-01..16, BR-30..35, FR-LND-05..08, ERD bagian 6,
AGENTS.md 7.1-7.2. INI FASE PALING KRITIS.

Tugas:
1. Implementasikan BookingService: create(), update(), cancel(), transition(), updatePayment(),
   overlaps(), plus DTO NewBooking. Ikuti kerangka AGENTS.md 7.2:
   transaksi + lockForUpdate lapangan, validasi BR-01/02/07/08, cek tumpang tindih, harga
   server (BR-10), nilai awal per sumber (BR-11/12), insert booking, insert booking_slot,
   tangkap 1062 -> SlotConflictException. cancel() menghapus slot dalam transaksi yang sama.
   update() menghitung ulang harga dan menukar slot secara atomik; booking terminal hanya
   boleh ubah catatan. Peta transisi BR-14 dengan InvalidTransitionException. Aturan nominal
   pembayaran BR-13.
2. Log "Booking Baru" (BOOKING) untuk sumber Landing Page dan Admin. Untuk sumber Terjadwal JANGAN
   log per baris (supaya log tidak banjir); generator akan mencatat satu log ringkasan.
3. Endpoint publik (lihat ROUTES.md):
   - GET /api/jadwal?tanggal=YYYY-MM-DD -> JSON {tanggal, jam_buka, jam_tutup, lapangan:[...],
     booking:[{lapangan_id,jam_mulai,jam_selesai,status_booking}], tutup:[lapangan_id yang
     tertutup pada tanggal itu]}. TANPA PII dan TANPA kode booking. Throttle 60/menit/IP.
     Lapangan Non-Aktif tidak disertakan.
   - POST /booking (JSON): FormRequest dengan sanitasi BR-32, throttle 5/menit/IP, jeda 15 detik
     per sesi (BR-35). Respons sukses: {kode_booking, ringkasan, total_harga, wa_link}. Respons
     bentrok: HTTP 409 dengan pesan "Slot waktu pada lapangan yang Anda pilih sudah terisi. Silakan
     pilih jam atau lapangan lain." Validasi gagal: 422.
4. Pembuat link WhatsApp sesuai BR-30/31 (kelas WaLink) memakai nama lapangan.
5. Test wajib (MySQL/MariaDB):
   a. Dua request paralel ke slot sama (gunakan 2 koneksi/proses nyata, bukan mock) -> tepat satu
      sukses, satu 409; booking_slot konsisten.
   b. Booking berdampingan 18:00-19:00 dan 19:00-20:00 -> keduanya sukses.
   c. Beririsan sebagian (18:30-19:30 vs 18:00-19:00) -> ditolak.
   d. Setelah cancel, slot yang sama bisa dipesan lagi.
   e. Klien mengirim total_harga=1, status_booking=Dikonfirmasi, status_pembayaran=Lunas,
      nominal_dibayar=99999 -> semuanya diabaikan.
   f. Harga: 90 menit x 50.000 = 75.000; sumber Terjadwal memakai harga_member.
   g. Lapangan Maintenance pada rentang tanggal -> ditolak hanya pada tanggal itu; Non-Aktif ditolak.
   h. Jam di luar jam_buka/jam_tutup, non-kelipatan 30, selesai <= mulai, tanggal lampau,
      jam lampau hari ini, lebih dari BOOKING_MAX_DAYS_AHEAD -> 422.
   i. /api/jadwal tidak mengandung nama, no_hp, atau kode_booking; booking Dibatalkan tidak muncul.
   j. Throttle dan jeda 15 detik ditegakkan.
   k. update() mengubah jam -> harga dihitung ulang dan slot tertukar; update ke slot bentrok
      -> gagal dan slot lama tetap utuh.
   l. Query integritas ERD 6 (booking aktif tanpa slot lengkap) mengembalikan 0 baris setelah
      rangkaian test.

Kriteria penerimaan:
- Uji beban sederhana: 50 request paralel ke slot yang sama (skrip bash/pest) -> tepat 1 sukses.
- Semua test di atas hijau. Sertakan output uji beban di laporan.
```

### FASE 4 — Landing Page Publik

```text
FASE 4 — Landing page. Rujukan: PRD FR-LND-01..13, BR-07..09, BR-30..34, SEO 7.5.

Tugas:
1. Halaman / (Blade, server-rendered) dengan section: Hero, Lapangan, Jadwal (kalender grid),
   Galeri, Testimoni, Kontak. Semua teks dari SettingService (kunci PRD bagian 9) dengan
   default bila kosong. Gambar hero dari pengaturan.
2. Daftar lapangan (selain Non-Aktif) dengan harga/jam, keterangan, status.
3. Komponen ScoreboardGrid (Alpine.js): kolom lapangan, baris slot 30 menit dari jam_buka
   sampai jam_tutup, navigasi hari sebelum/berikutnya, judul tanggal panjang Indonesia.
   Status sel: Tersedia (hover +), Pending (kuning-oranye), Terisi (merah bata, teks "Terisi"),
   Tutup (lapangan tertutup), Lewat (tidak bisa diklik; BR-09). Ambil data dari /api/jadwal;
   segarkan otomatis tiap 60 detik bila tab aktif.
4. Modal booking (bottom-sheet di mobile, dialog di desktop): lapangan (hanya Aktif), tanggal,
   jam mulai 08:00..21:30 step 30, jam selesai (> mulai sampai jam_tutup), nama, no. WA, catatan,
   total harga live. Tab pembayaran: Transfer (bank, nomor, atas nama, tombol Salin ke clipboard)
   dan QRIS (gambar, merchant, NMID bila ada, tombol Unduh -> QRIS-Sorga-Desa-Belega.png).
   Validasi klien meniru BR-32, tetapi server tetap otoritatif. Tampilkan hitung mundur
   jeda 15 detik.
5. Layar sukses: ID booking, ringkasan, tombol "Konfirmasi via WhatsApp" (wa_link dari server).
   Tangani 409 (bentrok) dengan pesan ramah dan muat ulang grid.
6. Galeri (Aktif, urut) dan carousel testimoni (Aktif; 3 kartu desktop, 2 mobile; bintang;
   badge platform). Kontak: tombol WA, embed Google Maps lewat UrlSanitizer, ikon sosial lewat
   UrlSanitizer dengan rel="noopener noreferrer".
7. Mobile: bottom tab bar fixed dengan FAB tengah untuk memesan.
8. SEO: title/meta, Open Graph, Twitter Card, canonical, lang="id", JSON-LD
   SportsActivityLocation + LocalBusiness yang dibangun dari pengaturan dan lapangan
   (priceRange dihitung dari harga lapangan Aktif, telepon dari nomor_wa_admin, geo dari
   geo_lat/geo_lng bila ada). public/robots.txt dan /sitemap.xml (statis atau dinamis).
   Favicon dari logo pengaturan dengan fallback.
9. Test: halaman 200 dan memuat teks dari pengaturan; Non-Aktif tidak tampil; testimoni
   Pending tidak tampil; iframe peta tidak valid diganti default; link sosial dengan host
   palsu diganti default; JSON-LD valid JSON dan sesuai pengaturan; test Browser/Dusk atau
   skrip browser agent untuk alur pesan dari klik sel sampai layar sukses.

Kriteria penerimaan:
- Tangkapan layar desktop dan mobile (grid, modal, layar sukses, tab QRIS).
- Alur pemesanan end-to-end berhasil di browser dan booking muncul di DB dengan status Pending.
- Lighthouse mobile: Performance >= 80, SEO >= 90 (laporkan angkanya).
```

### FASE 5 — Dashboard Ringkasan & Kelola Booking

```text
FASE 5 — Ringkasan & Kelola Booking. Rujukan: PRD FR-DSH-02/03, FR-BKG-01..08, BR-12..14, BR-26.

Tugas:
1. /admin (Ringkasan): 4 KPI sesuai FR-DSH-02 (booking hari ini non-batal; omset hari ini =
   booking non-batal + POS; okupansi hari ini memakai jam_buka/jam_tutup; stok menipis
   dengan LOW_STOCK_THRESHOLD), tabel booking hari ini 5/halaman, tombol pintas, tombol segarkan.
2. /admin/bookings: daftar server-side paginated (10; opsi 5/10), pencarian nama/no_hp/kode,
   filter status, pembayaran, tanggal, dan 6 jenis urutan (PRD FR-BKG-01). Ganti filter kembali
   ke halaman 1. Query string dipertahankan di paginasi. Hindari N+1.
3. Aksi baris: Konfirmasi, Selesai, Batalkan (SweetAlert confirm), pembayaran Belum Bayar/DP/Lunas
   (Lunas pakai confirm; DP meminta nominal 0 < n < total). Semua lewat BookingService; log tiap aksi
   dengan kategori BOOKING.
4. Modal Tambah Booking Manual (sumber Admin, auto Dikonfirmasi, kode BK-YYYYMMDD-XXXX) dan Ubah
   Booking (aturan FR-BKG-06). Pesan bentrok persis: "Slot waktu sewa bentrok dengan booking yang
   sudah ada!".
5. Policy BookingPolicy: Kasir boleh lihat/tambah/ubah status & pembayaran; tidak ada hapus.
6. Command bookings:expire-pending (BR-26) + daftarkan di routes/console.php tiap 30 menit.
   Hapus slot booking yang dibatalkan dan tulis log "Pembersihan Booking Expired" (SYSTEM) bila > 0.
7. Test: filter/urutan/paginasi; transisi legal dan ilegal; pembayaran DP/Lunas dan validasi nominal;
   edit menghitung ulang harga; expire hanya menyasar Pending+Belum Bayar+Landing Page yang lewat
   2 jam atau tanggalnya lewat (dan TIDAK menyentuh DP, Lunas, Dikonfirmasi, Admin, Terjadwal);
   slot dilepas setelah expire; Kasir tidak bisa hapus; log tercatat.

Kriteria penerimaan:
- Tangkapan layar Ringkasan dan Kelola Booking (desktop + mobile).
- `php artisan schedule:test` memperlihatkan command terdaftar; test expire hijau.
```

### FASE 6 — Jadwal Rutin Member + Generator

```text
FASE 6 — Jadwal Rutin. Rujukan: PRD FR-SCH-01..05, BR-20..25, AGENTS.md 7.5.

Tugas:
1. /admin/schedules: daftar jadwal (10/halaman) dengan member, no. HP, lapangan, hari, jam,
   periode, status, catatan. Kasir hanya melihat; Admin+ bisa kelola.
2. Tambah/Edit jadwal: nama member, no. HP (dinormalisasi), lapangan Aktif, hari (satu hari,
   beberapa hari dipisah koma, atau "Setiap Hari"), jam kelipatan 30, periode. Member memakai
   firstOrCreate berdasarkan no_hp. Toggle Aktif/Nonaktif (confirm), hapus (confirm; booking
   yang sudah tergenerate tetap ada). kode_jadwal 'SCH-' + acak unik.
3. RecurringBookingGenerator::generate(int $days, ?array $jadwalIds, ?User $actor) sesuai BR-20..25:
   cocokkan hari & periode; lewati bila lapangan tertutup (log "Skip Operasional") atau bentrok
   (log "Peringatan Bentrok Rutin") dan hitung sebagai dilewati; idempoten lewat UNIQUE
   (booking_terjadwal_id, tanggal) dan TIDAK dihitung dilewati; pembuatan lewat BookingService
   dengan sumber Terjadwal; tiap booking di transaksi sendiri. Keluarkan DTO {dibuat, dilewati,
   pesan} dengan pesan persis BR-24. Tulis SATU log ringkasan "Generate Jadwal Rutin" (BOOKING).
4. UI generator: pilihan 7/30/90 hari (default 30), checklist jadwal aktif (default semua
   tercentang, ada Pilih Semua), tombol Jalankan, tampilkan pesan hasil.
5. Command schedules:generate {--days=7} dan daftarkan dailyAt('00:10').
6. Test: parser hari (Senin; "Senin,Rabu"; "Setiap Hari"); batas periode; 30 hari untuk jadwal
   Senin menghasilkan tepat jumlah Senin dalam 30 hari ke depan; jalankan dua kali -> kedua
   kali 0 baru dan 0 dilewati karena duplikat; bentrok dengan booking pelanggan -> dilewati dan
   tercatat; Maintenance pada sebagian tanggal -> hanya tanggal itu dilewati; harga memakai
   harga_member; jadwal Nonaktif tidak diproses; hapus jadwal tidak menghapus booking; satu
   kegagalan tidak membatalkan batch.

Kriteria penerimaan:
- Tangkapan layar halaman jadwal dan hasil generate.
- Demo: buat jadwal, jalankan generate 30 hari, lihat booking Terjadwal muncul di Kelola Booking
  dan grid publik berstatus Terisi.
```

### FASE 7 — POS & Inventaris

```text
FASE 7 — POS. Rujukan: PRD FR-POS-01..07, BR-45..48, AGENTS.md 7.3.

Tugas:
1. /admin/pos dengan dua sub-tab: Kasir (semua staf) dan Inventaris (Admin+).
2. Kasir: katalog produk Aktif, filter kategori (Semua/Bola/Makanan/Minuman) + cari, keranjang
   (Alpine.js) dengan tambah/kurangi/hapus dan batas qty <= stok, total realtime, form checkout:
   nama konsumen (opsional), booking hari ini non-batal (opsional), metode Tunai/QRIS/Transfer,
   konfirmasi sebelum submit. Kirim hanya {produk_id, qty}; server mengambil harga dari DB.
3. PosService::checkout() sesuai AGENTS.md 7.3: lockForUpdate urut id, cek Aktif dan stok, kurangi
   stok, snapshot harga, total BCMath, kode TRX-YYYYMMDD-XXXX, validasi booking_id (BR-47), log POS.
   Pesan galat stok persis PRD FR-POS-05. Gabungkan produk duplikat dalam satu request.
4. Inventaris: tabel paginasi 10 dengan filter kategori + cari; tambah/ubah/hapus produk
   (kode_produk otomatis 'PRD-0001', nama, kategori, modal, jual > 0, stok >= 0, satuan, status).
   Hapus produk yang pernah terjual ditolak dengan saran Nonaktif.
5. Policy: Kasir tidak bisa mengakses Inventaris (tab tersembunyi + 403 di endpoint).
6. Test: checkout sukses mengurangi stok dan menyimpan snapshot; satu item kurang stok -> seluruh
   transaksi gagal dan SEMUA stok utuh; dua checkout paralel pada stok 1 -> tepat satu sukses dan
   stok tidak pernah negatif; harga yang dimanipulasi klien diabaikan; produk Nonaktif tidak bisa
   dijual; booking Dibatalkan tidak bisa dihubungkan; hapus produk terjual ditolak; Kasir 403 pada
   endpoint inventaris; total memakai desimal presisi.

Kriteria penerimaan:
- Tangkapan layar Kasir dan Inventaris (desktop + mobile).
- Output uji paralel stok dilampirkan.
```

### FASE 8 — Laporan Keuangan + Ekspor PDF/CSV

```text
FASE 8 — Laporan. Rujukan: PRD FR-RPT-01..07, BR-50..55, ERD bagian 7.4.

Tugas:
1. ReportService::summary(Carbon $mulai, Carbon $akhir) dengan agregasi SQL sesuai BR-50..55:
   omset sewa, omset POS, total, laba kotor POS (snapshot, fallback BR-53), jam terpakai,
   okupansi keseluruhan, kinerja per lapangan (semua lapangan; okupansi maks 100), rekap
   kategori tetap 3 baris. Jam operasional per hari dari pengaturan (default 14).
2. /admin/reports: filter tanggal (default 7 hari lalu s.d. hari ini; validasi akhir >= mulai,
   maks 366 hari), kartu KPI, tabel kinerja lapangan, tabel kategori POS (paginasi 5), tombol
   Ekspor PDF dan CSV. Hanya Admin+ (Gate view-reports).
3. PDF via dompdf memakai view Blade dengan struktur persis FR-RPT-05: kop surat (logo, nama,
   alamat, WA), judul, periode + waktu cetak, 4 KPI, tabel 1 kinerja lapangan, tabel 2 rekap POS
   + baris total, tabel 3 transaksi booking, kolom tanda tangan "Dibuat Oleh, Petugas Kasir /
   Admin" dan "Mengetahui, Pengelola" (kota Gianyar, nama dari atas_nama_rekening), footer
   "Halaman i dari n". Nama berkas Laporan_Keuangan_SorgaDesa_{mulai}_{akhir}.pdf. Logo SVG
   dikonversi aman atau gunakan PNG; fallback bila logo gagal dimuat.
4. CSV streaming UTF-8 BOM dengan bagian PRD FR-RPT-06; kolom booking memakai no_hp; tidak ada
   kolom Nominal Bayar/Kembalian.
5. Opsional P2: kartu Terbayar vs Piutang.
6. Test: dataset terkontrol (mis. 3 lapangan, 5 booking termasuk 1 Dibatalkan, 4 transaksi POS
   dengan 2 kategori) memverifikasi tiap angka KPI dengan perhitungan manual; booking
   Dibatalkan tidak dihitung; hitungan memakai tanggal main; POS memakai tanggal transaksi
   WITA (uji transaksi 23:30 dan 00:30); okupansi tidak lebih dari 100; rentang tidak valid
   -> 422; PDF terunduh dengan header dan nama berkas benar dan tidak kosong; isi CSV cocok dengan KPI;
   Kasir 403.

Kriteria penerimaan:
- Angka di layar = isi PDF = isi CSV untuk rentang yang sama (laporkan bukti).
- Tangkapan layar halaman laporan dan halaman pertama PDF.
```

### FASE 9 — Pengaturan Sistem

```text
FASE 9 — Pengaturan. Rujukan: PRD FR-SET-01..07, BR-33/34, BR-41..44, BR-60..61, BR-70..71.

Tugas (halaman /admin/settings dengan sub-tab):
1. Umum: nama desa, no. WA (^62\d{8,}$), alamat, jam operasional (teks), jam_buka, jam_tutup
   (validasi jam_buka < jam_tutup dan kelipatan 30), rekening, QRIS (merchant, NMID, gambar),
   logo (maks 1 MB; SVG hanya via sanitizer) yang juga menjadi favicon, geo_lat/geo_lng.
2. Lapangan: tabel paginasi, tambah/ubah/hapus (kode huruf besar unik, nama, harga, harga member,
   status, keterangan), panel Ketersediaan (set Maintenance dengan tanggal mulai, tanggal selesai
   opsional, alasan wajib; tombol Aktifkan kembali). Hapus ditolak bila ada booking.
3. Staf (Super Admin): tabel paginasi, tambah staf (username unik case-insensitive
   [a-z0-9._-] 3-50, role; sandi sementara DIGENERATE ACAK dan ditampilkan satu kali),
   toggle Aktif/Nonaktif, toggle must_change_password, reset sandi (generate baru). kode_user
   MAX+1 (BR-43). Aturan BR-41/42: Admin tidak bisa; Super Admin tidak bisa menonaktifkan/menurunkan
   dirinya bila ia satu-satunya Super Admin aktif.
4. Galeri: unggah (JPG/PNG/WEBP maks 5 MB), judul, urutan, status, ubah, hapus (hapus berkas fisik).
5. Testimoni: nama, platform (4 nilai PRD), avatar (unggah/URL), rating 1-5, komentar, urutan,
   status Pending/Aktif/Nonaktif.
6. Konten Landing Page: semua teks section, hero bg (unggah atau URL) dengan pratinjau, tautan
   sosial dan iframe peta (divalidasi UrlSanitizer saat simpan; tolak dengan pesan jelas atau
   normalkan sesuai BR-33/34).
7. Log Aktivitas (Super Admin): 250 entri terbaru, filter pengguna dan kategori, cari teks, 12/halaman.
8. MediaService: validasi MIME + ekstensi + ukuran, nama acak, folder branding/gallery/avatars/
   hero/qris pada disk public, hapus berkas lama saat diganti. storage:link.
9. SettingService: cache forever, flush saat simpan, ambil dengan default.
10. Setiap aksi menulis log (kategori PENGATURAN).
11. Test: semua validasi di atas; Admin 403 pada Staf dan Log; Kasir 403 di seluruh /admin/settings;
    unggahan .php disamarkan jadi .jpg ditolak; SVG berisi <script> disanitasi atau ditolak; logo
    > 1 MB ditolak; cache pengaturan ter-flush; role/status hanya berubah oleh Super Admin;
    sandi sementara memenuhi StrongPassword dan tidak tersimpan plaintext di log; tidak bisa
    menurunkan Super Admin terakhir.

Kriteria penerimaan:
- Tangkapan layar tiap sub-tab. Perubahan teks di Konten langsung tampil di landing page.
```

### FASE 10 — Hardening, Data Migrasi, Deploy, Dokumentasi

```text
FASE 10 — Hardening & Rilis. Rujukan: PRD bagian 11-12, NFR, AGENTS.md bagian 8, MIGRATION_MAP.md,
DEPLOYMENT.md.

Tugas:
1. Jalankan SELURUH checklist keamanan AGENTS.md bagian 8; perbaiki temuan; sertakan hasil per butir.
2. Audit performa: aktifkan query log di test, pastikan tidak ada N+1 di halaman daftar; cek EXPLAIN
   untuk query jadwal publik, daftar booking, dan laporan memakai index yang tepat.
3. Command sorga:rebuild-slots {--check}: bangun ulang booking_slot dari booking non-batal dan laporkan
   konflik tanpa menghapus data; --check hanya memverifikasi (ERD bagian 6).
4. Command sorga:import-supabase {folder} sesuai MIGRATION_MAP.md bagian 6 (opsional bila tidak ada
   data produksi): baca CSV, petakan UUID -> bigint, pertahankan created_at, buat user dengan sandi
   sementara acak + must_change_password, bangun slot, cetak laporan rekonsiliasi (jumlah baris
   dan jumlah total_harga/total_belanja per bulan). Dukung --dry-run.
5. Siapkan: .htaccess root-redirect untuk cPanel sesuai DEPLOYMENT.md, public/.htaccess dengan
   HTTPS redirect + cache aset + no-cache pada HTML, skrip deploy (deploy.sh), contoh crontab
   `* * * * * php artisan schedule:run`, dan backup mysqldump harian.
6. Lengkapi README.md (instalasi lokal, env, seed, test, deploy, struktur) dan CHANGELOG.md.
7. Jalankan suite lengkap + uji beban + Lighthouse; kumpulkan hasil.

Kriteria penerimaan:
- composer test, pint --test, phpstan analyse semuanya hijau.
- Dry-run impor memperlihatkan laporan rekonsiliasi.
- Dokumen deploy dapat diikuti dari nol pada server uji (laporkan langkah yang kamu jalankan).
```

---

## Bagian C — Prompt Audit Akhir (setelah Fase 10)

```text
AUDIT PARITAS DAN KUALITAS. Jangan mengubah kode pada langkah audit kecuali kuminta setelahnya.

1. Buat tabel traceability: setiap FR-* dan BR-* di PRD.md -> berkas implementasi (kelas::metode
   atau view) -> nama test yang membuktikannya. Tandai yang BELUM ada implementasi atau test.
2. Bandingkan perilaku aplikasi dengan repo sumber (https://github.com/theydoet666/booking-sorgadesa,
   terutama supabase/migrations/*.sql, src/utils/db.js, src/pages/**): daftar setiap perbedaan
   perilaku, dan nyatakan apakah itu DEVIASI yang disengaja (rujuk Lampiran B PRD) atau BUG.
3. Verifikasi 10 invarian AGENTS.md bagian 6 satu per satu dengan bukti (test, query, atau demo).
4. Telusuri kode untuk pelanggaran bagian 12 (Larangan Mutlak): grep admin123, kasir123,
   $guarded = [], DB::raw/whereRaw tanpa binding, Booking::create / BookingSlot:: di luar
   BookingService, produk stok diubah di luar PosService, {!! !!} di Blade, rute /admin tanpa
   middleware.
5. Jalankan uji beban 50 paralel untuk booking dan 20 paralel untuk checkout stok kecil.
6. Keluaran: laporan Markdown dengan ringkasan "lulus/gagal" per bagian, daftar temuan berprioritas
   (Kritis/Tinggi/Sedang/Rendah) dan rekomendasi perbaikan. Jangan menutupi temuan.
```

## Bagian D — Prompt Perbaikan & Utilitas

**D1. Bila test gagal**
```text
Test berikut gagal: <tempel output>. Langkah: (1) tulis ulang akar masalah dalam satu paragraf,
(2) tentukan apakah bug ada di kode atau di test, (3) perbaiki kode produksi bila itu bug
(jangan melemahkan assertion atau menghapus test), (4) tambahkan test regresi, (5) jalankan
seluruh suite. Laporkan hasilnya.
```

**D2. Bila agent menyimpang dari dokumen**
```text
Implementasimu pada <berkas/fitur> berbeda dari <ID PRD/ERD>. Jangan membela. Bandingkan kode
dengan dokumen, jelaskan perbedaannya, lalu perbaiki agar sesuai dokumen. Bila menurutmu
dokumennya yang keliru, jelaskan alasannya dan TUNGGU keputusanku sebelum mengubah apa pun.
```

**D3. Port satu fitur sumber yang terlewat**
```text
Di repo sumber ada perilaku <deskripsi> pada <path>. Telusuri kodenya, jelaskan logikanya,
cocokkan dengan PRD (apakah sudah ada FR/BR-nya?), lalu usulkan implementasi Laravel beserta
test. Jangan menulis kode sebelum aku menyetujui usulan.
```

**D4. Refactor aman**
```text
Refactor <area> tanpa mengubah perilaku. Syarat: seluruh test lama tetap hijau tanpa diubah,
tidak ada perubahan skema, dan diff dibatasi pada <berkas>. Tunjukkan sebelum/sesudah.
```

**D5. Fase terlalu besar / konteks penuh**
```text
Pecah FASE <n> menjadi sub-tugas yang masing-masing dapat diselesaikan dan diuji sendiri.
Kerjakan sub-tugas 1 saja, laporkan, lalu tunggu aku mengatakan "lanjut".
```

---

## Bagian E — Tips Operasional

| Situasi | Saran |
|---|---|
| Agent membuat skema berbeda dari ERD | Kirim D2; skema hanya boleh berubah lewat revisi `ERD.md` dulu |
| Agent memakai SQLite untuk test | Tolak; ulangi Fase 0 butir 8 dan tunjuk AGENTS.md bagian 9 |
| Agent menambah paket | Minta alasan tertulis; tolak bila tidak ada di tabel stack |
| Hasil UI kurang mirip aslinya | Berikan tangkapan layar aplikasi asli (jalankan `npm run dev` di repo sumber) sebagai referensi visual |
| Sesi agent panjang dan mulai lupa aturan | Tempel ulang **Bagian A** lalu kirim prompt fase berikutnya |
| Perlu mempercepat | Fase 5, 6, 7 dan 8 relatif independen setelah Fase 3; boleh dijalankan paralel di cabang berbeda |

**Urutan dependensi:** `0 → 1 → 2 → 3 → (4, 5) → (6, 7) → 8 → 9 → 10 → Audit`. Fase 8 membutuhkan data dari 5, 6, dan 7. Fase 9 menyentuh landing page (4) dan semua modul lain.
