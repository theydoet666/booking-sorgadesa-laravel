# PRD — Konversi Booking Sorga Desa Belega ke Laravel + MySQL

| | |
|---|---|
| **Produk** | Sorga Desa Belega — Sistem Booking Lapangan Badminton & Point of Sale (POS) |
| **Jenis dokumen** | Product Requirements Document (PRD) untuk proyek **konversi** |
| **Sumber (as-is)** | `https://github.com/theydoet666/booking-sorgadesa` — React 19 + Vite + Tailwind v4 + Supabase (PostgreSQL, Auth, Storage, RLS) |
| **Target (to-be)** | Laravel (versi stabil terbaru, minimal 12.x, PHP ≥ 8.3) + MySQL 8 / MariaDB 10.6+ |
| **Domain produksi** | `https://sorgadesa.belega.id/` |
| **Zona waktu** | `Asia/Makassar` (WITA, UTC+8) |
| **Bahasa antarmuka** | Bahasa Indonesia |
| **Versi dokumen** | 1.0 |

> **Cara membaca dokumen ini.** Bagian 5–7 adalah inti: kebutuhan fungsional (FR), aturan bisnis (BR), dan kebutuhan non-fungsional (NFR). Setiap ID (mis. `BR-12`) bisa dirujuk dari `Agent.md`, `ERD.md`, dan prompt Antigravity. Hal yang **berbeda dari sistem asli** ditandai **[DEVIASI]** dan seluruhnya dikumpulkan di Lampiran B.

---

## 1. Ringkasan Eksekutif

### 1.1 Latar belakang
Sistem asli adalah SPA React yang berbicara langsung ke Supabase. Seluruh "backend"-nya adalah **PostgreSQL + RLS + trigger + fungsi SQL**: harga dihitung di trigger, double-booking dicegah oleh *exclusion constraint*, stok dikunci dengan `SELECT … FOR UPDATE`, dan hak akses ditegakkan RLS. Di sisi klien terdapat mode *sandbox* `localStorage` untuk development.

### 1.2 Tujuan konversi
1. **Pindah platform** ke Laravel + MySQL yang bisa di-host di shared hosting/VPS milik pengelola tanpa ketergantungan Supabase.
2. **Mempertahankan seluruh perilaku bisnis** (paritas fungsional) — landing page, kalender slot 30 menit, booking publik tanpa login, dashboard 3 peran, jadwal rutin member, POS + stok, laporan + ekspor, pengaturan konten dinamis, audit log.
3. **Memindahkan logika dari "database ajaib" ke kode aplikasi yang bisa diuji**: trigger → Service/Observer, RLS → Policy/Gate/Middleware, `pg_cron` → Laravel Scheduler, exclusion constraint → kunci transaksi + tabel `booking_slot` ber-unique-key.
4. **Menutup kelemahan** yang ditemukan pada sistem asli (Lampiran B), tanpa mengubah pengalaman pengguna.

### 1.3 Hasil yang diharapkan
- Aplikasi Laravel monolit (Blade + Alpine.js + Tailwind v4) dengan URL yang sama dengan SPA lama: `/`, `/login`, `/admin/*`.
- Skema MySQL (lihat `ERD.md`) dan seeder data awal.
- Test otomatis untuk aturan bisnis kritis (anti double-booking, harga, stok, role).
- Panduan deploy cPanel/VPS dan (opsional) skrip migrasi data dari Supabase.

### 1.4 Di luar lingkup (v1)
Payment gateway, notifikasi WhatsApp otomatis ke pelanggan, akun pelanggan/login pelanggan, unggah bukti transfer, refund online, aplikasi mobile native, multi-cabang. Beberapa menjadi roadmap (Bagian 15). *(Catatan: notifikasi WhatsApp otomatis ke admin saat booking publik masuk melalui Fonnte API sudah tersedia secara opsional via `FONNTE_ENABLED`.)*

---

## 2. Gambaran Sistem Asli (As-Is) yang Wajib Dipahami

### 2.1 Arsitektur asli
| Lapisan | Asli | Padanan di Laravel |
|---|---|---|
| UI | React SPA, React Router | Blade + Alpine.js, route Laravel |
| Akses data | `src/utils/db.js` → Supabase JS | Eloquent + Service class |
| Auth | Supabase Auth (email `username@sorgadesa.belega.id`) | Laravel session auth, login **dengan username** |
| Otorisasi | RLS + `is_staff()`, `is_admin()` | Policy / Gate / middleware `role` |
| Integritas | Trigger, exclusion constraint | Service dalam `DB::transaction` + `booking_slot` unique key |
| Job terjadwal | `pg_cron` | `routes/console.php` + cron `schedule:run` |
| File | Supabase Storage bucket `assets` | Laravel `public` disk |
| Laporan PDF | jsPDF (klien) | `barryvdh/laravel-dompdf` (server) |

### 2.2 Entitas asli (12 tabel + 1 view)
`lapangan`, `member`, `booking`, `booking_terjadwal`, `produk`, `transaksi_pos`, `transaksi_pos_item`, `profiles` (+ `auth.users`), `log_aktivitas`, `pengaturan` (key-value), `galeri`, `testimoni`, dan view `public_jadwal_lapangan`.

### 2.3 Rute asli (dipertahankan)
`/` Landing · `/login` · `/admin` Ringkasan · `/admin/bookings` · `/admin/schedules` · `/admin/pos` · `/admin/reports` · `/admin/settings`.

### 2.4 Hal yang **tidak** dikonversi
`keep_supabase_alive.yml`, `09_keep_alive_cron.sql`, `vercel.json` (diganti middleware header + `.htaccess`), `devMockAuth.js`, `mockData.js` & seluruh fallback `localStorage` (diganti seeder), `@supabase/supabase-js`.

---

## 3. Persona & Peran

| Persona | Peran sistem | Tujuan utama |
|---|---|---|
| **Pemain / Pelanggan** | Tamu (tanpa login) | Melihat slot kosong, memesan, membayar manual, konfirmasi via WhatsApp |
| **Kasir** | `Kasir` | Jual perlengkapan/minuman (POS), catat booking walk-in, cek jadwal |
| **Admin** | `Admin` | Kelola booking, jadwal rutin member, produk & stok, ketersediaan lapangan, laporan, konten landing |
| **Super Admin** | `Super Admin` | Semua hak Admin + kelola staf, identitas sistem, audit log |

### 3.1 Matriks hak akses (target)

| Fitur | Tamu | Kasir | Admin | Super Admin |
|---|:-:|:-:|:-:|:-:|
| Lihat jadwal publik, ajukan booking | ✅ | ✅ | ✅ | ✅ |
| Dashboard Ringkasan | — | ✅ | ✅ | ✅ |
| Lihat daftar booking | — | ✅ | ✅ | ✅ |
| Buat booking walk-in / ubah status & pembayaran | — | ✅ | ✅ | ✅ |
| Hapus booking permanen | — | — | — *(tidak ada di UI asli)* | — |
| Lihat jadwal rutin member | — | ✅ (baca) | ✅ | ✅ |
| Tambah/ubah/hapus/generate jadwal rutin | — | — | ✅ | ✅ |
| POS: transaksi kasir | — | ✅ | ✅ | ✅ |
| POS: kelola produk & stok (inventaris) | — | — | ✅ | ✅ |
| Laporan Keuangan + ekspor | — | — **[DEVIASI]** | ✅ | ✅ |
| Pengaturan: Umum, Lapangan, Galeri, Testimoni, Konten | — | — | ✅ | ✅ |
| Pengaturan: Staf | — | — | — **[DEVIASI]** | ✅ |
| Pengaturan: Log Aktivitas | — | — | — | ✅ |
| Ganti kata sandi sendiri | — | ✅ | ✅ | ✅ |

