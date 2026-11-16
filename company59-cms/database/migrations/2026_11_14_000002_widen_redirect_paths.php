<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Legacy Company 59 news URLs carry a long "lorem ipsum" slug (281 chars in
 * the longest observed row). `redirects.source_path` was created as 255, so a
 * 301 for those URLs would be truncated or rejected on MySQL strict mode.
 *
 * 512 keeps the unique index inside the InnoDB 3072-byte key budget
 * (512 * 4 bytes for utf8mb4) while covering every observed legacy path.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        Schema::table('redirects', function (Blueprint $table) {
            $table->string('source_path', 512)->change();
            $table->string('target_path', 512)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        Schema::table('redirects', function (Blueprint $table) {
            $table->string('source_path', 255)->change();
            $table->string('target_path', 255)->change();
        });
    }
};
