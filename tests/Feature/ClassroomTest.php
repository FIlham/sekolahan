<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClassroomTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(Role $role): User
    {
        return Sanctum::actingAs(User::factory()->role($role)->create(), ['*']);
    }

    public function test_nama_kelas_unik_per_tahun_ajaran(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = Classroom::factory()->create(['name' => 'VII-A']);
        $payload = ['name' => 'VII-A', 'grade_level' => 7];

        $this->postJson('/api/classrooms', [...$payload, 'academic_year_id' => $classroom->academic_year_id])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('name');
        $this->postJson('/api/classrooms', [...$payload, 'academic_year_id' => AcademicYear::factory()->create()->id])
            ->assertCreated();
        $this->putJson("/api/classrooms/{$classroom->id}", $payload)->assertOk();
    }

    public function test_wali_kelas_harus_guru_yang_aktif(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = Classroom::factory()->create();
        $assign = fn (User $user) => $this->putJson("/api/classrooms/{$classroom->id}",
            ['name' => 'VII-A', 'grade_level' => 7, 'homeroom_teacher_id' => $user->id]);

        $assign(User::factory()->role(Role::Bendahara)->create())->assertUnprocessable();
        $assign(User::factory()->role(Role::Guru)->inactive()->create())
            ->assertJsonValidationErrors(['homeroom_teacher_id' => 'Wali kelas harus guru yang aktif.']);

        $teacher = User::factory()->role(Role::Guru)->create();
        $assign($teacher)->assertOk();
        $this->assertSame($teacher->id, $classroom->refresh()->homeroom_teacher_id);
    }

    public function test_tahun_ajaran_kelas_tidak_bisa_diubah(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = Classroom::factory()->create();

        $this->putJson("/api/classrooms/{$classroom->id}", ['name' => 'VII-A', 'grade_level' => 7,
            'academic_year_id' => AcademicYear::factory()->create()->id])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('academic_year_id');
    }

    public function test_guru_hanya_melihat_kelas_yang_ia_walikan(): void
    {
        $teacher = $this->actingAsRole(Role::Guru);
        $own = Classroom::factory()->for($teacher, 'homeroomTeacher')->create();
        Classroom::factory()->create();

        $this->getJson('/api/classrooms')->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $own->id);
    }

    public function test_menyaring_kelas_per_tahun_ajaran_dengan_jumlah_siswa(): void
    {
        $this->actingAsRole(Role::Kepsek);
        $classroom = Classroom::factory()->create();
        Enrollment::factory()->count(2)->for($classroom)->create();
        Classroom::factory()->create();

        $this->getJson("/api/classrooms?academic_year_id={$classroom->academic_year_id}")->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.enrollments_count', 2);
    }

    public function test_kelas_dengan_riwayat_presensi_tidak_bisa_dihapus(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = AttendanceSession::factory()->create()->classroom;

        $this->deleteJson("/api/classrooms/{$classroom->id}")
            ->assertConflict()->assertJsonPath('message', 'Kelas masih memiliki riwayat presensi.');
        $this->assertModelExists($classroom);
    }

    public function test_kelas_berisi_siswa_tidak_bisa_dihapus(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = Enrollment::factory()->create()->classroom;

        $this->deleteJson("/api/classrooms/{$classroom->id}")
            ->assertConflict()->assertJsonPath('message', 'Kelas masih memiliki siswa.');
        $this->assertModelExists($classroom);
    }
}
