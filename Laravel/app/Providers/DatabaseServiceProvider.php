<?php

namespace App\Providers;

use App\Database\SqliteConnectionWithRetry;
use App\Database\SqliteReadWriteManager;
use App\Session\DatabaseSessionHandlerWithRetry;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;

class DatabaseServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register() : void
    {
        // Register the custom SQLite read/write manager
        $this->app->singleton('db.sqlite.rw', function ($app) {
            return new SqliteReadWriteManager($app, $app['db.factory']);
        });

        // Register custom SQLite connection with retry logic
        $this->app->extend('db.connection.sqlite_write', function ($connection, $app) {
            return new SqliteConnectionWithRetry(
                $connection->getPdo(),
                $connection->getDatabaseName(),
                $connection->getTablePrefix(),
                $connection->getConfig(),
            );
        });

        // Register custom session handler with retry logic
        $this->app->extend('session.database', function ($handler, $app) {
            return new DatabaseSessionHandlerWithRetry(
                $app['db']->connection($app['config']['session.connection']),
                $app['config']['session.table'],
                $app['config']['session.lifetime'],
                $app,
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot() : void
    {
        // Set up read/write splitting for the default connection
        $this->setupReadWriteSplitting();

        // Boot the custom manager
        $this->app->make('db.sqlite.rw')->boot();
    }

    /**
     * Set up read/write splitting for database connections.
     */
    protected function setupReadWriteSplitting() : void
    {
        // Listen for query events to automatically route queries
        Event::listen(QueryExecuted::class, function (QueryExecuted $event) {
            $this->handleQueryRouting($event);
        });
    }

    /**
     * Handle automatic query routing based on query type.
     */
    protected function handleQueryRouting(QueryExecuted $event) : void
    {
        $connection = $event->connection;

        // Only handle sqlite connections
        if ($connection->getName() !== 'sqlite') {
            return;
        }

        $sql = strtoupper(trim($event->sql));

        // Route SELECT queries to read connection
        if (str_starts_with($sql, 'SELECT')) {
            $this->ensureReadConnection($connection);
        }
        // Route write queries to write connection
        elseif (str_starts_with($sql, 'INSERT') || str_starts_with($sql, 'UPDATE') || str_starts_with($sql, 'DELETE') || str_starts_with($sql, 'CREATE') || str_starts_with($sql, 'ALTER') || str_starts_with($sql, 'DROP')) {
            $this->ensureWriteConnection($connection);
        }
    }

    /**
     * Ensure the connection is using the read database.
     */
    protected function ensureReadConnection(Connection $connection) : void
    {
        // For now, we'll just log that we're routing to read
        // The actual routing will be handled by the custom manager
        if ($connection->getName() === 'sqlite') {
            Log::info('Routing query to read connection');
        }
    }

    /**
     * Ensure the connection is using the write database.
     */
    protected function ensureWriteConnection(Connection $connection) : void
    {
        // For now, we'll just log that we're routing to write
        // The actual routing will be handled by the custom manager
        if ($connection->getName() === 'sqlite') {
            Log::info('Routing query to write connection');
        }
    }
}
