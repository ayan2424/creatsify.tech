<?php

namespace App\Middleware;

use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - CSRF Protection Middleware
 */
class CsrfMiddleware
{
    private array $except = [
        '/api/webhooks/whatsapp',
        '/api/chat/send',
        '/api/chat/messages',
        '/api/chat/poll',
        '/api/v1/analytics/hit',
        '/api/v1/csp-report',
    ];

    public function handle(Request $request, callable $next): Response
    {
        $method = $request->getMethod();
        $path = $request->getPath();

        // Safe methods do not require CSRF verification
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'])) {
            return $next($request);
        }

        // Whitelisted endpoints
        foreach ($this->except as $exempt) {
            if ($path === $exempt) {
                return $next($request);
            }
        }

        $token = $request->getHeader('X-CSRF-Token') ?? $request->post('_csrf_token');
        if (!is_string($token)) $token=null;

        if (!session()->validateToken($token)) {
            if ($request->isAjax() || str_starts_with($path,'/api/')) {
                return Response::json(['success' => false, 'error' => 'Invalid or expired CSRF token.'], 419);
            }
            flash('error', 'Session expired. Please try again.');
            return Response::redirect($request->getUri() ?: '/');
        }

        return $next($request);
    }
}
