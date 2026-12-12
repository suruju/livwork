<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = config('livwork.admin.password');

        if (blank($password)) {
            $this->command?->warn('AdminSeeder skipped: set LivWork_ADMIN_PASSWORD in your environment.');

            return;
        }

        $admin = User::query()->updateOrCreate(
            ['email' => config('livwork.admin.email')],
            [
                'name' => config('livwork.admin.name'),
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
                'role_confirmed_at' => now(),
            ],
        );

        $this->command?->info("Admin account ready: {$admin->email}");
    }
}
