<?php

namespace Core;

/**
 * Router Class
 * Handles URL routing and dispatching to controllers
 */
class Router
{
    protected Request $request;
    protected Response $response;
    protected array $routes = [];
    protected array $namedRoutes = [];
    protected string $currentGroupPrefix = '';
    protected array $currentGroupMiddleware = [];
    
    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;
    }
    
    /**
     * Add a GET route
     */
    public function get(string $path, array|callable $callback, ?string $name = null): self
    {
        return $this->addRoute('GET', $path, $callback, $name);
    }
    
    /**
     * Add a POST route
     */
    public function post(string $path, array|callable $callback, ?string $name = null): self
    {
        return $this->addRoute('POST', $path, $callback, $name);
    }
    
    /**
     * Add a PUT route
     */
    public function put(string $path, array|callable $callback, ?string $name = null): self
    {
        return $this->addRoute('PUT', $path, $callback, $name);
    }
    
    /**
     * Add a PATCH route
     */
    public function patch(string $path, array|callable $callback, ?string $name = null): self
    {
        return $this->addRoute('PATCH', $path, $callback, $name);
    }
    
    /**
     * Add a DELETE route
     */
    public function delete(string $path, array|callable $callback, ?string $name = null): self
    {
        return $this->addRoute('DELETE', $path, $callback, $name);
    }
    
    /**
     * Add route to the routes array
     */
    protected function addRoute(string $method, string $path, array|callable $callback, ?string $name = null): self
    {
        $fullPath = $this->currentGroupPrefix . $path;
        $fullPath = $fullPath === '' ? '/' : $fullPath;
        
        $this->routes[$method][$fullPath] = [
            'callback' => $callback,
            'middleware' => $this->currentGroupMiddleware,
        ];
        
        if ($name) {
            $this->namedRoutes[$name] = $fullPath;
        }
        
        return $this;
    }
    
    /**
     * Create route group with prefix and/or middleware
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->currentGroupPrefix;
        $previousMiddleware = $this->currentGroupMiddleware;
        
        if (isset($options['prefix'])) {
            $this->currentGroupPrefix .= $options['prefix'];
        }
        
        if (isset($options['middleware'])) {
            $middleware = is_array($options['middleware']) 
                ? $options['middleware'] 
                : [$options['middleware']];
            $this->currentGroupMiddleware = array_merge($this->currentGroupMiddleware, $middleware);
        }
        
        $callback($this);
        
        $this->currentGroupPrefix = $previousPrefix;
        $this->currentGroupMiddleware = $previousMiddleware;
    }
    
    /**
     * Add middleware to the last registered route
     */
    public function middleware(string|array $middleware): self
    {
        $method = $this->request->method();
        $routes = $this->routes[$method] ?? [];
        
        if (!empty($routes)) {
            $lastKey = array_key_last($routes);
            $middlewareArray = is_array($middleware) ? $middleware : [$middleware];
            $this->routes[$method][$lastKey]['middleware'] = array_merge(
                $this->routes[$method][$lastKey]['middleware'],
                $middlewareArray
            );
        }
        
        return $this;
    }
    
    /**
     * Get URL by route name
     */
    public function url(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \Exception("Route [{$name}] not defined.");
        }
        
        $path = $this->namedRoutes[$name];
        
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }
        
        return $path;
    }
    
    /**
     * Resolve the current request
     */
    public function resolve(): mixed
    {
        $path = $this->request->path();
        $method = $this->request->method();
        
        // Handle method override for PUT/PATCH/DELETE from forms
        if ($method === 'POST' && $this->request->get('_method')) {
            $method = strtoupper($this->request->get('_method'));
        }
        
        $route = $this->matchRoute($method, $path);
        
        if ($route === null) {
            $this->response->setStatusCode(404);
            return View::render('errors/404');
        }
        
        $callback = $route['callback'];
        $params = $route['params'];
        $middlewares = $route['middleware'];
        
        // Execute middleware
        foreach ($middlewares as $middleware) {
            $middlewareClass = "App\\Middleware\\{$middleware}";
            if (class_exists($middlewareClass)) {
                $middlewareInstance = new $middlewareClass();
                $result = $middlewareInstance->handle($this->request);
                if ($result !== true) {
                    return $result;
                }
            }
        }
        
        // Execute callback
        if (is_callable($callback)) {
            return call_user_func_array($callback, $params);
        }
        
        if (is_array($callback)) {
            [$controllerClass, $action] = $callback;
            $controller = new $controllerClass();
            Application::$app->controller = $controller;
            return call_user_func_array([$controller, $action], $params);
        }
        
        throw new \Exception('Invalid route callback');
    }
    
    /**
     * Match route with parameters
     */
    protected function matchRoute(string $method, string $path): ?array
    {
        $routes = $this->routes[$method] ?? [];
        
        // Exact match first
        if (isset($routes[$path])) {
            return [
                'callback' => $routes[$path]['callback'],
                'middleware' => $routes[$path]['middleware'],
                'params' => [],
            ];
        }
        
        // Pattern matching for route parameters
        foreach ($routes as $route => $config) {
            $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';
            
            if (preg_match($pattern, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return [
                    'callback' => $config['callback'],
                    'middleware' => $config['middleware'],
                    'params' => array_values($params),
                ];
            }
        }
        
        return null;
    }
}
