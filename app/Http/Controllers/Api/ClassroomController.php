<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClassroomRequest;
use App\Models\Classroom;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClassroomController extends Controller
{
    public function index(Request $request): LengthAwarePaginator
    {
        $user = $request->user();
        $filters = $request->validate(['academic_year_id' => 'nullable|integer']);

        return Classroom::with(['academicYear:id,name', 'homeroomTeacher:id,name'])
            ->withCount('enrollments')
            ->when($user->role === Role::Guru, fn ($q) => $q->where('homeroom_teacher_id', $user->id))
            ->when($filters['academic_year_id'] ?? null, fn ($q, $id) => $q->where('academic_year_id', $id))
            ->orderBy('grade_level')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
    }

    public function store(ClassroomRequest $request): Classroom
    {
        return Classroom::create($request->validated());
    }

    public function update(ClassroomRequest $request, Classroom $classroom): Classroom
    {
        $classroom->update($request->validated());

        return $classroom;
    }

    public function destroy(Classroom $classroom): Response
    {
        abort_if($classroom->enrollments()->exists(), 409, 'Kelas masih memiliki siswa.');
        abort_if($classroom->attendanceSessions()->exists(), 409, 'Kelas masih memiliki riwayat presensi.');
        $classroom->delete();

        return response()->noContent();
    }
}