> **Catatan keputusan.** Di sistem asli, RLS mengizinkan Kasir *membaca* semua tabel (termasuk laporan) dan menu Laporan tampil untuk semua peran, sedangkan README menyebut laporan sebagai tugas Admin/Super Admin. Karena laporan memuat **harga modal & laba**, PRD ini menetapkan Laporan hanya untuk Admin ke atas. Untuk manajemen staf, RLS asli hanya memberi Super Admin hak tulis `profiles` walau RPC `create_staff_user` mengizinkan Admin; PRD menetapkan **Super Admin saja**. Keduanya cukup diubah di `Gate` jika pengelola ingin paritas penuh.

---

## 4. Alur Pengguna Utama

### 4.1 Pelanggan memesan lapangan
1. Buka `/` → pilih tanggal di kalender grid (kolom = lapangan, baris = slot 30 menit).
2. Klik sel **Tersedia** (`+`) → modal *Bottom Sheet* terbuka dengan lapangan/tanggal/jam mulai terisi.
3. Pilih jam selesai, isi **Nama**, **No. WhatsApp**, **Catatan** (opsional). Total harga tampil otomatis.
4. Pilih metode pembayaran (informasional): **Transfer Bank** (rekening + tombol *Salin*) atau **QRIS** (gambar, merchant, tombol *Unduh*).
5. Kirim → server memvalidasi, menghitung harga, menyimpan `Pending / Belum Bayar`, mengembalikan **ID Booking**.
6. Layar sukses menampilkan ID + tombol **Konfirmasi via WhatsApp** (`wa.me` dengan pesan terisi).
7. Admin memverifikasi bukti bayar di WA → mengubah status menjadi `Dikonfirmasi` + `Lunas`.
8. Jika tidak dibayar dalam 2 jam → dibatalkan otomatis oleh scheduler.

### 4.2 Kasir melayani walk-in + POS
Login → Kelola Booking → *Tambah Booking* (auto `Dikonfirmasi`) → POS → pilih produk → keranjang → (opsional) hubungkan ke booking hari ini → pilih metode bayar → selesaikan → stok berkurang atomik.

### 4.3 Admin menjalankan jadwal rutin member
Jadwal Member → *Tambah Jadwal* (member, lapangan, hari, jam, periode) → pilih durasi generate (7/30/90 hari) → centang jadwal aktif → **Jalankan** → ringkasan "X dibuat, Y dilewati".

### 4.4 Super Admin mengaudit
Pengaturan → Log Aktivitas → filter pengguna/kategori/pencarian → telusuri riwayat.

---

## 5. Kebutuhan Fungsional (FR)

Prioritas: **P0** wajib untuk rilis, **P1** penting, **P2** nilai tambah.

### 5.1 Modul Landing Page Publik

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-LND-01 | Halaman `/` dirender server-side (SEO) dengan seluruh teks section dari tabel `pengaturan`: hero (badge, judul, sub-badge, sub-judul, deskripsi, gambar latar), Lapangan, Jadwal, Galeri, Testimoni, Kontak. | P0 |
| FR-LND-02 | Daftar lapangan menampilkan nama, harga/jam, keterangan, status (Aktif/Maintenance). Lapangan `Non-Aktif` **tidak ditampilkan**. | P0 |
| FR-LND-03 | **Kalender grid** per tanggal: kolom lapangan (selain Non-Aktif), baris slot 30 menit dari `jam_buka` s.d. `jam_tutup`. Navigasi hari sebelumnya/berikutnya; judul tanggal format panjang Indonesia (mis. "Kamis, 3 Desember 2026"). | P0 |
| FR-LND-04 | Status sel: **Tersedia** (hover `+`, klik membuka modal), **Pending** (kuning-oranye, tidak bisa diklik), **Terisi** (merah bata, teks "Terisi" tanpa identitas pemesan; berlaku untuk `Dikonfirmasi` & `Selesai`), **Tutup** (lapangan Maintenance pada tanggal itu), **Lewat** (slot yang sudah lampau: tidak bisa diklik). | P0 |
| FR-LND-05 | Data jadwal publik diambil lewat endpoint JSON `GET /api/jadwal?tanggal=` yang **tidak memuat nama/no. HP** pemesan (setara view `public_jadwal_lapangan`). | P0 |
| FR-LND-06 | Modal booking (bottom sheet di mobile, dialog di desktop) dengan field: lapangan (hanya `Aktif`), tanggal, jam mulai (08:00–21:30 step 30), jam selesai (> mulai, ≤ jam tutup), nama, no. WA, catatan; **total harga live**. | P0 |
| FR-LND-07 | Panel pembayaran: tab **Transfer Bank** (bank, no. rekening, atas nama, tombol *Salin* ke clipboard) dan tab **QRIS** (gambar, nama merchant, NMID, tombol *Unduh* → `QRIS-Sorga-Desa-Belega.png`). Metode ini **tidak disimpan** pada booking. | P0 |
| FR-LND-08 | Setelah sukses: tampilkan ID booking, ringkasan, link WhatsApp admin dengan pesan terformat (BR-30), dan tombol **Cetak Bukti** menuju **voucher bukti booking** (signed URL 7 hari) berisi QR identitas booking dan tombol **Simpan PNG**. **Gerbang konfirmasi**: tombol *Cetak Bukti* dan *Selesai* (serta tutup modal via backdrop/ESC) baru aktif setelah pelanggan menekan **Konfirmasi via WhatsApp**. | P0 |
| FR-LND-09 | Galeri foto (hanya `Aktif`, urut `urutan`) dan carousel testimoni (hanya `Aktif`; 3 kartu desktop, 2 mobile; rating bintang; badge platform). | P1 |
| FR-LND-10 | Kontak: tombol WhatsApp admin, embed Google Maps (divalidasi BR-33), ikon sosial media (divalidasi BR-34). | P1 |
| FR-LND-11 | Mobile: *Bottom Tab Bar* fixed dengan FAB tengah untuk memesan. Tampilan "terasa seperti aplikasi". | P1 |
| FR-LND-12 | SEO: `<title>`/meta, Open Graph & Twitter Card, JSON-LD `SportsActivityLocation` + `LocalBusiness` (data dari `pengaturan` & `lapangan`), `sitemap.xml`, `robots.txt`. | P1 |
| FR-LND-13 | Grid menyegarkan data otomatis tiap 60 detik saat tab aktif (agar slot yang baru diambil orang lain cepat terlihat). | P2 |

### 5.2 Modul Autentikasi Staf

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-AUTH-01 | Login `/login` dengan **username + password** (tanpa suffix email). Tombol tampil/sembunyi password. Logo diambil dari pengaturan. | P0 |
| FR-AUTH-02 | **Rate limit**: maks 5 percobaan gagal per kombinasi username+IP, lalu kunci 60 detik dengan pesan sisa waktu. Pesan galat kredensial bersifat generik. | P0 |
| FR-AUTH-03 | Akun `status = Nonaktif` ditolak dengan pesan "Akun Anda dinonaktifkan. Silakan hubungi Super Admin." | P0 |
| FR-AUTH-04 | Sesi server-side; `session()->regenerate()` saat login; logout meng-invalidate sesi. Setiap request dashboard memeriksa ulang `status = Aktif` (akun yang dinonaktifkan langsung terlempar). | P0 |
| FR-AUTH-05 | Ganti kata sandi mandiri (modal): sandi lama, sandi baru, konfirmasi, toggle show/hide. Kebijakan: **≥ 8 karakter, ≥ 1 huruf besar, ≥ 1 angka** (BR-40). Menyetel `must_change_password = false`. | P0 |
| FR-AUTH-06 | Banner *amber* di dashboard bila `must_change_password = true`, dengan tombol "Ubah Sekarang". Tidak memblokir (parity); mode memaksa bisa diaktifkan via `.env`. | P0 |
| FR-AUTH-07 | Setiap login berhasil tercatat di log aktivitas ("Login Admin"). | P0 |

