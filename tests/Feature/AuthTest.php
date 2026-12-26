<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_token_dan_tanpa_header_accept_menghasilkan_401(): void
    {
        $this->get('/api/students')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_login_memberi_token_yang_bisa_dipakai_lalu_dicabut_saat_logout(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonMissingPath('user.password')->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Email atau password salah.']);
    }

    public function test_batas_percobaan_login_dihitung_per_email_bukan_per_sekolah(): void
    {
        $attacked = User::factory()->create();
        $colleague = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', ['email' => $attacked->email, 'password' => 'salah'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => $attacked->email, 'password' => 'password'])
            ->assertTooManyRequests();
        $this->postJson('/api/login', ['email' => $colleague->email, 'password' => 'password'])
            ->assertOk();
    }
}
