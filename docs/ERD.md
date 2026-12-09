# ERD & Kamus Data — Sorga Desa Belega (Laravel + MySQL)

> Dokumen ini adalah **sumber kebenaran skema**. DDL referensi ada di `database/schema.mysql.sql`. Migration Laravel boleh berbeda secara sintaks tetapi **tidak boleh berbeda secara makna** (nama kolom, tipe, constraint, index).
> Rujukan aturan bisnis: `PRD.md` (BR-xx).

---

## 1. Ringkasan

- **Engine**: InnoDB · **Charset**: `utf8mb4` / `utf8mb4_unicode_ci`
- **Target**: MySQL ≥ 8.0.16 atau MariaDB ≥ 10.6 (butuh `CHECK` constraint yang ditegakkan).
- **Zona waktu**: koneksi `+08:00` (`Asia/Makassar`). Kolom `DATE`/`TIME` menyimpan waktu lokal; `TIMESTAMP`/`DATETIME` `created_at` dsb. mengikuti zona aplikasi.
- **PK** semua tabel: `BIGINT UNSIGNED AUTO_INCREMENT` (kecuali `pengaturan` ber-PK `key`).
- **ID yang terlihat pengguna** disimpan di kolom `kode_*` (UNIQUE), bukan PK.
- **Nilai enum** disimpan sebagai `VARCHAR` + `CHECK`, dipetakan ke **PHP Backed Enum** (`app/Enums`). Alasan: lebih mudah diubah daripada `ENUM` MySQL dan portabel ke MariaDB.
- Uang: `DECIMAL(12,2)`. Jam: `TIME`. Tanggal: `DATE`.

---

## 2. Diagram ER

