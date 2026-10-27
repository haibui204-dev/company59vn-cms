<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-14: privacy consent evidence and the candidate/contact workflow state.
 *
 * All changes are additive and nullable, so existing rows keep working:
 *   - consent_at / consent_version record the notice a submitter accepted.
 *   - status_note / admin_note carry the reviewer's note (PII stays in the
 *     row, never in the audit log).
 *   - status_changed_at / status_changed_by make transitions attributable.
 *   - created_at indexes make the retention purge a bounded query.
 *
 * OD-13 (PII retention/migration) is still pending. No row is moved or
 * deleted by this migration; the scheduled purge stays disabled by default.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact')) {
            Schema::table('contact', function (Blueprint $table) {
                if (! Schema::hasColumn('contact', 'consent_at')) {
                    $table->timestamp('consent_at')->nullable();
                }
                if (! Schema::hasColumn('contact', 'consent_version')) {
                    $table->string('consent_version', 40)->nullable();
                }
                if (! Schema::hasColumn('contact', 'status_note')) {
                    $table->text('status_note')->nullable();
                }
                if (! Schema::hasColumn('contact', 'status_changed_at')) {
                    $table->timestamp('status_changed_at')->nullable();
                }
                if (! Schema::hasColumn('contact', 'status_changed_by')) {
                    $table->unsignedBigInteger('status_changed_by')->nullable();
                }
            });

            $this->addCreatedAtIndex('contact', 'idx_contact_created_at');
        }

        if (Schema::hasTable('formtuyendung')) {
            Schema::table('formtuyendung', function (Blueprint $table) {
                if (! Schema::hasColumn('formtuyendung', 'consent_at')) {
                    $table->timestamp('consent_at')->nullable();
                }
                if (! Schema::hasColumn('formtuyendung', 'consent_version')) {
                    $table->string('consent_version', 40)->nullable();
                }
                if (! Schema::hasColumn('formtuyendung', 'admin_note')) {
                    $table->text('admin_note')->nullable();
                }
                if (! Schema::hasColumn('formtuyendung', 'status_changed_at')) {
                    $table->timestamp('status_changed_at')->nullable();
                }
                if (! Schema::hasColumn('formtuyendung', 'status_changed_by')) {
                    $table->unsignedBigInteger('status_changed_by')->nullable();
                }
            });

            $this->addCreatedAtIndex('formtuyendung', 'idx_formtuyendung_created_at');
        }
    }

    public function down(): void
    {
        $this->dropCreatedAtIndex('contact', 'idx_contact_created_at');
        $this->dropCreatedAtIndex('formtuyendung', 'idx_formtuyendung_created_at');

        foreach (['contact', 'formtuyendung'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $columns = $tableName === 'contact'
                ? ['consent_at', 'consent_version', 'status_note', 'status_changed_at', 'status_changed_by']
                : ['consent_at', 'consent_version', 'admin_note', 'status_changed_at', 'status_changed_by'];

            $existing = array_values(array_filter(
                $columns,
                static fn (string $column): bool => Schema::hasColumn($tableName, $column)
            ));

            if ($existing !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }

    private function addCreatedAtIndex(string $tableName, string $indexName): void
    {
        if (! Schema::hasColumn($tableName, 'created_at') || $this->hasIndex($indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName) {
            $table->index('created_at', $indexName);
        });
    }

    private function dropCreatedAtIndex(string $tableName, string $indexName): void
    {
        if (! Schema::hasTable($tableName) || ! $this->hasIndex($indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }

    private function hasIndex(string $indexName): bool
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return Schema::getConnection()->selectOne(
                "select 1 from sqlite_master where type = 'index' and name = ? limit 1",
                [$indexName]
            ) !== null;
        }

        if ($driver === 'mysql') {
            return Schema::getConnection()->selectOne(
                'select 1 from information_schema.statistics
                 where table_schema = database() and index_name = ? limit 1',
                [$indexName]
            ) !== null;
        }

        return false;
    }
};
