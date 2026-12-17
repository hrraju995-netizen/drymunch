<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (!$user || $user->role !== 'admin' || !$user->is_active) {
            return redirect()->route('admin.login');
        }

        if (!$user->hasAdminPermission($permission)) {
            return response()->view('admin.forbidden', [
                'permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
