<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates (or updates) the single administrator account from config/catalogue.php. */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('catalogue.admin');

        User::updateOrCreate(
            ['email' => $admin['email']],
            ['username' => $admin['username'], 'password' => $admin['password']] // hashed by the User model cast
        );
    }
}
