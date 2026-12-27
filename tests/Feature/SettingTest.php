<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);
    }

    public function test_nilai_awal_dari_config_ditimpa_oleh_database_dan_kembali_bila_dikosongkan(): void
    {
        config(['school.school.name' => 'Nama dari env']);

        $this->getJson('/api/settings')->assertOk()->assertJsonPath('school.name', 'Nama dari env');
        $this->putJson('/api/settings', ['school' => ['name' => 'SMP Contoh']])
            ->assertOk()->assertJsonPath('school.name', 'SMP Contoh')->assertJsonPath('modules.billing', true);
        $this->putJson('/api/settings', ['school' => ['name' => null]])
            ->assertOk()->assertJsonPath('school.name', 'Nama dari env');
    }

    public function test_mematikan_modul_menutup_endpointnya_dan_menyalakannya_membuka_lagi(): void
    {
        $this->getJson('/api/invoices')->assertOk();

        $this->putJson('/api/settings', ['modules' => ['billing' => false]])->assertOk();
        $this->getJson('/api/invoices')->assertNotFound();

        $this->putJson('/api/settings', ['modules' => ['billing' => true]])->assertOk();
        $this->getJson('/api/invoices')->assertOk();
    }

    public function test_menolak_kunci_yang_tidak_dikenal(): void
    {
        $this->putJson('/api/settings', ['modules' => ['rapor' => true]])
            ->assertUnprocessable()->assertJsonValidationErrors('modules');
        $this->putJson('/api/settings', [])->assertUnprocessable();

        $this->assertDatabaseEmpty('settings');
    }

    public function test_perubahan_masuk_audit_log_hanya_bila_nilainya_berubah(): void
    {
        $this->putJson('/api/settings', ['modules' => ['billing' => false, 'attendance' => true]])->assertOk();
        $this->putJson('/api/settings', ['modules' => ['billing' => false]])->assertOk();

        $log = DB::table('audit_logs')->where('action', 'settings.updated')->sole();
        $this->assertSame(['from' => ['modules.billing' => true], 'to' => ['modules.billing' => false]],
            json_decode($log->meta, true));
    }
}
