<?php

namespace Tests\Support;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Creates a throwaway, schema-complete and row-empty SQLite database.
 *
 * The schema is copied from database/testing.sqlite (kept migrated by the suite
 * and by CI) and every row except the migrations table is removed in a single
 * transaction. This is much faster than re-running 39 migrations for every test
 * and keeps the shared testing.sqlite untouched.
 */
final class CleanDatabaseFixture
{
    private static ?string $template = null;

    public static function make(): string
    {
        $path = database_path('b03-clean-' . bin2hex(random_bytes(8)) . '.sqlite');

        if (! copy(self::templatePath(), $path)) {
            throw new RuntimeException('Could not create the clean SQLite fixture at ' . $path);
        }

        return $path;
    }

    public static function delete(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function templatePath(): string
    {
        if (self::$template !== null && is_file(self::$template)) {
            return self::$template;
        }

        $source = database_path('testing.sqlite');

        if (! is_file($source)) {
            throw new RuntimeException(
                'database/testing.sqlite is required to build the clean fixture. '
                . 'Run `php artisan migrate --seed` on it (CI does this) and re-run the suite.'
            );
        }

        $template = database_path('b03-clean-template.sqlite');

        if (! copy($source, $template)) {
            throw new RuntimeException('Could not copy database/testing.sqlite for the clean fixture.');
        }

        $pdo = new PDO('sqlite:' . $template);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec('PRAGMA synchronous = OFF');
        $pdo->exec('PRAGMA journal_mode = MEMORY');

        $tables = $pdo->query(
            "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"
        )->fetchAll(PDO::FETCH_COLUMN);

        $migrationsTable = null;
        foreach ($tables as $table) {
            if (preg_match('/(^|_)migrations$/', (string) $table)) {
                $migrationsTable = (string) $table;
                break;
            }
        }

        if ($migrationsTable === null) {
            $pdo = null;
            @unlink($template);

            throw new RuntimeException('database/testing.sqlite has no migrations table; run the suite migrations first.');
        }

        $pdo->beginTransaction();

        try {
            foreach ($tables as $table) {
                $table = (string) $table;

                if ($table === $migrationsTable) {
                    continue;
                }

                $pdo->exec('DELETE FROM "' . str_replace('"', '""', $table) . '"');
            }

            try {
                $pdo->exec('DELETE FROM sqlite_sequence');
            } catch (Throwable $exception) {
                // No AUTOINCREMENT table in this schema; nothing to reset.
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            $pdo = null;
            @unlink($template);

            throw $exception;
        }

        $pdo = null;
        self::$template = $template;

        return $template;
    }
}
