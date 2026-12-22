<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan db:seed` only creates the administrator account.
 * Every product and category in the shop is added by the admin in the panel,
 * and the storefront simply displays whatever is in the database.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);
    }
}
