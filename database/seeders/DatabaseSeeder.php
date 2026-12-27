<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Seeder demo hanya boleh dijalankan di local atau testing.');
        }

        $users = [];
        foreach (['admin', 'bendahara', 'guru', 'kepsek', 'ortu'] as $role) {
            $users[$role] = User::create(['name' => ucfirst($role).' Demo',
                'email' => "{$role}@demo.test", 'password' => 'password', 'role' => $role]);
        }

        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30', 'is_active' => true]);
        $class = Classroom::create(['academic_year_id' => $year->id, 'name' => 'VII-A',
            'grade_level' => 7, 'homeroom_teacher_id' => $users['guru']->id]);

        foreach (range(1, 20) as $i) {
            $student = Student::create(['nis' => sprintf('26%04d', $i), 'name' => "Siswa Contoh {$i}",
                'gender' => $i % 2 ? 'L' : 'P',
                'guardian_user_id' => $i === 1 ? $users['ortu']->id : null]);
            Enrollment::create(['student_id' => $student->id, 'classroom_id' => $class->id,
                'academic_year_id' => $year->id]);
        }

        FeeType::create(['name' => 'SPP', 'amount' => 150000, 'frequency' => 'monthly']);
    }
}
