<?php

namespace App\Session;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Log;

use function is_array;

class DatabaseSessionHandlerWithRetry extends DatabaseSessionHandler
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
     * Write a session to the database with retry logic.
     */
    public function write($sessionId, $data): bool
    {
        return $this->executeWithRetry(function () use ($sessionId, $data) {
            // Ensure CSRF token is included in session data
            $sessionData = unserialize($data);
            if (is_array($sessionData) && !isset($sessionData['_token'])) {
                $sessionData['_token'] = csrf_token();
                $data                  = serialize($sessionData);
            }

            return parent::write($sessionId, $data);
        });
    }

    /**
     * Update a session in the database with retry logic.
     *
     * @param string $sessionId
     * @param string $data
     */
    public function update($sessionId, $data): bool
    {
        return $this->executeWithRetry(function () use ($sessionId, $data) {
            // Ensure CSRF token is included in session data
            $sessionData = unserialize($data);
            if (is_array($sessionData) && !isset($sessionData['_token'])) {
                $sessionData['_token'] = csrf_token();
                $data                  = serialize($sessionData);
            }

            return parent::write($sessionId, $data);
        });
    }

    /**
     * Delete a session from the database with retry logic.
     */
    public function destroy($sessionId) : bool
    {
        return $this->executeWithRetry(function () use ($sessionId) {
            return parent::destroy($sessionId);
        });
    }

    /**
     * Execute a callback with retry logic for database locking.
     */
    protected function executeWithRetry(callable $callback) : mixed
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

                        Log::warning("Session database locked, retrying in {$totalDelay}ms (attempt {$attempt}/{$this->maxRetries})");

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
        throw new QueryException('', '', [], new Exception('Unknown session database error after retries'));
    }

    /**
     * Check if the exception is due to database locking.
     */
    protected function isDatabaseLockedError(QueryException $e) : bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'database is locked') || str_contains($message, 'SQLSTATE[HY000]: General error: 5') || str_contains($message, 'SQLITE_BUSY');
    }
}
