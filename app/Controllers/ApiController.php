<?php

namespace App\Controllers;

use Core\Controller;
use Core\Application;

/**
 * API Controller
 * Example controller for JSON API responses
 */
class ApiController extends Controller
{
    /**
     * Test endpoint
     */
    public function test(): string
    {
        return $this->json([
            'success' => true,
            'message' => 'API is working!',
            'data' => [
                'framework' => 'PHP Mini MVC',
                'version' => '1.0.0',
                'php_version' => PHP_VERSION,
            ],
        ]);
    }
    
    /**
     * Get application info
     */
    public function info(): string
    {
        return $this->json([
            'success' => true,
            'data' => [
                'app_name' => Application::$app->getConfig('name'),
                'environment' => Application::$app->getConfig('env'),
                'debug' => Application::$app->getConfig('debug'),
            ],
        ]);
    }
}
