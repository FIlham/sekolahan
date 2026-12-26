<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassroomRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classroom = $this->route('classroom');
        $yearId = $classroom?->academic_year_id ?? $this->input('academic_year_id');

        return [
            'academic_year_id' => $classroom
                ? ['sometimes', Rule::in([$yearId])]
                : ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:255',
                Rule::unique('classrooms')->where('academic_year_id', $yearId)->ignore($classroom)],
            'grade_level' => 'required|integer|between:1,13',
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')
                ->where('role', Role::Guru->value)->where('is_active', 1)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.in' => 'Tahun ajaran kelas tidak bisa diubah.',
            'homeroom_teacher_id.exists' => 'Wali kelas harus guru yang aktif.',
        ];
    }
}
