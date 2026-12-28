<?php

namespace App\Middleware;

use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Authentication Middleware
 */
class Authenticate
{
    public function handle(Request $request, callable $next): Response
    {
        $user = auth();
        if (!$user) {
            if ($request->isAjax() || str_starts_with($request->getPath(), '/api')) {
                return Response::json(['success' => false, 'error' => 'Unauthenticated'], 401);
            }
            return Response::redirect('/admin/login');
        }

        try {
            $current = \App\Models\User::findById((int)($user['id'] ?? 0));
        } catch (\Throwable $error) {
            return Response::json(['success' => false, 'error' => 'Authentication unavailable.'], 503);
        }

        if (!$current || $current['status'] !== 'active' ||
            !hash_equals(\App\Models\User::sessionVersion($current), (string)session()->get('auth_version', ''))) {
            session()->remove('auth_user');
            session()->remove('auth_version');
            session()->regenerate();
            if ($request->isAjax() || str_starts_with($request->getPath(), '/api')) {
                return Response::json(['success' => false, 'error' => 'Please sign in again.'], 401);
            }
            flash('error', 'Your session has expired. Please sign in again.');
            return Response::redirect('/admin/login');
        }

        return $next($request);
    }
}
