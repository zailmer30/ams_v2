<?php

namespace App\Http\Middleware;

use App\Exceptions\MissingPermissionException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->can($permission)) {
            throw new MissingPermissionException($permission);
        }

        return $next($request);
    }
}
