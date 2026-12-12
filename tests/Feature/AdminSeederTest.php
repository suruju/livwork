<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_admin_when_password_is_configured(): void
    {
        config([
            'livwork.admin.name' => 'LivWork Admin',
            'livwork.admin.email' => 'admin@example.com',
            'livwork.admin.password' => 'Password123!',
        ]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('Password123!', $admin->password));
    }

    public function test_seeder_skips_when_password_is_missing(): void
    {
        config([
            'livwork.admin.email' => 'admin@example.com',
            'livwork.admin.password' => null,
        ]);

        $this->seed(AdminSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }
}
