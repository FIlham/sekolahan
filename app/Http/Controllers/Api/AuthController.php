<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Hash dummy agar pemeriksaan selalu menjalankan bcrypt, juga untuk email yang tidak terdaftar.
    private const DUMMY_PASSWORD_HASH = '$2y$12$n0ZoZF1vOklbl7qwlCRFNu.xN/DAJ4B3zRCgiAQhE6JI1U8g2ngWi';

    public function login(Request $request): array
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        $passwordValid = Hash::check($data['password'], $user?->password ?? self::DUMMY_PASSWORD_HASH);

        if (! $user?->is_active || ! $passwordValid) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        return ['token' => $user->createToken('api', $this->abilitiesFor($user->role), now()->addHours(12))->plainTextToken,
            'user' => $user];
    }

    /**
     * Abilities per domain; middleware `role` tetap gerbang utama, abilities membatasi token yang bocor.
     *
     * @return list<string>
     */
    private function abilitiesFor(Role $role): array
    {
        return match ($role) {
            Role::Admin => ['users', 'settings', 'reference', 'students', 'attendance', 'billing', 'dashboard'],
            Role::Bendahara => ['reference', 'students', 'billing'],
            Role::Guru => ['reference', 'attendance'],
            Role::Kepsek => ['reference', 'students', 'billing', 'dashboard'],
            Role::Ortu => ['billing'],
        };
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
