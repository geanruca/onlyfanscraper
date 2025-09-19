<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class RefreshCsrfToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next) : Response
    {
        // Refresh CSRF token if it's about to expire
        if (Session::has('_token')) {
            $tokenAge = time() - (Session::get('_token_age', 0));

            // Refresh token if it's older than 30 minutes
            if ($tokenAge > 1800) {
                Session::regenerateToken();
                Session::put('_token_age', time());
            }
        } else {
            // Generate initial token age
            Session::put('_token_age', time());
        }

        $response = $next($request);

        // Add CSRF token to response headers for AJAX requests
        if ($request->ajax() || $request->wantsJson()) {
            $response->headers->set('X-CSRF-TOKEN', csrf_token());
        }

        return $response;
    }
}
