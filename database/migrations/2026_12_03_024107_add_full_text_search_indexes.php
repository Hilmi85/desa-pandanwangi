<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $searchableTables = [
        'posts' => ['title', 'excerpt', 'content'],
        'events' => ['title', 'description'],
        'galleries' => ['title', 'description'],
        'documents' => ['title', 'description'],
        'services' => ['name', 'short_description', 'description'],
        'potentials' => ['name', 'description'],
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $this->createSqliteFtsIndexes();

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($this->searchableTables as $tableName => $columns) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns): void {
                    $table->fullText($columns, "{$tableName}_search_fulltext");
                });
            }

            return;
        }

        if ($driver === 'pgsql') {
            foreach ($this->searchableTables as $tableName => $columns) {
                $expression = implode(" || ' ' || ", array_map(
                    static fn (string $column): string => "coalesce({$column}, '')",
                    $columns,
                ));

                DB::statement("CREATE INDEX {$tableName}_search_fulltext ON {$tableName} USING GIN (to_tsvector('simple', {$expression}))");
            }

            return;
        }

        throw new RuntimeException('Full-text search indexes are configured for SQLite, MySQL, MariaDB, and PostgreSQL.');
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            foreach (array_keys($this->searchableTables) as $tableName) {
                DB::statement("DROP TRIGGER IF EXISTS {$tableName}_fts_ai");
                DB::statement("DROP TRIGGER IF EXISTS {$tableName}_fts_au");
                DB::statement("DROP TRIGGER IF EXISTS {$tableName}_fts_ad");
                DB::statement("DROP TABLE IF EXISTS {$tableName}_fts");
            }

            return;
        }

        foreach (array_keys($this->searchableTables) as $tableName) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropFullText("{$tableName}_search_fulltext");
                });

                continue;
            }

            if ($driver === 'pgsql') {
                DB::statement("DROP INDEX IF EXISTS {$tableName}_search_fulltext");
            }
        }
    }

    private function createSqliteFtsIndexes(): void
    {
        foreach ($this->searchableTables as $tableName => $columns) {
            $ftsTable = "{$tableName}_fts";
            $columnList = implode(', ', $columns);
            $newValues = implode(', ', array_map(static fn (string $column): string => "NEW.{$column}", $columns));
            $oldValues = implode(', ', array_map(static fn (string $column): string => "OLD.{$column}", $columns));

            DB::statement("CREATE VIRTUAL TABLE {$ftsTable} USING fts5({$columnList}, content='{$tableName}', content_rowid='id')");
            DB::statement("CREATE TRIGGER {$tableName}_fts_ai AFTER INSERT ON {$tableName} BEGIN INSERT INTO {$ftsTable}(rowid, {$columnList}) VALUES (NEW.id, {$newValues}); END");
            DB::statement("CREATE TRIGGER {$tableName}_fts_au AFTER UPDATE ON {$tableName} BEGIN INSERT INTO {$ftsTable}({$ftsTable}, rowid, {$columnList}) VALUES ('delete', OLD.id, {$oldValues}); INSERT INTO {$ftsTable}(rowid, {$columnList}) VALUES (NEW.id, {$newValues}); END");
            DB::statement("CREATE TRIGGER {$tableName}_fts_ad AFTER DELETE ON {$tableName} BEGIN INSERT INTO {$ftsTable}({$ftsTable}, rowid, {$columnList}) VALUES ('delete', OLD.id, {$oldValues}); END");
            DB::statement("INSERT INTO {$ftsTable}({$ftsTable}) VALUES ('rebuild')");
        }
    }
};
