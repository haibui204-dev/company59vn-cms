<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make('<redacted>'),
                'email' => 'admin@company59.vn',
                'fullname' => 'Quản trị viên Hệ thống 59',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );

        User::updateOrCreate(
            ['username' => 'editor'],
            [
                'password' => Hash::make('editor123'),
                'email' => 'editor@company59.vn',
                'fullname' => 'Biên tập viên Nội dung',
                'role' => 'editor',
                'status' => 1,
            ]
        );
    }
}
