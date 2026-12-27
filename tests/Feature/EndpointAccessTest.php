<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Matriks hak akses pada PRD. Payload sengaja kosong: yang diuji hanya boleh atau tidaknya masuk. */
class EndpointAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['admin', 'bendahara', 'guru', 'kepsek', 'ortu'];

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function endpoints(): array
    {
        $endpoints = [
            ['GET', 'me', self::ALL],
            ['PUT', 'me/password', self::ALL],
            ['GET', 'users', ['admin']],
            ['POST', 'users', ['admin']],
            ['GET', 'users/{user}', ['admin']],
            ['PUT', 'users/{user}', ['admin']],
            ['GET', 'settings', ['admin']],
            ['PUT', 'settings', ['admin']],
            ['GET', 'students', ['admin', 'bendahara', 'kepsek']],
            ['POST', 'students', ['admin']],
            ['POST', 'students/import', ['admin']],
            ['GET', 'students/{student}', ['admin', 'bendahara', 'kepsek']],
            ['PUT', 'students/{student}', ['admin']],
            ['GET', 'academic-years', ['admin', 'bendahara', 'guru', 'kepsek']],
            ['POST', 'academic-years', ['admin']],
            ['PUT', 'academic-years/{academicYear}', ['admin']],
            ['DELETE', 'academic-years/{academicYear}', ['admin']],
            ['GET', 'classrooms', ['admin', 'bendahara', 'guru', 'kepsek']],
            ['POST', 'classrooms', ['admin']],
            ['PUT', 'classrooms/{classroom}', ['admin']],
            ['DELETE', 'classrooms/{classroom}', ['admin']],
            ['GET', 'classrooms/{classroom}/enrollments', ['admin', 'kepsek']], // guru wali diuji di EnrollmentTest
            ['POST', 'classrooms/{classroom}/enrollments', ['admin']],
            // guru wali diuji di AttendanceSessionTest
            ['GET', 'classrooms/{classroom}/attendance-sessions', ['admin']],
            // guru wali diuji di AttendanceTest
            ['GET', 'classrooms/{classroom}/attendance-recap', ['admin']],
            ['GET', 'attendance-sessions/{attendanceSession}', ['admin']],
            ['PUT', 'enrollments/{enrollment}', ['admin']],
            ['DELETE', 'enrollments/{enrollment}', ['admin']],
            ['GET', 'invoices', ['admin', 'bendahara', 'kepsek', 'ortu']],
            ['GET', 'invoices/outstanding', ['admin', 'bendahara', 'kepsek']],
            ['POST', 'invoices/generate', ['admin', 'bendahara']],
            ['POST', 'invoices/{invoice}/payments', ['admin', 'bendahara']],
            ['POST', 'payments/{payment}/void', ['admin', 'bendahara']],
            ['GET', 'fee-types', ['admin', 'bendahara', 'kepsek']],
            ['POST', 'fee-types', ['admin']],
            ['PUT', 'fee-types/{feeType}', ['admin']],
            ['DELETE', 'fee-types/{feeType}', ['admin']],
            ['GET', 'dashboard', ['admin', 'kepsek']],
        ];

        return array_combine(array_map(fn ($e) => "{$e[0]} {$e[1]}", $endpoints), $endpoints);
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('endpoints')]
    public function test_hanya_peran_yang_berhak_yang_bisa_masuk(string $method, string $path, array $allowed): void
    {
        $url = '/api/'.$this->fillPlaceholders($path);

        $this->json($method, $url)->assertUnauthorized();

        foreach (collect(Role::cases())->sortBy(fn (Role $role) => in_array($role->value, $allowed, true)) as $role) {
            Sanctum::actingAs(User::factory()->role($role)->create(), ['*']);
            $status = $this->json($method, $url)->status();

            in_array($role->value, $allowed, true)
                ? $this->assertContains($status, [200, 204, 422], "{$role->value} seharusnya boleh")
                : $this->assertSame(403, $status, "{$role->value} seharusnya ditolak");
        }
    }

    private function fillPlaceholders(string $path): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn (array $match) => (match ($match[1]) {
            'user' => User::factory(),
            'student' => Student::factory(),
            'academicYear' => AcademicYear::factory(),
            'classroom' => Classroom::factory(),
            'enrollment' => Enrollment::factory(),
            'attendanceSession' => AttendanceSession::factory(),
            'feeType' => FeeType::factory(),
            'invoice' => Invoice::factory(),
            'payment' => Payment::factory(),
        })->create()->id, $path);
    }
}
