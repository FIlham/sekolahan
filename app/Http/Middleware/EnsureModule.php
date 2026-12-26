<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureModule
{
    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless(config("school.modules.{$module}"), 404);

        return $next($request);
    }
}
