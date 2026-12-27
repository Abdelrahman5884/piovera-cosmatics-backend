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
        User::query()->updateOrCreate(
            ['email' => 'admin@piovera.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Piovera@2026'),
                'role' => UserRole::SUPER_ADMIN,
                'phone' => '01028491560',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
