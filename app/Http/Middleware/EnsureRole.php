<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Batasi akses route hanya untuk role tertentu. Admin melewati batas role operasional.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        if ($user->hasRole(UserRole::Admin)) {
            return $next($request);
        }

        if (! in_array($user->roleValue(), $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
