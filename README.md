# Dokumentasi Konversi — Sorga Desa Belega ke Laravel + MySQL

Paket dokumen untuk mengonversi `booking-sorgadesa` (React + Supabase) menjadi aplikasi Laravel + MySQL dengan bantuan AI coding agent (Antigravity).

## Isi

| Berkas | Fungsi | Dibaca oleh |
|---|---|---|
| `PRD.md` | Kebutuhan produk, aturan bisnis (BR), kebutuhan fungsional (FR), deviasi dari sistem asli | Semua |
| `Agent.md` | Aturan kerja, arsitektur, invarian, pola kode, larangan untuk AI agent | Agent (salin sebagai `AGENTS.md`) |
| `ERD.md` | Diagram ER, kamus data, strategi anti double-booking, query referensi | Semua |
| `database/schema.mysql.sql` | DDL referensi (sudah divalidasi di MariaDB 10.11) | Agent, DBA |
| `ANTIGRAVITY_PROMPT.md` | Prompt utama + 11 prompt fase + audit + prompt perbaikan | Anda → Antigravity |
| `ROUTES.md` | URL, peran, kontrak endpoint, matriks otorisasi | Agent, QA |
| `MIGRATION_MAP.md` | Padanan Supabase → Laravel, daftar periksa paritas, impor data | Agent |
| `TESTING.md` | 123 kasus uji + hasil validasi skema | Agent, QA |
| `DEPLOYMENT.md` | Deploy cPanel/VPS, backup, cutover, go-live | DevOps |
| `.env.example` | Template environment | Semua |

## Langkah Cepat

1. Buat repo kosong `booking-sorgadesa-laravel`.
2. Taruh `Agent.md` (dan salinannya `AGENTS.md`) di root; semua berkas lain di `docs/`; `schema.mysql.sql` di `database/`.
3. Siapkan DB lokal `sorga` dan `sorga_test`.
4. Buka di Antigravity (mode Planning), tempel **Bagian A** dari `ANTIGRAVITY_PROMPT.md`, lalu kirim Fase 0 sampai 10 satu per satu.
5. Jalankan **Bagian C** (audit paritas) setelah Fase 10.

## Urutan Baca untuk Manusia
`PRD.md` §1–3 → §6 (aturan bisnis) → Lampiran B → `ERD.md` §2, §6 → `ANTIGRAVITY_PROMPT.md`.

## Keputusan Utama Konversi (ringkas)
- **Anti double-booking tanpa exclusion constraint**: tabel `booking_slot` dengan UNIQUE `(lapangan_id, tanggal, jam_slot)` + kunci baris lapangan (teruji).
- **RLS → Policy/Gate**; **trigger → Service**; **pg_cron → Laravel Scheduler**.
- **Login by username**; sandi acak untuk staf baru; tanpa kredensial bawaan.
- **25 deviasi/perbaikan** dari sistem asli didokumentasikan di `PRD.md` Lampiran B.
