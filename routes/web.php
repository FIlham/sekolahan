<?php

use App\Services\SchoolSettings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

$schoolProfile = static function (): array {
    $fallback = [
        'name' => config('school.school.name') ?: config('app.name', 'Sistem Administrasi Sekolah'),
        'npsn' => config('school.school.npsn'),
        'address' => config('school.school.address'),
        'phone' => config('school.school.phone'),
    ];

    try {
        if (! Schema::hasTable('settings')) {
            return $fallback;
        }

        $school = app(SchoolSettings::class)->all()['school'];

        return [
            'name' => $school['name'] ?: $fallback['name'],
            'npsn' => $school['npsn'] ?? $fallback['npsn'],
            'address' => $school['address'] ?? $fallback['address'],
            'phone' => $school['phone'] ?? $fallback['phone'],
        ];
    } catch (Throwable) {
        return $fallback;
    }
};

$renderPage = static fn (string $view, array $data = []) => view($view, [
    'school' => $schoolProfile(),
    ...$data,
]);

Route::get('/', fn () => $renderPage('pages.login'))->name('home');
Route::get('/login', fn () => $renderPage('pages.login'))->name('login');
Route::get('/ringkasan', fn () => $renderPage('pages.ringkasan'))->name('ringkasan');
Route::get('/siswa', fn () => $renderPage('pages.siswa'))->name('siswa');
Route::get('/presensi', fn () => $renderPage('pages.presensi'))->name('presensi');
Route::get('/tagihan', fn () => $renderPage('pages.tagihan'))->name('tagihan');
Route::get('/tagihan/buat', fn () => $renderPage('pages.tagihan-buat'))->name('tagihan.buat');
Route::get('/kuitansi/{receipt}', fn (string $receipt) => $renderPage('pages.kuitansi', ['receipt' => $receipt]))->name('kuitansi');
Route::get('/tagihan-anak', fn () => $renderPage('pages.tagihan-anak'))->name('tagihan-anak');

/** Halaman uji tanpa desain, memakai API yang sama. Tidak tersedia di production. */
Route::get('/uji', function () {
    abort_if(app()->isProduction(), 404);

    return view('uji');
});
