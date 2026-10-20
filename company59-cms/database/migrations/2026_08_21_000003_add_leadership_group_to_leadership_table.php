<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leadership') && !Schema::hasColumn('leadership', 'leadership_group')) {
            Schema::table('leadership', function (Blueprint $table) {
                $table->string('leadership_group', 50)->default('board')->after('military_rank');
            });
        }

        // Populate default groups based on known leader titles/roles
        try {
            DB::table('leadership')
                ->whereIn('leadership_id', [37, 36, 35, 39])
                ->update(['leadership_group' => 'board']);

            DB::table('leadership')
                ->whereIn('leadership_id', [34, 38])
                ->update(['leadership_group' => 'department_heads']);
        } catch (\Throwable $e) {
            // Ignore if records do not exist
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leadership') && Schema::hasColumn('leadership', 'leadership_group')) {
            Schema::table('leadership', function (Blueprint $table) {
                $table->dropColumn('leadership_group');
            });
        }
    }
};
