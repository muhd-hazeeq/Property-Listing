<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data for local development: php artisan migrate --seed
     *
     * Every account's password is UserFactory's default, see the README.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);

        // The admin's login is public in the README, so never on a live site.
        // Make your own account an admin there: php artisan user:admin <email>
        if (app()->isProduction() || User::where('email', 'admin@example.com')->exists()) {
            return;
        }

        User::factory()->admin()->create([
            'name' => 'ProperLy Admin',
            'email' => 'admin@example.com',
        ]);
    }
}
