<?php

namespace Database\Seeders;

use App\Domain\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->where('email', 'admin@piovera.com')->delete();

        User::query()->updateOrCreate(
            ['email' => 'superadmin@piovera.me'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('piovera@2027@'),
                'role' => UserRole::SUPER_ADMIN,
                'phone' => '01028491560',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
