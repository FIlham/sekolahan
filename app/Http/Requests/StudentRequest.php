<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'nis' => ['required', 'string', 'max:255', Rule::unique('students')->ignore($student)],
            'nisn' => ['nullable', 'digits:10', Rule::unique('students')->ignore($student)],
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'birth_date' => 'nullable|date_format:Y-m-d|before:today',
            'status' => ['sometimes', 'required', Rule::enum(StudentStatus::class)],
            'guardian_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')
                ->where('role', Role::Ortu->value)->where('is_active', 1)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['guardian_user_id.exists' => 'Wali murid harus akun orang tua yang aktif.'];
    }
}
