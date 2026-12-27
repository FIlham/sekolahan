<?php

namespace App\Http\Controllers\Api;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request): LengthAwarePaginator
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::enum(StudentStatus::class)],
            'classroom_id' => 'nullable|integer',
        ]);

        return Student::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->whereLike('name', "%{$term}%")->orWhere('nis', $term)))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['classroom_id'] ?? null, fn ($q, $id) => $q->whereRelation('enrollments', 'classroom_id', $id))
            ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
    }

    public function show(Student $student): Student
    {
        return $student->load(['guardian:id,name,email', 'enrollments.classroom:id,name,grade_level',
            'enrollments.academicYear:id,name']);
    }

    public function store(StudentRequest $request): Student
    {
        return Student::create($request->validated());
    }

    public function update(StudentRequest $request, Student $student): Student
    {
        $student->update($request->validated());

        return $student;
    }
}
