<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class DatabaseHelper
{
    /**
     * Execute a callback using the read connection.
     */
    public static function read(callable $callback) : mixed
    {
        $originalConnection = DB::getDefaultConnection();

        try {
            DB::setDefaultConnection('sqlite_read');

            return $callback();
        } finally {
            DB::setDefaultConnection($originalConnection);
        }
    }

    /**
     * Execute a callback using the write connection.
     */
    public static function write(callable $callback) : mixed
    {
        $originalConnection = DB::getDefaultConnection();

        try {
            DB::setDefaultConnection('sqlite_write');

            return $callback();
        } finally {
            DB::setDefaultConnection($originalConnection);
        }
    }

    /**
     * Get a query builder for read operations.
     */
    public static function readQuery(?string $table = null) : mixed
    {
        $connection = DB::connection('sqlite_read');

        return $table ? $connection->table($table) : $connection;
    }

    /**
     * Get a query builder for write operations.
     */
    public static function writeQuery(?string $table = null) : mixed
    {
        $connection = DB::connection('sqlite_write');

        return $table ? $connection->table($table) : $connection;
    }

    /**
     * Execute a transaction on the write connection.
     */
    public static function transaction(\Closure $callback, int $attempts = 1): mixed
    {
        /** @phpstan-ignore argument.templateType */
        return DB::connection('sqlite_write')->transaction($callback, $attempts);
    }

    /**
     * Execute a transaction on the read connection.
     */
    public static function readTransaction(\Closure $callback, int $attempts = 1): mixed
    {
        /** @phpstan-ignore argument.templateType */
        return DB::connection('sqlite_read')->transaction($callback, $attempts);
    }
}
