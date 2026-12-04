# Agent.md — Panduan untuk AI Coding Agent

> Berkas ini dibaca **pertama** oleh agent (Antigravity, Claude Code, Cursor, Codex, dsb.) setiap kali bekerja di repo ini.
> Salin juga sebagai `AGENTS.md` di root repo agar terbaca otomatis oleh banyak tool.
> Jika ada konflik antara berkas ini dan instruksi sesaat dalam chat, **hentikan dan tanyakan**; jangan menebak.

---

## 1. Misi

Mengonversi aplikasi **Sorga Desa Belega** (booking lapangan badminton + POS; asal: React + Supabase) menjadi aplikasi **Laravel + MySQL** dengan **paritas fungsional penuh**, sambil menutup kelemahan yang sudah tercatat di `PRD.md` Lampiran B.

Repo sumber (hanya untuk **dibaca**, jangan diubah): `https://github.com/theydoet666/booking-sorgadesa` — logika sebenarnya ada di `supabase/migrations/*.sql` (trigger, RLS, fungsi) dan `src/utils/db.js` + `src/pages/**`.

## 2. Urutan Sumber Kebenaran

Bila dokumen berbeda, ikuti urutan ini (atas menang):
1. `PRD.md` §6 **Aturan Bisnis (BR-xx)** dan Lampiran B (keputusan deviasi)
2. `ERD.md` + `database/schema.mysql.sql` (skema)
3. `ROUTES.md` (URL, peran, payload)
4. `MIGRATION_MAP.md` (padanan Supabase → Laravel)
5. Kode sistem asli (hanya untuk memperjelas perilaku yang tidak dijelaskan dokumen)
6. Konvensi Laravel standar

Setiap commit/PR **wajib menyebut ID** yang diimplementasikan, mis. `feat(booking): anti double-booking via booking_slot (BR-04, BR-05)`.

---

## 3. Tech Stack (Terkunci)

| Hal | Pilihan |
|---|---|
| Bahasa/Framework | PHP ≥ 8.3, Laravel stabil terbaru (≥ 12.x) |
| DB | MySQL ≥ 8.0.16 / MariaDB ≥ 10.6 (skema sudah divalidasi pada MariaDB 10.11) |
| Frontend | Blade + **Alpine.js** + **Tailwind CSS v4** via Vite. **Bukan** SPA. **Tanpa** Livewire/Inertia kecuali diminta. |
| Notifikasi UI | SweetAlert2 (konfirmasi & hasil) |
| Ikon | Lucide (`lucide` / SVG inline) |
| PDF | `barryvdh/laravel-dompdf` |
| CSV | Streaming native (UTF-8 BOM) — tanpa library berat |
| SVG sanitasi | `enshrined/svg-sanitize` (khusus logo) |
| Test | Pest (atau PHPUnit) + `RefreshDatabase` pada **MySQL/MariaDB sungguhan** (bukan SQLite — lihat §9) |
| Kualitas | Laravel Pint (PSR-12), Larastan level ≥ 6 |
| Auth | Session guard bawaan, login **username**, tanpa Breeze/Jetstream/Fortify/Sanctum |
| Role | Kolom `users.role` + Policy/Gate — **tanpa** spatie/permission |

**Jangan menambah dependensi** di luar tabel ini tanpa alasan tertulis di PR.

---

## 4. Struktur Direktori Target

