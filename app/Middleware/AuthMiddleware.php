<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;

/**
 * Auth Middleware
 * Example middleware for authentication
 */
class AuthMiddleware extends Middleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request): mixed
    {
        $session = Application::$app->session;
        
        if (!$session->get('user_id')) {
            Application::$app->response->redirect('/login');
            exit;
        }
        
        return true;
    }
}
