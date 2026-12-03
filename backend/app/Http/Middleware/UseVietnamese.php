<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class UseVietnamese
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale('vi');

        return $next($request);
    }
}
