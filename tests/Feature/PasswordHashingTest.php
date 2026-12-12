<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordHashingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_hashing_driver_is_pinned_to_bcrypt(): void
    {
        $this->assertSame('bcrypt', config('hashing.driver'));
        $this->assertTrue(config('hashing.rehash_on_login'));
    }

    public function test_registration_stores_a_bcrypt_password_hash(): void
    {
        $this->post('/register', [
            'name' => 'Bcrypt User',
            'email' => 'bcrypt-user@example.com',
            'role' => UserRole::Student->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/home');

        $user = User::query()->where('email', 'bcrypt-user@example.com')->firstOrFail();

        $this->assertBcryptHash($user->password, 'Password123!');
    }

    public function test_password_update_stores_a_bcrypt_password_hash(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect();

        $this->assertBcryptHash($user->fresh()->password, 'NewPassword123!');
    }

    public function test_direct_password_assignment_is_hashed_with_bcrypt(): void
    {
        $user = User::factory()->student()->create([
            'password' => 'DirectAssignment123!',
        ]);

        $this->assertBcryptHash($user->password, 'DirectAssignment123!');
    }

    /**
     * Assert the stored value is a bcrypt hash (never plaintext) at the
     * configured cost. Tests run with a lower BCRYPT_ROUNDS for speed,
     * so the expected cost comes from config rather than a fixed 12.
     */
    private function assertBcryptHash(?string $hash, string $plainPassword): void
    {
        $this->assertNotNull($hash);
        $this->assertNotSame($plainPassword, $hash);

        $rounds = str_pad((string) config('hashing.bcrypt.rounds'), 2, '0', STR_PAD_LEFT);

        $this->assertStringStartsWith('$2y$'.$rounds.'$', $hash);
        $this->assertSame('bcrypt', password_get_info($hash)['algoName']);
        $this->assertTrue(Hash::check($plainPassword, $hash));
        $this->assertFalse(Hash::check('wrong-password', $hash));
    }
}
