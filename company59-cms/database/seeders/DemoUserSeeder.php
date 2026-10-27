<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Database\Seeders\Concerns\GuardsDemoContent;

/**
 * Demo/editor account for local and testing environments only.
 * DatabaseSeeder does not call this in production; direct invocation is also blocked.
 */
class DemoUserSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        if (app()->environment('production')) {
            throw new RuntimeException('DemoUserSeeder must not run in production.');
        }

        $password = config('app.bootstrap_editor_password');
        $generated = false;

        if (blank($password)) {
            $password = Str::random(20);
            $generated = true;
        }

        $user = User::firstOrCreate(
            ['username' => 'editor'],
            [
                'password' => Hash::make($password),
                'email' => 'editor@company59.vn',
                'fullname' => 'Biên tập viên Nội dung',
                'role' => 'editor',
                'status' => 1,
            ]
        );

        if ($user->wasRecentlyCreated && $generated) {
            $this->command?->warn('Generated local editor password: ' . $password);
        }
    }
}
