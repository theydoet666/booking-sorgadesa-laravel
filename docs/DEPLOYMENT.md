# DEPLOYMENT.md — Panduan Deploy

Target: `https://sorgadesa.belega.id/` · PHP ≥ 8.3 · MySQL ≥ 8.0.16 / MariaDB ≥ 10.6 · Zona waktu WITA.
Tanpa queue worker pada v1 (PDF dibuat sinkron), jadi hanya **cron** yang dibutuhkan.

## 1. Prasyarat Server
- Ekstensi PHP: `pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo, gd (atau imagick), intl, bcmath, zip`.
- `bcmath` **wajib** (perhitungan uang POS).
- `memory_limit ≥ 256M` (dompdf), `upload_max_filesize ≥ 6M`, `post_max_size ≥ 8M`.
- Akses cron. SSH sangat disarankan; tanpa SSH lihat §3.4.

## 2. Persiapan Build (di komputer lokal / CI)
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # hasil: public/build
php artisan config:clear
```
Shared hosting biasanya tidak punya Node. **Build aset di lokal**, lalu unggah `public/build`.

## 3. Opsi A — cPanel / Shared Hosting

### 3.1 Tata letak yang aman
Aplikasi di **luar** `public_html`; hanya isi `public/` yang terbuka ke web.
```
/home/USER/
├─ sorga-app/                 ← seluruh proyek (app, bootstrap, config, vendor, storage, .env …)
└─ public_html/               ← document root domain sorgadesa.belega.id
   ├─ index.php               ← salinan public/index.php (path disesuaikan)
   ├─ .htaccess
   ├─ build/                  ← aset Vite
   ├─ favicon.*, robots.txt
   └─ storage → ../sorga-app/storage/app/public   (symlink)
```
Bila domain bisa diarahkan langsung ke `sorga-app/public` (Domains → Document Root), cara itu paling sederhana dan tidak perlu menyalin berkas.

`public_html/index.php` (jika menyalin):
```php
require __DIR__.'/../sorga-app/vendor/autoload.php';
$app = require_once __DIR__.'/../sorga-app/bootstrap/app.php';
```

### 3.2 Langkah
1. Buat database + pengguna MySQL di cPanel (hak penuh pada database itu). Catat host, nama DB, user, sandi.
2. Unggah proyek ke `~/sorga-app` (zip lalu ekstrak, atau `git pull` bila ada SSH). Jangan unggah `node_modules` atau `.env` lokal.
3. Salin `.env.example` → `.env` dan isi (lihat `.env.example`). `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` via `php artisan key:generate --force`.
4. Atur izin: `storage` dan `bootstrap/cache` dapat ditulis (`chmod -R 775`).
5. Jalankan:
   ```bash
   cd ~/sorga-app
   php artisan migrate --force
   php artisan db:seed --class=PengaturanSeeder --force
   php artisan db:seed --class=SuperAdminSeeder --force   # butuh SEED_ADMIN_* di .env
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. **Hapus** `SEED_ADMIN_PASSWORD` dari `.env` setelah seeding, lalu login dan ganti sandi.
7. Aktifkan SSL (AutoSSL / Let's Encrypt). Pastikan HTTPS redirect aktif (`.htaccess`).

### 3.3 `.htaccess` (document root)
```apache
<IfModule mod_rewrite.c>
  RewriteEngine On

  # 1. Paksa HTTPS
  RewriteCond %{HTTPS} off
  RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

  # 2. Front controller Laravel
  RewriteCond %{HTTP:Authorization} .
  RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^ index.php [L]
</IfModule>

# Cegah akses berkas sensitif
<FilesMatch "^\.(env|git)|composer\.(json|lock)$">
  Require all denied
</FilesMatch>

# Cache aset statis 1 tahun (nama berkas Vite ber-hash)
<IfModule mod_headers.c>
  <FilesMatch "\.(js|css|svg|png|jpg|jpeg|webp|woff2|ico)$">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </FilesMatch>
</IfModule>

<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml
</IfModule>
```
Header keamanan **tidak** diulang di sini; sudah dikirim middleware `SecurityHeaders` agar konsisten di semua lingkungan.

### 3.4 Cron
Di cPanel → *Cron Jobs*, tiap menit:
```
* * * * * /usr/local/bin/php /home/USER/sorga-app/artisan schedule:run >> /dev/null 2>&1
```
Jika hosting hanya mengizinkan interval 5 menit, tetap aman karena job paling cepat berjalan tiap 30 menit.
Tanpa akses cron sama sekali: jadwalkan lewat layanan eksternal yang memanggil URL terproteksi token (**tidak disarankan** untuk v1).

### 3.5 Pembaruan versi (zero-downtime sederhana)
```bash
cd ~/sorga-app
php artisan down --retry=60
git pull origin main          # atau unggah zip rilis
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
Selalu **backup database** sebelum `migrate`.

## 4. Opsi B — VPS (Ubuntu + Nginx)

```nginx
server {
    server_name sorgadesa.belega.id;
    root /var/www/sorga-app/public;
    index index.php;
    client_max_body_size 8M;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known).* { deny all; }
    location ~* \.(js|css|png|jpg|jpeg|webp|svg|woff2|ico)$ { expires 1y; access_log off; add_header Cache-Control "public, immutable"; }
}
```
- `certbot --nginx -d sorgadesa.belega.id`
- Cron: `* * * * * www-data cd /var/www/sorga-app && php artisan schedule:run >> /dev/null 2>&1`
- Pemilik berkas: `chown -R www-data:www-data storage bootstrap/cache`
- Opsional: OPcache aktif, `php artisan optimize`.

## 5. Zona Waktu MySQL
Di `config/database.php` koneksi `mysql`: `'timezone' => '+08:00'`. Ini menjaga `NOW()`/`CURDATE()` selaras dengan `Asia/Makassar` tanpa perlu tabel zona waktu server.

## 6. Backup & Pemulihan
Skrip `~/backup-sorga.sh`:
```bash
#!/usr/bin/env bash
set -euo pipefail
STAMP=$(date +%Y%m%d-%H%M)
DIR=$HOME/backups; mkdir -p "$DIR"
mysqldump --single-transaction --routines --default-character-set=utf8mb4 \
  -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$DIR/sorga-db-$STAMP.sql.gz"