```
app/
├─ Console/Commands/
│   ├─ ExpirePendingBookings.php       # bookings:expire-pending
│   ├─ GenerateRecurringBookings.php   # schedules:generate {--days=7}
│   ├─ RebuildBookingSlots.php         # sorga:rebuild-slots {--check}
│   └─ ImportSupabase.php              # sorga:import-supabase {path}   (opsional)
├─ Enums/                              # Role, StatusAkun, StatusLapangan, SumberBooking,
│                                      # StatusBooking, StatusPembayaran, KategoriProduk,
│                                      # MetodeBayar, StatusPublikasi, PlatformTestimoni, LogKategori
├─ Exceptions/                         # SlotConflictException, CourtClosedException,
│                                      # InsufficientStockException, InvalidTransitionException
├─ Http/
│   ├─ Controllers/
│   │   ├─ Public/    LandingController, PublicScheduleController, PublicBookingController
│   │   ├─ Auth/      LoginController, PasswordController
│   │   └─ Admin/     DashboardController, BookingController, ScheduleController,
│   │                 PosController, ProdukController, ReportController, SettingController,
│   │                 LapanganController, StaffController, GaleriController,
│   │                 TestimoniController, ActivityLogController
│   ├─ Middleware/    EnsureActiveStaff, RoleMiddleware, SecurityHeaders
│   └─ Requests/      (satu FormRequest per aksi tulis)
├─ Models/            User, Lapangan, Member, Booking, BookingTerjadwal, BookingSlot,
│                     Produk, TransaksiPos, TransaksiPosItem, LogAktivitas, Pengaturan,
│                     Galeri, Testimoni
├─ Policies/          BookingPolicy, UserPolicy, ProdukPolicy, SettingPolicy, ReportPolicy, ...
├─ Rules/             StrongPassword, TimeStep30, WaNumber
├─ Services/
│   ├─ BookingService.php              # SATU-SATUNYA pintu menulis booking & booking_slot
│   ├─ RecurringBookingGenerator.php
│   ├─ PosService.php
│   ├─ ReportService.php
│   ├─ ActivityLogger.php
│   ├─ SettingService.php              # cache + helper nilai default
│   └─ MediaService.php                # unggah/validasi gambar
└─ Support/           TimeSlots, DateHelper, UrlSanitizer, Rupiah, KodeGenerator
database/{migrations,seeders,factories}
resources/{css/app.css,js/app.js,views/{layouts,landing,auth,admin,components}}
routes/{web.php,console.php}
tests/{Feature,Unit}
docs/                                  # PRD.md, ERD.md, ROUTES.md, MIGRATION_MAP.md, TESTING.md, DEPLOYMENT.md
```

Nama tabel & kolom **bahasa Indonesia** persis seperti `ERD.md`. Setiap model memakai `protected $table` eksplisit. Nama class/method PHP boleh Inggris atau Indonesia, tetapi **konsisten** dengan contoh di berkas ini.

---

## 5. Aturan Arsitektur

1. **Controller tipis.** Validasi di `FormRequest`, otorisasi di Policy/Gate (`$this->authorize()` / middleware `can:`), logika di Service. Controller hanya memanggil service & mengembalikan view/JSON/redirect.
2. **Semua penulisan multi-tabel dalam `DB::transaction`.** Gunakan `DB::transaction($fn, 3)` untuk retry deadlock.
3. **Hanya `BookingService` yang boleh menulis `booking` & `booking_slot`.** Dilarang `Booking::create()`/`->update()` langsung di controller/command/seeder (kecuali seeder demo yang memanggil service).
4. **Hanya `PosService` yang boleh mengubah `produk.stok`.**
5. **Enum** untuk semua nilai status; cast di model; validasi dengan `Rule::enum()`. Jangan string ajaib di logika.
6. **Mass assignment**: `$fillable` eksplisit. Field `role`, `status`, `total_harga`, `status_booking`, `status_pembayaran`, `nominal_dibayar` **tidak boleh** berasal dari request publik.
7. **Zona waktu**: `config('app.timezone') = 'Asia/Makassar'`; gunakan `now()`/`today()`/Carbon, jangan `date()`/`time()` mentah. Koneksi MySQL `timezone => '+08:00'`.
8. **Uang**: simpan `DECIMAL(12,2)`; di PHP gunakan `string`/`BCMath` atau cast `decimal:2`; **jangan float** untuk akumulasi. Format tampilan `Rp 1.234.567` via `Support\Rupiah`.
9. **Query**: eager load (`with`), `Model::preventLazyLoading(! app()->isProduction())`, agregasi di SQL untuk laporan.
10. **Pengaturan** lewat `SettingService` (cache, flush saat simpan). Tidak ada `Pengaturan::where(...)` tersebar.
11. **Log aktivitas** lewat `ActivityLogger::log(aksi, detail, kategori, ?user)`; jangan `LogAktivitas::create` langsung.
12. **View**: Blade `{{ }}` (escape) secara default; `{!! !!}` dilarang kecuali konten yang sudah disanitasi dan diberi komentar alasan.

