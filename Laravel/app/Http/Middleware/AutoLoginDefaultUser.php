<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginDefaultUser
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next) : Response
    {
        // Only auto-login if user is not already authenticated
        if (!Auth::check()) {
            // Get default user credentials from environment or use defaults
            $email    = env('DEFAULT_USER_EMAIL', 'admin@example.com');
            $name     = env('DEFAULT_USER_NAME', 'Default Admin');
            $password = env('DEFAULT_USER_PASSWORD', 'password');

            // Find or create the default user
            $defaultUser = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'              => $name,
                    'email'             => $email,
                    'password'          => bcrypt($password),
                    'email_verified_at' => now(),
                ],
            );

            // Log in the default user
            Auth::login($defaultUser);
        }

        return $next($request);
    }
}
