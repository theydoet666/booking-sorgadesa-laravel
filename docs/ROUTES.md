# ROUTES.md — Rute, Peran, dan Kontrak Endpoint

Legenda peran: **T** Tamu · **K** Kasir · **A** Admin · **S** Super Admin. `A+` = Admin dan Super Admin. `Staf` = K, A, S.
Semua rute tulis (`POST/PUT/PATCH/DELETE`) memakai CSRF. Kode galat: `401` belum login, `403` tidak berhak, `409` bentrok, `422` validasi, `429` throttle.

---

## 1. Publik

| Metode | URL | Nama rute | Peran | Keterangan |
|---|---|---|---|---|
| GET | `/` | `landing` | T | Landing page (SSR) |
| GET | `/api/jadwal` | `api.jadwal` | T | Jadwal publik tanpa PII. Throttle 60/menit/IP |
| POST | `/booking` | `booking.store` | T | Ajukan booking. Throttle 5/menit/IP + jeda 15 dtk/sesi |
| GET | `/struk-booking/{booking}` | `booking.struk` | T | **Voucher bukti booking** (bukan struk thermal 58mm) dengan QR identitas booking + tombol Simpan PNG/Cetak; wajib **signed URL** (7 hari). Tanpa signature → `403` |
| GET | `/struk-pembayaran/{pembayaran}` | `booking.pembayaran.struk` | T | Kuitansi pembayaran 58mm, wajib **signed URL** (7 hari). Tanpa signature → `403` |
| GET | `/sitemap.xml` | `sitemap` | T | Sitemap |
| GET | `/robots.txt` | — | T | Statis di `public/` |

### 1.1 `GET /api/jadwal?tanggal=YYYY-MM-DD`
`tanggal` opsional (default hari ini WITA). Format salah → `422`.
```json
{
  "tanggal": "2026-12-10",
  "jam_buka": "08:00",
  "jam_tutup": "22:00",
  "lapangan": [
    {"id": 1, "kode": "LAP-001", "nama": "Lapangan 1", "status": "Aktif", "harga_per_jam": 50000}
  ],
  "tutup": [4],
  "booking": [
    {"lapangan_id": 1, "jam_mulai": "18:00", "jam_selesai": "19:30", "status_booking": "Pending"}
  ]
}
```
Aturan: tidak ada `nama_pemesan`, `no_hp`, `kode_booking`, `catatan`. Hanya `status_booking` ∈ {Pending, Dikonfirmasi, Selesai}. Lapangan `Non-Aktif` tidak disertakan. `tutup` berisi id lapangan yang tertutup pada tanggal itu (BR-07).

### 1.2 `POST /booking` (JSON)
Request:
```json
{
  "lapangan_id": 1,
  "tanggal": "2026-12-10",
  "jam_mulai": "18:00",
  "jam_selesai": "19:30",
  "nama_pemesan": "I Wayan Budi",
  "no_hp": "081234567890",
  "catatan": "Sewa raket 2"
}
```
Field lain (mis. `total_harga`, `status_*`, `sumber_booking`, `nominal_dibayar`) **diabaikan**.

| Kode | Kondisi | Body |
|---|---|---|
| 201 | Sukses | `{"kode_booking":"BK-20261210-9F3A1C2D","lapangan":"Lapangan 1","tanggal":"2026-12-10","jam_mulai":"18:00","jam_selesai":"19:30","total_harga":75000,"status_booking":"Pending","wa_link":"https://wa.me/62...?text=...","struk_url":"https://…/struk-booking/1?signature=…"}` |

`struk_url` adalah **signed URL** berlaku 7 hari untuk membuka bukti booking tanpa login.
| 409 | Slot terisi | `{"message":"Slot waktu pada lapangan yang Anda pilih sudah terisi. Silakan pilih jam atau lapangan lain."}` |
| 422 | Validasi / lapangan tertutup | `{"message":"...","errors":{"field":["..."]}}` |
| 429 | Throttle / jeda 15 dtk | `{"message":"Sistem mendeteksi pengajuan beruntun. Harap tunggu N detik ..."}` + header `Retry-After` |

Validasi: `lapangan_id` ada & status bukan Non-Aktif; `tanggal` ≥ hari ini (dan ≤ hari ini + `BOOKING_MAX_DAYS_AHEAD`); `jam_*` format `HH:MM`, kelipatan 30, dalam jam operasional, selesai > mulai; jam mulai belum lewat bila hari ini; nama 2–100 (setelah sanitasi); `no_hp` `^[0-9+]{9,15}$`; `catatan` ≤ 500.

---

## 2. Autentikasi

| Metode | URL | Nama rute | Peran | Keterangan |
|---|---|---|---|---|
| GET | `/login` | `login` | T | Form login |
| POST | `/login` | `login.attempt` | T | Throttle 5 gagal / 60 dtk per username+IP |
| POST | `/logout` | `logout` | Staf | |
| POST | `/admin/password` | `password.update` | Staf | Body: `password_lama`, `password`, `password_confirmation` |

