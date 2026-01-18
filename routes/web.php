<?php

use Core\Application;

/**
 * Route Definitions
 */

$router = Application::$app->router;

// Home routes
$router->get('/', [App\Controllers\HomeController::class, 'index'], 'home');
$router->get('/about', [App\Controllers\HomeController::class, 'about'], 'about');
$router->get('/contact', [App\Controllers\HomeController::class, 'contact'], 'contact');
$router->post('/contact', [App\Controllers\HomeController::class, 'contactSubmit'], 'contact.submit');

// API routes
$router->group(['prefix' => '/api'], function($router) {
    $router->get('/test', [App\Controllers\ApiController::class, 'test']);
    $router->get('/info', [App\Controllers\ApiController::class, 'info']);
});

// Example route with parameter
$router->get('/users/{id}', function($id) {
    return Application::$app->response->json([
        'message' => "User ID: {$id}",
    ]);
});

// Example protected route with middleware
// $router->get('/dashboard', [DashboardController::class, 'index'])->middleware('AuthMiddleware');