```mermaid
erDiagram
    USERS ||--o{ LOG_AKTIVITAS : "mencatat"
    USERS ||--o{ TRANSAKSI_POS : "melayani (kasir)"
    USERS ||--o{ BOOKING : "membuat (staf)"

    LAPANGAN ||--o{ BOOKING : "dipesan di"
    LAPANGAN ||--o{ BOOKING_TERJADWAL : "dijadwalkan di"
    LAPANGAN ||--o{ BOOKING_SLOT : "mengunci slot"

    MEMBER ||--o{ BOOKING_TERJADWAL : "berlangganan"
    MEMBER ||--o{ BOOKING : "pemilik (opsional)"

    BOOKING_TERJADWAL ||--o{ BOOKING : "menghasilkan (opsional)"
    BOOKING ||--|{ BOOKING_SLOT : "menempati"
    BOOKING ||--o{ BOOKING_PEMBAYARAN : "mencatat pembayaran"
    BOOKING ||--o{ TRANSAKSI_POS : "dirujuk (opsional)"

    TRANSAKSI_POS ||--|{ TRANSAKSI_POS_ITEM : "berisi"
    PRODUK ||--o{ TRANSAKSI_POS_ITEM : "dijual sebagai"

    USERS {
        bigint id PK
        varchar kode_user UK "USR-01"
        varchar nama
        varchar username UK
        varchar password
        varchar role "Super Admin|Admin|Kasir"
        varchar status "Aktif|Nonaktif"
        boolean must_change_password
        datetime last_login_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    LAPANGAN {
        bigint id PK
        varchar kode_lapangan UK "LAP-001"
        varchar nama_lapangan
        varchar status "Aktif|Non-Aktif|Maintenance"
        decimal harga_per_jam
        decimal harga_member
        text keterangan
        date tanggal_tutup_mulai
        date tanggal_tutup_selesai
        text alasan_tutup
        timestamp created_at
        timestamp updated_at
    }

    MEMBER {
        bigint id PK
        varchar nama
        varchar no_hp
        varchar tipe_member "Reguler|VIP"
        date tanggal_daftar
        varchar status "Aktif|Nonaktif"
        timestamp created_at
        timestamp updated_at
    }

    BOOKING_TERJADWAL {
        bigint id PK
        varchar kode_jadwal UK "SCH-AB12"
        bigint member_id FK
        bigint lapangan_id FK
        varchar hari "Senin | Senin,Rabu | Setiap Hari"
        time jam_mulai
        time jam_selesai
        date tanggal_mulai_periode
        date tanggal_akhir_periode
        varchar status "Aktif|Nonaktif"
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    BOOKING {
        bigint id PK
        varchar kode_booking UK "BK-20261203-9F3A1C2D"
        bigint lapangan_id FK
        date tanggal
        time jam_mulai
        time jam_selesai
        varchar nama_pemesan
        varchar no_hp
        varchar sumber_booking "Landing Page|Admin|Terjadwal"
        varchar status_booking "Pending|Dikonfirmasi|Dibatalkan|Selesai"
        varchar status_pembayaran "Belum Bayar|DP|Lunas"
        decimal nominal_dibayar
        decimal total_harga
        bigint member_id FK
        bigint booking_terjadwal_id FK
        text catatan
        varchar dibuat_oleh
        bigint created_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }

    BOOKING_SLOT {
        bigint id PK
        bigint booking_id FK
        bigint lapangan_id FK
        date tanggal
        time jam_slot "UNIQUE bersama lapangan_id+tanggal"
    }

    BOOKING_PEMBAYARAN {
        bigint id PK
        bigint booking_id FK
        datetime tanggal
        decimal nominal
        varchar metode_bayar "Tunai|QRIS|Transfer"
        varchar catatan
        bigint user_id FK
        varchar petugas_nama
        timestamp created_at
        timestamp updated_at
    }

    PRODUK {
        bigint id PK
        varchar kode_produk UK "PRD-0001"
        varchar kategori "Bola|Makanan|Minuman"
        varchar nama_produk
        decimal harga_jual
        decimal harga_modal
        int stok
        varchar satuan
        varchar status "Aktif|Nonaktif"
        timestamp created_at
        timestamp updated_at
    }

    TRANSAKSI_POS {
        bigint id PK
        varchar kode_transaksi UK "TRX-20261203-A1B2"
        datetime tanggal
        bigint booking_id FK
        decimal total_belanja
        varchar metode_bayar "Tunai|QRIS|Transfer"
        bigint user_id FK
        varchar kasir_nama
        varchar nama_konsumen
        timestamp created_at
        timestamp updated_at
    }

    TRANSAKSI_POS_ITEM {
        bigint id PK
        bigint transaksi_pos_id FK
        bigint produk_id FK
        int qty
        decimal harga_satuan
        decimal harga_modal_satuan
        decimal subtotal
    }

    LOG_AKTIVITAS {
        bigint id PK
        bigint user_id FK
        varchar user_nama
        varchar aksi
        varchar kategori "AUTH|BOOKING|POS|PENGATURAN|SYSTEM"
        text detail
        varchar ip_address
        timestamp created_at
    }

    PENGATURAN {
        varchar key PK
        text value
        text deskripsi
        timestamp created_at
        timestamp updated_at
    }

    GALERI {
        bigint id PK
        text url_foto
        varchar judul
        int urutan
        varchar status "Aktif|Nonaktif"
        timestamp created_at
        timestamp updated_at
    }

    TESTIMONI {
        bigint id PK
        varchar nama
        varchar platform "Facebook|Instagram|Google Maps|X/Twitter"
        text avatar_url
        tinyint rating "1..5"
        text komentar
        int urutan
        varchar status "Pending|Aktif|Nonaktif"
        timestamp created_at
        timestamp updated_at
    }
```

> `PENGATURAN`, `GALERI`, `TESTIMONI` berdiri sendiri (tanpa relasi). Tabel infrastruktur Laravel (`sessions`, `cache`, `cache_locks`, `migrations`, `jobs` bila dipakai) tidak digambar.

---

## 3. Diagram Status

### 3.1 `booking.status_booking` (BR-14)
```mermaid
stateDiagram-v2
    [*] --> Pending : Landing Page
    [*] --> Dikonfirmasi : Admin / Terjadwal
    Pending --> Dikonfirmasi : Admin konfirmasi
    Pending --> Dibatalkan : Admin batalkan / auto-expire 2 jam
    Dikonfirmasi --> Selesai : Admin tandai selesai
    Dikonfirmasi --> Dibatalkan : Admin batalkan
    Selesai --> [*]
    Dibatalkan --> [*]
```
Slot di `booking_slot` ada selama status ∈ {Pending, Dikonfirmasi, Selesai}; dihapus saat `Dibatalkan` (BR-06).

