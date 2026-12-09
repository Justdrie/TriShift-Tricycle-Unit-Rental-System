<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (
            !$user ||
            !$user->is_active ||
            $user->role !== $role ||
            $user->active_session_id !== $request->session()->getId()
        ) {
            abort(403, 'You are not authorized to access this page.');
        }

        return $next($request);
    }
}
