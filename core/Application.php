<?php

namespace Core;

/**
 * Main Application Class
 * Bootstraps the framework and handles the request lifecycle
 */
class Application
{
    public static Application $app;
    public Router $router;
    public Request $request;
    public Response $response;
    public Session $session;
    public ?Database $db = null;
    public ?Controller $controller = null;
    
    public array $config;
    public string $basePath;
    
    public function __construct(array $config = [])
    {
        self::$app = $this;
        $this->config = $config;
        $this->basePath = BASE_PATH;
        
        // Set timezone
        date_default_timezone_set($config['timezone'] ?? 'UTC');
        
        // Initialize core components
        $this->request = new Request();
        $this->response = new Response();
        $this->session = new Session();
        $this->router = new Router($this->request, $this->response);
        
        // Initialize database if configured
        $this->initDatabase();
        
        // Set up error handling
        $this->setupErrorHandling();
    }
    
    /**
     * Initialize database connection
     */
    protected function initDatabase(): void
    {
        $dbConfig = require $this->basePath . '/config/database.php';
        if ($dbConfig['database']) {
            $this->db = Database::getInstance($dbConfig);
        }
    }
    
    /**
     * Set up error handling based on debug mode
     */
    protected function setupErrorHandling(): void
    {
        if ($this->config['debug'] ?? false) {
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
        } else {
            error_reporting(0);
            ini_set('display_errors', '0');
        }
        
        set_exception_handler([$this, 'handleException']);
    }
    
    /**
     * Handle uncaught exceptions
     */
    public function handleException(\Throwable $e): void
    {
        if ($this->config['debug'] ?? false) {
            echo '<h1>Error</h1>';
            echo '<p><strong>Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<p><strong>File:</strong> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        } else {
            $this->response->setStatusCode(500);
            View::render('errors/500', ['message' => 'Internal Server Error']);
        }
    }
    
    /**
     * Run the application
     */
    public function run(): void
    {
        try {
            echo $this->router->resolve();
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }
    
    /**
     * Get configuration value
     */
    public function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }
}
