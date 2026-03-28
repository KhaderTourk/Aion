<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@aion.test'],
            [
                'name' => 'Aion Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'kyc_status' => true,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'client@aion.test'],
            [
                'name' => 'Demo Client',
                'password' => Hash::make('password'),
                'role' => UserRole::Client,
                'kyc_status' => false,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'freelancer@aion.test'],
            [
                'name' => 'Demo Freelancer',
                'password' => Hash::make('password'),
                'role' => UserRole::Freelancer,
                'kyc_status' => false,
            ]
        );
    }
}
