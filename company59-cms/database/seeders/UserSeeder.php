<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.bootstrap_admin_password');

        if (app()->environment('production') && blank($password)) {
            throw new RuntimeException(
                'BOOTSTRAP_ADMIN_PASSWORD must be set before seeding the superadmin in production.'
            );
        }

        // Local/testing convenience only. Never used when APP_ENV=production.
        $password = $password ?: '<redacted>';

        // firstOrCreate: seeding must never reset an existing administrator password.
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make($password),
                'email' => 'admin@company59.vn',
                'fullname' => 'Quản trị viên Hệ thống 59',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );
    }
}
