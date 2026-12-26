<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    private function setAdmin(?string $email, ?string $password): void
    {
        config(['catalogue.admin' => ['username' => 'owner', 'email' => $email, 'password' => $password]]);
    }

    public function test_it_creates_the_admin_from_the_configured_values(): void
    {
        $this->setAdmin('owner@example.com', 'a-long-private-pass');

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('owner', $user->username);
        $this->assertTrue(Hash::check('a-long-private-pass', $user->password));
    }

    public function test_it_refuses_to_run_without_a_password(): void
    {
        $this->setAdmin('owner@example.com', null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD is not set');

        $this->seed(AdminUserSeeder::class);
    }

    public function test_it_refuses_to_run_without_an_email(): void
    {
        $this->setAdmin(null, 'a-long-private-pass');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_EMAIL');

        $this->seed(AdminUserSeeder::class);
    }

    public function test_it_refuses_weak_or_example_passwords(): void
    {
        foreach (['password', 'change-this-password', 'short'] as $weak) {
            $this->setAdmin('owner@example.com', $weak);

            try {
                $this->seed(AdminUserSeeder::class);
                $this->fail("The password '{$weak}' should have been refused.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('too weak', $e->getMessage());
            }
        }

        $this->assertSame(0, User::count());
    }
}
