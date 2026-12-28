<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Models\DeskSession;
use Core\Request;
use Core\Response;

final class Authenticate
{
    public function handle(Request $request, callable $next): Response
    {
        try {
            $active = DeskSession::validate();
        } catch (\Throwable $error) {
            return Response::json(['error'=>'Authentication unavailable.'],503,['Cache-Control'=>'private, no-store']);
        }
        $response = $active ? $next($request) : Response::json(['error'=>'Please sign in again.'],401);
        return $response->header('Cache-Control','private, no-store');
    }
}
