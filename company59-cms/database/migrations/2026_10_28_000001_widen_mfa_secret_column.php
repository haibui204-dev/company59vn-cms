<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-10 follow-up: the encrypted TOTP secret is longer than varchar(255) once
 * Laravel's encrypter wraps it (base64 JSON + MAC). SQLite does not enforce
 * varchar length, so the original migration passed there; MySQL/MariaDB
 * truncate with SQLSTATE 22001. Fresh installs now create TEXT directly; this
 * migration widens any database created before that change.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user') || ! Schema::hasColumn('user', 'mfa_secret')) {
            return;
        }

        Schema::table('user', function (Blueprint $table) {
            $table->text('mfa_secret')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('user') || ! Schema::hasColumn('user', 'mfa_secret')) {
            return;
        }

        Schema::table('user', function (Blueprint $table) {
            $table->string('mfa_secret', 255)->nullable()->change();
        });
    }
};
