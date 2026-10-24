<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Disable (do not delete) legacy QA/fixture accounts left in a deployed
     * database. Passwords are not reset here; operators rotate them separately.
     */
    public function up(): void
    {
        if (!Schema::hasTable('user')) {
            return;
        }

        $fixtureIds = DB::table('user')
            ->pluck('username', 'user_id')
            ->filter(fn ($username) => self::isFixtureUsername((string) $username))
            ->keys()
            ->all();

        if (!empty($fixtureIds)) {
            DB::table('user')->whereIn('user_id', $fixtureIds)->update(['status' => 0]);
        }
    }

    public function down(): void
    {
        // Non-destructive cleanup: do not re-enable fixture accounts.
    }

    private static function isFixtureUsername(string $username): bool
    {
        return str_starts_with($username, 'bulk_')
            || str_contains($username, '_ui_')
            || (bool) preg_match('/(^|_)test($|_)/i', $username);
    }
};
