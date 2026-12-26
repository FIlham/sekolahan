<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /**
     * Sesi presensi dibuat saat pertama kali disimpan. Menyimpan ulang tanggal yang sama memakai sesi yang sama.
     *
     * @return array{id: int, saved: int}
     */
    public function store(Request $request, Classroom $classroom): array
    {
        $user = $request->user();
        abort_unless($user->canAccessClassroom($classroom), 403);

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'records' => 'required|array|min:1',
            'records.*.enrollment_id' => ['required', 'distinct',
                Rule::exists('enrollments', 'id')->where('classroom_id', $classroom->id)],
            'records.*.status' => 'required|in:hadir,sakit,izin,alpa',
            'records.*.note' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($data, $classroom, $user) {
            $session = AttendanceSession::firstOrCreate(
                ['classroom_id' => $classroom->id, 'date' => $data['date']],
                ['created_by' => $user->id],
            );

            $rows = array_map(fn ($r) => [
                'attendance_session_id' => $session->id,
                'enrollment_id' => $r['enrollment_id'],
                'date' => $data['date'],
                'status' => $r['status'],
                'note' => $r['note'] ?? null,
                'recorded_by' => $user->id,
            ], $data['records']);

            // Sesi asal dipertahankan bila siswa sudah dicatat di kelas lain pada tanggal itu.
            Attendance::upsert($rows, ['enrollment_id', 'date'], ['status', 'note', 'recorded_by']);

            return ['id' => $session->id, 'saved' => count($rows)];
        });
    }
}
