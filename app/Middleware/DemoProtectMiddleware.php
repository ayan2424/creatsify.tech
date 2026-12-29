<?php

namespace App\Middleware;

use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Live Marketplace Demo Mode Protection Middleware
 * Prevents malicious or accidental modification/deletion of core data during buyer previews.
 */
class DemoProtectMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (env('DEMO_MODE', false) === true &&
            !in_array($request->getMethod(), ['GET','HEAD','OPTIONS'], true)) {
            return Response::json(['error'=>'Demo mode is read-only.'], 403);
        }
        return $next($request);
    }
}
