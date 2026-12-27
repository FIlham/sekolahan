<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        return Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);
    }

    public function test_admin_membuat_pengguna_aktif_dan_tercatat_di_audit_log(): void
    {
        $admin = $this->actingAsAdmin();

        $id = $this->postJson('/api/users', ['name' => 'Bu Guru', 'email' => 'bu.guru@sekolah.test',
            'role' => 'guru', 'password' => 'Rahasia-123'])
            ->assertCreated()->assertJson(['role' => 'guru', 'is_active' => true])
            ->assertJsonMissingPath('password')->json('id');

        $this->assertTrue(Hash::check('Rahasia-123', User::find($id)->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'subject' => "user:{$id}",
            'user_id' => $admin->id]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'email sudah dipakai' => [['email' => 'dipakai@sekolah.test'], 'email'],
            'peran tidak dikenal' => [['role' => 'satpam'], 'role'],
            'password terlalu pendek' => [['password' => 'pendek'], 'password'],
            'password tanpa huruf besar dan simbol' => [['password' => 'abcdefgh1'], 'password'],
            'tanpa nama' => [['name' => ''], 'name'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidPayloads')]
    public function test_menolak_data_pengguna_yang_salah(array $override, string $field): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['email' => 'dipakai@sekolah.test']);

        $this->postJson('/api/users', [...['name' => 'Budi', 'email' => 'budi@sekolah.test',
            'role' => 'guru', 'password' => 'Rahasia-123'], ...$override])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    }

    public function test_menyaring_daftar_pengguna(): void
    {
        $this->actingAsAdmin();
        $teacher = User::factory()->role(Role::Guru)->inactive()->create(['name' => 'Siti Aminah']);
        User::factory()->role(Role::Guru)->create(['name' => 'Joko']);

        $this->getJson('/api/users?role=guru&is_active=0&q=siti')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $teacher->id);
        $this->getJson('/api/users?role=guru')->assertJsonPath('total', 2);
    }

    public function test_menonaktifkan_pengguna_langsung_memutus_aksesnya(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;
        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->actingAsAdmin();
        $this->putJson("/api/users/{$user->id}", ['is_active' => false])
            ->assertOk()->assertJson(['is_active' => false, 'name' => $user->name]);

        $this->assertDatabaseEmpty('personal_access_tokens');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_pengguna_nonaktif_ditolak_walau_tokennya_masih_ada(): void
    {
        Sanctum::actingAs(User::factory()->role(Role::Admin)->inactive()->create(), ['*']);

        $this->getJson('/api/me')->assertForbidden();
    }

    public function test_reset_password_mencabut_token_dan_tidak_membocorkan_password_ke_audit_log(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $user->createToken('api');

        $this->putJson("/api/users/{$user->id}", ['password' => 'Rahasia-Baru1'])->assertOk();

        $this->assertDatabaseEmpty('personal_access_tokens');
        $meta = DB::table('audit_logs')->where('action', 'user.updated')->value('meta');
        $this->assertSame(['password'], json_decode($meta, true)['fields']);
        $this->assertStringNotContainsString($user->refresh()->password, $meta);
    }

    public function test_admin_tidak_bisa_mengunci_dirinya_sendiri(): void
    {
        $admin = $this->actingAsAdmin();

        $this->putJson("/api/users/{$admin->id}", ['is_active' => false, 'role' => 'guru'])
            ->assertUnprocessable()->assertJsonValidationErrors(['is_active', 'role']);
        $this->putJson("/api/users/{$admin->id}", ['name' => 'Nama Baru', 'role' => 'admin'])->assertOk();
    }

    public function test_peran_wali_kelas_aktif_tidak_bisa_diganti(): void
    {
        $this->actingAsAdmin();
        $teacher = User::factory()->role(Role::Guru)->create();
        $year = AcademicYear::factory()->active()->create();
        Classroom::factory()->for($teacher, 'homeroomTeacher')->for($year)->create();

        $this->putJson("/api/users/{$teacher->id}", ['role' => 'bendahara'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');

        $year->update(['is_active' => false]);
        $this->putJson("/api/users/{$teacher->id}", ['role' => 'bendahara'])->assertOk();
    }
}
