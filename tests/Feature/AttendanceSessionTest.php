<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceSessionTest extends TestCase
{
    use RefreshDatabase;

    private function homeroomClassroom(): Classroom
    {
        $teacher = Sanctum::actingAs(User::factory()->role(Role::Guru)->create(), ['*']);

        return Classroom::factory()->for($teacher, 'homeroomTeacher')->create();
    }

    public function test_presensi_yang_dibuat_bisa_dibuka_lagi_lewat_id(): void
    {
        $classroom = $this->homeroomClassroom();
        $filled = Enrollment::factory()->for($classroom)->for(Student::factory()->state(['name' => 'Aisyah']))->create();
        $unfilled = Enrollment::factory()->for($classroom)->for(Student::factory()->state(['name' => 'Budi']))->create();

        $id = $this->putJson("/api/classrooms/{$classroom->id}/attendance", ['date' => '2026-12-21',
            'records' => [['enrollment_id' => $filled->id, 'status' => 'sakit', 'note' => 'Demam']]])
            ->assertOk()->assertJsonPath('saved', 1)->json('id');

        $this->getJson("/api/attendance-sessions/{$id}")->assertOk()
            ->assertJson(['id' => $id, 'date' => '2026-12-21', 'classroom' => ['name' => $classroom->name]])
            ->assertJsonPath('records', [
                ['enrollment_id' => $filled->id, 'student' => ['nis' => $filled->student->nis, 'name' => 'Aisyah'],
                    'status' => 'sakit', 'note' => 'Demam', 'editable' => true],
                ['enrollment_id' => $unfilled->id, 'student' => ['nis' => $unfilled->student->nis, 'name' => 'Budi'],
                    'status' => null, 'note' => null, 'editable' => true],
            ]);
    }

    public function test_tanggal_sama_memakai_id_yang_sama_dan_tanggal_lain_mendapat_id_baru(): void
    {
        $classroom = $this->homeroomClassroom();
        $enrollment = Enrollment::factory()->for($classroom)->create();
        $save = fn (string $date, string $status) => $this->putJson("/api/classrooms/{$classroom->id}/attendance",
            ['date' => $date, 'records' => [['enrollment_id' => $enrollment->id, 'status' => $status]]])->json('id');

        $first = $save('2026-12-21', 'hadir');
        $this->assertSame($first, $save('2026-12-21', 'izin'));
        $this->assertNotSame($first, $save('2026-12-22', 'hadir'));

        $this->getJson("/api/attendance-sessions/{$first}")->assertJsonPath('records.0.status', 'izin');
    }

    public function test_riwayat_urut_dari_terbaru_dan_bisa_dicari_menurut_tanggal(): void
    {
        $classroom = $this->homeroomClassroom();
        $enrollments = Enrollment::factory()->count(2)->for($classroom)->create();
        $old = AttendanceSession::factory()->for($classroom)->create(['date' => '2026-12-21']);
        $new = AttendanceSession::factory()->for($classroom)->create(['date' => '2026-12-22']);
        AttendanceSession::factory()->create(['date' => '2026-12-22']);
        Attendance::factory()->for($enrollments[0])->create(['date' => '2026-12-22', 'status' => 'hadir']);
        Attendance::factory()->for($enrollments[1])->create(['date' => '2026-12-22', 'status' => 'alpa']);

        $response = $this->getJson("/api/classrooms/{$classroom->id}/attendance-sessions")->assertOk()
            ->assertJsonPath('data.0.attendances_count', 2)->assertJsonPath('data.0.present_count', 1);
        $this->assertSame([$new->id, $old->id], $response->json('data.*.id'));

        $this->getJson("/api/classrooms/{$classroom->id}/attendance-sessions?date=2026-12-21")
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $old->id);
    }

    public function test_siswa_yang_pindah_kelas_tetap_tampil_di_sesi_lama_tetapi_tidak_bisa_diubah(): void
    {
        $classroom = $this->homeroomClassroom();
        $enrollment = Enrollment::factory()->for($classroom)->create();
        $session = Attendance::factory()->for($enrollment)->create(['status' => 'izin'])->session;
        $enrollment->update(['classroom_id' => Classroom::factory()->for($classroom->academicYear)->create()->id]);

        $this->getJson("/api/attendance-sessions/{$session->id}")->assertOk()->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.status', 'izin')->assertJsonPath('records.0.editable', false);
    }

    public function test_guru_tidak_bisa_membuka_presensi_kelas_lain(): void
    {
        $this->homeroomClassroom();
        $other = AttendanceSession::factory()->create();

        $this->getJson("/api/attendance-sessions/{$other->id}")->assertForbidden();
        $this->getJson("/api/classrooms/{$other->classroom_id}/attendance-sessions")->assertForbidden();
    }
}
