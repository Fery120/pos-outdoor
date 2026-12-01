<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Pengisian admin awal dibatalkan: ADMIN_EMAIL dan ADMIN_PASSWORD wajib diatur di file .env.');
        }

        User::updateOrCreate(
            ['email' => mb_strtolower(trim($email))],
            [
                'name' => 'Admin',
                'password' => $password,
                'role' => UserRole::Admin,
                'is_active' => true,
            ],
        );
    }
}
