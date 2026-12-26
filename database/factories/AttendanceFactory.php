<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'date' => today()->toDateString(),
            'status' => 'hadir',
            'recorded_by' => User::factory(),
            'attendance_session_id' => fn (array $attributes) => AttendanceSession::firstOrCreate([
                'classroom_id' => Enrollment::find($attributes['enrollment_id'])->classroom_id,
                'date' => $attributes['date'],
            ], ['created_by' => $attributes['recorded_by']])->id,
        ];
    }
}
