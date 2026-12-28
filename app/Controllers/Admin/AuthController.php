<?php

namespace App\Controllers\Admin;

use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Admin Authentication Controller
 */
class AuthController
{
    public function showLogin(Request $request): Response
    {
        if (auth()) {
            return Response::redirect('/admin');
        }

        return view('admin/auth/login', [
            'meta_title' => 'Sign In | Creatsify Admin Desk'
        ]);
    }

    public function login(Request $request): Response
    {
        $response = (new \App\Controllers\Api\DeskAuthController())->login($request);
        $data = json_decode($response->getContent(), true);
        if (empty($data['user'])) {
            flash('error', $data['error'] ?? 'Use the new desk to verify your authenticator code.');
            return Response::redirect('/admin/login');
        }
        return Response::redirect($data['user']['role'] === 'editor' ? '/admin/posts' : '/admin');
    }

    public function demoLogin(Request $request): Response
    {
        return Response::redirect('/admin/login');
    }

    public function logout(Request $request): Response
    {
        (new \App\Controllers\Api\DeskAuthController())->logout();
        return Response::redirect('/admin/login');
    }
}