### 3.2 `booking.status_pembayaran` (BR-13)
```mermaid
stateDiagram-v2
    [*] --> BelumBayar
    BelumBayar --> DP : nominal 0 < n < total
    BelumBayar --> Lunas : nominal = total
    DP --> Lunas : pelunasan
    DP --> BelumBayar : koreksi
    Lunas --> BelumBayar : koreksi admin
    Lunas --> DP : koreksi admin
```
Pembayaran independen dari status booking (kecuali auto-expire, BR-26, yang hanya menyasar `Belum Bayar`).

---

## 4. Kamus Data

Legenda: **PK** primary key · **UK** unique · **FK** foreign key · **NN** not null · **IDX** index.

### 4.1 `users` *(menggantikan `profiles` + `auth.users`)*
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AI | |
| `kode_user` | VARCHAR(20) | NN, UK | `USR-01`… dibuat `MAX+1` (BR-43) |
| `nama` | VARCHAR(150) | NN | |
| `username` | VARCHAR(50) | NN, UK | huruf kecil `[a-z0-9._-]`, 3–50 |
| `password` | VARCHAR(255) | NN | bcrypt/argon (cast `hashed`) |
| `role` | VARCHAR(20) | NN, CHECK ∈ {Super Admin, Admin, Kasir} | |
| `status` | VARCHAR(20) | NN, default `Aktif`, CHECK ∈ {Aktif, Nonaktif} | |
| `must_change_password` | TINYINT(1) | NN, default 0 | |
| `last_login_at` | DATETIME | NULL | |
| `remember_token` | VARCHAR(100) | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

Index: `idx_users_role_status (role, status)`.
Perubahan `role`/`status` hanya oleh Super Admin (BR-41) — ditegakkan di **Policy**, bukan DB.

### 4.2 `lapangan`
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `kode_lapangan` | VARCHAR(20) | NN, UK | `LAP-001`; huruf besar |
| `nama_lapangan` | VARCHAR(100) | NN | |
| `status` | VARCHAR(20) | NN, default `Aktif`, CHECK ∈ {Aktif, Non-Aktif, Maintenance} | |
| `harga_per_jam` | DECIMAL(12,2) | NN, CHECK ≥ 0 | |
| `harga_member` | DECIMAL(12,2) | NN, CHECK ≥ 0 | tarif jadwal rutin |
| `keterangan` | TEXT | NULL | |
| `tanggal_tutup_mulai` | DATE | NULL | rentang Maintenance (BR-07) |
| `tanggal_tutup_selesai` | DATE | NULL | |
| `alasan_tutup` | TEXT | NULL | wajib saat set Maintenance |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

Constraint: `CHECK (tanggal_tutup_selesai IS NULL OR tanggal_tutup_mulai IS NULL OR tanggal_tutup_selesai >= tanggal_tutup_mulai)`.
Hapus: ditolak bila ada `booking` (FK RESTRICT).

### 4.3 `member`
| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `nama` | VARCHAR(150) | NN |
| `no_hp` | VARCHAR(20) | NN, IDX |
| `tipe_member` | VARCHAR(20) | NN, default `Reguler`, CHECK ∈ {Reguler, VIP} |
| `tanggal_daftar` | DATE | NN, default hari pendaftaran |
| `status` | VARCHAR(20) | NN, default `Aktif`, CHECK ∈ {Aktif, Nonaktif} |
| `created_at`, `updated_at` | TIMESTAMP | NULL |

Identitas bisnis member = `no_hp` (dinormalisasi). `firstOrCreate(['no_hp' => …], ['nama' => …])`. **Tidak** UNIQUE di DB (asli tidak membatasi; dua orang bisa berbagi nomor), tetapi service menormalisasi.

