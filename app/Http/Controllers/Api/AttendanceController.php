<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Enrollment;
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

    /**
     * Rekap presensi per siswa pada satu rentang tanggal. Rentang kosong berarti bulan berjalan.
     *
     * @return array<string, mixed>
     */
    public function recap(Request $request, Classroom $classroom): array
    {
        abort_unless($request->user()->canAccessClassroom($classroom), 403);

        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);

        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();

        $counts = Attendance::whereHas('session', fn ($q) => $q->whereBelongsTo($classroom))
            ->whereBetween('date', [$from, $to])
            ->selectRaw('enrollment_id, status, count(*) as total')
            ->groupBy('enrollment_id', 'status')
            ->get();

        $byEnrollment = $counts->groupBy('enrollment_id');

        // Siswa yang sudah pindah kelas tetap muncul bila pernah tercatat di kelas ini.
        $enrollments = Enrollment::with('student:id,nis,name')
            ->where(fn ($q) => $q->whereBelongsTo($classroom)->orWhereIn('id', $byEnrollment->keys()))
            ->get()
            ->sortBy(fn (Enrollment $e) => $e->student->name)
            ->values();

        return [
            'classroom' => $classroom->only(['id', 'name']),
            'from' => $from,
            'to' => $to,
            'days' => AttendanceSession::whereBelongsTo($classroom)->whereBetween('date', [$from, $to])->count(),
            'records' => $enrollments->map(fn (Enrollment $e) => [
                'enrollment_id' => $e->id,
                'student' => $e->student->only(['nis', 'name']),
                'counts' => $byEnrollment->get($e->id, collect())
                    ->mapWithKeys(fn ($row) => [$row->status => (int) $row->total])->all(),
                'total' => $byEnrollment->get($e->id, collect())->sum('total'),
            ]),
        ];
    }
}
