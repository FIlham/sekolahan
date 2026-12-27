<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebPagesTest extends TestCase
{
    public function test_semua_halaman_web_merender_http_200(): void
    {
        $paths = [
            '/',
            '/login',
            '/ringkasan',
            '/siswa',
            '/presensi',
            '/tagihan',
            '/tagihan/buat',
            '/kuitansi/KW-2026-000001',
            '/tagihan-anak',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        }
    }

    public function test_tombol_demo_login_tidak_tampil_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/login')->assertOk()->assertDontSee('Akun demo');
    }

    public function test_tombol_demo_login_tampil_di_mode_local(): void
    {
        $this->app['env'] = 'local';

        $this->get('/login')->assertOk()->assertSee('Akun demo');
    }
}