### 5.3 Modul Dashboard — Layout & Ringkasan

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-DSH-01 | Layout: sidebar (desktop) / header + drawer (mobile), badge peran, tombol ganti sandi, logout. Menu "Pengaturan Sistem" hanya Admin & Super Admin; "Laporan Keuangan" hanya Admin & Super Admin; sisanya semua staf. | P0 |
| FR-DSH-02 | **Ringkasan** menampilkan: (a) jumlah booking hari ini (tidak termasuk `Dibatalkan`), (b) omset hari ini = Σ `total_harga` booking hari ini non-batal + Σ `total_belanja` POS hari ini, (c) okupansi hari ini = jam terbooking ÷ (lapangan `Aktif` × jam operasional/hari) × 100, dibulatkan, (d) jumlah produk **Aktif** dengan **stok < 10**. | P0 |
| FR-DSH-03 | Tabel booking hari ini (5 baris/halaman) + tombol pintas (Booking Baru, POS, Laporan) + tombol *Segarkan*. | P1 |

### 5.4 Modul Kelola Booking

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-BKG-01 | Daftar booking dengan paginasi (10/halaman; opsi 5/10) dan **pencarian** (nama, no. HP, kode booking), filter **status booking**, **status pembayaran**, **tanggal**, dan **urutan**: `terbaru`, `terlama`, `tanggal_asc`, `tanggal_desc`, `nama_asc`, `biaya_desc`. Ganti filter → kembali ke halaman 1. | P0 |
| FR-BKG-02 | Tiap baris: kode, pemesan + no. HP, lapangan, tanggal & jam, total, status pembayaran (+ nominal), status booking (badge berwarna), sumber booking. | P0 |
| FR-BKG-03 | Aksi status: **Konfirmasi** (`Pending→Dikonfirmasi`), **Selesai** (`Dikonfirmasi→Selesai`), **Batalkan** (dengan konfirmasi). Tombol disembunyikan untuk status terminal (`Dibatalkan`, `Selesai`). Setiap aksi dicatat di log. | P0 |
| FR-BKG-04 | Aksi pembayaran: modal **Pembayaran** menampilkan Total / Dibayar / Sisa + riwayat pembayaran. Form **Catat Pembayaran**: nominal (chip *Lunasi sisa*), metode (`Tunai`/`QRIS`/`Transfer`), catatan, tombol **Simpan** / **Simpan & Cetak**. Setiap pembayaran menjadi baris `booking_pembayaran`; status diturunkan otomatis: `Belum Bayar` (0), `DP` (0 < Σ < total), `Lunas` (Σ ≥ total). Nominal > sisa atau booking `Dibatalkan` ditolak. **[DEVIASI kecil]**: UI asli menyetel nominal DP ke 0. | P0 |
| FR-BKG-05 | **Tambah booking manual (walk-in)**: lapangan (Aktif), tanggal, jam mulai/selesai (08:00–22:00, step 30), nama, no. HP, catatan, status pembayaran. Hasil: `sumber = Admin`, `status = Dikonfirmasi`, ID `BK-YYYYMMDD-XXXX`. | P0 |
| FR-BKG-06 | **Ubah booking** (modal edit): lapangan, tanggal, jam, data pemesan, catatan, pembayaran. Hanya untuk status `Pending`/`Dikonfirmasi`; status terminal hanya boleh ubah catatan. Harga **dihitung ulang** di server bila lapangan/jam berubah **[DEVIASI: asli hanya menghitung saat INSERT]**. | P0 |
| FR-BKG-07 | Pemeriksaan bentrok saat tambah/ubah mengabaikan booking itu sendiri; pesan galat: "Slot waktu sewa bentrok dengan booking yang sudah ada!". | P0 |
| FR-BKG-08 | Tidak ada hapus permanen di UI (hanya batalkan), konsisten dengan sistem asli. | P0 |
| FR-BKG-09 | **Struk bukti booking** 58mm (auto-print): header desa/logo/alamat/WA, kode, nama/no HP, sumber, lapangan, tanggal & jam + durasi, total, status booking, status pembayaran, dibayar, sisa tagihan, riwayat pembayaran, instruksi transfer + rekening + QRIS bila belum lunas, catatan, stempel `LUNAS`/`DP`/`DIBATALKAN`, footer syarat + waktu cetak. Tombol **Cetak** di setiap baris Kelola Booking. | P0 |
| FR-BKG-10 | **Kuitansi pembayaran** 58mm per baris `booking_pembayaran`: nomor `KWT-XX`, nama pemesan, booking, lapangan/jadwal, nominal, metode, petugas, catatan, ringkasan total/dibayar/sisa. Dapat dibuka admin dan pelanggan via **signed URL** 7 hari. | P0 |
| FR-BKG-11 | Halaman admin **Scan Booking** memindai QR pada voucher bukti booking (berisi `kode_booking`, tanpa PII) via kamera (`html5-qrcode`) atau input kode manual, lalu menampilkan detail booking + aksi cepat (Konfirmasi / Selesai / Batalkan / Pembayaran / Cetak). | P2 |

### 5.5 Modul Jadwal Rutin Member

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-SCH-01 | Daftar jadwal rutin (10/halaman): member, no. HP, lapangan, hari, jam, periode, status, catatan. | P0 |
| FR-SCH-02 | Tambah jadwal: nama member, no. HP, lapangan (Aktif), hari (`Senin`…`Minggu`, `Setiap Hari`, atau beberapa hari), jam mulai/selesai (kelipatan 30), tanggal mulai periode, tanggal akhir (opsional), catatan. Member dibuat/ditemukan otomatis berdasarkan **no. HP** (`firstOrCreate`) — memperbaiki asli yang menulis member ke `localStorage`. | P0 |
| FR-SCH-03 | Edit jadwal, toggle `Aktif/Nonaktif` (konfirmasi), hapus (konfirmasi; booking yang sudah tergenerate **tidak** terhapus). | P0 |
| FR-SCH-04 | **Generator slot**: pilih durasi **7 / 30 / 90 hari** (default 30), checklist jadwal aktif (default semua aktif tercentang; ada *pilih semua*), tombol **Jalankan**. Algoritma di BR-20…BR-24. Hasil: pesan ringkasan + dicatat di log ("Generate Jadwal Rutin"). | P0 |
| FR-SCH-05 | Perintah artisan `schedules:generate --days=7` terdaftar di scheduler harian (`00:10 WITA`) — padanan `generate_booking_mingguan()`. | P1 |

