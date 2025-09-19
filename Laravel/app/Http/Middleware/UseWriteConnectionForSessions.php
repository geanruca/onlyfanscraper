<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UseWriteConnectionForSessions
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next) : Response
    {
        // Store the original connection
        $originalConnection = DB::getDefaultConnection();

        try {
            // Force session operations to use the write connection
            DB::setDefaultConnection('sqlite_write');

            $response = $next($request);

            return $response;
        } finally {
            // Always reset to the original connection, even if an exception occurs
            DB::setDefaultConnection($originalConnection);
        }
    }
}
