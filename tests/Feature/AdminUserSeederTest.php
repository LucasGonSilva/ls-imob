<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_administrator_from_configuration(): void
    {
        config([
            'admin.name' => 'Sidney Santos',
            'admin.email' => 'admin@localhost',
            'admin.password' => 'uma-senha-de-teste',
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@localhost')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Sidney Santos', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('uma-senha-de-teste', $admin->password));
    }

    public function test_seeder_does_not_replace_an_existing_password(): void
    {
        config([
            'admin.name' => 'Sidney Santos',
            'admin.email' => 'admin@localhost',
            'admin.password' => 'uma-senha-de-teste',
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->first();
        $admin->update(['password' => 'senha-alterada']);

        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('senha-alterada', $admin->fresh()->password));
        $this->assertSame(1, User::query()->count());
    }

    public function test_seeder_requires_admin_credentials(): void
    {
        config([
            'admin.email' => null,
            'admin.password' => null,
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }
}