### 5.6 Modul POS & Inventaris

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-POS-01 | Tiga sub-menu di sidebar bawah *POS & Inventaris*: **Kasir**, **Riwayat Transaksi**, dan **Inventaris Produk** (Inventaris hanya Admin+). | P0 |
| FR-POS-02 | Kasir: katalog produk dengan filter kategori (`Semua`, `Bola`, `Makanan`, `Minuman`) + pencarian; hanya produk **Aktif**; produk stok 0 tidak bisa ditambah. | P0 |
| FR-POS-03 | Keranjang: tambah, kurangi (qty 1 → hapus), hapus; qty dibatasi ≤ stok yang tersedia; total realtime. | P0 |
| FR-POS-04 | Form checkout: nama konsumen (opsional), **hubungkan ke booking hari ini** (dropdown booking non-batal; opsional), metode bayar `Tunai` / `QRIS` / `Transfer`, **uang diterima** (khusus Tunai; default uang pas) + kembalian realtime, konfirmasi "Selesaikan transaksi senilai Rp …?". | P0 |
| FR-POS-05 | Server: total & harga satuan **dihitung dari DB** (bukan kiriman klien) **[DEVIASI]**; stok divalidasi & dikurangi atomik dengan `lockForUpdate`; galat: "Stok untuk X tidak mencukupi. Tersisa: n, diminta: m". | P0 |
| FR-POS-06 | Inventaris: tabel produk paginasi (10), filter kategori & cari, tambah/ubah/hapus. Field: nama, kategori, harga modal, harga jual (> 0), stok (≥ 0), satuan, status. Produk yang pernah terjual **tidak boleh dihapus** (FK `RESTRICT`) → sarankan `Nonaktif` **[DEVIASI: asli diam-diam gagal]**. | P0 |
| FR-POS-07 | Setiap transaksi & perubahan produk tercatat di log. | P0 |
| FR-POS-08 | Setelah checkout sukses, dialog menawarkan **Cetak Struk** (tab baru) atau **Selesai**. Struk 58mm berisi identitas desa (logo, alamat, WA), kode, tanggal/jam WITA, kasir, konsumen, booking (jika ada), rincian item, total, metode, uang diterima, dan kembalian; auto-print via browser. | P0 |
| FR-POS-09 | Tab **Riwayat Transaksi**: filter tanggal (default hari ini), tabel transaksi (waktu, kode, kasir, konsumen, metode, jumlah item, total), dan tombol **Cetak** untuk struk ulang. | P0 |

### 5.7 Modul Laporan Keuangan

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-RPT-01 | Filter rentang tanggal (default: 7 hari lalu → hari ini). Validasi `akhir ≥ mulai`, maks 366 hari. | P0 |
| FR-RPT-02 | KPI: **Omset Sewa Lapangan**, **Omset POS**, **Total Omset**, **Estimasi Laba Kotor POS**, **Jam Terpakai**, **Okupansi %** (rumus BR-50…BR-54). | P0 |
| FR-RPT-03 | Tabel **Kinerja per Lapangan**: total booking, total jam (boleh desimal), omset, okupansi % (maks 100). | P0 |
| FR-RPT-04 | Tabel **Penjualan POS per Kategori** (Bola/Makanan/Minuman): qty, omset, laba (paginasi 5). | P0 |
| FR-RPT-05 | **Ekspor PDF** resmi (server-side): kop surat (logo, nama, alamat, WA), judul "LAPORAN KEUANGAN & OKUPANSI LAPANGAN", periode & waktu cetak, 4 kotak KPI, tabel (1) kinerja lapangan, (2) rekap POS + baris total, (3) data transaksi booking, kolom tanda tangan "Dibuat Oleh, Petugas Kasir / Admin" & "Mengetahui, Pengelola" dengan kota "Gianyar", footer "Halaman i dari n". Nama file `Laporan_Keuangan_SorgaDesa_{mulai}_{akhir}.pdf`. | P0 |
| FR-RPT-06 | **Ekspor CSV** (UTF-8 BOM, dibuka Excel) dengan bagian: metadata, ringkasan, kinerja lapangan, kategori POS, data booking, data transaksi POS. Memperbaiki bug asli yang membaca kolom `no_wa` (seharusnya `no_hp`) dan kolom "Nominal Bayar/Kembalian" yang tidak ada di DB. | P1 |
| FR-RPT-07 | Kartu tambahan **Terbayar vs Piutang** (Σ `nominal_dibayar` vs sisa) **[P2, opsional]**. | P2 |

### 5.8 Modul Pengaturan Sistem
Sub-menu di sidebar bawah *Pengaturan Sistem*: **Umum · Lapangan · Galeri · Testimoni · Konten Landing · Staf · Log Aktivitas**.

| ID | Kebutuhan | Prio |
|---|---|:-:|
| FR-SET-01 | **Umum**: nama desa/bisnis, no. WA admin (`^62\d{8,}$`), alamat, jam operasional (teks), `jam_buka`, `jam_tutup`; rekening (bank, nomor, atas nama); QRIS (nama merchant, **NMID** [DEVIASI: key baru `qris_nmid`], gambar); logo (maks 1 MB) → juga menjadi favicon dinamis. | P0 |
| FR-SET-02 | **Lapangan**: tambah/ubah/hapus lapangan (kode unik huruf besar, mis. `LAP-005`), nama, harga/jam, harga member, status, keterangan. Hapus ditolak jika punya booking. Panel **Ketersediaan**: setel *Maintenance* dengan `tanggal_tutup_mulai`, `tanggal_tutup_selesai` (opsional), `alasan_tutup` (wajib) + tombol "Aktifkan kembali". Paginasi. | P0 |
| FR-SET-03 | **Staf** (Super Admin): tabel paginasi; tambah staf (nama, username unik, role, sandi sementara); toggle `Aktif/Nonaktif`; toggle `must_change_password`. Sandi sementara **di-generate acak** dan ditampilkan sekali **[DEVIASI: asli memakai `admin123`/`kasir123`]**. `id_user` otomatis `USR-01`, `USR-02`, … (BR-43). | P0 |
| FR-SET-04 | **Galeri**: unggah foto (JPG/PNG/WEBP; maks 5 MB), judul, urutan, status; ubah/hapus. | P1 |
| FR-SET-05 | **Testimoni**: nama, platform (`Facebook`, `Instagram`, `Google Maps`, `X/Twitter`), avatar (unggah/URL), rating 1–5, komentar, urutan, status (`Pending`/`Aktif`/`Nonaktif`). Hanya `Aktif` tampil publik. | P1 |
| FR-SET-06 | **Konten Landing Page**: semua teks section, gambar latar hero (unggah atau URL) dengan pratinjau, tautan Instagram/Facebook/Google Maps, iframe Google Maps. Validasi domain (BR-33/34). | P0 |
| FR-SET-07 | **Log Aktivitas** (Super Admin): 250 entri terbaru, filter pengguna, kategori (`AUTH`, `BOOKING`, `POS`, `SYSTEM`), pencarian teks, 12/halaman. | P0 |

---

## 6. Aturan Bisnis (BR) — Sumber Kebenaran Logika

