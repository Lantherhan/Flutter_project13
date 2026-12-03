<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;

class RequireHttps
{
    public function handle(Request $request, Closure $next)
    {
        if (config('security.force_https') && !$request->isSecure()) {
            throw new ApiException('HTTPS_REQUIRED', 'Use a secure HTTPS connection.', 426);
        }

        return $next($request);
    }
}