---

## 6. Invarian Kritis ("Jangan Pernah Dilanggar")

| # | Invarian | Rujukan |
|---|---|---|
| I-1 | Tidak ada dua booking aktif beririsan pada lapangan+tanggal yang sama. Dijamin oleh `booking_slot` UNIQUE + kunci baris lapangan. | BR-03/04/05 |
| I-2 | `total_harga` **selalu** dihitung server dari durasi × tarif; input klien diabaikan. | BR-10 |
| I-3 | Booking publik **selalu** `Pending`/`Belum Bayar`/`nominal 0`. | BR-11 |
| I-4 | Booking `Dibatalkan` tidak punya baris `booking_slot`; slot dilepas dalam transaksi yang sama dengan pembatalan. | BR-06 |
| I-5 | Stok produk tak pernah negatif; checkout atomik dengan `lockForUpdate`. | BR-45/46 |
| I-6 | Harga & total POS dari DB, bukan dari klien; simpan snapshot harga jual & modal. | BR-45 |
| I-7 | Endpoint publik **tidak pernah** mengembalikan nama/no. HP/kode booking orang lain. | FR-LND-05 |
| I-8 | Hanya Super Admin yang mengubah `role`/`status` pengguna. | BR-41 |
| I-9 | Tidak ada kredensial default di kode, seeder produksi, maupun dokumen. | NFR-SEC-05 |
| I-10 | Setiap pemeriksaan hak akses terjadi di server, bukan hanya dengan menyembunyikan menu. | NFR-SEC-08 |

---

## 7. Pola Kode Acuan

> Ini **kerangka**, bukan salin-tempel final. Sesuaikan namespace, tipe, dan test. Perilaku harus tetap sama.

### 7.1 `Support\TimeSlots`
```php
final class TimeSlots
{
    public const STEP = 30;

    public static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));
        return $h * 60 + $m;
    }

    public static function toHhmm(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** Awal tiap slot 30 menit pada [mulai, selesai). 18:00–19:30 → ['18:00','18:30','19:00'] */
    public static function between(string $mulai, string $selesai): array
    {
        $a = self::toMinutes($mulai);
        $b = self::toMinutes($selesai);
        if ($b <= $a || $a % self::STEP !== 0 || $b % self::STEP !== 0) {
            throw new \InvalidArgumentException('Jam harus kelipatan 30 menit dan selesai > mulai.');
        }
        return array_map(fn ($m) => self::toHhmm($m), range($a, $b - self::STEP, self::STEP));
    }

    public static function durationHours(string $mulai, string $selesai): float
    {
        return (self::toMinutes($selesai) - self::toMinutes($mulai)) / 60;
    }
}
```

