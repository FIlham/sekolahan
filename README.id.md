# Sistem Administrasi Sekolah

🌐 **Bahasa Indonesia** · [English](README.md)

Aplikasi web administrasi sekolah: data siswa dan penempatan kelas, presensi harian per kelas,
serta tagihan SPP/biaya lain beserta pembayaran, kuitansi, dan audit log. Antarmuka web dan API
JSON berada dalam satu aplikasi Laravel; autentikasi API memakai Sanctum token dengan hak akses
berbasis peran dan abilities per domain.

## Fitur

- **Siswa** — CRUD siswa, filter status/kelas/pencarian, dan impor massal CSV/XLSX (maks. 2.000
  baris, 5 MB, sel maks. 1.000 karakter) yang bersifat atomik: satu baris salah, semua dibatalkan.
- **Kelas & penempatan** — tahun ajaran (satu aktif), kelas per tahun ajaran, wali kelas, penempatan
  dan pindah kelas dalam tahun ajaran yang sama.
- **Presensi** — sesi per kelas per tanggal, pengisian oleh wali kelas/admin, rekap per rentang
  tanggal. Modul dapat dimatikan (`MODULE_ATTENDANCE=false` → endpoint menjawab 404).
- **Tagihan (billing)** — jenis tagihan, generate tagihan idempoten per periode, pembayaran cicilan
  dengan kunci transaksi, pembatalan pembayaran beralasan, laporan tunggakan, dashboard keuangan,
  dan halaman kuitansi. Modul dapat dimatikan (`MODULE_BILLING=false`).
- **Pengguna & peran** — lima peran: `admin`, `bendahara`, `guru`, `kepsek`, `ortu` (orang tua hanya
  melihat tagihan anaknya). Nonaktifkan pengguna = semua tokennya langsung dicabut.
- **Audit log** — pembuatan/pembaruan pengguna, pembayaran & pembatalannya, perubahan settings,
  dan impor siswa tercatat di tabel `audit_logs`.
- **Halaman operasional** — login, ringkasan, siswa, presensi, tagihan, buat tagihan, kuitansi
  cetak A5, dan tagihan anak; responsif untuk HP dan desktop.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP ^8.3, Laravel 13, Sanctum 4 |
| Database | SQLite (lokal/default) atau MariaDB/MySQL |
| Frontend | Blade + Tailwind CSS 4 + Vite 8 (JavaScript vanilla, tanpa framework FE) |
| Impor spreadsheet | OpenSpout (CSV/XLSX) |
| Tes & CI | PHPUnit 12, Pint, GitHub Actions (PHP 8.3 & 8.5, SQLite + MariaDB) |

## Prasyarat

- PHP ^8.3 dengan ekstensi: `pdo_sqlite` atau `pdo_mysql`, `zip`, `mbstring`, `xml`, `ctype`,
  `fileinfo`, `openssl`, `tokenizer`, `bcmath`, `json`
- Composer 2
- Node.js 20.19+ atau 22.12+ (untuk build aset; tidak dibutuhkan saat runtime production)
- Database SQLite (berkas) atau MariaDB/MySQL

## Mulai (Lokal)

```bash
git clone <url-remote-repo>
cd sekolahan

composer setup            # install PHP + JS deps, buat .env, generate key, migrate, build aset
php artisan migrate       # bila setup dilewati sebagian
composer run dev          # serve + queue + Vite (atau: php artisan serve — dan npm run dev)
```

Buka <http://localhost:8000>, lalu:

```bash
php artisan migrate:fresh --seed   # HANYA local/testing: data demo + 20 siswa contoh
```

Akun demo (muncul sebagai tombol di halaman login **hanya pada mode local**):

| Peran | Email | Password |
| --- | --- | --- |
| admin / bendahara / guru / kepsek / ortu | `{peran}@demo.test` | `password` |

> Seeder demo **menolak jalan** di luar environment `local`/`testing`. Jangan pernah
> `migrate:fresh --seed` di server klien/production.

Halaman uji tanpa desain tersedia di `/uji` (404 di production) untuk memeriksa API yang sama.

