# Boilerplate Backend Sistem Administrasi Sekolah (Laravel 13, PHP 8.3+)

Ini lapisan file untuk ditimpa ke proyek Laravel BARU, bukan proyek utuh.

    composer create-project laravel/laravel sekolah
    cd sekolah
    php artisan install:api          # Sanctum + routes/api.php
    cp -r /path/boilerplate/. .      # timpa (README ikut tertimpa)
    # atur DB di .env (MySQL/MariaDB), APP_ENV=local
    php artisan migrate:fresh --seed
    php artisan test

Akun demo (password: password): admin@demo.test, bendahara@demo.test,
guru@demo.test, kepsek@demo.test, ortu@demo.test

## Status
Hanya dicek sintaks (php -l). Belum pernah dijalankan di Laravel sungguhan.

## Belum ada
Manajemen pengguna, CRUD tahun ajaran/kelas/jenis tagihan, update siswa,
penempatan kelas, impor Excel, pengaturan sekolah, rekap presensi.

`migrate:fresh` menghapus semua data. Jangan jalankan di server klien.
