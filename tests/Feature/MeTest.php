<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    public function test_ganti_password_mempertahankan_sesi_ini_dan_mencabut_sesi_lain(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('ini');
        $user->createToken('perangkat lain');

        $this->withToken($current->plainTextToken)->putJson('/api/me/password', ['current_password' => 'password',
            'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'])->assertNoContent();

        $this->assertTrue(Hash::check('rahasia-baru', $user->refresh()->password));
        $this->assertSame([$current->accessToken->id], $user->tokens()->pluck('id')->all());
    }

    public function test_ganti_password_ditolak_bila_password_lama_salah(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('ini')->plainTextToken)->putJson('/api/me/password', [
            'current_password' => 'salah', 'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru',
        ])->assertUnprocessable()->assertOnlyJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
