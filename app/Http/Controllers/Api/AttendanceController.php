<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function store(Request $request, Classroom $classroom)
    {
        $user = $request->user();
        abort_if($user->role === Role::Guru && $classroom->homeroom_teacher_id != $user->id, 403);

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'records' => 'required|array|min:1',
            'records.*.enrollment_id' => ['required', 'distinct',
                Rule::exists('enrollments', 'id')->where('classroom_id', $classroom->id)],
            'records.*.status' => 'required|in:hadir,sakit,izin,alpa',
            'records.*.note' => 'nullable|string|max:255',
        ]);

        $rows = array_map(fn ($r) => [
            'enrollment_id' => $r['enrollment_id'],
            'date' => $data['date'],
            'status' => $r['status'],
            'note' => $r['note'] ?? null,
            'recorded_by' => $user->id,
        ], $data['records']);

        Attendance::upsert($rows, ['enrollment_id', 'date'], ['status', 'note', 'recorded_by']);

        return ['saved' => count($rows)];
    }
}