### 7.2 `BookingService::create()` (inti I-1, I-2, I-3)
```php
public function create(NewBooking $in): Booking
{
    return DB::transaction(function () use ($in) {
        // 1) Serialisasi per lapangan
        $lap = Lapangan::query()->lockForUpdate()->findOrFail($in->lapanganId);

        // 2) Validasi aturan bisnis
        $this->assertWithinOperatingHours($in->jamMulai, $in->jamSelesai);   // BR-02
        TimeSlots::between($in->jamMulai, $in->jamSelesai);                   // BR-01 (lempar jika salah)
        if ($lap->isClosedOn($in->tanggal)) throw new CourtClosedException($lap);  // BR-07
        if ($in->source === SumberBooking::LandingPage) $this->assertNotPast($in); // BR-08

        // 3) Cek tumpang tindih (pesan galat ramah; jaring pengaman = UNIQUE slot)
        if ($this->overlaps($lap->id, $in->tanggal, $in->jamMulai, $in->jamSelesai, $in->ignoreId ?? null)) {
            throw new SlotConflictException();
        }

        // 4) Harga & status otoritatif (abaikan input klien)  BR-10/11/12
        $tarif = $in->source === SumberBooking::Terjadwal ? ($lap->harga_member ?? $lap->harga_per_jam) : $lap->harga_per_jam;
        $total = round(TimeSlots::durationHours($in->jamMulai, $in->jamSelesai) * (float) $tarif, 2);

        $booking = Booking::create([
            'kode_booking'      => KodeGenerator::booking($in->tanggal, $in->source),
            'lapangan_id'       => $lap->id,
            'tanggal'           => $in->tanggal,
            'jam_mulai'         => $in->jamMulai,
            'jam_selesai'       => $in->jamSelesai,
            'nama_pemesan'      => $in->nama,
            'no_hp'             => $in->noHp,
            'sumber_booking'    => $in->source,
            'status_booking'    => $in->source === SumberBooking::LandingPage ? StatusBooking::Pending : StatusBooking::Dikonfirmasi,
            'status_pembayaran' => $in->source === SumberBooking::LandingPage ? StatusPembayaran::BelumBayar : $in->statusPembayaran,
            'nominal_dibayar'   => $this->resolveNominal($in, $total),
            'total_harga'       => $total,
            'catatan'           => $in->catatan,
            'dibuat_oleh'       => $in->dibuatOleh,
            'member_id'         => $in->memberId,
            'booking_terjadwal_id' => $in->jadwalId,
            'created_by_user_id'   => $in->actorId,
        ]);

        // 5) Kunci slot — UNIQUE (lapangan_id, tanggal, jam_slot)
        try {
            BookingSlot::insert(array_map(fn ($s) => [
                'booking_id' => $booking->id, 'lapangan_id' => $lap->id,
                'tanggal' => $in->tanggal, 'jam_slot' => $s . ':00',
            ], TimeSlots::between($in->jamMulai, $in->jamSelesai)));
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) throw new SlotConflictException(previous: $e);
            throw $e;
        }

        return $booking;
    }, 3);
}
```
`cancel()`: dalam transaksi → ubah status + `BookingSlot::where('booking_id', $id)->delete()` (I-4).
`update()`: kunci lapangan baru → hapus slot lama → validasi & sisipkan slot baru → **hitung ulang harga** (Lampiran B3).
`transition()`: terapkan peta transisi BR-14, lempar `InvalidTransitionException` untuk lompatan ilegal.

### 7.3 `PosService::checkout()` (inti I-5, I-6)
```php
DB::transaction(function () use ($items, $meta) {
    $ids = collect($items)->pluck('produk_id')->unique()->sort()->values();   // urutan tetap → tanpa deadlock
    $produk = Produk::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

    $total = '0.00';
    $rows = [];
    foreach ($this->mergeDuplicates($items) as $it) {
        $p = $produk[$it['produk_id']] ?? throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan.']);
        if ($p->status !== StatusAkun::Aktif->value) throw new InsufficientStockException("Produk {$p->nama_produk} tidak aktif.");
        if ($p->stok < $it['qty']) {
            throw new InsufficientStockException("Stok untuk {$p->nama_produk} tidak mencukupi. Tersisa: {$p->stok}, diminta: {$it['qty']}");
        }
        $p->decrement('stok', $it['qty']);
        $sub = bcmul($p->harga_jual, (string) $it['qty'], 2);
        $total = bcadd($total, $sub, 2);
        $rows[] = [/* produk_id, qty, harga_satuan=$p->harga_jual, harga_modal_satuan=$p->harga_modal, subtotal=$sub */];
    }
    $trx = TransaksiPos::create([... 'total_belanja' => $total, 'kasir_nama' => $meta->kasirNama, 'tanggal' => now()]);
    $trx->items()->createMany($rows);
    ActivityLogger::log('Transaksi POS Baru', "Transaksi {$trx->kode_transaksi} senilai Rp ".Rupiah::format($total), LogKategori::Pos);
}, 3);
```

### 7.4 `Support\UrlSanitizer` (BR-33/34)
```php
final class UrlSanitizer
{
    public static function googleMapsEmbed(?string $raw, string $default): string { /* ekstrak src="..."; https; host *.google.com / *.google.co.id; path berisi /maps/embed */ }
    public static function social(?string $raw, array $allowedHosts, string $default): string { /* http(s); host == d atau endsWith(".d"); selain itu $default */ }
}
```
Dipanggil **saat simpan** (tolak/normalkan) **dan saat render** (pertahanan berlapis).

