<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);
    }

    public function test_menambah_lalu_mengubah_siswa(): void
    {
        $guardian = User::factory()->role(Role::Ortu)->create();
        $payload = ['nis' => '260001', 'nisn' => '0012345678', 'name' => 'Aisyah', 'gender' => 'P',
            'birth_date' => '2013-05-20'];

        $id = $this->postJson('/api/students', $payload)
            ->assertCreated()->assertJson([...$payload, 'status' => 'active'])->json('id');
        $this->putJson("/api/students/{$id}", [...$payload, 'status' => 'transferred',
            'guardian_user_id' => $guardian->id])->assertOk();

        $this->assertDatabaseHas('students', ['id' => $id, 'status' => 'transferred',
            'guardian_user_id' => $guardian->id]);
    }

    public function test_menolak_data_siswa_yang_salah(): void
    {
        $other = Student::factory()->create();

        $this->postJson('/api/students', ['nis' => $other->nis, 'nisn' => '123', 'name' => 'Budi', 'gender' => 'X',
            'birth_date' => '20/05/2013', 'status' => 'hilang',
            'guardian_user_id' => User::factory()->role(Role::Guru)->create()->id])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(
                ['nis', 'nisn', 'gender', 'birth_date', 'status', 'guardian_user_id']);
    }

    public function test_menyaring_siswa_menurut_kelas_status_dan_kata_kunci(): void
    {
        $enrollment = Enrollment::factory()->create();
        $graduated = Student::factory()->create(['status' => 'graduated', 'name' => 'Zulkifli Hasan']);

        $this->getJson("/api/students?classroom_id={$enrollment->classroom_id}")
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $enrollment->student_id);
        $this->getJson('/api/students?status=graduated')
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $graduated->id);
        $this->getJson('/api/students?q=zulkifli')->assertJsonPath('total', 1);
        $this->getJson("/api/students?q={$graduated->nis}")->assertJsonPath('total', 1);
    }

    public function test_detail_siswa_memuat_riwayat_kelas(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->getJson("/api/students/{$enrollment->student_id}")->assertOk()
            ->assertJsonPath('enrollments.0.classroom.name', $enrollment->classroom->name)
            ->assertJsonPath('enrollments.0.academic_year.name', $enrollment->academicYear->name);
    }
}