### 6.1 Waktu, slot & ketersediaan
- **BR-01** Satuan sewa **30 menit**. `jam_mulai` & `jam_selesai` harus kelipatan 30 menit; `jam_selesai > jam_mulai`; durasi minimal 30 menit.
- **BR-02** Jam operasional default **08:00–22:00** (dari `pengaturan.jam_buka`/`jam_tutup`). Jam mulai terawal = `jam_buka`; jam selesai terakhir = `jam_tutup`. Booking tidak boleh melewati batas ini. Booking tidak melewati tengah malam.
- **BR-03** Interval bersifat **setengah terbuka `[mulai, selesai)`**: booking 18:00–19:00 dan 19:00–20:00 pada lapangan sama **tidak bentrok**.
- **BR-04** Dua booking pada `lapangan_id` + `tanggal` yang sama **tidak boleh beririsan** selama salah satunya berstatus selain `Dibatalkan`. Status `Pending`, `Dikonfirmasi`, `Selesai` semuanya memblokir slot.
- **BR-05** Penegakan BR-04 berlapis: (a) kunci baris lapangan `FOR UPDATE` dalam transaksi, (b) pemeriksaan tumpang-tindih, (c) tabel `booking_slot` dengan **unique key** `(lapangan_id, tanggal, jam_slot)` sebagai jaring pengaman level database (pengganti *exclusion constraint* PostgreSQL). Pelanggaran → `SlotConflictException` → pesan "Slot waktu … sudah terisi".
- **BR-06** Saat booking menjadi `Dibatalkan`, baris `booking_slot`-nya **dihapus** (slot kembali tersedia). Booking `Dibatalkan` tidak bisa diaktifkan lagi (buat booking baru).
- **BR-07** Lapangan **tertutup** pada tanggal *D* bila `status = Non-Aktif`, atau `status = Maintenance` **dan** (`tanggal_tutup_mulai` kosong atau *D ≥ mulai*) **dan** (`tanggal_tutup_selesai` kosong atau *D ≤ selesai*). Booking pada lapangan tertutup ditolak. **[DEVIASI: asli grid menganggap Maintenance tertutup selamanya, sedangkan generator memakai rentang tanggal; aturan ini menyatukan keduanya.]**
- **BR-08** Tanggal booking publik tidak boleh lampau; bila hari ini, `jam_mulai` tidak boleh sudah lewat. Batas pemesanan ke depan: `BOOKING_MAX_DAYS_AHEAD` (default 90) **[opsional, anti-abuse]**.
- **BR-09** Slot lampau di grid tidak bisa diklik (tanggal < hari ini, atau tanggal = hari ini dan jam slot < jam sekarang, zona WITA).

### 6.2 Harga & status awal
- **BR-10** `total_harga` **selalu dihitung server**: `durasi_jam × tarif`. Tarif = `harga_per_jam` untuk sumber `Landing Page` & `Admin`; `harga_member` (fallback `harga_per_jam` bila null) untuk sumber `Terjadwal`. Nilai `total_harga` kiriman klien diabaikan.
- **BR-11** Booking dari **Landing Page** dipaksa: `status_booking = Pending`, `status_pembayaran = Belum Bayar`, `nominal_dibayar = 0`, `dibuat_oleh = 'Landing Page'`.
- **BR-12** Booking **Admin** (walk-in): `status_booking = Dikonfirmasi`; `dibuat_oleh` = nama staf. Booking **Terjadwal**: `Dikonfirmasi`, `Belum Bayar`, `dibuat_oleh = 'Sistem Trigger'` (atau nama staf yang menekan tombol generate).
- **BR-13** Pembayaran dicatat sebagai ledger `booking_pembayaran` (metode `Tunai`/`QRIS`/`Transfer`). `nominal_dibayar` = Σ pembayaran dan `status_pembayaran` diturunkan: `Belum Bayar` (Σ = 0), `DP` (0 < Σ < total), `Lunas` (Σ ≥ total). `nominal_dibayar ≤ total_harga` selalu; kelebihan bayar dan pembayaran pada booking `Dibatalkan` ditolak.
- **BR-14** Transisi status booking: `Pending → Dikonfirmasi | Dibatalkan`; `Dikonfirmasi → Selesai | Dibatalkan`; `Selesai` & `Dibatalkan` **terminal**. Perubahan pembayaran tidak otomatis mengubah status booking (dan sebaliknya).
- **BR-15** Setiap booking baru (apa pun sumbernya) otomatis tercatat di log: aksi "Booking Baru", detail "Booking {kode} diajukan ({sumber})" (padanan `trigger_log_new_booking`).

### 6.3 Kode booking
- **BR-16** `kode_booking` unik. Format: Landing Page `BK-YYYYMMDD-` + 8 karakter acak A–Z0–9 (dari UUID/`Str::random`); Admin `BK-YYYYMMDD-` + 4 karakter acak (dibuat ulang bila tabrakan); Terjadwal `BK-YYYYMMDD-` + 8 karakter acak, dengan **idempotensi lewat unique `(booking_terjadwal_id, tanggal)`** **[DEVIASI: asli memakai potongan UUID jadwal yang berpotensi bentrok antar-jadwal]**. `YYYYMMDD` = tanggal **main**.

### 6.4 Jadwal rutin & generator
- **BR-20** Generator memproses `d = 0 … N-1` hari dari **hari ini** (N ∈ {7, 30, 90}; command harian memakai 7).
- **BR-21** Sebuah jadwal berlaku pada tanggal *D* bila `status = Aktif`, nama hari *D* ∈ `hari` (atau `hari = 'Setiap Hari'`), `tanggal_mulai_periode ≤ D`, dan (`tanggal_akhir_periode` kosong atau `≥ D`). Nama hari: Minggu, Senin, Selasa, Rabu, Kamis, Jumat, Sabtu (ISO: 1=Senin … 7=Minggu).
- **BR-22** Untuk tiap kecocokan, **lewati & hitung sebagai "dilewati"** bila: (a) lapangan tertutup menurut BR-07 (catat log "Skip Operasional"), (b) bentrok dengan booking non-batal (catat log "Peringatan Bentrok Rutin"), (c) booking untuk `(jadwal, tanggal)` itu sudah ada (idempoten; tidak dihitung dilewati).
- **BR-23** Booking hasil generate: `nama_pemesan = member.nama`, `no_hp = member.no_hp` (atau `'-'`), `sumber = Terjadwal`, `status = Dikonfirmasi`, `Belum Bayar`, `total = durasi × harga_member`, `catatan = "Jadwal Rutin Member (SCH-…)"`, `member_id`, `booking_terjadwal_id`.
- **BR-24** Ringkasan keluaran: `"Berhasil men-generate {X} slot booking baru untuk {N} hari ke depan. (Dilewati karena bentrok/tutup: {Y})"`. Seluruh proses per-booking berada di transaksi tersendiri sehingga satu kegagalan tidak menggagalkan batch.
- **BR-25** Menghapus jadwal **tidak** menghapus booking yang sudah dihasilkan; menonaktifkan jadwal menghentikan generate berikutnya saja.

### 6.5 Pembatalan otomatis
- **BR-26** Command `bookings:expire-pending` (tiap 30 menit) membatalkan booking dengan `status = Pending` **dan** `status_pembayaran = Belum Bayar` **dan** `sumber = Landing Page` **dan** (`created_at < now − 2 jam` **atau** `tanggal < hari ini`). Menambahkan catatan `" [Otomatis Dibatalkan: Batas Waktu Pembayaran Habis]"`, menghapus slot-nya, dan mencatat log "Pembersihan Booking Expired" bila jumlah > 0. Admin yang sudah menyetel `DP`/`Lunas` atau `Dikonfirmasi` tidak terkena.

### 6.6 WhatsApp
- **BR-30** Link konfirmasi: `https://wa.me/{nomor_wa_admin}?text={urlencode(pesan)}`. Pesan:
  ```
  Halo Admin Sorga Desa Belega, saya ingin mengonfirmasi pemesanan lapangan sorga desa belega

  *Detail Pemesanan:*
  - ID Booking: {kode}
  - Nama: {nama}
  - Lapangan: {nama_lapangan}
  - Tanggal: {YYYY-MM-DD}
  - Jam: {HH:MM} - {HH:MM}
  - Total Biaya: Rp {1.234.567}

  Berikut saya lampirkan bukti transfer pembayarannya.
  ```
- **BR-31** `nomor_wa_admin` selalu dinormalisasi ke digit saja dan harus diawali `62`.

