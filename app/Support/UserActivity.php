<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tells whether users have left records anywhere in the system (sales, payments, businesses,
 * role assignments, ...). Such users must not be deleted: deactivate them instead.
 *
 * The list of referencing columns comes from the database's own foreign keys to `users`,
 * so new tables are picked up without touching this class.
 */
class UserActivity
{
    /**
     * Columns that hold a users.id but have no foreign key constraint.
     *
     * @var list<array{0: string, 1: string}>
     */
    protected const EXTRA_REFERENCES = [
        ['staffs', 'user_id'],
    ];

    /** Tables that reference users but are not activity. */
    protected const IGNORED_TABLES = ['sessions', 'password_reset_tokens'];

    protected const CACHE_KEY = 'user_activity.references';

    /**
     * Of the given user ids, the ones that have at least one referencing record.
     *
     * @param  iterable<string>  $userIds
     * @return Collection<int, string>
     */
    public static function userIdsWithActivity(iterable $userIds): Collection
    {
        $userIds = collect($userIds)->filter()->unique()->values();

        if ($userIds->isEmpty()) {
            return collect();
        }

        $query = null;

        foreach (static::references() as [$table, $column]) {
            $part = DB::table($table)
                ->select($column . ' as user_id')
                ->whereIn($column, $userIds);

            $query = $query ? $query->union($part) : $part;
        }

        return $query ? $query->pluck('user_id')->unique()->values() : collect();
    }

    public static function hasActivity(string $userId): bool
    {
        return static::userIdsWithActivity([$userId])->isNotEmpty();
    }

    /**
     * @return list<array{0: string, 1: string}> [table, column] pairs that point at users.id
     */
    public static function references(): array
    {
        return Cache::remember(static::CACHE_KEY, now()->addHour(), function () {
            $refs = collect(static::foreignKeyReferences());

            foreach (static::EXTRA_REFERENCES as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    $refs->push([$table, $column]);
                }
            }

            return $refs
                ->reject(fn ($ref) => in_array($ref[0], static::IGNORED_TABLES, true))
                ->unique(fn ($ref) => $ref[0] . '.' . $ref[1])
                ->values()
                ->all();
        });
    }

    public static function forgetCachedReferences(): void
    {
        Cache::forget(static::CACHE_KEY);
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    protected static function foreignKeyReferences(): array
    {
        // One information_schema query on MySQL/MariaDB; Schema::getForeignKeys per table is very slow there.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return collect(DB::select(
                'select TABLE_NAME as t, COLUMN_NAME as c from information_schema.KEY_COLUMN_USAGE
                 where REFERENCED_TABLE_SCHEMA = database() and REFERENCED_TABLE_NAME = ? and REFERENCED_COLUMN_NAME = ?',
                ['users', 'id']
            ))->map(fn ($row) => [$row->t, $row->c])->all();
        }

        $refs = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getForeignKeys($table) as $fk) {
                if ($fk['foreign_table'] === 'users' && count($fk['columns']) === 1) {
                    $refs[] = [$table, $fk['columns'][0]];
                }
            }
        }

        return $refs;
    }
}