### 4.4 `booking_terjadwal`
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `kode_jadwal` | VARCHAR(20) | NN, UK | `SCH-` + 4–6 acak |
| `member_id` | BIGINT UNSIGNED | NN, FK → `member.id` **ON DELETE CASCADE** | |
| `lapangan_id` | BIGINT UNSIGNED | NN, FK → `lapangan.id` **ON DELETE RESTRICT** | Jadwal rutin harus dihapus/dipindahkan sebelum lapangan dihapus |
| `hari` | VARCHAR(100) | NN | `Senin`…`Minggu`, daftar dipisah koma, atau `Setiap Hari` |
| `jam_mulai` | TIME | NN | kelipatan 30 menit |
| `jam_selesai` | TIME | NN, CHECK > `jam_mulai` | |
| `tanggal_mulai_periode` | DATE | NN | |
| `tanggal_akhir_periode` | DATE | NULL | NULL = tanpa batas |
| `status` | VARCHAR(20) | NN, default `Aktif`, CHECK ∈ {Aktif, Nonaktif}, IDX | |
| `catatan` | TEXT | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

### 4.5 `booking`
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `kode_booking` | VARCHAR(50) | NN, UK | BR-16 |
| `lapangan_id` | BIGINT UNSIGNED | NN, FK → `lapangan.id` **ON DELETE RESTRICT** | |
| `tanggal` | DATE | NN | tanggal **main** |
| `jam_mulai` | TIME | NN | |
| `jam_selesai` | TIME | NN, CHECK > `jam_mulai` | |
| `nama_pemesan` | VARCHAR(150) | NN | |
| `no_hp` | VARCHAR(20) | NN | `'-'` untuk jadwal tanpa nomor |
| `sumber_booking` | VARCHAR(50) | NN, default `Landing Page`, CHECK ∈ {Landing Page, Admin, Terjadwal} | |
| `status_booking` | VARCHAR(20) | NN, default `Pending`, CHECK ∈ {Pending, Dikonfirmasi, Dibatalkan, Selesai} | |
| `status_pembayaran` | VARCHAR(20) | NN, default `Belum Bayar`, CHECK ∈ {Belum Bayar, DP, Lunas} | |
| `nominal_dibayar` | DECIMAL(12,2) | NN, default 0, CHECK ≥ 0 | ≤ `total_harga` (service) |
| `total_harga` | DECIMAL(12,2) | NN, CHECK ≥ 0 | **dihitung server** (BR-10) |
| `member_id` | BIGINT UNSIGNED | NULL, FK → `member.id` **ON DELETE SET NULL** | |
| `booking_terjadwal_id` | BIGINT UNSIGNED | NULL, FK → `booking_terjadwal.id` **ON DELETE SET NULL** | |
| `catatan` | TEXT | NULL | |
| `dibuat_oleh` | VARCHAR(100) | NN, default `Sistem` | nama/label pembuat |
| `created_by_user_id` | BIGINT UNSIGNED | NULL, FK → `users.id` **ON DELETE SET NULL** | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

Index:
- `UNIQUE uq_booking_kode (kode_booking)`
- `UNIQUE uq_booking_jadwal_tanggal (booking_terjadwal_id, tanggal)` — idempotensi generator (NULL boleh berulang di MySQL/MariaDB).
- `idx_booking_tanggal (tanggal)` · `idx_booking_status (status_booking)` · `idx_booking_lapangan_tanggal (lapangan_id, tanggal)` · `idx_booking_no_hp (no_hp)` · `idx_booking_created (created_at)` · `idx_booking_expire (status_booking, status_pembayaran, sumber_booking, created_at)`.

### 4.6 `booking_slot` *(baru — pengganti exclusion constraint)*
| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `booking_id` | BIGINT UNSIGNED | NN, FK → `booking.id` **ON DELETE CASCADE** |
| `lapangan_id` | BIGINT UNSIGNED | NN, FK → `lapangan.id` **ON DELETE RESTRICT** |
| `tanggal` | DATE | NN |
| `jam_slot` | TIME | NN — awal tiap slot 30 menit |

**`UNIQUE uq_slot (lapangan_id, tanggal, jam_slot)`** ← inti jaminan anti double-booking.
Booking 18:00–19:30 → 3 baris: 18:00, 18:30, 19:00 (slot `[mulai, selesai)`, BR-03).
Tabel ini **hanya berisi booking aktif**; booking `Dibatalkan` tidak punya baris. Dikelola eksklusif oleh `BookingService` (tidak boleh ditulis dari tempat lain).

