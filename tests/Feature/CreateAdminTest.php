<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_admin_aktif_dengan_password_yang_di_hash(): void
    {
        $this->artisan('school:create-admin')
            ->expectsQuestion('Nama', 'Admin Sekolah')
            ->expectsQuestion('Email', 'admin@sekolah.test')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia-123')
            ->expectsQuestion('Ulangi password', 'rahasia-123')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('rahasia-123', $admin->password));
    }

    public function test_menolak_password_yang_tidak_cocok(): void
    {
        $this->artisan('school:create-admin')
            ->expectsQuestion('Nama', 'Admin Sekolah')
            ->expectsQuestion('Email', 'admin@sekolah.test')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia-123')
            ->expectsQuestion('Ulangi password', 'rahasia-124')
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    }
}