### 6.7 Validasi & sanitasi input publik
- **BR-32** Nama: hapus karakter `< > ' " \``, trim, 2–100 karakter. No. HP: pertahankan hanya `[0-9+]`, 9–15 karakter (`^[0-9+]{9,15}$`). Catatan: sanitasi sama, maks 500 karakter. Keluaran selalu di-escape Blade.
- **BR-33** `google_maps_iframe` hanya diterima bila: dapat berupa kode `<iframe src="…">` (ekstrak `src`), `https`, host `google.com`/`*.google.com`/`*.google.co.id`, path memuat `/maps/embed`. Selain itu gunakan URL peta bawaan.
- **BR-34** Tautan sosial wajib `http(s)` dan host harus termasuk daftar putih: Instagram `instagram.com`; Facebook `facebook.com`; Google Maps `google.com`, `maps.google.com`, `goo.gl` (dan subdomain). Selain itu gunakan URL bawaan. Tautan eksternal memakai `rel="noopener noreferrer"`.
- **BR-35** Anti-spam publik: maks **5 booking / menit / IP** (throttle) dan jeda **15 detik** per sesi/browser antar-booking (server menegakkan, klien menampilkan hitung mundur).

### 6.8 Keamanan akun & staf
- **BR-40** Kebijakan sandi: ≥ 8 karakter, ≥ 1 huruf besar, ≥ 1 angka (berlaku untuk ganti sandi dan sandi staf yang dibuat manual).
- **BR-41** Hanya **Super Admin** yang boleh mengubah `role` atau `status` akun (padanan trigger `protect_profile_role`). Staf **tidak** boleh mengubah role/status dirinya sendiri; Super Admin tidak boleh menonaktifkan/menurunkan **dirinya sendiri** bila ia satu-satunya Super Admin aktif.
- **BR-42** Hanya Super Admin yang boleh membuat akun `Super Admin`. Username unik (case-insensitive), `[a-z0-9._-]`, 3–50 karakter.
- **BR-43** `kode_user` otomatis `USR-` + nomor berurutan 2 digit (`MAX(nomor)+1`, **bukan** `COUNT+1` agar tidak bentrok setelah penghapusan).
- **BR-44** Akun baru: `must_change_password = true`, `status = Aktif`.

### 6.9 POS & stok
- **BR-45** Checkout dalam satu transaksi DB: kunci baris produk (urut menurut `id` untuk mencegah deadlock) → cek `status = Aktif` & `stok ≥ qty` → kurangi stok → simpan item dengan **snapshot** `harga_satuan` & `harga_modal_satuan` → hitung `total_belanja = Σ harga_satuan × qty` → simpan header. Gagal di satu item = seluruh transaksi dibatalkan.
- **BR-46** Stok tidak pernah negatif. `qty ≥ 1`. Satu produk hanya boleh muncul sekali per keranjang (gabungkan qty).
- **BR-47** `id_booking` pada transaksi (opsional) harus merujuk booking yang ada dan bukan `Dibatalkan`.
- **BR-48** Stok menipis = produk `Aktif` dengan `stok < 10` (ambang dapat disetel `LOW_STOCK_THRESHOLD`).

### 6.10 Laporan
- **BR-50** Omset sewa = Σ `total_harga` booking **non-batal** dengan `tanggal` dalam rentang (berdasarkan **tanggal main**, bukan tanggal dibuat). Jam terpakai = Σ durasi (jam desimal).
- **BR-51** Hari dalam rentang `T = (akhir − mulai) + 1`. Kapasitas per lapangan = `T × jam_operasional_per_hari` (default 14).
- **BR-52** Okupansi per lapangan = `min(100, round(jam_lapangan ÷ kapasitas × 100))`. Okupansi keseluruhan = `min(100, round(Σ jam ÷ (jumlah lapangan Aktif × kapasitas) × 100))`. Daftar kinerja memuat semua lapangan.
- **BR-53** Omset POS = Σ `total_belanja` transaksi berdasarkan **tanggal transaksi** (zona WITA) dalam rentang. Laba kotor = Σ `(harga_satuan − harga_modal_satuan) × qty`. Untuk data lama tanpa snapshot: pakai `produk.harga_modal`, bila tak ada pakai `harga × 0,7` (fallback asli).
- **BR-54** Rekap kategori selalu menampilkan tiga baris tetap: Bola, Makanan, Minuman.
- **BR-55** Total omset gabungan = omset sewa + omset POS.

### 6.11 Berkas & media
- **BR-60** Unggahan gambar: ekstensi & MIME `jpg, jpeg, png, webp` (maks **5 MB**; logo **1 MB**). **SVG** hanya diperbolehkan untuk logo bila disanitasi (mis. `enshrined/svg-sanitize`) **[DEVIASI: asli mengizinkan SVG tanpa sanitasi]**. Nama berkas diacak; folder `branding/`, `gallery/`, `avatars/`, `hero/`, `qris/`.
- **BR-61** Pengunggah harus staf login; berkas dilayani publik via `storage:link`.

### 6.12 Log aktivitas
- **BR-70** Setiap aksi penting menulis baris log: `user_nama`, `aksi`, `detail`, `kategori`, `user_id`, `ip_address`. Hanya Admin+ yang bisa **membaca** (UI Super Admin). Publik tidak bisa menulis log langsung (log publik dihasilkan server).
- **BR-71** Kategori: `AUTH` (login, ganti sandi), `BOOKING` (booking, jadwal, member), `POS` (transaksi, produk), `PENGATURAN` (pengaturan, staf, lapangan, konten), `SYSTEM` (job otomatis). **[DEVIASI: asli menebak kategori dari substring aksi.]**

---

## 7. Kebutuhan Non-Fungsional (NFR)

### 7.1 Keamanan
| ID | Kebutuhan |
|---|---|
| NFR-SEC-01 | CSRF aktif di semua form/AJAX; sesi `HttpOnly`, `SameSite=Lax`, `Secure` di produksi. |
| NFR-SEC-02 | Semua query lewat Eloquent/Query Builder berparameter; tanpa interpolasi string ke SQL. |
| NFR-SEC-03 | Mass-assignment dikontrol (`$fillable` eksplisit). Field sensitif (`role`, `status`, `total_harga`, `status_booking` untuk publik) **tidak pernah** diisi dari request publik. |
| NFR-SEC-04 | Header keamanan di semua respons: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, plus HSTS di produksi dan CSP dasar. |
| NFR-SEC-05 | Tidak ada kredensial/sandi bawaan di kode. Seeder Super Admin membaca `SEED_ADMIN_USERNAME`/`SEED_ADMIN_PASSWORD` dari `.env` (gagal bila kosong di produksi). |
| NFR-SEC-06 | Rate limit: login (BR/FR-AUTH-02), booking publik (BR-35), endpoint jadwal publik 60/menit/IP. |
| NFR-SEC-07 | `APP_DEBUG=false` di produksi; `.env` di luar *document root*. |
| NFR-SEC-08 | Setiap otorisasi ditegakkan di **server** (Policy/Gate), bukan hanya dengan menyembunyikan menu. |

### 7.2 Performa & skalabilitas
- Beban nyata kecil (1 lokasi, ≤ 10 lapangan). Target: halaman landing < 1,5 dtk (server cache), endpoint jadwal < 150 ms.
- Index sesuai `ERD.md` (padanan migration 07). `pengaturan` di-*cache* (`Cache::rememberForever`, di-flush saat disimpan).
- Hindari N+1: `with('lapangan')`, `withCount`, agregasi di SQL untuk laporan.

### 7.3 Keandalan & integritas
- Operasi multi-tabel selalu dalam `DB::transaction` (dengan retry untuk deadlock).
- Semua tanggal/jam memakai zona `Asia/Makassar`; MySQL `time_zone = '+08:00'` pada koneksi.
- Backup harian `mysqldump` (lihat `DEPLOYMENT.md`).