### 4.7 `booking_pembayaran` *(baru — ledger pembayaran booking)*
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `booking_id` | BIGINT UNSIGNED | NN, FK → `booking.id` **ON DELETE CASCADE**, IDX | |
| `tanggal` | DATETIME | NN, IDX | waktu bayar (WITA) |
| `nominal` | DECIMAL(12,2) | NN, CHECK > 0 | satu baris = satu pembayaran |
| `metode_bayar` | VARCHAR(20) | NN, default `Tunai`, CHECK ∈ {Tunai, QRIS, Transfer} | |
| `catatan` | VARCHAR(255) | NULL | mis. "DP", "Pelunasan", "Saldo awal (migrasi)" |
| `user_id` | BIGINT UNSIGNED | NULL, FK → `users.id` **ON DELETE SET NULL** | |
| `petugas_nama` | VARCHAR(100) | NN, default `Sistem` | snapshot nama petugas |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

`booking.nominal_dibayar` = Σ `nominal` baris ini; `booking.status_pembayaran` diturunkan otomatis (BR-13). Setiap pembayaran dicatat lewat `BookingService::recordPayment()` di dalam `lockForUpdate`; nominal > sisa tagihan ditolak. Booking lama dengan `nominal_dibayar > 0` di-backfill satu baris (`catatan = 'Saldo awal (migrasi)'`) oleh migration.

### 4.8 `produk`
| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `kode_produk` | VARCHAR(30) | NN, UK (`PRD-0001`) |
| `kategori` | VARCHAR(50) | NN, CHECK ∈ {Bola, Makanan, Minuman} |
| `nama_produk` | VARCHAR(150) | NN |
| `harga_jual` | DECIMAL(12,2) | NN, CHECK > 0 |
| `harga_modal` | DECIMAL(12,2) | NN, CHECK ≥ 0 |
| `stok` | INT UNSIGNED | NN, default 0 (tidak pernah negatif) |
| `satuan` | VARCHAR(20) | NN, default `Pcs` |
| `status` | VARCHAR(20) | NN, default `Aktif`, CHECK ∈ {Aktif, Nonaktif}, IDX |
| `created_at`, `updated_at` | TIMESTAMP | NULL |

### 4.9 `transaksi_pos`
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `kode_transaksi` | VARCHAR(40) | NN, UK | `TRX-YYYYMMDD-XXXX` |
| `tanggal` | DATETIME | NN, IDX | waktu transaksi (WITA) |
| `booking_id` | BIGINT UNSIGNED | NULL, FK → `booking.id` **ON DELETE SET NULL** | |
| `total_belanja` | DECIMAL(12,2) | NN | = Σ item.subtotal (server) |
| `nominal_bayar` | DECIMAL(12,2) | NULL | uang diterima; default = `total_belanja` saat checkout |
| `kembalian` | DECIMAL(12,2) | NULL | `nominal_bayar − total_belanja` (dihitung server) |
| `metode_bayar` | VARCHAR(20) | NN, default `Tunai`, CHECK ∈ {Tunai, QRIS, Transfer} | |
| `user_id` | BIGINT UNSIGNED | NULL, FK → `users.id` **ON DELETE SET NULL** | |
| `kasir_nama` | VARCHAR(100) | NN | snapshot nama kasir |
| `nama_konsumen` | VARCHAR(150) | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

### 4.10 `transaksi_pos_item`
| Kolom | Tipe | Aturan | Catatan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `transaksi_pos_id` | BIGINT UNSIGNED | NN, FK → `transaksi_pos.id` **ON DELETE CASCADE** | |
| `produk_id` | BIGINT UNSIGNED | NN, FK → `produk.id` **ON DELETE RESTRICT** | |
| `qty` | INT UNSIGNED | NN, CHECK > 0 | |
| `harga_satuan` | DECIMAL(12,2) | NN | snapshot `harga_jual` |
| `harga_modal_satuan` | DECIMAL(12,2) | NULL | snapshot `harga_modal` (NULL hanya untuk data impor lama, BR-53) |
| `subtotal` | DECIMAL(12,2) | NN | `harga_satuan × qty` |

Index: `idx_item_trx (transaksi_pos_id)`, `idx_item_produk (produk_id)`.

