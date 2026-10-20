<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $isProduction = app()->environment('production');
        $password = config('app.bootstrap_admin_password');

        if ($isProduction && blank($password)) {
            throw new RuntimeException(
                'BOOTSTRAP_ADMIN_PASSWORD must be set before seeding the superadmin in production.'
            );
        }

        $generated = false;

        if (blank($password)) {
            // Local/testing only: never ship a fixed privileged password in source.
            $password = Str::random(24);
            $generated = true;
        }

        // firstOrCreate: seeding must never reset an existing administrator password.
        $user = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make($password),
                'email' => 'admin@company59.vn',
                'fullname' => 'Quản trị viên Hệ thống 59',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );

        if ($user->wasRecentlyCreated && $generated) {
            $this->command?->warn('Generated local admin password: ' . $password);
        }
    }
}
