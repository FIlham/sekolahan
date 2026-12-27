<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);
    }

    public function test_mengaktifkan_satu_tahun_ajaran_menonaktifkan_yang_lain(): void
    {
        $old = AcademicYear::factory()->active()->create();

        $id = $this->postJson('/api/academic-years', ['name' => '2027/2028', 'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30', 'is_active' => true])->assertCreated()->json('id');
        $this->assertSame([$id], AcademicYear::where('is_active', true)->pluck('id')->all());

        $this->putJson("/api/academic-years/{$old->id}", ['name' => $old->name, 'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30', 'is_active' => true])->assertOk();
        $this->assertSame([$old->id], AcademicYear::where('is_active', true)->pluck('id')->all());
    }

    public function test_menolak_nama_ganda_dan_tanggal_terbalik(): void
    {
        $year = AcademicYear::factory()->create();

        $this->postJson('/api/academic-years', ['name' => $year->name, 'starts_on' => '2027-07-01',
            'ends_on' => '2027-06-30'])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['name', 'ends_on']);
    }

    public function test_tahun_ajaran_yang_punya_kelas_tidak_bisa_dihapus(): void
    {
        $used = Classroom::factory()->create()->academicYear;
        $unused = AcademicYear::factory()->create();

        $this->deleteJson("/api/academic-years/{$used->id}")->assertConflict();
        $this->deleteJson("/api/academic-years/{$unused->id}")->assertNoContent();

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }
}
