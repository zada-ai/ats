<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $header = $request->bearerToken();
        $user = $header ? User::where('api_token', hash('sha256', $header))->first() : null;

        if (! $user) {
            return response()->json(['message' => 'Authentication required.'], 401);
        }

        $request->attributes->set('auth_user', $user);

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => "Access denied for role '{$user->role}'. Required: ".implode(', ', $roles).'.',
            ], 403);
        }

        return $next($request);
    }
}