## Deployment — Production

### 1. Siapkan server

- Web server (Nginx/Apache) dengan document root menunjuk ke direktori **`public/`**, PHP-FPM
  ^8.3, HTTPS aktif (Let's Encrypt dsb.).
- Izin tulis untuk user proses PHP-FPM pada `storage/` dan `bootstrap/cache/`
  (mis. `chown -R www-data:www-data storage bootstrap/cache && chmod -R 775 storage bootstrap/cache`).

### 2. Ambil kode dan bangun aset

```bash
git clone <url-remote-repo> /var/www/sekolahan && cd /var/www/sekolahan
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build        # menghasilkan public/build/ (tanpa ini muncul "Vite manifest…")
```

Tanpa `npm run build`, semua halaman web gagal dengan
`Unable to locate file in Vite manifest`. Build hanya perlu dijalankan di server build/CI —
hasil `public/build/` dapat ikut terdeploy.

### 3. Konfigurasi `.env` production

```bash
cp .env.example .env
php artisan key:generate       # SEKALI saja, sebelum data ada — jangan generate ulang setelah live
```

Isi minimal (`APP_DEBUG=true` dan `LOG_LEVEL=debug` bawaan contoh **wajib diubah**):

| Variabel | Nilai production |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://domain-sekolah` (tanpa slash akhir) |
| `APP_NAME`, `APP_TIMEZONE` | nama sekolah; `Asia/Jakarta` / `Asia/Makassar` / `Asia/Jayapura` |
| `DB_CONNECTION` | `sqlite` (default) atau `mariadb`/`mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | bila bukan SQLite |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` (bawaan) — tabelnya dibuat migrasi |
| `LOG_LEVEL` | `warning` |
| `SCHOOL_NAME`, `SCHOOL_NPSN`, `SCHOOL_ADDRESS`, `SCHOOL_PHONE` | profil awal sekolah (dapat diubah admin lewat API settings) |
| `MODULE_ATTENDANCE`, `MODULE_BILLING` | `true`/`false` sesuai kebutuhan |
| `BCRYPT_ROUNDS` | `12` |

Catatan: token API memakai Bearer token same-origin (cookie stateful Sanctum tidak dipakai
frontend), jadi `SANCTUM_STATEFUL_DOMAINS` tidak wajib; bila kelak frontend dipisah domain,
atur variabel itu mengikuti domain frontend.

### 4. Migrasi dan admin pertama

```bash
php artisan migrate --force
php artisan school:create-admin   # interaktif; password wajib kuat (lihat Keamanan)
```

### 5. Optimalisasi cache

```bash
php artisan config:cache
php artisan view:cache
php artisan event:cache
```

> **Jangan** `php artisan route:cache` — `routes/web.php` memakai closure sehingga tidak bisa
> di-cache. Ini disengaja dan aman; rute API tetap cepat.

Saat ini tidak ada job antrean terjadwal (tidak ada `dispatch`/job dan scheduler hanya berisi
command `inspire` bawaan), jadi **queue worker dan cron scheduler belum diperlukan**.
Bila nanti ditambah job/schedule, jalankan worker (`php artisan queue:work`) dan cron Laravel.

### 6. Verifikasi setelah deploy

```bash
php artisan test --compact       # seluruh suite (SQLite in-memory) harus hijau
curl -I https://domain-sekolah/up            # health check Laravel → 200
curl -I https://domain-sekolah/login         # halaman login; tombol demo TIDAK boleh muncul
curl -I https://domain-sekolah/login | grep -iE 'x-frame-options|x-content-type-options|content-security-policy'
```

### 7. Pembaruan versi berikutnya

```bash
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan view:cache && php artisan event:cache
# restart PHP-FPM bila perlu; pengguna login ulang (token lama kedaluwarsa maks. 12 jam)
```

## Konfigurasi & perilaku

- **Profil & modul sekolah** disimpan di tabel `settings` dan menimpa `config/school.php`.
  Admin mengelola lewat `GET/PUT /api/settings`; nilai `null` pada suatu kunci menghapus override
  sehingga kembali ke nilai `.env`/`config`.
- **Kebijakan password**: minimal 8 karakter dengan huruf besar-kecil, angka, dan simbol
  (`Password::defaults()`). Password lama yang lemah tetap bisa login, tetapi setiap password
  baru/pergantian wajib memenuhi kebijakan ini.
- **Keamanan yang terpasang**: throttle login per email+IP (5/menit) dan per IP (60/menit);
  throttle ganti password 5/menit; token Sanctum ber-abilities per domain sesuai peran,
  kedaluwarsa 12 jam, dicabut saat logout/ganti password/nonaktifkan pengguna; header
  `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`,
  dan CSP ketat di production (`app/Http/Middleware/SecurityHeaders.php`); semua query
  ter-parameterisasi; output Blade ter-escape.
- **Rate limit & error API**: `401` belum login, `403` peran/abilities, `404` modul nonaktif
  atau data tidak ada, `409` konflik bisnis (mis. kelas masih ada siswa), `422` validasi,
  `429` terlalu banyak percobaan.

## API (ringkas)

Base path `/api`, autentikasi `Authorization: Bearer <token>` dari `POST /api/login`.
Matriks lengkap peran per endpoint diuji otomatis di `tests/Feature/EndpointAccessTest.php`.

```bash
curl -s https://domain-sekolah/api/login \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"admin@demo.test","password":"password"}'
# → {"token":"…","user":{…}}
```

Endpoint utama: `me` (+ `PUT me/password`), `users`, `settings`, `academic-years`, `classrooms`
(+ `enrollments`, `attendance`, `attendance-recap`, `attendance-sessions`), `students`
(+ `students/import`), `fee-types`, `invoices` (+ `generate`, `outstanding`, `payments`),
`payments/{id}/void`, `dashboard`, `logout`.

## Tes & kualitas

```bash
php artisan test --compact                       # atau composer test
vendor/bin/pint --dirty --format agent           # format kode yang berubah
composer audit                                   # cek kerentanan dependensi
```

CI (`.github/workflows/tests.yml`) menjalankan Pint, `composer audit`, dan seluruh suite pada
PHP 8.3/8.5 dengan SQLite dan MariaDB.

## Troubleshooting

| Gejala | Sebab & perbaikan |
| --- | --- |
| `Unable to locate file in Vite manifest` | Aset belum dibangun → `npm install && npm run build` (atau `npm run dev` saat pengembangan) |
| Halaman error 500 di production | `APP_DEBUG` jangan `true`; periksa `storage/logs/laravel.log`, izin `storage/` |
| Login selalu gagal padahal sandi benar | Pastikan akun aktif; perhatikan throttle (429) dan `APP_URL` |
| Tombol demo masih muncul | `APP_ENV` masih `local` — ubah ke `production` |
| Modul presensi/tagihan menjawab 404 | Modul dimatikan di settings/`.env` (`MODULE_ATTENDANCE`/`MODULE_BILLING`) |
| Impor ditolak | CSV/XLSX saja, maks. 5 MB / 2.000 baris / sel 1.000 karakter; kolom wajib `nis,nama,jenis_kelamin` |

## Struktur proyek

```text
app/Http/Controllers/Api/   Controller API per resource (otorisasi di middleware route)
app/Http/Requests/          Form Request (validasi + aturan bisnis silang)
app/Models/                 Model Eloquent ($fillable eksplisit)
app/Services/               BillingService, StudentImporter, SchoolSettings, AuditLogger
app/Enums/                  Role, StudentStatus
database/migrations/  database/factories/  database/seeders/
resources/views/pages/      Halaman web (Blade)   resources/js/  JS vanilla per halaman
routes/api.php              Seluruh rute API     routes/web.php  Halaman web + /uji
tests/Feature/              Tes fitur (matriks akses, billing, presensi, impor, …)
```

## Lisensi

Belum ada berkas `LICENSE` — proyek internal milik pemilik repo. Tentukan lisensi sebelum
repo dibagikan ke pihak lain.