Pesan login: kredensial salah → "Username atau kata sandi salah. (Sisa N percobaan)"; Nonaktif → "Akun Anda dinonaktifkan. Silakan hubungi Super Admin."; terkunci → "Terlalu banyak percobaan login gagal. Coba lagi dalam N detik."

---

## 3. Dashboard (`/admin`, middleware `auth`, `EnsureActiveStaff`)

### 3.1 Ringkasan
| Metode | URL | Peran |
|---|---|---|
| GET | `/admin` | Staf |

### 3.2 Booking
| Metode | URL | Nama | Peran | Keterangan |
|---|---|---|---|---|
| GET | `/admin/bookings` | `admin.bookings.index` | Staf | Query: `q`, `status`, `pembayaran`, `tanggal`, `urut` (`terbaru`,`terlama`,`tanggal_asc`,`tanggal_desc`,`nama_asc`,`biaya_desc`), `per_page` (5/10), `page` |
| POST | `/admin/bookings` | `admin.bookings.store` | Staf | Walk-in (sumber Admin) |
| GET | `/admin/bookings/scan` | `admin.bookings.scan` | Staf | Halaman scan QR voucher bukti booking (kamera + input kode manual) |
| GET | `/admin/bookings/scan/lookup` | `admin.bookings.scan.lookup` | Staf | JSON lookup booking by `?code=` (`kode_booking`, case-insensitive) |
| PUT | `/admin/bookings/{booking}` | `admin.bookings.update` | Staf | Ubah data (BR-14, FR-BKG-06) |
| PATCH | `/admin/bookings/{booking}/status` | `admin.bookings.status` | Staf | `{status: Dikonfirmasi|Selesai|Dibatalkan}` |
| PATCH | `/admin/bookings/{booking}/pembayaran` | `admin.bookings.payment` | Staf | `{status_pembayaran, nominal_dibayar?}` (dipertahankan; menulis ke ledger) |
| POST | `/admin/bookings/{booking}/pembayaran/catat` | `admin.bookings.payment.record` | Staf | Catat satu pembayaran: `{nominal, metode_bayar, catatan?, aksi?}` (`aksi` = `simpan`\|`simpan_cetak`) |
| GET | `/admin/bookings/{booking}/struk` | `admin.bookings.struk` | Staf | Bukti booking 58mm (auto-print), bisa dicetak ulang |
| GET | `/admin/bookings/pembayaran/{pembayaran}/struk` | `admin.bookings.pembayaran.struk` | Staf | Kuitansi pembayaran 58mm |

Tidak ada `DELETE`. Transisi ilegal → `422` "Perubahan status tidak diizinkan".

**Ledger pembayaran**: setiap pembayaran DP/pelunasan disimpan sebagai baris `booking_pembayaran`. `booking.nominal_dibayar` = Σ pembayaran, `booking.status_pembayaran` diturunkan otomatis (`Belum Bayar`/`DP`/`Lunas`). Nominal > sisa tagihan atau pembayaran pada booking `Dibatalkan` → `422`.

### 3.3 Jadwal Rutin
| Metode | URL | Nama | Peran |
|---|---|---|---|
| GET | `/admin/schedules` | `admin.schedules.index` | Staf (K hanya baca) |
| POST | `/admin/schedules` | `admin.schedules.store` | A+ |
| PUT | `/admin/schedules/{jadwal}` | `admin.schedules.update` | A+ |
| PATCH | `/admin/schedules/{jadwal}/toggle` | `admin.schedules.toggle` | A+ |
| DELETE | `/admin/schedules/{jadwal}` | `admin.schedules.destroy` | A+ |
| POST | `/admin/schedules/generate` | `admin.schedules.generate` | A+ |

`POST generate` body: `{"days": 7|30|90, "jadwal_ids": [1,2]}` → `200 {"dibuat":12,"dilewati":1,"pesan":"Berhasil men-generate 12 slot booking baru untuk 30 hari ke depan. (Dilewati karena bentrok/tutup: 1)"}`.

### 3.4 POS
| Metode | URL | Nama | Peran | Keterangan |
|---|---|---|---|---|
| GET | `/admin/pos` | `admin.pos.index` | Staf | Sub-tab Kasir & Riwayat; `?tab=inventaris` hanya A+ |
| POST | `/admin/pos/checkout` | `admin.pos.checkout` | Staf | JSON |
| GET | `/admin/pos/struk/{transaksi}` | `admin.pos.struk` | Staf | Halaman struk 58mm (auto-print), bisa dicetak ulang |
| POST | `/admin/pos/produk` | `admin.pos.produk.store` | A+ | |
| PUT | `/admin/pos/produk/{produk}` | `admin.pos.produk.update` | A+ | |
| DELETE | `/admin/pos/produk/{produk}` | `admin.pos.produk.destroy` | A+ | Ditolak bila pernah terjual |

