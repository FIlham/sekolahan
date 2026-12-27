<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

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
            $this->get($path)->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'same-origin');
        }
    }

    public function test_tombol_demo_login_tidak_tampil_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/login')->assertOk()->assertDontSee('Akun demo');
    }

    public function test_csp_dikirim_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/login')->assertOk()
            ->assertHeader('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
    }

    public function test_tombol_demo_login_tampil_di_mode_local(): void
    {
        $this->app['env'] = 'local';

        $this->get('/login')->assertOk()->assertSee('Akun demo');
    }
}
