<?php

/**
 * PHP Mini MVC Framework
 * Entry Point
 */

// Define base path
define('BASE_PATH', dirname(__DIR__));

// Load Composer autoloader
require BASE_PATH . '/vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->load();

// Load configuration
$config = require BASE_PATH . '/config/app.php';

// Initialize application
$app = new Core\Application($config);

// Load routes
require BASE_PATH . '/routes/web.php';

// Run the application
$app->run();
