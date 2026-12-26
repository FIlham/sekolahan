<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    /**
     * Daftar siswa sekelas. Guru memakai `id` penempatan untuk mengisi presensi.
     *
     * @return Collection<int, Enrollment>
     */
    public function index(Request $request, Classroom $classroom): Collection
    {
        $user = $request->user();
        abort_if($user->role === Role::Guru && $classroom->homeroom_teacher_id != $user->id, 403);

        return $classroom->enrollments()->select(['id', 'student_id'])
            ->with('student:id,nis,name,status')
            ->orderBy(Student::select('name')->whereColumn('students.id', 'enrollments.student_id'))
            ->orderBy('id')->get();
    }

    /** Aman diulang: siswa yang sudah berada di kelas ini dilewati. */
    public function store(Request $request, Classroom $classroom): JsonResponse
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1|max:200',
            'student_ids.*' => ['required', 'integer', 'distinct',
                Rule::exists('students', 'id')->where('status', StudentStatus::Active->value)],
        ]);

        $enrolled = DB::transaction(function () use ($data, $classroom) {
            $existing = Enrollment::with('student:id,name')
                ->where('academic_year_id', $classroom->academic_year_id)
                ->whereIn('student_id', $data['student_ids'])->get();
            $elsewhere = $existing->where('classroom_id', '!=', $classroom->id);

            if ($elsewhere->isNotEmpty()) {
                throw ValidationException::withMessages(['student_ids' => 'Sudah ditempatkan di kelas lain pada tahun ajaran ini: '
                    .$elsewhere->pluck('student.name')->join(', ').'.']);
            }

            return $classroom->enrollments()->createMany(
                collect($data['student_ids'])->diff($existing->pluck('student_id'))
                    ->map(fn ($id) => ['student_id' => $id, 'academic_year_id' => $classroom->academic_year_id])
            )->count();
        });

        return response()->json(['enrolled' => $enrolled], 201);
    }

    /** Pindah kelas. Penempatannya tetap sama, jadi presensi dan tagihan ikut terbawa. */
    public function update(Request $request, Enrollment $enrollment): Enrollment
    {
        $enrollment->update($request->validate([
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')
                ->where('academic_year_id', $enrollment->academic_year_id)],
        ], ['classroom_id.exists' => 'Kelas tujuan harus berada di tahun ajaran yang sama.']));

        return $enrollment;
    }

    public function destroy(Enrollment $enrollment): Response
    {
        abort_if($enrollment->attendances()->exists() || $enrollment->invoices()->exists(), 409,
            'Penempatan sudah memiliki presensi atau tagihan.');
        $enrollment->delete();

        return response()->noContent();
    }
}
