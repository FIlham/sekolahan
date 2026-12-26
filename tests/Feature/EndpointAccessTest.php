<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Matriks hak akses pada PRD. Payload sengaja kosong: yang diuji hanya boleh atau tidaknya masuk. */
class EndpointAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['admin', 'bendahara', 'guru', 'kepsek', 'ortu'];

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function endpoints(): array
    {
        $endpoints = [
            ['GET', 'me', self::ALL],
            ['PUT', 'me/password', self::ALL],
            ['GET', 'users', ['admin']],
            ['POST', 'users', ['admin']],
            ['GET', 'users/{user}', ['admin']],
            ['PUT', 'users/{user}', ['admin']],
            ['GET', 'settings', ['admin']],
            ['PUT', 'settings', ['admin']],
            ['GET', 'students', ['admin', 'bendahara', 'kepsek']],
            ['POST', 'students', ['admin']],
            ['GET', 'invoices', ['admin', 'bendahara', 'kepsek', 'ortu']],
            ['POST', 'invoices/generate', ['admin', 'bendahara']],
            ['GET', 'dashboard', ['admin', 'kepsek']],
        ];

        return array_combine(array_map(fn ($e) => "{$e[0]} {$e[1]}", $endpoints), $endpoints);
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('endpoints')]
    public function test_hanya_peran_yang_berhak_yang_bisa_masuk(string $method, string $path, array $allowed): void
    {
        $url = '/api/'.$this->fillPlaceholders($path);

        $this->json($method, $url)->assertUnauthorized();

        foreach (Role::cases() as $role) {
            Sanctum::actingAs(User::factory()->role($role)->create());
            $status = $this->json($method, $url)->status();

            in_array($role->value, $allowed, true)
                ? $this->assertContains($status, [200, 422], "{$role->value} seharusnya boleh")
                : $this->assertSame(403, $status, "{$role->value} seharusnya ditolak");
        }
    }

    private function fillPlaceholders(string $path): string
    {
        return match (true) {
            str_contains($path, '{user}') => str_replace('{user}', User::factory()->create()->id, $path),
            default => $path,
        };
    }
}