### 7.4 UX & visual
**Palet** (token Tailwind `@theme`): `court-green #1B4A3F`, `rattan-gold #B98B4E`, `shuttle-cream #F7F4EC`, `chalk-line #F1EDE0`, `net-charcoal #22261F`, `smash-lime #C9DB4A`; status: `success #C9DB4A`, `pending #E8A33D`, `danger #C1543A`, `inactive #B9B6A8`.
**Tipografi**: *Fraunces* (judul/serif), *Plus Jakarta Sans* (UI), *IBM Plex Mono* (angka, grid, kode).
**Gaya**: glassmorphism hangat bernuansa bulu tangkis Bali, kartu `GlassCard`, bottom-sheet di mobile, bottom tab bar + FAB, notifikasi dialog (SweetAlert2) untuk konfirmasi & hasil. Semua tabel responsif (scroll horizontal), paginasi seragam.

### 7.5 SEO
Meta lengkap, OG/Twitter, JSON-LD dinamis, `sitemap.xml`, `robots.txt`, canonical, `lang="id"`. **Verifikasi koordinat**: JSON-LD asli memakai `-8.509744, 115.309001` sedangkan embed peta menunjuk `-8.5571817, 115.3106892` — sumber koordinat harus dikonfirmasi pengelola dan disimpan di `pengaturan` (`geo_lat`, `geo_lng`).

### 7.6 Kompatibilitas
Browser modern (2 versi terakhir Chrome/Safari/Firefox/Edge). Target utama: HP Android/iOS. Hosting: PHP ≥ 8.3 dengan ekstensi `pdo_mysql, mbstring, gd/imagick, intl, fileinfo, zip`.

### 7.7 Observabilitas
`storage/logs` harian; log aktivitas bisnis di DB; (opsional) Sentry/Flare.

---

## 8. Penjadwalan (Scheduler)

| Command | Jadwal | Padanan asli |
|---|---|---|
| `bookings:expire-pending` | `everyThirtyMinutes()` | `auto_cancel_expired_pending_bookings()` + pg_cron `*/30 * * * *` |
| `schedules:generate --days=7` | `dailyAt('00:10')` | `generate_booking_mingguan()` |
| *(dihapus)* | — | `keep_alive_ping()` / GitHub Action (tidak relevan di MySQL) |

Cron server: `* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1`.

---

## 9. Pengaturan Dinamis (`pengaturan` key–value)

Kunci yang dipakai (nilai awal dari `mockData.js`):

`nama_desa`, `alamat`, `nomor_wa_admin`, `jam_operasional`, `jam_buka`, `jam_tutup`, `logo_url`, `nama_bank`, `nomor_rekening`, `atas_nama_rekening`, `qris_image_url`, `qris_merchant_name`, **`qris_nmid`** *(baru)*, `hero_badge`, `hero_title`, `hero_sub_badge`, `hero_sub_title`, `hero_desc`, `hero_bg_image`, `court_badge`, `court_title`, `schedule_badge`, `schedule_title`, `gallery_badge`, `gallery_title`, `testimonial_badge`, `testimonial_title`, `contact_badge`, `contact_title`, `contact_desc`, `sosmed_instagram`, `sosmed_facebook`, `sosmed_google_maps`, `google_maps_iframe`, **`geo_lat`**, **`geo_lng`** *(baru)*.

Seluruh nilai bersifat **publik** (dirancang tampil di landing); tidak boleh menyimpan rahasia di tabel ini.

---

## 10. Data Awal (Seeder)

| Seeder | Isi | Lingkungan |
|---|---|---|
| `PengaturanSeeder` | Semua kunci Bagian 9 dengan nilai default asli | semua |
| `SuperAdminSeeder` | 1 akun Super Admin dari `.env`, `must_change_password = true` | semua |
| `LapanganSeeder` | LAP-001…003 `Aktif` (Rp 50.000 / member Rp 45.000), LAP-004 `Maintenance` ("perbaikan lampu LED") | local/staging |
| `ProdukSeeder` | Kok Yonex Mavis 350 (Bola, 15.000/12.000, stok 50), Pocari Sweat 500ml (Minuman, 8.000/6.000, 30), Aqua 600ml (Minuman, 4.000/2.000, 100), Snack Kacang Bali (Makanan, 10.000/7.500, 25) | local/staging |
| `GaleriSeeder`, `TestimoniSeeder` | 4 foto & 3 testimoni contoh | local/staging |
| `DemoSeeder` | Kasir demo, 1 jadwal member, beberapa booking hari ini | local only |

---

## 11. Migrasi Data dari Supabase (jika ada data produksi)

1. Ekspor tiap tabel Supabase ke CSV (SQL Editor / `pg_dump --data-only --inserts` / dashboard).
2. Jalankan `php artisan sorga:import-supabase {folder}` (opsional, lihat `MIGRATION_MAP.md` §6): memetakan **UUID → bigint**, menyimpan ID lama ke kolom `kode_*`, mempertahankan `created_at`.
3. **Pengguna**: sandi `auth.users` tidak diimpor; semua staf diset `must_change_password = true` dengan sandi sementara acak (atau, opsional, salin hash bcrypt `$2a$…` → `$2y$…` dan uji di staging).
4. Bangun ulang `booking_slot` dari booking non-batal (`php artisan sorga:rebuild-slots`); laporkan konflik bila ada (data lama mungkin melanggar BR-04).
5. Berkas Storage: unduh bucket `assets` → salin ke `storage/app/public`, ubah URL di `pengaturan`, `galeri`, `testimoni`.
6. Rekonsiliasi: bandingkan jumlah baris & Σ `total_harga`/`total_belanja` per bulan antara Supabase dan MySQL.

---

## 12. Deployment (ringkas — detail di `DEPLOYMENT.md`)
- **Opsi A (cPanel/shared)**: aplikasi di luar `public_html`, hanya isi `public/` di *document root* domain; `.htaccess` memaksa HTTPS; cron `schedule:run`; build aset di lokal (`npm run build`) lalu unggah `public/build`.
- **Opsi B (VPS)**: Nginx + PHP-FPM + MySQL, Supervisor tidak wajib (tanpa queue), certbot.
- Tanpa queue worker pada v1 (PDF dibuat sinkron).

---

## 13. Kriteria Penerimaan & Metrik

### 13.1 Definition of Done fitur
1. Perilaku sesuai FR/BR terkait.
2. Test otomatis lulus (lihat `TESTING.md`), termasuk uji paralel double-booking.
3. Otorisasi diuji untuk setiap peran.
4. Tidak ada query N+1 pada halaman daftar (cek Debugbar/`preventLazyLoading`).
5. Pint (PSR-12) & analisis statis (Larastan level ≥ 6) bersih.
6. Log aktivitas tercatat untuk aksi yang dipersyaratkan.

### 13.2 Uji penerimaan utama (UAT)
| # | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Dua pelanggan memesan slot yang sama bersamaan | Tepat satu sukses, satu mendapat pesan bentrok |
| 2 | Pelanggan mengirim `total_harga=1` lewat devtools | Server menyimpan harga yang dihitung ulang |
| 3 | Booking Pending Landing Page > 2 jam | Otomatis `Dibatalkan`, slot kembali kosong |
| 4 | Kasir membuka `/admin/reports` & `/admin/settings` | 403 |
| 5 | Kasir menjual 3 produk, salah satunya stok kurang | Seluruh transaksi gagal, stok tidak berubah |
| 6 | Generate 30 hari untuk jadwal "Senin 18:00–20:00" | Tepat jumlah Senin dalam 30 hari; jalankan lagi → 0 baru |
| 7 | 5× salah sandi | Terkunci 60 detik |
| 8 | Ekspor PDF/CSV rentang tertentu | Angka sama dengan KPI di layar |
| 9 | Lapangan di-*Maintenance* 10–12 Des | Grid "Tutup" hanya pada 10–12 Des; booking ditolak pada tanggal itu |

