<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;

/**
 * CSRF Middleware
 * Validates CSRF token on POST/PUT/PATCH/DELETE requests
 */
class CsrfMiddleware extends Middleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request): mixed
    {
        $method = $request->method();
        
        // Skip GET and HEAD requests
        if (in_array($method, ['GET', 'HEAD'])) {
            return true;
        }
        
        $token = $request->get('_csrf') ?? $request->header('X-CSRF-TOKEN');
        
        if (!$token || !Application::$app->session->validateCsrf($token)) {
            Application::$app->response->setStatusCode(403);
            return 'CSRF token validation failed';
        }
        
        return true;
    }
}
