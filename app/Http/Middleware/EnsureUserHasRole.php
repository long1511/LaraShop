<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: `->middleware('role:admin,staff')`.
 * Fine-grained rules (e.g. "only admins delete products") live in Policies.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        abort_if($user === null || ! $user->hasRole(...$allowed), 403, 'Bạn không có quyền truy cập chức năng này.');

        return $next($request);
    }
}
