<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin' || !$user->is_active) {
            return response()->json([
                'message' => 'Forbidden. Administrator access required.',
            ], 403);
        }

        if ($permission !== null && !$user->hasAdminPermission($permission)) {
            return response()->json([
                'message' => 'Forbidden. Missing required admin permission.',
            ], 403);
        }

        return $next($request);
    }
}
