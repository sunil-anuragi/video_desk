<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /** The desk (admin) can go anywhere. Others only where they are named. */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->user()->role, ['admin', ...$roles], true), 403);

        return $next($request);
    }
}
