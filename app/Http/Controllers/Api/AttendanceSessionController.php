<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AttendanceSessionController extends Controller
{
    public function index(Request $request, Classroom $classroom): LengthAwarePaginator
    {
        abort_unless($request->user()->canAccessClassroom($classroom), 403);
        $filters = $request->validate(['date' => 'nullable|date_format:Y-m-d']);

        return AttendanceSession::whereBelongsTo($classroom)
            ->with('creator:id,name')
            ->withCount(['attendances', 'attendances as present_count' => fn ($q) => $q->where('status', 'hadir')])
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->where('date', $date))
            ->orderByDesc('date')->paginate(25)->withQueryString();
    }

    /**
     * Semua siswa sekelas saat ini, ditambah siswa yang tercatat di sesi ini tetapi sudah pindah kelas.
     * Siswa yang belum diisi memiliki status null.
     *
     * @return array<string, mixed>
     */
    public function show(Request $request, AttendanceSession $attendanceSession): array
    {
        $session = $attendanceSession->load(['classroom:id,name,homeroom_teacher_id', 'creator:id,name']);
        abort_unless($request->user()->canAccessClassroom($session->classroom), 403);

        $enrollments = Enrollment::where(fn ($q) => $q->where('classroom_id', $session->classroom_id)
            ->orWhereRelation('attendances', 'attendance_session_id', $session->id))
            ->with(['student:id,nis,name', 'attendances' => fn ($q) => $q->where('date', $session->date)])
            ->orderBy(Student::select('name')->whereColumn('students.id', 'enrollments.student_id'))
            ->orderBy('id')->get();

        return [
            'id' => $session->id,
            'date' => $session->date,
            'classroom' => $session->classroom->only(['id', 'name']),
            'creator' => $session->creator->only(['id', 'name']),
            'created_at' => $session->created_at,
            'records' => $enrollments->map(function (Enrollment $enrollment) use ($session) {
                $attendance = $enrollment->attendances->first();

                return [
                    'enrollment_id' => $enrollment->id,
                    'student' => $enrollment->student->only(['nis', 'name']),
                    'status' => $attendance?->status,
                    'note' => $attendance?->note,
                    'editable' => $enrollment->classroom_id === $session->classroom_id,
                ];
            }),
        ];
    }
}
