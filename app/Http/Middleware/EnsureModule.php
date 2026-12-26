<?php

namespace App\Http\Middleware;

use App\Services\SchoolSettings;
use Closure;
use Illuminate\Http\Request;

class EnsureModule
{
    public function __construct(private SchoolSettings $settings) {}

    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless($this->settings->moduleEnabled($module), 404);

        return $next($request);
    }
}