### 13.3 Metrik keberhasilan
Paritas fungsional 100% pada daftar FR P0; 0 double-booking pada uji beban 50 request paralel; waktu muat jadwal < 150 ms; 0 kerentanan kritis pada audit checklist `Agent.md`.

---

## 14. Risiko, Asumsi & Keputusan Terbuka

| # | Risiko / pertanyaan | Asumsi default yang dipakai |
|---|---|---|
| R1 | MySQL tidak punya *exclusion constraint* | Dilengkapi `booking_slot` unique + kunci baris lapangan |
| R2 | Shared hosting bisa MariaDB, bukan MySQL 8 | Skema kompatibel MySQL 8 ≥ 8.0.16 / MariaDB ≥ 10.6 (kolom `VARCHAR` + `CHECK`, tanpa fitur khusus MySQL) |
| R3 | Hosting tanpa SSH/cron per-menit | Pakai cron cPanel tiap menit; bila hanya tiap 5 menit tetap aman (job 30-menit) |
| R4 | Data produksi lama melanggar BR-04 | `sorga:rebuild-slots` melaporkan konflik untuk diselesaikan manual |
| Q1 | Apakah Kasir perlu akses laporan? | **Tidak** (Bagian 3.1) |
| Q2 | Apakah Admin boleh membuat staf? | **Tidak**, Super Admin saja |
| Q3 | Perlu batas hari pemesanan ke depan? | Default 90 hari, dapat dimatikan |
| Q4 | Perlu "DP" dengan nominal? | Ya, dengan input nominal |
| Q5 | Koordinat resmi lokasi? | Konfirmasi pengelola (BR §7.5) |
| Q6 | SVG untuk logo? | Boleh, dengan sanitasi |

---

## 15. Roadmap Pasca-Konversi
1. Notifikasi WhatsApp otomatis ke pelanggan saat booking dikonfirmasi / integrasi WA Cloud API *(notifikasi ke admin saat booking masuk via Fonnte API sudah tersedia di `WhatsAppService`)*.
2. Unggah **bukti transfer** oleh pelanggan + verifikasi di dashboard.
3. Payment gateway QRIS dinamis (Midtrans/Xendit) → konfirmasi otomatis.
4. Halaman "Cek Booking Saya" berbasis kode + no. HP.
5. Harga dinamis (jam sibuk/akhir pekan) dan diskon member.
6. Pembayaran bertahap/pelunasan sisa untuk DP; laporan piutang.
7. Dashboard grafik tren (Chart.js) dan ekspor XLSX asli.

---

## Lampiran A — Pemetaan Cepat Tabel Asli → Baru

| Asli (PostgreSQL) | Baru (MySQL) | Perubahan kunci |
|---|---|---|
| `lapangan.id_lapangan VARCHAR PK` | `lapangan.id BIGINT PK` + `kode_lapangan UNIQUE` | PK numerik |
| `member.id_member UUID` | `member.id BIGINT` | UUID → bigint |
| `booking.id_booking VARCHAR PK` | `booking.id BIGINT` + `kode_booking UNIQUE` | kode jadi kolom biasa |
| `booking.id_member VARCHAR(50)` (tanpa FK) | `booking.member_id` FK nullable | relasi benar |
| *(tidak ada)* | `booking.booking_terjadwal_id`, `booking_slot` | idempotensi & anti-bentrok |
| `booking_terjadwal.id_jadwal_tetap UUID` | `booking_terjadwal.id BIGINT` | — |
| `produk.id_produk UUID` | `produk.id` + `kode_produk` | — |
| `transaksi_pos.kasir VARCHAR` | `user_id` FK + `kasir_nama` | snapshot nama |
| `transaksi_pos_item` | + `harga_modal_satuan` | laba akurat |
| `profiles` + `auth.users` | `users` | gabung, login by username |
| `log_aktivitas` | + `kategori`, `user_id`, `ip_address` | kategori eksplisit |
| view `public_jadwal_lapangan` | endpoint `/api/jadwal` | tanpa PII |
| storage bucket `assets` | disk `public` | — |

## Lampiran B — Daftar Deviasi & Temuan dari Sistem Asli

| # | Temuan di sistem asli | Keputusan di Laravel |
|---|---|---|
| B1 | DDL `booking_terjadwal` tidak punya `nama_member`/`no_hp`, tetapi UI mengirimnya; member ditulis ke `localStorage` | Gunakan tabel `member` sungguhan (`firstOrCreate` by no. HP) |
| B2 | `booking.id_member VARCHAR(50)` tanpa FK vs `member.id_member UUID` | FK bigint nullable |
| B3 | Trigger harga hanya `BEFORE INSERT` → edit booking tidak menghitung ulang harga di server | Hitung ulang di setiap update lapangan/jam |
| B4 | POS memercayai `harga` dari klien | Harga & total dari DB |
| B5 | Laba memakai `harga_modal` produk **saat ini** | Snapshot `harga_modal_satuan` per item |
| B6 | Hapus produk berelasi gagal diam-diam (error ditelan) | Blok + saran Nonaktif |
| B7 | Sandi default `admin123` / `kasir123` di kode | Sandi acak sekali tampil; seeder dari `.env` |
| B8 | RPC `create_staff_user` mengizinkan Admin, RLS `profiles` hanya Super Admin | Super Admin saja |
| B9 | Kasir bisa membaca semua tabel (RLS) & melihat laporan laba | Laporan Admin+ |
| B10 | `id_user` = `COUNT(*)+1` (bisa bentrok) | `MAX+1` |
| B11 | Dua format ID booking terjadwal (8 vs 4 karakter UUID), berpotensi tabrakan | Kode acak + unique `(jadwal, tanggal)` |
| B12 | Grid: Maintenance = tutup selamanya; generator: pakai rentang tanggal | BR-07 menyatukan |
| B13 | Grid memakai jam 08:00–22:00 hardcode padahal ada `jam_buka/jam_tutup` | Dibaca dari `pengaturan` |
| B14 | CSV memakai `b.no_wa` (tidak ada) & kolom POS "Nominal Bayar/Kembalian" yang tidak tersimpan | Diperbaiki / dibuang |
| B15 | Platform testimoni: DDL `Google Maps`, UI `Google` | Standar `Google Maps` |
| B16 | NMID QRIS diturunkan dari angka di nama merchant, dengan fallback `ID1029384756` | Kunci `qris_nmid` terpisah; sembunyikan bila kosong |
| B17 | `view public_jadwal_lapangan` mengekspos `id_booking` ke publik | Endpoint publik tidak memuat kode booking |
| B18 | Log kategori ditebak dari substring aksi | Kolom `kategori` |
| B19 | Ganti sandi tanpa sandi lama | Wajib sandi lama |
| B20 | SVG dapat diunggah tanpa sanitasi | Sanitasi atau larang |
| B21 | JSON-LD: koordinat berbeda dengan embed peta; `priceRange` & telepon hardcode | Dinamis dari `pengaturan`/`lapangan`; koordinat dikonfirmasi |
| B22 | Cooldown 15 dtk & validasi bentrok publik hanya di klien | Ditegakkan server (BR-35, BR-05) |
| B23 | Status `DP` ada di enum tetapi UI selalu menyetel nominal 0 | Input nominal DP (FR-BKG-04) |
| B24 | RLS `testimoni` mengizinkan insert publik `Pending` tetapi tidak ada UI di landing | Tidak diimplementasi v1 (opsional) |