### 4.11 `log_aktivitas`
| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `user_id` | BIGINT UNSIGNED | NULL, FK → `users.id` ON DELETE SET NULL |
| `user_nama` | VARCHAR(100) | NN (`Pelanggan Publik`, `Sistem Auto-Cancel`, `Sistem Trigger`, atau nama staf) |
| `aksi` | VARCHAR(150) | NN |
| `kategori` | VARCHAR(20) | NN, default `SYSTEM`, CHECK ∈ {AUTH, BOOKING, POS, PENGATURAN, SYSTEM} |
| `detail` | TEXT | NULL |
| `ip_address` | VARCHAR(45) | NULL |
| `created_at` | TIMESTAMP | NN |

Index: `idx_log_created (created_at)`, `idx_log_kategori_created (kategori, created_at)`, `idx_log_user (user_nama)`. Tidak ada `updated_at` (append-only).

### 4.12 `pengaturan` (key–value)
| Kolom | Tipe | Aturan |
|---|---|---|
| `key` | VARCHAR(100) | **PK** |
| `value` | TEXT | NN (boleh string kosong) |
| `deskripsi` | TEXT | NULL |
| `created_at`, `updated_at` | TIMESTAMP | NULL |

Daftar kunci: lihat `PRD.md` §9. Di-cache; flush saat simpan.

### 4.13 `galeri`
`id` PK · `url_foto` TEXT NN · `judul` VARCHAR(150) NULL · `urutan` INT default 0 · `status` VARCHAR(20) default `Aktif` CHECK ∈ {Aktif, Nonaktif} · timestamps. Index `(status, urutan)`.

### 4.14 `testimoni`
`id` PK · `nama` VARCHAR(150) NN · `platform` VARCHAR(50) default `Google Maps` CHECK ∈ {Facebook, Instagram, Google Maps, X/Twitter} · `avatar_url` TEXT NULL · `rating` TINYINT default 5 CHECK 1..5 · `komentar` TEXT NN · `urutan` INT default 0 · `status` VARCHAR(20) default `Pending` CHECK ∈ {Pending, Aktif, Nonaktif} · timestamps. Index `(status, urutan)`.

### 4.15 Tabel infrastruktur Laravel
`migrations`, `sessions` (driver `database`), `cache` & `cache_locks` (driver `database` atau `file`), `failed_jobs` (opsional). Tidak ada `password_reset_tokens` (tidak ada alur lupa sandi via email; reset oleh Super Admin).

---

## 5. Pemetaan Index PostgreSQL (Migration 07) → MySQL

| Index asli | Padanan |
|---|---|
| `profiles(id)`, `profiles(username)`, `profiles(id, role, status)` | PK `users.id`, UK `users.username`, `idx_users_role_status` |
| `booking(tanggal)` | `idx_booking_tanggal` |
| `booking(status_booking)` | `idx_booking_status` |
| `booking(id_lapangan, tanggal)` | `idx_booking_lapangan_tanggal` |
| `transaksi_pos(tanggal DESC)` | `idx_trx_tanggal (tanggal)` (MySQL 8 dapat scan terbalik) |
| `log_aktivitas(created_at DESC)` | `idx_log_created` |
| `produk(status)` | `idx_produk_status` |
| `booking_terjadwal(status)` | `idx_jadwal_status` |
| *(exclusion `no_double_booking`)* | `uq_slot (lapangan_id, tanggal, jam_slot)` |

---

## 6. Strategi Anti Double-Booking (pengganti GiST exclusion)

**Masalah.** PostgreSQL menjamin tak ada dua booking tumpang-tindih lewat `EXCLUDE USING gist`. MySQL tidak memilikinya.

**Solusi.** Karena sewa selalu kelipatan 30 menit, setiap booking dipecah menjadi slot 30 menit di `booking_slot` dengan **unique key** `(lapangan_id, tanggal, jam_slot)`. Dua booking yang beririsan *pasti* berbagi minimal satu slot → insert kedua gagal `SQLSTATE 23000`.

**Alur `BookingService::create()`** (semua dalam `DB::transaction(..., attempts: 3)`):
1. `Lapangan::lockForUpdate()->findOrFail($id)` — serialisasi per-lapangan (mengurangi deadlock & menghasilkan pesan galat yang ramah).
2. Validasi: lapangan tidak tertutup (BR-07), jam valid (BR-01/02), tanggal/jam tidak lampau (BR-08).
3. Cek tumpang-tindih (query `EXISTS` di `booking` non-batal): `jam_mulai < :selesai AND :mulai < jam_selesai` — hanya untuk pesan galat cepat.
4. Hitung `total_harga` (BR-10), set nilai default per sumber (BR-11/12).
5. `INSERT booking`.
6. `INSERT booking_slot` massal; tangkap `QueryException` kode `23000` → lempar `SlotConflictException` (rollback otomatis).
7. Setelah commit: catat log "Booking Baru" (observer `created`).