tar -czf "$DIR/sorga-files-$STAMP.tar.gz" -C "$HOME/sorga-app/storage/app" public
find "$DIR" -type f -mtime +14 -delete      # simpan 14 hari
```
Cron harian 02:30 WITA. Salin backup ke luar server (Google Drive/rclone/S3). **Uji pemulihan** minimal sekali per kuartal:
```bash
gunzip < sorga-db-YYYYMMDD-HHMM.sql.gz | mysql -u USER -p DB_BARU
```

## 7. Cutover dari Sistem Lama (jika sudah berjalan)
1. Bekukan perubahan di sistem lama (umumkan jendela perawatan singkat).
2. Ekspor data Supabase → impor (`MIGRATION_MAP.md` §6) di **staging** dulu; rekonsiliasi.
3. Jalankan UAT (`PRD.md` §13.2) di staging.
4. Jadwalkan cutover di jam sepi (mis. 02:00–05:00 WITA): ekspor ulang delta → impor produksi → `sorga:rebuild-slots --check`.
5. Arahkan DNS/domain ke server baru; pantau `storage/logs` dan log aktivitas 24 jam.
6. Pertahankan Supabase **read-only** minimal 14 hari sebagai cadangan, lalu matikan.
7. Perbarui Google Search Console (sitemap) dan tautan di media sosial bila perlu.

## 8. Daftar Periksa Go-Live
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` https
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `.env` di luar document root dan tidak dapat diunduh (uji `https://domain/.env` → 403/404)
- [ ] `SEED_ADMIN_PASSWORD` sudah dihapus dari `.env`; sandi Super Admin sudah diganti
- [ ] `storage:link` ada dan gambar tampil
- [ ] Cron berjalan (`bookings:expire-pending` terbukti memicu: cek log aktivitas)
- [ ] Backup harian aktif dan **uji pulih** berhasil
- [ ] HTTPS valid, header keamanan terlihat (`curl -I`)
- [ ] Booking uji end-to-end (publik → konfirmasi → laporan)
- [ ] Ekspor PDF dan CSV berfungsi
- [ ] Koordinat & nomor WA pada pengaturan sudah benar
- [ ] Lighthouse mobile memenuhi target
- [ ] Google Search Console: sitemap terkirim

## 9. Pemecahan Masalah Umum
| Gejala | Penyebab umum | Solusi |
|---|---|---|
| 500 setelah deploy | Izin `storage`, cache lama, `.env` kosong | `chmod -R 775 storage bootstrap/cache`; `php artisan optimize:clear` |
| Gambar tidak tampil | `storage:link` belum ada / symlink tidak didukung | Buat symlink manual atau salin `storage/app/public` ke `public_html/storage` |
| Waktu bergeser 8 jam | Zona waktu DB tidak diset | `timezone => '+08:00'`, `APP_TIMEZONE=Asia/Makassar` |
| Booking pending tidak otomatis batal | Cron belum jalan | Cek crontab dan `php artisan schedule:list` |
| PDF kehabisan memori | `memory_limit` kecil / logo besar | Naikkan `memory_limit`; kecilkan logo |
| `SQLSTATE[HY000] 1298 Unknown time zone` | Memakai nama zona di koneksi | Pakai offset `+08:00` |
| `CHECK` constraint tidak ditegakkan | MySQL < 8.0.16 / MariaDB < 10.2 | Naikkan versi; validasi aplikasi tetap melindungi |
| 419 Page Expired | Sesi kedaluwarsa / cookie | Cek `SESSION_DOMAIN`, HTTPS, sinkron jam server |
