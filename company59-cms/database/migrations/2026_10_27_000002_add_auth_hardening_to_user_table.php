<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-10 auth hardening columns.
 *
 * - mfa_secret / mfa_enabled_at / mfa_recovery_codes: dependency-free TOTP
 *   (RFC 6238) plus hashed one-time recovery codes. MFA_ENABLED=false by
 *   default; the columns are inert until the owner approves OD-12.
 * - mfa_last_used_step: rejects TOTP replay inside the accepted window.
 * - must_change_password: admin "force password reset" lock.
 * - session_version: revokes every existing session without changing the
 *   password (admin "log out all sessions", role/status change, reset).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user')) {
            return;
        }

        Schema::table('user', function (Blueprint $table) {
            if (! Schema::hasColumn('user', 'mfa_secret')) {
                // Encrypted TOTP secret (Laravel encrypter JSON + base64) is
                // longer than 255 chars; SQLite ignores varchar length but
                // MySQL/MariaDB reject it. TEXT keeps the ciphertext intact.
                $table->text('mfa_secret')->nullable();
            }
            if (! Schema::hasColumn('user', 'mfa_enabled_at')) {
                $table->timestamp('mfa_enabled_at')->nullable();
            }
            if (! Schema::hasColumn('user', 'mfa_recovery_codes')) {
                $table->text('mfa_recovery_codes')->nullable();
            }
            if (! Schema::hasColumn('user', 'mfa_last_used_step')) {
                $table->unsignedBigInteger('mfa_last_used_step')->nullable();
            }
            if (! Schema::hasColumn('user', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false);
            }
            if (! Schema::hasColumn('user', 'session_version')) {
                $table->unsignedInteger('session_version')->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('user')) {
            return;
        }

        Schema::table('user', function (Blueprint $table) {
            foreach ([
                'mfa_secret',
                'mfa_enabled_at',
                'mfa_recovery_codes',
                'mfa_last_used_step',
                'must_change_password',
                'session_version',
            ] as $column) {
                if (Schema::hasColumn('user', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
