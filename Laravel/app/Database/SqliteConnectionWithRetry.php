<?php

namespace App\Database;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Log;

class SqliteConnectionWithRetry extends SQLiteConnection
{
    /**
     * Maximum number of retry attempts for locked database.
     */
    protected int $maxRetries = 5;

    /**
     * Base delay in milliseconds between retries.
     */
    protected int $baseDelay = 100;

    /**
     * Execute a query with retry logic for database locking.
     *
     * @param mixed $bindings
     */
    public function statement($query, $bindings = []): bool
    {
        return $this->executeWithRetry(function () use ($query, $bindings) {
            return parent::statement($query, $bindings);
        });
    }

    /**
     * Execute a select query with retry logic.
     *
     * @param mixed $bindings
     * @return array<array<string, mixed>>
     */
    public function select($query, $bindings = [], $useReadPdo = true): array
    {
        return $this->executeWithRetry(function () use ($query, $bindings, $useReadPdo) {
            return parent::select($query, $bindings, $useReadPdo);
        });
    }

    /**
     * Execute a query with retry logic.
     */
    public function executeWithRetry(callable $callback) : mixed
    {
        $attempt       = 0;
        $lastException = null;

        while ($attempt < $this->maxRetries) {
            try {
                return $callback();
            } catch (QueryException $e) {
                $lastException = $e;

                // Check if it's a database locked error
                if ($this->isDatabaseLockedError($e)) {
                    $attempt++;

                    if ($attempt < $this->maxRetries) {
                        // Calculate exponential backoff delay
                        $delay = $this->baseDelay * pow(2, $attempt - 1);

                        // Add some jitter to prevent thundering herd
                        $jitter     = rand(0, 50);
                        $totalDelay = $delay + $jitter;

                        Log::warning("Database locked, retrying in {$totalDelay}ms (attempt {$attempt}/{$this->maxRetries})");

                        usleep($totalDelay * 1000); // Convert to microseconds
                        continue;
                    }
                }

                // If it's not a locking error or we've exhausted retries, re-throw
                throw $e;
            }
        }

        // If we get here, we've exhausted all retries
        if ($lastException !== null) {
            throw $lastException;
        }

        // This should never happen, but just in case
        throw new QueryException('', '', [], new Exception('Unknown database error after retries'));
    }

    /**
     * Check if the exception is due to database locking.
     */
    protected function isDatabaseLockedError(QueryException $e) : bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'database is locked') || str_contains($message, 'SQLSTATE[HY000]: General error: 5') || str_contains($message, 'SQLITE_BUSY');
    }

    /**
     * Set the maximum number of retry attempts.
     */
    public function setMaxRetries(int $maxRetries) : self
    {
        $this->maxRetries = $maxRetries;

        return $this;
    }

    /**
     * Set the base delay between retries.
     */
    public function setBaseDelay(int $baseDelay) : self
    {
        $this->baseDelay = $baseDelay;

        return $this;
    }
}
