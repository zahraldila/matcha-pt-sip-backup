<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;

/**
 * Remembers table/column existence checks for the current request, so repeated
 * Schema::hasTable / hasColumn calls do not each cost a round trip to the remote database.
 */
class SchemaCache
{
    /** @var array<string, bool> */
    private array $tables = [];

    /** @var array<string, array<int, string>> */
    private array $columns = [];

    public static function hasTable(string $table): bool
    {
        $cache = app(self::class);

        return $cache->tables[$table] ??= Schema::hasTable($table);
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $cache = app(self::class);
        $cache->columns[$table] ??= array_map('strtolower', Schema::getColumnListing($table));

        return in_array(strtolower($column), $cache->columns[$table], true);
    }
}