### 7.5 Generator jadwal rutin (BR-20…BR-25)
Loop `d = 0..N-1`, cocokkan hari & periode, lewati bila tertutup/bentrok, buat via `BookingService` **di transaksi per-booking**, tangkap `SlotConflictException` → hitung "dilewati". Idempoten dengan UNIQUE `(booking_terjadwal_id, tanggal)` (tangkap 1062 → abaikan, **bukan** dilewati). Kembalikan DTO `{dibuat, dilewati, pesan}` dengan pesan persis BR-24.

---

## 8. Checklist Keamanan (wajib lulus sebelum PR di-merge)

- [ ] Semua form & AJAX membawa token CSRF; rute tulis tidak ada di luar grup `web`.
- [ ] Tidak ada SQL mentah dengan interpolasi; `DB::raw`/`whereRaw` hanya dengan binding.
- [ ] `$fillable` eksplisit; tidak ada `$guarded = []`.
- [ ] Policy/Gate diuji untuk 4 peran (tamu, Kasir, Admin, Super Admin) pada tiap rute `admin/*`.
- [ ] Rate limiter: login (5/60 dtk per username+IP), booking publik (5/menit/IP + 15 dtk/sesi), jadwal publik (60/menit/IP).
- [ ] Sesi regenerate saat login & invalidate saat logout; `SESSION_SECURE_COOKIE=true` di produksi.
- [ ] `SecurityHeaders` middleware aktif (5 header PRD NFR-SEC-04 + HSTS prod).
- [ ] Unggahan: validasi MIME **dan** ekstensi **dan** ukuran; nama acak; SVG hanya logo & disanitasi.
- [ ] `UrlSanitizer` dipakai untuk peta & sosmed.
- [ ] Respons publik tidak membocorkan PII (cek manual `/api/jadwal`).
- [ ] Pesan galat login generik; tidak membedakan "user tidak ada" vs "sandi salah".
- [ ] `APP_DEBUG=false`, `.env` tidak ter-commit, `storage:link` dilakukan, direktori `storage` tidak dapat diakses langsung selain `public`.
- [ ] Tidak ada rahasia di `pengaturan` (seluruh isinya publik).

---

## 9. Testing

**Wajib memakai MySQL/MariaDB** untuk test yang menyentuh `booking_slot`, locking, CHECK, dan FK — SQLite tidak mewakili perilaku produksi. Gunakan database `sorga_test` terpisah dan `RefreshDatabase`.

Perintah:
```bash
composer test            # = php artisan test --parallel (hindari --parallel untuk test konkurensi)
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
php artisan schedule:test
```

Test minimum per fitur: lihat `TESTING.md` (±70 kasus). Prioritas absolut:
1. **Konkurensi double-booking** (proses paralel, mis. `pcntl_fork`/`Process::pool` atau 2 koneksi PDO) — tepat 1 berhasil.
2. Manipulasi harga/status dari klien publik diabaikan.
3. Matriks peran × rute.
4. Checkout POS gagal-atomik.
5. Generator idempoten.
6. Auto-expire hanya menyasar baris yang tepat.

Setiap bug yang ditemukan → tulis test yang gagal dulu, lalu perbaiki.

---

## 10. Alur Kerja Agent

1. **Baca** `PRD.md`, `ERD.md`, `ROUTES.md`, `MIGRATION_MAP.md` sebelum menulis kode (cukup sekali per sesi; rujuk ulang saat ragu).
2. **Rencanakan** (Implementation Plan + Task List) sebelum eksekusi; tampilkan ke pengguna untuk fase besar.
3. **Kerjakan per fase** (lihat `ANTIGRAVITY_PROMPT.md`). Satu fase = satu cabang `feat/…` = beberapa commit kecil.
4. **Jalankan** test + Pint + analisis statis sebelum menyatakan selesai.
5. **Verifikasi nyata**: jalankan aplikasi, coba alurnya (browser agent/`curl`), ambil tangkapan layar untuk fitur UI.
6. **Laporkan** dengan format §11.

