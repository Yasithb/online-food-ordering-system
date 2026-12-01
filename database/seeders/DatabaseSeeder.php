<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Development administrator (credentials come from .env, see config/foodhub.php).
        User::updateOrCreate(
            ['email' => config('foodhub.admin.email')],
            [
                'name' => config('foodhub.admin.name'),
                'phone' => '0112345678',
                'password' => config('foodhub.admin.password'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->call([
            MenuSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
