<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers table/column existence checks, so repeated Schema::hasTable / hasColumn calls
 * do not each cost a round trip to the remote database.
 *
 * Only "exists" is shared between requests: a missing table or column is checked again on the
 * next request, so a migration takes effect immediately.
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

        return $cache->tables[$table] ??= Cache::get("schema.table.{$table}")
            ?? tap(Schema::hasTable($table), fn (bool $exists) => $exists && Cache::put("schema.table.{$table}", true, now()->addMinutes(10)));
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $cache = app(self::class);
        $column = strtolower($column);
        if (! isset($cache->columns[$table]) && in_array($column, Cache::get("schema.columns.{$table}", []), true)) {
            return true;
        }
        $cache->columns[$table] ??= tap(
            array_map('strtolower', Schema::getColumnListing($table)),
            fn (array $columns) => Cache::put("schema.columns.{$table}", $columns, now()->addMinutes(10))
        );

        return in_array($column, $cache->columns[$table], true);
    }
}