**Pembatalan / ubah jadwal**: dalam transaksi yang sama hapus slot lama → (bila bukan `Dibatalkan`) sisipkan slot baru dengan cek yang sama.

**Verifikasi integritas** (dijalankan di test & command `sorga:rebuild-slots --check`):
```sql
-- harus 0 baris: booking aktif tanpa slot lengkap
SELECT b.id
FROM booking b
LEFT JOIN booking_slot s ON s.booking_id = b.id
WHERE b.status_booking <> 'Dibatalkan'
GROUP BY b.id, b.jam_mulai, b.jam_selesai
HAVING COUNT(s.id) <> TIMESTAMPDIFF(MINUTE, b.jam_mulai, b.jam_selesai) / 30;
```

---

## 7. Query Referensi

### 7.1 Jadwal publik (setara view `public_jadwal_lapangan`, **tanpa PII**)
```sql
SELECT lapangan_id, jam_mulai, jam_selesai, status_booking
FROM booking
WHERE tanggal = :tanggal
  AND status_booking <> 'Dibatalkan';
```

### 7.2 Bentrok (untuk pesan galat & pengecualian saat edit)
```sql
SELECT EXISTS (
  SELECT 1 FROM booking
  WHERE lapangan_id = :lap AND tanggal = :tgl
    AND status_booking <> 'Dibatalkan'
    AND jam_mulai  < :selesai
    AND :mulai     < jam_selesai
    AND (:ignore_id IS NULL OR id <> :ignore_id)
);
```

### 7.3 Auto-cancel (BR-26)
```sql
UPDATE booking
SET status_booking = 'Dibatalkan',
    catatan = CONCAT(COALESCE(catatan,''), ' [Otomatis Dibatalkan: Batas Waktu Pembayaran Habis]'),
    updated_at = NOW()
WHERE status_booking = 'Pending'
  AND status_pembayaran = 'Belum Bayar'
  AND sumber_booking = 'Landing Page'
  AND (created_at < NOW() - INTERVAL 2 HOUR OR tanggal < CURDATE());
-- lalu: DELETE FROM booking_slot WHERE booking_id IN (<id yang baru dibatalkan>);
```
Implementasi di PHP: ambil `id` yang akan dibatalkan (`pluck`), `update` + `delete slots` dalam satu transaksi, catat log bila jumlah > 0.

### 7.4 Laporan
```sql
-- Omset & jam per lapangan (BR-50)
SELECT l.id, l.kode_lapangan, l.nama_lapangan,
       COUNT(b.id)                                              AS total_booking,
       COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(b.jam_selesai,b.jam_mulai)))/3600,0) AS total_jam,
       COALESCE(SUM(b.total_harga),0)                           AS revenue
FROM lapangan l
LEFT JOIN booking b
  ON b.lapangan_id = l.id
 AND b.status_booking <> 'Dibatalkan'
 AND b.tanggal BETWEEN :mulai AND :akhir
GROUP BY l.id, l.kode_lapangan, l.nama_lapangan
ORDER BY l.kode_lapangan;

-- Omset & laba POS per kategori (BR-53, BR-54)
SELECT p.kategori,
       SUM(i.qty)                                              AS qty,
       SUM(i.harga_satuan * i.qty)                             AS omset,
       SUM((i.harga_satuan - COALESCE(i.harga_modal_satuan, p.harga_modal)) * i.qty) AS profit
FROM transaksi_pos_item i
JOIN transaksi_pos t ON t.id = i.transaksi_pos_id
JOIN produk p        ON p.id = i.produk_id
WHERE DATE(t.tanggal) BETWEEN :mulai AND :akhir
GROUP BY p.kategori;
-- Aplikasi memastikan 3 baris tetap (Bola, Makanan, Minuman) dengan nilai 0 bila kosong.

-- Total POS
SELECT COALESCE(SUM(total_belanja),0) FROM transaksi_pos
WHERE DATE(tanggal) BETWEEN :mulai AND :akhir;
```
> Gunakan rentang `tanggal >= :mulai 00:00:00 AND tanggal < :akhir+1 hari` agar index terpakai (hindari `DATE()` pada kolom di produksi).

