<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(Role $role): User
    {
        return Sanctum::actingAs(User::factory()->role($role)->create(), ['*']);
    }

    public function test_menempatkan_banyak_siswa_dan_aman_diulang(): void
    {
        $this->actingAsRole(Role::Admin);
        $classroom = Classroom::factory()->create();
        $payload = ['student_ids' => Student::factory()->count(3)->create()->modelKeys()];

        $this->postJson("/api/classrooms/{$classroom->id}/enrollments", $payload)
            ->assertCreated()->assertExactJson(['enrolled' => 3]);
        $this->postJson("/api/classrooms/{$classroom->id}/enrollments", $payload)
            ->assertCreated()->assertExactJson(['enrolled' => 0]);

        $this->assertSame(3, Enrollment::where('academic_year_id', $classroom->academic_year_id)->count());
    }

    public function test_menolak_siswa_yang_sudah_di_kelas_lain_tanpa_menempatkan_siapa_pun(): void
    {
        $this->actingAsRole(Role::Admin);
        $placed = Enrollment::factory()->create();
        $classroom = Classroom::factory()->for($placed->academicYear)->create();

        $response = $this->postJson("/api/classrooms/{$classroom->id}/enrollments",
            ['student_ids' => [Student::factory()->create()->id, $placed->student_id]]);

        $response->assertUnprocessable()->assertOnlyJsonValidationErrors('student_ids');
        $this->assertStringContainsString($placed->student->name, $response->json('errors.student_ids.0'));
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_menolak_siswa_yang_tidak_aktif(): void
    {
        $this->actingAsRole(Role::Admin);
        $student = Student::factory()->create(['status' => StudentStatus::Transferred]);

        $this->postJson('/api/classrooms/'.Classroom::factory()->create()->id.'/enrollments',
            ['student_ids' => [$student->id]])->assertUnprocessable()->assertJsonValidationErrors('student_ids.0');
    }

    public function test_wali_kelas_melihat_daftar_siswa_tanpa_data_pribadi(): void
    {
        $teacher = $this->actingAsRole(Role::Guru);
        $classroom = Classroom::factory()->for($teacher, 'homeroomTeacher')->create();
        $second = Enrollment::factory()->for($classroom)->for(Student::factory()->state(['name' => 'Zaki']))->create();
        $first = Enrollment::factory()->for($classroom)->for(Student::factory()->state(['name' => 'Aisyah']))->create();

        $this->getJson("/api/classrooms/{$classroom->id}/enrollments")->assertOk()->assertExactJson([
            $this->rosterRow($first), $this->rosterRow($second),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rosterRow(Enrollment $enrollment): array
    {
        return ['id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'student' => [
            'id' => $enrollment->student_id, 'nis' => $enrollment->student->nis,
            'name' => $enrollment->student->name, 'status' => 'active']];
    }

    public function test_pindah_kelas_membawa_presensi_dan_hanya_dalam_tahun_ajaran_yang_sama(): void
    {
        $this->actingAsRole(Role::Admin);
        $enrollment = Enrollment::factory()->has(Attendance::factory())->create();
        $sameYear = Classroom::factory()->for($enrollment->academicYear)->create();

        $this->putJson("/api/enrollments/{$enrollment->id}", ['classroom_id' => Classroom::factory()->create()->id])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('classroom_id');
        $this->putJson("/api/enrollments/{$enrollment->id}", ['classroom_id' => $sameYear->id])->assertOk();

        $this->assertSame($sameYear->id, Attendance::sole()->enrollment->classroom_id);
    }

    public function test_penempatan_yang_sudah_dipakai_tidak_bisa_dihapus(): void
    {
        $this->actingAsRole(Role::Admin);
        $withAttendance = Attendance::factory()->create()->enrollment;
        $withInvoice = Invoice::factory()->create()->enrollment;
        $unused = Enrollment::factory()->create();

        $this->deleteJson("/api/enrollments/{$withAttendance->id}")->assertConflict();
        $this->deleteJson("/api/enrollments/{$withInvoice->id}")->assertConflict();
        $this->deleteJson("/api/enrollments/{$unused->id}")->assertNoContent();

        $this->assertModelMissing($unused);
    }
}
