<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_presensi_pagi_hari_wib_diterima_untuk_tanggal_hari_itu(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 06:30', 'Asia/Jakarta'));
        $teacher = User::factory()->role(Role::Guru)->create();
        $classroom = Classroom::factory()->for($teacher, 'homeroomTeacher')->create();
        $enrollment = Enrollment::factory()->for($classroom)->create();
        Sanctum::actingAs($teacher);

        $this->putJson("/api/classrooms/{$classroom->id}/attendance", [
            'date' => '2026-12-21',
            'records' => [['enrollment_id' => $enrollment->id, 'status' => 'hadir']],
        ])->assertOk();

        $this->assertSame('hadir', Attendance::sole()->status);
    }

    public function test_guru_tidak_bisa_mengisi_presensi_kelas_lain(): void
    {
        $enrollment = Enrollment::factory()->create();
        Sanctum::actingAs(User::factory()->role(Role::Guru)->create());

        $this->putJson("/api/classrooms/{$enrollment->classroom_id}/attendance", [
            'date' => today()->toDateString(),
            'records' => [['enrollment_id' => $enrollment->id, 'status' => 'hadir']],
        ])->assertForbidden();

        $this->assertDatabaseEmpty('attendances');
    }
}
