# Backend Sistem Administrasi Sekolah

REST API Laravel 13 (PHP 8.3+), satu instalasi per sekolah. Kebutuhan lengkap ada di folder `PRD/`.

## Pasang untuk pengembangan

    composer install
    cp .env.example .env && php artisan key:generate
    php artisan migrate:fresh --seed
    php artisan test

Akun demo (password: `password`): admin@demo.test, bendahara@demo.test,
guru@demo.test, kepsek@demo.test, ortu@demo.test

`migrate:fresh` menghapus semua data. Jangan jalankan di server klien.

## Pasang di sekolah

1. Atur database MySQL/MariaDB, `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_TIMEZONE` di `.env`.
2. `php artisan migrate --force`
3. `php artisan school:create-admin` untuk membuat admin pertama.

## Impor siswa

`POST /api/students/import` dengan `file` (.csv/.xlsx, maksimal 5 MB dan 2.000 baris) dan `academic_year_id`.

| Kolom | Wajib | Isi |
| --- | --- | --- |
| nis | ya | Format sebagai teks di Excel bila diawali nol |
| nama | ya | |
| jenis_kelamin | ya | L atau P |
| nisn | tidak | 10 digit |
| tanggal_lahir | tidak | YYYY-MM-DD atau DD/MM/YYYY |
| kelas | tidak | Nama kelas yang sudah dibuat; butuh `academic_year_id` |

Satu baris salah membatalkan seluruh impor. Siswa dengan NIS yang sudah ada tidak ditimpa.

## Belum ada

Backup, skrip update, dan server demo (PRD tahap 8). Di luar MVP: PPDB, rapor,
jadwal pelajaran, kepegawaian, payment gateway, dan notifikasi WhatsApp.
