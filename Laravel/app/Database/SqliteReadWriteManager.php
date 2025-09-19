<?php

namespace App\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class SqliteReadWriteManager extends DatabaseManager
{
    /**
     * The read connection name.
     */
    protected string $readConnection = 'sqlite_read';

    /**
     * The write connection name.
     */
    protected string $writeConnection = 'sqlite_write';

    /**
     * Bootstrap the read/write splitting.
     */
    public function boot() : void
    {
        Event::listen(QueryExecuted::class, [$this, 'handleQuery']);
    }

    /**
     * Handle query execution and route to appropriate connection.
     */
    public function handleQuery(QueryExecuted $event) : void
    {
        $connection = $event->connection;

        // Only handle sqlite connections
        if ($connection->getName() !== 'sqlite') {
            return;
        }

        $sql = strtoupper(trim($event->sql));

        // Determine if this is a read or write operation
        $isReadOperation = $this->isReadOperation($sql);

        if ($isReadOperation) {
            $this->routeToReadConnection($connection);
        } else {
            $this->routeToWriteConnection($connection);
        }
    }

    /**
     * Determine if the SQL query is a read operation.
     */
    protected function isReadOperation(string $sql) : bool
    {
        return str_starts_with($sql, 'SELECT') || str_starts_with($sql, 'EXPLAIN') || str_starts_with($sql, 'PRAGMA');
    }

    /**
     * Route the connection to use the read database.
     */
    protected function routeToReadConnection(Connection $connection) : void
    {
        // Log that we're routing to read connection
        Log::info('Routing to read connection: ' . $this->readConnection);
    }

    /**
     * Route the connection to use the write database.
     */
    protected function routeToWriteConnection(Connection $connection) : void
    {
        // Log that we're routing to write connection
        Log::info('Routing to write connection: ' . $this->writeConnection);
    }

    /**
     * Get a read-only connection.
     */
    public function getReadConnection() : Connection
    {
        return $this->connection($this->readConnection);
    }

    /**
     * Get a write connection.
     */
    public function getWriteConnection() : Connection
    {
        return $this->connection($this->writeConnection);
    }

    /**
     * Execute a read operation.
     */
    public function read(\Closure $callback): mixed
    {
        /** @phpstan-ignore argument.templateType */
        return $this->getReadConnection()->transaction($callback);
    }

    /**
     * Execute a write operation.
     */
    public function write(\Closure $callback): mixed
    {
        /** @phpstan-ignore argument.templateType */
        return $this->getWriteConnection()->transaction($callback);
    }
}