### 7.5 Ringkasan dashboard hari ini
```sql
-- booking & omset sewa
SELECT COUNT(*) AS total, COALESCE(SUM(total_harga),0) AS omset,
       COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(jam_selesai,jam_mulai)))/3600,0) AS jam
FROM booking WHERE tanggal = CURDATE() AND status_booking <> 'Dibatalkan';
-- stok menipis
SELECT COUNT(*) FROM produk WHERE status='Aktif' AND stok < 10;
```

### 7.6 Penomoran `kode_user`
```sql
SELECT COALESCE(MAX(CAST(SUBSTRING(kode_user, 5) AS UNSIGNED)), 0) + 1 FROM users;
-- dalam transaksi + lock: LOCK IN SHARE MODE / gunakan Cache::lock('kode_user')
```

---

## 8. Aturan Integritas yang Ditegakkan di Aplikasi (bukan DB)

| Aturan | Penegak |
|---|---|
| `total_harga` = durasi × tarif | `BookingService` |
| Status/pembayaran awal booking publik | `BookingService` (abaikan input klien) |
| `nominal_dibayar` ≤ `total_harga`; Lunas ⇒ sama dengan total | `BookingService` / FormRequest |
| Transisi status booking | `BookingService::transition()` |
| Role/status akun hanya diubah Super Admin | `UserPolicy` |
| Lapangan tertutup tak bisa dibooking | `BookingService` + `Lapangan::isClosedOn()` |
| Stok ≥ 0, atomik | `PosService` (`lockForUpdate`) |
| Kebijakan sandi | `PasswordRule` |
| Whitelist domain URL sosial/peta | `UrlSanitizer` |

---

## 9. Urutan Migration Laravel

```
0001 create_users_table                 (+ sessions, cache)
0002 create_pengaturan_table
0003 create_lapangan_table
0004 create_member_table
0005 create_booking_terjadwal_table
0006 create_booking_table
0007 create_booking_slot_table
0008 create_produk_table
0009 create_transaksi_pos_table
0010 create_transaksi_pos_item_table
0011 create_log_aktivitas_table
0012 create_galeri_table
0013 create_testimoni_table
0014 add_check_constraints              (DB::statement; lewati otomatis jika driver tidak mendukung)
0015 change_booking_terjadwal_lapangan_fk_to_restrict
0016 add_pembayaran_to_transaksi_pos_table (nominal_bayar, kembalian + chk_trx_bayar)
```
`down()` harus membalik urutan dan aman dijalankan ulang.

---

## 10. Pemetaan Nama Kolom (untuk porting kode & CSV impor)

| Supabase | MySQL |
|---|---|
| `lapangan.id_lapangan` | `lapangan.kode_lapangan` |
| `booking.id_booking` | `booking.kode_booking` |
| `booking.id_lapangan` | `booking.lapangan_id` |
| `booking.id_member` | `booking.member_id` |
| `booking_terjadwal.id_jadwal_tetap` | `booking_terjadwal.kode_jadwal` (+ `id`) |
| `booking_terjadwal.id_lapangan` / `id_member` | `lapangan_id` / `member_id` |
| `produk.id_produk` | `produk.kode_produk` (+ `id`) |
| `transaksi_pos.id_transaksi` | `transaksi_pos.kode_transaksi` (+ `id`) |
| `transaksi_pos.id_booking` | `transaksi_pos.booking_id` |
| `transaksi_pos.kasir` | `transaksi_pos.kasir_nama` |
| `transaksi_pos_item.id_transaksi` / `id_produk` | `transaksi_pos_id` / `produk_id` |
| `profiles.id_user` | `users.kode_user` |
| `profiles.nama/username/role/status/must_change_password` | sama pada `users` |
| `log_aktivitas.id_log` | `log_aktivitas.id` |
| `galeri.id_foto` | `galeri.id` |
| `testimoni.id_testimoni` | `testimoni.id` |
