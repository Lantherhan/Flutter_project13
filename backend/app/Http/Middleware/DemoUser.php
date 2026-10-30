<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * TEMPORARY auth for Week 13: identifies the user by the X-User-Id header.
 * TODO Week 14: replace with Laravel Sanctum tokens + real role-based authorization.
 * Usage: DemoUser::class (any role) or DemoUser::class.':faculty,staff'
 */
class DemoUser
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $id = $request->header('X-User-Id');
        if (!$id) {
            throw new ApiException('UNAUTHENTICATED', 'Please sign in first.', 401);
        }
        $user = User::find($id);
        if (!$user) {
            throw new ApiException('UNAUTHENTICATED', 'Unknown user.', 401);
        }
        if ($roles && !in_array($user->role, $roles, true)) {
            throw new ApiException('FORBIDDEN', 'Your role is not allowed to do this action.', 403);
        }
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
