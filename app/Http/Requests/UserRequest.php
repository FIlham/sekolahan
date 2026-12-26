<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    /**
     * Saat mengubah, kolom yang tidak dikirim dibiarkan apa adanya.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $presence = $user ? 'sometimes' : 'bail';

        return [
            'name' => [$presence, 'required', 'string', 'max:255'],
            'email' => [$presence, 'required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => [$presence, 'required', Rule::enum(Role::class)],
            'password' => [$presence, 'required', Password::defaults()],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var ?User $user */
                $user = $this->route('user');

                if (! $user || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $changesRole = $this->has('role') && $this->enum('role', Role::class) !== $user->role;
                $deactivates = $this->has('is_active') && ! $this->boolean('is_active');

                if ($user->is($this->user())) {
                    if ($changesRole) {
                        $validator->errors()->add('role', 'Tidak bisa mengubah peran akun sendiri.');
                    }
                    if ($deactivates) {
                        $validator->errors()->add('is_active', 'Tidak bisa menonaktifkan akun sendiri.');
                    }
                }

                if ($changesRole && $user->homeroomClassrooms()->whereRelation('academicYear', 'is_active', true)->exists()) {
                    $validator->errors()->add('role', 'Masih menjadi wali kelas di tahun ajaran aktif. Ganti wali kelasnya dulu.');
                }
            },
        ];
    }
}