`POST checkout` request:
```json
{"items":[{"produk_id":1,"qty":2},{"produk_id":3,"qty":1}],
 "metode_bayar":"Tunai","nominal_bayar":50000,"nama_konsumen":"Made","booking_id":12}
```
Respons `201 {"kode_transaksi":"TRX-20261210-A1B2","total_belanja":34000,"struk_url":"http://…/admin/pos/struk/1"}`. `nominal_bayar` opsional (default = total); jika kurang dari total → `422`. Kembalian dihitung server. Stok kurang → `422` "Stok untuk X tidak mencukupi. Tersisa: n, diminta: m". Harga dari klien diabaikan.

### 3.5 Laporan (A+)
| Metode | URL | Nama |
|---|---|---|
| GET | `/admin/reports` | `admin.reports.index` — query `mulai`, `akhir` |
| GET | `/admin/reports/pdf` | `admin.reports.pdf` |
| GET | `/admin/reports/csv` | `admin.reports.csv` |

### 3.6 Pengaturan
| Metode | URL | Peran | Keterangan |
|---|---|---|---|
| GET | `/admin/settings?tab=umum|lapangan|galeri|testimoni|konten` | A+ | |
| GET | `/admin/settings?tab=staf|log` | S | |
| PUT | `/admin/settings/umum` | A+ | Teks, rekening, QRIS, jam |
| POST | `/admin/settings/logo` | A+ | multipart |
| POST | `/admin/settings/qris` | A+ | multipart |
| PUT | `/admin/settings/konten` | A+ | Teks landing, sosmed, iframe peta |
| POST | `/admin/settings/hero` | A+ | multipart |
| POST/PUT/DELETE | `/admin/settings/lapangan[/{lapangan}]` | A+ | |
| PATCH | `/admin/settings/lapangan/{lapangan}/maintenance` | A+ | `{tanggal_tutup_mulai, tanggal_tutup_selesai?, alasan_tutup}` |
| PATCH | `/admin/settings/lapangan/{lapangan}/aktifkan` | A+ | |
| POST/PUT/DELETE | `/admin/settings/galeri[/{galeri}]` | A+ | |
| POST/PUT/DELETE | `/admin/settings/testimoni[/{testimoni}]` | A+ | |
| POST | `/admin/settings/staf` | S | Sandi sementara acak dikembalikan sekali |
| PATCH | `/admin/settings/staf/{user}/status` | S | |
| PATCH | `/admin/settings/staf/{user}/must-change` | S | |
| POST | `/admin/settings/staf/{user}/reset-password` | S | Sandi baru acak, tampil sekali |
| GET | `/admin/settings/log` | S | Query `pengguna`, `kategori`, `q`, `page` (12/halaman, maks. 250 entri terbaru) |

---

## 4. Matriks Otorisasi Ringkas (untuk test)

| Rute | T | K | A | S |
|---|:-:|:-:|:-:|:-:|
| `/`, `/api/jadwal`, `POST /booking` | ✅ | ✅ | ✅ | ✅ |
| `/admin` (ringkasan) | 401→login | ✅ | ✅ | ✅ |
| `/admin/bookings*` | login | ✅ | ✅ | ✅ |
| `/admin/schedules` (GET) | login | ✅ | ✅ | ✅ |
| `/admin/schedules` (tulis, generate) | login | 403 | ✅ | ✅ |
| `/admin/pos` (kasir, riwayat, checkout, struk) | login | ✅ | ✅ | ✅ |
| `/admin/pos` (inventaris, produk tulis) | login | 403 | ✅ | ✅ |
| `/admin/reports*` | login | 403 | ✅ | ✅ |
| `/admin/settings` umum/lapangan/galeri/testimoni/konten | login | 403 | ✅ | ✅ |
| `/admin/settings` staf & log | login | 403 | 403 | ✅ |

Test otomatis harus mengiterasi tabel ini untuk **setiap** rute dan peran.

---

## 5. Perintah Artisan

| Command | Fungsi | Jadwal |
|---|---|---|
| `bookings:expire-pending` | BR-26 | tiap 30 menit |
| `schedules:generate {--days=7}` | BR-20..24 | harian 00:10 |
| `sorga:rebuild-slots {--check}` | Bangun/verifikasi `booking_slot` | manual |
| `sorga:import-supabase {folder} {--dry-run}` | Impor data lama | manual |

---

## 6. Format & Konvensi

- Tanggal ISO `YYYY-MM-DD`, jam `HH:MM` (24 jam) di JSON; tampilan UI memakai bahasa Indonesia.
- Uang di JSON berupa angka (rupiah, tanpa desimal bila bulat); tampilan `Rp 1.234.567`.
- Nama hari: Minggu, Senin, Selasa, Rabu, Kamis, Jumat, Sabtu.
- Pesan galat berbahasa Indonesia; `422` selalu memuat `errors` per field.
