<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeeTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_membuat_dan_mengubah_jenis_tagihan(): void
    {
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);

        $id = $this->postJson('/api/fee-types', ['name' => 'Kegiatan', 'amount' => 50000, 'frequency' => 'once'])
            ->assertCreated()->json('id');

        $this->putJson("/api/fee-types/{$id}", ['name' => 'Kegiatan Wisata', 'amount' => 75000, 'frequency' => 'once'])
            ->assertOk();

        $this->assertSame('Kegiatan Wisata', FeeType::findOrFail($id)->name);
    }

    public function test_nama_jenis_tagihan_tidak_boleh_duplikat(): void
    {
        FeeType::factory()->create(['name' => 'SPP']);
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);

        $this->postJson('/api/fee-types', ['name' => 'SPP', 'amount' => 1000, 'frequency' => 'monthly'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_jenis_tagihan_yang_sudah_dipakai_tidak_bisa_dihapus(): void
    {
        $fee = FeeType::factory()->create();
        Invoice::factory()->for($fee)->create();
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);

        $this->deleteJson("/api/fee-types/{$fee->id}")->assertStatus(409);

        $this->assertDatabaseHas('fee_types', ['id' => $fee->id]);
    }

    public function test_guru_tidak_bisa_mengelola_jenis_tagihan(): void
    {
        Sanctum::actingAs(User::factory()->role(Role::Guru)->create(), ['*']);

        $this->postJson('/api/fee-types', [])->assertForbidden();
    }
}