### 10.1 Commit & cabang
- Cabang: `feat/<modul>`, `fix/<hal>`, `chore/<hal>`. Jangan commit langsung ke `main`.
- Conventional Commits: `feat(pos): checkout atomik dengan lockForUpdate (BR-45)`.
- Jangan commit `.env`, `storage/*`, `vendor/`, `node_modules/`, berkas unggahan, dump DB berisi data nyata.

### 10.2 Bila ragu
Tanyakan jika: aturan bisnis ambigu/bertentangan, perubahan skema di luar `ERD.md`, penambahan dependensi, atau tindakan destruktif (`migrate:fresh` pada DB non-lokal, hapus data). Untuk hal di Lampiran B atau "Keputusan Terbuka" PRD §14 → gunakan **asumsi default** dan catat di laporan.

---

## 11. Format Laporan Setiap Fase

```
## Fase X — <nama>
**Selesai:** <ID FR/BR yang tercakup>
**Berkas utama:** <daftar singkat>
**Test:** <n lulus / n total>; Pint ✔; Larastan ✔
**Bukti:** <perintah/URL/tangkapan layar>
**Deviasi/asumsi:** <jika ada, rujuk Lampiran B / keputusan>
**Risiko/TODO:** <jika ada>
```

---

## 12. Larangan Mutlak

- ❌ Menulis kata sandi/rahasia/token ke repo, log, atau dokumen (termasuk `admin123`, `kasir123`).
- ❌ Mempercayai `total_harga`, `harga`, `status_*`, `role`, `id_user` dari request.
- ❌ Menghapus/mengubah migration yang sudah di-merge (buat migration baru).
- ❌ `migrate:fresh`/`db:wipe` terhadap DB selain lokal/test.
- ❌ Menonaktifkan CSRF, validasi, rate limit, atau test demi "membuat hijau".
- ❌ Menyalin kode sumber React ke repo Laravel (port perilakunya, bukan kodenya).
- ❌ Menambah fitur di luar PRD tanpa persetujuan (lihat Roadmap §15 PRD).
- ❌ Menulis `booking`/`booking_slot`/`produk.stok` di luar service terkait.
- ❌ Memakai SQLite untuk test konkurensi/constraint.

---

## 13. Variabel Lingkungan Penting

```
APP_NAME="Sorga Desa Belega"  APP_ENV=local|production  APP_DEBUG=false  APP_URL=https://sorgadesa.belega.id
APP_TIMEZONE=Asia/Makassar     APP_LOCALE=id              APP_FALLBACK_LOCALE=id
DB_CONNECTION=mysql  DB_HOST  DB_PORT=3306  DB_DATABASE  DB_USERNAME  DB_PASSWORD
SESSION_DRIVER=database  SESSION_LIFETIME=480  SESSION_SECURE_COOKIE=true
CACHE_STORE=database  FILESYSTEM_DISK=public
SEED_ADMIN_USERNAME  SEED_ADMIN_PASSWORD  SEED_ADMIN_NAMA
BOOKING_MAX_DAYS_AHEAD=90  LOW_STOCK_THRESHOLD=10  FORCE_PASSWORD_CHANGE=false
```
Lengkapnya: `.env.example`.

---

## 14. Glosarium Domain

| Istilah | Arti |
|---|---|
| Lapangan | Satu court badminton |
| Slot | Blok 30 menit |
| Booking | Pemesanan sewa lapangan pada tanggal & rentang jam |
| Jadwal Rutin / Booking Terjadwal | Langganan mingguan member; dari sini booking `Terjadwal` digenerate |
| Walk-in | Pelanggan datang langsung; dicatat staf (`sumber = Admin`) |
| Pending | Diajukan, belum dikonfirmasi/dibayar; menahan slot maks. 2 jam |
| DP | Uang muka (pembayaran sebagian) |
| POS | Point of Sale — kasir jual kok/minuman/makanan |
| Inventaris | Daftar produk & stok |
| Maintenance | Lapangan ditutup sementara |
| WITA | Waktu Indonesia Tengah (UTC+8) — zona Bali |
