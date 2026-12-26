<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates (or updates) the single administrator account from your .env file.
 *
 * Nothing about the admin is written in the source code. If you have not set
 * ADMIN_EMAIL and a strong ADMIN_PASSWORD in .env, this seeder stops with a
 * clear message instead of creating an account with a guessable password.
 */
class AdminUserSeeder extends Seeder
{
    /** Passwords people copy from examples. They are never accepted. */
    private const REFUSED_PASSWORDS = [
        'password', 'password1', 'change-this-password', 'changeme', 'your_password_here',
        '12345678', 'qwerty123', 'admin123', 'letmein123',
    ];

    public function run(): void
    {
        $admin = config('catalogue.admin');
        $email = (string) $admin['email'];
        $password = (string) $admin['password'];

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_EMAIL is missing or is not a valid email address. Set it in your .env file, then run the seeder again.');
        }

        if ($password === '') {
            throw new RuntimeException('ADMIN_PASSWORD is not set. Add a strong password of your own to your .env file, then run the seeder again.');
        }

        if (mb_strlen($password) < 8 || in_array(mb_strtolower($password), self::REFUSED_PASSWORDS, true)) {
            throw new RuntimeException('ADMIN_PASSWORD is too weak. Use at least 8 characters and do not copy an example password.');
        }

        User::updateOrCreate(
            ['email' => $email],
            ['username' => $admin['username'], 'password' => $password] // hashed by the User model cast
        );
    }
}
