<?php

namespace App\Middleware;

use App\Models\Traffic;
use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Live Traffic & Analytics Middleware
 */
class AnalyticsMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        // Execute request first
        $response = $next($request);

        if ($request->getMethod()==='GET' && !str_starts_with($request->getPath(), '/admin')) {
            Traffic::record('pageview','direct',$request->getPath());
        }

        return $response;
    }
}
