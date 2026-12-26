<?php

namespace Tests\Feature;

use Tests\TestCase;

class TestPageTest extends TestCase
{
    public function test_halaman_uji_tersedia_di_luar_production(): void
    {
        $this->get('/uji')->assertOk()->assertSee('Halaman uji Sekolahan');
    }

    public function test_halaman_uji_menghasilkan_404_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/uji')->assertNotFound();
    }
}
